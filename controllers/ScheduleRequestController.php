<?php

class ScheduleRequestController
{
    private static function toMinutes(string $hhmm): int
    {
        [$h, $m] = array_map('intval', explode(':', $hhmm));
        return $h * 60 + $m;
    }

    private static function formatTime12(string $hhmm): string
    {
        [$h, $m] = explode(':', $hhmm);
        $hr = (int) $h;
        return ($hr % 12 ?: 12) . ":{$m} " . ($hr >= 12 ? 'PM' : 'AM');
    }

    private static function computeConflicts(array $params, ?int $excludeScheduleId = null): array
    {
        $conflicts = [];
        $instConf = Schedule::findInstructorConflict($params, $excludeScheduleId);
        if ($instConf) {
            $conflicts[] = "Instructor conflict: you already have {$instConf['course']} on {$params['day']} {$instConf['startTime']}–{$instConf['endTime']}.";
        }
        $roomConf = Schedule::findRoomConflict($params, $excludeScheduleId);
        if ($roomConf) {
            $conflicts[] = "Room conflict: {$roomConf['room']} ({$roomConf['building']}) is already booked on {$params['day']} {$roomConf['startTime']}–{$roomConf['endTime']} by {$roomConf['instructor']}.";
        }
        return $conflicts;
    }

    public static function list(array $user): void
    {
        $status = isset($_GET['status']) ? strtolower(trim((string) $_GET['status'])) : null;
        if ($user['role'] === ROLES['INSTRUCTOR']) {
            $instId = !empty($user['facultyProfileId']) ? (int) $user['facultyProfileId'] : -1;
            $items = ScheduleRequest::findAll($instId, $status);
        } else {
            $items = ScheduleRequest::findAll(null, $status);
        }
        AuthMiddleware::jsonResponse(['ok' => true, 'items' => $items]);
    }

    public static function checkConflicts(array $instructorUser): void
    {
        $instId = !empty($instructorUser['facultyProfileId']) ? (int) $instructorUser['facultyProfileId'] : 0;
        if ($instId <= 0) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Instructor profile not linked.'], 400);
        }

        $body       = AuthMiddleware::readJsonBody();
        $day        = trim((string) ($body['day'] ?? ''));
        $startTime  = trim((string) ($body['startTime'] ?? ''));
        $endTime    = trim((string) ($body['endTime'] ?? ''));
        $buildingId = trim((string) ($body['buildingId'] ?? ''));
        $roomId     = trim((string) ($body['roomId'] ?? ''));
        $scheduleId = !empty($body['scheduleId']) && is_numeric($body['scheduleId']) ? (int) $body['scheduleId'] : null;

