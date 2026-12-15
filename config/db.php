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
    $rawSql = file_get_contents($sqlFile);
    $rawSql = preg_replace('/^--.*$/m', '', $rawSql);
    $rawSql = preg_replace('/CREATE\s+DATABASE[\s\S]*?;/i', '', $rawSql);
    $rawSql = preg_replace('/USE\s+`?schedms`?;/i', '', $rawSql);

    $statements = array_filter(array_map('trim', explode(';', $rawSql)));
    foreach ($statements as $stmt) {
        if ($stmt !== '') {
            $pdo->exec($stmt);
        }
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
    }

    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4",
        $user,
        $pass,
        $options
    );

    return $pdo;
}
