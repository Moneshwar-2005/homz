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
    const dStr = row.getAttribute('data-product-data') || row.dataset.productData;
    if (dStr) {
      try {
        const data = JSON.parse(dStr);
        if (data.scope !== 'removed' && data.scope !== 'client' && data.category !== 'complimentary') {
            summaryData.hardware.push(data);
            grandTotal += parseFloat(data.offer_price || 0);
        }
      } catch(e){}
    }
  });

  // 3. Get Services
  document.querySelectorAll('#floorsContainerServices .card-body tbody.products tr').forEach(row => {
    const dStr = row.getAttribute('data-product-data') || row.dataset.productData;
    if (dStr) {
      try {
        const data = JSON.parse(dStr);
        if (data.scope !== 'removed' && data.scope !== 'client' && data.category !== 'complimentary') {
            summaryData.services.push(data);
            grandTotal += parseFloat(data.offer_price || 0);
        }
      } catch(e){}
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
  let floorData = {};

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
          if (data.scope !== 'removed') {
            itemCount++;
            if (data.scope !== 'client' && data.category !== 'complimentary') {
              roomActual += parseFloat(data.actual_price || data.rate * data.area || 0);
              roomOffer += parseFloat(data.offer_price || data.discounted_rate * data.area || 0);
            }
          }
        } catch (e) { }
      }
    });

    if (!floorData[floorId]) {
      floorData[floorId] = { floorName, rooms: [], hardwareActual: 0, hardwareOffer: 0, servicesActual: 0, servicesOffer: 0 };
    }
    floorData[floorId].rooms.push({ name: roomName, actual: roomActual, offer: roomOffer, count: itemCount });
    totals.actual += roomActual;
    totals.offer += roomOffer;
  });

  // Hardware & Services
  ['Hardware', 'Services'].forEach(type => {
      const containerId = '#floorsContainer' + type;
      document.querySelectorAll(containerId + ' .floor-container').forEach(floorContainer => {
          const floorId = floorContainer.getAttribute('data-floor-id') || '1';
          let actual = 0, offer = 0;
          floorContainer.querySelectorAll('tbody.products tr').forEach(row => {
              const dStr = row.getAttribute('data-product-data') || row.dataset.productData;
              if (dStr) {
                  try {
                      const data = JSON.parse(dStr);
                      if (data.scope !== 'removed' && data.scope !== 'client' && data.category !== 'complimentary') {
                          actual += parseFloat(data.actual_price || 0);
                          offer += parseFloat(data.offer_price || 0);
                      }
                  } catch(e){}
              }
          });
          if (!floorData[floorId]) {
             const floorName = floorContainer.querySelector('.floor-title')?.textContent.trim() || 'Floor 1';
             floorData[floorId] = { floorName, rooms: [], hardwareActual: 0, hardwareOffer: 0, servicesActual: 0, servicesOffer: 0 };
          }
          if (type === 'Hardware') { floorData[floorId].hardwareActual = actual; floorData[floorId].hardwareOffer = offer; totals.hardware_actual += actual; totals.hardware_offer += offer; }
          else { floorData[floorId].servicesActual = actual; floorData[floorId].servicesOffer = offer; totals.services_actual += actual; totals.services_offer += offer; }
      });
  });

  const totalActual = totals.actual + totals.hardware_actual + totals.services_actual;
  const totalOffer = totals.offer + totals.hardware_offer + totals.services_offer;

  if (totalActual === 0 && Object.keys(floorData).length === 0) {
    if (summaryContainer) summaryContainer.innerHTML = `<div class="text-center py-5 text-muted">No products added.</div>`;
    return;
  }

  const est = window.ESTIMATE_DATA || {};
  const formatDateForInput = (dateTime) => dateTime ? dateTime.split(' ')[0] : '';
  const todayStr = new Date().toISOString().split('T')[0];
  const sixDaysLaterStr = new Date(Date.now() + 6 * 86400000).toISOString().split('T')[0];
  const curProposalDate = formatDateForInput(est.created_at || document.getElementById('created_at')?.value) || todayStr;
  const curExpiryDate = formatDateForInput(est.expiry_date || document.getElementById('expiry_date')?.value) || sixDaysLaterStr;

  let addDiscPct = parseFloat(document.getElementById('additional_discount')?.value || est.additional_discount || 0);
  let specDiscPct = parseFloat(document.getElementById('special_discount')?.value || est.special_discount || 0);
  let branchDiscPct = parseFloat(document.getElementById('branch_additional_discount')?.value || est.branch_additional_discount || 0);
  let rmDiscPct = parseFloat(document.getElementById('rm_additional_discount')?.value || est.rm_additional_discount || 0);
  let festiveDiscPct = parseFloat(document.getElementById('festive_discount')?.value || est.festive_discount || 0);
  const gstPct = parseFloat(document.getElementById('gst_percentage')?.value || est.gst_percentage || 18);
  const isAdmin = window.HAS_ADMIN_ACCESS;

  const combinedDiscPct = addDiscPct + branchDiscPct + rmDiscPct;
  const mainDiscVal = totalOffer * (combinedDiscPct / 100);
  const afterMainDisc = totalOffer - mainDiscVal;
  const specDiscVal = afterMainDisc * (specDiscPct / 100);
  const afterSpecDisc = afterMainDisc - specDiscVal;
  const festiveDiscVal = afterSpecDisc * (festiveDiscPct / 100);
  
  let totalCashback = 0;
  (window.PROJECT_COMPLIMENTARIES_DETAILS || []).forEach(c => { if (c.apply_cash_discount && c.cash_discount) totalCashback += parseFloat(c.cash_discount); });

  const finalBeforeGst = Math.max(0, afterSpecDisc - festiveDiscVal - totalCashback);
  const gstVal = (finalBeforeGst * gstPct) / 100;
  const totalProjectCost = finalBeforeGst + gstVal;

  const format = (num) => num.toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 0 });

  let complimentaryContent = (window.PROJECT_COMPLIMENTARIES_DETAILS || []).map(c => {
      const name = c.name || c.complimentary_name || 'Item';
      const isCash = c.apply_cash_discount == 1;
      return `
        <div class="d-flex align-items-center justify-content-between p-3 rounded-4 bg-white border mb-2 hover-lift-sm">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle bg-primary bg-opacity-10 p-2 text-primary"><i class="bi ${isCash ? 'bi-cash-coin' : 'bi-gift'}"></i></div>
                <div><div class="fw-bold text-dark small">${name}</div><div class="x-small text-muted">${isCash ? 'Cashback' : 'Complimentary'}</div></div>
            </div>
            ${isCash ? `<span class="fw-bold text-success">- ₹${format(parseFloat(c.cash_discount || 0))}</span>` : '<span class="badge bg-secondary rounded-pill x-small">INCLUDED</span>'}
        </div>`;
  }).join('') || '<div class="text-center py-4 bg-light rounded-4 border border-dashed text-muted small">No complimentaries.</div>';

  if (summaryContainer) {
    summaryContainer.innerHTML = `
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white py-3 border-light">
                        <h6 class="m-0 fw-bold text-uppercase small text-muted">Project Financial Summary</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="ps-4 py-3 x-small">ROOM / DESCRIPTION</th>
                                        <th class="text-end py-3 x-small">ACTUAL PRICE</th>
                                        <th class="text-center py-3 x-small">DISCOUNT</th>
                                        <th class="text-end pe-4 py-3 x-small">OFFER PRICE</th>
                                    </tr>
                                </thead>
                                <tbody>
                                     ${Object.keys(floorData).sort().map(fId => {
                                         const f = floorData[fId];
                                         let h = `<tr class="bg-light bg-opacity-50"><td colspan="4" class="ps-4 py-2 fw-bold text-uppercase x-small text-secondary">${f.floorName}</td></tr>`;
                                         f.rooms.forEach(r => {
                                             const disc = r.actual > 0 ? Math.round(((r.actual - r.offer)/r.actual)*100) : 0;
                                             h += `<tr class="summary-table-row clickable transition-all" onclick="window.goToRoom('${r.name}', '${fId}')">
                                                     <td class="ps-4"><div class="fw-bold text-dark small">${r.name}</div></td>
                                                     <td class="text-end text-muted small">₹${format(r.actual)}</td>
                                                     <td class="text-center"><span class="badge rounded-pill bg-success bg-opacity-10 text-success x-small">${disc}%</span></td>
                                                     <td class="text-end pe-4 fw-bold text-dark">₹${format(r.offer)}</td></tr>`;
                                         });

                                         if (f.hardwareActual > 0) {
                                             const hDisc = f.hardwareActual > 0 ? Math.round(((f.hardwareActual - f.hardwareOffer)/f.hardwareActual)*100) : 0;
                                             h += `<tr class="summary-table-row clickable transition-all" onclick="window.goToSection('step2_hardware', '${fId}')">
                                                     <td class="ps-4"><div class="fw-bold text-info small">Hardware & Fixing</div></td>
                                                     <td class="text-end text-muted small">₹${format(f.hardwareActual)}</td>
                                                     <td class="text-center"><span class="badge rounded-pill bg-info bg-opacity-10 text-info x-small">${hDisc}%</span></td>
                                                     <td class="text-end pe-4 fw-bold text-dark">₹${format(f.hardwareOffer)}</td></tr>`;
                                         }
                                         if (f.servicesActual > 0) {
                                             const sDisc = f.servicesActual > 0 ? Math.round(((f.servicesActual - f.servicesOffer)/f.servicesActual)*100) : 0;
                                             h += `<tr class="summary-table-row clickable transition-all" onclick="window.goToSection('step3_services', '${fId}')">
                                                     <td class="ps-4"><div class="fw-bold text-warning small">Other Services</div></td>
                                                     <td class="text-end text-muted small">₹${format(f.servicesActual)}</td>
                                                     <td class="text-center"><span class="badge rounded-pill bg-warning bg-opacity-10 text-warning x-small">${sDisc}%</span></td>
                                                     <td class="text-end pe-4 fw-bold text-dark">₹${format(f.servicesOffer)}</td></tr>`;
                                         }
                                         return h;
                                     }).join('')}
                                </tbody>
                                <tfoot class="bg-light bg-opacity-50">
                                    <tr class="fw-bold">
                                        <td class="ps-4 py-3 small text-uppercase">Total Offer Value</td>
                                        <td class="text-end py-3 small text-muted">₹${format(totalActual)}</td>
                                        <td class="text-center py-3">-</td>
                                        <td class="text-end pe-4 py-3 small text-dark">₹${format(totalOffer)}</td>
                                    </tr>
                                    
                                    ${combinedDiscPct > 0 ? `
                                    <tr>
                                        <td colspan="3" class="text-end py-2 text-muted x-small">Additional Discount (${combinedDiscPct.toFixed(1)}%)</td>
                                        <td class="text-end pe-4 py-2 text-danger small">(- ₹${format(mainDiscVal)})</td>
                                    </tr>` : ''}

                                    ${specDiscPct > 0 ? `
                                    <tr>
                                        <td colspan="3" class="text-end py-2 text-muted x-small">Special Discount (${specDiscPct.toFixed(1)}%)</td>
                                        <td class="text-end pe-4 py-2 text-danger small">(- ₹${format(specDiscVal)})</td>
                                    </tr>` : ''}

                                    ${festiveDiscPct > 0 ? `
                                    <tr>
                                        <td colspan="3" class="text-end py-2 text-muted x-small">Festive Discount (${festiveDiscPct.toFixed(1)}%)</td>
                                        <td class="text-end pe-4 py-2 text-danger small">(- ₹${format(festiveDiscVal)})</td>
                                    </tr>` : ''}

                                    ${totalCashback > 0 ? `
                                    <tr>
                                        <td colspan="3" class="text-end py-2 text-muted x-small">Cashbacks / Program Savings</td>
                                        <td class="text-end pe-4 py-2 text-danger small">(- ₹${format(totalCashback)})</td>
                                    </tr>` : ''}

                                    <tr class="bg-white">
                                        <td colspan="3" class="text-end py-1 fw-bold small">Final Cost (Pre-GST)</td>
                                        <td class="text-end pe-4 py-1 fw-bold text-dark small">₹${format(finalBeforeGst)}</td>
                                    </tr>
                                    <tr class="bg-white">
                                        <td colspan="3" class="text-end py-1 text-muted x-small">GST @ ${gstPct}%</td>
                                        <td class="text-end pe-4 py-1 text-muted x-small">₹${format(gstVal)}</td>
                                    </tr>
                                    <tr class="bg-dark text-white">
                                        <td colspan="3" class="text-end ps-4 py-3 fs-6">TOTAL PROJECT COST</td>
                                        <td class="text-end pe-4 py-3 fs-6 fw-bold">₹${format(totalProjectCost)}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-3 mb-4">
                    <button class="btn btn-dark rounded-pill py-2 px-4 shadow-sm" onclick="openDiscountModal()">
                        <i class="bi bi-percent me-2"></i> Manage Discounts
                    </button>
                    ${isAdmin ? `<button class="btn btn-outline-dark rounded-pill py-2 px-4" onclick="toggleLock('discount', ${est.is_discount_locked ? 0 : 1})">
                        <i class="bi bi-${est.is_discount_locked ? 'lock-fill' : 'unlock'} me-2"></i> ${est.is_discount_locked ? 'Unlock Discounts' : 'Lock Discounts'}
                    </button>` : ''}
                </div>
            </div>

            <div class="col-lg-4">
                ${(est.status || '').toLowerCase() !== 'booked' ? `
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <h6 class="text-uppercase text-muted x-small fw-bold mb-3">Project Schedule</h6>
                        
                        <div class="mb-3">
                            <label class="x-small text-muted fw-bold mb-1 d-block"><i class="bi bi-calendar-event me-1"></i> PROPOSAL DATE</label>
                            <input type="date" class="form-control form-control-sm border-light bg-light" id="summary_created_at" value="${curProposalDate}">
                        </div>
                        
                        <div>
                            <label class="x-small text-muted fw-bold mb-1 d-block"><i class="bi bi-calendar-x me-1"></i> EXPIRY DATE</label>
                            <input type="date" class="form-control form-control-sm border-light bg-light" id="summary_expiry_date" value="${curExpiryDate}">
                        </div>
                    </div>
                </div>` : ''}

                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white py-3 border-light d-flex justify-content-between align-items-center">
                        <h6 class="m-0 fw-bold text-uppercase small text-muted">Complimentary Program</h6>
                        <div class="d-flex gap-2">
                            ${isAdmin ? `<button class="btn btn-sm ${est.is_complimentary_locked ? 'btn-danger' : 'btn-outline-secondary'} rounded-pill p-1 x-small" style="width:24px;height:24px;display:flex;align-items:center;justify-content:center;" onclick="toggleLock('complimentary', ${est.is_complimentary_locked ? 0 : 1})" title="${est.is_complimentary_locked ? 'Unlock' : 'Lock'} Complimentaries"><i class="bi bi-${est.is_complimentary_locked ? 'lock-fill' : 'unlock'}"></i></button>` : ''}
                            ${isAdmin ? `<button class="btn btn-sm btn-outline-dark rounded-pill px-3 x-small fw-bold" onclick="openAdminComplimentaryModal()">Edit</button>` : ''}
                        </div>
                    </div>
                    <div class="card-body p-4 bg-light bg-opacity-25">${complimentaryContent}</div>
                </div>
            </div>
        </div>

        `;
  }
}

