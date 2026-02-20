// Timeline JavaScript
document.addEventListener("DOMContentLoaded", function () {
  // Helper to check for bootstrap
  const bsAvailable = typeof bootstrap !== "undefined";

  window.loadStepIntoForm = function (step) {
    // Main Form Updates
    document.getElementById("form_step_id").value = step.id;

    // Clear Clean Form State
    const newMom = document.getElementById("form_new_mom_text");
    if (newMom) newMom.value = "";
    document.querySelectorAll('input[type="file"]').forEach(f => f.value = '');
    const stepName = step.step_name || ("Step #" + (step.step_order || ""));
    const nameEl = document.getElementById("current_action_name");
    if (nameEl) nameEl.innerText = stepName;

    const stageText = document.getElementById("current_action_stage_text");
    if (stageText) stageText.innerText = step.stage_label || "Unknown Stage";

    const dateVal = step.rescheduled_date || step.planned_date;
    const dateInput = document.getElementById("form_date_display");
    if (dateInput) dateInput.value = dateVal;

    const dateDisplay = document.getElementById("display_due_date_text");
    if (dateDisplay) {
      // Format date to friendly text
      const d = new Date(dateVal);
      const options = { year: 'numeric', month: 'short', day: 'numeric' };
      dateDisplay.innerText = d.toLocaleDateString('en-IN', options);
    }

    // Update Modals
    const resForm = document.getElementById("formReschedule");
    if (resForm) {
      resForm.querySelector('[name="id"]').value = step.id;
      resForm.querySelector('[name="date"]').value = dateVal;
      // Update label in modal if possible
      // (Optional: standardizes UX)
    }

    const skipForm = document.getElementById("formSkip");
    if (skipForm) {
      skipForm.querySelector('[name="id"]').value = step.id;
      skipForm.querySelector('[name="date"]').value = dateVal;
    }

    // Status logic
    const chk = document.getElementById("chk_complete_step");
    if (chk) {
      chk.checked = (step.status === 'completed');
      // Dispatch change to handle visibility
      chk.dispatchEvent(new Event('change'));
    }

    // MOM / Comments
    const commentField = document.getElementById("form_comments");
    if (commentField) commentField.value = step.delay_comments || "";

    const paymentStage = document.getElementById("form_payment_stage");
    if (paymentStage) paymentStage.value = step.stage_number || "";

    // File requirements handling
    const uploadSection = document.getElementById("upload_form_section");

    // Store requirements and existing status in dataset for validation logic
    if (uploadSection) {
      uploadSection.dataset.req2d = step.requires_2d;
      uploadSection.dataset.req3d = step.requires_3d;
      uploadSection.dataset.reqMl = step.requires_material_list;
      uploadSection.dataset.hasFile2d = step.file_2d ? '1' : '0';
      uploadSection.dataset.hasFile3d = step.file_3d ? '1' : '0';
      uploadSection.dataset.hasFileMl = step.file_material_list ? '1' : '0';

      // Always show the section as per request
      uploadSection.style.display = 'block';
    }

    // Update Indicators (Asterisks)
    const ind2d = document.getElementById('req_indicator_2d');
    const ind3d = document.getElementById('req_indicator_3d');
    const indMl = document.getElementById('req_indicator_ml');

    if (ind2d) ind2d.classList.toggle('d-none', step.requires_2d != 1);
    if (ind3d) ind3d.classList.toggle('d-none', step.requires_3d != 1);
    if (indMl) indMl.classList.toggle('d-none', step.requires_material_list != 1);

    // Update Existing File Links
    const ex2d = document.getElementById("exist_file_2d");
    if (ex2d) ex2d.innerHTML = step.file_2d ? `<a href="${window.BASE_PATH}/public/uploads/projects/${step.file_2d}" target="_blank" class="text-info x-small">View existing 2D</a>` : "";

    const ex3d = document.getElementById("exist_file_3d");
    if (ex3d) ex3d.innerHTML = step.file_3d ? `<a href="${window.BASE_PATH}/public/uploads/projects/${step.file_3d}" target="_blank" class="text-info x-small">View existing 3D</a>` : "";

    const exMl = document.getElementById("exist_file_material_list");
    if (exMl) exMl.innerHTML = step.file_material_list ? `<a href="${window.BASE_PATH}/public/uploads/projects/${step.file_material_list}" target="_blank" class="text-info x-small">View existing ML</a>` : "";

    // Payment handling
    const isPayment = step.payment_percentage > 0 || (step.step_name && step.step_name.includes("Booking"));
    const paymentSection = document.getElementById("payment_form_section");
    const isPaidCheck = document.getElementById("form_is_paid");
    const paidAmountInput = document.getElementById("form_paid_amount");
    const paymentDateWrapper = document.getElementById("form_payment_date_wrapper");
    const paymentDateInput = document.getElementById("form_payment_date");

    if (isPayment && paymentSection) {
      paymentSection.dataset.hasPayment = '1';
      paymentSection.dataset.percentage = step.payment_percentage || 0;
      paymentSection.dataset.prevPaid = step.prev_paid_sum || 0;
      paymentSection.dataset.prevPercent = step.prev_percent_sum || 0;
      paymentSection.dataset.prevFixed = step.prev_fixed_sum || 0;
      paymentSection.dataset.isInclusive = step.is_inclusive_step ? '1' : '0';
      paymentSection.dataset.isBooking = (step.step_name && step.step_name.toLowerCase().includes('booking')) ? '1' : '0';

      const isPaymentInput = document.getElementById("form_is_payment_step");
      const isPaidHidden = document.getElementById("form_is_paid_hidden");
      if (isPaymentInput) isPaymentInput.value = '1';
      if (isPaidHidden) isPaidHidden.value = '1';

      if (isPaidCheck) isPaidCheck.checked = step.is_paid == 1;
      if (paidAmountInput) paidAmountInput.value = step.is_paid == 1 && step.paid_amount ? step.paid_amount : step.expected_amount;
      if (paymentDateInput) paymentDateInput.value = step.payment_date || new Date().toISOString().split("T")[0];
      if (paymentDateWrapper) paymentDateWrapper.style.display = step.is_paid == 1 ? "flex" : "none";

      const proofInput = document.getElementById("form_payment_proof");
      if (proofInput) {
        proofInput.required = true;
        const proofLabel = proofInput.previousElementSibling;
        if (proofLabel && !proofLabel.querySelector('.text-danger')) {
          proofLabel.innerHTML += ' <span class="text-danger fw-bold">*</span>';
        }
      }

      const estSelect = document.getElementById("form_estimate_id");
      if (estSelect) estSelect.value = step.estimate_id || '';

      const expectedDisplay = paymentSection.querySelector(".fw-bold.text-dark");
      if (expectedDisplay)
        expectedDisplay.innerText = "₹" + parseFloat(step.expected_amount).toLocaleString("en-IN");
    } else if (paymentSection) {
      paymentSection.dataset.hasPayment = '0';
      const isPaymentInput = document.getElementById("form_is_payment_step");
      const isPaidHidden = document.getElementById("form_is_paid_hidden");
      if (isPaymentInput) isPaymentInput.value = '0';
      if (isPaidHidden) isPaidHidden.value = '0';

      const proofInput = document.getElementById("form_payment_proof");
      if (proofInput) {
        proofInput.required = false;
        const proofLabel = proofInput.previousElementSibling;
        if (proofLabel) {
          const star = proofLabel.querySelector('.text-danger');
          if (star) star.remove();
        }
      }
    }

    // Trigger visibility update
    if (chk) chk.dispatchEvent(new Event('change'));

    // Scroll to top
    const timelineArea = document.getElementById("timeline-display-area");
    if (timelineArea) {
      timelineArea.scrollIntoView({ behavior: "smooth" });
    }
  };

  // Skip logic handled by Modal now
  window.openSkipModal = function () {
    const modalEl = document.getElementById('skipModal');
    if (modalEl) new bootstrap.Modal(modalEl).show();
  };
  window.openRescheduleModal = function () {
    const modalEl = document.getElementById('rescheduleModal');
    if (modalEl) new bootstrap.Modal(modalEl).show();
  };

  // Toggle payment date in form
  const isPaidCheck = document.getElementById("form_is_paid");
  if (isPaidCheck) {
    isPaidCheck.addEventListener("change", function () {
      const wrapper = document.getElementById("form_payment_date_wrapper");
      if (wrapper) wrapper.style.display = this.checked ? "flex" : "none";
    });
  }

  // Refactored Payment Calculation Logic
  function calculatePaymentDetails() {
    const estInput = document.getElementById("form_estimate_id");
    const section = document.getElementById("payment_form_section");

    // Find the data-attributes. Iterate options if it was a select, but now it might be hidden input or read-only text.
    // We need to fetch the estimate details.
    // Since we removed the select, the data attributes (amount, booking, etc.) are no longer directly attached to "options".
    // We need to store these critical values in the DOM elsewhere or fetch them.

    // BEST APPROACH: Store the current estimate's critical data on the `payment_form_section` itself or the hidden input during PHP rendering.
    // However, for now, let's look at how we can retrieve the data.

    if (!estInput || !section) return;

    // Fallback: If we still have a select (in other views), use it. 
    // If it's a hidden input, we need the data.
    // The PHP view was updated to removing the Options.
    // We need to update PHP to pass the active estimate's totals as data-attributes on the HIDDEN input or the Section.

    // Let's assume we update the PHP to put data on the hidden input.
    // For now, let's use the values already on the section if available, OR relying on what we just did in PHP.

    // FIX: The PHP code in the previous step (Step 208) REMOVED the options with data-attributes.
    // We must ensure the hidden input or the wrapper has these data attributes.
    // Checking Step 208 again... 
    // <input type="hidden" name="estimate_id" ... value="...">
    // It does NOT have data-amount, data-booking.

    // I need to update PHP first to add these attributes to the hidden input.
    // BUT since I am in a JS file edit, I will write the JS assuming the attributes EXIST.
    // I will then immediately update the PHP to provide them.

    const estAmount = parseFloat(estInput.dataset.amount || 0);
    const estBooking = parseFloat(estInput.dataset.booking || 0);

    const percent = parseFloat(section.dataset.percentage || 0);
    const prevPaid = parseFloat(section.dataset.prevPaid || 0);
    const prevPercent = parseFloat(section.dataset.prevPercent || 0);
    const prevFixed = parseFloat(section.dataset.prevFixed || 0);
    const isInclusive = section.dataset.isInclusive === '1';
    const isBooking = section.dataset.isBooking === '1';

    if (estAmount > 0) {
      // 1. Calculate Base for current stage
      let base = 0;
      if (isBooking) {
        base = estBooking > 0 ? estBooking : (estAmount >= 2000000 ? 100000 : (estAmount >= 1500000 ? 50000 : 25000));
      } else {
        base = (estAmount * percent) / 100;
        if (isInclusive) {
          base = Math.max(0, base - prevFixed);
        }
      }

      // 2. Calculate Adjustment (Catch-up from previous stages)
      const prevIdeals = prevFixed + (estAmount * prevPercent) / 100;
      const adj = prevIdeals - prevPaid;
      const total = base + adj;

      // Update UI
      const paidInput = document.getElementById("form_paid_amount");

      // Auto-fill if not paid and current value is empty/zero
      const isPaidCheck = document.getElementById("form_is_paid");
      const isAlreadyPaid = isPaidCheck && isPaidCheck.checked;

      if (paidInput && !isAlreadyPaid) {
        const currentVal = parseFloat(paidInput.value) || 0;
        // If value is 0 or very close to 0 (like 0.00), and we have a calculated total > 0, update it.
        if (currentVal < 1 && total > 0) {
          paidInput.value = total.toFixed(2);
        }
      }

      const baseDisp = document.getElementById("form_base_display");
      if (baseDisp) baseDisp.innerText = "₹" + Math.round(base).toLocaleString('en-IN');

      const adjDisp = document.getElementById("form_adj_display");
      const adjLabel = document.getElementById("form_adj_label");
      const adjRow = document.getElementById("form_adj_row");
      const mathBlock = document.getElementById("form_math_breakdown");
      const fullMsg = document.getElementById("form_full_collect_msg");

      if (adjDisp) adjDisp.innerText = (adj > 0 ? "+" : "") + "₹" + Math.round(adj).toLocaleString('en-IN');
      if (adjLabel) adjLabel.innerText = adj > 0 ? "Extra Addition:" : "Adjustment:";

      if (adjRow) {
        adjRow.classList.toggle('text-danger', adj > 0);
        adjRow.classList.toggle('text-success', adj <= 0);
      }

      const hasAdj = Math.abs(adj) > 1;
      if (mathBlock) mathBlock.style.display = 'block';
      if (adjRow) adjRow.style.display = hasAdj ? 'flex' : 'none';
      if (fullMsg) fullMsg.style.display = hasAdj ? 'none' : 'block';
    }
  }

  // Hook into loadStepIntoForm
  const originalLoadStep = window.loadStepIntoForm;
  window.loadStepIntoForm = function (step) {
    originalLoadStep(step);

    // FIX: Ensure we don't accidentally clear the Contract ID if step is unlinked
    // The PHP puts the default Contract ID in the hidden field. We only overwrite if this step has a specific override.
    const estInput = document.getElementById("form_estimate_id");
    if (estInput && !step.estimate_id) {
      // If step has no estimate, we keep the default (Contract) value from PHP initialization
      // (No custom action needed, just preventing the overwrite if originalLoadStep cleared it? 
      // Wait, originalLoadStep runs first. If it cleared it, we need to revert or stop it.)
    }

    // Actually, originalLoadStep (lines 120-121) does: estSelect.value = step.estimate_id || '';
    // This CLEARS it. We need to Restore it if needed, or better yet, fix the logic inside originalLoadStep.
    // Since I cannot easily edit originalLoadStep's internal logic without replacing the whole function block,
    // I will re-fetch the default value from data attribute? No, value is gone.
    // But we can use `estInput.defaultValue`!

    if (estInput && !step.estimate_id && estInput.defaultValue) {
      estInput.value = estInput.defaultValue;
    }

    // Slight delay to ensure DOM update if needed, or run immediately
    setTimeout(calculatePaymentDetails, 50);
  };

  const estSelect = document.getElementById("form_estimate_id");
  if (estSelect) {
    if (estSelect.tagName === 'SELECT') {
      estSelect.addEventListener("change", function () {
        // Map selected option data to the input/element datasets if needed
        // Or just call the function if we update logic to read from options
        // Since we moved to hidden input, this listener is mostly legacy or for other views
      });
    }
  }

  // Trigger initial calculation if form is present
  setTimeout(calculatePaymentDetails, 100);
});

