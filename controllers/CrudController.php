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

    public static function create(string $modelClass, array $config): void
    {
        $body = AuthMiddleware::readJsonBody();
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

        $created = $modelClass::create($payload);

        if (!empty($config['afterCreate'])) {
            $config['afterCreate']($created, $payload);
        }

        AuthMiddleware::jsonResponse([
            'ok'   => true,
            'item' => $created,
            'msg'  => "{$config['entityName']} added successfully.",
        ], 201);
    }

    public static function remove(string $modelClass, string $entityName, string $id): void
    {
        $deleted = $modelClass::deleteById($id);
        if (!$deleted) {
            AuthMiddleware::jsonResponse(['ok' => false, 'msg' => "{$entityName} not found."], 404);
        }
        AuthMiddleware::jsonResponse(['ok' => true, 'msg' => "{$entityName} deleted successfully."]);
    }
}
