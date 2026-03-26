<?php
$title = "Client Portal - " . htmlspecialchars($project['project_name']);

// Calculate progress percentage
$totalSteps = count($timeline);
$completedSteps = count(array_filter($timeline, fn($t) => in_array($t['status'] ?? '', ['completed', 'skipped'])));
$progressPercent = ($totalSteps > 0) ? round(($completedSteps / $totalSteps) * 100) : 0;

// Stage mapping for visualizer
$stages = [
    ['id' => 'booking', 'label' => 'Booking', 'icon' => 'bi-calendar-check'],
    ['id' => 'design', 'label' => 'Design', 'icon' => 'bi-pencil-ruler'],
    ['id' => 'production', 'label' => 'Production', 'icon' => 'bi-hammer'],
    ['id' => 'installation', 'label' => 'Installation', 'icon' => 'bi-house-heart'],
    ['id' => 'handover', 'label' => 'Handover', 'icon' => 'bi-award']
];

// Determine active stage
$activeStageIndex = 0;
if ($progressPercent > 10)
    $activeStageIndex = 1;
if ($progressPercent > 40)
    $activeStageIndex = 2;
if ($progressPercent > 70)
    $activeStageIndex = 3;
if ($progressPercent >= 100)
    $activeStageIndex = 4;

// Financials
$totalProjectValue = 0;
$bookedEstimateToken = '';
foreach ($estimates as $e) {
    if ($e['status'] === 'booked' || !empty($e['is_current'])) {
        $totalProjectValue = (float) $e['project_cost'] * (1 + ($e['gst_percentage'] ?? 18) / 100);
        $bookedEstimateToken = $e['token'];
        break;
    }
}
$totalPaid = array_reduce($receipts, fn($carry, $r) => $carry + (float) $r['amount'], -0);
$outstanding = $totalProjectValue - $totalPaid;
?>

