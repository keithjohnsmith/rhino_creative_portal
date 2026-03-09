-- Migration: Add Credit Rollover Tracking
-- Date: 2026-02-19
-- Description: Add columns to track credit rollover dates and status

USE rhino_portal;

-- Add rollover tracking to clients table
ALTER TABLE clients
ADD COLUMN last_rollover_date TIMESTAMP NULL AFTER updated_at,
ADD COLUMN next_rollover_date DATE NULL AFTER last_rollover_date;

-- Add rollover type and status to transactions
ALTER TABLE transactions
ADD COLUMN is_rollover BOOLEAN DEFAULT 0 AFTER is_overdraft;

-- Update transaction type enum to include rollover
-- Note: MySQL doesn't support ALTER ENUM directly, so we'll handle this in the application

-- Create index for rollover queries
CREATE INDEX idx_transactions_rollover ON transactions(client_id, type, status, created_at);

-- Verify setup
SELECT 'Rollover tracking columns added to clients table' as status;
SELECT 'Rollover tracking added to transactions table' as status;
