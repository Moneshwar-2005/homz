<?php
// QC Dashboard - shows pending estimates for QC review
$pageTitle = 'QC Dashboard';
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold mb-0">
                <i class="bi bi-clipboard-check me-2"></i>QC Dashboard
            </h2>
            <p class="text-muted">Review and approve estimates</p>
        </div>
    </div>

    <!-- Status Tabs -->
    <ul class="nav nav-tabs mb-4" id="qcTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending"
                type="button" role="tab">
                <i class="bi bi-hourglass-split me-1"></i>Pending Assignment
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="in-progress-tab" data-bs-toggle="tab" data-bs-target="#in-progress"
                type="button" role="tab">
                <i class="bi bi-gear-fill me-1"></i>In Progress
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="approved-tab" data-bs-toggle="tab" data-bs-target="#approved"
                type="button" role="tab">
                <i class="bi bi-check-circle-fill me-1"></i>Approved
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="rejected-tab" data-bs-toggle="tab" data-bs-target="#rejected"
                type="button" role="tab">
                <i class="bi bi-x-circle-fill me-1"></i>Rejected
            </button>
        </li>
    </ul>

    <!-- Tab Content -->
    <div class="tab-content" id="qcTabsContent">
        <!-- Pending Assignment Tab -->
        <div class="tab-pane fade show active" id="pending" role="tabpanel">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div id="pending-estimates-table">
                        <div class="text-center py-5">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="text-muted mt-2">Loading pending estimates...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- In Progress Tab -->
        <div class="tab-pane fade" id="in-progress" role="tabpanel">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div id="in-progress-estimates-table">
                        <div class="text-center py-5">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="text-muted mt-2">Loading in-progress estimates...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Approved Tab -->
        <div class="tab-pane fade" id="approved" role="tabpanel">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div id="approved-estimates-table">
                        <div class="text-center py-5">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="text-muted mt-2">Loading approved estimates...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Rejected Tab -->
        <div class="tab-pane fade" id="rejected" role="tabpanel">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div id="rejected-estimates-table">
                        <div class="text-center py-5">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="text-muted mt-2">Loading rejected estimates...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- QC Assignment Modal -->
<div class="modal fade" id="qcAssignModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Assign QC Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="qcAssignForm">
                <input type="hidden" name="estimate_id" id="assign_estimate_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">QC Team Member <span class="text-danger">*</span></label>
                        <select name="qc_member_id" class="form-select" required>
                            <option value="">Select QC Member</option>
                            <?php foreach ($qcMembers as $member): ?>
                                <option value="<?= $member['employee_id'] ?>">
                                    <?= htmlspecialchars($member['full_name']) ?> - <?= htmlspecialchars($member['job_position']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Assign</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- QC Approval Modal -->
<div class="modal fade" id="qcApprovalModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">QC Decision</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="qcApprovalForm">
                <input type="hidden" name="estimate_id" id="approval_estimate_id">
                <input type="hidden" name="action" id="approval_action">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Remarks</label>
                        <textarea name="remarks" class="form-control" rows="3"
                            placeholder="Add your comments here..."></textarea>
                        <small class="text-muted">Remarks are mandatory for rejection</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <?php if (PermissionMiddleware::hasAction('reject')): ?>
                        <button type="button" class="btn btn-danger" onclick="submitQCDecision('reject')">
                            <i class="bi bi-x-circle me-1"></i>Reject
                        </button>
                    <?php endif; ?>
                    <?php if (PermissionMiddleware::hasAction('approve')): ?>
                        <button type="button" class="btn btn-success" onclick="submitQCDecision('approve')">
                            <i class="bi bi-check-circle me-1"></i>Approve
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    window.BASE_PATH = '<?= BASE_PATH ?>';
    window.QC_MEMBERS = <?= json_encode($qcMembers) ?>;
    window.USER_PERMISSIONS = {
        assign: <?= PermissionMiddleware::hasAction('assign') ? 'true' : 'false' ?>,
        approve: <?= PermissionMiddleware::hasAction('approve') ? 'true' : 'false' ?>,
        reject: <?= PermissionMiddleware::hasAction('reject') ? 'true' : 'false' ?>
    };
</script>
<script src="<?= BASE_PATH ?>/public/assets/js/sales/qc/dashboard.js"></script>