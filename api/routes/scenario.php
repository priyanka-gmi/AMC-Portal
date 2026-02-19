<?php

declare(strict_types=1);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$body = requestBody();
$clientId = (int)($body['client_id'] ?? 0);
$scenarioType = (string)($body['scenario_type'] ?? 'general');

if ($clientId <= 0) {
    jsonResponse(['error' => 'client_id is required'], 422);
}

$engine = new RuleEngine(getDbConnection());

try {
    $result = $engine->evaluateScenario($clientId, $scenarioType);
    jsonResponse(['data' => $result]);
} catch (RuntimeException $e) {
    jsonResponse(['error' => $e->getMessage()], 404);
}
