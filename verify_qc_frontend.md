# QC Workflow Frontend Verification

You have successfully implemented the backend and frontend components for the QC Workflow. Follow these steps to verify the implementation in the browser.

## 1. Prerequisites
- Ensure XAMPP/Apache/MySQL is running.
- Ensure you have run the backend tests (`php test_qc_backend.php`) and they passed.

## 2. Verification Scenarios

### Scenario A: Send Estimate to QC (Designer)
1. **Login** as a Designer or Sales user.
2. Go to an existing **Booked** estimate (or book an estimate).
3. **Verify**:
   - "Send to QC" button is visible in the sidebar action center.
4. **Action**: Click "Send to QC". Accept confirmation.
5. **Verify**:
   - Page reloads.
   - QC Status badge changes to "Sent to QC" (Blue).
   - "Send to QC" button disappears.

### Scenario B: Restrict Editing (Designer)
1. With the estimate in `sent_to_qc` status:
2. Open the estimate edit page (`/estimates/edit/[TOKEN]`).
3. **Verify**:
   - A "QC Status" badge shows "Sent to QC".
   - An error banner says "Editing Restricted".
   - All input fields are disabled.
   - You cannot add, edit, or delete items.

### Scenario C: QC Approval (QC Head/Member)
1. **Login** as QC Head or the assigned QC member.
2. Open the same estimate.
3. **Verify**: You can edit the estimate (inputs enabled).
4. Approve the estimate (via QC Dashboard or API).
   - *For testing, you can use DB: `UPDATE estimates SET qc_status = 'qc_approved', qc_approved_at = NOW() WHERE id = [ID]; UPDATE estimate_items SET qc_approved_at = NOW() WHERE estimate_id = [ID];`*

### Scenario D: Designer Re-Edit (Re-Approval Trigger)
1. **Login** as Designer.
2. Open the now `qc_approved` estimate.
3. **Verify**:
   - Status badge shows "QC Approved".
   - A warning banner appears saying "Editing will remove QC approval".
   - Inputs are enabled.
4. **Action**: Edit one item (change rate or description) and Save.
5. **Verify**:
   - Page reloads or updates (Refresh page to see updated status badge).
   - Status badge changes to "Sent to QC" (or Pending).
   - The edited row is **highlighted in yellow** with an "EDITED" label.
   - `edited_after_qc` column in DB is `1` for that item.

### Scenario E: Download Restriction
1. Set estimate status to `qc_approved` but modify one item to have `edited_after_qc = 1`.
2. Try to click "Download PDF".
3. **Verify**:
   - Button is disabled or shows an alert saying re-approval is required.
4. Re-approve the estimate (clear `edited_after_qc` in DB).
5. **Verify**: Download button updates to be clickable.

## 3. Troubleshooting

- **CSS not loading?** Check Network tab for `qc-workflow.css`.
- **JS error?** Check Console for "QC Workflow initialized".
- **Row not highlighting?** Inspect the row DOM element and check if it has `qc-edited-row` class. Check if `data-product-data` attribute contains `edited_after_qc: 1`.

## 4. Next Actions
- If valid, you can proceed to deploy these changes.
- Consider adding a dedicated "Send to QC" button in the frontend if the workflow requires manual submission by the designer.
