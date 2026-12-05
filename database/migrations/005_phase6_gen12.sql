USE slp_ministries;

ALTER TABLE gen12_groups
    ADD COLUMN IF NOT EXISTS group_code VARCHAR(20) NULL UNIQUE,
    ADD COLUMN IF NOT EXISTS assistant_leader_id INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS status ENUM('active','inactive','planting') NOT NULL DEFAULT 'active',
    ADD COLUMN IF NOT EXISTS vision TEXT NULL;

-- Which group a leader is assigned to (for row-level scoping).
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS leader_group_id INT UNSIGNED NULL;

-- Weekly group reports (10-field structure from blueprint).
CREATE TABLE IF NOT EXISTS gen12_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    group_id INT UNSIGNED NOT NULL,
    report_date DATE NOT NULL,
    venue VARCHAR(180) NULL,
    present_count INT UNSIGNED NOT NULL DEFAULT 0,
    absent_members TEXT NULL,
    first_time_visitors INT UNSIGNED NOT NULL DEFAULT 0,
    new_people_joined INT UNSIGNED NOT NULL DEFAULT 0,
    testimonies TEXT NULL,
    prayer_requests TEXT NULL,
    problems TEXT NULL,
    follow_up_actions TEXT NULL,
    next_meeting_plan TEXT NULL,
    submitted_by INT UNSIGNED NULL,
    status ENUM('draft','submitted') NOT NULL DEFAULT 'submitted',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_group (group_id, report_date)
) ENGINE=InnoDB;

-- Discussion/material uploads per group.
CREATE TABLE IF NOT EXISTS gen12_materials (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    group_id INT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    material_type ENUM('document','video','audio','link','other') NOT NULL DEFAULT 'document',
    file_path VARCHAR(255) NULL,
    external_url VARCHAR(255) NULL,
    uploaded_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_group (group_id)
) ENGINE=InnoDB;

-- Group feedback forms.
CREATE TABLE IF NOT EXISTS gen12_feedback (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    group_id INT UNSIGNED NOT NULL,
    member_id INT UNSIGNED NULL,
    week_ending DATE NULL,
    rating TINYINT UNSIGNED NULL,
    comment TEXT NULL,
    submitted_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_group (group_id)
) ENGINE=InnoDB;

-- Prayer & support requests — restricted visibility.
CREATE TABLE IF NOT EXISTS gen12_support_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    group_id INT UNSIGNED NOT NULL,
    member_id INT UNSIGNED NULL,
    request_type ENUM('prayer','support','counselling','other') NOT NULL DEFAULT 'prayer',
    description TEXT NOT NULL,
    status ENUM('open','in_progress','answered','closed') NOT NULL DEFAULT 'open',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_group (group_id),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Group activities log.
CREATE TABLE IF NOT EXISTS gen12_activities (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    group_id INT UNSIGNED NOT NULL,
    activity_date DATE NOT NULL,
    type VARCHAR(60) NOT NULL DEFAULT 'meeting',
    description TEXT NULL,
    participants INT UNSIGNED NULL,
    recorded_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_group (group_id)
) ENGINE=InnoDB;
