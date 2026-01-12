<?php
$modalConfig = [
    'id'    => 'raiseRequestModal',
    'title' => 'Raise Request',
    'size'  => 'modal-xl modal-dialog-centered',
    'form'  => ['action' => BASE_PATH . '/api/project/raise-request', 'method' => 'POST', 'ajax' => true]
];

ob_start(); ?>
<input type="hidden" name="customer_id" id="rr_customer_id">
<input type="hidden" name="estimate_token" id="rr_estimate_token">

<div class="row g-4">
    <!-- Summary Section (Left) -->
    <div class="col-md-5">
        <div class="border rounded p-3 h-100 bg-light-subtle">
            <h6 class="mb-3 text-uppercase text-muted small fw-bold ls-wide">Discount Summary</h6>

            <div class="d-flex justify-content-between mb-2 small">
                <span class="text-muted">Default Discount</span>
                <span class="fw-bold" id="rr_default_disc">0%</span>
            </div>
            <div class="d-flex justify-content-between mb-2 small">
                <span class="text-muted">RM Discount</span>
                <span class="fw-bold" id="rr_rm_disc">0%</span>
            </div>
            <div class="d-flex justify-content-between mb-2 small">
                <span class="text-muted">Branch Discount</span>
                <span class="fw-bold" id="rr_branch_disc">0%</span>
            </div>
            <div class="d-flex justify-content-between mb-2 small">
                <span class="text-muted">Special Discount</span>
                <span class="fw-bold" id="rr_special_disc">0%</span>
            </div>
            <div class="d-flex justify-content-between mb-2 small">
                <span class="text-muted">Festive Discount</span>
                <span class="fw-bold" id="rr_festive_disc">0%</span>
            </div>

            <div class="d-flex justify-content-between mb-2 small bg-white p-2 border rounded">
                <span class="fw-bold text-dark">Total Discount</span>
                <span class="fw-bold text-dark" id="rr_total_disc">0%</span>
            </div>

            <hr class="opacity-25 my-3">

            <div class="d-flex justify-content-between mb-2 small">
                <span class="text-muted">Final Cost</span>
                <span class="fw-bold" id="rr_final_cost">₹0</span>
            </div>
            <div class="d-flex justify-content-between mb-2 small">
                <span class="text-muted">GST</span>
                <span class="fw-bold" id="rr_gst">₹0</span>
            </div>
            <div class="d-flex justify-content-between mb-0 pt-2 border-top">
                <span class="fw-bold text-primary text-uppercase small">Total Project Cost</span>
                <span class="fw-bold text-primary h6 mb-0" id="rr_total_cost">₹0</span>
            </div>
        </div>
    </div>

    <!-- Form Section (Right) -->
    <div class="col-md-7">
        <div class="h-100 ps-md-2">
            <small class="d-block text-muted mb-3">Select the type(s) of request you wish to raise:</small>

            <!-- Special Discount -->
            <div class="card mb-3 border bg-white">
                <div class="card-body p-3">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="request_types[]" value="discount" id="rr_check_discount">
                        <label class="form-check-label fw-medium small" for="rr_check_discount">Request Special Discount</label>
                    </div>
                    <div class="reason-box ms-4" id="rr_box_discount" style="display:none;">
                        <textarea class="form-control form-control-sm" name="reason_discount" id="rr_input_discount" rows="2" placeholder="Reason for special discount..."></textarea>
                    </div>
                </div>
            </div>

            <!-- Additional Discount -->
            <div class="card mb-3 border bg-white">
                <div class="card-body p-3">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="request_types[]" value="additional_discount" id="rr_check_additional">
                        <label class="form-check-label fw-medium small" for="rr_check_additional">Request Additional Discount (Branch Head)</label>
                    </div>
                    <div class="reason-box ms-4" id="rr_box_additional" style="display:none;">
                        <textarea class="form-control form-control-sm" name="reason_additional_discount" id="rr_input_additional" rows="2" placeholder="Reason for additional discount..."></textarea>
                    </div>
                </div>
            </div>

            <!-- Complimentary -->
            <div class="card mb-0 border bg-white">
                <div class="card-body p-3">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="request_types[]" value="complimentary" id="rr_check_complimentary">
                        <label class="form-check-label fw-medium small" for="rr_check_complimentary">Request Complimentary Items</label>
                    </div>
                    <div class="reason-box ms-4" id="rr_box_complimentary" style="display:none;">
                        <textarea class="form-control form-control-sm" name="reason_complimentary" id="rr_input_complimentary" rows="2" placeholder="Reason for complimentary items..."></textarea>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
