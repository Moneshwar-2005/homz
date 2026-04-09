<?php
$modalConfig = [
    'id'    => 'bookingDetailsModal',
    'title' => 'Project Booking Details',
    'form'  => ['action' => BASE_PATH . '/api/project/confirm-booking', 'method' => 'POST', 'ajax' => true, 'enctype' => 'multipart/form-data']
];

ob_start(); ?>
<input type="hidden" name="token" id="booking_project_token">
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label small fw-bold">Booking Date <span class="text-danger">*</span></label>
        <input type="date" name="booking_date" id="book_date" class="form-control" required>
    </div>
    <div class="col-md-6">
        <label class="form-label small fw-bold">Select Designer <span class="text-danger">*</span></label>
        <select name="designer_id" id="book_designer" class="form-select" required>
            <option value="">Select Designer</option>
            <?php foreach ($designers as $emp):
                $label = htmlspecialchars($emp['full_name']);
            ?>
                <option value="<?= $emp['employee_id'] ?>" data-city-id="<?= $emp['city_id'] ?>" data-branch-id="<?= $emp['branch_id'] ?>"><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-12">
        <label class="form-label small fw-bold">Booking Estimate</label>
        <div id="booking_estimate_display" class="form-control bg-light">
            <span class="text-muted">Loading estimate...</span>
        </div>
        <input type="hidden" name="booking_estimate_id" id="book_estimate_id">
        <div class="form-text text-info small mt-1">
            <i class="bi bi-info-circle me-1"></i> This estimate will be locked as the "Booking" milestone. An "Interim" copy will be created for ongoing work.
        </div>
    </div>
    <div class="col-md-6">
        <label class="form-label small fw-bold">Upload Plan PDF <span class="text-danger">*</span></label>
        <input type="file" name="plan_pdf" id="book_plan_pdf" class="form-control" accept=".pdf" required>
    </div>
    <div class="col-md-6">
        <label class="form-label small fw-bold">Upload Payment Proof <span class="text-danger">*</span></label>
        <input type="file" name="payment_proof" id="book_payment_proof" class="form-control" accept="image/*,.pdf" required>
    </div>
    
    <div id="lead_details_section" class="col-md-12 border-top mt-3 pt-3" style="display: none;">
        <h6 class="fs-6 fw-bold mb-3"><i class="bi bi-person-badge me-2 text-primary"></i>Lead Information</h6>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-bold">Lead ID <span class="text-danger">*</span></label>
                <input type="text" name="lead_id" id="book_lead_id" class="form-control form-control-sm">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-bold">Lead Source <span class="text-danger">*</span></label>
                <input type="text" name="lead_source" id="book_lead_source" class="form-control form-control-sm" placeholder="e.g. Ads, Reference, Walk-in">
            </div>
        </div>
    </div>
</div>
<?php $modalBody = ob_get_clean(); ?>

<?php ob_start(); ?>
<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
<button type="submit" class="btn btn-success btn-sm px-4">Confirm Booking</button>
<?php $modalFooter = ob_get_clean(); ?>

<?php include __DIR__ . '/../../../../components/modal.php'; ?>

<script>
    (function() {
        let designerOptions = [];

        function bookProject(token) {
            const modalEl = document.getElementById('bookingDetailsModal');
            document.body.appendChild(modalEl); // Fix for overlay issue
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            document.getElementById('booking_project_token').value = token;

            // Store designer options if not already done
            if (designerOptions.length === 0) {
                designerOptions = Array.from(document.getElementById('book_designer').options);
            }

            // Fetch Project and its Estimates
            fetch('<?= BASE_PATH ?>/api/project/get-booking-info?token=' + token)
                .then(r => r.json())
                .then(data => {
                    if (data.error) {
                        alert(data.error);
                        return;
                    }

                    // Check if email exists
                    if (!data.project.email || data.project.email.trim() === '') {
                        alert('Client email id is missing. Please add the email id in project details before booking.');
                        return;
                    }

                    // 1. Filter Designers by Project Location
                    const cityId = data.project.city;
                    const branchId = data.project.branch_id;
                    const dSelect = document.getElementById('book_designer');

                    dSelect.innerHTML = '';
                    dSelect.appendChild(designerOptions[0]); // Placeholder
                    designerOptions.slice(1).forEach(opt => {
                        if ((!cityId || opt.dataset.cityId == cityId) && (!branchId || opt.dataset.branchId == branchId)) {
                            dSelect.appendChild(opt);
                        }
                    });
                    dSelect.value = data.project.designer || '';

                    // 2. Identify and Display the Target Estimate
                    const activeEst = data.estimates.find(e => e.is_current == 1) || 
                                     data.estimates.find(e => e.status.toLowerCase() == 'active') || 
                                     data.estimates[0];
                    
                    const eDisplay = document.getElementById('booking_estimate_display');
                    const eInput = document.getElementById('book_estimate_id');
                    
                    if (activeEst) {
                        eInput.value = activeEst.id;
                        eDisplay.innerHTML = `<strong>${activeEst.quote_reference}</strong> <span class="text-muted ms-2">(Total Value: ₹${indianNumberFormat(activeEst.total_amount || 0)})</span>`;
                    } else {
                        eInput.value = '';
                        eDisplay.innerHTML = '<span class="text-danger">No valid estimate found for booking!</span>';
                    }

                    // Set today as default booking date if empty
                    const today = new Date().toISOString().split('T')[0];
                    document.getElementById('book_date').value = data.project.booking_date || today;

                    // 3. Lead Details logic
                    const leadSection = document.getElementById('lead_details_section');
                    const leadIdInput = document.getElementById('book_lead_id');
                    const leadSourceSelect = document.getElementById('book_lead_source');

                    let showLeadSection = false;
                    if (!data.project.lead_id || data.project.lead_id.trim() === '') {
                        leadIdInput.required = true;
                        showLeadSection = true;
                    } else {
                        leadIdInput.value = data.project.lead_id;
                        leadIdInput.required = false;
                    }

                    if (!data.project.lead_source || data.project.lead_source.trim() === '') {
                        leadSourceSelect.required = true;
                        showLeadSection = true;
                    } else {
                        leadSourceSelect.value = data.project.lead_source;
                        leadSourceSelect.required = false;
                    }

                    leadSection.style.display = showLeadSection ? 'block' : 'none';

                    modal.show();
                });
        }
        window.bookProject = bookProject;

        document.getElementById('bookingDetailsModal').querySelector('form').onsubmit = function(e) {
            e.preventDefault();
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Processing...';

            const formData = new FormData(this);
            fetch(this.action, {
                    method: 'POST',
                    body: formData
                })
                .then(r => r.json())
                .then(res => {
                    if (res.success) {
                        bootstrap.Modal.getInstance(document.getElementById('bookingDetailsModal')).hide();
                        erpTable.load('salesTable');
                        if (confirm('Booking successful! Client has been notified. Would you like to view the project dashboard?')) {
                            let url = '<?= BASE_PATH ?>/projects/view/' + res.token + '?tab=timeline';
                            window.location.href = url;
                        }
                    } else {
                        alert(res.error || 'Error processing booking');
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = 'Confirm Booking';
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('An unexpected error occurred');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = 'Confirm Booking';
                });
        };

        function indianNumberFormat(number) {
            number = Math.round(number);
            let num = number.toString();
            let lastThree = num.substring(num.length - 3);
            let otherNumbers = num.substring(0, num.length - 3);
            if (otherNumbers !== '') lastThree = ',' + lastThree;
            return otherNumbers.replace(/\B(?=(\d{2})+(?!\d))/g, ",") + lastThree;
        }
    })();
</script>