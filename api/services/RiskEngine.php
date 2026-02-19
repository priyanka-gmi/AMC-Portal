<?php

declare(strict_types=1);

class RiskEngine
{
    public function __construct(private PDO $pdo)
    {
    }

    public function run(): array
    {
        $clientsStmt = $this->pdo->query('SELECT id, contract_end_date, amc_total_hours, amc_remaining_hours, payment_status FROM clients');
        $clients = $clientsStmt->fetchAll();
        $created = 0;

        foreach ($clients as $client) {
            $clientRules = $this->fetchClientRules((int)$client['id']);

            $usageThreshold = $clientRules['usage_alert_threshold'] ?? 80;
            $renewalNotice = $clientRules['renewal_notice_days'] ?? 30;

            $usagePercent = $this->usagePercent((int)$client['amc_total_hours'], (int)$client['amc_remaining_hours']);
            if ($usagePercent > (float)$usageThreshold) {
                $created += $this->createRiskFlagIfMissing((int)$client['id'], 'usage_above_threshold', 'high');
            }

            if ((int)$client['amc_remaining_hours'] < 5) {
                $created += $this->createRiskFlagIfMissing((int)$client['id'], 'remaining_hours_low', 'high');
            }

            if ($this->renewalWithinDays((string)$client['contract_end_date'], (int)$renewalNotice)) {
                $created += $this->createRiskFlagIfMissing((int)$client['id'], 'renewal_due', 'medium');
            }

            if (strtolower((string)$client['payment_status']) === 'overdue') {
                $created += $this->createRiskFlagIfMissing((int)$client['id'], 'payment_overdue', 'critical');
            }
        }

        return ['processed_clients' => count($clients), 'created_flags' => $created];
    }

    private function fetchClientRules(int $clientId): array
    {
        $stmt = $this->pdo->prepare('SELECT renewal_notice_days, usage_alert_threshold FROM client_rules WHERE client_id = :client_id LIMIT 1');
        $stmt->execute(['client_id' => $clientId]);
        $row = $stmt->fetch();
        return $row ?: [];
    }

    private function createRiskFlagIfMissing(int $clientId, string $type, string $severity): int
    {
        $check = $this->pdo->prepare('SELECT id FROM risk_flags WHERE client_id = :client_id AND flag_type = :flag_type AND resolved = 0 LIMIT 1');
        $check->execute(['client_id' => $clientId, 'flag_type' => $type]);
        if ($check->fetch()) {
            return 0;
        }

        $insert = $this->pdo->prepare('INSERT INTO risk_flags (client_id, flag_type, severity, resolved, created_at) VALUES (:client_id, :flag_type, :severity, 0, NOW())');
        $insert->execute([
            'client_id' => $clientId,
            'flag_type' => $type,
            'severity' => $severity,
        ]);
        return 1;
    }

    private function usagePercent(int $total, int $remaining): float
    {
        if ($total <= 0) {
            return 0;
        }
        return (($total - $remaining) / $total) * 100;
    }

    private function renewalWithinDays(string $contractEndDate, int $days): bool
    {
        if ($contractEndDate === '') {
            return false;
        }
        $today = new DateTime(date('Y-m-d'));
        $end = new DateTime($contractEndDate);
        $diff = (int)$today->diff($end)->format('%r%a');
        return $diff >= 0 && $diff <= $days;
    }
}
