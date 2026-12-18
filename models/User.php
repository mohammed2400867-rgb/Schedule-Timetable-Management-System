<?php

class User
{
    private static function parseCourses($raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (!$raw) {
            return [];
        }
        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    private static function mapUser(array $row, bool $includePassword = false): array
    {
        $user = [
            'id'               => (string) $row['id'],
            'name'             => $row['name'],
            'email'            => $row['email'],
            'username'         => $row['username'],
            'studentId'        => !empty($row['student_id']) ? (string) $row['student_id'] : '',
            'role'             => $row['role'],
            'status'           => $row['status'] ?? 'active',
            'designation'      => $row['designation'] ?? '',
            'department'       => $row['department'] ?? '',
            'facultyId'        => !empty($row['faculty_id']) ? (string) $row['faculty_id'] : '',
            'faculty'          => $row['faculty'] ?? ($row['faculty_name'] ?? ''),
            'courses'          => self::parseCourses($row['courses'] ?? '[]'),
            'instructorId'     => !empty($row['instructor_id']) ? (string) $row['instructor_id'] : '',
            'facultyProfileId' => !empty($row['faculty_profile_id']) ? (string) $row['faculty_profile_id'] : '',
            'createdAt'        => $row['created_at'] ?? null,
            'updatedAt'        => $row['updated_at'] ?? null,
        ];
        if ($includePassword) {
            $user['password'] = $row['password'];
        }
        return $user;
    }

    public static function count(): int
    {
        $row = db()->query('SELECT COUNT(*) AS total FROM `users`')->fetch();
        return (int) ($row['total'] ?? 0);
    }

    public static function countActiveAdmins(): int
    {
        $stmt = db()->prepare("SELECT COUNT(*) AS total FROM `users` WHERE role = 'Admin' AND status = 'active'");
        $stmt->execute();
        $row = $stmt->fetch();
        return (int) ($row['total'] ?? 0);
    }

    public static function findAllWithDetails(): array
    {
        $stmt = db()->query(
            'SELECT u.*, f.name AS faculty_name
             FROM `users` u
             LEFT JOIN `faculties` f ON f.id = u.faculty_id
             ORDER BY FIELD(u.status, "pending", "active", "inactive", "rejected"), u.role ASC, u.name ASC'
        );
        return array_map([self::class, 'mapUser'], $stmt->fetchAll());
    }

    public static function findById($id, bool $includePassword = false): ?array
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return null;
        }
        $stmt = db()->prepare(
            'SELECT u.*, f.name AS faculty_name
             FROM `users` u
             LEFT JOIN `faculties` f ON f.id = u.faculty_id
             WHERE u.id = ? LIMIT 1'
        );
        $stmt->execute([(int) $id]);
        $row = $stmt->fetch();
        return $row ? self::mapUser($row, $includePassword) : null;
    }

    public static function findByEmail(string $email): ?array
    {
        $stmt = db()->prepare('SELECT * FROM `users` WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ? self::mapUser($row) : null;
    }

    public static function findByUsername(string $username): ?array
    {
        $stmt = db()->prepare('SELECT * FROM `users` WHERE username = ? LIMIT 1');
        $stmt->execute([strtolower(trim($username))]);
        $row = $stmt->fetch();
        return $row ? self::mapUser($row) : null;
    }

    public static function findByEmailOrUsername(string $identifier, bool $includePassword = false): ?array
    {
        $clean = strtolower(trim($identifier));
        $raw   = trim($identifier);
        $stmt = db()->prepare(
            'SELECT u.*, f.name AS faculty_name
             FROM `users` u
             LEFT JOIN `faculties` f ON f.id = u.faculty_id
             WHERE u.email = ? OR u.username = ? OR u.student_id = ? LIMIT 1'
        );
        $stmt->execute([$clean, $clean, $raw]);
        $row = $stmt->fetch();
        return $row ? self::mapUser($row, $includePassword) : null;
    }

    public static function nextStudentId(PDO $pdo, ?int $year = null): string
    {
        $yr = $year ?? (int) date('Y');
        $pdo->prepare('INSERT IGNORE INTO `student_id_counters` (`year`, `last_number`) VALUES (?, 0)')
            ->execute([$yr]);

        $stmt = $pdo->prepare('SELECT `last_number` FROM `student_id_counters` WHERE `year` = ? FOR UPDATE');
        $stmt->execute([$yr]);
        $next = ((int) $stmt->fetchColumn()) + 1;

        $pdo->prepare('UPDATE `student_id_counters` SET `last_number` = ? WHERE `year` = ?')
            ->execute([$next, $yr]);

        return sprintf('%04d/%05d', $yr, $next);
    }

    public static function findByFacultyProfileId($instructorId): ?array
    {
        if (!is_numeric($instructorId) || (int) $instructorId <= 0) {
            return null;
        }
        $stmt = db()->prepare('SELECT * FROM `users` WHERE faculty_profile_id = ? AND role = "Instructor" LIMIT 1');
        $stmt->execute([(int) $instructorId]);
        $row = $stmt->fetch();
        return $row ? self::mapUser($row) : null;
    }

    public static function create(array $data): array
    {
        $hashed = password_hash($data['password'], PASSWORD_BCRYPT);
        $coursesJson = json_encode(array_values($data['courses'] ?? []));
        $facultyId = !empty($data['facultyId']) && is_numeric($data['facultyId'])
            ? (int) $data['facultyId']
            : null;
        $instructorId = !empty($data['instructorId']) && is_numeric($data['instructorId'])
            ? (int) $data['instructorId']
            : null;
        $facultyProfileId = !empty($data['facultyProfileId']) && is_numeric($data['facultyProfileId'])
            ? (int) $data['facultyProfileId']
            : null;
        $status = $data['status'] ?? 'active';
        $isStudent = ($data['role'] ?? '') === ROLES['STUDENT'];

        $pdo = db();
        $startedTx = false;
        if ($isStudent && !$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $startedTx = true;
        }

        try {
            $studentId = $isStudent
                ? (!empty($data['studentId']) ? trim((string) $data['studentId']) : self::nextStudentId($pdo))
                : null;

            $stmt = $pdo->prepare(
                'INSERT INTO `users`
                 (name, email, username, student_id, password, role, status, designation, department, faculty_id, faculty, courses, instructor_id, faculty_profile_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                trim((string) $data['name']),
                strtolower(trim((string) $data['email'])),
                strtolower(trim((string) $data['username'])),
                $studentId,
                $hashed,
                $data['role'],
                $status,
                trim((string) ($data['designation'] ?? '')),
                trim((string) ($data['department'] ?? '')),
                $facultyId,
                trim((string) ($data['faculty'] ?? '')),
                $coursesJson,
                $instructorId,
                $facultyProfileId,
            ]);

            $newId = (int) $pdo->lastInsertId();
            if ($startedTx) {
                $pdo->commit();
            }

            return self::findById($newId);
        } catch (Throwable $e) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function updateById($id, array $updates): ?array
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return null;
        }
        $sets = [];
        $params = [];

        if (array_key_exists('status', $updates)) {
            $sets[] = '`status` = ?';
            $params[] = (string) $updates['status'];
        }
        if (array_key_exists('facultyId', $updates)) {
            $sets[] = '`faculty_id` = ?';
            $params[] = !empty($updates['facultyId']) && is_numeric($updates['facultyId'])
                ? (int) $updates['facultyId']
                : null;
        }
        if (array_key_exists('faculty', $updates)) {
            $sets[] = '`faculty` = ?';
            $params[] = trim((string) $updates['faculty']);
        }
        if (array_key_exists('department', $updates)) {
            $sets[] = '`department` = ?';
            $params[] = trim((string) $updates['department']);
        }
        if (array_key_exists('courses', $updates)) {
            $sets[] = '`courses` = ?';
            $params[] = json_encode(array_values((array) $updates['courses']));
        }
        if (array_key_exists('instructorId', $updates)) {
            $sets[] = '`instructor_id` = ?';
            $params[] = !empty($updates['instructorId']) && is_numeric($updates['instructorId'])
                ? (int) $updates['instructorId']
                : null;
        }

        if (empty($sets)) {
            return self::findById($id);
        }

        $params[] = (int) $id;
        $sql = 'UPDATE `users` SET ' . implode(', ', $sets) . ' WHERE id = ?';
        db()->prepare($sql)->execute($params);

        return self::findById($id);
    }

    public static function updatePassword($id, string $newPlain): bool
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return false;
        }
        $hashed = password_hash($newPlain, PASSWORD_BCRYPT);
        $stmt = db()->prepare('UPDATE `users` SET `password` = ? WHERE id = ?');
        $stmt->execute([$hashed, (int) $id]);
        return $stmt->rowCount() > 0;
    }

    public static function deleteById($id): bool
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return false;
        }
        $stmt = db()->prepare('DELETE FROM `users` WHERE id = ?');
        $stmt->execute([(int) $id]);
        return $stmt->rowCount() > 0;
    }

    public static function needsRehash(string $hashed): bool
    {
        if (preg_match('/^\$sha256\$[0-9a-f]{32}\$[0-9a-f]{64}$/i', $hashed)) {
            return true;
        }
        return password_needs_rehash($hashed, PASSWORD_BCRYPT);
    }

    public static function comparePassword(string $plain, string $hashed): bool
    {
        if (preg_match('/^\$sha256\$([0-9a-f]{32})\$([0-9a-f]{64})$/i', $hashed, $m)) {
            $computed = hash('sha256', strtolower($m[1]) . $plain);
            return hash_equals(strtolower($m[2]), $computed);
        }
        return password_verify($plain, $hashed);
    }
}
