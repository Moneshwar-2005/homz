<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center bg-white p-3 rounded shadow-sm">
                <div>
                    <h4 class="mb-0 fw-bold text-dark"><i class="bi bi-shield-check me-2"></i>QC Verification Workbench</h4>
                    <p class="text-muted mb-0 small">Manage estimate verifications and assignments</p>
                </div>
                <div class="d-flex gap-2">
                    <div class="input-group input-group-sm" style="width: 250px;">
                        <input type="text" id="qcSearch" class="form-control" placeholder="Search project or quote...">
                        <button class="btn btn-dark" type="button"><i class="bi bi-search"></i></button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Row (Optional) -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-warning bg-opacity-10">
                <div class="card-body">
                    <h6 class="text-warning fw-bold mb-1 small">Pending Assignment</h6>
                    <h3 class="mb-0 fw-bold"><?= count($pending) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-info bg-opacity-10">
                <div class="card-body">
                    <h6 class="text-info fw-bold mb-1 small">Pending QC</h6>
                    <h3 class="mb-0 fw-bold"><?= count($assigned) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-success bg-opacity-10">
                <div class="card-body">
                    <h6 class="text-success fw-bold mb-1 small">My Verified</h6>
                    <h3 class="mb-0 fw-bold"><?= count($verified) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-primary bg-opacity-10">
                <div class="card-body">
                    <h6 class="text-primary fw-bold mb-1 small">Head Review</h6>
                    <h3 class="mb-0 fw-bold"><?= count($review) ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="card-header bg-white p-0 border-bottom">
            <ul class="nav nav-pills nav-fill" id="qcTabs" role="tablist" style="background: #f8f9fa;">
                <?php if ($canAssign): ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link active py-3 rounded-0 fw-bold" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending" type="button" role="tab">
                        <i class="bi bi-list-ul me-2"></i>Pending Assignment (<?= count($pending) ?>)
                    </button>
                </li>
                <?php endif; ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?= !$canAssign ? 'active' : '' ?> py-3 rounded-0 fw-bold" id="myQC-tab" data-bs-toggle="tab" data-bs-target="#myQC" type="button" role="tab">
                        <i class="bi bi-person-check me-2"></i>My Pending QC (<?= count($assigned) ?>)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link py-3 rounded-0 fw-bold" id="verified-tab" data-bs-toggle="tab" data-bs-target="#verified" type="button" role="tab">
                        <i class="bi bi-patch-check me-2"></i>My Verified QC (<?= count($verified) ?>)
                    </button>
                </li>
                <?php if ($canAssign): ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link py-3 rounded-0 fw-bold" id="review-tab" data-bs-toggle="tab" data-bs-target="#review" type="button" role="tab">
                        <i class="bi bi-shield-shaded me-2"></i>Head Review (<?= count($review) ?>)
                    </button>
                </li>
                <?php endif; ?>
            </ul>
        </div>
        <div class="card-body p-0">
            <div class="tab-content" id="qcTabsContent">
                <!-- Pending Assignment Tab -->
                <?php if ($canAssign): ?>
                <div class="tab-pane fade show active" id="pending" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light small fw-bold text-uppercase">
                                <tr>
                                    <th class="ps-4">Quote Ref</th>
                                    <th>Project / Client</th>
                                    <th>Sent Date</th>
                                    <th>RM</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pending)): ?>
                                    <tr><td colspan="5" class="text-center py-5 text-muted small">No estimates pending assignment</td></tr>
                                <?php else: ?>
                                    <?php foreach ($pending as $item): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <span class="fw-bold text-dark"><?= $item['quote_reference'] ?></span>
                                        </td>
                                        <td>
                                            <div class="fw-medium text-dark"><?= $item['project_name'] ?></div>
                                            <div class="small text-muted"><?= $item['client_name'] ?></div>
                                        </td>
                                        <td class="small text-muted">
                                            <?= date('d M, Y H:i', strtotime($item['updated_at'])) ?>
                                        </td>
                                        <td class="small"><?= $item['rm_name'] ?></td>
                                        <td class="text-end pe-4">
                                            <button class="btn btn-sm btn-dark rounded-pill px-3" onclick="openAssignModal(<?= $item['id'] ?>, '<?= $item['quote_reference'] ?>')">
                                                Assign QC
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <!-- My Assignments Tab -->
                <div class="tab-pane fade <?= !$canAssign ? 'show active' : '' ?>" id="myQC" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light small fw-bold text-uppercase">
                                <tr>
                                    <th class="ps-4">Quote Ref</th>
                                    <th>Project / Client</th>
                                    <th>Assigned At</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($assigned)): ?>
                                    <tr><td colspan="4" class="text-center py-5 text-muted small">You have no pending assignments</td></tr>
                                <?php else: ?>
                                    <?php foreach ($assigned as $item): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <span class="fw-bold text-primary"><?= $item['quote_reference'] ?></span>
                                        </td>
                                        <td>
                                            <div class="fw-medium text-dark"><?= $item['project_name'] ?></div>
                                            <div class="small text-muted"><?= $item['client_name'] ?></div>
                                        </td>
                                        <td class="small text-muted">
                                            <?= date('d M, Y H:i', strtotime($item['qc_assigned_at'] ?? $item['updated_at'])) ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <div class="btn-group btn-group-sm shadow-sm rounded-pill overflow-hidden">
                                                <a href="<?= BASE_PATH ?>/estimates/view/<?= $item['token'] ?>" class="btn btn-white border-end"><i class="bi bi-eye"></i> View</a>
                                                <a href="<?= BASE_PATH ?>/estimates/edit/<?= $item['token'] ?>" class="btn btn-white border-end"><i class="bi bi-pencil-square"></i> Edit</a>
                                                <button class="btn btn-dark" onclick="openSubmitToHeadModal(<?= $item['id'] ?>, '<?= $item['quote_reference'] ?>')">
                                                    <i class="bi bi-send-check"></i> Submit
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- My Verified Assignments Tab -->
                <div class="tab-pane fade" id="verified" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light small fw-bold text-uppercase">
                                <tr>
                                    <th class="ps-4">Quote Ref</th>
                                    <th>Project / Client</th>
                                    <th>Verified At</th>
                                    <th class="text-end pe-4">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($verified)): ?>
                                    <tr><td colspan="4" class="text-center py-5 text-muted small">No verified estimates for you yet</td></tr>
                                <?php else: ?>
                                    <?php foreach ($verified as $item): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <span class="fw-bold text-success"><?= $item['quote_reference'] ?></span>
                                        </td>
                                        <td>
                                            <div class="fw-medium text-dark"><?= $item['project_name'] ?></div>
                                            <div class="small text-muted"><?= $item['client_name'] ?></div>
                                        </td>
                                        <td class="small text-muted">
                                            <?= date('d M, Y H:i', strtotime($item['qc_verified_at'] ?? $item['updated_at'])) ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <span class="badge bg-success-light text-success border-success rounded-pill px-3 py-2">
                                                <i class="bi bi-check-circle-fill me-1"></i> Verified & Locked
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Head Review Tab -->
                <?php if ($canAssign): ?>
                <div class="tab-pane fade" id="review" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light small fw-bold text-uppercase">
                                <tr>
                                    <th class="ps-4">Quote Ref</th>
                                    <th>Project / Client</th>
                                    <th>QC Member</th>
                                    <th>Submission</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($review)): ?>
                                    <tr><td colspan="5" class="text-center py-5 text-muted small">No estimates currently in review</td></tr>
                                <?php else: ?>
                                    <?php foreach ($review as $item): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <span class="fw-bold text-dark"><?= $item['quote_reference'] ?></span>
                                        </td>
                                        <td>
                                            <div class="fw-medium text-dark"><?= $item['project_name'] ?></div>
                                            <div class="small text-muted"><?= $item['client_name'] ?></div>
                                        </td>
                                        <td class="small font-monospace"><?= $item['assignee_name'] ?></td>
                                        <td class="small text-muted">
                                            <?= date('d M, Y H:i', strtotime($item['updated_at'])) ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <div class="btn-group btn-group-sm rounded-pill overflow-hidden shadow-sm">
                                                <a href="<?= BASE_PATH ?>/estimates/view/<?= $item['token'] ?>" class="btn btn-white border-end" title="View Detail"><i class="bi bi-eye"></i></a>
                                                <button class="btn btn-success border-end" onclick="verifyEstimate(<?= $item['id'] ?>)">Verify</button>
                                                <button class="btn btn-danger" onclick="openSendBackModal(<?= $item['id'] ?>, '<?= $item['quote_reference'] ?>')">Send Back</button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Assign QC Modal -->