// Main form submission is handled inline in timeline.php to ensure reliability and facilitate debugging.



window.generateTimelinePreview = function () {
  const displayArea = document.getElementById("timeline-display-area");
  const editArea = document.getElementById("timeline-edit-area");
  const tableBody = document.querySelector("#proposed-steps-table tbody");

  if (tableBody) tableBody.innerHTML = '<tr><td colspan="3" class="text-center py-4"><span class="spinner-border spinner-border-sm text-primary me-2"></span> Calculating...</td></tr>';
  if (displayArea) displayArea.style.display = "none";
  if (editArea) editArea.style.display = "block";

  fetch(window.BASE_PATH + "/api/project/generate-timeline?project_id=" + window.PROJECT_ID, { method: "POST" })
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

const HOLIDAYS = [];
fetch(window.BASE_PATH + '/api/holidays')
  .then(r => r.json())
  .then(data => {
    if (data.success && Array.isArray(data.holidays)) {
      data.holidays.forEach(h => HOLIDAYS.push(h));
    }
  })
  .catch(e => console.error("Failed to load holidays", e));

function isWorkingDay(date) {
  const day = date.getDay();
  const dateString = date.toISOString().split('T')[0];
  return day !== 2 && !HOLIDAYS.includes(dateString);
}

function addWorkingDays(startDateStr, days) {
  let date = new Date(startDateStr);
  let added = 0;
  let direction = days >= 0 ? 1 : -1;
  days = Math.abs(days);

  while (added < days) {
    date.setDate(date.getDate() + direction);
    if (isWorkingDay(date)) {
      added++;
    }
  }
  return date.toISOString().split('T')[0];
}

function getWorkingDaysDiff(startDateStr, endDateStr) {
  let start = new Date(startDateStr);
  let end = new Date(endDateStr);
  if (start > end) return -getWorkingDaysDiff(endDateStr, startDateStr);

  let count = 0;
  let curr = new Date(start);
  while (curr < end) {
    curr.setDate(curr.getDate() + 1);
    if (isWorkingDay(curr)) count++;
  }
  return count;
}

function renderProposedSteps(steps) {
  const tableBody = document.querySelector("#proposed-steps-table tbody");
  if (!tableBody) return;
  tableBody.innerHTML = "";

  let currentStage = 0;
  steps.forEach((step, index) => {
    if (currentStage !== step.stage_number) {
      currentStage = step.stage_number;
      const headerTr = document.createElement("tr");
      headerTr.className = "table-light";
      headerTr.innerHTML = `<td colspan="4" class="fw-bold small text-uppercase ps-4">${step.stage_label}</td>`;
      tableBody.appendChild(headerTr);
    }

    const tr = document.createElement("tr");
    tr.setAttribute("data-index", index);
    tr.innerHTML = `
                <td class="ps-4">
                    <div class="fw-semibold">${step.step_name}</div>
                    <input type="hidden" class="step-id-input" value="${step.step_id}">
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm delay-input" min="0" value="${step.gap_days || 0}" style="width: 80px;">
                </td>
                <td>
                    <input type="date" class="form-control form-control-sm planned-date-input" value="${step.planned_date}">
                </td>
                <td class="text-end pe-4">
                    <button class="btn btn-xs btn-outline-primary border-0 me-1" onclick="addCustomStepAfter(this)" title="Add Step After"><i class="bi bi-plus-circle"></i></button>
                    <button class="btn btn-xs btn-outline-danger border-0" onclick="removeStep(this)" title="Skip Step"><i class="bi bi-trash"></i></button>
                </td>
            `;
    tableBody.appendChild(tr);
  });

  attachTimelineListeners();
}

window.removeStep = function (btn) {
  if (!confirm("Are you sure you want to remove this step?")) return;
  const row = btn.closest('tr');
  const rows = document.querySelectorAll("#proposed-steps-table tbody tr:not(.table-light)");
  const index = Array.from(rows).indexOf(row);
  row.remove();
  cascadeDates(index);
};

function attachTimelineListeners() {
  const rows = document.querySelectorAll("#proposed-steps-table tbody tr:not(.table-light)");
  rows.forEach((row, index) => {
    const delayInput = row.querySelector('.delay-input');
    const dateInput = row.querySelector('.planned-date-input');

    delayInput.addEventListener('change', function () {
      updateRowDateFromDelay(index);
      cascadeDates(index + 1);
    });
    delayInput.addEventListener('keyup', function () {
      updateRowDateFromDelay(index);
      cascadeDates(index + 1);
    });

    dateInput.addEventListener('change', function () {
      const val = this.value;
      if (val) {
        let d = new Date(val);
        if (!isWorkingDay(d)) {
          alert("Selected date is a holiday/Tuesday. Moving to next working day.");
          while (!isWorkingDay(d)) {
            d.setDate(d.getDate() + 1);
          }
          this.value = d.toISOString().split('T')[0];
        }
      }
      updateDelayFromDate(index);
      cascadeDates(index + 1);
    });
  });
}

function updateRowDateFromDelay(index) {
  const rows = document.querySelectorAll("#proposed-steps-table tbody tr:not(.table-light)");
  if (index < 0 || index >= rows.length) return;
  const row = rows[index];
  const delay = parseInt(row.querySelector('.delay-input').value) || 0;
  let baseDateStr;
  if (index === 0) {
    return;
  } else {
    const prevRow = rows[index - 1];
    baseDateStr = prevRow.querySelector('.planned-date-input').value;
  }
  if (baseDateStr) {
    const newDate = addWorkingDays(baseDateStr, delay);
    row.querySelector('.planned-date-input').value = newDate;
  }
}

function updateDelayFromDate(index) {
  const rows = document.querySelectorAll("#proposed-steps-table tbody tr:not(.table-light)");
  const row = rows[index];
  const dateStr = row.querySelector('.planned-date-input').value;
  let baseDateStr;
  if (index === 0) {
    return;
  } else {
    const prevRow = rows[index - 1];
    baseDateStr = prevRow.querySelector('.planned-date-input').value;
  }
  if (baseDateStr && dateStr) {
    const diff = getWorkingDaysDiff(baseDateStr, dateStr);
    row.querySelector('.delay-input').value = diff;
  }
}

function cascadeDates(startIndex) {
  const rows = document.querySelectorAll("#proposed-steps-table tbody tr:not(.table-light)");
  for (let i = startIndex; i < rows.length; i++) {
    updateRowDateFromDelay(i);
  }
}

window.cancelTimelinePreview = function () {
  const display = document.getElementById("timeline-display-area");
  const edit = document.getElementById("timeline-edit-area");
  if (display) display.style.display = "block";
  if (edit) edit.style.display = "none";
};

window.addCustomStep = function () {
  const rows = document.querySelectorAll("#proposed-steps-table tbody tr:not(.table-light)");
  let prevDate = new Date().toISOString().split('T')[0];
  if (rows.length > 0) {
    prevDate = rows[rows.length - 1].querySelector('.planned-date-input').value;
  }
  const newDate = addWorkingDays(prevDate, 0);
  const tableBody = document.querySelector("#proposed-steps-table tbody");
  const tr = document.createElement("tr");
  tr.className = "bg-primary bg-opacity-10";
  tr.innerHTML = `
            <td class="ps-4">
                <input type="text" class="form-control form-control-sm task-name-input fw-bold text-primary" placeholder="Enter Task Name" required>
                <input type="hidden" class="step-id-input" value="">
            </td>
            <td>
                <input type="number" class="form-control form-control-sm delay-input" min="0" value="0" style="width: 80px;">
            </td>
            <td>
                <input type="date" class="form-control form-control-sm planned-date-input" value="${newDate}">
            </td>
            <td class="text-end pe-4">
                <button class="btn btn-xs btn-outline-primary border-0 me-1" onclick="addCustomStepAfter(this)" title="Add Step After"><i class="bi bi-plus-circle"></i></button>
                <button class="btn btn-xs btn-outline-danger border-0" onclick="removeStep(this)" title="Remove Step"><i class="bi bi-trash"></i></button>
            </td>
        `;
  tableBody.appendChild(tr);
  attachTimelineListeners();
};

window.addCustomStepAfter = function (btn) {
  const currentRow = btn.closest('tr');
  const prevDate = currentRow.querySelector('.planned-date-input').value;
  const newDate = addWorkingDays(prevDate, 0);
  const newTr = document.createElement("tr");
  newTr.className = "bg-primary bg-opacity-10";
  newTr.innerHTML = `
            <td class="ps-4">
                <input type="text" class="form-control form-control-sm task-name-input fw-bold text-primary" placeholder="Enter Task Name" required>
                <input type="hidden" class="step-id-input" value="">
            </td>
            <td>
                <input type="number" class="form-control form-control-sm delay-input" min="0" value="0" style="width: 80px;">
            </td>
            <td>
                <input type="date" class="form-control form-control-sm planned-date-input" value="${newDate}">
            </td>
            <td class="text-end pe-4">
                 <button class="btn btn-xs btn-outline-primary border-0 me-1" onclick="addCustomStepAfter(this)" title="Add Step After"><i class="bi bi-plus-circle"></i></button>
                <button class="btn btn-xs btn-outline-danger border-0" onclick="removeStep(this)" title="Remove Step"><i class="bi bi-trash"></i></button>
            </td>
        `;
  currentRow.after(newTr);
  attachTimelineListeners();
  const rows = document.querySelectorAll("#proposed-steps-table tbody tr:not(.table-light)");
  const index = Array.from(rows).indexOf(newTr);
  cascadeDates(index + 1);
};

window.saveTimelineSteps = function () {
  const btn = document.getElementById("save-timeline-btn");
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

  const steps = [];
  let valid = true;
  document.querySelectorAll("#proposed-steps-table tbody tr:not(.table-light)").forEach((tr) => {
    const stepId = tr.querySelector(".step-id-input").value;
    const taskNameInput = tr.querySelector(".task-name-input");
    const taskName = taskNameInput ? taskNameInput.value.trim() : "";
    if (!stepId && !taskName) {
      valid = false;
      if (taskNameInput) taskNameInput.classList.add('is-invalid');
    }
    steps.push({
      step_id: stepId,
      task_name: taskName,
      planned_date: tr.querySelector(".planned-date-input").value,
    });
  });

  if (!valid) {
    alert("Please enter names for all custom tasks.");
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-check-circle me-1"></i> Confirm & Save Timeline';
    return;
  }

  const formData = new FormData();
  formData.append("project_id", window.PROJECT_ID);
  steps.forEach((s, i) => {
    formData.append(`steps[${i}][step_id]`, s.step_id);
    formData.append(`steps[${i}][task_name]`, s.task_name);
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
        btn.innerHTML = '<i class="bi bi-check-circle me-1"></i> Confirm & Save Timeline';
      }
    })
    .catch((e) => {
      console.error(e);
      alert("An unexpected error occurred.");
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-check-circle me-1"></i> Confirm & Save Timeline';
    });
};

