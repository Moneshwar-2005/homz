# Estimate Logging Enhancements

## Changes
Enhanced `EstimateService` to automatically log all changes to the database.

### 1. Header Updates (`saveEstimate`)
- Comparing old vs new data for every save.
- Logs specific field changes (e.g., `status: draft -> sent`, `project_cost: 1000 -> 1200`).
- Logs "Estimate Created" for new estimates.

### 2. Item Updates (`saveEstimateItems`)
- Logs "Estimate Items Updated" whenever items are saved (including autosave).
- Tracks item count changes.

### 3. Recalculation (`recalculateEstimateTotal`)
- Now uses `saveEstimate` internally to ensure that cost updates resulting from item changes are also logged.

## How to Verify
1.  **Edit an Estimate**: Change a field like "Stage 2 Amount" or add a new item.
2.  **Save**: Click Save (or wait for autosave).
3.  **View Log**: Open the filtered Activity Log.
4.  **Expectation**: You should see:
    - "Estimate updated" with details like `project_cost: ... -> ...`
    - "Estimate Items Updated" if items were changed.
