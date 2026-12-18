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

        if ($identifier === '' || $password === '') {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Email/username and password are required.'], 400);
        }

        $user = User::findByEmailOrUsername($identifier, true);
        if (!$user || !User::comparePassword($password, $user['password'])) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Invalid email/username or password.'], 401);
        }

        $status = $user['status'] ?? 'active';
        if ($status === 'pending') {
            AuthMiddleware::jsonResponse([
                'ok'  => false,
                'msg' => 'Your instructor account is pending admin approval. Please wait until an administrator approves your account.',
            ], 403);
        }
        if ($status === 'rejected') {
            AuthMiddleware::jsonResponse([
                'ok'  => false,
                'msg' => 'Your account registration was declined by an administrator.',
            ], 403);
        }
        if ($status !== 'active') {
            AuthMiddleware::jsonResponse([
                'ok'  => false,
                'msg' => 'Your account is inactive. Please contact an administrator.',
            ], 403);
        }

        if (User::needsRehash($user['password'])) {
            User::updatePassword($user['id'], $password);
        }

        unset($user['password']);
        AuthMiddleware::setLoggedInUser($user);

        $redirect = '/home';
        if ($user['role'] === ROLES['INSTRUCTOR']) {
            $redirect = '/my-schedule';
        } elseif ($user['role'] === ROLES['STUDENT']) {
            $activeSem = class_exists('Semester') ? Semester::findActive() : null;
            $hasChoice = ($activeSem && class_exists('SchedulePlan'))
                ? (bool) SchedulePlan::getStudentChoice((int) $user['id'], (int) $activeSem['id'])
                : false;
            $redirect = $hasChoice ? '/student-home' : '/choose-plan';
        }

        AuthMiddleware::jsonResponse([
            'ok'       => true,
            'role'     => $user['role'],
            'redirect' => $redirect,
            'user'     => $user,
        ]);
    }

    public static function register(): void
    {
        $body = AuthMiddleware::readJsonBody();
        $name            = trim((string) ($body['name'] ?? ''));
        $email           = strtolower(trim((string) ($body['email'] ?? '')));
        $username        = strtolower(trim((string) ($body['username'] ?? '')));
        $password        = (string) ($body['password'] ?? '');
        $confirmPassword = $body['confirmPassword'] ?? null;
        $role            = self::normalizeRole($body['role'] ?? null);
        $designation     = trim((string) ($body['designation'] ?? ''));
        $facultyId       = trim((string) ($body['facultyId'] ?? ''));
        $courseIds       = $body['courseIds'] ?? [];

        // Never allow Admin sign-up from public registration
        if ($role === ROLES['ADMIN']) {
            AuthMiddleware::jsonResponse([
                'ok'  => false,
                'msg' => 'Public sign-up is only available for Instructors and Students.',
            ], 403);
        }

        if ($name === '' || $email === '' || $username === '' || $password === '' || !$role) {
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

        if ($confirmPassword !== null && $password !== (string) $confirmPassword) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Passwords do not match.'], 400);
        }

        if ($facultyId === '' || !($facultyDoc = Faculty::findById($facultyId))) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Please select a valid faculty.'], 400);
        }

        $validCourseIds = [];
        if ($role === ROLES['INSTRUCTOR']) {
            $allowedTitles = [
                'Professor', 'Associate Professor', 'Assistant Professor',
                'Senior Lecturer', 'Lecturer', 'Clinical Instructor', 'Teaching Assistant',
            ];
            if ($designation === '' || !in_array($designation, $allowedTitles, true)) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Please select a valid academic title.'], 400);
            }
            if (!is_array($courseIds) || count($courseIds) === 0) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Please select at least one course you teach.'], 400);
            }
            foreach (array_unique(array_map('strval', $courseIds)) as $cid) {
                $cDoc = Course::findById($cid);
                if (!$cDoc || (string) $cDoc['facultyId'] !== (string) $facultyDoc['id']) {
                    AuthMiddleware::jsonResponse([
                        'ok'  => false,
                        'msg' => 'All selected courses must belong to the selected faculty.',
                    ], 400);
                }
                $validCourseIds[] = $cDoc['id'];
            }
        }

        if (User::findByEmail($email)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'An account with this email already exists.'], 409);
        }

        if (User::findByUsername($username)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'This username is already taken.'], 409);
        }

        $facultyProfileId = null;
        $status = 'active';
        if ($role === ROLES['INSTRUCTOR']) {
            $prog = PROGRAMS[$facultyDoc['name']] ?? null;
            $instructorDoc = Instructor::create([
                'facultyId'   => $facultyDoc['id'],
                'name'        => $name,
                'designation' => $designation,
                'department'  => $facultyDoc['name'],
                'email'       => $email,
                'icon'        => $prog ? $prog['icon'] : '🧑‍🏫',
            ]);
            $facultyProfileId = $instructorDoc['id'];
            Instructor::setCourses($facultyProfileId, $validCourseIds);
            $status = 'pending';
        }

        $user = User::create([
            'name'             => $name,
            'email'            => $email,
            'username'         => $username,
            'password'         => $password,
            'role'             => $role,
            'status'           => $status,
            'designation'      => $role === ROLES['INSTRUCTOR'] ? $designation : '',
            'department'       => $role === ROLES['INSTRUCTOR'] ? $facultyDoc['name'] : '',
            'facultyId'        => $facultyDoc['id'],
            'faculty'          => $facultyDoc['name'],
            'courses'          => [],
            'instructorId'     => null,
            'facultyProfileId' => $facultyProfileId,
        ]);

        AuthMiddleware::jsonResponse([
            'ok'      => true,
            'pending' => $status === 'pending',
            'user'    => $user,
        ], 201);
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

        // Students and Instructors are locked to their assigned faculty; only Admin can reassign faculties.
        if ($user['role'] === ROLES['ADMIN'] && array_key_exists('faculty', $body)) {
            $fac = trim((string) $body['faculty']);
            if ($fac !== '' && !array_key_exists($fac, PROGRAMS)) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Invalid faculty selected.'], 400);
            }
            $updates['faculty'] = $fac;
        }

        if (isset($body['courses']) && is_array($body['courses'])) {
            $updates['courses'] = array_map('strval', $body['courses']);
        }

        if ($user['role'] === ROLES['ADMIN'] && array_key_exists('instructorId', $body)) {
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
