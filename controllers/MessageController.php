<?php

class MessageController
{
    public const MAX_SUBJECT_LEN   = 150;
    public const MAX_BODY_LEN      = 2000;
    public const RATE_LIMIT_5MIN   = 10;
    public const RATE_LIMIT_1HOUR  = 30;

    /**
     * Authoritative server-side messaging permission matrix.
     * Returns null if allowed, or an error string if forbidden.
     */
    public static function checkPermission(array $sender, array $receiver): ?string
    {
        if ((string) $sender['id'] === (string) $receiver['id']) {
            return 'You cannot send a message to yourself.';
        }
        if (($receiver['status'] ?? 'active') !== 'active') {
            return 'Recipient account is not active.';
        }

        $sRole = $sender['role'];
        $rRole = $receiver['role'];
        $sFac  = !empty($sender['facultyId']) ? (int) $sender['facultyId'] : -1;
        $rFac  = !empty($receiver['facultyId']) ? (int) $receiver['facultyId'] : -1;

        if ($sRole === ROLES['ADMIN']) {
            return null; // Admin can message any active instructor or student
        }

        if ($sRole === ROLES['INSTRUCTOR']) {
            if ($rRole === ROLES['ADMIN']) {
                return null;
            }
            if ($rRole === ROLES['STUDENT']) {
                if ($sFac > 0 && $sFac === $rFac) {
                    return null;
                }
                return 'Instructors can only message students belonging to their own faculty.';
            }
            return 'Instructors can only message administrators or students in their own faculty.';
        }

        if ($sRole === ROLES['STUDENT']) {
            if ($rRole === ROLES['STUDENT']) {
                return 'Students cannot send messages to other students.';
            }
            if ($rRole === ROLES['ADMIN']) {
                return 'Students cannot message administrators directly. Please use Change Requests to contact administration.';
            }
            if ($rRole === ROLES['INSTRUCTOR']) {
                if ($sFac > 0 && $sFac === $rFac) {
                    return null;
                }
                return 'Students can only message instructors belonging to their own faculty.';
            }
        }

        return 'Messaging this user is not permitted.';
    }

    public static function list(array $user): void
    {
        $threads    = Message::findThreadsForUser((int) $user['id']);
        $recipients = Message::getAllowedRecipients($user);
        $unread     = Message::unreadCount((int) $user['id']);

        // Mark whether current user is allowed to reply in each thread
        foreach ($threads as &$t) {
            $otherUserId = ((string) $t['senderId'] === (string) $user['id'])
                ? $t['receiverId']
                : $t['senderId'];
            $otherUser = User::findById($otherUserId);
            $t['canReply'] = $otherUser ? (self::checkPermission($user, $otherUser) === null) : false;
        }
        unset($t);

        AuthMiddleware::jsonResponse([
            'ok'          => true,
            'items'       => $threads,
            'recipients'  => $recipients,
            'unreadCount' => $unread,
        ]);
    }

    public static function unreadCount(array $user): void
    {
        AuthMiddleware::jsonResponse([
            'ok'          => true,
            'unreadCount' => Message::unreadCount((int) $user['id']),
        ]);
    }

