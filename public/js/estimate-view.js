/**
 * ERP v2 Estimate View JavaScript
 */

function openDiscountModal(label, currentValue, fieldKey, customerId) {
  const modalEl = document.getElementById("editDiscountModal");
  if (!modalEl) return;

  const modal = new bootstrap.Modal(modalEl);
  document.getElementById("editDiscountModalLabel").textContent =
    "Edit " + label;
  document.getElementById("discountLabel").textContent = label;
  document.getElementById("discountType").value = fieldKey;
  document.getElementById("customerId").value = customerId;

  const select = document.getElementById("discountValueSelect");
  select.innerHTML = "";

  // Set maximum value based on discount type
  let maxValue = 10; // Default

  if (fieldKey === "special_discount") {
    maxValue = 5;
  } else if (fieldKey === "branch_additional_discount") {
    maxValue = 2;
  } else if (fieldKey === "rm_additional_discount") {
    maxValue = 3;
  } else if (fieldKey === "additional_discount") {
    maxValue = 5; // Default discount
  }

  for (let i = 0; i <= maxValue; i++) {
    const option = document.createElement("option");
    option.value = i;
    option.textContent = i + "%";
    if (i == currentValue) option.selected = true;
    select.appendChild(option);
  }

  modal.show();
}

function openEditRequestModal(requestId, reason) {
  const modalEl = document.getElementById("editRequestModal");
  if (!modalEl) return;

  const modal = new bootstrap.Modal(modalEl);
  document.getElementById("request_id").value = requestId;
  document.getElementById("request_reason").value = reason;
  modal.show();
}

document.addEventListener("DOMContentLoaded", () => {
  // Handle discount form submission
  const editDiscountForm = document.getElementById("editDiscountForm");
  if (editDiscountForm) {
    editDiscountForm.addEventListener("submit", function (e) {
      e.preventDefault();
      const formData = new FormData(this);

      fetch(`${window.BASE_PATH}/estimates/update-discount`, {
        method: "POST",
        body: formData,
      })
        .then((r) => r.json())
        .then((data) => {
          if (data.success) {
            location.reload();
          } else {
            const alert = document.getElementById("modalAlert");
            if (alert) {
              alert.textContent = data.message || "Failed to update";
              alert.style.display = "block";
            }
          }
        })
        .catch((err) => {
          const alert = document.getElementById("modalAlert");
          if (alert) {
            alert.textContent = "Error: " + err.message;
            alert.style.display = "block";
          }
        });
    });
  }

  // Handle complimentary form submission
  const complimentaryForm = document.getElementById("complimentaryForm");
  if (complimentaryForm) {
    complimentaryForm.addEventListener("submit", function (e) {
      e.preventDefault();
      const formData = new FormData(this);

      // Debug logging
      console.log("=== COMPLIMENTARY FORM SUBMISSION ===");
      console.log("Complimentary IDs:", formData.getAll("complimentary_ids[]"));

      // Log all apply_cash_discount values
      const cashDiscounts = {};
      for (let [key, value] of formData.entries()) {
        if (key.startsWith("apply_cash_discount")) {
          cashDiscounts[key] = value;
        }
      }
      console.log("Cash Discounts:", cashDiscounts);

      // Show alert with data
      const compIds = formData.getAll("complimentary_ids[]");
      const cashKeys = Object.keys(cashDiscounts);
      alert(
        `Sending:\nComplimentaries: ${compIds.join(", ")}\nCash Discounts: ${cashKeys.length > 0 ? cashKeys.join(", ") : "None"}`,
      );

      fetch(`${window.BASE_PATH}/estimates/update-complimentaries`, {
        method: "POST",
        body: formData,
      })
        .then((r) => r.json())
        .then((data) => {
          console.log("Response:", data);
          if (data.success) {
            location.reload();
          } else {
            alert("Failed to update complimentaries");
          }
        })
        .catch((err) => {
          console.error("Error:", err);
          alert("Network error: " + err.message);
        });
    });
  }

  // Handle request edit form submission
  const editRequestForm = document.getElementById("editRequestForm");
  if (editRequestForm) {
    editRequestForm.addEventListener("submit", function (e) {
      e.preventDefault();
      const formData = new FormData(this);

      fetch(`${window.BASE_PATH}/api/project/update-request`, {
        method: "POST",
        body: formData,
      })
        .then((r) => r.json())
        .then((data) => {
          if (data.success) {
            location.reload();
          } else {
            alert("Failed to update request");
          }
        });
    });
  }
});
