<?php

class PageController
{
    public static function render(string $view, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        $user = AuthMiddleware::currentUser();
        $unreadMessageCount = ($user && $user['role'] === ROLES['INSTRUCTOR'])
            ? Message::unreadCount($user['id'])
            : 0;
        $activeSemester = class_exists('Semester') ? Semester::findActive() : null;
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../views/' . $view . '.php';
        exit;
    }

    public static function loginPage(): void
    {
        self::render('login', ['title' => 'Login — SchedMS']);
    }

    public static function registerPage(): void
    {
        self::render('register', [
            'title'     => 'Sign Up — SchedMS',
            'faculties' => Faculty::findAll(),
        ]);
    }

    public static function homePage(): void
    {
        $faculties   = Faculty::findAll();
        $courses     = Course::findAll();
        $instructors = Instructor::findAll();
        $rooms       = Room::findAll();
        $buildings   = Building::findAll();
        $schedCnt    = Schedule::count();

        self::render('home', [
            'title'      => 'Dashboard — Schedule Timetable Management System',
            'activePage' => 'home',
            'stats'      => [
                'faculties'   => count($faculties),
                'courses'     => count($courses),
                'instructors' => count($instructors),
                'rooms'       => count($rooms),
                'buildings'   => count($buildings),
                'schedules'   => $schedCnt,
            ],
            'options' => [
                'faculties'   => $faculties,
                'instructors' => $instructors,
                'buildings'   => $buildings,
            ],
        ]);
    }

    public static function studentHomePage(): void
    {
        $user = AuthMiddleware::currentUser();
        $facId = !empty($user['facultyId']) ? (int) $user['facultyId'] : -1;
        $myFaculty = $facId > 0 ? Faculty::findById($facId) : null;
        $activeSem = Semester::findActive();
        $choice = $activeSem ? SchedulePlan::getStudentChoice((int) $user['id'], (int) $activeSem['id']) : null;

        // If student hasn't chosen a plan yet and published plans exist for their faculty, guide them to /choose-plan
        if (!$choice && $activeSem && $facId > 0) {
            $pubPlans = SchedulePlan::findAll([
                'facultyId'   => $facId,
                'semesterId'  => (int) $activeSem['id'],
                'isPublished' => true,
            ], false);
            if (!empty($pubPlans)) {
                header('Location: ' . url('/choose-plan'));
                exit;
            }
        }

        self::render('student-home', [
            'title'         => 'My Schedule — SchedMS',
            'activePage'    => 'student-home',
            'myFaculty'     => $myFaculty,
            'studentChoice' => $choice,
            'myCourses'     => $facId > 0 ? Course::findAll(null, $facId) : [],
            'facultyList'   => $facId > 0 ? Instructor::findAll(null, $facId) : [],
        ]);
    }

    public static function choosePlanPage(): void
    {
        $user = AuthMiddleware::currentUser();
        $facId = !empty($user['facultyId']) ? (int) $user['facultyId'] : -1;
        $activeSem = Semester::findActive();

        if ($activeSem && SchedulePlan::getStudentChoice((int) $user['id'], (int) $activeSem['id'])) {
            header('Location: ' . url('/student-home'));
            exit;
        }

        self::render('choose-plan', [
            'title'      => 'Choose Your Schedule — SchedMS',
            'activePage' => 'student-home',
            'myFaculty'  => $facId > 0 ? Faculty::findById($facId) : null,
        ]);
    }

    public static function plansPage(): void
    {
        self::render('plans', [
            'title'      => 'Schedule Plans — Schedule Timetable Management System',
            'activePage' => 'plans',
            'faculties'  => Faculty::findAll(),
            'semesters'  => Semester::findAll(),
            'buildings'  => Building::findAll(),
        ]);
    }

    public static function adminRequestsPage(): void
    {
        self::render('admin-requests', [
            'title'      => 'Instructor Requests — Schedule Timetable Management System',
            'activePage' => 'requests',
        ]);
    }

    public static function instructorRequestsPage(): void
    {
        $user   = AuthMiddleware::currentUser();
        $facId  = !empty($user['facultyId']) ? (int) $user['facultyId'] : -1;
        $instId = !empty($user['facultyProfileId']) ? (int) $user['facultyProfileId'] : -1;

        self::render('instructor-requests', [
            'title'             => 'My Schedule Requests — SchedMS',
            'activePage'        => 'instructor-requests',
            'myFaculty'         => $facId > 0 ? Faculty::findById($facId) : null,
            'myTeachingCourses' => $instId > 0 ? Instructor::getCourses($instId) : [],
            'buildings'         => Building::findAll(),
        ]);
    }

    public static function adminStudentRequestsPage(): void
    {
        self::render('admin-student-requests', [
            'title'      => 'Student Requests — Schedule Timetable Management System',
            'activePage' => 'admin-student-requests',
        ]);
    }

