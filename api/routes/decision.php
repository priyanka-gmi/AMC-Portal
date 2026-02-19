<?php

declare(strict_types=1);

$pdo = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$body = requestBody();

$stmt = $pdo->prepare('INSERT INTO decision_log (client_id, scenario_type, recommended_action_json, final_decision_json, override_reason, decided_by, decision_date, review_date) VALUES (:client_id, :scenario_type, :recommended_action_json, :final_decision_json, :override_reason, :decided_by, NOW(), :review_date)');
$stmt->execute([
    'client_id' => (int)($body['client_id'] ?? 0),
    'scenario_type' => (string)($body['scenario_type'] ?? 'general'),
    'recommended_action_json' => json_encode($body['recommended_action_json'] ?? new stdClass(), JSON_THROW_ON_ERROR),
    'final_decision_json' => json_encode($body['final_decision_json'] ?? new stdClass(), JSON_THROW_ON_ERROR),
    'override_reason' => $body['override_reason'] ?? null,
    'decided_by' => (string)($body['decided_by'] ?? 'system'),
    'review_date' => $body['review_date'] ?? null,
]);

jsonResponse(['message' => 'Decision logged', 'id' => (int)$pdo->lastInsertId()], 201);
