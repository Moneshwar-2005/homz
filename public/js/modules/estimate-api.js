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

function saveProductAuto(product, roomName, floorName, row) {
  const estimateId = document.getElementById("estimateIdInput")?.value || "";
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
    product_name: product.name,
    product_description: product.description,
    category: product.category,
    id: row?.dataset.estimateId || null,
  };

  postData(`${BASE_URL}/estimates/save-product`, data).then((res) => {
    if (res?.status === "success" || res?.id) {
      if (res.id || res.insert_id) {
        row.dataset.estimateId = res.id || res.insert_id;
      }
    }
  });
}

async function fetchProducts(query) {
  const productSearchList = document.getElementById("productSearchList");
  const cityId = document.getElementById("city")?.value || "";
  const groupId = document.getElementById("group_id")?.value || "";
  const category = window.currentCategoryRaw || "room";

  if (!query || query.length < 2) {
    productSearchList.innerHTML = "";
    return;
  }

  try {
    let url = `/estimates/products/search?search=${encodeURIComponent(
      query
    )}&category=${category}&city_id=${cityId}&group=${groupId}`;
    if (typeof BASE_URL !== "undefined") {
      const base = BASE_URL.replace(/\/$/, "");
      url = base + url;
    }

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
      item.innerHTML = `<strong>${
        product.name
      }</strong> <small class='text-muted'>(${
        product.description || ""
      })</small>`;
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
