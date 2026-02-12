<?php

/**
 * ERP v2 Estimate View
 * Refactored for modularity. Total lines reduced by ~50%.
 */

$fmt = new NumberFormatter('en_IN', NumberFormatter::DECIMAL);
$fmt->setAttribute(NumberFormatter::FRACTION_DIGITS, 2);

// --- Data Preparation Logic ---
$groupedByFloor = [];
$summaryByFloorRoom = [];
$showFloor = ($project['floors'] ?? 1) > 1;

foreach ($items as $item) {
    if (($item['active_status'] ?? 'active') === 'inactive') continue;

    $floor = $item['floor'] ?: 'Ground Floor';
    $room = $item['room_name'] ?: 'General';
    $cat = ucfirst($item['category'] ?? 'Product');

    $groupedByFloor[$floor][$room][$cat][] = $item;

    if (!isset($summaryByFloorRoom[$floor][$room])) {
        $summaryByFloorRoom[$floor][$room] = ['room_name' => $room, 'price' => 0, 'discount' => 0, 'final_price' => 0];
    }

    $summaryByFloorRoom[$floor][$room]['price'] += (float)$item['actual_price'];
    $summaryByFloorRoom[$floor][$room]['final_price'] += (float)$item['offer_price'];

    $actual = $summaryByFloorRoom[$floor][$room]['price'];
    $final = $summaryByFloorRoom[$floor][$room]['final_price'];
    $summaryByFloorRoom[$floor][$room]['discount'] = $actual > 0 ? round((($actual - $final) / $actual) * 100, 2) : 0;
}

$totalPrice = 0;
$totalFinalPrice = 0;
foreach ($items as $item) {
    if (($item['active_status'] ?? 'active') === 'inactive') continue;
    $totalPrice += (float)$item['actual_price'];
    $totalFinalPrice += (float)$item['offer_price'];
}

$addDisc = ($estimate['additional_discount'] ?? 0);
$specialDisc = ($estimate['special_discount'] ?? 0);
$festiveDisc = ($estimate['festive_discount'] ?? 0);
$gstPercent = ($estimate['gst_percentage'] ?? 18);

$afterAdd = $totalFinalPrice - ($totalFinalPrice * ($addDisc / 100));
$additionalDiscountAmount = $totalFinalPrice * ($addDisc / 100);
$afterSpecial = $afterAdd - ($afterAdd * ($specialDisc / 100));
$specialDiscountAmount = $afterAdd * ($specialDisc / 100);
$finalCostBeforeGST = $afterSpecial - ($afterSpecial * ($festiveDisc / 100));
$festiveDiscountAmount = $afterSpecial * ($festiveDisc / 100);
$finalCost = $finalCostBeforeGST;
$gstAmount = $finalCost * ($gstPercent / 100);
$totalProjectCost = $finalCost + $gstAmount;

$customer = array_merge($project, $estimate);
$customer['proposal_date'] = isset($customer['proposal_date']) ? date('d-M-Y', strtotime($customer['proposal_date'])) : '-';
$customer['expiry_date'] = isset($customer['expiry_date']) ? date('d-M-Y', strtotime($customer['expiry_date'])) : '-';
$customer['booking_date'] = isset($customer['booking_date']) ? date('d-M-Y', strtotime($customer['booking_date'])) : '-';

$canEditSpecialDiscount = $canEditSpecialDiscount ?? false;
$canEditDefaultDiscount = $canEditDefaultDiscount ?? false;
$canEditBranchDiscount = $canEditBranchDiscount ?? false;
$canEditRmDiscount = $canEditRmDiscount ?? false;
$canEditComplimentaries = $canEditComplimentaries ?? false;
$addeditable = $addeditable ?? true;
$editable = $editable ?? true;

$totalAddDis = $addDisc + ($estimate['branch_additional_discount'] ?? 0) + ($estimate['rm_additional_discount'] ?? 0);

// Prepare complimentaries with cash discount info
$project_complimentaries = [];
$totalCashDiscount = 0;
if (!empty($projectComplimentariesDetails)) {
    foreach ($projectComplimentariesDetails as $comp) {
        $project_complimentaries[] = $comp;
        if ($comp['apply_cash_discount'] == 1 && !empty($comp['cash_discount'])) {
            $totalCashDiscount += (float)$comp['cash_discount'];
        }
    }
}
?>

