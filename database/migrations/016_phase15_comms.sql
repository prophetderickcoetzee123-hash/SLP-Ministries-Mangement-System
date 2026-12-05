USE slp_ministries;

-- Message templates.
CREATE TABLE IF NOT EXISTS comm_templates (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    channel ENUM('whatsapp','sms','email','inapp') NOT NULL DEFAULT 'whatsapp',
    subject VARCHAR(180) NULL,
    body TEXT NOT NULL,
    category ENUM('welcome','followup','birthday','invitation','reminder','announcement','training','event','general') NOT NULL DEFAULT 'general',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Outbound messages with provider-style status tracking.
CREATE TABLE IF NOT EXISTS comm_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    template_id INT UNSIGNED NULL,
    channel ENUM('whatsapp','sms','email','inapp') NOT NULL,
    recipient_type ENUM('member','user','group','broadcast') NOT NULL DEFAULT 'member',
    recipient_id INT UNSIGNED NULL,
    recipient_label VARCHAR(160) NULL,
    subject VARCHAR(180) NULL,
    body TEXT NOT NULL,
    status ENUM('draft','pending_approval','queued','sent','delivered','read','failed','replied','cancelled') NOT NULL DEFAULT 'queued',
    provider_ref VARCHAR(120) NULL,
    error TEXT NULL,
    sent_by INT UNSIGNED NULL,
    approved_by INT UNSIGNED NULL,
    approved_at DATETIME NULL,
    sent_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_channel (channel),
    INDEX idx_recipient (recipient_id)
) ENGINE=InnoDB;