    public static function create(array $user): void
    {
        // Rate limiting to prevent spam
        $recent5m = Message::countRecentBySender((int) $user['id'], 300);
        if ($recent5m >= self::RATE_LIMIT_5MIN) {
            AuthMiddleware::jsonResponse([
                'ok'  => false,
                'msg' => 'Rate limit exceeded: please wait a few minutes before sending more messages.',
            ], 429);
        }
        $recent1h = Message::countRecentBySender((int) $user['id'], 3600);
        if ($recent1h >= self::RATE_LIMIT_1HOUR) {
            AuthMiddleware::jsonResponse([
                'ok'  => false,
                'msg' => 'Hourly message limit reached. Please try again later.',
            ], 429);
        }

        $body         = AuthMiddleware::readJsonBody();
        $parentId     = trim((string) ($body['parentId'] ?? ''));
        $instructorId = trim((string) ($body['instructorId'] ?? ''));
        $receiverId   = trim((string) ($body['receiverId'] ?? ''));
        $scheduleId   = trim((string) ($body['scheduleId'] ?? ''));
        $subject      = trim((string) ($body['subject'] ?? ''));
        $msgBody      = trim((string) ($body['body'] ?? ''));

        if ($msgBody === '') {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Message body is required.'], 400);
        }
        if (mb_strlen($msgBody) > self::MAX_BODY_LEN) {
            AuthMiddleware::jsonResponse([
                'ok'  => false,
                'msg' => 'Message body cannot exceed ' . self::MAX_BODY_LEN . ' characters.',
            ], 400);
        }

        $resolvedParentId = null;
        $targetUser = null;

        // Reply inside an existing conversation thread
        if ($parentId !== '') {
            $parentMsg = Message::findById($parentId);
            if (!$parentMsg) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Original message thread not found.'], 404);
            }
            // Always attach replies to the root thread message
            $rootMsg = $parentMsg['parentId'] ? Message::findById($parentMsg['parentId']) : $parentMsg;
            if (!$rootMsg) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Original message thread not found.'], 404);
            }
            $isParticipant = ((string) $rootMsg['senderId'] === (string) $user['id'])
                || ((string) $rootMsg['receiverId'] === (string) $user['id']);
            if (!$isParticipant) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'You are not a participant in this conversation.'], 403);
            }

            $otherId = ((string) $rootMsg['senderId'] === (string) $user['id'])
                ? $rootMsg['receiverId']
                : $rootMsg['senderId'];
            $targetUser = User::findById($otherId);
            $resolvedParentId = (int) $rootMsg['id'];
            if ($subject === '') {
                $subject = strpos($rootMsg['subject'], 'Re: ') === 0
                    ? $rootMsg['subject']
                    : ('Re: ' . $rootMsg['subject']);
                $subject = mb_substr($subject, 0, self::MAX_SUBJECT_LEN);
            }
        } else {
            if ($subject === '' || mb_strlen($subject) < 2) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Subject is required (at least 2 characters).'], 400);
            }
            if (mb_strlen($subject) > self::MAX_SUBJECT_LEN) {
                AuthMiddleware::jsonResponse([
                    'ok'  => false,
                    'msg' => 'Subject cannot exceed ' . self::MAX_SUBJECT_LEN . ' characters.',
                ], 400);
            }
        }

        $scheduleDoc = null;
        if ($scheduleId !== '') {
            $scheduleDoc = Schedule::findById($scheduleId);
            if (!$scheduleDoc) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Referenced schedule does not exist.'], 404);
            }
            if ($instructorId === '' && $receiverId === '' && !$targetUser) {
                $instructorId = (string) ($scheduleDoc['instructorId'] ?? '');
            }
        }

        if (!$targetUser) {
            if ($receiverId !== '') {
                $targetUser = User::findById($receiverId);
            } elseif ($instructorId !== '') {
                $instDoc = Instructor::findById($instructorId);
                if (!$instDoc) {
                    AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Selected instructor does not exist.'], 404);
                }
                $targetUser = User::findByFacultyProfileId($instDoc['id']);
                if (!$targetUser && !empty($instDoc['email'])) {
                    $byEmail = User::findByEmail($instDoc['email']);
                    if ($byEmail && $byEmail['role'] === ROLES['INSTRUCTOR']) {
                        $targetUser = $byEmail;
                    }
                }
            }
        }

        if (!$targetUser) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Recipient account not found.'], 404);
        }

        $permErr = self::checkPermission($user, $targetUser);
        if ($permErr !== null) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => $permErr], 403);
        }

        $created = Message::create([
            'senderId'   => $user['id'],
            'receiverId' => $targetUser['id'],
            'scheduleId' => $scheduleDoc ? $scheduleDoc['id'] : null,
            'parentId'   => $resolvedParentId,
            'subject'    => $subject,
            'body'       => $msgBody,
        ]);

        if ($user['role'] === ROLES['ADMIN']) {
            AuditLog::record($user, 'send_message', 'message', $created['id'], "Sent message to {$targetUser['name']} ({$targetUser['role']}): {$subject}");
        }

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $created,
            'msg'  => $resolvedParentId ? "Reply sent to {$targetUser['name']}." : "Message sent to {$targetUser['name']}.",
        ], 201);
    }

    public static function markRead(array $user, string $id): void
    {
        $msg = Message::findById($id);
        if (!$msg) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Message not found.'], 404);
        }

        $rootId = $msg['parentId'] ? (int) $msg['parentId'] : (int) $msg['id'];
        $root = $msg['parentId'] ? Message::findById($rootId) : $msg;
        $isParticipant = $root && (
            (string) $root['senderId'] === (string) $user['id']
            || (string) $root['receiverId'] === (string) $user['id']
        );
        if (!$isParticipant) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Access denied.'], 403);
        }

        Message::markAsRead($rootId, (int) $user['id']);
        AuthMiddleware::jsonResponse([
            'ok'          => true,
            'unreadCount' => Message::unreadCount((int) $user['id']),
            'msg'         => 'Conversation marked as read.',
        ]);
    }
}
