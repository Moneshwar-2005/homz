<?php

/**
 * ERP v2 Estimate Form
 * Refactored for modularity. Total lines reduced by ~90%!
 */

// Note: $estimate, $project, $items are passed from Controller
$estimate_id = $estimate['id'] ?? null;
// In ERP v2, $project is passed. Staging uses $customer. Adapter:
$customer = $project ?? [];
$isEdit = !empty($estimate_id);
?>

<input type="hidden" id="created_at_global" value="<?= $estimate['created_at'] ?? date('Y-m-d') ?>">
<input type="hidden" id="estimateId" name="estimate_id" value="<?= $estimate['id'] ?? '' ?>">
<input type="hidden" id="projectIdInput" value="<?= $project['id'] ?? '' ?>">
<!-- Option / Duplicate Context -->
<input type="hidden" name="is_option" value="<?= !empty($is_option) ? '1' : '0' ?>">
<input type="hidden" name="source_reference" value="<?= $source_reference ?? '' ?>">

<!-- City and Branch are used for product search and filtering -->
<input type="hidden" id="city" value="<?= $project['city_id'] ?? '' ?>">
<input type="hidden" id="group_id" value="<?= $price_group_id ?? '' ?>">

<style>
    .progressbar {
        display: flex;
        justify-content: space-between;
        list-style: none;
        padding: 0;
        margin: 20px 0;
        position: relative;
    }

    .progressbar li {
        position: relative;
        flex: 1;
        text-align: center;
        font-weight: 600;
        color: #ddd;
    }

    .progressbar li::before {
        content: "";
        width: 30px;
        height: 30px;
        line-height: 30px;
        border: 2px solid #ddd;
        display: block;
        text-align: center;
        margin: 0 auto 10px auto;
        border-radius: 50%;
        background-color: #fff;
        position: relative;
        z-index: 2;
    }

    .progressbar li.active {
        color: #212529;
    }

    .progressbar li.active::before {
        border-color: #212529;
        background-color: #212529;
    }

    .progressbar li.completed {
        color: #198754;
    }

    .progressbar li.completed::before {
        content: "✓";
        border-color: #198754;
        background-color: #198754;
        color: white;
    }

    .progressbar li::after {
        content: "";
        position: absolute;
        width: 100%;
        height: 2px;
        background-color: #ddd;
        top: 15px;
        left: -50%;
        z-index: 1;
    }

    .progressbar li:first-child::after {
        content: none;
    }

    .progressbar li.active::after,
    .progressbar li.completed::after {
        background-color: #198754;
    }

    #previewContainer .card {
        border-radius: 12px;
        border: 1px solid #e5e5e5;
    }

    #previewContainer h5 {
        font-weight: bold;
        border-bottom: 1px solid #ddd;
        padding-bottom: 8px;
        margin-bottom: 12px;
    }

    #previewContainer h6 {
        margin-top: 15px;
        font-weight: 600;
    }

    .accordion-button:not(.collapsed) {
        color: #fff;
        background-color: #6c757d;
    }

    .accordion-button {
        color: #fff;
        background-color: #6c757d;
        margin: 2px;
    }

    /* Global Compact & Modern Styles */
    .card {
        border: none;
        border-radius: 8px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
        margin-bottom: 12px !important;
    }

    .card-header {
        background-color: #f8f9fa;
        border-bottom: 1px solid #e9ecef;
        padding: 10px 16px;
        font-weight: 700;
        color: #495057;
        font-size: 0.95rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .card-body {
        padding: 12px;
    }

    .card-footer {
        padding: 8px 16px;
        background-color: #fff;
        border-top: 1px solid #f1f3f5;
    }

    .form-control,
    .form-select {
        border-radius: 6px;
        padding: 8px 12px;
        font-size: 0.9rem;
    }

    .form-control:focus {
        box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.15);
        border-color: #86b7fe;
    }

    #productSearchList {
        max-height: 350px;
        overflow-y: auto;
        border: 1px solid #dee2e6;
        border-radius: 6px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .list-group-item {
        padding: 10px 14px;
    }

    /* Compact Modern Table */
    .table-modern {
        width: 100%;
        border-collapse: collapse;
    }

    .table-modern th {
        background-color: #f1f3f5;
        color: #5c5f62;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.7rem;
        letter-spacing: 0.5px;
        padding: 10px 12px;
        border-bottom: 2px solid #dee2e6;
    }

    .table-modern td {
        vertical-align: middle;
        padding: 10px 12px;
        border-bottom: 1px solid #f1f3f5;
        background: #fff;
    }

    .table-modern tr:last-child td {
        border-bottom: none;
    }

    .table-modern tbody tr:hover td {
        background-color: #f8f9fa;
    }

    .prod-details {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .prod-name {
        font-weight: 700;
        color: #212529;
        font-size: 0.9rem;
        line-height: 1.2;
    }

    .prod-desc {
        font-size: 0.8rem;
        color: #868e96;
        display: -webkit-box;
        -webkit-line-clamp: 1;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .prod-meta {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        margin-top: 2px;
    }

    .prod-badge {
        background-color: #f1f3f5;
        color: #495057;
        padding: 2px 6px;
        border-radius: 4px;
        font-weight: 600;
        font-size: 0.65rem;
        border: 1px solid #dee2e6;
    }

    .prod-note {
        font-size: 0.75rem;
        color: #e67700;
        background: #fff9db;
        padding: 1px 5px;
        border-radius: 4px;
        border: 1px solid #fff3bf;
        display: inline-flex;
        align-items: center;
        gap: 3px;
    }

    .prod-measure {
        font-size: 0.85rem;
        color: #495057;
        font-weight: 600;
    }

    .prod-dim {
        font-family: 'Consolas', monospace;
        color: #868e96;
        font-size: 0.75rem;
        padding: 1px 4px;
        border-radius: 3px;
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        display: inline-block;
        margin-top: 2px;
    }

    .room-card.dragging {
        opacity: 0.5;
        background: #e9ecef;
        border: 2px dashed #adb5bd;
    }

    .handle {
        cursor: grab;
        margin-right: 8px;
        font-size: 1.1rem;
        color: #adb5bd;
        transition: color 0.15s;
    }

    .handle:hover {
        color: #495057;
    }

    /* Master-Detail Styles */
    /* .room-card { display: none; } Removed to allow list view */

    .room-card {
        transition: all 0.3s ease;
        border: 1px solid rgba(0, 0, 0, 0.125);
    }

    .room-card.active {
        border-color: #198754;
        box-shadow: 0 0 0 0.25rem rgba(25, 135, 84, 0.15);
        animation: highlightPulse 2s;
    }

    @keyframes highlightPulse {
        0% {
            box-shadow: 0 0 0 0 rgba(25, 135, 84, 0.4);
        }

        70% {
            box-shadow: 0 0 0 10px rgba(25, 135, 84, 0);
        }

        100% {
            box-shadow: 0 0 0 0 rgba(25, 135, 84, 0);
        }
    }

    .room-nav-item {
        cursor: pointer;
        border-radius: 6px;
        margin-bottom: 4px;
        padding: 10px 14px;
        color: #495057;
        font-weight: 500;
        transition: all 0.2s;
        border: 1px solid transparent;
    }

    .room-nav-item:hover {
        background-color: #f8f9fa;
        color: #212529;
    }

    .room-nav-item.active {
        background-color: #e7f5ff;
        color: #1c7ed6;
        font-weight: 700;
        border-color: #d0ebff;
    }

    .room-nav-header {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #adb5bd;
        padding: 8px 0;
        margin-top: 12px;
        border-bottom: 1px solid #f1f3f5;
    }

    /* Scroll Margin for Header Offset */
    .floor-accordion-item {
        scroll-margin-top: 20px;
    }

    .room-card {
        scroll-margin-top: 20px;
    }
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
    }

    .prod-price-box {
        text-align: right;
        line-height: 1.2;
    }

    .prod-final-price {
        font-weight: 700;
        color: #198754;
        font-size: 1rem;
    }

    .prod-old-price {
        text-decoration: line-through;
        color: #adb5bd;
        font-size: 0.75rem;
        margin-right: 4px;
    }

    .prod-rate-info {
        font-size: 0.7rem;
        color: #adb5bd;
    }

    .action-btn {
        width: 30px;
        height: 30px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
        transition: all 0.15s;
        border: none;
        cursor: pointer;
    }

    .btn-edit {
        background-color: #fff9db;
        color: #f08c00;
    }

    .btn-edit:hover {
        background-color: #fff3bf;
        color: #e67700;
        transform: translateY(-1px);
    }

    .btn-delete {
        background-color: #fff5f5;
        color: #fa5252;
    }

    .btn-delete:hover {
        background-color: #ffe3e3;
        color: #e03131;
        transform: translateY(-1px);
    }

    .prod-meta {
        display: flex;
        gap: 10px;
        font-size: 0.8rem;
        color: #adb5bd;
        margin-top: 4px;
    }

    .prod-badge {
        background-color: #e9ecef;
        color: #495057;
        padding: 2px 6px;
        border-radius: 4px;
        font-weight: 600;
        font-size: 0.7rem;
    }

    .prod-measure {
        font-size: 0.9rem;
        color: #495057;
        font-weight: 500;
    }

    .prod-dim {
        font-family: monospace;
        color: #6c757d;
        font-size: 0.8rem;
        display: block;
    }

    .prod-price-box {
        text-align: right;
    }

    .prod-final-price {
        font-weight: 700;
        color: #198754;
        font-size: 1.1rem;
    }

    .prod-old-price {
        text-decoration: line-through;
        color: #adb5bd;
        font-size: 0.8rem;
        margin-right: 4px;
    }

    .prod-rate-info {
        font-size: 0.75rem;
        color: #adb5bd;
        margin-top: 2px;
    }

    .action-btn {
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        transition: all 0.2s;
    }

    .btn-edit {
        background-color: #fff3cd;
        color: #856404;
        border: none;
    }

    .btn-edit:hover {
        background-color: #ffeeba;
        transform: translateY(-1px);
    }

    .btn-delete {
        background-color: #f8d7da;
        color: #721c24;
        border: none;
    }

    .btn-delete:hover {
        background-color: #f5c6cb;
        transform: translateY(-1px);
    }

    /* Sidebar Accordion Styling */
    #sidebarAccordion .accordion-item {
        background: transparent;
    }

    #sidebarAccordion .accordion-button {
        font-size: 0.95rem;
        padding: 0.625rem 1rem;
        background-color: transparent;
        border: none;
        color: #212529;
        font-weight: 500;
        transition: all 0.2s ease;
    }

    #sidebarAccordion .accordion-button:hover {
        background-color: #f8f9fa;
    }

    #sidebarAccordion .accordion-button:not(.collapsed) {
        background-color: transparent;
        color: #212529;
        box-shadow: none;
    }

    #sidebarAccordion .accordion-button:focus {
        box-shadow: none;
        border-color: transparent;
        outline: none;
    }

    #sidebarAccordion .accordion-button::after {
        width: 0.875rem;
        height: 0.875rem;
        background-size: 0.875rem;
        margin-left: auto;
    }

    #sidebarAccordion .accordion-body {
        padding: 0;
        padding-top: 0.25rem;
        padding-bottom: 0.5rem;
    }

    /* Room Navigation Styling */
    .room-nav-header {
        font-size: 0.75rem;
        font-weight: 700;
        color: #6c757d;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 0.75rem 1rem 0.5rem 1rem;
        margin-top: 0.25rem;
    }

    .room-nav-item {
        font-size: 0.875rem;
        padding: 0.5rem 1rem;
        margin: 0.125rem 0.75rem;
        border-radius: 0.375rem;
        cursor: pointer;
        transition: all 0.2s;
        color: #495057;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .room-nav-item:hover {
        background-color: #f8f9fa;
        color: #212529;
    }

    .room-nav-item.active {
        background-color: #e7f1ff;
        color: #0d6efd;
        font-weight: 500;
    }

    /* Section Links */
    .section-link {
        transition: all 0.2s ease;
    }

    .section-link:hover {
        background-color: #f8f9fa !important;
        transform: translateX(2px);
    }

    .section-link.active {
        background-color: #414346 !important;
        color: #ffffff !important;
    }

    .section-link.active i {
        color: #ffffff !important;
    }

    /* Hide Scrollbar for Sidebar Navigation */
    .sidebar-card::-webkit-scrollbar {
        display: none;
    }

    .sidebar-card {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }
