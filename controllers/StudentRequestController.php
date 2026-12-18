<?php

class StudentRequestController
{
    public static function list(array $user): void
    {
        $status = isset($_GET['status']) ? strtolower(trim((string) $_GET['status'])) : null;
        if ($user['role'] === ROLES['STUDENT']) {
            $items = StudentRequest::findAll((int) $user['id'], $status);
        } else {
            $items = StudentRequest::findAll(null, $status);
        }
        AuthMiddleware::jsonResponse(['ok' => true, 'items' => $items]);
    }

    public static function create(array $student): void
    {
        $activeSem = Semester::findActive();
        if (!$activeSem) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'No active semester is currently set.'], 400);
        }

        $choice = SchedulePlan::getStudentChoice((int) $student['id'], (int) $activeSem['id']);
        if (!$choice) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Please choose an initial schedule plan before requesting changes.'], 400);
        }

        $body   = AuthMiddleware::readJsonBody();
        $type   = strtolower(trim((string) ($body['type'] ?? '')));
        $reason = trim((string) ($body['reason'] ?? ''));

        if (!in_array($type, ['change_plan', 'change_course'], true)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Invalid request type.'], 400);
        }
        if ($reason === '' || mb_strlen($reason) < 3) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Please provide a reason for your change request.'], 400);
        }
        if (mb_strlen($reason) > 1000) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Reason cannot exceed 1000 characters.'], 400);
        }

        $facId = !empty($student['facultyId']) ? (int) $student['facultyId'] : -1;

        $payload = [
            'studentId'  => (int) $student['id'],
            'semesterId' => (int) $activeSem['id'],
            'type'       => $type,
            'reason'     => $reason,
        ];

        if ($type === 'change_plan') {
            $reqPlanId = trim((string) ($body['requestedPlanId'] ?? ''));
            $reqPlan = SchedulePlan::findById($reqPlanId, false);
            if (!$reqPlan || !$reqPlan['isPublished']) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Requested plan is not available.'], 404);
            }
            if ((int) $reqPlan['facultyId'] !== $facId || (int) $reqPlan['semesterId'] !== (int) $activeSem['id']) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'You can only request a published plan from your own faculty and active semester.'], 403);
            }
            if ((string) $reqPlan['id'] === (string) $choice['planId']) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'You are already enrolled in that plan.'], 400);
            }
            $payload['currentPlanId']   = (int) $choice['planId'];
            $payload['requestedPlanId'] = (int) $reqPlan['id'];
        } else {
            // change_course: swap one lecture in student's effective schedule with another lecture in their faculty
            $curSchedId = trim((string) ($body['currentScheduleId'] ?? ''));
            $reqSchedId = trim((string) ($body['requestedScheduleId'] ?? ''));
            if ($curSchedId === '' || $reqSchedId === '') {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Please select both the lecture to replace and the replacement lecture.'], 400);
            }
            if ($curSchedId === $reqSchedId) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Replacement lecture must be different from the current lecture.'], 400);
            }

            $effective = SchedulePlan::getStudentEffectiveSchedules((int) $student['id'], (int) $activeSem['id']);
            $effIds = array_map(fn($s) => (string) $s['id'], $effective);
            if (!in_array($curSchedId, $effIds, true)) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'The lecture you want to replace is not in your current schedule.'], 400);
            }

            $reqSched = Schedule::findById($reqSchedId);
            if (!$reqSched) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Requested lecture does not exist.'], 404);
            }
            if ((int) $reqSched['facultyId'] !== $facId) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Requested lecture must belong to your own faculty.'], 403);
            }
            if (!empty($reqSched['semesterId']) && (int) $reqSched['semesterId'] !== (int) $activeSem['id']) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Requested lecture belongs to a different semester.'], 400);
            }

            $payload['currentPlanId']       = (int) $choice['planId'];
            $payload['currentScheduleId']   = (int) $curSchedId;
            $payload['requestedScheduleId'] = (int) $reqSched['id'];
        }

        $created = StudentRequest::create($payload);
        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $created,
            'msg'  => 'Change request submitted for administrator review.',
        ], 201);
    }

    public static function decide(array $admin, string $id): void
    {
        $req = StudentRequest::findById($id);
        if (!$req) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Student request not found.'], 404);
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
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'A note explaining the reason is required when declining a request.'], 400);
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $summaryText = '';

            if ($decision === 'approved') {
                if ($req['type'] === 'change_plan') {
                    $newPlan = SchedulePlan::findById($req['requestedPlanId'], false);
                    if (!$newPlan) {
                        $pdo->rollBack();
                        AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Requested plan no longer exists.'], 404);
                    }
                    SchedulePlan::updateStudentChoice((int) $req['studentId'], (int) $req['semesterId'], (int) $newPlan['id']);
                    StudentRequest::clearOverrides((int) $req['studentId'], (int) $req['semesterId']);
                    $summaryText = "Your schedule plan has been changed to '{$newPlan['name']}' for {$req['semesterName']}.";
                } else {
                    $newSched = Schedule::findById($req['requestedScheduleId']);
                    if (!$newSched) {
                        $pdo->rollBack();
                        AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Requested lecture no longer exists.'], 404);
                    }

                    // Check overlap against the student's OTHER lectures (excluding the removed lecture)
                    $currentLectures = SchedulePlan::getStudentEffectiveSchedules((int) $req['studentId'], (int) $req['semesterId']);
                    foreach ($currentLectures as $lec) {
                        if ((string) $lec['id'] === (string) $req['currentScheduleId']) {
                            continue;
                        }
                        if ($lec['day'] === $newSched['day']
                            && (int) $lec['startMinutes'] < (int) $newSched['endMinutes']
                            && (int) $lec['endMinutes'] > (int) $newSched['startMinutes']) {
                            $pdo->rollBack();
                            AuthMiddleware::jsonResponse([
                                'ok'  => false,
                                'msg' => "Cannot approve: {$newSched['course']} ({$newSched['day']} {$newSched['startTime']}–{$newSched['endTime']}) overlaps with the student's existing lecture {$lec['course']} ({$lec['day']} {$lec['startTime']}–{$lec['endTime']}).",
                            ], 409);
                        }
                    }

                    StudentRequest::addOverride(
                        (int) $req['studentId'],
                        (int) $req['semesterId'],
                        (int) $req['currentScheduleId'],
                        (int) $newSched['id']
                    );
                    $summaryText = "Your course swap request was applied: replaced '{$req['currentLecture']}' with '{$req['requestedLecture']}'.";
                }
            }

            $decided = StudentRequest::markDecided((int) $req['id'], $decision, (int) $admin['id'], $note);

            $subj = $decision === 'approved'
                ? 'Schedule Change Request Approved'
                : 'Schedule Change Request Declined';
            $msgBody = $decision === 'approved'
                ? "Good news! Your request to " . ($req['type'] === 'change_plan' ? 'switch plans' : 'swap a course') . " has been approved.\n{$summaryText}"
                : "Your request to " . ($req['type'] === 'change_plan' ? 'switch plans' : 'swap a course') . " was declined.";
            if ($note !== '') {
                $msgBody .= "\n\nAdmin note: {$note}";
            }

            Message::create([
                'senderId'   => (int) $admin['id'],
                'receiverId' => (int) $req['studentId'],
                'scheduleId' => $req['requestedScheduleId'] ? (int) $req['requestedScheduleId'] : null,
                'subject'    => $subj,
                'body'       => $msgBody,
            ]);

            AuditLog::record(
                $admin,
                $decision === 'approved' ? 'approve_student_request' : 'reject_student_request',
                'student_request',
                $req['id'],
                ucfirst($decision) . " student {$req['type']} request #{$req['id']} from {$req['studentName']}"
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
                ? 'Student request approved, schedule updated, and student notified.'
                : 'Student request declined and student notified.',
        ]);
    }
}
