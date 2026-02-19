<?php

declare(strict_types=1);

$pdo = getDbConnection();
$route = $_GET['route'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

if ($route === 'clients-contacts') {
    if ($method === 'GET') {
        $clientId = (int)($_GET['id'] ?? 0);
        if ($clientId <= 0) {
            jsonResponse(['error' => 'id is required'], 422);
        }

        $stmt = $pdo->prepare('SELECT id, client_id, name, designation, department, email, phone, primary_contact, escalation_level, active FROM client_contacts WHERE client_id = :client_id ORDER BY escalation_level ASC, id ASC');
        $stmt->execute(['client_id' => $clientId]);
        jsonResponse(['data' => $stmt->fetchAll()]);
    }

    if ($method === 'POST') {
        $body = requestBody();
        $stmt = $pdo->prepare('INSERT INTO client_contacts (client_id, name, designation, department, email, phone, primary_contact, escalation_level, active) VALUES (:client_id, :name, :designation, :department, :email, :phone, :primary_contact, :escalation_level, :active)');
        $stmt->execute([
            'client_id' => (int)($body['client_id'] ?? 0),
            'name' => (string)($body['name'] ?? ''),
            'designation' => $body['designation'] ?? null,
            'department' => $body['department'] ?? null,
            'email' => $body['email'] ?? null,
            'phone' => $body['phone'] ?? null,
            'primary_contact' => !empty($body['primary_contact']) ? 1 : 0,
            'escalation_level' => isset($body['escalation_level']) ? (int)$body['escalation_level'] : null,
            'active' => array_key_exists('active', $body) ? ((bool)$body['active'] ? 1 : 0) : 1,
        ]);

        jsonResponse(['message' => 'Contact created', 'id' => (int)$pdo->lastInsertId()], 201);
    }

    jsonResponse(['error' => 'Method not allowed'], 405);
}

if ($method !== 'GET') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($id) {
    $stmt = $pdo->prepare('SELECT id, name, contract_start_date, contract_end_date, amc_total_hours, amc_remaining_hours, renewal_status, payment_status, assigned_cs, assigned_sales, created_at, updated_at FROM clients WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $client = $stmt->fetch();

    if (!$client) {
        jsonResponse(['error' => 'Client not found'], 404);
    }

    jsonResponse(['data' => $client]);
}

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = min(100, max(1, (int)($_GET['limit'] ?? 25)));
$offset = ($page - 1) * $limit;

$countStmt = $pdo->query('SELECT COUNT(*) AS total FROM clients');
$total = (int)$countStmt->fetch()['total'];

$stmt = $pdo->prepare('SELECT id, name, contract_start_date, contract_end_date, amc_total_hours, amc_remaining_hours, renewal_status, payment_status, assigned_cs, assigned_sales, created_at, updated_at FROM clients ORDER BY id DESC LIMIT :limit OFFSET :offset');
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

jsonResponse([
    'data' => $stmt->fetchAll(),
    'pagination' => [
        'page' => $page,
        'limit' => $limit,
        'total' => $total,
    ],
]);
