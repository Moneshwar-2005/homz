/**
 * ERP v2 Estimate Form Main Initialization
 * Consolidates modular JS files for a leaner main script.
 */

document.addEventListener("DOMContentLoaded", () => {
  // 1. Initialization
  const floorSelect = document.getElementById("no_of_floors");
  if (floorSelect) {
    floorSelect.addEventListener("change", () => addAllSections());
    addAllSections();
  }

  // Load Group ID
  const projectId = document.getElementById("projectIdInput")?.value;
  const cityId = document.getElementById("city")?.value;
  const createdAt = document.getElementById("created_at")?.value;
  if (projectId || cityId) {
    fetch(`${BASE_URL}/estimates/get-group-id`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        project_id: projectId,
        city_id: cityId,
        created_date: createdAt,
      }),
    })
      .then((res) => res.json())
      .then((data) => {
        if (data.group_id) {
          const groupEl = document.getElementById("group_id");
          if (groupEl) groupEl.value = data.group_id;
        }
      });
  }

  // 2. Navigation & Steps
  const nextBtns = document.querySelectorAll(".next-step");
  const prevBtns = document.querySelectorAll(".prev-step");
  const stepItems = document.querySelectorAll(".progressbar li");

  nextBtns.forEach((btn) =>
    btn.addEventListener("click", () => {
      if (window.currentStep < 3) showSteps(window.currentStep + 1);
    })
  );
  prevBtns.forEach((btn) =>
    btn.addEventListener("click", () => {
      if (window.currentStep > 0) showSteps(window.currentStep - 1);
    })
  );
  stepItems.forEach((li, idx) =>
    li.addEventListener("click", () => showSteps(idx))
  );

  showSteps(0);

  // 3. Room Management Listeners
  const containers = [
    "floorsContainerRooms",
    "floorsContainerHardware",
    "floorsContainerServices",
  ];
  containers.forEach((id) => {
    const el = document.getElementById(id);
    if (el) addRoomListener(el);
  });

  // 4. Product Search & Formula Listeners
  const productSearch = document.getElementById("productSearch");
  if (productSearch) {
    productSearch.addEventListener("input", function () {
      fetchProducts(this.value);
    });
    productSearch.addEventListener("click", function () {
      if (this.value) fetchProducts(this.value);
    });
    productSearch.addEventListener("focus", function () {
      if (this.value) fetchProducts(this.value);
    });
    document.addEventListener("click", (e) => {
      if (
        e.target !== productSearch &&
        e.target !== document.getElementById("productSearchList")
      )
        document.getElementById("productSearchList").innerHTML = "";
    });
  }

  const productFormula = document.getElementById("productFormula");
  if (productFormula) {
    productFormula.addEventListener("input", function () {
      this.value = this.value.replace(/[^0-9\.\+\-\*\/\(\)\s]/g, "");
      try {
        if (/^[\d\.\+\-\*\/\(\)\s]+$/.test(this.value)) {
          const result = new Function("return " + this.value)();
          if (isFinite(result) && !isNaN(result))
            document.getElementById("productArea").value = result.toFixed(2);
        }
      } catch (e) {}
      document.getElementById("productNotes").value = this.value
        ? "Dimensions: " + this.value
        : "";
    });
  }

  // 5. Save Product Handler
  const saveProductBtn = document.getElementById("saveProduct");
  if (saveProductBtn) {
    saveProductBtn.addEventListener("click", (e) => {
      e.preventDefault();
      handleSaveProduct();
    });
  }
});

// --- Supporting Logic for Main Script ---

function addAllSections() {
  const no = parseInt(document.getElementById("no_of_floors")?.value) || 1;
  const p1 = addFloors(no);
  const p2 = addSection(
    no,
    document.getElementById("floorsContainerHardware"),
    "Hardware & Fixing",
    "hardware"
  );
  const p3 = addSection(
    no,
    document.getElementById("floorsContainerServices"),
    "Other Services",
    "service"
  );

  Promise.all([p1, p2, p3]).then(() => {
    const preloaded = window.ESTIMATE_ITEMS || [];
    if (preloaded.length > 0) populateExistingProducts(preloaded);
    else {
      const id = document.getElementById("estimateIdInput")?.value;
      if (id) loadExistingEstimateData(id);
    }
  });
}

function addRoomListener(container) {
  container.addEventListener("click", function (e) {
    if (e.target.classList.contains("add-room")) {
      const roomsDiv = e.target.closest(".card").querySelector(".rooms");
      findOrCreateRoom(roomsDiv, "");
    }
    if (e.target.classList.contains("delete-room")) {
      if (confirm("Delete this room?")) e.target.closest(".mb-3").remove();
    }
  });
}

function handleSaveProduct() {
  if (!window.currentProductsTable) return alert("No table selected.");
  const name = document.getElementById("productName").value.trim();
  const rate = parseFloat(document.getElementById("productRate").value) || 0;
  const area = parseFloat(document.getElementById("productArea").value) || 0;

  if (!name || rate <= 0 || area <= 0)
    return alert("Check Name, Rate, and Area.");

  const cat = window.currentCategoryRaw || "room";
  const product = {
    id: document.getElementById("productId").value,
    name,
    description: document.getElementById("productDescription").value,
    finish: document.getElementById("productFinish").value,
    rate,
    discount: parseFloat(document.getElementById("productDiscount").value) || 0,
    discounted_rate:
      parseFloat(document.getElementById("productDiscountedRate").value) ||
      rate,
    area,
    actual_price: rate * area,
    offer_price:
      (parseFloat(document.getElementById("productDiscountedRate").value) ||
        rate) * area,
    note: document.getElementById("productNotes").value,
    category: cat === "rooms" ? "room" : cat,
  };

  const floorEl = window.currentProductsTable.closest(".card");
  const floorName =
    floorEl.querySelector(".floor-title")?.textContent.trim() || "Floor 1";
  const roomBlock = window.currentProductsTable.closest(".mb-3");
  const roomName = roomBlock
    ? roomBlock.querySelector(".room-name")?.value
    : null;

  if (document.getElementById("addProductModal").dataset.editMode === "true") {
    updateRow(window.editingRow, product);
  } else {
    addExistingProductRow(window.currentProductsTable, product);
  }

  saveProductAuto(
    product,
    roomName,
    floorName,
    window.editingRow || window.currentProductsTable.lastElementChild
  );

  bootstrap.Modal.getInstance(
    document.getElementById("addProductModal")
  ).hide();
  clearModal();
}

