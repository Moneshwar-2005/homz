<!-- Add Product Modal -->
<?php $hasDirectProductAdd = PermissionMiddleware::hasAction('product_add') || PermissionMiddleware::hasAction('product_approve'); ?>
<div class="modal fade" id="addQuickProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white p-4 d-block">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <h5 class="modal-title fw-bold"><i class="bi <?= $hasDirectProductAdd ? 'bi-plus-circle' : 'bi-send-fill' ?> me-2"></i><?= $hasDirectProductAdd ? 'Add Quick Product' : 'Request New Product' ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="x-small opacity-75"><?= $hasDirectProductAdd ? 'Add product' : 'Request a product' ?> for this particular project (<?= $project['name'] ?>)</div>
            </div>
            <form id="addProductForm">
                <div class="modal-body p-4">
                    <input type="hidden" name="city_id" value="<?= $project['city'] ?>">
                    <input type="hidden" name="group_no" value="<?= $project['group_no'] ?>">

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-bold small">Product Name <span
                                    class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required
                                placeholder="e.g. Kitchen Wall Unit">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Category <span class="text-danger">*</span></label>
                            <select name="category" class="form-select" required>
                                <option value="room" selected>Room</option>
                                <option value="service">Service</option>
                                <option value="hardware">Hardware</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Project Type <span class="text-danger">*</span></label>
                            <input type="hidden" name="project_type" value="<?= $project['project_type'] ?? 'standard' ?>">
                            <select class="form-select" disabled>
                                <option value="standard" <?= ($project['project_type'] ?? 'standard') === 'standard' ? 'selected' : '' ?>>Standard</option>
                                <option value="premium" <?= ($project['project_type'] ?? '') === 'premium' ? 'selected' : '' ?>>Premium</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold small">Description</label>
                            <textarea name="description" class="form-control" rows="2"
                                placeholder="Brief details about the product..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Finish</label>
                            <input type="text" name="finish" class="form-control" placeholder="e.g. Matt, Glossy">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Rate (₹) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">₹</span>
                                <input type="number" name="rate" id="quick_rate" step="0.01" class="form-control"
                                    required placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Discount (%)</label>
                            <input type="number" name="discount" id="quick_discount" step="0.01" class="form-control"
                                value="0">
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 border h-100">
                                <div class="x-small text-muted text-uppercase fw-bold mb-1">Final Price</div>
                                <div class="h4 mb-0 fw-bold text-primary" id="quick_final_price">₹ 0.00</div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 p-3 bg-warning bg-opacity-10 border border-warning border-opacity-25 rounded-3">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-info-circle-fill text-warning fs-5 me-2"></i>
                            <div class="small text-dark">
                                This product will be added to
                                <strong><?= $project['group_name'] ?? 'Group ' . $project['group_no'] ?></strong> for
                                <strong><?= $project['city_name'] ?></strong>.
                                <?php if (!PermissionMiddleware::hasAction('product_approve')): ?>
                                    <br><span class="fw-bold">Note:</span> Your request will be sent to admin for approval.
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer p-4 bg-light border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 fw-bold">
                        <i class="bi <?= $hasDirectProductAdd ? 'bi-check-lg' : 'bi-send-fill' ?> me-2"></i><?= $hasDirectProductAdd ? 'Save Product' : 'Send Request' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Move modal to body to avoid stacking context issues (backdrop overlap)
        const modalEl = document.getElementById('addQuickProductModal');
        document.body.appendChild(modalEl);

        const rateInp = document.getElementById('quick_rate');
        const discInp = document.getElementById('quick_discount');
        const finalDisp = document.getElementById('quick_final_price');

        function calcFinal() {
            const r = parseFloat(rateInp.value) || 0;
            const d = parseFloat(discInp.value) || 0;
            const f = r - (r * (d / 100));
            finalDisp.textContent = '₹ ' + f.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        rateInp.addEventListener('input', calcFinal);
        discInp.addEventListener('input', calcFinal);

        document.getElementById('addProductForm').addEventListener('submit', function (e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            const btnRaw = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...';

            const formData = new FormData(this);
            fetch(window.BASE_PATH + '/api/products/api-store', {
                method: 'POST',
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: data.message,
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            bootstrap.Modal.getInstance(modalEl).hide();
                            this.reset();
                            calcFinal();
                        });
                    } else {
                        Swal.fire('Error', data.message || 'Failed to add product', 'error');
                    }
                })
                .catch(err => {
                    console.error(err);
                    Swal.fire('Error', 'An unexpected error occurred', 'error');
                })
                .finally(() => {
                    btn.disabled = false;
                    btn.innerHTML = btnRaw;
                });
        });
    });
</script>