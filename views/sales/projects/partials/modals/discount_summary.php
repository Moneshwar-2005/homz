<?php
$modalConfig = [
    'id'    => 'discountSummaryModal',
    'title' => 'Discount Breakdown',
    'size'  => ''
];

ob_start(); ?>
<div id="summaryContent">
    <!-- Dynamic Content filled via JS -->
</div>
<?php $modalBody = ob_get_clean(); ?>

<?php ob_start(); ?>
<button type="button" class="btn btn-sm btn-dark px-4" data-bs-dismiss="modal">Close</button>
<?php $modalFooter = ob_get_clean(); ?>

<?php include __DIR__ . '/../../../../components/modal.php'; ?>

<script>
    function showDiscountSummary(e) {
        const modal = new bootstrap.Modal(document.getElementById('discountSummaryModal'));
        const content = document.getElementById('summaryContent');

        const addl = parseFloat(e.additional_discount) || 0;
        const rm = parseFloat(e.rm_additional_discount) || 0;
        const branch = parseFloat(e.branch_additional_discount) || 0;
        const special = parseFloat(e.special_discount) || 0;
        const festive = parseFloat(e.festive_discount) || 0;

        const base = parseFloat(e.project_cost_base) || (parseFloat(e.project_cost) / (1 - (addl + rm + branch + special + festive) / 100)); // Rough fallback if base not stored

        content.innerHTML = `
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted small">Final Project Value</span>
                <span class="fw-bold text-success">₹${parseFloat(e.project_cost).toLocaleString('en-IN')}</span>
            </div>
            <hr class="my-3 text-muted opacity-25">
            <div class="small mb-3 text-uppercase text-muted fw-bold ls-wide" style="font-size: 0.7rem;">Applied Discounts (Breakdown)</div>
            
            <div class="d-flex justify-content-between mb-2 small">
                <span>Group Additional Discount</span>
                <span class="text-danger fw-medium">-${addl}%</span>
            </div>
            <div class="d-flex justify-content-between mb-2 small">
                <span>Branch Privilege Discount</span>
                <span class="text-danger fw-medium">-${branch}%</span>
            </div>
            <div class="d-flex justify-content-between mb-2 small">
                <span>RM Special Discount</span>
                <span class="text-danger fw-medium">-${rm}%</span>
            </div>
            <div class="d-flex justify-content-between mb-2 small">
                <span>Approved Special Discount</span>
                <span class="text-danger fw-medium">-${special}%</span>
            </div>
            <div class="d-flex justify-content-between mb-2 small">
                <span>Festive/Season Discount</span>
                <span class="text-danger fw-medium">-${festive}%</span>
            </div>
            <hr class="my-3 text-muted opacity-25">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small fw-bold text-muted">Booking Amount Slab</span>
                <span class="badge bg-primary rounded-pill px-3">₹${parseFloat(e.booking_amount).toLocaleString('en-IN')}</span>
            </div>
            <p class="text-muted mb-0" style="font-size: 0.65rem; line-height: 1.4;">
                <i class="bi bi-info-circle me-1"></i> Discounts are applied in sequence as per the standard pricing policy. Final value includes all approved price adjustments.
            </p>
        `;

        modal.show();
    }
</script>