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
            'parentId'     => !empty($row['parent_id']) ? (string) $row['parent_id'] : null,
            'senderId'     => (string) $row['sender_id'],
            'receiverId'   => (string) $row['receiver_id'],
            'scheduleId'   => !empty($row['schedule_id']) ? (string) $row['schedule_id'] : null,
            'senderName'   => $row['sender_name'] ?? 'Administrator',
            'senderRole'   => $row['sender_role'] ?? '',
            'receiverName' => $row['receiver_name'] ?? '',
            'receiverRole' => $row['receiver_role'] ?? '',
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
                       su.role AS sender_role,
                       ru.name AS receiver_name,
                       ru.role AS receiver_role,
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
            'INSERT INTO `messages` (sender_id, receiver_id, schedule_id, parent_id, subject, body, is_read)
             VALUES (?, ?, ?, ?, ?, ?, 0)'
        );
        $stmt->execute([
            (int) $data['senderId'],
            (int) $data['receiverId'],
            !empty($data['scheduleId']) ? (int) $data['scheduleId'] : null,
            !empty($data['parentId']) ? (int) $data['parentId'] : null,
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

    public static function findThreadsForUser(int $userId): array
    {
        $stmt = db()->prepare(
            self::baseSelect()
            . ' WHERE m.sender_id = ? OR m.receiver_id = ?
                ORDER BY m.created_at ASC, m.id ASC'
        );
        $stmt->execute([$userId, $userId]);
        $all = array_map([self::class, 'mapMessage'], $stmt->fetchAll());

        $threads = [];
        $repliesByRoot = [];

        foreach ($all as $m) {
            if ($m['parentId'] === null) {
                $threads[$m['id']] = $m;
                $threads[$m['id']]['replies'] = [];
            } else {
                $repliesByRoot[$m['parentId']][] = $m;
            }
        }

        // Attach replies to their root thread
        foreach ($repliesByRoot as $rootId => $replies) {
            if (!isset($threads[$rootId])) {
                $root = self::findById($rootId);
                if ($root) {
                    $threads[$rootId] = $root;
                    $threads[$rootId]['replies'] = [];
                } else {
                    continue;
                }
            }
            $threads[$rootId]['replies'] = $replies;
        }

        $result = [];
        foreach ($threads as $t) {
            $unread = 0;
            if ((int) $t['receiverId'] === $userId && !$t['isRead']) {
                $unread++;
            }
            $lastActivity = $t['createdAt'];
            foreach ($t['replies'] as $rep) {
                if ((int) $rep['receiverId'] === $userId && !$rep['isRead']) {
                    $unread++;
                }
                if ($rep['createdAt'] > $lastActivity) {
                    $lastActivity = $rep['createdAt'];
                }
            }
            $t['threadUnread'] = $unread;
            $t['lastActivity'] = $lastActivity;
            $result[] = $t;
        }

        usort($result, function ($a, $b) {
            $ua = $a['threadUnread'] > 0 ? 0 : 1;
            $ub = $b['threadUnread'] > 0 ? 0 : 1;
            if ($ua !== $ub) {
                return $ua <=> $ub;
            }
            return strcmp((string) $b['lastActivity'], (string) $a['lastActivity']);
        });

        return $result;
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
        $stmt = db()->prepare(
            'UPDATE `messages` SET is_read = 1
             WHERE receiver_id = ? AND (id = ? OR parent_id = ?)'
        );
        $stmt->execute([(int) $receiverUserId, (int) $id, (int) $id]);
        return $stmt->rowCount() > 0;
    }

    public static function countRecentBySender(int $senderId, int $windowSeconds): int
    {
        $stmt = db()->prepare(
            'SELECT COUNT(*) FROM `messages`
             WHERE sender_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL ? SECOND)'
        );
        $stmt->execute([$senderId, max(1, $windowSeconds)]);
        return (int) $stmt->fetchColumn();
    }

    public static function getAllowedRecipients(array $user): array
    {
        $uid   = (int) $user['id'];
        $role  = $user['role'];
        $facId = !empty($user['facultyId']) ? (int) $user['facultyId'] : -1;

        if ($role === ROLES['ADMIN']) {
            $stmt = db()->prepare(
                "SELECT u.id, u.name, u.role, u.email, u.student_id, f.name AS faculty_name
                 FROM `users` u
                 LEFT JOIN `faculties` f ON f.id = u.faculty_id
                 WHERE u.status = 'active' AND u.id != ? AND u.role IN ('Instructor', 'Student')
                 ORDER BY FIELD(u.role, 'Instructor', 'Student'), f.name ASC, u.name ASC"
            );
            $stmt->execute([$uid]);
        } elseif ($role === ROLES['INSTRUCTOR']) {
            $stmt = db()->prepare(
                "SELECT u.id, u.name, u.role, u.email, u.student_id, f.name AS faculty_name
                 FROM `users` u
                 LEFT JOIN `faculties` f ON f.id = u.faculty_id
                 WHERE u.status = 'active' AND u.id != ?
                   AND (u.role = 'Admin' OR (u.role = 'Student' AND u.faculty_id = ?))
                 ORDER BY FIELD(u.role, 'Admin', 'Student'), u.name ASC"
            );
            $stmt->execute([$uid, $facId]);
        } else {
            // Student -> Instructors of HIS faculty ONLY
            if ($facId <= 0) {
                return [];
            }
            $stmt = db()->prepare(
                "SELECT u.id, u.name, u.role, u.email, u.student_id, f.name AS faculty_name
                 FROM `users` u
                 LEFT JOIN `faculties` f ON f.id = u.faculty_id
                 WHERE u.status = 'active' AND u.id != ?
                   AND u.role = 'Instructor' AND u.faculty_id = ?
                 ORDER BY u.name ASC"
            );
            $stmt->execute([$uid, $facId]);
        }

        return array_map(fn($r) => [
            'id'          => (string) $r['id'],
            'name'        => $r['name'],
            'role'        => $r['role'],
            'email'       => $r['email'],
            'studentId'   => $r['student_id'] ?? '',
            'facultyName' => $r['faculty_name'] ?? '',
        ], $stmt->fetchAll());
    }
}
