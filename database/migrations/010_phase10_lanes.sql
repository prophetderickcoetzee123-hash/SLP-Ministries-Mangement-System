USE slp_ministries;

-- Shared lane task list (all four lanes).
CREATE TABLE IF NOT EXISTS lane_tasks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lane ENUM('hospitality','care','administration','outreach') NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NULL,
    assigned_to INT UNSIGNED NULL,
    due_date DATE NULL,
    priority ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
    status ENUM('open','in_progress','completed','cancelled') NOT NULL DEFAULT 'open',
    created_by INT UNSIGNED NULL,
    completed_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_lane (lane, status),
    INDEX idx_assignee (assigned_to),
    INDEX idx_due (due_date)
) ENGINE=InnoDB;

-- Hospitality schedules / team shifts (also usable for team attendance).
CREATE TABLE IF NOT EXISTS lane_shifts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lane ENUM('hospitality','care','administration','outreach') NOT NULL,
    user_id INT UNSIGNED NULL,
    person_name VARCHAR(120) NULL,
    shift_date DATE NOT NULL,
    role VARCHAR(80) NULL,
    status ENUM('scheduled','attended','missed','excused') NOT NULL DEFAULT 'scheduled',
    notes VARCHAR(255) NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_lane_date (lane, shift_date)
) ENGINE=InnoDB;

-- Lane activity/weekly reports.
CREATE TABLE IF NOT EXISTS lane_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lane ENUM('hospitality','care','administration','outreach') NOT NULL,
    report_date DATE NOT NULL,
    title VARCHAR(200) NOT NULL,
    summary TEXT NULL,
    metrics VARCHAR(255) NULL,
    submitted_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_lane (lane, report_date)
) ENGINE=InnoDB;
