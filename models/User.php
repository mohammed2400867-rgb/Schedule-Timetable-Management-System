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
            'role'             => $row['role'],
            'designation'      => $row['designation'] ?? '',
            'department'       => $row['department'] ?? '',
            'faculty'          => $row['faculty'] ?? '',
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

    public static function findById($id, bool $includePassword = false): ?array
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return null;
        }
        $stmt = db()->prepare('SELECT * FROM `users` WHERE id = ? LIMIT 1');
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
        $stmt = db()->prepare('SELECT * FROM `users` WHERE email = ? OR username = ? LIMIT 1');
        $stmt->execute([$clean, $clean]);
        $row = $stmt->fetch();
        return $row ? self::mapUser($row, $includePassword) : null;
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
        $instructorId = !empty($data['instructorId']) && is_numeric($data['instructorId'])
            ? (int) $data['instructorId']
            : null;
        $facultyProfileId = !empty($data['facultyProfileId']) && is_numeric($data['facultyProfileId'])
            ? (int) $data['facultyProfileId']
            : null;

        $stmt = db()->prepare(
            'INSERT INTO `users`
             (name, email, username, password, role, designation, department, faculty, courses, instructor_id, faculty_profile_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            trim((string) $data['name']),
            strtolower(trim((string) $data['email'])),
            strtolower(trim((string) $data['username'])),
            $hashed,
            $data['role'],
            trim((string) ($data['designation'] ?? '')),
            trim((string) ($data['department'] ?? '')),
            trim((string) ($data['faculty'] ?? '')),
            $coursesJson,
            $instructorId,
            $facultyProfileId,
        ]);

        return self::findById((int) db()->lastInsertId());
    }

    public static function updateById($id, array $updates): ?array
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return null;
        }
        $sets = [];
        $params = [];

        if (array_key_exists('faculty', $updates)) {
            $sets[] = '`faculty` = ?';
            $params[] = trim((string) $updates['faculty']);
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

    public static function comparePassword(string $plain, string $hashed): bool
    {
        return password_verify($plain, $hashed);
    }
}
