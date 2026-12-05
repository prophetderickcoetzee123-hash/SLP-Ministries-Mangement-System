-- ==========================================================================
-- SPRINGS OF LIFE â€” Core database schema
-- Import via phpMyAdmin or: mysql -u root < database/schema.sql
-- ==========================================================================

CREATE DATABASE IF NOT EXISTS slp_ministries
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE slp_ministries;

-- --------------------------------------------------------------------------
-- Users & roles
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(120) NOT NULL,
    email         VARCHAR(160) NOT NULL UNIQUE,
    username      VARCHAR(60) NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('apostolic_overseer','main_leadership','discipleship_training','gen12_head_leader','gen12_group_leader','sunday_school_leader','youth_leader','hospitality_leader','care_leader','administration_leader','outreach_leader','finance_team','pastoral_team','academy_instructor','member') NOT NULL DEFAULT 'member',
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    must_change_password TINYINT(1) NOT NULL DEFAULT 0,
    mfa_secret    VARCHAR(64) NULL,
    mfa_enabled   TINYINT(1) NOT NULL DEFAULT 0,
    gen12_group_id INT UNSIGNED NULL,
    invited_at    DATETIME NULL,
    activated_at  DATETIME NULL,
    suspended_at  DATETIME NULL,
    last_login_at DATETIME NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- Security tables: login attempts, password resets, device sessions
-- --------------------------------------------------------------------------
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

-- --------------------------------------------------------------------------
-- Members & visitors
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS members (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NULL,
    member_no     VARCHAR(20) NOT NULL UNIQUE,
    name          VARCHAR(160) NOT NULL,
    first_name    VARCHAR(80) NULL,
    surname       VARCHAR(80) NULL,
    preferred_name VARCHAR(80) NULL,
    phone         VARCHAR(40) NULL,
    whatsapp_number VARCHAR(40) NULL,
    email         VARCHAR(160) NULL,
    gender        ENUM('male','female','other') NULL,
    birth_date    DATE NULL,
    address       VARCHAR(255) NULL,
    emergency_contact_name VARCHAR(120) NULL,
    emergency_contact_phone VARCHAR(40) NULL,
    gen12_group_id INT UNSIGNED NULL,
    lane_id       INT UNSIGNED NULL,
    ministry_involvement VARCHAR(180) NULL,
    academy_level TINYINT UNSIGNED NULL DEFAULT 0,
    photo_path    VARCHAR(255) NULL,
    baptism_date  DATE NULL,
    dedication_date DATE NULL,
    consent_whatsapp TINYINT(1) NOT NULL DEFAULT 1,
    consent_sms   TINYINT(1) NOT NULL DEFAULT 0,
    consent_email TINYINT(1) NOT NULL DEFAULT 1,
    status        ENUM('active','inactive','transferred','deceased') NOT NULL DEFAULT 'active',
    member_category ENUM('first_time_visitor','returning_visitor','new_member','active_member','inactive_member','transferred_member','archived_member') NOT NULL DEFAULT 'new_member',
    account_status ENUM('active','invited','suspended','archived') NOT NULL DEFAULT 'active',
    joined_at     DATE NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_joined (joined_at),
    INDEX idx_user (user_id)
) ENGINE=InnoDB;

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

