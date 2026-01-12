<div class="pagetitle">
    <h1>Estimates Requests</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= BASE_PATH ?>/dashboard">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?= BASE_PATH ?>/projects">Projects</a></li>
            <li class="breadcrumb-item active">Requests</li>
        </ol>
    </nav>
</div>

<div class="card">
    <div class="card-body pt-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="bg-light">
                    <tr>
                        <th>Project Ref</th>
                        <th>Project Name</th>
                        <th>Type</th>
                        <th>Reason</th>
                        <th>Current Cost</th>
                        <th>Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No pending requests found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $r): ?>
                            <tr>
                                <td class="fw-bold"><?= $r['project_reference'] ?></td>
                                <td><?= $r['project_name'] ?></td>
                                <td>
                                    <span class="badge bg-info-subtle text-info border border-info-subtle">
                                        <?= ucfirst(str_replace('_', ' ', $r['request_type'])) ?>
                                    </span>
                                </td>
                                <td><small class="text-muted"><?= htmlspecialchars($r['reason']) ?></small></td>
                                <td class="fw-medium">₹<?= number_format($r['final_cost']) ?></td>
                                <td class="small"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-success" onclick="updateRequest(<?= $r['id'] ?>, 'approved')">Approve</button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="updateRequest(<?= $r['id'] ?>, 'rejected')">Reject</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function updateRequest(id, status) {
        if (!confirm(`Are you sure you want to ${status} this request?`)) return;

        const formData = new FormData();
        formData.append('id', id);
        formData.append('status', status);

        fetch('<?= BASE_PATH ?>/api/project/update-request-status', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Failed to update request');
                }
            });
    }
</script>