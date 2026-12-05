-- Widen notification body + add 3-day student login inactivity rule.
ALTER TABLE notifications MODIFY message TEXT NOT NULL;

INSERT INTO automation_rules (code, name, area, trigger_type, action, notify_role, channel, enabled)
VALUES ('student_login_inactivity', 'Student login inactivity (3 days)', 'academy', 'daily_scan', 'Send notification', 'apostolic_overseer', 'inapp', 1)
ON DUPLICATE KEY UPDATE enabled = 1;

-- learner_profiles.status enum was missing 'pending' - enrolment requests were stored as ''.
ALTER TABLE learner_profiles MODIFY status ENUM('pending','enrolled','in_progress','completed','paused') NOT NULL DEFAULT 'pending';
UPDATE learner_profiles SET status='enrolled' WHERE status='' OR status IS NULL;
