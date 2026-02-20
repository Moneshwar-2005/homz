/**
 * UI and Navigation for Estimate Form
 */
function showSteps(index) {
  const steps = document.querySelectorAll(".form-step");
  const stepItems = document.querySelectorAll(".progressbar li");

  steps.forEach((step, i) => step.classList.toggle("d-none", i !== index));
  stepItems.forEach((li, i) => {
    li.classList.remove("active", "completed");
    if (i < index) li.classList.add("completed");
    if (i === index) li.classList.add("active");
  });

  window.currentStep = index;
  if (index === 3) previewSummary();
}

function openEditModal(row) {
  const productData = JSON.parse(row.dataset.productData || "{}");
  if (!productData || !productData.name) {
    alert("Error: Product data not found.");
    return;
  }

  window.currentProductsTable = row.closest("tbody");
  window.currentCategoryRaw = productData.category || "room";

  const setVal = (id, val) => {
    const el = document.getElementById(id);
    if (el) el.value = val;
  };

  setVal("productId", productData.id || "");
  setVal("productName", productData.name || "");
  setVal("productDescription", productData.description || "");
  setVal("productFinish", productData.finish || "");
  setVal("productRate", productData.rate || 0);
  setVal("productDiscount", productData.discount || 0);
  setVal("productDiscountedRate", productData.discounted_rate || 0);
  setVal("productArea", productData.area || 0);
  setVal("productFormula", productData.dimensions || "");
  setVal("productNotes", productData.note || "");

  const modal = document.getElementById("addProductModal");
  modal.dataset.editMode = "true";
  window.editingRow = row;

  const modalTitle = modal.querySelector(".modal-title");
  if (modalTitle) modalTitle.textContent = "Edit Product";
  const saveBtn = document.getElementById("saveProduct");
  if (saveBtn) saveBtn.textContent = "Update Product";

  const bootstrapModal = new bootstrap.Modal(modal);
  bootstrapModal.show();
}

function previewSummary() {
  const previewContainer = document.getElementById("previewContainer");
  if (!previewContainer) return;
  previewContainer.innerHTML = "";
  let grandTotal = 0;

  const sections = [
    {
      id: "rooms",
      title: "Rooms",
      container: document.getElementById("floorsContainerRooms"),
    },
    {
      id: "hardware",
      title: "Hardware",
      container: document.getElementById("floorsContainerHardware"),
    },
    {
      id: "services",
      title: "Services",
      container: document.getElementById("floorsContainerServices"),
    },
  ];

  const stack = document.createElement("div");
  stack.className = "preview-stack";
  stack.id = "previewStack";

  sections.forEach((section) => {
    const sectionWrapper = document.createElement("div");
    sectionWrapper.className = "card mb-4 border-0 shadow-sm rounded-3";
    sectionWrapper.innerHTML = `
            <div class="card-header bg-dark text-white fw-bold py-3 px-4 text-uppercase letter-spacing-1" style="font-size: 0.85rem;">
                <i class="bi bi-collection me-2"></i> ${section.title}
            </div>
            <div class="card-body p-4 bg-light bg-opacity-10"></div>
        `;
    const body = sectionWrapper.querySelector(".card-body");
    const cards = section.container.querySelectorAll(":scope > .card");

    cards.forEach((card) => {
      const title =
        card.querySelector(".floor-title")?.textContent.trim() || "Floor";
      const wrapper = document.createElement("div");
      wrapper.className = "card mb-3 shadow-sm";
      if (cards.length > 1) {
        const header = document.createElement("div");
        header.className = "card-header fw-bold";
        header.textContent = title;
        wrapper.appendChild(header);
      }
      const floorBody = document.createElement("div");
      floorBody.className = "card-body";

      if (section.title === "Rooms") {
        card
          .querySelector(".rooms")
          .querySelectorAll(":scope > .mb-3")
          .forEach((room) => {
            const roomName = room.querySelector(".room-name")?.value || "";
            if (roomName) {
              const h = document.createElement("h6");
              h.className = "ps-3 pt-2";
              h.style.backgroundColor = "#cad3db";
              h.style.padding = "11px";
              h.textContent = roomName;
              floorBody.appendChild(h);
            }
            const table = room.querySelector("table");
            if (table) {
              const clone = table.cloneNode(true);
              clone
                .querySelectorAll("th:last-child, td:last-child")
                .forEach((el) => el.remove());
              clone.querySelectorAll("tbody tr").forEach((r) => {
                const offerCell = r.querySelector("td:nth-last-child(2)");
                if (offerCell) {
                  const val = parseFloat(offerCell.textContent || 0);
                  if (!isNaN(val)) grandTotal += val;
                }
              });
              floorBody.appendChild(clone);
            }
          });
      } else {
        const table = card.querySelector("table");
        if (table) {
          const clone = table.cloneNode(true);
          clone
            .querySelectorAll("th:last-child, td:last-child")
            .forEach((el) => el.remove());
          clone.querySelectorAll("tbody tr").forEach((r) => {
            const offerCell = r.querySelector("td:nth-last-child(2)");
            if (offerCell) {
              const val = parseFloat(offerCell.textContent || 0);
              if (!isNaN(val)) grandTotal += val;
            }
          });
          floorBody.appendChild(clone);
        }
      }
      wrapper.appendChild(floorBody);
      body.appendChild(wrapper);
    });
    stack.appendChild(sectionWrapper);
  });

  previewContainer.appendChild(stack);
  const t = document.createElement("div");
  t.className = "alert bg-secondary text-end text-white mt-3 fw-bold";
  t.textContent = `Grand Total: ${grandTotal.toLocaleString("en-IN", {
    minimumFractionDigits: 2,
  })}`;
  previewContainer.appendChild(t);
}