        if (!in_array($day, DAYS, true) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $startTime)
            || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $endTime) || !$buildingId || !$roomId) {
            AuthMiddleware::jsonResponse(['ok' => true, 'conflicts' => []]);
        }

        $startMin = self::toMinutes($startTime);
        $endMin   = self::toMinutes($endTime);
        if ($endMin <= $startMin) {
            AuthMiddleware::jsonResponse(['ok' => true, 'conflicts' => ['End time must be after start time.']]);
        }

        $activeSem = Semester::findActive();
        $conflicts = self::computeConflicts([
            'semesterId'   => $activeSem ? (int) $activeSem['id'] : null,
            'instructorId' => $instId,
            'buildingId'   => (int) $buildingId,
            'roomId'       => (int) $roomId,
            'day'          => $day,
            'startMinutes' => $startMin,
            'endMinutes'   => $endMin,
        ], $scheduleId);

        AuthMiddleware::jsonResponse(['ok' => true, 'conflicts' => $conflicts]);
    }

    public static function create(array $instructorUser): void
    {
        $instId = !empty($instructorUser['facultyProfileId']) ? (int) $instructorUser['facultyProfileId'] : 0;
        if ($instId <= 0) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Your account is not linked to an instructor profile.'], 400);
        }

        $body   = AuthMiddleware::readJsonBody();
        $type   = strtolower(trim((string) ($body['type'] ?? '')));
        $reason = trim((string) ($body['reason'] ?? ''));

        if (!in_array($type, ['create', 'edit', 'delete'], true)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Invalid request type.'], 400);
        }
        if ($reason === '' || mb_strlen($reason) < 3) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Please provide a reason for your request.'], 400);
        }
        if (mb_strlen($reason) > 1000) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Reason cannot exceed 1000 characters.'], 400);
        }

        $activeSem = Semester::findActive();
        $semesterId = $activeSem ? (int) $activeSem['id'] : null;

        // Verify ownership for edit / delete
        $scheduleId = null;
        if ($type === 'edit' || $type === 'delete') {
            $sid = trim((string) ($body['scheduleId'] ?? ''));
            $sched = Schedule::findById($sid);
            if (!$sched) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Selected lecture does not exist.'], 404);
            }
            if ((int) $sched['instructorId'] !== $instId) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'You can only request changes for your own lectures.'], 403);
            }
            $scheduleId = (int) $sched['id'];
            if (!empty($sched['semesterId'])) {
                $semesterId = (int) $sched['semesterId'];
            }
        }

        $payload = [
            'semesterId'   => $semesterId,
            'instructorId' => $instId,
            'userId'       => (int) $instructorUser['id'],
            'type'         => $type,
            'scheduleId'   => $scheduleId,
            'reason'       => $reason,
        ];

        $warnings = [];
        if ($type === 'create' || $type === 'edit') {
            $courseId   = trim((string) ($body['courseId'] ?? ''));
            $buildingId = trim((string) ($body['buildingId'] ?? ''));
            $roomId     = trim((string) ($body['roomId'] ?? ''));
            $day        = trim((string) ($body['day'] ?? ''));
            $startTime  = trim((string) ($body['startTime'] ?? ''));
            $endTime    = trim((string) ($body['endTime'] ?? ''));

            if ($courseId === '' || $buildingId === '' || $roomId === '' || $day === '' || $startTime === '' || $endTime === '') {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'All proposed schedule fields are required.'], 400);
            }

            // Enforce instructor teaches this course!
            $teachingCourses = Instructor::getCourses($instId);
            $teachingIds = array_map(fn($c) => (string) $c['id'], $teachingCourses);
            if (!in_array((string) $courseId, $teachingIds, true)) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'You can only submit requests for courses assigned to you.'], 403);
            }

            if (!in_array($day, DAYS, true)) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Working days are Sunday through Thursday only.'], 400);
            }
            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $startTime) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $endTime)) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Start and end time must be in HH:MM format.'], 400);
            }

            $startMin = self::toMinutes($startTime);
            $endMin   = self::toMinutes($endTime);
            if ($endMin <= $startMin) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'End time must be after start time.'], 400);
            }
            if ($startMin < self::toMinutes(UNI_START_TIME) || $endMin > self::toMinutes(UNI_END_TIME)) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Times must be within university hours (7:00 AM – 6:00 PM).'], 400);
            }

            $buildingDoc = Building::findById($buildingId);
            $roomDoc     = Room::findById($roomId);
            if (!$buildingDoc || !$roomDoc || (string) $roomDoc['buildingId'] !== (string) $buildingDoc['id']) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Selected room does not belong to the selected building.'], 400);
            }

            $payload['courseId']     = (int) $courseId;
            $payload['buildingId']   = (int) $buildingId;
            $payload['roomId']       = (int) $roomId;
            $payload['day']          = $day;
            $payload['startTime']    = self::formatTime12($startTime);
            $payload['endTime']      = self::formatTime12($endTime);
            $payload['startMinutes'] = $startMin;
            $payload['endMinutes']   = $endMin;

            $warnings = self::computeConflicts([
                'semesterId'   => $semesterId,
                'instructorId' => $instId,
                'buildingId'   => (int) $buildingId,
                'roomId'       => (int) $roomId,
                'day'          => $day,
                'startMinutes' => $startMin,
                'endMinutes'   => $endMin,
            ], $scheduleId);
        }

        $req = ScheduleRequest::create($payload);

        AuthMiddleware::jsonResponse([
            'ok'       => true,
            'item'     => $req,
            'warnings' => $warnings,
            'msg'      => 'Schedule request submitted for administrator review.',
        ], 201);
    }

    public static function decide(array $admin, string $id): void
    {
        $req = ScheduleRequest::findById($id);
        if (!$req) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Request not found.'], 404);
        }
        if ($req['status'] !== 'pending') {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'This request has already been decided.'], 400);
        }

        $body     = AuthMiddleware::readJsonBody();
        $decision = strtolower(trim((string) ($body['decision'] ?? '')));
        $note     = trim((string) ($body['adminNote'] ?? ''));

        if (!in_array($decision, ['approved', 'rejected'], true)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Decision must be approved or rejected.'], 400);
        }
        if ($decision === 'rejected' && $note === '') {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'A note explaining the reason is required when rejecting a request.'], 400);
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $affectedStudentIds = [];
            $appliedScheduleId  = $req['scheduleId'] ? (int) $req['scheduleId'] : null;
            $changeSummary      = '';

            if ($decision === 'approved') {
                if ($req['type'] === 'create' || $req['type'] === 'edit') {
                    $prop = $req['proposed'];
                    $excludeId = $req['type'] === 'edit' ? (int) $req['scheduleId'] : null;

                    // Final conflict check at approval time!
                    $conflicts = self::computeConflicts([
                        'semesterId'   => $req['semesterId'] ? (int) $req['semesterId'] : null,
                        'instructorId' => (int) $req['instructorId'],
                        'buildingId'   => (int) $prop['buildingId'],
                        'roomId'       => (int) $prop['roomId'],
                        'day'          => $prop['day'],
                        'startMinutes' => (int) $prop['startMinutes'],
                        'endMinutes'   => (int) $prop['endMinutes'],
                    ], $excludeId);

                    if (!empty($conflicts)) {
                        $pdo->rollBack();
                        AuthMiddleware::jsonResponse([
                            'ok'        => false,
                            'msg'       => 'Cannot approve due to schedule conflict: ' . implode(' ', $conflicts),
                            'conflicts' => $conflicts,
                        ], 409);
                    }

                    $instDoc = Instructor::findById($req['instructorId']);
                    $crsDoc  = Course::findById($prop['courseId']);
                    $facDoc  = $crsDoc ? Faculty::findById($crsDoc['facultyId']) : null;
                    $bldDoc  = Building::findById($prop['buildingId']);
                    $rmDoc   = Room::findById($prop['roomId']);

                    if (!$instDoc || !$crsDoc || !$facDoc || !$bldDoc || !$rmDoc) {
                        $pdo->rollBack();
                        AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Referenced course, instructor, building, or room no longer exists.'], 400);
                    }

                    $schedPayload = [
                        'semesterId'   => $req['semesterId'] ? (int) $req['semesterId'] : null,
                        'instructorId' => (int) $instDoc['id'],
                        'facultyId'    => (int) $facDoc['id'],
                        'courseId'     => (int) $crsDoc['id'],
                        'roomId'       => (int) $rmDoc['id'],
                        'buildingId'   => (int) $bldDoc['id'],
                        'day'          => $prop['day'],
                        'instructor'   => $instDoc['name'],
                        'faculty'      => $facDoc['name'],
                        'course'       => "{$crsDoc['code']} — {$crsDoc['name']}",
                        'room'         => $rmDoc['number'],
                        'building'     => $bldDoc['name'],
                        'startTime'    => $prop['startTime'],
                        'endTime'      => $prop['endTime'],
                        'startMinutes' => (int) $prop['startMinutes'],
                        'endMinutes'   => (int) $prop['endMinutes'],
                        'createdBy'    => (int) $admin['id'],
                    ];

                    if ($req['type'] === 'create') {
                        $created = Schedule::create($schedPayload);
                        $appliedScheduleId = (int) $created['id'];
                        $changeSummary = "Created lecture {$created['course']} on {$created['day']} {$created['startTime']}–{$created['endTime']} in {$created['room']} ({$created['building']}).";
                    } else {
                        $existing = Schedule::findById($req['scheduleId']);
                        if (!$existing) {
                            $pdo->rollBack();
                            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Target lecture no longer exists.'], 404);
                        }
                        $affectedStudentIds = SchedulePlan::getStudentIdsBySchedule($existing['id']);
                        $updated = Schedule::updateById($existing['id'], $schedPayload);
                        $appliedScheduleId = (int) $updated['id'];
                        $changeSummary = "Updated lecture {$updated['course']} to {$updated['day']} {$updated['startTime']}–{$updated['endTime']} in {$updated['room']} ({$updated['building']}).";
                    }
                } elseif ($req['type'] === 'delete') {
                    $existing = Schedule::findById($req['scheduleId']);
                    if (!$existing) {
                        $pdo->rollBack();
                        AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Target lecture no longer exists.'], 404);
                    }
                    $affectedStudentIds = SchedulePlan::getStudentIdsBySchedule($existing['id']);
                    $changeSummary = "Cancelled lecture {$existing['course']} ({$existing['day']} {$existing['startTime']}–{$existing['endTime']}).";
                    Schedule::deleteById($existing['id']);
                    $appliedScheduleId = null;
                }
            }

            $decided = ScheduleRequest::markDecided((int) $req['id'], $decision, (int) $admin['id'], $note);

            // Notify instructor automatically
            $subj = $decision === 'approved'
                ? 'Schedule Request Approved'
                : 'Schedule Request Declined';
            $msgBody = $decision === 'approved'
                ? "Your {$req['type']} schedule request has been approved.\n{$changeSummary}"
                : "Your {$req['type']} schedule request was declined.";
            if ($note !== '') {
                $msgBody .= "\n\nAdmin note: {$note}";
            }

            Message::create([
                'senderId'   => (int) $admin['id'],
                'receiverId' => (int) $req['userId'],
                'scheduleId' => $appliedScheduleId,
                'subject'    => $subj,
                'body'       => $msgBody,
            ]);

            // Notify affected students if lecture belonged to any plan
            if ($decision === 'approved' && !empty($affectedStudentIds)) {
                foreach ($affectedStudentIds as $stuUserId) {
                    Message::create([
                        'senderId'   => (int) $admin['id'],
                        'receiverId' => (int) $stuUserId,
                        'scheduleId' => $appliedScheduleId,
                        'subject'    => 'Schedule Update in Your Plan',
                        'body'       => "A lecture in your schedule plan was updated by administration:\n{$changeSummary}"
                            . ($note !== '' ? "\n\nNote: {$note}" : ''),
                    ]);
                }
            }

            AuditLog::record(
                $admin,
                $decision === 'approved' ? 'approve_schedule_request' : 'reject_schedule_request',
                'schedule_request',
                $req['id'],
                ucfirst($decision) . " {$req['type']} request #{$req['id']} from {$req['instructorName']}"
            );

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $decided,
            'msg'  => $decision === 'approved'
                ? 'Request approved, schedule updated, and notifications sent.'
                : 'Request declined and instructor notified.',
        ]);
    }
}
