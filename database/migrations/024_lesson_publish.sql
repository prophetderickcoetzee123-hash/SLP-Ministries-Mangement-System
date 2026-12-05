USE slp_ministries;

-- Per-lesson publish toggle.
ALTER TABLE academy_lessons
    ADD COLUMN IF NOT EXISTS is_published TINYINT(1) NOT NULL DEFAULT 1 AFTER is_required;