function generateRoomSummary() {
  const container = document.getElementById('roomSummaryContainer');
  const headerTotal = document.getElementById('summaryTotalHeader');
  if (!container) return;

  container.innerHTML = '';
  let grandTotal = 0;

  // 1. Get all room cards
  const rooms = document.querySelectorAll('.room-card');
  const summaryData = {
    rooms: [],
    hardware: [],
    services: []
  };

  rooms.forEach(room => {
    const floorContainer = room.closest('.floor-container');
    const floorName = floorContainer?.querySelector('h5.floor-title, h6.floor-title')?.textContent.trim() || 'General';
    const roomName = room.querySelector('.room-name')?.value || 'Unnamed Room';
    const products = [];
    let roomTotal = 0;

    room.querySelectorAll('tbody.products tr').forEach(row => {
      const productDataStr = row.getAttribute('data-product-data') || row.dataset.productData;
      if (productDataStr) {
        try {
          const data = JSON.parse(productDataStr);
          products.push(data);
          roomTotal += parseFloat(data.offer_price || 0);
        } catch (e) {
          console.error("Error parsing product data in room summary:", e);
        }
      }
    });

    if (products.length > 0) {
      summaryData.rooms.push({
        floor: floorName,
        name: roomName,
        products: products,
        total: roomTotal
      });
      grandTotal += roomTotal;
    }
  });

  // 2. Get Hardware
  document.querySelectorAll('#floorsContainerHardware .card-body tbody.products tr').forEach(row => {
    if (row.dataset.productData) {
      const data = JSON.parse(row.dataset.productData);
      summaryData.hardware.push(data);
      grandTotal += parseFloat(data.offer_price || 0);
    }
  });

  // 3. Get Services
  document.querySelectorAll('#floorsContainerServices .card-body tbody.products tr').forEach(row => {
    if (row.dataset.productData) {
      const data = JSON.parse(row.dataset.productData);
      summaryData.services.push(data);
      grandTotal += parseFloat(data.offer_price || 0);
    }
  });

  // 4. Render
  if (summaryData.rooms.length === 0 && summaryData.hardware.length === 0 && summaryData.services.length === 0) {
    container.innerHTML = `
            <div class="text-center py-5 text-muted">
                <i class="bi bi-inbox display-4 opacity-25"></i>
                <p class="mt-2">No items added yet. Switch to the 'Detailed View' to add rooms and products.</p>
            </div>
        `;
    if (headerTotal) headerTotal.textContent = 'Total: ₹0';
    return;
  }

  // Header Total Update
  if (headerTotal) headerTotal.textContent = `Total: ₹${grandTotal.toLocaleString('en-IN', { minimumFractionDigits: 2 })}`;

  let html = '';

  // Render Rooms grouped by Floor
  const floors = [...new Set(summaryData.rooms.map(r => r.floor))];
  const hideFloorHeaders = floors.length === 1;

  floors.forEach(floor => {
    if (!hideFloorHeaders) {
      html += `<div class="mb-4"><h5 class="fw-bold text-secondary mb-3 border-start border-4 border-secondary ps-2">${floor}</h5>`;
    }

    summaryData.rooms.filter(r => r.floor === floor).forEach(room => {
      html += `
                <div class="card mb-3 border-0 shadow-sm rounded-3 overflow-hidden">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 fw-bold text-dark">${room.name}</h6>
                        <span class="badge bg-light text-dark border border-dark">Room Total: ₹${room.total.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</span>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover room-summary-table mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Product</th>
                                    <th>Specs</th>
                                    <th class="text-end pe-4">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${room.products.map(p => `
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold">${p.name}</div>
                                            <small class="text-muted">${p.description || ''}</small>
                                        </td>
                                        <td>
                                            <small>${p.dimensions ? `<span class="badge bg-light text-dark border me-1">${p.dimensions}</span>` : ''} ${p.finish || ''}</small>
                                        </td>
                                        <td class="text-end pe-4 fw-bold">₹${p.offer_price.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>
            `;
    });

    if (!hideFloorHeaders) {
      html += `</div>`;
    }
  });

  // Render Hardware
  if (summaryData.hardware.length > 0) {
    let hTotal = summaryData.hardware.reduce((a, b) => a + parseFloat(b.offer_price || 0), 0);
    html += `
            <div class="mb-4">
                <h5 class="fw-bold text-secondary mb-3 border-start border-4 border-info ps-2">Hardware & Fixing</h5>
                <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                             <thead class="table-light"><tr><th class="ps-4">Item</th><th class="text-end pe-4">Total</th></tr></thead>
                             <tbody>
                                ${summaryData.hardware.map(p => `<tr><td class="ps-4">${p.name}</td><td class="text-end pe-4">₹${parseFloat(p.offer_price).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</td></tr>`).join('')}
                                <tr class="table-info fw-bold"><td class="ps-4">Sub-total</td><td class="text-end pe-4">₹${hTotal.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</td></tr>
                             </tbody>
                        </table>
                    </div>
                </div>
            </div>
        `;
  }

  // Render Services
  if (summaryData.services.length > 0) {
    let sTotal = summaryData.services.reduce((a, b) => a + parseFloat(b.offer_price || 0), 0);
    html += `
            <div class="mb-4">
                <h5 class="fw-bold text-secondary mb-3 border-start border-4 border-warning ps-2">Other Services</h5>
                <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                             <thead class="table-light"><tr><th class="ps-4">Service</th><th class="text-end pe-4">Total</th></tr></thead>
                             <tbody>
                                ${summaryData.services.map(p => `<tr><td class="ps-4">${p.name}</td><td class="text-end pe-4">₹${parseFloat(p.offer_price).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</td></tr>`).join('')}
                                <tr class="table-warning fw-bold"><td class="ps-4">Sub-total</td><td class="text-end pe-4">₹${sTotal.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</td></tr>
                             </tbody>
                        </table>
                    </div>
                </div>
            </div>
        `;
  }

  container.innerHTML = html;
}


window.goToRoom = function (roomName, floorId) {
  const roomsLink = document.querySelector('[data-target="step1_rooms"]');
  if (roomsLink) roomsLink.click();

  setTimeout(() => {
    const sectionDiv = document.getElementById('step1_rooms');
    if (!sectionDiv) return;

    const floorContainer = sectionDiv.querySelector(`.floor-container[data-floor-id="${floorId}"]`);

    if (floorContainer) {
      const roomInputs = floorContainer.querySelectorAll('.room-name');
      for (let input of roomInputs) {
        if (input.value === roomName) {
          const roomCard = input.closest('.room-card');
          if (roomCard) {
            roomCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
            const accordionBtn = roomCard.querySelector('.accordion-button');
            if (accordionBtn && accordionBtn.classList.contains('collapsed')) {
              accordionBtn.click();
            }
            roomCard.classList.add('active');
            setTimeout(() => roomCard.classList.remove('active'), 2000);
          }
          return;
        }
      }
    }
  }, 100);
};

window.goToSection = function (sectionId, floorId) {
  const link = document.querySelector(`[data-target="${sectionId}"]`);
  if (link) link.click();

  setTimeout(() => {
    const sectionDiv = document.getElementById(sectionId);
    if (!sectionDiv) return;

    const floorContainer = sectionDiv.querySelector(`.floor-container[data-floor-id="${floorId}"]`);
    if (floorContainer) {
      floorContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
      // Highlight effect
      floorContainer.style.transition = 'box-shadow 0.5s';
      floorContainer.style.boxShadow = '0 0 0 4px rgba(13, 110, 253, 0.25)';
      setTimeout(() => { floorContainer.style.boxShadow = ''; }, 2000);
    }
  }, 100);
};

function generateEstimateSummary() {
  const summaryContainer = document.getElementById('estimateSummaryContainer');
  const costContainer = document.getElementById('estimatesCostContainer');

  if (!summaryContainer && !costContainer) return;

  if (summaryContainer) summaryContainer.innerHTML = '';
  if (costContainer) costContainer.innerHTML = '';

  let totals = {
    actual: 0,
    offer: 0,
    hardware_actual: 0,
    hardware_offer: 0,
    services_actual: 0,
    services_offer: 0,
  };
  let floorData = {}; // { floorId: { floorName, rooms: [], hardware: 0, services: 0 } }

  // Calculate Rooms Breakdown & Totals
  document.querySelectorAll('.room-card').forEach(room => {
    const floorContainer = room.closest('.floor-container');
    const floorId = floorContainer?.getAttribute('data-floor-id') || '1';
    const floorName = floorContainer?.querySelector('h5.floor-title, h6.floor-title')?.textContent.trim() || 'Floor 1';
    const roomName = room.querySelector('.room-name')?.value || 'Unnamed Room';
    let roomActual = 0;
    let roomOffer = 0;
    let itemCount = 0;

    room.querySelectorAll('tbody.products tr').forEach(row => {
      const productDataStr = row.getAttribute('data-product-data') || row.dataset.productData;
      if (productDataStr) {
        try {
          const data = JSON.parse(productDataStr);
          const isRemoved = (data.scope === 'removed');
          const isClientScope = (data.scope === 'client');
          const isComp = (data.category === 'complimentary');

          if (!isRemoved) {
            itemCount++;
            if (!isClientScope && !isComp) {
              roomActual += parseFloat(data.actual_price || data.rate * data.area || 0);
              roomOffer += parseFloat(data.offer_price || data.discounted_rate * data.area || 0);
            }
          }
        } catch (e) {
          console.error("Error parsing product data in summary:", e);
        }
      }
    });

    // Initialize floor if not exists
    if (!floorData[floorId]) {
      floorData[floorId] = { floorName, rooms: [], hardwareActual: 0, hardwareOffer: 0, servicesActual: 0, servicesOffer: 0 };
    }

    floorData[floorId].rooms.push({ name: roomName, actual: roomActual, offer: roomOffer, count: itemCount });
    totals.actual += roomActual;
    totals.offer += roomOffer;
  });

  // Hardware - group by floor
  document.querySelectorAll('#floorsContainerHardware .floor-container').forEach(floorContainer => {
    const floorId = floorContainer.getAttribute('data-floor-id') || '1';
    const floorName = floorContainer.querySelector('.floor-title')?.textContent.trim() || 'Floor 1';
    let hardwareActual = 0;
    let hardwareOffer = 0;

    floorContainer.querySelectorAll('tbody.products tr').forEach(row => {
      const productDataStr = row.getAttribute('data-product-data') || row.dataset.productData;
      if (productDataStr) {
        try {
          const data = JSON.parse(productDataStr);
          if (data.scope !== 'removed' && data.scope !== 'client' && data.category !== 'complimentary') {
            hardwareActual += parseFloat(data.actual_price || data.rate * data.area || 0);
            hardwareOffer += parseFloat(data.offer_price || data.discounted_rate * data.area || 0);
          }
        } catch (e) { }
      }
    });

    if (!floorData[floorId]) {
      floorData[floorId] = { floorName, rooms: [], hardwareActual: 0, hardwareOffer: 0, servicesActual: 0, servicesOffer: 0 };
    }
    floorData[floorId].hardwareActual = hardwareActual;
    floorData[floorId].hardwareOffer = hardwareOffer;
    totals.hardware_actual += hardwareActual;
    totals.hardware_offer += hardwareOffer;
  });

  // Services - group by floor
  document.querySelectorAll('#floorsContainerServices .floor-container').forEach(floorContainer => {
    const floorId = floorContainer.getAttribute('data-floor-id') || '1';
    const floorName = floorContainer.querySelector('.floor-title')?.textContent.trim() || 'Floor 1';
    let servicesActual = 0;
    let servicesOffer = 0;

    floorContainer.querySelectorAll('tbody.products tr').forEach(row => {
      const productDataStr = row.getAttribute('data-product-data') || row.dataset.productData;
      if (productDataStr) {
        try {
          const data = JSON.parse(productDataStr);
          if (data.scope !== 'removed' && data.scope !== 'client' && data.category !== 'complimentary') {
            servicesActual += parseFloat(data.actual_price || data.rate * data.area || 0);
            servicesOffer += parseFloat(data.offer_price || data.discounted_rate * data.area || 0);
          }
        } catch (e) { }
      }
    });

    if (!floorData[floorId]) {
      floorData[floorId] = { floorName, rooms: [], hardwareActual: 0, hardwareOffer: 0, servicesActual: 0, servicesOffer: 0 };
    }
    floorData[floorId].servicesActual = servicesActual;
    floorData[floorId].servicesOffer = servicesOffer;
    totals.services_actual += servicesActual;
    totals.services_offer += servicesOffer;
  });

  const totalActual = totals.actual + totals.hardware_actual + totals.services_actual;
  const totalOffer = totals.offer + totals.hardware_offer + totals.services_offer;

  if (totalActual === 0 && Object.keys(floorData).length === 0) {
    if (summaryContainer) summaryContainer.innerHTML = `<div class="text-center py-5 text-muted">Add some products to see the financial summary.</div>`;
    if (costContainer) costContainer.innerHTML = `<div class="text-center py-5 text-muted">Add some products to see the financial summary.</div>`;
    return;
  }

  // Get current values for settings
  const est = window.ESTIMATE_DATA || {};
  const formatDateForInput = (dateTime) => dateTime ? dateTime.split(' ')[0] : '';
  const curProposalDate = formatDateForInput(est.created_at || document.getElementById('created_at')?.value);
  const curNoOfFloors = parseInt(est.no_of_floors || document.getElementById('no_of_floors')?.value) || 1;
  const curExpiryDate = formatDateForInput(est.expiry_date || document.getElementById('expiry_date')?.value);

  // Configuration from DOM (Prefer current UI state over initial data)
  let addDiscPct = parseFloat(document.getElementById('additional_discount')?.value || est.additional_discount || 0);
  let specDiscPct = parseFloat(document.getElementById('special_discount')?.value || est.special_discount || 0);
  let branchDiscPct = parseFloat(document.getElementById('branch_additional_discount')?.value || est.branch_additional_discount || 0);
  let rmDiscPct = parseFloat(document.getElementById('rm_additional_discount')?.value || est.rm_additional_discount || 0);
  let festiveDiscPct = parseFloat(document.getElementById('festive_discount')?.value || est.festive_discount || 0);
  const gstPct = parseFloat(document.getElementById('gst_percentage')?.value || est.gst_percentage || 18);

  // Business Rule Compliance (Frontend Sync with Backend)
  const markValue = 600000;
  if (totalOffer < markValue) {
    addDiscPct = 0; specDiscPct = 0; branchDiscPct = 0; rmDiscPct = 0; festiveDiscPct = 0;
  } else {
    // Default min 5% if above mark
    if (addDiscPct < 5) addDiscPct = 5;

    // Secondary Check: Do these combined discounts push us below the mark?
    const p1_temp = addDiscPct + branchDiscPct + rmDiscPct;
    const afterP1_temp = totalOffer - (totalOffer * (p1_temp / 100));
    const afterSpec_temp = afterP1_temp - (afterP1_temp * (specDiscPct / 100));
    const preGst_temp = afterSpec_temp - (afterSpec_temp * (festiveDiscPct / 100));

    if (preGst_temp < markValue) {
      addDiscPct = 0; specDiscPct = 0; branchDiscPct = 0; rmDiscPct = 0; festiveDiscPct = 0;
    }
  }

  // Calculation Logic (Simplified version for preview)
  const combinedDiscPct = addDiscPct + branchDiscPct + rmDiscPct;
  const mainDiscVal = totalOffer * (combinedDiscPct / 100);
  const afterMainDisc = totalOffer - mainDiscVal;

  const specDiscVal = afterMainDisc * (specDiscPct / 100);
  const afterSpecDisc = afterMainDisc - specDiscVal;

  const festiveDiscVal = afterSpecDisc * (festiveDiscPct / 100);
  // Cashback Deduction (from window.PROJECT_COMPLIMENTARIES_DETAILS)
  let totalCashback = 0;
  if (window.PROJECT_COMPLIMENTARIES_DETAILS) {
    window.PROJECT_COMPLIMENTARIES_DETAILS.forEach(comp => {
      if (comp.apply_cash_discount && comp.cash_discount) {
        totalCashback += parseFloat(comp.cash_discount);
      }
    });
  }

  const finalBeforeGst = Math.max(0, afterSpecDisc - festiveDiscVal - totalCashback);

  const gstVal = (finalBeforeGst * gstPct) / 100;
  const totalProjectCost = finalBeforeGst + gstVal;

  const format = (num) => num.toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 0 });

  // RENDER 1: GENERAL SUMMARY (Itemized + Totals)
  if (summaryContainer) {
    summaryContainer.innerHTML = `
        <style>
            .summary-table-row:hover > td { 
                background-color: #e9ecef !important; 
                transition: background-color 0.2s;
            }
        </style>
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-5">
                    <div class="card-header bg-white py-3 border-bottom-0">
                        <h6 class="m-0 fw-bold text-uppercase letter-spacing-1">Summary Breakdown</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="ps-4 py-3">ROOM</th>
                                        <th class="text-end py-3">PRICE (Rs)</th>
                                        <th class="text-center py-3">DISCOUNT</th>
                                        <th class="text-end pe-4 py-3">FINAL PRICE (Rs)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${Object.keys(floorData).sort((a, b) => a - b).map(floorId => {
      const floor = floorData[floorId];
      let html = `
                                            <tr style="background-color: #f1f3f5;">
                                                <td colspan="4" class="ps-4 py-2 fw-bold text-uppercase text-dark small letter-spacing-1" style="border-left: 4px solid #495057 !important;">
                                                    <i class="bi bi-layers-fill me-2 text-muted"></i> ${floor.floorName}
                                                </td>
                                            </tr>
                                        `;

      // Rooms
      floor.rooms.forEach(room => {
        const disc = room.actual > 0 ? Math.round(((room.actual - room.offer) / room.actual) * 100) : 0;
        html += `
                                                <tr class="summary-table-row" onclick="window.goToRoom('${room.name.replace(/'/g, "\\'")}', '${floorId}')" style="cursor: pointer;">
                                                    <td class="ps-4 fw-medium text-dark">${room.name}</td>
                                                    <td class="text-end text-muted">₹${format(room.actual)}</td>
                                                    <td class="text-center"><span class="badge bg-light text-success border border-success border-opacity-25">${disc}%</span></td>
                                                    <td class="text-end pe-4 fw-bold text-dark">₹${format(room.offer)}</td>
                                                </tr>
                                            `;
      });

      // Hardware
      if (floor.hardwareActual > 0) {
        html += `
                                                <tr class="summary-table-row" onclick="window.goToSection('step2_hardware', '${floorId}')" style="cursor: pointer;">
                                                    <td class="ps-4 text-secondary">Hardware</td>
                                                    <td class="text-end text-muted">₹${format(floor.hardwareActual)}</td>
                                                    <td class="text-center">-</td>
                                                    <td class="text-end pe-4 fw-bold text-dark">₹${format(floor.hardwareOffer)}</td>
                                                </tr>
                                            `;
      }

      // Services
      if (floor.servicesActual > 0) {
        html += `
                                                <tr class="summary-table-row" onclick="window.goToSection('step3_services', '${floorId}')" style="cursor: pointer;">
                                                    <td class="ps-4 text-secondary">Services</td>
                                                    <td class="text-end text-muted">₹${format(floor.servicesActual)}</td>
                                                    <td class="text-center">-</td>
                                                    <td class="text-end pe-4 fw-bold text-dark">₹${format(floor.servicesOffer)}</td>
                                                </tr>
                                            `;
      }
      return html;
    }).join('')}

                                    <tr class="table-light border-top border-dark border-opacity-10">
                                        <td class="ps-4 fw-bold">Total Cost</td>
                                        <td class="text-end fw-bold">₹${format(totalActual)}</td>
                                        <td class="text-center">-</td>
                                        <td class="text-end pe-4 fw-bold text-dark">₹${format(totalOffer)}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-12">
                 <div class="card border-0 shadow-lg rounded-4 overflow-hidden" style="background: #fdfdfd; border: 1px solid #eee !important;">
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-md-6 border-end">
                                <h6 class="text-uppercase text-muted small fw-bold mb-3">Cost Breakdown</h6>
                                
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Total Gross Amt (Items Only)</span>
                                    <span class="fw-bold">₹${format(totalOffer)}</span>
                                </div>

                                ${combinedDiscPct > 0 ? `
                                <div class="d-flex justify-content-between mb-1 small text-danger">
                                    <span>Additional Discount (${combinedDiscPct.toFixed(1)}%)</span>
                                    <span>-₹${format(mainDiscVal)}</span>
                                </div>` : ''}

                                ${specDiscPct > 0 ? `
                                <div class="d-flex justify-content-between mb-1 small text-danger">
                                    <span>Special Discount (${specDiscPct.toFixed(1)}%)</span>
                                    <span>-₹${format(specDiscVal)}</span>
                                </div>` : ''}

                                ${festiveDiscPct > 0 ? `
                                <div class="d-flex justify-content-between mb-1 small text-danger">
                                    <span>Festive Discount (${festiveDiscPct.toFixed(1)}%)</span>
                                    <span>-₹${format(festiveDiscVal)}</span>
                                </div>` : ''}
                            
                                ${totalCashback > 0 ? `
                                <div class="d-flex justify-content-between mb-1 small text-danger">
                                    <span>Cashback Applied</span>
                                    <span>-₹${format(totalCashback)}</span>
                                </div>` : ''}

                                <div class="d-flex justify-content-between mb-2 mt-2 pt-2 border-top">
                                    <span class="fw-bold">Final Cost (Before Tax)</span>
                                    <span class="fw-bold">₹${format(finalBeforeGst)}</span>
                                </div>
                                <div class="d-flex justify-content-between mb-3 pb-3 border-bottom">
                                    <span class="text-muted">GST @ ${gstPct}%</span>
                                    <span class="text-dark">₹${format(gstVal)}</span>
                                </div>
                            </div>
                            <div class="col-md-6 d-flex flex-column justify-content-center ps-md-5">
                                <div class="mb-4">
                                     <div class="d-flex justify-content-between align-items-end mb-2">
                                        <div class="text-start">
                                            <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-2 mb-2 border border-success border-opacity-25">
                                                <i class="bi bi-shield-check me-1"></i> ${est.status === 'registered' ? 'Registered' : 'Draft Mode'}
                                            </span>
                                            <div class="text-muted small"><i class="bi bi-cloud-check-fill me-1"></i> <span id="syncStatusText">System Synced</span></div>
                                        </div>
                                        <div class="text-end">
                                            <small class="text-muted d-block mb-1">Total Project Cost</small>
                                            <h2 class="m-0 fw-bold text-dark h3">₹${format(totalProjectCost)}</h2>
                                        </div>
                                     </div>
                                </div>
                                <div class="d-grid gap-2">
                                     <button class="btn btn-primary py-3 fw-bold rounded-4 shadow-sm border-0 transition-all hover-lift" 
                                        onclick="handleFinalSubmit(false)" style="background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);">
                                        <i class="bi bi-send-check-fill me-2"></i> Verify & Publish Quote
                                     </button>
                                     <div class="text-center mt-2">
                                        <small class="text-muted" style="font-size: 0.7rem;">Clicking will freeze this version and notify relevant stakeholders.</small>
                                     </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        `;
  }

  if (costContainer) {
    // Logic for Complimentaries (Automatic Calculation)
    // Logic for Complimentaries (Actual Selections + Threshold Fallback)
    let selectedComps = window.PROJECT_COMPLIMENTARIES_DETAILS || [];
    let complimentaryText = "Not eligible for specific offers.";

    if (selectedComps.length > 0) {
      complimentaryText = selectedComps.map(c => {
        let status = c.apply_cash_discount ? `<span class="badge bg-success-subtle text-success border border-success border-opacity-25 ms-2">Converted to Cashback</span>` : '';
        return `<div class="${c.apply_cash_discount ? 'text-muted' : 'text-dark fw-bold'} mb-1">- ${c.name}${status}</div>`;
      }).join('');
    } else {
      // Fallback: Based on Net Before Tax (finalBeforeGst)
      if (finalBeforeGst >= 2000000) {
        complimentaryText = "Queen & King Size Cots with Hydraulic Lift-Up <br>OR ₹40,000 Cashback";
      } else if (finalBeforeGst >= 1000000) {
        complimentaryText = "Queen Size Cot with Hydraulic Lift-Up <br>OR ₹20,000 Cashback";
      } else if (finalBeforeGst >= 600000) {
        complimentaryText = "2 ft Chimney (Crompton / Hettich) <br>OR ₹10,000 Cashback";
      }
    }

    costContainer.innerHTML = `
        <div class="row g-4 animate__animated animate__fadeIn">
            <!-- Left Column: Project Setup -->
            <div class="col-md-5">
                <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden">
                    <div class="card-body p-4">
                        <!-- Dates -->
                        <div class="row g-3 mb-4">
                            <div class="col-6">
                                <label class="fw-bold small mb-1">Proposal Date</label>
                                <input type="date" class="form-control" id="summary_created_at" value="${curProposalDate}">
                            </div>
                            <div class="col-6">
                                <label class="fw-bold small mb-1">Expiry Date</label>
                                <input type="date" class="form-control" id="summary_expiry_date" value="${curExpiryDate}">
                            </div>
                        </div>

                        <!-- Floors -->
                        <div class="mb-4">
                            <label class="fw-bold small mb-1 d-block">No of Floors</label>
                            <input type="number" class="form-control" id="summary_no_of_floors_input" 
                                value="${curNoOfFloors}" min="1" max="20" 
                                onchange="document.getElementById('summary_no_of_floors').value = this.value; document.getElementById('summary_no_of_floors').dispatchEvent(new Event('change'));">
                            <input type="hidden" id="summary_no_of_floors" value="${curNoOfFloors}">
                        </div>

                        <!-- Floor Names Mapping -->
                        <div>
                            <label class="fw-bold small mb-2 d-block">Floor Names</label>
                            <div id="floorNameInputs" class="row g-2">
                                <!-- Floor names will be injected here -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Simple Discount Selection (Pill Layout) -->
            <div class="col-md-7">
                <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="mb-4 d-flex align-items-center">
                            <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-2 me-3">
                                <i class="bi bi-ui-checks-grid fs-5"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold m-0 text-dark">One-Tap Discounts</h5>
                                <p class="text-muted small mb-0">Select a value to apply instantly</p>
                            </div>
                        </div>

                        <!-- Pill Selection Stack -->
                        <div class="discount-pill-selection flex-grow-1">
                            ${[
        { id: 'additional_discount', label: 'Additional Discount', max: 10, key: 'additional_discount' },
        { id: 'special_discount', label: 'Special Discount', max: 5, key: 'special_discount' },
        { id: 'branch_additional_discount', label: 'Branch Head Discount', max: 2, key: 'branch_additional_discount' },
        { id: 'rm_additional_discount', label: 'RM Discount', max: 3, key: 'rm_additional_discount' }
      ].map(d => {
        const currentVal = Math.round(parseFloat(est[d.key] || 0));
        const isBelowMark = finalBeforeGst < 600000;

        // Apply compliance logic for visualization
        let buttons = '';
        for (let i = 0; i <= d.max; i++) {
          let btnClass = i === currentVal ? 'btn-primary shadow-sm' : 'btn-outline-light text-dark border-light';
          let disabled = '';
          let opacity = '1';

          // Force 0 if below mark for ALL tactical discounts
          if (isBelowMark && i > 0) {
            btnClass = 'btn-outline-light text-muted opacity-50';
            disabled = 'disabled';
            opacity = '0.5';
          }

          buttons += `
                                        <button class="btn btn-sm px-2 py-1 fw-bold rounded-3 me-1 mb-1 transition-all ${btnClass}" 
                                            onclick="window.updateDiscount('${d.id}', ${i})" 
                                            ${disabled}
                                            style="min-width: 40px; font-size: 0.8rem; opacity: ${opacity};">
                                            ${i}%
                                        </button>`;
        }

        const complianceHint = (isBelowMark)
          ? `<div class="x-small text-danger mt-1 fw-bold animate-pulse"><i class="bi bi-info-circle me-1"></i> Threshold not met</div>`
          : (d.id === 'additional_discount' && currentVal < 5)
            ? `<div class="x-small text-warning mt-1 fw-bold"><i class="bi bi-shield-check me-1"></i> Default 5% applied</div>`
            : '';

        return `
                                <div class="mb-4">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="text-secondary small fw-bold text-uppercase letter-spacing-1" style="font-size: 0.7rem;">${d.label}</div>
                                        ${complianceHint}
                                    </div>
                                    <div class="d-flex flex-wrap">
                                        ${buttons}
                                    </div>
                                </div>
                                `;
      }).join('')}
                        </div>

                        <!-- Complimentary Interaction Box -->
                        <div class="p-3 rounded-4 bg-light border-0 mt-2 d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center">
                                <div class="bg-white rounded-3 p-2 me-3 shadow-sm text-primary">
                                    <i class="bi bi-gift fs-5"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark small">${complimentaryText}</div>
                                    <div class="x-small text-muted">Eligible for current value</div>
                                </div>
                            </div>
                            <button class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-bold" 
                                onclick="new bootstrap.Modal(document.getElementById('complimentaryModal')).show()">
                                Customize
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <style>
            .letter-spacing-1 { letter-spacing: 0.5px; }
            .transition-all { transition: all 0.2s ease; }
            .btn-outline-light:hover { background-color: #f8f9fa !important; color: #0d6efd !important; border-color: #0d6efd !important; }
            .hover-lift:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.1) !important; }
            .animate-pulse { animation: pulse 2s infinite; }
            @keyframes pulse {
                0% { opacity: 1; }
                50% { opacity: 0.5; }
                100% { opacity: 1; }
            }
        </style>
        `;
  }

  // Helper to update hidden inputs and re-render
  window.updateDiscount = function (fieldId, val) {
    val = parseFloat(val) || 0;

    // Limits Mapping
    const limits = {
      'additional_discount': 10,
      'special_discount': 5,
      'branch_additional_discount': 2,
      'rm_additional_discount': 3
    };

    // 1. Check individual limit
    if (limits[fieldId] && val > limits[fieldId]) {
      alert(`${fieldId.replace(/_/g, ' ')} cannot exceed ${limits[fieldId]}%`);
      val = limits[fieldId];
      const uiInput = document.getElementById('summ_' + fieldId);
      if (uiInput) uiInput.value = val;
    }

    // 2. Combined Limit Check (Additional + Branch + RM <= 10)
    const combinedFields = ['additional_discount', 'branch_additional_discount', 'rm_additional_discount'];
    if (combinedFields.includes(fieldId)) {
      let currentAdd = fieldId === 'additional_discount' ? val : parseFloat(document.getElementById('additional_discount')?.value || 0);
      let currentBranch = fieldId === 'branch_additional_discount' ? val : parseFloat(document.getElementById('branch_additional_discount')?.value || 0);
      let currentRM = fieldId === 'rm_additional_discount' ? val : parseFloat(document.getElementById('rm_additional_discount')?.value || 0);

      if ((currentAdd + currentBranch + currentRM) > 10) {
        alert('The combined total of Additional, Branch, and RM discounts cannot exceed 10%');
        const previousVal = parseFloat(document.getElementById(fieldId)?.value || 0);
        val = previousVal;
        const uiInput = document.getElementById('summ_' + fieldId);
        if (uiInput) uiInput.value = val;
      }
    }

    const input = document.getElementById(fieldId);
    if (input) {
      input.value = val;
      if (typeof triggerAutoSave === 'function') triggerAutoSave();
      setTimeout(generateEstimateSummary, 50);
    }
  };

  // Populate Floor Name Inputs and Attach Listeners
  const floorNamesDiv = document.getElementById('floorNameInputs');
  if (floorNamesDiv) floorNamesDiv.innerHTML = '';
  // Only use floors from the main Rooms container to avoid duplicates
  const floors = document.querySelectorAll('#floorsContainerRooms .floor-container');
  floors.forEach((f, idx) => {
    // Correctly find the floor title in the new card structure (could be h5 or h6 depending on section)
    const titleEl = f.querySelector('h5, h6.floor-title');
    const title = titleEl?.textContent.trim() || `Floor ${idx + 1} `;

    const col = document.createElement('div');
    col.className = 'col-12';

    const input = document.createElement('input');
    input.type = 'text';
    input.className = 'form-control';
    input.value = title;
    input.placeholder = `Floor ${idx + 1} Name`;
    input.dataset.floorIdx = idx;

    input.addEventListener('input', (e) => {
      const newTitle = e.target.value || `Floor ${idx + 1}`;
      if (titleEl) titleEl.innerHTML = `<i class="bi bi-layers-fill me-2"></i> ${newTitle}`;
      f.querySelectorAll('.add-room-inline').forEach(btn => {
        btn.innerHTML = `<i class="bi bi-plus-circle me-1"></i> Add Room to ${newTitle}`;
      });
      if (typeof triggerAutoSave === 'function') triggerAutoSave();
    });

    col.appendChild(input);
    floorNamesDiv.appendChild(col);
  });

  // Attach Settings Listeners
  document.getElementById('summary_created_at').addEventListener('change', (e) => {
    const val = e.target.value;
    const createdAt = document.getElementById('created_at');
    const proposalDate = document.getElementById('proposal_date');
    if (createdAt) createdAt.value = val;
    if (proposalDate) proposalDate.value = val;
    if (typeof triggerAutoSave === 'function') triggerAutoSave();
  });

  document.getElementById('summary_expiry_date').addEventListener('change', (e) => {
    const val = e.target.value;
    const hidden = document.getElementById('expiry_date');
    if (hidden) {
      hidden.value = val;
      if (typeof triggerAutoSave === 'function') triggerAutoSave();
    }
  });

  document.getElementById('summary_no_of_floors').addEventListener('change', (e) => {
    const val = e.target.value;
    const hidden = document.getElementById('no_of_floors');
    if (hidden) {
      hidden.value = val;
      // Notify estimate-form to rebuild floors
      if (window.addAllSections) {
        window.addAllSections().then(() => {
          if (typeof triggerAutoSave === 'function') triggerAutoSave();
        });
      }
    }
  });

}
