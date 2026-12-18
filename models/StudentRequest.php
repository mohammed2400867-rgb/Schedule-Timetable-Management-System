<?php

class StudentRequest
{
    private static function mapRow(array $row): array
    {
        return [
            'id'                  => (string) $row['id'],
            'studentId'           => (string) $row['student_id'],
            'studentName'         => $row['student_name'] ?? '',
            'studentCode'         => $row['student_code'] ?? '',
            'facultyName'         => $row['faculty_name'] ?? '',
            'semesterId'          => (string) $row['semester_id'],
            'semesterName'        => $row['semester_name'] ?? '',
            'type'                => $row['type'],
            'currentPlanId'       => !empty($row['current_plan_id']) ? (string) $row['current_plan_id'] : null,
            'currentPlanName'     => $row['cur_plan_name'] ?? '',
            'requestedPlanId'     => !empty($row['requested_plan_id']) ? (string) $row['requested_plan_id'] : null,
            'requestedPlanName'   => $row['req_plan_name'] ?? '',
            'currentScheduleId'   => !empty($row['current_schedule_id']) ? (string) $row['current_schedule_id'] : null,
            'currentLecture'      => !empty($row['cs_course'])
                ? "{$row['cs_course']} ({$row['cs_day']} {$row['cs_start']}–{$row['cs_end']}, {$row['cs_room']})"
                : '',
            'requestedScheduleId' => !empty($row['requested_schedule_id']) ? (string) $row['requested_schedule_id'] : null,
            'requestedLecture'    => !empty($row['rs_course'])
                ? "{$row['rs_course']} ({$row['rs_day']} {$row['rs_start']}–{$row['rs_end']}, {$row['rs_room']})"
                : '',
            'reason'              => $row['reason'],
            'status'              => $row['status'],
            'adminId'             => !empty($row['admin_id']) ? (string) $row['admin_id'] : null,
            'adminName'           => $row['admin_name'] ?? '',
            'adminNote'           => $row['admin_note'] ?? '',
            'createdAt'           => $row['created_at'],
            'decidedAt'           => $row['decided_at'],
        ];
    }

    private static function baseSelect(): string
    {
        return 'SELECT r.*,
                       su.name AS student_name,
                       su.student_id AS student_code,
                       f.name AS faculty_name,
                       sem.name AS semester_name,
                       au.name AS admin_name,
                       cp.name AS cur_plan_name,
                       rp.name AS req_plan_name,
                       cs.course AS cs_course, cs.day AS cs_day, cs.start_time AS cs_start, cs.end_time AS cs_end, cs.room AS cs_room,
                       rs.course AS rs_course, rs.day AS rs_day, rs.start_time AS rs_start, rs.end_time AS rs_end, rs.room AS rs_room
                FROM `student_requests` r
                JOIN `users` su ON su.id = r.student_id
                LEFT JOIN `faculties` f ON f.id = su.faculty_id
                JOIN `semesters` sem ON sem.id = r.semester_id
                LEFT JOIN `users` au ON au.id = r.admin_id
                LEFT JOIN `schedule_plans` cp ON cp.id = r.current_plan_id
                LEFT JOIN `schedule_plans` rp ON rp.id = r.requested_plan_id
                LEFT JOIN `schedules` cs ON cs.id = r.current_schedule_id
                LEFT JOIN `schedules` rs ON rs.id = r.requested_schedule_id';
    }

    public static function findAll(?int $studentId = null, ?string $status = null): array
    {
        $where = [];
        $params = [];
        if ($studentId !== null) {
            if ($studentId <= 0) {
                return [];
            }
            $where[] = 'r.student_id = ?';
            $params[] = $studentId;
        }
        if ($status !== null && in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $where[] = 'r.status = ?';
            $params[] = $status;
        }

        $sql = self::baseSelect()
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY FIELD(r.status, "pending", "approved", "rejected"), r.created_at DESC, r.id DESC';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return array_map([self::class, 'mapRow'], $stmt->fetchAll());
    }

    public static function findById($id): ?array
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return null;
        }
        $stmt = db()->prepare(self::baseSelect() . ' WHERE r.id = ? LIMIT 1');
        $stmt->execute([(int) $id]);
        $row = $stmt->fetch();
        return $row ? self::mapRow($row) : null;
    }

    public static function create(array $data): array
    {
        $stmt = db()->prepare(
            'INSERT INTO `student_requests`
             (student_id, semester_id, type, current_plan_id, current_schedule_id,
              requested_plan_id, requested_schedule_id, reason, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, "pending")'
        );
        $stmt->execute([
            (int) $data['studentId'],
            (int) $data['semesterId'],
            $data['type'],
            !empty($data['currentPlanId']) ? (int) $data['currentPlanId'] : null,
            !empty($data['currentScheduleId']) ? (int) $data['currentScheduleId'] : null,
            !empty($data['requestedPlanId']) ? (int) $data['requestedPlanId'] : null,
            !empty($data['requestedScheduleId']) ? (int) $data['requestedScheduleId'] : null,
            trim((string) $data['reason']),
        ]);
        return self::findById((int) db()->lastInsertId());
    }

    public static function markDecided(int $id, string $status, int $adminId, string $note): ?array
    {
        db()->prepare(
            'UPDATE `student_requests`
             SET status = ?, admin_id = ?, admin_note = ?, decided_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        )->execute([$status, $adminId, trim($note), $id]);
        return self::findById($id);
    }

    public static function addOverride(int $studentId, int $semesterId, int $removedScheduleId, int $addedScheduleId): void
    {
        db()->prepare(
            'INSERT INTO `student_plan_overrides` (student_id, semester_id, removed_schedule_id, added_schedule_id)
             VALUES (?, ?, ?, ?)'
        )->execute([$studentId, $semesterId, $removedScheduleId, $addedScheduleId]);
    }

    public static function clearOverrides(int $studentId, int $semesterId): void
    {
        db()->prepare(
            'DELETE FROM `student_plan_overrides` WHERE student_id = ? AND semester_id = ?'
        )->execute([$studentId, $semesterId]);
    }
}
