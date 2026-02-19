<?php

declare(strict_types=1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    echo json_encode(['ok' => true]);
    exit;
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/services/RuleEngine.php';
require_once __DIR__ . '/services/RiskEngine.php';
require_once __DIR__ . '/services/AsanaService.php';
require_once __DIR__ . '/services/AIAgentService.php';

function requestBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function jsonResponse(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

$route = $_GET['route'] ?? '';

switch ($route) {
    case 'clients':
        require __DIR__ . '/routes/clients.php';
        break;
    case 'clients-contacts':
        require __DIR__ . '/routes/clients.php';
        break;
    case 'rules':
        require __DIR__ . '/routes/rules.php';
        break;
    case 'scenario':
        require __DIR__ . '/routes/scenario.php';
        break;
    case 'decision':
        require __DIR__ . '/routes/decision.php';
        break;
    case 'risk':
        require __DIR__ . '/routes/risk.php';
        break;
    case 'run-risk-check':
        require __DIR__ . '/routes/risk.php';
        break;
    case 'dashboard':
        require __DIR__ . '/routes/dashboard.php';
        break;
    default:
        jsonResponse(['error' => 'Route not found', 'route' => $route], 404);
}
