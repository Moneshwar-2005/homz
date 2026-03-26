<?php
$modalConfig = [
    'id' => 'teamHistoryModal',
    'title' => 'Project Team History',
    'size' => 'modal-lg'
];

unset($modalFooter);
ob_start(); ?>
<div class="table-responsive">
    <table class="table table-sm small align-middle">
        <thead class="bg-light">
            <tr>
                <th>Member</th>
                <th>Role</th>
                <th>Assigned At</th>
                <th>Removed At</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($teamHistory)): ?>
                <?php foreach ($teamHistory as $h): ?>
                    <tr>
                        <td>
                            <div class="fw-bold">
                                <?= htmlspecialchars($h['full_name']) ?>
                            </div>
                            <div class="text-muted x-small">
                                <?= htmlspecialchars($h['job_position'] ?? '') ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">
                                <?= $h['role'] ?>
                            </span>
                        </td>
                        <td>
                            <div>
                                <?= date('d M Y, h:i A', strtotime($h['assigned_at'])) ?>
                            </div>
                            <div class="text-muted x-small">By:
                                <?= htmlspecialchars($h['assigned_by_name'] ?? 'System') ?>
                            </div>
                        </td>
                        <td>
                            <?php if ($h['removed_at']): ?>
                                <div>
                                    <?= date('d M Y, h:i A', strtotime($h['removed_at'])) ?>
                                </div>
                                <div class="text-muted x-small">By:
                                    <?= htmlspecialchars($h['removed_by_name'] ?? '-') ?>
                                </div>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($h['status'] === 'active'): ?>
                                <span class="badge bg-success-subtle text-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary">Removed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="text-center text-muted py-3">No history records found</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php $modalBody = ob_get_clean(); ?>

<?php ob_start(); ?>
<button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
<?php $modalFooter = ob_get_clean(); ?>

<?php include __DIR__ . '/../../../../components/modal.php'; ?>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('teamHistoryModal');
        if (modal) document.body.appendChild(modal);
    });
</script>