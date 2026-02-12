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
                                                    <label class="form-check-label small text-success" for="cash_<?= $opt['id'] ?>">
                                                        <i class="bi bi-cash-coin"></i> Apply Cash Discount (₹<?= number_format($opt['cash_discount'], 2) ?>)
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
                    <button type="submit" class="btn btn-dark">Update</button>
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
    });
</script>