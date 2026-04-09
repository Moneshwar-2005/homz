<style>
    #chk_complete_step:checked {
        background-color: #198754 !important;
        border-color: #198754 !important;
    }

    #chk_complete_step:focus {
        box-shadow: 0 0 0 0.25rem rgba(25, 135, 84, 0.25);
    }
</style>
<div class="row">
    <div class="col-12">
        <div id="timeline-display-area">
            <?php if (empty($timeline)): ?>
                <?php if (PermissionMiddleware::hasAction('project_booking_manage')): ?>
                    <div class="d-flex justify-content-end mb-3">
                        <button class="btn btn-sm btn-dark" onclick="generateTimelinePreview()">
                            <i class="bi bi-calendar-plus me-1"></i> Create Timeline
                        </button>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php
            // Calculation logic moved for visibility/use in other parts of the timeline if needed, 
            // but the visual section is removed as per request.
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
                    $totalExpected += (float) $t['expected_amount'];
                    if ($t['is_paid'])
                        $totalPaid += (float) $t['paid_amount'];
                    if (!$nextPendingStep && $t['status'] != 'completed' && $t['status'] != 'skipped')
                        $nextPendingStep = $t;
                }
            } else if ($currentEst) {
                $totalExpected = (float) $currentEst['project_cost'];
            }
            ?>

            <!-- Dynamic Action Form -->
            <?php if ($nextPendingStep): ?>
                <?php
                $hasPayment = ($nextPendingStep['payment_percentage'] > 0 || strpos($nextPendingStep['step_name'], 'Booking') !== false);
                $isContract = (strpos($nextPendingStep['step_name'], 'Contract') !== false);
                ?>
                <div class="card border-0 shadow rounded-4 mb-4 pt-0 overflow-hidden">
                    <div class="card-header bg-dark bg-gradient text-white p-3 border-0">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <!-- Left: Step Name -->
                            <div class="d-flex align-items-center">
                                <div class="bg-white bg-opacity-25 rounded-circle p-2 me-3 d-flex align-items-center justify-content-center"
                                    style="width: 36px; height: 36px;">
                                    <i class="bi bi-play-fill text-white"></i>
                                </div>
                                <div>
                                    <small class="text-white-50 text-uppercase fw-bold d-block mb-0"
                                        style="font-size: 0.6rem; letter-spacing: 0.5px;">Active Step</small>
                                    <h6 class="mb-0 fw-bold text-white" id="current_action_name"
                                        style="font-size: 0.95rem;">
                                        <?= !empty($nextPendingStep['step_name']) ? $nextPendingStep['step_name'] : 'Unnamed Step' ?>
                                    </h6>
                                </div>
                            </div>

                            <!-- Middle: Date & Stage -->
                            <div class="d-flex align-items-center gap-4 flex-wrap">
                                <!-- Date -->
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-calendar-event text-white-50"></i>
                                    <span class="fw-bold small" id="display_due_date_text">
                                        <?= date('M d, Y', strtotime($nextPendingStep['rescheduled_date'] ?: $nextPendingStep['planned_date'])) ?>
                                    </span>
                                    <?php if (!$hasPayment): ?>
                                        <a href="javascript:void(0)" onclick="openRescheduleModal()"
                                            class="text-info x-small text-decoration-underline"
                                            style="font-size: 0.75rem;">Change</a>
                                    <?php endif; ?>
                                </div>

                                <div class="vr bg-white opacity-25 d-none d-md-block" style="height: 20px;"></div>

                                <!-- Stage -->
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-white text-dark fw-bold badge-sm"
                                        id="current_action_stage"><?= $nextPendingStep['stage_label'] ?></span>
                                </div>
                            </div>

                            <!-- Right: Status Toggle -->
                            <?php if (!$hasPayment): ?>
                                <div class="d-flex align-items-center gap-2 px-3 py-1 rounded bg-white bg-opacity-10">
                                    <label class="form-check-label fw-bold x-small mb-0 cursor-pointer" for="chk_complete_step"
                                        id="lbl_complete_step" style="font-size: 0.75rem;">In Progress</label>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch" id="chk_complete_step"
                                            style="width: 2.5em; height: 1.25em; cursor: pointer;">
                                    </div>
                                    <input type="hidden" name="status" id="form_final_status" value="pending">
                                </div>
                            <?php else: ?>
                                <div class="d-flex align-items-center gap-2 px-3 py-1 rounded bg-white bg-opacity-10">
                                    <span class="x-small fw-bold text-white"><i class="bi bi-cash-coin me-1"></i> Payment
                                        Entry</span>
                                    <input type="hidden" name="status" id="form_final_status" value="completed">
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card-body p-4 bg-white">
                        <?php if (PermissionMiddleware::hasAction('project_booking_manage')): ?>
                            <form id="timelineUpdateForm" method="POST" enctype="multipart/form-data"
                                onsubmit="return handleTimelineUpdate(this)">
                                <input type="hidden" name="id" id="form_step_id" value="<?= $nextPendingStep['id'] ?>">
                                <input type="hidden" name="date" id="form_date_display"
                                    value="<?= $nextPendingStep['rescheduled_date'] ?: $nextPendingStep['planned_date'] ?>">
                                <input type="hidden" name="is_payment_step" id="form_is_payment_step"
                                    value="<?= $hasPayment ? '1' : '0' ?>">
                                <input type="hidden" name="is_paid" id="form_is_paid_hidden"
                                    value="<?= $hasPayment ? '1' : '0' ?>">

                                <div class="d-flex flex-column gap-3">
                                    <div id="status_card" class="d-none"></div> <!-- Keep ID for JS compatibility -->

                                    <?php
                                    $matchedLockType = null;
                                    $stepNameFilter = $nextPendingStep['step_name'] ?? '';
                                    if (stripos($stepNameFilter, 'Final Presentation 1 with Interim') !== false) {
                                        $matchedLockType = 'Interim';
                                    } elseif (stripos($stepNameFilter, 'Contract Draft') !== false) {
                                        $matchedLockType = 'Contract Draft';
                                    } elseif (stripos($stepNameFilter, 'Project Sign-off by Client') !== false) {
                                        $matchedLockType = 'Contract';
                                    }
                                    
                                    if ($matchedLockType): ?>
                                        <div class="bg-primary bg-opacity-10 p-3 rounded border border-primary">
                                            <label class="small fw-bold text-dark mb-1"><i
                                                    class="bi bi-file-earmark-lock-fill me-1 text-primary"></i> Lock <?= htmlspecialchars($matchedLockType) ?> Estimate Milestone <span class="text-danger">*</span></label>
                                            <p class="x-small text-muted mb-2">Select the working estimate to lock securely as the <b><?= htmlspecialchars($matchedLockType) ?></b> milestone. This snapshot will be permanently preserved and a new draft created automatically.</p>
                                            <input type="hidden" name="lock_estimate_type" id="lock_estimate_type" value="<?= htmlspecialchars($matchedLockType) ?>">
                                            <select class="form-select form-select-sm border-primary" name="lock_estimate_id" id="lock_estimate_id" required onchange="document.getElementById('hidden_estimate_id').value = this.value;">
                                                <option value="">Select Estimate to Lock</option>
                                                <?php if (!empty($estimates)):
                                                    foreach ($estimates as $est): 
                                                        if (empty($est['is_locked']) && !in_array($est['status'], ['inactive', 'lost', 'snapshot'])): ?>
                                                            <option value="<?= $est['id'] ?>" <?= (($nextPendingStep['estimate_id'] ?? '') == $est['id']) ? 'selected' : '' ?>>
                                                                <?= htmlspecialchars($est['quote_reference']) ?> -
                                                                ₹<?= number_format((float) $est['project_cost'], 0) ?>
                                                            </option>
                                                        <?php endif;
                                                    endforeach; 
                                                endif; ?>
                                            </select>
                                            <input type="hidden" name="estimate_id" id="hidden_estimate_id" value="<?= htmlspecialchars($nextPendingStep['estimate_id'] ?? '') ?>">
                                        </div>
                                    <?php else: ?>
                                        <input type="hidden" name="estimate_id" id="hidden_estimate_id" value="<?= htmlspecialchars($nextPendingStep['estimate_id'] ?? '') ?>">
                                    <?php endif; ?>

                                    <?php if (!$hasPayment): ?>
                                        <!-- Notes / MOM -->
                                        <div class="bg-white rounded border p-3">
                                            <label class="form-label fw-bold text-dark mb-2"><i class="bi bi-chat-dots me-1"></i>
                                                Update Notes</label>
                                            <textarea class="form-control bg-light border-0 p-3" name="new_mom_text"
                                                id="form_new_mom_text" rows="3" placeholder="What happened today? (Required)"
                                                required></textarea>
                                            <input type="hidden" name="new_mom_date" value="<?= date('Y-m-d') ?>">
                                            <input type="hidden" name="delay_comments" id="form_comments">
                                        </div>
                                    <?php else: ?>
                                        <input type="hidden" name="new_mom_text" value="Payment recorded">
                                        <input type="hidden" name="new_mom_date" value="<?= date('Y-m-d') ?>">
                                        <input type="hidden" name="delay_comments" value="">
                                    <?php endif; ?>

                                    <?php if (!$hasPayment): ?>
                                        <!-- Uploads -->
                                        <?php $hasFiles = ($nextPendingStep['requires_2d'] || $nextPendingStep['requires_3d'] || $nextPendingStep['requires_material_list']); ?>
                                        <div id="upload_form_section" class="mb-3 p-3 border rounded border-dashed bg-white">
                                            <div class="small fw-bold mb-2">Project Files (Upload)</div>
                                            <div class="row g-2">
                                                <div class="col-md-4" id="div_file_2d">
                                                    <label class="small text-muted">2D <span id="req_indicator_2d"
                                                            class="text-danger fw-bold d-none">*</span></label>
                                                    <input type="file" name="file_2d" id="form_file_2d"
                                                        class="form-control form-control-sm">
                                                    <div id="exist_file_2d" class="small mt-1">
                                                        <?php if ($nextPendingStep['file_2d']): ?>
                                                            <a href="<?= BASE_PATH ?>/public/uploads/projects/<?= $nextPendingStep['file_2d'] ?>"
                                                                target="_blank" class="text-info x-small">View existing 2D</a>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="col-md-4" id="div_file_3d">
                                                    <label class="small text-muted">3D <span id="req_indicator_3d"
                                                            class="text-danger fw-bold d-none">*</span></label>
                                                    <input type="file" name="file_3d" id="form_file_3d"
                                                        class="form-control form-control-sm">
                                                    <div id="exist_file_3d" class="small mt-1">
                                                        <?php if ($nextPendingStep['file_3d']): ?>
                                                            <a href="<?= BASE_PATH ?>/public/uploads/projects/<?= $nextPendingStep['file_3d'] ?>"
                                                                target="_blank" class="text-info x-small">View existing 3D</a>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="col-md-4" id="div_file_material_list">
                                                    <label class="small text-muted">M-List <span id="req_indicator_ml"
                                                            class="text-danger fw-bold d-none">*</span></label>
                                                    <input type="file" name="file_material_list" id="form_file_material_list"
                                                        class="form-control form-control-sm">
                                                    <div id="exist_file_material_list" class="small mt-1">
                                                        <?php if ($nextPendingStep['file_material_list']): ?>
                                                            <a href="<?= BASE_PATH ?>/public/uploads/projects/<?= $nextPendingStep['file_material_list'] ?>"
                                                                target="_blank" class="text-info x-small">View existing ML</a>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <div id="payment_form_section" data-has-payment="<?= $hasPayment ? '1' : '0' ?>"
                                        data-percentage="<?= $nextPendingStep['payment_percentage'] ?? 0 ?>"
                                        data-prev-paid="<?= (float) ($nextPendingStep['prev_paid_sum'] ?? 0) ?>"
                                        data-prev-percent="<?= (float) ($nextPendingStep['prev_percent_sum'] ?? 0) ?>"
                                        data-prev-fixed="<?= (float) ($nextPendingStep['prev_fixed_sum'] ?? 0) ?>"
                                        data-is-inclusive="<?= !empty($nextPendingStep['is_inclusive_step']) ? '1' : '0' ?>"
                                        data-is-booking="<?= (strpos($nextPendingStep['step_name'], 'Booking') !== false) ? '1' : '0' ?>"
                                        style="display: <?= $hasPayment ? 'block' : 'none' ?>;">
                                        <div class="row g-2 bg-success-subtle p-3 rounded">
                                            <div class="col-12 d-flex align-items-center justify-content-between">
                                                <div class="form-check mb-0 d-none">
                                                    <input class="form-check-input" type="checkbox" value="1" checked
                                                        id="form_is_paid">
                                                </div>
                                                <div class="small fw-bold text-dark"><i class="bi bi-info-circle me-1"></i>
                                                    Record payment to complete step</div>
                                                <input type="hidden" name="payment_stage" id="form_payment_stage"
                                                    value="<?= $nextPendingStep['stage_number'] ?>">
                                            </div>

                                            <!-- Estimate Selector (Editable) -->
                                            <div class="col-md-6">
                                                <?php
                                                // Find active estimate for display
                                                $activeEst = null;
                                                if (!empty($estimates)) {
                                                    // First try to find one linked to this step
                                                    foreach ($estimates as $e) {
                                                        if (($nextPendingStep['estimate_id'] ?? '') == $e['id']) {
                                                            $activeEst = $e;
                                                            break;
                                                        }
                                                    }
                                                    // Fallback to Current
                                                    if (!$activeEst) {
                                                        foreach ($estimates as $e) {
                                                            if (!empty($e['is_current'])) {
                                                                $activeEst = $e;
                                                                break;
                                                            }
                                                        }
                                                    }
                                                    // Fallback to First
                                                    if (!$activeEst)
                                                        $activeEst = $estimates[0];
                                                }
                                                ?>
                                                <label class="small text-muted mb-1">Select Contract</label>
                                                <select class="form-select form-select-sm border-success fw-bold" 
                                                        name="estimate_id" 
                                                        id="form_estimate_id" 
                                                        <?= $hasPayment ? '' : 'disabled' ?>
                                                        onchange="updatePaymentCalculation()">
                                                    <?php if (!empty($estimates)): foreach ($estimates as $est): 
                                                        // Filter out Booked and Snapshots from dropdown
                                                        if (($est['status'] ?? '') === 'booked') continue;
                                                        if (!empty($est['is_snapshot']) || ($est['status'] ?? '') === 'snapshot') continue;
                                                        
                                                        $gstPercent = (float)($est['gst_percentage'] ?? 18);
                                                        $postGstValue = (float)$est['project_cost'] * (1 + $gstPercent / 100);
                                                    ?>
                                                        <option value="<?= $est['id'] ?>" 
                                                                data-amount="<?= $est['project_cost'] ?>" 
                                                                data-post-gst="<?= $postGstValue ?>"
                                                                data-gst="<?= $gstPercent ?>"
                                                                data-booking="<?= $est['booking_amount'] ?? 0 ?>" 
                                                                <?= ($activeEst && $activeEst['id'] == $est['id']) ? 'selected' : '' ?>>
                                                            <?= $est['quote_reference'] ?> - ₹<?= number_format($postGstValue, 0) ?> (incl. GST)
                                                        </option>
                                                    <?php endforeach; endif; ?>
                                                </select>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="small text-muted mb-1">Paid Amount (Adjustable)</label>
                                                <input type="number" step="0.01"
                                                    class="form-control form-control-sm border-success fw-bold"
                                                    name="paid_amount" id="form_paid_amount" <?= $hasPayment ? '' : 'disabled' ?>
                                                    value="<?= !empty($nextPendingStep['is_paid']) ? $nextPendingStep['paid_amount'] : $nextPendingStep['expected_amount'] ?>"
                                                    placeholder="Enter exact amount collected">

                                                <div id="form_math_breakdown"
                                                    class="x-small mt-1 p-2 bg-white rounded shadow-sm border border-success border-opacity-25"
                                                    style="display: <?= (!empty($estimates)) ? 'block' : 'none' ?>;">
                                                    <?php 
                                                    $stepPercent = (float)($nextPendingStep['payment_percentage'] ?? 0);
                                                    $gstPercent = (float)($activeEst['gst_percentage'] ?? 18);
                                                    $preGstCost = (float)($activeEst['project_cost'] ?? 0);
                                                    $currentProjectCost = $preGstCost * (1 + $gstPercent / 100); // Post-GST value
                                                    $currentPriceShare = ($currentProjectCost * $stepPercent) / 100;
                                                    $carryForward = (float)($nextPendingStep['carry_forward_amount'] ?? 0);
                                                    $bookingDeduction = (float)($nextPendingStep['booking_deduction'] ?? 0);
                                                    $targetAmount = $currentPriceShare - $bookingDeduction + $carryForward;
                                                    ?>

                                                    <div class="fw-bold mb-2 text-dark" style="font-size: 0.7rem;">CALCULATION
                                                        BREAKDOWN</div>

                                                    <?php if ($stepPercent > 0): ?>
                                                        <div class="d-flex justify-content-between text-muted mb-1">
                                                            <span><?= $stepPercent ?>% Milestone Share:</span>
                                                            <span
                                                                class="fw-medium">₹<?= number_format($currentPriceShare, 0) ?></span>
                                                        </div>
                                                    <?php endif; ?>

                                                    <?php if ($bookingDeduction > 0): ?>
                                                        <div
                                                            class="d-flex justify-content-between text-danger mb-1 pb-1 border-bottom">
                                                            <span>Less: Booking Amount:</span>
                                                            <span
                                                                class="fw-bold">-₹<?= number_format($bookingDeduction, 0) ?></span>
                                                        </div>
                                                    <?php endif; ?>

                                                    <?php if (abs($carryForward) > 1): ?>
                                                        <div
                                                            class="d-flex justify-content-between <?= $carryForward > 0 ? 'text-danger' : 'text-success' ?> fw-bold mb-1">
                                                            <span>Balance from Previous Stages:</span>
                                                            <span><?= $carryForward > 0 ? '+' : '-' ?>₹<?= number_format(abs($carryForward), 0) ?></span>
                                                        </div>

                                                        <?php if (!empty($nextPendingStep['adjustment_breakdown'])): ?>
                                                            <div class="mb-1">
                                                                <button class="btn btn-link btn-sm p-0 text-decoration-none text-muted"
                                                                    type="button" data-bs-toggle="collapse"
                                                                    data-bs-target="#form-breakdown-detail" aria-expanded="false"
                                                                    style="font-size: 0.65rem;">
                                                                    <i class="bi bi-chevron-right me-1"></i> View stage-wise split
                                                                </button>
                                                                <div class="collapse mt-1" id="form-breakdown-detail">
                                                                    <div class="border rounded p-2 bg-light">
                                                                        <?php foreach ($nextPendingStep['adjustment_breakdown'] as $adj): ?>
                                                                            <div class="d-flex justify-content-between align-items-start mb-1 pb-1 border-bottom"
                                                                                style="font-size: 0.6rem;">
                                                                                <div class="flex-grow-1">
                                                                                    <div class="fw-bold text-dark">
                                                                                        <?= htmlspecialchars($adj['name']) ?>
                                                                                    </div>
                                                                                    <div class="text-muted">
                                                                                        Required: ₹<?= number_format($adj['ideal'], 0) ?> |
                                                                                        Collected: ₹<?= number_format($adj['paid'], 0) ?>
                                                                                    </div>
                                                                                </div>
                                                                                <div class="text-end ms-2">
                                                                                    <span class="badge bg-danger"
                                                                                        style="font-size: 0.55rem;">-₹<?= number_format($adj['diff'], 0) ?></span>
                                                                                </div>
                                                                            </div>
                                                                        <?php endforeach; ?>
                                                                        <div class="d-flex justify-content-between fw-bold pt-1"
                                                                            style="font-size: 0.6rem;">
                                                                            <span>Total Deficit:</span>
                                                                            <span
                                                                                class="text-danger">₹<?= number_format(abs($carryForward), 0) ?></span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        <?php endif; ?>
                                                    <?php endif; ?>

                                                    <div class="d-flex justify-content-between fw-bold text-success border-top pt-1 mt-1"
                                                        style="font-size: 0.75rem;">
                                                        <span>Target Amount:</span>
                                                        <span
                                                            id="form_base_display">₹<?= number_format(max(0, $targetAmount), 0) ?></span>
                                                    </div>
                                                </div>

                                                <div id="form_full_collect_msg" class="x-small text-muted mt-1 px-1"
                                                    style="display: <?= (abs($carryForward) <= 1 && $bookingDeduction == 0) ? 'block' : 'none' ?>;">
                                                    Standard milestone collection
                                                </div>
                                            </div>


                                            <div class="col-md-6">
                                                <label class="small text-muted mb-1">Payment Date</label>
                                                <input type="date" class="form-control form-control-sm" name="payment_date"
                                                    id="form_payment_date" <?= $hasPayment ? '' : 'disabled' ?>
                                                    value="<?= $nextPendingStep['payment_date'] ?: date('Y-m-d') ?>"
                                                    data-planned-date="<?= $nextPendingStep['rescheduled_date'] ?: $nextPendingStep['planned_date'] ?>">
                                                <div id="payment_delay_indicator" class="x-small mt-1 text-danger fw-bold"
                                                    style="display: none;">
                                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>Payment delayed
                                                </div>
                                                <input type="hidden" name="is_delayed" id="form_is_delayed" value="0">
                                            </div>

                                            <div class="col-md-6">
                                                <label class="small text-muted mb-1">Payment Proof <span
                                                        class="text-danger fw-bold">*</span></label>
                                                <input type="file" name="payment_proof" id="form_payment_proof"
                                                    class="form-control form-control-sm" <?= $hasPayment ? 'required' : 'disabled' ?>>
                                            </div>
                                        </div>
                                    </div>



                                    <!-- Actions (Moved to Bottom) -->
                                    <div class="d-grid gap-2 mt-2">
                                        <button type="submit" class="btn btn-dark btn-lg py-3 fw-bold shadow-sm rounded-3"
                                            id="form_submit_btn">
                                            <i class="bi bi-check2-circle me-2"></i> Save Update
                                        </button>
                                    </div>
                                    <div class="text-center">
                                        <?php if (!$hasPayment): ?>
                                            <a href="javascript:void(0)" onclick="openSkipModal()"
                                                class="text-muted small text-decoration-none">Not applicable? Show Skip Options</a>
                                            <span class="mx-2 text-muted">|</span>
                                        <?php endif; ?>
                                        <a href="javascript:void(0)" onclick="openMOMs(<?= $nextPendingStep['id'] ?>)"
                                            class="text-muted small text-decoration-none">View History</a>
                                    </div>

                                </div> <!-- Close Flex Stack -->
                            </form>
                        <?php else: ?>
                            <div class="alert alert-info border-0 bg-light-primary text-primary"><i
                                    class="bi bi-info-circle me-2"></i>You do not have permission to update the timeline.</div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (empty($timeline)): ?>
                <div class="alert alert-info py-4 text-center border-0 shadow-sm rounded-4">
                    <i class="bi bi-calendar-check h1 d-block text-primary mb-3"></i>
                    <h5 class="fw-bold">No Timeline Generated</h5>
                    <p class="text-muted mb-4">The project schedule hasn't been created yet. You can preview, edit dates,
                        and skip steps based on the project budget. <br><small>Note: Once saved, the planned dates are fixed
                            and can only be rescheduled.</small></p>

                    <button class="btn btn-dark px-4 py-2 fw-bold" onclick="generateTimelinePreview()">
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
                                        <th class="text-center">Plan Gap</th>
                                        <th class="text-center">Act Gap</th>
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
                                    $prevDateRef = null;
                                    foreach ($timeline as $t):
                                        if ($currentStage != $t['stage_number']):
                                            $currentStage = $t['stage_number'];
                                            ?>
                                            <tr class="bg-light bg-opacity-50">
                                                <td colspan="10" class="fw-bold text-primary ps-4 py-2">
                                                    <i class="bi bi-layers-half me-2"></i><?= $t['stage_label'] ?>
                                                </td>
                                            </tr>
                                        <?php endif; ?>

                                        <?php
                                        $isNextPending = (isset($nextPendingStep) && $nextPendingStep['id'] == $t['id']);
                                        $rowCls = $isNextPending ? 'timeline-row cursor-pointer shadow-sm border-start border-5 border-dark bg-white' : 'text-muted bg-light opacity-75';
                                        $clickAttr = $isNextPending ? 'onclick="loadStepIntoForm(' . htmlspecialchars(json_encode($t)) . ')"' : '';
                                        ?>
                                        <tr class="<?= $rowCls ?>" data-step-id="<?= $t['id'] ?>" <?= $clickAttr ?>>
                                            <td class="ps-4">
                                                <div class="fw-bold text-dark">
                                                    <?= !empty($t['step_name']) ? htmlspecialchars($t['step_name']) : 'Unnamed Step' ?>
                                                </div>
                                                <span
                                                    class="step-status-badge badge bg-<?= $t['status'] == 'completed' ? 'success' : ($t['status'] == 'skipped' ? 'secondary' : 'warning text-dark') ?> rounded-pill"
                                                    style="font-size: 0.7rem;">
                                                    <?= ucfirst($t['status']) ?>
                                                </span>
                                            </td>
                                            <td style="max-width: 150px;">
                                                <button class="btn btn-sm btn-outline-info w-100"
                                                    onclick="event.stopPropagation(); openMOMs(<?= $t['id'] ?>)">
                                                    <i class="bi bi-journal-text me-1"></i> View MOMs
                                                </button>
                                            </td>
                                            <td class="text-center text-muted"><?= $t['gap_days'] ?></td>
                                            <td class="text-center fw-medium">
                                                <?php
                                                $currDate = new DateTime($t['rescheduled_date'] ?: $t['planned_date']);
                                                if ($prevDateRef) {
                                                    echo $prevDateRef->diff($currDate)->format("%a");
                                                } else {
                                                    echo 0;
                                                }
                                                $prevDateRef = $currDate;
                                                ?>
                                            </td>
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
                                                    <div class="fw-bold text-primary">
                                                        <?= date('d M Y', strtotime($t['rescheduled_date'])) ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted opacity-50">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($t['payment_percentage'] > 0 || strpos($t['step_name'], 'Booking') !== false): ?>
                                                    <?php if ($t['is_paid']): ?>
                                                        <div class="small fw-bold text-success">
                                                            Paid: ₹<?= number_format($t['expected_amount'], 2) ?>
                                                        </div>
                                                        <?php
                                                        $base = $t['base_expected'] ?? 0;
                                                        $paid = $t['expected_amount']; // For completed steps, expected=paid in Service
                                                        $diff = $paid - $base;
                                                        ?>
                                                        <?php if ($base > 0): ?>
                                                            <div class="text-muted" style="font-size: 0.65rem;">
                                                                (Base: ₹<?= number_format($base, 0) ?>)
                                                            </div>
                                                            <?php if ($diff < -1): ?>
                                                                <div class="text-danger fw-bold" style="font-size: 0.65rem;">
                                                                    Shortfall: ₹<?= number_format(abs($diff), 0) ?>
                                                                </div>
                                                            <?php elseif ($diff > 1): ?>
                                                                <div class="text-success fw-bold" style="font-size: 0.65rem;">
                                                                    Excess: ₹<?= number_format($diff, 0) ?>
                                                                </div>
                                                            <?php endif; ?>
                                                        <?php endif; ?>

                                                        <i class="bi bi-patch-check-fill ms-1 text-primary"
                                                            title="Paid on <?= date('d M Y', strtotime($t['payment_date'])) ?>"></i>

                                                        <?php
                                                        $linkedEst = null;
                                                        // Logic to find Estimate
                                                        if (!empty($t['estimate_id'])) {
                                                            foreach ($estimates as $est) {
                                                                if ($est['id'] == $t['estimate_id']) {
                                                                    $linkedEst = $est;
                                                                    break;
                                                                }
                                                            }
                                                        } elseif (strpos($t['step_name'], 'Booking') !== false) {
                                                            // Fallback: Find the estimate marked as 'booked'
                                                            foreach ($estimates as $est) {
                                                                if (strtolower($est['status']) === 'booked') {
                                                                    $linkedEst = $est;
                                                                    break;
                                                                }
                                                            }
                                                        }

                                                        if ($linkedEst): ?>
                                                            <a href="<?= BASE_PATH ?>/estimates/edit/<?= $linkedEst['token'] ?>"
                                                                target="_blank"
                                                                class="badge bg-white text-dark border ms-1 text-decoration-none"
                                                                style="font-size: 0.65rem;">
                                                                <i class="bi bi-file-earmark-text me-1"></i>
                                                                <?= $linkedEst['quote_reference'] ?>
                                                            </a>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <!-- Pending Step Logic -->
                                                        <div class="small fw-bold text-dark">
                                                            ₹<?= number_format($t['expected_amount'], 2) ?>
                                                            <?php if (!empty($t['adjustment_amount']) && $t['adjustment_amount'] > 1): ?>
                                                                <span class="text-danger ms-1"
                                                                    style="font-size: 0.75rem;">(+₹<?= number_format($t['adjustment_amount'], 0) ?>
                                                                    Extra)</span>
                                                            <?php elseif (!empty($t['adjustment_amount']) && $t['adjustment_amount'] < -1): ?>
                                                                <span class="text-success ms-1"
                                                                    style="font-size: 0.75rem;">(-₹<?= number_format(abs($t['adjustment_amount']), 0) ?>
                                                                    Adj.)</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if (!$t['is_paid'] && ($t['payment_percentage'] > 0 || strpos($t['step_name'], 'Booking') !== false)): ?>
                                                        <div class="text-muted" style="font-size: 0.65rem;">
                                                            (Base:
                                                            ₹<?= number_format(($t['base_expected'] ?? $t['expected_amount']), 0) ?>)
                                                        </div>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted opacity-50">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="max-width: 150px;">
                                                <div class="text-truncate small"
                                                    title="<?= htmlspecialchars($t['delay_comments'] ?? '') ?>">
                                                    <?= $t['delay_comments'] ?: '<span class="text-muted opacity-50">No notes</span>' ?>
                                                </div>
                                                <div class="mt-1 d-flex gap-1">
                                                    <?php if ($t['file_2d']): ?>
                                                        <a href="<?= BASE_PATH ?>/public/uploads/projects/<?= $t['file_2d'] ?>"
                                                            target="_blank" class="badge bg-info text-white text-decoration-none"
                                                            title="2D File"><i class="bi bi-file-earmark-image"></i> 2D</a>
                                                    <?php endif; ?>
                                                    <?php if ($t['file_3d']): ?>
                                                        <a href="<?= BASE_PATH ?>/public/uploads/projects/<?= $t['file_3d'] ?>"
                                                            target="_blank" class="badge bg-primary text-white text-decoration-none"
                                                            title="3D File"><i class="bi bi-box"></i> 3D</a>
                                                    <?php endif; ?>
                                                    <?php if ($t['file_material_list']): ?>
                                                        <a href="<?= BASE_PATH ?>/public/uploads/projects/<?= $t['file_material_list'] ?>"
                                                            target="_blank"
                                                            class="badge bg-secondary text-white text-decoration-none"
                                                            title="Material List"><i class="bi bi-list-check"></i> ML</a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td class="text-end pe-4">
                                                <button class="btn btn-sm btn-light border me-1"
                                                    onclick="event.stopPropagation(); openComments(<?= $t['id'] ?>)"
                                                    title="Comments">
                                                    <i class="bi bi-chat-dots"></i>
                                                </button>
                                                <i class="bi bi-chevron-right text-muted opacity-50 ms-2"></i>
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
                                    <th style="width: 120px;">Delay (Days)</th>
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
    window.BASE_PATH = '<?= BASE_PATH ?>';
    window.PROJECT_ID = '<?= $project['id'] ?>';
    window.PROJECT_ID = '<?= $project['id'] ?>';
