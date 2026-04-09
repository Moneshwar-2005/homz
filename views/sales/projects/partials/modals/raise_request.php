<?php
$modalConfig = [
    'id'    => 'raiseRequestModal',
    'title' => '<i class="bi bi-megaphone-fill me-2 text-warning"></i> Raise Special Request',
    'size'  => 'modal-xl modal-dialog-centered',
    'form'  => ['id' => 'raiseRequestEstimateForm', 'action' => BASE_PATH . '/api/project/raise-request', 'method' => 'POST', 'ajax' => true]
];

ob_start(); ?>
<input type="hidden" name="customer_id" id="rr_customer_id">
<input type="hidden" name="estimate_token" id="rr_estimate_token">
<input type="hidden" name="estimate_id" id="rr_estimate_id">

<div class="row g-0 m-n3">
    <!-- Left Column: Summary -->
    <div class="col-lg-4 border-end bg-light bg-opacity-50 p-4">
        <h6 class="text-uppercase text-muted fw-bold small mb-4 letter-spacing-1">Estimate Summary</h6>
        
        <div class="mb-4">
            <div class="d-flex justify-content-between mb-2"><span class="small text-muted">Net Value</span><span class="fw-bold text-dark" id="rr_net_val">-</span></div>
            <div class="d-flex justify-content-between mb-2"><span class="small text-muted">GST (18%)</span><span class="fw-bold text-dark" id="rr_gst_val">-</span></div>
            <hr class="my-2">
            <div class="d-flex justify-content-between mb-0"><span class="small fw-bold">Total Cost</span><span class="h5 fw-bold text-primary mb-0" id="rr_total_cost_val">-</span></div>
        </div>

        <h6 class="text-uppercase text-muted fw-bold small mb-3 mt-5 letter-spacing-1">Current Discounts</h6>
        <div class="p-3 bg-white rounded-3 border shadow-sm">
            <div class="d-flex justify-content-between mb-2"><span class="x-small text-muted">Additional (RM/BH/Base)</span><span class="badge bg-light text-dark border x-small" id="rr_add_disc">0%</span></div>
            <div class="d-flex justify-content-between mb-2"><span class="x-small text-muted">Special Discount</span><span class="badge bg-light text-dark border x-small" id="rr_spec_disc">0%</span></div>
            <div class="d-flex justify-content-between mb-2"><span class="x-small text-muted">Festive</span><span class="badge bg-light text-dark border x-small" id="rr_festive_disc">0%</span></div>
            <hr class="my-2">
            <div class="d-flex justify-content-between"><span class="small fw-bold">Total Discount</span><span class="small fw-bold text-success" id="rr_total_disc_val">0%</span></div>
        </div>
    </div>

    <!-- Right Column: Requests -->
    <div class="col-lg-8 p-4">
        <p class="small text-muted mb-4">Select the requests you want to submit and provide reasons for them.</p>

        <!-- Special Discount -->
        <div class="mb-4 rr-category-row border-bottom pb-3">
            <div class="form-check mb-2">
                <input class="form-check-input rr-type-cb" type="checkbox" name="request_types[]" value="special_discount" id="rr_check_special_disc" onchange="toggleRRReason(this)">
                <label class="form-check-label fw-bold h6 mb-0 text-dark" for="rr_check_special_disc">Request Special Discount</label>
                <div class="text-muted x-small mt-1">Submit a request for an additional special discount on this estimate.</div>
            </div>
            <div class="reason-box d-none mt-2">
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">Requested Special Discount (%)</label>
                    <select name="requested_value_special_discount" class="form-select border shadow-none">
                        <option value="1">1%</option>
                        <option value="2">2%</option>
                        <option value="3">3%</option>
                        <option value="4">4%</option>
                        <option value="5">5%</option>
                    </select>
                </div>
                <label class="form-label small fw-bold text-muted">Reason</label>
                <textarea class="form-control border shadow-none" name="reason_special_discount" rows="2" placeholder="Explain why this special discount is needed..."></textarea>
            </div>
        </div>

        <!-- Complimentary -->
        <div class="mb-4 rr-category-row border-bottom pb-3">
            <div class="form-check mb-2">
                <input class="form-check-input rr-type-cb" type="checkbox" name="request_types[]" value="complimentary" id="rr_check_complimentary_est" onchange="toggleRRReason(this)">
                <label class="form-check-label fw-bold h6 mb-0 text-dark" for="rr_check_complimentary_est">Request Complimentary Items</label>
                <div class="text-muted x-small mt-1">Request approval for free/complimentary items for this customer.</div>
            </div>
            <div class="reason-box d-none mt-2">
                <textarea class="form-control border shadow-none" name="reason_complimentary" rows="3" placeholder="List the items requested as complimentary..."></textarea>
            </div>
        </div>

        <!-- Branch Head Additional Discount -->
        <div class="mb-4 rr-category-row">
            <div class="form-check mb-2">
                <input class="form-check-input rr-type-cb" type="checkbox" name="request_types[]" value="branch_head_discount" id="rr_check_bh_disc" onchange="toggleRRReason(this)">
                <label class="form-check-label fw-bold h6 mb-0 text-dark" for="rr_check_bh_disc">Additional Discount (Branch Head)</label>
                <div class="text-muted x-small mt-1">Request a discount that exceeds the standard limits.</div>
            </div>
            <div class="reason-box d-none mt-2">
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">Requested Branch Additional (%)</label>
                    <select name="requested_value_branch_head_discount" class="form-select border shadow-none">
                        <option value="1">1%</option>
                        <option value="2">2%</option>
                    </select>
                </div>
                <label class="form-label small fw-bold text-muted">Reason</label>
                <textarea class="form-control border shadow-none" name="reason_branch_head_discount" rows="2" placeholder="Provide justification for branch head approval..."></textarea>
            </div>
        </div>
    </div>
