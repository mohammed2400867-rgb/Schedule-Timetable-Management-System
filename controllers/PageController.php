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

        self::render('student-home', [
            'title'       => 'My Dashboard — SchedMS',
            'activePage'  => 'student-home',
            'myFaculty'   => $myFaculty,
            'myCourses'   => $facId > 0 ? Course::findAll(null, $facId) : [],
            'facultyList' => $facId > 0 ? Instructor::findAll(null, $facId) : [],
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