</script>

<!-- MOM Modal -->
<div class="modal fade" id="momModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Minutes of Meeting</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="mom-list" class="mb-3" style="max-height: 400px; overflow-y: auto;"></div>
                <!-- MOM Addition is now done via the main update form -->
            </div>
        </div>
    </div>
</div>

<!-- Comments Modal -->
<div class="modal fade" id="commentsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Comments</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="comments-list" class="mb-3" style="max-height: 300px; overflow-y: auto;"></div>
                <hr>
                <h6>Add Comment</h6>
                <form id="add-comment-form">
                    <input type="hidden" name="tracking_id" id="comment-tracking-id">
                    <textarea class="form-control mb-2" name="text" rows="2" placeholder="Write a comment..."
                        required></textarea>
                    <button type="submit" class="btn btn-primary btn-sm">Post Comment</button>
                </form>
            </div>
        </div>
    </div>
</div>
<!-- Reschedule Modal -->
<?php if ($nextPendingStep): ?>
    <div class="modal fade" id="rescheduleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-primary text-white">
                    <h6 class="modal-title fw-bold"><i class="bi bi-calendar-range me-2"></i>Reschedule Step</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <form id="formReschedule">
                        <p class="text-muted small mb-3">Change the planned date for
                            <strong><?= $nextPendingStep['step_name'] ?? 'this step' ?></strong>. Future steps will
                            shift automatically.
                        </p>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">New Date</label>
                            <input type="date" class="form-control" name="date" required
                                value="<?= ($nextPendingStep['rescheduled_date'] ?? $nextPendingStep['planned_date']) ?? '' ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Reason for Change</label>
                            <textarea class="form-control" name="delay_comments" rows="3"
                                placeholder="Why is this date changing?" required></textarea>
                        </div>
                        <input type="hidden" name="status" value="reschedule">
                        <input type="hidden" name="id" value="<?= $nextPendingStep['id'] ?>">
                        <input type="hidden" name="cascade" value="1">

                        <div class="d-flex justify-content-end">
                            <button type="button" class="btn btn-light me-2" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary fw-bold">Confirm Reschedule</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Skip Modal -->
