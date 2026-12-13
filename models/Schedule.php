<?php

class Schedule
{
    private static function mapSchedule(array $row): array
    {
        return [
            'id'           => (string) $row['id'],
            'facultyId'    => !empty($row['faculty_id']) ? (string) $row['faculty_id'] : '',
            'courseId'     => !empty($row['course_id']) ? (string) $row['course_id'] : '',
            'subjectId'    => !empty($row['subject_id']) ? (string) $row['subject_id'] : '',
            'roomId'       => !empty($row['room_id']) ? (string) $row['room_id'] : '',
            'buildingId'   => !empty($row['building_id']) ? (string) $row['building_id'] : '',
            'startTimeId'  => !empty($row['start_time_id']) ? (string) $row['start_time_id'] : '',
            'endTimeId'    => !empty($row['end_time_id']) ? (string) $row['end_time_id'] : '',
            'day'          => $row['day'],
            'faculty'      => $row['faculty'],
            'course'       => $row['course'],
            'subject'      => $row['subject'],
            'room'         => $row['room'],
            'building'     => $row['building'],
            'startTime'    => $row['start_time'],
            'endTime'      => $row['end_time'],
            'startMinutes' => (int) $row['start_minutes'],
            'endMinutes'   => (int) $row['end_minutes'],
            'createdBy'    => !empty($row['created_by']) ? (string) $row['created_by'] : null,
            'createdAt'    => $row['created_at'] ?? null,
            'updatedAt'    => $row['updated_at'] ?? null,
        ];
    }

    public static function findAll(array $filter = []): array
    {
        $where = [];
        $params = [];

        if (!empty($filter['day'])) {
            $where[] = '`day` = ?';
            $params[] = $filter['day'];
        }
        if (!empty($filter['facultyId'])) {
            if (!is_numeric($filter['facultyId'])) {
                return [];
            }
            $where[] = '`faculty_id` = ?';
            $params[] = (int) $filter['facultyId'];
        }
        if (!empty($filter['courseId'])) {
            if (!is_numeric($filter['courseId'])) {
                return [];
            }
            $where[] = '`course_id` = ?';
            $params[] = (int) $filter['courseId'];
        }

        $sql = 'SELECT * FROM `schedules`'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY start_minutes ASC, id ASC';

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

    public static function findRoomConflict(array $params): ?array
    {
        $stmt = db()->prepare(
            'SELECT * FROM `schedules`
             WHERE room_id = ? AND building_id = ? AND day = ?
               AND start_minutes < ? AND end_minutes > ?
             LIMIT 1'
        );
        $stmt->execute([
            (int) $params['roomId'],
            (int) $params['buildingId'],
            $params['day'],
            (int) $params['endMinutes'],
            (int) $params['startMinutes'],
        ]);
        $row = $stmt->fetch();
        return $row ? self::mapSchedule($row) : null;
    }

    public static function findFacultyConflict(array $params): ?array
    {
        $stmt = db()->prepare(
            'SELECT * FROM `schedules`
             WHERE faculty_id = ? AND day = ?
               AND start_minutes < ? AND end_minutes > ?
             LIMIT 1'
        );
        $stmt->execute([
            (int) $params['facultyId'],
            $params['day'],
            (int) $params['endMinutes'],
            (int) $params['startMinutes'],
        ]);
        $row = $stmt->fetch();
        return $row ? self::mapSchedule($row) : null;
    }

    public static function create(array $data): array
    {
        $stmt = db()->prepare(
            'INSERT INTO `schedules`
             (faculty_id, course_id, subject_id, room_id, building_id, start_time_id, end_time_id,
              day, faculty, course, subject, room, building, start_time, end_time, start_minutes, end_minutes, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $data['facultyId'],
            (int) $data['courseId'],
            (int) $data['subjectId'],
            (int) $data['roomId'],
            (int) $data['buildingId'],
            (int) $data['startTimeId'],
            (int) $data['endTimeId'],
            $data['day'],
            $data['faculty'],
            $data['course'],
            $data['subject'],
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
