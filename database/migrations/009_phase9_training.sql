USE slp_ministries;

-- Intervention recommendations submitted by the Discipleship Training lane.
CREATE TABLE IF NOT EXISTS training_recommendations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id INT UNSIGNED NOT NULL,
    type ENUM('intervention','reminder','support','progression_review','report') NOT NULL DEFAULT 'intervention',
    title VARCHAR(200) NOT NULL,
    description TEXT NULL,
    priority ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
    status ENUM('open','actioned','dismissed') NOT NULL DEFAULT 'open',
    created_by INT UNSIGNED NULL,
    actioned_by INT UNSIGNED NULL,
    actioned_at DATETIME NULL,
    resolution_notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_member (member_id),
    INDEX idx_status (status)
) ENGINE=InnoDB;
