USE slp_ministries;

-- Configurable academy levels (5, editable by Main Leadership under Overseer authority).
CREATE TABLE IF NOT EXISTS academy_levels (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    level_no TINYINT UNSIGNED NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    description TEXT NULL,
    requirements TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Courses belong to a level.
CREATE TABLE IF NOT EXISTS academy_courses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    level_id INT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    description TEXT NULL,
    status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_level (level_id)
) ENGINE=InnoDB;

-- Lessons: video, pdf, quiz, assignment, reading, ppt, bible study.
CREATE TABLE IF NOT EXISTS academy_lessons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_id INT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    lesson_type ENUM('video','pdf','quiz','assignment','reading','presentation','bible_study','practical') NOT NULL DEFAULT 'reading',
    content_url VARCHAR(255) NULL,
    external_url VARCHAR(255) NULL,
    duration_min INT UNSIGNED NULL,
    pass_score TINYINT UNSIGNED NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    is_required TINYINT(1) NOT NULL DEFAULT 1,
    INDEX idx_course (course_id)
) ENGINE=InnoDB;

-- Learner profile extensions.
ALTER TABLE learner_profiles
    ADD COLUMN IF NOT EXISTS learner_no VARCHAR(20) NULL UNIQUE,
    ADD COLUMN IF NOT EXISTS level_id INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS last_learning_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS total_learning_minutes INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS inactive_days INT UNSIGNED NOT NULL DEFAULT 0;

-- Per-lesson progress incl. verified video playback tracking.
CREATE TABLE IF NOT EXISTS lesson_progress (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id INT UNSIGNED NOT NULL,
    lesson_id INT UNSIGNED NOT NULL,
    status ENUM('not_started','in_progress','completed') NOT NULL DEFAULT 'in_progress',
    video_position_sec INT UNSIGNED NULL,
    video_pct TINYINT UNSIGNED NULL,
    verified_watch_sec INT UNSIGNED NOT NULL DEFAULT 0,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    quiz_score TINYINT UNSIGNED NULL,
    assignment_status ENUM('none','submitted','graded') NOT NULL DEFAULT 'none',
    completed_at DATETIME NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_member_lesson (member_id, lesson_id),
    INDEX idx_member (member_id)
) ENGINE=InnoDB;

-- Level progression workflow.
CREATE TABLE IF NOT EXISTS academy_progressions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id INT UNSIGNED NOT NULL,
    from_level TINYINT UNSIGNED NOT NULL,
    to_level TINYINT UNSIGNED NOT NULL,
    status ENUM('requested','approved','rejected') NOT NULL DEFAULT 'requested',
    requested_by INT UNSIGNED NULL,
    decided_by INT UNSIGNED NULL,
    decided_at DATETIME NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_member (member_id),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Academy-wide activity audit (distinct from login).
CREATE TABLE IF NOT EXISTS academy_activity (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id INT UNSIGNED NULL,
    lesson_id INT UNSIGNED NULL,
    action VARCHAR(60) NOT NULL,
    meta VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_member (member_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- Academy settings (inactivity thresholds etc.).
CREATE TABLE IF NOT EXISTS academy_settings (
    setting_key VARCHAR(60) PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

INSERT INTO academy_settings (setting_key, setting_value) VALUES
('inactivity_warn_days','14'),('inactivity_alert_days','30'),('inactivity_critical_days','60');

-- Seed the 5 levels.
INSERT INTO academy_levels (level_no,name,description,requirements,sort_order) VALUES
(1,'Babies in Christ','Foundational Christian teaching — salvation, faith, prayer and a relationship with God.','Complete all Level 1 courses, lessons, videos and pass required assessments.',1),
(2,'Foundational Discipleship','Biblical foundations, spiritual disciplines, the Word, prayer, obedience and Christian character.','Complete Level 2 curriculum and demonstrate spiritual discipline practices.',2),
(3,'Growing Disciples','Spiritual maturity, gifts, service, stewardship, evangelism and Christian responsibility.','Complete Level 3 curriculum plus practical service assignment.',3),
(4,'Mature Disciples','Leadership character, ministry preparation, spiritual maturity, discipleship multiplication and serving others.','Complete Level 4 curriculum and mentor one newer believer.',4),
(5,'Ministry Leadership & Deployment','Leadership development, ministry responsibility, team leadership, practical deployment and accountability.','Complete Level 5 curriculum and lead a ministry team assignment.',5);

-- Seed sample courses + lessons so the academy is explorable.
INSERT INTO academy_courses (level_id,title,description,status,created_by) VALUES
(1,'Salvation & New Birth','Understanding the gospel and beginning a relationship with God.','published',1),
(1,'Prayer Foundations','Learning to pray and building a daily prayer life.','published',1),
(2,'The Written Word','Bible study methods and scripture engagement.','published',1),
(2,'Spiritual Disciplines','Fasting, solitude, worship and accountability.','published',1),
(3,'Discovering Your Gifts','Identifying and deploying spiritual gifts.','published',1),
(4,'Character Before Platform','Leadership character and integrity.','published',1),
(5,'Leading Teams','Team leadership, delegation and accountability.','published',1);

INSERT INTO academy_lessons (course_id,title,lesson_type,content_url,duration_min,pass_score,sort_order) VALUES
(1,'What is the Gospel?', 'video','',18,70,1),
(1,'Salvation Prayer Guide','reading','',10,NULL,2),
(1,'New Birth Quiz','quiz','',15,70,3),
(2,'How to Pray Effectively','video','',22,70,1),
(2,'Prayer Journal Template','pdf','',5,NULL,2),
(3,'Bible Reading Plan','bible_study','',25,70,1),
(3,'Hermeneutics Basics','presentation','',30,NULL,2),
(4,'The Discipline of Fasting','video','',20,70,1),
(4,'Accountability Partner Guide','reading','',12,NULL,2),
(5,'Gifts Inventory','quiz','',20,70,1),
(5,'Serving in Your Local Church','practical','',35,NULL,2),
(6,'Character Assessment','assignment','',40,70,1),
(7,'Team Dynamics','video','',28,70,1),
(7,'Delegation Exercise','assignment','',30,NULL,2);
