<?php
/**
 * Shared PDO CRUD base class for MySQL tables.
 */
abstract class BaseModel
{
    protected static string $table = '';
    protected static array $columns = [];
    protected static string $defaultSort = 'id ASC';

    protected static function parseId($id): ?int
    {
        if (is_int($id)) {
            return $id > 0 ? $id : null;
        }
        if (is_string($id) && ctype_digit($id)) {
            $num = (int) $id;
            return $num > 0 ? $num : null;
        }
        return null;
    }

    protected static function mapRow(array $row): array
    {
        $row['id'] = (string) $row['id'];
        return $row;
    }

    protected static function toDb(array $data): array
    {
        return $data;
    }

    public static function findAll(?string $orderBy = null): array
    {
        $sort = $orderBy ?: static::$defaultSort;
        $table = static::$table;
        $stmt = db()->query("SELECT * FROM `{$table}` ORDER BY {$sort}");
        $rows = $stmt->fetchAll();
        return array_map([static::class, 'mapRow'], $rows);
    }

    public static function findById($id): ?array
    {
        $numId = self::parseId($id);
        if (!$numId) {
            return null;
        }
        $table = static::$table;
        $stmt = db()->prepare("SELECT * FROM `{$table}` WHERE id = ? LIMIT 1");
        $stmt->execute([$numId]);
        $row = $stmt->fetch();
        return $row ? static::mapRow($row) : null;
    }

    public static function count(): int
    {
        $table = static::$table;
        $stmt = db()->query("SELECT COUNT(*) AS total FROM `{$table}`");
        $row = $stmt->fetch();
        return (int) ($row['total'] ?? 0);
    }

    public static function create(array $data): array
    {
        $table = static::$table;
        $cols = static::$columns;
        $src = static::toDb($data);

        $colSql = implode(', ', array_map(fn($c) => "`{$c}`", $cols));
        $placeholders = implode(', ', array_fill(0, count($cols), '?'));
        $values = array_map(fn($c) => $src[$c] ?? '', $cols);

        $stmt = db()->prepare("INSERT INTO `{$table}` ({$colSql}) VALUES ({$placeholders})");
        $stmt->execute($values);

        $id = (int) db()->lastInsertId();
        return static::findById($id);
    }

    public static function insertMany(array $items): void
    {
        if (empty($items)) {
            return;
        }
        $table = static::$table;
        $cols = static::$columns;
        $colSql = implode(', ', array_map(fn($c) => "`{$c}`", $cols));
        $rowPh = '(' . implode(', ', array_fill(0, count($cols), '?')) . ')';
        $allPh = implode(', ', array_fill(0, count($items), $rowPh));

        $values = [];
        foreach ($items as $item) {
            $src = static::toDb($item);
            foreach ($cols as $c) {
                $values[] = $src[$c] ?? '';
            }
        }

        $stmt = db()->prepare("INSERT INTO `{$table}` ({$colSql}) VALUES {$allPh}");
        $stmt->execute($values);
    }

    public static function updateById($id, array $data): ?array
    {
        $numId = self::parseId($id);
        if (!$numId) {
            return null;
        }
        $table = static::$table;
        $cols = static::$columns;
        $src = static::toDb($data);

        $sets = implode(', ', array_map(fn($c) => "`{$c}` = ?", $cols));
        $values = array_map(fn($c) => $src[$c] ?? '', $cols);
        $values[] = $numId;

        $stmt = db()->prepare("UPDATE `{$table}` SET {$sets} WHERE id = ?");
        $stmt->execute($values);

        return static::findById($numId);
    }

    public static function deleteById($id): bool
    {
        $numId = self::parseId($id);
        if (!$numId) {
            return false;
        }
        $table = static::$table;
        $stmt = db()->prepare("DELETE FROM `{$table}` WHERE id = ?");
        $stmt->execute([$numId]);
        return $stmt->rowCount() > 0;
    }
}
