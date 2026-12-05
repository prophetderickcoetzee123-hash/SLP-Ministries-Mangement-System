USE slp_ministries;

ALTER TABLE academy_lessons
    ADD COLUMN IF NOT EXISTS file_path VARCHAR(255) NULL AFTER content_url,
    ADD COLUMN IF NOT EXISTS file_size INT UNSIGNED NULL;

ALTER TABLE lesson_progress
    ADD COLUMN IF NOT EXISTS opened_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS last_position_sec INT UNSIGNED NULL;
