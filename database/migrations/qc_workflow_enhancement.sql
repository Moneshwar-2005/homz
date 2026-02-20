-- QC Workflow Enhancement Migration
-- Add tracking fields to estimate_items for QC approval and edit detection

-- Add QC tracking columns to estimate_items
ALTER TABLE estimate_items 
ADD COLUMN qc_approved_at TIMESTAMP NULL COMMENT 'When this item was last QC approved' AFTER sort_order,
ADD COLUMN edited_after_qc TINYINT(1) DEFAULT 0 COMMENT 'Flag indicating item was edited after QC approval' AFTER qc_approved_at,
ADD INDEX idx_edited_after_qc (edited_after_qc);

-- Update existing qc_status default if not set
ALTER TABLE estimates 
MODIFY COLUMN qc_status ENUM('pending','sent_to_qc','qc_in_progress','qc_approved','qc_rejected') DEFAULT 'pending';
