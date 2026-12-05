USE slp_ministries;

-- Youth visitors (one-time vs returning) — separate from adult visitors.
CREATE TABLE IF NOT EXISTS youth_visitors (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    visitor_no VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(160) NOT NULL,
    phone VARCHAR(40) NULL,
    age_group VARCHAR(40) NULL,
    visit_date DATE NOT NULL,
    event_id INT UNSIGNED NULL,
    visit_type ENUM('first_time','returning','regular') NOT NULL DEFAULT 'first_time',
    how_heard VARCHAR(120) NULL,
    notes TEXT NULL,
    status ENUM('new','contacted','returned','connected','member','no_response','do_not_contact') NOT NULL DEFAULT 'new',
    member_id INT UNSIGNED NULL,
    recorded_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_date (visit_date)
) ENGINE=InnoDB;

-- Youth follow-up tasks.
CREATE TABLE IF NOT EXISTS youth_followups (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    visitor_id INT UNSIGNED NULL,
    member_id INT UNSIGNED NULL,
    title VARCHAR(200) NOT NULL,
    assigned_to INT UNSIGNED NULL,
    due_date DATE NULL,
    status ENUM('open','completed','cancelled') NOT NULL DEFAULT 'open',
    notes TEXT NULL,
    created_by INT UNSIGNED NULL,
    completed_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_assignee (assigned_to)
) ENGINE=InnoDB;

-- Youth leader report submissions.
CREATE TABLE IF NOT EXISTS youth_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    report_date DATE NOT NULL,
    summary TEXT NULL,
    metrics VARCHAR(255) NULL,
    submitted_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
