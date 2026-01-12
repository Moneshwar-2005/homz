/**
 * Row and Section management for Estimate Form
 */
function addExistingProductRow(tbody, product) {
  const row = document.createElement("tr");
  row.dataset.estimateId = product.id || "";

  const actualPrice = parseFloat(product.actual_price) || 0;
  const offerPrice = parseFloat(product.offer_price) || 0;
  const rate = parseFloat(product.rate) || 0;
  const discount = parseFloat(product.discount) || 0;
  const discountedRate = parseFloat(product.discounted_rate) || 0;
  const area = parseFloat(product.area) || 0;

  row.innerHTML = `            
        <td><i class="bi bi-grip-vertical"></i></td>
        <td>${product.product_name || product.name || ""}</td>
        <td>${product.product_description || product.description || ""}</td>
        <td>${product.finish || ""}</td>
        <td>${rate.toFixed(2)}</td>
        <td>${discount}%</td>
        <td>${discountedRate.toFixed(2)}</td>
        <td>${area}</td>
        <td>${actualPrice.toFixed(2)}</td>
        <td>${offerPrice.toFixed(2)}</td>
        <td style="max-width:20px;">${product.note || ""}</td>
        <td>
            <button class="btn btn-sm btn-warning edit-row me-1" title="Edit Product">
                <i class="bi bi-pencil-square"></i>
            </button>
            <button class="btn btn-sm btn-danger delete-row" title="Delete Product">
                <i class="bi bi-trash"></i>
            </button>
        </td>
    `;

  row.dataset.productData = JSON.stringify({
    id: product.id,
    name: product.product_name || product.name,
    description: product.product_description || product.description,
    finish: product.finish,
    rate: rate,
    discount: discount,
    discounted_rate: discountedRate,
    area: area,
    note: product.note,
    category: product.category,
  });

  row.querySelector(".delete-row").addEventListener("click", (e) => {
    e.preventDefault();
    if (confirm("Delete?")) row.remove();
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

  const nextRoomNumber = existingRooms.length + 1;
  const roomDiv = document.createElement("div");
  roomDiv.className = "mb-3";
  roomDiv.dataset.roomId = nextRoomNumber;

  roomDiv.innerHTML = `
        <div class="d-flex align-items-center gap-2 mb-2">
            <input type="text" class="form-control room-name flex-grow-1" placeholder="Room ${nextRoomNumber}" value="${roomName}">
            <input type="hidden" class="room-id" value="${nextRoomNumber}">
            <button type="button" class="btn btn-outline-dark btn-sm add-product" data-type="room">
                <i class="bi bi-plus-lg"></i> Add Product
            </button>
            <button type="button" class="btn btn-danger btn-sm delete-room">
                <i class="bi bi-trash"></i> Delete Room
            </button>
        </div>
         <div class="room-error text-danger small d-none">
            Please enter a Room Name before adding a product.
        </div>
        <table class="table table-bordered align-middle">
            <thead class="table"><tr>${addTableHeaders()}</tr></thead>
            <tbody class="products"></tbody>
        </table>
    `;

  roomsDiv.appendChild(roomDiv);
  return roomDiv;
}

function populateExistingProducts(products) {
  const floorsContainerRooms = document.getElementById("floorsContainerRooms");
  const floorsContainerHardware = document.getElementById(
    "floorsContainerHardware"
  );
  const floorsContainerServices = document.getElementById(
    "floorsContainerServices"
  );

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
  Object.entries(productsByCategory.room).forEach(([floorId, roomProducts]) => {
    const floorIndex = parseInt(floorId) - 1;
    const floorCard = floorsContainerRooms.children[floorIndex];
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
          const targetTable = roomDiv.querySelector("tbody");
          if (targetTable)
            products.forEach((p) => addExistingProductRow(targetTable, p));
        });
      }
    }
  });

  // Hardware & Services
  const handleOther = (cat, container) => {
    Object.entries(productsByCategory[cat]).forEach(([floorId, items]) => {
      const card = container.children[parseInt(floorId) - 1];
      if (card) {
        const tbody = card.querySelector("tbody");
        if (tbody) items.forEach((p) => addExistingProductRow(tbody, p));
      }
    });
  };
  handleOther("hardware", floorsContainerHardware);
  handleOther("service", floorsContainerServices);
}
