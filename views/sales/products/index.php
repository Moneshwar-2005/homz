<style>
    /* ─── Product Page Premium Styles ─────────────────────── */
    .product-page-header {
        background: linear-gradient(135deg, #1e293b 0%, #334155 50%, #475569 100%);
        border-radius: 16px;
        padding: 28px 32px;
        color: #fff;
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
    }

    .product-page-header::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -20%;
        width: 400px;
        height: 400px;
        background: radial-gradient(circle, rgba(99, 102, 241, 0.15) 0%, transparent 70%);
        border-radius: 50%;
    }

    .product-page-header h1 {
        font-size: 1.75rem;
        font-weight: 700;
        margin-bottom: 4px;
        position: relative;
        z-index: 1;
    }

    .product-page-header .subtitle {
        opacity: 0.7;
        font-size: 0.9rem;
        position: relative;
        z-index: 1;
    }

    /* Stats Cards */
    .stat-card {
        background: #fff;
        border-radius: 14px;
        padding: 20px 22px;
        border: 1px solid #e2e8f0;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }

    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
    }

    .stat-card .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
    }

    .stat-card .stat-value {
        font-size: 1.8rem;
        font-weight: 800;
        line-height: 1;
        color: #1e293b;
    }

    .stat-card .stat-label {
        font-size: 0.78rem;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 600;
    }

    .stat-icon.blue {
        background: linear-gradient(135deg, #dbeafe, #bfdbfe);
        color: #2563eb;
    }

    .stat-icon.green {
        background: linear-gradient(135deg, #dcfce7, #bbf7d0);
        color: #16a34a;
    }

    .stat-icon.amber {
        background: linear-gradient(135deg, #fef3c7, #fde68a);
        color: #d97706;
    }

    .stat-icon.rose {
        background: linear-gradient(135deg, #fce7f3, #fbcfe8);
        color: #e11d48;
    }

    /* City Tabs */
    .city-tabs {
        display: flex;
        gap: 8px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }

    .city-tab {
        padding: 10px 24px;
        border-radius: 10px;
        background: #f1f5f9;
        color: #475569;
        font-weight: 600;
        font-size: 0.9rem;
        cursor: pointer;
        border: 2px solid transparent;
        transition: all 0.25s ease;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .city-tab:hover {
        background: #e2e8f0;
        transform: translateY(-1px);
    }

    .city-tab.active {
        background: linear-gradient(135deg, #4f46e5, #6366f1);
        color: #fff;
        border-color: transparent;
        box-shadow: 0 4px 15px rgba(79, 70, 229, 0.3);
    }

    .city-tab .badge {
        font-size: 0.7rem;
        padding: 3px 8px;
        border-radius: 20px;
        font-weight: 700;
    }

    .city-tab.active .badge {
        background: rgba(255, 255, 255, 0.25);
        color: #fff;
    }

    /* Group Cards */
    .group-cards-container {
        display: flex;
        gap: 12px;
        overflow-x: auto;
        padding: 4px 0 12px;
        margin-bottom: 8px;
    }

    .group-card {
        min-width: 200px;
        padding: 14px 18px;
        border-radius: 12px;
        background: #fff;
        border: 2px solid #e2e8f0;
        cursor: pointer;
        transition: all 0.25s ease;
        flex-shrink: 0;
    }

    .group-card:hover {
        border-color: #a5b4fc;
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.1);
    }

    .group-card.active {
        border-color: #6366f1;
        background: linear-gradient(135deg, #eef2ff, #e0e7ff);
    }

    .group-card .group-name {
        font-weight: 700;
        font-size: 0.95rem;
        color: #1e293b;
    }

    .group-card .group-dates {
        font-size: 0.78rem;
        color: #64748b;
        margin-top: 4px;
    }

    .group-card .group-count {
        font-size: 1.3rem;
        font-weight: 800;
        color: #4f46e5;
        margin-top: 6px;
    }

    /* Filter Bar */
    .filter-bar {
        background: #fff;
        border-radius: 14px;
        padding: 16px 20px;
        border: 1px solid #e2e8f0;
        margin-bottom: 20px;
        display: flex;
        gap: 12px;
        align-items: center;
        flex-wrap: wrap;
    }

    .filter-bar .form-control,
    .filter-bar .form-select {
        border-radius: 10px;
        border: 1.5px solid #e2e8f0;
        font-size: 0.88rem;
        padding: 8px 14px;
        transition: all 0.2s;
    }

    .filter-bar .form-control:focus,
    .filter-bar .form-select:focus {
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
    }

    /* Product Table */
    .product-table-card {
        background: #fff;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        overflow: hidden;
    }

    .product-table-card .card-header-custom {
        padding: 18px 22px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .product-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }

    .product-table thead th {
        background: #f8fafc;
        padding: 12px 16px;
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #64748b;
        border-bottom: 2px solid #e2e8f0;
        white-space: nowrap;
    }

    .product-table tbody td {
        padding: 12px 16px;
        font-size: 0.88rem;
        color: #334155;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .product-table tbody tr {
        transition: background 0.15s;
    }

    .product-table tbody tr:hover {
        background: #f8fafc;
    }

    /* Status Badges */
    .status-badge {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .status-badge.active {
        background: #dcfce7;
        color: #15803d;
    }

    .status-badge.inactive {
        background: #fef3c7;
        color: #a16207;
    }

    .status-badge.pending {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .status-badge.rejected {
        background: #fce7f3;
        color: #be185d;
    }

    .status-badge::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        display: inline-block;
    }

    .status-badge.active::before {
        background: #22c55e;
    }

    .status-badge.inactive::before {
        background: #f59e0b;
    }

    .status-badge.pending::before {
        background: #3b82f6;
    }

    .status-badge.rejected::before {
        background: #ec4899;
    }

    /* Category Badges */
    .category-badge {
        padding: 3px 10px;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 600;
    }

    .category-badge.room {
        background: #ede9fe;
        color: #6d28d9;
    }

    .category-badge.service {
        background: #e0f2fe;
        color: #0369a1;
    }

    .category-badge.hardware {
        background: #fef3c7;
        color: #92400e;
    }

    /* Action Buttons */
    .btn-action {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e2e8f0;
        background: #fff;
        color: #64748b;
        transition: all 0.2s;
        cursor: pointer;
        font-size: 0.85rem;
    }

    .btn-action:hover {
        background: #f8fafc;
        color: #1e293b;
    }

    .btn-action.edit:hover {
        color: #2563eb;
        border-color: #93c5fd;
        background: #eff6ff;
    }

    .btn-action.delete:hover {
        color: #dc2626;
        border-color: #fca5a5;
        background: #fef2f2;
    }

    .btn-action.approve:hover {
        color: #16a34a;
        border-color: #86efac;
        background: #f0fdf4;
    }

    .btn-action.reject:hover {
        color: #dc2626;
        border-color: #fca5a5;
        background: #fef2f2;
    }

    /* Premium Button */
    .btn-premium {
        background: linear-gradient(135deg, #4f46e5, #6366f1);
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 10px 22px;
        font-weight: 600;
        font-size: 0.88rem;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-premium:hover {
        background: linear-gradient(135deg, #4338ca, #4f46e5);
        transform: translateY(-1px);
        box-shadow: 0 4px 15px rgba(79, 70, 229, 0.3);
        color: #fff;
    }

    .btn-outline-premium {
        background: transparent;
        color: #6366f1;
        border: 1.5px solid #c7d2fe;
        border-radius: 10px;
        padding: 9px 20px;
        font-weight: 600;
        font-size: 0.88rem;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-outline-premium:hover {
        background: #eef2ff;
        border-color: #6366f1;
        color: #4f46e5;
    }

    /* Approval Offcanvas */
    .request-card {
        background: #fff;
        border-radius: 12px;
        padding: 14px 16px;
        border: 1px solid #e5e7eb;
        margin-bottom: 10px;
        transition: all 0.2s;
    }

    .request-card:hover {
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.07);
    }

    .request-card .product-name {
        font-weight: 700;
        color: #1e293b;
        font-size: 0.93rem;
    }

    .request-card .request-meta {
        font-size: 0.78rem;
        color: #64748b;
        margin-top: 4px;
        line-height: 1.5;
    }

    .request-card .request-actions {
        display: flex;
        gap: 8px;
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid #f1f5f9;
    }

    .history-card {
        background: #fff;
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 12px;
        border: 1px solid #eef2f6;
    }

    .history-card .status-indicator {
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 2px 8px;
        border-radius: 4px;
        margin-bottom: 8px;
        display: inline-block;
    }

    .history-card .status-approved {
        background: #dcfce7;
        color: #15803d;
    }

    .history-card .status-rejected {
        background: #fee2e2;
        color: #b91c1c;
    }

    .admin-remark {
        margin-top: 10px;
        padding: 10px 14px;
        background: #f8fafc;
        border-radius: 8px;
        font-size: 0.82rem;
        color: #475569;
        border-left: 3px solid #cbd5e1;
    }

    #approvalTabs .nav-link {
        border: none;
        color: #64748b;
        transition: all 0.2s;
    }

    #approvalTabs .nav-link.active {
        color: #4f46e5;
        border-bottom: 3px solid #4f46e5;
        background: transparent;
    }

    .approvals-offcanvas .offcanvas-header {
        background: linear-gradient(135deg, #1e293b, #334155);
        color: #fff;
        padding: 20px 22px;
    }

    .approvals-offcanvas .offcanvas-header .btn-close {
        filter: invert(1);
    }

    .approvals-offcanvas .offcanvas-body {
        padding: 20px;
        background: #f8fafc;
    }

    .approvals-offcanvas .offcanvas-title {
        font-weight: 700;
        font-size: 1rem;
    }

    /* Approval bell pulse */
    .bell-btn-wrap {
        position: relative;
    }

    .bell-pulse {
        position: absolute;
        top: -4px;
        right: -4px;
        width: 18px;
        height: 18px;
        background: #ef4444;
        border-radius: 50%;
        font-size: 0.65rem;
        color: #fff;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        animation: pulseRing 1.5s infinite;
    }

    @keyframes pulseRing {
        0% {
            box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.5);
        }

        70% {
            box-shadow: 0 0 0 8px rgba(239, 68, 68, 0);
        }

        100% {
            box-shadow: 0 0 0 0 rgba(239, 68, 68, 0);
        }
    }

    /* Duplicate modal */
    .dup-modal .modal-content {
        border-radius: 16px;
        border: none;
    }

    .dup-modal .modal-header {
        border-bottom: 1px solid #f1f5f9;
        padding: 18px 22px;
    }

    /* Group Management Modal Styles */
    .group-form-row {
        display: flex;
        gap: 12px;
        align-items: end;
        padding: 14px;
        background: #f8fafc;
        border-radius: 10px;
        margin-bottom: 8px;
    }

    /* Responsive tweaks */
    @media (max-width: 768px) {
        .product-page-header {
            padding: 20px;
        }

        .stat-card {
            padding: 14px;
        }

        .filter-bar {
            flex-direction: column;
        }

        .city-tabs {
            overflow-x: auto;
            flex-wrap: nowrap;
        }

        .group-cards-container {
            padding-bottom: 8px;
        }
    }

    /* Checkbox select all */
    .select-all-wrap {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Tab content animation */
    .tab-content-animated {
        animation: fadeSlideIn 0.3s ease;
    }

    @keyframes fadeSlideIn {
        from {
            opacity: 0;
            transform: translateY(8px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Section separator */
    .section-label {
        font-weight: 700;
        color: #1e293b;
        font-size: 1.05rem;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .section-label i {
        color: #6366f1;
    }

    /* Manage groups button */
    .btn-sm-pill {
        padding: 5px 14px;
        border-radius: 20px;
        font-size: 0.78rem;
        font-weight: 600;
    }

    .product-table .form-check-input {
        width: 16px;
        height: 16px;
        cursor: pointer;
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #94a3b8;
    }

    .empty-state i {
        font-size: 3rem;
        margin-bottom: 12px;
        display: block;
    }

    /* Activity log */
    .log-item {
        padding: 14px;
        border-bottom: 1px solid #f1f5f9;
        transition: background 0.2s;
    }

    .log-item:hover {
        background: #f8fafc;
    }

    .log-item .log-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
        flex-shrink: 0;
    }

    .log-item .log-title {
        font-weight: 600;
        font-size: 0.88rem;
        color: #1e293b;
    }

    .log-item .log-meta {
        font-size: 0.75rem;
        color: #64748b;
        margin-top: 2px;
    }

    .log-item .log-desc {
        font-size: 0.82rem;
        color: #475569;
        margin-top: 6px;
    }

    .log-diff {
        margin-top: 8px;
        background: #f8fafc;
        border-radius: 6px;
        padding: 8px 12px;
        font-size: 0.78rem;
        border: 1px solid #eef2f6;
    }

    .log-diff-item {
        display: flex;
        gap: 6px;
        align-items: center;
        margin-bottom: 2px;
    }

    .log-diff-label {
        font-weight: 700;
        color: #64748b;
        min-width: 60px;
    }

    .log-diff-old {
        color: #ef4444;
        text-decoration: line-through;
        opacity: 0.7;
    }

    .log-diff-new {
        color: #16a34a;
        font-weight: 600;
    }

    .log-type-created {
        background: #dcfce7;
        color: #16a34a;
    }

    .log-type-updated {
        background: #dbeafe;
        color: #2563eb;
    }

    .log-type-deleted {
        background: #fee2e2;
        color: #ef4444;
    }

    .log-type-approved {
        background: #f0fdf4;
        color: #15803d;
    }

    .log-type-bulk {
        background: #f1f5f9;
        color: #475569;
    }
</style>

<?php
$buttons = [];

if (!empty($canApprove)) {
    $buttons[] = [
        'label' => 'Approvals' . ($pendingCount > 0 ? " ($pendingCount)" : ""),
        'icon' => 'bi bi-bell',
        'onclick' => 'loadPendingRequests()',
        'class' => 'btn-action',
        'dataset' => ['bs-toggle' => 'offcanvas', 'bs-target' => '#approvalsOffcanvas']
    ];
}

if (!empty($canManageGroups)) {
    $buttons[] = [
        'label' => 'Groups',
        'icon' => 'bi bi-calendar-range',
        'onclick' => '',
        'class' => 'btn-action',
        'dataset' => ['bs-toggle' => 'modal', 'bs-target' => '#manageGroupsModal']
    ];
}

$buttons[] = [
    'label' => 'Activities',
    'icon' => 'bi bi-clock-history',
    'onclick' => 'loadActivityLog()',
    'class' => 'btn-action',
    'dataset' => ['bs-toggle' => 'offcanvas', 'bs-target' => '#activityLogOffcanvas']
];

if (!empty($canAdd)) {
    $buttons[] = [
        'label' => 'Bulk Add',
        'icon' => 'bi bi-stack',
        'onclick' => '',
        'class' => 'btn-action',
        'dataset' => ['bs-toggle' => 'modal', 'bs-target' => '#bulkAddModal']
    ];
    $buttons[] = [
        'label' => 'Add Product',
        'icon' => 'bi bi-plus-lg',
        'link' => BASE_PATH . '/sales/products/create',
        'class' => 'btn-action btn-primary-action'
    ];
}

$breadcrumb = [
    'title' => 'Product Management',
    'items' => [['label' => 'Product Catalog']],
    'buttons' => $buttons
];

include __DIR__ . '/../../components/breadcrumb.php';
?>

<!-- City Tabs -->
<div class="section-label">
    <i class="bi bi-geo-alt-fill"></i> Select City
</div>
<div class="city-tabs" id="cityTabs">
    <?php foreach ($cities as $city): ?>
        <?php
        $cityCount = 0;
        foreach ($cityStats as $cs) {
            if ($cs['city_id'] == $city['id'])
                $cityCount = $cs['product_count'];
        }
        ?>
        <div class="city-tab <?= ($selectedCityId == $city['id']) ? 'active' : '' ?>" data-city-id="<?= $city['id'] ?>"
            onclick="selectCity(<?= $city['id'] ?>)">
            <i class="bi bi-building"></i>
            <?= htmlspecialchars($city['name']) ?>
            <span class="badge bg-light text-dark"><?= number_format($cityCount) ?></span>
        </div>
    <?php endforeach; ?>
</div>

<!-- Group Cards -->
<div class="section-label">
    <i class="bi bi-calendar3"></i> Pricing Groups
    <span class="text-muted" style="font-weight:400; font-size:0.82rem"> — select a group to filter products</span>
</div>
<div class="group-cards-container" id="groupCardsContainer">
    <?php if (empty($cityGroups)): ?>
        <div class="text-muted p-4 text-center w-100" style="font-size:0.85rem">
            <i class="bi bi-info-circle me-1"></i> No groups created for this city yet.
        </div>
    <?php endif; ?>
    <?php foreach ($cityGroups as $g): ?>
        <div class="group-card <?= ($selectedGroupNo == $g['group_no']) ? 'active' : '' ?>"
            data-group="<?= $g['group_no'] ?>" onclick="selectGroup(<?= $g['group_no'] ?>)">
            <div class="group-name"><?= htmlspecialchars($g['group_name']) ?> (G<?= $g['group_no'] ?>)</div>
            <div class="group-dates">
                <?= $g['from_date'] ? date('d M Y', strtotime($g['from_date'])) : '—' ?>
                →
                <?= $g['to_date'] ? date('d M Y', strtotime($g['to_date'])) : 'Ongoing' ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Filter Bar -->
<div class="filter-bar">
    <div class="flex-grow-1">
        <div class="input-group">
            <span class="input-group-text bg-white border-end-0"
                style="border-radius:10px 0 0 10px; border-width:1.5px">
                <i class="bi bi-search text-muted"></i>
            </span>
            <input type="text" class="form-control border-start-0" id="searchInput" placeholder="Search products..."
                value="<?= htmlspecialchars($filters['search'] ?? '') ?>"
                style="border-radius:0 10px 10px 0; border-width:1.5px">
        </div>
    </div>
    <select class="form-select" id="categoryFilter" style="max-width:160px">
        <option value="">All Categories</option>
        <option value="room" <?= ($filters['category'] ?? '') === 'room' ? 'selected' : '' ?>>Room</option>
        <option value="service" <?= ($filters['category'] ?? '') === 'service' ? 'selected' : '' ?>>Service</option>
        <option value="hardware" <?= ($filters['category'] ?? '') === 'hardware' ? 'selected' : '' ?>>Hardware</option>
    </select>
    <select class="form-select" id="statusFilter" style="max-width:160px">
        <option value="">All Status</option>
        <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="inactive" <?= ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
    </select>
    <?php if (!empty($canApprove)): ?>
        <div class="d-flex gap-2 ms-auto">
            <button class="btn btn-sm btn-outline-success" id="bulkActivateBtn" style="display:none"
                onclick="bulkAction('active')">
                <i class="bi bi-check-circle"></i> Activate
            </button>
            <button class="btn btn-sm btn-outline-warning" id="bulkDeactivateBtn" style="display:none"
                onclick="bulkAction('inactive')">
                <i class="bi bi-pause-circle"></i> Deactivate
            </button>
        </div>
    <?php endif; ?>
</div>

<!-- Product Table -->
<div class="product-table-card">
    <div class="card-header-custom">
        <div class="d-flex align-items-center gap-3">
            <span class="fw-bold" style="font-size: 0.95rem">Products</span>
            <span class="badge bg-light text-dark border" id="productCountBadge"><?= number_format($totalCount) ?>
                total</span>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-outline-secondary" onclick="exportTable()" title="Export">
                <i class="bi bi-download"></i>
            </button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="product-table" id="productTable">
            <thead>
                <tr>
                    <?php if (!empty($canApprove)): ?>
                        <th style="width:40px">
                            <input type="checkbox" class="form-check-input" id="selectAll" onchange="toggleSelectAll(this)">
                        </th>
                    <?php endif; ?>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Finish</th>
                    <th>Rate (₹)</th>
                    <th>Discount</th>
                    <th>Net Rate (₹)</th>
                    <th>Status</th>
                    <th style="width:100px">Actions</th>
                </tr>
            </thead>
            <tbody id="productTableBody">
                <?php if (!empty($products)): ?>
                    <?php foreach ($products as $p): ?>
                        <tr data-id="<?= $p['id'] ?>">
                            <?php if (!empty($canApprove)): ?>
                                <td><input type="checkbox" class="form-check-input product-check" value="<?= $p['id'] ?>"
                                        onchange="updateBulkButtons()"></td>
                            <?php endif; ?>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($p['name'] ?? '') ?></div>
                                <?php if (!empty($p['description'])): ?>
                                    <div class="text-muted"
                                        style="font-size:0.75rem; max-width:300px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                        <?= htmlspecialchars($p['description']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><span
                                    class="category-badge <?= $p['category'] ?? '' ?>"><?= ucfirst($p['category'] ?? '') ?></span>
                            </td>
                            <td><?= htmlspecialchars($p['finish'] ?? '—') ?></td>
                            <td class="fw-semibold"><?= number_format($p['rate'] ?? 0, 2) ?></td>
                            <td><?= $p['discount'] ?? 0 ?>%</td>
                            <td class="fw-bold" style="color:#4f46e5"><?= number_format($p['discounted_rate'] ?? 0, 2) ?></td>
                            <td><span
                                    class="status-badge <?= $p['status'] ?? 'inactive' ?>"><?= ucfirst($p['status'] ?? 'inactive') ?></span>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <?php if (!empty($canEdit)): ?>
                                        <a href="<?= BASE_PATH ?>/sales/products/edit?id=<?= $p['id'] ?>" class="btn-action edit"
                                            title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($canDelete)): ?>
                                        <button class="btn-action delete" title="Delete" onclick="deleteProduct(<?= $p['id'] ?>)">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="10">
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <div class="fw-semibold">No products found</div>
                                <div>Try adjusting your filters or add a new product</div>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div id="paginationContainer">
        <?php if ($totalPages > 1): ?>
            <div class="card-footer bg-white border-top-0 py-3">
                <nav>
                    <ul class="pagination pagination-sm justify-content-center mb-0 gap-1">
                        <li class="page-item <?= ($currentPage <= 1) ? 'disabled' : '' ?>">
                            <a class="page-link rounded-pill px-3" href="javascript:void(0)"
                                onclick="goToPage(<?= $currentPage - 1 ?>)">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>

                        <?php
                        $startPage = max(1, $currentPage - 2);
                        $endPage = min($totalPages, $currentPage + 2);

                        if ($startPage > 1): ?>
                            <li class="page-item"><a class="page-link rounded-pill" href="javascript:void(0)"
                                    onclick="goToPage(1)">1</a></li>
                            <?php if ($startPage > 2): ?>
                                <li class="page-item disabled"><span class="page-link border-0">...</span></li><?php endif; ?>
                        <?php endif;

                        for ($i = $startPage; $i <= $endPage; $i++): ?>
                            <li class="page-item <?= ($i == $currentPage) ? 'active' : '' ?>">
                                <a class="page-link rounded-pill" href="javascript:void(0)"
                                    onclick="goToPage(<?= $i ?>)"><?= $i ?></a>
                            </li>
                        <?php endfor;

                        if ($endPage < $totalPages): ?>
                            <?php if ($endPage < $totalPages - 1): ?>
                                <li class="page-item disabled"><span class="page-link border-0">...</span></li><?php endif; ?>
                            <li class="page-item"><a class="page-link rounded-pill" href="javascript:void(0)"
                                    onclick="goToPage(<?= $totalPages ?>)"><?= $totalPages ?></a></li>
                        <?php endif; ?>

                        <li class="page-item <?= ($currentPage >= $totalPages) ? 'disabled' : '' ?>">
                            <a class="page-link rounded-pill px-3" href="javascript:void(0)"
                                onclick="goToPage(<?= $currentPage + 1 ?>)">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Manage Groups Modal -->
<div class="modal fade" id="manageGroupsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border-radius:16px; border:none;">
            <div class="modal-header" style="border-bottom:1px solid #f1f5f9; padding:20px 24px;">
                <h5 class="modal-title fw-bold"><i class="bi bi-calendar-range me-2 text-primary"></i>Manage Pricing
                    Groups</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding:24px;">
                <!-- Add New Group Form -->
                <div class="section-label mb-3" style="font-size:0.95rem;">
                    <i class="bi bi-plus-circle"></i> Create New Group
                </div>
                <div class="group-form-row">
                    <div>
                        <label class="form-label fw-semibold" style="font-size:0.82rem">City</label>
                        <select class="form-select form-select-sm" id="newGroupCity" style="min-width:140px">
                            <?php foreach ($cities as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label fw-semibold" style="font-size:0.82rem">Group Name</label>
                        <input type="text" class="form-control form-control-sm" id="newGroupName"
                            placeholder="e.g., January 2026">
                    </div>
                    <div>
                        <label class="form-label fw-semibold" style="font-size:0.82rem">From Date</label>
                        <input type="date" class="form-control form-control-sm" id="newGroupFrom">
                    </div>
                    <div>
                        <label class="form-label fw-semibold" style="font-size:0.82rem">To Date</label>
                        <input type="date" class="form-control form-control-sm" id="newGroupTo">
                    </div>
                    <div>
                        <button class="btn btn-sm btn-premium" onclick="saveNewGroup()">
                            <i class="bi bi-plus"></i> Add
                        </button>
                    </div>
                </div>

                <!-- Existing Groups -->
                <div class="section-label mt-4 mb-3" style="font-size:0.95rem;">
                    <i class="bi bi-list-task"></i> Existing Groups
                </div>
                <div class="table-responsive">
                    <table class="product-table" style="margin-bottom:0">
                        <thead>
                            <tr>
                                <th>Group #</th>
                                <th>Name</th>
                                <th>City</th>
                                <th>From</th>
                                <th>To</th>
                                <th style="width:100px">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="groupsTableBody">
                            <?php foreach ($groupTypes as $g): ?>
                                <tr>
                                    <td><span class="badge bg-light text-dark border">G<?= $g['group_no'] ?></span></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($g['group_name']) ?></td>
                                    <td><?= htmlspecialchars($g['city_name'] ?? '') ?></td>
                                    <td><?= $g['from_date'] ? date('d M Y', strtotime($g['from_date'])) : '—' ?></td>
                                    <td><?= $g['to_date'] ? date('d M Y', strtotime($g['to_date'])) : '<span class="text-success fw-semibold">Ongoing</span>' ?>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <button class="btn-action" style="color:#6366f1"
                                                title="Duplicate this group within <?= htmlspecialchars($g['city_name'] ?? '') ?>"
                                                onclick="openDuplicateModal(<?= $g['group_no'] ?>, '<?= htmlspecialchars(addslashes($g['group_name'])) ?>', '<?= htmlspecialchars($g['city_name'] ?? '') ?>')">
                                                <i class="bi bi-copy"></i>
                                            </button>
                                            <button class="btn-action delete" onclick="deleteGroup(<?= $g['group_no'] ?>)"
                                                title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════
     APPROVALS OFFCANVAS
════════════════════════════════════════════════════════ -->
<?php if (!empty($canApprove)): ?>
    <div class="offcanvas offcanvas-end approvals-offcanvas" tabindex="-1" id="approvalsOffcanvas" style="width:440px">
        <div class="offcanvas-header">
            <div>
                <h5 class="offcanvas-title mb-0">
                    <i class="bi bi-shield-check me-2"></i>Pending Approvals
                </h5>
                <div style="font-size:0.8rem; opacity:0.7; margin-top:3px">Review and approve product submissions</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body p-0">
            <ul class="nav nav-tabs nav-fill border-bottom" id="approvalTabs" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active py-3 fw-bold" id="pending-tab" data-bs-toggle="tab"
                        data-bs-target="#pendingArea" type="button" onclick="loadPendingRequests()">Pending</button>
                </li>
                <li class="nav-item">
                    <button class="nav-link py-3 fw-bold" id="history-tab" data-bs-toggle="tab"
                        data-bs-target="#historyArea" type="button" onclick="loadRequestHistory()">History</button>
                </li>
            </ul>
            <div class="tab-content">
                <div class="tab-pane fade show active p-3" id="pendingArea">
                    <div id="pendingRequestsList">
                        <div class="text-center p-5 text-muted">
                            <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                            <span style="font-size:0.9rem">Loading requests...</span>
                        </div>
                    </div>
                </div>
                <div class="tab-pane fade p-3" id="historyArea">
                    <div id="historyList">
                        <div class="text-center p-5 text-muted">
                            <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                            <span style="font-size:0.9rem">Loading history...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════════════
     DUPLICATE GROUP MODAL
════════════════════════════════════════════════════════ -->
<?php if (!empty($canManageGroups)): ?>
    <div class="modal fade dup-modal" id="duplicateGroupModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered" style="max-width:480px">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title fw-bold mb-0"><i class="bi bi-copy me-2 text-primary"></i>Duplicate Group
                        </h5>
                        <div class="text-muted" style="font-size:0.82rem; margin-top:2px">Copies <strong
                                id="dupSourceLabel"></strong> in same city</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" style="padding:22px">
                    <input type="hidden" id="dupSourceGroupNo">

                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:0.85rem">New Group Name <span
                                class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="dupGroupName" placeholder="e.g., March 2026">
                    </div>

                    <!-- Auto-date summary -->
                    <div class="p-3 rounded" style="background:#fafafa; border:1px solid #e2e8f0;">
                        <div class="fw-semibold" style="font-size:0.84rem; margin-bottom:8px; color:#374151">
                            <i class="bi bi-calendar-event me-1 text-primary"></i> Date Changes (Automatic)
                        </div>
                        <div class="d-flex gap-3">
                            <div class="flex-1"
                                style="flex:1; background:#fff3cd; border-radius:8px; padding:10px 14px; border:1px solid #fde68a">
                                <div
                                    style="font-size:0.72rem; font-weight:700; color:#92400e; letter-spacing:0.4px; text-transform:uppercase">
                                    Source Group Ends</div>
                                <div style="font-size:0.95rem; font-weight:700; color:#1e293b; margin-top:2px">
                                    <?= date('d M Y') ?>
                                </div>
                                <div style="font-size:0.72rem; color:#64748b">Today</div>
                            </div>
                            <div style="display:flex;align-items:center;color:#94a3b8;font-size:1.1rem">
                                <i class="bi bi-arrow-right"></i>
                            </div>
                            <div class="flex-1"
                                style="flex:1; background:#dcfce7; border-radius:8px; padding:10px 14px; border:1px solid #86efac">
                                <div
                                    style="font-size:0.72rem; font-weight:700; color:#15803d; letter-spacing:0.4px; text-transform:uppercase">
                                    New Group Starts</div>
                                <div style="font-size:0.95rem; font-weight:700; color:#1e293b; margin-top:2px">
                                    <?= date('d M Y', strtotime('+1 day')) ?>
                                </div>
                                <div style="font-size:0.72rem; color:#64748b">Tomorrow &rarr; Ongoing</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid #f1f5f9; padding:16px 22px">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn-premium" onclick="submitDuplicate()" id="dupSubmitBtn">
                        <i class="bi bi-copy me-1"></i>Duplicate Group
                    </button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Bulk Add Modal -->
<?php if (!empty($canAdd)): ?>
    <div class="modal fade" id="bulkAddModal" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content" style="border-radius:16px;">
                <div class="modal-header" style="background:#f8fafc; border-bottom:1px solid #e2e8f0; padding:20px 24px;">
                    <div>
                        <h5 class="modal-title fw-bold"><i class="bi bi-stack me-2 text-primary"></i>Bulk Add Products</h5>
                        <div class="text-muted" style="font-size:0.8rem">Add multiple products to a single group at once
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">City</label>
                            <select class="form-select form-select-sm" id="bulkCityId">
                                <?php foreach ($cities as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= $c['id'] == $selectedCityId ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Group</label>
                            <select class="form-select form-select-sm" id="bulkGroupNo">
                                <?php foreach ($groupTypes as $g): ?>
                                    <option value="<?= $g['group_no'] ?>" data-city="<?= $g['city_id'] ?>"
                                        <?= $g['group_no'] == $selectedGroupNo ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($g['group_name']) ?>
                                        (<?= htmlspecialchars($g['city_name'] ?? '') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive border rounded">
                        <table class="table table-sm table-hover mb-0" id="bulkAddTable">
                            <thead class="bg-light">
                                <tr>
                                    <th style="width:40px" class="text-center">#</th>
                                    <th style="min-width:200px">Product Name <span class="text-danger">*</span></th>
                                    <th style="width:150px">Category</th>
                                    <th style="width:150px">Finish</th>
                                    <th style="width:120px">Rate (₹) <span class="text-danger">*</span></th>
                                    <th style="width:100px">Discount (%)</th>
                                    <th style="width:50px"></th>
                                </tr>
                            </thead>
                            <tbody id="bulkAddTbody">
                                <!-- Rows will be added here -->
                            </tbody>
                        </table>
                    </div>
                    <button class="btn btn-outline-primary btn-sm mt-3" onclick="addBulkRow()">
                        <i class="bi bi-plus-circle me-1"></i>Add Row
                    </button>
                </div>
                <div class="modal-body bg-light py-2 px-4 border-top">
                    <div class="text-muted small"><i class="bi bi-info-circle me-1"></i> Tip: You can copy-paste from an
                        Excel sheet if needed (Future update). For now, use the Add Row button.</div>
                </div>
                <div class="modal-footer" style="padding:16px 24px;">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn-premium" onclick="submitBulkAdd()" id="bulkSubmitBtn">
                        <i class="bi bi-cloud-arrow-up me-1"></i>Save All Products
                    </button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Activity Log Offcanvas -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="activityLogOffcanvas"
    style="width: 400px; border-left: none; box-shadow: -10px 0 30px rgba(0,0,0,0.05);">
    <div class="offcanvas-header" style="border-bottom: 1px solid #f1f5f9; padding: 20px 24px;">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0 text-dark"><i
                    class="bi bi-clock-history me-2 text-primary"></i>Activity Log</h5>
            <div style="font-size:0.8rem; opacity:0.7; margin-top:3px">Recent changes to products and groups</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-0">
        <div id="activityLogList">
            <div class="text-center p-5 text-muted">
                <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                <span>Loading activity log...</span>
            </div>
        </div>
    </div>
</div>

<script>
    const BASE = '<?= BASE_PATH ?>';
    let currentCityId = <?= $selectedCityId ?? 'null' ?>;
    let currentGroupNo = <?= $selectedGroupNo ?? 'null' ?>;
    let searchTimer = null;

    // ─── City Selection ──────────────────────────────────────
    function selectCity(cityId) {
        currentCityId = cityId;
        currentGroupNo = null;
        const url = new URL(window.location);
        url.searchParams.set('city_id', cityId);
        url.searchParams.delete('group_no');
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }

    // ─── Group Selection ─────────────────────────────────────
    function selectGroup(groupNo) {
        currentGroupNo = groupNo;

        // Update UI active state
        document.querySelectorAll('.group-card').forEach(card => {
            card.classList.toggle('active', card.dataset.group == (groupNo || 'all'));
        });

        // Trigger AJAX fetch
        fetchProducts(1);
    }

    // ─── Search & Filters ────────────────────────────────────
    document.getElementById('searchInput').addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            fetchProducts(1);
        }, 500);
    });

    document.getElementById('categoryFilter').addEventListener('change', () => fetchProducts(1));
    document.getElementById('statusFilter').addEventListener('change', () => fetchProducts(1));

    function applyFilters() {
        fetchProducts(1);
    }

    function goToPage(page) {
        fetchProducts(page);
    }

    function fetchProducts(page = 1) {
        const search = document.getElementById('searchInput').value;
        const category = document.getElementById('categoryFilter').value;
        const status = document.getElementById('statusFilter').value;
        const container = document.getElementById('productTableBody');
        const pagination = document.getElementById('paginationContainer');
        const badge = document.getElementById('productCountBadge');

        // Show loading state
        container.style.opacity = '0.5';

        const params = new URLSearchParams({
            city_id: currentCityId,
            group_no: currentGroupNo || '',
            search: search,
            category: category,
            status: status,
            page: page
        });

        // Update URL silently without reload
        const newUrl = new URL(window.location);
        params.forEach((v, k) => {
            if (v) newUrl.searchParams.set(k, v);
            else newUrl.searchParams.delete(k);
        });
        window.history.replaceState({}, '', newUrl);

        fetch(BASE + '/api/products/list?' + params.toString())
            .then(res => res.json())
            .then(data => {
                container.style.opacity = '1';
                badge.textContent = `${data.totalCount.toLocaleString()} total`;

                if (data.products.length === 0) {
                    container.innerHTML = `<tr><td colspan="10"><div class="empty-state"><i class="bi bi-inbox"></i><div class="fw-semibold">No products found</div><div>Try adjusting your filters</div></div></td></tr>`;
                    pagination.innerHTML = '';
                    return;
                }

                let html = '';
                data.products.forEach(p => {
                    const canEdit = <?= $canEdit ? 'true' : 'false' ?>;
                    const canDelete = <?= $canDelete ? 'true' : 'false' ?>;
                    const canApprove = <?= $canApprove ? 'true' : 'false' ?>;

                    html += `<tr data-id="${p.id}">`;
                    if (canApprove) {
                        html += `<td><input type="checkbox" class="form-check-input product-check" value="${p.id}" onchange="updateBulkButtons()"></td>`;
                    }
                    html += `
                        <td>
                            <div class="fw-semibold">${p.name || ''}</div>
                            ${p.description ? `<div class="text-muted" style="font-size:0.75rem; max-width:300px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">${p.description}</div>` : ''}
                        </td>
                        <td><span class="category-badge ${p.category || ''}">${(p.category || '').charAt(0).toUpperCase() + (p.category || '').slice(1)}</span></td>
                        <td>${p.finish || '—'}</td>
                        <td class="fw-semibold">${parseFloat(p.rate || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</td>
                        <td>${p.discount || 0}%</td>
                        <td class="fw-bold" style="color:#4f46e5">${parseFloat(p.discounted_rate || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</td>
                        <td><span class="status-badge ${p.status || 'inactive'}">${(p.status || 'inactive').charAt(0).toUpperCase() + (p.status || 'inactive').slice(1)}</span></td>
                        <td>
                            <div class="d-flex gap-1">
                                ${canEdit ? `<a href="${BASE}/sales/products/edit?id=${p.id}" class="btn-action edit" title="Edit"><i class="bi bi-pencil"></i></a>` : ''}
                                ${canDelete ? `<button class="btn-action delete" title="Delete" onclick="deleteProduct(${p.id})"><i class="bi bi-trash"></i></button>` : ''}
                            </div>
                        </td>
                    </tr>`;
                });
                container.innerHTML = html;

                // Render Pagination
                if (data.totalPages > 1) {
                    let pagHtml = `<div class="card-footer bg-white border-top-0 py-3"><nav><ul class="pagination pagination-sm justify-content-center mb-0 gap-1">`;

                    pagHtml += `<li class="page-item ${data.currentPage <= 1 ? 'disabled' : ''}">
                        <a class="page-link rounded-pill px-3" href="javascript:void(0)" onclick="goToPage(${data.currentPage - 1})"><i class="bi bi-chevron-left"></i></a>
                    </li>`;

                    const startPage = Math.max(1, data.currentPage - 2);
                    const endPage = Math.min(data.totalPages, data.currentPage + 2);

                    if (startPage > 1) {
                        pagHtml += `<li class="page-item"><a class="page-link rounded-pill" href="javascript:void(0)" onclick="goToPage(1)">1</a></li>`;
                        if (startPage > 2) pagHtml += `<li class="page-item disabled"><span class="page-link border-0">...</span></li>`;
                    }

                    for (let i = startPage; i <= endPage; i++) {
                        pagHtml += `<li class="page-item ${i === data.currentPage ? 'active' : ''}">
                            <a class="page-link rounded-pill" href="javascript:void(0)" onclick="goToPage(${i})">${i}</a>
                        </li>`;
                    }

                    if (endPage < data.totalPages) {
                        if (endPage < data.totalPages - 1) pagHtml += `<li class="page-item disabled"><span class="page-link border-0">...</span></li>`;
                        pagHtml += `<li class="page-item"><a class="page-link rounded-pill" href="javascript:void(0)" onclick="goToPage(${data.totalPages})">${data.totalPages}</a></li>`;
                    }

                    pagHtml += `<li class="page-item ${data.currentPage >= data.totalPages ? 'disabled' : ''}">
                        <a class="page-link rounded-pill px-3" href="javascript:void(0)" onclick="goToPage(${data.currentPage + 1})"><i class="bi bi-chevron-right"></i></a>
                    </li>`;

                    pagHtml += `</ul></nav></div>`;
                    pagination.innerHTML = pagHtml;
                } else {
                    pagination.innerHTML = '';
                }
            })
            .catch(err => {
                console.error(err);
                container.style.opacity = '1';
                alert('Error loading products');
            });
    }

    // ─── Lazy Load Approvals ────────────────────────────────
    function loadPendingRequests() {
        const list = document.getElementById('pendingRequestsList');
        if (!list) return;

        list.innerHTML = `<div class="text-center p-5 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading...</div>`;

        fetch(BASE + '/api/products/pending-requests')
            .then(res => res.json())
            .then(data => {
                if (data.length === 0) {
                    list.innerHTML = `<div class="empty-state" style="padding:40px 20px">
                        <i class="bi bi-check2-circle" style="color:#22c55e;font-size:3rem;display:block;margin-bottom:12px"></i>
                        <div class="fw-semibold">All caught up!</div>
                        <div style="font-size:0.85rem">No pending product approvals</div>
                    </div>`;
                    return;
                }

                let html = '';
                data.forEach(req => {
                    const date = new Date(req.created_at).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
                    html += `
                        <div class="request-card" id="request-${req.id}">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="product-name" style="font-size:1rem">${req.product_name || ''}</div>
                                <span class="category-badge ${req.category || ''}">${(req.category || '').charAt(0).toUpperCase() + (req.category || '').slice(1)}</span>
                            </div>
                            <div class="request-meta">
                                <i class="bi bi-tag text-primary"></i> Finish: <strong>${req.finish || 'Standard'}</strong><br>
                                <i class="bi bi-currency-rupee text-success"></i> Rate: <strong>₹${parseFloat(req.rate).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</strong><br>
                                <i class="bi bi-geo-alt text-danger"></i> ${req.city_name || 'N/A'} &bull; Group ${req.group_no || 'N/A'} ${req.group_name ? '(' + req.group_name + ')' : ''}<br>
                                <i class="bi bi-person text-secondary"></i> Requested by: <strong>${req.requested_by_name || req.requested_by || ''}</strong><br>
                                <i class="bi bi-clock text-info"></i> ${date}
                            </div>
                            ${req.description ? `<div style="font-size:0.75rem; color:#64748b; background:#f1f5f9; padding:6px 10px; border-radius:6px; margin-top:8px"><strong>Desc:</strong> ${req.description}</div>` : ''}
                            
                            <div class="mt-3">
                                <label style="font-size:0.7rem; font-weight:700; color:#64748b; text-transform:uppercase">Remarks (Optional)</label>
                                <textarea class="form-control form-control-sm" id="remark-${req.id}" placeholder="Reason for rejection or approval note..." rows="2" style="font-size:0.8rem"></textarea>
                            </div>

                            <div class="request-actions">
                                <button class="btn btn-sm btn-success flex-grow-1 fw-bold" onclick="handleApproval(${req.id}, 'approve')">
                                    <i class="bi bi-check-lg me-1"></i>Approve
                                </button>
                                <button class="btn btn-sm btn-outline-danger flex-grow-1 fw-bold" onclick="handleApproval(${req.id}, 'reject')">
                                    <i class="bi bi-x-lg me-1"></i>Reject
                                </button>
                                <a href="${BASE}/sales/products/edit?id=${req.product_id}" class="btn btn-sm btn-outline-primary px-2" title="Edit before approval" target="_blank">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                            </div>
                        </div>`;
                });
                list.innerHTML = html;
            })
            .catch(err => {
                list.innerHTML = `<div class="alert alert-danger mx-3 mt-3" style="font-size:0.85rem">Failed to load requests.</div>`;
            });
    }

    function loadRequestHistory() {
        const list = document.getElementById('historyList');
        if (!list) return;

        list.innerHTML = `<div class="text-center p-5 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading history...</div>`;

        fetch(BASE + '/api/products/request-history?t=' + Date.now())
            .then(res => res.json())
            .then(data => {
                const history = data.filter(r => r.status !== 'pending');
                if (history.length === 0) {
                    list.innerHTML = `<div class="empty-state" style="padding:40px 20px"><i class="bi bi-journal-text"></i><div class="fw-semibold">No history found</div></div>`;
                    return;
                }

                let html = '';
                history.forEach(req => {
                    // Use updated_at for the action date, fallback to created_at
                    const actionDate = req.updated_at || req.created_at;
                    const date = new Date(actionDate).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
                    const statusClass = req.status === 'approved' ? 'status-approved' : 'status-rejected';

                    html += `
                        <div class="history-card">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="status-indicator ${statusClass}">${req.status}</span>
                                <span class="text-muted" style="font-size:0.75rem">${date}</span>
                            </div>
                            <div class="fw-bold text-dark" style="font-size:0.9rem">${req.product_name}</div>
                            <div style="font-size:0.75rem; color:#64748b">
                                ${req.city_name} &bull; ₹${parseFloat(req.rate).toLocaleString('en-IN')}
                            </div>
                            <div style="font-size:0.75rem; color:#64748b" class="mt-1">
                                <i class="bi bi-person"></i> ${req.requested_by_name} &rarr; <i class="bi bi-shield-check"></i> ${req.approved_by_name || 'Admin'}
                            </div>
                            ${req.admin_remarks ? `<div class="admin-remark">${req.admin_remarks}</div>` : ''}
                        </div>`;
                });
                list.innerHTML = html;
            })
            .catch(err => {
                list.innerHTML = `<div class="alert alert-danger mx-3 mt-3">Failed to load history.</div>`;
            });
    }

    // ─── Approval Workflow ───────────────────────────────────
    function handleApproval(requestId, action) {
        const remark = document.getElementById('remark-' + requestId)?.value || '';
        const url = action === 'approve' ? '/api/products/approve' : '/api/products/reject';

        if (action === 'reject' && !remark.trim()) {
            if (!confirm('You are rejecting without remarks. Continue?')) return;
        } else {
            const confirmMsg = action === 'approve' ? 'Approve this product?' : 'Reject this product?';
            if (!confirm(confirmMsg)) return;
        }

        fetch(BASE + url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `request_id=${requestId}&remarks=${encodeURIComponent(remark)}`
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const card = document.getElementById('request-' + requestId);
                    if (card) {
                        card.style.opacity = '0';
                        card.style.transform = 'translateY(10px)';
                        setTimeout(() => {
                            card.remove();
                            // If pending list is empty, show empty state
                            const list = document.getElementById('pendingRequestsList');
                            if (list && list.querySelectorAll('.request-card').length === 0) {
                                loadPendingRequests();
                            }
                        }, 300);
                    }
                } else {
                    alert('Error: ' + (data.message || 'Operation failed'));
                }
            })
            .catch(() => {
                alert('Action failed. Please try again.');
            });
    }

    // ─── Bulk Operations ─────────────────────────────────────
    function toggleSelectAll(checkbox) {
        document.querySelectorAll('.product-check').forEach(cb => {
            cb.checked = checkbox.checked;
        });
        updateBulkButtons();
    }

    function updateBulkButtons() {
        const checked = document.querySelectorAll('.product-check:checked');
        const activateBtn = document.getElementById('bulkActivateBtn');
        const deactivateBtn = document.getElementById('bulkDeactivateBtn');
        if (activateBtn) activateBtn.style.display = checked.length > 0 ? 'inline-flex' : 'none';
        if (deactivateBtn) deactivateBtn.style.display = checked.length > 0 ? 'inline-flex' : 'none';
    }

    function bulkAction(status) {
        const checked = document.querySelectorAll('.product-check:checked');
        const ids = Array.from(checked).map(cb => cb.value);
        if (ids.length === 0) return;

        const label = status === 'active' ? 'activate' : 'deactivate';
        if (!confirm(`Are you sure you want to ${label} ${ids.length} product(s)?`)) return;

        fetch(BASE + '/api/products/bulk-status', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `ids=${JSON.stringify(ids)}&status=${status}`
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                }
            });
    }

    // ─── Group Management ────────────────────────────────────
    function saveNewGroup() {
        const cityId = document.getElementById('newGroupCity').value;
        const name = document.getElementById('newGroupName').value;
        const from = document.getElementById('newGroupFrom').value;
        const to = document.getElementById('newGroupTo').value;

        if (!name || !from) {
            alert('Please fill in Group Name and From Date');
            return;
        }

        fetch(BASE + '/api/products/group/save', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `city_id=${cityId}&group_name=${encodeURIComponent(name)}&from_date=${from}&to_date=${to}`
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert('Failed to create group');
                }
            });
    }

    function deleteGroup(groupNo) {
        if (!confirm('Delete this group? Products in this group will NOT be deleted.')) return;

        fetch(BASE + '/api/products/group/delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'group_no=' + groupNo
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) window.location.reload();
                else alert('Failed to delete group');
            });
    }

    // ─── Duplicate Group ─────────────────────────────────────
    function openDuplicateModal(groupNo, groupName, cityName) {
        document.getElementById('dupSourceGroupNo').value = groupNo;
        document.getElementById('dupSourceLabel').textContent = `"${groupName}" (${cityName})`;
        document.getElementById('dupGroupName').value = `${groupName} (Copy)`;
        document.getElementById('dupGroupName').classList.remove('is-invalid');
        const dupBtn = document.getElementById('dupSubmitBtn');
        dupBtn.disabled = false;
        dupBtn.innerHTML = '<i class="bi bi-copy me-1"></i>Duplicate Group';

        // Close manage groups modal first, then open duplicate modal
        const groupsModal = bootstrap.Modal.getInstance(document.getElementById('manageGroupsModal'));
        if (groupsModal) {
            groupsModal.hide();
            document.getElementById('manageGroupsModal').addEventListener('hidden.bs.modal', () => {
                new bootstrap.Modal(document.getElementById('duplicateGroupModal')).show();
            }, { once: true });
        } else {
            new bootstrap.Modal(document.getElementById('duplicateGroupModal')).show();
        }
    }

    function submitDuplicate() {
        const sourceGroupNo = document.getElementById('dupSourceGroupNo').value;
        const newName = document.getElementById('dupGroupName').value.trim();

        if (!newName) {
            document.getElementById('dupGroupName').classList.add('is-invalid');
            document.getElementById('dupGroupName').focus();
            return;
        }
        document.getElementById('dupGroupName').classList.remove('is-invalid');

        const btn = document.getElementById('dupSubmitBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Duplicating...';

        fetch(BASE + '/api/products/group/duplicate', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `source_group_no=${sourceGroupNo}&new_group_name=${encodeURIComponent(newName)}`
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    bootstrap.Modal.getInstance(document.getElementById('duplicateGroupModal'))?.hide();
                    const toast = document.createElement('div');
                    toast.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:9999;background:#1e293b;color:#fff;padding:14px 22px;border-radius:12px;font-size:0.88rem;font-weight:600;box-shadow:0 8px 30px rgba(0,0,0,0.2);display:flex;align-items:center;gap:10px;max-width:380px';
                    toast.innerHTML = `<i class="bi bi-check-circle-fill" style="color:#22c55e;font-size:1.2rem;flex-shrink:0"></i><div>${data.copied} products duplicated into <strong>"${newName}"</strong><br><span style="font-weight:400;font-size:0.8rem;opacity:0.7">Old group closed ${data.closed_on} &bull; New starts ${data.starts_on}</span></div>`;
                    document.body.appendChild(toast);
                    setTimeout(() => window.location.reload(), 2000);
                } else {
                    alert('Error: ' + (data.message || 'Duplication failed'));
                    btn.disabled = false;
                    btn.innerHTML = '<i class="bi bi-copy me-1"></i>Duplicate Group';
                }
            })
            .catch(() => {
                alert('Network error. Please try again.');
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-copy me-1"></i>Duplicate Group';
            });
    }

    // ─── Activity Log ──────────────────────────────────────
    function loadActivityLog() {
        const list = document.getElementById('activityLogList');
        if (!list) return;

        list.innerHTML = `<div class="text-center p-5 text-muted"><div class="spinner-border spinner-border-sm me-2" role="status"></div><span>Loading activity log...</span></div>`;

        fetch(BASE + '/api/products/activity-log')
            .then(res => res.json())
            .then(data => {
                if (!data || data.length === 0) {
                    list.innerHTML = `<div class="empty-state" style="padding:40px 20px"><i class="bi bi-journal-text" style="font-size:3rem;display:block;margin-bottom:12px;opacity:0.3"></i><div class="fw-semibold">No activities found</div></div>`;
                    return;
                }

                let html = '';
                data.forEach(log => {
                    let icon = 'bi-info-circle';
                    let typeClass = 'log-type-bulk';

                    if (log.action_type.includes('created') || log.action_type.includes('added')) { icon = 'bi-plus-circle'; typeClass = 'log-type-created'; }
                    else if (log.action_type.includes('updated')) { icon = 'bi-pencil-square'; typeClass = 'log-type-updated'; }
                    else if (log.action_type.includes('deleted')) { icon = 'bi-trash'; typeClass = 'log-type-deleted'; }
                    else if (log.action_type.includes('approved')) { icon = 'bi-check-circle'; typeClass = 'log-type-approved'; }
                    else if (log.action_type.includes('rejected')) { icon = 'bi-x-circle'; typeClass = 'log-type-deleted'; }

                    html += `
                        <div class="log-item">
                            <div class="d-flex gap-3">
                                <div class="log-icon ${typeClass}"><i class="bi ${icon}"></i></div>
                                <div class="flex-grow-1">
                                    <div class="log-title">${log.user_name || log.user_email}</div>
                                    <div class="log-meta">
                                        ${log.formatted_date}
                                        ${log.city_name ? ` &bull; <span class="text-primary fw-semibold">${log.city_name}</span>` : ''}
                                        ${log.group_name ? ` &bull; <span class="text-secondary">${log.group_name}</span>` : ''}
                                    </div>
                                    <div class="log-desc">${log.action_description}</div>
                                    ${log.diff && log.diff.length > 0 ? `
                                        <div class="log-diff">
                                            ${log.diff.map(d => `
                                                <div class="log-diff-item">
                                                    <span class="log-diff-label">${d.field}:</span>
                                                    <span class="log-diff-old">${d.old || 'none'}</span>
                                                    <i class="bi bi-arrow-right text-muted mx-1"></i>
                                                    <span class="log-diff-new">${d.new || 'none'}</span>
                                                </div>
                                            `).join('')}
                                        </div>
                                    ` : ''}
                                </div>
                            </div>
                        </div>`;
                });
                list.innerHTML = html;
            })
            .catch(err => {
                console.error(err);
                list.innerHTML = `<div class="alert alert-danger mx-3 mt-3" style="font-size:0.85rem">Failed to load activity log.</div>`;
            });
    }

    // ─── Export Table ─────────────────────────────────────────
    function exportTable() {
        const table = document.getElementById('productTable');
        const rows = table.querySelectorAll('tr');
        let csv = [];
        rows.forEach(row => {
            const cells = row.querySelectorAll('th, td');
            const rowData = [];
            cells.forEach(cell => {
                // Skip checkbox column
                if (cell.querySelector('input[type="checkbox"]')) return;
                let text = cell.innerText.replace(/"/g, '""').trim();
                rowData.push('"' + text + '"');
            });
            if (rowData.length > 0) csv.push(rowData.join(','));
        });

        const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'products_export.csv';
        a.click();
        URL.revokeObjectURL(url);
    }

    // ─── Bulk Add Logic ──────────────────────────────────────
    let bulkRowIndex = 0;
    function addBulkRow() {
        bulkRowIndex++;
        const tbody = document.getElementById('bulkAddTbody');
        const tr = document.createElement('tr');
        tr.id = `bulk-row-${bulkRowIndex}`;
        tr.innerHTML = `
            <td class="text-center align-middle text-muted small">${bulkRowIndex}</td>
            <td><input type="text" class="form-control form-control-sm bulk-name" placeholder="Product name..."></td>
            <td>
                <select class="form-select form-select-sm bulk-category">
                    <option value="room">Room</option>
                    <option value="service">Service</option>
                    <option value="hardware">Hardware</option>
                    <option value="other">Other</option>
                </select>
            </td>
            <td><input type="text" class="form-control form-control-sm bulk-finish" placeholder="Standard"></td>
            <td><input type="number" class="form-control form-control-sm bulk-rate" placeholder="0.00" step="0.01"></td>
            <td><input type="number" class="form-control form-control-sm bulk-discount" placeholder="0" min="0" max="100"></td>
            <td class="text-center">
                <button class="btn btn-link btn-sm text-danger p-0" onclick="removeBulkRow(${bulkRowIndex})">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
    }

    function removeBulkRow(index) {
        document.getElementById(`bulk-row-${index}`)?.remove();
        // Re-index remaining rows for display
        const rows = document.querySelectorAll('#bulkAddTbody tr');
        rows.forEach((row, idx) => {
            row.querySelector('td').innerText = idx + 1;
        });
    }

    function submitBulkAdd() {
        const cityId = document.getElementById('bulkCityId').value;
        const groupNo = document.getElementById('bulkGroupNo').value;
        const rows = document.querySelectorAll('#bulkAddTbody tr');
        const products = [];

        rows.forEach(row => {
            const name = row.querySelector('.bulk-name').value.trim();
            const category = row.querySelector('.bulk-category').value;
            const finish = row.querySelector('.bulk-finish').value.trim();
            const rate = row.querySelector('.bulk-rate').value;
            const discount = row.querySelector('.bulk-discount').value;

            if (name && rate) {
                products.push({
                    name, category, finish, rate, discount: discount || 0
                });
            }
        });

        if (products.length === 0) {
            alert('Please add at least one valid product (Name and Rate are required).');
            return;
        }

        const btn = document.getElementById('bulkSubmitBtn');
        btn.disabled = true;
        btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> Saving...`;

        fetch(BASE + '/api/products/bulk-add', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `city_id=${cityId}&group_no=${groupNo}&products=${encodeURIComponent(JSON.stringify(products))}`
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(`Successfully added ${data.count} products.`);
                    window.location.reload();
                } else {
                    alert(data.message || 'Failed to add products');
                    btn.disabled = false;
                    btn.innerHTML = `<i class="bi bi-cloud-arrow-up me-1"></i>Save All Products`;
                }
            })
            .catch(err => {
                console.error(err);
                alert('An error occurred. Please try again.');
                btn.disabled = false;
                btn.innerHTML = `<i class="bi bi-cloud-arrow-up me-1"></i>Save All Products`;
            });
    }

    // Initialize one row in bulk add
    document.addEventListener('DOMContentLoaded', () => {
        if (document.getElementById('bulkAddTbody')) {
            addBulkRow();
        }
    });

    // Filter group selection by city
    document.getElementById('bulkCityId')?.addEventListener('change', function () {
        const cityId = this.value;
        const groupSelect = document.getElementById('bulkGroupNo');
        const options = groupSelect.querySelectorAll('option');
        let firstVisible = null;

        options.forEach(opt => {
            if (opt.dataset.city == cityId) {
                opt.style.display = '';
                if (!firstVisible) firstVisible = opt.value;
            } else {
                opt.style.display = 'none';
            }
        });
        if (firstVisible) groupSelect.value = firstVisible;
    });
</script>