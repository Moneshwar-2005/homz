<div class="modal fade" id="addReceiptModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Project Receipt</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addReceiptForm">
                <input type="hidden" name="customer_id" value="<?= $project['id'] ?>">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Amount</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">₹</span>
                                <input type="number" step="0.01" class="form-control" name="amount" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Payment Date</label>
                            <input type="date" class="form-control form-control-sm" name="payment_date" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Payment Mode</label>
                            <select class="form-select form-select-sm" name="payment_mode" required>
                                <option value="Online">Online</option>
                                <option value="Cheque">Cheque</option>
                                <option value="Cash">Cash</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Payment Stage</label>
                            <select class="form-select form-select-sm" name="payment_stage">
                                <option value="">None / Other</option>
                                <option value="1">Stage-1 Booking</option>
                                <option value="2">Stage-2 1st Design</option>
                                <option value="3">Stage-3 3D Model</option>
                                <option value="4">Stage-4 Contract</option>
                                <option value="5">Stage-5 Dispatch</option>
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-bold">Transaction Reference</label>
                            <input type="text" class="form-control form-control-sm" name="transaction_ref" placeholder="UTR Number / Cheque No">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-bold">Remarks</label>
                            <textarea class="form-control form-control-sm" name="remarks" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary btn-sm">Save Receipt</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    window.BASE_PATH = '<?= BASE_PATH ?>';
</script>
<script src="<?= BASE_PATH ?>/public/assets/js/sales/projects/modals/add-receipt.js"></script>