<?php
// Calculate active estimates for badge
$activeEstimates = 0;
foreach ($estimates as $e) {
    if ($e['status'] == 'active' || $e['status'] == 'booked') {
        $activeEstimates++;
    }
}

// Check if project is booked for tab visibility
$isBooked = ($project['status'] === 'booked') || (!empty($project['booking_date']) && $project['booking_date'] !== '0000-00-00');

// Calculate current project budget context
$currentEstimate = current(array_filter($estimates, fn($e) => !empty($e['is_current']))) ?: current(array_filter($estimates, fn($e) => in_array($e['status'], ['active', 'booked', 'registered']))) ?: ($estimates[0] ?? null);
$totalBudget = $currentEstimate ? (float) $currentEstimate['project_cost'] : 0;
?>

<?php
$breadcrumb = [
    'title' => 'Project Details',
    'items' => [
        ['label' => 'Projects', 'link' => BASE_PATH . '/projects'],
        ['label' => $project['name']]
    ],
    'buttons' => [
        [
            'label' => 'Edit Project',
            'icon' => 'bi bi-pencil',
            'onclick' => "editProject('" . $project['token'] . "')",
            'class' => 'btn-action'
        ]
    ]
];
include __DIR__ . '/../../components/breadcrumb.php';
?>

<section class="section dashboard">
    <div class="row g-4">

        <!-- Left Sidebar (Header + Nav + Roadmap + Info) -->
        <div class="col-lg-2">
            <div class="card border-0 shadow-sm " style="z-index: 9;">
                <div class="card-body p-4">

                    <!-- Project Header Section -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h4 class="fw-bold text-dark mb-0"><?= $project['name'] ?></h4>
                            <button class="btn btn-sm btn-outline-light text-dark p-1 border-0 custom-hover-bg"
                                style="margin-top: -5px; margin-right: -5px;"
                                onclick="editProject('<?= $project['token'] ?>')" title="Edit Project">
                                <i class="bi bi-pencil"></i>
                            </button>
                        </div>


                        <div class="mb-3">
                            <span
                                class="badge bg-<?= $project['status'] === 'active' ? 'success' : ($project['status'] === 'booked' ? 'primary' : ($project['status'] === 'completed' ? 'success' : 'secondary')) ?> rounded-pill px-3 py-1">
                                <?= ucfirst($project['status']) ?>
                            </span>
                        </div>

                        <?php if ($project['status'] === 'completed'): ?>
                            <div
                                class="alert alert-success border-0 bg-success bg-opacity-10 d-flex align-items-center p-2 mb-3 rounded-3">
                                <i class="bi bi-trophy-fill text-success fs-5 me-2"></i>
                                <div>
                                    <div class="small fw-bold text-success">Project Completed</div>
                                    <div class="x-small text-muted">Handover Done & All Payments Cleared</div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="text-muted small">
                            <div class="d-flex align-items-center mb-1">
                                <i class="bi bi-geo-alt-fill me-2 text-danger opacity-75"></i>
                                <span><?= $project['city_name'] ?>, <?= $project['branch_name'] ?></span>
                            </div>
                            <?php if (!empty($project['client_id'])): ?>
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-person-badge-fill me-2 text-primary opacity-75"></i>
                                    <span>Client: <span
                                            class="fw-medium text-dark"><?= $project['client_id'] ?></span></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <hr class="text-muted opacity-25 my-4">

                    <!-- Navigation -->
                    <div class="nav flex-column nav-pills gap-2 mb-4" id="v-pills-tab" role="tablist"
                        aria-orientation="vertical">
                        <button
                            class="nav-link active d-flex justify-content-between align-items-center text-start px-3 py-2"
                            data-bs-toggle="pill" data-bs-target="#estimates" type="button" role="tab">
                            <span><i class="bi bi-receipt-cutoff me-2"></i> Estimates</span>
                            <?php if ($activeEstimates > 0): ?>
                                <span class="badge bg-primary rounded-pill"><?= $activeEstimates ?></span>
                            <?php endif; ?>
                        </button>
                        <?php if ($isBooked): ?>
                            <button class="nav-link d-flex justify-content-between align-items-center text-start px-3 py-2"
                                data-bs-toggle="pill" data-bs-target="#timeline" type="button" role="tab">
                                <span><i class="bi bi-calendar-event me-2"></i> Timeline</span>
                            </button>
                            <button class="nav-link d-flex justify-content-between align-items-center text-start px-3 py-2"
                                data-bs-toggle="pill" data-bs-target="#financials" type="button" role="tab"
                                id="tab-financials">
                                <span><i class="bi bi-graph-up-arrow me-2"></i> Breakdown</span>
                            </button>
                            <button class="nav-link d-flex justify-content-between align-items-center text-start px-3 py-2"
                                data-bs-toggle="pill" data-bs-target="#documents" type="button" role="tab"
                                id="tab-documents">
                                <span><i class="bi bi-folder2-open me-2"></i> Documents</span>
                            </button>
                        <?php endif; ?>

                    </div>

                    <?php if ($isBooked): ?>
                        <hr class="text-muted opacity-25 my-4">

                        <!-- Milestone Structure -->
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="text-uppercase text-muted fw-bold small mb-0 letter-spacing-1">Financial Summary
                                </h6>
                            </div>

                            <?php
                            // Quick Calc for Sidebar Summary
                            $sidebarTotalExp = 0;
                            $sidebarTotalPaid = 0;
                            foreach ($timeline as $t) {
                                if ($t['is_paid'] || in_array($t['status'], ['skipped', 'completed'])) {
                                    $sidebarTotalExp += (float) $t['expected_amount'];
                                    $sidebarTotalPaid += (float) $t['paid_amount'];
                                }
                            }
                            // Current contract value
                            $sidebarEst = null;
                            foreach ($estimates as $e)
                                if (!empty($e['is_current'])) {
                                    $sidebarEst = $e;
                                    break;
                                }
                            if (!$sidebarEst && !empty($estimates))
                                $sidebarEst = $estimates[0];
                            $sidebarGst = (float) ($sidebarEst['gst_percentage'] ?? 18);
                            $sidebarProjectValue = ($sidebarEst ? (float) $sidebarEst['project_cost'] : 0) * (1 + $sidebarGst / 100);
                            $sidebarBalance = $sidebarProjectValue - $sidebarTotalPaid;
                            $sidebarProgress = $sidebarProjectValue > 0 ? ($sidebarTotalPaid / $sidebarProjectValue) * 100 : 0;
                            ?>

                            <div class="p-3 bg-light rounded-3 mb-4">
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="text-muted small">Total Contract Value</span>
                                    </div>
                                    <div class="h5 fw-bold text-dark">₹<?= number_format($sidebarProjectValue, 0) ?></div>
                                </div>

                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted small">Collected</span>
                                        <span
                                            class="text-success small fw-bold">₹<?= number_format($sidebarTotalPaid, 0) ?></span>
                                    </div>
                                    <div class="progress rounded-pill mb-2" style="height: 5px;">
                                        <div class="progress-bar bg-success" role="progressbar"
                                            style="width: <?= $sidebarProgress ?>%"></div>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted small">Balance</span>
                                        <span
                                            class="text-danger small fw-bold">₹<?= number_format($sidebarBalance, 0) ?></span>
                                    </div>
                                </div>

                                <div class="d-grid">
                                    <button class="btn btn-outline-primary btn-sm"
                                        onclick="document.getElementById('tab-financials').click()">
                                        View Detailed Breakdown
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <hr class="text-muted opacity-25 my-4">

                    <!-- Team Section -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="text-uppercase text-muted fw-bold small mb-0 letter-spacing-1">Project Team
                            </h6>
                            <?php if ($isBooked): ?>
                                <button class="btn btn-xs btn-outline-dark border-0 p-1"
                                    onclick="assignTeam('<?= $project['token'] ?>')" title="Assign Team">
                                    <i class="bi bi-person-plus"></i>
                                </button>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex flex-column gap-3">
                            <div class="d-flex align-items-center">
                                <div class="avatar rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold small flex-shrink-0"
                                    style="width: 32px; height: 32px;">
                                    <?= substr($project['rm_name'] ?? 'U', 0, 1) ?>
                                </div>
                                <div class="ms-2 overflow-hidden">
                                    <div class="small fw-bold text-dark text-truncate">
                                        <?= $project['rm_name'] ?: 'No Manager' ?>
                                    </div>
                                    <div class="text-muted x-small">Relationship Manager</div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center">
                                <div class="avatar rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center fw-bold small flex-shrink-0"
                                    style="width: 32px; height: 32px;">
                                    <?= substr($project['designer_name'] ?? 'U', 0, 1) ?>
                                </div>
                                <div class="ms-2 overflow-hidden">
                                    <div class="small fw-bold text-dark text-truncate">
                                        <?= $project['designer_name'] ?: 'No Designer' ?>
                                    </div>
                                    <div class="text-muted x-small">Project Designer</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="text-muted opacity-25 my-4">

                    <!-- Property Details -->
                    <!-- Detailed Overview -->
                    <div class="mb-4">
                        <h6 class="text-uppercase text-muted fw-bold small mb-3 letter-spacing-1">Client & Project
                            Details</h6>

                        <!-- Contact -->
                        <div class="mb-3">
                            <div class="d-flex align-items-center text-dark small fw-medium mb-1">
                                <i class="bi bi-envelope me-2 text-muted"></i>
                                <span class="text-truncate"><?= $project['email'] ?: '-' ?></span>
                            </div>
                            <div class="d-flex align-items-center text-dark small fw-medium mb-1">
                                <i class="bi bi-telephone me-2 text-muted"></i>
                                <span><?= $project['contact_no'] ?: '-' ?></span>
                            </div>
                            <?php if (!empty($project['alternate_no'])): ?>
                                <div class="d-flex align-items-center text-dark small fw-medium">
                                    <i class="bi bi-telephone-plus me-2 text-muted"></i>
                                    <span><?= $project['alternate_no'] ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <hr class="border-secondary border-dashed opacity-25 my-3">

                        <!-- Property Specs -->
                        <div class="mb-3">
                            <div class="row g-2">
                                <div class="col-6">
                                    <span class="d-block text-secondary x-small text-uppercase fw-bold">Type</span>
                                    <span
                                        class="text-dark small fw-medium"><?= ucfirst($project['house_type'] ?: '-') ?></span>
                                </div>
                                <div class="col-6">
                                    <span class="d-block text-secondary x-small text-uppercase fw-bold">BHK</span>
                                    <span class="text-dark small fw-medium"><?= $project['bhk_type'] ?: '-' ?></span>
                                </div>
                                <div class="col-6">
                                    <span class="d-block text-secondary x-small text-uppercase fw-bold">Floors</span>
                                    <span class="text-dark small fw-medium"><?= $project['floors'] ?: '-' ?></span>
                                </div>
                                <div class="col-6">
                                    <span class="d-block text-secondary x-small text-uppercase fw-bold">Flat No</span>
                                    <span class="text-dark small fw-medium"><?= $project['flat_no'] ?: '-' ?></span>
                                </div>
                            </div>
                        </div>

                        <hr class="border-secondary border-dashed opacity-25 my-3">

                        <!-- Address -->
                        <div>
                            <span class="d-block text-secondary x-small text-uppercase fw-bold mb-1">Project
                                Address</span>
                            <span class="d-block text-dark small fw-medium text-break lh-sm">
                                <?= $project['project_address'] ?: 'No address provided' ?>
                            </span>
                        </div>

                        <?php if ($project['lead_source']): ?>
                            <div class="mt-3">
                                <span class="d-block text-secondary x-small text-uppercase fw-bold mb-1">Source</span>
                                <span class="badge bg-light text-dark border"><?= $project['lead_source'] ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>
            </div>
        </div>
        <!-- Right Content Area -->
        <div class="col-lg-10">
            <div class="card border-0 shadow-sm" style="min-height: calc(100vh);">
                <div class="card-body p-4">
                    <div class="tab-content" id="v-pills-tabContent">
                        <!-- Estimates Tab (Default) -->
                        <div class="tab-pane fade show active" id="estimates">
                            <?php include __DIR__ . '/partials/estimates.php'; ?>
                        </div>
                        <?php if ($isBooked): ?>
                            <div class="tab-pane fade" id="timeline">
                                <?php include __DIR__ . '/partials/timeline.php'; ?>
                            </div>
                            <div class="tab-pane fade" id="financials">
                                <?php include __DIR__ . '/partials/financial_breakdown.php'; ?>
                            </div>
                            <div class="tab-pane fade" id="documents">
                                <?php include __DIR__ . '/partials/documents.php'; ?>
                            </div>
                        <?php endif; ?>

                    </div>
                </div>

            </div>
        </div>
    </div>
    </div>