// ---------------------------------------------------------
// ACTIVITY LOG HANDLING
// ---------------------------------------------------------

window.openActivityLog = function () {
  const offcanvasEl = document.getElementById('activityLogOffcanvas');
  if (!offcanvasEl) return;

  const offcanvas = new bootstrap.Offcanvas(offcanvasEl);
  const content = document.getElementById('activityLogContent');
  const estimateId = window.ESTIMATE_DATA?.id || (new URLSearchParams(window.location.search)).get('estimate_id');

  if (!estimateId) {
    alert("Estimate ID not found.");
    return;
  }

  content.innerHTML = `
        <div class="text-center py-5 text-muted">
            <div class="spinner-border text-dark" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2 small">Loading activities...</p>
        </div>
    `;

  offcanvas.show();

  const baseUrl = window.BASE_URL || window.BASE_PATH || '';
  fetch(`${baseUrl}/api/estimates/activity-log?estimate_id=${estimateId}`)
    .then(r => r.json())
    .then(data => {
      if (data.success && data.logs) {
        renderActivityLog(data.logs);
      } else {
        content.innerHTML = '<div class="alert alert-danger small mx-3 mt-3">Failed to load activities.</div>';
      }
    })
    .catch(err => {
      console.error(err);
      content.innerHTML = '<div class="alert alert-danger small mx-3 mt-3">Error loading activities.</div>';
    });
};

