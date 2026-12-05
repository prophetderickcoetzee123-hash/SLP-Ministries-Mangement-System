USE slp_ministries;
CREATE TABLE IF NOT EXISTS internal_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sender_user_id INT UNSIGNED NULL,
    sender_member_id INT UNSIGNED NULL,
    sender_name VARCHAR(160) NOT NULL,
    recipient_user_id INT UNSIGNED NULL,
    recipient_member_id INT UNSIGNED NULL,
    recipient_label VARCHAR(160) NOT NULL,
    subject VARCHAR(200) NULL,
    body TEXT NOT NULL,
    read_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_recipient (recipient_user_id, recipient_member_id),
    INDEX idx_sender (sender_user_id, sender_member_id)
) ENGINE=InnoDB;
