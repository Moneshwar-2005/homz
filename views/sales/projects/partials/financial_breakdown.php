<?php
$receipts = $receipts ?? [];
$timeline = $timeline ?? [];
$estimates = $estimates ?? [];

// 1. Identify the Current Estimate
$currentEst = null;
foreach ($estimates as $e) {
    if (!empty($e['is_current'])) {
        $currentEst = $e;
        break;
    }
}
if (!$currentEst && !empty($estimates)) {
    foreach ($estimates as $e) {
        if ($e['status'] == 'active' || $e['status'] == 'booked') {
            $currentEst = $e;
            break;
        }
    }
}
if (!$currentEst && !empty($estimates))
    $currentEst = $estimates[0];

// 2. Post-GST Calculations
$gstPercent = (float) ($currentEst['gst_percentage'] ?? 18);
$baseProjectValue = $currentEst ? (float) $currentEst['project_cost'] : 0;
$totalProjectValue = $baseProjectValue * (1 + $gstPercent / 100);

// 3. Collection Stats
$totalPaid = 0;
foreach ($timeline as $t) {
    if ($t['is_paid']) {
        $totalPaid += (float) $t['paid_amount'];
    }
}

$balance = $totalProjectValue - $totalPaid;
$progress = $totalProjectValue > 0 ? ($totalPaid / $totalProjectValue) * 100 : 0;

// Benchmarking for Variance
$totalLockedBase = 0;
$totalCurrentTarget = 0;
$totalCollected = 0;
foreach ($timeline as $t) {
    if ($t['payment_percentage'] > 0 || strpos($t['step_name'], 'Booking') !== false) {
        $totalLockedBase += (float) ($t['base_expected'] ?? $t['expected_amount']);
        $totalCurrentTarget += (float) $t['expected_amount'];
        $totalCollected += (float) ($t['paid_amount'] ?? 0);
    }
}
if ($totalLockedBase == 0)
    $totalLockedBase = $totalCurrentTarget;
$projectValueDiff = $totalCurrentTarget - $totalLockedBase;
$bookingAmountDetected = 0;
?>

