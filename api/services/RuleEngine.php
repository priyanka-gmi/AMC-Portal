<?php

declare(strict_types=1);

class RuleEngine
{
    public function __construct(private PDO $pdo)
    {
    }

    public function evaluateScenario(int $clientId, string $scenarioType = 'general'): array
    {
        $client = $this->fetchClient($clientId);
        if ($client === null) {
            throw new RuntimeException('Client not found');
        }

        $clientRules = $this->fetchClientRules($clientId);
        $rules = $this->fetchActiveGlobalRules();

        foreach ($rules as $rule) {
            $condition = json_decode((string)$rule['condition_json'], true) ?: [];
            if ($this->conditionMatches($condition, $client, $clientRules)) {
                return [
                    'client_id' => $clientId,
                    'scenario_type' => $scenarioType,
                    'matched_rule_id' => (int)$rule['id'],
                    'recommended_action' => json_decode((string)$rule['action_json'], true) ?: [],
                    'evaluated_at' => date('c'),
                ];
            }
        }

        return [
            'client_id' => $clientId,
            'scenario_type' => $scenarioType,
            'matched_rule_id' => null,
            'recommended_action' => ['action' => 'monitor'],
            'evaluated_at' => date('c'),
        ];
    }

    private function fetchClient(int $clientId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, contract_start_date, contract_end_date, amc_total_hours, amc_remaining_hours, renewal_status, payment_status, assigned_cs, assigned_sales FROM clients WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $clientId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function fetchClientRules(int $clientId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT client_id, renewal_notice_days, usage_alert_threshold, grace_hours, special_terms, override_global_rules, override_expiry_date FROM client_rules WHERE client_id = :client_id LIMIT 1');
        $stmt->execute(['client_id' => $clientId]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        if ((int)$row['override_global_rules'] === 1 && !empty($row['override_expiry_date'])) {
            $expiry = new DateTime($row['override_expiry_date']);
            if ($expiry < new DateTime()) {
                $row['override_global_rules'] = 0;
            }
        }

        return $row;
    }

    private function fetchActiveGlobalRules(): array
    {
        $stmt = $this->pdo->query('SELECT id, rule_name, condition_json, action_json, priority FROM global_rules WHERE active = 1 ORDER BY priority DESC, id DESC');
        return $stmt->fetchAll();
    }

    private function conditionMatches(array $condition, array $client, ?array $clientRules): bool
    {
        $usagePercent = $this->calculateUsagePercent($client);
        $remainingHours = (int)$client['amc_remaining_hours'];
        $renewalWithinDays = $this->calculateRenewalWithinDays($client);

        foreach ($condition as $key => $value) {
            $threshold = (float)$value;
            if ($clientRules && (int)$clientRules['override_global_rules'] === 1) {
                if ($key === 'usage_above_percent' && isset($clientRules['usage_alert_threshold']) && $clientRules['usage_alert_threshold'] !== null) {
                    $threshold = (float)$clientRules['usage_alert_threshold'];
                }
                if ($key === 'renewal_within_days' && isset($clientRules['renewal_notice_days']) && $clientRules['renewal_notice_days'] !== null) {
                    $threshold = (float)$clientRules['renewal_notice_days'];
                }
                if ($key === 'remaining_hours_less_than' && isset($clientRules['grace_hours']) && $clientRules['grace_hours'] !== null) {
                    $threshold = (float)$clientRules['grace_hours'];
                }
            }

            $match = match ($key) {
                'usage_above_percent' => $usagePercent > $threshold,
                'remaining_hours_less_than' => $remainingHours < $threshold,
                'renewal_within_days' => $renewalWithinDays !== null && $renewalWithinDays <= $threshold,
                default => false,
            };

            if (!$match) {
                return false;
            }
        }

        return !empty($condition);
    }

    private function calculateUsagePercent(array $client): float
    {
        $total = (int)$client['amc_total_hours'];
        $remaining = (int)$client['amc_remaining_hours'];

        if ($total <= 0) {
            return 0.0;
        }

        return (($total - $remaining) / $total) * 100;
    }

    private function calculateRenewalWithinDays(array $client): ?int
    {
        if (empty($client['contract_end_date'])) {
            return null;
        }

        $end = new DateTime((string)$client['contract_end_date']);
        $today = new DateTime(date('Y-m-d'));
        $interval = $today->diff($end);
        return (int)$interval->format('%r%a');
    }
}
