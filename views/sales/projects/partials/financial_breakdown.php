<?php
$receipts = $receipts ?? [];
$timeline = $timeline ?? [];
$estimates = $estimates ?? [];
// Calculate overall totals
$totalExpected = 0;
$totalPaid = 0;
$balance = 0;
foreach ($timeline as $t) {
    if ($t['is_paid'] || in_array($t['status'], ['skipped', 'completed'])) {
        $totalExpected += (float)$t['expected_amount'];
        $totalPaid += (float)$t['paid_amount'];
    }
}
// Find current pending total manually
$currentEst = null;
foreach ($estimates as $e) {
    if (!empty($e['is_current'])) {
        $currentEst = $e;
        break;
    }
}
if (!$currentEst && !empty($estimates)) $currentEst = $estimates[0];
$totalProjectValue = $currentEst ? (float)$currentEst['project_cost'] : 0;
$balance = $totalProjectValue - $totalPaid;
$progress = $totalProjectValue > 0 ? ($totalPaid / $totalProjectValue) * 100 : 0;
?>

<div class="row mb-4">
    <!-- Summary Header -->
    <div class="col-12">
        <div class="card border-0 shadow-sm bg-primary bg-opacity-10 mb-4">
            <div class="card-body p-4">
                <div class="row align-items-center">
                    <div class="col-md-3 border-end border-primary border-opacity-25">
                        <div class="text-uppercase text-primary fw-bold small opacity-75 letter-spacing-1">Current Contract Value</div>
                        <div class="h3 fw-bold text-dark mb-0">₹<?= number_format($totalProjectValue, 0) ?></div>
                        <div class="small text-muted mt-1">Ref: <?= $currentEst['quote_reference'] ?? 'N/A' ?></div>
                    </div>
                    <div class="col-md-3 border-end border-primary border-opacity-25 ps-4">
                        <div class="text-uppercase text-success fw-bold small opacity-75 letter-spacing-1">Total Collected</div>
                        <div class="h3 fw-bold text-success mb-0">₹<?= number_format($totalPaid, 0) ?></div>
                        <div class="small text-muted mt-1"><?= number_format($progress, 1) ?>% of total</div>
                    </div>
                    <div class="col-md-3 ps-4">
                        <div class="text-uppercase text-danger fw-bold small opacity-75 letter-spacing-1">Outstanding Balance</div>
                        <div class="h3 fw-bold text-danger mb-0">₹<?= number_format($balance, 0) ?></div>
                        <div class="small text-muted mt-1">To be collected</div>
                    </div>
                     <div class="col-md-3 ps-4 text-end">
                        <button class="btn btn-outline-primary btn-sm" onclick="window.print()"><i class="bi bi-printer me-2"></i> Print Statement</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Breakdown Table -->
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white py-3 border-0">
                <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-list-columns-reverse me-2"></i>Stage-wise Financial Breakdown</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.9rem;">
                        <thead class="table-light">
                            <tr class="text-uppercase small fw-bold text-secondary">
                                <th class="ps-4" style="width: 25%;">Stage / Milestone</th>
                                <th class="text-end" style="width: 15%;">Original Plan</th>
                                <th class="text-end" style="width: 15%;">Current Target</th>
                                <th class="text-end" style="width: 15%;">Variance</th>
                                <th class="text-end" style="width: 15%;">Collected</th>
                                <th class="text-center" style="width: 15%;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $runningTotal = 0;
                            $count = 0;
                            
                            // 1. Calculate Project-Level Totals for accurate % benchmarking
                            $totalLockedBase = 0;
                            $totalCurrentTarget = 0;
                            foreach ($timeline as $t) {
                                if ($t['payment_percentage'] > 0 || strpos($t['step_name'], 'Booking') !== false) {
                                    $totalLockedBase += (float)($t['base_expected'] ?? $t['expected_amount']); 
                                    $totalCurrentTarget += (float)$t['expected_amount'];
                                }
                            }
                            if ($totalLockedBase == 0) $totalLockedBase = $totalCurrentTarget;
                            $projectValueDiff = $totalCurrentTarget - $totalLockedBase;
                            $bookingAmountDetected = 0;

                            foreach ($timeline as $t): 
                                $isBooking = strpos($t['step_name'], 'Booking') !== false;
                                if (!$isBooking && (float)$t['payment_percentage'] <= 0 && empty($t['adjustment_amount'])) continue;
                                
                                $count++;
                                // Determine Status Badge
                                $statusBadge = '';
                                if ($t['is_paid']) {
                                    $statusBadge = '<span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3">Paid</span>';
                                } elseif ($t['status'] == 'completed') {
                                    $statusBadge = '<span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-3">Completed</span>';
                                } else {
                                    $statusBadge = '<span class="badge bg-warning bg-opacity-10 text-warning text-dark rounded-pill px-3">Pending</span>';
                                }

                                // Calculations
                                $stepPercent = (float)$t['payment_percentage'];
                                
                                // 1. Base (Locked)
                                $base = (float)($t['base_expected'] ?? 0);
                                if ($base <= 0 && $isBooking) $base = (float)$t['expected_amount'];
                                if ($base <= 0 && $stepPercent > 0) {
                                    $base = ($totalLockedBase * $stepPercent) / 100;
                                }

                                // 2. Revised (Current)
                                $revised = (float)$t['expected_amount'];
                                
                                // 3. Deviation
                                $deviation = $revised - $base;
                                
                                // 4. Analysis
                                $impactFromValueIncrease = 0;
                                $manualAdjustment = 0;
                                
                                if ($stepPercent > 0) {
                                    $impactFromValueIncrease = ($projectValueDiff * $stepPercent) / 100;
                                    $manualAdjustment = $deviation - $impactFromValueIncrease;
                                } else {
                                    $manualAdjustment = $deviation;
                                }

                                // 5. Find Receipts
                                $stageReceipts = [];
                                if (isset($t['stage_number'])) {
                                    foreach ($receipts as $r) {
                                        if (isset($r['payment_stage']) && $r['payment_stage'] == $t['stage_number']) {
                                            $stageReceipts[] = $r;
                                        }
                                    }
                                }

                                $collected = (float)$t['paid_amount'];
                            ?>
                            <?php 
                                $isTenPercentStage = false;
                                $theoreticalTenPercent = ($totalCurrentTarget * 10) / 100;
                                // Simple check: If step percent is explicitly 10 OR calculated amount + booking matches 10%
                                if (($stepPercent == 10 || abs(($base + $bookingAmountDetected) - $theoreticalTenPercent) < 500) && $bookingAmountDetected > 0) {
                                    $isTenPercentStage = true;
                                }
                            ?>
                            <tr class="border-bottom">
                                <td class="ps-4 align-top py-3" style="cursor: pointer;" onclick="const el = document.getElementById('details-<?= $count ?>'); const bsCollapse = new bootstrap.Collapse(el, {toggle: true});">
                                    <div class="d-flex align-items-start">
                                        <button class="btn btn-sm btn-link p-0 me-2 text-decoration-none text-muted collapsed" type="button">
                                            <i class="bi bi-chevron-down"></i>
                                        </button>
                                        <div>
                                            <div class="fw-bold text-dark"><?= $t['step_name'] ?></div>
                                            <div class="small text-muted"><?= $t['stage_label'] ?></div>
                                            <?php if ($isTenPercentStage): ?>
                                                <div class="badge bg-info bg-opacity-10 text-dark border-info border mt-1" title="Adjusted for booking amount">
                                                    10% - Booking Amount
                                                </div>
                                            <?php elseif ($stepPercent > 0): ?>
                                                <div class="badge bg-light text-dark border mt-1"><?= $stepPercent ?>% Stage</div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-end align-top py-3">
                                    <div class="fw-medium text-muted">₹<?= number_format($base, 0) ?></div>
                                    <?php if ($isTenPercentStage): ?>
                                        <div class="x-small text-muted opacity-75">
                                            (10% of Total - Booking)
                                        </div>
                                    <?php elseif ($stepPercent > 0): ?>
                                        <div class="x-small text-muted opacity-75">
                                            (<?= $stepPercent ?>% of ₹<?= number_format($totalLockedBase/1000, 1) ?>k)
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end align-top py-3">
                                    <div class="fw-bold text-dark">₹<?= number_format($revised, 0) ?></div>
                                    <?php if ($isTenPercentStage): ?>
                                        <div class="x-small text-info opacity-75 fw-bold">
                                            Adjusted for Booking
                                        </div>
                                    <?php elseif ($stepPercent > 0): ?>
                                        <div class="x-small text-info opacity-75">
                                            (<?= $stepPercent ?>% of ₹<?= number_format($totalCurrentTarget/1000, 1) ?>k)
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end align-top py-3">
                                    <?php if (abs($deviation) > 1): ?>
                                        <div class="<?= $deviation > 0 ? 'text-danger' : 'text-success' ?> fw-bold small">
                                            <?= $deviation > 0 ? '+' : '' ?>₹<?= number_format($deviation, 0) ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end align-top py-3">
                                    <?php if ($collected > 0): ?>
                                        <span class="text-success fw-bold">₹<?= number_format($collected, 0) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted small opacity-50">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center align-top py-3">
                                    <?= $statusBadge ?>
                                </td>
                            </tr>
                            <!-- Detailed Breakdown Row (Accordion) -->
                            <tr>
                                <td colspan="6" class="p-0 border-0">
                                    <div class="collapse" id="details-<?= $count ?>">
                                        <div class="px-5 py-4 bg-light bg-opacity-10 border-bottom">
                                            <div class="row">
                                                <!-- Friendly Explanation -->
                                                <div class="col-md-7 border-end pe-5">
                                                    <h6 class="fw-bold text-dark mb-3 x-small text-uppercase letter-spacing-1 text-secondary">
                                                        Understanding this Amount
                                                    </h6>
                                                    
                                                    <ul class="list-unstyled small mb-0">
                                                        <!-- 1. The Standard Share (with Booking logic) -->
                                                        <?php 
                                                            $isTenPercentStage = false;
                                                            $theoreticalTenPercent = ($totalCurrentTarget * 10) / 100;
                                                            if (($stepPercent == 10 || abs(($base + $bookingAmountDetected) - $theoreticalTenPercent) < 500) && $bookingAmountDetected > 0) {
                                                                $isTenPercentStage = true;
                                                            }
                                                        ?>

                                                        <?php if ($isTenPercentStage): ?>
                                                            <li class="d-flex justify-content-between align-items-center mb-1 text-muted">
                                                                <div>
                                                                    <span>10% of Project Value</span>
                                                                    <div class="x-small opacity-75">(10% of ₹<?= number_format($totalCurrentTarget, 0) ?>)</div>
                                                                </div>
                                                                <span>₹<?= number_format($theoreticalTenPercent, 0) ?></span>
                                                            </li>
                                                            <li class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-light text-danger">
                                                                <div>
                                                                    <span>Less: Booking Amount</span>
                                                                    <div class="x-small opacity-75">(Adjusted from initial payment)</div>
                                                                </div>
                                                                <span>- ₹<?= number_format($bookingAmountDetected, 0) ?></span>
                                                            </li>
                                                            <li class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-light">
                                                                <div>
                                                                    <span class="fw-bold text-muted me-2">1. Net Payable Share</span>
                                                                    <span class="text-muted fst-italic">(10% - Booking)</span>
                                                                </div>
                                                                <span class="fw-medium text-muted">₹<?= number_format($base, 0) ?></span>
                                                            </li>
                                                        <?php else: ?>
                                                            <li class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-light">
                                                                <div>
                                                                    <span class="fw-bold text-muted me-2">1. Original Plan</span>
                                                                    <div class="text-muted x-small">
                                                                        <?= $stepPercent ?>% of Total Project Value (₹<?= number_format($totalCurrentTarget, 0) ?>)
                                                                    </div>
                                                                </div>
                                                                <span class="fw-medium text-muted">₹<?= number_format($base, 0) ?></span>
                                                            </li>
                                                        <?php endif; ?>

                                                        <!-- 2. Value Increase -->
                                                        <?php if (abs($impactFromValueIncrease) > 1): ?>
                                                        <li class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-light">
                                                            <div>
                                                                <span class="fw-bold text-dark me-2">2. Value Growth</span>
                                                                <div class="text-muted x-small">
                                                                    Your share (<?= $stepPercent ?>%) of the total increase (₹<?= number_format($projectValueDiff, 0) ?>)
                                                                </div>
                                                            </div>
                                                            <span class="fw-bold text-success">+ ₹<?= number_format($impactFromValueIncrease, 0) ?></span>
                                                        </li>
                                                        <?php endif; ?>

                                                        <!-- 3. Adjustments -->
                                                        <?php if (abs($manualAdjustment) > 1): ?>
                                                        <li class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-light">
                                                            <div>
                                                                <span class="fw-bold text-dark me-2">3. Extra Adjustments</span>
                                                                <div class="text-muted x-small">Manual variations applied to this stage</div>
                                                            </div>
                                                            <span class="fw-bold <?= $manualAdjustment > 0 ? 'text-success' : 'text-danger' ?>">
                                                                <?= $manualAdjustment > 0 ? '+' : '' ?> ₹<?= number_format($manualAdjustment, 0) ?>
                                                            </span>
                                                        </li>
                                                        <?php endif; ?>

                                                        <!-- Total -->
                                                        <li class="d-flex justify-content-between align-items-center mt-3 pt-1">
                                                            <div>
                                                                <span class="fw-bold text-dark h6 mb-0">Total Payable Now</span>
                                                                <div class="x-small text-muted">Final amount for this stage</div>
                                                            </div>
                                                            <span class="fw-bold text-primary h6 mb-0">₹<?= number_format($revised, 0) ?></span>
                                                        </li>
                                                    </ul>
                                                </div>

                                                <!-- Payment Status & History -->
                                                <div class="col-md-5 ps-5">
                                                    <h6 class="fw-bold text-dark mb-3 x-small text-uppercase letter-spacing-1 text-secondary">
                                                        Payment Status
                                                    </h6>
                                                    
                                                    <?php $stageBalance = $revised - $collected; ?>
                                                    
                                                    <?php if ($stageBalance <= 0): ?>
                                                        <div class="alert alert-success d-flex align-items-center py-2 px-3 mb-3 border-0 bg-success bg-opacity-10">
                                                            <i class="bi bi-check-circle-fill text-success me-2 fs-5"></i>
                                                            <div>
                                                                <div class="fw-bold text-success small">Fully Paid</div>
                                                                <div class="x-small text-muted">Thank you! This stage is clear.</div>
                                                            </div>
                                                        </div>
                                                    <?php elseif ($collected > 0): ?>
                                                        <div class="alert alert-warning d-flex align-items-center py-2 px-3 mb-3 border-0 bg-warning bg-opacity-10">
                                                            <i class="bi bi-pie-chart-fill text-warning me-2 fs-5"></i>
                                                            <div class="w-100">
                                                                <div class="d-flex justify-content-between fw-bold text-dark small">
                                                                    <span>Partially Paid</span>
                                                                    <span>Due: ₹<?= number_format($stageBalance, 0) ?></span>
                                                                </div>
                                                                <div class="progress mt-1" style="height: 4px;">
                                                                    <div class="progress-bar bg-warning" style="width: <?= ($collected/$revised)*100 ?>%"></div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="alert alert-secondary d-flex align-items-center py-2 px-3 mb-3 border-0 bg-secondary bg-opacity-10">
                                                            <i class="bi bi-circle text-secondary me-2 fs-5"></i>
                                                            <div>
                                                                <div class="fw-bold text-secondary small">Unpaid</div>
                                                                <div class="x-small text-secondary">Amount due: ₹<?= number_format($revised, 0) ?></div>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>

                                                    <?php if (!empty($stageReceipts)): ?>
                                                        <div class="small fw-bold text-muted mb-2">Transaction History</div>
                                                        <div class="border-start border-2 ps-3 border-light">
                                                            <?php foreach ($stageReceipts as $r): ?>
                                                                <div class="mb-2">
                                                                    <div class="d-flex justify-content-between text-dark fw-medium">
                                                                        <span>Received ₹<?= number_format($r['amount'], 0) ?></span>
                                                                        <span class="text-muted x-small"><?= date('d M', strtotime($r['payment_date'])) ?></span>
                                                                    </div>
                                                                    <div class="x-small text-muted text-uppercase"><?= $r['transaction_ref'] ?: 'System Entry' ?></div>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            
                            <?php 
                                // Update booking amount for subsequent iterations
                                if ($isBooking) {
                                    $bookingAmountDetected = $base;
                                }
                            ?>
                            <?php endforeach; ?>
                            
                            <?php if ($count == 0): ?>
                                <tr><td colspan="6" class="text-center py-4 text-muted">No financial breakdown available yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                        <tfoot class="table-light">
                             <tr class="fw-bold">
                                <td class="ps-4 text-uppercase">Totals</td>
                                <td class="text-end">₹<?= number_format($totalLockedBase, 0) ?></td>
                                <td class="text-end">₹<?= number_format($totalCurrentTarget, 0) ?></td>
                                <td class="text-end <?= ($totalCurrentTarget - $totalLockedBase) > 0 ? 'text-danger' : 'text-success' ?>">
                                    <?= ($totalCurrentTarget - $totalLockedBase) > 0 ? '+' : '' ?>₹<?= number_format($totalCurrentTarget - $totalLockedBase, 0) ?>
                                </td>
                                <td class="text-end text-success">₹<?= number_format($totalPaid, 0) ?></td>
                                <td></td>
                             </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
