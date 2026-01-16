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
            <div class="alert alert-info py-4 rounded-4 shadow-sm border-0">
                <i class="bi bi-check-circle-fill h1 d-block text-success mb-3"></i>
                <h3 class="fw-bold mt-3">Booking Confirmed!</h3>
                <p class="mb-4">Thank you! Your project has been confirmed and moved to the design phase. <br>Our team will contact you shortly for the next steps.</p>
                <div class="d-flex justify-content-center gap-3">
                    <a href="<?= BASE_PATH ?>/client/proposal/<?= $project['booking_token'] ?>" target="_blank" class="btn btn-outline-dark">
                        <i class="bi bi-file-earmark-pdf me-1"></i> View Proposal
                    </a>
                </div>
            </div>
        <?php else: ?>
            <form action="<?= BASE_PATH ?>/client/confirm-booking" method="POST" id="bookingConfirmationForm">
                <input type="hidden" name="booking_token" value="<?= $project['booking_token'] ?>">
                <input type="hidden" name="signature" id="signature_input">

                <div class="card shadow-sm border-0 mb-4 text-start">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-4 border-bottom pb-2">Client Information</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">PAN Card Number <span class="text-danger">*</span></label>
                                <input type="text" name="pan_number" class="form-control text-uppercase" placeholder="ABCDE1234F" value="<?= htmlspecialchars($project['pan_number'] ?? '') ?>" required maxlength="10">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">GST Number (Optional)</label>
                                <input type="text" name="gst_number" class="form-control text-uppercase" placeholder="29XXXXX..." maxlength="15">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm border-0 mb-4 text-start">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3 border-bottom pb-2">Digital Signature <span class="text-danger">*</span></h5>
                        <p class="text-muted small mb-3">Please sign inside the box below.</p>
                        <div class="signature-wrapper border rounded bg-light" style="width: 100%; max-width: 500px; height: 200px; position: relative; margin: 0 auto;">
                            <canvas id="signature-pad" style="width: 100%; height: 100%; cursor: crosshair;"></canvas>
                        </div>
                        <div class="text-center mt-2">
                            <button type="button" class="btn btn-link btn-sm text-danger" id="clear_signature">Clear Signature</button>
                        </div>
                    </div>
                </div>

                <div class="mb-4 d-flex justify-content-center">
                    <div class="form-check text-start" style="max-width: 450px;">
                        <input class="form-check-input" type="checkbox" required id="termsCheck">
                        <label class="form-check-label small" for="termsCheck">
                            I hereby confirm the details provided and agree to the terms and conditions mentioned in the <a href="<?= BASE_PATH ?>/client/proposal/<?= $project['booking_token'] ?>" target="_blank" class="fw-bold text-decoration-none">PDF proposal</a>.
                        </label>
                    </div>
                </div>

                <div class="d-grid gap-2 d-md-block">
                    <button type="submit" class="btn btn-dark btn-lg px-5 shadow rounded-pill">
                        Confirm & Complete Booking <i class="bi bi-arrow-right ms-2"></i>
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const canvas = document.getElementById('signature-pad');
        if (canvas) {
            const signaturePad = new SignaturePad(canvas, {
                backgroundColor: 'rgba(255, 255, 255, 0)',
                penColor: 'rgb(0, 0, 0)'
            });

            function resizeCanvas() {
                const ratio = Math.max(window.devicePixelRatio || 1, 1);
                canvas.width = canvas.offsetWidth * ratio;
                canvas.height = canvas.offsetHeight * ratio;
                canvas.getContext("2d").scale(ratio, ratio);
                signaturePad.clear();
            }

            window.addEventListener("resize", resizeCanvas);
            resizeCanvas();

            document.getElementById('clear_signature').addEventListener('click', function() {
                signaturePad.clear();
            });

            document.getElementById('bookingConfirmationForm').addEventListener('submit', function(e) {
                if (signaturePad.isEmpty()) {
                    e.preventDefault();
                    alert("Please provide a signature.");
                    return;
                }
                document.getElementById('signature_input').value = signaturePad.toDataURL();
            });
        }
    });
</script>
</div>