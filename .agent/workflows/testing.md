---
description: How to run tests before deploying changes
---

# Testing Workflow

This workflow ensures that all changes are properly tested before deployment.

## 1. Run Infrastructure Tests

Before testing any features, verify the core infrastructure:

```bash
C:\xampp\php\php.exe tests\simple_test.php
```

**Expected Output:**
- ✓ Database connection successful
- ✓ Bootstrap loaded successfully
- ✓ UserRepository instantiated
- ✓ Container resolved AuthController
- ✓ All core tables exist

## 2. Update Test Sheet

Open `TESTS.md` and update the status of tests you're about to run:
- 🔄 Pending → ⏳ In Progress
- ⏳ In Progress → ✅ PASS or ❌ FAIL

## 3. Manual Browser Testing

Since automated browser testing is not available, perform manual tests:

### Login Flow (AUTH-001, AUTH-002, AUTH-003)
1. Open browser: `http://localhost/ERP_V2/`
2. Test valid login with credentials from database
3. Test invalid login (wrong password)
4. Test logout functionality
5. Update `TESTS.md` with results

### Project Management (PROJ-001 to PROJ-007)
1. Navigate to `/projects`
2. Test creating a new project
3. Test editing existing project
4. Test viewing project dashboard
5. Test document upload
6. Update `TESTS.md` with results

### Estimate Management (EST-001 to EST-007)
1. Navigate to `/estimates/add`
2. Create new estimate
3. Test discount application
4. Test PDF generation
5. Test QC submission
6. Update `TESTS.md` with results

## 4. Database Integrity Checks

Run these SQL queries to verify data integrity:

```sql
-- Check for orphaned estimates
SELECT COUNT(*) FROM estimates WHERE customer_id NOT IN (SELECT id FROM projects);

-- Check for users without employees
SELECT COUNT(*) FROM users WHERE employee_id NOT IN (SELECT employee_id FROM employee);

-- Check for active projects without estimates
SELECT COUNT(*) FROM projects WHERE id NOT IN (SELECT customer_id FROM estimates);
```

## 5. Code Quality Checks

Before committing changes:

```bash
# Check for syntax errors in PHP files
C:\xampp\php\php.exe -l app/Controllers/YourController.php

# Verify all routes are defined
Get-Content routes\web.php | Select-String "route\("
```

## 6. Update Test Results

After completing tests:
1. Open `TESTS.md`
2. Update test status with ✅ PASS or ❌ FAIL
3. Add notes about any issues found
4. Update "Last Updated" timestamp

## 7. Document Issues

If tests fail:
1. Create a note in `TESTS.md` under "Known Issues"
2. Include error messages and steps to reproduce
3. Mark test as ❌ FAIL with reference to issue

## Testing Checklist

Before marking a feature as complete:
- [ ] Infrastructure tests pass
- [ ] Manual browser tests completed
- [ ] Database integrity verified
- [ ] No PHP syntax errors
- [ ] Routes properly defined
- [ ] Test sheet updated
- [ ] Issues documented

## Automated Testing (Future)

When browser automation is available:
1. Set up Playwright/Selenium
2. Create automated test scripts in `tests/browser/`
3. Run full test suite before deployment
4. Generate test reports

## Notes

- Always test on a copy of production data when possible
- Keep test credentials separate from production
- Document any test data created during testing
- Clean up test data after testing is complete
