<?php

/**
 * ERP v2 Estimate View - Restructured for Better UX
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
        background: #f5f7fa;
    }

    .card {
        border-radius: 16px;
        transition: transform 0.2s, box-shadow 0.2s;
        border: none;
        margin-bottom: 24px;
    }

    .card:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 24px rgba(0, 0, 0, 0.1) !important;
    }

    .card-header {
        font-weight: 700;
        letter-spacing: 0.5px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
        color: white !important;
        border-radius: 16px 16px 0 0 !important;
        padding: 16px 20px;
        font-size: 1.1rem;
    }

    .card-header.bg-white {
        background: white !important;
        color: #2c3e50 !important;
        border-bottom: 3px solid #667eea;
    }

    /* Tab Navigation */
    .nav-tabs {
        border-bottom: 2px solid #e0e0e0;
        margin-bottom: 24px;
    }

    .nav-tabs .nav-link {
        border: none;
        color: #6c757d;
        font-weight: 600;
        padding: 12px 24px;
        border-radius: 8px 8px 0 0;
        transition: all 0.2s;
    }

    .nav-tabs .nav-link:hover {
        color: #667eea;
        background: #f8f9fa;
    }

    .nav-tabs .nav-link.active {
        color: #667eea;
        background: white;
        border-bottom: 3px solid #667eea;
    }

    /* Info Cards */
    .info-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 16px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        transition: all 0.2s;
    }

    .info-card:hover {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .info-card-title {
        font-size: 0.85rem;
        color: #6c757d;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 8px;
        font-weight: 600;
    }

    .info-card-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: #2c3e50;
    }

    .info-card-subtitle {
        font-size: 0.9rem;
        color: #95a5a6;
        margin-top: 4px;
    }

    /* Summary Box */
    .summary-box {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 16px;
        padding: 24px;
        margin-bottom: 24px;
    }

    .summary-box h3 {
        font-size: 1.2rem;
        margin-bottom: 16px;
        font-weight: 700;
    }

    .summary-item {
        display: flex;
        justify-content: space-between;
        padding: 12px 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
    }

    .summary-item:last-child {
        border-bottom: none;
        font-size: 1.3rem;
        font-weight: 700;
        padding-top: 16px;
        border-top: 2px solid rgba(255, 255, 255, 0.3);
    }

    /* Table Enhancements */
    .table {
        border-radius: 12px;
        overflow: hidden;
        background: white;
    }

    .table thead {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }

    .table thead th {
        border: none;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.5px;
        padding: 16px 12px;
    }

    .table tbody tr {
        transition: background 0.2s;
    }

    .table tbody tr:hover {
        background: #f8f9fa;
    }

    /* Badges */
    .badge {
        padding: 6px 12px;
        border-radius: 8px;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.3px;
    }

    .badge.bg-success {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%) !important;
    }

    /* Buttons */
    .btn {
        border-radius: 10px;
        font-weight: 600;
        padding: 10px 20px;
        transition: all 0.2s;
        letter-spacing: 0.3px;
    }

    .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
    }

    .btn-dark {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
    }

    .btn-dark:hover {
        background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
    }

    /* Page Title */
    .pagetitle h1 {
        font-size: 2rem;
        font-weight: 800;
        color: #2c3e50;
        margin-bottom: 8px;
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
        font-weight: 600;
    }

    .breadcrumb-item a:hover {
        color: #764ba2;
    }

    .breadcrumb-item.active {
        color: #95a5a6;
    }

    /* Accordion */
    .accordion-button {
        font-weight: 700;
        background: white;
        color: #2c3e50;
    }

    .accordion-button:not(.collapsed) {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }

    .accordion-button:focus {
        box-shadow: none;
        border-color: #667eea;
    }

    /* Status Badges */
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
        border-radius: 20px;
        font-weight: 700;
        font-size: 0.85rem;
    }

    /* Quick Stats */
    .quick-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }

    .stat-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        text-align: center;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        transition: all 0.2s;
    }

    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.12);
    }

    .stat-icon {
        font-size: 2rem;
        margin-bottom: 8px;
    }

    .stat-value {
        font-size: 1.8rem;
        font-weight: 800;
        color: #2c3e50;
        margin-bottom: 4px;
    }

    .stat-label {
        font-size: 0.85rem;
        color: #95a5a6;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
</style>

<div class="pagetitle mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1>
                <i class="bi bi-file-earmark-text me-2"></i>Estimate Details
                <?php
                // QC Status Badge
                $qcStatus = $estimate['qc_status'] ?? 'pending';
                if (empty($qcStatus)) $qcStatus = 'pending';

                $statusBadges = [
                    'pending' => '<span class="status-badge bg-secondary"><i class="bi bi-clock"></i> Not Sent to QC</span>',
                    'sent_to_qc' => '<span class="status-badge bg-warning text-dark"><i class="bi bi-hourglass-split"></i> Pending QC</span>',
                    'qc_in_progress' => '<span class="status-badge bg-info"><i class="bi bi-gear-fill"></i> QC In Progress</span>',
                    'qc_approved' => '<span class="status-badge bg-success"><i class="bi bi-check-circle-fill"></i> QC Approved</span>',
                    'qc_rejected' => '<span class="status-badge bg-danger"><i class="bi bi-x-circle-fill"></i> QC Rejected</span>'
                ];
                echo $statusBadges[$qcStatus] ?? '';
                ?>
            </h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_PATH ?>/dashboard"><i class="bi bi-house-door"></i> Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= BASE_PATH ?>/projects">Projects</a></li>
                    <li class="breadcrumb-item">
                        <a href="<?= BASE_PATH ?>/projects/view/<?= $project['token'] ?>">
                            Project Details
                        </a>
                    </li>
                    <li class="breadcrumb-item active">Estimate</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            <?php if ($qcStatus === 'pending' && $estimate['status'] !== 'booked'): ?>
                <button class="btn btn-warning" onclick="sendToQC(<?= $estimate['id'] ?>)">
                    <i class="bi bi-send me-1"></i>Send to QC
                </button>
            <?php endif; ?>

            <?php
            $canDownload = in_array($qcStatus, ['pending', 'qc_approved']);
            ?>
            <a href="<?= BASE_PATH ?>/estimates/download/<?= $estimate['token'] ?>"
                target="_blank"
                class="btn btn-secondary <?= !$canDownload ? 'disabled' : '' ?>"
                <?= !$canDownload ? 'onclick="alert(\'Download blocked: QC approval required\'); return false;"' : '' ?>>
                <i class="bi bi-file-earmark-pdf me-1"></i> Download PDF
            </a>

            <?php if ($estimate['status'] !== 'booked'): ?>
                <?php
                $canEdit = !in_array($qcStatus, ['sent_to_qc', 'qc_in_progress']);
                ?>
                <a href="<?= BASE_PATH ?>/estimates/edit/<?= $estimate['token'] ?>"
                    class="btn btn-dark <?= !$canEdit ? 'disabled' : '' ?>"
                    <?= !$canEdit ? 'onclick="alert(\'Editing locked: Estimate is under QC review\'); return false;"' : '' ?>>
                    <i class="bi bi-pencil me-1"></i> Edit Estimate
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Quick Stats -->
<div class="quick-stats">
    <div class="stat-card">
        <div class="stat-icon">💰</div>
        <div class="stat-value">₹<?= $fmt->format($totalProjectCost) ?></div>
        <div class="stat-label">Total Project Cost</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">📊</div>
        <div class="stat-value">₹<?= $fmt->format($finalCost) ?></div>
        <div class="stat-label">Final Cost (Before GST)</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">🎁</div>
        <div class="stat-value"><?= count($project_complimentaries) ?></div>
        <div class="stat-label">Complimentaries</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">📅</div>
        <div class="stat-value"><?= $customer['proposal_date'] ?></div>
        <div class="stat-label">Proposal Date</div>
    </div>
</div>

<!-- Main Content with Tabs -->
<ul class="nav nav-tabs" id="estimateTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button">
            <i class="bi bi-grid-3x3-gap me-2"></i>Overview
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="items-tab" data-bs-toggle="tab" data-bs-target="#items" type="button">
            <i class="bi bi-list-ul me-2"></i>Items Breakdown
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="payment-tab" data-bs-toggle="tab" data-bs-target="#payment" type="button">
            <i class="bi bi-credit-card me-2"></i>Payment Schedule
        </button>
    </li>
</ul>

<div class="tab-content" id="estimateTabsContent">
    <!-- Overview Tab -->
    <div class="tab-pane fade show active" id="overview" role="tabpanel">
        <div class="row">
            <!-- Left Column: Customer Info & Discounts -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-white">
                        <i class="bi bi-person-circle me-2"></i>Customer Information
                    </div>
                    <div class="card-body">
                        <div class="info-card">
                            <div class="info-card-title">Customer Name</div>
                            <div class="info-card-value"><?= htmlspecialchars($customer['name'] ?? 'N/A') ?></div>
                        </div>
                        <div class="info-card">
                            <div class="info-card-title">Project</div>
                            <div class="info-card-value"><?= htmlspecialchars($customer['project_name'] ?? 'N/A') ?></div>
                            <div class="info-card-subtitle"><?= htmlspecialchars($customer['bhk_type'] ?? '') ?> • <?= htmlspecialchars($customer['city'] ?? '') ?></div>
                        </div>
                        <div class="row">
                            <div class="col-6">
                                <div class="info-card">
                                    <div class="info-card-title">Designer</div>
                                    <div class="info-card-value" style="font-size: 1.1rem;"><?= htmlspecialchars($customer['designer_name'] ?? 'N/A') ?></div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="info-card">
                                    <div class="info-card-title">RM</div>
                                    <div class="info-card-value" style="font-size: 1.1rem;"><?= htmlspecialchars($customer['rm_name'] ?? 'N/A') ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Complimentaries -->
                <div class="card">
                    <div class="card-header bg-white">
                        <i class="bi bi-gift me-2"></i>Complimentaries
                        <?php if ($canEditComplimentaries && $addeditable && $editable && $estimate['status'] !== 'booked'): ?>
                            <button class="btn btn-sm btn-warning float-end" data-bs-toggle="modal" data-bs-target="#complimentaryModal">
                                <i class="bi bi-pencil"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($project_complimentaries)): ?>
                            <?php foreach ($project_complimentaries as $comp): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2 p-2 bg-light rounded">
                                    <span><?= htmlspecialchars($comp['name']) ?></span>
                                    <?php if ($comp['apply_cash_discount'] == 1 && !empty($comp['cash_discount'])): ?>
                                        <span class="badge bg-success">
                                            <i class="bi bi-cash-coin"></i> ₹<?= number_format($comp['cash_discount'], 0) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted text-center py-3">No complimentaries selected</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column: Summary & Breakdown -->
            <div class="col-md-8">
                <!-- Financial Summary -->
                <div class="summary-box">
                    <h3><i class="bi bi-calculator me-2"></i>Financial Summary</h3>
                    <div class="summary-item">
                        <span>Base Total</span>
                        <span>₹<?= $fmt->format($totalFinalPrice) ?></span>
                    </div>
                    <?php if ($totalAddDis > 0): ?>
                        <div class="summary-item">
                            <span>Additional Discounts (<?= $totalAddDis ?>%)</span>
                            <span>- ₹<?= $fmt->format($additionalDiscountAmount) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($specialDisc > 0): ?>
                        <div class="summary-item">
                            <span>Special Discount (<?= $specialDisc ?>%)</span>
                            <span>- ₹<?= $fmt->format($specialDiscountAmount) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($totalCashDiscount > 0): ?>
                        <?php foreach ($project_complimentaries as $comp): ?>
                            <?php if ($comp['apply_cash_discount'] == 1 && !empty($comp['cash_discount'])): ?>
                                <div class="summary-item">
                                    <span><i class="bi bi-cash-coin"></i> <?= htmlspecialchars($comp['name']) ?></span>
                                    <span>- ₹<?= $fmt->format($comp['cash_discount']) ?></span>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <div class="summary-item">
                        <span>Final Cost</span>
                        <span>₹<?= $fmt->format($finalCost) ?></span>
                    </div>
                    <div class="summary-item">
                        <span>GST (<?= $gstPercent ?>%)</span>
                        <span>+ ₹<?= $fmt->format($gstAmount) ?></span>
                    </div>
                    <div class="summary-item">
                        <span>TOTAL PROJECT COST</span>
                        <span>₹<?= $fmt->format($totalProjectCost) ?></span>
                    </div>
                </div>

                <!-- Room-wise Summary Table -->
                <div class="card">
                    <div class="card-header bg-white">
                        <i class="bi bi-house me-2"></i>Room-wise Summary
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th><?= $showFloor ? 'FLOOR / ROOM' : 'ROOM' ?></th>
                                        <th class="text-end">PRICE</th>
                                        <th class="text-end">DISCOUNT</th>
                                        <th class="text-end">FINAL PRICE</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($summaryByFloorRoom as $floor => $rooms): ?>
                                        <?php if ($showFloor): ?>
                                            <tr class="table-secondary">
                                                <td colspan="4" class="fw-bold"><i class="bi bi-layers me-2"></i><?= htmlspecialchars($floor) ?></td>
                                            </tr>
                                        <?php endif; ?>
                                        <?php foreach ($rooms as $room): ?>
                                            <tr>
                                                <td class="ps-4"><?= htmlspecialchars($room['room_name']) ?></td>
                                                <td class="text-end">₹<?= $fmt->format($room['price']) ?></td>
                                                <td class="text-end"><?= $room['discount'] > 0 ? $room['discount'] . '%' : '-' ?></td>
                                                <td class="text-end fw-bold">₹<?= $fmt->format($room['final_price']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Items Breakdown Tab -->
    <div class="tab-pane fade" id="items" role="tabpanel">
        <?php foreach ($groupedByFloor as $floor => $rooms): ?>
            <?php if ($showFloor): ?>
                <h5 class="p-3 bg-gradient text-white rounded mb-3" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="bi bi-layers me-2"></i><?= htmlspecialchars($floor) ?>
                </h5>
            <?php endif; ?>
            <?php foreach ($rooms as $roomName => $categories): ?>
                <div class="card">
                    <div class="card-header bg-white">
                        <i class="bi bi-door-open me-2"></i><?= htmlspecialchars($roomName) ?>
                    </div>
                    <div class="card-body p-0">
                        <?php foreach ($categories as $cat => $entries): ?>
                            <div class="p-3 bg-light border-bottom fw-bold text-uppercase small">
                                <i class="bi bi-tag me-2"></i><?= htmlspecialchars($cat) ?>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm mb-0">
                                    <thead>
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
                                            <tr class="<?= ($entry['active_status'] ?? 'active') === 'inactive' ? 'table-danger' : '' ?>">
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
    </div>

    <!-- Payment Schedule Tab -->
    <div class="tab-pane fade" id="payment" role="tabpanel">
        <div class="card">
            <div class="card-header bg-white">
                <i class="bi bi-calendar-check me-2"></i>Payment Schedule
            </div>
            <div class="card-body p-0">
                <?php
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
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Stage</th>
                            <th class="text-end">Amount</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($schedule as $num => $s): ?>
                            <tr>
                                <td class="fw-bold">
                                    <i class="bi bi-circle-fill me-2" style="font-size: 0.5rem; color: <?= in_array($num, $paidStages) ? '#38ef7d' : '#e0e0e0' ?>"></i>
                                    <?= $s['label'] ?>
                                </td>
                                <td class="text-end fw-bold">₹<?= $fmt->format((float)$s['amount']) ?></td>
                                <td class="text-center">
                                    <?php if (in_array($num, $paidStages)): ?>
                                        <span class="badge bg-success"><i class="bi bi-check-circle-fill"></i> Paid</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Pending</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <th>Total Schedule</th>
                            <th class="text-end">₹<?= $fmt->format((float)($estimate['booking_amount'] + $estimate['stage2_amount'] + $estimate['stage3_amount'] + $estimate['stage4_amount'] + $estimate['stage5_amount'] ?: $totalProjectCost)) ?></th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'partials/view-modals.php'; ?>
<script>
    window.BASE_PATH = "<?= BASE_PATH ?>";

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