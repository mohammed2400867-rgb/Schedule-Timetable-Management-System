<?php

class SemesterController
{
    private static function validatePayload(array $body, ?int $excludeId = null): array
    {
        $name      = trim((string) ($body['name'] ?? ''));
        $startDate = trim((string) ($body['startDate'] ?? ''));
        $endDate   = trim((string) ($body['endDate'] ?? ''));
        $isActive  = !empty($body['isActive']);

        if ($name === '' || $startDate === '' || $endDate === '') {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Name, start date, and end date are required.'], 400);
        }
        if (mb_strlen($name) > 120) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Semester name must be 120 characters or fewer.'], 400);
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Dates must be in YYYY-MM-DD format.'], 400);
        }
        if (strtotime($endDate) <= strtotime($startDate)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'End date must be after start date.'], 400);
        }

        $dup = Semester::findByName($name);
        if ($dup && ($excludeId === null || (int) $dup['id'] !== $excludeId)) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'A semester with this name already exists.'], 409);
        }

        return [
            'name'      => $name,
            'startDate' => $startDate,
            'endDate'   => $endDate,
            'isActive'  => $isActive,
        ];
    }

    public static function list(): void
    {
        AuthMiddleware::jsonResponse([
            'ok'     => true,
            'items'  => Semester::findAll(),
            'active' => Semester::findActive(),
        ]);
    }

    public static function create(array $admin): void
    {
        $body = AuthMiddleware::readJsonBody();
        $data = self::validatePayload($body);
        $item = Semester::create($data);

        AuditLog::record($admin, 'create_semester', 'semester', $item['id'], "Created semester '{$item['name']}' ({$item['startDate']} to {$item['endDate']})");

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $item,
            'msg'  => "Semester '{$item['name']}' created.",
        ], 201);
    }

    public static function update(array $admin, string $id): void
    {
        $existing = Semester::findById($id);
        if (!$existing) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Semester not found.'], 404);
        }

        $body = AuthMiddleware::readJsonBody();
        $data = self::validatePayload($body, (int) $existing['id']);
        $updated = Semester::updateById($existing['id'], $data);

        AuditLog::record($admin, 'update_semester', 'semester', $updated['id'], "Updated semester '{$updated['name']}' ({$updated['startDate']} to {$updated['endDate']})");

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $updated,
            'msg'  => "Semester '{$updated['name']}' updated.",
        ]);
    }

    public static function activate(array $admin, string $id): void
    {
        $existing = Semester::findById($id);
        if (!$existing) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Semester not found.'], 404);
        }

        $activated = Semester::activate($existing['id']);
        AuditLog::record($admin, 'activate_semester', 'semester', $activated['id'], "Activated semester '{$activated['name']}'");

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $activated,
            'msg'  => "Semester '{$activated['name']}' is now active.",
        ]);
    }

    public static function remove(array $admin, string $id): void
    {
        $existing = Semester::findById($id);
        if (!$existing) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Semester not found.'], 404);
        }
        if ($existing['isActive']) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => 'Cannot delete the active semester. Activate another semester first.'], 400);
        }

        Semester::deleteById($existing['id']);
        AuditLog::record($admin, 'delete_semester', 'semester', $existing['id'], "Deleted semester '{$existing['name']}'");

        AuthMiddleware::jsonResponse([
            'ok'  => true,
            'msg' => "Semester '{$existing['name']}' deleted.",
        ]);
    }
}
