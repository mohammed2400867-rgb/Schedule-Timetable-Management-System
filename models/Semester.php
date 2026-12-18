<?php

class Semester
{
    private static function mapRow(array $row): array
    {
        return [
            'id'        => (string) $row['id'],
            'name'      => $row['name'],
            'startDate' => $row['start_date'],
            'endDate'   => $row['end_date'],
            'isActive'  => (bool) ((int) ($row['is_active'] ?? 0)),
            'createdAt' => $row['created_at'] ?? null,
            'updatedAt' => $row['updated_at'] ?? null,
        ];
    }

    public static function count(): int
    {
        $row = db()->query('SELECT COUNT(*) AS total FROM `semesters`')->fetch();
        return (int) ($row['total'] ?? 0);
    }

    public static function findAll(): array
    {
        $stmt = db()->query(
            'SELECT * FROM `semesters` ORDER BY is_active DESC, start_date DESC, id DESC'
        );
        return array_map([self::class, 'mapRow'], $stmt->fetchAll());
    }

    public static function findById($id): ?array
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return null;
        }
        $stmt = db()->prepare('SELECT * FROM `semesters` WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $id]);
        $row = $stmt->fetch();
        return $row ? self::mapRow($row) : null;
    }

    public static function findByName(string $name): ?array
    {
        $stmt = db()->prepare('SELECT * FROM `semesters` WHERE LOWER(name) = LOWER(?) LIMIT 1');
        $stmt->execute([trim($name)]);
        $row = $stmt->fetch();
        return $row ? self::mapRow($row) : null;
    }

    public static function findActive(): ?array
    {
        $row = db()->query('SELECT * FROM `semesters` WHERE is_active = 1 ORDER BY id ASC LIMIT 1')->fetch();
        return $row ? self::mapRow($row) : null;
    }

    public static function create(array $data): array
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $hasAny = (int) $pdo->query('SELECT COUNT(*) FROM `semesters`')->fetchColumn() > 0;
            $makeActive = !empty($data['isActive']) || !$hasAny;

            if ($makeActive) {
                $pdo->exec('UPDATE `semesters` SET `is_active` = 0');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO `semesters` (name, start_date, end_date, is_active) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                trim((string) $data['name']),
                $data['startDate'],
                $data['endDate'],
                $makeActive ? 1 : 0,
            ]);
            $newId = (int) $pdo->lastInsertId();
            $pdo->commit();

            return self::findById($newId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function updateById($id, array $data): ?array
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return null;
        }
        $numId = (int) $id;
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $makeActive = !empty($data['isActive']);
            if ($makeActive) {
                $pdo->exec('UPDATE `semesters` SET `is_active` = 0');
            }

            $sql = $makeActive
                ? 'UPDATE `semesters` SET name = ?, start_date = ?, end_date = ?, is_active = 1 WHERE id = ?'
                : 'UPDATE `semesters` SET name = ?, start_date = ?, end_date = ? WHERE id = ?';

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                trim((string) $data['name']),
                $data['startDate'],
                $data['endDate'],
                $numId,
            ]);
            $pdo->commit();

            return self::findById($numId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function activate($id): ?array
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return null;
        }
        $numId = (int) $id;
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $check = $pdo->prepare('SELECT id FROM `semesters` WHERE id = ? FOR UPDATE');
            $check->execute([$numId]);
            if (!$check->fetch()) {
                $pdo->rollBack();
                return null;
            }
            $pdo->exec('UPDATE `semesters` SET `is_active` = 0');
            $pdo->prepare('UPDATE `semesters` SET `is_active` = 1 WHERE id = ?')->execute([$numId]);
            $pdo->commit();

            return self::findById($numId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function deleteById($id): bool
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return false;
        }
        $stmt = db()->prepare('DELETE FROM `semesters` WHERE id = ?');
        $stmt->execute([(int) $id]);
        return $stmt->rowCount() > 0;
    }
}
