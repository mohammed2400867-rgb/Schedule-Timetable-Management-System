<?php
/**
 * XAMPP MySQL (PDO) connection and automatic database/table initialization & migration.
 */

function loadEnv(string $path): void
{
    if (!is_file($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$lines) {
        return;
    }
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || strpos($trimmed, '#') === 0 || strpos($trimmed, '=') === false) {
            continue;
        }
        [$name, $value] = explode('=', $trimmed, 2);
        $name = trim($name);
        $value = trim($value);
        if (!array_key_exists($name, $_ENV)) {
            $_ENV[$name] = $value;
        }
    }
}

loadEnv(__DIR__ . '/../.env');

function envVal(string $key, string $default = ''): string
{
    return $_ENV[$key] ?? getenv($key) ?: $default;
}

function executeSqlFile(PDO $pdo, string $sqlFile): void
{
    if (!is_file($sqlFile)) {
        return;
    }
    $lines = file($sqlFile, FILE_IGNORE_NEW_LINES);
    if (!$lines) {
        return;
    }

    $delimiter = ';';
    $buffer = '';

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || strpos($trimmed, '--') === 0) {
            continue;
        }
        if (preg_match('/^DELIMITER\s+(\S+)$/i', $trimmed, $m)) {
            $delimiter = $m[1];
            continue;
        }

        $buffer .= ($buffer === '' ? '' : "\n") . $line;
        $rtrimmed = rtrim($buffer);

        if (substr($rtrimmed, -strlen($delimiter)) === $delimiter) {
            $stmt = trim(substr($rtrimmed, 0, -strlen($delimiter)));
            $buffer = '';
            if ($stmt === '') {
                continue;
            }
            if (preg_match('/^(CREATE\s+DATABASE|USE\s+`?schedms`?)/i', $stmt)) {
                continue;
            }
            $pdo->exec($stmt);
        }
    }

    $remaining = trim($buffer);
    if ($remaining !== '' && !preg_match('/^(CREATE\s+DATABASE|USE\s+`?schedms`?)/i', $remaining)) {
        $pdo->exec($remaining);
    }
}

function encryptExistingPlaintextPasswords(PDO $pdo): void
{
    $stmt = $pdo->query(
        "SELECT id, password FROM `users`
         WHERE password IS NOT NULL
           AND password <> ''
           AND NOT (
             (CHAR_LENGTH(password) = 60 AND LEFT(password, 4) IN ('\$2y\$', '\$2a\$', '\$2b\$'))
             OR LEFT(password, 7) = '\$argon2'
             OR (CHAR_LENGTH(password) = 105 AND LEFT(password, 8) = '\$sha256\$')
           )"
    );
    $rows = $stmt->fetchAll();
    if (empty($rows)) {
        return;
    }
    $upd = $pdo->prepare('UPDATE `users` SET `password` = ? WHERE id = ?');
    foreach ($rows as $row) {
        $upd->execute([password_hash((string) $row['password'], PASSWORD_BCRYPT), (int) $row['id']]);
    }
}

