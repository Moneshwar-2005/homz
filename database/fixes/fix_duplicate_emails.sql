-- Fix Duplicate Email Addresses
-- Date: 2026-02-02
-- Issue: 2 duplicate email addresses found

-- Analysis:
-- bhaskar@homzinterio.in:
--   - User ID 115 (HZI208 - Bhaskar M C - PM Site Operations) - Created first
--   - User ID 168 (HZI482 - Bhaskar C S - Site Operations) - Duplicate
-- surya@homzinterio.in:
--   - User ID 58 (HZI295 - Surya.P - Interior Designer) - Created first
--   - User ID 152 (HZI363 - Surya S R - Driver) - Duplicate

-- Strategy: Keep the first created account, deactivate duplicates

-- Step 1: Backup duplicate users before modification
CREATE TABLE IF NOT EXISTS users_backup_20260202 AS 
SELECT * FROM users WHERE id IN (168, 152);

-- Step 2: Update duplicate emails to make them unique (append _duplicate)
UPDATE users 
SET email = CONCAT(email, '_duplicate_', id)
WHERE id IN (168, 152);

-- Step 3: Deactivate duplicate accounts
UPDATE users 
SET status = 'Inactive'
WHERE id IN (168, 152);

-- Step 4: Verify the fix
SELECT id, employee_id, email, status 
FROM users 
WHERE id IN (115, 168, 58, 152)
ORDER BY email;

-- Step 5: Add UNIQUE constraint to prevent future duplicates
-- Note: This will fail if there are still duplicates, which is good!
ALTER TABLE users ADD UNIQUE INDEX idx_unique_email (email);
