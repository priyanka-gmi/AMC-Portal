<?php

declare(strict_types=1);

$pdo = getDbConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->query('SELECT id, rule_name, condition_json, action_json, priority, active, version, created_at, updated_at FROM global_rules ORDER BY priority DESC, id DESC');
    jsonResponse(['data' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $body = requestBody();
    $stmt = $pdo->prepare('INSERT INTO global_rules (rule_name, condition_json, action_json, priority, active, version) VALUES (:rule_name, :condition_json, :action_json, :priority, :active, :version)');
    $stmt->execute([
        'rule_name' => (string)($body['rule_name'] ?? 'Untitled Rule'),
        'condition_json' => json_encode($body['condition_json'] ?? new stdClass(), JSON_THROW_ON_ERROR),
        'action_json' => json_encode($body['action_json'] ?? new stdClass(), JSON_THROW_ON_ERROR),
        'priority' => (int)($body['priority'] ?? 1),
        'active' => array_key_exists('active', $body) ? ((bool)$body['active'] ? 1 : 0) : 1,
        'version' => (int)($body['version'] ?? 1),
    ]);

    jsonResponse(['message' => 'Rule created', 'id' => (int)$pdo->lastInsertId()], 201);
}

jsonResponse(['error' => 'Method not allowed'], 405);
