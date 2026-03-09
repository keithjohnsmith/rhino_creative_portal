-- Migration: Add Notification System
-- Date: 2026-02-19
-- Description: Add notifications table and credit alert tracking

USE rhino_portal;

-- Notifications Table
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    client_id INT NOT NULL,
    type ENUM('credit_low', 'credit_critical', 'credit_expired', 'service_completed', 'general') NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    severity ENUM('info', 'warning', 'critical') DEFAULT 'info',
    is_read TINYINT(1) DEFAULT 0,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read),
    INDEX idx_created (created_at),
    INDEX idx_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Credit Alert Settings Table
CREATE TABLE IF NOT EXISTS credit_alert_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    alert_threshold_percent INT DEFAULT 80,
    critical_threshold_percent INT DEFAULT 90,
    last_alert_sent TIMESTAMP NULL,
    last_critical_alert_sent TIMESTAMP NULL,
    alert_enabled TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    UNIQUE KEY unique_client (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default alert settings for Masvingo Chicks
INSERT INTO credit_alert_settings (client_id, alert_threshold_percent, critical_threshold_percent, alert_enabled)
VALUES (1, 80, 90, 1)
ON DUPLICATE KEY UPDATE alert_threshold_percent = 80;

-- Verify setup
SELECT 
    cas.client_id,
    c.name as client_name,
    cas.alert_threshold_percent,
    cas.critical_threshold_percent,
    cas.alert_enabled,
    cas.last_alert_sent
FROM credit_alert_settings cas
JOIN clients c ON cas.client_id = c.id;
