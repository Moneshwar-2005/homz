<style>
    .request-tabs {
        background: #fff;
        padding: 8px;
        border-radius: 12px;
        display: inline-flex;
        gap: 4px;
        margin-bottom: 24px;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.03);
        border: 1px solid #eef2f6;
    }

    .request-tabs .nav-link {
        border-radius: 8px;
        padding: 10px 24px;
        font-weight: 600;
        font-size: 0.9rem;
        color: #64748b;
        transition: all 0.2s;
        border: none;
    }

    .request-tabs .nav-link:hover {
        background: #f8fafc;
        color: #1e293b;
    }

    .request-tabs .nav-link.active {
        background: #6366f1;
        color: #fff;
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.2);
    }

    /* Table Styling */
    .requests-card {
        background: #fff;
        border-radius: 16px;
        border: 1px solid #eef2f6;
        box-shadow: 0 4px 24px rgba(0, 0, 0, 0.02);
        overflow: hidden;
    }

    .table.custom-requests-table {
        margin-bottom: 0;
    }

    .table.custom-requests-table thead th {
        background: #f8fafc;
        padding: 16px 20px;
        font-size: 0.75rem;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-bottom: 1px solid #f1f5f9;
    }

    .table.custom-requests-table tbody td {
        padding: 18px 20px;
        vertical-align: middle;
        border-bottom: 1px solid #f8fafc;
    }

    .table.custom-requests-table tbody tr:last-child td {
        border-bottom: none;
    }

    .table.custom-requests-table tbody tr:hover {
        background: #fdfdfd;
    }

    /* Cell Components */
    .project-info .title {
        font-weight: 700;
        color: #1e293b;
        font-size: 0.95rem;
        display: block;
        margin-bottom: 2px;
    }

    .project-info .ref {
        font-size: 0.75rem;
        color: #94a3b8;
        font-family: 'JetBrains Mono', monospace;
    }

    .type-badge {
        font-size: 0.75rem;
        font-weight: 700;
        padding: 6px 12px;
        border-radius: 6px;
        text-transform: uppercase;
        display: inline-block;
    }

    .type-special_discount {
        background: #eef2ff;
        color: #4f46e5;
        border: 1px solid #e0e7ff;
    }

    .type-branch_additional_discount {
        background: #fff7ed;
        color: #c2410c;
        border: 1px solid #ffedd5;
    }

    .type-complimentary_discount {
        background: #f0fdf4;
        color: #15803d;
        border: 1px solid #dcfce7;
    }

    .cost-value {
        font-weight: 800;
        color: #1e293b;
        font-size: 1rem;
    }

    .user-pill {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 6px 14px;
        background: #f8fafc;
        border: 1px solid #f1f5f9;
        border-radius: 100px;
    }

    .user-pill .avatar {
        width: 24px;
        height: 24px;
        background: #6366f1;
        color: #fff;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.75rem;
        font-weight: 700;
    }

    .user-pill span {
        font-size: 0.85rem;
        font-weight: 500;
        color: #475569;
    }

    .action-btns {
        display: flex;
        gap: 8px;
    }

    .btn-action-circle {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e2e8f0;
        background: #fff;
        color: #64748b;
        transition: all 0.2s;
    }

    .btn-action-circle:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    }

    .btn-action-circle.approve:hover {
        background: #22c55e;
        border-color: #22c55e;
        color: #fff;
    }

    .btn-action-circle.reject:hover {
        background: #ef4444;
        border-color: #ef4444;
        color: #fff;
    }

    .empty-state {
        padding: 80px 40px;
        text-align: center;
    }

    .empty-state i {
        font-size: 4rem;
        color: #e2e8f0;
        margin-bottom: 20px;
        display: block;
    }

    .empty-state h3 {
        color: #1e293b;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .empty-state p {
        color: #94a3b8;
        max-width: 400px;
        margin: 0 auto;
    }
</style>

<?php
$breadcrumb = [
    'title' => 'Special Requests',
    'items' => [
        ['label' => 'Projects', 'link' => BASE_PATH . '/projects'],
        ['label' => 'Special Requests']
    ],
    'buttons' => [
        [
            'label' => 'Back to Projects',
            'icon' => 'bi bi-arrow-left',
            'link' => BASE_PATH . '/projects',
            'class' => 'btn-action'
        ]
    ]
];
include __DIR__ . '/../components/breadcrumb.php';
?>