const urlParams = new URLSearchParams(window.location.search);
const noTimelineElement = document.querySelector("#timeline-display-area .alert-info");
if (urlParams.get("generate_timeline") === "1" && noTimelineElement) {
  const tabBtn = document.querySelector('[data-bs-target="#timeline"]');
  if (tabBtn) {
    tabBtn.click();
    setTimeout(() => window.generateTimelinePreview(), 300);
  }
}

// MOM & Comment Modal Logic
window.openMOMs = function (trackingId) {
  const modalEl = document.getElementById('momModal');
  if (!modalEl) return;
  loadMOMs(trackingId);
  new bootstrap.Modal(modalEl).show();
};

function loadMOMs(trackingId) {
  const list = document.getElementById('mom-list');
  list.innerHTML = '<div class="text-center"><div class="spinner-border spinner-border-sm"></div> Loading...</div>';
  fetch(window.BASE_PATH + '/api/project/timeline/moms?tracking_id=' + trackingId)
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        if (data.data.length === 0) {
          list.innerHTML = '<p class="text-muted text-center">No MOMs found.</p>';
          return;
        }
        list.innerHTML = data.data.map(m => `
                        <div class="card mb-2 bg-light border-0">
                            <div class="card-body p-2">
                                 <div class="small text-muted mb-1">${m.mom_date}</div>
                                 <div style="white-space: pre-wrap;">${m.mom_text}</div>
                            </div>
                        </div>
                    `).join('');
      } else {
        list.innerHTML = '<p class="text-danger">Failed to load.</p>';
      }
    }).catch(e => {
      list.innerHTML = '<p class="text-danger">Error loading MOMs.</p>';
    });
}