<style>
    .view_estimate {
        padding-bottom: 50px;
        background: #fafbfc;
    }

    .card {
        border: 1px solid #d1d5da;
        border-radius: 6px;
        margin-bottom: 20px;
        background: white;
        box-shadow: 0 1px 3px rgba(27, 31, 35, 0.04);
    }

    .card-header {
        font-weight: 600;
        background: #f6f8fa;
        border-bottom: 1px solid #d1d5da;
        padding: 14px 18px;
        font-size: 0.95rem;
        color: #24292e;
        border-radius: 6px 6px 0 0;
    }

    .card-header.bg-white {
        background: white !important;
        color: #24292e !important;
        border-bottom: 2px solid #e1e4e8;
    }

    .info-item {
        margin-bottom: 12px;
        display: flex;
        justify-content: space-between;
        padding-bottom: 8px;
        border-bottom: 1px solid #eaecef;
        font-size: 0.9rem;
    }

    .info-item:last-child {
        border-bottom: none;
    }

    .info-label {
        color: #586069;
        font-weight: 500;
    }

    .info-value {
        font-weight: 600;
        color: #24292e;
    }

    .red-row {
        background-color: #ffeef0;
        color: #d73a49;
    }

    .badge {
        padding: 4px 10px;
        border-radius: 4px;
        font-size: 0.75rem;
        font-weight: 600;
    }

    .table {
        border-radius: 6px;
        overflow: hidden;
    }

    .table thead {
        background: #f6f8fa;
        border-bottom: 2px solid #d1d5da;
    }

    .table thead th {
        border: none;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.75rem;
        color: #586069;
        padding: 12px;
    }

    .table-bordered {
        border: 1px solid #d1d5da;
    }

    .pagetitle h1 {
        font-size: 1.75rem;
        font-weight: 600;
        color: #24292e;
    }

    .btn {
        border-radius: 4px;
        font-weight: 500;
        font-size: 0.9rem;
    }

    .breadcrumb {
        background: transparent;
        padding: 0;
        margin: 0;
    }

    .breadcrumb-item a {
        color: #0366d6;
        text-decoration: none;
    }

    .breadcrumb-item a:hover {
        text-decoration: underline;
    }

    .shadow-sm {
        box-shadow: 0 1px 3px rgba(27, 31, 35, 0.04) !important;
    }

    .bg-light {
        background: #f6f8fa !important;
    }

    /* Payment schedule styling */
    .table-sm tbody tr:hover {
        background: #f8f9fa;
    }

    .breadcrumb-item.active {
        color: #586069;
    }

    /* Minimal Custom Overrides where Bootstrap isn't enough */
    .letter-spacing-1 {
        letter-spacing: 0.5px;
    }

    .custom-hover-bg:hover {
        background-color: #f8f9fa;
    }
</style>