<div class="requests-container">
    <ul class="nav nav-pills gap-2 mb-4" id="requestTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link <?= $status === 'pending' ? 'active' : '' ?>"
                onclick="window.location.href='?status=pending'">
                Pending Requests
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link <?= $status === 'approved' ? 'active' : '' ?>"
                onclick="window.location.href='?status=approved'">
                Approved
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link <?= $status === 'rejected' ? 'active' : '' ?>"
                onclick="window.location.href='?status=rejected'">
                Rejected
            </button>
        </li>
    </ul>
</div>
<div class="requests-card">
    <div class="table-responsive">
        <table class="table custom-requests-table align-middle">
            <thead>
                <tr>
                    <th>Project & Estimate</th>
                    <th>Request Type</th>
                    <th>Reason / Justification</th>
                    <th>Project Value</th>
                    <th>Requested By</th>
                    <th>Date & Time</th>
                    <?php if ($status === 'pending'): ?>
                        <th class="text-end">Action</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($requests)): ?>
                    <tr>
                        <td colspan="<?= $status === 'pending' ? 7 : 6 ?>">
                            <div class="empty-state">
                                <i class="bi bi-clipboard2-check"></i>
                                <h3>No <?= $status ?> requests</h3>
                                <p>There are no special requests in this section at the moment. You're all caught up!</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($requests as $r): ?>
                        <tr>
                            <td>
                                <div class="project-info">
                                    <span class="title"><?= htmlspecialchars($r['project_name']) ?></span>
                                    <span class="ref"><?= $r['project_reference'] ?></span>
                                    <?php if ($r['estimate_token']): ?>
                                        <div class="mt-2">
                                            <a href="<?= BASE_PATH ?>/estimates/view/<?= $r['estimate_token'] ?>"
                                                class="btn btn-sm py-1 px-3 btn-outline-primary"
                                                style="font-size:0.75rem; border-radius:100px" target="_blank">
                                                <i class="bi bi-file-earmark-text me-1"></i> View Estimate
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="type-badge type-<?= $r['request_type'] ?>">
                                    <?= ucfirst(str_replace(['_discount', '_'], ['', ' '], $r['request_type'])) ?>
                                </span>
                            </td>
                            <td>
                                <div style="max-width: 280px; font-size: 0.88rem; color: #475569; line-height: 1.5;">
                                    <?= nl2br(htmlspecialchars($r['reason'])) ?>
                                </div>
                            </td>
                            <td>
                                <div class="cost-value">₹<?= number_format($r['final_cost']) ?></div>
                            </td>
                            <td>
                                <div class="user-pill">
                                    <div class="avatar"><?= strtoupper(substr($r['created_by_name'] ?? 'U', 0, 1)) ?></div>
                                    <span><?= htmlspecialchars($r['created_by_name'] ?? 'N/A') ?></span>
                                </div>
                            </td>
                            <td>
                                <div style="font-size: 0.88rem; color: #1e293b; font-weight: 500;">
                                    <?= date('d M Y', strtotime($r['created_at'])) ?>
                                </div>
                                <div style="font-size: 0.75rem; color: #94a3b8;">
                                    <i class="bi bi-clock me-1"></i><?= date('h:i A', strtotime($r['created_at'])) ?>
                                </div>
                            </td>
                            <?php if ($status === 'pending'): ?>
                                <td class="text-end">
                                    <div class="action-btns justify-content-end">
                                        <button class="btn-action-circle approve"
                                            onclick="updateRequest(<?= $r['id'] ?>, 'approved')" title="Approve Request">
                                            <i class="bi bi-check-lg" style="font-size:1.2rem"></i>
                                        </button>
                                        <button class="btn-action-circle reject"
                                            onclick="updateRequest(<?= $r['id'] ?>, 'rejected')" title="Reject Request">
                                            <i class="bi bi-x-lg" style="font-size:1rem"></i>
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

<script>
    function updateRequest(id, status) {
        // Custom Styled Confirm
        const actionVerb = status === 'approved' ? 'Approve' : 'Reject';
        if (!confirm(`Are you sure you want to ${actionVerb.toLowerCase()} this special request?`)) return;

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
                    // Success Toast or Reload
                    location.reload();
                } else {
                    alert('Failed to update request: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(err => {
                console.error(err);
                alert('Network error occurred.');
            });
    }
</script>