<?php
$breadcrumb = [
    'title' => 'Complimentaries',
    'items' => [['label' => 'Complimentaries']]
];
include __DIR__ . '/../components/breadcrumb.php';
?>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">All Complimentaries</h5>

                    <div class="table-responsive">
                        <table class="table table-striped datatable">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Cash Discount</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($complimentaries)): ?>
                                    <?php foreach ($complimentaries as $comp): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($comp['name'] ?? $comp['type'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($comp['cash_discount'] ?? 0) ?></td>
                                            <td>
                                                <span
                                                    class="badge bg-<?= strcasecmp($comp['status'] ?? 'Active', 'Active') === 0 ? 'success' : 'secondary' ?>">
                                                    <?= htmlspecialchars($comp['status'] ?? 'Active') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="<?= BASE_PATH ?>/complimentaries/edit?id=<?= $comp['id'] ?>"
                                                    class="btn btn-sm btn-info" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <button
                                                    class="btn btn-sm btn-<?= strcasecmp($comp['status'] ?? 'Active', 'Active') === 0 ? 'warning' : 'success' ?> toggle-status"
                                                    data-id="<?= $comp['id'] ?>"
                                                    title="<?= strcasecmp($comp['status'] ?? 'Active', 'Active') === 0 ? 'Deactivate' : 'Activate' ?>">
                                                    <i class="bi bi-power"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center">No complimentaries found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const basePath = '<?= BASE_PATH ?>';

        // Use event delegation to handle dynamically created elements (DataTables compatibility)
        document.body.addEventListener('click', function (e) {
            const btn = e.target.closest('.toggle-status');
            if (!btn) return;

            const id = btn.getAttribute('data-id');
            // Bootstrap tooltips move title to data-bs-original-title
            const action = btn.getAttribute('data-bs-original-title') || btn.getAttribute('title') || 'toggle';

            if (confirm(`Are you sure you want to ${action} this complimentary?`)) {
                const cleanBase = basePath.replace(/\/$/, ''); // Remove trailing slash
                const url = cleanBase + '/complimentaries/status';

                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'id=' + id
                })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Failed to update status');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Request failed. Check console.');
                    });
            }
        });
    });
</script>