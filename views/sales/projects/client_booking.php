<div class="container py-5">
    <div class="text-center mb-5">
        <img src="<?= BASE_PATH ?>/public/assets/img/logo/hzi.png" alt="Homzinterio" style="height: 60px;">
        <h2 class="mt-4 fw-bold">Booking Confirmation</h2>
        <p class="text-muted">Please review your project details and confirm your booking.</p>
    </div>

    <!-- Cropper.js CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css">
    <style>
        .signature-tab-btn {
            border: none;
            background: none;
            padding: 10px 20px;
            color: #6c757d;
            border-bottom: 2px solid transparent;
            font-weight: 600;
            transition: all 0.3s;
        }

        .signature-tab-btn.active {
            color: #292a2b;
            border-bottom: 2px solid #292a2b;
        }

        .crop-container {
            max-width: 100%;
            height: 300px;
            background: #f8f9fa;
            display: none;
            overflow: hidden;
            border-radius: 8px;
        }

        #crop-image {
            max-width: 100%;
            display: block;
        }
    </style>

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
        <?php if ($project['status'] === 'booked' && !empty($project['client_signature_path'])): ?>
            <div class="alert alert-info py-4 rounded-4 shadow-sm border-0">
                <i class="bi bi-check-circle-fill h1 d-block text-success mb-3" style="font-size: 3rem;"></i>
                <h3 class="fw-bold mt-3">Booking Confirmed!</h3>
                <p class="mb-4">Thank you! Your project has been confirmed and moved to the design phase. <br>Our team will contact you shortly for the next steps.</p>

                <?php if (!empty($project['client_signature_path'])): ?>
                    <div class="mb-4">
                        <label class="small text-muted d-block mb-2">Your Digital Signature</label>
                        <img src="<?= BASE_PATH ?>/<?= htmlspecialchars($project['client_signature_path']) ?>" alt="Signature" class="border rounded bg-white p-2" style="max-height: 100px;">
                    </div>
                <?php endif; ?>

                <div class="d-flex justify-content-center gap-3">
                    <a href="<?= BASE_PATH ?>/client/proposal/<?= $project['booking_token'] ?>" target="_blank" class="btn btn-dark px-4 rounded-pill">
                        <i class="bi bi-file-earmark-pdf me-1"></i> View Signed Proposal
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
                            <div class="col-md-12">
                                <label class="form-label small fw-bold">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($project['name'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Contact Number <span class="text-danger">*</span></label>
                                <input type="text" name="contact_no" class="form-control" value="<?= htmlspecialchars($project['contact_no'] ?? '') ?>" required maxlength="10" pattern="[0-9]{10}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Alternate Number</label>
                                <input type="text" name="alternate_no" class="form-control" value="<?= htmlspecialchars($project['alternate_no'] ?? '') ?>" maxlength="10" pattern="[0-9]{10}">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-bold">Present Address <span class="text-danger">*</span></label>
                                <textarea name="present_address" class="form-control" rows="2" required><?= htmlspecialchars($project['present_address'] ?? '') ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">PAN Card Number <span class="text-danger">*</span></label>
                                <input type="text" name="pan_number" class="form-control text-uppercase" placeholder="ABCDE1234F" value="<?= htmlspecialchars($project['pan_number'] ?? '') ?>" required maxlength="10">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">GST Number (Optional)</label>
                                <input type="text" name="gst_number" class="form-control text-uppercase" placeholder="29XXXXX..." maxlength="15">
                            </div>

                            <h6 class="fw-bold mt-4 mb-2 border-bottom pb-2">Property & Project Details</h6>
                            <div class="col-md-12">
                                <label class="form-label small fw-bold">Project Name</label>
                                <input type="text" name="project_name" class="form-control" value="<?= htmlspecialchars($project['project_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Project Type <span class="text-danger">*</span></label>
                                <select name="house_type" class="form-select" required>
                                    <option value="flat" <?= ($project['house_type'] ?? '') == 'flat' ? 'selected' : '' ?>>Flat</option>
                                    <option value="villa" <?= ($project['house_type'] ?? '') == 'villa' ? 'selected' : '' ?>>Villa</option>
                                    <option value="independent house" <?= ($project['house_type'] ?? '') == 'independent house' ? 'selected' : '' ?>>Independent House</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">BHK Type</label>
                                <input type="text" name="bhk_type" class="form-control" value="<?= htmlspecialchars($project['bhk_type'] ?? '') ?>" placeholder="e.g. 3BHK">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-bold">Flat No / House No</label>
                                <input type="text" name="flat_no" class="form-control" value="<?= htmlspecialchars($project['flat_no'] ?? '') ?>">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-bold">Project Address <span class="text-danger">*</span></label>
                                <textarea name="project_address" class="form-control" rows="2" required><?= htmlspecialchars($project['project_address'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm border-0 mb-4 text-start">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3 border-bottom pb-2">Digital Signature <span class="text-danger">*</span></h5>

                        <!-- Signature Mode Tabs -->
                        <div class="d-flex gap-2 mb-3 border-bottom">
                            <button type="button" class="signature-tab-btn active" onclick="switchSignatureMode('draw')">
                                <i class="bi bi-pencil-fill me-1"></i> Draw Signature
                            </button>
                            <button type="button" class="signature-tab-btn" onclick="switchSignatureMode('upload')">
                                <i class="bi bi-upload me-1"></i> Upload Image
                            </button>
                        </div>

                        <!-- Draw Mode -->
                        <div id="draw-mode">
                            <p class="text-muted small mb-3">Please sign inside the box below.</p>
                            <div class="signature-wrapper border rounded bg-light" style="width: 100%; max-width: 500px; height: 200px; position: relative; margin: 0 auto;">
                                <canvas id="signature-pad" style="width: 100%; height: 100%; cursor: crosshair;"></canvas>
                            </div>
                            <div class="text-center mt-2">
                                <button type="button" class="btn btn-link btn-sm text-danger" id="clear_signature">Clear Signature</button>
                            </div>
                        </div>

                        <!-- Upload Mode -->
                        <div id="upload-mode" style="display: none;">
                            <p class="text-muted small mb-3">Upload a photo of your signature and crop it.</p>
                            <input type="file" id="signature-file" class="form-control mb-3" accept="image/*">

                            <div id="crop-wrapper" class="crop-container mb-3">
                                <img id="crop-image" src="">
                            </div>

                            <div id="crop-actions" class="text-center" style="display: none;">
                                <button type="button" class="btn btn-sm btn-dark rounded-pill px-3" id="btn-crop">
                                    <i class="bi bi-crop me-1"></i> Confirm Crop
                                </button>
                                <button type="button" class="btn btn-sm btn-link text-muted" id="btn-reset-crop">Reset</button>
                            </div>

                            <div id="cropped-preview" class="text-center mt-3" style="display: none;">
                                <label class="small text-muted d-block mb-2">Cropped Result:</label>
                                <img id="cropped-result" class="border rounded bg-white p-2" style="max-height: 100px;">
                            </div>
                        </div>

                        <input type="hidden" name="signature_mode" id="signature_mode" value="draw">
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
                    <div class="d-grid gap-2 d-md-block">
                        <button type="submit" class="btn btn-dark btn-lg px-5 shadow rounded-pill" id="confirm_btn">
                            Confirm & Complete Booking <i class="bi bi-arrow-right ms-2"></i>
                        </button>
                        <div id="loading_spinner" class="mt-3" style="display: none;">
                            <span class="spinner-border spinner-border-sm text-primary"></span> Saving your details...
                        </div>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- Drawing Logic ---
        const canvas = document.getElementById('signature-pad');
        let signaturePad = null;
        if (canvas) {
            signaturePad = new SignaturePad(canvas, {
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
        }

        // --- Cropping Logic ---
        let cropper = null;
        const signatureFile = document.getElementById('signature-file');
        const cropImage = document.getElementById('crop-image');
        const cropWrapper = document.getElementById('crop-wrapper');
        const cropActions = document.getElementById('crop-actions');
        const btnCrop = document.getElementById('btn-crop');
        const btnResetCrop = document.getElementById('btn-reset-crop');
        const croppedPreview = document.getElementById('cropped-preview');
        const croppedResult = document.getElementById('cropped-result');
        let finalCroppedData = null;

        signatureFile.addEventListener('change', function(e) {
            const files = e.target.files;
            if (files && files.length > 0) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    cropImage.src = event.target.result;
                    cropWrapper.style.display = 'block';
                    cropActions.style.display = 'block';
                    croppedPreview.style.display = 'none';

                    if (cropper) cropper.destroy();

                    cropper = new Cropper(cropImage, {
                        viewMode: 1,
                        background: false,
                        autoCropArea: 0.8,
                        responsive: true
                    });
                };
                reader.readAsDataURL(files[0]);
            }
        });

        btnCrop.addEventListener('click', function() {
            if (!cropper) return;
            const canvasData = cropper.getCroppedCanvas({
                maxWidth: 1000,
                maxHeight: 1000
            });
            finalCroppedData = canvasData.toDataURL('image/png');
            croppedResult.src = finalCroppedData;
            croppedPreview.style.display = 'block';
            cropWrapper.style.display = 'none';
            cropActions.style.display = 'none';
        });

        btnResetCrop.addEventListener('click', function() {
            signatureFile.value = '';
            cropWrapper.style.display = 'none';
            cropActions.style.display = 'none';
            croppedPreview.style.display = 'none';
            finalCroppedData = null;
            if (cropper) cropper.destroy();
        });

        // --- Mode Switching ---
        window.switchSignatureMode = function(mode) {
            document.querySelectorAll('.signature-tab-btn').forEach(btn => btn.classList.remove('active'));
            event.currentTarget.classList.add('active');

            document.getElementById('signature_mode').value = mode;
            if (mode === 'draw') {
                document.getElementById('draw-mode').style.display = 'block';
                document.getElementById('upload-mode').style.display = 'none';
            } else {
                document.getElementById('draw-mode').style.display = 'none';
                document.getElementById('upload-mode').style.display = 'block';
            }
        };

        // --- Submission Logic ---
        document.getElementById('bookingConfirmationForm').addEventListener('submit', function(e) {
            const mode = document.getElementById('signature_mode').value;
            let signatureData = null;

            if (mode === 'draw') {
                if (signaturePad.isEmpty()) {
                    e.preventDefault();
                    alert("Please provide a signature.");
                    return;
                }
                signatureData = signaturePad.toDataURL();
            } else {
                if (!finalCroppedData) {
                    e.preventDefault();
                    alert("Please upload and crop your signature image.");
                    return;
                }
                signatureData = finalCroppedData;
            }

            document.getElementById('signature_input').value = signatureData;

            const btn = document.getElementById('confirm_btn');
            const spinner = document.getElementById('loading_spinner');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Processing...';
            spinner.style.display = 'block';
        });
    });
</script>

<!-- Global File Size Validation for Client Page -->
<script>
    document.addEventListener('change', function(e) {
        if (e.target && e.target.type === 'file') {
            const maxSize = 5 * 1024 * 1024; // 5MB
            if (e.target.files && e.target.files.length > 0) {
                const file = e.target.files[0];
                if (file.size > maxSize) {
                    alert('File is too large! Maximum allowed size is 5MB.');
                    e.target.value = ''; // Clear the input
                }
            }
        }
    }, true);
</script>
</div>