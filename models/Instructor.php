<?php

class Instructor extends BaseModel
{
    protected static string $table = 'instructors';
    protected static array $columns = ['faculty_id', 'name', 'designation', 'department', 'email', 'icon'];
    protected static string $defaultSort = 'name ASC';

    protected static function toDb(array $data): array
    {
        return [
            'faculty_id'  => !empty($data['facultyId']) && is_numeric($data['facultyId'])
                ? (int) $data['facultyId']
                : (!empty($data['faculty_id']) && is_numeric($data['faculty_id']) ? (int) $data['faculty_id'] : null),
            'name'        => trim((string) ($data['name'] ?? '')),
            'designation' => trim((string) ($data['designation'] ?? '')),
            'department'  => trim((string) ($data['department'] ?? '')),
            'email'       => strtolower(trim((string) ($data['email'] ?? ''))),
            'icon'        => trim((string) ($data['icon'] ?? '')),
        ];
    }

    protected static function mapRow(array $row): array
    {
        return [
            'id'          => (string) $row['id'],
            'facultyId'   => !empty($row['faculty_id']) ? (string) $row['faculty_id'] : '',
            'facultyName' => $row['faculty_name'] ?? ($row['department'] ?? ''),
            'name'        => $row['name'],
            'designation' => $row['designation'],
            'department'  => $row['department'] ?? '',
            'email'       => $row['email'] ?? '',
            'icon'        => $row['icon'] ?? '',
            'createdAt'   => $row['created_at'] ?? null,
            'updatedAt'   => $row['updated_at'] ?? null,
        ];
    }

    public static function findAll(?string $orderBy = null, ?int $facultyId = null): array
    {
        $sql = 'SELECT i.*, f.name AS faculty_name
                FROM `instructors` i
                LEFT JOIN `faculties` f ON f.id = i.faculty_id';
        $params = [];
        if ($facultyId !== null) {
            if ($facultyId <= 0) {
                return [];
            }
            $sql .= ' WHERE i.faculty_id = ?';
            $params[] = $facultyId;
        }
        $sql .= ' ORDER BY ' . ($orderBy ?: 'i.name ASC');
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return array_map([self::class, 'mapRow'], $stmt->fetchAll());
    }

    public static function findById($id): ?array
    {
        $numId = self::parseId($id);
        if (!$numId) {
            return null;
        }
        $stmt = db()->prepare(
            'SELECT i.*, f.name AS faculty_name
             FROM `instructors` i
             LEFT JOIN `faculties` f ON f.id = i.faculty_id
             WHERE i.id = ? LIMIT 1'
        );
        $stmt->execute([$numId]);
        $row = $stmt->fetch();
        return $row ? self::mapRow($row) : null;
    }

    public static function findAllWithAccountStatus(?int $facultyId = null): array
    {
        $sql = 'SELECT i.*, f.name AS faculty_name, u.id AS user_id, u.status AS user_status
                FROM `instructors` i
                LEFT JOIN `faculties` f ON f.id = i.faculty_id
                LEFT JOIN `users` u ON u.faculty_profile_id = i.id AND u.role = "Instructor"';
        $params = [];
        if ($facultyId !== null) {
            if ($facultyId <= 0) {
                return [];
            }
            $sql .= ' WHERE i.faculty_id = ?';
            $params[] = $facultyId;
        }
        $sql .= ' ORDER BY i.name ASC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return array_map(function (array $row): array {
            $mapped = self::mapRow($row);
            $mapped['userId'] = !empty($row['user_id']) ? (string) $row['user_id'] : '';
            $mapped['status'] = $row['user_status'] ?? 'active';
            return $mapped;
        }, $stmt->fetchAll());
    }

    public static function setCourses($instructorId, array $courseIds): void
    {
        $numId = self::parseId($instructorId);
        if (!$numId) {
            return;
        }
        db()->prepare('DELETE FROM `instructor_courses` WHERE instructor_id = ?')->execute([$numId]);
        $stmt = db()->prepare('INSERT IGNORE INTO `instructor_courses` (instructor_id, course_id) VALUES (?, ?)');
        foreach ($courseIds as $cid) {
            $cNum = self::parseId($cid);
            if ($cNum) {
                $stmt->execute([$numId, $cNum]);
            }
        }
    }

    public static function getCourseIds($instructorId): array
    {
        $numId = self::parseId($instructorId);
        if (!$numId) {
            return [];
        }
        $stmt = db()->prepare('SELECT course_id FROM `instructor_courses` WHERE instructor_id = ?');
        $stmt->execute([$numId]);
        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public static function getCourses($instructorId): array
    {
        $numId = self::parseId($instructorId);
        if (!$numId) {
            return [];
        }
        $stmt = db()->prepare(
            'SELECT c.*, f.name AS faculty_name, f.code AS faculty_code
             FROM `instructor_courses` ic
             JOIN `courses` c ON c.id = ic.course_id
             LEFT JOIN `faculties` f ON f.id = c.faculty_id
             WHERE ic.instructor_id = ?
             ORDER BY c.code ASC'
        );
        $stmt->execute([$numId]);
        return array_map(function (array $row): array {
            return [
                'id'          => (string) $row['id'],
                'facultyId'   => !empty($row['faculty_id']) ? (string) $row['faculty_id'] : '',
                'facultyName' => $row['faculty_name'] ?? '',
                'facultyCode' => $row['faculty_code'] ?? '',
                'code'        => $row['code'],
                'name'        => $row['name'],
            ];
        }, $stmt->fetchAll());
    }

    public static function updateFaculty($instructorId, ?int $facultyId, string $facultyName = ''): void
    {
        $numId = self::parseId($instructorId);
        if (!$numId) {
            return;
        }
        $stmt = db()->prepare('UPDATE `instructors` SET faculty_id = ?, department = ? WHERE id = ?');
        $stmt->execute([$facultyId, $facultyName, $numId]);
    }
}