<div class="modal fade shadow-lg" id="assignModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold">Assign QC Member</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="assignForm" onsubmit="submitAssign(event)">
                <div class="modal-body p-4">
                    <input type="hidden" name="estimate_id" id="assign_estimate_id">
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Estimate Reference</label>
                        <input type="text" id="assign_quote_ref" class="form-control-plaintext fw-bold" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-dark fw-bold">Select QC Member</label>
                        <select name="assignee_id" class="form-select border-2" required>
                            <option value="">Choose one...</option>
                            <?php foreach ($qcTeam as $qc): ?>
                                <option value="<?= $qc['employee_id'] ?>"><?= $qc['full_name'] ?> (<?= $qc['employee_id'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dark rounded-pill px-4">Confirm Assignment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Submit to Head Modal -->
<div class="modal fade shadow-lg" id="submitHeadModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold">Submit for Final Verification</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="submitHeadForm" onsubmit="submitToHead(event)">
                <div class="modal-body p-4">
                    <input type="hidden" name="estimate_id" id="submit_estimate_id">
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Estimate Reference</label>
                        <input type="text" id="submit_quote_ref" class="form-control-plaintext fw-bold" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-dark fw-bold">Remarks / Findings</label>
                        <textarea name="remarks" class="form-control border-2" rows="4" placeholder="Mention any adjustments made or critical checks..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Submit to Head</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Send Back Modal -->
<div class="modal fade shadow-lg" id="sendBackModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0">
            <div class="modal-header bg-danger text-white border-0">
                <h5 class="modal-title fw-bold">Send Back to Designer</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="sendBackForm" onsubmit="submitSendBack(event)">
                <div class="modal-body p-4">
                    <input type="hidden" name="estimate_id" id="sendback_estimate_id">
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold text-uppercase">Estimate</label>
                        <input type="text" id="sendback_quote_ref" class="form-control-plaintext fw-bold py-0" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-dark fw-bold">Why are you sending this back?</label>
                        <textarea name="remarks" class="form-control border-2" rows="4" placeholder="Explain the corrections required by the designer..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4">Send Back</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const BASE_PATH = '<?= BASE_PATH ?>';

function openAssignModal(id, ref) {
    document.getElementById('assign_estimate_id').value = id;
    document.getElementById('assign_quote_ref').value = ref;
    new bootstrap.Modal('#assignModal').show();
}

function submitAssign(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    fetch(BASE_PATH + '/api/qc/assign', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => {
            if (d.success) location.reload();
            else alert(d.message || 'Assignment failed');
        });
}

function openSubmitToHeadModal(id, ref) {
    document.getElementById('submit_estimate_id').value = id;
    document.getElementById('submit_quote_ref').value = ref;
    new bootstrap.Modal('#submitHeadModal').show();
}

function submitToHead(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    fetch(BASE_PATH + '/api/qc/submit-head', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => {
            if (d.success) location.reload();
            else alert(d.message || 'Submission failed');
        });
}

function verifyEstimate(id) {
    if (!confirm('Are you sure you want to verify and approve this estimate? This will enable PDF downloads.')) return;
    
    const fd = new FormData();
    fd.append('estimate_id', id);
    fetch(BASE_PATH + '/api/qc/verify', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => {
            if (d.success) location.reload();
            else alert(d.message || 'Verification failed');
        });
}

function openSendBackModal(id, ref) {
    document.getElementById('sendback_estimate_id').value = id;
    document.getElementById('sendback_quote_ref').value = ref;
    new bootstrap.Modal('#sendBackModal').show();
}

function submitSendBack(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    fetch(BASE_PATH + '/api/qc/send-back', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => {
            if (d.success) location.reload();
            else alert(d.message || 'Update failed');
        });
}
</script>

<style>
.nav-pills .nav-link { color: #6c757d; border-bottom: 2px solid transparent; }
.nav-pills .nav-link.active { background: #fff !important; color: #000 !important; border-bottom: 2px solid #000; }
.btn-white { background: #fff; color: #000; border: 1px solid #dee2e6; }
.btn-white:hover { background: #f8f9fa; }
.table th { border-top: 0; }
</style>
