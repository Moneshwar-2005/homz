<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="dropdown">
        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
            <i class="bi bi-columns-gap me-1"></i> Columns
        </button>
        <ul class="dropdown-menu p-2 shadow-sm border-0">
            <li>
                <div class="form-check small"><input class="form-check-input" type="checkbox" checked onchange="erpTable.toggleColumn('estimatesTable', 'ref')" id="toggle_ref"><label class="form-check-label" for="toggle_ref">Reference</label></div>
            </li>
            <li>
                <div class="form-check small"><input class="form-check-input" type="checkbox" checked onchange="erpTable.toggleColumn('estimatesTable', 'date')" id="toggle_date"><label class="form-check-label" for="toggle_date">Date</label></div>
            </li>
            <li>
                <div class="form-check small"><input class="form-check-input" type="checkbox" checked onchange="erpTable.toggleColumn('estimatesTable', 'value')" id="toggle_value"><label class="form-check-label" for="toggle_value">Value</label></div>
            </li>
            <li>
                <div class="form-check small"><input class="form-check-input" type="checkbox" checked onchange="erpTable.toggleColumn('estimatesTable', 'team')" id="toggle_team"><label class="form-check-label" for="toggle_team">Team</label></div>
            </li>
            <li>
                <div class="form-check small"><input class="form-check-input" type="checkbox" checked onchange="erpTable.toggleColumn('estimatesTable', 'status')" id="toggle_status"><label class="form-check-label" for="toggle_status">Status</label></div>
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
            <?php if (empty($estimates)): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">No estimates found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($estimates as $e): ?>
                    <tr>
                        <td class="ps-3 fw-medium col-ref">
                            <?= $e['quote_reference'] ?>
                            <?php if (!empty($e['is_current'])): ?>
                                <span class="badge bg-primary ms-1" style="font-size: 0.6rem;">Current</span>
                            <?php endif; ?>
                        </td>
                        <td class="col-date"><?= date('d M Y', strtotime($e['proposal_date'])) ?></td>
                        <td class="col-value">₹<?= number_format($e['project_cost'] ?? 0) ?></td>
                        <td class="col-team">
                            <div class="small text-muted mb-1"><i class="bi bi-person-badge me-1"></i> RM: <?= $project['rm_name'] ?: 'Not Assigned' ?></div>
                            <div class="small text-muted"><i class="bi bi-palette me-1"></i> Designer: <?= $project['designer_name'] ?: 'Not Assigned' ?></div>
                        </td>
                        <td class="col-status">
                            <?php $s = $e['status'];
                            $cls = match ($s) {
                                'active' => 'success',
                                'booked' => 'primary',
                                'draft' => 'secondary',
                                'lost' => 'danger',
                                'on_hold' => 'warning',
                                default => 'warning'
                            }; ?>
                            <span class="badge bg-<?= $cls ?> rounded-pill px-2"><?= ucfirst($s) ?></span>

                            <?php
                            // Show QC Status Badge
                            $qcStatus = $e['qc_status'] ?? 'pending';
                            if (empty($qcStatus)) $qcStatus = 'pending';

                            $qcBadges = [
                                'sent_to_qc' => '<span class="badge bg-warning text-dark ms-1" style="font-size: 0.65rem;"><i class="bi bi-hourglass-split"></i> QC Pending</span>',
                                'qc_in_progress' => '<span class="badge bg-info ms-1" style="font-size: 0.65rem;"><i class="bi bi-gear-fill"></i> QC Review</span>',
                                'qc_approved' => '<span class="badge bg-success ms-1" style="font-size: 0.65rem;"><i class="bi bi-check-circle-fill"></i> QC OK</span>',
                                'qc_rejected' => '<span class="badge bg-danger ms-1" style="font-size: 0.65rem;"><i class="bi bi-x-circle-fill"></i> QC Rejected</span>'
                            ];
                            if (isset($qcBadges[$qcStatus])) {
                                echo $qcBadges[$qcStatus];
                            }
                            ?>
                        </td>
                        <td class="text-end pe-3">
                            <?php
                            // Check if estimate is locked for editing/downloading
                            $isLocked = in_array($qcStatus, ['sent_to_qc', 'qc_in_progress']);
                            ?>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-light border" type="button" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                    <li><a class="dropdown-item py-2" href="<?= BASE_PATH ?>/estimates/view/<?= $e['token'] ?>"><i class="bi bi-eye me-2"></i> View</a></li>
                                    <?php if ($e['status'] !== 'booked' && !$isLocked): ?>
                                        <li><a class="dropdown-item py-2" href="<?= BASE_PATH ?>/estimates/edit/<?= $e['token'] ?>"><i class="bi bi-pencil me-2"></i> Edit</a></li>
                                    <?php elseif ($isLocked): ?>
                                        <li><a class="dropdown-item py-2 text-muted disabled" href="javascript:void(0)" onclick="alert('Editing locked: Estimate is under QC review'); return false;"><i class="bi bi-lock me-2"></i> Edit (Locked)</a></li>
                                    <?php endif; ?>
                                    <li><a class="dropdown-item py-2" href="<?= BASE_PATH ?>/estimates/add?project=<?= $project['token'] ?>&source=<?= $e['token'] ?>"><i class="bi bi-copy me-2"></i> Revise</a></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="showDiscountSummary(<?= htmlspecialchars(json_encode($e)) ?>)"><i class="bi bi-calculator me-2"></i> Highlights</a></li>
                                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="raiseRequestModal(<?= htmlspecialchars(json_encode($e)) ?>)"><i class="bi bi-megaphone me-2"></i> Raise Request</a></li>
                                    <?php
                                    // Show Send to QC option if not already sent
                                    if ($qcStatus === 'pending' && $e['status'] !== 'booked'):
                                    ?>
                                        <li><a class="dropdown-item py-2 text-warning" href="javascript:void(0)" onclick="sendEstimateToQC(<?= $e['id'] ?>)"><i class="bi bi-send me-2"></i> Send to QC</a></li>
                                    <?php endif; ?>
                                    <?php if (empty($e['is_current'])): ?>
                                        <li><a class="dropdown-item py-2 text-primary" href="javascript:void(0)" onclick="markAsCurrent(<?= $e['id'] ?>)"><i class="bi bi-check-circle me-2"></i> Set as Current</a></li>
                                    <?php endif; ?>
                                    <li>
                                        <hr class="dropdown-divider">
                                    </li>
                                    <?php if (!$isLocked && $qcStatus === 'qc_approved'): ?>
                                        <li><a class="dropdown-item py-2 text-primary" href="javascript:void(0)" onclick="downloadPDF('<?= $e['token'] ?>')"><i class="bi bi-file-pdf me-2"></i> Download PDF</a></li>
                                    <?php elseif ($isLocked): ?>
                                        <li><a class="dropdown-item py-2 text-muted disabled" href="javascript:void(0)" onclick="alert('Download blocked: QC approval required'); return false;"><i class="bi bi-lock me-2"></i> Download (Locked)</a></li>
                                    <?php else: ?>
                                        <li><a class="dropdown-item py-2 text-primary" href="javascript:void(0)" onclick="downloadPDF('<?= $e['token'] ?>')"><i class="bi bi-file-pdf me-2"></i> Download PDF</a></li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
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
</script>

<?php
include 'modals/discount_summary.php';
include 'modals/assign_team.php';
include 'modals/raise_request.php';
?>