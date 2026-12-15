<?php

class Message
{
    private static function mapMessage(array $row): array
    {
        $schedule = null;
        if (!empty($row['schedule_id']) && !empty($row['sched_course'])) {
            $schedule = [
                'id'         => (string) $row['schedule_id'],
                'day'        => $row['sched_day'] ?? '',
                'startTime'  => $row['sched_start_time'] ?? '',
                'endTime'    => $row['sched_end_time'] ?? '',
                'course'     => $row['sched_course'] ?? '',
                'faculty'    => $row['sched_faculty'] ?? '',
                'instructor' => $row['sched_instructor'] ?? '',
                'room'       => $row['sched_room'] ?? '',
                'building'   => $row['sched_building'] ?? '',
            ];
        }

        return [
            'id'           => (string) $row['id'],
            'senderId'     => (string) $row['sender_id'],
            'receiverId'   => (string) $row['receiver_id'],
            'scheduleId'   => !empty($row['schedule_id']) ? (string) $row['schedule_id'] : null,
            'senderName'   => $row['sender_name'] ?? 'Administrator',
            'receiverName' => $row['receiver_name'] ?? '',
            'subject'      => $row['subject'],
            'body'         => $row['body'],
            'isRead'       => ((int) $row['is_read']) === 1,
            'createdAt'    => $row['created_at'],
            'schedule'     => $schedule,
        ];
    }

    private static function baseSelect(): string
    {
        return 'SELECT m.*,
                       su.name AS sender_name,
                       ru.name AS receiver_name,
                       s.day AS sched_day,
                       s.start_time AS sched_start_time,
                       s.end_time AS sched_end_time,
                       s.course AS sched_course,
                       s.faculty AS sched_faculty,
                       s.instructor AS sched_instructor,
                       s.room AS sched_room,
                       s.building AS sched_building
                FROM `messages` m
                LEFT JOIN `users` su ON su.id = m.sender_id
                LEFT JOIN `users` ru ON ru.id = m.receiver_id
                LEFT JOIN `schedules` s ON s.id = m.schedule_id';
    }

    public static function create(array $data): array
    {
        $stmt = db()->prepare(
            'INSERT INTO `messages` (sender_id, receiver_id, schedule_id, subject, body, is_read)
             VALUES (?, ?, ?, ?, ?, 0)'
        );
        $stmt->execute([
            (int) $data['senderId'],
            (int) $data['receiverId'],
            !empty($data['scheduleId']) ? (int) $data['scheduleId'] : null,
            trim((string) $data['subject']),
            trim((string) $data['body']),
        ]);

        return self::findById((int) db()->lastInsertId());
    }

    public static function findById($id): ?array
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return null;
        }
        $stmt = db()->prepare(self::baseSelect() . ' WHERE m.id = ? LIMIT 1');
        $stmt->execute([(int) $id]);
        $row = $stmt->fetch();
        return $row ? self::mapMessage($row) : null;
    }

    public static function findForReceiver($receiverUserId): array
    {
        $stmt = db()->prepare(
            self::baseSelect() . ' WHERE m.receiver_id = ? ORDER BY m.is_read ASC, m.created_at DESC, m.id DESC'
        );
        $stmt->execute([(int) $receiverUserId]);
        return array_map([self::class, 'mapMessage'], $stmt->fetchAll());
    }

    public static function findForSender($senderUserId): array
    {
        $stmt = db()->prepare(
            self::baseSelect() . ' WHERE m.sender_id = ? ORDER BY m.created_at DESC, m.id DESC'
        );
        $stmt->execute([(int) $senderUserId]);
        return array_map([self::class, 'mapMessage'], $stmt->fetchAll());
    }

    public static function unreadCount($receiverUserId): int
    {
        $stmt = db()->prepare('SELECT COUNT(*) AS total FROM `messages` WHERE receiver_id = ? AND is_read = 0');
        $stmt->execute([(int) $receiverUserId]);
        $row = $stmt->fetch();
        return (int) ($row['total'] ?? 0);
    }

    public static function markAsRead($id, $receiverUserId): bool
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return false;
        }
        $stmt = db()->prepare('UPDATE `messages` SET is_read = 1 WHERE id = ? AND receiver_id = ?');
        $stmt->execute([(int) $id, (int) $receiverUserId]);
        return $stmt->rowCount() > 0;
    }
}
