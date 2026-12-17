USE sulusu_feedback_system;

-- Enable Event Scheduler (if not already on)
SET GLOBAL event_scheduler = ON;

-- Purge login attempts older than 30 days
DROP EVENT IF EXISTS cleanup_login_attempts;
CREATE EVENT cleanup_login_attempts
ON SCHEDULE EVERY 1 DAY
STARTS CURRENT_TIMESTAMP
DO
    DELETE FROM login_attempts
    WHERE attempted_at < NOW() - INTERVAL 30 DAY;

-- Delete notifications older than 90 days that are already read
DROP EVENT IF EXISTS cleanup_old_notifications;
CREATE EVENT cleanup_old_notifications
ON SCHEDULE EVERY 1 DAY
STARTS CURRENT_TIMESTAMP
DO
    DELETE FROM notifications
    WHERE is_read = 1
      AND created_at < NOW() - INTERVAL 90 DAY;

-- Verify events exist
SHOW EVENTS FROM sulusu_feedback_system;