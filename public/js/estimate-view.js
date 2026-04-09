/**
 * ERP v2 Estimate View JavaScript
 */

function openDiscountModal(label, currentValue, fieldKey, customerId) {
  const modalEl = document.getElementById("editDiscountModal");
  if (!modalEl) return;

  const modal = new bootstrap.Modal(modalEl);
  document.getElementById("editDiscountModalLabel").textContent = "Edit " + label;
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
    maxValue = 5;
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

      fetch(`${window.BASE_PATH}/estimates/update-complimentaries`, {
        method: "POST",
        body: formData,
      })
        .then((r) => r.json())
        .then((data) => {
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

// ACTIVITY LOG HANDLING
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

function toggleLock(type, locked) {
    const estimateId = window.ESTIMATE_DATA?.id;
    if (!estimateId) return;

    // Show loading state on the button
    const btn = event.currentTarget;
    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>';

    const fd = new FormData();
    fd.append('estimate_id', estimateId);
    fd.append('type', type);
    fd.append('locked', locked);

    fetch(window.BASE_PATH + '/estimates/toggle-lock', {
        method: 'POST',
        body: fd
    })
    .then(r => r.json())
    .then(res => {
        btn.disabled = false;
        btn.innerHTML = originalHtml;
        
        if (res.success) {
            const isLocked = locked == 1;
            if (type === 'discount') {
                btn.className = `btn btn-sm ${isLocked ? 'btn-danger' : 'btn-outline-dark'} rounded-pill px-3 x-small`;
                btn.innerHTML = `<i class="bi bi-${isLocked ? 'lock-fill' : 'unlock'} me-1"></i> ${isLocked ? 'Unlock Discounts' : 'Lock Discounts'}`;
                btn.setAttribute('onclick', `toggleLock('discount', ${isLocked ? 0 : 1})`);
            } else {
                const icon = btn.querySelector('i.bi');
                if (icon) icon.className = `bi bi-${isLocked ? 'lock-fill' : 'unlock'}`;
                btn.className = `btn btn-link btn-sm p-0 ms-2 text-${isLocked ? 'danger' : 'muted'} align-baseline`;
                btn.setAttribute('onclick', `toggleLock('${type}', ${isLocked ? 0 : 1})`);
                btn.setAttribute('title', isLocked ? 'Unlock' : 'Lock');
            }
            if (typeof showToast === 'function') showToast('Success', 'Lock status updated', 'success');
        } else {
            alert(res.message || 'Error toggling lock');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = originalHtml;
        console.error(err);
    });
}
