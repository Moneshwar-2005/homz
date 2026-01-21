// QC Dashboard JavaScript
document.addEventListener("DOMContentLoaded", function () {
  loadPendingEstimates();

  // Tab change event
  document
    .querySelectorAll('#qcTabs button[data-bs-toggle="tab"]')
    .forEach((tab) => {
      tab.addEventListener("shown.bs.tab", function (e) {
        const target = e.target.getAttribute("data-bs-target");
        if (target === "#pending") loadPendingEstimates();
        else if (target === "#in-progress") loadInProgressEstimates();
        else if (target === "#approved") loadApprovedEstimates();
        else if (target === "#rejected") loadRejectedEstimates();
      });
    });
});

function loadPendingEstimates() {
  fetch(window.BASE_PATH + "/api/qc/pending-estimates")
    .then((r) => r.json())
    .then((data) => {
      if (data.success) {
        const pending = data.data.filter((e) => e.qc_status === "sent_to_qc");
        renderEstimatesTable(pending, "pending-estimates-table", "pending");
      }
    })
    .catch((err) => console.error(err));
}

function loadInProgressEstimates() {
  fetch(window.BASE_PATH + "/api/qc/pending-estimates")
    .then((r) => r.json())
    .then((data) => {
      if (data.success) {
        const inProgress = data.data.filter(
          (e) => e.qc_status === "qc_in_progress",
        );
        renderEstimatesTable(
          inProgress,
          "in-progress-estimates-table",
          "in-progress",
        );
      }
    })
    .catch((err) => console.error(err));
}

function loadApprovedEstimates() {
  // TODO: Implement approved estimates loading
  document.getElementById("approved-estimates-table").innerHTML =
    '<p class="text-center text-muted py-4">No approved estimates</p>';
}

function loadRejectedEstimates() {
  fetch(window.BASE_PATH + "/api/qc/pending-estimates")
    .then((r) => r.json())
    .then((data) => {
      if (data.success) {
        const rejected = data.data.filter((e) => e.qc_status === "qc_rejected");
        renderEstimatesTable(rejected, "rejected-estimates-table", "rejected");
      }
    })
    .catch((err) => console.error(err));
}

function renderEstimatesTable(estimates, containerId, status) {
  const container = document.getElementById(containerId);

  if (estimates.length === 0) {
    container.innerHTML =
      '<p class="text-center text-muted py-4">No estimates found</p>';
    return;
  }

  let html = `
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Estimate #</th>
                        <th>Client</th>
                        <th>Project</th>
                        <th>Designer</th>
                        <th>Sent Date</th>
                        ${status === "in-progress" || status === "rejected" ? "<th>QC Member</th>" : ""}
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
    `;

  estimates.forEach((est) => {
    const sentDate = est.created_at
      ? new Date(est.created_at).toLocaleDateString()
      : "-";
    html += `
            <tr>
                <td><span class="badge bg-primary">${est.quote_reference || est.id}</span></td>
                <td>${est.client_name || "-"}</td>
                <td>${est.project_name || "-"}</td>
                <td>${est.designer_name || "-"}</td>
                <td>${sentDate}</td>
                ${status === "in-progress" || status === "rejected" ? `<td>${est.qc_member_name || "-"}</td>` : ""}
                <td>
                    ${getActionButtons(est, status)}
                </td>
            </tr>
        `;
  });

  html += `
                </tbody>
            </table>
        </div>
    `;

  container.innerHTML = html;
}

function getActionButtons(estimate, status) {
  let buttons = `<a href="${window.BASE_PATH}/estimates/view/${estimate.token}" class="btn btn-sm btn-outline-primary" target="_blank">
        <i class="bi bi-eye"></i> View
    </a>`;

  if (status === "pending") {
    if (window.USER_PERMISSIONS.assign) {
      buttons += ` <button class="btn btn-sm btn-dark" onclick="openAssignModal(${estimate.id})">
            <i class="bi bi-person-plus"></i> Assign
        </button>`;
    }
  } else if (status === "in-progress") {
    if (window.USER_PERMISSIONS.approve || window.USER_PERMISSIONS.reject) {
      buttons += ` <button class="btn btn-sm btn-success" onclick="openApprovalModal(${estimate.id})">
            <i class="bi bi-check-circle"></i> Review
        </button>`;
    }
    if (window.USER_PERMISSIONS.assign) {
      buttons += ` <button class="btn btn-sm btn-warning" onclick="openAssignModal(${estimate.id})">
            <i class="bi bi-arrow-repeat"></i> Reassign
        </button>`;
    }
  }

  return buttons;
}

function openAssignModal(estimateId) {
  document.getElementById("assign_estimate_id").value = estimateId;
  const modal = new bootstrap.Modal(document.getElementById("qcAssignModal"));
  modal.show();
}

function openApprovalModal(estimateId) {
  document.getElementById("approval_estimate_id").value = estimateId;
  const modal = new bootstrap.Modal(document.getElementById("qcApprovalModal"));
  modal.show();
}

// Handle QC Assignment
document
  .getElementById("qcAssignForm")
  .addEventListener("submit", function (e) {
    e.preventDefault();
    const formData = new FormData(this);
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML =
      '<span class="spinner-border spinner-border-sm me-1"></span> Assigning...';

    fetch(window.BASE_PATH + "/api/qc/assign", {
      method: "POST",
      body: formData,
    })
      .then((r) => r.json())
      .then((data) => {
        if (data.success) {
          bootstrap.Modal.getInstance(
            document.getElementById("qcAssignModal"),
          ).hide();
          loadPendingEstimates();
          loadInProgressEstimates();
          alert("QC member assigned successfully");
        } else {
          alert(data.message || "Failed to assign QC member");
        }
        btn.disabled = false;
        btn.innerHTML = "Assign";
      })
      .catch((err) => {
        console.error(err);
        alert("An error occurred");
        btn.disabled = false;
        btn.innerHTML = "Assign";
      });
  });

// Handle QC Decision (Approve/Reject)
function submitQCDecision(action) {
  const estimateId = document.getElementById("approval_estimate_id").value;
  const remarks = document.querySelector(
    '#qcApprovalForm textarea[name="remarks"]',
  ).value;

  if (action === "reject" && !remarks) {
    alert("Remarks are mandatory for rejection");
    return;
  }

  const formData = new FormData();
  formData.append("estimate_id", estimateId);
  formData.append("remarks", remarks);

  const endpoint = action === "approve" ? "/api/qc/approve" : "/api/qc/reject";

  fetch(window.BASE_PATH + endpoint, {
    method: "POST",
    body: formData,
  })
    .then((r) => r.json())
    .then((data) => {
      if (data.success) {
        bootstrap.Modal.getInstance(
          document.getElementById("qcApprovalModal"),
        ).hide();
        loadInProgressEstimates();
        if (action === "approve") loadApprovedEstimates();
        else loadRejectedEstimates();
        alert(data.message);
      } else {
        alert(data.message || "Operation failed");
      }
    })
    .catch((err) => {
      console.error(err);
      alert("An error occurred");
    });
}
