USE slp_ministries;

-- Sunday School classes / age groups.
CREATE TABLE IF NOT EXISTS ss_classes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    age_group VARCHAR(60) NULL,
    teacher_id INT UNSIGNED NULL,
    assistant_id INT UNSIGNED NULL,
    room VARCHAR(80) NULL,
    capacity TINYINT UNSIGNED NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Children — SEPARATE from adult members; linked to parent member record.
CREATE TABLE IF NOT EXISTS ss_children (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    child_no VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(160) NOT NULL,
    dob DATE NULL,
    gender ENUM('male','female','other') NULL,
    class_id INT UNSIGNED NULL,
    parent_member_id INT UNSIGNED NULL,
    emergency_contact_name VARCHAR(120) NULL,
    emergency_contact_phone VARCHAR(40) NULL,
    medical_notes TEXT NULL,
    photo_consent TINYINT(1) NOT NULL DEFAULT 0,
    collection_authorised TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('active','inactive','withdrawn') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_class (class_id),
    INDEX idx_parent (parent_member_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ss_attendance (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id INT UNSIGNED NOT NULL,
    session_date DATE NOT NULL,
    child_id INT UNSIGNED NULL,
    present TINYINT(1) NOT NULL DEFAULT 1,
    notes VARCHAR(255) NULL,
    recorded_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_class_date_child (class_id, session_date, child_id),
    INDEX idx_date (session_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ss_lessons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id INT UNSIGNED NOT NULL,
    lesson_date DATE NOT NULL,
    topic VARCHAR(200) NOT NULL,
    material TEXT NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_class (class_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ss_activities (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id INT UNSIGNED NULL,
    activity_date DATE NOT NULL,
    type VARCHAR(60) NOT NULL DEFAULT 'class',
    description TEXT NULL,
    participants INT UNSIGNED NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ss_events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    event_date DATE NOT NULL,
    class_id INT UNSIGNED NULL,
    location VARCHAR(160) NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Guardian consent records.
CREATE TABLE IF NOT EXISTS ss_consents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    child_id INT UNSIGNED NOT NULL,
    consent_type ENUM('photo','medical','collection','communication','general') NOT NULL,
    granted TINYINT(1) NOT NULL DEFAULT 0,
    granted_date DATE NULL,
    notes VARCHAR(255) NULL,
    recorded_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_child (child_id)
) ENGINE=InnoDB;

-- Safeguarding incidents — highly restricted.
CREATE TABLE IF NOT EXISTS ss_incidents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    child_id INT UNSIGNED NULL,
    incident_date DATE NOT NULL,
    type VARCHAR(80) NOT NULL,
    description TEXT NOT NULL,
    severity ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
    status ENUM('open','investigating','resolved','closed') NOT NULL DEFAULT 'open',
    reported_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Authorised parent communication log.
CREATE TABLE IF NOT EXISTS ss_comms (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    child_id INT UNSIGNED NULL,
    parent_member_id INT UNSIGNED NULL,
    channel ENUM('whatsapp','sms','email','phone','letter') NOT NULL DEFAULT 'whatsapp',
    subject VARCHAR(180) NULL,
    message TEXT NULL,
    status ENUM('draft','sent','delivered','failed') NOT NULL DEFAULT 'draft',
    sent_by INT UNSIGNED NULL,
    sent_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_child (child_id)
) ENGINE=InnoDB;