</style>

<div class="container-fluid">
    <div class="row g-4">
        <!-- LEFT SIDEBAR -->
        <div class="col-md-3 col-lg-2 sidebar-wrapper">
            <div class="card shadow-sm border-0 rounded-3 sidebar-card"
                style="top: 1.5rem; position: sticky; z-index:10; overflow: hidden; background-color: #ffffff;">
                <div class="card-body p-0">
                    <div class="pt-4 pb-2">
                        <h5 class="fw-bold px-4 mb-4 text-dark d-flex align-items-center gap-2 justify-content-between">
                            <span><i class="bi bi-calculator-fill"></i> Estimate</span>
                            <div class="d-flex gap-1">
                                <button class="btn btn-sm btn-light text-muted border-0" type="button"
                                    onclick="openActivityLog()" title="View Activity Log">
                                    <i class="bi bi-clock-history"></i>
                                </button>
                                <?php if ($is_locked): ?>
                                    <span class="badge bg-danger rounded-pill" title="This estimate is locked"><i
                                            class="bi bi-lock-fill"></i></span>
                                <?php endif; ?>
                            </div>
                        </h5>

                        <!-- Global Navigation -->
                        <div class="accordion accordion-flush" id="sidebarAccordion">
                            <!-- 0. Estimate Summary -->
                            <a href="#"
                                class="list-group-item list-group-item-action border-0 rounded mx-2 px-3 mb-2 section-link d-flex align-items-center active"
                                data-target="step0_summary" onclick="generateEstimateSummary()">
                                <i class="bi bi-calculator me-2 text-dark"></i> <span class="fw-medium">Estimate
                                    Summary</span>
                            </a>


                            <!-- 1. Estimate Configuration -->
                            <a href="#"
                                class="list-group-item list-group-item-action border-0 rounded mx-2 px-3 mb-2 section-link d-flex align-items-center"
                                data-target="step4_adjustments" onclick="generateEstimateSummary()">
                                <i class="bi bi-sliders me-2 text-success"></i> <span class="fw-medium">Estimate
                                    Configuration</span>
                            </a>

                            <!-- 2. Requests Navigation -->
                            <a href="#"
                                class="list-group-item list-group-item-action border-0 rounded mx-2 px-3 mb-2 section-link d-flex align-items-center"
                                data-target="step5_requests">
                                <i class="bi bi-chat-left-dots me-2 text-info"></i> <span class="fw-medium">Requests
                                    History</span>
                                <?php if (!empty($requests)): ?>
                                    <span class="badge bg-danger rounded-pill ms-auto">
                                        <?= count($requests) ?>
                                    </span>
                                <?php endif; ?>
                            </a>

                            <!-- 3. Rooms Section -->
                            <a href="#"
                                class="list-group-item list-group-item-action border-0 rounded mx-2 px-3 mb-2 section-link d-flex align-items-center"
                                data-target="step1_rooms" id="roomsSectionLink">
                                <i class="bi bi-door-open me-2 text-primary"></i>
                                <span class="fw-medium">Rooms</span>
                                <span class="badge bg-dark rounded-pill ms-auto" id="roomCountBadge">0</span>
                            </a>

                            <div id="roomNavWrapper" class="d-none px-3 mb-3">
                                <div id="roomNav" class="list-group list-group-flush border-start ms-4 ps-2"
                                    style="border-width: 2px !important;">
                                    <!-- Populated by JS: floors and rooms -->
                                </div>
                            </div>

                            <!-- 4. Hardware & Fixing -->
                            <a href="#"
                                class="list-group-item list-group-item-action border-0 rounded mx-2 px-3 mb-2 section-link d-flex align-items-center"
                                data-target="step2_hardware">
                                <i class="bi bi-tools me-2 text-secondary"></i> <span class="fw-medium">Hardware &
                                    Fixing</span>
                            </a>

                            <!-- 5. Other Services -->
                            <a href="#"
                                class="list-group-item list-group-item-action border-0 rounded mx-2 px-3 mb-2 section-link d-flex align-items-center"
                                data-target="step3_services">
                                <i class="bi bi-lightning-charge me-2 text-warning"></i> <span class="fw-medium">Other
                                    Services</span>
                            </a>
                        </div>



                        <div class="px-4 mb-4 mt-auto">
                            <div class="p-3 rounded-4 bg-light border border-dark border-opacity-10 mb-3 shadow-sm">
                                <h6 class="text-uppercase text-muted extra-small fw-bold mb-3 letter-spacing-1">Action
                                    Center</h6>

                                <div class="d-grid gap-2">
                                    <button type="button"
                                        class="btn btn-outline-danger w-100 py-2 fw-bold rounded-3 transition-all hover-lift"
                                        onclick="window.open('<?= BASE_PATH ?>/estimates/download/<?= $estimate['token'] ?? '' ?>', '_blank')">
                                        <i class="bi bi-file-earmark-pdf me-2"></i> PDF Report
                                    </button>

                                    <?php if (!$is_locked): ?>
                                        <button type="button"
                                            class="btn btn-primary w-100 py-3 fw-bold rounded-4 shadow-sm border-0 transition-all hover-lift btn-publish-main"
                                            onclick="handleFinalSubmit(false)"
                                            style="background: linear-gradient(135deg, #212529 0%, #343a40 100%);">
                                            <i class="bi bi-send-check-fill me-2"></i> Publish Quote
                                        </button>
                                    <?php else: ?>
                                        <?php if (($estimate['status'] ?? '') === 'booked' && in_array($estimate['qc_status'] ?? 'pending', ['pending', 'qc_rejected'])): ?>
                                            <button type="button" id="btnSendToQC"
                                                class="btn btn-warning w-100 py-3 fw-bold rounded-4 shadow-sm border-0 transition-all hover-lift mb-2"
                                                onclick="QCWorkflow.sendToQC()">
                                                <i class="bi bi-shield-check me-2"></i> Send to QC
                                            </button>
                                        <?php endif; ?>

                                        <div class="alert alert-warning py-2 small mb-0 border-0 shadow-sm text-center">
                                            <i class="bi bi-lock-fill me-1"></i> Finalized
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div
                                    class="mt-3 pt-3 border-top border-dark border-opacity-10 d-flex justify-content-between align-items-center">
                                    <div class="text-muted small">
                                        <i class="bi bi-cloud-check-fill me-1 text-success"></i> <span
                                            class="syncStatusTextSidebar">Synced</span>
                                    </div>
                                    <span class="badge bg-dark bg-opacity-10 text-dark rounded-pill px-2 py-1"
                                        style="font-size: 0.65rem;">
                                        <?= strtoupper($estimate['status'] ?? 'Draft') ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <style>
                            .extra-small {
                                font-size: 0.65rem;
                            }

                            .letter-spacing-1 {
                                letter-spacing: 1px;
                            }
                        </style>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT CONTENT -->
        <div class="col-md-9 col-lg-10">
            <div class="card shadow-sm border-0 rounded-3" style="min-height: calc(100vh - 3rem);">
                <div class="card-body p-5">
                    <div id="estimateTabsContent">
                        <form id="fiveStepForm" onsubmit="return false;">
                            <input type="hidden" name="estimate_id" id="estimateIdInput" value="<?= $estimate_id ?>">
                            <input type="hidden" name="project_id" id="projectIdInput"
                                value="<?= $project['id'] ?? '' ?>">
                            <input type="hidden" name="no_of_floors" id="no_of_floors"
                                value="<?= $estimate['no_of_floors'] ?? $project['floors'] ?? 1 ?>">
                            <input type="hidden" name="created_at" id="created_at"
                                value="<?= $estimate['created_at'] ?? date('Y-m-d') ?>">
                            <input type="hidden" name="proposal_date" id="proposal_date"
                                value="<?= $estimate['proposal_date'] ?? date('Y-m-d') ?>">
                            <input type="hidden" name="expiry_date" id="expiry_date"
                                value="<?= $estimate['expiry_date'] ?? date('Y-m-d', strtotime('+30 days')) ?>">
                            <input type="hidden" name="additional_discount" id="additional_discount"
                                value="<?= $estimate['additional_discount'] ?? 10 ?>">
                            <input type="hidden" name="special_discount" id="special_discount"
                                value="<?= $estimate['special_discount'] ?? 2 ?>">
                            <input type="hidden" name="branch_additional_discount" id="branch_additional_discount"
                                value="<?= $estimate['branch_additional_discount'] ?? 0 ?>">
                            <input type="hidden" name="rm_additional_discount" id="rm_additional_discount"
                                value="<?= $estimate['rm_additional_discount'] ?? 0 ?>">
                            <input type="hidden" name="festive_discount" id="festive_discount"
                                value="<?= $estimate['festive_discount'] ?? 0 ?>">

                            <input type="hidden" name="gst_percentage" id="gst_percentage"
                                value="<?= $estimate['gst_percentage'] ?? 18 ?>">

                            <!-- Tab 1: Estimate Summary (Side Entry) -->
                            <div id="step0_summary" class="content-section">
                                <div class="d-flex align-items-center justify-content-between mb-4 pb-2 border-bottom">
                                    <h3 class="fw-bold m-0 text-dark"><i class="bi bi-calculator text-dark me-2"></i>
                                        Estimate Summary</h3>
                                </div>
                                <div id="estimateSummaryContainer">
                                    <div class="text-center py-5 text-muted">
                                        <div class="spinner-border text-dark" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                        <p class="mt-3">Analyzing totals...</p>
                                    </div>
                                </div>
                            </div>



                            <div id="contentArea">
                                <!-- Step 1: Rooms -->
                                <div id="step1_rooms" class="content-section">
                                    <div id="floorsContainerRooms"></div>
                                    <div id="roomEmptyState" class="text-center py-5 text-muted">
                                        <div class="mb-3">
                                            <i
                                                class="bi bi-layout-text-window-reverse display-1 text-secondary opacity-25"></i>
                                        </div>
                                        <h4 class="fw-light text-secondary">Ready to Estimate?</h4>
                                        <p class="small text-muted">Select a room from the sidebar or add a new one
                                            to get
                                            started.</p>
                                    </div>
                                </div>

                                <div id="step2_hardware" class="content-section d-none">
                                    <div
                                        class="d-flex align-items-center justify-content-between mb-4 pb-2 border-bottom">
                                        <h3 class="fw-bold m-0 text-dark"><i
                                                class="bi bi-tools text-secondary me-2"></i>
                                            Hardware & Fixing</h3>
                                    </div>
                                    <div id="floorsContainerHardware"></div>
                                </div>

                                <div id="step3_services" class="content-section d-none">
                                    <div
                                        class="d-flex align-items-center justify-content-between mb-4 pb-2 border-bottom">
                                        <h3 class="fw-bold m-0 text-dark"><i
                                                class="bi bi-lightning-charge text-warning me-2"></i> Other Services
                                        </h3>
                                    </div>
                                    <div id="floorsContainerServices"></div>
                                </div>

                                <div id="step4_adjustments" class="content-section d-none">
                                    <div
                                        class="d-flex align-items-center justify-content-between mb-4 pb-2 border-bottom">
                                        <h3 class="fw-bold m-0 text-dark"><i
                                                class="bi bi-sliders text-success me-2"></i> Estimate Configuration</h3>
                                    </div>
                                    <div id="estimatesCostContainer">
                                        <div class="text-center py-5 text-muted">
                                            <div class="spinner-border text-dark" role="status">
                                                <span class="visually-hidden">Loading...</span>
                                            </div>
                                            <p class="mt-3">Analyzing configuration...</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Step 5: Requests -->
                                <div id="step5_requests" class="content-section d-none">
                                    <div
                                        class="d-flex align-items-center justify-content-between mb-4 pb-2 border-bottom">
                                        <h3 class="fw-bold m-0 text-dark"><i
                                                class="bi bi-chat-left-dots text-info me-2"></i> Requests History</h3>
                                    </div>

                                    <?php if (empty($requests)): ?>
                                        <div class="text-center py-5 text-muted">
                                            <i class="bi bi-inbox display-1 opacity-25"></i>
                                            <p class="mt-3">No requests have been raised for this estimate yet.</p>
                                        </div>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-hover align-middle custom-table">
                                                <thead class="bg-light">
                                                    <tr>
                                                        <th>Type</th>
                                                        <th>Reason</th>
                                                        <th>Final Cost</th>
                                                        <th>Status</th>
                                                        <th>Raised By</th>
                                                        <th>Date</th>
                                                        <th class="text-end">Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($requests as $req): ?>
                                                        <tr>
                                                            <td>
                                                                <div class="fw-bold text-dark" style="font-size: 0.85rem;">
                                                                    <?= ucfirst(str_replace(['_discount', '_'], ['', ' '], htmlspecialchars($req['request_type']))) ?>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <div class="text-wrap" style="max-width: 300px;">
                                                                    <small
                                                                        class="text-muted"><?= nl2br(htmlspecialchars($req['reason'] ?? '-')) ?></small>
                                                                </div>
                                                            </td>
                                                            <td class="fw-medium">
                                                                ₹<?= number_format((float) ($req['final_cost'] ?? 0), 2) ?></td>
                                                            <td>
                                                                <?php
                                                                $status = $req['request_status'];
                                                                $badgeCls = match ($status) {
                                                                    'pending' => 'warning',
                                                                    'approved' => 'success',
                                                                    'rejected' => 'danger',
                                                                    default => 'secondary'
                                                                };
                                                                ?>
                                                                <span
                                                                    class="badge bg-<?= $badgeCls ?> bg-opacity-10 text-<?= $badgeCls ?> border border-<?= $badgeCls ?> border-opacity-25 rounded-pill px-3">
                                                                    <?= ucfirst($status) ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <small
                                                                    class="fw-medium text-muted"><?= htmlspecialchars($req['created_by_name'] ?? '-') ?></small>
                                                            </td>
                                                            <td class="small text-muted">
                                                                <?= isset($req['created_at']) ? date('d M Y', strtotime($req['created_at'])) : '-' ?>
                                                            </td>
                                                            <td class="text-end">
                                                                <?php if ($status === 'pending' && ($req['created_by'] == Auth::user()->employee_id || Auth::user()->role === 'Superadmin')): ?>
                                                                    <div class="btn-group">
                                                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                                                            onclick='editRequest(<?= json_encode($req) ?>)'
                                                                            title="Edit">
                                                                            <i class="bi bi-pencil"></i>
                                                                        </button>
                                                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                                            onclick="deleteRequest(<?= $req['id'] ?>)"
                                                                            title="Delete">
                                                                            <i class="bi bi-trash"></i>
                                                                        </button>
                                                                    </div>
                                                                <?php endif; ?>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>

                    </div>




                </div>
            </div>
        </div>
    </div>
