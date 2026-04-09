<style>
    :root {
        --hzi-indigo: #4f46e5;
        --hzi-emerald: #10b981;
        --hzi-crimson: #f43f5e;
        --soft-indigo: rgba(79, 70, 229, 0.05);
        --soft-emerald: rgba(16, 185, 129, 0.05);
        --soft-crimson: rgba(244, 63, 94, 0.05);
    }



    @media (max-width: 1200px) {
        .requests-grid-layout { grid-template-columns: 1fr; }
    }

    /* Inbox Sidebar */
    .inbox-nav-card {
        background: #fff;
        border-radius: 32px;
        border: 1px solid rgba(0,0,0,0.05);
        padding: 12px;
        box-shadow: 0 10px 30px -10px rgba(0,0,0,0.03);
        position: sticky;
        top: 100px;
    }

    .nav-stats-item {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 16px 20px;
        border-radius: 24px;
        color: #64748b;
        text-decoration: none;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        margin-bottom: 4px;
        font-weight: 700;
        font-size: 0.95rem;
    }

    .nav-stats-item:hover {
        background: var(--soft-indigo);
        color: var(--hzi-indigo);
        transform: translateX(5px);
    }

    .nav-stats-item.active {
        background: var(--hzi-indigo);
        color: #fff !important;
        box-shadow: 0 10px 20px -5px rgba(79, 70, 229, 0.3);
    }

    .nav-stats-item .icon-box {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(0,0,0,0.03);
    }

    .nav-stats-item.active .icon-box {
        background: rgba(255,255,255,0.15);
    }

    /* Table Container */
    .mission-control-card {
        background: #fff;
        border-radius: 40px;
        border: 1px solid rgba(0,0,0,0.04);
        box-shadow: 0 40px 100px -20px rgba(0,0,0,0.03);
        padding: 32px;
    }

    .req-item-row {
        background: #fff;
        border-radius: 28px;
        border: 1px solid #f1f5f9;
        margin-bottom: 16px;
        transition: all 0.3s;
        cursor: pointer;
        overflow: hidden;
    }

    .req-item-row:hover {
        border-color: var(--hzi-indigo);
        transform: translateY(-4px);
        box-shadow: 0 20px 40px -10px rgba(0,0,0,0.03);
    }

    /* Specialized Badges */
    .status-pill {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.05em;
        padding: 8px 16px;
        border-radius: 100px;
        text-transform: uppercase;
    }

    .pill-pending { background: #fefce8; color: #a16207; border: 1px solid #fef9c3; }
    .pill-approved { background: #f0fdf4; color: #15803d; border: 1px solid #dcfce7    /* INTELLIGENCE HUD STYLING */
    :root {
        --hud-bg: #f8fafc;
        --hud-card: #ffffff;
        --hud-border: #e2e8f0;
        --hud-accent: #0f172a;
        --hud-muted: #64748b;
    }

    .content-container {
        max-width: 100% !important;
        margin: 1rem auto;
        padding: 0 2rem;
    }

    .hud-card {
        background: var(--hud-card);
        border: 1px solid var(--hud-border);
        border-radius: 20px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .req-item-row {
        position: relative;
        border-radius: 16px;
        background: #fff;
        border: 1px solid var(--hud-border);
        transition: all 0.3s ease;
        margin-bottom: 12px;
        cursor: pointer;
    }

    .req-item-row:hover {
        transform: translateY(-2px);
        border-color: var(--hud-accent);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    }

    .req-type-tag {
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        padding: 4px 12px;
        border-radius: 100px;
    }

    .tag-discount {
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #fee2e2;
    }

    .tag-complimentary {
        background: #f0fdf4;
        color: #16a34a;
        border: 1px solid #dcfce7;
    }

    .hzi-avatar {
        width: 48px;
        height: 48px;
        background: var(--hud-accent);
        color: white;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 900;
        font-size: 1.2rem;
    }

    .status-pill {
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        padding: 4px 10px;
        border-radius: 6px;
    }

    .pill-pending { background: #fefce8; color: #854d0e; }
    .pill-approved { background: #f0fdf4; color: #166534; }
    .pill-rejected { background: #fef2f2; color: #991b1b; }

    .nav-pills .nav-link {
        color: var(--hud-muted);
        font-weight: 700;
        font-size: 14px;
        padding: 10px 24px;
        border-radius: 12px;
    }

    .nav-pills .nav-link.active {
        background: var(--hud-accent);
        color: white;
    }

    .search-minimal {
        background: #f1f5f9;
        border: 1px solid transparent;
        border-radius: 12px;
        padding: 8px 16px;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.2s;
    }

    .search-minimal:focus {
        background: #fff;
        border-color: var(--hud-accent);
        box-shadow: 0 0 0 4px rgba(15, 23, 42, 0.05);
        outline: none;
    }b91c1c; border: 1px solid #fee2e2; }

    .hzi-avatar {
        width: 36px;
        height: 36px;
        border-radius: 100px;
        background: linear-gradient(135deg, #1e293b, #0f172a);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.75rem;
    }

    .req-type-tag {
        font-size: 10px;
        font-weight: 900;
        padding: 4px 10px;
        border-radius: 6px;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    .tag-discount { background: var(--soft-indigo); color: var(--hzi-indigo); }
    .tag-complimentary { background: var(--soft-emerald); color: var(--hzi-emerald); }

    .ls-sm { letter-spacing: 0.02em; }
    .alert-indigo {
        background: var(--soft-indigo);
        color: var(--hzi-indigo);
        border: 1px solid rgba(79, 70, 229, 0.1);
    }
</style>

<div class="content-container">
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
</div>

<?php
$raisedByMe = [];
$received = [];

foreach ($requests as $r) {
    if ($r['created_by'] == $employeeId) {
        $raisedByMe[] = $r;
    }
    
    if ($isSuperadmin || $r['created_by'] != $employeeId) {
        $received[] = $r;
    }
}
$activeList = ($viewType === 'received') ? $received : $raisedByMe;
?>
<div class="content-container mt-4">
    <!-- Navigation Tabs -->
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-3 bg-white p-3 rounded-4 border shadow-sm">
        <ul class="nav nav-pills gap-2" role="tablist">
            <li class="nav-item">
                <?php $urlParams = http_build_query(array_merge($filters, ['view' => 'received', 'status' => $status])); ?>
                <a href="?<?= $urlParams ?>" class="nav-link px-4 py-2 <?= $viewType === 'received' ? 'active' : '' ?>">
                    <i class="bi bi-inbox me-2"></i>To Approve (<?= count($received) ?>)
                </a>
            </li>
            <li class="nav-item">
                <?php $urlParamsMy = http_build_query(array_merge($filters, ['view' => 'raised', 'status' => $status])); ?>
                <a href="?<?= $urlParamsMy ?>" class="nav-link px-4 py-2 <?= $viewType === 'raised' ? 'active' : '' ?>">
                    <i class="bi bi-send me-2"></i>My Requests
                </a>
            </li>
        </ul>

        <div class="d-flex flex-wrap gap-2">
            <!-- Search -->
            <form class="d-flex gap-2" method="GET">
                <input type="hidden" name="view" value="<?= $viewType ?>">
                <input type="hidden" name="status" value="<?= $status ?>">
                <div class="position-relative">
                    <input type="text" name="search" class="search-minimal ps-5" placeholder="Name or Estimate #" value="<?= $filters['search'] ?? '' ?>" onkeyup="clearTimeout(this.delay); this.delay = setTimeout(() => this.form.submit(), 500);">
                    <i class="bi bi-search position-absolute start-0 top-50 translate-middle-y ms-3 text-muted"></i>
                </div>

                <!-- Branch Filter -->
                <select name="branch_id" class="form-select form-select-sm search-minimal border-0" style="width: 150px;" onchange="this.form.submit()">
                    <option value="">All Branches</option>
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= $b['id'] ?>" <?= ($filters['branch_id'] == $b['id']) ? 'selected' : '' ?>><?= $b['branch_name'] ?></option>
                    <?php endforeach; ?>
                </select>

                <!-- City Filter -->
                <select name="city_id" class="form-select form-select-sm search-minimal border-0" style="width: 150px;" onchange="this.form.submit()">
                    <option value="">All Cities</option>
                    <?php foreach ($cities as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= ($filters['city_id'] == $c['id']) ? 'selected' : '' ?>><?= $c['name'] ?></option>
                    <?php endforeach; ?>
                </select>

                <?php if (!empty($filters['search']) || !empty($filters['branch_id']) || !empty($filters['city_id'])): ?>
                    <a href="?view=<?= $viewType ?>&status=<?= $status ?>" class="btn btn-light btn-sm rounded-pill px-3 border"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset</a>
                <?php endif; ?>
            </form>

            <div class="dropdown">
                <button class="btn btn-outline-secondary btn-sm rounded-pill px-3 dropdown-toggle shadow-none" type="button" data-bs-toggle="dropdown">
                    Status: <?= ucfirst($status) ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-4 mt-2 p-2" style="min-width: 180px;">
                    <li><a class="dropdown-item rounded-3 <?= $status === 'pending' ? 'active' : '' ?>" href="?view=<?= $viewType ?>&status=pending">Pending</a></li>
                    <li><a class="dropdown-item rounded-3 <?= $status === 'approved' ? 'active' : '' ?>" href="?view=<?= $viewType ?>&status=approved">Approved</a></li>
                    <li><a class="dropdown-item rounded-3 <?= $status === 'rejected' ? 'active' : '' ?>" href="?view=<?= $viewType ?>&status=rejected">Rejected</a></li>
                </ul>
            </div>
        </div>
    </div>

    <div class="hud-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <div>
                <h4 class="fw-black text-dark m-0 d-flex align-items-center gap-3" style="letter-spacing: -0.02em;">
                    <?= $viewType === 'received' ? 'Requests to Action' : 'Sent Requests' ?>
                    <span class="badge bg-dark text-white rounded-pill fs-6 px-3 py-1"><?= count($activeList) ?></span>
                </h4>
                <p class="text-muted small mb-0 mt-1 fw-bold">Manage special discounts and project complimentaries.</p>
            </div>
        </div>

            <div class="requests-feed">
                <?php 
                $activeList = ($viewType === 'received') ? $received : $raisedByMe;
                if (empty($activeList)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-inbox display-4 text-muted opacity-25 mb-3 d-block"></i>
                        <h4 class="text-dark">No Requests Found</h4>
                        <p class="text-muted small">Everything is up to date.</p>
                        <a href="?" class="btn btn-outline-secondary btn-sm rounded-pill px-4 mt-2">Refresh Page</a>
                    </div>
                <?php else: foreach ($activeList as $r): 
                    $isComplimentary = (strpos($r['request_type'], 'complimentary') !== false);
                    $typeClass = $isComplimentary ? 'tag-complimentary' : 'tag-discount';
                    $typeLabel = $isComplimentary ? 'Complimentary' : 'Discount';
                ?>
                    <div class="req-item-row p-4" onclick="<?= $status === 'pending' && $viewType === 'received' ? 'openAdvancedApproval('.htmlspecialchars(json_encode($r)).')' : '' ?>">
                        <div class="row align-items-center g-4">
                            <!-- Project & Identity -->
                            <div class="col-md-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="hzi-avatar shadow-sm" style="width: 40px; height: 40px; font-size: 0.9rem; flex-shrink: 0;"><?= strtoupper(substr($r['customer_name'] ?? 'U', 0, 1)) ?></div>
                                    <div class="overflow-hidden">
                                        <div class="fw-black text-dark text-truncate mb-0" style="font-size: 0.95rem;"><?= htmlspecialchars($r['customer_name'] ?? 'Unknown') ?></div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="text-muted small fw-bold ls-sm text-uppercase" style="font-size: 9px;"><?= $r['project_reference'] ?></span>
                                            <span class="text-muted extra-small fw-bold" style="font-size: 9px;">#<?= $r['quote_reference'] ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Request Type -->
                            <div class="col-md-2 text-center">
                                <span class="req-type-tag <?= $typeClass ?> mb-1 d-inline-block"><?= $typeLabel ?></span>
                                <div class="fw-black text-dark ls-sm small">₹<?= number_format($r['final_cost']) ?></div>
                            </div>

                            <!-- Context -->
                            <div class="col-md-2">
                                <p class="text-muted m-0 small fw-bold line-clamp-2" style="font-size: 11px;" title="<?= htmlspecialchars($r['reason']) ?>">
                                    "<?= htmlspecialchars($r['reason']) ?>"
                                </p>
                            </div>

                            <!-- Requested By & Branch -->
                            <div class="col-md-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-person-badge text-primary" style="font-size: 0.85rem;"></i>
                                    <div class="fw-bold text-dark small text-truncate" style="font-size: 11px;"><?= htmlspecialchars($r['created_by_name'] ?? 'System') ?></div>
                                </div>
                                <div class="d-flex align-items-center gap-2 mt-1">
                                    <i class="bi bi-geo-alt text-danger" style="font-size: 0.85rem;"></i>
                                    <div class="text-muted extra-small fw-bold text-uppercase" style="font-size: 9px;"><?= htmlspecialchars($r['requested_by_branch'] ?? 'N/A') ?></div>
                                </div>
                            </div>

                            <!-- Status & Action -->
                            <div class="col-md-3 text-end">
                                <div class="d-flex align-items-center justify-content-end gap-3">
                                    <div class="text-end me-3">
                                        <div class="status-pill pill-<?= $r['request_status'] ?> d-inline-block"><?= $r['request_status'] ?></div>
                                        <div class="extra-small text-muted fw-bold mt-1 ls-sm"><?= date('d M, h:i A', strtotime($r['created_at'])) ?></div>
                                    </div>
                                    <?php if ($status === 'pending' && $viewType === 'received'): ?>
                                        <button class="btn btn-dark rounded-circle p-2 shadow-sm" style="width:42px; height:42px;">
                                            <i class="bi bi-chevron-right"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Advanced Approval Modal -->
<div class="modal fade" id="advancedApprovalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content overflow-hidden border-0 shadow-lg" style="border-radius: 24px;">
            <div class="modal-body p-0">
                <div class="row g-0">
                    <!-- Left Column: Estimate Summary -->
                    <div class="col-lg-4 bg-light p-4 border-end">
                        <h6 class="text-uppercase text-muted fw-bold small mb-4">Calculation Summary</h6>
                        
                        <div class="card border-0 bg-white mb-4 shadow-sm" style="border-radius: 12px;">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm table-borderless mb-0">
                                        <tbody class="text-dark">
                                            <tr class="border-bottom">
                                                <td class="p-3 text-muted small">Additional Discount (<span id="am_add_perc">0</span>%)</td>
                                                <td class="p-3 text-end text-danger fw-bold" id="am_add_amt">(- ₹0)</td>
                                            </tr>
                                            <tr class="border-bottom">
                                                <td class="p-3 text-muted small">Special Discount (<span id="am_spec_perc">0</span>%)</td>
                                                <td class="p-3 text-end text-danger fw-bold" id="am_spec_amt">(- ₹0)</td>
                                            </tr>
                                            <tr class="border-bottom">
                                                <td class="p-3 text-muted small">Cashbacks / Program Savings</td>
                                                <td class="p-3 text-end text-danger fw-bold" id="am_cashback_amt">(- ₹0)</td>
                                            </tr>
                                            <tr class="border-bottom bg-light bg-opacity-50">
                                                <td class="p-3 fw-bold small">Final Cost (Pre-GST)</td>
                                                <td class="p-3 text-end fw-bold" id="am_net_val">₹0</td>
                                            </tr>
                                            <tr class="border-bottom">
                                                <td class="p-3 text-muted small">GST @ <span id="am_gst_perc">18</span>%</td>
                                                <td class="p-3 text-end fw-bold text-muted" id="am_gst_val">₹0</td>
                                            </tr>
                                            <tr class="bg-dark text-white" style="border-radius: 0 0 12px 12px;">
                                                <td class="p-3 fw-black text-uppercase small">Total Project Cost</td>
                                                <td class="p-3 text-end fw-black h5 mb-0" id="am_total_val">₹0</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Modification Options -->
                    <div class="col-lg-8 p-4 bg-white">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h4 class="fw-bold mb-1">Review Request</h4>
                                <p class="text-muted small mb-0">Check the reason below and update values if needed.</p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>

                        <div class="alert alert-indigo border-0 rounded-4 p-3 mb-4 d-flex gap-3">
                            <div class="flex-shrink-0">
                                <div class="bg-primary text-white p-2 rounded-3">
                                    <i class="bi bi-chat-right-text-fill"></i>
                                </div>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1 ls-md" id="am_req_type_title">Requested Change</h6>
                                <p class="small mb-0" id="am_req_reason">-</p>
                            </div>
                        </div>

                        <form id="advancedApprovalForm">
                            <input type="hidden" name="id" id="am_request_id">
                            <input type="hidden" name="status" value="approved">

                            <!-- Case: Special Discount -->
                            <div id="am_box_special_discount" class="am-config-box d-none">
                                <label class="form-label fw-bold small text-muted text-uppercase">Approved Special Discount (%)</label>
                                <div class="input-group input-group-lg bg-light rounded-4 overflow-hidden border">
                                    <span class="input-group-text bg-transparent border-0"><i class="bi bi-percent text-primary"></i></span>
                                    <select name="special_discount" id="am_input_special_discount" class="form-select bg-transparent border-0 shadow-none px-0">
                                        <option value="1">1%</option>
                                        <option value="2">2%</option>
                                        <option value="3">3%</option>
                                        <option value="4">4%</option>
                                        <option value="5">5%</option>
                                    </select>
                                </div>
                                <div class="form-text mt-2">Selecting a value here will directly update the "Special Discount" field on the estimate.</div>
                            </div>

                            <!-- Case: Branch Head Discount -->
                            <div id="am_box_branch_head_discount" class="am-config-box d-none">
                                <label class="form-label fw-bold small text-muted text-uppercase">Approved Branch Additional (%)</label>
                                <div class="input-group input-group-lg bg-light rounded-4 overflow-hidden border">
                                    <span class="input-group-text bg-transparent border-0"><i class="bi bi-percent text-danger"></i></span>
                                    <select name="branch_head_discount" id="am_input_bh_discount" class="form-select bg-transparent border-0 shadow-none px-0">
                                        <option value="1">1%</option>
                                        <option value="2">2%</option>
                                    </select>
                                </div>
                                <div class="form-text mt-2">This overrides the existing Branch Additional Discount on the estimate.</div>
                            </div>

                            <!-- Case: Complimentary Items -->
                            <div id="am_box_complimentary" class="am-config-box d-none">
                                <label class="form-label fw-bold small text-muted text-uppercase mb-3">Modify Complimentaries</label>
                                <div class="row g-2">
                                    <?php foreach ($complimentaries as $c): ?>
                                        <div class="col-md-6 comp-item-wrapper d-none" id="comp_wrapper_<?= $c['id'] ?>">
                                            <div class="p-3 border rounded-4 bg-light bg-opacity-10 h-100">
                                                <div class="d-flex align-items-center justify-content-between mb-2">
                                                    <div class="form-check m-0">
                                                        <input class="form-check-input comp-checkbox comp-trigger" type="checkbox" name="complimentary_ids[]" value="<?= $c['id'] ?>" id="comp_idx_<?= $c['id'] ?>" onchange="updateModalSummary()">
                                                        <label class="form-check-label fw-bold small ms-2" for="comp_idx_<?= $c['id'] ?>">
                                                            <?= htmlspecialchars($c['name'] ?? 'Item') ?>
                                                        </label>
                                                    </div>
                                                </div>
                                                <div class="d-flex align-items-center justify-content-between border-top pt-2 mt-2">
                                                    <div class="d-flex flex-column">
                                                        <span class="x-small text-muted fw-bold">Include Cashback?</span>
                                                        <?php if (!empty($c['cash_discount'])): ?>
                                                            <span class="text-success extra-small fw-bold">₹<?= number_format($c['cash_discount']) ?> Off</span>
                                                        <?php else: ?>
                                                            <span class="text-muted extra-small">No cash value</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="form-check form-switch m-0">
                                                        <input class="form-check-input comp-cash-trigger" type="checkbox" name="complimentary_cashback[<?= $c['id'] ?>]" value="1" id="comp_cash_<?= $c['id'] ?>" data-amount="<?= $c['cash_discount'] ?? 0 ?>" onchange="updateModalSummary()">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="mt-5 pt-4 border-top d-flex gap-3">
                                <button type="button" class="btn btn-light rounded-pill px-4 fw-bold" data-bs-dismiss="modal">Close</button>
                                <button type="button" class="btn btn-danger rounded-pill px-4 fw-bold" onclick="updateRequest(document.getElementById('am_request_id').value, 'rejected')">Reject Instead</button>
                                <button type="button" class="btn btn-primary rounded-pill px-5 fw-bold shadow-sm ms-auto" id="am_submit_btn">Approve & Apply Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function updateModalSummary() {
        const cashbackAmtElement = document.getElementById('am_cashback_amt');
        const netValElement = document.getElementById('am_net_val');
        const gstValElement = document.getElementById('am_gst_val');
        const totalValElement = document.getElementById('am_total_val');
        
        let totalCashback = 0;
        document.querySelectorAll('.comp-trigger:checked').forEach(cb => {
            const compId = cb.value;
            const cashSwitch = document.getElementById('comp_cash_' + compId);
            if (cashSwitch && cashSwitch.checked) {
                totalCashback += parseFloat(cashSwitch.getAttribute('data-amount') || 0);
            }
        });

        // Update cashback row
        cashbackAmtElement.textContent = '(- ₹' + Math.round(totalCashback).toLocaleString('en-IN') + ')';

        // Recalculate Totals
        // Note: The base cost logic should ideally come from the original object 'r'
        // But since we are in a live modal, we have to use the values parsed during 'open'
        const baseCost = window.currentModalBaseCost || 0;
        const gstP = window.currentModalGstP || 18;
        const addP = window.currentModalAddP || 0;
        const specP = parseFloat(document.getElementById('am_input_special_discount')?.value || 0); // Allow live update if user changes discount too
        
        const addAmt = baseCost * (addP / 100);
        const specAmt = baseCost * (specP / 100);
        
        // Final Cost (Pre-GST) = Base - Additional - Special - Cashback
        const finalNetCost = baseCost - addAmt - specAmt - totalCashback;
        const gstV = finalNetCost * (gstP / 100);
        const total = finalNetCost + gstV;

        netValElement.textContent = '₹' + Math.round(finalNetCost).toLocaleString('en-IN');
        gstValElement.textContent = '₹' + Math.round(gstV).toLocaleString('en-IN');
        totalValElement.textContent = '₹' + Math.round(total).toLocaleString('en-IN');
    }

    function openAdvancedApproval(r) {
        // Reset Modal
        document.querySelectorAll('.am-config-box').forEach(b => b.classList.add('d-none'));
        const form = document.getElementById('advancedApprovalForm');
        form.reset();

        // 1. Core Hidden Fields
        document.getElementById('am_request_id').value = r.id;
        document.getElementById('am_req_reason').textContent = r.reason || 'No reason provided.';
        
        const typeLabel = r.request_type.split('_').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ');
        document.getElementById('am_req_type_title').textContent = typeLabel;

        // 2. Calculation logic (Store in window for live updates)
        const cost = parseFloat(r.project_cost) || 0;
        const gstP = parseFloat(r.gst_percentage) || 18;
        const addP = (parseFloat(r.additional_discount) || 0) + (parseFloat(r.rm_additional_discount) || 0) + (parseFloat(r.branch_additional_discount) || 0);
        const specP = parseFloat(r.special_discount) || 0;
        const totalDiscP = addP + specP + (parseFloat(r.festive_discount) || 0);

        // Derive base cost if cost is net
        window.currentModalBaseCost = cost / (1 - (totalDiscP / 100));
        window.currentModalGstP = gstP;
        window.currentModalAddP = addP;
        
        const baseCost = window.currentModalBaseCost;
        const addAmt = baseCost * (addP / 100);
        const specAmt = baseCost * (specP / 100);
        
        // We'll calculate cashback separately if detailed data comes in, for now 0 or from r if available
        const cashbackAmt = 0; 
        
        const gstV = cost * gstP / 100;
        const total = cost + gstV;

        document.getElementById('am_add_perc').textContent = addP.toFixed(1);
        document.getElementById('am_add_amt').textContent = '(- ₹' + Math.round(addAmt).toLocaleString('en-IN') + ')';
        
        document.getElementById('am_spec_perc').textContent = specP.toFixed(1);
        document.getElementById('am_spec_amt').textContent = '(- ₹' + Math.round(specAmt).toLocaleString('en-IN') + ')';
        
        document.getElementById('am_cashback_amt').textContent = '(- ₹' + Math.round(cashbackAmt).toLocaleString('en-IN') + ')';

        document.getElementById('am_net_val').textContent = '₹' + Math.round(cost).toLocaleString('en-IN');
        document.getElementById('am_gst_perc').textContent = gstP;
        document.getElementById('am_gst_val').textContent = '₹' + Math.round(gstV).toLocaleString('en-IN');
        document.getElementById('am_total_val').textContent = '₹' + Math.round(total).toLocaleString('en-IN');
        
        // 3. Conditional Fields (box handling)
        const type = r.request_type === 'special_discount' ? 'special_discount' : 
                     (r.request_type === 'branch_additional_discount' || r.request_type === 'branch_head_discount' ? 'branch_head_discount' : 'complimentary');

        const box = document.getElementById('am_box_' + type);
        if (box) box.classList.remove('d-none');

        // Pre-fill fields: Use requested_value if available (>0), otherwise fallback to current value
        const reqV = parseFloat(r.requested_value) || 0;
        if (type === 'special_discount') {
            document.getElementById('am_input_special_discount').value = (reqV > 0) ? reqV : specP;
        }
        if (type === 'branch_head_discount') {
            document.getElementById('am_input_bh_discount').value = (reqV > 0) ? reqV : (parseFloat(r.branch_additional_discount) || 0);
        }

        // Special handling for complimentaries
        if (type === 'complimentary') {
            // SHOW ALL wrappers so approver can pick any
            document.querySelectorAll('.comp-item-wrapper').forEach(w => w.classList.remove('d-none'));
            
            fetch('<?= BASE_PATH ?>/api/project/get-complimentaries-detailed?customer_id=' + r.customer_id)
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.items) {
                        data.items.forEach(item => {
                            const cb = document.getElementById('comp_idx_' + item.id);
                            if (cb) cb.checked = true;
                            
                            const cash = document.getElementById('comp_cash_' + item.id);
                            if (cash) {
                                let isCash = (parseInt(item.apply_cash_discount) === 1);
                                cash.checked = isCash;
                            }
                        });
                        updateModalSummary(); // Initial update after fetch
                    }
                });
        }

        // 4. Show Modal
        const modal = new bootstrap.Modal(document.getElementById('advancedApprovalModal'));
        modal.show();

        // 5. Build Submit Logic
        const submitBtn = document.getElementById('am_submit_btn');
        submitBtn.onclick = function() {
            const orgText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Applying...';
            submitBtn.disabled = true;

            const fd = new FormData(form);
            fetch('<?= BASE_PATH ?>/api/project/update-request-status', { method: 'POST', body: fd })
                .then(res => res.json())
                .then(resData => {
                    if (resData.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + (resData.message || 'Update failed.'));
                        submitBtn.innerHTML = orgText;
                        submitBtn.disabled = false;
                    }
                });
        };
    }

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
                    alert('Failed: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(err => { console.error(err); alert('Network error.'); });
    }
</script>