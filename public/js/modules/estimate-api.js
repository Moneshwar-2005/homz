/**
 * API handling for Estimate Form
 */
async function postData(url = "", data = {}) {
  const response = await fetch(url, {
    method: "POST",
    cache: "no-cache",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify(data),
  });
  return response.json();
}

async function saveProductAuto(product, roomName, floorName, row) {
  const estimateId = document.getElementById("estimateId")?.value || "";

  // Extract the item ID correctly:
  // 1. First try from the product object itself (passed from modal)
  // 2. Then try from the row's productData JSON
  // 3. Finally fall back to the estimateId dataset attribute
  let itemId = product.id || null;
  if (!itemId && row) {
    try {
      const rowData = JSON.parse(row.dataset.productData || "{}");
      itemId = rowData.id || null;
    } catch (e) {
      // Fall back to dataset.estimateId if JSON parsing fails
      itemId = row.dataset.estimateId || null;
    }
  }

  const data = {
    estimate_id: estimateId,
    area: product.area,
    room_id: product.room_id || null,
    room_name: roomName,
    floor: floorName || product.floor,
    floor_id: product.floor_id || null,
    actual_price: product.actual_price,
    offer_price: product.offer_price,
    rate: product.rate,
    discount: product.discount,
    discounted_rate: product.discounted_rate,
    finish: product.finish,
    note: product.note,
    dimensions: product.dimensions,
    product_name: product.name,
    product_description: product.description,
    category: product.category,
    id: itemId,
  };

  postData(`${BASE_URL}/estimates/save-product`, data).then((res) => {
    if (res?.status === "success" || res?.id || res?.insert_id) {
      const newId = res.id || res.insert_id;
      if (newId && row) {
        row.dataset.estimateId = newId;

        // CRITICAL: Update the embedded JSON data so handleFinalSubmit sees the ID
        try {
          const currentData = JSON.parse(row.dataset.productData || "{}");
          currentData.id = newId;
          row.dataset.productData = JSON.stringify(currentData);
        } catch (e) {
          console.error("Error updating product data JSON:", e);
        }
      }
      if (res?.estimate) {
        window.ESTIMATE_DATA = res.estimate;
        
        // Sync hidden inputs for discounts
        ['additional_discount', 'special_discount', 'branch_additional_discount', 'rm_additional_discount', 'festive_discount'].forEach(field => {
            const input = document.getElementById(field);
            if (input && res.estimate[field] !== undefined) {
                input.value = res.estimate[field];
            }
        });

        if (typeof generateEstimateSummary === 'function') generateEstimateSummary();
      }
    } else {
      console.error('[Auto-Save Failed]', res);
    }
  });
}

async function fetchProducts(query) {
  const productSearchList = document.getElementById("productSearchList");
  const cityId = document.getElementById("city")?.value || "";
  const groupId = document.getElementById("group_id")?.value || "";
  const productType = document.getElementById("product_type")?.value || "Standard";
  const category = window.currentCategoryRaw || "room";

  console.log('[Product Filter]', {
    query,
    category,
    cityId,
    groupId,
    productType
  });

  // Allow empty query to fetch all products in category
  if (query === null || query === undefined) {
    productSearchList.innerHTML = "";
    return;
  }

  try {
    let url = `/api/products/search?search=${encodeURIComponent(
      query,
    )}&category=${category}&city_id=${cityId}&group=${groupId}&product_type=${productType}`;
    if (typeof BASE_URL !== "undefined") {
      const base = BASE_URL.replace(/\/$/, "");
      url = base + url;
    }

    console.log('[Product API]', url);

    const response = await fetch(url);
    if (!response.ok) throw new Error("Network response was not ok");

    const products = await response.json();
    productSearchList.innerHTML = "";

    if (products.length === 0) {
      const noItem = document.createElement("div");
      noItem.className = "list-group-item text-muted";
      noItem.textContent = "No products found";
      productSearchList.appendChild(noItem);
      return;
    }

    products.forEach((product) => {
      const item = document.createElement("a");
      item.href = "#";
      item.className = "list-group-item list-group-item-action";
      item.innerHTML = `
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <div class="fw-bold text-dark">${product.name}</div>
                <div class="small text-secondary">${product.description || '-'}</div>
                <div class="small text-muted fst-italic">Finish: ${product.finish || 'N/A'}</div>
            </div>
            <div class="text-end ms-2">
                <div class="fw-bold text-success">₹${(parseFloat(product.discounted_rate) || parseFloat(product.rate) || 0).toFixed(2)}</div>
                ${(parseFloat(product.rate) || 0) > (parseFloat(product.discounted_rate) || 0) ?
          `<div class="small text-decoration-line-through text-muted">₹${(parseFloat(product.rate) || 0).toFixed(2)}</div>` : ''}
            </div>
        </div>`;
      item.addEventListener("click", (e) => {
        e.preventDefault();
        selectProduct(product);
        productSearchList.innerHTML = "";
        document.getElementById("productSearch").value = "";
      });
      productSearchList.appendChild(item);
    });
  } catch (error) {
    console.error("Error fetching products:", error);
  }
}