<div class="pagetitle mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1>Estimate Details
                <?php
                // QC Status Badge - default to 'pending' if NULL
                $qcStatus = $estimate['qc_status'] ?? 'pending';
                if (empty($qcStatus)) $qcStatus = 'pending';

                $statusBadges = [
                    'pending' => '<span class="badge bg-secondary ms-2">Not Sent to QC</span>',
                    'sent_to_qc' => '<span class="badge bg-warning text-dark ms-2"><i class="bi bi-hourglass-split me-1"></i>Pending QC Assignment</span>',
                    'qc_in_progress' => '<span class="badge bg-info ms-2"><i class="bi bi-gear-fill me-1"></i>QC In Progress</span>',
                    'qc_approved' => '<span class="badge bg-success ms-2"><i class="bi bi-check-circle-fill me-1"></i>QC Approved</span>',
                    'qc_rejected' => '<span class="badge bg-danger ms-2"><i class="bi bi-x-circle-fill me-1"></i>QC Rejected</span>'
                ];
                echo $statusBadges[$qcStatus] ?? '';
                ?>
            </h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_PATH ?>/dashboard">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= BASE_PATH ?>/projects">Projects</a></li>
                    <li class="breadcrumb-item">
                        <a href="<?= BASE_PATH ?>/projects/view/<?= $project['token'] ?>">
                            <!-- <?= htmlspecialchars($project['name'] ?? 'Project') ?> -->
                            Project Details
                        </a>
                    </li>
                    <li class="breadcrumb-item active">Estimate</li>
                </ol>
            </nav>
        </div>
        <div>
            <button class="btn btn-sm btn-outline-primary me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#activityLogOffcanvas" aria-controls="activityLogOffcanvas">
                <i class="bi bi-clock-history me-1"></i> Activity Log
            </button>

            <?php if ($qcStatus === 'pending' && $estimate['status'] !== 'booked'): ?>
                <button class="btn btn-sm btn-warning me-2" onclick="sendToQC(<?= $estimate['id'] ?>)">
                    <i class="bi bi-send me-1"></i>Send to QC
                </button>
            <?php endif; ?>

            <?php
            // Check if download is allowed (QC approved or not in QC process)
            $canDownload = in_array($qcStatus, ['pending', 'qc_approved']);
            ?>
            <a href="<?= BASE_PATH ?>/estimates/download/<?= $estimate['token'] ?>"
                target="_blank"
                class="btn btn-sm btn-secondary me-2 <?= !$canDownload ? 'disabled' : '' ?>"
                <?= !$canDownload ? 'onclick="alert(\'Download blocked: QC approval required\'); return false;"' : '' ?>>
                <i class="bi bi-file-earmark-pdf me-1"></i> PDF
            </a>

            <?php if ($estimate['status'] !== 'booked'): ?>
                <?php
                // Check if edit is allowed
                $canEdit = !in_array($qcStatus, ['sent_to_qc', 'qc_in_progress']);
                ?>
                <a href="<?= BASE_PATH ?>/estimates/edit/<?= $estimate['token'] ?>"
                    class="btn btn-sm btn-dark <?= !$canEdit ? 'disabled' : '' ?>"
                    <?= !$canEdit ? 'onclick="alert(\'Editing locked: Estimate is under QC review\'); return false;"' : '' ?>>
                    <i class="bi bi-pencil me-1"></i> Edit
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<section class="section dashboard">
    <div class="row g-4">
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body p-4">
                    <!-- Estimate Header Section -->
                    <div class="mb-4">
                        <h6 class="fw-bold text-dark mb-2">Estimate #<?= $estimate['id'] ?></h6>
                        <div class="mb-2">
                            <span class="badge bg-<?= $estimate['status'] === 'active' ? 'success' : ($estimate['status'] === 'booked' ? 'primary' : 'secondary') ?> rounded-pill px-3 py-1">
                                <?= ucfirst($estimate['status']) ?>
                            </span>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h6 class="text-uppercase text-muted fw-bold small mb-3 letter-spacing-1">Summary</h6>
                        <div class="row g-2">
                            <div class="col-6">
                                <div class="p-2 bg-light rounded text-center">
                                    <div class="text-muted small mb-1" style="font-size: 0.7rem;">Items</div>
                                    <div class="fw-bold"><?= count($items) ?></div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 bg-light rounded text-center">
                                    <div class="text-muted small mb-1" style="font-size: 0.7rem;">Base</div>
                                    <div class="fw-bold text-truncate">₹<?= $fmt->format($totalPrice) ?></div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 bg-light rounded text-center">
                                    <div class="text-muted small mb-1" style="font-size: 0.7rem;">Discounted</div>
                                    <div class="fw-bold text-success text-truncate">₹<?= $fmt->format($finalCost) ?></div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 bg-primary bg-opacity-10 rounded text-center">
                                    <div class="text-muted small mb-1" style="font-size: 0.7rem;">Total</div>
                                    <div class="fw-bold text-primary text-truncate">₹<?= $fmt->format($totalProjectCost) ?></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="text-muted opacity-25 my-4">

                    <!-- Customer Info Section -->
                    <div class="mb-4">
                        <h6 class="text-uppercase text-muted fw-bold small mb-3 letter-spacing-1">Customer Info</h6>
                        <div class="info-blocks mt-2">
                            <?php
                            $infoItems = [
                                ['label' => 'Name', 'value' => $customer['name'] ?? 'N/A'],
                                ['label' => 'Project', 'value' => $customer['project_name'] ?? 'N/A'],
                                ['label' => 'Proposal Date', 'value' => $customer['proposal_date']],
                                ['label' => 'Expiry Date', 'value' => $customer['expiry_date']],
                                ['label' => 'Designer', 'value' => $customer['designer_name'] ?? 'N/A'],
                                ['label' => 'RM', 'value' => $customer['rm_name'] ?? 'N/A'],
                                ['label' => 'QC Team Member', 'value' => $customer['qc_name'] ?? 'N/A'],
                                ['label' => 'Price List Name', 'value' => $customer['price_list_name'] ?? 'N/A'],
                                ['label' => 'Booking Date', 'value' => $customer['booking_date']],
                                ['label' => 'Booking Amount', 'value' => '₹' . $fmt->format($estimate['booking_amount'] ?? 0)],
                            ];
                            foreach ($infoItems as $item): ?>
                                <div class="info-item">
                                    <span class="info-label"><?= htmlspecialchars($item['label']) ?></span>
                                    <span class="info-value"><?= htmlspecialchars($item['value']) ?></span>
                                </div>
                            <?php endforeach; ?>

                            <div class="info-item">
                                <span class="info-label">Special Discount</span>
                                <span class="info-value"><?= $specialDisc ?>%</span>
                                <?php if ($canEditSpecialDiscount && $addeditable && $editable && $estimate['status'] !== 'booked'): ?>
                                    <button class="btn btn-sm btn-link text-warning p-0 ms-2"
                                        onclick="openDiscountModal('Special Discount', <?= $specialDisc ?>, 'special_discount', <?= $project['id'] ?>);event.stopPropagation();">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                <?php endif; ?>
                            </div>

                            <div class="mt-3">
                                <div style="cursor:pointer;" onclick="document.getElementById('addDiscounts').classList.toggle('d-none')">
                                    <div class="info-item border-0">
                                        <span class="info-label fw-bold text-primary">Base Additional Discounts</span>
                                        <span class="info-value text-primary"><?= $totalAddDis ?>% <i class="bi bi-chevron-down ms-1" style="font-size:0.8em"></i></span>
                                    </div>
                                </div>
                                <div id="addDiscounts" class="d-none ps-3 small bg-light p-2 rounded">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span>Group Additional: <?= $addDisc ?>%</span>
                                        <?php if ($canEditDefaultDiscount && $addeditable && $editable && $estimate['status'] !== 'booked'): ?>
                                            <button class="btn btn-sm btn-link text-warning p-0" onclick="openDiscountModal('Default Discount', <?= $addDisc ?>, 'additional_discount', <?= $project['id'] ?>);"><i class="bi bi-pencil-square"></i></button>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span>Branch Privilege: <?= $estimate['branch_additional_discount'] ?? 0 ?>%</span>
                                        <?php if ($canEditBranchDiscount && $addeditable && $editable && $estimate['status'] !== 'booked'): ?>
                                            <button class="btn btn-sm btn-link text-warning p-0" onclick="openDiscountModal('Branch Head Discount', <?= $estimate['branch_additional_discount'] ?? 0 ?>, 'branch_additional_discount', <?= $project['id'] ?>);"><i class="bi bi-pencil-square"></i></button>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span>RM Special: <?= $estimate['rm_additional_discount'] ?? 0 ?>%</span>
                                        <?php if ($canEditRmDiscount && $addeditable && $editable && $estimate['status'] !== 'booked'): ?>
                                            <button class="btn btn-sm btn-link text-warning p-0" onclick="openDiscountModal('RM Discount', <?= $estimate['rm_additional_discount'] ?? 0 ?>, 'rm_additional_discount', <?= $project['id'] ?>);"><i class="bi bi-pencil-square"></i></button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="text-muted opacity-25 my-4">

                    <!-- Complimentaries Section -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="text-uppercase text-muted fw-bold small mb-0 letter-spacing-1">Complimentaries</h6>
                            <?php if ($canEditComplimentaries && $addeditable && $editable && $estimate['status'] !== 'booked'): ?>
                                <button class="btn btn-xs btn-outline-dark border-0 p-1" data-bs-toggle="modal" data-bs-target="#complimentaryModal" title="Edit Complimentaries">
                                    <i class="bi bi-pencil"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                        <ul class="ps-3 mb-0 ">
                            <?php if (!empty($project_complimentaries)): ?>
                                <?php foreach ($project_complimentaries as $comp): ?>
                                    <li class="mb-2">
                                        <span class="d-block text-dark  fw-medium"><?= htmlspecialchars($comp['name']) ?></span>
                                        <?php if ($comp['apply_cash_discount'] == 1 && !empty($comp['cash_discount'])): ?>
                                            <span class="badge bg-success ms-2">
                                                <i class="bi bi-cash-coin"></i> ₹<?= number_format($comp['cash_discount'], 0) ?> Discount
                                            </span>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li class="text-muted">No complimentaries.</li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <hr class="text-muted opacity-25 my-4">

                    <!-- Payment Schedule Section -->
                    <div>
                        <h6 class="text-uppercase text-muted fw-bold small mb-3 letter-spacing-1">Payment Schedule</h6>
                        <?php
                        // Check for receipts to show locked status
                        $db = Database::getConnection();
                        $stmt = $db->prepare("SELECT payment_stage FROM project_receipts WHERE customer_id = ? AND payment_stage IS NOT NULL");
                        $stmt->execute([$project['id']]);
                        $paidStages = $stmt->fetchAll(PDO::FETCH_COLUMN);

                        $schedule = [
                            1 => ['label' => 'Stage-1 Booking', 'amount' => $estimate['booking_amount']],
                            2 => ['label' => 'Stage-2 1st Design', 'amount' => $estimate['stage2_amount']],
                            3 => ['label' => 'Stage-3 3D Model', 'amount' => $estimate['stage3_amount']],
                            4 => ['label' => 'Stage-4 Contract', 'amount' => $estimate['stage4_amount']],
                            5 => ['label' => 'Stage-5 Dispatch', 'amount' => $estimate['stage5_amount']],
                        ];
                        ?>
                        <?php foreach ($schedule as $num => $s): ?>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted small">
                                    <?= $s['label'] ?>
                                    <?php if (in_array($num, $paidStages)): ?>
                                        <i class="bi bi-check-circle-fill text-success ms-1" title="Stage Paid (Locked)"></i>
                                    <?php endif; ?>
                                </span>
                                <span class="text-dark small fw-bold">₹<?= $fmt->format((float)$s['amount']) ?></span>
                            </div>
                        <?php endforeach; ?>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted small fw-bold">Total Schedule</span>
                            <span class="text-dark small fw-bold">₹<?= $fmt->format((float)($estimate['booking_amount'] + $estimate['stage2_amount'] + $estimate['stage3_amount'] + $estimate['stage4_amount'] + $estimate['stage5_amount'] ?: $totalProjectCost)) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-4">Room-wise Summary</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-secondary">
                                <tr>
                                    <th class="ps-3 border-0 text-uppercase small letter-spacing-1"><?= $showFloor ? 'Floor / Room' : 'Room' ?></th>
                                    <th class="text-end border-0 text-uppercase small letter-spacing-1">Price</th>
                                    <th class="text-end border-0 text-uppercase small letter-spacing-1">Discount</th>
                                    <th class="text-end pe-3 border-0 text-uppercase small letter-spacing-1">Final Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($summaryByFloorRoom as $floor => $rooms): ?>
                                    <?php if ($showFloor): ?>
                                        <tr class="table-light">
                                            <td colspan="4" class="ps-3 fw-bold small text-uppercase text-muted letter-spacing-1 py-2"><?= htmlspecialchars($floor) ?></td>
                                        </tr>
                                    <?php endif; ?>
                                    <?php foreach ($rooms as $room): ?>
                                        <tr>
                                            <td class="ps-4 text-dark fw-medium"><?= htmlspecialchars($room['room_name']) ?></td>
                                            <td class="text-end text-muted">₹<?= $fmt->format($room['price']) ?></td>
                                            <td class="text-end text-muted"><?= $room['discount'] > 0 ? '<span class="badge bg-success bg-opacity-10 text-success">' . $room['discount'] . '%</span>' : '-' ?></td>
                                            <td class="text-end pe-3 fw-bold text-dark">₹<?= $fmt->format($room['final_price']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>

                                <tr class="border-top border-2">
                                    <td class="ps-3 text-muted">Total Cost</td>
                                    <td class="text-end text-muted">₹<?= $fmt->format($totalPrice) ?></td>
                                    <td class="text-end">-</td>
                                    <td class="text-end pe-3 fw-bold">₹<?= $fmt->format($totalFinalPrice) ?></td>
                                </tr>

                                <?php if ($totalAddDis > 0): ?>
                                    <tr>
                                        <td colspan="3" class="text-end small">Base Logic Discounts <span class="badge bg-warning text-dark ms-1"><?= $totalAddDis ?>%</span></td>
                                        <td class="text-end pe-3 text-danger small fw-medium">(-₹<?= $fmt->format($additionalDiscountAmount) ?>)</td>
                                    </tr>
                                <?php endif; ?>

                                <?php if ($specialDisc > 0): ?>
                                    <tr>
                                        <td colspan="3" class="text-end small">Special Discount <span class="badge bg-warning text-dark ms-1"><?= $specialDisc ?>%</span></td>
                                        <td class="text-end pe-3 text-danger small fw-medium">(-₹<?= $fmt->format($specialDiscountAmount) ?>)</td>
                                    </tr>
                                <?php endif; ?>

                                <?php if ($totalCashDiscount > 0): ?>
                                    <?php foreach ($project_complimentaries as $comp): ?>
                                        <?php if ($comp['apply_cash_discount'] == 1 && !empty($comp['cash_discount'])): ?>
                                            <tr>
                                                <td colspan="3" class="text-end small">
                                                    <i class="bi bi-cash-coin text-success me-1"></i><?= htmlspecialchars($comp['name']) ?>
                                                </td>
                                                <td class="text-end pe-3 text-success small fw-bold">(-₹<?= $fmt->format($comp['cash_discount']) ?>)</td>
                                            </tr>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>

                                <tr class="bg-light">
                                    <th colspan="3" class="text-end border-0">Final Cost</th>
                                    <th class="text-end pe-3 border-0">₹<?= $fmt->format($finalCost) ?></th>
                                </tr>
                                <tr>
                                    <td colspan="3" class="text-end small text-muted border-0">GST @ <?= $gstPercent ?>%</td>
                                    <td class="text-end pe-3 small text-muted border-0">₹<?= $fmt->format($gstAmount) ?></td>
                                </tr>
                                <tr style="background-color: #e8f3ff;">
                                    <th colspan="3" class="text-end text-primary border-0 py-3">Total Project Cost</th>
                                    <th class="text-end pe-3 text-primary h5 mb-0 border-0 py-3">₹<?= $fmt->format($totalProjectCost) ?></th>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <?php foreach ($groupedByFloor as $floor => $rooms): ?>
                <?php if ($showFloor): ?><h6 class="p-2 bg-secondary text-white rounded mb-3 mt-4"><i class="bi bi-layers me-2"></i><?= htmlspecialchars($floor) ?></h6><?php endif; ?>
                <?php foreach ($rooms as $roomName => $categories): ?>
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-body p-4">
                            <h6 class="fw-bold mb-3"><?= htmlspecialchars($roomName) ?></h6>
                            <?php foreach ($categories as $cat => $entries): ?>
                                <div class="p-2 bg-light border-bottom small fw-bold text-uppercase text-muted ps-3"><?= htmlspecialchars($cat) ?></div>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="bg-light text-secondary">
                                            <tr>
                                                <th class="border-0 small text-uppercase letter-spacing-1 ps-3">Product</th>
                                                <th class="border-0 small text-uppercase letter-spacing-1">Finish</th>
                                                <th class="text-end border-0 small text-uppercase letter-spacing-1">Rate</th>
                                                <th class="text-end border-0 small text-uppercase letter-spacing-1">Disc%</th>
                                                <th class="text-end border-0 small text-uppercase letter-spacing-1">Base</th>
                                                <th class="text-end border-0 small text-uppercase letter-spacing-1">Area</th>
                                                <th class="text-end border-0 small text-uppercase letter-spacing-1">Actual</th>
                                                <th class="text-end border-0 small text-uppercase letter-spacing-1 pe-3">Offer</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($entries as $entry): ?>
                                                <tr class="<?= ($entry['active_status'] ?? 'active') === 'inactive' ? 'table-danger' : '' ?>">
                                                    <td class="ps-3" style="min-width: 250px;">
                                                        <div class="fw-bold text-dark mb-1"><?= htmlspecialchars($entry['product_name']) ?></div>
                                                        <div class="text-muted small text-wrap">
                                                            <?= nl2br(htmlspecialchars($entry['product_description'])) ?>
                                                        </div>
                                                        <?php if (!empty($entry['note'])): ?>
                                                            <div class="text-warning small fst-italic mt-1"><i class="bi bi-info-circle me-1"></i><?= htmlspecialchars($entry['note']) ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="small text-muted"><?= htmlspecialchars($entry['finish']) ?></td>
                                                    <td class="text-end text-muted font-monospace small">₹<?= $fmt->format($entry['rate']) ?></td>
                                                    <td class="text-end text-muted font-monospace small"><?= $entry['discount'] ?>%</td>
                                                    <td class="text-end text-muted font-monospace small">₹<?= $fmt->format($entry['discounted_rate']) ?></td>
                                                    <td class="text-end text-muted font-monospace small"><?= $entry['area'] ?></td>
                                                    <td class="text-end text-muted font-monospace small">₹<?= $fmt->format($entry['actual_price']) ?></td>
                                                    <td class="text-end fw-bold text-dark font-monospace pe-3">₹<?= $fmt->format($entry['offer_price']) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>

            <?php if (!empty($requests)): ?>
                <div class="card mt-4 border-0 shadow-sm">
                    <div class="card-header p-0 bg-white">
                        <div class="accordion" id="requestsAccordion">
                            <div class="accordion-item border-0">
                                <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseRequests">Requests Raised (<?= count($requests) ?>)</button></h2>
                            </div>
                        </div>
                    </div>
                    <div id="collapseRequests" class="accordion-collapse collapse" data-bs-parent="#requestsAccordion">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover table-sm align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Type</th>
                                            <th>Status</th>
                                            <th>Reason</th>
                                            <th>Created By</th>
                                            <th>At</th>
                                            <th>Verified By</th>
                                            <th>Total</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($requests as $i => $req): ?>
                                            <tr>
                                                <td><?= $i + 1 ?></td>
                                                <td><strong><?= ucfirst(str_replace('_', ' ', htmlspecialchars($req['request_type']))) ?></strong></td>
                                                <td><span class="badge <?= $req['request_status'] === 'approved' ? 'bg-success' : ($req['request_status'] === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') ?>"><?= ucfirst(htmlspecialchars($req['request_status'])) ?></span></td>
                                                <td class="small"><?= nl2br(htmlspecialchars($req['reason'] ?? '-')) ?></td>
                                                <td class="small"><?= htmlspecialchars($req['created_by_name'] ?? '-') ?></td>
                                                <td class="small"><?= isset($req['created_at']) ? date('d-M-y', strtotime($req['created_at'])) : '-' ?></td>
                                                <td class="small"><?= htmlspecialchars($req['verified_by_name'] ?? '-') ?></td>
                                                <td><?= !empty($req['final_cost']) ? '₹' . $fmt->format((float)$req['final_cost']) : '-' ?></td>
                                                <td class="text-center">
                                                    <?php if ($req['request_status'] === 'pending'): ?>
                                                        <button class="btn btn-sm btn-warning" onclick="openEditRequestModal(<?= $req['id'] ?>, '<?= htmlspecialchars($req['reason']) ?>')"><i class="bi bi-pencil-square"></i></button>
                                                        <?php else: ?>—<?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Activity Log Offcanvas -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="activityLogOffcanvas" aria-labelledby="activityLogOffcanvasLabel" style="width: 400px;">
    <div class="offcanvas-header bg-light border-bottom">
        <h5 class="offcanvas-title fw-bold" id="activityLogOffcanvasLabel">
            <i class="bi bi-clock-history me-2"></i>Activity Log
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body p-4 custom-scrollbar">
        <?php include __DIR__ . '/partials/activity_log.php'; ?>
    </div>
</div>

<style>
    .custom-scrollbar::-webkit-scrollbar {
        width: 6px;
    }

    .custom-scrollbar::-webkit-scrollbar-track {
        background: #f1f1f1;
    }

    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: #ccc;
        border-radius: 3px;
    }

    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
        background: #aaa;
    }
</style>

<?php include 'partials/view-modals.php'; ?>
<script>
    window.BASE_PATH = "<?= BASE_PATH ?>";

    // Send Estimate to QC
    function sendToQC(estimateId) {
        if (!confirm('Are you sure you want to send this estimate to QC for review?')) {
            return;
        }

        const formData = new FormData();
        formData.append('estimate_id', estimateId);

        fetch(window.BASE_PATH + '/api/estimate/send-to-qc', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('Estimate sent to QC successfully');
                    location.reload();
                } else {
                    alert(data.message || 'Failed to send estimate to QC');
                }
            })
            .catch(err => {
                console.error(err);
                alert('An error occurred');
            });
    }
</script>
<script src="<?= BASE_PATH ?>/public/js/estimate-view.js?v=<?= time() ?>"></script>