function renderActivityLog(logs) {
  const content = document.getElementById('activityLogContent');
  if (!logs || logs.length === 0) {
    content.innerHTML = '<div class="text-center py-5 text-muted small">No activity recorded yet.</div>';
    return;
  }

  let html = '<div class="timeline-v2 p-3">';
  logs.forEach(log => {
    const date = new Date(log.timestamp);
    const dateStr = date.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });

    html += `
            <div class="timeline-item pb-4 position-relative ps-4 border-start border-light" style="margin-left: 0.5rem;">
                <div class="timeline-icon position-absolute rounded-circle bg-${log.color} bg-opacity-10 text-${log.color} d-flex align-items-center justify-content-center border border-white" 
                     style="left: -14px; top: 0; width: 28px; height: 28px; z-index: 1;">
                    <i class="bi ${log.icon}" style="font-size: 0.75rem;"></i>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-bold text-dark small">${log.action}</span>
                    <span class="text-muted" style="font-size: 0.65rem;">${dateStr}</span>
                </div>
                <div class="text-muted small">${log.description}</div>
                <div class="mt-1 opacity-75 d-flex align-items-center gap-1" style="font-size: 0.65rem;">
                   <i class="bi bi-person-circle"></i> ${log.user}
                </div>
            </div>
        `;
  });
  html += '</div>';
  content.innerHTML = html;
}