<?php if ($nextPendingStep): ?>
    <div class="modal fade" id="skipModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title fw-bold"><i class="bi bi-slash-circle me-2"></i>Skip Step</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <form id="formSkip">
                        <p class="text-danger small mb-3 bg-danger-subtle p-2 rounded">
                            <i class="bi bi-exclamation-triangle me-1"></i> Warning: Using 'Skip' means this task will
                            not be tracked or completed.
                        </p>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Reason for Skipping</label>
                            <textarea class="form-control" name="delay_comments" rows="3"
                                placeholder="Why is this step being skipped?" required></textarea>
                        </div>
                        <input type="hidden" name="status" value="skipped">
                        <input type="hidden" name="id" value="<?= $nextPendingStep['id'] ?>">
                        <input type="hidden" name="date"
                            value="<?= ($nextPendingStep['rescheduled_date'] ?? $nextPendingStep['planned_date']) ?? '' ?>">
                        <input type="hidden" name="cascade" value="1">

                        <div class="d-flex justify-content-end">
                            <button type="button" class="btn btn-light me-2" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger fw-bold">Confirm Skip</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
<script src="<?= BASE_PATH ?>/public/assets/js/sales/projects/timeline.js?v=<?= time() ?>"></script>
<script>
    window.handleTimelineUpdate = function (form) {
        const btn = document.getElementById("form_submit_btn");
        const chk = document.getElementById('chk_complete_step');

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = 'Saving...';
        }

        const fd = new FormData(form);
        const paymentSection = document.getElementById('payment_form_section');
        const isPaymentVisible = paymentSection && paymentSection.style.display !== 'none';
        const isPaidHidden = document.getElementById('form_is_paid_hidden');

        if (isPaymentVisible) {
            const proof = document.getElementById('form_payment_proof');
            if (proof && (!proof.files || proof.files.length === 0)) {
                alert("Please upload payment proof to continue.");
                if (btn) { btn.disabled = false; btn.innerHTML = 'Save Update'; }
                return false;
            }
            fd.set('status', 'completed');
            fd.set('is_paid', '1');
        } else {
            // Ensure is_paid is 0 if it's not a payment step update
            fd.set('is_paid', '0');
            if (chk && chk.checked) {
                fd.set('status', 'completed');
            }
        }

        fetch('<?= BASE_PATH ?>/estimates/update-timeline-date', {
            method: 'POST',
            body: fd
        })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', 'timeline');
                    window.location.href = url.toString();
                } else {
                    alert("Server: " + (data.message || 'Error'));
                    if (btn) { btn.disabled = false; btn.innerHTML = 'Save Update'; }
                }
            })
            .catch(err => {
                alert("Network Error: Check console");
                if (btn) { btn.disabled = false; btn.innerHTML = 'Save Update'; }
            });

        return false; // Very important: prevents native form submission
    };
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

    .delay-input {
        text-align: center;
        background-color: #f8f9fa;
    }
</style>