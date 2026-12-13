<?php
/**
 * Application router for API endpoints and server-rendered PHP views.
 */

function resolveRoutePath(): string
{
    $rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $decoded = rawurldecode($rawPath);
    $base = baseUrl();

    if ($base !== '' && strpos($decoded, $base) === 0) {
        $decoded = substr($decoded, strlen($base));
    }

    $decoded = '/' . ltrim($decoded, '/');
    if ($decoded !== '/' && substr($decoded, -1) === '/') {
        $decoded = rtrim($decoded, '/');
    }
    if ($decoded === '/index.php') {
        return '/';
    }
    return $decoded;
}

function handleCrudRoute(string $method, ?string $id, string $modelClass, array $config, bool $publicRead = false): void
{
    if ($method === 'GET' && $id === null) {
        if (!$publicRead) {
            AuthMiddleware::requireAuthApi();
        }
        CrudController::list($modelClass);
        return;
    }

    if ($method === 'POST' && $id === null) {
        AuthMiddleware::requireRoleApi(ROLES['ADMIN']);
        CrudController::create($modelClass, $config);
        return;
    }

    if ($method === 'DELETE' && $id !== null) {
        AuthMiddleware::requireRoleApi(ROLES['ADMIN']);
        CrudController::remove($modelClass, $config['entityName'], $id);
        return;
    }

    AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Method not allowed.'], 405);
}