// ---------------------------------------------------------
// SUPPORTING FUNCTIONS (CLEAN SET)
// ---------------------------------------------------------

window.updateDiscount = function (fieldId, val) {
  val = parseFloat(val) || 0;
  const isAdmin = window.HAS_ADMIN_ACCESS;
  const limits = { 'additional_discount': 10, 'special_discount': 5, 'branch_additional_discount': 2, 'rm_additional_discount': 3 };
  if (!isAdmin && limits[fieldId] && val > limits[fieldId]) { alert(`${fieldId.replace(/_/g, ' ')} exceeds ${limits[fieldId]}%`); val = limits[fieldId]; }
  const combinedFields = ['additional_discount', 'branch_additional_discount', 'rm_additional_discount'];
  if (!isAdmin && combinedFields.includes(fieldId)) {
    let a = fieldId === 'additional_discount' ? val : parseFloat(document.getElementById('additional_discount')?.value || 0);
    let b = fieldId === 'branch_additional_discount' ? val : parseFloat(document.getElementById('branch_additional_discount')?.value || 0);
    let r = fieldId === 'rm_additional_discount' ? val : parseFloat(document.getElementById('rm_additional_discount')?.value || 0);
    if ((a + b + r) > 10) { alert('Combined (Additional + Branch + RM) cannot exceed 10%'); val = parseFloat(document.getElementById(fieldId)?.value || 0); }
  }
  const input = document.getElementById(fieldId);
  const summInput = document.getElementById('summ_' + fieldId);
  if (input) input.value = val;
  if (summInput) summInput.value = val;
  if (typeof triggerAutoSave === 'function') triggerAutoSave();
  setTimeout(generateEstimateSummary, 50);
};

