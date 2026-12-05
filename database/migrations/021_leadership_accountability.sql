USE slp_ministries;

-- Monthly leadership accountability reports.
CREATE TABLE IF NOT EXISTS leadership_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    report_month CHAR(7) NOT NULL,
    summary TEXT NULL,
    actions_completed INT UNSIGNED NOT NULL DEFAULT 0,
    actions_total INT UNSIGNED NOT NULL DEFAULT 0,
    meetings_attended INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('draft','submitted','reviewed') NOT NULL DEFAULT 'submitted',
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_report (user_id, report_month)
) ENGINE=InnoDB;

-- Meeting attendance tracking.
CREATE TABLE IF NOT EXISTS leadership_attendance (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    meeting_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    status ENUM('present','absent','excused') NOT NULL DEFAULT 'present',
    UNIQUE KEY uq_meet_att (meeting_id, user_id)
) ENGINE=InnoDB;
