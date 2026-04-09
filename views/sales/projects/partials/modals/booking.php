<div class="modal fade" id="bookingModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Project Booking & Timeline Confirmation</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="bookingForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="token" value="<?= $project['token'] ?>">
                    <div class="alert alert-info small">
                        Confirming the booking will generate the baseline timeline based on the selected estimate.
                    </div>
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Booking Estimate</label>
                            <?php 
                                $activeEst = current(array_filter($estimates, fn($e) => $e['status'] == 'active' || !empty($e['is_current']))) ?: ($estimates[0] ?? null);
                            ?>
                            <div class="form-control bg-light">
                                <?php if ($activeEst): ?>
                                    <input type="hidden" name="booking_estimate_id" value="<?= $activeEst['id'] ?>">
                                    <strong><?= htmlspecialchars($activeEst['label'] ?? $activeEst['quote_reference']) ?></strong>
                                    <span class="text-muted small ms-1"> (₹<?= number_format($activeEst['project_cost'] * (1 + ($activeEst['gst_percentage'] ?? 18)/100)) ?>)</span>
                                <?php else: ?>
                                    <span class="text-danger">No active estimate found!</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Booking Date</label>
                            <input type="date" name="booking_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Designer</label>
                            <select name="designer_id" class="form-select" required>
                                <option value="">Select Designer</option>
                                <?php foreach ($employees['designers'] ?? [] as $emp): ?>
                                    <option value="<?= $emp['employee_id'] ?>" <?= ($project['designer'] ?? '') == $emp['employee_id'] ? 'selected' : '' ?>>
                                        <?= $emp['full_name'] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Payment Proof (Screenshot/PDF) <span class="text-danger">*</span></label>
                            <input type="file" name="payment_proof" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Floor Plan PDF <span class="text-danger">*</span></label>
                            <input type="file" name="plan_pdf" class="form-control" required>
                        </div>

                        <?php if (empty($project['lead_id'])): ?>
                        <div class="col-md-6">
                            <label class="form-label">Lead ID <span class="text-danger">*</span></label>
                            <input type="text" name="lead_id" class="form-control" required placeholder="Mandatory for booking">
                        </div>
                        <?php endif; ?>

                        <?php if (empty($project['lead_source'])): ?>
                        <div class="col-md-6">
                            <label class="form-label">Lead Source <span class="text-danger">*</span></label>
                            <input type="text" name="lead_source" class="form-control" required placeholder="Describe the source...">
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Confirm Booking</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('bookingForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processing...';

    fetch(window.BASE_PATH + '/projects/confirm-booking', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            Swal.fire('Success', 'Project booked successfully! Redirecting to timeline...', 'success')
                .then(() => {
                    window.location.href = window.BASE_PATH + '/projects/view/' + data.token + '?tab=timeline';
                });
        } else {
            Swal.fire('Error', data.error || 'Failed to book project', 'error');
            btn.disabled = false;
            btn.innerHTML = 'Confirm Booking';
        }
    });
});
</script>