<div class="financial-breakdown-container">

    <!-- Main Breakdown Table -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-transparent py-4 border-0 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold text-dark mb-0">Stage-wise Statement</h5>
                <p class="text-muted small mb-0">All values calculated inclusive of GST</p>
            </div>
            <button class="btn btn-light btn-sm border" onclick="window.print()">
                <i class="bi bi-printer me-2"></i>Export Statement
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0 custom-finance-table">
                    <thead>
                        <tr class="bg-light border-bottom text-uppercase tracking-wider">
                            <th class="ps-4 py-3 small fw-bold text-secondary">Stage & Milestone</th>
                            <th class="text-end py-3 small fw-bold text-secondary">Original Plan</th>
                            <th class="text-end py-3 small fw-bold text-secondary">Revised Target</th>
                            <th class="text-end py-3 small fw-bold text-secondary">Collected</th>
                            <th class="text-end py-3 small fw-bold text-secondary">Status</th>
                            <th class="text-center py-3 small fw-bold text-secondary" style="width: 50px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $count = 0;
                        foreach ($timeline as $t):
                            $isBooking = strpos($t['step_name'], 'Booking') !== false;
                            if (!$isBooking && (float) $t['payment_percentage'] <= 0 && empty($t['adjustment_amount']))
                                continue;

                            $count++;
                            $stepPercent = (float) $t['payment_percentage'];

                            // For calculations, we want to show everything relative to the ORIGINAL locked plan
                            $originalBaseShare = ($totalLockedBase * $stepPercent) / 100;
                            $revised = (float) $t['expected_amount'];

                            // 'base' for the UI 'Standard Share' row
                            $base = $originalBaseShare;

                            // If it's a historical step, we override base with what the target was THEN
                            if ($t['is_paid'] && isset($t['base_expected'])) {
                                $base = (float) $t['base_expected'];
                            }

                            // If it's the booking step, handle it specially
                            if ($isBooking) {
                                $base = (float) ($t['base_expected'] ?? $revised);
                            }

                            $deviation = $revised - $base;
                            $collected = (float) $t['paid_amount'];
                            $due = max(0, $revised - $collected);

                            // 4. Impact breakdown logic
                            $totalProjectGrowth = 0;
                            if ($totalLockedBase > 0) {
                                $totalProjectGrowth = $totalCurrentTarget - $totalLockedBase;
                            }

                            $impactFromValueIncrease = 0;
                            $manualAdjustment = 0;

                            if ($stepPercent > 0) {
                                // Growth impact is the share of the TOTAL growth based on this phase's percentage
                                $impactFromValueIncrease = ($totalProjectGrowth * $stepPercent) / 100;
                                $manualAdjustment = $deviation - $impactFromValueIncrease;
                            } else {
                                $manualAdjustment = $deviation;
                            }

                            // Status UI
                            $statusClass = 'bg-secondary text-secondary';
                            $statusLabel = 'Pending';
                            if ($t['is_paid']) {
                                $statusClass = 'bg-success text-success';
                                $statusLabel = 'Cleared';
                            } elseif ($collected > 0) {
                                $statusClass = 'bg-warning text-warning';
                                $statusLabel = 'Partial';
                            } elseif ($t['status'] == 'completed') {
                                $statusClass = 'bg-info text-info';
                                $statusLabel = 'Due';
                            }
                            ?>
                            <tr class="timeline-finance-row">
                                <td class="ps-4 py-4">
                                    <div class="fw-bold text-dark fs-6"><?= $t['step_name'] ?></div>
                                    <div class="x-small text-muted text-uppercase tracking-tight"><?= $t['stage_label'] ?>
                                    </div>
                                    <?php if ($stepPercent > 0): ?>
                                        <span class="badge bg-light text-dark border-0 rounded-pill x-small mt-1 px-2 py-1">
                                            <?= $stepPercent ?>% Phase weight
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <span class="text-muted fw-medium">₹<?= number_format($base, 0) ?></span>
                                </td>
                                <td class="text-end">
                                    <div class="fw-bold text-dark">₹<?= number_format($revised, 0) ?></div>
                                </td>
                                <td class="text-end">
                                    <div class="fw-bold text-success">₹<?= number_format($collected, 0) ?></div>
                                    <?php if ($due > 0): ?>
                                        <div class="text-danger x-small fw-bold">₹<?= number_format($due, 0) ?> Due</div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <span class="badge <?= $statusClass ?> bg-opacity-10 px-3 py-2 rounded-pill fw-bold"
                                        style="font-size: 0.75rem;">
                                        <?= $statusLabel ?>
                                    </span>
                                    <?php if ($t['is_paid'] || in_array($t['status'], ['skipped', 'completed'])): ?>
                                        <div class="x-small text-muted mt-1 fw-bold"><i class="bi bi-lock-fill me-1"></i>LOCKED
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-link text-muted p-0 ms-2" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#expand-<?= $count ?>">
                                        <i class="bi bi-info-circle"></i>
                                    </button>
                                </td>
                            </tr>
                            <!-- Expanded Details -->
                            <tr>
                                <td colspan="6" class="p-0 border-0">
                                    <div class="collapse" id="expand-<?= $count ?>">
                                        <div
                                            class="bg-light bg-opacity-50 p-4 border-bottom rounded-3 mx-4 mb-3 shadow-sm border">
                                            <div class="row g-4 leading-normal">
                                                <div class="col-md-6 border-end">
                                                    <h6 class="text-uppercase x-small fw-bold text-muted mb-3">Calculation
                                                        Logic</h6>
                                                    <ul class="list-unstyled mb-0">
                                                        <?php if (!empty($t['historical_project_cost'])): ?>
                                                            <li class="d-flex justify-content-between mb-3 pb-2 border-bottom">
                                                                <span class="text-muted small">Project Value at Update</span>
                                                                <span
                                                                    class="fw-bold small text-dark">₹<?= number_format($t['historical_project_cost'], 0) ?></span>
                                                            </li>
                                                        <?php endif; ?>

                                                        <?php
                                                        // Current Stage Share at the CURRENT price
                                                        $currentPriceShare = ($totalCurrentTarget * $stepPercent) / 100;
                                                        if ($isBooking && $stepPercent == 0) {
                                                            $currentPriceShare = (float) ($t['base_expected'] ?? $revised);
                                                        }
                                                        ?>

                                                        <li class="d-flex justify-content-between mb-2">
                                                            <span class="text-muted small"><?= $stepPercent ?>% Milestone
                                                                Share (at Current Value)</span>
                                                            <span
                                                                class="fw-medium small">₹<?= number_format($currentPriceShare, 0) ?></span>
                                                        </li>

                                                        <?php if (!empty($t['booking_deduction'])): ?>
                                                            <li
                                                                class="d-flex justify-content-between mb-2 pb-2 border-bottom border-dashed">
                                                                <span class="text-muted small">Less: Booking Amount
                                                                    (Paid)</span>
                                                                <span class="text-danger small fw-bold">-
                                                                    ₹<?= number_format($t['booking_deduction'], 0) ?></span>
                                                            </li>
                                                        <?php endif; ?>

                                                        <?php
                                                        // The 'Carry-forward' is the difference between total intended collection minus total actual payments
                                                        $carryForward = (float) ($t['carry_forward_amount'] ?? 0);
                                                        if (abs($carryForward) > 1): ?>
                                                            <li
                                                                class="d-flex justify-content-between mb-2 p-2 bg-warning bg-opacity-10 rounded">
                                                                <span class="text-dark small fw-bold">Balance from Previous
                                                                    Stages</span>
                                                                <span
                                                                    class="small fw-bold <?= $carryForward > 0 ? 'text-success' : 'text-danger' ?>">
                                                                    <?= $carryForward > 0 ? '+' : '-' ?>₹<?= number_format(abs($carryForward), 0) ?>
                                                                </span>
                                                            </li>

                                                            <?php if (!empty($t['adjustment_breakdown'])): ?>
                                                                <div class="x-small mb-2 px-2">
                                                                    <button
                                                                        class="btn btn-link btn-sm p-0 text-decoration-none text-muted"
                                                                        type="button" data-bs-toggle="collapse"
                                                                        data-bs-target="#breakdown-<?= $t['id'] ?>"
                                                                        aria-expanded="false">
                                                                        <i class="bi bi-chevron-right me-1"></i> View detailed
                                                                        split-up
                                                                    </button>
                                                                    <div class="collapse mt-2" id="breakdown-<?= $t['id'] ?>">
                                                                        <div class="border rounded p-2 bg-white">
                                                                            <div class="fw-bold mb-2" style="font-size: 0.65rem;">
                                                                                STAGE-WISE DEFICIT BREAKDOWN</div>
                                                                            <?php foreach ($t['adjustment_breakdown'] as $adj): ?>
                                                                                <div class="d-flex justify-content-between align-items-start mb-2 pb-2 border-bottom"
                                                                                    style="font-size: 0.65rem;">
                                                                                    <div class="flex-grow-1">
                                                                                        <div class="fw-bold text-dark">
                                                                                            <?= htmlspecialchars($adj['name']) ?>
                                                                                        </div>
                                                                                        <div class="text-muted">
                                                                                            Required:
                                                                                            ₹<?= number_format($adj['ideal'], 0) ?> |
                                                                                            Collected:
                                                                                            ₹<?= number_format($adj['paid'], 0) ?>
                                                                                        </div>
                                                                                    </div>
                                                                                    <div class="text-end ms-2">
                                                                                        <span
                                                                                            class="badge bg-danger">-₹<?= number_format($adj['diff'], 0) ?></span>
                                                                                    </div>
                                                                                </div>
                                                                            <?php endforeach; ?>
                                                                            <div class="d-flex justify-content-between fw-bold pt-1"
                                                                                style="font-size: 0.65rem;">
                                                                                <span>Total Deficit Carried Forward:</span>
                                                                                <span
                                                                                    class="text-danger">₹<?= number_format(abs($carryForward), 0) ?></span>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            <?php else: ?>
                                                                <div class="x-small text-muted mb-2 px-2">
                                                                    <i class="bi bi-info-circle me-1"></i> Includes shortfalls and
                                                                    growth-adjustments from past milestones.
                                                                </div>
                                                            <?php endif; ?>
                                                        <?php endif; ?>

                                                        <?php
                                                        // Any other manual overrides not covered by growth/carry
                                                        $finalExpected = $revised;
                                                        $otherAdjustments = $finalExpected - ($currentPriceShare - (float) ($t['booking_deduction'] ?? 0) + $carryForward);

                                                        if (abs($otherAdjustments) > 1): ?>
                                                            <li class="d-flex justify-content-between mb-2">
                                                                <span class="text-muted small">Manual Adjustments /
                                                                    Rounding</span>
                                                                <span
                                                                    class="small fw-bold <?= $otherAdjustments > 0 ? 'text-success' : 'text-danger' ?>">
                                                                    <?= $otherAdjustments > 0 ? '+' : '-' ?>₹<?= number_format(abs($otherAdjustments), 0) ?>
                                                                </span>
                                                            </li>
                                                        <?php endif; ?>

                                                        <li class="d-flex justify-content-between border-top pt-2 mt-2">
                                                            <span class="fw-bold text-dark small">Total Target
                                                                Post-GST</span>
                                                            <span
                                                                class="fw-bold text-primary small">₹<?= number_format($revised, 0) ?></span>
                                                        </li>
                                                    </ul>
                                                </div>
                                                <div class="col-md-6">
                                                    <h6 class="text-uppercase x-small fw-bold text-muted mb-3">Collection
                                                        Notes</h6>
                                                    <div class="d-flex align-items-center mb-3">
                                                        <div
                                                            class="bg-white p-2 rounded-3 border me-3 flex-grow-1 text-center">
                                                            <div class="x-small text-muted opacity-75">Paid</div>
                                                            <div class="fw-bold text-success">
                                                                ₹<?= number_format($collected, 0) ?></div>
                                                        </div>
                                                        <div class="bg-white p-2 rounded-3 border flex-grow-1 text-center">
                                                            <div class="x-small text-muted opacity-75">Outstanding</div>
                                                            <div class="fw-bold text-danger">₹<?= number_format($due, 0) ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <p class="x-small text-muted mb-0">
                                                        <i class="bi bi-info-circle me-1"></i>
                                                        <?php if ($t['is_paid']): ?>
                                                            This stage is fully reconciled against receipt entries.
                                                        <?php elseif ($collected > 0): ?>
                                                            A partial payment of ₹<?= number_format($collected, 0) ?> has been
                                                            recorded.
                                                        <?php else: ?>
                                                            Awaiting initial collection for this milestone.
                                                        <?php endif; ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php
                            if ($isBooking)
                                $bookingAmountDetected = $base;
                        endforeach; ?>
                    </tbody>
                    <tfoot class="bg-light bg-opacity-50">
                        <tr>
                            <td colspan="2" class="ps-4 py-3 fw-bold text-dark fs-6">PROJECT TOTALS</td>
                            <td class="text-end py-3 fw-bold text-dark fs-6">
                                ₹<?= number_format($totalCurrentTarget, 0) ?></td>
                            <td class="text-end py-3 fw-bold text-success fs-6">
                                ₹<?= number_format($totalCollected, 0) ?></td>
                            <td colspan="2" class="text-end pe-4 py-3">
                                <div class="small text-muted text-uppercase fw-bold">Remaining Receivable</div>
                                <div class="fs-5 fw-bold text-primary">
                                    ₹<?= number_format(max(0, $totalCurrentTarget - $totalCollected), 0) ?></div>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
    .letter-spacing-1 {
        letter-spacing: 0.05rem;
    }

    .custom-finance-table th {
        font-weight: 700;
        background-color: #f8f9fa;
    }

    .timeline-finance-row {
        transition: all 0.2s ease-in-out;
        border-left: 4px solid transparent;
    }

    .timeline-finance-row:hover {
        background-color: rgba(0, 0, 0, 0.02);
        border-left: 4px solid #4154f1;
    }

    .x-small {
        font-size: 0.7rem;
    }

    .tracking-tight {
        letter-spacing: -0.01em;
    }

    .custom-finance-table td {
        border-bottom-color: #f1f1f1;
    }

    .leading-normal {
        line-height: 1.5;
    }
</style>