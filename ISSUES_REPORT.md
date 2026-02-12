# ERP V2 - Issues Report
**Generated:** 2026-02-02 15:54  
**Based on:** Automated tests + Database integrity checks

---

## 🎯 **Executive Summary**

- **Critical Issues:** 0 ❌
- **High Priority Issues:** 2 ⚠️
- **Medium Priority Issues:** 1 ⚠️
- **Low Priority Issues:** 2 ℹ️
- **Informational:** 2 ℹ️

**Overall Status:** ✅ System is functional but has data integrity issues that should be addressed.

---

## ❌ **Critical Issues** (None!)

No critical issues found. All core infrastructure is working correctly.

---

## ⚠️ **High Priority Issues**

### 1. **Duplicate Email Addresses in Users Table**

**Severity:** High  
**Impact:** Authentication and user management  
**Found:** 2 duplicate emails

```
- bhaskar@homzinterio.in (2 accounts)
- surya@homzinterio.in (2 accounts)
```

**Why This Matters:**
- Email should be unique for login
- Can cause confusion in authentication
- May lead to security issues

**Recommended Fix:**
```sql
-- Find the duplicates
SELECT email, GROUP_CONCAT(id) as user_ids, COUNT(*) 
FROM users 
WHERE email IN ('bhaskar@homzinterio.in', 'surya@homzinterio.in')
GROUP BY email;

-- Decide which account to keep and deactivate/merge the others
```

**Action Required:**
1. Identify which accounts are the correct ones
2. Deactivate or merge duplicate accounts
3. Add UNIQUE constraint to email column
4. Update application to prevent duplicate emails

---

### 2. **Orphaned Estimate Items**

**Severity:** High  
**Impact:** Data integrity, reporting accuracy  
**Found:** 171 orphaned estimate items

**Why This Matters:**
- Estimate items exist without parent estimates
- Can cause calculation errors
- Affects reporting and analytics
- Wastes database space

**Recommended Fix:**
```sql
-- View orphaned items
SELECT * FROM estimate_items 
WHERE estimate_id NOT IN (SELECT id FROM estimates)
LIMIT 10;

-- Option 1: Delete orphaned items (if data is not needed)
DELETE FROM estimate_items 
WHERE estimate_id NOT IN (SELECT id FROM estimates);

-- Option 2: Archive orphaned items before deletion
CREATE TABLE estimate_items_archive AS 
SELECT * FROM estimate_items 
WHERE estimate_id NOT IN (SELECT id FROM estimates);
```

**Action Required:**
1. Review orphaned items to determine if they contain valuable data
2. Archive or delete orphaned items
3. Add foreign key constraint to prevent future orphans
4. Investigate why items were orphaned (bug in delete logic?)

---

## ⚠️ **Medium Priority Issues**

### 3. **Session Warning in CLI Tests**

**Severity:** Medium  
**Impact:** Test output clarity  
**Location:** `app/Helpers/SessionHelper.php:18`

```
Warning: session_start(): Session cannot be started after headers have already been sent
```

**Why This Matters:**
- Makes test output harder to read
- Not an actual bug (expected in CLI context)
- Could mask other warnings

**Recommended Fix:**
```php
// In SessionHelper.php
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}
```

**Action Required:**
1. Update SessionHelper to check if headers are sent
2. Add CLI detection to skip session start in tests
3. Update test documentation

---

## ℹ️ **Low Priority / Informational**

### 4. **Projects Without Estimates**

**Severity:** Low  
**Impact:** May be intentional  
**Found:** 20 projects without estimates

**Why This Might Be OK:**
- Projects may be in early stages
- Some projects might not require estimates
- Could be test/demo data

**Recommended Action:**
1. Review these 20 projects
2. Determine if they should have estimates
3. Clean up if they're test data

---

### 5. **Inactive Users with Tokens**

**Severity:** Low  
**Impact:** Minimal  
**Found:** 28 inactive users with password reset tokens

**Why This Might Be OK:**
- Users may have requested password reset before being deactivated
- Tokens may be expired (check token expiry logic)

**Recommended Action:**
1. Clear tokens for inactive users
2. Add cleanup job to remove old tokens
3. Document token lifecycle

---

## ✅ **What's Working Well**

1. ✅ **No orphaned estimates** - All estimates have valid projects
2. ✅ **All users have employee records** - User-Employee relationship intact
3. ✅ **All 13 controllers** instantiate via dependency injection
4. ✅ **All 84 routes** are valid and point to correct methods
5. ✅ **Database connection** is stable
6. ✅ **Autoloader** working correctly

---

## 📋 **Recommended Action Plan**

### Immediate (This Week)

1. **Fix duplicate emails**
   - Priority: HIGH
   - Time: 30 minutes
   - Impact: Authentication reliability

2. **Clean up orphaned estimate items**
   - Priority: HIGH
   - Time: 1 hour
   - Impact: Data integrity

### Short Term (This Month)

3. **Add database constraints**
   - UNIQUE constraint on users.email
   - Foreign key on estimate_items.estimate_id
   - Time: 1 hour

4. **Fix session warning in tests**
   - Priority: MEDIUM
   - Time: 15 minutes
   - Impact: Test clarity

### Long Term (Next Quarter)

5. **Manual browser testing**
   - Test all 35 manual test cases
   - Document results in TESTS.md
   - Time: 4-6 hours

6. **Set up automated browser testing**
   - Configure Playwright/Selenium
   - Create test scripts
   - Time: 1-2 days

---

## 🔍 **Testing Gaps**

The following areas have **NOT been tested** yet (require manual testing):

1. **Authentication Flow** (6 test cases)
2. **Project Management** (7 test cases)
3. **Estimate Management** (7 test cases)
4. **QC Workflow** (5 test cases)
5. **HR Module** (4 test cases)
6. **Admin Functions** (3 test cases)
7. **Dashboard** (3 test cases)

**Total:** 35 manual test cases pending

---

## 📊 **Database Statistics**

- **Users:** 192 total, 164 active
- **Projects:** 2,477 total
- **Estimates:** 2,495 total
- **Employees:** 192 total
- **Orphaned Items:** 171 (needs cleanup)
- **Duplicate Emails:** 2 (needs resolution)

---

## 🎯 **Next Steps**

1. ✅ Review this report
2. ⚠️ Fix duplicate email issue
3. ⚠️ Clean up orphaned estimate items
4. ℹ️ Add database constraints
5. 🔄 Perform manual browser testing
6. 📝 Update TESTS.md with results

---

**Report Status:** Complete  
**Confidence Level:** High (based on automated tests + database checks)  
**Recommendation:** Address high-priority issues before production deployment
