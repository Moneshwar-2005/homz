<style>
    body {
        background-color: #fafaf9 !important;
    }

    .form-page-header {
        background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
        border-radius: 16px;
        padding: 24px 32px;
        color: #fff;
        margin-bottom: 24px;
    }

    .form-page-header h1 {
        font-size: 1.5rem;
        font-weight: 700;
        margin-bottom: 4px;
    }

    .form-page-header .subtitle {
        opacity: 0.7;
        font-size: 0.88rem;
    }

    .form-card {
        background: #fff;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        padding: 28px;
        margin-bottom: 20px;
    }

    .form-card .form-section-title {
        font-weight: 700;
        font-size: 1rem;
        color: #1e293b;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        gap: 10px;
        padding-bottom: 12px;
        border-bottom: 2px solid #f1f5f9;
    }

    .form-card .form-section-title i {
        color: #6366f1;
        font-size: 1.1rem;
    }

    .form-card .form-label {
        font-weight: 600;
        font-size: 0.85rem;
        color: #475569;
        margin-bottom: 6px;
    }

    .form-card .form-control,
    .form-card .form-select {
        border-radius: 10px;
        border: 1.5px solid #e2e8f0;
        padding: 10px 14px;
        font-size: 0.9rem;
        transition: all 0.2s;
    }

    .form-card .form-control:focus,
    .form-card .form-select:focus {
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
    }

    .form-card textarea.form-control {
        min-height: 100px;
    }

    .btn-save-premium {
        background: linear-gradient(135deg, #4f46e5, #6366f1);
        color: #fff;
        border: none;
        border-radius: 12px;
        padding: 12px 32px;
        font-weight: 700;
        font-size: 0.95rem;
        transition: all 0.3s;
    }

    .btn-save-premium:hover {
        background: linear-gradient(135deg, #4338ca, #4f46e5);
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(79, 70, 229, 0.3);
        color: #fff;
    }

    .btn-cancel {
        background: #f1f5f9;
        color: #475569;
        border: none;
        border-radius: 12px;
        padding: 12px 28px;
        font-weight: 600;
        font-size: 0.95rem;
        transition: all 0.2s;
    }

    .btn-cancel:hover {
        background: #e2e8f0;
        color: #1e293b;
    }

    .rate-preview {
        background: linear-gradient(135deg, #eef2ff, #e0e7ff);
        border-radius: 12px;
        padding: 18px;
        text-align: center;
        border: 1.5px solid #c7d2fe;
    }

    .rate-preview .label {
        font-size: 0.78rem;
        color: #6366f1;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .rate-preview .value {
        font-size: 1.8rem;
        font-weight: 800;
        color: #4f46e5;
        line-height: 1.2;
    }

    .group-info-card {
        background: #f8fafc;
        border-radius: 10px;
        padding: 14px;
        border: 1px solid #e2e8f0;
        font-size: 0.85rem;
    }

    .group-info-card .gi-label {
        font-weight: 700;
        color: #475569;
    }

    .group-info-card .gi-value {
        color: #1e293b;
    }
</style>

<?php
$breadcrumb = [
    'title' => (isset($product) ? 'Edit Product' : 'Add New Product'),
    'items' => [
        ['label' => 'Products', 'link' => BASE_PATH . '/sales/products'],
        ['label' => isset($product) ? 'Edit' : 'Add']
    ]
];
include __DIR__ . '/../../components/breadcrumb.php';
?>

<form action="<?= BASE_PATH ?><?= isset($product) ? '/sales/products/update' : '/sales/products/store' ?>"
    method="POST">
    <?php if (isset($product)): ?>
        <input type="hidden" name="id" value="<?= $product['id'] ?>">
    <?php endif; ?>

    <div class="row">
        <!-- Left Column -->
        <div class="col-lg-8">
            <!-- Basic Info -->
            <div class="form-card">
                <div class="form-section-title">
                    <i class="bi bi-info-circle"></i> Basic Information
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label">Product Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name"
                            value="<?= htmlspecialchars($product['name'] ?? '') ?>" required
                            placeholder="e.g., Kitchen Base Unit">
                    </div>
                    <div class="col-md-3">
                        <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                        <select class="form-select" id="category" name="category" required>
                            <option value="room" <?= (isset($product['category']) && $product['category'] == 'room') ? 'selected' : '' ?>>Room</option>
                            <option value="service" <?= (isset($product['category']) && $product['category'] == 'service') ? 'selected' : '' ?>>Service</option>
                            <option value="hardware" <?= (isset($product['category']) && $product['category'] == 'hardware') ? 'selected' : '' ?>>Hardware</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="product_type" class="form-label">Product Type <span
                                class="text-danger">*</span></label>
                        <select class="form-select" id="product_type" name="product_type" required>
                            <option value="Standard" <?= (isset($product['product_type']) && $product['product_type'] == 'Standard') ? 'selected' : '' ?>>Standard</option>
                            <option value="Premium" <?= (isset($product['product_type']) && $product['product_type'] == 'Premium') ? 'selected' : '' ?>>Premium</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="3"
                        placeholder="Describe the product materials, specifications, etc."><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                </div>
                <div class="mb-3">
                    <label for="finish" class="form-label">Finish</label>
                    <input type="text" class="form-control" id="finish" name="finish"
                        value="<?= htmlspecialchars($product['finish'] ?? '') ?>"
                        placeholder="e.g., Matt, HGL/TXT, Glossy">
                </div>
            </div>

            <!-- Pricing -->
            <div class="form-card">
                <div class="form-section-title">
                    <i class="bi bi-currency-rupee"></i> Pricing
                </div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label for="rate" class="form-label">Rate (₹) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" class="form-control" id="rate" name="rate"
                            value="<?= htmlspecialchars($product['rate'] ?? 0) ?>" required placeholder="0.00">
                    </div>
                    <div class="col-md-4">
                        <label for="discount" class="form-label">Discount (%)</label>
                        <input type="number" step="0.01" class="form-control" id="discount" name="discount"
                            value="<?= htmlspecialchars($product['discount'] ?? 0) ?>" placeholder="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Discounted Rate</label>
                        <input type="number" step="0.01" class="form-control" id="discounted_rate"
                            name="discounted_rate" value="<?= htmlspecialchars($product['discounted_rate'] ?? 0) ?>"
                            readonly style="background:#f8fafc; font-weight:700; color:#4f46e5;">
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column -->
        <div class="col-lg-4">
            <!-- City & Group -->
            <div class="form-card">
                <div class="form-section-title">
                    <i class="bi bi-geo-alt"></i> City & Pricing Group
                </div>
                <div class="mb-3">
                    <label for="city_id" class="form-label">City <span class="text-danger">*</span></label>
                    <select class="form-select" id="city_id" name="city_id" required
                        onchange="loadCityGroups(this.value)">
                        <?php foreach ($cities as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= (isset($product['city_id']) && $product['city_id'] == $c['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="group_no" class="form-label">Pricing Group <span class="text-danger">*</span></label>
                    <select class="form-select" id="group_no" name="group_no" required>
                        <?php
                        $selectedCity = $product['city_id'] ?? ($cities[0]['id'] ?? 1);
                        foreach ($groupTypes as $g):
                            if ($g['city_id'] != $selectedCity)
                                continue;
                            ?>
                            <option value="<?= $g['group_no'] ?>" <?= (isset($product['group_no']) && $product['group_no'] == $g['group_no']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($g['group_name']) ?> (G<?= $g['group_no'] ?>)
                                — <?= $g['from_date'] ? date('M Y', strtotime($g['from_date'])) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="group-info-card" id="groupInfoCard">
                    <div class="mb-1"><span class="gi-label">Group Details:</span></div>
                    <div class="gi-value" id="groupInfoText">Select a group to see date range</div>
                </div>
            </div>

            <!-- Preview -->
            <div class="form-card">
                <div class="form-section-title">
                    <i class="bi bi-eye"></i> Net Rate Preview
                </div>
                <div class="rate-preview">
                    <div class="label">Final Rate After Discount</div>
                    <div class="value" id="ratePreview">₹ 0.00</div>
                </div>
            </div>

            <!-- Approval Decision (If Pending) -->
            <?php if (isset($pendingRequest) && $pendingRequest && !empty($canApprove)): ?>
                <div class="form-card" style="border: 2px solid #6366f1; background: #fdfefe;">
                    <div class="form-section-title">
                        <i class="bi bi-shield-check text-primary"></i> Pending Approval Action
                    </div>
                    <div class="mb-3">
                        <div style="font-size:0.8rem; color:#475569; margin-bottom:12px;">
                            This product is currently pending approval. You can approve or reject it directly after making
                            any necessary edits.
                        </div>
                        <label class="form-label">Decision Remarks (Optional)</label>
                        <textarea class="form-control" id="admin_remarks"
                            placeholder="Optional notes about your decision..." rows="2"
                            style="font-size:0.85rem"></textarea>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <button type="button" class="btn btn-success w-100 fw-bold py-2"
                                onclick="processApproval(<?= $pendingRequest['id'] ?>, 'approve')">
                                <i class="bi bi-check-lg me-1"></i> Approve
                            </button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-danger w-100 fw-bold py-2"
                                onclick="processApproval(<?= $pendingRequest['id'] ?>, 'reject')">
                                <i class="bi bi-x-lg me-1"></i> Reject
                            </button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Actions -->
            <div class="form-card" style="padding:20px">
                <div class="d-grid gap-2">
                    <button type="submit" class="btn-save-premium">
                        <i class="bi bi-check-lg me-2"></i><?= isset($product) ? 'Update Product' : 'Save Product' ?>
                    </button>
                    <a href="<?= BASE_PATH ?>/sales/products" class="btn-cancel text-center text-decoration-none">
                        <i class="bi bi-arrow-left me-2"></i>Back to Products
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
    const BASE = '<?= BASE_PATH ?>';

    // ─── Discount Calculation ────────────────────────────────
    const rateInput = document.getElementById('rate');
    const discountInput = document.getElementById('discount');
    const discountedRateInput = document.getElementById('discounted_rate');
    const ratePreview = document.getElementById('ratePreview');

    function calculateDiscount() {
        const rate = parseFloat(rateInput.value) || 0;
        const discount = parseFloat(discountInput.value) || 0;
        const discounted = rate - (rate * (discount / 100));
        discountedRateInput.value = discounted.toFixed(2);
        ratePreview.textContent = '₹ ' + discounted.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }

    rateInput.addEventListener('input', calculateDiscount);
    discountInput.addEventListener('input', calculateDiscount);
    calculateDiscount(); // Initial calc

    // ─── Load City Groups ────────────────────────────────────
    function loadCityGroups(cityId) {
        fetch(BASE + '/api/products/groups?city_id=' + cityId)
            .then(res => res.json())
            .then(groups => {
                const select = document.getElementById('group_no');
                select.innerHTML = '';
                groups.forEach(g => {
                    const opt = document.createElement('option');
                    opt.value = g.group_no;
                    const fromDate = g.from_date ? new Date(g.from_date).toLocaleDateString('en-IN', { month: 'short', year: 'numeric' }) : '';
                    opt.textContent = g.group_name + ' (G' + g.group_no + ') — ' + fromDate;
                    select.appendChild(opt);
                });
                updateGroupInfo();
            });
    }

    // ─── Update group info display ───────────────────────────
    document.getElementById('group_no').addEventListener('change', updateGroupInfo);

    function updateGroupInfo() {
        const groupNo = document.getElementById('group_no').value;
        const groups = <?= json_encode($groupTypes) ?>;
        const group = groups.find(g => g.group_no == groupNo);
        const infoText = document.getElementById('groupInfoText');

        if (group) {
            const from = group.from_date ? new Date(group.from_date).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) : '—';
            const to = group.to_date ? new Date(group.to_date).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) : 'Ongoing';
            infoText.innerHTML = `<strong>${group.group_name}</strong> — ${from} to ${to}`;
        } else {
            infoText.textContent = 'Select a group to see date range';
        }
    }
    updateGroupInfo();

    function processApproval(requestId, action) {
        const remarks = document.getElementById('admin_remarks')?.value || '';
        const url = action === 'approve' ? '/api/products/approve' : '/api/products/reject';

        if (!confirm(`Are you sure you want to ${action} this product?`)) return;

        // Note: In a real scenario, we might want to automatically "Update" the product 
        // first if any changes were made on this page. For now, we proceed with direct approval/rejection.

        fetch(BASE + url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `request_id=${requestId}&remarks=${encodeURIComponent(remarks)}`
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(`Product successfully ${action}d.`);
                    window.location.href = BASE + '/sales/products';
                } else {
                    alert('Error: ' + (data.message || 'Operation failed'));
                }
            });
    }
</script>