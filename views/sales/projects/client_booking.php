<div class="container py-5">
    <div class="text-center mb-5">
        <img src="<?= BASE_PATH ?>/public/assets/img/logo/hzi.png" alt="Homzinterio" style="height: 60px;">
        <h2 class="mt-4 fw-bold">Booking Confirmation</h2>
        <p class="text-muted">Please review your project details and confirm your booking.</p>
    </div>

    <div class="card mb-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-4 border-bottom pb-2">Project Overview</h5>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="small text-muted d-block">Client Name</label>
                    <span class="fw-semibold"><?= htmlspecialchars($project['name']) ?></span>
                </div>
                <div class="col-md-6">
                    <label class="small text-muted d-block">Project Name</label>
                    <span class="fw-semibold"><?= htmlspecialchars($project['project_name']) ?></span>
                </div>
                <div class="col-md-6">
                    <label class="small text-muted d-block">Reference #</label>
                    <span class="fw-semibold text-primary"><?= htmlspecialchars($project['project_reference']) ?></span>
                </div>
                <div class="col-md-6">
                    <label class="small text-muted d-block">Type</label>
                    <span class="fw-semibold"><?= htmlspecialchars($project['project_type']) ?> (<?= htmlspecialchars($project['bhk_type']) ?>)</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-4 border-bottom pb-2">Proposal Summary</h5>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Area / Room</th>
                            <th class="text-end">Actual Price</th>
                            <th class="text-end">Offer Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $rooms = [];
                        foreach ($items as $item) {
                            $rn = $item['room_name'] ?: 'General';
                            if (!isset($rooms[$rn])) $rooms[$rn] = ['actual' => 0, 'offer' => 0];
                            $rooms[$rn]['actual'] += (float)$item['actual_price'];
                            $rooms[$rn]['offer'] += (float)$item['offer_price'];
                        }
                        $totalActual = 0;
                        $totalOffer = 0;
                        foreach ($rooms as $name => $vals):
                            $totalActual += $vals['actual'];
                            $totalOffer += $vals['offer'];
                        ?>
                            <tr>
                                <td><?= htmlspecialchars($name) ?></td>
                                <td class="text-end text-muted small"><s>₹<?= indian_number_format($vals['actual']) ?></s></td>
                                <td class="text-end fw-semibold">₹<?= indian_number_format($vals['offer']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr class="fw-bold">
                            <td>Project Estimate (Excl. GST)</td>
                            <td class="text-end"><s>₹<?= indian_number_format($totalActual) ?></s></td>
                            <td class="text-end">₹<?= indian_number_format($totalOffer) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <?php
            $gstPercent = $estimate['gst_percentage'] ?? 18;
            $gstAmount = $totalOffer * ($gstPercent / 100);
            $finalTotal = $totalOffer + $gstAmount;
            ?>
            <div class="d-flex justify-content-end mt-3">
                <div class="text-end" style="min-width: 250px;">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">GST (<?= $gstPercent ?>%):</span>
                        <span class="fw-semibold">₹<?= indian_number_format($gstAmount) ?></span>
                    </div>
                    <div class="d-flex justify-content-between p-3 bg-light rounded border border-warning">
                        <span class="fw-bold h5 mb-0">Total Project Cost:</span>
                        <span class="fw-bold h5 mb-0 text-primary">₹<?= indian_number_format($finalTotal) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($complimentaries)): ?>
        <div class="card mb-4 border-0" style="background: #fff9f0;">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3 d-flex align-items-center"><i class="bi bi-gift me-2 text-warning"></i> Included Benefits</h5>
                <div class="row">
                    <?php foreach ($complimentaries as $comp): ?>
                        <div class="col-md-6 mb-2">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-check-circle-fill text-success me-2"></i>
                                <span><?= htmlspecialchars($comp['name']) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="text-center mt-5">
        <?php if ($project['status'] === 'booked'): ?>
            <div class="alert alert-info py-4 rounded-4">
                <i class="bi bi-info-circle h3 d-block text-primary"></i>
                <h4 class="fw-bold mt-3">Thank You!</h4>
                <p class="mb-0">Your project has been confirmed and moved to the design phase. <br>Our team will contact you shortly for the next steps.</p>
            </div>
        <?php else: ?>
            <form action="<?= BASE_PATH ?>/client/confirm-booking" method="POST">
                <input type="hidden" name="booking_token" value="<?= $project['booking_token'] ?>">
                <div class="mb-4 d-flex justify-content-center">
                    <div class="form-check text-start" style="max-width: 400px;">
                        <input class="form-check-input" type="checkbox" required id="termsCheck">
                        <label class="form-check-label small" for="termsCheck">
                            I have reviewed the proposal and agree to the terms and conditions mentioned in the attached PDF proposal.
                        </label>
                    </div>
                </div>
                <button type="submit" class="btn btn-dark btn-lg shadow">
                    Confirm & Complete Booking <i class="bi bi-arrow-right ms-2"></i>
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>