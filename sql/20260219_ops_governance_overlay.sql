ALTER TABLE clients
  ADD COLUMN cs_owner VARCHAR(150) NULL,
  ADD COLUMN account_manager VARCHAR(150) NULL,
  ADD COLUMN escalation_contact VARCHAR(255) NULL,
  ADD COLUMN internal_notes TEXT NULL,
  ADD COLUMN risk_override ENUM('Low','Medium','High') NULL;

CREATE TABLE decision_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  client_id BIGINT UNSIGNED NOT NULL,
  context VARCHAR(100) NOT NULL,
  system_recommendation TEXT,
  final_decision TEXT,
  override_reason TEXT,
  decided_by VARCHAR(150),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX(client_id),
  FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
);

CREATE TABLE task_approvals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  task_id BIGINT UNSIGNED NOT NULL,
  requires_approval BOOLEAN DEFAULT TRUE,
  approved BOOLEAN DEFAULT FALSE,
  approved_at DATETIME NULL,
  approved_by VARCHAR(150) NULL,
  INDEX(task_id),
  FOREIGN KEY (task_id) REFERENCES tasks_main(id) ON DELETE CASCADE
);

CREATE TABLE report_exclusions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  task_id BIGINT UNSIGNED NOT NULL,
  client_id BIGINT UNSIGNED NOT NULL,
  month INT NOT NULL,
  year INT NOT NULL,
  reason TEXT,
  INDEX(client_id),
  INDEX(task_id)
);
