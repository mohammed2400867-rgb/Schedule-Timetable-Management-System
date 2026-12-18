<?php

class ScheduleController
{
    private static function toMinutes(string $hhmm): int
    {
        [$h, $m] = array_map('intval', explode(':', $hhmm));
        return $h * 60 + $m;
    }

    private static function formatTime12(string $hhmm): string
    {
        if ($hhmm === '') {
            return '';
        }
        [$h, $m] = explode(':', $hhmm);
        $hr = (int) $h;
        $ampm = $hr >= 12 ? 'PM' : 'AM';
        $hr12 = $hr % 12 ?: 12;
        return "{$hr12}:{$m} {$ampm}";
    }

    public static function list(array $user): void
    {
        $filter = [];

        $activeSem = class_exists('Semester') ? Semester::findActive() : null;
        if ($activeSem) {
            $filter['semesterId'] = (int) $activeSem['id'];
        }

        if (!empty($_GET['day']) && in_array($_GET['day'], DAYS, true)) {
            $filter['day'] = $_GET['day'];
        }

        if ($user['role'] === ROLES['INSTRUCTOR']) {
            // Instructors see ONLY their own lectures within their own faculty (any requested facultyId is ignored)
            $filter['instructorId'] = !empty($user['facultyProfileId']) ? (int) $user['facultyProfileId'] : -1;
            $filter['facultyId']    = !empty($user['facultyId']) ? (int) $user['facultyId'] : -1;
        } elseif ($user['role'] === ROLES['STUDENT']) {
            // If student has a chosen plan for the active semester, return their effective plan schedules (with overrides)
            if ($activeSem && class_exists('SchedulePlan') && empty($_GET['allFaculty'])) {
                $choice = SchedulePlan::getStudentChoice((int) $user['id'], (int) $activeSem['id']);
                if ($choice) {
                    $items = SchedulePlan::getStudentEffectiveSchedules((int) $user['id'], (int) $activeSem['id']);
                    if (!empty($filter['day'])) {
                        $items = array_values(array_filter($items, fn($s) => $s['day'] === $filter['day']));
                    }
                    AuthMiddleware::jsonResponse(['ok' => true, 'items' => $items]);
                }
            }
            // Otherwise students see ONLY schedules belonging to their own faculty (any requested facultyId is ignored)
            $filter['facultyId'] = !empty($user['facultyId']) ? (int) $user['facultyId'] : -1;
            if (!empty($_GET['instructorId'])) {
                $filter['instructorId'] = $_GET['instructorId'];
            }
            if (!empty($_GET['courseId'])) {
                $filter['courseId'] = $_GET['courseId'];
            }
        } else {
            // Admin sees everything with full filtering
            if (!empty($_GET['facultyId'])) {
                $filter['facultyId'] = $_GET['facultyId'];
            }
            if (!empty($_GET['instructorId'])) {
                $filter['instructorId'] = $_GET['instructorId'];
            }
            if (!empty($_GET['courseId'])) {
                $filter['courseId'] = $_GET['courseId'];
            }
        }

        $items = Schedule::findAll($filter);
        AuthMiddleware::jsonResponse(['ok' => true, 'items' => $items]);
    }

    public static function stats(): void
    {
        AuthMiddleware::jsonResponse([
            'ok'    => true,
            'stats' => [
                'faculties'   => Faculty::count(),
                'courses'     => Course::count(),
                'instructors' => Instructor::count(),
                'rooms'       => Room::count(),
                'buildings'   => Building::count(),
                'schedules'   => Schedule::count(),
            ],
        ]);
    }

