<?php

class UserController
{
    public static function list(): void
    {
        $users = User::findAllWithDetails();
        foreach ($users as &$u) {
            if ($u['role'] === ROLES['INSTRUCTOR'] && !empty($u['facultyProfileId'])) {
                $courses = Instructor::getCourses($u['facultyProfileId']);
                $u['courseIds']    = array_map(fn($c) => $c['id'], $courses);
                $u['courseLabels'] = array_map(fn($c) => "{$c['code']} — {$c['name']}", $courses);
            } else {
                $u['courseIds']    = [];
                $u['courseLabels'] = [];
            }
        }
        unset($u);

        AuthMiddleware::jsonResponse(['ok' => true, 'items' => $users]);
    }

    public static function createAdmin(array $admin): void
    {
        $body     = AuthMiddleware::readJsonBody();
        $name     = trim((string) ($body['name'] ?? ''));
        $username = strtolower(trim((string) ($body['username'] ?? '')));
        $email    = strtolower(trim((string) ($body['email'] ?? '')));
        $password = (string) ($body['password'] ?? '');

        if ($name === '' || $username === '' || $email === '' || $password === '') {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'All fields are required.'], 400);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Please enter a valid email address.'], 400);
        }
        if (strlen($username) < 3 || !preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Username must be at least 3 characters (letters, numbers, underscores).'], 400);
        }
        if (strlen($password) < 6 || strlen($password) > 72 || preg_match('/\s/', $password)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Password must be 6–72 characters with no spaces.'], 400);
        }
        if (User::findByEmail($email)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'An account with this email already exists.'], 409);
        }
        if (User::findByUsername($username)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'This username is already taken.'], 409);
        }

        $created = User::create([
            'name'     => $name,
            'email'    => $email,
            'username' => $username,
            'password' => $password,
            'role'     => ROLES['ADMIN'],
            'status'   => 'active',
        ]);

        AuditLog::record($admin, 'create_admin', 'user', $created['id'], "Created Admin account {$created['username']} ({$created['email']})");

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $created,
            'msg'  => "Admin account '{$created['username']}' created.",
        ], 201);
    }

    public static function updateStatus(array $admin, string $id): void
    {
        $target = User::findById($id);
        if (!$target) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'User not found.'], 404);
        }

        $body   = AuthMiddleware::readJsonBody();
        $status = strtolower(trim((string) ($body['status'] ?? '')));
        if (!in_array($status, ['active', 'rejected', 'inactive'], true)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Invalid status value.'], 400);
        }

        if ($target['id'] === $admin['id'] && $status !== 'active') {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'You cannot deactivate your own account.'], 403);
        }

        if ($target['role'] === ROLES['ADMIN'] && $target['status'] === 'active' && $status !== 'active') {
            if (User::countActiveAdmins() <= 1) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Cannot deactivate the last remaining active admin.'], 400);
            }
        }

        $wasPending = $target['status'] === 'pending';
        $updated = User::updateById($target['id'], ['status' => $status]);

        $action = $wasPending && $status === 'active'
            ? 'approve_instructor'
            : ($wasPending && $status === 'rejected'
                ? 'reject_instructor'
                : ($status === 'active' ? 'activate_user' : 'deactivate_user'));

        AuditLog::record($admin, $action, 'user', $target['id'], "Changed {$target['username']} ({$target['role']}) status to {$status}");

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $updated,
            'msg'  => "User '{$target['username']}' status updated to {$status}.",
        ]);
    }

    public static function resetPassword(array $admin, string $id): void
    {
        $target = User::findById($id);
        if (!$target) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'User not found.'], 404);
        }

        $body = AuthMiddleware::readJsonBody();
        $newPassword = (string) ($body['newPassword'] ?? '');
        if (strlen($newPassword) < 6 || strlen($newPassword) > 72 || preg_match('/\s/', $newPassword)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'New password must be 6–72 characters with no spaces.'], 400);
        }

        User::updatePassword($target['id'], $newPassword);
        AuditLog::record($admin, 'reset_password', 'user', $target['id'], "Reset password for {$target['username']} ({$target['role']})");

        AuthMiddleware::jsonResponse([
            'ok'  => true,
            'msg' => "Password reset for '{$target['username']}'.",
        ]);
    }

    public static function updateAcademic(array $admin, string $id): void
    {
        $target = User::findById($id);
        if (!$target) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'User not found.'], 404);
        }
        if ($target['role'] === ROLES['ADMIN']) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Admins do not have a faculty/course assignment.'], 400);
        }

        $body      = AuthMiddleware::readJsonBody();
        $facultyId = trim((string) ($body['facultyId'] ?? ''));
        $courseIds = $body['courseIds'] ?? [];

        $facDoc = Faculty::findById($facultyId);
        if (!$facDoc) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Selected faculty does not exist.'], 400);
        }

        $updates = [
            'facultyId' => $facDoc['id'],
            'faculty'   => $facDoc['name'],
        ];

        if ($target['role'] === ROLES['INSTRUCTOR']) {
            if (!is_array($courseIds) || count($courseIds) === 0) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Please select at least one course for this instructor.'], 400);
            }
            $validCourseIds = [];
            foreach (array_unique(array_map('strval', $courseIds)) as $cid) {
                $cDoc = Course::findById($cid);
                if (!$cDoc || (string) $cDoc['facultyId'] !== (string) $facDoc['id']) {
                    AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'All selected courses must belong to the selected faculty.'], 400);
                }
                $validCourseIds[] = $cDoc['id'];
            }
            $updates['department'] = $facDoc['name'];
            if (!empty($target['facultyProfileId'])) {
                Instructor::updateFaculty($target['facultyProfileId'], (int) $facDoc['id'], $facDoc['name']);
                Instructor::setCourses($target['facultyProfileId'], $validCourseIds);
            }
        }

        $updated = User::updateById($target['id'], $updates);
        AuditLog::record(
            $admin,
            'update_user_faculty',
            'user',
            $target['id'],
            "Updated {$target['username']} ({$target['role']}) to faculty {$facDoc['name']}"
        );

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $updated,
            'msg'  => "Updated academic assignment for '{$target['username']}'.",
        ]);
    }

    public static function remove(array $admin, string $id): void
    {
        $target = User::findById($id);
        if (!$target) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'User not found.'], 404);
        }
        if ($target['id'] === $admin['id']) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'You cannot delete your own account.'], 403);
        }
        if ($target['role'] === ROLES['ADMIN'] && $target['status'] === 'active' && User::countActiveAdmins() <= 1) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Cannot delete the last remaining admin account.'], 400);
        }

        if ($target['role'] === ROLES['INSTRUCTOR'] && !empty($target['facultyProfileId'])) {
            Instructor::deleteById($target['facultyProfileId']);
        }
        User::deleteById($target['id']);

        AuditLog::record($admin, 'delete_user', 'user', $target['id'], "Deleted {$target['role']} account {$target['username']} ({$target['email']})");

        AuthMiddleware::jsonResponse([
            'ok'  => true,
            'msg' => "User '{$target['username']}' deleted.",
        ]);
    }
}
