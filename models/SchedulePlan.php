<?php

class SchedulePlan
{
    private static function mapPlan(array $row, ?array $items = null): array
    {
        $plan = [
            'id'           => (string) $row['id'],
            'facultyId'    => (string) $row['faculty_id'],
            'facultyName'  => $row['faculty_name'] ?? '',
            'facultyCode'  => $row['faculty_code'] ?? '',
            'semesterId'   => (string) $row['semester_id'],
            'semesterName' => $row['semester_name'] ?? '',
            'name'         => $row['name'],
            'description'  => $row['description'] ?? '',
            'isPublished'  => (bool) ((int) ($row['is_published'] ?? 0)),
            'chosenCount'  => (int) ($row['chosen_count'] ?? 0),
            'createdAt'    => $row['created_at'] ?? null,
            'updatedAt'    => $row['updated_at'] ?? null,
        ];
        if ($items !== null) {
            $plan['items'] = $items;
        }
        return $plan;
    }

    public static function getPlanSchedules($planId): array
    {
        if (!is_numeric($planId) || (int) $planId <= 0) {
            return [];
        }
        $stmt = db()->prepare(
            'SELECT s.*
             FROM `schedule_plan_items` spi
             JOIN `schedules` s ON s.id = spi.schedule_id
             WHERE spi.plan_id = ?
             ORDER BY FIELD(s.`day`, "Sunday", "Monday", "Tuesday", "Wednesday", "Thursday"), s.start_minutes ASC, s.id ASC'
        );
        $stmt->execute([(int) $planId]);
        $rows = $stmt->fetchAll();

        $out = [];
        foreach ($rows as $row) {
            $out[] = Schedule::findById($row['id']);
        }
        return array_values(array_filter($out));
    }

