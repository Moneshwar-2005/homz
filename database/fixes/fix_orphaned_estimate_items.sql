-- Fix Orphaned Estimate Items
-- Date: 2026-02-02
-- Issue: 171 estimate items without parent estimates

-- Step 1: Create archive table for orphaned items (for safety)
CREATE TABLE IF NOT EXISTS estimate_items_archive_20260202 AS
SELECT * FROM estimate_items 
WHERE estimate_id NOT IN (SELECT id FROM estimates);

-- Step 2: Verify archive was created
SELECT COUNT(*) as archived_count FROM estimate_items_archive_20260202;

-- Step 3: Delete orphaned estimate items
DELETE FROM estimate_items 
WHERE estimate_id NOT IN (SELECT id FROM estimates);

-- Step 4: Verify deletion
SELECT COUNT(*) as remaining_orphaned 
FROM estimate_items 
WHERE estimate_id NOT IN (SELECT id FROM estimates);

-- Step 5: Add foreign key constraint to prevent future orphans
-- First, check if constraint already exists
-- ALTER TABLE estimate_items 
-- ADD CONSTRAINT fk_estimate_items_estimate_id 
-- FOREIGN KEY (estimate_id) REFERENCES estimates(id) 
-- ON DELETE CASCADE;

-- Note: Foreign key commented out for now - may need to review cascade behavior
-- Uncomment after verifying the application handles estimate deletion properly
