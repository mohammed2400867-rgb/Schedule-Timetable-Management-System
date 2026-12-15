<?php

class Instructor extends BaseModel
{
    protected static string $table = 'instructors';
    protected static array $columns = ['name', 'designation', 'department', 'email', 'icon'];
    protected static string $defaultSort = 'name ASC';

    public static function findAllWithAccountStatus(): array
    {
        $stmt = db()->query(
            'SELECT i.*, u.id AS user_id
             FROM `instructors` i
             LEFT JOIN `users` u ON u.faculty_profile_id = i.id AND u.role = "Instructor"
             ORDER BY i.name ASC'
        );
        $rows = $stmt->fetchAll();
        return array_map(function (array $row): array {
            $mapped = self::mapRow($row);
            $mapped['userId'] = !empty($row['user_id']) ? (string) $row['user_id'] : '';
            return $mapped;
        }, $rows);
    }
}