window.openComments = function (trackingId) {
  const modalEl = document.getElementById('commentsModal');
  if (!modalEl) return;
  document.getElementById('comment-tracking-id').value = trackingId;
  loadComments(trackingId);
  new bootstrap.Modal(modalEl).show();
};

function loadComments(trackingId) {
  const list = document.getElementById('comments-list');
  list.innerHTML = '<div class="text-center"><div class="spinner-border spinner-border-sm"></div> Loading...</div>';
  fetch(window.BASE_PATH + '/api/project/timeline/comments?tracking_id=' + trackingId)
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        if (data.data.length === 0) {
          list.innerHTML = '<p class="text-muted text-center">No comments found.</p>';
          return;
        }
        list.innerHTML = data.data.map(c => `
                        <div class="d-flex align-items-start mb-2">
                            <div class="bg-light p-2 rounded w-100">
                                 <div style="white-space: pre-wrap;">${c.comment_text}</div>
                                 <div class="small text-muted mt-1" style="font-size: 0.75rem;">${c.created_at}</div>
                            </div>
                        </div>
                    `).join('');
      } else {
        list.innerHTML = '<p class="text-danger">Failed to load.</p>';
      }
    }).catch(e => {
      list.innerHTML = '<p class="text-danger">Error loading comments.</p>';
    });
}

