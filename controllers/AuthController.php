<?php

class AuthController
{
    private static function validatePassword(string $plain): ?string
    {
        if (strlen($plain) < 6) {
            return 'Password must be at least 6 characters.';
        }
        if (strlen($plain) > 72) {
            return 'Password cannot exceed 72 characters.';
        }
        if (preg_match('/\s/', $plain)) {
            return 'Password must not contain spaces.';
        }
        return null;
    }

    private static function normalizeRole(?string $role): ?string
    {
        if (!$role) {
            return null;
        }
        $norm = ucfirst(strtolower(trim($role)));
        return in_array($norm, array_values(ROLES), true) ? $norm : null;
    }

    public static function login(): void
    {
        $body = AuthMiddleware::readJsonBody();
        $identifier = trim((string) ($body['identifier'] ?? ''));
        $password = (string) ($body['password'] ?? '');
        $expectedRole = $body['expectedRole'] ?? null;

        if ($identifier === '' || $password === '') {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Email/username and password are required.'], 400);
        }

        $user = User::findByEmailOrUsername($identifier, true);
        if (!$user || !User::comparePassword($password, $user['password'])) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Incorrect email/username or password.'], 401);
        }

        if ($expectedRole) {
            $norm = self::normalizeRole((string) $expectedRole);
            if ($norm && $user['role'] !== $norm) {
                AuthMiddleware::jsonResponse([
                    'ok'  => false,
                    'msg' => "This account is registered as {$user['role']}, not {$norm}. Please select the correct role.",
                ], 403);
            }
        }

        unset($user['password']);
        AuthMiddleware::setLoggedInUser($user);

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'role' => $user['role'],
            'user' => $user,
        ]);
    }

    public static function register(): void
    {
        $body = AuthMiddleware::readJsonBody();
        $name         = trim((string) ($body['name'] ?? ''));
        $email        = strtolower(trim((string) ($body['email'] ?? '')));
        $username     = strtolower(trim((string) ($body['username'] ?? '')));
        $password     = (string) ($body['password'] ?? '');
        $role         = self::normalizeRole($body['role'] ?? null);
        $designation  = trim((string) ($body['designation'] ?? ''));
        $department   = trim((string) ($body['department'] ?? ''));
        $faculty      = trim((string) ($body['faculty'] ?? ''));
        $courses      = $body['courses'] ?? [];
        $instructorId = $body['instructorId'] ?? '';

        if ($email === '' || $username === '' || $password === '' || !$role) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'All required fields must be filled in.'], 400);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Please enter a valid email address.'], 400);
        }

        if (strlen($username) < 3 || !preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            AuthMiddleware::jsonResponse([
                'ok'  => false,
                'msg' => 'Username must be at least 3 characters and contain only letters, numbers, and underscores.',
            ], 400);
        }

        $pwErr = self::validatePassword($password);
        if ($pwErr !== null) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => $pwErr], 400);
        }

        if ($role === ROLES['INSTRUCTOR'] && ($designation === '' || $department === '')) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Please select both your designation and department.'], 400);
        }

        if ($role === ROLES['STUDENT']) {
            if ($faculty === '' || !array_key_exists($faculty, PROGRAMS)) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Please select a valid faculty.'], 400);
            }
            if (!is_array($courses) || count($courses) === 0) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Please select at least one course.'], 400);
            }
        }

        if (User::findByEmail($email)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'An account with this email already exists.'], 409);
        }

        if (User::findByUsername($username)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'This username is already taken.'], 409);
        }

        $facultyProfileId = null;
        if ($role === ROLES['INSTRUCTOR']) {
            $prog = PROGRAMS[$department] ?? null;
            $instructorDoc = Instructor::create([
                'name'        => $name !== '' ? $name : $username,
                'designation' => $designation,
                'department'  => $department,
                'email'       => $email,
                'icon'        => $prog ? $prog['icon'] : '🧑‍🏫',
            ]);
            $facultyProfileId = $instructorDoc['id'];
        }

        $user = User::create([
            'name'             => $name !== '' ? $name : $username,
            'email'            => $email,
            'username'         => $username,
            'password'         => $password,
            'role'             => $role,
            'designation'      => $role === ROLES['INSTRUCTOR'] ? $designation : '',
            'department'       => $role === ROLES['INSTRUCTOR'] ? $department : '',
            'faculty'          => $role === ROLES['STUDENT'] ? $faculty : '',
            'courses'          => $role === ROLES['STUDENT'] ? array_map('strval', $courses) : [],
            'instructorId'     => $role === ROLES['STUDENT'] && $instructorId ? $instructorId : null,
            'facultyProfileId' => $facultyProfileId,
        ]);

        AuthMiddleware::jsonResponse(['ok' => true, 'user' => $user], 201);
    }

    public static function logout(): void
    {
        AuthMiddleware::clearSession();
        AuthMiddleware::jsonResponse(['ok' => true]);
    }

    public static function me(): void
    {
        $user = AuthMiddleware::requireAuthApi();
        AuthMiddleware::jsonResponse(['ok' => true, 'user' => $user]);
    }

    public static function updateProfile(): void
    {
        $user = AuthMiddleware::requireAuthApi();
        $body = AuthMiddleware::readJsonBody();
        $updates = [];

        if (array_key_exists('faculty', $body)) {
            $fac = trim((string) $body['faculty']);
            if ($fac !== '' && !array_key_exists($fac, PROGRAMS)) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Invalid faculty selected.'], 400);
            }
            $updates['faculty'] = $fac;
        }

        if (isset($body['courses']) && is_array($body['courses'])) {
            $updates['courses'] = array_map('strval', $body['courses']);
        }

        if (array_key_exists('instructorId', $body)) {
            $updates['instructorId'] = $body['instructorId'] ?: null;
        }

        $updated = User::updateById($user['id'], $updates);
        AuthMiddleware::jsonResponse(['ok' => true, 'user' => $updated]);
    }

    public static function changePassword(): void
    {
        $user = AuthMiddleware::requireAuthApi();
        $body = AuthMiddleware::readJsonBody();
        $oldPassword = (string) ($body['oldPassword'] ?? '');
        $newPassword = (string) ($body['newPassword'] ?? '');

        if ($oldPassword === '' || $newPassword === '') {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Current and new passwords are required.'], 400);
        }

        $fullUser = User::findById($user['id'], true);
        if (!$fullUser || !User::comparePassword($oldPassword, $fullUser['password'])) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Current password is incorrect.'], 400);
        }

        $pwErr = self::validatePassword($newPassword);
        if ($pwErr !== null) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => $pwErr], 400);
        }

        User::updatePassword($user['id'], $newPassword);
        AuthMiddleware::jsonResponse(['ok' => true, 'msg' => 'Password updated successfully.']);
    }
}
