<?php

class Course extends BaseModel
{
    protected static string $table = 'courses';
    protected static array $columns = ['faculty_id', 'code', 'name'];
    protected static string $defaultSort = 'code ASC';

    protected static function toDb(array $data): array
    {
        return [
            'faculty_id' => (int) ($data['facultyId'] ?? $data['faculty_id'] ?? 0),
            'code'       => trim((string) ($data['code'] ?? '')),
            'name'       => trim((string) ($data['name'] ?? '')),
        ];
    }

    protected static function mapRow(array $row): array
    {
        return [
            'id'          => (string) $row['id'],
            'facultyId'   => !empty($row['faculty_id']) ? (string) $row['faculty_id'] : '',
            'facultyName' => $row['faculty_name'] ?? '',
            'facultyCode' => $row['faculty_code'] ?? '',
            'code'        => $row['code'],
            'name'        => $row['name'],
            'createdAt'   => $row['created_at'] ?? null,
            'updatedAt'   => $row['updated_at'] ?? null,
        ];
    }

    public static function findAll(?string $orderBy = null, ?int $facultyId = null): array
    {
        $sql = 'SELECT c.*, f.name AS faculty_name, f.code AS faculty_code
                FROM `courses` c
                LEFT JOIN `faculties` f ON f.id = c.faculty_id';
        $params = [];
        if ($facultyId !== null) {
            if ($facultyId <= 0) {
                return [];
            }
            $sql .= ' WHERE c.faculty_id = ?';
            $params[] = $facultyId;
        }
        $sql .= ' ORDER BY ' . ($orderBy ?: 'c.code ASC');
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
            'SELECT c.*, f.name AS faculty_name, f.code AS faculty_code
             FROM `courses` c
             LEFT JOIN `faculties` f ON f.id = c.faculty_id
             WHERE c.id = ? LIMIT 1'
        );
        $stmt->execute([$numId]);
        $row = $stmt->fetch();
        return $row ? self::mapRow($row) : null;
    }
}
