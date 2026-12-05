USE slp_ministries;

-- Expand visitors for full registration capture + follow-up workflow.
ALTER TABLE visitors
    ADD COLUMN IF NOT EXISTS whatsapp_number VARCHAR(40) NULL AFTER phone,
    ADD COLUMN IF NOT EXISTS email VARCHAR(160) NULL AFTER whatsapp_number,
    ADD COLUMN IF NOT EXISTS service_attended VARCHAR(120) NULL,
    ADD COLUMN IF NOT EXISTS household_size TINYINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS children_accompanying TINYINT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS heard_about VARCHAR(120) NULL,
    ADD COLUMN IF NOT EXISTS followup_consent TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS assigned_to INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS priority ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
    ADD COLUMN IF NOT EXISTS status ENUM('new_visitor','awaiting_assignment','contact_attempted','contacted','awaiting_response','invited_back','returned','invited_gen12','connected_gen12','became_member','followup_completed','no_response','do_not_contact') NOT NULL DEFAULT 'new_visitor',
    ADD COLUMN IF NOT EXISTS last_contact_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP;

-- Return-visit tracking.
CREATE TABLE IF NOT EXISTS visitor_visits (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    visitor_id     INT UNSIGNED NOT NULL,
    visit_date     DATE NOT NULL,
    service_attended VARCHAR(120) NULL,
    recorded_by    INT UNSIGNED NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_visitor (visitor_id)
) ENGINE=InnoDB;

-- Contact history for every follow-up interaction.
CREATE TABLE IF NOT EXISTS follow_up_contacts (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    visitor_id    INT UNSIGNED NULL,
    member_id     INT UNSIGNED NULL,
    follow_up_id  INT UNSIGNED NULL,
    channel       ENUM('phone','whatsapp','sms','email','visit','other') NOT NULL DEFAULT 'phone',
    outcome       ENUM('sent','delivered','read','replied','failed','no_answer','wrong_number') NOT NULL DEFAULT 'sent',
    note          TEXT NULL,
    contacted_by  INT UNSIGNED NULL,
    contacted_at  DATETIME NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_visitor (visitor_id),
    INDEX idx_followup (follow_up_id)
) ENGINE=InnoDB;

-- Extend follow-up tasks: next action, priority, escalation.
ALTER TABLE follow_ups
    ADD COLUMN IF NOT EXISTS next_action VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS priority ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
    ADD COLUMN IF NOT EXISTS escalated TINYINT(1) NOT NULL DEFAULT 0;

-- In-app notifications (bell panel).
CREATE TABLE IF NOT EXISTS notifications (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NULL,
    type       VARCHAR(40) NOT NULL DEFAULT 'info',
    message    VARCHAR(255) NOT NULL,
    link       VARCHAR(255) NULL,
    is_read    TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_unread (user_id, is_read)
) ENGINE=InnoDB;
