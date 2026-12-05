USE slp_ministries;

CREATE TABLE IF NOT EXISTS documents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    category ENUM('administration','leadership','minutes','policies','gen12','academy','training_video','bible_study','presentation','sunday_school','youth','outreach','finance','pastoral') NOT NULL,
    description TEXT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_size INT UNSIGNED NULL,
    mime VARCHAR(80) NULL,
    original_name VARCHAR(255) NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    owner_id INT UNSIGNED NULL,
    access_level ENUM('public','members','staff','restricted','confidential') NOT NULL DEFAULT 'staff',
    linked_course_id INT UNSIGNED NULL,
    linked_lesson_id INT UNSIGNED NULL,
    status ENUM('active','archived') NOT NULL DEFAULT 'active',
    uploaded_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_access (access_level),
    INDEX idx_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS document_versions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    document_id INT UNSIGNED NOT NULL,
    version INT UNSIGNED NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_size INT UNSIGNED NULL,
    uploaded_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_doc (document_id)
) ENGINE=InnoDB;
