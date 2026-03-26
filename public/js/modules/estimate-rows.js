/**
 * Row and Section management for Estimate Form
 */
function addExistingProductRow(tbody, product) {
  const row = document.createElement("tr");
  row.setAttribute("data-estimate-id", product.id || "");

  const actualPrice = parseFloat(product.actual_price) || 0;
  const offerPrice = parseFloat(product.offer_price) || 0;
  const rate = parseFloat(product.rate) || 0;
  const discount = parseFloat(product.discount) || 0;
  const discountedRate = parseFloat(product.discounted_rate) || 0;
  const area = parseFloat(product.area) || 0;

  const scope = product.scope || 'normal';
  let scopeBadge = '';
  let rowStyle = '';
  if (scope === 'client') {
    scopeBadge = '<span class="badge bg-info bg-opacity-10 text-info x-small border border-info border-opacity-25 ms-1">Client Scope</span>';
  } else if (scope === 'removed') {
    scopeBadge = '<span class="badge bg-danger bg-opacity-10 text-danger x-small border border-danger border-opacity-25 ms-1">Removed</span>';
    rowStyle = 'opacity: 0.6; background-color: #fff8f8;';
  }

  const isComplimentary = product.category === 'complimentary';
  if (isComplimentary) {
    rowStyle += ' background-color: #fff9f0;';
  }

  const isNormal = scope === 'normal';
  const isComp = (product.category === 'complimentary');

  // QC Change Highlighting
  if (product.edited_after_qc == 1) {
    row.classList.add('qc-edited-row');
  }

  row.style = rowStyle;
  row.innerHTML = `            
        <td class="align-middle">${window.IS_LOCKED ? '' : '<i class="bi bi-grip-vertical text-muted"></i>'}</td>
        <td>
            <div class="prod-details">
                <div class="d-flex align-items-center">
                    <div class="prod-name">${product.product_name || product.name || ""}</div>
                    ${scopeBadge}
                    ${isComp ? '<span class="badge bg-warning bg-opacity-10 text-warning x-small border border-warning border-opacity-25 ms-1">Complimentary</span>' : ''}
                </div>
                <div class="prod-desc">${product.product_description || product.description || ""}</div>
                ${product.note ? `<div class="small text-muted mt-1 fst-italic"><i class="bi bi-sticky"></i> ${product.note}</div>` : ''}
                <div class="prod-meta">
                    ${product.finish ? `<span class="prod-badge">${product.finish}</span>` : ''}
                </div>
            </div>
        </td>
        <td style="max-width: 200px;">
            ${isNormal ? `
                <div class="prod-measure">Area: ${area}</div>
                ${product.dimensions ? `<span class="prod-dim text-muted small d-block text-truncate" style="max-width: 180px;" title="${product.dimensions}">${product.dimensions}</span>` : ''}
            ` : '—'}
        </td>
        <td class="prod-price-box">
            ${isComp ? '<div class="prod-final-price">COMPLIMENTARY</div>' : (isNormal ? `<div class="prod-final-price">₹${offerPrice.toFixed(2)}</div>` : '—')}
            <div class="prod-rate-info">
                 ${!isComp && isNormal && actualPrice > offerPrice ? `<span class="prod-old-price">₹${actualPrice.toFixed(2)}</span>` : ''}
                 ${isNormal && !isComp ? `<div>Rate: ₹${rate.toFixed(2)} ${discount > 0 ? `(-${discount}%)` : ''}</div>` : ''}
            </div>
        </td>
        <td class="text-center">
            ${window.IS_LOCKED ? `—` : `
            <div class="btn-group me-1">
                <button class="action-btn btn-edit edit-row" title="Edit Product">
                    <i class="bi bi-pencil-fill" style="font-size: 0.8rem;"></i>
                </button>
                <button class="action-btn btn-outline-secondary px-1 dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false" style="border: 1px solid #eee; background: white; border-left: 0;">
                    <span class="visually-hidden">Toggle Scope</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 small">
                    <li><h6 class="dropdown-header">Item Scope</h6></li>
                    <li><a class="dropdown-item ${scope === 'normal' ? 'active' : ''}" href="#" onclick="updateItemScope(this, 'normal')">Normal</a></li>
                    <li><a class="dropdown-item ${scope === 'client' ? 'active' : ''}" href="#" onclick="updateItemScope(this, 'client')">Client Scope</a></li>
                    <li><a class="dropdown-item ${scope === 'removed' ? 'active' : ''}" href="#" onclick="updateItemScope(this, 'removed')">Removed</a></li>
                </ul>
            </div>
            <button class="action-btn btn-delete delete-row" title="Delete Product">
                <i class="bi bi-trash-fill" style="font-size: 0.8rem;"></i>
            </button>`}
        </td>
    `;

  row.setAttribute("data-product-data", JSON.stringify({
    id: product.id,
    name: product.product_name || product.name,
    description: product.product_description || product.description,
    finish: product.finish,
    rate: rate,
    discount: discount,
    discounted_rate: discountedRate,
    area: area,
    actual_price: actualPrice,
    offer_price: offerPrice,
    note: product.note,
    dimensions: product.dimensions,
    category: product.category || 'room',
    scope: scope,
    complimentary_id: product.complimentary_id,
    edited_after_qc: product.edited_after_qc
  }));

  if (!window.IS_LOCKED) {
    row.querySelector(".delete-row").addEventListener("click", (e) => {
      e.preventDefault();
      const productName = product.product_name || product.name || "this product";
      if (confirm(`Are you sure you want to delete "${productName}"?\n\nThis action cannot be undone.`)) {
        row.remove();
        if (typeof triggerAutoSave === 'function') triggerAutoSave();
      }
    });

    row.querySelector(".edit-row").addEventListener("click", (e) => {
      e.preventDefault();
      openEditModal(row);
    });
  }

  tbody.appendChild(row);
}