    private static function validateAndBuildPayload(array $body, ?int $excludeId = null): array
    {
        $facultyId    = trim((string) ($body['facultyId'] ?? ''));
        $courseId     = trim((string) ($body['courseId'] ?? ''));
        $instructorId = trim((string) ($body['instructorId'] ?? ''));
        $roomId       = trim((string) ($body['roomId'] ?? ''));
        $buildingId   = trim((string) ($body['buildingId'] ?? ''));
        $startTime    = trim((string) ($body['startTime'] ?? ''));
        $endTime      = trim((string) ($body['endTime'] ?? ''));
        $day          = trim((string) ($body['day'] ?? ''));

        if ($facultyId === '' || $courseId === '' || $instructorId === '' || $roomId === ''
            || $buildingId === '' || $startTime === '' || $endTime === '' || $day === '') {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Please fill in all required fields.'], 400);
        }

        if ($day === 'Friday' || $day === 'Saturday') {
            AuthMiddleware::jsonResponse([
                'ok'  => false,
                'msg' => "{$day} is a holiday. Please select a working day (Sunday through Thursday).",
            ], 400);
        }

        if (!in_array($day, DAYS, true)) {
            AuthMiddleware::jsonResponse([
                'ok'  => false,
                'msg' => 'Invalid day selected. Working days are Sunday through Thursday.',
            ], 400);
        }

        $timeRegex = '/^([01]\d|2[0-3]):[0-5]\d$/';
        if (!preg_match($timeRegex, $startTime) || !preg_match($timeRegex, $endTime)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Start and end time must be in HH:MM format.'], 400);
        }

        $startMinutes = self::toMinutes($startTime);
        $endMinutes   = self::toMinutes($endTime);
        $uniStartMin  = self::toMinutes(UNI_START_TIME);
        $uniEndMin    = self::toMinutes(UNI_END_TIME);

        if ($endMinutes <= $startMinutes) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'End time must be after start time.'], 400);
        }

        if ($startMinutes < $uniStartMin || $endMinutes > $uniEndMin) {
            AuthMiddleware::jsonResponse([
                'ok'  => false,
                'msg' => 'Lecture times must be within university hours ('
                    . self::formatTime12(UNI_START_TIME) . ' to ' . self::formatTime12(UNI_END_TIME) . ').',
            ], 400);
        }

        $facultyDoc    = Faculty::findById($facultyId);
        $courseDoc     = Course::findById($courseId);
        $instructorDoc = Instructor::findById($instructorId);
        $buildingDoc   = Building::findById($buildingId);
        $roomDoc       = Room::findById($roomId);

        if (!$facultyDoc || !$courseDoc || !$instructorDoc || !$buildingDoc || !$roomDoc) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'One or more selected references do not exist.'], 400);
        }

        if ((string) $courseDoc['facultyId'] !== (string) $facultyDoc['id']) {
            AuthMiddleware::jsonResponse([
                'ok'  => false,
                'msg' => 'Selected course does not belong to the selected faculty.',
            ], 400);
        }

        if ((string) $roomDoc['buildingId'] !== (string) $buildingDoc['id']) {
            AuthMiddleware::jsonResponse([
                'ok'  => false,
                'msg' => 'Selected room does not belong to the selected building.',
            ], 400);
        }

        $activeSem  = class_exists('Semester') ? Semester::findActive() : null;
        $semesterId = !empty($body['semesterId']) && is_numeric($body['semesterId'])
            ? (int) $body['semesterId']
            : ($activeSem ? (int) $activeSem['id'] : null);

        $conflicts = [];

        $instructorConflict = Schedule::findInstructorConflict([
            'semesterId'   => $semesterId,
            'instructorId' => $instructorId,
            'day'          => $day,
            'startMinutes' => $startMinutes,
            'endMinutes'   => $endMinutes,
        ], $excludeId);

        if ($instructorConflict) {
            $conflicts[] = "{$instructorDoc['name']} already has a lecture on {$day} from {$instructorConflict['startTime']} to {$instructorConflict['endTime']}.";
        }

        $roomConflict = Schedule::findRoomConflict([
            'semesterId'   => $semesterId,
            'roomId'       => $roomId,
            'buildingId'   => $buildingId,
            'day'          => $day,
            'startMinutes' => $startMinutes,
            'endMinutes'   => $endMinutes,
        ], $excludeId);

        if ($roomConflict) {
            $conflicts[] = "{$roomDoc['number']} ({$buildingDoc['name']}) is already booked on {$day} from {$roomConflict['startTime']} to {$roomConflict['endTime']} by {$roomConflict['instructor']}.";
        }

        if (!empty($conflicts)) {
            AuthMiddleware::jsonResponse([
                'ok'        => false,
                'msg'       => implode(' ', $conflicts),
                'conflicts' => $conflicts,
            ], 409);
        }

        return [
            'semesterId'   => $semesterId,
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
            'startTime'    => self::formatTime12($startTime),
            'endTime'      => self::formatTime12($endTime),
            'startMinutes' => $startMinutes,
            'endMinutes'   => $endMinutes,
        ];
    }

    public static function create(array $user): void
    {
        $body = AuthMiddleware::readJsonBody();
        $payload = self::validateAndBuildPayload($body, null);
        $payload['createdBy'] = $user['id'];

        $schedule = Schedule::create($payload);
        AuditLog::record($user, 'create_schedule', 'schedule', $schedule['id'], "Scheduled {$schedule['course']} with {$schedule['instructor']} on {$schedule['day']} {$schedule['startTime']}–{$schedule['endTime']} in {$schedule['room']}");

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $schedule,
            'msg'  => 'Schedule set successfully!',
        ], 201);
    }

    public static function update(string $id, array $user): void
    {
        $existing = Schedule::findById($id);
        if (!$existing) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Schedule not found.'], 404);
        }

        $body = AuthMiddleware::readJsonBody();
        $payload = self::validateAndBuildPayload($body, (int) $existing['id']);
        $updated = Schedule::updateById($existing['id'], $payload);
        AuditLog::record($user, 'update_schedule', 'schedule', $updated['id'], "Updated schedule #{$updated['id']} ({$updated['course']}, {$updated['day']} {$updated['startTime']}–{$updated['endTime']})");

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $updated,
            'msg'  => 'Schedule updated successfully!',
        ]);
    }

    public static function remove(string $id, array $user): void
    {
        $existing = Schedule::findById($id);
        if (!$existing) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Schedule not found.'], 404);
        }

        Schedule::deleteById($existing['id']);
        AuditLog::record($user, 'delete_schedule', 'schedule', $existing['id'], "Deleted schedule #{$existing['id']} ({$existing['course']}, {$existing['instructor']})");
        AuthMiddleware::jsonResponse(['ok' => true, 'msg' => 'Schedule deleted.']);
    }
}