document.addEventListener('change', function(e) {
  if (e.target.id === 'summary_created_at') {
    const v = e.target.value;
    ['created_at', 'proposal_date'].forEach(id => { const el = document.getElementById(id); if(el) el.value = v; });
    if (typeof triggerAutoSave === 'function') triggerAutoSave();
  }
  if (e.target.id === 'summary_expiry_date') {
    const el = document.getElementById('expiry_date'); if(el) el.value = e.target.value;
    if (typeof triggerAutoSave === 'function') triggerAutoSave();
  }
});

window.openDiscountModal = function() {
  const est = window.ESTIMATE_DATA || {};
  const alertBox = document.getElementById('discountAlerts');
  if (alertBox) { alertBox.classList.add('d-none'); alertBox.innerHTML = ''; }
  const isAdmin = window.HAS_ADMIN_ACCESS;
  const curNet = parseFloat(est.final_cost || 0);
  const isLocked = !!est.is_discount_locked;
  const isBelowMark = (curNet < 600000 && !isAdmin);
  const isDisabled = isBelowMark || isLocked;
  
  const setV = (mId, hId, mem) => { 
    const el = document.getElementById(mId);
    if (el) el.value = parseFloat(document.getElementById(hId)?.value || mem || 0); 
  };
  setV('md_additional', 'additional_discount', est.additional_discount);
  setV('md_special', 'special_discount', est.special_discount);
  setV('md_branch', 'branch_additional_discount', est.branch_additional_discount);
  setV('md_rm', 'rm_additional_discount', est.rm_additional_discount);
  document.querySelectorAll('.multi-disc-input').forEach(i => i.disabled = isDisabled);
  
  if (isDisabled && alertBox) { 
    alertBox.classList.remove('d-none'); 
    alertBox.innerHTML = isLocked ? 'Discounts are locked by Admin.' : 'Estimates below ₹6,0,000 are locked for discounts.'; 
  }
  const mEl = document.getElementById('multiDiscountModal');
  if (mEl) bootstrap.Modal.getOrCreateInstance(mEl).show();
};

