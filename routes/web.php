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
        CrudController::list($modelClass, $config);
        return;
    }

    if ($method === 'POST' && $id === null) {
        $admin = AuthMiddleware::requireAdmin();
        CrudController::create($modelClass, $config, $admin);
        return;
    }

    if (($method === 'PUT' || $method === 'PATCH') && $id !== null) {
        $admin = AuthMiddleware::requireAdmin();
        CrudController::update($modelClass, $config, $id, $admin);
        return;
    }

    if ($method === 'DELETE' && $id !== null) {
        $admin = AuthMiddleware::requireAdmin();
        CrudController::remove($modelClass, $config['entityName'], $id, $admin);
        return;
    }

    AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Method not allowed.'], 405);
}

function provisionInstructorAccount(array $created, array $payload): void
{
    $email = strtolower(trim((string) ($created['email'] ?? '')));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return;
    }
    if (User::findByEmail($email) || User::findByFacultyProfileId($created['id'])) {
        return;
    }
    $localPart = preg_replace('/[^a-z0-9_]/', '_', explode('@', $email)[0]);
    $username = strlen($localPart) >= 3 ? $localPart : 'inst_' . $created['id'];
    if (User::findByUsername($username)) {
        $username .= '_' . $created['id'];
    }
    User::create([
        'name'             => $created['name'],
        'email'            => $email,
        'username'         => $username,
        'password'         => 'instructor123',
        'role'             => ROLES['INSTRUCTOR'],
        'designation'      => $created['designation'] ?? '',
        'department'       => $created['department'] ?? '',
        'facultyProfileId' => $created['id'],
    ]);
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
            AuthMiddleware::requireRoleApi(ROLES['ADMIN']);
            ScheduleController::stats();
            return;
        }

        if ($path === '/api/schedules' && $method === 'GET') {
            $user = AuthMiddleware::requireAuthApi();
            ScheduleController::list($user);
            return;
        }

        if ($path === '/api/schedules' && $method === 'POST') {
            $user = AuthMiddleware::requireAdmin();
            ScheduleController::create($user);
            return;
        }

        if (preg_match('#^/api/schedules/([^/]+)$#', $path, $m)) {
            if ($method === 'PUT' || $method === 'PATCH') {
                $user = AuthMiddleware::requireAdmin();
                ScheduleController::update($m[1], $user);
                return;
            }
            if ($method === 'DELETE') {
                $user = AuthMiddleware::requireAdmin();
                ScheduleController::remove($m[1], $user);
                return;
            }
        }

        // ── Messages API (/api/messages*) ─────────────────────────────────
        if ($path === '/api/messages/unread-count' && $method === 'GET') {
            $user = AuthMiddleware::requireAuthApi();
            MessageController::unreadCount($user);
            return;
        }

        if ($path === '/api/messages' && $method === 'GET') {
            $user = AuthMiddleware::requireRoleApi(ROLES['ADMIN'], ROLES['INSTRUCTOR']);
            MessageController::list($user);
            return;
        }

        if ($path === '/api/messages' && $method === 'POST') {
            $user = AuthMiddleware::requireRoleApi(ROLES['ADMIN']);
            MessageController::create($user);
            return;
        }

        if (preg_match('#^/api/messages/([^/]+)/read$#', $path, $m) && ($method === 'PATCH' || $method === 'POST')) {
            $user = AuthMiddleware::requireRoleApi(ROLES['INSTRUCTOR']);
            MessageController::markRead($user, $m[1]);
            return;
        }

        // ── Student Change Requests API (/api/student-requests*) ──────────
        if ($path === '/api/student-requests' && $method === 'GET') {
            $user = AuthMiddleware::requireRoleApi(ROLES['ADMIN'], ROLES['STUDENT']);
            StudentRequestController::list($user);
            return;
        }
        if ($path === '/api/student-requests' && $method === 'POST') {
            $student = AuthMiddleware::requireRoleApi(ROLES['STUDENT']);
            StudentRequestController::create($student);
            return;
        }
        if (preg_match('#^/api/student-requests/([^/]+)/decide$#', $path, $m) && $method === 'POST') {
            $admin = AuthMiddleware::requireAdmin();
            StudentRequestController::decide($admin, $m[1]);
            return;
        }

        // ── Instructor Schedule Requests API (/api/schedule-requests*) ───
        if ($path === '/api/schedule-requests/check-conflicts' && $method === 'POST') {
            $inst = AuthMiddleware::requireRoleApi(ROLES['INSTRUCTOR']);
            ScheduleRequestController::checkConflicts($inst);
            return;
        }
        if ($path === '/api/schedule-requests' && $method === 'GET') {
            $user = AuthMiddleware::requireRoleApi(ROLES['ADMIN'], ROLES['INSTRUCTOR']);
            ScheduleRequestController::list($user);
            return;
        }
        if ($path === '/api/schedule-requests' && $method === 'POST') {
            $inst = AuthMiddleware::requireRoleApi(ROLES['INSTRUCTOR']);
            ScheduleRequestController::create($inst);
            return;
        }
        if (preg_match('#^/api/schedule-requests/([^/]+)/decide$#', $path, $m) && $method === 'POST') {
            $admin = AuthMiddleware::requireAdmin();
            ScheduleRequestController::decide($admin, $m[1]);
            return;
        }

        // ── Schedule Plans API (/api/plans*) ──────────────────────────────
        if ($path === '/api/plans/my/pdf' && $method === 'GET') {
            $student = AuthMiddleware::requireRoleApi(ROLES['STUDENT']);
            PlanController::downloadMyPdf($student);
            return;
        }
        if ($path === '/api/plans/my' && $method === 'GET') {
            $student = AuthMiddleware::requireRoleApi(ROLES['STUDENT']);
            PlanController::myPlan($student);
            return;
        }
        if ($path === '/api/plans/choose' && $method === 'POST') {
            $student = AuthMiddleware::requireRoleApi(ROLES['STUDENT']);
            PlanController::choose($student);
            return;
        }
        if ($path === '/api/plans' && $method === 'GET') {
            $user = AuthMiddleware::requireAuthApi();
            PlanController::list($user);
            return;
        }
        if ($path === '/api/plans' && $method === 'POST') {
            $admin = AuthMiddleware::requireAdmin();
            PlanController::create($admin);
            return;
        }
        if (preg_match('#^/api/plans/([^/]+)/publish$#', $path, $m) && ($method === 'POST' || $method === 'PATCH')) {
            $admin = AuthMiddleware::requireAdmin();
            PlanController::togglePublish($admin, $m[1]);
            return;
        }
        if (preg_match('#^/api/plans/([^/]+)/duplicate$#', $path, $m) && $method === 'POST') {
            $admin = AuthMiddleware::requireAdmin();
            PlanController::duplicate($admin, $m[1]);
            return;
        }
        if (preg_match('#^/api/plans/([^/]+)/items/([^/]+)$#', $path, $m) && $method === 'DELETE') {
            $admin = AuthMiddleware::requireAdmin();
            PlanController::removeItem($admin, $m[1], $m[2]);
            return;
        }
        if (preg_match('#^/api/plans/([^/]+)/items$#', $path, $m) && $method === 'POST') {
            $admin = AuthMiddleware::requireAdmin();
            PlanController::addItem($admin, $m[1]);
            return;
        }
        if (preg_match('#^/api/plans/([^/]+)$#', $path, $m)) {
            if ($method === 'PUT' || $method === 'PATCH') {
                $admin = AuthMiddleware::requireAdmin();
                PlanController::update($admin, $m[1]);
                return;
            }
            if ($method === 'DELETE') {
                $admin = AuthMiddleware::requireAdmin();
                PlanController::remove($admin, $m[1]);
                return;
            }
        }

        // ── Semesters API (/api/semesters*) ───────────────────────────────
        if ($path === '/api/semesters' && $method === 'GET') {
            AuthMiddleware::requireAuthApi();
            SemesterController::list();
            return;
        }
        if ($path === '/api/semesters' && $method === 'POST') {
            $admin = AuthMiddleware::requireAdmin();
            SemesterController::create($admin);
            return;
        }
        if (preg_match('#^/api/semesters/([^/]+)/activate$#', $path, $m) && ($method === 'POST' || $method === 'PATCH')) {
            $admin = AuthMiddleware::requireAdmin();
            SemesterController::activate($admin, $m[1]);
            return;
        }
        if (preg_match('#^/api/semesters/([^/]+)$#', $path, $m)) {
            if ($method === 'PUT' || $method === 'PATCH') {
                $admin = AuthMiddleware::requireAdmin();
                SemesterController::update($admin, $m[1]);
                return;
            }
            if ($method === 'DELETE') {
                $admin = AuthMiddleware::requireAdmin();
                SemesterController::remove($admin, $m[1]);
                return;
            }
        }

        // ── Admin Users & Audit Log APIs ──────────────────────────────────
        if ($path === '/api/users' && $method === 'GET') {
            AuthMiddleware::requireAdmin();
            UserController::list();
            return;
        }

        if ($path === '/api/users/admin' && $method === 'POST') {
            $admin = AuthMiddleware::requireAdmin();
            UserController::createAdmin($admin);
            return;
        }

        if (preg_match('#^/api/users/([^/]+)/status$#', $path, $m) && ($method === 'PATCH' || $method === 'POST')) {
            $admin = AuthMiddleware::requireAdmin();
            UserController::updateStatus($admin, $m[1]);
            return;
        }

        if (preg_match('#^/api/users/([^/]+)/reset-password$#', $path, $m) && $method === 'POST') {
            $admin = AuthMiddleware::requireAdmin();
            UserController::resetPassword($admin, $m[1]);
            return;
        }

        if (preg_match('#^/api/users/([^/]+)/academic$#', $path, $m) && ($method === 'PATCH' || $method === 'PUT' || $method === 'POST')) {
            $admin = AuthMiddleware::requireAdmin();
            UserController::updateAcademic($admin, $m[1]);
            return;
        }

        if (preg_match('#^/api/users/([^/]+)$#', $path, $m) && $method === 'DELETE') {
            $admin = AuthMiddleware::requireAdmin();
            UserController::remove($admin, $m[1]);
            return;
        }

        if ($path === '/api/audit-log' && $method === 'GET') {
            AuthMiddleware::requireAdmin();
            AuthMiddleware::jsonResponse(['ok' => true, 'items' => AuditLog::findRecent(200)]);
            return;
        }

        $instructorConfig = [
            'entityName' => 'Instructor',
            'listFn'     => function () {
                $user = AuthMiddleware::currentUser();
                if ($user && ($user['role'] === ROLES['STUDENT'] || $user['role'] === ROLES['INSTRUCTOR'])) {
                    $facId = !empty($user['facultyId']) ? (int) $user['facultyId'] : -1;
                    return Instructor::findAllWithAccountStatus($facId);
                }
                $facId = isset($_GET['facultyId']) && ctype_digit((string) $_GET['facultyId'])
                    ? (int) $_GET['facultyId']
                    : null;
                return Instructor::findAllWithAccountStatus($facId);
            },
            'fields'     => [
                ['name' => 'name', 'label' => 'Full Name'],
                ['name' => 'designation', 'label' => 'Designation'],
                ['name' => 'department', 'label' => 'Department', 'required' => false],
                ['name' => 'email', 'label' => 'Email', 'required' => false],
                ['name' => 'icon', 'label' => 'Icon', 'required' => false],
            ],
            'afterCreate' => 'provisionInstructorAccount',
        ];

        $crudMap = [
            'faculties' => [
                'model'      => Faculty::class,
                'publicRead' => true, // needed on public Sign Up page; scoped when logged in as Student/Instructor
                'config'     => [
                    'entityName' => 'Faculty',
                    'listFn'     => function () {
                        $user = AuthMiddleware::currentUser();
                        if ($user && ($user['role'] === ROLES['STUDENT'] || $user['role'] === ROLES['INSTRUCTOR'])) {
                            $fac = !empty($user['facultyId']) ? Faculty::findById($user['facultyId']) : null;
                            return $fac ? [$fac] : [];
                        }
                        return Faculty::findAll();
                    },
                    'fields'     => [
                        ['name' => 'code', 'label' => 'Faculty Code'],
                        ['name' => 'name', 'label' => 'Faculty Name'],
                    ],
                ],
            ],
            'courses' => [
                'model'      => Course::class,
                'publicRead' => true, // needed on public Sign Up page; scoped when logged in
                'config'     => [
                    'entityName' => 'Course',
                    'listFn'     => function () {
                        $user = AuthMiddleware::currentUser();
                        if ($user && $user['role'] === ROLES['STUDENT']) {
                            $facId = !empty($user['facultyId']) ? (int) $user['facultyId'] : -1;
                            return Course::findAll(null, $facId);
                        }
                        if ($user && $user['role'] === ROLES['INSTRUCTOR']) {
                            return !empty($user['facultyProfileId'])
                                ? Instructor::getCourses($user['facultyProfileId'])
                                : [];
                        }
                        $facId = isset($_GET['facultyId']) && ctype_digit((string) $_GET['facultyId'])
                            ? (int) $_GET['facultyId']
                            : null;
                        return Course::findAll(null, $facId);
                    },
                    'fields'     => [
                        ['name' => 'facultyId', 'label' => 'Faculty'],
                        ['name' => 'code', 'label' => 'Course Code'],
                        ['name' => 'name', 'label' => 'Course Name'],
                    ],
                    'beforeCreate' => function (array $payload) {
                        if (!Faculty::findById($payload['facultyId'])) {
                            return 'Selected faculty does not exist.';
                        }
                        return null;
                    },
                ],
            ],
            'instructors' => [
                'model'      => Instructor::class,
                'publicRead' => false,
                'config'     => $instructorConfig,
            ],
            // Legacy alias for /api/faculty
            'faculty' => [
                'model'      => Instructor::class,
                'publicRead' => false,
                'config'     => $instructorConfig,
            ],
            'rooms' => [
                'model'      => Room::class,
                'publicRead' => false,
                'config'     => [
                    'entityName' => 'Room',
                    'listFn'     => function () {
                        $bldId = isset($_GET['buildingId']) && ctype_digit((string) $_GET['buildingId'])
                            ? (int) $_GET['buildingId']
                            : null;
                        return Room::findAll(null, $bldId);
                    },
                    'fields'     => [
                        ['name' => 'buildingId', 'label' => 'Building'],
                        ['name' => 'number', 'label' => 'Room Number / Name'],
                    ],
                    'beforeCreate' => function (array $payload) {
                        if (!Building::findById($payload['buildingId'])) {
                            return 'Selected building does not exist.';
                        }
                        return null;
                    },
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
        '/subjects.html'      => '/courses',
        '/faculty.html'       => '/instructors',
        '/courses.html'       => '/courses',
        '/faculties.html'     => '/faculties',
        '/instructors.html'   => '/instructors',
        '/rooms.html'         => '/rooms',
        '/buildings.html'     => '/buildings',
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
            AuthMiddleware::requireAdminPage();
            PageController::homePage();
            break;

        case '/semesters':
            AuthMiddleware::requireAdminPage();
            PageController::semestersPage();
            break;

        case '/plans':
            AuthMiddleware::requireAdminPage();
            PageController::plansPage();
            break;

        case '/requests':
            AuthMiddleware::requireAdminPage();
            PageController::adminRequestsPage();
            break;

        case '/instructor-requests':
            AuthMiddleware::requireRolePage(ROLES['INSTRUCTOR']);
            PageController::instructorRequestsPage();
            break;

        case '/admin-student-requests':
            AuthMiddleware::requireAdminPage();
            PageController::adminStudentRequestsPage();
            break;

        case '/student-requests':
            AuthMiddleware::requireRolePage(ROLES['STUDENT']);
            PageController::studentRequestsPage();
            break;

        case '/choose-plan':
            AuthMiddleware::requireRolePage(ROLES['STUDENT']);
            PageController::choosePlanPage();
            break;

        case '/users':
            AuthMiddleware::requireAdminPage();
            PageController::usersPage();
            break;

        case '/audit-log':
            AuthMiddleware::requireAdminPage();
            PageController::auditLogPage();
            break;

        case '/student-home':
            AuthMiddleware::requireRolePage(ROLES['STUDENT']);
            PageController::studentHomePage();
            break;

        case '/faculties':
            AuthMiddleware::requireAdminPage();
            PageController::facultiesPage();
            break;

        case '/courses':
        case '/subjects': // legacy route
            AuthMiddleware::requireAdminPage();
            PageController::coursesPage();
            break;

        case '/instructors':
        case '/faculty': // legacy route
            AuthMiddleware::requireAdminPage();
            PageController::instructorsPage();
            break;

        case '/rooms':
            AuthMiddleware::requireAdminPage();
            PageController::roomsPage();
            break;

        case '/buildings':
            AuthMiddleware::requireAdminPage();
            PageController::buildingsPage();
            break;

        case '/my-schedule':
            AuthMiddleware::requireRolePage(ROLES['INSTRUCTOR']);
            PageController::mySchedulePage();
            break;

        case '/schedule-list':
            $user = AuthMiddleware::requireAuthPage();
            if ($user['role'] === ROLES['INSTRUCTOR']) {
                header('Location: ' . url('/my-schedule'));
                exit;
            }
            PageController::scheduleListPage();
            break;

        case '/timetable':
            AuthMiddleware::requireAuthPage();
            PageController::timetablePage();
            break;

        case '/messages':
            AuthMiddleware::requireRolePage(ROLES['ADMIN'], ROLES['INSTRUCTOR']);
            PageController::messagesPage();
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