const commentForm = document.getElementById('add-comment-form');
if (commentForm) {
  commentForm.addEventListener('submit', function (e) {
    e.preventDefault();
    const fd = new FormData(this);
    fetch(window.BASE_PATH + '/api/project/timeline/comment/add', {
      method: 'POST',
      body: fd
    }).then(r => r.json()).then(d => {
      if (d.success) {
        this.querySelector('textarea').value = '';
        loadComments(fd.get('tracking_id'));
      }
    });
  });
}

// Handle Main Form - Mark as Completed Toggle (Delegated)
document.addEventListener('change', function (e) {
  if (e.target && e.target.id === 'chk_complete_step') {
    const isCompleted = e.target.checked;
    const finalStatus = document.getElementById('form_final_status');
    if (finalStatus) finalStatus.value = isCompleted ? 'completed' : 'pending';

    // Visuals
    const statusCard = document.getElementById('status_card');
    const lblComplete = document.getElementById('lbl_complete_step');
    const hint = document.getElementById('chk_hint');

    if (statusCard) {
      statusCard.style.backgroundColor = isCompleted ? '#198754' : '#f8f9fa';
      statusCard.classList.toggle('text-white', isCompleted);

      // Adjust Text Colors for Contrast
      const updateColors = (selector, remove, add) => {
        statusCard.querySelectorAll(selector).forEach(el => {
          el.classList.remove(remove);
          el.classList.add(add);
        });
      };

      if (isCompleted) {
        updateColors('.text-muted', 'text-muted', 'text-white-50');
        updateColors('.text-dark', 'text-dark', 'text-white');
      } else {
        updateColors('.text-white-50', 'text-white-50', 'text-muted');
        updateColors('.text-white', 'text-white', 'text-dark');
      }
    }

    if (lblComplete) {
      lblComplete.innerText = isCompleted ? "Completed" : "In Progress";
      lblComplete.className = isCompleted ? "form-check-label fw-bold small mb-0 cursor-pointer text-white" : "form-check-label fw-bold small mb-0 cursor-pointer text-dark";
    }

    if (hint) {
      hint.innerText = isCompleted ? "Undo" : "Tap to complete";
      hint.className = isCompleted ? 'd-block small text-white-50' : 'd-none';
    }

    const uploadSection = document.getElementById('upload_form_section');
    const paymentSection = document.getElementById('payment_form_section');
    const momBlock = document.getElementById('mom_fields_block');

    if (momBlock) momBlock.style.display = 'block';

    if (uploadSection) {
      uploadSection.style.display = 'block';
      const file2d = document.getElementById('form_file_2d');
      const file3d = document.getElementById('form_file_3d');
      const fileMl = document.getElementById('form_file_material_list');

      if (file2d && file3d && fileMl) {
        const req2d = uploadSection.dataset.req2d === '1';
        const req3d = uploadSection.dataset.req3d === '1';
        const reqMl = uploadSection.dataset.reqMl === '1';
        const has2d = uploadSection.dataset.hasFile2d === '1';
        const has3d = uploadSection.dataset.hasFile3d === '1';
        const hasMl = uploadSection.dataset.hasFileMl === '1';

        if (isCompleted) {
          file2d.required = (req2d && !has2d);
          file3d.required = (req3d && !has3d);
          fileMl.required = (reqMl && !hasMl);
        } else {
          file2d.required = false;
          file3d.required = false;
          fileMl.required = false;
        }
      }
    }
    if (paymentSection) {
      paymentSection.style.display = (paymentSection.dataset.hasPayment === '1') ? 'block' : 'none';
    }

    const momInput = document.getElementById('form_new_mom_text');
    if (momInput) {
      momInput.placeholder = isCompleted ? "Completion notes (MOM Required)..." : "Update notes...";
      momInput.required = true;
    }
  }
});

