<?php

class PlanController
{
    public static function list(array $user): void
    {
        $activeSem = Semester::findActive();
        $filter = [];

        if ($user['role'] === ROLES['STUDENT']) {
            // Students ONLY see published plans of their own faculty for the active semester
            $filter['facultyId']   = !empty($user['facultyId']) ? (int) $user['facultyId'] : -1;
            $filter['semesterId']  = $activeSem ? (int) $activeSem['id'] : -1;
            $filter['isPublished'] = true;
        } elseif ($user['role'] === ROLES['INSTRUCTOR']) {
            $filter['facultyId']  = !empty($user['facultyId']) ? (int) $user['facultyId'] : -1;
            $filter['semesterId'] = $activeSem ? (int) $activeSem['id'] : -1;
        } else {
            // Admin can filter by faculty & semester
            if (!empty($_GET['facultyId']) && ctype_digit((string) $_GET['facultyId'])) {
                $filter['facultyId'] = (int) $_GET['facultyId'];
            }
            if (!empty($_GET['semesterId']) && ctype_digit((string) $_GET['semesterId'])) {
                $filter['semesterId'] = (int) $_GET['semesterId'];
            } elseif ($activeSem) {
                $filter['semesterId'] = (int) $activeSem['id'];
            }
        }

        AuthMiddleware::jsonResponse([
            'ok'             => true,
            'activeSemester' => $activeSem,
            'items'          => SchedulePlan::findAll($filter, true),
        ]);
    }