</section>

<style>
    /* Minimal Custom Overrides where Bootstrap isn't enough */
    .letter-spacing-1 {
        letter-spacing: 0.5px;
    }

    .custom-hover-bg:hover {
        background-color: #f8f9fa;
    }

    /* Nav Pill Active State Override */
    .nav-pills .nav-link {
        color: #6c757d;
        font-weight: 500;
        border-radius: 8px;
    }

    .nav-pills .nav-link:hover {
        background-color: #f8f9fa;
        color: #212529;
    }

    .nav-pills .nav-link.active {
        background-color: #eef2ff;
        color: #4154f1;
        font-weight: 600;
    }

    /* Scrollbar for sidebar card if content overflows */
    .card-body::-webkit-scrollbar {
        width: 4px;
    }

    .card-body::-webkit-scrollbar-thumb {
        background: #e9ecef;
        border-radius: 4px;
    }

    /* Fixed z-index for sidebar to prevent hiding submenus */
    .sticky-top {
        z-index: 1000 !important;
    }
</style>

<script>
    window.BASE_PATH = '<?= BASE_PATH ?>';
</script>
<script src="<?= BASE_PATH ?>/public/assets/js/sales/projects/view.js"></script>

<?php
include __DIR__ . '/partials/modals/assign_team.php';
include __DIR__ . '/partials/modals/add_receipt.php';
include __DIR__ . '/partials/modals/edit_project.php';
?>