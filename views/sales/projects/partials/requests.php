<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold mb-0">Raised Requests</h5>
</div>

<div class="table-responsive">
    <table class="table table-hover align-middle custom-table">
        <thead class="bg-light">
            <tr>
                <th>Type</th>
                <th>Reason / Notes</th>
                <th>Final Cost</th>
                <th>Status</th>
                <th>Raised By</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($requests)): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted py-5">
                        <i class="bi bi-inbox fs-1 d-block mb-3 opacity-25"></i>
                        No requests have been raised for this project yet.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($requests as $r): ?>
                    <tr>
                        <td>
                            <div class="d-flex flex-column">
                                <div class="fw-bold text-dark mb-1" style="font-size: 0.9rem;">
                                    <?= ucfirst(str_replace(['_discount', '_'], ['', ' '], htmlspecialchars($r['request_type']))) ?>
                                </div>
                                <?php if ($r['quote_reference']): ?>
                                    <small class="text-muted ls-wide">Ref:
                                        <?= $r['quote_reference'] ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div class="text-wrap" style="max-width: 300px;">
                                <small class="text-dark d-block">
                                    <?= nl2br(htmlspecialchars($r['reason'])) ?>
                                </small>
                            </div>
                        </td>
                        <td class="fw-medium text-dark">₹
                            <?= number_format($r['final_cost']) ?>
                        </td>
                        <td>
                            <?php
                            $status = $r['request_status'];
                            $badgeCls = match ($status) {
                                'pending' => 'warning',
                                'approved' => 'success',
                                'rejected' => 'danger',
                                default => 'secondary'
                            };
                            ?>
                            <span
                                class="badge bg-<?= $badgeCls ?> bg-opacity-10 text-<?= $badgeCls ?> border border-<?= $badgeCls ?> border-opacity-25 rounded-pill px-3">
                                <?= ucfirst($status) ?>
                            </span>
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center me-2"
                                    style="width: 28px; height: 28px; font-size: 12px;">
                                    <?= strtoupper(substr($r['created_by_name'] ?? 'U', 0, 1)) ?>
                                </div>
                                <small class="fw-medium text-muted">
                                    <?= htmlspecialchars($r['created_by_name'] ?? 'N/A') ?>
                                </small>
                            </div>
                        </td>
                        <td class="small text-muted">
                            <span class="d-block">
                                <?= date('d M Y', strtotime($r['created_at'])) ?>
                            </span>
                            <span class="opacity-50">
                                <?= date('h:i A', strtotime($r['created_at'])) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<style>
    .w-fit-content {
        width: fit-content;
    }

    .ls-wide {
        letter-spacing: 0.05em;
    }

    .custom-table thead th {
        font-size: 11px;
        text-transform: uppercase;
        font-weight: 700;
        color: #6c757d;
        padding: 12px 15px;
        border-bottom-width: 1px;
    }
</style>