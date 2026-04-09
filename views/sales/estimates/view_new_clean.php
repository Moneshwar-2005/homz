<?php

/**
 * ERP v2 Estimate View - Restructured for Better UX
 * Refactored for modularity. Total lines reduced by ~50%.
 */

$fmt = new NumberFormatter('en_IN', NumberFormatter::DECIMAL);
$fmt->setAttribute(NumberFormatter::FRACTION_DIGITS, 2);

// --- Data Preparation Logic ---
$hasAdminAccess = ($_SESSION['user_role'] ?? '') === 'Superadmin' || (class_exists('PermissionService') && PermissionService::hasAction('admin'));
$groupedByFloor = [];
$summaryByFloorRoom = [];
$showFloor = ($project['floors'] ?? 1) > 1;

foreach ($items as $item) {
    if (($item['active_status'] ?? 'active') === 'inactive')
        continue;

    $floor = $item['floor'] ?: 'Ground Floor';
    $room = $item['room_name'] ?: 'General';
    $cat = ucfirst($item['category'] ?? 'Product');

    $groupedByFloor[$floor][$room][$cat][] = $item;

    if (!isset($summaryByFloorRoom[$floor][$room])) {
        $summaryByFloorRoom[$floor][$room] = ['room_name' => $room, 'price' => 0, 'discount' => 0, 'final_price' => 0];
    }

    $summaryByFloorRoom[$floor][$room]['price'] += (float) $item['actual_price'];
    $summaryByFloorRoom[$floor][$room]['final_price'] += (float) $item['offer_price'];

    $actual = $summaryByFloorRoom[$floor][$room]['price'];
    $final = $summaryByFloorRoom[$floor][$room]['final_price'];
    $summaryByFloorRoom[$floor][$room]['discount'] = $actual > 0 ? round((($actual - $final) / $actual) * 100, 2) : 0;
}

