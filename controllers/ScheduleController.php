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

    public static function list(): void
    {
        $filter = [];
        if (!empty($_GET['day']) && in_array($_GET['day'], DAYS, true)) {
            $filter['day'] = $_GET['day'];
        }
        if (!empty($_GET['facultyId'])) {
            $filter['facultyId'] = $_GET['facultyId'];
        }
        if (!empty($_GET['courseId'])) {
            $filter['courseId'] = $_GET['courseId'];
        }

        $items = Schedule::findAll($filter);
        AuthMiddleware::jsonResponse(['ok' => true, 'items' => $items]);
    }

    public static function stats(): void
    {
        AuthMiddleware::jsonResponse([
            'ok'    => true,
            'stats' => [
                'subjects'  => Subject::count(),
                'faculty'   => Faculty::count(),
                'courses'   => Course::count(),
                'rooms'     => Room::count(),
                'buildings' => Building::count(),
                'schedules' => Schedule::count(),
            ],
        ]);
    }

    public static function create(array $user): void
    {
        $body = AuthMiddleware::readJsonBody();

        $facultyId   = trim((string) ($body['facultyId'] ?? ''));
        $courseId    = trim((string) ($body['courseId'] ?? ''));
        $subjectId   = trim((string) ($body['subjectId'] ?? ''));
        $roomId      = trim((string) ($body['roomId'] ?? ''));
        $buildingId  = trim((string) ($body['buildingId'] ?? ''));
        $startTimeId = trim((string) ($body['startTimeId'] ?? ''));
        $endTimeId   = trim((string) ($body['endTimeId'] ?? ''));
        $day         = trim((string) ($body['day'] ?? ''));

        if ($facultyId === '' || $courseId === '' || $subjectId === '' || $roomId === ''
            || $buildingId === '' || $startTimeId === '' || $endTimeId === '' || $day === '') {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Please fill in all required fields.'], 400);
        }

        if (!in_array($day, DAYS, true)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Invalid day selected.'], 400);
        }

        $facultyDoc  = Faculty::findById($facultyId);
        $courseDoc   = Course::findById($courseId);
        $subjectDoc  = Subject::findById($subjectId);
        $roomDoc     = Room::findById($roomId);
        $buildingDoc = Building::findById($buildingId);
        $startSlot   = TimeSlot::findById($startTimeId);
        $endSlot     = TimeSlot::findById($endTimeId);

        if (!$facultyDoc || !$courseDoc || !$subjectDoc || !$roomDoc || !$buildingDoc || !$startSlot || !$endSlot) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'One or more selected references do not exist.'], 400);
        }

        $startMinutes = self::toMinutes($startSlot['startTime']);
        $endMinutes   = self::toMinutes($endSlot['endTime']);

        if ($endMinutes <= $startMinutes) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'End time must be after start time.'], 400);
        }

        $roomConflict = Schedule::findRoomConflict([
            'roomId'       => $roomId,
            'buildingId'   => $buildingId,
            'day'          => $day,
            'startMinutes' => $startMinutes,
            'endMinutes'   => $endMinutes,
        ]);

        if ($roomConflict) {
            AuthMiddleware::jsonResponse([
                'ok'  => false,
                'msg' => "Room conflict! {$roomDoc['number']} ({$buildingDoc['name']}) is already booked on {$day} from {$roomConflict['startTime']} to {$roomConflict['endTime']}.",
            ], 409);
        }

        $facultyConflict = Schedule::findFacultyConflict([
            'facultyId'    => $facultyId,
            'day'          => $day,
            'startMinutes' => $startMinutes,
            'endMinutes'   => $endMinutes,
        ]);

        if ($facultyConflict) {
            AuthMiddleware::jsonResponse([
                'ok'  => false,
                'msg' => "Instructor conflict! {$facultyDoc['name']} already has a class on {$day} from {$facultyConflict['startTime']} to {$facultyConflict['endTime']}.",
            ], 409);
        }

        $schedule = Schedule::create([
            'facultyId'    => $facultyId,
            'courseId'     => $courseId,
            'subjectId'    => $subjectId,
            'roomId'       => $roomId,
            'buildingId'   => $buildingId,
            'startTimeId'  => $startTimeId,
            'endTimeId'    => $endTimeId,
            'day'          => $day,
            'faculty'      => $facultyDoc['name'],
            'course'       => "{$courseDoc['code']} — {$courseDoc['name']}",
            'subject'      => $subjectDoc['code'],
            'room'         => $roomDoc['number'],
            'building'     => $buildingDoc['name'],
            'startTime'    => self::formatTime12($startSlot['startTime']),
            'endTime'      => self::formatTime12($endSlot['endTime']),
            'startMinutes' => $startMinutes,
            'endMinutes'   => $endMinutes,
            'createdBy'    => $user['id'],
        ]);

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $schedule,
            'msg'  => 'Schedule set successfully!',
        ], 201);
    }

    public static function remove(string $id): void
    {
        $deleted = Schedule::deleteById($id);
        if (!$deleted) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Schedule not found.'], 404);
        }
        AuthMiddleware::jsonResponse(['ok' => true, 'msg' => 'Schedule deleted.']);
    }
}
