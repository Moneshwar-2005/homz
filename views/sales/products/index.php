<style>
    /* ─── Product Page Premium Styles ─────────────────────── */
    body {
        background-color: #fafaf9 !important;
    }

    .product-page-header {
        background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 50%, #db2777 100%);
        background-size: 200% 200%;
        animation: gradient-shift 10s ease infinite;
        border-radius: 20px;
        padding: 32px 36px;
        color: #fff;
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 12px 35px rgba(124, 58, 237, 0.3);
    }

    @keyframes gradient-shift {
        0% {
            background-position: 0% 50%;
        }

        50% {
            background-position: 100% 50%;
        }

        100% {
            background-position: 0% 50%;
        }
    }

    .product-page-header::before {
        content: '';
        position: absolute;
        top: -30%;
        right: -10%;
        width: 350px;
        height: 350px;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.15) 0%, transparent 70%);
        border-radius: 50%;
        animation: float 6s ease-in-out infinite;
    }

    @keyframes float {
        0% {
            transform: translateY(0px) rotate(0deg);
        }

        50% {
            transform: translateY(-20px) rotate(10deg);
        }

        100% {
            transform: translateY(0px) rotate(0deg);
        }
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

    /* Glassmorphism Stats Cards */
    .stat-card {
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border-radius: 16px;
        padding: 24px 22px;
        border: 1px solid rgba(255, 255, 255, 0.6);
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        position: relative;
        overflow: hidden;
        box-shadow: 0 8px 32px rgba(31, 38, 135, 0.05);
    }

    .stat-card:hover {
        transform: translateY(-6px) scale(1.03);
        box-shadow: 0 15px 40px rgba(124, 58, 237, 0.15);
        background: #fff;
        border-color: rgba(255, 255, 255, 1);
    }

    .stat-card .stat-icon {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        transition: all 0.3s ease;
    }

    .stat-card:hover .stat-icon {
        transform: scale(1.1) rotate(5deg);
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



    /* Modern Table Header */
    .product-list-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    .search-input-group {
        position: relative;
        width: 350px;
    }

    .search-input-group i {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
    }

    .search-input-group input {
        padding-left: 44px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        height: 45px;
    }

    .search-input-group input:focus {
        background: #fff;
        border-color: #2563eb;
        box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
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

    .filter-card-premium {
        background: #fff;
        border-radius: 20px;
        border: 1px solid #eef2f6;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.04);
        position: relative;
        overflow: hidden;
    }

    .filter-card-premium::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 6px;
        background: linear-gradient(90deg, #4f46e5, #ec4899);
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
        border-bottom: 3px solid #6366f1;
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

    /* ─── Product Rows ─────────────────────────────────── */
    .row-premium {
        background-color: #fff9db !important;
        /* Yellow-gold */
        border-left: 5px solid #f59e0b !important;
    }

    .row-premium:hover {
        background-color: #fff3c4 !important;
    }

    .row-standard {
        background-color: #f0f7ff !important;
        /* Light blue */
        border-left: 5px solid #3b82f6 !important;
    }

    .row-standard:hover {
        background-color: #e0efff !important;
    }

    /* Scoped overrides for shared components */
    .advanced-table-container .text-primary {
        color: #4f46e5 !important;
    }

    .advanced-table-container .form-control:focus,
    .advanced-table-container .form-select:focus {
        border-color: #6366f1 !important;
        box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1) !important;
    }

    .advanced-table-container .pagination .page-item.active .page-link {
        background-color: #4f46e5 !important;
        border-color: #4f46e5 !important;
    }

    /* Breadcrumb and Global action overrides */
    .premium-breadcrumb-wrapper .breadcrumb-item a:hover {
        color: #6366f1 !important;
    }

    .premium-breadcrumb-wrapper .btn-action.btn-primary-action {
        background: linear-gradient(135deg, #4f46e5 0%, #3f37c9 100%) !important;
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
    'items' => [
        ['label' => 'Product Catalog']
    ],
    'buttons' => $buttons
];

include __DIR__ . '/../../components/breadcrumb.php';
?>

<!-- ═══════════════════════════════════════════════════════
     DASHBOARD CONTROLS & SELECTION (Human Centric Workflow)
════════════════════════════════════════════════════════ -->

<!-- 1. Header & City Selection -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
    <div>
        <h2 class="fw-bold mb-1" style="color: #1e293b; letter-spacing: -0.5px;">Product Catalog</h2>
        <p class="text-muted mb-0" style="font-size: 0.95rem;">Manage products, pricing, and inventory groups.</p>
    </div>

    <div class="bg-white p-1 rounded-pill shadow-sm border align-self-md-end"
        style="display: inline-flex; overflow-x: auto;">
        <?php foreach ($cities as $city): ?>
            <button
                class="btn btn-sm rounded-pill px-4 fw-bold <?= ($selectedCityId == $city['id']) ? 'btn-primary shadow-sm' : 'btn-light text-muted border-0 bg-transparent' ?>"
                onclick="selectCity(<?= $city['id'] ?>)" style="white-space: nowrap; transition: all 0.2s;">
                <i class="bi bi-geo-alt me-1"></i> <?= htmlspecialchars($city['name']) ?>
            </button>
        <?php endforeach; ?>
    </div>
</div>

<!-- 2. Group/Month Selection Tabs -->
<div class="d-flex align-items-center mb-4 pb-2" style="border-bottom: 2px solid #e2e8f0; overflow-x: auto;">
    <h6 class="text-muted fw-bold mb-0 me-4 text-uppercase flex-shrink-0"
        style="letter-spacing: 0.5px; font-size: 0.75rem;"><i class="bi bi-calendar3 me-1"></i> Pricing Period</h6>
    <div class="d-flex gap-2 flex-grow-1" id="groupTabs" style="scrollbar-width: none;">
        <?php foreach ($cityGroups as $g): ?>
            <button
                class="btn btn-sm rounded-pill px-4 fw-semibold <?= ($selectedGroupNo == $g['group_no']) ? 'btn-dark shadow-sm' : 'btn-outline-secondary border-0 bg-white shadow-sm' ?>"
                data-group="<?= $g['group_no'] ?>" onclick="selectGroup(<?= $g['group_no'] ?>)"
                style="white-space: nowrap; transition: all 0.2s;">
                <?= htmlspecialchars($g['group_name']) ?>
            </button>
        <?php endforeach; ?>
    </div>
    <?php if (!empty($canManageGroups)): ?>
        <button
            class="btn btn-sm btn-outline-primary rounded-pill px-3 ms-3 shadow-sm d-flex align-items-center flex-shrink-0"
            data-bs-toggle="modal" data-bs-target="#manageGroupsModal" style="white-space: nowrap;">
            <i class="bi bi-gear me-1"></i> Manage Groups
        </button>
    <?php endif; ?>
</div>

<!-- 3. Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card p-3"
            style="background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 2px 10px rgba(0,0,0,0.02);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label text-muted fw-bold text-uppercase"
                        style="font-size:0.75rem; letter-spacing:0.5px;">Total Products</div>
                    <div class="stat-value fw-bold text-dark mt-1" style="font-size:1.4rem; line-height:1;">
                        <?= number_format($stats['total'] ?? 0) ?>
                    </div>
                </div>
                <div class="stat-icon blue shadow-sm d-flex align-items-center justify-content-center rounded-3"
                    style="width:40px; height:40px; background:linear-gradient(135deg, #dbeafe, #bfdbfe); color:#2563eb; font-size:1.2rem;">
                    <i class="bi bi-box-seam"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card p-3"
            style="background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 2px 10px rgba(0,0,0,0.02);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label text-muted fw-bold text-uppercase"
                        style="font-size:0.75rem; letter-spacing:0.5px;">Active Items</div>
                    <div class="stat-value fw-bold text-dark mt-1" style="font-size:1.4rem; line-height:1;">
                        <?= number_format($stats['active'] ?? 0) ?>
                    </div>
                </div>
                <div class="stat-icon green shadow-sm d-flex align-items-center justify-content-center rounded-3"
                    style="width:40px; height:40px; background:linear-gradient(135deg, #dcfce7, #bbf7d0); color:#16a34a; font-size:1.2rem;">
                    <i class="bi bi-check-circle"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card p-3"
            style="background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 2px 10px rgba(0,0,0,0.02);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label text-muted fw-bold text-uppercase"
                        style="font-size:0.75rem; letter-spacing:0.5px;">Inactive Items</div>
                    <div class="stat-value fw-bold text-dark mt-1" style="font-size:1.4rem; line-height:1;">
                        <?= number_format($stats['inactive'] ?? 0) ?>
                    </div>
                </div>
                <div class="stat-icon amber shadow-sm d-flex align-items-center justify-content-center rounded-3"
                    style="width:40px; height:40px; background:linear-gradient(135deg, #fef3c7, #fde68a); color:#d97706; font-size:1.2rem;">
                    <i class="bi bi-pause-circle"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card p-3"
            style="background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 2px 10px rgba(0,0,0,0.02);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label text-muted fw-bold text-uppercase"
                        style="font-size:0.75rem; letter-spacing:0.5px;">Pending Approval</div>
                    <div class="stat-value fw-bold text-dark mt-1" style="font-size:1.4rem; line-height:1;">
                        <?= number_format($stats['pending_requests'] ?? 0) ?>
                    </div>
                </div>
                <div class="stat-icon rose shadow-sm d-flex align-items-center justify-content-center rounded-3"
                    style="width:40px; height:40px; background:linear-gradient(135deg, #fce7f3, #fbcfe8); color:#e11d48; font-size:1.2rem;">
                    <i class="bi bi-shield-exclamation"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .hover-bg-light:hover {
        background-color: #f8fafc !important;
    }
</style>

<!-- 4. Main Catalog Work Area -->
<div class="row g-4">
    <!-- Categories Sidebar -->
    <div class="col-xl-2 col-lg-3">
        <div class="card border-0 shadow-sm" style="border-radius: 16px; position: sticky; top: 20px;">
            <div class="card-body p-3">
                <h6 class="text-muted text-uppercase fw-bold mb-3 ms-2"
                    style="font-size: 0.75rem; letter-spacing: 0.5px;">Categories</h6>
                <div class="d-flex flex-column gap-1">
                    <button
                        class="btn text-start rounded-3 px-3 py-2 fw-semibold category-btn <?= ($filters['category'] ?? '') == 'hardware' && ($filters['status'] ?? '') != 'inactive' ? 'btn-primary' : 'btn-light bg-transparent text-secondary hover-bg-light' ?>"
                        onclick="filterCategory('hardware')" data-cat="hardware">
                        <i
                            class="bi bi-tools me-2 <?= ($filters['category'] ?? '') == 'hardware' && ($filters['status'] ?? '') != 'inactive' ? 'opacity-100' : 'opacity-50' ?>"></i>
                        Hardware
                    </button>
                    <button
                        class="btn text-start rounded-3 px-3 py-2 fw-semibold category-btn <?= ($filters['category'] ?? '') == 'room' && ($filters['status'] ?? '') != 'inactive' ? 'btn-primary' : 'btn-light bg-transparent text-secondary hover-bg-light' ?>"
                        onclick="filterCategory('room')" data-cat="room">
                        <i
                            class="bi bi-door-open me-2 <?= ($filters['category'] ?? '') == 'room' && ($filters['status'] ?? '') != 'inactive' ? 'opacity-100' : 'opacity-50' ?>"></i>
                        Room
                    </button>
                    <button
                        class="btn text-start rounded-3 px-3 py-2 fw-semibold category-btn <?= ($filters['category'] ?? '') == 'service' && ($filters['status'] ?? '') != 'inactive' ? 'btn-primary' : 'btn-light bg-transparent text-secondary hover-bg-light' ?>"
                        onclick="filterCategory('service')" data-cat="service">
                        <i
                            class="bi bi-person-check me-2 <?= ($filters['category'] ?? '') == 'service' && ($filters['status'] ?? '') != 'inactive' ? 'opacity-100' : 'opacity-50' ?>"></i>
                        Service
                    </button>
                </div>

                <hr class="my-3 border-light">

                <h6 class="text-muted text-uppercase fw-bold mb-3 ms-2"
                    style="font-size: 0.75rem; letter-spacing: 0.5px;">Status</h6>
                <div class="d-flex flex-column gap-1">
                    <button
                        class="btn text-start rounded-3 px-3 py-2 fw-semibold status-btn <?= ($filters['status'] ?? '') == 'inactive' ? 'btn-warning text-dark' : 'btn-light bg-transparent text-secondary hover-bg-light' ?>"
                        onclick="filterStatus('inactive')" data-status="inactive">
                        <i
                            class="bi bi-eye-slash-fill me-2 <?= ($filters['status'] ?? '') == 'inactive' ? 'text-dark' : 'opacity-50' ?>"></i>
                        Inactive
                    </button>
                    <button
                        class="btn text-start rounded-3 px-3 py-2 fw-semibold status-btn <?= (!isset($filters['status']) || $filters['status'] == 'active') ? 'btn-success text-white' : 'btn-light bg-transparent text-secondary hover-bg-light' ?>"
                        onclick="filterStatus('active')" data-status="active">
                        <i
                            class="bi bi-check-circle-fill me-2 <?= (!isset($filters['status']) || $filters['status'] == 'active') ? 'text-white' : 'opacity-50' ?>"></i>
                        Active Only
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Table Area -->
    <div class="col-xl-10 col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="bg-white p-1 rounded-pill shadow-sm border d-inline-flex">
                <button
                    class="type-toggle border-0 btn btn-sm rounded-pill px-4 fw-bold <?= ($selectedProductType == 'Standard') ? 'btn-primary shadow-sm' : 'btn-white text-muted bg-transparent' ?>"
                    onclick="toggleProductType('Standard')" data-type="Standard">Standard</button>
                <button
                    class="type-toggle border-0 btn btn-sm rounded-pill px-4 fw-bold <?= ($selectedProductType == 'Premium') ? 'bg-warning text-dark shadow-sm' : 'btn-white text-muted bg-transparent' ?>"
                    onclick="toggleProductType('Premium')" data-type="Premium">Premium</button>
            </div>
        </div>

        <!-- Bulk Actions Bar -->
        <div class="d-flex justify-content-between align-items-center mb-4" id="bulkActionsContainer"
            style="background:#fff; border-radius:14px; padding:16px 20px; border:1px solid #e2e8f0; display:none !important;">
            <div class="d-flex align-items-center gap-3">
                <span class="fw-bold text-primary"><i class="bi bi-ui-checks-grid me-2"></i>Bulk Actions</span>
                <span class="border-start ps-3" id="selectionCountText" style="font-size:0.85rem; color:#64748b;">0
                    items
                    selected</span>
            </div>
            <div class="d-flex gap-2">
                <?php if (!empty($canEdit)): ?>
                    <button class="btn btn-sm btn-outline-primary" id="btnBulkEdit" style="display:none"
                        onclick="openBulkEditModal()">
                        <i class="bi bi-pencil-square"></i> <span class="bulk-count">Edit Selected</span>
                    </button>
                <?php endif; ?>
                <?php if (!empty($canApprove)): ?>
                    <button class="btn btn-sm btn-outline-success" id="bulkActivateBtn" style="display:none"
                        onclick="bulkAction('active')">
                        <i class="bi bi-check-circle"></i> Activate
                    </button>
                    <button class="btn btn-sm btn-outline-warning" id="bulkDeactivateBtn" style="display:none"
                        onclick="bulkAction('inactive')">
                        <i class="bi bi-pause-circle"></i> Deactivate
                    </button>
                <?php endif; ?>
            </div>
        </div>


        <?php
        $tableConfig = [
            'id' => 'productTable',
            'title' => 'Products',

            'columns' => [
                'check' => ['label' => '<input type="checkbox" class="form-check-input" id="selectAll" onchange="toggleSelectAll(this)">', 'visible' => !empty($canApprove) || !empty($canEdit), 'locked' => true, 'sortable' => false],
                'name' => ['label' => 'Product Name', 'visible' => true, 'locked' => true, 'sortable' => true],
                'finish' => ['label' => 'Finish', 'visible' => true, 'sortable' => true],
                'rate' => ['label' => 'Rate (₹)', 'visible' => true, 'sortable' => true],
                'discount' => ['label' => 'Disc (%)', 'visible' => true, 'sortable' => true],
                'discounted_rate' => ['label' => 'Final Price (₹)', 'visible' => true, 'sortable' => true],
                'status' => ['label' => 'Status', 'visible' => true, 'sortable' => true]
            ],

            'search' => [
                'placeholder' => 'Search products...',
                'fields' => ['name', 'description', 'category', 'finish']
            ],

            'filters' => [
                [
                    'key' => 'category',
                    'label' => 'Category',
                    'options' => [
                        ['value' => 'room', 'label' => 'Room'],
                        ['value' => 'service', 'label' => 'Service'],
                        ['value' => 'hardware', 'label' => 'Hardware']
                    ]
                ],
                [
                    'key' => 'product_type',
                    'label' => 'Type',
                    'options' => [
                        ['value' => 'Standard', 'label' => 'Standard'],
                        ['value' => 'Premium', 'label' => 'Premium']
                    ]
                ],
                [
                    'key' => 'status',
                    'label' => 'Status',
                    'options' => [
                        ['value' => 'active', 'label' => 'Active'],
                        ['value' => 'inactive', 'label' => 'Inactive']
                    ]
                ]
            ],

            'initialFilters' => [
                'city_id' => $selectedCityId ?? '',
                'group_no' => $selectedGroupNo ?? '',
                'status' => $status ?? 'active',
                'product_type' => $selectedProductType ?? 'Standard'
            ],
            'hideFilters' => true,
            'excludedTags' => ['category', 'status', 'product_type', 'city_id', 'group_no'],
            'endpoint' => BASE_PATH . '/api/products/list'
        ];

        include __DIR__ . '/../../components/advanced-table.php';
        ?>
    </div> <!-- end main-content-area -->
</div> <!-- end catalog-container -->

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
                                <table class="table table-sm table-hover text-nowrap mb-0" id="bulkAddTable">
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

<!-- Bulk Edit Modal -->
<?php if (!empty($canEdit)): ?>
            <div class="modal fade" id="bulkEditModal" tabindex="-1">
                <div class="modal-dialog modal-xl modal-dialog-scrollable">
                    <div class="modal-content" style="border-radius:16px;">
                        <div class="modal-header" style="background:#f8fafc; border-bottom:1px solid #e2e8f0; padding:20px 24px;">
                            <div>
                                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2 text-primary"></i>Bulk Edit
                                    Products</h5>
                                <div class="text-muted" style="font-size:0.8rem">Edit multiple selected products at once</div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="row g-3 mb-4" id="bulkEditGroupSelectors"
                                style="display:none; background:#f8fafc; padding:16px; border-radius:12px; border:1px solid #e2e8f0;">
                                <div class="col-md-5">
                                    <label class="form-label fw-bold small">Select City</label>
                                    <select class="form-select form-select-sm" id="bulkEditCityId"
                                        onchange="updateBulkEditGroupOptions()">
                                        <option value="">-- Choose City --</option>
                                        <?php foreach ($cities as $c): ?>
                                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label fw-bold small">Select Group</label>
                                    <select class="form-select form-select-sm" id="bulkEditGroupNo"
                                        onchange="fetchBulkEditGroupProducts()">
                                        <option value="">-- Choose Group --</option>
                                        <?php foreach ($groupTypes as $g): ?>
                                                    <option value="<?= $g['group_no'] ?>" data-city="<?= $g['city_id'] ?>">
                                                        <?= htmlspecialchars($g['group_name']) ?>
                                                        (<?= htmlspecialchars($g['city_name'] ?? '') ?>)
                                                    </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button class="btn btn-sm btn-primary w-100" onclick="fetchBulkEditGroupProducts()">
                                        <i class="bi bi-search me-1"></i>Load
                                    </button>
                                </div>
                            </div>

                            <div class="table-responsive border rounded">
                                <table class="table table-sm table-hover text-nowrap mb-0" id="bulkEditTable">
                                    <thead class="bg-light">
                                        <tr>
                                            <th style="min-width:200px">Product Name <span class="text-danger">*</span></th>
                                            <th style="width:150px">Category</th>
                                            <th style="width:150px">Finish</th>
                                            <th style="width:120px">Rate (₹) <span class="text-danger">*</span></th>
                                            <th style="width:100px">Discount (%)</th>
                                            <th style="width:120px">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody id="bulkEditTbody">
                                        <!-- Rows will be populated here via JS -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="modal-footer" style="padding:16px 24px;">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" class="btn-premium" onclick="submitBulkEdit()" id="bulkEditSubmitBtn">
                                <i class="bi bi-cloud-arrow-up me-1"></i>Save Changes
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

    function debounceSearch(query) {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            if (typeof erpTable !== 'undefined') {
                erpTable.search('productTable', query);
            }
        }, 300);
    }

    function toggleProductType(type) {
        document.querySelectorAll('.type-toggle').forEach(btn => {
            if (btn.dataset.type === type) {
                if (type === 'Standard') {
                    btn.className = 'type-toggle border-0 btn btn-sm rounded-pill px-4 fw-bold btn-primary shadow-sm';
                } else if (type === 'Premium') {
                    btn.className = 'type-toggle border-0 btn btn-sm rounded-pill px-4 fw-bold bg-warning text-dark shadow-sm';
                }
            } else {
                btn.className = 'type-toggle border-0 btn btn-sm rounded-pill px-4 fw-bold btn-white text-muted bg-transparent';
            }
        });

        if (typeof erpTable !== 'undefined') {
            erpTable.filter('productTable', 'product_type', type);
        }
    }

    function filterCategory(cat) {
        document.querySelectorAll('.category-btn').forEach(btn => {
            if (btn.dataset.cat === cat) {
                btn.className = 'btn text-start rounded-3 px-3 py-2 fw-semibold category-btn btn-primary';
                btn.querySelector('i').classList.remove('opacity-50');
                btn.querySelector('i').classList.add('opacity-100');
            } else {
                btn.className = 'btn text-start rounded-3 px-3 py-2 fw-semibold category-btn btn-light bg-transparent text-secondary hover-bg-light';
                btn.querySelector('i').classList.remove('opacity-100');
                btn.querySelector('i').classList.add('opacity-50');
            }
        });

        // Reset status to active visual
        document.querySelectorAll('.status-btn').forEach(btn => {
            if (btn.dataset.status === 'active') {
                btn.className = 'btn text-start rounded-3 px-3 py-2 fw-semibold status-btn btn-success text-white';
                btn.querySelector('i').className = 'bi bi-check-circle-fill me-2 text-white';
            } else {
                btn.className = 'btn text-start rounded-3 px-3 py-2 fw-semibold status-btn btn-light bg-transparent text-secondary hover-bg-light';
                btn.querySelector('i').className = 'bi bi-eye-slash-fill me-2 opacity-50';
            }
        });

        if (typeof erpTable !== 'undefined') {
            erpTable.filter('productTable', 'status', 'active');
            erpTable.filter('productTable', 'category', cat);
        }
    }

    function filterStatus(status) {
        // Update status buttons
        document.querySelectorAll('.status-btn').forEach(btn => {
            if (btn.dataset.status === status) {
                if (status === 'inactive') {
                    btn.className = 'btn text-start rounded-3 px-3 py-2 fw-semibold status-btn btn-warning text-dark';
                    btn.querySelector('i').className = 'bi bi-eye-slash-fill me-2 text-dark';
                } else {
                    btn.className = 'btn text-start rounded-3 px-3 py-2 fw-semibold status-btn btn-success text-white';
                    btn.querySelector('i').className = 'bi bi-check-circle-fill me-2 text-white';
                }
            } else {
                btn.className = 'btn text-start rounded-3 px-3 py-2 fw-semibold status-btn btn-light bg-transparent text-secondary hover-bg-light';
                if (btn.dataset.status === 'inactive') {
                    btn.querySelector('i').className = 'bi bi-eye-slash-fill me-2 opacity-50';
                } else {
                    btn.querySelector('i').className = 'bi bi-check-circle-fill me-2 opacity-50';
                }
            }
        });

        // Reset category buttons visual
        if (status === 'inactive') {
            document.querySelectorAll('.category-btn').forEach(btn => {
                btn.className = 'btn text-start rounded-3 px-3 py-2 fw-semibold category-btn btn-light bg-transparent text-secondary hover-bg-light';
                btn.querySelector('i').classList.remove('opacity-100');
                btn.querySelector('i').classList.add('opacity-50');
            });
        }

        if (typeof erpTable !== 'undefined') {
            erpTable.filter('productTable', 'status', status);
            if (status === 'inactive') {
                erpTable.filter('productTable', 'category', '');
            }
        }
    }
    // ─── City Selection ──────────────────────────────────────
    function selectCity(cityId) {
        const url = new URL(window.location);
        url.searchParams.set('city_id', cityId);
        url.searchParams.delete('group_no');
        window.location.href = url.href;
    }


    // ─── Group Selection ─────────────────────────────────────
    function selectGroup(groupNo) {
        currentGroupNo = groupNo;
        const url = new URL(window.location);
        if (groupNo) url.searchParams.set('group_no', groupNo);
        else url.searchParams.delete('group_no');
        window.history.replaceState({}, '', url);

        document.querySelectorAll('#groupTabs .btn').forEach(tab => {
            if (tab.dataset.group == groupNo) {
                tab.className = 'btn btn-sm rounded-pill px-4 fw-semibold btn-dark shadow-sm';
            } else {
                tab.className = 'btn btn-sm rounded-pill px-4 fw-semibold btn-outline-secondary border-0 bg-white shadow-sm';
            }
        });

        if (typeof erpTable !== 'undefined') {
            erpTable.filter('productTable', 'group_no', groupNo || '');
        }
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
                                <i class="bi bi-tag text-primary"></i> Finish: <strong>${req.finish || 'Standard'}</strong> &bull; Type: <span class="badge ${req.product_type === 'Premium' ? 'bg-warning text-dark' : 'bg-light text-dark border'}">${req.product_type || 'Standard'}</span><br>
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
                                ${req.city_name} &bull; ₹${parseFloat(req.rate).toLocaleString('en-IN')} &bull; <span class="badge ${req.product_type === 'Premium' ? 'bg-warning text-dark' : 'bg-light text-dark border'}" style="font-size: 0.65rem">${req.product_type || 'Standard'}</span>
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
    const selectedProductsMap = new Map();

    function handleProductSelection(cb) {
        const id = cb.value;
        if (cb.checked) {
            const tr = cb.closest('tr');
            if (tr) {
                const nameEl = tr.querySelector('.edit-name-val');
                const categoryEl = tr.querySelector('.edit-cat-val');
                const finishEl = tr.querySelector('.edit-finish-val');
                const rateStr = tr.querySelector('.raw-rate')?.textContent || '0';
                const discountEl = tr.querySelector('.edit-disc-val');
                const statusEl = tr.querySelector('.edit-status-val');

                selectedProductsMap.set(id, {
                    id: id,
                    name: nameEl ? nameEl.textContent.trim() : '',
                    category: categoryEl ? categoryEl.textContent.trim().toLowerCase() : 'room',
                    finish: finishEl ? finishEl.textContent.trim() : '',
                    rate: parseFloat(rateStr.replace(/,/g, '')) || 0,
                    discount: discountEl ? parseFloat(discountEl.textContent.trim().replace('%', '')) || 0 : 0,
                    status: statusEl ? statusEl.textContent.trim().toLowerCase() : 'inactive'
                });
            }
        } else {
            selectedProductsMap.delete(id);
        }
        updateBulkButtons();
    }

    function toggleSelectAll(checkbox) {
        if (!checkbox.checked) {
            // If user unchecks the global header checkbox, clear ALL selections including off-page items
            selectedProductsMap.clear();
            document.querySelectorAll('.product-check').forEach(cb => {
                cb.checked = false;
            });
        } else {
            // Select only current page items
            document.querySelectorAll('.product-check').forEach(cb => {
                if (!cb.checked) {
                    cb.checked = true;
                    handleProductSelection(cb);
                }
            });
        }
        updateBulkButtons();
    }

    function updateBulkButtons() {
        const container = document.getElementById('bulkActionsContainer');
        const countText = document.getElementById('selectionCountText');
        const activateBtn = document.getElementById('bulkActivateBtn');
        const deactivateBtn = document.getElementById('bulkDeactivateBtn');
        const editBtn = document.getElementById('btnBulkEdit');

        const count = selectedProductsMap.size;
        const hasChecked = count > 0;

        if (hasChecked) {
            container.style.setProperty('display', 'flex', 'important');
            countText.textContent = `${count} item${count > 1 ? 's' : ''} selected`;
        } else {
            container.style.setProperty('display', 'none', 'important');
        }

        if (activateBtn) activateBtn.style.display = hasChecked ? 'inline-flex' : 'none';
        if (deactivateBtn) deactivateBtn.style.display = hasChecked ? 'inline-flex' : 'none';
        if (editBtn) editBtn.style.display = hasChecked ? 'inline-flex' : 'none';
    }

    // Restore selections when table is reloaded via AJAX
    document.addEventListener('erpTableLoaded', function (e) {
        if (e.detail.id === 'productTable') {
            document.querySelectorAll('.product-check').forEach(cb => {
                if (selectedProductsMap.has(cb.value)) {
                    cb.checked = true;
                }
            });
        }
    });

    function openBulkEditModal() {
        const selDiv = document.getElementById('bulkEditGroupSelectors');
        if (selDiv) selDiv.style.display = 'none';

        if (selectedProductsMap.size === 0) return;

        const tbody = document.getElementById('bulkEditTbody');
        tbody.innerHTML = '';

        selectedProductsMap.forEach(p => {
            appendBulkEditRow(tbody, p.id, p.name, p.category, p.finish, p.rate, p.discount, p.status);
        });

        const modal = new bootstrap.Modal(document.getElementById('bulkEditModal'));
        modal.show();
    }

    function openBulkEditGroupModal() {
        if (!currentGroupNo) return;
        const selDiv = document.getElementById('bulkEditGroupSelectors');
        if (selDiv) selDiv.style.display = 'none';

        // Fetch ALL products for this group
        const btn = document.querySelector('#priceListActions button');
        const origText = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> Loading...';
        btn.disabled = true;

        fetch(BASE + `/api/products/list?group_no=${currentGroupNo}&limit=1000`)
            .then(res => res.json())
            .then(data => {
                btn.innerHTML = origText;
                btn.disabled = false;

                const tbody = document.getElementById('bulkEditTbody');
                tbody.innerHTML = '';

                // data.rows contains rendered HTML because we changed the API!
                // Wait, if it contains rendered HTML, we don't have the structured JSON.
                // But we CAN extract the data from the rendered HTML using a temporary div.
                const tempDiv = document.createElement('tbody');
                tempDiv.innerHTML = data.rows || '';

                const rows = tempDiv.querySelectorAll('tr');
                if (rows.length === 0) {
                    alert('No products found in this group.');
                    return;
                }

                rows.forEach(tr => {
                    const id = tr.getAttribute('data-id');
                    if (!id) return;

                    const nameEl = tr.querySelector('.edit-name-val');
                    const categoryEl = tr.querySelector('.edit-cat-val');
                    const finishEl = tr.querySelector('.edit-finish-val');
                    const rateStr = tr.querySelector('.raw-rate')?.textContent || '0';
                    const discountEl = tr.querySelector('.edit-disc-val');
                    const statusEl = tr.querySelector('.edit-status-val');

                    const name = nameEl ? nameEl.textContent.trim() : '';
                    const category = categoryEl ? categoryEl.textContent.trim().toLowerCase() : 'room';
                    const finish = finishEl ? finishEl.textContent.trim() : '';
                    const rate = parseFloat(rateStr.replace(/,/g, '')) || 0;
                    const discountStr = discountEl ? discountEl.textContent.trim().replace('%', '') : '0';
                    const discount = parseFloat(discountStr) || 0;
                    const status = statusEl ? statusEl.textContent.trim().toLowerCase() : 'inactive';

                    appendBulkEditRow(tbody, id, name, category, finish, rate, discount, status);
                });

                const modal = new bootstrap.Modal(document.getElementById('bulkEditModal'));
                modal.show();
            })
            .catch(err => {
                btn.innerHTML = origText;
                btn.disabled = false;
                alert('Failed to load products for editing.');
            });
    }

    function appendBulkEditRow(tbody, id, name, category, finish, rate, discount, status) {
        const rowStr = `
            <tr data-edit-id="${id}">
                <td>
                    <input type="text" class="form-control form-control-sm edit-name" value="${name}" required>
                </td>
                <td>
                    <select class="form-select form-select-sm edit-category" required>
                        <option value="room" ${category === 'room' ? 'selected' : ''}>Room</option>
                        <option value="service" ${category === 'service' ? 'selected' : ''}>Service</option>
                        <option value="hardware" ${category === 'hardware' ? 'selected' : ''}>Hardware</option>
                    </select>
                </td>
                <td><input type="text" class="form-control form-control-sm edit-finish" value="${finish === '—' ? '' : finish}"></td>
                <td><input type="number" class="form-control form-control-sm edit-rate" step="0.01" value="${rate}" required></td>
                <td><input type="number" class="form-control form-control-sm edit-discount" step="1" value="${discount}"></td>
                <td>
                    <select class="form-select form-select-sm edit-status" required>
                        <option value="active" ${status === 'active' ? 'selected' : ''}>Active</option>
                        <option value="inactive" ${status === 'inactive' ? 'selected' : ''}>Inactive</option>
                    </select>
                </td>
            </tr>
        `;
        tbody.insertAdjacentHTML('beforeend', rowStr);
    }

    function updateBulkEditGroupOptions() {
        const cityId = document.getElementById('bulkEditCityId').value;
        const groupSelect = document.getElementById('bulkEditGroupNo');

        Array.from(groupSelect.options).forEach(opt => {
            if (!opt.value) return;
            if (opt.dataset.city == cityId) {
                opt.style.display = '';
            } else {
                opt.style.display = 'none';
            }
        });
        groupSelect.value = '';
    }

    function openBulkEditGroupSelectionModal() {
        const selDiv = document.getElementById('bulkEditGroupSelectors');
        if (selDiv) selDiv.style.display = 'flex';

        const cityDropdown = document.getElementById('bulkEditCityId');
        if (currentCityId) cityDropdown.value = currentCityId;

        updateBulkEditGroupOptions();

        const groupDropdown = document.getElementById('bulkEditGroupNo');
        if (currentGroupNo) {
            groupDropdown.value = currentGroupNo;
        } else {
            groupDropdown.value = '';
        }

        const tbody = document.getElementById('bulkEditTbody');
        if (currentGroupNo) {
            fetchBulkEditGroupProducts();
        } else {
            tbody.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-4">Select a city and group to load products</td></tr>`;
        }

        const modal = new bootstrap.Modal(document.getElementById('bulkEditModal'));
        modal.show();
    }

    function fetchBulkEditGroupProducts() {
        const groupNo = document.getElementById('bulkEditGroupNo').value;
        if (!groupNo) {
            alert('Please select a group.');
            return;
        }

        const tbody = document.getElementById('bulkEditTbody');
        tbody.innerHTML = `<tr><td colspan="6" class="text-center text-primary py-4"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</td></tr>`;

        fetch(BASE + '/api/products/list?group_no=' + groupNo + '&limit=1000')
            .then(res => res.json())
            .then(data => {
                tbody.innerHTML = '';

                const tempDiv = document.createElement('tbody');
                tempDiv.innerHTML = data.rows || '';

                const rows = tempDiv.querySelectorAll('tr');
                if (rows.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">No products found in this group.</td></tr>`;
                    return;
                }

                rows.forEach(tr => {
                    const id = tr.getAttribute('data-id');
                    if (!id) return;

                    const nameEl = tr.querySelector('.edit-name-val');
                    const categoryEl = tr.querySelector('.edit-cat-val');
                    const finishEl = tr.querySelector('.edit-finish-val');
                    const rateStr = tr.querySelector('.raw-rate')?.textContent || '0';
                    const discountEl = tr.querySelector('.edit-disc-val');
                    const statusEl = tr.querySelector('.edit-status-val');

                    const name = nameEl ? nameEl.textContent.trim() : '';
                    const category = categoryEl ? categoryEl.textContent.trim().toLowerCase() : 'room';
                    const finish = finishEl ? finishEl.textContent.trim() : '';
                    const rate = parseFloat(rateStr.replace(/,/g, '')) || 0;
                    const discountStr = discountEl ? discountEl.textContent.trim().replace('%', '') : '0';
                    const discount = parseFloat(discountStr) || 0;
                    const status = statusEl ? statusEl.textContent.trim().toLowerCase() : 'inactive';

                    appendBulkEditRow(tbody, id, name, category, finish, rate, discount, status);
                });
            })
            .catch(err => {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">Failed to load products.</td></tr>`;
            });
    }

    function submitBulkEdit() {
        const rows = document.querySelectorAll('#bulkEditTbody tr');
        if (rows.length === 0) return;

        const products = [];
        let isValid = true;

        rows.forEach(tr => {
            const id = tr.getAttribute('data-edit-id');
            const name = tr.querySelector('.edit-name').value.trim();
            const category = tr.querySelector('.edit-category').value;
            const finish = tr.querySelector('.edit-finish').value.trim();
            const rate = parseFloat(tr.querySelector('.edit-rate').value);
            const discount = parseFloat(tr.querySelector('.edit-discount').value) || 0;
            const status = tr.querySelector('.edit-status').value;

            if (!name || isNaN(rate)) {
                isValid = false;
                tr.classList.add('table-danger');
            } else {
                tr.classList.remove('table-danger');
                products.push({ id, name, category, finish, rate, discount, status });
            }
        });

        if (!isValid) {
            alert('Please fill out all required fields (Name and Rate) correctly.');
            return;
        }

        const btn = document.getElementById('bulkEditSubmitBtn');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...';
        btn.disabled = true;

        fetch(BASE + '/api/products/bulk-edit', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `products=${encodeURIComponent(JSON.stringify(products))}`
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(`Successfully updated ${data.count} products!`);
                    window.location.reload();
                } else {
                    alert('Error: ' + (data.message || 'Operation failed'));
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            })
            .catch(err => {
                alert('An error occurred while saving.');
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
    }

    function bulkAction(status) {
        if (selectedProductsMap.size === 0) return;
        const ids = Array.from(selectedProductsMap.keys());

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
                                        <div class="mt-2 text-start">
                                            <button class="btn btn-link p-0 text-decoration-none" style="font-size: 0.8rem; font-weight: 500;" data-bs-toggle="collapse" data-bs-target="#diff-${log.id}" aria-expanded="false">
                                                <i class="bi bi-chevron-down me-1"></i>View Changes
                                            </button>
                                        </div>
                                        <div class="collapse" id="diff-${log.id}">
                                            <div class="log-diff mt-2 p-2 rounded" style="background: rgba(0,0,0,0.02); border: 1px solid #e2e8f0; font-size: 0.8rem;">
                                                ${log.diff.map(d => `
                                                    <div class="log-diff-item d-flex align-items-center mb-1">
                                                        <span class="log-diff-label fw-semibold" style="width: 80px;">${d.field}:</span>
                                                        <span class="log-diff-old text-decoration-line-through text-muted ms-2">${d.old || 'none'}</span>
                                                        <i class="bi bi-arrow-right text-muted mx-2"></i>
                                                        <span class="log-diff-new text-success fw-medium">${d.new || 'none'}</span>
                                                    </div>
                                                `).join('')}
                                            </div>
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