<?php $modalBody = ob_get_clean(); ?>

<?php ob_start(); ?>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
<button type="submit" class="btn btn-sm btn-dark px-4"><i class="bi bi-send me-2"></i> Submit Request</button>
<?php $modalFooter = ob_get_clean(); ?>

<?php include __DIR__ . '/../../../../components/modal.php'; ?>

<script>
    function raiseRequestModal(e) {
        const modal = new bootstrap.Modal(document.getElementById('raiseRequestModal'));

        document.getElementById('rr_customer_id').value = e.customer_id;
        document.getElementById('rr_estimate_token').value = e.token;

        const addl = parseFloat(e.additional_discount) || 0;
        const rm = parseFloat(e.rm_additional_discount) || 0;
        const branch = parseFloat(e.branch_additional_discount) || 0;
        const special = parseFloat(e.special_discount) || 0;
        const festive = parseFloat(e.festive_discount) || 0;
        const total = addl + rm + branch + special + festive;

        const projectCost = parseFloat(e.project_cost) || 0;
        const gst = parseFloat(e.gst_amount) || (projectCost * 0.18);
        const totalCost = projectCost + gst;

        document.getElementById('rr_default_disc').textContent = addl + '%';
        document.getElementById('rr_rm_disc').textContent = rm + '%';
        document.getElementById('rr_branch_disc').textContent = branch + '%';
        document.getElementById('rr_special_disc').textContent = special + '%';
        document.getElementById('rr_festive_disc').textContent = festive + '%';
        document.getElementById('rr_total_disc').textContent = total + '%';

        document.getElementById('rr_final_cost').textContent = '₹' + projectCost.toLocaleString('en-IN');
        document.getElementById('rr_gst').textContent = '₹' + gst.toLocaleString('en-IN');
        document.getElementById('rr_total_cost').textContent = '₹' + totalCost.toLocaleString('en-IN');

        document.getElementById('raiseRequestModal').querySelector('form').reset();
        document.querySelectorAll('.reason-box').forEach(el => el.style.display = 'none');

        modal.show();
    }

    document.addEventListener('DOMContentLoaded', () => {
        const toggles = [{
                check: 'rr_check_discount',
                box: 'rr_box_discount',
                input: 'rr_input_discount'
            },
            {
                check: 'rr_check_additional',
                box: 'rr_box_additional',
                input: 'rr_input_additional'
            },
            {
                check: 'rr_check_complimentary',
                box: 'rr_box_complimentary',
                input: 'rr_input_complimentary'
            }
        ];

        toggles.forEach(t => {
            const chk = document.getElementById(t.check);
            if (chk) {
                chk.addEventListener('change', function() {
                    const box = document.getElementById(t.box);
                    const inp = document.getElementById(t.input);
                    if (this.checked) {
                        box.style.display = 'block';
                        inp.setAttribute('required', 'true');
                    } else {
                        box.style.display = 'none';
                        inp.removeAttribute('required');
                        inp.value = '';
                    }
                });
            }
        });

        const form = document.getElementById('raiseRequestModal').querySelector('form');
        if (form) {
            form.onsubmit = function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                fetch(this.action, {
                        method: 'POST',
                        body: formData
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            alert('Request submitted successfully!');
                            bootstrap.Modal.getInstance(document.getElementById('raiseRequestModal')).hide();
                        } else {
                            alert('Failed to submit request.');
                        }
                    });
            };
        }
    });
</script>