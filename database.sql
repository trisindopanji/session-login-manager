-- =====================================================
-- SESSION & LOGIN MANAGER - Database Schema
-- CodeIgniter 4 Session Management System
-- Author: Panji
-- Version: 1.0.0
-- Date: 2026-01-31
-- =====================================================

-- =====================================================
-- Table: user_sessions
-- Description: Stores active user sessions with device info
-- =====================================================

CREATE TABLE IF NOT EXISTS `user_sessions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `session_id` varchar(128) NOT NULL COMMENT 'Unique session identifier',
  `user_id` int unsigned NOT NULL COMMENT 'Foreign key to users table',
  `ip_address` varchar(45) DEFAULT NULL COMMENT 'User IP address (IPv4/IPv6)',
  `browser` varchar(255) DEFAULT NULL COMMENT 'Browser name and version',
  `os` varchar(255) DEFAULT NULL COMMENT 'Operating system',
  `device_type` varchar(50) DEFAULT NULL COMMENT 'Desktop/Mobile/Tablet',
  `computer_name` varchar(255) DEFAULT NULL COMMENT 'Computer/hostname',
  `login_time` datetime NOT NULL COMMENT 'Initial login timestamp',
  `last_activity` datetime NOT NULL COMMENT 'Last activity timestamp',
  `logout_time` datetime DEFAULT NULL COMMENT 'Logout timestamp',
  `is_active` char(1) DEFAULT 'Y' COMMENT 'Y=Active, N=Inactive',
  `is_locked` char(1) DEFAULT 'N' COMMENT 'Y=Locked, N=Unlocked',
  `kicked_by_info` text COMMENT 'JSON data of who kicked this session',
  PRIMARY KEY (`id`),
  UNIQUE KEY `session_id` (`session_id`),
  KEY `user_id` (`user_id`),
  KEY `is_active` (`is_active`),
  KEY `last_activity` (`last_activity`),
  CONSTRAINT `fk_user_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Active user sessions with device tracking';

-- =====================================================
-- Table: login_logs
-- Description: Comprehensive login attempt logging
-- =====================================================

CREATE TABLE IF NOT EXISTS `login_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned DEFAULT NULL COMMENT 'Foreign key to users table (NULL if failed)',
  `username` varchar(100) NOT NULL COMMENT 'Username/email used for login',
  `login_status` enum('SUCCESS','FAILED','BLOCKED') NOT NULL COMMENT 'Login attempt result',
  `ip_address` varchar(45) DEFAULT NULL COMMENT 'User IP address',
  `user_agent` text COMMENT 'Full user agent string',
  `device_info` text COMMENT 'JSON with browser, OS, device type',
  `login_time` datetime NOT NULL COMMENT 'Login attempt timestamp',
  `failure_reason` varchar(255) DEFAULT NULL COMMENT 'Reason for failed login',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `login_time` (`login_time`),
  KEY `login_status` (`login_status`),
  KEY `ip_address` (`ip_address`),
  CONSTRAINT `fk_login_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Login attempt logs for security monitoring';

-- =====================================================
-- Indexes for Performance
-- =====================================================

-- Composite index for active session queries
CREATE INDEX idx_active_sessions ON user_sessions(user_id, is_active, last_activity);

-- Index for login history queries
CREATE INDEX idx_login_history ON login_logs(user_id, login_time DESC);

-- Index for failed login attempts (security monitoring)
CREATE INDEX idx_failed_logins ON login_logs(username, login_status, login_time) 
  WHERE login_status = 'FAILED';

-- =====================================================
-- Sample Data (Optional - for testing)
-- =====================================================

-- Note: Replace with your actual user_id values
-- INSERT INTO user_sessions (session_id, user_id, ip_address, browser, os, device_type, computer_name, login_time, last_activity)
-- VALUES 
--   ('sample_session_123', 1, '127.0.0.1', 'Chrome 121', 'Windows 10', 'Desktop', 'DESKTOP-PC', NOW(), NOW());

