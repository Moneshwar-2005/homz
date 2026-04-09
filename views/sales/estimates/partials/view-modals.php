<!-- Edit Discount Modal -->
<div class="modal fade" id="editDiscountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="editDiscountForm">
            <div class="modal-content shadow-lg border-0">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title" id="editDiscountModalLabel">Edit Discount</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="discount_type" id="discountType" />
                    <input type="hidden" name="customer_id" id="customerId" />
                    <div class="mb-3">
                        <label for="discountValue" class="form-label fw-bold" id="discountLabel"></label>
                        <select class="form-select border-dark" name="discount_value" id="discountValueSelect" required>
                            <!-- Options populated by JavaScript -->
                        </select>
                    </div>
                    <div id="modalAlert" style="display:none;" class="alert alert-danger py-2 small"></div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dark">Save changes</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Complimentary Modal -->
<div class="modal fade" id="complimentaryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form id="complimentaryForm">
            <input type="hidden" name="customer_id" value="<?= $project['id'] ?>">
            <input type="hidden" name="estimate_id" value="<?= $estimate['id'] ?>">
            <div class="modal-content shadow-lg border-0">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title">Select Complimentary Items</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <?php
                        // Create a map of complimentary_id => apply_cash_discount for quick lookup
                        $cashDiscountMap = [];
                        foreach ($projectComplimentariesDetails ?? [] as $detail) {
                            $cashDiscountMap[$detail['id']] = $detail['apply_cash_discount'] ?? 0;
                        }

                        foreach ($complimentaries as $opt):
                            $isSelected = in_array($opt['id'], $projectComplimentaries ?? []);
                            $hasCashDiscount = !empty($opt['cash_discount']) && $opt['cash_discount'] > 0;
                            $cashDiscountApplied = $cashDiscountMap[$opt['id']] ?? 0;
                        ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="card h-100 border-light shadow-sm">
                                    <div class="card-body p-3">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input complimentary-checkbox" type="checkbox"
                                                name="complimentary_ids[]"
                                                id="comp_<?= $opt['id'] ?>"
                                                value="<?= $opt['id'] ?>"
                                                data-comp-id="<?= $opt['id'] ?>"
                                                <?= $isSelected ? 'checked' : '' ?>>
                                            <label class="form-check-label fw-bold" for="comp_<?= $opt['id'] ?>">
                                                <?= htmlspecialchars($opt['name']) ?>
                                            </label>
                                        </div>
                                        <?php if ($hasCashDiscount): ?>
                                            <div class="ms-4 cash-discount-option" id="cash_option_<?= $opt['id'] ?>" style="display: <?= $isSelected ? 'block' : 'none' ?>;">
                                                <div class="form-check">
                                                    <input class="form-check-input cash-discount-checkbox" type="checkbox"
                                                        name="apply_cash_discount[<?= $opt['id'] ?>]"
                                                        id="cash_<?= $opt['id'] ?>"
                                                        value="1"
                                                        <?= $cashDiscountApplied ? 'checked' : '' ?>>
                                                    <label class="form-check-label small text-success fw-bold" for="cash_<?= $opt['id'] ?>">
                                                        <i class="bi bi-cash-coin me-1"></i> Convert to Cashback (₹<?= number_format($opt['cash_discount'], 2) ?>)
                                                    </label>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dark">Save</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Edit Request Modal -->