</div>
<?php $modalBody = ob_get_clean(); ?>

<?php ob_start(); ?>
<button type="button" class="btn btn-secondary px-4 me-2" data-bs-dismiss="modal">Cancel</button>
<button type="button" class="btn btn-warning px-4 fw-bold rr-submit-btn">Submit Request</button>
<?php $modalFooter = ob_get_clean(); ?>

<?php include __DIR__ . '/../../../../components/modal.php'; ?>

<script>
    (function() {
        // Toggle Function (Global scope for onchange compatibility)
        window.toggleRRReason = function(cb) {
            const row = cb.closest('.rr-category-row');
            if (!row) return;
            const box = row.querySelector('.reason-box');
            if (!box) return;
            const area = box.querySelector('textarea');
            
            if (cb.checked) {
                box.classList.remove('d-none');
                if (area) {
                    area.setAttribute('required', 'true');
                    area.focus();
                }
            } else {
                box.classList.add('d-none');
                if (area) {
                    area.removeAttribute('required');
                    area.value = '';
                }
            }
        };

        // Core Modal Opener
        window.raiseRequestModal = function(e) {
            const modalEl = document.getElementById('raiseRequestModal');
            if (!modalEl) return;
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

            // Populate Hidden Fields
            document.getElementById('rr_customer_id').value = e.customer_id;
            document.getElementById('rr_estimate_token').value = e.token;
            document.getElementById('rr_estimate_id').value = e.id;

            // Calculations
            const addl = parseFloat(e.additional_discount) || 0;
            const rm = parseFloat(e.rm_additional_discount) || 0;
            const branch = parseFloat(e.branch_additional_discount) || 0;
            const special = parseFloat(e.special_discount) || 0;
            const festive = parseFloat(e.festive_discount) || 0;
            const totalDisc = addl + rm + branch + special + festive;

            const projectCost = parseFloat(e.project_cost) || 0;
            const gstP = parseFloat(e.gst_percentage) || 18;
            const gst = (projectCost * gstP) / 100;
            const totalCost = projectCost + gst;

            // Update Summary Panel
            const el = (id) => document.getElementById(id);
            if (el('rr_net_val')) el('rr_net_val').textContent = '₹' + projectCost.toLocaleString('en-IN');
            if (el('rr_gst_val')) el('rr_gst_val').textContent = '₹' + gst.toLocaleString('en-IN');
            if (el('rr_total_cost_val')) el('rr_total_cost_val').textContent = '₹' + totalCost.toLocaleString('en-IN');
            
            if (el('rr_add_disc')) el('rr_add_disc').textContent = (addl + rm + branch) + '%';
            if (el('rr_spec_disc')) el('rr_spec_disc').textContent = special + '%';
            if (el('rr_festive_disc')) el('rr_festive_disc').textContent = festive + '%';
            if (el('rr_total_disc_val')) el('rr_total_disc_val').textContent = totalDisc + '%';

            // Reset Form State
            const form = modalEl.querySelector('form');
            if (form) {
                form.reset();
                form.querySelectorAll('.reason-box').forEach(b => b.classList.add('d-none'));
            }

            modal.show();

            // Initialize Submit Event once
            const submitBtn = modalEl.querySelector('.rr-submit-btn');
            if (form && submitBtn && !submitBtn.dataset.rrSubmitBound) {
                submitBtn.onclick = function(ev) {
                    ev.preventDefault();
                    
                    // Basic validation
                    if (!form.reportValidity()) return;

                    if (form.querySelectorAll('input[name="request_types[]"]:checked').length === 0) {
                        alert("Please select at least one request type.");
                        return;
                    }

                    const orgText = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Submitting...';
                    submitBtn.disabled = true;

                    fetch(form.action, { method: 'POST', body: new FormData(form) })
                        .then(r => r.json())
                        .then(res => {
                            if (res.success) {
                                alert('Request submitted successfully!');
                                bootstrap.Modal.getInstance(modalEl).hide();
                                location.reload();
                            } else {
                                alert(res.message || res.error || 'Error submitting request.');
                            }
                        })
                        .catch(e => { console.error(e); alert('Network error occurred.'); })
                        .finally(() => {
                            submitBtn.innerHTML = orgText;
                            submitBtn.disabled = false;
                        });
                };
                submitBtn.dataset.rrSubmitBound = '1';
            }
        };
    })();
</script>