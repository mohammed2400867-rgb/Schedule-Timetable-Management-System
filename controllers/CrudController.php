<?php

class CrudController
{
    public static function list(string $modelClass, array $config = []): void
    {
        if (!empty($config['listFn'])) {
            $items = $config['listFn']();
        } else {
            $items = $modelClass::findAll();
        }
        AuthMiddleware::jsonResponse(['ok' => true, 'items' => $items]);
    }

    private static function extractPayload(array $config, array $body): array
    {
        $payload = [];
        foreach ($config['fields'] as $f) {
            $name = $f['name'];
            $raw = $body[$name] ?? '';
            $val = is_string($raw) ? trim($raw) : $raw;
            $required = $f['required'] ?? true;

            if ($required && ($val === '' || $val === null)) {
                $label = $f['label'] ?? $name;
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => "{$label} is required."], 400);
            }
            $payload[$name] = $val ?? '';
        }

        if (!empty($config['beforeCreate'])) {
            $errMsg = $config['beforeCreate']($payload);
            if ($errMsg !== null) {
                AuthMiddleware::jsonResponse(['ok' => false, 'msg' => $errMsg], 400);
            }
        }
        return $payload;
    }

    public static function create(string $modelClass, array $config, ?array $admin = null): void
    {
        $body    = AuthMiddleware::readJsonBody();
        $payload = self::extractPayload($config, $body);
        $created = $modelClass::create($payload);

        if (!empty($config['afterCreate'])) {
            $config['afterCreate']($created, $payload);
        }

        if ($admin) {
            AuditLog::record(
                $admin,
                'create_' . strtolower($config['entityName']),
                strtolower($config['entityName']),
                $created['id'] ?? '',
                "Created {$config['entityName']}: " . json_encode($payload, JSON_UNESCAPED_UNICODE)
            );
        }

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $created,
            'msg'  => "{$config['entityName']} added successfully.",
        ], 201);
    }

    public static function update(string $modelClass, array $config, string $id, ?array $admin = null): void
    {
        $existing = $modelClass::findById($id);
        if (!$existing) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => "{$config['entityName']} not found."], 404);
        }

        $body    = AuthMiddleware::readJsonBody();
        $payload = self::extractPayload($config, $body);
        $updated = $modelClass::updateById($id, $payload);

        if ($admin) {
            AuditLog::record(
                $admin,
                'update_' . strtolower($config['entityName']),
                strtolower($config['entityName']),
                $id,
                "Updated {$config['entityName']} #{$id}: " . json_encode($payload, JSON_UNESCAPED_UNICODE)
            );
        }

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $updated,
            'msg'  => "{$config['entityName']} updated successfully.",
        ]);
    }

    public static function remove(string $modelClass, string $entityName, string $id, ?array $admin = null): void
    {
        $deleted = $modelClass::deleteById($id);
        if (!$deleted) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => "{$entityName} not found."], 404);
        }

        if ($admin) {
            AuditLog::record(
                $admin,
                'delete_' . strtolower($entityName),
                strtolower($entityName),
                $id,
                "Deleted {$entityName} #{$id}"
            );
        }

        AuthMiddleware::jsonResponse(['ok' => true, 'msg' => "{$entityName} deleted successfully."]);
    }
}
