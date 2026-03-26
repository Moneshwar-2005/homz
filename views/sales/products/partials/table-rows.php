<?php
$canApprove = PermissionMiddleware::hasAction('product_approve');
$canEdit = PermissionMiddleware::hasAction('product_edit');
$canDelete = PermissionMiddleware::hasAction('product_delete');
?>

<?php if (empty($rows)): ?>
    <tr>
        <td colspan="8">
            <div class="empty-state text-center p-5">
                <i class="bi bi-inbox text-muted fs-1"></i>
                <div class="fw-semibold mt-2">No products found</div>
                <div class="text-muted small">Try adjusting your filters</div>
            </div>
        </td>
    </tr>
<?php else: ?>
    <?php foreach ($rows as $p): ?>
        <?php
        $rowClass = '';
        if (($p['product_type'] ?? '') === 'Premium') {
            $rowClass = 'row-premium';
        } else if (($p['product_type'] ?? '') === 'Standard') {
            $rowClass = 'row-standard';
        }
        ?>
        <tr data-id="<?= $p['id'] ?>" class="<?= $rowClass ?>">
            <?php if (!empty($canApprove) || !empty($canEdit)): ?>
                <td><input type="checkbox" class="form-check-input product-check" value="<?= $p['id'] ?>"
                        onchange="handleProductSelection(this)"></td>
            <?php endif; ?>
            <td>
                <div class="fw-semibold edit-name-val">
                    <?= htmlspecialchars($p['name'] ?? '') ?>
                </div>
                <?php if (!empty($p['description'])): ?>
                    <div class="text-muted"
                        style="font-size:0.75rem; max-width:250px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                        <?= htmlspecialchars($p['description']) ?>
                    </div>
                <?php endif; ?>
            </td>
            <td class="edit-finish-val">
                <?= htmlspecialchars($p['finish'] ?? '—') ?>
            </td>
            <td class="fw-semibold">
                <span class="raw-rate d-none"><?= $p['rate'] ?? 0 ?></span>
                ₹ <?= number_format($p['rate'] ?? 0, 2) ?>
            </td>
            <td class="edit-disc-val text-muted" style="font-size: 0.85rem;">
                <?= (int) ($p['discount'] ?? 0) ?>%
            </td>
            <td class="fw-bold text-primary">
                ₹ <?= number_format($p['discounted_rate'] ?? 0, 2) ?>
            </td>
            <td>
                <?php $statusColor = ($p['status'] ?? '') === 'active' ? 'success' : 'secondary'; ?>
                <span class="badge bg-<?= $statusColor ?> edit-status-val">
                    <?= ucfirst($p['status'] ?? 'inactive') ?>
                </span>
            </td>
            <td>
                <div class="d-flex gap-1">
                    <?php if (!empty($canEdit)): ?>
                        <a href="<?= BASE_PATH ?>/sales/products/edit?id=<?= $p['id'] ?>"
                            class="btn btn-sm btn-outline-secondary py-1 px-2" title="Edit">
                            <i class="bi bi-pencil"></i>
                        </a>
                    <?php endif; ?>
                    <?php if (!empty($canDelete)): ?>
                        <button class="btn btn-sm btn-outline-danger py-1 px-2" title="Delete"
                            onclick="deleteProduct(<?= $p['id'] ?>)">
                            <i class="bi bi-trash"></i>
                        </button>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
<?php endif; ?>