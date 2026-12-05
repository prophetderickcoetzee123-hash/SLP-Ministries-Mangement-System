USE slp_ministries;

-- Attendance sessions (one per service/event/date/category).
CREATE TABLE IF NOT EXISTS attendance_sessions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category ENUM('sunday_service','tuesday_prayer','gen12','academy','leadership_meeting','sunday_school','youth','outreach','special_event') NOT NULL,
    session_date DATE NOT NULL,
    session_time TIME NULL,
    title VARCHAR(160) NULL,
    group_id INT UNSIGNED NULL,
    event_id INT UNSIGNED NULL,
    status ENUM('scheduled','held','cancelled') NOT NULL DEFAULT 'held',
    recorded_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_session (category, session_date, group_id),
    INDEX idx_date (session_date)
) ENGINE=InnoDB;

-- Per-member attendance records — NEVER auto-mark absent.
CREATE TABLE IF NOT EXISTS attendance_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    session_id INT UNSIGNED NOT NULL,
    member_id INT UNSIGNED NOT NULL,
    status ENUM('present','absent','excused','late','guest') NOT NULL DEFAULT 'present',
    guest_name VARCHAR(160) NULL,
    notes VARCHAR(255) NULL,
    recorded_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_record (session_id, member_id),
    INDEX idx_member (member_id),
    INDEX idx_session (session_id)
) ENGINE=InnoDB;

-- Correction audit trail.
CREATE TABLE IF NOT EXISTS attendance_corrections (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    record_id INT UNSIGNED NULL,
    session_id INT UNSIGNED NOT NULL,
    member_id INT UNSIGNED NOT NULL,
    old_status VARCHAR(20) NULL,
    new_status VARCHAR(20) NOT NULL,
    reason VARCHAR(255) NULL,
    corrected_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_session (session_id)
) ENGINE=InnoDB;
