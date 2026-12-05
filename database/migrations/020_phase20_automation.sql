USE slp_ministries;

-- Configurable automation rules.
CREATE TABLE IF NOT EXISTS automation_rules (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(60) NOT NULL UNIQUE,
    name VARCHAR(160) NOT NULL,
    area ENUM('members','visitors','gen12','academy','leadership','events') NOT NULL,
    trigger_type VARCHAR(60) NOT NULL,
    conditions TEXT NULL,
    action VARCHAR(160) NOT NULL,
    notify_role VARCHAR(80) NULL,
    notify_user_id INT UNSIGNED NULL,
    channel ENUM('inapp','whatsapp','sms','email') NOT NULL DEFAULT 'inapp',
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    last_run_at DATETIME NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Log of automated actions — dedupe + audit.
CREATE TABLE IF NOT EXISTS automation_runs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rule_id INT UNSIGNED NOT NULL,
    subject_type VARCHAR(40) NULL,
    subject_id INT UNSIGNED NULL,
    action VARCHAR(160) NOT NULL,
    status ENUM('success','failed','skipped') NOT NULL DEFAULT 'success',
    detail VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_rule (rule_id),
    INDEX idx_subject (subject_id),
    UNIQUE KEY uq_dedupe (rule_id, subject_type, subject_id, action(60))
) ENGINE=InnoDB;
