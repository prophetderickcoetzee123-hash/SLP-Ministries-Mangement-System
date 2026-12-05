USE slp_ministries;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS username VARCHAR(60) NULL UNIQUE AFTER email,
    ADD COLUMN IF NOT EXISTS must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active,
    ADD COLUMN IF NOT EXISTS mfa_secret VARCHAR(64) NULL AFTER must_change_password,
    ADD COLUMN IF NOT EXISTS mfa_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER mfa_secret,
    ADD COLUMN IF NOT EXISTS gen12_group_id INT UNSIGNED NULL AFTER mfa_enabled,
    ADD COLUMN IF NOT EXISTS invited_at DATETIME NULL AFTER gen12_group_id,
    ADD COLUMN IF NOT EXISTS activated_at DATETIME NULL AFTER invited_at,
    ADD COLUMN IF NOT EXISTS suspended_at DATETIME NULL AFTER activated_at,
    ADD COLUMN IF NOT EXISTS last_login_at DATETIME NULL AFTER suspended_at;

CREATE TABLE IF NOT EXISTS login_attempts (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email        VARCHAR(160) NOT NULL,
    ip_address   VARCHAR(45) NULL,
    successful   TINYINT(1) NOT NULL DEFAULT 0,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_time (email, attempted_at),
    INDEX idx_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_resets (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email      VARCHAR(160) NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at    DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_sessions (
    id            VARCHAR(128) PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    ip_address    VARCHAR(45) NULL,
    user_agent    VARCHAR(255) NULL,
    last_activity DATETIME NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id)
) ENGINE=InnoDB;

-- Link member records to user accounts (member self-service, IDOR scoping).
ALTER TABLE members
    ADD COLUMN IF NOT EXISTS user_id INT UNSIGNED NULL AFTER id,
    ADD INDEX IF NOT EXISTS idx_user (user_id);

-- Backfill usernames from emails for existing accounts.
UPDATE users SET username = SUBSTRING_INDEX(email, '@', 1) WHERE username IS NULL;
