-- Migration: Add Credit Overdraft System
-- Date: 2026-02-19
-- Description: Allow clients to go into negative balance (overdraft) with tracking and notifications

USE rhino_portal;

-- Add overdraft tracking columns to clients table
ALTER TABLE clients 
ADD COLUMN allow_overdraft TINYINT(1) DEFAULT 0 AFTER credit_balance,
ADD COLUMN overdraft_limit DECIMAL(10, 2) DEFAULT 0.00 AFTER allow_overdraft,
ADD COLUMN is_monthly_client TINYINT(1) DEFAULT 0 AFTER overdraft_limit,
ADD COLUMN monthly_credit_allocation DECIMAL(10, 2) DEFAULT 0.00 AFTER is_monthly_client;

-- Add overdraft tracking to transactions
ALTER TABLE transactions
ADD COLUMN is_overdraft TINYINT(1) DEFAULT 0 AFTER status,
ADD COLUMN overdraft_approved_by INT NULL AFTER is_overdraft,
ADD COLUMN overdraft_note TEXT NULL AFTER overdraft_approved_by;

-- Add overdraft tracking to bookings
ALTER TABLE bookings
ADD COLUMN used_overdraft TINYINT(1) DEFAULT 0 AFTER notes,
ADD COLUMN overdraft_amount DECIMAL(10, 2) DEFAULT 0.00 AFTER used_overdraft;

-- Create overdraft history table
CREATE TABLE IF NOT EXISTS overdraft_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    transaction_id INT NULL,
    booking_id INT NULL,
    overdraft_amount DECIMAL(10, 2) NOT NULL,
    approved_by INT NOT NULL,
    reason TEXT,
    resolved TINYINT(1) DEFAULT 0,
    resolved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE SET NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_client_resolved (client_id, resolved),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Update Masvingo Chicks to be a monthly client with overdraft allowed
UPDATE clients 
SET 
    allow_overdraft = 1,
    overdraft_limit = 50.00,
    is_monthly_client = 1,
    monthly_credit_allocation = 50.00
WHERE id = 1;

-- Verify setup
SELECT 
    id,
    name,
    credit_balance,
    allow_overdraft,
    overdraft_limit,
    is_monthly_client,
    monthly_credit_allocation
FROM clients
WHERE id = 1;
