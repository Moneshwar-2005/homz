# Estimate Activity Log Implementation

## Overview
Added an Activity Log feature to the Estimate form, allowing users to view the history of changes (creation, updates, status changes, etc.) in an offcanvas sidebar.

## Implementation Details

### 1. Backend
- **Controller**: Added `getActivityLog` method to `EstimateController.php`.
  - Fetches formatted timeline from `EstimateActivityLogService`.
  - Returns JSON response.
- **Route**: Added `GET /api/estimates/activity-log` route in `routes/web.php`.

### 2. Frontend
- **UI Button**: Added a clock icon button in the estimate sidebar header (`form.php`).
- **Offcanvas**: Added `activityLogOffcanvas` component to `modals.php`.
- **JavaScript**: Added `loadActivityLog` function to `modals.php` to:
  - Fetch logs via API.
  - Render a timeline with icons, colors, and detailed changes.
  - Handle loading and empty states.

## How to Test
1. Open an existing estimate.
2. Click the clock icon button <i class="bi bi-clock-history"></i> in the "Estimate" header (top of the sidebar).
3. Verify the offcanvas opens.
4. Verify logs are loaded and displayed correctly.
5. Make a change (e.g., save the estimate) and check if the new log appears (after closing and reopening or refreshing).

## Files Modified
- `app/Controllers/Sales/EstimateController.php`
- `routes/web.php`
- `views/sales/estimates/partials/form.php`
- `views/sales/estimates/partials/modals.php`
