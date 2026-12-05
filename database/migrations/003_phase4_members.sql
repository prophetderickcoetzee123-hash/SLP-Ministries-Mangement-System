USE slp_ministries;

ALTER TABLE members
    ADD COLUMN IF NOT EXISTS first_name VARCHAR(80) NULL AFTER name,
    ADD COLUMN IF NOT EXISTS surname VARCHAR(80) NULL AFTER first_name,
    ADD COLUMN IF NOT EXISTS preferred_name VARCHAR(80) NULL AFTER surname,
    ADD COLUMN IF NOT EXISTS whatsapp_number VARCHAR(40) NULL AFTER phone,
    ADD COLUMN IF NOT EXISTS emergency_contact_name VARCHAR(120) NULL,
    ADD COLUMN IF NOT EXISTS emergency_contact_phone VARCHAR(40) NULL,
    ADD COLUMN IF NOT EXISTS member_category ENUM('first_time_visitor','returning_visitor','new_member','active_member','inactive_member','transferred_member','archived_member') NOT NULL DEFAULT 'new_member' AFTER status,
    ADD COLUMN IF NOT EXISTS ministry_involvement VARCHAR(180) NULL,
    ADD COLUMN IF NOT EXISTS photo_path VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS baptism_date DATE NULL,
    ADD COLUMN IF NOT EXISTS dedication_date DATE NULL,
    ADD COLUMN IF NOT EXISTS consent_whatsapp TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS consent_sms TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS consent_email TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS account_status ENUM('active','invited','suspended','archived') NOT NULL DEFAULT 'active' AFTER member_category;

-- Per-member activity timeline (profile changes, assignments, merges, notes).
CREATE TABLE IF NOT EXISTS member_activities (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id   INT UNSIGNED NOT NULL,
    action      VARCHAR(80) NOT NULL,
    description TEXT NULL,
    user_id     INT UNSIGNED NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_member (member_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;