window.saveMultiDiscounts = function() {
  const isAdmin = window.HAS_ADMIN_ACCESS;
  const vals = {
    additional_discount: parseFloat(document.getElementById('md_additional').value) || 0,
    special_discount: parseFloat(document.getElementById('md_special').value) || 0,
    branch_additional_discount: parseFloat(document.getElementById('md_branch').value) || 0,
    rm_additional_discount: parseFloat(document.getElementById('md_rm').value) || 0
  };
  if (!isAdmin) {
      if (vals.additional_discount > 10 || vals.special_discount > 5 || vals.branch_additional_discount > 2 || vals.rm_additional_discount > 3 || (vals.additional_discount + vals.branch_additional_discount + vals.rm_additional_discount) > 10) {
          alert("Discount limits exceeded."); return;
      }
  }
  const btn = document.querySelector('#multiDiscountModal .btn-dark');
  const org = btn ? btn.innerHTML : '';
  if (btn) btn.innerHTML = 'Saving...';
  const cId = document.getElementById('projectIdInput')?.value || '';
  let p = Promise.resolve();
  Object.keys(vals).forEach(type => {
      p = p.then(() => {
          const fd = new FormData(); fd.append('customer_id', cId); fd.append('discount_type', type); fd.append('discount_value', vals[type]);
          return fetch(window.BASE_URL + '/estimates/update-discount', { method: 'POST', body: fd })
                 .then(r => r.json()).then(res => {
                   if (res.success && res.estimate) {
                     window.ESTIMATE_DATA = res.estimate;
                     const el = document.getElementById(type);
                     if (el) el.value = res.estimate[type] || 0;
                     if (res.projectComplimentariesDetails) window.PROJECT_COMPLIMENTARIES_DETAILS = res.projectComplimentariesDetails;
                   }
                 });
      });
  });
  p.then(() => { setTimeout(generateEstimateSummary, 100); const inst = bootstrap.Modal.getInstance(document.getElementById('multiDiscountModal')); if (inst) inst.hide(); })
   .catch(e => { console.error(e); alert('Error.'); }).finally(() => { if(btn) btn.innerHTML = org; });
};

window.openAdminComplimentaryModal = function() {
  const container = document.getElementById('adminComplimentaryList');
  if (!container) return;
  const curMap = {};
  (window.PROJECT_COMPLIMENTARIES_DETAILS || []).forEach(c => curMap[c.complimentary_id || c.id] = c);
  let html = (window.ALL_COMPLIMENTARIES || []).map(comp => {
    const sel = !!curMap[comp.id];
    const cash = sel && curMap[comp.id].apply_cash_discount == 1;
    return `
      <div class="col-md-6 col-lg-4"><div class="card h-100 border transition-all ${sel ? 'border-primary bg-primary bg-opacity-10' : 'border-light bg-white'} shadow-sm">
          <div class="card-body p-3">
            <div class="form-check mb-2"><input class="form-check-input admin-comp-cb" type="checkbox" id="admin_comp_${comp.id}" value="${comp.id}" ${sel ? 'checked' : ''} onchange="toggleAdminCashOption(${comp.id}, this)">
              <label class="form-check-label fw-bold small text-dark" for="admin_comp_${comp.id}">${comp.name}</label></div>
            ${parseFloat(comp.cash_discount || 0) > 0 ? `
              <div class="ms-4 p-2 rounded bg-white shadow-sm" id="admin_cash_wrapper_${comp.id}" style="display: ${sel ? 'block' : 'none'}; border-left: 3px solid #198754;">
                <div class="form-check m-0"><input class="form-check-input admin-cash-cb" type="checkbox" id="admin_cash_${comp.id}" value="1" ${cash ? 'checked' : ''}>
                  <label class="form-check-label small fw-bold text-success" for="admin_cash_${comp.id}"><i class="bi bi-cash-coin me-1"></i> ₹${parseFloat(comp.cash_discount).toLocaleString('en-IN')}</label></div></div>` : ''}
          </div></div></div>`;
  }).join('') || '<div class="p-4 text-center text-muted">No items available.</div>';
  container.innerHTML = html;
  bootstrap.Modal.getOrCreateInstance(document.getElementById('adminComplimentaryModal')).show();
};

