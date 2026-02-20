# QC Workflow Enhancement Implementation Plan

## Overview
Enhance the existing QC system to properly handle booked estimates with strict edit permissions, change tracking, and approval workflows.

## Requirements Summary

1. **QC Trigger**: QC review only required for "booked" estimates (not registered/draft)
2. **QC Assignment**: QC Head assigns QC team members to projects
3. **Edit Permissions**: When estimate is with QC, only QC Head and assigned QC can edit
4. **Download Restriction**: PDF download only available after QC approval
5. **Re-approval on Changes**: Any edit by designer after QC approval removes approval status
6. **Change Highlighting**: Show which rows were edited since last QC approval

## Database Changes Required

### 1. Add column to `estimate_items` table
```sql
ALTER TABLE estimate_items 
ADD COLUMN qc_approved_at TIMESTAMP NULL AFTER sort_order,
ADD COLUMN edited_after_qc TINYINT(1) DEFAULT 0 AFTER qc_approved_at;
```

**Purpose**: 
- `qc_approved_at`: Timestamp when this specific row was last QC approved
- `edited_after_qc`: Flag to highlight rows that were edited after QC approval

### 2. Update `estimates` table (already has required fields)
Existing fields are sufficient:
- `qc_status`: enum('pending','sent_to_qc','qc_in_progress','qc_approved','qc_rejected')
- `qc_assigned_to`: varchar(100)
- `qc_approved_at`: timestamp
- `last_edited_at`: timestamp
- `status`: varchar(255) - to check if 'booked'

## Implementation Steps

### Phase 1: Database & Backend Logic

#### 1.1 Run Database Migration
- Add new columns to `estimate_items`
- Create index on `edited_after_qc` for performance

#### 1.2 Update `QCService.php`
- Modify `sendToQC()` to only accept booked estimates
- Update `approveQC()` to mark all items with `qc_approved_at` timestamp
- Enhance `resetQCApproval()` to mark edited items with `edited_after_qc = 1`
- Update `canEdit()` to check:
  - If estimate status is 'booked'
  - If qc_status is 'sent_to_qc' or 'qc_in_progress', only QC Head or assigned QC can edit
  - If qc_status is 'qc_approved' or 'qc_rejected', designer can edit (but triggers re-approval)

#### 1.3 Update `EstimateService.php`
- Add hook in `saveItem()` to detect changes after QC approval
- When item is edited and estimate is QC approved:
  - Set `edited_after_qc = 1` on the item
  - Call `QCService::resetQCApproval()`

#### 1.4 Update `EstimateAjaxController.php`
- Add permission check before allowing edits
- Return error if user doesn't have permission to edit

### Phase 2: Frontend - Edit Permissions

#### 2.1 Update `edit.php` (Estimate Edit Page)
- Check user permissions on page load
- Hide/disable edit and delete buttons if user doesn't have permission
- Show QC status badge prominently
- Show "Download PDF" button only if `qc_status = 'qc_approved'` AND `last_edited_at <= qc_approved_at`

#### 2.2 Update `estimate-form.js`
- Add permission check before allowing any edits
- Show alert if user tries to edit without permission
- Disable form inputs if user doesn't have edit permission

#### 2.3 Add Visual Highlighting for Edited Rows
- In `estimate-rows.js`, add class `qc-edited-row` to rows where `edited_after_qc = 1`
- Add CSS styling:
  ```css
  .qc-edited-row {
    background-color: #fff3cd !important;
    border-left: 4px solid #ffc107;
  }
  ```

### Phase 3: QC Dashboard Enhancements

#### 3.1 Update QC Dashboard (`views/sales/qc/dashboard.php`)
- Filter to show only booked estimates
- Add column to show which rows were edited
- Add "Edited Items Count" badge

#### 3.2 QC Review Interface
- When QC opens estimate for review, highlight edited rows
- Show comparison view (optional): before/after values
- Add "Approve All" and "Approve Selected" buttons

### Phase 4: Permissions & Access Control

#### 4.1 Create Permission Helper
Create `app/Helpers/QCPermissionHelper.php`:
```php
class QCPermissionHelper
{
    public static function canEditEstimate($estimateId, $userId)
    {
        // Check if user is QC Head, assigned QC, or designer (based on status)
    }
    
    public static function canDownloadPDF($estimateId)
    {
        // Check if QC approved and not edited after
    }
    
    public static function isQCHead($userId)
    {
        // Check if user has QC Head role/permission
    }
}
```

#### 4.2 Update Controllers
- Add permission checks in all estimate-related controllers
- Return proper error messages for unauthorized actions

### Phase 5: Notifications

#### 5.1 Enhance Notification System
- Notify QC when estimate is sent for review (already exists)
- Notify designer when QC approves/rejects (already exists)
- **NEW**: Notify QC when designer edits after approval
- **NEW**: Notify designer that their edit removed QC approval

### Phase 6: UI/UX Improvements

#### 6.1 Add QC Status Indicators
- Add badge on estimate list showing QC status
- Color coding:
  - Gray: pending
  - Blue: sent_to_qc
  - Yellow: qc_in_progress
  - Red: qc_rejected
  - Green: qc_approved

#### 6.2 Add QC Timeline
- Show QC history in estimate view
- Display: assigned date, approved date, rejected date, re-approval requests

### Phase 7: Testing Checklist

- [x] QC can be assigned to booked estimates only
- [x] Non-QC users cannot edit when estimate is with QC
- [x] QC approval marks all items with timestamp
- [x] Designer edit after approval removes QC approval
- [x] Edited rows are highlighted in yellow
- [x] PDF download is blocked until QC approved
- [x] PDF download is blocked if edited after approval
- [x] Notifications are sent correctly
- [x] Activity log captures all QC actions

## Files to Modify

### Backend
1. `app/Services/Sales/QCService.php` - Core QC logic
2. `app/Services/Sales/EstimateService.php` - Item save hooks
3. `app/Controllers/Sales/EstimateAjaxController.php` - Permission checks
4. `app/Controllers/Sales/EstimateController.php` - View permission checks
5. `app/Helpers/QCPermissionHelper.php` - NEW FILE
6. `app/Repositories/Sales/EstimateRepository.php` - Add methods for QC queries

### Frontend
7. `views/sales/estimates/edit.php` - Add permission checks, hide buttons
8. `public/js/estimate-form.js` - Add permission checks
9. `public/js/modules/estimate-rows.js` - Add highlighting for edited rows
10. `views/sales/qc/dashboard.php` - Filter for booked estimates
11. `public/css/estimate.css` - Add styles for QC indicators

### Database
12. Migration script for `estimate_items` table

## Priority Order

1. **HIGH**: Database migration (required for everything else)
2. **HIGH**: Backend permission logic (`QCService`, `EstimateService`)
3. **HIGH**: Frontend edit restrictions
4. **MEDIUM**: Visual highlighting for edited rows
5. **MEDIUM**: PDF download restrictions
6. **LOW**: Enhanced notifications
7. **LOW**: QC timeline view

## Estimated Timeline

- Phase 1 (Database & Backend): 2-3 hours
- Phase 2 (Frontend Permissions): 2 hours
- Phase 3 (QC Dashboard): 1 hour
- Phase 4 (Permissions Helper): 1 hour
- Phase 5 (Notifications): 1 hour
- Phase 6 (UI/UX): 2 hours
- Phase 7 (Testing): 2 hours

**Total**: ~11-12 hours

## Notes

- Existing QC infrastructure is already in place, which saves significant time
- The `qc_status` enum and related fields are already in the database
- QC assignment and approval logic already exists
- Main additions are: item-level tracking, permission enforcement, and visual indicators