// Handle Modal Submissions
function handleFormSubmit(formId, btnText) {
  const form = document.getElementById(formId);
  if (!form) return;

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    const btn = this.querySelector('button[type="submit"]');
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';
    }

    const fd = new FormData(this);
    fetch(window.BASE_PATH + "/estimates/update-timeline-date", {
      method: "POST",
      body: fd
    })
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          if (formId === 'formSkip') {
            const modalEl = document.getElementById('skipModal');
            const modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();

            const skippedId = fd.get('id');
            const row = document.querySelector(`tr[data-step-id="${skippedId}"]`);
            if (row) {
              const badge = row.querySelector('.step-status-badge');
              if (badge) {
                badge.className = 'step-status-badge badge bg-secondary rounded-pill';
                badge.innerText = 'Skipped';
              }
              let nextRow = row.nextElementSibling;
              while (nextRow) {
                if (nextRow.hasAttribute('data-step-id')) {
                  nextRow.click();
                  if (btn) { btn.disabled = false; btn.innerHTML = btnText; }
                  return;
                }
                nextRow = nextRow.nextElementSibling;
              }
            }
            const url = new URL(window.location.href);
            url.searchParams.set('tab', 'timeline');
            window.location.href = url.toString();
          } else {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', 'timeline');
            window.location.href = url.toString();
          }
        } else {
          alert(data.message || "Operation failed");
          if (btn) {
            btn.disabled = false;
            btn.innerHTML = btnText;
          }
        }
      })
      .catch(e => {
        console.error(e);
        alert("Error connecting to server");
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = btnText;
        }
      });
  });
}

