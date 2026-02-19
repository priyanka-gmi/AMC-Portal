CREATE TABLE clients (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  contract_start_date DATE,
  contract_end_date DATE,
  amc_total_hours INT NOT NULL,
  amc_remaining_hours INT NOT NULL,
  renewal_status VARCHAR(50),
  payment_status VARCHAR(50),
  assigned_cs VARCHAR(100),
  assigned_sales VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX(name)
);

CREATE TABLE client_contacts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT NOT NULL,
  name VARCHAR(255) NOT NULL,
  designation VARCHAR(255),
  department VARCHAR(255),
  email VARCHAR(255),
  phone VARCHAR(50),
  primary_contact BOOLEAN DEFAULT FALSE,
  escalation_level INT,
  active BOOLEAN DEFAULT TRUE,
  INDEX(client_id)
);

CREATE TABLE client_rules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT UNIQUE,
  renewal_notice_days INT,
  usage_alert_threshold INT,
  grace_hours INT,
  special_terms TEXT,
  override_global_rules BOOLEAN DEFAULT FALSE,
  override_expiry_date DATETIME,
  INDEX(client_id)
);

CREATE TABLE global_rules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  rule_name VARCHAR(255),
  condition_json JSON,
  action_json JSON,
  priority INT,
  active BOOLEAN DEFAULT TRUE,
  version INT DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX(priority)
);

CREATE TABLE decision_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT,
  scenario_type VARCHAR(100),
  recommended_action_json JSON,
  final_decision_json JSON,
  override_reason TEXT,
  decided_by VARCHAR(255),
  decision_date DATETIME DEFAULT CURRENT_TIMESTAMP,
  review_date DATETIME,
  INDEX(client_id)
);

CREATE TABLE risk_flags (
  id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT,
  flag_type VARCHAR(100),
  severity VARCHAR(20),
  resolved BOOLEAN DEFAULT FALSE,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX(client_id),
  INDEX(resolved)
);
