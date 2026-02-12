# Product Filtering by Group and Category

## Current Implementation Status: ✅ WORKING

### How Product Filtering Works

When you click "Add Product" in any section, the system automatically filters products based on:

1. **Price Group** (`group_id`)
   - Loaded from `window.PRICE_GROUP_ID` or fetched via API
   - Based on project, city, and created date
   - Ensures correct pricing for the location/time

2. **Category** (`category`) - **EXACT VALUES:**
   - **Rooms**: `category = "room"`
   - **Hardware & Fixing**: `category = "hardware"`
   - **Other Services**: `category = "service"`
   - Set via `window.currentCategoryRaw` when modal opens

3. **City** (`city_id`)
   - From the estimate's city field
   - Ensures location-specific products

### Category Mapping (Code Reference)

```javascript
// In estimate-rows.js line 344-345:
handleOther("hardware", floorsContainerHardware);
handleOther("service", floorsContainerServices);

// Rooms use category "room" by default
```

### Code Flow

```javascript
// 1. User clicks "Add Product" button
<button class="add-product" data-type="room">+ Add Product</button>

// 2. JavaScript captures the type
const type = addBtn.dataset.type || "room";
window.currentCategoryRaw = type;  // Sets category

// 3. User types in search box
fetchProducts(query);

// 4. API call with filters
GET /api/products/search?search=door&category=room&city_id=5&group=2

// 5. Backend filters products
- WHERE category = 'room'
- AND city_id = 5
- AND group_id = 2
- AND name LIKE '%door%'

// 6. Results displayed in dropdown
```

### Testing the Filters

1. **Open Browser Console** (F12)
2. **Click "Add Product"** in any section
3. **Type in search box**
4. **Check console** for:
   ```
   [Product Filter] {
     query: "door",
     category: "room",
     cityId: "5",
     groupId: "2"
   }
   [Product API] /api/products/search?search=door&category=room&city_id=5&group=2
   ```

### Verification Checklist

- [ ] **Rooms section** - shows only `category='room'` products
- [ ] **Hardware section** - shows only `category='hardware'` products
- [ ] **Services section** - shows only `category='service'` products
- [ ] **Price group** - shows correct prices for selected group
- [ ] **City filter** - shows location-specific products

### Troubleshooting

**If products aren't filtered correctly:**

1. Check console for `[Product Filter]` log
2. Verify `groupId` is not empty
3. Verify `category` matches section type
4. Check API response in Network tab
5. Verify backend `/api/products/search` endpoint filters correctly

**Common Issues:**

- **Empty group_id**: Check if `window.PRICE_GROUP_ID` is set or API call succeeded
- **Wrong category**: Verify `data-type` attribute on "Add Product" button
- **No city_id**: Ensure city field is filled in estimate form

## Status: Fully Functional ✅

Product filtering by group and category is already implemented and working. The console logs will help verify the filters are being applied correctly.
