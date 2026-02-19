INSERT INTO clients (name, contract_start_date, contract_end_date, amc_total_hours, amc_remaining_hours, renewal_status, payment_status, assigned_cs, assigned_sales)
VALUES
('Acme Manufacturing', CURDATE() - INTERVAL 10 MONTH, CURDATE() + INTERVAL 20 DAY, 120, 15, 'active', 'paid', 'Sara Ops', 'Naveen Sales'),
('BlueWave Logistics', CURDATE() - INTERVAL 8 MONTH, CURDATE() + INTERVAL 10 DAY, 100, 3, 'active', 'overdue', 'John CS', 'Rita Sales');

INSERT INTO client_rules (client_id, renewal_notice_days, usage_alert_threshold, grace_hours, special_terms, override_global_rules, override_expiry_date)
VALUES
(1, 45, 75, 8, 'Priority support and proactive reviews', TRUE, DATE_ADD(NOW(), INTERVAL 30 DAY)),
(2, 30, 80, 5, 'Escalate billing concerns quickly', FALSE, NULL);

INSERT INTO global_rules (rule_name, condition_json, action_json, priority, active, version)
VALUES
('High Usage Alert', '{"usage_above_percent": 80}', '{"action":"notify_cs","urgency":"high"}', 100, TRUE, 1),
('Low Remaining Hours', '{"remaining_hours_less_than": 5}', '{"action":"schedule_renewal_call","urgency":"critical"}', 90, TRUE, 1),
('Renewal Due Soon', '{"renewal_within_days": 30}', '{"action":"start_renewal_workflow","urgency":"medium"}', 80, TRUE, 1);

INSERT INTO client_contacts (client_id, name, designation, department, email, phone, primary_contact, escalation_level, active)
VALUES
(1, 'Mila Santos', 'IT Manager', 'Technology', 'mila.santos@acme.local', '+1-555-1100', TRUE, 1, TRUE),
(2, 'Ahmed Raza', 'Operations Lead', 'Operations', 'ahmed.raza@bluewave.local', '+1-555-2200', TRUE, 1, TRUE);
