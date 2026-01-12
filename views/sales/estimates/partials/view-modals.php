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
                        <?php foreach ($complimentaries as $opt): ?>
                            <div class="col-md-4 col-lg-3">
                                <div class="card h-100 border-light shadow-sm">
                                    <div class="card-body p-2 d-flex align-items-center">
                                        <div class="form-check m-0">
                                            <input class="form-check-input" type="checkbox"
                                                name="complimentary_ids[]"
                                                id="comp_<?= $opt['id'] ?>"
                                                value="<?= $opt['id'] ?>"
                                                <?= in_array($opt['id'], $projectComplimentaries ?? []) ? 'checked' : '' ?>>
                                            <label class="form-check-label small fw-bold" for="comp_<?= $opt['id'] ?>">
                                                <?= htmlspecialchars($opt['name']) ?>
                                            </label>
                                        </div>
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