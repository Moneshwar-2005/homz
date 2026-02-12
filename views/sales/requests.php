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

<div class="card mb-4">
    <div class="card-body pt-3">
        <div class="d-flex align-items-center justify-content-between">
            <ul class="nav nav-pills nav-pills-bg-soft">
                <li class="nav-item">
                    <a class="nav-link <?= $status === 'pending' ? 'active' : '' ?>" href="<?= BASE_PATH ?>/projects/requests?status=pending">Pending</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $status === 'approved' ? 'active' : '' ?>" href="<?= BASE_PATH ?>/projects/requests?status=approved">Approved</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $status === 'rejected' ? 'active' : '' ?>" href="<?= BASE_PATH ?>/projects/requests?status=rejected">Rejected</a>
                </li>
            </ul>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body pt-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle custom-table">
                <thead>
                    <tr>
                        <th>Project Info</th>
                        <th>Type</th>
                        <th>Reason / Notes</th>
                        <th>Project Cost</th>
                        <th>Requested By</th>
                        <th>Date</th>
                        <?php if ($status === 'pending'): ?>
                            <th class="text-end">Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="<?= $status === 'pending' ? 7 : 6 ?>" class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-1 d-block mb-3 opacity-25"></i>
                                No <?= $status ?> requests found.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $r): ?>
                            <tr>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="fw-bold text-dark"><?= htmlspecialchars($r['project_name']) ?></span>
                                        <small class="text-muted ls-wide uppercase" style="font-size: 10px;"><?= $r['project_reference'] ?></small>
                                        <?php if ($r['estimate_token']): ?>
                                            <a href="<?= BASE_PATH ?>/estimates/view?token=<?= $r['estimate_token'] ?>" class="badge bg-light text-primary border mt-1 w-fit-content" target="_blank">
                                                <i class="bi bi-eye mr-1"></i> View Est
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-3">
                                        <?= ucfirst(str_replace(['_discount', '_'], [' ', ' '], $r['request_type'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="text-wrap" style="max-width: 300px;">
                                        <small class="text-muted d-block"><?= nl2br(htmlspecialchars($r['reason'])) ?></small>
                                    </div>
                                </td>
                                <td class="fw-medium text-dark">₹<?= number_format($r['final_cost']) ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 28px; height: 28px; font-size: 12px;">
                                            <?= strtoupper(substr($r['created_by_name'] ?? 'U', 0, 1)) ?>
                                        </div>
                                        <small class="fw-medium"><?= htmlspecialchars($r['created_by_name'] ?? 'N/A') ?></small>
                                    </div>
                                </td>
                                <td class="small text-muted">
                                    <span class="d-block"><?= date('d M Y', strtotime($r['created_at'])) ?></span>
                                    <span class="opacity-50"><?= date('h:i A', strtotime($r['created_at'])) ?></span>
                                </td>
                                <?php if ($status === 'pending'): ?>
                                    <td class="text-end">
                                        <div class="btn-group shadow-sm">
                                            <button class="btn btn-sm btn-white border" onclick="updateRequest(<?= $r['id'] ?>, 'approved')" title="Approve">
                                                <i class="bi bi-check-circle text-success"></i>
                                            </button>
                                            <button class="btn btn-sm btn-white border" onclick="updateRequest(<?= $r['id'] ?>, 'rejected')" title="Reject">
                                                <i class="bi bi-x-circle text-danger"></i>
                                            </button>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    .w-fit-content {
        width: fit-content;
    }

    .custom-table thead th {
        background: #f8f9fa;
        text-transform: uppercase;
        font-size: 11px;
        letter-spacing: 0.5px;
        font-weight: 700;
        color: #6c757d;
        padding: 12px 15px;
    }

    .nav-pills-bg-soft .nav-link {
        color: #6c757d;
        font-weight: 500;
    }

    .nav-pills-bg-soft .nav-link.active {
        background-color: var(--bs-primary);
    }
</style>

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