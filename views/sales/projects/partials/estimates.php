<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="dropdown">
        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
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
            <li>
                <div class="form-check small"><input class="form-check-input" type="checkbox" checked
                        onchange="erpTable.toggleColumn('estimatesTable', 'status')" id="toggle_status"><label
                        class="form-check-label" for="toggle_status">Status</label></div>
            </li>
        </ul>
    </div>
    <div>
        <button id="btnCompareSelected" class="btn btn-sm btn-primary me-2" disabled
            onclick="compareSelectedEstimates()">
            <i class="bi bi-layout-split"></i> Compare Selected
        </button>
        <a href="<?= BASE_PATH ?>/estimates/add?project=<?= $project['token'] ?>" class="btn btn-sm btn-dark">
            <i class="bi bi-plus-lg"></i> New Estimate
        </a>
    </div>
</div>

<div class="d-flex flex-column gap-4">

    <!-- Helper Array setup so logic doesn't disappear -->
    <?php
    $workingDrafts = [];
    $lockedMilestones = [];
    $historicalEstimates = [];

    foreach ($estimates as $e) {
        if (!empty($e['is_snapshot']) || ($e['status'] ?? '') === 'snapshot')
            continue;

        $status = strtolower($e['status'] ?? '');

        if (empty($e['is_locked'])) {
            if (in_array($status, ['lost', 'inactive'])) {
                $historicalEstimates[] = $e;
            } else {
                $workingDrafts[] = $e;
            }
        } else {
            if (!empty($e['estimate_type']) && in_array($e['estimate_type'], ['Booking', 'Interim', 'Contract Draft', 'Contract'])) {
                $lockedMilestones[] = $e;
            } else if (stripos($e['linked_step_names'] ?? '', 'Contract') !== false) {
                $lockedMilestones[] = $e;
            } else {
                $historicalEstimates[] = $e;
            }
        }
    }
    $hasHistory = !empty($historicalEstimates);
    ?>

    <!-- Milestone Estimates Section -->
    <div>
        <h6 class="text-uppercase fw-bold text-muted small ps-1 mb-2 letter-spacing-1">
            <i class="bi bi-pin-angle-fill me-2" style="color: #000;"></i>Permanent Milestone Estimates
        </h6>
        <?php if (empty($lockedMilestones)): ?>
            <div class="bg-white border rounded p-5 text-center text-muted small fst-italic shadow-sm">
                <i class="bi bi-shield-lock text-muted fs-3 d-block mb-3 opacity-50"></i>
                No permanent locked milestones yet. <br> These are automatically created when project stages advance.
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($lockedMilestones as $e): ?>
                    <?php
                    $baseCost = (float) ($e['project_cost'] ?? 0);
                    $gstP = (float) ($e['gst_percentage'] ?? 18);
                    $totalWithGst = $baseCost * (1 + $gstP / 100);
                    $stageName = !empty($e['estimate_type']) ? strtoupper(htmlspecialchars($e['estimate_type'])) : 'LOCKED MILESTONE';
                    $stageIcon = 'bi-shield-check';
                    $stageColor = '#4f46e5';
                    if (strpos(strtolower($stageName), 'booking') !== false) { $stageIcon = 'bi-book'; $stageColor = '#000000'; }
                    elseif (strpos(strtolower($stageName), 'interim') !== false) { $stageIcon = 'bi-hourglass-split'; $stageColor = '#000000'; }
                    elseif (strpos(strtolower($stageName), 'draft') !== false) { $stageIcon = 'bi-file-earmark-text'; $stageColor = '#000000'; }
                    elseif (strpos(strtolower($stageName), 'contract') !== false) { $stageIcon = 'bi-patch-check-fill'; $stageColor = '#000000'; }
                    ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="card h-100 border-0 shadow-sm rounded-4 position-relative overflow-hidden transition-all hover-lift"
                             style="cursor: pointer; transition: transform 0.2s, box-shadow 0.2s;"
                             onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 10px 20px rgba(0,0,0,0.1)'"
                             onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 0.125rem 0.25rem rgba(0,0,0,0.075)'"
                             onclick="if(!event.target.closest('.dropdown, a, button')) window.location.href='<?= BASE_PATH ?>/estimates/view/<?= $e['token'] ?>'">
                            
                            <!-- Top Accent Bar -->
                            <div class="position-absolute top-0 start-0 w-100" style="height: 4px; background-color: <?= $stageColor ?>;"></div>
                            
                            <div class="card-body p-4 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div class="d-flex align-items-center mb-1">
                                        <div class="bg-light rounded p-2 me-2 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                            <i class="bi <?= $stageIcon ?>" style="color: <?= $stageColor ?>;"></i>
                                        </div>
                                        <span class="badge text-white" style="font-size: 0.65rem; background-color: <?= $stageColor ?>; letter-spacing: 0.5px;">
                                            <?= $stageName ?>
                                        </span>
                                    </div>
                                    <div class="dropdown z-3">
                                        <button class="btn btn-sm btn-link text-muted p-0 border-0 text-decoration-none" type="button" data-bs-toggle="dropdown">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="z-index: 1050;">
                                            <li><a class="dropdown-item py-2" href="#" onclick="renameEstimate(<?= $e['id'] ?>, '<?= addslashes($e['estimate_label'] ?? '') ?>'); return false;"><i class="bi bi-tag me-2"></i> Rename</a></li>
                                            <li><a class="dropdown-item py-2" href="<?= BASE_PATH ?>/estimates/view/<?= $e['token'] ?>"><i class="bi bi-eye me-2 text-primary"></i>View Estimate</a></li>
                                            <li><span class="dropdown-item text-muted"><i class="bi bi-lock-fill me-2 text-danger"></i>Edit (Locked)</span></li>
                                            <li><a class="dropdown-item py-2" href="<?= BASE_PATH ?>/estimates/download/<?= $e['token'] ?>"><i class="bi bi-file-pdf me-2 text-danger"></i>Download PDF</a></li>
                                        </ul>
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold text-dark mb-1 text-truncate" title="<?= !empty($e['estimate_label']) ? htmlspecialchars($e['estimate_label']) : 'Unnamed Estimate' ?>">
                                    <?= !empty($e['estimate_label']) ? htmlspecialchars($e['estimate_label']) : '<span class="text-muted fst-italic fw-normal">Unnamed Estimate</span>' ?>
                                </h6>
                                <div class="small text-muted mb-3 font-monospace" style="font-size: 0.75rem;">
                                    <i class="bi bi-hash"></i><?= htmlspecialchars($e['quote_reference']) ?>
                                </div>
                                
                                <div class="mt-auto pt-3 border-top">
                                    <div class="d-flex justify-content-between align-items-end">
                                        <div>
                                            <div class="text-muted" style="font-size: 0.65rem; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;">Date</div>
                                            <div class="small fw-medium text-dark"><?= date('d M Y', strtotime($e['proposal_date'])) ?></div>
                                        </div>
                                        <div class="text-end">
                                            <div class="text-muted" style="font-size: 0.65rem; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;">Total Value</div>
                                            <div class="fw-bold text-dark">₹<?= number_format($totalWithGst, 0) ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Working Estimates Section -->
    <div>
        <h6 class="text-uppercase fw-bold text-muted small ps-1 mt-3 mb-2 letter-spacing-1">
            <i class="bi bi-pencil-square me-2 text-success"></i>Working Estimates
        </h6>
        <div class="table-responsive overflow-visible bg-white border rounded">
            <table class="table table-hover align-middle mb-0" id="estimatesTable">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-3" style="width: 40px;"></th>
                        <th class="col-ref">Estimate Name</th>
                        <th class="col-date">Date</th>
                        <th class="col-value">Value</th>
                        <th class="col-team">Team</th>
                        <th class="col-status">Status</th>
                        <th class="text-end pe-3" style="width: 100px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($workingDrafts) && empty($historicalEstimates)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5 small fst-italic">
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
                                <td class="col-status">
                                    <?php
                                    $s = $e['status'];
                                    $cls = match ($s) { 'active' => 'success', 'booked' => 'primary', 'lost' => 'danger', 'inactive' => 'warning', 'on_hold' => 'warning', default => 'secondary'};
                                    ?>
                                    <span class="badge bg-<?= $cls ?> rounded-pill px-2"><?= ucfirst($s) ?></span>
                                </td>
                                <td class="text-end pe-3">
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-light border dropdown-toggle" type="button" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                            <li><a class="dropdown-item py-2" href="#" onclick="renameEstimate(<?= $e['id'] ?>, '<?= addslashes($e['estimate_label'] ?? '') ?>'); return false;"><i class="bi bi-tag me-2"></i> Rename Estimate</a></li>
                                            <li><a class="dropdown-item py-2" href="<?= BASE_PATH ?>/estimates/view/<?= $e['token'] ?>"><i class="bi bi-eye me-2 text-primary"></i> View Estimate</a></li>
                                            <li><a class="dropdown-item" href="<?= BASE_PATH ?>/estimates/edit/<?= $e['token'] ?>"><i class="bi bi-pencil me-2 text-success"></i>Edit</a></li>
                                            <li><a class="dropdown-item" href="<?= BASE_PATH ?>/estimates/download/<?= $e['token'] ?>"><i class="bi bi-file-pdf me-2 text-danger"></i>Download PDF</a></li>
                                            <li><a class="dropdown-item py-2" href="#" onclick='raiseRequestModal(<?= htmlspecialchars(json_encode($e), ENT_QUOTES, "UTF-8") ?>); return false;'><i class="bi bi-megaphone me-2"></i> Raise Request</a></li>
                                            <li><a class="dropdown-item py-2" href="#" onclick="duplicateAsOption('<?= $e['token'] ?>'); return false;"><i class="bi bi-diagram-3 me-2 text-primary"></i> Duplicate as Option</a></li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <!-- Historical Toggle -->
                        <?php if ($hasHistory): ?>
                            <tr class="bg-light">
                                <td colspan="7" class="text-center py-2 border-top">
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
                                    <td class="col-status opacity-75">
                                        <span class="badge bg-secondary bg-opacity-25 text-secondary rounded-pill px-2">Inactive</span>
                                    </td>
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
include 'modals/discount_summary.php';
include_once 'modals/assign_team.php';
include 'modals/raise_request.php';
?>