<div class="modal fade" id="editRequestModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="editRequestForm">
            <div class="modal-content shadow-lg border-0">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title">Edit Request</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="request_id" id="request_id">
                    <div class="mb-3">
                        <label for="request_reason" class="form-label fw-bold">Reason</label>
                        <textarea class="form-control border-dark" name="reason" id="request_reason" rows="4" required></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dark" id="btnUpdateReq">Update</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    // Show/hide cash discount option when complimentary is checked/unchecked
    document.addEventListener('DOMContentLoaded', function() {
        const complimentaryCheckboxes = document.querySelectorAll('.complimentary-checkbox');

        complimentaryCheckboxes.forEach(checkbox => {
            const compId = checkbox.getAttribute('data-comp-id');
            const cashOption = document.getElementById('cash_option_' + compId);

            // Set initial state
            if (cashOption) {
                cashOption.style.display = checkbox.checked ? 'block' : 'none';
                if (!checkbox.checked) {
                    const cashCheckbox = cashOption.querySelector('.cash-discount-checkbox');
                    if (cashCheckbox) cashCheckbox.checked = false;
                }
            }

            // Handle change
            checkbox.addEventListener('change', function() {
                if (cashOption) {
                    if (this.checked) {
                        cashOption.style.display = 'block';
                    } else {
                        cashOption.style.display = 'none';
                        const cashCheckbox = cashOption.querySelector('.cash-discount-checkbox');
                        if (cashCheckbox) cashCheckbox.checked = false;
                    }
                }
            });
        });

        // Debug form submission
        const form = document.getElementById('complimentaryForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                const formData = new FormData(this);
                console.log('=== COMPLIMENTARY FORM SUBMISSION ===');
                console.log('Complimentary IDs:', formData.getAll('complimentary_ids[]'));

                // Log all apply_cash_discount values
                for (let [key, value] of formData.entries()) {
                    if (key.startsWith('apply_cash_discount')) {
                        console.log(key + ':', value);
                    }
                }
            });
        }

        // AJAX Submission for Complimentary Form
        const compForm = document.getElementById('complimentaryForm');
        if (compForm) {
            compForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.textContent;
                
                submitBtn.disabled = true;
                submitBtn.textContent = 'Saving...';

                fetch(window.BASE_URL + '/estimates/update-complimentaries', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(res => {
                    if (res.success) {
                        if (res.estimate) {
                            window.ESTIMATE_DATA = res.estimate;
                        }
                        if (res.projectComplimentariesDetails) {
                            window.PROJECT_COMPLIMENTARIES_DETAILS = res.projectComplimentariesDetails;
                        }
                        if (typeof generateEstimateSummary === 'function') generateEstimateSummary();
                        bootstrap.Modal.getInstance(document.getElementById('complimentaryModal')).hide();
                    } else {
                        alert('Error: ' + (res.error || 'Failed to save complimentaries'));
                    }
                })
                .catch(err => {
                    console.error('Complimentary save error:', err);
                    alert('Network error occurred.');
                })
                .finally(() => {
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                });
            });
        }

        // AJAX Submission for Edit Discount Form
        const discForm = document.getElementById('editDiscountForm');
        if (discForm) {
            discForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.textContent;

                submitBtn.disabled = true;
                submitBtn.textContent = 'Saving...';

                fetch(window.BASE_URL + '/estimates/update-discount', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(res => {
                    if (res.success) {
                        if (res.estimate) {
                            window.ESTIMATE_DATA = res.estimate;
                            if (typeof generateEstimateSummary === 'function') generateEstimateSummary();
                        }
                        bootstrap.Modal.getInstance(document.getElementById('editDiscountModal')).hide();
                    } else {
                        alert('Error: ' + (res.error || 'Failed to save discount'));
                    }
                })
                .catch(err => {
                    console.error('Discount save error:', err);
                    alert('Network error occurred.');
                })
                .finally(() => {
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                });
            });
        }
    });

    /**
     * REQUEST ACTIONS
     */
    function editRequest(req) {
        document.getElementById('request_id').value = req.id || '';
        document.getElementById('request_reason').value = req.reason || '';
        
        const isPending = (req.request_status || 'pending').toLowerCase() === 'pending';
        const submitBtn = document.getElementById('btnUpdateReq');
        const reasonInput = document.getElementById('request_reason');
        const modalTitle = document.querySelector('#editRequestModal .modal-title');

        if (submitBtn) submitBtn.style.display = isPending ? 'block' : 'none';
        if (reasonInput) reasonInput.readOnly = !isPending;
        if (modalTitle) modalTitle.textContent = isPending ? 'Edit Request' : 'View Request';

        const modal = new bootstrap.Modal(document.getElementById('editRequestModal'));
        modal.show();
    }

    const editReqForm = document.getElementById('editRequestForm');
    if (editReqForm) {
        editReqForm.onsubmit = function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.disabled = true;

            fetch(window.BASE_URL + '/api/project/update-request', {
                    method: 'POST',
                    body: formData
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Failed to update request');
                    }
                })
                .finally(() => {
                    submitBtn.disabled = false;
                });
        };
    }

    function deleteRequest(id) {
        if (!confirm('Are you sure you want to delete this request?')) return;

        const formData = new FormData();
        formData.append('id', id);

        fetch(window.BASE_URL + '/api/project/delete-request', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Failed to delete request. It might have been approved/rejected or you do not have permission.');
                }
            });
    }
</script>

<!-- Activity Log Offcanvas -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="activityLogOffcanvas" aria-labelledby="activityLogOffcanvasLabel"
    style="width: 400px;">
    <div class="offcanvas-header border-bottom bg-white justify-content-between align-items-center">
        <h5 class="offcanvas-title fw-bold text-dark m-0" id="activityLogOffcanvasLabel">
            <i class="bi bi-clock-history me-2 text-dark"></i> Activity Log
        </h5>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body bg-light p-0">
        <div id="activityLogContent" class="p-3">
            <div class="text-center py-5 text-muted">
                <div class="spinner-border text-dark" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2 small">Loading activities...</p>
            </div>
        </div>
    </div>
</div>