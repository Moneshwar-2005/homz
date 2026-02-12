/**
 * ERP v2 Estimate Form Main Initialization
 * Consolidates modular JS files for a leaner main script.
 */

document.addEventListener("DOMContentLoaded", () => {
  // 1. Initialization
  const floorSelect = document.getElementById("no_of_floors");
  let initCalled = false;

  const runInit = () => {
    if (initCalled) return;
    initCalled = true;
    addAllSections().catch(err => console.error("Initialization failed:", err));
  };

  if (floorSelect) {
    floorSelect.addEventListener("change", () => {
      addAllSections().then(() => triggerAutoSave());
    });
  }

  runInit();

  // Sidebar Navigation Handler
  document.querySelectorAll('.section-link').forEach(link => {
    link.addEventListener('click', (e) => {
      e.preventDefault();
      const targetId = link.getAttribute('data-target');

      // Special toggle behavior for Rooms List
      if (targetId === 'step1_rooms' && link.classList.contains('active')) {
        const roomNavWrapper = document.getElementById('roomNavWrapper');
        if (roomNavWrapper) {
          roomNavWrapper.classList.toggle('d-none');
        }
        return; // Stop further processing to avoid re-switching
      }

      if (targetId) {
        switchSection(targetId);

        // Remove active class from all links
        document.querySelectorAll('.section-link').forEach(l => {
          l.classList.remove('active', 'bg-dark', 'text-white');
        });
        // Add active class to clicked link
        link.classList.add('active');

        // Note: Target element scroll is handled inside switchSection or by the browser
        const targetElement = document.getElementById(targetId);
        if (targetElement) {
          targetElement.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      }
    });
  });

  // Load Group ID (Original Logic)
  const projectId = document.getElementById("projectIdInput")?.value;
  const cityId = document.getElementById("city")?.value;
  const createdAt = document.getElementById("created_at")?.value;

  if (window.PRICE_GROUP_ID) {
    const groupEl = document.getElementById("group_id");
    if (groupEl) groupEl.value = window.PRICE_GROUP_ID;
  } else if (projectId || cityId) {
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

  // 2. Navigation & Sidebar Logic
  const mainNav = document.getElementById("mainEntryNav");
  if (mainNav) {
    mainNav.addEventListener("click", (e) => {
      const link = e.target.closest(".section-link");
      if (link) {
        e.preventDefault();
        const targetId = link.dataset.target;
        switchSection(targetId);

        // Handle active state for main links
        document.querySelectorAll(".section-link").forEach(el => el.classList.remove("active", "bg-dark", "text-white"));
        link.classList.add("active", "bg-dark", "text-white");

        // Deselect room items if switching away from Rooms (optional, keeping selection might be better)
      }
    });
  }

  // Initial Load: Show Estimate Summary by default
  switchSection("step0_summary");

  function switchSection(id) {
    document.querySelectorAll(".content-section").forEach(el => el.classList.add("d-none"));
    const target = document.getElementById(id);
    if (target) {
      target.classList.remove("d-none");
      target.classList.add("animate__animated", "animate__fadeIn");

      // Handle Room Navigation sidebar visibility
      const roomNavWrapper = document.getElementById('roomNavWrapper');
      if (roomNavWrapper) {
        if (id === 'step1_rooms') {
          // If we are already on step1_rooms, clicking the nav link toggles the list
          // But switchSection is called genericly. We need to handle toggle Logic in the click event.
          // Here, ensure it is VISIBLE if we are switching TO this section from another.
          // The toggle logic will be in the click handler.
          if (window.currentSection !== 'step1_rooms') {
            roomNavWrapper.classList.remove('d-none');
            roomNavWrapper.classList.add("animate__animated", "animate__fadeIn");
          }
        } else {
          roomNavWrapper.classList.add('d-none');
        }
      }

      // If switching to summary, regenerate it
      if (id === "step0_summary" && typeof generateEstimateSummary === 'function') {
        generateEstimateSummary();
      }
    }
    window.savedSection = id; // Store state if needed
  }
  window.switchSection = switchSection; // Expose global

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
      fetchProducts(this.value || "");
    });
    productSearch.addEventListener("focus", function () {
      fetchProducts(this.value || "");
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
      } catch (e) { }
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
  // 6. Final Submit Handler
  const submitBtn = document.querySelector('button[type="submit"]');
  if (submitBtn) {
    submitBtn.addEventListener("click", (e) => {
      e.preventDefault();
      handleFinalSubmit();
    });
  }

  // Initialize Sidebar Listeners
  initRoomSidebarListeners();
});

// Auto-Save Logic
let autoSaveTimeout;
function triggerAutoSave() {
  console.log('[AutoSave] Triggered');
  const statusEl = document.getElementById("saveStatus") || createSaveStatus();
  statusEl.textContent = "Saving...";
  statusEl.style.opacity = "1";

  // Refresh summaries and badge in real-time
  const badge = document.getElementById("roomCountBadge");
  if (badge) badge.textContent = document.querySelectorAll(".room-card").length;

  if (typeof generateEstimateSummary === 'function') generateEstimateSummary();
  if (typeof generateRoomSummary === 'function') generateRoomSummary();

  clearTimeout(autoSaveTimeout);
  autoSaveTimeout = setTimeout(() => {
    handleFinalSubmit(true);
  }, 1000); // 1 second debounce
}

function createSaveStatus() {
  const el = document.createElement("div");
  el.id = "saveStatus";
  el.style.position = "fixed";
  el.style.bottom = "20px";
  el.style.right = "20px";
  el.style.padding = "8px 16px";
  el.style.background = "#212529";
  el.style.color = "#fff";
  el.style.borderRadius = "4px";
  el.style.fontSize = "0.8rem";
  el.style.zIndex = "9999";
  el.style.transition = "opacity 0.3s";
  document.body.appendChild(el);
  return el;
}

let isSaving = false;

function handleFinalSubmit(isAutoSave = false) {
  if (isSaving) {
    console.log('[Save] Skip: Save already in progress');
    return;
  }

  const form = document.getElementById("fiveStepForm");
  if (!form) return;

  // Collect Items from DOM in their current visual order
  const items = [];
  document.querySelectorAll(".products tr").forEach((row) => {
    let rawData = row.dataset.productData || row.getAttribute('data-product-data');
    if (rawData) {
      try {
        const item = typeof rawData === 'string' ? JSON.parse(rawData) : rawData;

        // Ensure latest room_name from the UI input
        const roomCard = row.closest(".room-card");
        if (roomCard) {
          const roomNameInput = roomCard.querySelector(".room-name");
          if (roomNameInput) {
            item.room_name = roomNameInput.value.trim() || "Untitled Room";
          }
        } else {
          // Handle Hardware/Service Section Lookups
          const hwContainer = row.closest("#floorsContainerHardware") || row.closest('[id*="Hardware"]');
          if (hwContainer) {
            item.room_name = "Hardware";
            item.category = "hardware";
          }
          const svcContainer = row.closest("#floorsContainerServices") || row.closest('[id*="Services"]');
          if (svcContainer) {
            item.room_name = "Services";
            item.category = "service";
          }
        }

        // Ensure floor info is captured correctly from the container
        const floorContainer = row.closest(".floor-container");
        if (floorContainer) {
          item.floor_id = floorContainer.getAttribute('data-floor-id') || floorContainer.dataset.floorId || '1';
          item.floor = floorContainer.querySelector("h5.floor-title, h6.floor-title")?.textContent.trim() || "Floor " + item.floor_id;
        }

        items.push(item);
      } catch (e) {
        console.error("Error parsing product data during save:", e);
      }
    }
  });

  const submitData = new FormData(form);
  submitData.set("items_json", JSON.stringify(items));
  if (!isAutoSave) {
    submitData.set("is_final", "1");
  }

  // Ensure essential IDs are present
  if (!submitData.get("project_id")) {
    submitData.set("project_id", document.getElementById("projectIdInput")?.value || "");
  }
  if (!submitData.get("customer_id")) {
    submitData.set("customer_id", submitData.get("project_id"));
  }

  isSaving = true;
  fetch(`${BASE_URL}/api/estimate/save`, {
    method: "POST",
    body: submitData,
  })
    .then((res) => res.json())
    .then((res) => {
      isSaving = false;
      if (res.success) {
        // Sync Row IDs back to DOM to prevent duplication on next save
        if (res.items && Array.isArray(res.items)) {
          syncRowIds(res.items);
        }

        if (!isAutoSave) {
          alert("Estimate saved successfully!");
          window.location.href = `${BASE_URL}/estimates/view/${res.estimate_token || ''}`;
        } else {
          const statusEl = document.getElementById("saveStatus");
          if (statusEl) {
            statusEl.textContent = "Saved";
            setTimeout(() => statusEl.style.opacity = "0", 2000);
          }
          // Update hidden ID if newly created
          if (res.id) {
            const hiddenId = document.getElementById("estimateId");
            if (hiddenId) hiddenId.value = res.id;
            const formInput = document.querySelector('input[name="estimate_id"]');
            if (formInput) formInput.value = res.id;
          }
        }
      } else {
        console.error("Save Error:", res);
        if (!isAutoSave) alert("Error saving estimate: " + (res.error || "Unknown error"));
      }
    })
    .catch((err) => {
      isSaving = false;
      console.error(err);
      if (!isAutoSave) alert("Network error occurred.");
    });
}

// --- Supporting Logic for Main Script ---

async function addAllSections() {
  const no = parseInt(document.getElementById("no_of_floors")?.value) || 1;
  const p1 = addFloors(no);
  const p2 = addSection(
    no,
    document.getElementById("floorsContainerHardware"),
    "Hardware & Fixing",
    "hardware",
  );
  const p3 = addSection(
    no,
    document.getElementById("floorsContainerServices"),
    "Other Services",
    "service",
  );

  await Promise.all([p1, p2, p3]);

  const estimateId = document.getElementById("estimateId")?.value;
  const preloaded = window.ESTIMATE_ITEMS || [];

  // In edit mode, always fetch fresh data from server to ensure auto-saved changes are visible
  // This prevents stale data from being displayed after page refresh
  if (estimateId && estimateId !== '') {
    await loadExistingEstimateData(estimateId);
  } else if (preloaded.length > 0) {
    // Only use preloaded data for new estimates
    populateExistingProducts(preloaded);
  }

  // Trigger summaries after data is ready
  if (typeof generateEstimateSummary === 'function') generateEstimateSummary();
  if (typeof generateRoomSummary === 'function') generateRoomSummary();
}

function initRoomSidebarListeners() {
  const roomNav = document.getElementById("roomNav");
  if (!roomNav) return;

  roomNav.addEventListener("click", (e) => {
    // 1. Add Room Click
    const addBtn = e.target.closest(".add-room-sidebar");
    if (addBtn) {
      const floorId = addBtn.dataset.floor;
      performAddRoom(floorId);
      return;
    }

    // 2. Select Room Click
    const navItem = e.target.closest(".room-nav-item");
    if (navItem) {
      // Manage active state in Sidebar only
      document.querySelectorAll(".room-nav-item").forEach(el => el.classList.remove("active"));
      navItem.classList.add("active");

      const targetId = navItem.dataset.targetId;
      const targetCard = document.getElementById(targetId);

      // Ensure we are viewing rooms
      if (window.switchSection) window.switchSection("step1_rooms");

      // Manage active state for the parent section link
      const roomsLink = document.getElementById("roomsSectionLink");
      document.querySelectorAll(".section-link").forEach(el => el.classList.remove("active", "bg-light", "text-primary"));
      if (roomsLink) roomsLink.classList.add("active");

      if (targetCard) {
        // 1. Scroll into view
        setTimeout(() => {
          targetCard.scrollIntoView({ behavior: "smooth", block: "center" });

          // 3. Highlight
          document.querySelectorAll(".room-card").forEach(el => el.classList.remove("active"));
          targetCard.classList.add("active");
        }, 300); // Wait for expand animation
      }
    }
  });
}

function performAddRoom(floorId) {
  const floorDiv = document.querySelector(`.floor-container[data-floor-id="${floorId}"] .rooms`);
  if (floorDiv) {
    const roomCard = findOrCreateRoom(floorDiv, "");
    const roomId = roomCard.id;
    // Auto-select the new room
    setTimeout(() => {
      const navItem = document.getElementById(`nav-${roomId}`);
      if (navItem) navItem.click();
    }, 50);
    // Note: findOrCreateRoom already calls triggerAutoSave()
  }
}

function addRoomListener(container) {
  // Initialize Sidebar listeners once if this is the Rooms container
  if (container.id === "floorsContainerRooms") {
    initRoomSidebarListeners();
  }

  container.addEventListener("click", function (e) {
    if (e.target.classList.contains("add-room")) {
      // Legacy support for non-sidebar containers (Hardware/Service)
      const roomsDiv = e.target.closest(".card").querySelector(".rooms");
      findOrCreateRoom(roomsDiv, "");
    }

    // Delete Room
    if (e.target.closest(".delete-room")) {
      const card = e.target.closest(".room-card");
      const roomNameInput = card.querySelector(".room-name");
      const roomName = roomNameInput ? roomNameInput.value : "this room";

      if (confirm(`Are you sure you want to delete "${roomName}"?\n\nAll products in this room will be removed.\nThis action cannot be undone.`)) {
        const navItem = document.getElementById(`nav-${card.id}`);
        if (navItem) navItem.remove();
        card.remove();

        // Update room count badge
        const badge = document.getElementById("roomCountBadge");
        if (badge) badge.textContent = document.querySelectorAll(".room-card").length;

        triggerAutoSave();
        // Show empty state if no active room
        if (document.querySelectorAll(".room-card.active").length === 0) {
          document.getElementById("roomEmptyState")?.classList.remove("d-none");
        }
      }
    }

    // Add Product Handler (Unchanged)
    const addBtn = e.target.closest(".add-product");
    if (addBtn) {
      const type = addBtn.dataset.type || "room";
      let targetTable;

      if (type === "room") {
        const roomDiv = addBtn.closest(".room-card");
        const roomNameInput = roomDiv.querySelector(".room-name");
        const roomName = roomNameInput ? roomNameInput.value.trim() : "";

        if (!roomName) {
          alert("Please enter a Room Name before adding products.");
          if (roomNameInput) roomNameInput.focus();
          return;
        }
        targetTable = roomDiv.querySelector("tbody.products");
      } else {
        // Hardware / Service
        const card = addBtn.closest(".card");
        targetTable = card.querySelector("tbody.products");
      }

      if (targetTable) {
        window.currentProductsTable = targetTable;
        window.currentCategoryRaw = type;

        // Reset modal fields for new entry
        document.getElementById("productId").value = "";
        document.getElementById("productName").value = "";
        document.getElementById("productSearch").value = "";
        document.getElementById("productSearchList").innerHTML = "";
        document.getElementById("productDescription").value = "";
        document.getElementById("productFinish").value = "";
        document.getElementById("productRate").value = "";
        document.getElementById("productDiscount").value = "0";
        document.getElementById("productDiscountedRate").value = "";
        document.getElementById("productArea").value = "";
        document.getElementById("productFormula").value = "";
        document.getElementById("productNotes").value = "";

        const saveBtn = document.getElementById("saveProduct");
        if (saveBtn) saveBtn.textContent = "Add Product";

        const modalEl = document.getElementById("addProductModal");
        if (modalEl) {
          modalEl.dataset.editMode = "false";
          const modal = new bootstrap.Modal(modalEl);
          modal.show();
        }
      }
    }
  });

  // Attach Input Listener broadly for sync and autosave
  container.addEventListener("input", function (e) {
    if (e.target.classList.contains("room-name")) {
      const card = e.target.closest(".room-card");
      if (card) {
        const navItem = document.getElementById(`nav-${card.id}`);
        if (navItem) navItem.innerHTML = `<i class="bi bi-grip-vertical text-muted me-1 small handle"></i> ${e.target.value || "Untitled Room"}`;
        triggerAutoSave();
      }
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
    dimensions: document.getElementById("productFormula").value,
    category: cat === "rooms" ? "room" : cat,
  };

  const floorEl = window.currentProductsTable.closest(".floor-container");
  const floorName =
    floorEl.querySelector("h5.floor-title, h6.floor-title")?.textContent.trim() || "Floor 1";
  const roomBlock = window.currentProductsTable.closest(".room-card");
  const roomName = roomBlock
    ? roomBlock.querySelector(".room-name")?.value
    : null;

  if (document.getElementById("addProductModal").dataset.editMode === "true") {
    updateRow(window.editingRow, product);
  } else {
    addExistingProductRow(window.currentProductsTable, product);
  }

  triggerAutoSave(); // Batch save will handle individual items correctly now

  bootstrap.Modal.getInstance(
    document.getElementById("addProductModal"),
  ).hide();
  clearModal();
}

function updateRow(row, p) {
  row.innerHTML = `            
    <td class="align-middle"><i class="bi bi-grip-vertical text-muted"></i></td>
    <td>
        <div class="prod-details">
            <div class="prod-name">${p.name || ""}</div>
            <div class="prod-desc">${p.description || ""}</div>
            ${p.note ? `<div class="small text-muted mt-1 fst-italic"><i class="bi bi-sticky"></i> ${p.note}</div>` : ''}
            <div class="prod-meta">
                ${p.finish ? `<span class="prod-badge">${p.finish}</span>` : ''}
            </div>
        </div>
    </td>
    <td>
        <div class="prod-measure">Area: ${p.area}</div>
        ${p.dimensions ? `<span class="prod-dim">${p.dimensions}</span>` : ''}
    </td>
    <td class="prod-price-box">
        <div class="prod-final-price">₹${p.offer_price.toFixed(2)}</div>
        <div class="prod-rate-info">
             ${p.actual_price > p.offer_price ? `<span class="prod-old-price">₹${p.actual_price.toFixed(2)}</span>` : ''}
             <div>Rate: ₹${p.rate.toFixed(2)} ${p.discount > 0 ? `(-${p.discount}%)` : ''}</div>
        </div>
    </td>
    <td class="text-center">
        <button class="action-btn btn-edit edit-row me-1" title="Edit Product">
            <i class="bi bi-pencil-fill" style="font-size: 0.8rem;"></i>
        </button>
        <button class="action-btn btn-delete delete-row" title="Delete Product">
            <i class="bi bi-trash-fill" style="font-size: 0.8rem;"></i>
        </button>
    </td>`;

  // Update data attribute for future saves
  row.setAttribute("data-product-data", JSON.stringify(p));
  row.setAttribute("data-estimate-id", p.id || "");

  // Re-attach listeners
  const delBtn = row.querySelector(".delete-row");
  if (delBtn) {
    delBtn.addEventListener("click", (e) => {
      e.preventDefault();
      if (confirm(`Are you sure you want to delete "${p.name}"?`)) {
        row.remove();
        if (typeof triggerAutoSave === 'function') triggerAutoSave();
      }
    });
  }

  const editBtn = row.querySelector(".edit-row");
  if (editBtn) {
    editBtn.addEventListener("click", (e) => {
      e.preventDefault();
      openEditModal(row);
    });
  }
}

// Add floors function needed for addAllSections
function addFloors(no) {
  const container = document.getElementById("floorsContainerRooms");
  const roomNav = document.getElementById("roomNav");

  return new Promise((resolve) => {
    if (!container) return resolve();
    container.innerHTML = "";
    if (roomNav) roomNav.innerHTML = "";

    // Create Floors Container
    const stack = document.createElement("div");
    stack.className = "floor-stack";
    stack.id = "floorStack";
    container.appendChild(stack);

    const names = window.FLOOR_NAMES || [];
    buildFloors(no, names, stack, roomNav);
    resolve();
  });
}

function buildFloors(no, names, stack, roomNav) {
  const hideFloorLabels = no === 1;

  for (let i = 1; i <= no; i++) {
    const floorName = names[i - 1] || `Floor ${i}`;

    // 1. Create Floor Card
    const item = document.createElement("div");
    item.className = "card mb-4 floor-container bg-white border-0 shadow-sm rounded-3 overflow-hidden";
    item.setAttribute("data-floor-id", i);

    item.innerHTML = `
            ${hideFloorLabels ? '' : `<div class="card-header bg-dark text-white py-3 px-4 border-0">
                <h5 class="m-0 fw-bold text-uppercase letter-spacing-1 floor-title" style="font-size: 0.9rem;">
                    <i class="bi bi-layers-fill me-2"></i> ${floorName}
                </h5>
            </div>`}
            <div class="card-body p-4 bg-light bg-opacity-10">
                <!-- Rooms Container -->
                <div class="rooms"></div>
                <div class="text-center mt-3">
                     <button class="btn btn-sm btn-outline-dark add-room-inline rounded-pill px-3 fw-bold" data-floor="${i}">
                        <i class="bi bi-plus-circle me-1"></i> Add Room${hideFloorLabels ? '' : ` to ${floorName}`}
                     </button>
                </div>
            </div>
        `;
    stack.appendChild(item);

    // 2. Create Sidebar Entry (Navigation Links)
    if (roomNav) {
      const header = document.createElement("div");
      header.className = "room-nav-header d-flex justify-content-between align-items-center";
      const label = hideFloorLabels ? "Rooms" : floorName;
      header.innerHTML = `<span>${label}</span> <button class="btn btn-sm btn-link text-decoration-none p-0 add-room-sidebar" data-floor="${i}" title="Add Room"><i class="bi bi-plus-circle"></i></button>`;
      roomNav.appendChild(header);

      // Container for room links for this floor
      const linksContainer = document.createElement("div");
      linksContainer.id = `room-links-floor-${i}`;
      roomNav.appendChild(linksContainer);
    }
  }

  // Add inline add-room listener
  stack.addEventListener('click', (e) => {
    const addBtn = e.target.closest('.add-room-inline');
    if (addBtn) {
      const floorId = addBtn.dataset.floor;
      performAddRoom(floorId);
    }
  });
}

function addSection(no, container, label, type) {
  return new Promise((resolve) => {
    if (!container) return resolve();
    container.innerHTML = "";
    const names = window.FLOOR_NAMES || [];
    for (let i = 1; i <= no; i++) {
      const div = document.createElement("div");
      div.className = "card mb-3 floor-container";
      div.setAttribute("data-floor-id", i);
      const name = names[i - 1] || `Floor ${i}`;
      div.innerHTML = `<div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-2 px-3">${no > 1
        ? `<h6 class="m-0 fw-bold text-uppercase floor-title" data-floor="${i}" style="font-size: 0.8rem;">${name}</h6>`
        : ""
        }<button type="button" class="btn btn-sm btn-outline-light add-product rounded-pill px-3" data-type="${type}"><i class="bi bi-plus-circle me-1"></i> Add ${label}</button></div><div class="card-body p-0"><table class="table-modern"><thead class="table"><tr>${addTableHeaders()}</tr></thead><tbody class="products"></tbody></table></div>`;
      container.appendChild(div);

      // Initialize sortable if jQuery is available
      if (typeof $ !== 'undefined' && $.fn && $.fn.sortable) {
        $(div)
          .find("tbody.products")
          .sortable({
            axis: "y",
            cursor: "move",
            placeholder: "sortable-placeholder",
            helper: (e, ui) => {
              ui.children().each(function () {
                $(this).width($(this).width());
              });
              return ui;
            },
            stop: function () {
              if (typeof triggerAutoSave === 'function') triggerAutoSave();
            }
          });
      }
    }
    resolve();
  });
}

async function loadExistingEstimateData(id) {
  try {
    // Use estimate_id and add cache-busting timestamp to ensure fresh data
    const res = await fetch(
      `${BASE_URL}/estimates/items/all?estimate_id=${id}&_t=${Date.now()}`,
    );
    const data = await res.json();
    if (data && data.length > 0) populateExistingProducts(data);
  } catch (err) {
    console.error("Error loading products:", err);
  }
}

/**
 * Synchronize current DOM rows with data from server 
 * to ensure all rows have their correct database IDs.
 */
function syncRowIds(serverItems) {
  document.querySelectorAll(".products tr").forEach((row) => {
    let rawData = row.dataset.productData || row.getAttribute('data-product-data');
    if (!rawData) return;

    try {
      const rowData = typeof rawData === 'string' ? JSON.parse(rawData) : rawData;
      if (rowData.id) return; // Already has ID

      // Find matching item in server response
      const roomCard = row.closest(".room-card");
      const roomName = roomCard ? roomCard.querySelector(".room-name")?.value.trim() : (row.closest('[id*="Hardware"]') ? 'Hardware' : 'Services');
      const floorContainer = row.closest(".floor-container");
      const floorIdx = floorContainer?.getAttribute('data-floor-id') || '1';

      const match = serverItems.find(s =>
        (s.product_name === rowData.name || s.product_name === rowData.product_name) &&
        s.room_name === roomName &&
        s.floor_id == floorIdx &&
        Math.abs(parseFloat(s.rate) - parseFloat(rowData.rate)) < 0.01 &&
        Math.abs(parseFloat(s.area) - parseFloat(rowData.area)) < 0.01
      );

      if (match && match.id) {
        console.log('[Sync] ID found for row:', match.id);
        rowData.id = match.id;
        row.dataset.productData = JSON.stringify(rowData);
        row.setAttribute('data-estimate-id', match.id);
      }
    } catch (e) {
      console.error("Sync error:", e);
    }
  });
}
