<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="dropdown">
        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" 
            data-bs-toggle="dropdown" data-bs-display="static">
            <i class="bi bi-columns-gap me-1"></i> Columns
        </button>
        <ul class="dropdown-menu p-2 shadow-sm border-0">
            <li>
                <div class="form-check small"><input class="form-check-input" type="checkbox" checked
                        onchange="erpTable.toggleColumn('estimatesTable', 'ref')" id="toggle_ref"><label
                        class="form-check-label" for="toggle_ref">Estimate Name</label></div>
            </li>
            <li>
                <div class="form-check small"><input class="form-check-input" type="checkbox" checked
                        onchange="erpTable.toggleColumn('estimatesTable', 'date')" id="toggle_date"><label
                        class="form-check-label" for="toggle_date">Date</label></div>
            </li>
            <li>
                <div class="form-check small"><input class="form-check-input" type="checkbox" checked
                        onchange="erpTable.toggleColumn('estimatesTable', 'value')" id="toggle_value"><label
                        class="form-check-label" for="toggle_value">Value</label></div>
            </li>
            <li>
                <div class="form-check small"><input class="form-check-input" type="checkbox" checked
                        onchange="erpTable.toggleColumn('estimatesTable', 'team')" id="toggle_team"><label
                        class="form-check-label" for="toggle_team">Team</label></div>
            </li>

        </ul>
    </div>
    <div>
        <button id="btnCompareSelected" class="btn btn-sm btn-outline-primary me-2 shadow-sm border-0" disabled
            onclick="compareSelectedEstimates()">
            <i class="bi bi-layout-split me-1"></i> Compare Selected
        </button>
        <?php if ($canEditProject): ?>
            <?php if (empty($estimates) && ($project['status'] ?? '') !== 'booked'): ?>
            <button type="button" class="btn btn-sm btn-outline-dark me-2 shadow-sm border-0" data-bs-toggle="modal" data-bs-target="#importEstimateModal">
                <i class="bi bi-download me-1"></i> Import Estimate
            </button>
            <?php endif; ?>
            <?php if (($project['status'] ?? '') !== 'booked' || empty($estimates)): ?>
            <a href="<?= BASE_PATH ?>/estimates/add?project=<?= $project['token'] ?>" class="btn btn-sm btn-dark shadow-sm">
                <i class="bi bi-plus-lg me-1"></i> New Estimate
            </a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php 