function dispatchRequest(): void
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $path = resolveRoutePath();

    // ── Auth API (/api/auth/*) ────────────────────────────────────────────
    if (strpos($path, '/api/auth/') === 0) {
        if ($path === '/api/auth/login' && $method === 'POST') {
            AuthController::login();
        } elseif ($path === '/api/auth/register' && $method === 'POST') {
            AuthController::register();
        } elseif ($path === '/api/auth/logout' && $method === 'POST') {
            AuthController::logout();
        } elseif ($path === '/api/auth/me' && $method === 'GET') {
            AuthController::me();
        } elseif ($path === '/api/auth/profile' && ($method === 'PATCH' || $method === 'POST')) {
            AuthController::updateProfile();
        } elseif ($path === '/api/auth/change-password' && $method === 'POST') {
            AuthController::changePassword();
        } else {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'API endpoint not found.'], 404);
        }
        return;
    }

    // ── Resource APIs (/api/*) ────────────────────────────────────────────
    if (strpos($path, '/api/') === 0) {
        if ($path === '/api/schedules/stats' && $method === 'GET') {
            AuthMiddleware::requireAuthApi();
            ScheduleController::stats();
            return;
        }

        if ($path === '/api/schedules' && $method === 'GET') {
            AuthMiddleware::requireAuthApi();
            ScheduleController::list();
            return;
        }

        if ($path === '/api/schedules' && $method === 'POST') {
            $user = AuthMiddleware::requireRoleApi(ROLES['ADMIN'], ROLES['INSTRUCTOR']);
            ScheduleController::create($user);
            return;
        }

        if (preg_match('#^/api/schedules/([^/]+)$#', $path, $m) && $method === 'DELETE') {
            AuthMiddleware::requireRoleApi(ROLES['ADMIN'], ROLES['INSTRUCTOR']);
            ScheduleController::remove($m[1]);
            return;
        }

        $timeRegex = '/^([01]\d|2[0-3]):[0-5]\d$/';
        $crudMap = [
            'subjects' => [
                'model'      => Subject::class,
                'publicRead' => false,
                'config'     => [
                    'entityName' => 'Subject',
                    'fields'     => [
                        ['name' => 'code', 'label' => 'Subject Code'],
                        ['name' => 'description', 'label' => 'Subject Description'],
                    ],
                ],
            ],
            'faculty' => [
                'model'      => Faculty::class,
                'publicRead' => true, // needed on Student registration step 3
                'config'     => [
                    'entityName' => 'Instructor',
                    'fields'     => [
                        ['name' => 'name', 'label' => 'Full Name'],
                        ['name' => 'designation', 'label' => 'Designation'],
                        ['name' => 'department', 'label' => 'Department', 'required' => false],
                        ['name' => 'email', 'label' => 'Email', 'required' => false],
                        ['name' => 'icon', 'label' => 'Icon', 'required' => false],
                    ],
                ],
            ],
            'courses' => [
                'model'      => Course::class,
                'publicRead' => false,
                'config'     => [
                    'entityName' => 'Course',
                    'fields'     => [
                        ['name' => 'code', 'label' => 'Course Code'],
                        ['name' => 'name', 'label' => 'Course Name'],
                    ],
                ],
            ],
            'rooms' => [
                'model'      => Room::class,
                'publicRead' => false,
                'config'     => [
                    'entityName' => 'Room',
                    'fields'     => [
                        ['name' => 'number', 'label' => 'Room Number / Name'],
                    ],
                ],
            ],
            'buildings' => [
                'model'      => Building::class,
                'publicRead' => false,
                'config'     => [
                    'entityName' => 'Building',
                    'fields'     => [
                        ['name' => 'name', 'label' => 'Building Name'],
                    ],
                ],
            ],
            'times' => [
                'model'      => TimeSlot::class,
                'publicRead' => false,
                'config'     => [
                    'entityName' => 'Time Slot',
                    'fields'     => [
                        ['name' => 'startTime', 'label' => 'Start Time'],
                        ['name' => 'endTime', 'label' => 'End Time'],
                    ],
                    'beforeCreate' => function (array $payload) use ($timeRegex) {
                        if (!preg_match($timeRegex, $payload['startTime']) || !preg_match($timeRegex, $payload['endTime'])) {
                            return 'Start and end time must be in HH:MM format.';
                        }
                        if ($payload['endTime'] <= $payload['startTime']) {
                            return 'End time must be after start time.';
                        }
                        return null;
                    },
                ],
            ],
        ];

        if (preg_match('#^/api/([a-z]+)(?:/([^/]+))?$#', $path, $m)) {
            $resource = $m[1];
            $id = $m[2] ?? null;
            if (isset($crudMap[$resource])) {
                $entry = $crudMap[$resource];
                handleCrudRoute($method, $id, $entry['model'], $entry['config'], $entry['publicRead']);
                return;
            }
        }

        AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'API endpoint not found.'], 404);
        return;
    }

    // ── Legacy .html redirects ────────────────────────────────────────────
    $legacyMap = [
        '/index.html'         => '/',
        '/login.html'         => '/',
        '/register.html'      => '/register',
        '/home.html'          => '/home',
        '/student-home.html'  => '/student-home',
        '/subjects.html'      => '/subjects',
        '/faculty.html'       => '/faculty',
        '/courses.html'       => '/courses',
        '/rooms.html'         => '/rooms',
        '/buildings.html'     => '/buildings',
        '/times.html'         => '/times',
        '/schedule-list.html' => '/schedule-list',
        '/timetable.html'     => '/timetable',
    ];
    if (isset($legacyMap[$path])) {
        header('Location: ' . url($legacyMap[$path]), true, 301);
        exit;
    }

    // ── Page Routes ───────────────────────────────────────────────────────
    switch ($path) {
        case '/':
        case '/login':
            AuthMiddleware::requireGuestPage();
            PageController::loginPage();
            break;

        case '/register':
            AuthMiddleware::requireGuestPage();
            PageController::registerPage();
            break;

        case '/logout':
            AuthMiddleware::clearSession();
            header('Location: ' . url('/'));
            exit;

        case '/home':
            AuthMiddleware::requireRolePage(ROLES['ADMIN'], ROLES['INSTRUCTOR']);
            PageController::homePage();
            break;

        case '/student-home':
            AuthMiddleware::requireRolePage(ROLES['STUDENT']);
            PageController::studentHomePage();
            break;

        case '/subjects':
            AuthMiddleware::requireRolePage(ROLES['ADMIN']);
            PageController::subjectsPage();
            break;

        case '/faculty':
            AuthMiddleware::requireRolePage(ROLES['ADMIN']);
            PageController::facultyPage();
            break;

        case '/courses':
            AuthMiddleware::requireRolePage(ROLES['ADMIN']);
            PageController::coursesPage();
            break;

        case '/rooms':
            AuthMiddleware::requireRolePage(ROLES['ADMIN']);
            PageController::roomsPage();
            break;

        case '/buildings':
            AuthMiddleware::requireRolePage(ROLES['ADMIN']);
            PageController::buildingsPage();
            break;

        case '/times':
            AuthMiddleware::requireRolePage(ROLES['ADMIN']);
            PageController::timesPage();
            break;

        case '/schedule-list':
            AuthMiddleware::requireAuthPage();
            PageController::scheduleListPage();
            break;

        case '/timetable':
            AuthMiddleware::requireAuthPage();
            PageController::timetablePage();
            break;

        default:
            PageController::render('error', [
                'title'   => 'Page Not Found',
                'status'  => 404,
                'message' => 'The page you requested could not be found.',
            ], 404);
            break;
    }
}