window.toggleAdminCashOption = function(id, el) {
  const c = el.closest('.card');
  c.classList.toggle('border-primary', el.checked); c.classList.toggle('bg-primary', el.checked); c.classList.toggle('bg-opacity-10', el.checked);
  c.classList.toggle('border-light', !el.checked); c.classList.toggle('bg-white', !el.checked);
  const w = document.getElementById(`admin_cash_wrapper_${id}`);
  if (w) {
    w.style.display = el.checked ? 'block' : 'none';
    if (!el.checked) { const cashCb = document.getElementById(`admin_cash_${id}`); if(cashCb) cashCb.checked = false; }
  }
};

window.saveAdminComplimentaries = function() {
  const fd = new FormData();
  fd.append('estimate_id', document.getElementById('estimateIdInput')?.value || '');
  fd.append('customer_id', document.getElementById('projectIdInput')?.value || '');
  fd.append('admin_override', '1');
  document.querySelectorAll('.admin-comp-cb:checked').forEach(cb => {
    fd.append('complimentary_ids[]', cb.value);
    const cch = document.getElementById(`admin_cash_${cb.value}`);
    if (cch && cch.checked) fd.append(`apply_cash_discount[${cb.value}]`, '1');
  });
  const btn = document.querySelector('#adminComplimentaryModal .btn-dark');
  if (btn) btn.innerHTML = 'Saving...';
  fetch(window.BASE_URL + '/estimates/update-complimentaries', { method: 'POST', body: fd })
  .then(r => r.json()).then(res => {
    if (res.success) {
      if (res.projectComplimentariesDetails) window.PROJECT_COMPLIMENTARIES_DETAILS = res.projectComplimentariesDetails;
      bootstrap.Modal.getInstance(document.getElementById('adminComplimentaryModal')).hide();
      generateEstimateSummary();
    } else { alert('Failed.'); }
  }).catch(e => { console.error(e); alert('Error.'); })
    .finally(() => { if(btn) btn.innerHTML = 'Save Changes'; });
};

window.handleFinalSubmit = function(isDraft) {
  const fd = new FormData();
  fd.append('estimate_id', document.getElementById('estimateIdInput')?.value || '');
  fd.append('is_draft', isDraft ? '1' : '0');
  const b = document.querySelector('.btn-primary');
  if(b) b.innerHTML = 'Submitting...';
  fetch(window.BASE_URL + '/estimates/submit-estimate', { method: 'POST', body: fd })
  .then(r => r.json()).then(res => { if(res.success) { window.location.reload(); } else { alert(res.error || 'Failed.'); } })
  .catch(e => { console.error(e); alert('Network error.'); })
  .finally(() => { if(b) b.innerHTML = 'Submit Estimate'; });
};

window.openRaiseRequestModal = function() {
  const est = window.ESTIMATE_DATA || {};
  if (typeof raiseRequestModal === 'function') {
      raiseRequestModal(est);
  } else {
      console.error('raiseRequestModal function not found.');
  }
};

document.addEventListener('keydown', function(e) {
  if (e.key === 'Enter') {
    const m = document.getElementById('addProductModal');
    if (m && m.classList.contains('show')) {
      e.preventDefault();
      const sb = document.getElementById('saveProduct'); if(sb) sb.click();
    }
  }
});
window.toggleLock = function(type, locked) {
  const estId = window.ESTIMATE_DATA?.id;
  if (!estId) return;
  const fd = new FormData();
  fd.append('estimate_id', estId);
  fd.append('type', type);
  fd.append('locked', locked);
  
  fetch(window.BASE_URL + '/estimates/toggle-lock', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
      if (res.success && res.estimate) {
        window.ESTIMATE_DATA = res.estimate;
        generateEstimateSummary();
      }
    });
};
