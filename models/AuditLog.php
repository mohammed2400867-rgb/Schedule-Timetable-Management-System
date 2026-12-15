<?php

class AuditLog
{
    public static function record(?array $admin, string $action, string $targetType = '', $targetId = '', string $details = ''): void
    {
        $adminId = ($admin && !empty($admin['id']) && is_numeric($admin['id'])) ? (int) $admin['id'] : null;
        $adminName = $admin['name'] ?? ($admin['username'] ?? 'System');

        $stmt = db()->prepare(
            'INSERT INTO `audit_log` (admin_id, admin_name, action, target_type, target_id, details)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $adminId,
            (string) $adminName,
            $action,
            $targetType,
            (string) $targetId,
            $details,
        ]);
    }

    public static function findRecent(int $limit = 150): array
    {
        $safeLimit = max(1, min(500, $limit));
        $stmt = db()->prepare(
            "SELECT * FROM `audit_log` ORDER BY created_at DESC, id DESC LIMIT {$safeLimit}"
        );
        $stmt->execute();
        return array_map(function (array $row): array {
            return [
                'id'         => (string) $row['id'],
                'adminId'    => !empty($row['admin_id']) ? (string) $row['admin_id'] : '',
                'adminName'  => $row['admin_name'],
                'action'     => $row['action'],
                'targetType' => $row['target_type'],
                'targetId'   => $row['target_id'],
                'details'    => $row['details'],
                'createdAt'  => $row['created_at'],
            ];
        }, $stmt->fetchAll());
    }
}
