<?php

class ScheduleRequest
{
    private static function minutesTo24(?int $min): string
    {
        if ($min === null) {
            return '';
        }
        return sprintf('%02d:%02d', intdiv($min, 60), $min % 60);
    }

    private static function mapRow(array $row): array
    {
        $current = null;
        if (!empty($row['schedule_id']) && !empty($row['cur_course'])) {
            $current = [
                'id'        => (string) $row['schedule_id'],
                'day'       => $row['cur_day'],
                'startTime' => $row['cur_start_time'],
                'endTime'   => $row['cur_end_time'],
                'course'    => $row['cur_course'],
                'room'      => $row['cur_room'],
                'building'  => $row['cur_building'],
                'faculty'   => $row['cur_faculty'],
            ];
        }

        $proposed = null;
        if ($row['type'] !== 'delete') {
            $proposed = [
                'courseId'     => !empty($row['course_id']) ? (string) $row['course_id'] : '',
                'course'       => !empty($row['prop_course_code'])
                    ? ($row['prop_course_code'] . ' — ' . $row['prop_course_name'])
                    : '',
                'buildingId'   => !empty($row['building_id']) ? (string) $row['building_id'] : '',
                'building'     => $row['prop_building_name'] ?? '',
                'roomId'       => !empty($row['room_id']) ? (string) $row['room_id'] : '',
                'room'         => $row['prop_room_number'] ?? '',
                'day'          => $row['day'] ?? '',
                'startTime'    => $row['start_time'] ?? '',
                'endTime'      => $row['end_time'] ?? '',
                'startTime24'  => $row['start_minutes'] !== null ? self::minutesTo24((int) $row['start_minutes']) : '',
                'endTime24'    => $row['end_minutes'] !== null ? self::minutesTo24((int) $row['end_minutes']) : '',
                'startMinutes' => $row['start_minutes'] !== null ? (int) $row['start_minutes'] : null,
                'endMinutes'   => $row['end_minutes'] !== null ? (int) $row['end_minutes'] : null,
            ];
        }

        return [
            'id'             => (string) $row['id'],
            'semesterId'     => !empty($row['semester_id']) ? (string) $row['semester_id'] : '',
            'semesterName'   => $row['semester_name'] ?? '',
            'instructorId'   => (string) $row['instructor_id'],
            'instructorName' => $row['instructor_name'] ?? '',
            'facultyName'    => $row['faculty_name'] ?? '',
            'userId'         => (string) $row['user_id'],
            'type'           => $row['type'],
            'scheduleId'     => !empty($row['schedule_id']) ? (string) $row['schedule_id'] : null,
            'current'        => $current,
            'proposed'       => $proposed,
            'reason'         => $row['reason'],
            'status'         => $row['status'],
            'adminId'        => !empty($row['admin_id']) ? (string) $row['admin_id'] : null,
            'adminName'      => $row['admin_name'] ?? '',
            'adminNote'      => $row['admin_note'] ?? '',
            'createdAt'      => $row['created_at'],
            'decidedAt'      => $row['decided_at'],
        ];
    }

    private static function baseSelect(): string
    {
        return 'SELECT r.*,
                       i.name AS instructor_name,
                       f.name AS faculty_name,
                       sem.name AS semester_name,
                       au.name AS admin_name,
                       c.code AS prop_course_code,
                       c.name AS prop_course_name,
                       b.name AS prop_building_name,
                       rm.number AS prop_room_number,
                       s.day AS cur_day,
                       s.start_time AS cur_start_time,
                       s.end_time AS cur_end_time,
                       s.course AS cur_course,
                       s.room AS cur_room,
                       s.building AS cur_building,
                       s.faculty AS cur_faculty
                FROM `schedule_requests` r
                JOIN `instructors` i ON i.id = r.instructor_id
                LEFT JOIN `faculties` f ON f.id = i.faculty_id
                LEFT JOIN `semesters` sem ON sem.id = r.semester_id
                LEFT JOIN `users` au ON au.id = r.admin_id
                LEFT JOIN `courses` c ON c.id = r.course_id
                LEFT JOIN `buildings` b ON b.id = r.building_id
                LEFT JOIN `rooms` rm ON rm.id = r.room_id
                LEFT JOIN `schedules` s ON s.id = r.schedule_id';
    }

    public static function findAll(?int $instructorId = null, ?string $status = null): array
    {
        $where = [];
        $params = [];
        if ($instructorId !== null) {
            if ($instructorId <= 0) {
                return [];
            }
            $where[] = 'r.instructor_id = ?';
            $params[] = $instructorId;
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

    public static function countPending(): int
    {
        $row = db()->query("SELECT COUNT(*) AS total FROM `schedule_requests` WHERE status = 'pending'")->fetch();
        return (int) ($row['total'] ?? 0);
    }

    public static function create(array $data): array
    {
        $stmt = db()->prepare(
            'INSERT INTO `schedule_requests`
             (semester_id, instructor_id, user_id, type, schedule_id, course_id, building_id, room_id,
              day, start_time, end_time, start_minutes, end_minutes, reason, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")'
        );
        $stmt->execute([
            !empty($data['semesterId']) ? (int) $data['semesterId'] : null,
            (int) $data['instructorId'],
            (int) $data['userId'],
            $data['type'],
            !empty($data['scheduleId']) ? (int) $data['scheduleId'] : null,
            !empty($data['courseId']) ? (int) $data['courseId'] : null,
            !empty($data['buildingId']) ? (int) $data['buildingId'] : null,
            !empty($data['roomId']) ? (int) $data['roomId'] : null,
            $data['day'] ?? null,
            $data['startTime'] ?? null,
            $data['endTime'] ?? null,
            $data['startMinutes'] ?? null,
            $data['endMinutes'] ?? null,
            trim((string) $data['reason']),
        ]);
        return self::findById((int) db()->lastInsertId());
    }

    public static function markDecided(int $id, string $status, int $adminId, string $note): ?array
    {
        $stmt = db()->prepare(
            'UPDATE `schedule_requests`
             SET status = ?, admin_id = ?, admin_note = ?, decided_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );
        $stmt->execute([$status, $adminId, trim($note), $id]);
        return self::findById($id);
    }
}
