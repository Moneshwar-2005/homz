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

  row.innerHTML = `            
        <td class="align-middle"><i class="bi bi-grip-vertical text-muted"></i></td>
        <td>
            <div class="prod-details">
                <div class="prod-name">${product.product_name || product.name || ""}</div>
                <div class="prod-desc">${product.product_description || product.description || ""}</div>
                ${product.note ? `<div class="small text-muted mt-1 fst-italic"><i class="bi bi-sticky"></i> ${product.note}</div>` : ''}
                <div class="prod-meta">
                    ${product.finish ? `<span class="prod-badge">${product.finish}</span>` : ''}
                </div>
            </div>
        </td>
        <td>
            <div class="prod-measure">Area: ${area}</div>
            ${product.dimensions ? `<span class="prod-dim">${product.dimensions}</span>` : ''}
        </td>
        <td class="prod-price-box">
            <div class="prod-final-price">₹${offerPrice.toFixed(2)}</div>
            <div class="prod-rate-info">
                 ${actualPrice > offerPrice ? `<span class="prod-old-price">₹${actualPrice.toFixed(2)}</span>` : ''}
                 <div>Rate: ₹${rate.toFixed(2)} ${discount > 0 ? `(-${discount}%)` : ''}</div>
            </div>
        </td>
        <td class="text-center">
            <button class="action-btn btn-edit edit-row me-1" title="Edit Product">
                <i class="bi bi-pencil-fill" style="font-size: 0.8rem;"></i>
            </button>
            <button class="action-btn btn-delete delete-row" title="Delete Product">
                <i class="bi bi-trash-fill" style="font-size: 0.8rem;"></i>
            </button>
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
    category: product.category,
  }));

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

  tbody.appendChild(row);
}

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
                <input type="text" class="form-control form-control-sm room-name" style="max-width: 250px;" placeholder="Room Name" value="${roomName}">
            </div>
            <button class="btn btn-sm btn-outline-danger delete-room border-0" title="Delete Room"><i class="bi bi-trash"></i></button>
        </div>
        <div class="room-content">
            <div class="card-body p-0">
                <table class="table-modern">
                    <thead>${addTableHeaders()}</thead>
                    <tbody class="products"></tbody>
                </table>
                <div class="p-2 text-center border-top">
                    <button type="button" class="btn btn-sm btn-outline-dark add-product w-100" data-type="room">
                        <i class="bi bi-plus-circle"></i> Add Product
                    </button>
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

            // Main Content Sync
            const roomCard = document.getElementById(draggable.dataset.targetId);
            const contentContainer = roomCard.parentElement; // .rooms

            if (afterElement == null) {
              contentContainer.appendChild(roomCard);
            } else {
              const afterCard = document.getElementById(afterElement.dataset.targetId);
              contentContainer.insertBefore(roomCard, afterCard);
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