// Show prominent import option ONLY if no estimates exist AND the project is NOT booked
if (empty($estimates) && ($project['status'] ?? '') !== 'booked'): ?>
    <div class="card border-0 shadow-sm bg-light mb-4">
        <div class="card-body p-5 text-center">
            <div class="mb-4">
                <div class="avatar-lg bg-white shadow-sm rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px;">
                    <i class="bi bi-file-earmark-plus fs-1 text-primary"></i>
                </div>
                <h5 class="fw-bold">No estimates found for this project</h5>
                <p class="text-muted">Start by creating a new estimate or import an existing one from another project.</p>
            </div>
            <div class="d-flex justify-content-center gap-3">
                <a href="<?= BASE_PATH ?>/estimates/add?project=<?= $project['token'] ?>" class="btn btn-primary px-4 py-2 rounded-pill">
                    <i class="bi bi-plus-lg me-1"></i> Create New Estimate
                </a>
                <button type="button" class="btn btn-outline-primary px-4 py-2 rounded-pill" data-bs-toggle="modal" data-bs-target="#importEstimateModal">
                    <i class="bi bi-download me-1"></i> Import from Other Project
                </button>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="d-flex flex-column gap-4">

    <!-- Helper Array setup so logic doesn't disappear -->
    <?php
    $workingDrafts = [];
    $lockedEstimates = [];
    $historicalEstimates = [];

    foreach ($estimates as $e) {
        if (!empty($e['is_snapshot']) || ($e['status'] ?? '') === 'snapshot')
            continue;

        $status = strtolower($e['status'] ?? '');

        if (!empty($e['is_locked'])) {
            $lockedEstimates[] = $e;
        } else {
            if (in_array($status, ['lost', 'inactive'])) {
                $historicalEstimates[] = $e;
            } else {
                $workingDrafts[] = $e;
            }
        }
    }
    $hasHistory = !empty($historicalEstimates);
    ?>

    <!-- Finalized & Milestone Estimates Section -->
    <?php if (($project['status'] ?? '') === 'booked'): ?>
    <div>
        <div class="d-flex align-items-center mb-3">
            <h6 class="text-uppercase fw-bold text-dark small ps-1 mb-0 letter-spacing-1">
                <i class="bi bi-shield-lock-fill me-2 text-primary"></i>Finalized & Milestone Estimates
            </h6>
            <div class="ms-3 flex-grow-1 border-top border-dark border-opacity-10"></div>
        </div>

        <div class="row g-4 mb-4">
            <?php
            $milestoneSlots = [
                'booking' => ['label' => 'Booking', 'icon' => 'bi-award', 'color' => '#0d6efd'],
                'interim' => ['label' => 'Interim', 'icon' => 'bi-hourglass-split', 'color' => '#fd7e14'],
                'draft' => ['label' => 'Contract Draft', 'icon' => 'bi-file-earmark-diff', 'color' => '#6c757d'],
                'contract' => ['label' => 'Contract', 'icon' => 'bi-patch-check', 'color' => '#198754']
            ];

            // Map locked estimates to slots
            $mappedMilestones = [];
            
            // Prioritize Locked Milestones
            foreach ($lockedEstimates as $e) {
                $type = strtolower($e['estimate_type'] ?? '');
                $label = strtolower($e['estimate_label'] ?? '');
                if (strpos($type, 'booking') !== false || strpos($label, 'booking') !== false) $mappedMilestones['booking'] = $e;
                elseif (strpos($type, 'interim') !== false || strpos($label, 'interim') !== false || strpos($label, 'booking-copy') !== false) $mappedMilestones['interim'] = $e;
                elseif (strpos($type, 'draft') !== false || strpos($label, 'draft') !== false) $mappedMilestones['draft'] = $e;
                elseif (strpos($type, 'contract') !== false || strpos($label, 'contract') !== false) $mappedMilestones['contract'] = $e;
            }

            // Fallback for Interim: If not locked, find the working 'Interim'
            if (!isset($mappedMilestones['interim'])) {
                foreach ($workingDrafts as $e) {
                    $label = strtolower($e['estimate_label'] ?? '');
                    if (strpos($label, 'interim') !== false || strpos($label, 'booking-copy') !== false) {
                        $mappedMilestones['interim'] = $e;
                        break;
                    }
                }
            }

            foreach ($milestoneSlots as $key => $slot): 
                $e = $mappedMilestones[$key] ?? null;
                $isLocked = !empty($e);
            ?>
                <div class="col-md-6 col-lg-3">
                    <?php if ($e): ?>
                        <?php
                        $isLocked = !empty($e['is_locked']);
                        $baseCost = (float) ($e['project_cost'] ?? 0);
                        $gstP = (float) ($e['gst_percentage'] ?? 18);
                        $totalWithGst = $baseCost * (1 + $gstP / 100);
                        ?>
                        <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden locked-estimate-card transition-all"
                             onclick="window.location.href='<?= BASE_PATH ?>/estimates/view/<?= $e['token'] ?>'"
                             style="cursor: pointer; border: 1px solid <?= $isLocked ? 'rgba(0,0,0,0.05)' : $slot['color'] . '40' ?> !important;">
                            
                            <div class="card-body p-4 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div class="rounded-3 d-flex align-items-center justify-content-center shadow-sm" 
                                         style="width: 40px; height: 40px; background: <?= $slot['color'] ?>15; color: <?= $slot['color'] ?>;">
                                        <i class="bi <?= $slot['icon'] ?><?= $isLocked ? '-fill' : '' ?> fs-5"></i>
                                    </div>
                                    <div class="text-end d-flex flex-column align-items-end gap-2">
                                        <input type="checkbox" class="form-check-input estimate-compare-cb m-0" 
                                               value="<?= $e['token'] ?>" onchange="updateCompareBtn()"
                                               onclick="event.stopPropagation();"
                                               style="width: 1.2rem; height: 1.2rem; cursor: pointer;">
                                        <span class="badge rounded-pill fw-bold text-uppercase" 
                                              style="font-size: 0.55rem; background: <?= $isLocked ? $slot['color'] : '#f8fafc' ?>; color: <?= $isLocked ? 'white' : $slot['color'] ?>; border: <?= $isLocked ? 'none' : '1px solid ' . $slot['color'] ?>; padding: 4px 8px;">
                                            <?= $slot['label'] ?> <?= $isLocked ? '' : '<i class="bi bi-pencil-fill ms-1"></i>' ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold text-dark mb-1 text-truncate small" title="<?= htmlspecialchars($e['estimate_label'] ?? 'Estimate') ?>">
                                    <?= !empty($e['estimate_label']) ? htmlspecialchars($e['estimate_label']) : 'Milestone Entry' ?>
                                </h6>
                                <div class="extra-small text-muted mb-3 font-monospace opacity-75">
                                    #<?= htmlspecialchars($e['quote_reference']) ?>
                                </div>
                                
                                <div class="mt-auto pt-3 border-top border-dark border-opacity-10 d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="extra-small text-muted fw-bold text-uppercase opacity-50" style="font-size: 0.55rem;"><?= $isLocked ? 'Final Value' : 'Current Value' ?></div>
                                        <div class="fw-bold text-dark mb-0" style="font-size: 0.95rem;">₹<?= number_format($totalWithGst, 0) ?></div>
                                    </div>
                                    <i class="bi <?= $isLocked ? 'bi-lock-fill text-muted opacity-25' : 'bi-arrow-right text-primary' ?>"></i>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="card h-100 rounded-4 border-dashed d-flex align-items-center justify-content-center p-4 bg-light bg-opacity-50" 
                             style="min-height: 160px; border-color: #cbd5e1 !important;">
                            <div class="text-center">
                                <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2" 
                                     style="width: 36px; height: 36px; background: #f1f5f9; color: #94a3b8;">
                                    <i class="bi <?= $slot['icon'] ?> opacity-50"></i>
                                </div>
                                <div class="fw-bold text-muted small letter-spacing-1 text-uppercase opacity-50" style="font-size: 0.65rem;">
                                    <?= $slot['label'] ?>
                                </div>
                                <div class="extra-small text-muted opacity-40">Pending Milestone</div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <style>
        .locked-estimate-card {
            transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
        }
        .locked-estimate-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1) !important;
            border-color: rgba(0,0,0,0.1) !important;
        }
        .border-dashed {
            border-style: dashed !important;
            border-width: 2px !important;
        }
        .extra-small { font-size: 0.65rem; }
    </style>

    <!-- Working Estimates Section -->
    <div>
        <h6 class="text-uppercase fw-bold text-muted small ps-1 mt-3 mb-2 letter-spacing-1">
            <i class="bi bi-pencil-square me-2 text-success"></i>Working Estimates
        </h6>
        <div class="bg-white border rounded overflow-visible">
            <table class="table table-hover align-middle mb-0" id="estimatesTable">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-3" style="width: 40px;"></th>
                        <th class="col-ref">Estimate Name</th>
                        <th class="col-date">Date</th>
                        <th class="col-value">Value</th>
                        <th class="col-team">Team</th>

                        <th class="text-end pe-3" style="width: 100px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($workingDrafts) && empty($historicalEstimates)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5 small fst-italic">
                                <i class="bi bi-journal-x text-muted fs-4 d-block mb-2 opacity-50"></i>
                                No active working estimates found.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($workingDrafts as $e): ?>
                            <tr onclick="if(!event.target.closest('.dropdown, a, button, input[type=checkbox]')) window.location.href='<?= BASE_PATH ?>/estimates/view/<?= $e['token'] ?>'"
                                style="cursor: pointer; user-select: none;">
                                <td class="ps-3">
                                    <input type="checkbox" class="form-check-input estimate-compare-cb" value="<?= $e['token'] ?>" onchange="updateCompareBtn()">
                                </td>
                                <td class="fw-medium col-ref">
                                    <div class="d-flex align-items-center mb-1">
                                        <span class="text-dark fw-bold"><?= !empty($e['estimate_label']) ? htmlspecialchars($e['estimate_label']) : '<span class="text-muted fst-italic fw-normal">Unnamed Estimate</span>' ?></span>
                                        <span class="badge bg-success text-white ms-2 bg-opacity-75" style="font-size: 0.6rem;">Working Draft</span>
                                    </div>
                                    <div class="small text-muted" style="font-size: 0.75rem;"><i class="bi bi-hash"></i><?= htmlspecialchars($e['quote_reference']) ?></div>
                                </td>
                                <td class="col-date"><?= date('d M Y', strtotime($e['proposal_date'])) ?></td>
                                <td class="col-value">
                                    <?php
                                    $baseCost = (float) ($e['project_cost'] ?? 0);
                                    $gstP = (float) ($e['gst_percentage'] ?? 18);
                                    $totalWithGst = $baseCost * (1 + $gstP / 100);
                                    ?>
                                    ₹<?= number_format($totalWithGst, 0) ?>
                                </td>
                                <td class="col-team">
                                    <div class="small text-muted text-truncate" style="max-width: 180px;" title="<?= htmlspecialchars($project['team_summary'] ?? '') ?>">
                                        <i class="bi bi-people me-1"></i> <?= $project['team_summary'] ?: 'Unassigned' ?>
                                    </div>
                                </td>

                                 <td class="text-end pe-3">
                                     <div class="dropdown">
                                         <button class="btn btn-sm btn-light border dropdown-toggle" type="button" 
                                             data-bs-toggle="dropdown" data-bs-display="static">
                                             <i class="bi bi-three-dots-vertical"></i>
                                         </button>
                                         <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                             <li><a class="dropdown-item py-2" href="<?= BASE_PATH ?>/estimates/view/<?= $e['token'] ?>"><i class="bi bi-eye me-2 text-primary"></i> View Estimate</a></li>
                                             <li><a class="dropdown-item" href="<?= BASE_PATH ?>/estimates/download/<?= $e['token'] ?>"><i class="bi bi-file-pdf me-2 text-danger"></i>Download PDF</a></li>
                                             
                                             <?php if ($canEditProject): ?>
                                                 <li><hr class="dropdown-divider"></li>
                                                 <li><a class="dropdown-item py-2" href="#" onclick="renameEstimate(<?= $e['id'] ?>, '<?= addslashes($e['estimate_label'] ?? '') ?>'); return false;"><i class="bi bi-tag me-2 text-dark"></i> Rename Estimate</a></li>
                                                 <li><a class="dropdown-item" href="<?= BASE_PATH ?>/estimates/edit/<?= $e['token'] ?>"><i class="bi bi-pencil me-2 text-success"></i>Edit</a></li>
                                                 <li><a class="dropdown-item py-2" href="#" onclick='raiseRequestModal(<?= htmlspecialchars(json_encode($e), ENT_QUOTES, "UTF-8") ?>); return false;'><i class="bi bi-megaphone me-2"></i> Raise Request</a></li>
                                                 
                                                 <?php if (($project['status'] ?? '') === 'booked'): ?>
                                                     <li><a class="dropdown-item py-2" href="#" onclick="duplicateAsOption('<?= $e['token'] ?>'); return false;"><i class="bi bi-diagram-3 me-2 text-primary"></i> Duplicate as Option</a></li>
                                                 <?php endif; ?>
                                                 

                                             <?php endif; ?>
                                         </ul>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <!-- Historical Toggle -->
                        <?php if ($hasHistory): ?>
                            <tr class="bg-light">
                                <td colspan="6" class="text-center py-2 border-top">
                                    <button class="btn btn-sm btn-link text-decoration-none text-muted" type="button" data-bs-toggle="collapse" data-bs-target=".historical-rows">
                                        <i class="bi bi-clock-history me-1"></i> Show <?= count($historicalEstimates) ?> Lost / Inactive Snapshots
                                    </button>
                                </td>
                            </tr>
                            <?php foreach ($historicalEstimates as $e): ?>
                                <tr class="collapse historical-rows bg-light bg-opacity-25 text-muted"
                                    onclick="if(!event.target.closest('.dropdown, a, button, input[type=checkbox]')) window.location.href='<?= BASE_PATH ?>/estimates/view/<?= $e['token'] ?>'"
                                    style="cursor: pointer; user-select: none;">
                                    <td class="ps-3"><input type="checkbox" class="form-check-input estimate-compare-cb" value="<?= $e['token'] ?>" onchange="updateCompareBtn()"></td>
                                    <td class="small col-ref">
                                        <div class="d-flex align-items-center mb-1">
                                            <i class="bi bi-arrow-return-right me-2 opacity-50"></i>
                                            <span class="fw-bold text-dark opacity-50"><?= !empty($e['estimate_label']) ? htmlspecialchars($e['estimate_label']) : '<span class="text-muted fst-italic fw-normal">Unnamed Estimate</span>' ?></span>
                                        </div>
                                        <div class="opacity-75" style="padding-left: 20px;">
                                            <i class="bi bi-hash"></i><?= htmlspecialchars($e['quote_reference']) ?>
                                            <span class="badge bg-secondary bg-opacity-50 text-dark ms-1" style="font-size: 0.6rem;">Snapshot</span>
                                            <?php if (!empty($e['linked_step_names'])): ?>
                                                <span class="badge bg-light text-muted border ms-1" style="font-size: 0.6rem;"><?= htmlspecialchars($e['linked_step_names']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="small col-date opacity-75"><?= date('d M Y', strtotime($e['proposal_date'])) ?></td>
                                    <td class="small col-value opacity-75">
                                        <?php
                                        $hBase = (float) ($e['project_cost'] ?? 0);
                                        $hGst = (float) ($e['gst_percentage'] ?? 18);
                                        $hTotal = $hBase * (1 + $hGst / 100);
                                        ?>
                                        ₹<?= number_format($hTotal, 0) ?>
                                    </td>
                                    <td class="col-team opacity-50"><div class="x-small">-</div></td>

                                    <td class="text-end pe-3 opacity-75">
                                        <a href="<?= BASE_PATH ?>/estimates/view/<?= $e['token'] ?>" class="btn btn-xs btn-outline-secondary" title="View Snapshot"><i class="bi bi-eye"></i></a>
                                        <a href="<?= BASE_PATH ?>/estimates/download/<?= $e['token'] ?>" class="btn btn-xs btn-outline-secondary ms-1" title="Download PDF"><i class="bi bi-file-pdf"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.erpTable) {
            erpTable.state['estimatesTable'] = {
                hiddenColumns: []
            };
            erpTable.state['milestonesTable'] = {
                hiddenColumns: []
            };
            erpTable.renderStyles('estimatesTable');
            erpTable.renderStyles('milestonesTable');
        }
    });

    function downloadPDF(token) {
        alert('PDF Generation service will be integrated here.');
    }

    function updateCompareBtn() {
        const checked = document.querySelectorAll('.estimate-compare-cb:checked');
        const btn = document.getElementById('btnCompareSelected');
        if (checked.length >= 2) {
            btn.removeAttribute('disabled');
        } else {
            btn.setAttribute('disabled', 'true');
        }
    }

    function compareSelectedEstimates() {
        const checked = document.querySelectorAll('.estimate-compare-cb:checked');
        if (checked.length < 2) return;

        let tokens = [];
        checked.forEach(cb => tokens.push(cb.value));

        window.location.href = '<?= BASE_PATH ?>/estimates/compare?tokens=' + tokens.join(',');
    }

    function markAsCurrent(estimateId) {
        if (!confirm('Are you sure you want to set this estimate as current for timeline calculations?')) return;

        const formData = new FormData();
        formData.append('estimate_id', estimateId);
        formData.append('project_id', '<?= $project['id'] ?>');

        fetch('<?= BASE_PATH ?>/api/project/mark-estimate-current', {
            method: 'POST',
            body: formData
        })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    window.refreshTab('estimates');
                } else {
                    alert('Failed to update current estimate.');
                }
            })
            .catch(err => {
                console.error(err);
                alert('Error updating current estimate.');
            });
    }

    /* sendEstimateToQC removed */

    function duplicateAsOption(token) {
        if (!confirm('Are you sure you want to duplicate this estimate as a new option? Other active estimates will be marked as registered.')) {
            return;
        }

        const formData = new FormData();
        formData.append('source_token', token);

        fetch('<?= BASE_PATH ?>/estimates/duplicate-option', {
            method: 'POST',
            body: formData
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert('Estimate duplicated successfully!');
                    window.refreshTab('estimates');
                } else {
                    alert('Error: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(err => {
                console.error(err);
                alert('Network error occurred');
            });
    }

    function renameEstimate(estimateId, currentLabel) {
        const newLabel = prompt('Enter a name for this estimate (e.g. Master Plan, Option A):', currentLabel);
        if (newLabel === null) return; // User cancelled

        const formData = new FormData();
        formData.append('estimate_id', estimateId);
        formData.append('estimate_label', newLabel);

        fetch('<?= BASE_PATH ?>/api/project/rename-estimate', {
            method: 'POST',
            body: formData
        })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    window.refreshTab('estimates');
                } else {
                    alert(data.message || 'Failed to rename estimate.');
                }
            })
            .catch(err => {
                console.error(err);
                alert('Error renaming estimate.');
            });
    }
</script>

<?php
$employees = $employees ?? [];
$masterData = $masterData ?? [];
include 'modals/discount_summary.php';
include_once 'modals/assign_team.php';
include 'modals/raise_request.php';
include 'modals/import_estimate.php';
?>