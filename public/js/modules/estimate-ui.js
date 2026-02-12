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
          roomActual += parseFloat(data.actual_price || data.rate * data.area || 0);
          roomOffer += parseFloat(data.offer_price || data.discounted_rate * data.area || 0);
          itemCount++;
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
          hardwareActual += parseFloat(data.actual_price || data.rate * data.area || 0);
          hardwareOffer += parseFloat(data.offer_price || data.discounted_rate * data.area || 0);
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
          servicesActual += parseFloat(data.actual_price || data.rate * data.area || 0);
          servicesOffer += parseFloat(data.offer_price || data.discounted_rate * data.area || 0);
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

  // Configuration from DB
  const addDiscPct = parseFloat(est.additional_discount || 0);
  const specDiscPct = parseFloat(est.special_discount || 0);
  const branchDiscPct = parseFloat(est.branch_additional_discount || 0);
  const rmDiscPct = parseFloat(est.rm_additional_discount || 0);
  const festiveDiscPct = parseFloat(est.festive_discount || 0);
  const gstPct = parseFloat(est.gst_percentage || 18);

  // Calculation Logic (Simplified version for preview)
  const combinedDiscPct = addDiscPct + branchDiscPct + rmDiscPct;
  const mainDiscVal = totalOffer * (combinedDiscPct / 100);
  const afterMainDisc = totalOffer - mainDiscVal;

  const specDiscVal = afterMainDisc * (specDiscPct / 100);
  const afterSpecDisc = afterMainDisc - specDiscVal;

  const festiveDiscVal = afterSpecDisc * (festiveDiscPct / 100);
  const finalBeforeGst = afterSpecDisc - festiveDiscVal;

  const gstVal = (finalBeforeGst * gstPct) / 100;
  const totalProjectCost = finalBeforeGst + gstVal;

  const format = (num) => num.toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 0 });

  // RENDER 1: GENERAL SUMMARY (Itemized + Totals)
  if (summaryContainer) {
    summaryContainer.innerHTML = `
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
                                                <tr>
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
                                                <tr>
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
                                                <tr>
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
                                    <span class="text-muted">Total Gross Amt</span>
                                    <span class="fw-bold">₹${format(totalOffer)}</span>
                                </div>
                            
                                <div class="d-flex justify-content-between mb-1 small">
                                    <span class="text-muted">Total Discounts (${(combinedDiscPct + specDiscPct + festiveDiscPct).toFixed(1)}%)</span>
                                    <span class="text-danger">(-₹${format(mainDiscVal + specDiscVal + festiveDiscVal)})</span>
                                </div>

                                <div class="d-flex justify-content-between mb-2 mt-3 pt-3 border-top">
                                    <span class="fw-bold">Net Before Tax</span>
                                    <span class="fw-bold">₹${format(finalBeforeGst)}</span>
                                </div>
                                <div class="d-flex justify-content-between mb-3 pb-3 border-bottom">
                                    <span class="text-muted">GST @ ${gstPct}%</span>
                                    <span class="text-dark">₹${format(gstVal)}</span>
                                </div>
                            </div>
                            <div class="col-md-6 d-flex flex-column justify-content-center ps-md-5">
                                 <div class="text-end mb-4">
                                    <small class="text-muted d-block mb-1">Total Project Cost</small>
                                    <h2 class="m-0 fw-bold text-success display-6">₹${format(totalProjectCost)}</h2>
                                    <small class="text-muted">Incl. Taxes</small>
                                </div>
                                <div class="d-grid gap-2">
                                     <button class="btn btn-dark py-2 fw-bold rounded-3 shadow-sm" onclick="handleFinalSubmit(false)">
                                        <i class="bi bi-cloud-arrow-up-fill me-2"></i> Save & Confirm
                                     </button>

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
    let complimentaryText = "Not eligible for specific offers.";
    let cashDiscountValue = 0;

    // Logic: Based on Net Before Tax (finalBeforeGst)
    if (finalBeforeGst >= 2000000) {
      complimentaryText = "Queen & King Size Cots with Hydraulic Lift-Up and Matt Finish Laminate <span class='fw-bold text-dark'>OR</span> ₹40,000 Cash Discount";
      cashDiscountValue = 40000;
    } else if (finalBeforeGst >= 1000000) {
      complimentaryText = "Queen Size Cot with Hydraulic Lift-Up and Matt Finish Laminate <span class='fw-bold text-dark'>OR</span> ₹20,000 Cash Discount";
      cashDiscountValue = 20000;
    } else if (finalBeforeGst >= 600000) {
      complimentaryText = "2 ft Chimney (Crompton / Hettich) <span class='fw-bold text-dark'>OR</span> ₹10,000 Cash Discount";
      cashDiscountValue = 10000;
    }

    costContainer.innerHTML = `
        <div class="row">
            <!-- Project Configuration Card -->
            <div class="col-12 mb-4">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden" style="border-left: 4px solid #212529 !important;">
                    <div class="card-body p-4 bg-white">
                        <div class="d-flex align-items-center justify-content-between mb-4">
                            <h6 class="m-0 fw-bold text-uppercase letter-spacing-1 text-dark"><i class="bi bi-gear-fill me-2"></i> Project Configuration</h6>
                            <span class="badge bg-dark-subtle text-dark border border-dark-subtle px-3 py-2 rounded-pill">Revision: ${est.quote_reference || 'New'}</span>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-muted mb-1 text-uppercase">Dates</label>
                                <div class="d-flex gap-2">
                                     <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light border-end-0" title="Proposal Date"><i class="bi bi-calendar-event"></i></span>
                                        <input type="date" class="form-control border-start-0 ps-0" id="summary_created_at" value="${curProposalDate}">
                                    </div>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light border-end-0" title="Expiry Date"><i class="bi bi-calendar-x"></i></span>
                                        <input type="date" class="form-control border-start-0 ps-0" id="summary_expiry_date" value="${curExpiryDate}">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-2">
                                <label class="form-label small fw-bold text-muted mb-1 text-uppercase">Floors</label>
                                <input type="number" class="form-control form-control-sm text-center" id="summary_no_of_floors" value="${curNoOfFloors}" min="1" max="10">
                            </div>

                            <div class="col-md-7">
                                <label class="form-label small fw-bold text-muted mb-1 text-uppercase">Floor Names</label>
                                <div id="floorNameInputs" class="d-flex flex-wrap gap-1">
                                    <!-- Populated below -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Financial Adjustments -->
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 mb-4" style="border-left: 4px solid #0d6efd !important;">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h6 class="m-0 fw-bold text-uppercase"><i class="bi bi-sliders me-2"></i> Financial Adjustments</h6>
                            <div class="input-group input-group-sm w-auto">
                                <span class="input-group-text bg-light fw-bold border-end-0 text-muted">GST %</span>
                                <input type="number" class="form-control form-control-sm text-center border-start-0" style="width: 60px;" id="summ_gst_percentage" value="${gstPct}" onchange="updateDiscount('gst_percentage', this.value)">
                            </div>
                        </div>
                        
                        <div class="row g-4 d-flex">
                             <!-- Discounts Column -->
                             <div class="col-md-5 border-end">
                                <label class="small fw-bold text-muted text-uppercase mb-3 d-block">Discounts</label>
                                
                                <div class="mb-3 d-flex justify-content-between align-items-center">
                                    <label class="small fw-medium text-secondary mb-0">Additional (%)</label>
                                    <input type="number" class="form-control form-control-sm text-end" style="width: 80px;" id="summ_additional_discount" value="${addDiscPct}" min="0" step="0.1" onchange="updateDiscount('additional_discount', this.value)">
                                </div>

                                <div class="mb-3 d-flex justify-content-between align-items-center">
                                    <label class="small fw-medium text-secondary mb-0">Special (%)</label>
                                    <input type="number" class="form-control form-control-sm text-end" style="width: 80px;" id="summ_special_discount" value="${specDiscPct}" min="0" step="0.1" onchange="updateDiscount('special_discount', this.value)">
                                </div>

                                <div class="mb-3 d-flex justify-content-between align-items-center">
                                    <label class="small fw-medium text-secondary mb-0">Branch (%)</label>
                                    <input type="number" class="form-control form-control-sm text-end" style="width: 80px;" id="summ_branch_additional_discount" value="${branchDiscPct}" min="0" step="0.1" onchange="updateDiscount('branch_additional_discount', this.value)">
                                </div>

                                <div class="mb-3 d-flex justify-content-between align-items-center">
                                    <label class="small fw-medium text-secondary mb-0">RM (%)</label>
                                    <input type="number" class="form-control form-control-sm text-end" style="width: 80px;" id="summ_rm_additional_discount" value="${rmDiscPct}" min="0" step="0.1" onchange="updateDiscount('rm_additional_discount', this.value)">
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center">
                                    <label class="small fw-medium text-secondary mb-0">Festive (%)</label>
                                    <input type="number" class="form-control form-control-sm text-end" style="width: 80px;" id="summ_festive_discount" value="${festiveDiscPct}" min="0" step="0.1" onchange="updateDiscount('festive_discount', this.value)">
                                </div>
                             </div>

                             <!-- Complimentaries Column -->
                             <div class="col-md-7 ps-md-4 d-flex flex-column">
                                <label class="small fw-bold text-muted text-uppercase mb-3 d-block">Eligible Offer</label>
                                
                                <div class="p-3 bg-primary bg-opacity-10 border border-primary border-opacity-25 rounded-3 mb-3">
                                    <div class="d-flex">
                                        <i class="bi bi-gift-fill text-primary fs-4 me-3 mt-1"></i>
                                        <div>
                                            <h6 class="fw-bold text-dark mb-1">Standard Complimentary</h6>
                                            <p class="small text-secondary mb-0 lh-sm">
                                                Based on Net Value (₹${format(finalBeforeGst)}):<br>
                                                <span class="text-dark mt-1 d-block font-monospace">${complimentaryText}</span>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="p-3 bg-light border rounded-3 mt-auto">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="applyCashDiscountToggle" onchange="alert('To apply this cash discount, please add it as a manual adjustment or update the estimate later in the view page (Edit Complimentaries).')" disabled>
                                        <label class="form-check-label small fw-bold" for="applyCashDiscountToggle">Apply Cash Discount (Requires Manual Update)</label>
                                    </div>
                                    <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">
                                        * To finalize the cash discount, please save this estimate and use the "Edit Complimentaries" option in the Estimate View page.
                                    </small>
                                </div>
                             </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        `;
  }

  // Helper to update hidden inputs and re-render
  window.updateDiscount = function (fieldId, val) {
    const input = document.getElementById(fieldId);
    if (input) {
      input.value = val;
      if (typeof triggerAutoSave === 'function') triggerAutoSave();
      // Small delay to allow save then re-render summary safely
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
    const title = titleEl?.textContent.trim() || `Floor ${idx + 1}`;

    const input = document.createElement('input');
    input.type = 'text';
    input.className = 'form-control form-control-sm';
    input.style.width = '120px';
    input.value = title;
    input.placeholder = `Floor ${idx + 1} Name`;
    input.dataset.floorIdx = idx;

    input.addEventListener('input', (e) => {
      const newTitle = e.target.value || `Floor ${idx + 1}`;
      if (titleEl) titleEl.innerHTML = `<i class="bi bi-layers-fill me-2"></i> ${newTitle}`;
      // Also update any inline add room buttons if they use floor name
      f.querySelectorAll('.add-room-inline').forEach(btn => {
        btn.innerHTML = `<i class="bi bi-plus-circle me-1"></i> Add Room to ${newTitle}`;
      });
      if (typeof triggerAutoSave === 'function') triggerAutoSave();
    });

    floorNamesDiv.appendChild(input);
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
