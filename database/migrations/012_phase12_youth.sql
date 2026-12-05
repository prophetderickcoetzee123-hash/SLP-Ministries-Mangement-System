USE slp_ministries;

-- Youth profiles linked to central member records (youth ARE members).
CREATE TABLE IF NOT EXISTS youth_profiles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id INT UNSIGNED NOT NULL UNIQUE,
    age_group VARCHAR(40) NULL,
    youth_leader_id INT UNSIGNED NULL,
    team_id INT UNSIGNED NULL,
    parent_member_id INT UNSIGNED NULL,
    emergency_contact_name VARCHAR(120) NULL,
    emergency_contact_phone VARCHAR(40) NULL,
    consent_general TINYINT(1) NOT NULL DEFAULT 1,
    consent_photo TINYINT(1) NOT NULL DEFAULT 0,
    consent_events TINYINT(1) NOT NULL DEFAULT 1,
    status ENUM('active','inactive','alumni') NOT NULL DEFAULT 'active',
    joined_youth DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_member (member_id),
    INDEX idx_leader (youth_leader_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS youth_teams (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    leader_id INT UNSIGNED NULL,
    focus_area VARCHAR(120) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS youth_events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    event_date DATE NOT NULL,
    event_time TIME NULL,
    location VARCHAR(160) NULL,
    type ENUM('service','camp','outreach','bible_study','social','competition','other') NOT NULL DEFAULT 'other',
    capacity INT UNSIGNED NULL,
    status ENUM('planned','held','cancelled') NOT NULL DEFAULT 'planned',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_date (event_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS youth_attendance (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id INT UNSIGNED NULL,
    session_date DATE NOT NULL,
    member_id INT UNSIGNED NULL,
    present TINYINT(1) NOT NULL DEFAULT 1,
    recorded_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_date (session_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS youth_programmes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    description TEXT NULL,
    programme_type ENUM('bible_study','leadership','evangelism','counseling','sports','creative','other') NOT NULL DEFAULT 'other',
    start_date DATE NULL,
    end_date DATE NULL,
    status ENUM('planned','active','completed','cancelled') NOT NULL DEFAULT 'planned',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS youth_resources (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    resource_type ENUM('pdf','video','link','reading','discussion') NOT NULL DEFAULT 'reading',
    url VARCHAR(255) NULL,
    programme_id INT UNSIGNED NULL,
    uploaded_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS youth_volunteers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id INT UNSIGNED NULL,
    user_id INT UNSIGNED NULL,
    name VARCHAR(120) NOT NULL,
    role VARCHAR(80) NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
