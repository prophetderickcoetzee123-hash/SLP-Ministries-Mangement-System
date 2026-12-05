USE slp_ministries;

-- Church-wide service attendance (one row per service/date).
CREATE TABLE IF NOT EXISTS church_attendance (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    service_date DATE NOT NULL,
    present      INT UNSIGNED NOT NULL DEFAULT 0,
    first_time   INT UNSIGNED NOT NULL DEFAULT 0,
    notes        VARCHAR(255) NULL,
    recorded_by  INT UNSIGNED NULL,
    UNIQUE KEY uq_service_date (service_date)
) ENGINE=InnoDB;

-- Ministry-specific attendance (Sunday School, Youth, etc.).
CREATE TABLE IF NOT EXISTS ministry_attendance (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ministry     ENUM('sunday_school','youth','children','other') NOT NULL,
    session_date DATE NOT NULL,
    present      INT UNSIGNED NOT NULL DEFAULT 0,
    notes        VARCHAR(255) NULL,
    recorded_by  INT UNSIGNED NULL,
    INDEX idx_ministry_date (ministry, session_date)
) ENGINE=InnoDB;

-- Academy certificates & progression approvals.
CREATE TABLE IF NOT EXISTS academy_certificates (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id    INT UNSIGNED NOT NULL,
    level        TINYINT UNSIGNED NOT NULL,
    title        VARCHAR(160) NOT NULL,
    status       ENUM('pending','approved','issued','rejected') NOT NULL DEFAULT 'pending',
    requested_by INT UNSIGNED NULL,
    approved_by  INT UNSIGNED NULL,
    issued_at    DATE NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_member (member_id),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Outreach & evangelism activity log.
CREATE TABLE IF NOT EXISTS outreach_activities (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    activity_date   DATE NOT NULL,
    type            ENUM('crusade','street','school','visit','media','other') NOT NULL DEFAULT 'other',
    title           VARCHAR(180) NOT NULL,
    location        VARCHAR(180) NULL,
    participants    INT UNSIGNED NOT NULL DEFAULT 0,
    new_connections INT UNSIGNED NOT NULL DEFAULT 0,
    created_by      INT UNSIGNED NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_date (activity_date)
) ENGINE=InnoDB;