handleFormSubmit('formReschedule', 'Confirm Reschedule');
handleFormSubmit('formSkip', 'Confirm Skip');

window.resetTimeline = function (projectId) {
  if (!confirm("Are you sure you want to remove ALL timeline history for this project? This cannot be undone.")) return;

  const fd = new FormData();
  fd.append('project_id', projectId);

  fetch(BASE_PATH + '/api/project/timeline/reset', {
    method: 'POST',
    body: fd
  })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        location.reload();
      } else {
        alert("Failed to reset timeline: " + (data.message || 'Unknown error'));
      }
    })
    .catch(e => {
      console.error(e);
      alert("Error connecting to server. Check console.");
    });
};

// Update Payment Calculation when estimate is changed
window.updatePaymentCalculation = function () {
  const estimateSelect = document.getElementById('form_estimate_id');
  if (!estimateSelect) return;

  const selectedOption = estimateSelect.options[estimateSelect.selectedIndex];
  const postGstValue = parseFloat(selectedOption.dataset.postGst || 0);
  const bookingAmount = parseFloat(selectedOption.dataset.booking || 0);

  // Get payment section data
  const paymentSection = document.getElementById('payment_form_section');
  if (!paymentSection) return;

  const stepPercent = parseFloat(paymentSection.dataset.percentage || 0);
  const isBooking = paymentSection.dataset.isBooking === '1';

  // Calculate milestone share based on post-GST value
  const milestoneShare = (postGstValue * stepPercent) / 100;

  // Get carry forward from the step data (this doesn't change with estimate selection)
  const carryForward = parseFloat(document.querySelector('[name="carry_forward_amount"]')?.value || 0);

  // Calculate booking deduction (only for Stage 1, non-booking steps)
  let bookingDeduction = 0;
  if (!isBooking && stepPercent > 0) {
    bookingDeduction = bookingAmount;
  }

  // Calculate target amount
  const targetAmount = Math.max(0, milestoneShare - bookingDeduction + carryForward);

  // Update the paid amount field
  const paidAmountField = document.getElementById('form_paid_amount');
  if (paidAmountField && !paidAmountField.value) {
    paidAmountField.value = targetAmount.toFixed(2);
  }

  // Update the display in calculation breakdown
  const baseDisplay = document.getElementById('form_base_display');
  if (baseDisplay) {
    baseDisplay.textContent = '₹' + targetAmount.toLocaleString('en-IN', { maximumFractionDigits: 0 });
  }
};

// Payment Date Delay Detection
const paymentDateInput = document.getElementById('form_payment_date');
if (paymentDateInput) {
  paymentDateInput.addEventListener('change', function () {
    const selectedDate = new Date(this.value);
    const plannedDate = new Date(this.dataset.plannedDate);
    const delayIndicator = document.getElementById('payment_delay_indicator');
    const isDelayedField = document.getElementById('form_is_delayed');

    if (selectedDate > plannedDate) {
      // Payment is delayed
      if (delayIndicator) delayIndicator.style.display = 'block';
      if (isDelayedField) isDelayedField.value = '1';
    } else {
      // Payment is on time or early
      if (delayIndicator) delayIndicator.style.display = 'none';
      if (isDelayedField) isDelayedField.value = '0';
    }
  });

  // Trigger on page load to check initial state
  paymentDateInput.dispatchEvent(new Event('change'));
}
