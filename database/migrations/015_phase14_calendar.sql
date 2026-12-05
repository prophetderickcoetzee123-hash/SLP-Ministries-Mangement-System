USE slp_ministries;

-- Central church calendar events.
CREATE TABLE IF NOT EXISTS church_events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    description TEXT NULL,
    event_date DATE NOT NULL,
    start_time TIME NULL,
    end_time TIME NULL,
    venue VARCHAR(160) NULL,
    leader_id INT UNSIGNED NULL,
    department VARCHAR(80) NULL,
    audience VARCHAR(120) NULL,
    resources TEXT NULL,
    registration_required TINYINT(1) NOT NULL DEFAULT 0,
    comms_required TEXT NULL,
    recurrence ENUM('none','weekly','monthly','yearly') NOT NULL DEFAULT 'none',
    recurrence_until DATE NULL,
    status ENUM('scheduled','held','cancelled','postponed') NOT NULL DEFAULT 'scheduled',
    document_path VARCHAR(255) NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_date (event_date),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Event attendance links back to attendance_records via session or direct.
CREATE TABLE IF NOT EXISTS event_rsvps (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id INT UNSIGNED NOT NULL,
    member_id INT UNSIGNED NULL,
    guest_name VARCHAR(160) NULL,
    status ENUM('registered','attended','absent','waitlist') NOT NULL DEFAULT 'registered',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_rsvp (event_id, member_id),
    INDEX idx_event (event_id)
) ENGINE=InnoDB;
