<?php

class Room extends BaseModel
{
    protected static string $table = 'rooms';
    protected static array $columns = ['building_id', 'number'];
    protected static string $defaultSort = 'number ASC';

    protected static function toDb(array $data): array
    {
        return [
            'building_id' => (int) ($data['buildingId'] ?? $data['building_id'] ?? 0),
            'number'      => trim((string) ($data['number'] ?? '')),
        ];
    }

    protected static function mapRow(array $row): array
    {
        return [
            'id'           => (string) $row['id'],
            'buildingId'   => !empty($row['building_id']) ? (string) $row['building_id'] : '',
            'buildingName' => $row['building_name'] ?? '',
            'number'       => $row['number'],
            'createdAt'    => $row['created_at'] ?? null,
            'updatedAt'    => $row['updated_at'] ?? null,
        ];
    }

    public static function findAll(?string $orderBy = null, ?int $buildingId = null): array
    {
        $sql = 'SELECT r.*, b.name AS building_name
                FROM `rooms` r
                LEFT JOIN `buildings` b ON b.id = r.building_id';
        $params = [];
        if ($buildingId !== null && $buildingId > 0) {
            $sql .= ' WHERE r.building_id = ?';
            $params[] = $buildingId;
        }
        $sql .= ' ORDER BY ' . ($orderBy ?: 'b.name ASC, r.number ASC');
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
            'SELECT r.*, b.name AS building_name
             FROM `rooms` r
             LEFT JOIN `buildings` b ON b.id = r.building_id
             WHERE r.id = ? LIMIT 1'
        );
        $stmt->execute([$numId]);
        $row = $stmt->fetch();
        return $row ? self::mapRow($row) : null;
    }
}