    public static function create(array $admin): void
    {
        $body        = AuthMiddleware::readJsonBody();
        $facultyId   = trim((string) ($body['facultyId'] ?? ''));
        $semesterId  = trim((string) ($body['semesterId'] ?? ''));
        $name        = trim((string) ($body['name'] ?? ''));
        $description = trim((string) ($body['description'] ?? ''));
        $isPublished = !empty($body['isPublished']);

        if ($semesterId === '') {
            $active = Semester::findActive();
            $semesterId = $active ? $active['id'] : '';
        }

        if ($facultyId === '' || $semesterId === '' || $name === '') {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Faculty, semester, and plan name are required.'], 400);
        }
        if (!Faculty::findById($facultyId)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Selected faculty does not exist.'], 400);
        }
        if (!Semester::findById($semesterId)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Selected semester does not exist.'], 400);
        }

        $plan = SchedulePlan::create([
            'facultyId'   => $facultyId,
            'semesterId'  => $semesterId,
            'name'        => $name,
            'description' => $description,
            'isPublished' => $isPublished,
        ]);

        AuditLog::record($admin, 'create_plan', 'plan', $plan['id'], "Created plan '{$plan['name']}' for {$plan['facultyName']} ({$plan['semesterName']})");

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $plan,
            'msg'  => "Plan '{$plan['name']}' created.",
        ], 201);
    }

    public static function update(array $admin, string $id): void
    {
        $plan = SchedulePlan::findById($id, false);
        if (!$plan) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Plan not found.'], 404);
        }

        $body = AuthMiddleware::readJsonBody();
        $updates = [];
        if (array_key_exists('name', $body)) {
            $n = trim((string) $body['name']);
            if ($n === '') {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Plan name cannot be empty.'], 400);
            }
            $updates['name'] = $n;
        }
        if (array_key_exists('description', $body)) {
            $updates['description'] = trim((string) $body['description']);
        }
        if (array_key_exists('isPublished', $body)) {
            $updates['isPublished'] = !empty($body['isPublished']);
        }

        $updated = SchedulePlan::updateById($plan['id'], $updates);
        AuditLog::record($admin, 'update_plan', 'plan', $updated['id'], "Updated plan '{$updated['name']}'");

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $updated,
            'msg'  => "Plan '{$updated['name']}' updated.",
        ]);
    }

    public static function togglePublish(array $admin, string $id): void
    {
        $plan = SchedulePlan::findById($id, true);
        if (!$plan) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Plan not found.'], 404);
        }

        $body = AuthMiddleware::readJsonBody();
        $publish = array_key_exists('isPublished', $body)
            ? !empty($body['isPublished'])
            : !$plan['isPublished'];

        if ($publish && count($plan['items']) === 0) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Add at least one lecture before publishing this plan.'], 400);
        }

        $updated = SchedulePlan::updateById($plan['id'], ['isPublished' => $publish]);
        $verb = $publish ? 'Published' : 'Unpublished';
        AuditLog::record($admin, $publish ? 'publish_plan' : 'unpublish_plan', 'plan', $updated['id'], "{$verb} plan '{$updated['name']}'");

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $updated,
            'msg'  => "{$verb} plan '{$updated['name']}'.",
        ]);
    }

    public static function duplicate(array $admin, string $id): void
    {
        $source = SchedulePlan::findById($id, false);
        if (!$source) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Plan not found.'], 404);
        }

        $body = AuthMiddleware::readJsonBody();
        $newName = trim((string) ($body['name'] ?? ''));
        if ($newName === '') {
            $newName = $source['name'] . ' (Copy ' . date('His') . ')';
        }

        $copy = SchedulePlan::duplicate($source['id'], $newName);
        AuditLog::record($admin, 'duplicate_plan', 'plan', $copy['id'], "Duplicated '{$source['name']}' as '{$copy['name']}'");

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $copy,
            'msg'  => "Plan duplicated as '{$copy['name']}'.",
        ], 201);
    }

    public static function remove(array $admin, string $id): void
    {
        $plan = SchedulePlan::findById($id, false);
        if (!$plan) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Plan not found.'], 404);
        }
        if ($plan['chosenCount'] > 0) {
            AuthMiddleware::jsonResponse([
                'ok'  => false,
                'msg' => "Cannot delete '{$plan['name']}' because {$plan['chosenCount']} student(s) have already chosen it.",
            ], 400);
        }

        SchedulePlan::deleteById($plan['id']);
        AuditLog::record($admin, 'delete_plan', 'plan', $plan['id'], "Deleted plan '{$plan['name']}'");

        AuthMiddleware::jsonResponse(['ok' => true, 'msg' => "Plan '{$plan['name']}' deleted."]);
    }

    public static function addItem(array $admin, string $planId): void
    {
        $plan = SchedulePlan::findById($planId, true);
        if (!$plan) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Plan not found.'], 404);
        }

        $body = AuthMiddleware::readJsonBody();

        // Mode A: attach an existing schedule_id
        if (!empty($body['scheduleId'])) {
            $sched = Schedule::findById($body['scheduleId']);
            if (!$sched) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Selected lecture does not exist.'], 404);
            }
            if ((string) $sched['facultyId'] !== (string) $plan['facultyId']) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Lecture must belong to the same faculty as the plan.'], 400);
            }
            if (!empty($sched['semesterId']) && (string) $sched['semesterId'] !== (string) $plan['semesterId']) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Lecture belongs to a different semester.'], 400);
            }

            $overlap = SchedulePlan::findOverlapInPlan(
                $plan['id'],
                $sched['day'],
                (int) $sched['startMinutes'],
                (int) $sched['endMinutes'],
                (int) $sched['id']
            );
            if ($overlap) {
                AuthMiddleware::jsonResponse([
                    'ok'  => false,
                    'msg' => "Time overlap inside plan: {$overlap['course']} is already scheduled on {$overlap['day']} {$overlap['startTime']}–{$overlap['endTime']}.",
                ], 409);
            }

            SchedulePlan::addItem($plan['id'], $sched['id']);
            AuditLog::record($admin, 'plan_add_lecture', 'plan', $plan['id'], "Added lecture #{$sched['id']} ({$sched['course']}) to plan '{$plan['name']}'");

            AuthMiddleware::jsonResponse([
                'ok'   => true,
                'item' => SchedulePlan::findById($plan['id'], true),
                'msg'  => 'Lecture added to plan.',
            ]);
        }

        // Mode B: create a brand-new lecture and attach it to this plan inside a transaction
        $courseId     = trim((string) ($body['courseId'] ?? ''));
        $instructorId = trim((string) ($body['instructorId'] ?? ''));
        $buildingId   = trim((string) ($body['buildingId'] ?? ''));
        $roomId       = trim((string) ($body['roomId'] ?? ''));
        $day          = trim((string) ($body['day'] ?? ''));
        $startTime    = trim((string) ($body['startTime'] ?? ''));
        $endTime      = trim((string) ($body['endTime'] ?? ''));

        if ($courseId === '' || $instructorId === '' || $buildingId === '' || $roomId === ''
            || $day === '' || $startTime === '' || $endTime === '') {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Please fill in all lecture fields.'], 400);
        }

        if (!in_array($day, DAYS, true)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Working days are Sunday through Thursday only.'], 400);
        }

        $timeRegex = '/^([01]\d|2[0-3]):[0-5]\d$/';
        if (!preg_match($timeRegex, $startTime) || !preg_match($timeRegex, $endTime)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Start and end time must be in HH:MM format.'], 400);
        }

        [$sh, $sm] = array_map('intval', explode(':', $startTime));
        [$eh, $em] = array_map('intval', explode(':', $endTime));
        $startMin  = $sh * 60 + $sm;
        $endMin    = $eh * 60 + $em;

        [$ush, $usm] = array_map('intval', explode(':', UNI_START_TIME));
        [$ueh, $uem] = array_map('intval', explode(':', UNI_END_TIME));
        if ($endMin <= $startMin) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'End time must be after start time.'], 400);
        }
        if ($startMin < ($ush * 60 + $usm) || $endMin > ($ueh * 60 + $uem)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Lecture times must be within university hours (7:00 AM – 6:00 PM).'], 400);
        }

        $facultyDoc    = Faculty::findById($plan['facultyId']);
        $courseDoc     = Course::findById($courseId);
        $instructorDoc = Instructor::findById($instructorId);
        $buildingDoc   = Building::findById($buildingId);
        $roomDoc       = Room::findById($roomId);

        if (!$facultyDoc || !$courseDoc || !$instructorDoc || !$buildingDoc || !$roomDoc) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'One or more selected references do not exist.'], 400);
        }
        if ((string) $courseDoc['facultyId'] !== (string) $plan['facultyId']) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Selected course does not belong to this plan\'s faculty.'], 400);
        }
        if ((string) $roomDoc['buildingId'] !== (string) $buildingDoc['id']) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Selected room does not belong to the selected building.'], 400);
        }

        $conflicts = [];

        $instConf = Schedule::findInstructorConflict([
            'semesterId'   => (int) $plan['semesterId'],
            'instructorId' => (int) $instructorDoc['id'],
            'day'          => $day,
            'startMinutes' => $startMin,
            'endMinutes'   => $endMin,
        ]);
        if ($instConf) {
            $conflicts[] = "{$instructorDoc['name']} already has a lecture on {$day} {$instConf['startTime']}–{$instConf['endTime']}.";
        }

        $roomConf = Schedule::findRoomConflict([
            'semesterId'   => (int) $plan['semesterId'],
            'roomId'       => (int) $roomDoc['id'],
            'buildingId'   => (int) $buildingDoc['id'],
            'day'          => $day,
            'startMinutes' => $startMin,
            'endMinutes'   => $endMin,
        ]);
        if ($roomConf) {
            $conflicts[] = "{$roomDoc['number']} ({$buildingDoc['name']}) is already booked on {$day} {$roomConf['startTime']}–{$roomConf['endTime']}.";
        }

        $planOverlap = SchedulePlan::findOverlapInPlan($plan['id'], $day, $startMin, $endMin);
        if ($planOverlap) {
            $conflicts[] = "Plan time overlap: {$planOverlap['course']} is already in this plan on {$day} {$planOverlap['startTime']}–{$planOverlap['endTime']}.";
        }

        if (!empty($conflicts)) {
            AuthMiddleware::jsonResponse([
                'ok'        => false,
                'msg'       => implode(' ', $conflicts),
                'conflicts' => $conflicts,
            ], 409);
        }

        $fmt12 = function (string $hhmm): string {
            [$h, $m] = explode(':', $hhmm);
            $hr = (int) $h;
            return ($hr % 12 ?: 12) . ":{$m} " . ($hr >= 12 ? 'PM' : 'AM');
        };

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $sched = Schedule::create([
                'semesterId'   => (int) $plan['semesterId'],
                'instructorId' => $instructorDoc['id'],
                'facultyId'    => $facultyDoc['id'],
                'courseId'     => $courseDoc['id'],
                'roomId'       => $roomDoc['id'],
                'buildingId'   => $buildingDoc['id'],
                'day'          => $day,
                'instructor'   => $instructorDoc['name'],
                'faculty'      => $facultyDoc['name'],
                'course'       => "{$courseDoc['code']} — {$courseDoc['name']}",
                'room'         => $roomDoc['number'],
                'building'     => $buildingDoc['name'],
                'startTime'    => $fmt12($startTime),
                'endTime'      => $fmt12($endTime),
                'startMinutes' => $startMin,
                'endMinutes'   => $endMin,
                'createdBy'    => $admin['id'],
            ]);
            SchedulePlan::addItem($plan['id'], $sched['id']);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        AuditLog::record($admin, 'plan_create_lecture', 'plan', $plan['id'], "Created lecture #{$sched['id']} ({$sched['course']}) in plan '{$plan['name']}'");

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => SchedulePlan::findById($plan['id'], true),
            'msg'  => 'Lecture created and added to plan!',
        ], 201);
    }

    public static function removeItem(array $admin, string $planId, string $scheduleId): void
    {
        $plan = SchedulePlan::findById($planId, false);
        if (!$plan) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Plan not found.'], 404);
        }

        SchedulePlan::removeItem($plan['id'], $scheduleId);
        AuditLog::record($admin, 'plan_remove_lecture', 'plan', $plan['id'], "Removed lecture #{$scheduleId} from plan '{$plan['name']}'");

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => SchedulePlan::findById($plan['id'], true),
            'msg'  => 'Lecture removed from plan.',
        ]);
    }

    public static function myPlan(array $student): void
    {
        $activeSem = Semester::findActive();
        if (!$activeSem) {
            AuthMiddleware::jsonResponse([
                'ok'             => true,
                'activeSemester' => null,
                'choice'         => null,
                'schedules'      => [],
                'availablePlans' => [],
            ]);
        }

        $choice = SchedulePlan::getStudentChoice((int) $student['id'], (int) $activeSem['id']);
        $schedules = $choice
            ? SchedulePlan::getStudentEffectiveSchedules((int) $student['id'], (int) $activeSem['id'])
            : [];

        $facId = !empty($student['facultyId']) ? (int) $student['facultyId'] : -1;
        $available = SchedulePlan::findAll([
            'facultyId'   => $facId,
            'semesterId'  => (int) $activeSem['id'],
            'isPublished' => true,
        ], true);

        AuthMiddleware::jsonResponse([
            'ok'             => true,
            'activeSemester' => $activeSem,
            'choice'         => $choice,
            'schedules'      => $schedules,
            'availablePlans' => $available,
        ]);
    }

    public static function choose(array $student): void
    {
        $activeSem = Semester::findActive();
        if (!$activeSem) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'No active semester is currently set.'], 400);
        }

        $body = AuthMiddleware::readJsonBody();
        $planId = trim((string) ($body['planId'] ?? ''));
        if ($planId === '' || !ctype_digit($planId)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Please select a valid schedule plan.'], 400);
        }

        $plan = SchedulePlan::findById((int) $planId, false);
        if (!$plan || !$plan['isPublished']) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Selected plan is not available.'], 404);
        }
        if ((string) $plan['facultyId'] !== (string) ($student['facultyId'] ?? '')) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'You can only choose a schedule plan from your own faculty.'], 403);
        }
        if ((string) $plan['semesterId'] !== (string) $activeSem['id']) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Selected plan does not belong to the active semester.'], 400);
        }

        $choice = SchedulePlan::choosePlan((int) $student['id'], (int) $activeSem['id'], (int) $plan['id']);
        if (!$choice) {
            AuthMiddleware::jsonResponse([
                'ok'  => false,
                'msg' => 'You have already chosen a schedule plan for this semester. Your selection is locked — submit a change request to the admin if you need a change.',
            ], 409);
        }

        AuthMiddleware::jsonResponse([
            'ok'     => true,
            'choice' => $choice,
            'msg'    => "Plan '{$plan['name']}' confirmed and locked for {$activeSem['name']}!",
        ], 201);
    }

    public static function downloadMyPdf(array $student): void
    {
        $activeSem = Semester::findActive();
        if (!$activeSem) {
            http_response_code(404);
            echo 'No active semester.';
            exit;
        }
        $choice = SchedulePlan::getStudentChoice((int) $student['id'], (int) $activeSem['id']);
        if (!$choice) {
            http_response_code(404);
            echo 'No schedule plan selected for this semester.';
            exit;
        }
        $schedules = SchedulePlan::getStudentEffectiveSchedules((int) $student['id'], (int) $activeSem['id']);
        $plan = $choice['plan'];

        $lines = [
            'SchedMS - Personal Class Schedule',
            '======================================================================',
            'Student: ' . ($student['name'] ?? $student['username']) . (!empty($student['studentId']) ? '  |  Student ID: ' . $student['studentId'] : ''),
            'Faculty: ' . ($plan['facultyName'] ?? ($student['faculty'] ?? '')) . '  |  Semester: ' . $activeSem['name'],
            'Plan:    ' . $plan['name'],
            'Generated: ' . date('Y-m-d H:i'),
            '----------------------------------------------------------------------',
            sprintf('%-10s %-19s %-28s %-18s %s', 'Day', 'Time', 'Course', 'Instructor', 'Location'),
            '----------------------------------------------------------------------',
        ];
        foreach ($schedules as $s) {
            $course = mb_strimwidth((string) ($s['course'] ?? ''), 0, 27, '..');
            $inst   = mb_strimwidth((string) ($s['instructor'] ?? ''), 0, 17, '..');
            $loc    = ($s['room'] ?? '') . ' (' . ($s['building'] ?? '') . ')';
            $lines[] = sprintf(
                '%-10s %-19s %-28s %-18s %s',
                $s['day'] ?? '',
                ($s['startTime'] ?? '') . ' - ' . ($s['endTime'] ?? ''),
                $course,
                $inst,
                $loc
            );
        }
        if (empty($schedules)) {
            $lines[] = 'No lectures scheduled in this plan.';
        }

        $pdf = self::buildMinimalPdf($lines);
        $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '_', ($student['studentId'] ?: $student['username']) . '_' . $activeSem['name']);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="SchedMS_' . $safeName . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        exit;
    }

    private static function buildMinimalPdf(array $lines): string
    {
        $esc = function (string $s): string {
            $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
            if ($ascii === false) {
                $ascii = preg_replace('/[^\x20-\x7E]/', '?', $s);
            }
            return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
        };

        // Landscape A4: 842 x 595 pt
        $content = "BT\n/F1 10 Tf\n40 555 Td\n15 TL\n";
        foreach ($lines as $idx => $line) {
            if ($idx === 0) {
                $content .= "/F1 15 Tf (" . $esc($line) . ") Tj T* /F1 9.5 Tf\n";
            } else {
                $content .= "(" . $esc($line) . ") Tj T*\n";
            }
        }
        $content .= "ET\n";

        $objects = [];
        $objects[1] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[2] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $objects[3] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n";
        $objects[4] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>\nendobj\n";
        $objects[5] = "5 0 obj\n<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream\nendobj\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objects as $num => $obj) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $obj;
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";
        return $pdf;
    }
}
