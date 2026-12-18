<?php

class Schedule
{
    private static function minutesTo24(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    private static function mapSchedule(array $row): array
    {
        $startMinutes = (int) $row['start_minutes'];
        $endMinutes   = (int) $row['end_minutes'];

        return [
            'id'           => (string) $row['id'],
            'semesterId'   => !empty($row['semester_id']) ? (string) $row['semester_id'] : '',
            'instructorId' => !empty($row['instructor_id']) ? (string) $row['instructor_id'] : '',
            'facultyId'    => !empty($row['faculty_id']) ? (string) $row['faculty_id'] : '',
            'courseId'     => !empty($row['course_id']) ? (string) $row['course_id'] : '',
            'roomId'       => !empty($row['room_id']) ? (string) $row['room_id'] : '',
            'buildingId'   => !empty($row['building_id']) ? (string) $row['building_id'] : '',
            'day'          => $row['day'],
            'instructor'   => $row['instructor'],
            'faculty'      => $row['faculty'],
            'course'       => $row['course'],
            'room'         => $row['room'],
            'building'     => $row['building'],
            'startTime'    => $row['start_time'],
            'endTime'      => $row['end_time'],
            'startTime24'  => self::minutesTo24($startMinutes),
            'endTime24'    => self::minutesTo24($endMinutes),
            'startMinutes' => $startMinutes,
            'endMinutes'   => $endMinutes,
            'createdBy'    => !empty($row['created_by']) ? (string) $row['created_by'] : null,
            'createdAt'    => $row['created_at'] ?? null,
            'updatedAt'    => $row['updated_at'] ?? null,
        ];
    }

    public static function findAll(array $filter = []): array
    {
        $where = [];
        $params = [];

        if (array_key_exists('semesterId', $filter)) {
            if (!is_numeric($filter['semesterId']) || (int) $filter['semesterId'] <= 0) {
                return [];
            }
            $where[] = '`semester_id` = ?';
            $params[] = (int) $filter['semesterId'];
        }
        if (!empty($filter['day'])) {
            $where[] = '`day` = ?';
            $params[] = $filter['day'];
        }
        if (array_key_exists('instructorId', $filter)) {
            if (!is_numeric($filter['instructorId']) || (int) $filter['instructorId'] <= 0) {
                return [];
            }
            $where[] = '`instructor_id` = ?';
            $params[] = (int) $filter['instructorId'];
        }
        if (array_key_exists('facultyId', $filter)) {
            if (!is_numeric($filter['facultyId']) || (int) $filter['facultyId'] <= 0) {
                return [];
            }
            $where[] = '`faculty_id` = ?';
            $params[] = (int) $filter['facultyId'];
        }
        if (array_key_exists('courseId', $filter)) {
            if (!is_numeric($filter['courseId']) || (int) $filter['courseId'] <= 0) {
                return [];
            }
            $where[] = '`course_id` = ?';
            $params[] = (int) $filter['courseId'];
        }

        $sql = 'SELECT * FROM `schedules`'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY FIELD(`day`, "Sunday", "Monday", "Tuesday", "Wednesday", "Thursday"), start_minutes ASC, id ASC';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return array_map([self::class, 'mapSchedule'], $stmt->fetchAll());
    }

    public static function findById($id): ?array
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return null;
        }
        $stmt = db()->prepare('SELECT * FROM `schedules` WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $id]);
        $row = $stmt->fetch();
        return $row ? self::mapSchedule($row) : null;
    }

    public static function count(): int
    {
        $row = db()->query('SELECT COUNT(*) AS total FROM `schedules`')->fetch();
        return (int) ($row['total'] ?? 0);
    }

    public static function findRoomConflict(array $params, ?int $excludeId = null): ?array
    {
        $sql = 'SELECT * FROM `schedules`
                WHERE room_id = ? AND building_id = ? AND day = ?
                  AND start_minutes < ? AND end_minutes > ?';
        $args = [
            (int) $params['roomId'],
            (int) $params['buildingId'],
            $params['day'],
            (int) $params['endMinutes'],
            (int) $params['startMinutes'],
        ];
        if (!empty($params['semesterId'])) {
            $sql .= ' AND semester_id = ?';
            $args[] = (int) $params['semesterId'];
        }
        if ($excludeId !== null && $excludeId > 0) {
            $sql .= ' AND id != ?';
            $args[] = $excludeId;
        }
        $sql .= ' LIMIT 1';

        $stmt = db()->prepare($sql);
        $stmt->execute($args);
        $row = $stmt->fetch();
        return $row ? self::mapSchedule($row) : null;
    }

    public static function findInstructorConflict(array $params, ?int $excludeId = null): ?array
    {
        $sql = 'SELECT * FROM `schedules`
                WHERE instructor_id = ? AND day = ?
                  AND start_minutes < ? AND end_minutes > ?';
        $args = [
            (int) $params['instructorId'],
            $params['day'],
            (int) $params['endMinutes'],
            (int) $params['startMinutes'],
        ];
        if (!empty($params['semesterId'])) {
            $sql .= ' AND semester_id = ?';
            $args[] = (int) $params['semesterId'];
        }
        if ($excludeId !== null && $excludeId > 0) {
            $sql .= ' AND id != ?';
            $args[] = $excludeId;
        }
        $sql .= ' LIMIT 1';

        $stmt = db()->prepare($sql);
        $stmt->execute($args);
        $row = $stmt->fetch();
        return $row ? self::mapSchedule($row) : null;
    }

    public static function create(array $data): array
    {
        $stmt = db()->prepare(
            'INSERT INTO `schedules`
             (semester_id, instructor_id, faculty_id, course_id, room_id, building_id,
              day, instructor, faculty, course, room, building, start_time, end_time, start_minutes, end_minutes, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            !empty($data['semesterId']) ? (int) $data['semesterId'] : null,
            (int) $data['instructorId'],
            (int) $data['facultyId'],
            (int) $data['courseId'],
            (int) $data['roomId'],
            (int) $data['buildingId'],
            $data['day'],
            $data['instructor'],
            $data['faculty'],
            $data['course'],
            $data['room'],
            $data['building'],
            $data['startTime'],
            $data['endTime'],
            (int) $data['startMinutes'],
            (int) $data['endMinutes'],
            !empty($data['createdBy']) ? (int) $data['createdBy'] : null,
        ]);

        return self::findById((int) db()->lastInsertId());
    }

    public static function updateById($id, array $data): ?array
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return null;
        }
        $stmt = db()->prepare(
            'UPDATE `schedules`
             SET instructor_id = ?, faculty_id = ?, course_id = ?, room_id = ?, building_id = ?,
                 day = ?, instructor = ?, faculty = ?, course = ?, room = ?, building = ?,
                 start_time = ?, end_time = ?, start_minutes = ?, end_minutes = ?
             WHERE id = ?'
        );
        $stmt->execute([
            (int) $data['instructorId'],
            (int) $data['facultyId'],
            (int) $data['courseId'],
            (int) $data['roomId'],
            (int) $data['buildingId'],
            $data['day'],
            $data['instructor'],
            $data['faculty'],
            $data['course'],
            $data['room'],
            $data['building'],
            $data['startTime'],
            $data['endTime'],
            (int) $data['startMinutes'],
            (int) $data['endMinutes'],
            (int) $id,
        ]);

        return self::findById((int) $id);
    }

    public static function deleteById($id): bool
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return false;
        }
        $stmt = db()->prepare('DELETE FROM `schedules` WHERE id = ?');
        $stmt->execute([(int) $id]);
        return $stmt->rowCount() > 0;
    }
}
