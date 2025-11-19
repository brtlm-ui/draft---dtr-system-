-- DTR System Database Migration
-- Adds columns required for KPI, Reports, and Reason Management features
-- Run this script before running views.sql

-- Add status columns for AM/PM clock in/out if they don't exist
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS am_in_status VARCHAR(50) DEFAULT 'PENDING' COMMENT 'ON TIME, LATE, ABSENT, etc.';
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS am_out_status VARCHAR(50) DEFAULT 'PENDING';
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS pm_in_status VARCHAR(50) DEFAULT 'PENDING';
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS pm_out_status VARCHAR(50) DEFAULT 'PENDING';

-- Add time difference columns (in minutes) - used for calculating overtime/undertime
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS am_in_diff_minutes INT DEFAULT 0 COMMENT 'Positive = late, Negative = early';
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS am_out_diff_minutes INT DEFAULT 0 COMMENT 'Positive = overtime, Negative = early leave';
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS pm_in_diff_minutes INT DEFAULT 0;
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS pm_out_diff_minutes INT DEFAULT 0;

-- Add reason columns for each entry (AM in, AM out, PM in, PM out)
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS am_in_reason TEXT COMMENT 'Reason submitted by employee for late/early AM in';
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS am_out_reason TEXT COMMENT 'Reason for early AM out';
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS pm_in_reason TEXT COMMENT 'Reason for late/early PM in';
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS pm_out_reason TEXT COMMENT 'Reason for early PM out (overtime counted separately)';

-- Add timestamp for when reason was submitted
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS am_in_reason_timestamp DATETIME COMMENT 'When employee submitted reason for AM in';
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS am_out_reason_timestamp DATETIME;
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS pm_in_reason_timestamp DATETIME;
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS pm_out_reason_timestamp DATETIME;

-- Add approval status for each reason (pending, approved, rejected)
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS am_in_reason_status VARCHAR(50) DEFAULT NULL COMMENT 'pending, approved, or rejected';
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS am_out_reason_status VARCHAR(50) DEFAULT NULL;
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS pm_in_reason_status VARCHAR(50) DEFAULT NULL;
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS pm_out_reason_status VARCHAR(50) DEFAULT NULL;

-- Add admin approval details (who approved and when)
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS am_in_approved_by INT COMMENT 'Employee ID of admin who approved';
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS am_out_approved_by INT;
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS pm_in_approved_by INT;
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS pm_out_approved_by INT;

ALTER TABLE time_record ADD COLUMN IF NOT EXISTS am_in_approved_at DATETIME COMMENT 'When admin approved/rejected';
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS am_out_approved_at DATETIME;
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS pm_in_approved_at DATETIME;
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS pm_out_approved_at DATETIME;

-- Add admin notes/comments on approval
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS am_in_approval_notes VARCHAR(255);
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS am_out_approval_notes VARCHAR(255);
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS pm_in_approval_notes VARCHAR(255);
ALTER TABLE time_record ADD COLUMN IF NOT EXISTS pm_out_approval_notes VARCHAR(255);

-- Verification: Show all time_record columns after migration
DESCRIBE time_record;
