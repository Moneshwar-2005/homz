# Manual Browser Testing Guide
**Quick Start Guide for Testing ERP V2**

## 🚀 How to Test Manually

### Prerequisites
- ✅ XAMPP running (Apache + MySQL)
- ✅ Browser (Chrome, Firefox, or Edge)
- ✅ Test sheet open: `TESTS.md`

---

## 📋 **Quick Test Checklist**

### 1. Login Tests (5 minutes)

**Test AUTH-001: Valid Login**
1. Open browser: `http://localhost/ERP_V2/`
2. Enter valid credentials from database
3. Click Login
4. ✅ Expected: Redirects to dashboard
5. Update `TESTS.md`: AUTH-001 = ✅ PASS or ❌ FAIL

**Test AUTH-002: Invalid Login**
1. Enter wrong password
2. Click Login
3. ✅ Expected: Error message shown
4. Update `TESTS.md`: AUTH-002 = ✅ PASS or ❌ FAIL

**Test AUTH-003: Logout**
1. Click Logout button
2. ✅ Expected: Redirects to login page
3. Update `TESTS.md`: AUTH-003 = ✅ PASS or ❌ FAIL

---

### 2. Project Tests (10 minutes)

**Test PROJ-001: View Project List**
1. Navigate to `/projects`
2. ✅ Expected: See list of projects
3. Update `TESTS.md`: PROJ-001 = ✅ PASS or ❌ FAIL

**Test PROJ-002: Create New Project**
1. Click "Add Project"
2. Fill in required fields
3. Click Save
4. ✅ Expected: Project created successfully
5. Update `TESTS.md`: PROJ-002 = ✅ PASS or ❌ FAIL

---

### 3. Estimate Tests (10 minutes)

**Test EST-001: Create Estimate**
1. Navigate to `/estimates/add`
2. Fill in estimate details
3. Click Save
4. ✅ Expected: Estimate created
5. Update `TESTS.md`: EST-001 = ✅ PASS or ❌ FAIL

---

## 📝 Recording Results

After each test:
1. Open `TESTS.md`
2. Find the test case (e.g., AUTH-001)
3. Change status from 🔄 Pending to:
   - ✅ PASS if it works
   - ❌ FAIL if it doesn't work
4. Add notes about any issues

---

## 🎯 Priority Tests (Test These First)

**Critical Path (15 minutes):**
1. ✅ Login (AUTH-001)
2. ✅ View Dashboard (DASH-001)
3. ✅ View Projects (PROJ-001)
4. ✅ Create Project (PROJ-002)
5. ✅ Create Estimate (EST-001)

If these 5 tests pass, your core system is working!

---

## 💡 Tips

- **Take screenshots** of any errors
- **Note the exact steps** that cause issues
- **Test with real data** from your database
- **Update TESTS.md** as you go

---

## 📊 Current Status

**Automated Tests:** ✅ 100% Pass (110 tests)
**Manual Tests:** 🔄 0/35 completed

**Start testing now!** Each test takes 1-2 minutes.
