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
        self::render('student-home', [
            'title'       => 'My Dashboard — SchedMS',
            'activePage'  => 'student-home',
            'facultyList' => Instructor::findAll(),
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
        self::render('schedule-list', [
            'title'       => 'Schedule List — Schedule Timetable Management System',
            'activePage'  => 'schedule-list',
            'isMyView'    => false,
            'faculties'   => Faculty::findAll(),
            'instructors' => Instructor::findAllWithAccountStatus(),
            'buildings'   => Building::findAll(),
        ]);
    }

    public static function mySchedulePage(): void
    {
        self::render('schedule-list', [
            'title'       => 'My Schedule — Schedule Timetable Management System',
            'activePage'  => 'my-schedule',
            'isMyView'    => true,
            'faculties'   => Faculty::findAll(),
            'instructors' => [],
            'buildings'   => Building::findAll(),
        ]);
    }

    public static function timetablePage(): void
    {
        self::render('timetable', [
            'title'      => 'Timetable — Schedule Timetable Management System',
            'activePage' => 'timetable',
        ]);
    }

    public static function messagesPage(): void
    {
        self::render('messages', [
            'title'       => 'Messages — Schedule Timetable Management System',
            'activePage'  => 'messages',
            'instructors' => Instructor::findAllWithAccountStatus(),
        ]);
    }
}