function updateRow(row, p) {
  row.innerHTML = `<td><i class="bi bi-grip-vertical"></i></td><td>${
    p.name
  }</td><td>${p.description}</td><td>${p.finish}</td><td>${p.rate.toFixed(
    2
  )}</td><td>${p.discount}%</td><td>${p.discounted_rate.toFixed(2)}</td><td>${
    p.area
  }</td><td>${p.actual_price.toFixed(2)}</td><td>${p.offer_price.toFixed(
    2
  )}</td><td style="max-width:20px;">${
    p.note
  }</td><td><button class="btn btn-sm btn-warning edit-row me-1"><i class="bi bi-pencil-square"></i></button><button class="btn btn-sm btn-danger delete-row"><i class="bi bi-trash"></i></button></td>`;
  row.dataset.productData = JSON.stringify(p);
  row.querySelector(".delete-row").addEventListener("click", () => {
    if (confirm("Delete?")) row.remove();
  });
  row
    .querySelector(".edit-row")
    .addEventListener("click", () => openEditModal(row));
}

// Add floors function needed for addAllSections
function addFloors(no) {
  const container = document.getElementById("floorsContainerRooms");
  return new Promise((resolve) => {
    container.innerHTML = "";
    const id = document.getElementById("estimateIdInput").value;
    fetch(`${BASE_URL}/estimates/floors?customer_id=${id}`)
      .then((res) => res.json())
      .then((names) => {
        for (let i = 1; i <= no; i++) {
          const div = document.createElement("div");
          div.className = "card mb-3";
          const name = names[i - 1] || `Floor ${i}`;
          div.innerHTML = `<div class="card-header d-flex justify-content-between align-items-center">${
            no > 1
              ? `<span class="floor-title" data-floor="${i}">${name}</span>`
              : ""
          }</div><div class="card-body rooms"></div><div class="card-footer text-start"><button type="button" class="btn btn-sm btn-dark add-room">+ Add Room</button></div>`;
          container.appendChild(div);
        }
        resolve();
      })
      .catch(() => {
        for (let i = 1; i <= no; i++) {
          const div = document.createElement("div");
          div.className = "card mb-3";
          div.innerHTML = `<div class="card-header d-flex justify-content-between align-items-center">${
            no > 1
              ? `<span class="floor-title" data-floor="${i}">Floor ${i}</span>`
              : ""
          }</div><div class="card-body rooms"></div><div class="card-footer text-start"><button type="button" class="btn btn-sm btn-dark add-room">+ Add Room</button></div>`;
          container.appendChild(div);
        }
        resolve();
      });
  });
}

function addSection(no, container, label, type) {
  return new Promise((resolve) => {
    container.innerHTML = "";
    const id = document.getElementById("estimateIdInput").value;
    fetch(`${BASE_URL}/estimates/floors?customer_id=${id}`)
      .then((res) => res.json())
      .then((names) => {
        for (let i = 1; i <= no; i++) {
          const div = document.createElement("div");
          div.className = "card mb-3";
          const name = names[i - 1] || `Floor ${i}`;
          div.innerHTML = `<div class="card-header d-flex justify-content-between align-items-center">${
            no > 1
              ? `<span class="floor-title" data-floor="${i}">${name}</span>`
              : ""
          }<button type="button" class="btn btn-sm btn-outline-dark add-product" data-type="${type}">+ Add ${label}</button></div><div class="card-body"><table class="table table-bordered align-middle"><thead class="table"><tr>${addTableHeaders()}</tr></thead><tbody class="products"></tbody></table></div>`;
          container.appendChild(div);
          $(div)
            .find("tbody.products")
            .sortable({
              helper: (e, ui) => {
                ui.children().each(function () {
                  $(this).width($(this).width());
                });
                return ui;
              },
            })
            .disableSelection();
        }
        resolve();
      })
      .catch(() => {
        for (let i = 1; i <= no; i++) {
          const div = document.createElement("div");
          div.className = "card mb-3";
          div.innerHTML = `<div class="card-header d-flex justify-content-between align-items-center">${
            no > 1
              ? `<span class="floor-title" data-floor="${i}">Floor ${i}</span>`
              : ""
          }<button type="button" class="btn btn-sm btn-outline-dark add-product" data-type="${type}">+ Add ${label}</button></div><div class="card-body"><table class="table table-bordered align-middle"><thead class="table"><tr>${addTableHeaders()}</tr></thead><tbody class="products"></tbody></table></div>`;
          container.appendChild(div);
        }
        resolve();
      });
  });
}

async function loadExistingEstimateData(id) {
  try {
    const res = await fetch(
      `${BASE_URL}/estimates/items/all?customer_id=${id}`
    );
    const data = await res.json();
    if (data && data.length > 0) populateExistingProducts(data);
  } catch (err) {
    console.error("Error loading products:", err);
  }
}
