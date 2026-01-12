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

  const accordion = document.createElement("div");
  accordion.className = "accordion";
  accordion.id = "previewAccordion";

  sections.forEach((section) => {
    const accordionItem = document.createElement("div");
    accordionItem.className = "accordion-item";
    const collapseId = `collapse-${section.id}`;
    accordionItem.innerHTML = `
            <h2 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#${collapseId}">${section.title}</button></h2>
            <div id="${collapseId}" class="accordion-collapse collapse show"><div class="accordion-body"></div></div>
        `;
    const body = accordionItem.querySelector(".accordion-body");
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
    accordion.appendChild(accordionItem);
  });

  previewContainer.appendChild(accordion);
  const t = document.createElement("div");
  t.className = "alert bg-secondary text-end text-white mt-3 fw-bold";
  t.textContent = `Grand Total: ${grandTotal.toLocaleString("en-IN", {
    minimumFractionDigits: 2,
  })}`;
  previewContainer.appendChild(t);
}