function backfillExistingStudentIds(PDO $pdo): void
{
    $stmt = $pdo->query(
        "SELECT id, YEAR(created_at) AS yr FROM `users`
         WHERE role = 'Student' AND (student_id IS NULL OR student_id = '')
         ORDER BY created_at ASC, id ASC"
    );
    $students = $stmt->fetchAll();
    if (empty($students)) {
        return;
    }

    $pdo->beginTransaction();
    try {
        foreach ($students as $st) {
            $yr = !empty($st['yr']) ? (int) $st['yr'] : (int) date('Y');
            $pdo->prepare('INSERT IGNORE INTO `student_id_counters` (`year`, `last_number`) VALUES (?, 0)')
                ->execute([$yr]);
            $lock = $pdo->prepare('SELECT `last_number` FROM `student_id_counters` WHERE `year` = ? FOR UPDATE');
            $lock->execute([$yr]);
            $next = ((int) $lock->fetchColumn()) + 1;

            $pdo->prepare('UPDATE `student_id_counters` SET `last_number` = ? WHERE `year` = ?')
                ->execute([$next, $yr]);

            $sid = sprintf('%04d/%05d', $yr, $next);
            $pdo->prepare('UPDATE `users` SET `student_id` = ? WHERE id = ?')
                ->execute([$sid, (int) $st['id']]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $host   = envVal('DB_HOST', '127.0.0.1');
    $port   = envVal('DB_PORT', '3306');
    $user   = envVal('DB_USER', 'root');
    $pass   = envVal('DB_PASSWORD', '');
    $dbName = preg_replace('/[^a-zA-Z0-9_]/', '', envVal('DB_NAME', 'schedms'));

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $bootstrap = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, $options);
    $bootstrap->exec(
        "CREATE DATABASE IF NOT EXISTS `{$dbName}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    $bootstrap->exec("USE `{$dbName}`");

    $hasSchedules = (bool) $bootstrap->query("SHOW TABLES LIKE 'schedules'")->fetch();
    if (!$hasSchedules) {
        executeSqlFile($bootstrap, __DIR__ . '/schedms.sql');
    } else {
        // Auto-migrate v1 schema (`subjects` table present) to v2 schema
        $hasLegacySubjects = (bool) $bootstrap->query("SHOW TABLES LIKE 'subjects'")->fetch();
        if ($hasLegacySubjects) {
            executeSqlFile($bootstrap, __DIR__ . '/migration_v2.sql');
        }
        // Auto-migrate v2 schema to v3 (`instructor_courses` / `users.status` / `audit_log`)
        $hasInstructorCourses = (bool) $bootstrap->query("SHOW TABLES LIKE 'instructor_courses'")->fetch();
        if (!$hasInstructorCourses) {
            executeSqlFile($bootstrap, __DIR__ . '/migration_v3.sql');
        }
        // Auto-migrate v3 schema to v4 (automatic password-hashing triggers on `users`)
        $trgStmt = $bootstrap->prepare(
            "SELECT COUNT(*) AS cnt
             FROM information_schema.TRIGGERS
             WHERE TRIGGER_SCHEMA = ?
               AND EVENT_OBJECT_TABLE = 'users'
               AND TRIGGER_NAME IN ('trg_users_before_insert', 'trg_users_before_update')"
        );
        $trgStmt->execute([$dbName]);
        $trgRow = $trgStmt->fetch();
        if ((int) ($trgRow['cnt'] ?? 0) < 2) {
            encryptExistingPlaintextPasswords($bootstrap);
            executeSqlFile($bootstrap, __DIR__ . '/migration_v4.sql');
        }
        // Auto-migrate v4 schema to v5 (`semesters` table + `schedules.semester_id`)
        $hasSemesters = (bool) $bootstrap->query("SHOW TABLES LIKE 'semesters'")->fetch();
        if (!$hasSemesters) {
            executeSqlFile($bootstrap, __DIR__ . '/migration_v5_semesters.sql');
        }
        // Auto-migrate v5 schema to v6 (`student_id_counters` + `users.student_id`)
        $hasStudentCounters = (bool) $bootstrap->query("SHOW TABLES LIKE 'student_id_counters'")->fetch();
        if (!$hasStudentCounters) {
            executeSqlFile($bootstrap, __DIR__ . '/migration_v6_student_ids.sql');
        }
        backfillExistingStudentIds($bootstrap);
        // Auto-migrate v6 schema to v7 (`schedule_plans`, `schedule_plan_items`, `student_plan_choice`)
        $hasPlans = (bool) $bootstrap->query("SHOW TABLES LIKE 'schedule_plans'")->fetch();
        if (!$hasPlans) {
            executeSqlFile($bootstrap, __DIR__ . '/migration_v7_plans.sql');
        }
        // Auto-migrate v7 schema to v8 (`schedule_requests`)
        $hasSchedReqs = (bool) $bootstrap->query("SHOW TABLES LIKE 'schedule_requests'")->fetch();
        if (!$hasSchedReqs) {
            executeSqlFile($bootstrap, __DIR__ . '/migration_v8_schedule_requests.sql');
        }
        // Auto-migrate v8 schema to v9 (`student_requests`, `student_plan_overrides`)
        $hasStuReqs = (bool) $bootstrap->query("SHOW TABLES LIKE 'student_requests'")->fetch();
        if (!$hasStuReqs) {
            executeSqlFile($bootstrap, __DIR__ . '/migration_v9_student_requests.sql');
        }
        // Auto-migrate v9 schema to v10 (`messages.parent_id` for threaded replies)
        $hasMsgParent = (bool) $bootstrap->query("SHOW COLUMNS FROM `messages` LIKE 'parent_id'")->fetch();
        if (!$hasMsgParent) {
            executeSqlFile($bootstrap, __DIR__ . '/migration_v10_messages_threads.sql');
        }
    }

    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4",
        $user,
        $pass,
        $options
    );

    return $pdo;
}