    public static function studentRequestsPage(): void
    {
        $user      = AuthMiddleware::currentUser();
        $facId     = !empty($user['facultyId']) ? (int) $user['facultyId'] : -1;
        $activeSem = Semester::findActive();
        $choice    = $activeSem ? SchedulePlan::getStudentChoice((int) $user['id'], (int) $activeSem['id']) : null;

        $otherPlans = [];
        $myLectures = [];
        $facultyLectures = [];

        if ($choice && $activeSem && $facId > 0) {
            $allPub = SchedulePlan::findAll([
                'facultyId'   => $facId,
                'semesterId'  => (int) $activeSem['id'],
                'isPublished' => true,
            ], true);
            $otherPlans = array_values(array_filter($allPub, fn($p) => (string) $p['id'] !== (string) $choice['planId']));
            $myLectures = SchedulePlan::getStudentEffectiveSchedules((int) $user['id'], (int) $activeSem['id']);
            $myIds = array_map(fn($s) => (string) $s['id'], $myLectures);
            $allFacSched = Schedule::findAll(['facultyId' => $facId, 'semesterId' => (int) $activeSem['id']]);
            $facultyLectures = array_values(array_filter($allFacSched, fn($s) => !in_array((string) $s['id'], $myIds, true)));
        }

        self::render('student-requests', [
            'title'           => 'Change Requests — SchedMS',
            'activePage'      => 'student-requests',
            'studentChoice'   => $choice,
            'otherPlans'      => $otherPlans,
            'myLectures'      => $myLectures,
            'facultyLectures' => $facultyLectures,
        ]);
    }

    public static function semestersPage(): void
    {
        self::render('semesters', [
            'title'      => 'Semesters — Schedule Timetable Management System',
            'activePage' => 'semesters',
        ]);
    }

    public static function facultiesPage(): void
    {
        self::render('faculties', [
            'title'      => 'Faculties — Schedule Timetable Management System',
            'activePage' => 'faculties',
        ]);
    }

    public static function coursesPage(): void
    {
        self::render('courses', [
            'title'      => 'Courses — Schedule Timetable Management System',
            'activePage' => 'courses',
            'faculties'  => Faculty::findAll(),
        ]);
    }

    public static function instructorsPage(): void
    {
        self::render('instructors', [
            'title'      => 'Instructors — Schedule Timetable Management System',
            'activePage' => 'instructors',
        ]);
    }

    public static function roomsPage(): void
    {
        self::render('rooms', [
            'title'      => 'Rooms — Schedule Timetable Management System',
            'activePage' => 'rooms',
            'buildings'  => Building::findAll(),
        ]);
    }

    public static function buildingsPage(): void
    {
        self::render('buildings', [
            'title'      => 'Buildings — Schedule Timetable Management System',
            'activePage' => 'buildings',
        ]);
    }

    public static function scheduleListPage(): void
    {
        $user = AuthMiddleware::currentUser();
        $isAdmin = $user && $user['role'] === ROLES['ADMIN'];
        $facId = !empty($user['facultyId']) ? (int) $user['facultyId'] : -1;

        self::render('schedule-list', [
            'title'       => 'Schedule List — Schedule Timetable Management System',
            'activePage'  => 'schedule-list',
            'isMyView'    => false,
            'faculties'   => $isAdmin ? Faculty::findAll() : [],
            'instructors' => $isAdmin ? Instructor::findAllWithAccountStatus() : ($facId > 0 ? Instructor::findAll(null, $facId) : []),
            'buildings'   => $isAdmin ? Building::findAll() : [],
        ]);
    }

    public static function mySchedulePage(): void
    {
        $user = AuthMiddleware::currentUser();
        $facId = !empty($user['facultyId']) ? (int) $user['facultyId'] : -1;
        $instId = !empty($user['facultyProfileId']) ? (int) $user['facultyProfileId'] : -1;

        self::render('schedule-list', [
            'title'             => 'My Schedule — Schedule Timetable Management System',
            'activePage'        => 'my-schedule',
            'isMyView'          => true,
            'myFaculty'         => $facId > 0 ? Faculty::findById($facId) : null,
            'myTeachingCourses' => $instId > 0 ? Instructor::getCourses($instId) : [],
            'facultyColleagues' => $facId > 0 ? Instructor::findAll(null, $facId) : [],
            'faculties'         => [],
            'instructors'       => [],
            'buildings'         => [],
        ]);
    }

    public static function timetablePage(): void
    {
        $user = AuthMiddleware::currentUser();
        $facId = ($user && $user['role'] !== ROLES['ADMIN'] && !empty($user['facultyId']))
            ? (int) $user['facultyId']
            : 0;

        self::render('timetable', [
            'title'      => 'Timetable — Schedule Timetable Management System',
            'activePage' => 'timetable',
            'myFaculty'  => $facId > 0 ? Faculty::findById($facId) : null,
        ]);
    }

    public static function messagesPage(): void
    {
        $user = AuthMiddleware::currentUser();
        $isAdmin = $user && $user['role'] === ROLES['ADMIN'];

        self::render('messages', [
            'title'       => 'Messages — Schedule Timetable Management System',
            'activePage'  => 'messages',
            'instructors' => $isAdmin ? Instructor::findAllWithAccountStatus() : [],
        ]);
    }

    public static function usersPage(): void
    {
        self::render('users', [
            'title'      => 'Users & Approvals — Schedule Timetable Management System',
            'activePage' => 'users',
            'faculties'  => Faculty::findAll(),
        ]);
    }

    public static function auditLogPage(): void
    {
        self::render('audit-log', [
            'title'      => 'Audit Log — Schedule Timetable Management System',
            'activePage' => 'audit-log',
            'logs'       => AuditLog::findRecent(200),
        ]);
    }
}