<div class="client-portal-wrapper">
    <!-- Premium Navigation Pillar (Desktop Only) -->
    <div class="nav-container mb-3 d-none d-md-block">
        <ul class="nav nav-pills portal-tabs justify-content-center gap-3 p-2 bg-white rounded-pill shadow-sm border border-light"
            id="portalTab" role="tablist">
            <li class="nav-item">
                <button class="nav-link active rounded-pill px-4 py-2 fw-bold" id="overview-tab" data-bs-toggle="pill"
                    data-bs-target="#overview" type="button" role="tab">Overview</button>
            </li>
            <li class="nav-item">
                <button class="nav-link rounded-pill px-4 py-2 fw-bold" id="timeline-tab" data-bs-toggle="pill"
                    data-bs-target="#timeline" type="button" role="tab">The Journey</button>
            </li>
            <li class="nav-item">
                <button class="nav-link rounded-pill px-4 py-2 fw-bold" id="payments-tab" data-bs-toggle="pill"
                    data-bs-target="#payments" type="button" role="tab">Financials</button>
            </li>
            <li class="nav-item">
                <button class="nav-link rounded-pill px-4 py-2 fw-bold" id="docs-tab" data-bs-toggle="pill"
                    data-bs-target="#docs" type="button" role="tab">Vault</button>
            </li>
            <li class="nav-item">
                <button class="nav-link rounded-pill px-4 py-2 fw-bold" id="team-tab" data-bs-toggle="pill"
                    data-bs-target="#team" type="button" role="tab">Squad</button>
            </li>
            <?php if (!empty($project['is_handover'])): ?>
            <li class="nav-item">
                <button class="nav-link rounded-pill px-4 py-2 fw-bold" id="warranty-tab" data-bs-toggle="pill"
                    data-bs-target="#warranty" type="button" role="tab">Warranty</button>
            </li>
            <?php endif; ?>
        </ul>
    </div>


    <style>
        .portal-tabs .nav-link {
            color: #64748b;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }

        .portal-tabs .nav-link.active {
            background: var(--hzi-primary) !important;
            color: #fff !important;
            box-shadow: 0 10px 20px -5px rgba(15, 23, 42, 0.3);
        }

        .portal-tabs .nav-link:hover:not(.active) {
            background: #f1f5f9;
            color: var(--hzi-primary);
        }

        .stage-pill {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #e2e8f0;
            transition: all 0.5s ease;
        }

        .stage-pill.active {
            background: #4f46e5;
            transform: scale(1.4);
            box-shadow: 0 0 15px rgba(79, 70, 229, 0.5);
        }

        .stage-pill.completed {
            background: #10b981;
        }

        .stat-card-elegant {
            background: #ffffff;
            border-radius: 24px;
            padding: 24px;
            border: 1px solid rgba(0, 0, 0, 0.08);
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            height: auto;
            margin-bottom: 1rem;
        }

        .icon-box-sm {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            font-size: 1.25rem;
        }
    </style>

    <div class="tab-content" id="portalTabContent">
        <!-- TAB: OVERVIEW -->
        <div class="tab-pane fade show active" id="overview" role="tabpanel">
            <header class="mb-4 d-flex justify-content-between align-items-center flex-wrap gap-4">
                <div>
                    <p class="text-uppercase fw-bold text-accent mb-1 small tracking-widest"
                        style="color: var(--hzi-accent);">Welcome back</p>
                    <h1 class="display-5 mb-0">Hello, <?= explode(' ', $project['name'])[0] ?></h1>
                    <p class="text-muted mb-0">Everything looks great with
                        <strong><?= htmlspecialchars($project['project_name']) ?></strong>.
                    </p>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <div class="text-end d-none d-sm-block">
                        <p class="small text-muted mb-0 fw-bold">PROJECT STATUS</p>
                        <p class="fw-bold text-slate mb-0 fs-5"><?= ucfirst($project['status']) ?></p>
                    </div>
                    <div class="p-3 bg-white rounded-circle shadow-sm border border-light">
                        <i class="bi bi-stars fs-4 text-accent" style="color: var(--hzi-accent);"></i>
                    </div>
                </div>
            </header>

            <div class="row g-4 mb-5">
                <!-- Main Progress Card -->
                <div class="col-lg-8">
                    <div class="stat-card-elegant">
                        <div class="d-flex justify-content-between align-items-start mb-4">
                            <div>
                                <h4 class="mb-1">Project Journey</h4>
                                <p class="small text-muted mb-0"><?= $completedSteps ?> of <?= $totalSteps ?> milestones
                                    achieved</p>
                            </div>
                            <div class="h2 mb-0 fw-black text-slate"><?= $progressPercent ?>%</div>
                        </div>

                        <div class="progress rounded-pill mb-5" style="height: 10px; background: #f1f5f9;">
                            <div class="progress-bar rounded-pill animate__animated animate__slideInLeft"
                                style="width: <?= $progressPercent ?>%; background: linear-gradient(90deg, #4f46e5, #818cf8);">
                            </div>
                        </div>

                        <div class="row text-center pt-2">
                            <?php foreach ($stages as $index => $stage):
                                $isCompleted = $index < $activeStageIndex;
                                $isActive = $index === $activeStageIndex;
                                ?>
                                <div class="col">
                                    <div
                                        class="stage-pill mx-auto mb-2 <?= $isActive ? 'active' : ($isCompleted ? 'completed' : '') ?>">
                                    </div>
                                    <p
                                        class="extra-small fw-bold text-uppercase <?= ($isActive || $isCompleted) ? 'text-slate' : 'text-muted opacity-50' ?> d-none d-sm-block">
                                        <?= $stage['label'] ?>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <hr class="my-5 opacity-5">

                        <?php
                        $nextMilestone = null;
                        foreach ($timeline as $t) {
                            if (!in_array($t['status'] ?? '', ['completed', 'skipped'])) {
                                $nextMilestone = $t;
                                break;
                            }
                        }
                        ?>
                        <?php if ($nextMilestone): ?>
                            <div class="p-4 rounded-4 border border-light bg-light/30">
                                <div class="small fw-bold text-accent mb-2 text-uppercase letter-spacing-1"
                                    style="color: var(--hzi-accent);">Current Focus</div>
                                <h3 class="fw-black text-slate mb-3">
                                    <?= htmlspecialchars($nextMilestone['step_name'] ?? 'Upcoming Phase') ?>
                                </h3>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="px-3 py-2 bg-white rounded-pill shadow-xs small fw-bold"><i
                                            class="bi bi-calendar3 me-2 text-accent"></i> Est.
                                        <?= date('d M', strtotime($nextMilestone['rescheduled_date'] ?? $nextMilestone['planned_date'])) ?>
                                    </div>
                                    <div class="px-3 py-2 bg-white rounded-pill shadow-xs small fw-bold text-success"><i
                                            class="bi bi-shield-check me-2"></i> On Track</div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Action Card -->
                <div class="col-lg-4">
                    <div
                        class="stat-card-elegant bg-dark text-white border-0 shadow-lg p-0 overflow-hidden d-flex flex-column">
                        <div class="p-4 flex-grow-1">
                            <h5 class="text-white mb-4">Quick Navigation</h5>
                            <div class="d-grid gap-3">
                                <button onclick="switchTab('timeline')"
                                    class="btn btn-light rounded-4 py-3 fw-bold text-start px-4 d-flex justify-content-between align-items-center">
                                    Track Journey <i class="bi bi-chevron-right"></i>
                                </button>
                                <button onclick="switchTab('payments')"
                                    class="btn btn-outline-light rounded-4 py-3 fw-bold text-start px-4 opacity-75 d-flex justify-content-between align-items-center">
                                    Financials <i class="bi bi-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                        <div class="p-4 bg-primary text-white">
                            <p class="extra-small fw-bold text-uppercase mb-2 opacity-75">Assigned Manager</p>
                            <div class="d-flex align-items-center gap-3">
                                <div class="avatar-circle"
                                    style="width: 42px; height: 42px; background: #fff; color: var(--hzi-primary);">A
                                </div>
                                <div>
                                    <p class="mb-0 fw-bold">Admin Support</p>
                                    <p class="extra-small mb-0 opacity-75">crm@homzinterio.com</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bento Stats -->
            <div class="row g-4 mb-5">
                <div class="col-md-4">
                    <div class="stat-card-elegant glass-card">
                        <div class="icon-box-sm bg-soft-primary text-primary mb-3"><i
                                class="bi bi-lightning-charge"></i></div>
                        <p class="extra-small text-muted mb-1 fw-bold text-uppercase">Project Value</p>
                        <h4 class="mb-0">₹<?= number_format($totalProjectValue, 0) ?></h4>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card-elegant glass-card">
                        <div class="icon-box-sm bg-soft-success text-success mb-3"><i class="bi bi-safe2"></i></div>
                        <p class="extra-small text-muted mb-1 fw-bold text-uppercase">Net Worth</p>
                        <h4 class="mb-0">₹<?= number_format($totalPaid, 0) ?></h4>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card-elegant glass-card">
                        <div class="icon-box-sm bg-soft-warning text-warning mb-3"><i class="bi bi-layers"></i></div>
                        <p class="extra-small text-muted mb-1 fw-bold text-uppercase">Design Extras</p>
                        <h4 class="mb-0"><?= count($complimentaries ?? []) ?> Premium Items</h4>
                    </div>
                </div>
            </div>

            <div class="card bento-card border-0 shadow-sm bg-slate text-white h-100 overflow-hidden mb-5">
                <div class="card-body p-4 p-md-5 position-relative z-index-1">
                    <h5 class="fw-black text-white mb-4">Project Assets</h5>
                    <div class="d-grid gap-3 mb-4">
                        <a href="<?= BASE_PATH ?>/estimates/download/<?= $bookedEstimateToken ?>" target="_blank"
                            class="asset-link p-4 rounded-4 bg-white bg-opacity-10 text-decoration-none">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <i class="bi bi-file-earmark-pdf fs-3 text-warning"></i>
                                <i class="bi bi-arrow-right"></i>
                            </div>
                            <div class="fw-bold text-white small">Project Estimate</div>
                            <div class="extra-small text-white opacity-50">Detailed line items</div>
                        </a>
                    </div>

                    <?php if (!empty($complimentaries)): ?>
                        <div class="complimentary-section">
                            <div class="extra-small fw-bold text-uppercase opacity-50 mb-3 letter-spacing-1">
                                Complimentary Extras</div>
                            <div class="d-grid gap-2">
                                <?php foreach ($complimentaries as $c): ?>
                                    <div
                                        class="small fw-bold bg-white bg-opacity-10 border border-white border-opacity-10 p-3 rounded-4">
                                        <i class="bi bi-gift-fill me-2 text-warning"></i>
                                        <?= htmlspecialchars($c['name'] ?? 'Extra') ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="decoration-circle"></div>
            </div>
        </div>

        <!-- TAB: TIMELINE -->
        <div class="tab-pane fade" id="timeline" role="tabpanel">
            <div class="stat-card-elegant">
                <div class="d-flex justify-content-between align-items-center mb-5">
                    <div>
                        <h2 class="mb-0">The Journey</h2>
                        <p class="text-muted small mb-0"><?= $completedSteps ?> of <?= $totalSteps ?> milestones
                            complete</p>
                    </div>
                    <div class="px-4 py-2 rounded-pill fw-bold small" style="background:#f0fdf4; color:#10b981;">
                        <i class="bi bi-shield-check me-1"></i> <?= $progressPercent ?>% Done
                    </div>
                </div>

                <div class="journey-v2">
                    <?php foreach ($timeline as $t):
                        $isCompleted = in_array($t['status'] ?? '', ['completed', 'skipped']);
                        $isCurrent = !$isCompleted && ($t === $nextMilestone);
                        $displayDate = $t['rescheduled_date'] ?? $t['planned_date'];
                        $completedDate = $t['completed_date'] ?? null;
                        ?>
                        <div class="journey-item d-flex gap-4 mb-4 position-relative">
                            <div class="journey-meta text-end" style="min-width: 72px;">
                                <?php if ($completedDate && $isCompleted): ?>
                                    <p class="mb-0 fw-bold text-success extra-small">
                                        <?= date('M d', strtotime($completedDate)) ?>
                                    </p>
                                    <p class="extra-small text-muted mb-0">Done</p>
                                <?php else: ?>
                                    <p class="mb-0 fw-bold text-slate small"><?= date('M d', strtotime($displayDate)) ?></p>
                                    <p class="extra-small text-muted mb-0"><?= date('Y', strtotime($displayDate)) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="journey-line-wrapper d-flex flex-column align-items-center">
                                <div class="journey-node <?= $isCompleted ? 'completed' : ($isCurrent ? 'active' : '') ?>">
                                    <?php if ($isCompleted): ?><i class="bi bi-check-lg"></i><?php elseif ($isCurrent): ?><i
                                            class="bi bi-play-fill" style="font-size:.6rem"></i><?php endif; ?>
                                </div>
                                <div class="journey-connector"></div>
                            </div>
                            <div class="journey-body flex-grow-1 pb-2">
                                <div class="p-4 rounded-4 border <?= $isCurrent ? 'border-primary shadow-sm' : 'border-light' ?>"
                                    style="background:<?= $isCompleted ? '#f0fdf4' : ($isCurrent ? '#eef2ff' : '#f8fafc') ?>">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h6 class="mb-0 fw-bold"><?= htmlspecialchars($t['step_name'] ?? 'Stage') ?></h6>
                                        <span
                                            class="badge rounded-pill <?= $isCompleted ? 'bg-success' : ($isCurrent ? 'bg-primary' : 'bg-light text-muted') ?> px-3 py-1 fw-bold extra-small ms-2">
                                            <?= $isCompleted ? '✓ Complete' : ($isCurrent ? 'In Progress' : 'Upcoming') ?>
                                        </span>
                                    </div>

                                    <?php if (!empty($t['moms'])): ?>
                                        <?php $moms = is_array($t['moms']) ? $t['moms'] : json_decode($t['moms'], true); ?>
                                        <?php if (!empty($moms)): ?>
                                            <div class="mt-3 pt-3 border-top border-light">
                                                <p class="extra-small fw-bold text-uppercase text-muted mb-2">Meeting Notes</p>
                                                <?php foreach ($moms as $mom): ?>
                                                    <div class="small text-muted mb-1 d-flex gap-2 align-items-start">
                                                        <i class="bi bi-dot fs-5 mt-n1 text-primary"></i>
                                                        <span><?= htmlspecialchars($mom['text'] ?? '') ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php if (!empty($t['file_2d']) || !empty($t['file_3d'])): ?>
                                        <div class="d-flex gap-2 mt-3">
                                            <?php if (!empty($t['file_2d'])): ?>
                                                <a href="<?= BASE_PATH ?>/<?= $t['file_2d'] ?>" download
                                                    class="btn btn-sm btn-outline-dark rounded-pill px-3 fw-bold extra-small"><i
                                                        class="bi bi-file-earmark-image me-1"></i>Blueprint</a>
                                            <?php endif; ?>
                                            <?php if (!empty($t['file_3d'])): ?>
                                                <a href="<?= BASE_PATH ?>/<?= $t['file_3d'] ?>" download
                                                    class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold extra-small"><i
                                                        class="bi bi-box me-1"></i>3D Render</a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <style>
            .journey-node {
                width: 32px;
                height: 32px;
                border-radius: 50%;
                background: #e2e8f0;
                border: 3px solid #fff;
                box-shadow: 0 0 0 2px #e2e8f0;
                display: flex;
                align-items: center;
                justify-content: center;
                color: #fff;
                font-size: .85rem;
                z-index: 2;
                position: relative;
                flex-shrink: 0;
            }

            .journey-node.completed {
                background: #10b981;
                box-shadow: 0 0 0 2px #10b981;
            }

            .journey-node.active {
                background: #4f46e5;
                box-shadow: 0 0 0 2px #4f46e5;
                animation: shadow-pulse 2s infinite;
            }

            .journey-connector {
                width: 2px;
                flex-grow: 1;
                min-height: 20px;
                background: #e2e8f0;
                margin: 4px 0;
            }

            @keyframes shadow-pulse {
                0% {
                    box-shadow: 0 0 0 0 rgba(79, 70, 229, .4)
                }

                70% {
                    box-shadow: 0 0 0 10px rgba(79, 70, 229, 0)
                }

                100% {
                    box-shadow: 0 0 0 0 rgba(79, 70, 229, 0)
                }
            }
        </style>

        <!-- TAB: FINANCIALS -->
        <div class="tab-pane fade" id="payments" role="tabpanel">
            <!-- Summary Cards -->
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="stat-card-elegant"
                        style="background:linear-gradient(135deg,#0f172a,#1e293b); color:#fff; border:none;">
                        <p class="extra-small text-white opacity-50 fw-bold text-uppercase mb-3">Total Project Value</p>
                        <h2 class="text-white mb-2">₹<?= number_format($totalProjectValue) ?></h2>
                        <div class="progress rounded-pill bg-white bg-opacity-10" style="height:6px;">
                            <div class="progress-bar bg-white rounded-pill"
                                style="width:<?= $totalProjectValue > 0 ? round(($totalPaid / $totalProjectValue) * 100) : 0 ?>%">
                            </div>
                        </div>
                        <p class="extra-small mt-2 opacity-50 mb-0">
                            <?= $totalProjectValue > 0 ? round(($totalPaid / $totalProjectValue) * 100) : 0 ?>%
                            collected
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card-elegant">
                        <p class="extra-small text-muted fw-bold text-uppercase mb-3">Amount Paid</p>
                        <h2 class="text-success mb-2">₹<?= number_format($totalPaid) ?></h2>
                        <p class="small text-muted mb-0"><i class="bi bi-check-circle-fill text-success me-1"></i>
                            Verified &amp; cleared</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card-elegant">
                        <p class="extra-small text-muted fw-bold text-uppercase mb-3">Balance Due</p>
                        <h2 class="text-slate mb-2">₹<?= number_format($outstanding) ?></h2>
                        <p class="small text-muted mb-0"><i class="bi bi-calendar3 me-1"></i> As per milestone schedule
                        </p>
                    </div>
                </div>
            </div>

            <!-- Payment Schedule -->
            <div class="stat-card-elegant mb-4">
                <h5 class="mb-4"><i class="bi bi-list-columns me-2 text-primary"></i>Payment Schedule</h5>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr class="extra-small fw-bold text-uppercase text-muted border-bottom">
                                <th class="ps-0 pb-3">Milestone</th>
                                <th class="pb-3 text-center">Weight</th>
                                <th class="pb-3 text-end">Scheduled (₹)</th>
                                <th class="pb-3 text-end">Received (₹)</th>
                                <th class="pb-3 text-end pe-0">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($timeline as $t):
                                $isPaid = (bool) ($t['is_paid'] ?? false);
                                $stepIdeal = (float) ($t['step_ideal'] ?? 0);
                                $paidAmt = (float) ($t['paid_amount'] ?? 0);
                                ?>
                                <tr class="border-bottom border-light">
                                    <td class="ps-0 py-4">
                                        <span class="fw-bold text-slate"><?= htmlspecialchars($t['step_name']) ?></span>
                                        <?php if ($isPaid && !empty($t['payment_date'])): ?>
                                            <div class="extra-small text-muted">Paid on
                                                <?= date('d M Y', strtotime($t['payment_date'])) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span
                                            class="badge bg-light text-muted rounded-pill"><?= $t['payment_percentage'] ?>%</span>
                                    </td>
                                    <td class="text-end fw-bold">₹<?= number_format($stepIdeal) ?></td>
                                    <td class="text-end fw-black <?= $isPaid ? 'text-success' : 'text-muted' ?>">
                                        <?= $isPaid ? '₹' . number_format($paidAmt) : '—' ?>
                                    </td>
                                    <td class="text-end pe-0">
                                        <?php if ($isPaid): ?>
                                            <span
                                                class="badge rounded-pill bg-success bg-opacity-10 text-success px-3 py-2 fw-bold"><i
                                                    class="bi bi-check-circle me-1"></i>Cleared</span>
                                        <?php else: ?>
                                            <span
                                                class="badge rounded-pill bg-light text-muted px-3 py-2 fw-bold">Upcoming</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="border-top">
                                <td class="ps-0 pt-4 fw-black text-slate" colspan="2">Total</td>
                                <td class="text-end fw-black text-slate pt-4">₹<?= number_format($totalProjectValue) ?>
                                </td>
                                <td class="text-end fw-black text-success pt-4">₹<?= number_format($totalPaid) ?></td>
                                <td class="pe-0 pt-4 text-end">
                                    <span
                                        class="badge rounded-pill bg-primary bg-opacity-10 text-primary px-3 py-2 fw-bold"><?= round(($totalProjectValue > 0 ? ($totalPaid / $totalProjectValue) * 100 : 0)) ?>%
                                        Paid</span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Payment History -->
            <?php if (!empty($receipts)): ?>
                <div class="stat-card-elegant">
                    <h5 class="mb-4"><i class="bi bi-receipt me-2 text-success"></i>Payment History</h5>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($receipts as $idx => $r): ?>
                            <div class="d-flex align-items-center gap-4 p-3 rounded-4 bg-light">
                                <div class="d-flex align-items-center justify-content-center rounded-circle bg-success bg-opacity-10 text-success fw-black"
                                    style="width:44px;height:44px;font-size:.85rem;flex-shrink:0;">
                                    #<?= $idx + 1 ?>
                                </div>
                                <div class="flex-grow-1">
                                    <p class="fw-bold mb-0 text-slate">₹<?= number_format($r['amount']) ?></p>
                                    <p class="extra-small text-muted mb-0">
                                        <?= !empty($r['payment_date']) ? date('d M Y', strtotime($r['payment_date'])) : 'Date not recorded' ?>
                                        <?= !empty($r['payment_mode']) ? '· ' . $r['payment_mode'] : '' ?>
                                    </p>
                                </div>
                                <span
                                    class="badge bg-success bg-opacity-10 text-success fw-bold rounded-pill px-3 py-2 extra-small"><i
                                        class="bi bi-check-circle me-1"></i>Verified</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- TAB: DOCUMENTS (VAULT) -->
        <div class="tab-pane fade" id="docs" role="tabpanel">
            <div class="stat-card-elegant">
                <div class="d-flex justify-content-between align-items-center mb-5">
                    <div>
                        <h2 class="mb-0">Document Vault</h2>
                        <p class="text-muted small mb-0">All your project files in one secure place</p>
                    </div>
                    <div class="small text-muted fw-bold"><i
                            class="bi bi-shield-lock-fill text-success me-2"></i>Secured</div>
                </div>

                <?php
                // Build a unified documents list
                $vaultDocs = [];

                // 1. Estimate PDFs (only booked/current)
                foreach ($estimates as $e) {
                    if (in_array($e['status'], ['booked', 'active']) && !empty($e['token'])) {
                        $vaultDocs[] = [
                            'title' => ($e['status'] === 'booked' ? 'Booked Estimate' : 'Project Estimate'),
                            'subtitle' => 'Detailed cost breakdown',
                            'icon' => 'bi-file-earmark-pdf',
                            'icon_color' => 'text-danger',
                            'bg' => 'bg-soft-danger',
                            'url' => BASE_PATH . '/estimates/download/' . $e['token'],
                            'btn_label' => 'Download PDF',
                            'btn_class' => 'btn-dark',
                            'date' => $e['created_at'] ?? null,
                        ];
                    }
                }

                // 2. Booking Form (generated PDF)
                if (!empty($project['booking_token'])) {
                    $vaultDocs[] = [
                        'title' => 'Signed Booking Form',
                        'subtitle' => 'Your agreement document',
                        'icon' => 'bi-file-earmark-check',
                        'icon_color' => 'text-primary',
                        'bg' => 'bg-soft-primary',
                        'url' => BASE_PATH . '/projects/booking-form/' . $project['booking_token'],
                        'btn_label' => 'Download Form',
                        'btn_class' => 'btn-primary',
                        'date' => $project['booking_date'] ?? null,
                    ];
                }

                // 3. Payment Proof
                if (!empty($project['payment_proof_path'])) {
                    $vaultDocs[] = [
                        'title' => 'Booking Payment Proof',
                        'subtitle' => 'Payment receipt / screenshot',
                        'icon' => 'bi-receipt-cutoff',
                        'icon_color' => 'text-success',
                        'bg' => 'bg-soft-success',
                        'url' => BASE_PATH . '/' . $project['payment_proof_path'],
                        'btn_label' => 'View Proof',
                        'btn_class' => 'btn-success',
                        'date' => $project['booking_date'] ?? null,
                    ];
                }

                // 4. Project Plan PDF
                if (!empty($project['plan_pdf_path'])) {
                    $vaultDocs[] = [
                        'title' => 'Project Plan',
                        'subtitle' => 'Floor plan & layout PDF',
                        'icon' => 'bi-layout-wtf',
                        'icon_color' => 'text-warning',
                        'bg' => 'bg-soft-warning',
                        'url' => BASE_PATH . '/' . $project['plan_pdf_path'],
                        'btn_label' => 'Open Plan',
                        'btn_class' => 'btn-warning',
                        'date' => null,
                    ];
                }

                // 5. Client Signature
                if (!empty($project['client_signature_path'])) {
                    $vaultDocs[] = [
                        'title' => 'Client Signature',
                        'subtitle' => 'Digitally captured signature',
                        'icon' => 'bi-vector-pen',
                        'icon_color' => 'text-info',
                        'bg' => 'bg-soft-info',
                        'url' => BASE_PATH . '/' . $project['client_signature_path'],
                        'btn_label' => 'View',
                        'btn_class' => 'btn-outline-dark',
                        'date' => $project['signoff_date'] ?? null,
                    ];
                }

                // 6. Uploaded documents from project_documents table
                foreach ($documents as $doc) {
                    $vaultDocs[] = [
                        'title' => htmlspecialchars($doc['title'] ?? 'Document'),
                        'subtitle' => 'Project file',
                        'icon' => 'bi-folder2-open',
                        'icon_color' => 'text-primary',
                        'bg' => 'bg-soft-primary',
                        'url' => BASE_PATH . '/' . $doc['file_path'],
                        'btn_label' => 'View File',
                        'btn_class' => 'btn-outline-dark',
                        'date' => $doc['created_at'] ?? null,
                    ];
                }
                ?>

                <?php if (empty($vaultDocs)): ?>
                    <div class="text-center py-5 opacity-50">
                        <i class="bi bi-archive display-1 text-muted"></i>
                        <p class="mt-3 text-muted">No documents available yet</p>
                    </div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($vaultDocs as $doc): ?>
                            <div class="col-md-4 col-sm-6">
                                <div class="p-4 rounded-4 border border-light bg-white h-100 d-flex flex-column"
                                    style="box-shadow:0 2px 12px rgba(0,0,0,.06);">
                                    <div class="d-flex align-items-center gap-3 mb-3">
                                        <div class="icon-box-sm <?= $doc['bg'] ?> <?= $doc['icon_color'] ?>">
                                            <i class="bi <?= $doc['icon'] ?>"></i>
                                        </div>
                                        <div>
                                            <p class="fw-bold mb-0 small"><?= $doc['title'] ?></p>
                                            <p class="extra-small text-muted mb-0"><?= $doc['subtitle'] ?></p>
                                        </div>
                                    </div>
                                    <?php if ($doc['date']): ?>
                                        <p class="extra-small text-muted mt-auto mb-3">
                                            <i class="bi bi-calendar3 me-1"></i><?= date('d M Y', strtotime($doc['date'])) ?>
                                        </p>
                                    <?php else: ?>
                                        <div class="mt-auto mb-3"></div>
                                    <?php endif; ?>
                                    <a href="<?= $doc['url'] ?>" download
                                        class="btn <?= $doc['btn_class'] ?> rounded-pill py-2 fw-bold w-100 small">
                                        <i class="bi bi-download me-2"></i><?= $doc['btn_label'] ?>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB: TEAM -->
        <div class="tab-pane fade" id="team" role="tabpanel">
            <div class="stat-card-elegant text-center">
                <h2 class="mb-2">Your Squad</h2>
                <p class="text-muted mb-5">The professionals bringing your vision to life.</p>

                <div class="row g-5 justify-content-center">
                    <?php if (!empty($team)): ?>
                        <?php foreach ($team as $member): 
                            // After handover, only show CRM or Support roles
                            if (!empty($project['is_handover'])) {
                                $role = strtolower($member['role'] ?? $member['job_position'] ?? '');
                                if (strpos($role, 'crm') === false && strpos($role, 'support') === false) continue;
                            }
                        ?>
                            <div class="col-md-4 col-lg-3">
                                <div class="team-card">
                                    <div class="avatar-wrapper mb-4">
                                        <div class="avatar-lg mx-auto"
                                            style="background: linear-gradient(135deg, #0f172a, #334155);">
                                            <?= strtoupper(substr($member['full_name'], 0, 1)) ?>
                                        </div>
                                    </div>
                                    <h5 class="mb-1"><?= htmlspecialchars($member['full_name']) ?></h5>
                                    <p class="extra-small fw-bold text-accent text-uppercase tracking-widest mb-4"
                                        style="color: var(--hzi-accent);">
                                        <?= htmlspecialchars($member['job_position'] ?: $member['role']) ?>
                                    </p>
                                    <a href="mailto:<?= htmlspecialchars($member['official_email'] ?? '') ?>"
                                        class="btn btn-white shadow-sm border border-light rounded-pill px-4 py-2 fw-bold small">
                                        <i class="bi bi-envelope-at me-2"></i> Contact
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-md-6 py-5 opacity-50">
                            <i class="bi bi-people display-1"></i>
                            <h4 class="mt-4">Team reveal coming soon</h4>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <!-- TAB: WARRANTY -->
        <?php if (!empty($project['is_handover'])): ?>
        <div class="tab-pane fade" id="warranty" role="tabpanel">
            <div class="stat-card-elegant text-center">
                <i class="bi bi-shield-check display-1 text-success mb-4"></i>
                <h2 class="mb-2">Your Warranty is Active</h2>
                <p class="text-muted mb-5">Your dream home is protected. Below are your warranty details.</p>

                <div class="row justify-content-center">
                    <div class="col-md-6">
                        <div class="p-4 rounded-4 bg-light border border-light text-start">
                            <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                                <span class="text-muted fw-bold small">WARRANTY SERIAL</span>
                                <span class="fw-black text-slate"><?= $warranty['warranty_serial'] ?? 'N/A' ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                                <span class="text-muted fw-bold small">EXPIRY DATE</span>
                                <span class="fw-black text-slate"><?= !empty($warranty['expiry_date']) ? date('d M Y', strtotime($warranty['expiry_date'])) : 'N/A' ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                                <span class="text-muted fw-bold small">STATUS</span>
                                <span class="badge bg-success rounded-pill px-3">Active</span>
                            </div>
                            <button class="btn btn-dark w-100 rounded-pill mt-4 fw-bold py-3">
                                <i class="bi bi-download me-2"></i> Download Warranty Card
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-5 pt-4 border-top">
                    <h5 class="fw-bold mb-3">After Sales Support</h5>
                    <p class="text-muted mb-4">Need assistance? Our support team is here to help.</p>
                    <div class="d-flex justify-content-center gap-3">
                        <a href="mailto:support@homzinterio.com" class="btn btn-outline-primary rounded-pill px-4">
                            <i class="bi bi-envelope-at me-2"></i> Email Support
                        </a>
                        <a href="tel:+91XXXXXXXXXX" class="btn btn-outline-dark rounded-pill px-4">
                            <i class="bi bi-telephone me-2"></i> Call Support
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div> <!-- closes tab-content -->
</div> <!-- closes client-portal-wrapper -->

<style>
    /* Final Aesthetics & Overrides */
    :root {
        --slate-900: #0f172a;
        --primary-color: #4f46e5;
    }

    body {
        font-family: 'Outfit', sans-serif !important;
    }

    .fw-black {
        font-weight: 900 !important;
    }

    .text-slate {
        color: var(--slate-900);
    }

    .bg-slate {
        background-color: #000000 !important;
        color: #ffffff !important;
    }

    .bg-slate * {
        color: #ffffff !important;
    }

    .extra-small {
        font-size: 0.75rem;
        font-weight: 700;
    }

    .letter-spacing-1 {
        letter-spacing: 1.5px;
    }

    /* Tabs Styling */
    .portal-tabs {
        border-radius: 60px !important;
    }

    .portal-tabs .nav-link {
        border-radius: 50px;
        padding: 1rem 2rem;
        color: #64748b;
        font-weight: 800;
        border: none !important;
        font-size: 0.95rem;
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }

    .portal-tabs .nav-link i {
        margin-right: 10px;
        font-size: 1.1rem;
    }

    .portal-tabs .nav-link.active {
        background-color: var(--slate-900) !important;
        color: #fff !important;
        box-shadow: 0 15px 30px rgba(15, 23, 42, 0.2);
        transform: scale(1.05);
    }

    .portal-tabs .nav-link:hover:not(.active) {
        background: #f1f5f9;
        color: var(--slate-900);
    }

    .bento-card {
        border-radius: 40px !important;
    }

    /* Stage Visualizer */
    .stage-row {
        position: relative;
    }

    .stage-wrapper {
        z-index: 2;
        position: relative;
    }

    .stage-icon {
        width: 80px;
        height: 80px;
        border-radius: 28px;
        background: #f1f5f9;
        color: #94a3b8;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.8rem;
        transition: all 0.3s;
    }

    .stage-wrapper.active .stage-icon {
        background: var(--primary-color);
        color: #fff;
        box-shadow: 0 0 30px rgba(79, 70, 229, 0.3);
        transform: scale(1.1);
    }

    .stage-wrapper.active h6 {
        color: var(--primary-color);
    }

    .stage-wrapper.completed .stage-icon {
        background: #22c55e;
        color: #fff;
    }

    .connector-line {
        position: absolute;
        top: 40px;
        left: 50%;
        width: 100%;
        height: 6px;
        background: #f1f5f9;
        z-index: 1;
        border-radius: 10px;
    }

    .connector-line.completed {
        background: #22c55e;
    }

    /* Progress Premium */
    .progress-premium {
        height: 16px;
        border-radius: 20px;
        background: #f1f5f9;
        padding: 4px;
        box-shadow: inset 0 2px 5px rgba(0, 0, 0, 0.05);
    }

    .progress-premium .progress-bar {
        border-radius: 20px;
        background: linear-gradient(90deg, #4f46e5, #6366f1);
    }

    .next-milestone-box {
        background: #fdf2f8;
    }

    /* Final Aesthetics & Overrides */
    .avatar-lg {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        font-weight: 800;
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.2);
        border: 4px solid #fff;
    }

    .bg-soft-primary {
        background: #eef2ff;
    }

    .bg-soft-success {
        background: #ecfdf5;
    }

    .bg-soft-danger {
        background: #fef2f2;
    }

    .bg-soft-warning {
        background: #fffbeb;
    }

    .text-accent {
        color: var(--hzi-accent);
    }

    .shadow-accent {
        box-shadow: 0 10px 30px -5px rgba(79, 70, 229, 0.2);
    }

    .hover-up:hover {
        transform: translateY(-5px);
    }

    /* Responsive Adjustments */
    @media (max-width: 991px) {
        .stat-card-elegant {
            padding: 20px;
        }

        .journey-meta {
            min-width: 60px !important;
        }

        .journey-item {
            gap: 15px !important;
        }

        .display-5 {
            font-size: 2.2rem;
        }

        .portal-tabs {
            overflow-x: auto;
            flex-wrap: nowrap;
            justify-content: flex-start !important;
            border-radius: 20px !important;
        }

        .portal-tabs .nav-link {
            padding: 0.8rem 1.2rem;
            font-size: 0.85rem;
        }

        .connector-line {
            display: none;
        }

        .stage-icon {
            width: 60px;
            height: 60px;
            font-size: 1.2rem;
        }

        .nav-container {
            margin-bottom: 2rem !important;
        }
    }

    @media (max-width: 768px) {
        .display-5 {
            font-size: 1.8rem;
        }

        .main-content {
            margin-top: 1rem;
        }

        .glass-card {
            border-radius: 16px;
            padding: 15px !important;
        }

        h4 {
            font-size: 1.2rem;
        }
    }
</style>