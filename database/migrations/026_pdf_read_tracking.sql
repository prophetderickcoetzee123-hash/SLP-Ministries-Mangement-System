-- Track PDF reading time separately from video watch time (quiz gate requires both).
ALTER TABLE lesson_progress ADD COLUMN pdf_verified_sec INT UNSIGNED NOT NULL DEFAULT 0 AFTER verified_watch_sec;