    public static function findAll(array $filter = [], bool $withItems = true): array
    {
        $where = [];
        $params = [];

        if (array_key_exists('facultyId', $filter)) {
            if (!is_numeric($filter['facultyId']) || (int) $filter['facultyId'] <= 0) {
                return [];
            }
            $where[] = 'p.faculty_id = ?';
            $params[] = (int) $filter['facultyId'];
        }
        if (array_key_exists('semesterId', $filter)) {
            if (!is_numeric($filter['semesterId']) || (int) $filter['semesterId'] <= 0) {
                return [];
            }
            $where[] = 'p.semester_id = ?';
            $params[] = (int) $filter['semesterId'];
        }
        if (array_key_exists('isPublished', $filter)) {
            $where[] = 'p.is_published = ?';
            $params[] = $filter['isPublished'] ? 1 : 0;
        }

        $sql = 'SELECT p.*, f.name AS faculty_name, f.code AS faculty_code, sem.name AS semester_name,
                       (SELECT COUNT(*) FROM `student_plan_choice` spc WHERE spc.plan_id = p.id) AS chosen_count
                FROM `schedule_plans` p
                JOIN `faculties` f ON f.id = p.faculty_id
                JOIN `semesters` sem ON sem.id = p.semester_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY sem.is_active DESC, f.name ASC, p.name ASC';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map(
            fn($r) => self::mapPlan($r, $withItems ? self::getPlanSchedules($r['id']) : null),
            $rows
        );
    }

    public static function findById($id, bool $withItems = true): ?array
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return null;
        }
        $stmt = db()->prepare(
            'SELECT p.*, f.name AS faculty_name, f.code AS faculty_code, sem.name AS semester_name,
                    (SELECT COUNT(*) FROM `student_plan_choice` spc WHERE spc.plan_id = p.id) AS chosen_count
             FROM `schedule_plans` p
             JOIN `faculties` f ON f.id = p.faculty_id
             JOIN `semesters` sem ON sem.id = p.semester_id
             WHERE p.id = ? LIMIT 1'
        );
        $stmt->execute([(int) $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return self::mapPlan($row, $withItems ? self::getPlanSchedules($row['id']) : null);
    }

    public static function create(array $data): array
    {
        $stmt = db()->prepare(
            'INSERT INTO `schedule_plans` (faculty_id, semester_id, name, description, is_published)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $data['facultyId'],
            (int) $data['semesterId'],
            trim((string) $data['name']),
            trim((string) ($data['description'] ?? '')),
            !empty($data['isPublished']) ? 1 : 0,
        ]);
        return self::findById((int) db()->lastInsertId());
    }

    public static function updateById($id, array $data): ?array
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return null;
        }
        $sets = [];
        $params = [];
        if (array_key_exists('name', $data)) {
            $sets[] = 'name = ?';
            $params[] = trim((string) $data['name']);
        }
        if (array_key_exists('description', $data)) {
            $sets[] = 'description = ?';
            $params[] = trim((string) $data['description']);
        }
        if (array_key_exists('isPublished', $data)) {
            $sets[] = 'is_published = ?';
            $params[] = !empty($data['isPublished']) ? 1 : 0;
        }
        if (empty($sets)) {
            return self::findById($id);
        }
        $params[] = (int) $id;
        db()->prepare('UPDATE `schedule_plans` SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);
        return self::findById($id);
    }

    public static function duplicate($id, ?string $newName = null): ?array
    {
        $source = self::findById($id, true);
        if (!$source) {
            return null;
        }
        $name = trim((string) ($newName ?: ($source['name'] . ' (Copy)')));
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO `schedule_plans` (faculty_id, semester_id, name, description, is_published)
                 VALUES (?, ?, ?, ?, 0)'
            );
            $stmt->execute([
                (int) $source['facultyId'],
                (int) $source['semesterId'],
                $name,
                $source['description'],
            ]);
            $newId = (int) $pdo->lastInsertId();

            $ins = $pdo->prepare('INSERT IGNORE INTO `schedule_plan_items` (plan_id, schedule_id) VALUES (?, ?)');
            foreach ($source['items'] as $item) {
                $ins->execute([$newId, (int) $item['id']]);
            }

            $pdo->commit();
            return self::findById($newId);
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
        $stmt = db()->prepare('DELETE FROM `schedule_plans` WHERE id = ?');
        $stmt->execute([(int) $id]);
        return $stmt->rowCount() > 0;
    }

    public static function findOverlapInPlan($planId, string $day, int $startMinutes, int $endMinutes, ?int $excludeScheduleId = null): ?array
    {
        $sql = 'SELECT s.*
                FROM `schedule_plan_items` spi
                JOIN `schedules` s ON s.id = spi.schedule_id
                WHERE spi.plan_id = ?
                  AND s.day = ?
                  AND s.start_minutes < ?
                  AND s.end_minutes > ?';
        $params = [(int) $planId, $day, $endMinutes, $startMinutes];
        if ($excludeScheduleId !== null && $excludeScheduleId > 0) {
            $sql .= ' AND s.id != ?';
            $params[] = $excludeScheduleId;
        }
        $sql .= ' LIMIT 1';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ? Schedule::findById($row['id']) : null;
    }

    public static function addItem($planId, $scheduleId): void
    {
        db()->prepare('INSERT IGNORE INTO `schedule_plan_items` (plan_id, schedule_id) VALUES (?, ?)')
            ->execute([(int) $planId, (int) $scheduleId]);
    }

    public static function removeItem($planId, $scheduleId): bool
    {
        $stmt = db()->prepare('DELETE FROM `schedule_plan_items` WHERE plan_id = ? AND schedule_id = ?');
        $stmt->execute([(int) $planId, (int) $scheduleId]);
        return $stmt->rowCount() > 0;
    }

    public static function getStudentChoice($studentId, $semesterId): ?array
    {
        if (!is_numeric($studentId) || (int) $studentId <= 0 || !is_numeric($semesterId) || (int) $semesterId <= 0) {
            return null;
        }
        $stmt = db()->prepare(
            'SELECT * FROM `student_plan_choice` WHERE student_id = ? AND semester_id = ? LIMIT 1'
        );
        $stmt->execute([(int) $studentId, (int) $semesterId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $plan = self::findById($row['plan_id'], true);
        if (!$plan) {
            return null;
        }
        return [
            'id'         => (string) $row['id'],
            'studentId'  => (string) $row['student_id'],
            'semesterId' => (string) $row['semester_id'],
            'planId'     => (string) $row['plan_id'],
            'chosenAt'   => $row['chosen_at'],
            'plan'       => $plan,
        ];
    }

    public static function choosePlan(int $studentId, int $semesterId, int $planId): ?array
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $check = $pdo->prepare(
                'SELECT id FROM `student_plan_choice` WHERE student_id = ? AND semester_id = ? FOR UPDATE'
            );
            $check->execute([$studentId, $semesterId]);
            if ($check->fetch()) {
                $pdo->rollBack();
                return null; // Already chosen
            }

            $pdo->prepare(
                'INSERT INTO `student_plan_choice` (student_id, semester_id, plan_id) VALUES (?, ?, ?)'
            )->execute([$studentId, $semesterId, $planId]);

            $pdo->commit();
            return self::getStudentChoice($studentId, $semesterId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function updateStudentChoice(int $studentId, int $semesterId, int $newPlanId): ?array
    {
        $pdo = db();
        $stmt = $pdo->prepare(
            'INSERT INTO `student_plan_choice` (student_id, semester_id, plan_id)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE plan_id = VALUES(plan_id), chosen_at = CURRENT_TIMESTAMP'
        );
        $stmt->execute([$studentId, $semesterId, $newPlanId]);
        return self::getStudentChoice($studentId, $semesterId);
    }

    public static function getStudentIdsBySchedule($scheduleId): array
    {
        if (!is_numeric($scheduleId) || (int) $scheduleId <= 0) {
            return [];
        }
        $stmt = db()->prepare(
            'SELECT DISTINCT spc.student_id
             FROM `schedule_plan_items` spi
             JOIN `student_plan_choice` spc ON spc.plan_id = spi.plan_id
             WHERE spi.schedule_id = ?'
        );
        $stmt->execute([(int) $scheduleId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public static function getStudentEffectiveSchedules(int $studentId, int $semesterId): array
    {
        $choice = self::getStudentChoice($studentId, $semesterId);
        if (!$choice) {
            return [];
        }
        $schedules = $choice['plan']['items'] ?? [];

        // Apply per-student overrides if table exists (Step 8)
        $hasOverrides = (bool) db()->query("SHOW TABLES LIKE 'student_plan_overrides'")->fetch();
        if ($hasOverrides) {
            $ovStmt = db()->prepare(
                'SELECT removed_schedule_id, added_schedule_id
                 FROM `student_plan_overrides`
                 WHERE student_id = ? AND semester_id = ?
                 ORDER BY id ASC'
            );
            $ovStmt->execute([$studentId, $semesterId]);
            $overrides = $ovStmt->fetchAll();

            $removedIds = [];
            $addedIds   = [];
            foreach ($overrides as $ov) {
                if (!empty($ov['removed_schedule_id'])) {
                    $removedIds[] = (string) $ov['removed_schedule_id'];
                }
                if (!empty($ov['added_schedule_id'])) {
                    $addedIds[] = (int) $ov['added_schedule_id'];
                }
            }

            if (!empty($removedIds)) {
                $schedules = array_values(array_filter(
                    $schedules,
                    fn($s) => !in_array((string) $s['id'], $removedIds, true)
                ));
            }
            $existingIds = array_map(fn($s) => (string) $s['id'], $schedules);
            foreach (array_unique($addedIds) as $aid) {
                if (!in_array((string) $aid, $existingIds, true)) {
                    $sc = Schedule::findById($aid);
                    if ($sc) {
                        $sc['isOverride'] = true;
                        $schedules[] = $sc;
                        $existingIds[] = (string) $aid;
                    }
                }
            }

            $dayOrder = array_flip(DAYS);
            usort($schedules, function ($a, $b) use ($dayOrder) {
                $da = $dayOrder[$a['day']] ?? 99;
                $db = $dayOrder[$b['day']] ?? 99;
                if ($da !== $db) {
                    return $da <=> $db;
                }
                return ((int) $a['startMinutes']) <=> ((int) $b['startMinutes']);
            });
        }

        return $schedules;
    }
}
