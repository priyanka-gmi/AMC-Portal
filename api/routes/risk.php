<?php

declare(strict_types=1);

$pdo = getDbConnection();
$route = $_GET['route'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

if ($route === 'run-risk-check') {
    if ($method !== 'GET') {
        jsonResponse(['error' => 'Method not allowed'], 405);
    }

    $engine = new RiskEngine($pdo);
    $result = $engine->run();
    jsonResponse(['message' => 'Risk check completed', 'data' => $result]);
}

if ($method !== 'GET') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = min(100, max(1, (int)($_GET['limit'] ?? 25)));
$offset = ($page - 1) * $limit;

$stmt = $pdo->prepare('SELECT id, client_id, flag_type, severity, resolved, created_at FROM risk_flags ORDER BY resolved ASC, created_at DESC LIMIT :limit OFFSET :offset');
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

jsonResponse(['data' => $stmt->fetchAll(), 'pagination' => ['page' => $page, 'limit' => $limit]]);
