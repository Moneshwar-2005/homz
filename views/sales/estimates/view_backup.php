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
    }

    .card {
        border-radius: 12px;
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1) !important;
    }

    .card-header {
        font-weight: 600;
        letter-spacing: 0.5px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
        color: white !important;
        border-radius: 12px 12px 0 0 !important;
        padding: 12px 16px;
    }

    .card-header.bg-white {
        background: white !important;
        color: #333 !important;
        border-bottom: 2px solid #f0f0f0;
    }

    .info-item {
        margin-bottom: 10px;
        display: flex;
        justify-content: space-between;
        border-bottom: 1px dashed #e0e0e0;
        padding-bottom: 6px;
        font-size: 0.9rem;
        transition: background 0.2s;
    }

    .info-item:hover {
        background: #f8f9fa;
        padding-left: 4px;
        border-radius: 4px;
    }

    .info-label {
        color: #6c757d;
        font-weight: 500;
    }

    .info-value {
        font-weight: 600;
        color: #333;
    }

    .red-row {
        background-color: #fff5f5;
        color: #dc3545;
    }

    .badge {
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 600;
    }

    .table {
        border-radius: 8px;
        overflow: hidden;
    }

    .table thead {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }

    .table thead th {
        border: none;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.5px;
    }

    .table-bordered {
        border: 1px solid #e0e0e0;
    }

    .pagetitle h1 {
        font-size: 1.75rem;
        font-weight: 700;
        color: #2c3e50;
    }

    .btn {
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.2s;
    }

    .btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }

    .btn-dark {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
    }

    .btn-dark:hover {
        background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
    }

    .shadow-sm {
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08) !important;
    }

    .bg-light {
        background: #f8f9fa !important;
    }

    /* Complimentary badges */
    .badge.bg-success {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%) !important;
    }

    /* Summary table enhancements */
    .bs-primary-bg-subtle {
        background: linear-gradient(135deg, #667eea15 0%, #764ba215 100%) !important;
    }

    .text-primary {
        color: #667eea !important;
    }

    .text-success {
        color: #11998e !important;
    }

    /* Payment schedule styling */
    .table-sm tbody tr:hover {
        background: #f8f9fa;
    }

    /* Breadcrumb */
    .breadcrumb {
        background: transparent;
        padding: 0;
        margin: 0;
    }

    .breadcrumb-item a {
        color: #667eea;
        text-decoration: none;
        font-weight: 500;
    }

    .breadcrumb-item a:hover {
        color: #764ba2;
        text-decoration: underline;
    }

    .breadcrumb-item.active {
        color: #6c757d;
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

<div class="view_estimate container-fluid p-0">
    <div class="row g-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white">Customer Info</div>
                <div class="card-body">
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
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">Complimentaries
                    <?php if ($canEditComplimentaries && $addeditable && $editable && $estimate['status'] !== 'booked'): ?>
                        <button class="btn btn-link text-warning btn-sm float-end p-0" data-bs-toggle="modal" data-bs-target="#complimentaryModal"><i class="bi bi-pencil-square"></i></button>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <ul class="ps-3 mb-0 small">
                        <?php if (!empty($project_complimentaries)): ?>
                            <?php foreach ($project_complimentaries as $comp): ?>
                                <li class="mb-1">
                                    <?= htmlspecialchars($comp['name']) ?>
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
            </div>

            <div class="card border-0 shadow-sm mt-3">
                <div class="card-header bg-white">Payment Schedule</div>
                <div class="card-body p-0">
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
                    <table class="table table-sm mb-0 small">
                        <tbody>
                            <?php foreach ($schedule as $num => $s): ?>
                                <tr>
                                    <td class="ps-3 py-2">
                                        <?= $s['label'] ?>
                                        <?php if (in_array($num, $paidStages)): ?>
                                            <i class="bi bi-check-circle-fill text-success ms-1" title="Stage Paid (Locked)"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-3 py-2 fw-bold">₹<?= $fmt->format((float)$s['amount']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-light">
                            <tr>
                                <th class="ps-3 py-2">Total Schedule</th>
                                <th class="text-end pe-3 py-2">₹<?= $fmt->format((float)($estimate['booking_amount'] + $estimate['stage2_amount'] + $estimate['stage3_amount'] + $estimate['stage4_amount'] + $estimate['stage5_amount'] ?: $totalProjectCost)) ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-9">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">Summary</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0">
                            <thead class="bg-light text-dark">
                                <tr>
                                    <th class="ps-3"><?= $showFloor ? 'FLOOR / ROOM' : 'ROOM' ?></th>
                                    <th class="text-end">PRICE</th>
                                    <th class="text-end">DISCOUNT</th>
                                    <th class="text-end pe-3">FINAL PRICE</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($summaryByFloorRoom as $floor => $rooms): ?>
                                    <?php if ($showFloor): ?><tr class="bg-light">
                                            <td colspan="4" class="ps-3 fw-bold small text-uppercase"><?= htmlspecialchars($floor) ?></td>
                                        </tr><?php endif; ?>
                                    <?php foreach ($rooms as $room): ?>
                                        <tr>
                                            <td class="ps-4 text-muted"><?= htmlspecialchars($room['room_name']) ?></td>
                                            <td class="text-end text-muted">₹<?= $fmt->format($room['price']) ?></td>
                                            <td class="text-end text-muted"><?= $room['discount'] > 0 ? $room['discount'] . '%' : '-' ?></td>
                                            <td class="text-end pe-3 fw-bold text-dark">₹<?= $fmt->format($room['final_price']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                                <tr class="border-top border-2">
                                    <th class="ps-3">Total Cost</th>
                                    <th class="text-end">₹<?= $fmt->format($totalPrice) ?></th>
                                    <th class="text-end">-</th>
                                    <th class="text-end pe-3">₹<?= $fmt->format($totalFinalPrice) ?></th>
                                </tr>
                                <?php if ($totalAddDis > 0): ?>
                                    <tr>
                                        <td colspan="3" class="text-end small">Base Logic Discounts (<?= $totalAddDis ?>%)</td>
                                        <td class="text-end pe-3 text-danger small">(-₹<?= $fmt->format($additionalDiscountAmount) ?>)</td>
                                    </tr>
                                <?php endif; ?>
                                <?php if ($specialDisc > 0): ?>
                                    <tr>
                                        <td colspan="3" class="text-end small">Special Discount (<?= $specialDisc ?>%)</td>
                                        <td class="text-end pe-3 text-danger small">(-₹<?= $fmt->format($specialDiscountAmount) ?>)</td>
                                    </tr>
                                <?php endif; ?>
                                <?php if ($totalCashDiscount > 0): ?>
                                    <?php foreach ($project_complimentaries as $comp): ?>
                                        <?php if ($comp['apply_cash_discount'] == 1 && !empty($comp['cash_discount'])): ?>
                                            <tr>
                                                <td colspan="3" class="text-end small">
                                                    <i class="bi bi-cash-coin text-success"></i> <?= htmlspecialchars($comp['name']) ?>
                                                </td>
                                                <td class="text-end pe-3 text-success small fw-bold">(-₹<?= $fmt->format($comp['cash_discount']) ?>)</td>
                                            </tr>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <tr class="bg-light">
                                    <th colspan="3" class="text-end">Final Cost</th>
                                    <th class="text-end pe-3">₹<?= $fmt->format($finalCost) ?></th>
                                </tr>
                                <tr>
                                    <td colspan="3" class="text-end small text-muted">GST @ <?= $gstPercent ?>%</td>
                                    <td class="text-end pe-3 small text-muted">₹<?= $fmt->format($gstAmount) ?></td>
                                </tr>
                                <tr class="bs-primary-bg-subtle">
                                    <th colspan="3" class="text-end text-primary">Total Project Cost</th>
                                    <th class="text-end pe-3 text-primary h6 mb-0">₹<?= $fmt->format($totalProjectCost) ?></th>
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
                        <div class="card-header bg-white"><strong><?= htmlspecialchars($roomName) ?></strong></div>
                        <div class="card-body p-0">
                            <?php foreach ($categories as $cat => $entries): ?>
                                <div class="p-2 bg-light border-bottom small fw-bold text-uppercase text-muted ps-3"><?= htmlspecialchars($cat) ?></div>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-sm mb-0 align-middle">
                                        <thead class="table-light small text-muted">
                                            <tr>
                                                <th>Name</th>
                                                <th>Description</th>
                                                <th>Finish</th>
                                                <th class="text-end">Rate</th>
                                                <th class="text-end">Disc %</th>
                                                <th class="text-end">D.Rate</th>
                                                <th class="text-end">Area</th>
                                                <th class="text-end">Actual</th>
                                                <th class="text-end">Offer</th>
                                                <th>Notes</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($entries as $entry): ?>
                                                <tr class="<?= ($entry['active_status'] ?? 'active') === 'inactive' ? 'red-row' : '' ?>">
                                                    <td class="fw-bold"><?= htmlspecialchars($entry['product_name']) ?></td>
                                                    <td class="small text-muted"><?= htmlspecialchars($entry['product_description']) ?></td>
                                                    <td class="small"><?= htmlspecialchars($entry['finish']) ?></td>
                                                    <td class="text-end"><?= $fmt->format($entry['rate']) ?></td>
                                                    <td class="text-end"><?= $entry['discount'] ?>%</td>
                                                    <td class="text-end"><?= $fmt->format($entry['discounted_rate']) ?></td>
                                                    <td class="text-end"><?= $entry['area'] ?></td>
                                                    <td class="text-end"><?= $fmt->format($entry['actual_price']) ?></td>
                                                    <td class="text-end fw-bold"><?= $fmt->format($entry['offer_price']) ?></td>
                                                    <td class="small fst-italic text-muted"><?= htmlspecialchars($entry['note']) ?></td>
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
</div>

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