CREATE TABLE IF NOT EXISTS visitors (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(160) NOT NULL,
    phone         VARCHAR(40) NULL,
    visit_date    DATE NOT NULL,
    is_returning  TINYINT(1) NOT NULL DEFAULT 0,
    referral      VARCHAR(160) NULL,
    converted_to_member_id INT UNSIGNED NULL,
    notes         TEXT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_visit_date (visit_date)
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- Pastoral follow-ups
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS follow_ups (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id     INT UNSIGNED NULL,
    visitor_id    INT UNSIGNED NULL,
    type          ENUM('visitor','absentee','new_member','pastoral_visit','prayer','counselling') NOT NULL DEFAULT 'visitor',
    description   TEXT NULL,
    assigned_to   INT UNSIGNED NULL,
    due_date      DATE NULL,
    status        ENUM('pending','scheduled','completed','cancelled') NOT NULL DEFAULT 'pending',
    completed_at  DATETIME NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status_due (status, due_date)
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- Events & calendar
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS events (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(180) NOT NULL,
    description   TEXT NULL,
    event_date    DATE NOT NULL,
    start_time    TIME NULL,
    end_time      TIME NULL,
    venue         VARCHAR(180) NULL,
    category      ENUM('service','prayer','conference','fellowship','other') NOT NULL DEFAULT 'other',
    organizer_id  INT UNSIGNED NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_event_date (event_date)
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- GEN 12 groups & attendance
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS gen12_groups (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(120) NOT NULL,
    leader_id     INT UNSIGNED NULL,
    meeting_day   VARCHAR(20) NULL,
    meeting_time  TIME NULL,
    venue         VARCHAR(180) NULL,
    is_active     TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS attendance (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    group_id      INT UNSIGNED NOT NULL,
    meeting_date  DATE NOT NULL,
    present_count INT UNSIGNED NOT NULL DEFAULT 0,
    absent_count  INT UNSIGNED NOT NULL DEFAULT 0,
    notes         TEXT NULL,
    recorded_by   INT UNSIGNED NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_group_date (group_id, meeting_date)
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- Finance / giving
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS giving_transactions (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id     INT UNSIGNED NULL,
    category      ENUM('tithes','offerings','building-fund','donations','other') NOT NULL DEFAULT 'offerings',
    amount        DECIMAL(12,2) NOT NULL,
    txn_date      DATE NOT NULL,
    method        ENUM('cash','mobile','bank','card') NOT NULL DEFAULT 'cash',
    reference     VARCHAR(120) NULL,
    recorded_by   INT UNSIGNED NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_txn_date (txn_date),
    INDEX idx_category (category)
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- Leadership lanes
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS leadership_lanes (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(120) NOT NULL,
    leader_id     INT UNSIGNED NULL,
    objective     TEXT NULL,
    target_pct    TINYINT UNSIGNED NOT NULL DEFAULT 100,
    current_pct   TINYINT UNSIGNED NOT NULL DEFAULT 0,
    status        ENUM('on_track','attention','intervention','completed','pending') NOT NULL DEFAULT 'pending',
    pending_issues INT UNSIGNED NOT NULL DEFAULT 0,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- Seed: admin user + reference data
-- --------------------------------------------------------------------------
INSERT INTO users (name, email, password_hash, role) VALUES
('Prophet Derick Coetzee', 'overseer@slpmsystem.na', '$2y$12$1eDgrtniJanBto8p/Ptb.uuZuc5Grv8pSXiapya0LctT5tS3UGjn6', 'apostolic_overseer'),
('Main Leadership', 'leadership@slpmsystem.na', '$2y$12$1eDgrtniJanBto8p/Ptb.uuZuc5Grv8pSXiapya0LctT5tS3UGjn6', 'main_leadership'),
('Discipleship Training Lane', 'training@slpmsystem.na', '$2y$12$1eDgrtniJanBto8p/Ptb.uuZuc5Grv8pSXiapya0LctT5tS3UGjn6', 'discipleship_training'),
('Finance Team', 'finance@slpmsystem.na', '$2y$12$1eDgrtniJanBto8p/Ptb.uuZuc5Grv8pSXiapya0LctT5tS3UGjn6', 'finance_team'),
('Pastoral Care Team', 'pastoral@slpmsystem.na', '$2y$12$1eDgrtniJanBto8p/Ptb.uuZuc5Grv8pSXiapya0LctT5tS3UGjn6', 'pastoral_team');

INSERT INTO gen12_groups (name, meeting_day, meeting_time, venue) VALUES
('GEN 12 Group 1', 'Saturday', '17:00:00', 'Main Hall'),
('GEN 12 Group 2', 'Sunday',  '09:00:00', 'Fellowship Hall'),
('GEN 12 Group 3', 'Wednesday', '18:30:00', 'Annex');

INSERT INTO leadership_lanes (name, objective, current_pct, status, pending_issues) VALUES
('Main Leadership',        'Overall church leadership and Academy management', 78, 'on_track',      1),
('Discipleship Training',  'Independent training monitoring and reporting',    85, 'on_track',      0),
('Hospitality',            'Welcome teams, visitor reception, service readiness', 66, 'attention',  2),
('Care & Follow-Up',       'Member care, follow-up assignments, retention',    72, 'attention',     3),
('Administration',         'Records, operations, approvals, administration',   88, 'on_track',      1),
('Outreach',               'Evangelism, outreach activities, new connections', 54, 'pending',       2);

-- --------------------------------------------------------------------------
-- Audit trail (all sensitive actions)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_log (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NULL,
    action      VARCHAR(80) NOT NULL,
    module      VARCHAR(60) NULL,
    description TEXT NULL,
    ip_address  VARCHAR(45) NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- --------------------------------------------------------------------------
-- Academy learner profiles — every member/leader links to central Member ID
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS learner_profiles (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id        INT UNSIGNED NOT NULL UNIQUE,
    user_id          INT UNSIGNED NULL,
    academy_level    TINYINT UNSIGNED NOT NULL DEFAULT 1,
    current_course   VARCHAR(160) NULL,
    progress_pct     TINYINT UNSIGNED NOT NULL DEFAULT 0,
    status           ENUM('enrolled','in_progress','completed','paused') NOT NULL DEFAULT 'enrolled',
    enrolled_at      DATE NULL,
    completed_at     DATE NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_member (member_id),
    INDEX idx_level (academy_level)
) ENGINE=InnoDB;
