<div class="row">
    <div class="col-12">
        <div id="timeline-display-area">
            <?php if (empty($timeline)): ?>
                <div class="d-flex justify-content-end mb-3">
                    <button class="btn btn-sm btn-dark" onclick="generateTimelinePreview()">
                        <i class="bi bi-calendar-plus me-1"></i> Create Timeline
                    </button>
                </div>
            <?php endif; ?>

            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="card border-0 shadow-sm overflow-hidden">
                        <div class="card-body p-0">
                            <div class="row g-0">
                                <!-- Financial Summary (Left) -->
                                <div class="col-md-8 p-4 bg-light bg-opacity-50">
                                    <div class="row align-items-center">
                                        <?php
                                        // Find current estimate with fallback (shared logic)
                                        $currentEst = null;
                                        foreach ($estimates as $e) {
                                            if (!empty($e['is_current'])) {
                                                $currentEst = $e;
                                                break;
                                            }
                                        }
                                        if (!$currentEst) {
                                            foreach ($estimates as $e) {
                                                if ($e['status'] == 'active' || $e['status'] == 'booked' || $e['status'] == 'registered') {
                                                    $currentEst = $e;
                                                    break;
                                                }
                                            }
                                        }
                                        if (!$currentEst && !empty($estimates)) {
                                            $currentEst = $estimates[0];
                                        }

                                        $totalExpected = 0;
                                        $totalPaid = 0;
                                        $nextPendingStep = null;

                                        if (!empty($timeline)) {
                                            foreach ($timeline as $t) {
                                                $totalExpected += (float)$t['expected_amount'];
                                                if ($t['is_paid']) $totalPaid += (float)$t['paid_amount'];
                                                if (!$nextPendingStep && $t['status'] != 'completed') $nextPendingStep = $t;
                                            }
                                        } else if ($currentEst) {
                                            // Fallback to estimate cost if timeline not yet created
                                            $totalExpected = (float)$currentEst['project_cost'];
                                        }

                                        $balance = $totalExpected - $totalPaid;
                                        ?>
                                        <div class="col-md-4 border-end">
                                            <div class="text-muted small mb-1 text-uppercase fw-bold ls-wide" style="font-size: 0.65rem;">Project Value</div>
                                            <div class="h5 fw-bold mb-0 text-dark">₹<?= number_format($totalExpected, 2) ?></div>
                                            <div class="small text-muted mt-1">Based on <?= $currentEst ? 'Est: ' . $currentEst['quote_reference'] : 'latest active estimate' ?></div>
                                        </div>
                                        <div class="col-md-4 border-end ps-4">
                                            <div class="text-muted small mb-1 text-uppercase fw-bold ls-wide" style="font-size: 0.65rem;">Collected</div>
                                            <div class="h5 fw-bold mb-0 text-success">₹<?= number_format($totalPaid, 2) ?></div>
                                            <div class="progress rounded-pill mt-2" style="height: 6px;">
                                                <?php $progress = $totalExpected > 0 ? ($totalPaid / $totalExpected) * 100 : 0; ?>
                                                <div class="progress-bar bg-success" role="progressbar" style="width: <?= $progress ?>%"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 ps-4">
                                            <div class="text-muted small mb-1 text-uppercase fw-bold ls-wide" style="font-size: 0.65rem;">Balance</div>
                                            <div class="h5 fw-bold mb-0 text-danger">₹<?= number_format($balance, 2) ?></div>
                                            <div class="small text-muted mt-1"><?= number_format($progress, 1) ?>% Collected</div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Current Estimate Selector (Right) -->
                                <div class="col-md-4 p-4 border-start">
                                    <label class="form-label small fw-bold text-uppercase text-muted" style="font-size: 0.65rem;">Active Estimate for Timeline</label>
                                    <select class="form-select form-select-sm" id="timeline_estimate_selector" onchange="switchTimelineEstimate(this.value)">
                                        <?php foreach ($estimates as $e): ?>
                                            <option value="<?= $e['id'] ?>" <?= !empty($e['is_current']) ? 'selected' : '' ?>>
                                                <?= $e['quote_reference'] ?> - ₹<?= number_format($e['project_cost'], 0) ?> (<?= ucfirst($e['status']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-text small" style="font-size: 0.7rem;">Changing this updates expected payment amounts.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Dynamic Action Form -->
            <?php if ($nextPendingStep): ?>
                <div class="card border-0 shadow-sm rounded-4 mb-4 border-start border-4 border-primary">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold mb-0 text-dark">
                                <i class="bi bi-play-circle-fill text-primary me-2"></i>
                                Next Action: <span id="current_action_name"><?= $nextPendingStep['step_name'] ?></span>
                            </h6>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3" id="current_action_stage"><?= $nextPendingStep['stage_label'] ?></span>
                        </div>

                        <form id="timelineUpdateForm" enctype="multipart/form-data">
                            <input type="hidden" name="id" id="form_step_id" value="<?= $nextPendingStep['id'] ?>">
                            <div class="row g-3">
                                <div class="col-md-2">
                                    <label class="form-label small fw-bold">Planned Date</label>
                                    <input type="date" class="form-control form-control-sm" name="date" id="form_date" value="<?= $nextPendingStep['rescheduled_date'] ?: $nextPendingStep['planned_date'] ?>" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold">Step Status</label>
                                    <select class="form-select form-select-sm" name="status" id="form_status">
                                        <option value="pending">Pending</option>
                                        <option value="completed">Completed</option>
                                        <option value="skipped">Skipped</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">MOMs / Summary</label>
                                    <input type="text" class="form-control form-control-sm" name="moms" id="form_moms" value="<?= htmlspecialchars($nextPendingStep['moms'] ?? '') ?>" placeholder="Meeting summary...">
                                </div>
                                <div class="col-md-3 d-flex align-items-end gap-2">
                                    <div class="form-check mb-1">
                                        <input class="form-check-input" type="checkbox" name="cascade" id="form_cascade" value="1" checked>
                                        <label class="form-check-label small fw-medium" for="form_cascade">Cascade</label>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm px-3 shadow-sm" id="form_submit_btn">
                                        Update
                                    </button>
                                    <button type="button" class="btn btn-outline-danger btn-sm px-3" onclick="skipCurrentStep()">
                                        Skip
                                    </button>
                                </div>

                                <!-- Upload Section (Dynamic) -->
                                <div class="col-md-12 mt-3" id="upload_form_section" style="display: none;">
                                    <div class="row g-2 p-3 bg-light rounded-3 border">
                                        <div class="col-md-4" id="div_file_2d" style="display: none;">
                                            <label class="form-label small fw-bold">2D Design <span class="text-danger">*</span></label>
                                            <input type="file" class="form-control form-control-sm" name="file_2d" id="form_file_2d">
                                            <div id="exist_file_2d" class="small mt-1"></div>
                                        </div>
                                        <div class="col-md-4" id="div_file_3d" style="display: none;">
                                            <label class="form-label small fw-bold">3D Design <span class="text-danger">*</span></label>
                                            <input type="file" class="form-control form-control-sm" name="file_3d" id="form_file_3d">
                                            <div id="exist_file_3d" class="small mt-1"></div>
                                        </div>
                                        <div class="col-md-4" id="div_file_material_list" style="display: none;">
                                            <label class="form-label small fw-bold">Material List <span class="text-danger">*</span></label>
                                            <input type="file" class="form-control form-control-sm" name="file_material_list" id="form_file_material_list">
                                            <div id="exist_file_material_list" class="small mt-1"></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Payment Section (Visible only for payment steps) -->
                                <div class="col-md-12 pt-2 mt-2 border-top" id="payment_form_section" style="display: <?= ($nextPendingStep['payment_percentage'] > 0 || strpos($nextPendingStep['step_name'], 'Booking') !== false) ? 'block' : 'none' ?>;">
                                    <div class="d-flex align-items-center gap-4 py-2 bg-light px-3 rounded-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="is_paid" id="form_is_paid" value="1" <?= $nextPendingStep['is_paid'] ? 'checked' : '' ?>>
                                            <label class="form-check-label small fw-bold" for="form_is_paid text-success">Mark Paid</label>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="small text-muted">Amount:</span>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="paid_amount" id="form_paid_amount" value="<?= $nextPendingStep['paid_amount'] ?: $nextPendingStep['expected_amount'] ?>" style="width: 130px;">
                                        </div>
                                        <div class="d-flex align-items-center gap-2" id="form_payment_date_wrapper" style="display: <?= $nextPendingStep['is_paid'] ? 'flex' : 'none' ?>;">
                                            <span class="small text-muted">Paid On:</span>
                                            <input type="date" class="form-control form-control-sm" name="payment_date" id="form_payment_date" value="<?= $nextPendingStep['payment_date'] ?: date('Y-m-d') ?>" style="width: 140px;">
                                        </div>
                                        <div class="ms-auto">
                                            <span class="small text-muted">Expected: <span class="fw-bold text-dark">₹<?= number_format($nextPendingStep['expected_amount'], 2) ?></span></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-12 mt-2">
                                    <input type="text" class="form-control form-control-sm bg-light border-0" name="delay_comments" id="form_comments" value="<?= htmlspecialchars($nextPendingStep['delay_comments'] ?? '') ?>" placeholder="Additional notes or delay reasons..." style="font-size: 0.75rem;">
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (empty($timeline)): ?>
                <div class="alert alert-info py-4 text-center border-0 shadow-sm rounded-4">
                    <i class="bi bi-calendar-check h1 d-block text-primary mb-3"></i>
                    <h5 class="fw-bold">No Timeline Generated</h5>
                    <p class="text-muted mb-4">The project schedule hasn't been created yet. You can preview, edit dates, and skip steps based on the project budget. <br><small>Note: Once saved, the planned dates are fixed and can only be rescheduled.</small></p>

                    <button class="btn btn-primary px-4 py-2 fw-bold" onclick="generateTimelinePreview()">
                        <i class="bi bi-magic me-2"></i> Generate Project Timeline
                    </button>
                </div>
            <?php else: ?>
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                                <thead class="table-light">
                                    <tr class="text-uppercase small fw-bold">
                                        <th class="ps-4" style="width: 200px;">Step Description</th>
                                        <th>MOMs</th>
                                        <th class="text-center">Dur.</th>
                                        <th>Planned Date</th>
                                        <th class="text-center" style="width: 80px;">Delay</th>
                                        <th>Revised Timeline</th>
                                        <th>Payment</th>
                                        <th>Notes</th>
                                        <th class="text-end pe-4" style="width: 50px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $currentStage = 0;
                                    foreach ($timeline as $t):
                                        if ($currentStage != $t['stage_number']):
                                            $currentStage = $t['stage_number'];
                                    ?>
                                            <tr class="bg-light bg-opacity-50">
                                                <td colspan="9" class="fw-bold text-primary ps-4 py-2">
                                                    <i class="bi bi-layers-half me-2"></i><?= $t['stage_label'] ?>
                                                </td>
                                            </tr>
                                        <?php endif; ?>

                                        <tr class="timeline-row cursor-pointer" onclick="loadStepIntoForm(<?= htmlspecialchars(json_encode($t)) ?>)">
                                            <td class="ps-4">
                                                <div class="fw-bold"><?= $t['step_name'] ?></div>
                                                <span class="badge bg-<?= $t['status'] == 'completed' ? 'success' : 'warning text-dark' ?> rounded-pill" style="font-size: 0.7rem;">
                                                    <?= ucfirst($t['status']) ?>
                                                </span>
                                            </td>
                                            <td style="max-width: 150px;">
                                                <div class="text-truncate small" title="<?= htmlspecialchars($t['moms'] ?? '') ?>">
                                                    <?= $t['moms'] ?: '<span class="text-muted opacity-50">-</span>' ?>
                                                </div>
                                            </td>
                                            <td class="text-center fw-medium"><?= $t['gap_days'] ?></td>
                                            <td>
                                                <div class="text-dark"><?= date('d M Y', strtotime($t['planned_date'])) ?></div>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($t['rescheduled_date']):
                                                    $planned = new DateTime($t['planned_date']);
                                                    $revised = new DateTime($t['rescheduled_date']);
                                                    $delay = $planned->diff($revised)->format("%r%a");
                                                    if ($delay > 0): ?>
                                                        <span class="text-danger fw-bold">+<?= $delay ?></span>
                                                    <?php elseif ($delay < 0): ?>
                                                        <span class="text-success fw-bold"><?= $delay ?></span>
                                                    <?php else: ?>
                                                        <span class="text-muted">0</span>
                                                    <?php endif;
                                                else: ?>
                                                    <span class="text-muted opacity-50">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($t['rescheduled_date']): ?>
                                                    <div class="fw-bold text-primary"><?= date('d M Y', strtotime($t['rescheduled_date'])) ?></div>
                                                <?php else: ?>
                                                    <span class="text-muted opacity-50">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($t['payment_percentage'] > 0 || strpos($t['step_name'], 'Booking') !== false): ?>
                                                    <div class="small fw-bold <?= $t['is_paid'] ? 'text-success' : 'text-secondary' ?>">
                                                        ₹<?= number_format($t['expected_amount'], 2) ?>
                                                        <?php if ($t['is_paid']): ?>
                                                            <i class="bi bi-patch-check-fill ms-1" title="Paid on <?= date('d M Y', strtotime($t['payment_date'])) ?>"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php if (!$t['is_paid'] && $t['payment_percentage'] > 0): ?>
                                                        <div class="text-muted" style="font-size: 0.65rem;">(<?= (float)$t['payment_percentage'] ?>%)</div>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted opacity-50">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="max-width: 150px;">
                                                <div class="text-truncate small" title="<?= htmlspecialchars($t['delay_comments'] ?? '') ?>">
                                                    <?= $t['delay_comments'] ?: '<span class="text-muted opacity-50">No notes</span>' ?>
                                                </div>
                                                <div class="mt-1 d-flex gap-1">
                                                    <?php if ($t['file_2d']): ?>
                                                        <a href="<?= BASE_PATH ?>/public/uploads/projects/<?= $t['file_2d'] ?>" target="_blank" class="badge bg-info text-white text-decoration-none" title="2D File"><i class="bi bi-file-earmark-image"></i> 2D</a>
                                                    <?php endif; ?>
                                                    <?php if ($t['file_3d']): ?>
                                                        <a href="<?= BASE_PATH ?>/public/uploads/projects/<?= $t['file_3d'] ?>" target="_blank" class="badge bg-primary text-white text-decoration-none" title="3D File"><i class="bi bi-box"></i> 3D</a>
                                                    <?php endif; ?>
                                                    <?php if ($t['file_material_list']): ?>
                                                        <a href="<?= BASE_PATH ?>/public/uploads/projects/<?= $t['file_material_list'] ?>" target="_blank" class="badge bg-secondary text-white text-decoration-none" title="Material List"><i class="bi bi-list-check"></i> ML</a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td class="text-end pe-4">
                                                <i class="bi bi-chevron-right text-muted opacity-50"></i>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Preview & Edit UI (Initially Hidden) -->
        <div id="timeline-edit-area" style="display: none;">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3 border-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0">Project Timeline Preview</h5>
                        <button class="btn btn-sm btn-outline-danger border-0" onclick="cancelTimelinePreview()">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="proposed-steps-table">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Stage / Step</th>
                                    <th style="width: 200px;">Planned Date</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Proposed steps injected here -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white py-3 text-end border-0">
                    <button class="btn btn-light btn-sm me-2" onclick="cancelTimelinePreview()">Cancel</button>
                    <button class="btn btn-dark btn-sm px-4" id="save-timeline-btn" onclick="saveTimelineSteps()">
                        <i class="bi bi-check-circle me-1"></i> Confirm & Save Timeline
                    </button>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof bootstrap !== 'undefined') {

            window.loadStepIntoForm = function(step) {
                document.getElementById('form_step_id').value = step.id;
                document.getElementById('current_action_name').innerText = step.step_name;
                document.getElementById('current_action_stage').innerText = step.stage_label;
                document.getElementById('form_date').value = step.rescheduled_date || step.planned_date;
                document.getElementById('form_status').value = step.status;
                document.getElementById('form_moms').value = step.moms || '';
                document.getElementById('form_comments').value = step.delay_comments || '';

                // File requirements handling
                const uploadSection = document.getElementById('upload_form_section');
                const div2d = document.getElementById('div_file_2d');
                const div3d = document.getElementById('div_file_3d');
                const divML = document.getElementById('div_file_material_list');

                let showUpload = false;

                if (step.requires_2d == 1) {
                    div2d.style.display = 'block';
                    showUpload = true;
                    document.getElementById('exist_file_2d').innerHTML = step.file_2d ? `<a href="<?= BASE_PATH ?>/public/uploads/projects/${step.file_2d}" target="_blank" class="text-info x-small">View existing 2D</a>` : '';
                } else {
                    div2d.style.display = 'none';
                }

                if (step.requires_3d == 1) {
                    div3d.style.display = 'block';
                    showUpload = true;
                    document.getElementById('exist_file_3d').innerHTML = step.file_3d ? `<a href="<?= BASE_PATH ?>/public/uploads/projects/${step.file_3d}" target="_blank" class="text-info x-small">View existing 3D</a>` : '';
                } else {
                    div3d.style.display = 'none';
                }

                if (step.requires_material_list == 1) {
                    divML.style.display = 'block';
                    showUpload = true;
                    document.getElementById('exist_file_material_list').innerHTML = step.file_material_list ? `<a href="<?= BASE_PATH ?>/public/uploads/projects/${step.file_material_list}" target="_blank" class="text-info x-small">View existing ML</a>` : '';
                } else {
                    divML.style.display = 'none';
                }

                uploadSection.style.display = showUpload ? 'block' : 'none';

                // Payment handling
                const isPayment = (step.payment_percentage > 0 || step.step_name.includes('Booking'));
                const paymentSection = document.getElementById('payment_form_section');
                const isPaidCheck = document.getElementById('form_is_paid');
                const paidAmountInput = document.getElementById('form_paid_amount');
                const paymentDateWrapper = document.getElementById('form_payment_date_wrapper');
                const paymentDateInput = document.getElementById('form_payment_date');

                if (isPayment) {
                    paymentSection.style.display = 'block';
                    isPaidCheck.checked = step.is_paid == 1;
                    paidAmountInput.value = (step.is_paid == 1 && step.paid_amount) ? step.paid_amount : step.expected_amount;
                    paymentDateInput.value = step.payment_date || new Date().toISOString().split('T')[0];
                    paymentDateWrapper.style.display = step.is_paid == 1 ? 'flex' : 'none';

                    // Update expected display in payment section
                    paymentSection.querySelector('.fw-bold.text-dark').innerText = '₹' + parseFloat(step.expected_amount).toLocaleString('en-IN');
                } else {
                    paymentSection.style.display = 'none';
                }

                // Scroll to top of timeline for visibility
                document.getElementById('timeline-display-area').scrollIntoView({
                    behavior: 'smooth'
                });
            };

            window.skipCurrentStep = function() {
                if (!confirm('Are you sure you want to skip this step?')) return;
                document.getElementById('form_status').value = 'skipped';
                const updateForm = document.getElementById('timelineUpdateForm');
                const submitEvent = new Event('submit', {
                    cancelable: true
                });
                updateForm.dispatchEvent(submitEvent);
            };

            // Toggle payment date in form
            const isPaidCheck = document.getElementById('form_is_paid');
            if (isPaidCheck) {
                isPaidCheck.addEventListener('change', function() {
                    document.getElementById('form_payment_date_wrapper').style.display = this.checked ? 'flex' : 'none';
                });
            }

            const updateForm = document.getElementById('timelineUpdateForm');
            if (updateForm) {
                updateForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const btn = document.getElementById('form_submit_btn');
                    btn.disabled = true;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

                    const formData = new FormData(this);
                    fetch('<?= BASE_PATH ?>/estimates/update-timeline-date', {
                            method: 'POST',
                            body: formData
                        })
                        .then(r => r.json())
                        .then(data => {
                            if (data.success) {
                                location.reload();
                            } else {
                                alert(data.message || 'Failed to update step details');
                                btn.disabled = false;
                                btn.innerHTML = 'Update Step';
                            }
                        })
                        .catch(err => {
                            console.error(err);
                            btn.disabled = false;
                            btn.innerHTML = 'Update Step';
                        });
                });
            }

            window.switchTimelineEstimate = function(estimateId) {
                const projectId = '<?= $project['id'] ?>';
                fetch('<?= BASE_PATH ?>/api/project/mark-estimate-current', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: `estimate_id=${estimateId}&project_id=${projectId}`
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Failed to switch estimate.');
                        }
                    })
                    .catch(e => console.error(e));
            };

            window.generateTimelinePreview = function() {
                const displayArea = document.getElementById('timeline-display-area');
                const editArea = document.getElementById('timeline-edit-area');
                const tableBody = document.querySelector('#proposed-steps-table tbody');

                tableBody.innerHTML = '<tr><td colspan="3" class="text-center py-4"><span class="spinner-border spinner-border-sm text-primary me-2"></span> Calculating...</td></tr>';
                displayArea.style.display = 'none';
                editArea.style.display = 'block';

                fetch('<?= BASE_PATH ?>/api/project/generate-timeline?project_id=<?= $project['id'] ?>', {
                        method: 'POST'
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            renderProposedSteps(data.steps);
                        } else {
                            alert('Failed to generate preview.');
                            cancelTimelinePreview();
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        alert('Error calculating timeline.');
                        cancelTimelinePreview();
                    });
            };

            function renderProposedSteps(steps) {
                const tableBody = document.querySelector('#proposed-steps-table tbody');
                tableBody.innerHTML = '';

                let currentStage = 0;
                steps.forEach((step, index) => {
                    if (currentStage !== step.stage_number) {
                        currentStage = step.stage_number;
                        const headerTr = document.createElement('tr');
                        headerTr.className = 'table-light';
                        headerTr.innerHTML = `<td colspan="3" class="fw-bold small text-uppercase ps-4">${step.stage_label}</td>`;
                        tableBody.appendChild(headerTr);
                    }

                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td class="ps-4">
                            <div class="fw-semibold">${step.step_name}</div>
                            <input type="hidden" class="step-id-input" value="${step.step_id}">
                        </td>
                        <td>
                            <input type="date" class="form-control form-control-sm planned-date-input" value="${step.planned_date}">
                        </td>
                        <td class="text-end pe-4">
                            <button class="btn btn-xs btn-outline-danger border-0" onclick="this.closest('tr').remove()" title="Skip Step"><i class="bi bi-trash"></i></button>
                        </td>
                    `;
                    tableBody.appendChild(tr);
                });
            }

            window.cancelTimelinePreview = function() {
                document.getElementById('timeline-display-area').style.display = 'block';
                document.getElementById('timeline-edit-area').style.display = 'none';
            };

            window.saveTimelineSteps = function() {
                const btn = document.getElementById('save-timeline-btn');
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

                const steps = [];
                document.querySelectorAll('#proposed-steps-table tbody tr:not(.table-light)').forEach(tr => {
                    steps.push({
                        step_id: tr.querySelector('.step-id-input').value,
                        planned_date: tr.querySelector('.planned-date-input').value
                    });
                });

                const formData = new FormData();
                formData.append('project_id', '<?= $project['id'] ?>');
                steps.forEach((s, i) => {
                    formData.append(`steps[${i}][step_id]`, s.step_id);
                    formData.append(`steps[${i}][planned_date]`, s.planned_date);
                });

                fetch('<?= BASE_PATH ?>/api/project/save-timeline-steps', {
                        method: 'POST',
                        body: formData
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            const url = new URL(window.location.href);
                            url.searchParams.delete('generate_timeline');
                            window.location.href = url.toString();
                        } else {
                            alert(data.message || 'Error saving timeline');
                            btn.disabled = false;
                            btn.innerHTML = '<i class="bi bi-check-circle me-1"></i> Confirm & Save Timeline';
                        }
                    })
                    .catch(e => {
                        console.error(e);
                        alert('An unexpected error occurred.');
                        btn.disabled = false;
                        btn.innerHTML = '<i class="bi bi-check-circle me-1"></i> Confirm & Save Timeline';
                    });
            };
            const urlParams = new URLSearchParams(window.location.search);
            const noTimelineElement = document.querySelector('#timeline-display-area .alert-info');
            if (urlParams.get('generate_timeline') === '1' && noTimelineElement) {
                // Switch to timeline tab first
                const tabBtn = document.querySelector('[data-bs-target="#timeline"]');
                if (tabBtn) {
                    tabBtn.click();
                    setTimeout(() => window.generateTimelinePreview(), 300);
                }
            }
        }
    });
</script>

<style>
    .timeline-row:hover {
        background-color: rgba(65, 84, 241, 0.03) !important;
    }

    .cursor-pointer {
        cursor: pointer;
    }

    .ls-wide {
        letter-spacing: 0.05em;
    }
</style>