USE slp_ministries;

-- Confidential pastoral care cases — RESTRICTED module.
CREATE TABLE IF NOT EXISTS pastoral_cases (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    case_no VARCHAR(20) NOT NULL UNIQUE,
    member_id INT UNSIGNED NULL,
    visitor_id INT UNSIGNED NULL,
    title VARCHAR(200) NOT NULL,
    category ENUM('counselling','prayer_support','crisis','grief','marriage','family','addiction','other') NOT NULL DEFAULT 'counselling',
    severity ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
    status ENUM('open','in_progress','follow_up','closed','reopened') NOT NULL DEFAULT 'open',
    assigned_to INT UNSIGNED NULL,
    opened_by INT UNSIGNED NULL,
    opened_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    closed_at DATETIME NULL,
    closed_by INT UNSIGNED NULL,
    follow_up_date DATE NULL,
    is_sensitive TINYINT(1) NOT NULL DEFAULT 1,
    INDEX idx_member (member_id),
    INDEX idx_status (status),
    INDEX idx_assignee (assigned_to),
    INDEX idx_followup (follow_up_date)
) ENGINE=InnoDB;

-- Case notes — confidential, append-only.
CREATE TABLE IF NOT EXISTS pastoral_notes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    case_id INT UNSIGNED NOT NULL,
    note TEXT NOT NULL,
    is_confidential TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_case (case_id)
) ENGINE=InnoDB;

-- Appointments.
CREATE TABLE IF NOT EXISTS pastoral_appointments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    case_id INT UNSIGNED NULL,
    member_id INT UNSIGNED NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NULL,
    type ENUM('counselling','prayer','check_in','visit','call','other') NOT NULL DEFAULT 'counselling',
    location VARCHAR(160) NULL,
    status ENUM('scheduled','completed','missed','cancelled') NOT NULL DEFAULT 'scheduled',
    notes VARCHAR(255) NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_date (appointment_date),
    INDEX idx_case (case_id)
) ENGINE=InnoDB;

-- Referrals to other ministries/departments.
CREATE TABLE IF NOT EXISTS pastoral_referrals (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    case_id INT UNSIGNED NOT NULL,
    referred_to VARCHAR(120) NOT NULL,
    reason TEXT NULL,
    status ENUM('pending','accepted','completed','declined') NOT NULL DEFAULT 'pending',
    referred_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_case (case_id)
) ENGINE=InnoDB;

-- Secure document attachments (metadata only — files in protected dir).
CREATE TABLE IF NOT EXISTS pastoral_documents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    case_id INT UNSIGNED NOT NULL,
    filename VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_size INT UNSIGNED NULL,
    mime VARCHAR(80) NULL,
    classification ENUM('confidential','restricted','internal') NOT NULL DEFAULT 'confidential',
    uploaded_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_case (case_id)
) ENGINE=InnoDB;