-- =====================================================
-- Cleanup Procedures (Optional)
-- =====================================================

-- Create stored procedure to cleanup old sessions
DELIMITER $$

CREATE PROCEDURE IF NOT EXISTS sp_cleanup_old_sessions(IN days_old INT)
BEGIN
    -- Delete inactive sessions older than specified days
    DELETE FROM user_sessions 
    WHERE is_active = 'N' 
      AND logout_time < DATE_SUB(NOW(), INTERVAL days_old DAY);
    
    SELECT ROW_COUNT() AS sessions_deleted;
END$$

DELIMITER ;

-- Usage: CALL sp_cleanup_old_sessions(30); -- Clean sessions older than 30 days

-- =====================================================
-- Cleanup Procedures - Login Logs (Optional)
-- =====================================================

DELIMITER $$

CREATE PROCEDURE IF NOT EXISTS sp_cleanup_old_login_logs(IN months_old INT)
BEGIN
    -- Archive or delete old login logs
    DELETE FROM login_logs 
    WHERE login_time < DATE_SUB(NOW(), INTERVAL months_old MONTH);
    
    SELECT ROW_COUNT() AS logs_deleted;
END$$

DELIMITER ;

-- Usage: CALL sp_cleanup_old_login_logs(6); -- Clean logs older than 6 months

-- =====================================================
-- Views for Reporting (Optional)
-- =====================================================

-- View: Active sessions summary
CREATE OR REPLACE VIEW v_active_sessions AS
SELECT 
    s.id,
    s.session_id,
    s.user_id,
    u.full_name,
    u.username,
    s.ip_address,
    s.browser,
    s.os,
    s.device_type,
    s.computer_name,
    s.login_time,
    s.last_activity,
    s.is_locked,
    TIMESTAMPDIFF(MINUTE, s.login_time, s.last_activity) AS duration_minutes
FROM user_sessions s
INNER JOIN users u ON s.user_id = u.user_id
WHERE s.is_active = 'Y'
ORDER BY s.last_activity DESC;

-- View: Login statistics by user
CREATE OR REPLACE VIEW v_login_statistics AS
SELECT 
    ll.user_id,
    u.username,
    u.full_name,
    COUNT(*) AS total_logins,
    SUM(CASE WHEN ll.login_status = 'SUCCESS' THEN 1 ELSE 0 END) AS successful_logins,
    SUM(CASE WHEN ll.login_status = 'FAILED' THEN 1 ELSE 0 END) AS failed_logins,
    SUM(CASE WHEN ll.login_status = 'BLOCKED' THEN 1 ELSE 0 END) AS blocked_logins,
    MAX(ll.login_time) AS last_login,
    MIN(ll.login_time) AS first_login
FROM login_logs ll
LEFT JOIN users u ON ll.user_id = u.user_id
GROUP BY ll.user_id, u.username, u.full_name;

-- =====================================================
-- Triggers (Optional - for audit trail)
-- =====================================================

-- Trigger: Auto-update last_activity on session update
DELIMITER $$

CREATE TRIGGER IF NOT EXISTS tr_update_last_activity
BEFORE UPDATE ON user_sessions
FOR EACH ROW
BEGIN
    IF NEW.is_active = 'Y' AND OLD.is_active = 'Y' THEN
        SET NEW.last_activity = NOW();
    END IF;
END$$

DELIMITER ;

-- =====================================================
-- Security Note
-- =====================================================
-- Make sure to:
-- 1. Set proper foreign key constraints to your users table
-- 2. Create indexes for better performance on large datasets
-- 3. Run cleanup procedures regularly (cron job)
-- 4. Monitor failed login attempts for security
-- 5. Backup login_logs table regularly for audit purposes
-- 6. Consider partitioning for very large tables

-- =====================================================
-- End of Database Schema
-- =====================================================
