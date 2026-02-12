# Estimate Summary Updates

## Changes Implemented

### 1. Summary Structure
- **File**: `public/js/modules/estimate-ui.js`
- **Change**: Updated summary generation to Group items by floor.
- **Structure**:
  - Floor Header (e.g., "FLOOR 1")
    - Rooms in that floor
    - Hardware for that floor
    - Services for that floor
  - Totals are calculated efficiently during grouping.

### 2. Floor Count Fetching
- **File**: `views/sales/estimates/partials/form.php`
- **Change**: Updated fallback for `no_of_floors` hidden input.
- **Fix**: Uses `$project['floors']` (correct key) instead of `$project['no_of_floors']` (incorrect key).
- **Behavior**: If estimate doesn't have a specific floor count saved, it defaults to the project's floor count.

## Verification
- **Summary Tab**: Should now show a structured table with floor headers.
- **Floor Count**: Creating a new estimate for a project with defined floors should automatically set the correct number of floors.
