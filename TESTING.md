# ERP V2 Testing Guide

## Overview

This document describes the testing infrastructure for the ERP V2 system. We maintain a comprehensive test sheet (`TESTS.md`) that tracks the status of all tests across different modules.

## Quick Start

### Run All Automated Tests

```bash
.\run_tests.bat
```

This will run:
1. Infrastructure tests (database, autoloader, DI container)
2. Controller instantiation tests
3. Route definition tests

### View Test Results

Open `TESTS.md` to see the current status of all tests.

## Test Structure

### Automated Tests

Located in `tests/` directory:

- **`simple_test.php`** - Basic infrastructure tests
  - Database connection
  - Autoloader functionality
  - DI container
  - Core tables existence
  
- **`test_controllers.php`** - Controller DI tests
  - Verifies all 13 controllers can be instantiated via dependency injection
  
- **`test_routes.php`** - Route validation
  - Verifies all 84 routes point to valid controllers and methods

### Manual Tests

These require browser interaction and are documented in `TESTS.md`:

- **Authentication Module** (AUTH-001 to AUTH-006)
- **Sales - Projects** (PROJ-001 to PROJ-007)
- **Sales - Estimates** (EST-001 to EST-007)
- **Sales - QC Workflow** (QC-001 to QC-005)
- **HR - Employee Management** (HR-001 to HR-004)
- **Admin - Permissions** (ADMIN-001 to ADMIN-003)
- **Dashboard & Analytics** (DASH-001 to DASH-003)

## Testing Workflow

### Before Making Changes

1. Run automated tests: `.\run_tests.bat`
2. Ensure all tests pass
3. Note current test status in `TESTS.md`

### After Making Changes

1. Run automated tests again
2. Perform relevant manual tests
3. Update `TESTS.md` with results
4. Document any new issues

### Test Status Indicators

- ✅ **PASS** - Test completed successfully
- ❌ **FAIL** - Test failed, issue documented
- ⚠️ **PARTIAL** - Test partially passed with known limitations
- 🔄 **Pending** - Test not yet executed
- ⏳ **In Progress** - Test currently being executed

## Current Test Coverage

### Automated Tests: 100% PASS ✅

- **Infrastructure**: 7/7 tests passing
  - Database connection ✅
  - Autoloader ✅
  - DI Container ✅
  - Core tables ✅
  - Controller instantiation ✅
  - Route definitions ✅

### Manual Tests: Pending 🔄

- **Authentication**: 0/6 completed
- **Projects**: 0/7 completed
- **Estimates**: 0/7 completed
- **QC Workflow**: 0/5 completed
- **HR**: 0/4 completed
- **Admin**: 0/3 completed
- **Dashboard**: 0/3 completed

## Known Issues

1. **Session warning in CLI tests** - Expected behavior when running tests from command line
2. **Browser automation unavailable** - Playwright configuration issue prevents automated browser tests

## Adding New Tests

### For Automated Tests

1. Create a new PHP test file in `tests/`
2. Follow the existing test structure
3. Add the test to `run_tests.bat`
4. Update `TESTS.md` with new test cases

### For Manual Tests

1. Add test case to `TESTS.md`
2. Document test steps in `.agent/workflows/testing.md`
3. Execute test manually
4. Update status in `TESTS.md`

## Test Data

- **Database**: erp_v2
- **Active Users**: 164
- **Total Users**: 192
- **Projects**: 2,477
- **Estimates**: 2,495

## Continuous Testing

Always run tests:
- Before committing code
- After refactoring
- Before deployment
- When fixing bugs

## Future Enhancements

1. Set up automated browser testing (Selenium/Playwright)
2. Create API endpoint tests
3. Add performance benchmarks
4. Implement code coverage reporting
5. Set up CI/CD pipeline with automated testing

## Support

For questions about testing:
- Review `.agent/workflows/testing.md` for detailed workflow
- Check `TESTS.md` for current test status
- Consult `app/GUIDELINES.md` for coding standards

---

**Remember**: Always update `TESTS.md` when running tests!
