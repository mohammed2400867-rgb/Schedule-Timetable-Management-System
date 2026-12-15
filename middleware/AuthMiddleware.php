<?php

class AuthMiddleware
{
    private static ?array $cachedUser = null;
    private static bool $loaded = false;

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name('schedms_sid');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function currentUser(): ?array
    {
        if (self::$loaded) {
            return self::$cachedUser;
        }
        self::$loaded = true;
        self::startSession();

        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            self::$cachedUser = null;
            return null;
        }

        $user = User::findById($userId);
        if (!$user || ($user['status'] ?? 'active') !== 'active') {
            unset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['faculty_id']);
            self::$cachedUser = null;
            return null;
        }

        self::$cachedUser = $user;
        return $user;
    }

    public static function setLoggedInUser(array $user): void
    {
        self::startSession();
        session_regenerate_id(true);
        $_SESSION['user_id']    = $user['id'];
        $_SESSION['role']       = $user['role'];
        $_SESSION['faculty_id'] = $user['facultyId'] ?? null;
        self::$cachedUser = $user;
        self::$loaded = true;
    }

    public static function clearSession(): void
    {
        self::startSession();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
        self::$cachedUser = null;
        self::$loaded = true;
    }

    public static function defaultHomeFor(string $role): string
    {
        if ($role === ROLES['STUDENT']) {
            return url('/student-home');
        }
        if ($role === ROLES['INSTRUCTOR']) {
            return url('/my-schedule');
        }
        return url('/home');
    }

    public static function requireAuthPage(): array
    {
        $user = self::currentUser();
        if (!$user) {
            header('Location: ' . url('/'));
            exit;
        }
        return $user;
    }

    public static function requireGuestPage(): void
    {
        $user = self::currentUser();
        if ($user) {
            header('Location: ' . self::defaultHomeFor($user['role']));
            exit;
        }
    }

    public static function requireRolePage(string ...$roles): array
    {
        $user = self::requireAuthPage();
        if (!in_array($user['role'], $roles, true)) {
            header('Location: ' . self::defaultHomeFor($user['role']));
            exit;
        }
        return $user;
    }

    public static function requireAuthApi(): array
    {
        $user = self::currentUser();
        if (!$user) {
            self::jsonResponse(['ok' => false, 'msg' => 'Authentication required.'], 401);
        }
        return $user;
    }

    public static function requireRoleApi(string ...$roles): array
    {
        $user = self::requireAuthApi();
        if (!in_array($user['role'], $roles, true)) {
            self::jsonResponse([
                'ok'  => false,
                'msg' => 'Access denied. Requires: ' . implode(' or ', $roles) . '.',
            ], 403);
        }
        return $user;
    }

    public static function requireAdmin(): array
    {
        return self::requireRoleApi(ROLES['ADMIN']);
    }

    public static function requireAdminPage(): array
    {
        $user = self::requireAuthPage();
        if ($user['role'] !== ROLES['ADMIN']) {
            http_response_code(403);
            header('Location: ' . self::defaultHomeFor($user['role']));
            exit;
        }
        return $user;
    }

    public static function jsonResponse(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw !== false && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return $_POST;
    }
}
