# Estimate Detailed Logging

## Changes Implemented

### 1. Detailed Item Tracking
- **File**: `app/Services/Sales/EstimateService.php`
- **Method**: `saveEstimateItems`
- **Behavior**:
  - Before saving, it fetches existing items and maps them by ID.
  - It iterates through the input items.
  - **Updates**: If an item ID matches an existing ID, it compares specific fields (`rate`, `product_name`, `area`, etc.). If differences are found, it logs an update event with the *specific fields* that changed (e.g., `rate: 100 -> 120`).
  - **Additions**: If an item has no ID (or ID doesn't match), it logs an "Item Added" event.
  - **Deletions**: Items present in the old list but missing from the new list are logged as "Item Deleted".

### 2. ID Mapping
- **File**: `app/Controllers/Sales/EstimateController.php`
- **Change**: Added `id` to the `$mappedItems` array. This is critical for matching frontend items to backend items to track updates correctly.

## Verification
- **Update an Item**: Change the rate of a product and save.
- **Check Log**: The log should say "Updated item 'Product Name'" and show details like `rate: 100 -> 150`.
- **Add Item**: Add a new row. Log should say "Added item 'New Product'".
- **Delete Item**: Remove a row. Log should say "Deleted item 'Old Product'".
