<?php

class PageController
{
    public static function render(string $view, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        $user = AuthMiddleware::currentUser();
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
        self::render('register', ['title' => 'Sign Up — SchedMS']);
    }

    public static function homePage(): void
    {
        $subjects  = Subject::findAll();
        $faculty   = Faculty::findAll();
        $courses   = Course::findAll();
        $rooms     = Room::findAll();
        $buildings = Building::findAll();
        $times     = TimeSlot::findAll();
        $schedCnt  = Schedule::count();

        self::render('home', [
            'title'      => 'Dashboard — Schedule Timetable Management System',
            'activePage' => 'home',
            'stats'      => [
                'subjects'  => count($subjects),
                'faculty'   => count($faculty),
                'courses'   => count($courses),
                'rooms'     => count($rooms),
                'buildings' => count($buildings),
                'schedules' => $schedCnt,
            ],
            'options' => [
                'subjects'  => $subjects,
                'faculty'   => $faculty,
                'courses'   => $courses,
                'rooms'     => $rooms,
                'buildings' => $buildings,
                'times'     => $times,
            ],
        ]);
    }

    public static function studentHomePage(): void
    {
        self::render('student-home', [
            'title'       => 'My Dashboard — SchedMS',
            'activePage'  => 'student-home',
            'facultyList' => Faculty::findAll(),
        ]);
    }

    public static function subjectsPage(): void
    {
        self::render('subjects', [
            'title'      => 'Subjects — Schedule Timetable Management System',
            'activePage' => 'subjects',
        ]);
    }

    public static function facultyPage(): void
    {
        self::render('faculty', [
            'title'      => 'Faculties — Schedule Timetable Management System',
            'activePage' => 'faculty',
        ]);
    }

    public static function coursesPage(): void
    {
        self::render('courses', [
            'title'      => 'Courses — Schedule Timetable Management System',
            'activePage' => 'courses',
        ]);
    }

    public static function roomsPage(): void
    {
        self::render('rooms', [
            'title'      => 'Rooms — Schedule Timetable Management System',
            'activePage' => 'rooms',
        ]);
    }

    public static function buildingsPage(): void
    {
        self::render('buildings', [
            'title'      => 'Buildings — Schedule Timetable Management System',
            'activePage' => 'buildings',
        ]);
    }

    public static function timesPage(): void
    {
        self::render('times', [
            'title'      => 'Time Slots — Schedule Timetable Management System',
            'activePage' => 'times',
        ]);
    }

    public static function scheduleListPage(): void
    {
        self::render('schedule-list', [
            'title'      => 'Schedule List — Schedule Timetable Management System',
            'activePage' => 'schedule-list',
        ]);
    }

    public static function timetablePage(): void
    {
        self::render('timetable', [
            'title'      => 'Timetable — Schedule Timetable Management System',
            'activePage' => 'timetable',
        ]);
    }
}
