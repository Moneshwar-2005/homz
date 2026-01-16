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
            <?php foreach ($designers as $emp): ?>
                <option value="<?= $emp['employee_id'] ?>" data-city-id="<?= $emp['city_id'] ?>" data-branch-id="<?= $emp['branch_id'] ?>"><?= $emp['full_name'] ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-12">
        <label class="form-label small fw-bold">Select Booking Estimate <span class="text-danger">*</span></label>
        <select name="booking_estimate_id" id="book_estimate_id" class="form-select" required>
            <option value="">Select Estimate</option>
        </select>
        <div class="form-text text-info small mt-1">
            <i class="bi bi-info-circle me-1"></i> This estimate will be locked. All others will be marked inactive.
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
    <div class="col-md-12 mt-3">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="generate_timeline" id="book_generate_timeline" value="1" checked>
            <label class="form-check-label small fw-bold" for="book_generate_timeline">
                Generate project timeline now
            </label>
            <div class="form-text small">This will automatically create a schedule based on master steps and project budget.</div>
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

                    // 2. Populate Estimates
                    const eSelect = document.getElementById('book_estimate_id');
                    eSelect.innerHTML = '<option value="">Select Estimate</option>';
                    data.estimates.forEach(est => {
                        const opt = document.createElement('option');
                        opt.value = est.id;
                        opt.textContent = `${est.quote_reference} - ${est.status.toUpperCase()} (${indianNumberFormat(est.total_amount || 0)})`;
                        eSelect.appendChild(opt);
                    });

                    // Set today as default booking date if empty
                    const today = new Date().toISOString().split('T')[0];
                    document.getElementById('book_date').value = data.project.booking_date || today;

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
                            let url = '<?= BASE_PATH ?>/projects/view/' + res.token;
                            if (formData.get('generate_timeline')) {
                                url += '?generate_timeline=1';
                            }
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