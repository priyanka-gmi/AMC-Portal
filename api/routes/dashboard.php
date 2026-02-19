<?php

declare(strict_types=1);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$pdo = getDbConnection();

$usageStmt = $pdo->query('SELECT c.id, c.name, ((c.amc_total_hours - c.amc_remaining_hours) / NULLIF(c.amc_total_hours, 0)) * 100 AS usage_percent, COALESCE(cr.usage_alert_threshold, 80) AS threshold FROM clients c LEFT JOIN client_rules cr ON cr.client_id = c.id HAVING usage_percent > threshold');
$usage = $usageStmt->fetchAll();

$remainingStmt = $pdo->query('SELECT id, name, amc_remaining_hours FROM clients WHERE amc_remaining_hours < 5 ORDER BY amc_remaining_hours ASC');
$remaining = $remainingStmt->fetchAll();

$renewalStmt = $pdo->query('SELECT id, name, contract_end_date FROM clients WHERE contract_end_date IS NOT NULL AND contract_end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) ORDER BY contract_end_date ASC');
$renewals = $renewalStmt->fetchAll();

$riskStmt = $pdo->query('SELECT id, client_id, flag_type, severity, resolved, created_at FROM risk_flags WHERE resolved = 0 ORDER BY created_at DESC');
$openRisks = $riskStmt->fetchAll();

jsonResponse([
    'data' => [
        'clients_above_usage_threshold' => $usage,
        'clients_remaining_below_five' => $remaining,
        'clients_renewal_within_30_days' => $renewals,
        'open_risk_flags' => $openRisks,
    ],
]);
