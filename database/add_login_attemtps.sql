-- ============================================================
-- SuluSU Voice — Add login_attempts table
-- Run once in phpMyAdmin after the main schema
-- ============================================================

USE sulusu_feedback_system;

CREATE TABLE IF NOT EXISTS login_attempts (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    identifier       VARCHAR(255) NOT NULL,        -- email or IP depending on type
    identifier_type  ENUM('email','ip') NOT NULL,
    ip_address       VARCHAR(45) NOT NULL,
    user_agent       VARCHAR(255) DEFAULT NULL,
    success          TINYINT(1) NOT NULL DEFAULT 0,
    attempted_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_identifier (identifier, identifier_type),
    INDEX idx_attempted (attempted_at),
    INDEX idx_ips (ip_address)
) ENGINE=InnoDB;

-- Optional: auto-purge attempts older than 30 days via event scheduler
-- (Requires EVENT privilege; skip if not needed)
-- DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 30 DAY;