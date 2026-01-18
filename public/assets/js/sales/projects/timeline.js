// Timeline JavaScript
document.addEventListener("DOMContentLoaded", function () {
  if (typeof bootstrap !== "undefined") {
    window.loadStepIntoForm = function (step) {
      document.getElementById("form_step_id").value = step.id;
      document.getElementById("current_action_name").innerText = step.step_name;
      document.getElementById("current_action_stage").innerText =
        step.stage_label;
      document.getElementById("form_date").value =
        step.rescheduled_date || step.planned_date;
      document.getElementById("form_status").value = step.status;
      document.getElementById("form_moms").value = step.moms || "";
      document.getElementById("form_comments").value =
        step.delay_comments || "";
      document.getElementById("form_payment_stage").value =
        step.stage_number || "";

      // File requirements handling
      const uploadSection = document.getElementById("upload_form_section");
      const div2d = document.getElementById("div_file_2d");
      const div3d = document.getElementById("div_file_3d");
      const divML = document.getElementById("div_file_material_list");

      let showUpload = false;

      if (step.requires_2d == 1) {
        div2d.style.display = "block";
        showUpload = true;
        document.getElementById("exist_file_2d").innerHTML = step.file_2d
          ? `<a href="${window.BASE_PATH}/public/uploads/projects/${step.file_2d}" target="_blank" class="text-info x-small">View existing 2D</a>`
          : "";
      } else {
        div2d.style.display = "none";
      }

      if (step.requires_3d == 1) {
        div3d.style.display = "block";
        showUpload = true;
        document.getElementById("exist_file_3d").innerHTML = step.file_3d
          ? `<a href="${window.BASE_PATH}/public/uploads/projects/${step.file_3d}" target="_blank" class="text-info x-small">View existing 3D</a>`
          : "";
      } else {
        div3d.style.display = "none";
      }

      if (step.requires_material_list == 1) {
        divML.style.display = "block";
        showUpload = true;
        document.getElementById("exist_file_material_list").innerHTML =
          step.file_material_list
            ? `<a href="${window.BASE_PATH}/public/uploads/projects/${step.file_material_list}" target="_blank" class="text-info x-small">View existing ML</a>`
            : "";
      } else {
        divML.style.display = "none";
      }

      uploadSection.style.display = showUpload ? "block" : "none";

      // Payment handling
      const isPayment =
        step.payment_percentage > 0 || step.step_name.includes("Booking");
      const paymentSection = document.getElementById("payment_form_section");
      const isPaidCheck = document.getElementById("form_is_paid");
      const paidAmountInput = document.getElementById("form_paid_amount");
      const paymentDateWrapper = document.getElementById(
        "form_payment_date_wrapper",
      );
      const paymentDateInput = document.getElementById("form_payment_date");

      if (isPayment) {
        paymentSection.style.display = "block";
        isPaidCheck.checked = step.is_paid == 1;
        paidAmountInput.value =
          step.is_paid == 1 && step.paid_amount
            ? step.paid_amount
            : step.expected_amount;
        paymentDateInput.value =
          step.payment_date || new Date().toISOString().split("T")[0];
        paymentDateWrapper.style.display = step.is_paid == 1 ? "flex" : "none";

        // Update expected display in payment section
        paymentSection.querySelector(".fw-bold.text-dark").innerText =
          "₹" + parseFloat(step.expected_amount).toLocaleString("en-IN");
      } else {
        paymentSection.style.display = "none";
      }

      // Scroll to top of timeline for visibility
      document.getElementById("timeline-display-area").scrollIntoView({
        behavior: "smooth",
      });
    };

    window.skipCurrentStep = function () {
      if (!confirm("Are you sure you want to skip this step?")) return;
      document.getElementById("form_status").value = "skipped";
      const updateForm = document.getElementById("timelineUpdateForm");
      const submitEvent = new Event("submit", {
        cancelable: true,
      });
      updateForm.dispatchEvent(submitEvent);
    };

    // Toggle payment date in form
    const isPaidCheck = document.getElementById("form_is_paid");
    if (isPaidCheck) {
      isPaidCheck.addEventListener("change", function () {
        document.getElementById("form_payment_date_wrapper").style.display =
          this.checked ? "flex" : "none";
      });
    }

    const updateForm = document.getElementById("timelineUpdateForm");
    if (updateForm) {
      updateForm.addEventListener("submit", function (e) {
        e.preventDefault();
        const btn = document.getElementById("form_submit_btn");
        btn.disabled = true;
        btn.innerHTML =
          '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

        const formData = new FormData(this);
        fetch(window.BASE_PATH + "/estimates/update-timeline-date", {
          method: "POST",
          body: formData,
        })
          .then((r) => r.json())
          .then((data) => {
            if (data.success) {
              location.reload();
            } else {
              alert(data.message || "Failed to update step details");
              btn.disabled = false;
              btn.innerHTML = "Update Step";
            }
          })
          .catch((err) => {
            console.error(err);
            btn.disabled = false;
            btn.innerHTML = "Update Step";
          });
      });
    }

    window.switchTimelineEstimate = function (estimateId) {
      const projectId = window.PROJECT_ID;
      fetch(window.BASE_PATH + "/api/project/mark-estimate-current", {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
        },
        body: `estimate_id=${estimateId}&project_id=${projectId}`,
      })
        .then((r) => r.json())
        .then((data) => {
          if (data.success) {
            location.reload();
          } else {
            alert("Failed to switch estimate.");
          }
        })
        .catch((e) => console.error(e));
    };

    window.generateTimelinePreview = function () {
      const displayArea = document.getElementById("timeline-display-area");
      const editArea = document.getElementById("timeline-edit-area");
      const tableBody = document.querySelector("#proposed-steps-table tbody");

      tableBody.innerHTML =
        '<tr><td colspan="3" class="text-center py-4"><span class="spinner-border spinner-border-sm text-primary me-2"></span> Calculating...</td></tr>';
      displayArea.style.display = "none";
      editArea.style.display = "block";

      fetch(
        window.BASE_PATH +
          "/api/project/generate-timeline?project_id=" +
          window.PROJECT_ID,
        {
          method: "POST",
        },
      )
        .then((r) => r.json())
        .then((data) => {
          if (data.success) {
            renderProposedSteps(data.steps);
          } else {
            alert("Failed to generate preview.");
            cancelTimelinePreview();
          }
        })
        .catch((err) => {
          console.error(err);
          alert("Error calculating timeline.");
          cancelTimelinePreview();
        });
    };

    function renderProposedSteps(steps) {
      const tableBody = document.querySelector("#proposed-steps-table tbody");
      tableBody.innerHTML = "";

      let currentStage = 0;
      steps.forEach((step, index) => {
        if (currentStage !== step.stage_number) {
          currentStage = step.stage_number;
          const headerTr = document.createElement("tr");
          headerTr.className = "table-light";
          headerTr.innerHTML = `<td colspan="3" class="fw-bold small text-uppercase ps-4">${step.stage_label}</td>`;
          tableBody.appendChild(headerTr);
        }

        const tr = document.createElement("tr");
        tr.innerHTML = `
                    <td class="ps-4">
                        <div class="fw-semibold">${step.step_name}</div>
                        <input type="hidden" class="step-id-input" value="${step.step_id}">
                    </td>
                    <td>
                        <input type="date" class="form-control form-control-sm planned-date-input" value="${step.planned_date}">
                    </td>
                    <td class="text-end pe-4">
                        <button class="btn btn-xs btn-outline-danger border-0" onclick="this.closest('tr').remove()" title="Skip Step"><i class="bi bi-trash"></i></button>
                    </td>
                `;
        tableBody.appendChild(tr);
      });
    }

    window.cancelTimelinePreview = function () {
      document.getElementById("timeline-display-area").style.display = "block";
      document.getElementById("timeline-edit-area").style.display = "none";
    };

    window.saveTimelineSteps = function () {
      const btn = document.getElementById("save-timeline-btn");
      btn.disabled = true;
      btn.innerHTML =
        '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

      const steps = [];
      document
        .querySelectorAll("#proposed-steps-table tbody tr:not(.table-light)")
        .forEach((tr) => {
          steps.push({
            step_id: tr.querySelector(".step-id-input").value,
            planned_date: tr.querySelector(".planned-date-input").value,
          });
        });

      const formData = new FormData();
      formData.append("project_id", window.PROJECT_ID);
      steps.forEach((s, i) => {
        formData.append(`steps[${i}][step_id]`, s.step_id);
        formData.append(`steps[${i}][planned_date]`, s.planned_date);
      });

      fetch(window.BASE_PATH + "/api/project/save-timeline-steps", {
        method: "POST",
        body: formData,
      })
        .then((r) => r.json())
        .then((data) => {
          if (data.success) {
            const url = new URL(window.location.href);
            url.searchParams.delete("generate_timeline");
            window.location.href = url.toString();
          } else {
            alert(data.message || "Error saving timeline");
            btn.disabled = false;
            btn.innerHTML =
              '<i class="bi bi-check-circle me-1"></i> Confirm & Save Timeline';
          }
        })
        .catch((e) => {
          console.error(e);
          alert("An unexpected error occurred.");
          btn.disabled = false;
          btn.innerHTML =
            '<i class="bi bi-check-circle me-1"></i> Confirm & Save Timeline';
        });
    };
    const urlParams = new URLSearchParams(window.location.search);
    const noTimelineElement = document.querySelector(
      "#timeline-display-area .alert-info",
    );
    if (urlParams.get("generate_timeline") === "1" && noTimelineElement) {
      // Switch to timeline tab first
      const tabBtn = document.querySelector('[data-bs-target="#timeline"]');
      if (tabBtn) {
        tabBtn.click();
        setTimeout(() => window.generateTimelinePreview(), 300);
      }
    }
  }
});