$totalPrice = 0;
$totalFinalPrice = 0;
foreach ($items as $item) {
    if (($item['active_status'] ?? 'active') === 'inactive')
        continue;
    $totalPrice += (float) $item['actual_price'];
    $totalFinalPrice += (float) $item['offer_price'];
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
            $totalCashDiscount += (float) $comp['cash_discount'];
        }
    }
}
$hasAdminAccess = (class_exists('PermissionMiddleware') && PermissionMiddleware::hasAction('admin')) || in_array($_SESSION['user_role'] ?? '', ['Superadmin', 'Admin']);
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
        background: #f8f9fa;
        color: #2c3e50;
        border-radius: 16px;
        padding: 24px;
        margin-bottom: 24px;
    }

    .summary-box h3 {
        font-size: 1.2rem;
        margin-bottom: 16px;
        font-weight: 700;
        color: #2c3e50;
    }

    .summary-item {
        display: flex;
        justify-content: space-between;
        padding: 12px 0;
        border-bottom: 1px solid rgba(0, 0, 0, 0.08);
    }

    .summary-item:last-child {
        border-bottom: none;
        font-size: 1.3rem;
        font-weight: 700;
        padding-top: 16px;
        border-top: 2px solid rgba(0, 0, 0, 0.15);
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
        transition:background 0.2s;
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



    /* Timeline Styles */
    .timeline-v2 { position: relative; }
    .timeline-item { position: relative; }
    .timeline-icon { z-index: 2; }
</style>

<?php
// QC Status Badge
$qcStatus = $estimate['qc_status'] ?? 'pending';
if (empty($qcStatus))
    $qcStatus = 'pending';

$statusBadges = [
    'pending' => '<span class="status-badge bg-secondary ms-2 small" style="font-size: 0.8rem;"><i class="bi bi-clock"></i> Not Sent to QC</span>',
    'sent_to_qc' => '<span class="status-badge bg-warning text-dark ms-2 small" style="font-size: 0.8rem;"><i class="bi bi-send-fill"></i> Sent to QC</span>',
    'assigned' => '<span class="status-badge bg-info text-dark ms-2 small" style="font-size: 0.8rem;"><i class="bi bi-person-fill"></i> QC Assigned</span>',
    'submitted_to_head' => '<span class="status-badge bg-primary ms-2 small" style="font-size: 0.8rem;"><i class="bi bi-shield-check"></i> In Review (Head)</span>',
    'verified' => '<span class="status-badge bg-success ms-2 small" style="font-size: 0.8rem;"><i class="bi bi-check-circle-fill"></i> QC Verified</span>',
    'sent_back' => '<span class="status-badge bg-danger ms-2 small" style="font-size: 0.8rem;"><i class="bi bi-arrow-left-circle-fill"></i> Sent Back</span>'
];

$buttons = [];

// QC Workflow logic restored for BOOKED projects
if ($project['status'] === 'booked' && in_array(($estimate['qc_status'] ?? 'pending'), ['pending', 'sent_back', 'rejected'])) {
    $buttons[] = [
        'label' => 'Send to QC',
        'icon' => 'bi bi-send-check-fill',
        'onclick' => "sendToQC('{$estimate['token']}')",
        'class' => 'btn-action btn-success-action'
    ];
}

                // Download button - ensured active
                $buttons[] = [
                    'label' => 'Download',
                    'icon' => 'bi bi-download',
                    'onclick' => "window.location.href='".BASE_PATH."/estimates/download/{$estimate['token']}'",
                    'class' => 'btn-action btn-primary-action'
                ];
if (($estimate['status'] ?? '') !== 'booked') {
    $canEdit = !in_array($qcStatus, ['sent_to_qc', 'qc_in_progress']);
    $buttons[] = [
        'label' => 'Edit Estimate',
        'icon' => 'bi bi-pencil',
        'link' => BASE_PATH . '/estimates/edit/' . $estimate['token'],
        'class' => 'btn-action' . (!$canEdit ? ' disabled' : ''),
        'onclick' => !$canEdit ? "alert('Editing locked: Estimate is under QC review'); return false;" : ''
    ];
}

$buttons[] = [
    'label' => 'Activity Log',
    'icon' => 'bi bi-clock-history',
    'class' => 'btn-action btn-outline-dark',
    'onclick' => 'openActivityLog(); return false;'
];

$breadcrumb = [
    'title' => '<i class="bi bi-file-earmark-text me-2"></i>Estimate Details' . ($statusBadges[$qcStatus] ?? ''),
    'items' => [
        ['label' => 'Projects', 'link' => BASE_PATH . '/projects'],
        ['label' => 'Project View', 'link' => BASE_PATH . '/projects/view/' . $project['token']],
        ['label' => 'Estimate']
    ],
    'buttons' => $buttons
];

include __DIR__ . '/../../components/breadcrumb.php';
?>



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
        <button class="nav-link" id="requests-tab" data-bs-toggle="tab" data-bs-target="#requests" type="button">
            <i class="bi bi-megaphone me-2"></i>Requests
            <?php if (!empty($requests)): ?>
                <span class="badge bg-danger rounded-pill ms-1"><?= count($requests) ?></span>
            <?php endif; ?>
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
                            <div class="info-card-value"><?= htmlspecialchars($customer['project_name'] ?? 'N/A') ?>
                            </div>
                            <div class="info-card-subtitle"><?= htmlspecialchars($customer['bhk_type'] ?? '') ?> ?
                                <?= htmlspecialchars($customer['city'] ?? '') ?>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-6">
                                <div class="info-card">
                                    <div class="info-card-title">Designer</div>
                                    <div class="info-card-value" style="font-size: 1.1rem;">
                                        <?= htmlspecialchars($customer['designer_name'] ?? 'N/A') ?>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="info-card">
                                    <div class="info-card-title">RM</div>
                                    <div class="info-card-value" style="font-size: 1.1rem;">
                                        <?= htmlspecialchars($customer['rm_name'] ?? 'N/A') ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Complimentaries -->
                <div class="card">
                    <div class="card-header bg-white">
                        <i class="bi bi-gift me-2 text-primary"></i>Complimentaries
                        <?php if (!empty($estimate['is_complimentary_locked'])): ?>
                            <i class="bi bi-lock-fill text-danger small ms-1" title="Complimentaries Locked"></i>
                        <?php endif; ?>

                        <?php if ($hasAdminAccess): ?>
                            <button class="btn btn-sm <?= !empty($estimate['is_complimentary_locked']) ? 'btn-danger' : 'btn-outline-dark' ?> rounded-pill px-3 ms-2 x-small align-top" 
                                onclick="toggleLock('complimentary', <?= !empty($estimate['is_complimentary_locked']) ? 0 : 1 ?>)">
                                <i class="bi bi-<?= !empty($estimate['is_complimentary_locked']) ? 'lock-fill' : 'unlock' ?> me-1"></i>
                                <?= !empty($estimate['is_complimentary_locked']) ? 'Unlock' : 'Lock' ?>
                            </button>
                        <?php endif; ?>

                        <?php if ($canEditComplimentaries && $addeditable && $editable && $estimate['status'] !== 'booked' && empty($estimate['is_complimentary_locked'])): ?>
                            <button class="btn btn-sm btn-outline-warning float-end" data-bs-toggle="modal"
                                data-bs-target="#complimentaryModal">
                                <i class="bi bi-pencil"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($project_complimentaries)): ?>
                            <?php foreach ($project_complimentaries as $comp): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2 p-2 bg-light rounded border-start border-4 <?= !empty($comp['is_locked']) ? 'border-danger' : 'border-primary' ?>">
                                    <div class="d-flex align-items-center">
                                        <?php if (!empty($comp['is_locked'])): ?>
                                            <i class="bi bi-lock-fill text-danger me-2" title="Locked"></i>
                                        <?php endif; ?>
                                        <span class="<?= !empty($comp['is_locked']) ? 'fw-bold' : '' ?>"><?= htmlspecialchars($comp['name']) ?></span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if ($comp['apply_cash_discount'] == 1 && !empty($comp['cash_discount'])): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                <i class="bi bi-cash-coin"></i> ₹<?= number_format($comp['cash_discount'], 0) ?>
                                            </span>
                                        <?php endif; ?>
                                        
                                        <?php if ($hasAdminAccess): ?>
                                            <button class="btn btn-icon-light btn-sm" 
                                                onclick="toggleCompLock(<?= $comp['id'] ?>, <?= !empty($comp['is_locked']) ? 0 : 1 ?>)"
                                                title="<?= !empty($comp['is_locked']) ? 'Unlock' : 'Lock' ?> this complimentary">
                                                <i class="bi bi-<?= !empty($comp['is_locked']) ? 'lock-fill text-danger' : 'unlock' ?>"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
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
                <!-- Consolidated Summary Section -->
                <div class="card mb-4 shadow-sm border-0 rounded-4 overflow-hidden">
                    <div class="card-header bg-white py-3 border-bottom-0 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 fw-bold"><i class="bi bi-bar-chart-fill me-2 text-primary"></i>Summary</h5>
                        
                        <?php if ($hasAdminAccess): ?>
                            <button class="btn btn-sm <?= !empty($estimate['is_discount_locked']) ? 'btn-danger' : 'btn-outline-dark' ?> rounded-pill px-3 x-small" 
                                onclick="toggleLock('discount', <?= !empty($estimate['is_discount_locked']) ? 0 : 1 ?>)">
                                <i class="bi bi-<?= !empty($estimate['is_discount_locked']) ? 'lock-fill' : 'unlock' ?> me-1"></i>
                                <?= !empty($estimate['is_discount_locked']) ? 'Unlock Discounts' : 'Lock Discounts' ?>
                            </button>
                        <?php endif; ?>
                    </div>
                    
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 border-top">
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
                                                <td colspan="4" class="fw-bold"><i
                                                        class="bi bi-layers me-2"></i><?= htmlspecialchars($floor) ?></td>
                                            </tr>
                                        <?php endif; ?>
                                        <?php foreach ($rooms as $room): ?>
                                            <tr>
                                                <td class="ps-4"><?= htmlspecialchars($room['room_name']) ?></td>
                                                <td class="text-end">₹<?= $fmt->format($room['price']) ?></td>
                                                <td class="text-end">
                                                    <?= $room['discount'] > 0 ? $room['discount'] . '%' : '-' ?>
                                                </td>
                                                <td class="text-end fw-bold">₹<?= $fmt->format($room['final_price']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="summary-box m-0" style="border-top-left-radius: 0; border-top-right-radius: 0;">
                            <div class="summary-item">
                                <span>Base Total</span>
                                <span>₹<?= $fmt->format($totalFinalPrice) ?></span>
                            </div>
                            <?php if ($totalAddDis > 0 || !empty($estimate['is_additional_discount_locked'])): ?>
                                <div class="summary-item">
                                    <span>
                                        Additional Discounts (<?= $totalAddDis ?>%)
                                        <?php if ($hasAdminAccess): ?>
                                            <button class="btn btn-link btn-sm p-0 ms-2 text-<?= !empty($estimate['is_additional_discount_locked']) ? 'danger' : 'muted' ?> align-baseline" 
                                                onclick="toggleLock('additional_discount', <?= !empty($estimate['is_additional_discount_locked']) ? 0 : 1 ?>)"
                                                title="<?= !empty($estimate['is_additional_discount_locked']) ? 'Unlock' : 'Lock' ?>">
                                                <i class="bi bi-<?= !empty($estimate['is_additional_discount_locked']) ? 'lock-fill' : 'unlock' ?>" style="font-size: 0.8rem;"></i>
                                            </button>
                                        <?php elseif (!empty($estimate['is_additional_discount_locked'])): ?>
                                            <i class="bi bi-lock-fill text-danger small ms-1" title="Locked"></i>
                                        </span>
                                    <span>- ₹<?= $fmt->format($additionalDiscountAmount) ?></span>
                                </div>
                            <?php endif; ?>

                            <?php if ($specialDisc > 0 || !empty($estimate['is_special_discount_locked'])): ?>
                                <div class="summary-item">
                                    <span>
                                        Special Discount (<?= $specialDisc ?>%)
                                    </span>
                                    <span>- ₹<?= $fmt->format($specialDiscountAmount) ?></span>
                                </div>
                            <?php endif; ?>

                            <?php if ($festiveDisc > 0 || !empty($estimate['is_festive_discount_locked'])): ?>
                                <div class="summary-item">
                                    <span>
                                        <?= htmlspecialchars($estimate['festive_discount_name'] ?: 'Festive Discount') ?> (<?= $festiveDisc ?>%)
                                    </span>
                                    <span>- ₹<?= $fmt->format($festiveDiscountAmount) ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($totalCashDiscount > 0): ?>
                                <?php foreach ($project_complimentaries as $comp): ?>
                                    <?php if ($comp['apply_cash_discount'] == 1 && !empty($comp['cash_discount'])): ?>
                                        <div class="summary-item">
                                            <span>
                                                <i class="bi bi-cash-coin"></i> <?= htmlspecialchars($comp['name']) ?>
                                            </span>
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
                            <div class="summary-item" style="border-top: 2px solid rgba(0, 0, 0, 0.15); margin-top: 12px; padding-top: 16px;">
                                <span style="font-size: 1.3rem;">TOTAL PROJECT COST</span>
                                <span style="font-size: 1.6rem; font-weight: 800;">₹<?= $fmt->format($totalProjectCost) ?></span>
                            </div>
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
                <h5 class="p-3 bg-gradient text-white rounded mb-3"
                    style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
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
                                            <tr
                                                class="<?= ($entry['active_status'] ?? 'active') === 'inactive' ? 'table-danger' : '' ?>">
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


    <!-- Requests Tab -->
    <div class="tab-pane fade" id="requests" role="tabpanel">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-megaphone me-2"></i>Estimate Requests</h5>
                    <button class="btn btn-sm btn-dark rounded-pill px-3" onclick="openRaiseRequestModal()">
                        <i class="bi bi-plus-lg me-1"></i> New Request
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light text-dark">
                            <tr>
                                <th class="ps-4">Request #</th>
                                <th>Subject</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th class="text-center">Date</th>
                                <th class="pe-4 text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($requests)): ?>
                                <?php foreach ($requests as $req): 
                                    $statusClass = 'bg-secondary';
                                    $reqStatus = $req['request_status'] ?? 'pending';
                                    if ($reqStatus === 'approved') $statusClass = 'bg-success';
                                    elseif ($reqStatus === 'rejected') $statusClass = 'bg-danger';
                                    elseif ($reqStatus === 'pending') $statusClass = 'bg-warning text-dark';
                                ?>
                                    <tr>
                                        <td class="ps-4 fw-bold">REQ-<?= str_pad($req['id'], 4, '0', STR_PAD_LEFT) ?></td>
                                        <td>
                                            <div class="fw-medium"><?= htmlspecialchars(ucfirst(str_replace(['_discount', '_'], ['', ' '], $req['request_type']))) ?></div>
                                            <div class="small text-muted text-truncate" style="max-width: 250px;">
                                                <?= htmlspecialchars($req['reason'] ?? '') ?>
                                            </div>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?= ucfirst(str_replace(['_discount', '_'], ['', ' '], $req['request_type'] ?? 'General')) ?></span></td>
                                        <td><span class="badge <?= $statusClass ?>"><?= strtoupper($req['request_status'] ?? 'Pending') ?></span></td>
                                        <td class="text-center small"><?= !empty($req['created_at']) ? date('d M, Y', strtotime($req['created_at'])) : '-' ?></td>
                                        <td class="pe-4 text-end">
                                            <?php if ($reqStatus === 'pending'): ?>
                                                <button class="btn btn-sm btn-outline-primary rounded-pill px-3" 
                                                        onclick='editRequest(<?= json_encode($req) ?>)'>
                                                    <i class="bi bi-pencil-square"></i> Edit
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-outline-secondary rounded-pill px-3" 
                                                        onclick='editRequest(<?= json_encode($req) ?>)'>
                                                    <i class="bi bi-eye"></i> View
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <img src="<?= BASE_PATH ?>/public/assets/img/no-data.svg" alt="No data" style="width: 80px;" class="mb-3 opacity-50">
                                        <p class="text-muted mb-0">No requests found for this estimate.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'partials/view-modals.php'; ?>
<?php include __DIR__ . '/../projects/partials/modals/raise_request.php'; ?>
<script>
    window.BASE_PATH = "<?= BASE_PATH ?>";
    window.BASE_URL = "<?= BASE_PATH ?>";
    window.ESTIMATE_DATA = <?= json_encode($estimate) ?>;
    window.PROJECT_COMPLIMENTARIES_DETAILS = <?= json_encode($projectComplimentariesDetails ?? []) ?>;
    window.HAS_ADMIN_ACCESS = <?= $hasAdminAccess ? 'true' : 'false' ?>;

    window.openRaiseRequestModal = function() {
        const est = window.ESTIMATE_DATA || {};
        if (typeof raiseRequestModal === 'function') {
            raiseRequestModal(est);
        } else {
            console.error('raiseRequestModal function not found.');
        }
    };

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

    function toggleCompLock(compId, locked) {
        const btn = event.currentTarget;
        const container = btn.closest('.d-flex.justify-content-between');
        const icon = btn.querySelector('i.bi');
        const originalHtml = btn.innerHTML;
        
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        
        $.ajax({
            url: BASE_PATH + '/estimates/toggle-complimentary-lock',
            type: 'POST',
            data: {
                estimate_id: '<?= $estimate['id'] ?>',
                complimentary_id: compId,
                locked: locked
            },
            success: function(response) {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
                
                if (response.success) {
                    const isLocked = locked == 1;
                    
                    // Update Row Styling
                    if (container) {
                        container.className = `d-flex justify-content-between align-items-center mb-2 p-2 bg-light rounded border-start border-4 ${isLocked ? 'border-danger' : 'border-primary'}`;
                        const label = container.querySelector('span:not(.badge)');
                        if (label) label.className = isLocked ? 'fw-bold' : '';
                        
                        // Add/Remove local lock icon
                        let lockIcon = container.querySelector('.bi-lock-fill.text-danger.me-2');
                        if (isLocked && !lockIcon) {
                           const wrapper = container.querySelector('.d-flex.align-items-center');
                           if (wrapper) wrapper.insertAdjacentHTML('afterbegin', '<i class="bi bi-lock-fill text-danger me-2" title="Locked"></i>');
                        } else if (!isLocked && lockIcon) {
                           lockIcon.remove();
                        }
                    }
                    
                    // Update Button
                    if (icon) icon.className = `bi bi-${isLocked ? 'lock-fill text-danger' : 'unlock'}`;
                    btn.setAttribute('onclick', `toggleCompLock(${compId}, ${isLocked ? 0 : 1})`);
                    btn.setAttribute('title', isLocked ? 'Unlock this complimentary' : 'Lock this complimentary');
                    
                    if (typeof showToast === 'function') showToast('Success', 'Complimentary ' + (isLocked ? 'locked' : 'unlocked') + ' successfully', 'success');
                } else {
                    showToast('Error', response.message || 'Failed to update lock', 'error');
                }
            },
            error: function() {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
                showToast('Error', 'Network error occurred', 'error');
            }
        });
    }
</script>
<script src="<?= BASE_PATH ?>/public/js/estimate-view.js?v=<?= time() ?>"></script>