</div>
</div>

<?php include __DIR__ . '/modals.php'; ?>
<?php include __DIR__ . '/view-modals.php'; ?>

<script>
    // Inject PHP data into JS scope
    window.BASE_URL = "<?= BASE_PATH ?>";
    window.ESTIMATE_DATA = <?= json_encode($estimate ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    window.ESTIMATE_ITEMS = <?= json_encode(array_values($items ?? []), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    window.FLOOR_NAMES = <?= json_encode(array_values($floor_names ?? []), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    window.PRICE_GROUP_ID = "<?= $price_group_id ?? '' ?>";
    window.IS_LOCKED = <?= $is_locked ? 'true' : 'false' ?>;
    window.PROJECT_COMPLIMENTARIES_DETAILS = <?= json_encode($projectComplimentariesDetails ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>

<!-- Modular JS Components -->
<script src="<?= BASE_PATH ?>/public/js/modules/estimate-utils.js?v=<?= time() ?>"></script>
<script src="<?= BASE_PATH ?>/public/js/modules/estimate-api.js?v=<?= time() ?>"></script>
<script src="<?= BASE_PATH ?>/public/js/modules/estimate-rows.js?v=<?= time() ?>"></script>
<script src="<?= BASE_PATH ?>/public/js/modules/estimate-ui.js?v=<?= time() ?>"></script>

<!-- Main Initialization -->
<script src="<?= BASE_PATH ?>/public/js/estimate-form.js?v=<?= time() ?>"></script>