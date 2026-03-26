<style>
    body {
        background-color: #f8fafc;
    }
    .compare-container {
        max-width: 100%;
        margin: 0 auto;
        padding-top: 1rem;
    }
    .compare-table-wrapper {
        max-height: calc(100vh - 160px);
        overflow: auto;
        background: #ffffff;
        border-radius: 16px;
        box-shadow: 0 10px 40px -10px rgba(0,0,0,0.08);
        border: 1px solid rgba(0,0,0,0.04);
    }
    .compare-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin-bottom: 0;
    }
    
    /* Elegant Sticky Headings */
    .compare-table thead th {
        position: sticky;
        top: 0;
        z-index: 30;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-bottom: 2px solid #0f172a;
        padding: 1.5rem 1rem;
    }
    
    /* Left Column Fixed (Sticky) */
    .compare-table th:first-child,
    .compare-table td:first-child {
        position: sticky;
        left: 0;
        z-index: 20;
        background: #ffffff;
        border-right: 1px dashed #cbd5e1;
        width: 280px;
        min-width: 280px;
    }
    .compare-table thead th:first-child {
        z-index: 40;
        background: rgba(255, 255, 255, 0.95);
    }

    /* Column dividers */
    .compare-table td {
        border-bottom: 1px solid #f1f5f9;
        border-right: 1px solid #f8fafc;
        vertical-align: top;
        padding: 1.25rem;
    }
    .compare-table td:last-child {
        border-right: none;
    }

    /* Section Headers */
    .section-header td {
        background: #0f172a !important;
        color: #ffffff !important;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        font-size: 0.75rem;
        padding: 0.75rem 1.25rem !important;
    }

    /* Line Item Styling (Clean List instead of Cards) */
    .line-item {
        padding: 10px 0;
        border-bottom: 1px solid #e2e8f0;
        transition: background 0.2s;
    }
    .line-item:last-child {
        border-bottom: none;
    }
    .line-item:hover {
        background-color: #f8fafc;
        border-radius: 6px;
        padding-left: 8px;
        padding-right: 8px;
        margin-left: -8px;
        margin-right: -8px;
    }

    /* Modern Badges */
    .badge-soft-success { background-color: #d1fae5; color: #065f46; }
    .badge-soft-warning { background-color: #fef3c7; color: #92400e; }
    .badge-soft-primary { background-color: #dbeafe; color: #1e40af; }
    .badge-soft-danger  { background-color: #fee2e2; color: #991b1b; }
    .badge-soft-secondary { background-color: #f1f5f9; color: #475569; }

    /* Typography */
    .text-slate-500 { color: #64748b; }
    .text-slate-800 { color: #1e293b; }
    .text-slate-900 { color: #0f172a; }
    
    .pricing-text {
        font-variant-numeric: tabular-nums;
        font-family: 'Inter', sans-serif;
    }
</style>

<div class="container-fluid compare-container">
    <div class="d-flex justify-content-between align-items-end mb-4 px-2">
        <div>
            <span class="badge bg-dark text-white mb-2 px-3 py-1 rounded-pill fw-medium" style="letter-spacing: 1px;">COMPARATIVE ANALYSIS</span>
            <h3 class="mb-0 fw-bold text-slate-900" style="font-family: 'Outfit', sans-serif; font-size: 2rem;">
                <?= htmlspecialchars($project['project_name'] ?? 'Project') ?>
            </h3>
        </div>
        <div>
            <a href="<?= BASE_PATH ?>/projects/view/<?= $project['token'] ?? '' ?>" class="btn btn-dark rounded-pill px-4 fw-medium shadow-sm">
                <i class="bi bi-x-lg me-2"></i> Close Comparison
            </a>
        </div>
    </div>

    <div class="compare-table-wrapper">
        <table class="compare-table">
            <thead>
                <tr>
                    <th class="align-bottom">
                        <div class="text-slate-500 fw-bold text-uppercase" style="font-size: 0.75rem; letter-spacing: 1px;">
                            Parameters & Metrics
                        </div>
                    </th>
                    <?php foreach ($compareData as $est): ?>
                        <th class="text-center" style="min-width: 320px;">
                            <div class="badge badge-soft-secondary rounded-pill mb-2 px-3 py-1 fw-bold">
                                <?= htmlspecialchars($est['quote_reference']) ?>
                            </div>
                            <?php if (!empty($est['estimate_label'])): ?>
                                <h4 class="mb-3 fw-bolder text-slate-900" style="font-family: 'Outfit', sans-serif;"><?= htmlspecialchars($est['estimate_label']) ?></h4>
                            <?php else: ?>
                                <h4 class="mb-3 fw-medium text-slate-400" style="font-family: 'Outfit', sans-serif; font-style: italic; font-size: 1.1rem;">Unnamed Estimate</h4>
                            <?php endif; ?>
                            
                            <div class="d-flex justify-content-center gap-2">
                                <a href="<?= BASE_PATH ?>/estimates/edit/<?= $est['token'] ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3 fw-medium">
                                    Open Designer
                                </a>
                            </div>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <!-- Quick Overview section -->
                <tr class="section-header">
                    <td colspan="<?= count($compareData) + 1 ?>">
                        <i class="bi bi-info-square me-2 text-opacity-75"></i> Metadata Profile
                    </td>
                </tr>
                <tr>
                    <td class="fw-medium text-slate-500 align-middle">
                        <div class="d-flex align-items-center"><i class="bi bi-hash me-2"></i> Quote Reference</div>
                    </td>
                    <?php foreach ($compareData as $est): ?>
                        <td class="text-center align-middle fw-bold text-slate-900">
                            <?= htmlspecialchars($est['quote_reference']) ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="fw-medium text-slate-500 align-middle">
                        <div class="d-flex align-items-center"><i class="bi bi-file-earmark-text me-2"></i> Estimate Name</div>
                    </td>
                    <?php foreach ($compareData as $est): ?>
                        <td class="text-center align-middle fw-medium text-slate-700">
                            <?= !empty($est['estimate_label']) ? htmlspecialchars($est['estimate_label']) : '<span class="text-slate-400 fst-italic fw-normal">None</span>' ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="fw-medium text-slate-500 align-middle">
                        <div class="d-flex align-items-center"><i class="bi bi-calendar-event me-2"></i> Creation Date</div>
                    </td>
                    <?php foreach ($compareData as $est): ?>
                        <td class="text-center align-middle fw-medium text-slate-800">
                            <?= date('d M Y', strtotime($est['proposal_date'])) ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="fw-medium text-slate-500 align-middle">
                        <div class="d-flex align-items-center"><i class="bi bi-activity me-2"></i> Current Status</div>
                    </td>
                    <?php foreach ($compareData as $est): ?>
                        <td class="text-center align-middle">
                            <?php
                            $s = strtolower($est['status']);
                            $cls = match ($s) { 'active' => 'badge-soft-success', 'booked' => 'badge-soft-primary', 'lost' => 'badge-soft-danger', 'inactive' => 'badge-soft-warning', 'on_hold' => 'badge-soft-warning', default => 'badge-soft-secondary'};
                            ?>
                            <span class="badge <?= $cls ?> rounded-pill px-3 py-1 fw-bold text-uppercase" style="letter-spacing: 0.5px;"><?= $s ?></span>
                        </td>
                    <?php endforeach; ?>
                </tr>
                
                <!-- Financials -->
                <tr class="section-header">
                    <td colspan="<?= count($compareData) + 1 ?>">
                        <i class="bi bi-currency-rupee me-2 text-opacity-75"></i> Commercials
                    </td>
                </tr>
                <tr>
                    <td class="fw-medium text-slate-500 align-middle">
                        <div class="d-flex align-items-center"><i class="bi bi-box-seam me-2"></i> Base Value (Excl. Tax)</div>
                    </td>
                    <?php foreach ($compareData as $est): ?>
                        <td class="text-center align-middle fs-5 fw-bold text-slate-800 pricing-text">
                            ₹<?= number_format($est['project_cost'] ?? 0, 0) ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="fw-medium text-slate-500 align-middle">
                        <div class="d-flex align-items-center"><i class="bi bi-building me-2"></i> Taxes (GST <?= floatval($compareData[0]['gst_percentage'] ?? 18) ?>%)</div>
                    </td>
                    <?php foreach ($compareData as $est): ?>
                        <?php 
                            $baseCost = (float)($est['project_cost'] ?? 0);
                            $gstP = (float)($est['gst_percentage'] ?? 18);
                            $gstAmount = $baseCost * ($gstP / 100);
                        ?>
                        <td class="text-center align-middle fw-medium text-slate-500 pricing-text">
                            + ₹<?= number_format($gstAmount, 0) ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr style="background-color: #f8fafc;">
                    <td class="fw-bolder text-slate-900 align-middle py-4">
                        <div class="fs-6 text-uppercase" style="letter-spacing: 1px;">Net Commercial Value</div>
                    </td>
                    <?php foreach ($compareData as $est): ?>
                        <?php 
                            $baseCost = (float)($est['project_cost'] ?? 0);
                            $gstP = (float)($est['gst_percentage'] ?? 18);
                            $totalWithGst = $baseCost * (1 + $gstP / 100);
                        ?>
                        <td class="text-center align-middle py-4">
                            <span class="fw-black fs-3 text-slate-900 pricing-text" style="font-weight: 900;">₹<?= number_format($totalWithGst, 0) ?></span>
                        </td>
                    <?php endforeach; ?>
                </tr>

                <!-- Item Totals -->
                <tr class="section-header">
                    <td colspan="<?= count($compareData) + 1 ?>">
                        <i class="bi bi-layers me-2 text-opacity-75"></i> Blueprint Breakdown
                    </td>
                </tr>
                <tr>
                    <td class="fw-medium text-slate-500 align-middle bg-light">
                        <div class="d-flex align-items-center"><i class="bi bi-calculator me-2"></i> Total Item Count</div>
                    </td>
                    <?php foreach ($compareData as $est): ?>
                        <td class="text-center align-middle bg-light">
                            <div class="fs-4 fw-bold text-slate-800"><?= count($est['items'] ?? []) ?></div>
                            <div class="small fw-medium text-slate-500 text-uppercase" style="letter-spacing:0.5px;">Line Items</div>
                        </td>
                    <?php endforeach; ?>
                </tr>
                
                <!-- We can map all unique room names across all estimates -->
                <?php
                    $allRooms = [];
                    foreach ($compareData as $est) {
                        foreach (($est['items'] ?? []) as $item) {
                            $room = trim($item['room_name'] ?? 'General');
                            if (!in_array($room, $allRooms)) {
                                $allRooms[] = $room;
                            }
                        }
                    }
                    sort($allRooms);
                ?>
                
                <?php foreach ($allRooms as $room): ?>
                    <!-- Room Header & Pricing -->
                    <tr style="background: rgba(241, 245, 249, 0.5);">
                        <td class="fw-bold text-slate-900 align-middle py-4">
                            <div class="fs-5 d-flex align-items-center">
                                <div class="bg-dark text-white rounded me-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 36px; height: 36px;">
                                    <i class="bi bi-door-open fs-6"></i>
                                </div>
                                <?= htmlspecialchars($room) ?>
                            </div>
                        </td>
                        <?php foreach ($compareData as $est): ?>
                            <td class="text-center align-middle py-4">
                                <?php
                                    $roomTotal = 0;
                                    $roomItemCount = 0;
                                    foreach (($est['items'] ?? []) as $item) {
                                        if (trim($item['room_name'] ?? 'General') === $room) {
                                            $roomTotal += (float)($item['offer_price'] ?? 0);
                                            $roomItemCount++;
                                        }
                                    }
                                ?>
                                <?php if ($roomItemCount > 0): ?>
                                    <div class="fw-bolder fs-4 text-slate-900 pricing-text">₹<?= number_format($roomTotal, 0) ?></div>
                                    <div class="small fw-semibold text-slate-500 rounded-pill bg-white border d-inline-block px-2 mt-1 shadow-sm"><?= $roomItemCount ?> items</div>
                                <?php else: ?>
                                    <div class="d-inline-flex align-items-center justify-content-center text-slate-300" style="height:40px; width:40px; border-radius:50%; background:#f8fafc; border:1px dashed #cbd5e1;">
                                        <i class="bi bi-dash fs-4"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    
                    <!-- Line Items List -->
                    <tr>
                        <td class="align-top py-3">
                            <i class="bi bi-arrow-return-right me-2 text-slate-300"></i><span class="small fw-bold text-slate-400 text-uppercase" style="letter-spacing: 1px;">Item Details</span>
                        </td>
                        <?php foreach ($compareData as $est): ?>
                            <td class="align-top p-3" style="background:#ffffff;">
                                <?php
                                $roomItems = array_filter($est['items'] ?? [], fn($i) => trim($i['room_name'] ?? 'General') === $room);
                                if (empty($roomItems)) {
                                    echo '<div class="text-center text-slate-400 py-4"><i class="bi bi-wind fs-3 d-block mb-2 opacity-50"></i><small>No items</small></div>';
                                } else {
                                    echo '<div class="d-flex flex-column">';
                                    foreach ($roomItems as $item) {
                                        ?>
                                        <div class="line-item">
                                            <div class="d-flex justify-content-between align-items-start mb-1">
                                                <div class="fw-bold text-slate-800 lh-sm pe-3" style="font-size: 0.9rem;">
                                                    <?= htmlspecialchars($item['product_name']) ?>
                                                </div>
                                                <div class="fw-bold text-slate-900 pricing-text" style="font-size: 0.95rem; white-space:nowrap;">
                                                    ₹<?= number_format((float)($item['offer_price'] ?? 0), 0) ?>
                                                </div>
                                            </div>
                                            
                                            <?php if (!empty($item['finish'])): ?>
                                            <div class="text-slate-500 mb-2" style="font-size: 0.75rem; line-height: 1.4;" title="<?= htmlspecialchars($item['finish']) ?>">
                                                Finish: <span class="fw-semibold text-slate-700"><?= htmlspecialchars($item['finish']) ?></span>
                                            </div>
                                            <?php endif; ?>
                                            
                                            <div class="d-flex justify-content-between align-items-center mt-2">
                                                <span class="badge badge-soft-secondary fw-semibold border border-light" style="font-size: 0.65rem;">
                                                    <?= htmlspecialchars(strtoupper($item['category'] ?? 'ROOM')) ?>
                                                </span>
                                                <div class="small fw-medium text-slate-500" style="font-size: 0.75rem;">
                                                    Qty/Area: <span class="text-slate-800 fw-bold"><?= htmlspecialchars($item['area'] ?? 1) ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <?php
                                    }
                                    echo '</div>';
                                }
                                ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