function updateItemScope(link, newScope) {
  const row = link.closest("tr");
  if (!row) return;

  const data = JSON.parse(row.getAttribute("data-product-data"));
  data.scope = newScope;
  row.setAttribute("data-product-data", JSON.stringify(data));

  // Re-render row or update UI
  // For simplicity, let's just trigger a re-render of this specific row by calling addExistingProductRow again
  const tbody = row.parentElement;
  const nextSibling = row.nextSibling;
  row.remove();

  // We need to call addExistingProductRow but we don't want it to append
  // Modification to addExistingProductRow might be needed to support insertion or we just append to a fragment
  addExistingProductRow(tbody, data);

  // If we had a next sibling, we need to move the newly appended row back
  if (nextSibling) {
    tbody.insertBefore(tbody.lastChild, nextSibling);
  }

  if (typeof triggerAutoSave === 'function') triggerAutoSave();
}
window.updateItemScope = updateItemScope;

function addRoomComplimentary(btn) {
  const roomCard = btn.closest(".room-card");
  if (!roomCard) return;

  const tbody = roomCard.querySelector("tbody.products");
  if (!tbody) return;

  window.currentComplimentaryTable = tbody;

  const listContainer = document.getElementById("complimentaryList");
  if (!listContainer) return;

  const grantedComp = window.PROJECT_COMPLIMENTARIES_DETAILS || [];

  // Identify complimentaries already added to ANY room
  const usedCompIds = Array.from(document.querySelectorAll('.products tr'))
    .map(tr => {
      try {
        const data = JSON.parse(tr.getAttribute('data-product-data') || tr.dataset.productData || '{}');
        return data.complimentary_id;
      } catch (e) { return null; }
    })
    .filter(id => id != null);

  if (grantedComp.length === 0) {
    listContainer.innerHTML = `
      <div class="text-center py-4 bg-light rounded-3">
        <i class="bi bi-info-circle fs-2 mb-2 text-muted"></i>
        <p class="mb-0 small text-muted px-4">This project is not currently eligible for any automated complimentaries based on its value.</p>
      </div>
    `;
  } else {
    listContainer.innerHTML = grantedComp.map(c => {
      const isUsed = usedCompIds.includes(c.id) || usedCompIds.includes(String(c.id));
      return `
      <button type="button" 
        class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3 ${isUsed ? 'disabled bg-light opacity-75' : ''}" 
        ${isUsed ? '' : `onclick="window.selectProjectComplimentary(${c.id}, '${c.name.replace(/'/g, "\\'")}')"`}
        style="${isUsed ? 'cursor: not-allowed;' : ''}">
        <div>
          <div class="fw-bold ${isUsed ? 'text-muted' : 'text-dark'}">${c.name}</div>
          <div class="extra-small text-muted">${isUsed ? 'Already added to a room' : 'Authorized Complimentary'}</div>
        </div>
        ${isUsed ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-plus-circle text-primary fs-5"></i>'}
      </button>`;
    }).join('');
  }

  const modal = new bootstrap.Modal(document.getElementById("complimentaryModal"));
  modal.show();
}

/**
 * High-level selection handler for the Complimentary Modal
 */
window.selectProjectComplimentary = function (compId, name) {
  if (!window.currentComplimentaryTable) return;

  const product = {
    product_name: name,
    product_description: "Project Complimentary (Authorized)",
    category: "complimentary",
    complimentary_id: compId,
    rate: 0,
    area: 1,
    actual_price: 0,
    offer_price: 0,
    discount: 0,
    scope: 'normal'
  };

  addExistingProductRow(window.currentComplimentaryTable, product);

  const modalEl = document.getElementById("complimentaryModal");
  const modal = bootstrap.Modal.getInstance(modalEl);
  if (modal) modal.hide();

  if (typeof triggerAutoSave === 'function') triggerAutoSave();
};

window.addRoomComplimentary = addRoomComplimentary;

function findOrCreateRoom(roomsDiv, roomName) {
  const existingRooms = roomsDiv.querySelectorAll(".mb-3");
  for (let room of existingRooms) {
    const nameInput = room.querySelector(".room-name");
    if (nameInput && nameInput.value === roomName) {
      return room;
    }
  }

  const uniqueRandom = Date.now() + '-' + Math.floor(Math.random() * 1000);
  const roomId = 'room-' + uniqueRandom;

  const roomDiv = document.createElement("div");
  roomDiv.className = "card mb-3 room-card";
  roomDiv.id = roomId; // Assign ID to the Card
  roomDiv.draggable = false; // Disable card dragging in favor of Sidebar D&D

  // Note: Collapse target uses a different ID if needed, or we can use internal ID
  const collapseId = 'collapse-' + uniqueRandom;

  roomDiv.innerHTML = `
        <div class="card-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2 flex-grow-1">
                <i class="bi bi-door-open text-muted me-2"></i>
                <input type="text" class="form-control form-control-sm room-name" style="max-width: 250px;" placeholder="Room Name" value="${roomName}" ${window.IS_LOCKED ? 'readonly disabled' : ''}>
            </div>
            ${window.IS_LOCKED ? '' : '<button class="btn btn-sm btn-outline-danger delete-room border-0" title="Delete Room"><i class="bi bi-trash"></i></button>'}
        </div>
        <div class="room-content">
            <div class="card-body p-0">
                <table class="table-modern">
                    <thead>${addTableHeaders()}</thead>
                    <tbody class="products"></tbody>
                </table>
                <div class="p-2 border-top d-flex gap-2">
                    ${window.IS_LOCKED ? '' : `
                    <button type="button" class="btn btn-sm btn-outline-dark add-product w-100" data-type="room">
                        <i class="bi bi-plus-circle"></i> Add Product
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-warning w-50" onclick="window.addRoomComplimentary(this)">
                        <i class="bi bi-gift text-warning"></i> Add Complimentary
                    </button>`}
                </div>
            </div>
        </div>
    `;


  // Master-Detail: Add Sidebar Link
  const roomNav = document.getElementById("roomNav");
  if (roomNav) {
    // Find which floor we are in? The 'roomsDiv' is usually inside a floor-container
    // We can try to assume logic based on dataset or parent
    const floorContainer = roomsDiv.closest(".floor-container");
    const floorId = floorContainer ? (floorContainer.getAttribute("data-floor-id") || floorContainer.dataset.floorId) : "1";
    const linksContainer = document.getElementById(`room-links-floor-${floorId}`);

    if (linksContainer) {
      const link = document.createElement("div");
      link.className = "room-nav-item";
      link.draggable = true; // Make Sidebar Item Draggable
      link.id = `nav-${roomId}`;
      link.dataset.targetId = roomId;
      link.innerHTML = `<i class="bi bi-grip-vertical text-muted me-1 small handle"></i> ${roomName || "Untitled Room"}`;
      linksContainer.appendChild(link);

      // Sidebar Drag Events
      link.addEventListener("dragstart", (e) => {
        e.dataTransfer.setData("text/plain", roomId);
        link.classList.add("dragging-sidebar");
        e.dataTransfer.effectAllowed = "move";
      });

      link.addEventListener("dragend", () => {
        link.classList.remove("dragging-sidebar");
        if (typeof triggerAutoSave === 'function') triggerAutoSave();
      });

      // Initialize Sidebar Container for Drop
      if (!linksContainer.dataset.dndInitialized) {
        linksContainer.addEventListener("dragover", (e) => {
          e.preventDefault();
          const afterElement = getDragAfterSidebarElement(linksContainer, e.clientY);
          const draggable = document.querySelector(".dragging-sidebar");
          if (draggable) {
            // Sidebar Move
            if (afterElement == null) {
              linksContainer.appendChild(draggable);
            } else {
              linksContainer.insertBefore(draggable, afterElement);
            }

            // Main Content Sync - Use the destination floor's container
            const roomCard = document.getElementById(draggable.dataset.targetId);
            const targetFloorId = linksContainer.id.replace('room-links-floor-', '');
            const contentContainer = document.querySelector(`.floor-container[data-floor-id="${targetFloorId}"] .rooms`);

            if (contentContainer) {
              if (afterElement == null) {
                contentContainer.appendChild(roomCard);
              } else {
                const afterCard = document.getElementById(afterElement.dataset.targetId);
                contentContainer.insertBefore(roomCard, afterCard);
              }
            }
          }
        });
        linksContainer.dataset.dndInitialized = "true";
      }
    }
  }

  // Helper for Sidebar Drag
  function getDragAfterSidebarElement(container, y) {
    const draggableElements = [
      ...container.querySelectorAll(".room-nav-item:not(.dragging-sidebar)"),
    ];

    return draggableElements.reduce(
      (closest, child) => {
        const box = child.getBoundingClientRect();
        const offset = y - box.top - box.height / 2;
        if (offset < 0 && offset > closest.offset) {
          return { offset: offset, element: child };
        } else {
          return closest;
        }
      },
      { offset: Number.NEGATIVE_INFINITY }
    ).element;
  }

  // Drag and Drop Logic (No changes needed, handles card reordering)
  // ... but validation for dndInitialized ...

  if (!roomsDiv.dataset.dndInitialized) {
    roomsDiv.addEventListener("dragover", (e) => {
      e.preventDefault();
      const afterElement = getDragAfterElement(roomsDiv, e.clientY);
      const draggable = document.querySelector(".dragging");
      if (draggable) {
        if (afterElement == null) {
          roomsDiv.appendChild(draggable);
        } else {
          roomsDiv.insertBefore(draggable, afterElement);
        }

        // Sync Sidebar Link
        const floorContainer = roomsDiv.closest(".floor-container");
        const floorId = floorContainer.dataset.floorId || floorContainer.getAttribute("data-floor-id");
        const linksContainer = document.getElementById(`room-links-floor-${floorId}`);
        const navItem = document.getElementById(`nav-${draggable.id}`);
        
        if (linksContainer && navItem) {
          if (afterElement == null) {
            linksContainer.appendChild(navItem);
          } else {
            const afterNavItem = document.getElementById(`nav-${afterElement.id}`);
            if (afterNavItem) {
              linksContainer.insertBefore(navItem, afterNavItem);
            } else {
              linksContainer.appendChild(navItem);
            }
          }
        }
      }
    });
    roomsDiv.dataset.dndInitialized = "true";
  }

  roomDiv.addEventListener("dragstart", (e) => {
    e.dataTransfer.setData("text/plain", "");
    roomDiv.classList.add("dragging");
    e.dataTransfer.effectAllowed = "move";
  });

  roomDiv.addEventListener("dragend", () => {
    roomDiv.classList.remove("dragging");
    if (typeof triggerAutoSave === 'function') triggerAutoSave();
  });

  roomsDiv.appendChild(roomDiv);
  if (typeof triggerAutoSave === 'function') triggerAutoSave();

  // Initialize sortable for product rows in this room
  if (typeof $ !== 'undefined' && $.fn && $.fn.sortable) {
    $(roomDiv).find("tbody.products").sortable({
      connectWith: ".room-card tbody.products",
      axis: "y",
      cursor: "move",
      placeholder: "sortable-placeholder",
      helper: function (e, ui) {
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

  return roomDiv;
}

// Helper to find position
function getDragAfterElement(container, y) {
  const draggableElements = [
    ...container.querySelectorAll(".room-card:not(.dragging)"),
  ];

  return draggableElements.reduce(
    (closest, child) => {
      const box = child.getBoundingClientRect();
      const offset = y - box.top - box.height / 2;
      if (offset < 0 && offset > closest.offset) {
        return { offset: offset, element: child };
      } else {
        return closest;
      }
    },
    { offset: Number.NEGATIVE_INFINITY }
  ).element;
}

function populateExistingProducts(products) {
  try {
    const floorsContainerRooms = document.getElementById("floorsContainerRooms");
    const floorsContainerHardware = document.getElementById(
      "floorsContainerHardware"
    );
    const floorsContainerServices = document.getElementById(
      "floorsContainerServices"
    );

    if (!products || !Array.isArray(products)) return;

    // Filter out blank items that have no product name (defensive – should not exist in DB after the backend fix)
    products = products.filter(p => {
      const pname = (p.product_name || p.name || '').trim();
      return pname.length > 0;
    });

    const productsByCategory = { room: {}, hardware: {}, service: {} };
    products.forEach((product) => {
      const category = (product.category || "room").toLowerCase();
      const floorId = parseInt(product.floor_id) || 1;
      let targetCategory = "room";
      if (category === "hardware" || category === "fixing")
        targetCategory = "hardware";
      else if (category === "service") targetCategory = "service";

      if (!productsByCategory[targetCategory][floorId])
        productsByCategory[targetCategory][floorId] = [];
      productsByCategory[targetCategory][floorId].push(product);
    });

    // Rooms
    if (floorsContainerRooms) {
      Object.entries(productsByCategory.room).forEach(([floorId, roomProducts]) => {
        // Find the floor-container by its data-floor-id
        const floorCard = floorsContainerRooms.querySelector(`.floor-container[data-floor-id="${floorId}"]`);

        if (floorCard) {
          const roomsDiv = floorCard.querySelector(".rooms");
          if (roomsDiv) {
            const productsByRoom = {};
            roomProducts.forEach((product) => {
              const roomName = product.room_name || "Room 1";
              if (!productsByRoom[roomName]) productsByRoom[roomName] = [];
              productsByRoom[roomName].push(product);
            });
            Object.entries(productsByRoom).forEach(([roomName, products]) => {
              const roomDiv = findOrCreateRoom(roomsDiv, roomName);
              if (!roomDiv) return;
              const targetTable = roomDiv.querySelector("tbody");
              if (targetTable)
                products.forEach((p) => addExistingProductRow(targetTable, p));
            });
          }
        }
      });
    }

    // Hardware & Services
    const handleOther = (cat, container) => {
      if (!container) return;
      Object.entries(productsByCategory[cat]).forEach(([floorId, items]) => {
        const card = container.querySelector(`.floor-container[data-floor-id="${floorId}"]`);
        if (card) {
          const tbody = card.querySelector("tbody");
          if (tbody) items.forEach((p) => addExistingProductRow(tbody, p));
        }
      });
    };
    handleOther("hardware", floorsContainerHardware);
    handleOther("service", floorsContainerServices);

    // Update Sidebar Badge
    const badge = document.getElementById("roomCountBadge");
    if (badge) badge.textContent = document.querySelectorAll(".room-card").length;

    // Refresh Summaries
    if (typeof generateEstimateSummary === 'function') generateEstimateSummary();
    if (typeof generateRoomSummary === 'function') generateRoomSummary();

  } catch (e) {
    console.error("Error populating products:", e);
  }
}
