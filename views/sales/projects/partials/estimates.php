<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="dropdown">
        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
            <i class="bi bi-columns-gap me-1"></i> Columns
        </button>
        <ul class="dropdown-menu p-2 shadow-sm border-0">
            <li>
                <div class="form-check small"><input class="form-check-input" type="checkbox" checked
                        onchange="erpTable.toggleColumn('estimatesTable', 'ref')" id="toggle_ref"><label
                        class="form-check-label" for="toggle_ref">Reference</label></div>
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
    <a href="<?= BASE_PATH ?>/estimates/add?project=<?= $project['token'] ?>" class="btn btn-sm btn-dark">
        <i class="bi bi-plus-lg"></i> New Estimate
    </a>
</div>

<div class="table-responsive overflow-visible">
    <table class="table table-hover align-middle" id="estimatesTable">
        <thead class="bg-light">
            <tr>
                <th class="ps-3 col-ref">Ref</th>
                <th class="col-date">Date</th>
                <th class="col-value">Value</th>
                <th class="col-team">Team</th>
                <th class="col-status">Status</th>
                <th class="text-end pe-3">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $primaryEstimates = [];
            $historicalEstimates = [];

            foreach ($estimates as $e) {
                // Filter out snapshots from the list
                if (!empty($e['is_snapshot']) || ($e['status'] ?? '') === 'snapshot')
                    continue;

                $status = strtolower($e['status'] ?? '');

                // 1. Always show Active or Booked estimates, or Current marked ones
                if ($status === 'active' || $status === 'booked' || !empty($e['is_current'])) {
                    $primaryEstimates[] = $e;
                    continue;
                }

                // 2. Show Drafts that are NOT locked
                if (empty($e['is_locked'])) {
                    $primaryEstimates[] = $e;
                    continue;
                }

                // 3. Show Locked estimates ONLY if they are CONTRACTS
                if (stripos($e['linked_step_names'] ?? '', 'Contract') !== false) {
                    $primaryEstimates[] = $e;
                    continue;
                }

                // 4. Everything else (Locked non-contracts) -> History
                $historicalEstimates[] = $e;
            }

            $hasHistory = !empty($historicalEstimates);
            $visibleList = $primaryEstimates; // Start with primary
            ?>

            <?php if (empty($visibleList) && empty($historicalEstimates)): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">No estimates found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($visibleList as $e): ?>
                    <tr onclick="window.location.href='<?= BASE_PATH ?>/estimates/edit/<?= $e['token'] ?>'"
                        style="cursor: pointer;">
                        <td class="ps-3 fw-medium col-ref">
                            <div class="d-flex align-items-center">
                                <span class="text-dark"><?= $e['quote_reference'] ?></span>
                                <?php if (!empty($e['is_current'])): ?>
                                    <span class="badge bg-primary ms-2" style="font-size: 0.6rem;">CURRENT</span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($e['estimate_label'])): ?>
                                <div class="small text-primary fw-bold mt-1"><i
                                        class="bi bi-tag-fill me-1"></i><?= $e['estimate_label'] ?></div>
                            <?php endif; ?>

                            <?php if (!empty($e['is_locked']) || !empty($e['linked_step_names'])): ?>
                                <div class="mt-1">
                                    <?php if (stripos($e['linked_step_names'] ?? '', 'Contract') !== false): ?>
                                        <span class="badge bg-success" style="font-size: 0.6rem;"><i class="bi bi-patch-check-fill"></i>
                                            CONTRACT</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger" style="font-size: 0.6rem;"><i class="bi bi-lock-fill"></i>
                                            <?= !empty($e['linked_step_names']) ? $e['linked_step_names'] : (!empty($e['locked_at_stage']) ? 'Stage ' . $e['locked_at_stage'] : 'Locked') ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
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
                            <div class="small text-muted mb-1"><i class="bi bi-person-badge me-1"></i> RM:
                                <?= $project['rm_name'] ?: 'N/A' ?>
                            </div>
                            <div class="small text-muted"><i class="bi bi-palette me-1"></i> Designer:
                                <?= $project['designer_name'] ?: 'N/A' ?>
                            </div>
                        </td>
                        <td class="col-status">
                            <?php
                            $s = $e['status'];
                            $cls = match ($s) { 'active' => 'success', 'booked' => 'primary', 'draft' => 'secondary', 'lost' => 'danger', 'on_hold' => 'warning', default => 'warning'};
                            ?>
                            <span class="badge bg-<?= $cls ?> rounded-pill px-2"><?= ucfirst($s) ?></span>
                            <?php if (!empty($e['qc_status']) && $e['qc_status'] != 'pending'): ?>
                                <span class="badge bg-info bg-opacity-25 text-dark border-info border ms-1"
                                    style="font-size: 0.6rem;">QC: <?= ucfirst($e['qc_status']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end pe-3" onclick="event.stopPropagation();">
                            <div class="dropdown">
                                <button class="btn btn-sm btn-light border dropdown-toggle" type="button"
                                    data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">

                                    <?php if (empty($e['is_current'])): ?>
                                        <li><a class="dropdown-item py-2 text-primary fw-bold" href="#"
                                                onclick="markAsCurrent(<?= $e['id'] ?>); return false;"><i
                                                    class="bi bi-pin-angle-fill me-2"></i> Mark as Current</a></li>
                                        <div class="dropdown-divider"></div>
                                    <?php endif; ?>

                                    <li><a class="dropdown-item py-2" href="#"
                                            onclick="renameEstimate(<?= $e['id'] ?>, '<?= addslashes($e['estimate_label'] ?? '') ?>'); return false;"><i
                                                class="bi bi-tag me-2"></i> Rename Estimate</a></li>

                                    <?php if (empty($e['is_locked'])): ?>
                                        <li><a class="dropdown-item" href="<?= BASE_PATH ?>/estimates/edit/<?= $e['token'] ?>"><i
                                                    class="bi bi-pencil me-2"></i>Edit</a></li>
                                    <?php endif; ?>
                                    <li><a class="dropdown-item"
                                            href="<?= BASE_PATH ?>/estimates/download/<?= $e['token'] ?>"><i
                                                class="bi bi-file-pdf me-2"></i>Download PDF</a></li>
                                    <li><a class="dropdown-item py-2" href="#"
                                            onclick='raiseRequestModal(<?= htmlspecialchars(json_encode($e), ENT_QUOTES, "UTF-8") ?>); return false;'>
                                            <i class="bi bi-megaphone me-2"></i> Raise Request
                                        </a></li>

                                    <li><a class="dropdown-item py-2" href="#"
                                            onclick="duplicateAsOption('<?= $e['token'] ?>'); return false;"><i
                                                class="bi bi-diagram-3 me-2"></i> Duplicate as Option</a></li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <!-- Historical Toggle -->
                <?php if ($hasHistory): ?>
                    <tr class="bg-light">
                        <td colspan="6" class="text-center py-2">
                            <button class="btn btn-sm btn-link text-decoration-none text-muted" type="button"
                                data-bs-toggle="collapse" data-bs-target=".historical-rows">
                                <i class="bi bi-clock-history me-1"></i> Show <?= count($historicalEstimates) ?> System
                                Snapshots
                            </button>
                        </td>
                    </tr>
                    <?php foreach ($historicalEstimates as $e): ?>
                        <tr class="collapse historical-rows bg-light bg-opacity-25 text-muted"
                            onclick="window.location.href='<?= BASE_PATH ?>/estimates/edit/<?= $e['token'] ?>'"
                            style="cursor: pointer;">
                            <td class="ps-3 small col-ref">
                                <i class="bi bi-arrow-return-right me-2 opacity-50"></i>
                                <?= $e['quote_reference'] ?>
                                <span class="badge bg-secondary bg-opacity-50 text-dark ms-1"
                                    style="font-size: 0.6rem;">Snapshot</span>
                                <?php if (!empty($e['linked_step_names'])): ?>
                                    <span class="badge bg-light text-muted border ms-1"
                                        style="font-size: 0.6rem;"><?= $e['linked_step_names'] ?></span>
                                <?php endif; ?>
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
                            <td class="col-team opacity-50">
                                <div class="x-small">-</div>
                            </td>
                            <td class="col-status opacity-75">
                                <span class="badge bg-secondary bg-opacity-25 text-secondary rounded-pill px-2">Locked</span>
                            </td>
                            <td class="text-end pe-3 opacity-75" onclick="event.stopPropagation();">
                                <a href="<?= BASE_PATH ?>/estimates/edit/<?= $e['token'] ?>"
                                    class="btn btn-xs btn-outline-secondary" title="View Snapshot"><i class="bi bi-eye"></i></a>
                                <a href="<?= BASE_PATH ?>/estimates/download/<?= $e['token'] ?>"
                                    class="btn btn-xs btn-outline-secondary ms-1" title="Download PDF"><i
                                        class="bi bi-file-pdf"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>

            <?php endif; ?>
    </table>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.erpTable) {
            erpTable.state['estimatesTable'] = {
                hiddenColumns: []
            };
            erpTable.renderStyles('estimatesTable');
        }
    });

    function downloadPDF(token) {
        alert('PDF Generation service will be integrated here.');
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
                    location.reload();
                } else {
                    alert('Failed to update current estimate.');
                }
            })
            .catch(err => {
                console.error(err);
                alert('Error updating current estimate.');
            });
    }

    function sendEstimateToQC(estimateId) {
        if (!confirm('Are you sure you want to send this estimate to QC for review?')) return;

        const formData = new FormData();
        formData.append('estimate_id', estimateId);

        fetch('<?= BASE_PATH ?>/api/estimate/send-to-qc', {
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
                alert('Error sending estimate to QC');
            });
    }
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
                    window.location.reload();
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
                    location.reload();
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
include 'modals/assign_team.php';
include 'modals/raise_request.php';
?>