<?php

class MessageController
{
    public static function list(array $user): void
    {
        if ($user['role'] === ROLES['INSTRUCTOR']) {
            $items = Message::findForReceiver($user['id']);
            $unread = Message::unreadCount($user['id']);
            AuthMiddleware::jsonResponse([
                'ok'          => true,
                'items'       => $items,
                'unreadCount' => $unread,
            ]);
        }

        if ($user['role'] === ROLES['ADMIN']) {
            $items = Message::findForSender($user['id']);
            AuthMiddleware::jsonResponse([
                'ok'          => true,
                'items'       => $items,
                'unreadCount' => 0,
            ]);
        }

        AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Access denied.'], 403);
    }

    public static function unreadCount(array $user): void
    {
        if ($user['role'] !== ROLES['INSTRUCTOR']) {
            AuthMiddleware::jsonResponse(['ok' => true, 'unreadCount' => 0]);
        }
        AuthMiddleware::jsonResponse([
            'ok'          => true,
            'unreadCount' => Message::unreadCount($user['id']),
        ]);
    }

    public static function create(array $user): void
    {
        $body = AuthMiddleware::readJsonBody();
        $instructorId = trim((string) ($body['instructorId'] ?? ''));
        $receiverId   = trim((string) ($body['receiverId'] ?? ''));
        $scheduleId   = trim((string) ($body['scheduleId'] ?? ''));
        $subject      = trim((string) ($body['subject'] ?? ''));
        $msgBody      = trim((string) ($body['body'] ?? ''));

        if ($subject === '' || $msgBody === '') {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Subject and message body are required.'], 400);
        }

        $scheduleDoc = null;
        if ($scheduleId !== '') {
            $scheduleDoc = Schedule::findById($scheduleId);
            if (!$scheduleDoc) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Referenced schedule does not exist.'], 404);
            }
            if ($instructorId === '' && $receiverId === '') {
                $instructorId = (string) ($scheduleDoc['instructorId'] ?? '');
            }
        }

        $targetUser = null;
        if ($receiverId !== '') {
            $candidate = User::findById($receiverId);
            if ($candidate && $candidate['role'] === ROLES['INSTRUCTOR']) {
                $targetUser = $candidate;
            }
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

        if (!$targetUser) {
            AuthMiddleware::jsonResponse([
                'ok'  => false,
                'msg' => 'Selected instructor does not have a registered user account yet.',
            ], 400);
        }

        $created = Message::create([
            'senderId'   => $user['id'],
            'receiverId' => $targetUser['id'],
            'scheduleId' => $scheduleDoc ? $scheduleDoc['id'] : null,
            'subject'    => $subject,
            'body'       => $msgBody,
        ]);

        AuditLog::record($user, 'send_message', 'message', $created['id'], "Sent message to {$targetUser['name']}: {$subject}");

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $created,
            'msg'  => "Message sent to {$targetUser['name']}.",
        ], 201);
    }

    public static function markRead(array $user, string $id): void
    {
        $msg = Message::findById($id);
        if (!$msg) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Message not found.'], 404);
        }
        if ($msg['receiverId'] !== (string) $user['id']) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Access denied.'], 403);
        }

        Message::markAsRead($msg['id'], $user['id']);
        AuthMiddleware::jsonResponse([
            'ok'          => true,
            'unreadCount' => Message::unreadCount($user['id']),
            'msg'         => 'Message marked as read.',
        ]);
    }
}
