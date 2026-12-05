USE slp_ministries;

-- Leadership positions (roles within the leadership structure).
CREATE TABLE IF NOT EXISTS leadership_positions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(120) NOT NULL,
    lane_id INT UNSIGNED NULL,
    description TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Appointments: who holds which position, when, accountable to whom.
CREATE TABLE IF NOT EXISTS leadership_appointments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    position_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    appointed_by INT UNSIGNED NULL,
    appointed_at DATE NOT NULL,
    responsibilities TEXT NULL,
    status ENUM('active','ended','interim') NOT NULL DEFAULT 'active',
    ended_at DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_position (position_id),
    INDEX idx_user (user_id),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Leadership meetings.
CREATE TABLE IF NOT EXISTS leadership_meetings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    meeting_date DATE NOT NULL,
    meeting_time TIME NULL,
    venue VARCHAR(180) NULL,
    agenda TEXT NULL,
    minutes TEXT NULL,
    status ENUM('scheduled','held','cancelled') NOT NULL DEFAULT 'scheduled',
    organized_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_date (meeting_date)
) ENGINE=InnoDB;

-- Action items from meetings / accountability tracking.
CREATE TABLE IF NOT EXISTS leadership_actions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    meeting_id INT UNSIGNED NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NULL,
    assigned_to INT UNSIGNED NULL,
    due_date DATE NULL,
    priority ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
    status ENUM('open','in_progress','completed','cancelled') NOT NULL DEFAULT 'open',
    completed_at DATETIME NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_assignee (assigned_to),
    INDEX idx_status (status),
    INDEX idx_due (due_date)
) ENGINE=InnoDB;
