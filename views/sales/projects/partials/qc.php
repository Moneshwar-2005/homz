<?php
$currentUser = $_SESSION['user_employee_id'] ?? '';
$qcStatus = $project['qc_status'] ?? 'pending';
$qcAssignee = $project['qc_assigned_to'] ?? '';

// Granular Permissions
$canQCAssign = PermissionMiddleware::hasAction('project_team_assign');
$canQCVerify = PermissionMiddleware::hasAction('qc_verify');
$canQCReview = PermissionMiddleware::hasAction('qc_review');
$canQCSendBack = PermissionMiddleware::hasAction('qc_send_back');
$canQCSubmit = PermissionMiddleware::hasAction('qc_submit') || PermissionMiddleware::hasAction('project_edit');

$isQCAssignee = ($currentUser === $qcAssignee);
$canManageQC = $canQCAssign || $canQCVerify || $isQCAssignee;

// Helper to get status badge class
function getQCStatusBadgeClass($status) {
    return match($status) {
        'sent_to_qc' => 'bg-warning text-dark',
        'qc_assigned' => 'bg-info text-white',
        'qc_head_review_pending' => 'bg-primary text-white',
        'approved' => 'bg-success text-white',
        'rejected' => 'bg-danger text-white',
        default => 'bg-light text-muted',
    };
}

function getQCStatusLabel($status) {
    return match($status) {
        'sent_to_qc' => 'Awaiting Assignment',
        'qc_assigned' => 'Under Review',
        'qc_head_review_pending' => 'Pending Head Approval',
        'approved' => 'Verified & Approved',
        'rejected' => 'Sent Back to Designer',
        'pending' => 'Not Started',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
}
?>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <div class="p-2 bg-soft-indigo text-indigo rounded-3">
                <i class="bi bi-shield-check fs-4"></i>
            </div>
            <div>
                <h5 class="fw-bold mb-0">Quality Control Review</h5>
                <p class="text-muted small mb-0">Project-level verification and approval workflow</p>
            </div>
        </div>
        <span class="badge <?= getQCStatusBadgeClass($qcStatus) ?> rounded-pill px-3 py-2 fw-bold">
            <i class="bi bi-info-circle me-1"></i> <?= getQCStatusLabel($qcStatus) ?>
        </span>
    </div>
    
    <div class="card-body p-4">
        <div class="row g-4">
            <!-- Status Overview -->
            <div class="col-lg-4">
                <div class="p-4 bg-light rounded-4 h-100 border border-white shadow-sm">
                    <h6 class="fw-bold text-dark mb-4 text-uppercase letter-spacing-1 small">Review Process</h6>
                    
                    <div class="qc-timeline position-relative ps-4">
                        <div class="timeline-item pb-4 <?= in_array($qcStatus, ['sent_to_qc', 'qc_assigned', 'qc_head_review_pending', 'approved', 'rejected']) ? 'active' : '' ?>">
                            <div class="timeline-dot"></div>
                            <div class="small fw-bold">Sent to QC</div>
                            <div class="x-small text-muted">Project submitted by Designer</div>
                        </div>
                        
                        <div class="timeline-item pb-4 <?= in_array($qcStatus, ['qc_assigned', 'qc_head_review_pending', 'approved', 'rejected']) ? 'active' : '' ?>">
                            <div class="timeline-dot"></div>
                            <div class="small fw-bold">Review Assigned</div>
                            <div class="x-small text-muted"><?= $qcAssignee ? 'Assigned to ' . $qcAssignee : 'Awaiting manual assignment' ?></div>
                        </div>
                        
                        <div class="timeline-item pb-4 <?= in_array($qcStatus, ['qc_head_review_pending', 'approved']) ? 'active' : '' ?>">
                            <div class="timeline-dot"></div>
                            <div class="small fw-bold">Head Verification</div>
                            <div class="x-small text-muted">Final review by QC Manager</div>
                        </div>
                        
                        <div class="timeline-item pb-0 <?= $qcStatus === 'approved' ? 'success' : ($qcStatus === 'rejected' ? 'danger' : '') ?>">
                            <div class="timeline-dot"></div>
                            <div class="small fw-bold">Resolution</div>
                            <div class="x-small text-muted"><?= getQCStatusLabel($qcStatus) ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="col-lg-8">
                <div class="p-4 bg-white border border-light rounded-4 h-100 shadow-sm">
                    
                    <?php if ($qcStatus === 'pending' || $qcStatus === 'rejected'): ?>
                        <?php if ($canQCSubmit): ?>
                        <div class="text-center py-5">
                            <div class="avatar-lg bg-soft-warning text-warning rounded-circle mx-auto mb-4 d-flex align-items-center justify-content-center" style="width: 70px; height: 70px;">
                                <i class="bi bi-send-check display-6"></i>
                            </div>
                            <?php if ($qcStatus === 'rejected'): ?>
                                <div class="alert alert-danger border-0 bg-danger bg-opacity-10 mb-4 px-4 text-start">
                                    <div class="fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i> Reason for Rejection:</div>
                                    <p class="mt-2 mb-0 small"><?= htmlspecialchars($project['qc_remarks'] ?? 'No remarks provided.') ?></p>
                                </div>
                            <?php endif; ?>
                            <h5 class="fw-bold">Ready for QC review?</h5>
                            <p class="text-muted small px-lg-5">Submit this project for verification. Once submitted, editing will be restricted for designers until QC provides feedback.</p>
                            <button onclick="sendProjectToQC(<?= $project['id'] ?>)" class="btn btn-indigo px-5 py-2 mt-3 rounded-pill fw-bold h-scale hsi-shadow">
                                <i class="bi bi-send me-2"></i> Submit Project for QC
                            </button>
                        </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <h5 class="fw-bold mb-3">Project Awaiting Submission</h5>
                                <p class="text-muted small">Designers are currently working on this project. It has not been submitted to QC yet.</p>
                            </div>
                        <?php endif; ?>

                    <?php elseif ($qcStatus === 'sent_to_qc'): ?>
                        <!-- Head Assigning -->
                        <div class="text-center py-5">
                            <?php if ($canQCAssign): ?>
                                <h5 class="fw-bold mb-3">Assign a QC Member</h5>
                                <p class="text-muted small mb-4">Select a reviewer to start the Quality Control process for this project.</p>
                                <div class="d-flex justify-content-center">
                                    <div class="input-group" style="max-width: 400px;">
                                        <select id="qc_assignee_id" class="form-select border-light-subtle bg-light small">
                                            <option value="">Select Member...</option>
                                            <?php foreach ($employees['qc_team'] ?? [] as $m): ?>
                                                <option value="<?= $m['employee_id'] ?>"><?= htmlspecialchars($m['full_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button onclick="assignQC(<?= $project['id'] ?>)" class="btn btn-dark fw-bold px-4">Assign</button>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="avatar-lg bg-soft-primary text-primary rounded-circle mx-auto mb-4 d-flex align-items-center justify-content-center" style="width: 70px; height: 70px;">
                                    <i class="bi bi-hourglass-split display-6 anim-pulse"></i>
                                </div>
                                <h5 class="fw-bold">Waiting for Assignment</h5>
                                <p class="text-muted small">The project has been submitted. A QC head will assign it to a reviewer shortly.</p>
                            <?php endif; ?>
                        </div>

                    <?php elseif ($qcStatus === 'qc_assigned' || $qcStatus === 'qc_head_review_pending'): ?>
                        <!-- Review Processing -->
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h6 class="fw-bold m-0"><i class="bi bi-clipboard-check me-2"></i> Verification Actions</h6>
                                <span class="badge bg-soft-dark text-dark small p-2">
                                    Assigned to: <strong><?= $project['qc_assigned_to'] ?></strong>
                                </span>
                            </div>

                            <?php if ($canQCVerify || $canQCReview || $canQCSendBack || $canQCAssign || $isQCAssignee): ?>
                                <div class="mb-4">
                                    <label class="form-label small fw-bold text-muted text-uppercase">Feedback Remarks</label>
                                    <textarea id="qc_remarks" class="form-control bg-light border-0 rounded-4 p-3" rows="3" placeholder="Enter findings, requested corrections, or approval notes..."></textarea>
                                </div>

                                <div class="d-flex gap-2">
                                    <?php if ($qcStatus === 'qc_assigned' && $canQCReview): ?>
                                        <button onclick="submitToHead(<?= $project['id'] ?>)" class="btn btn-primary flex-grow-1 py-2 rounded-pill fw-bold hsi-shadow h-scale">
                                            <i class="bi bi-shield-shaded me-2"></i> Submit to Head
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($qcStatus === 'qc_head_review_pending' && $canQCVerify): ?>
                                        <button onclick="approveProject(<?= $project['id'] ?>)" class="btn btn-success flex-grow-1 py-2 rounded-pill fw-bold hsi-shadow h-scale">
                                            <i class="bi bi-check-circle me-2"></i> Approve & Close QC
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($canQCSendBack): ?>
                                        <button onclick="sendBackToDesigner(<?= $project['id'] ?>)" class="btn btn-soft-danger px-4 py-2 rounded-pill fw-bold h-scale">
                                            <i class="bi bi-arrow-left-circle me-2"></i> Send Back
                                        </button>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mt-4 p-3 bg-soft-indigo rounded-3 small">
                                    <i class="bi bi-info-circle-fill me-2"></i> 
                                    As a QC member, you have <strong>full edit access</strong> to estimates during this review phase.
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <div class="avatar-lg bg-soft-info text-info rounded-circle mx-auto mb-4 d-flex align-items-center justify-content-center" style="width: 70px; height: 70px;">
                                        <i class="bi bi-pencil-square display-6"></i>
                                    </div>
                                    <h5 class="fw-bold">Under Review</h5>
                                    <p class="text-muted small">QC is currently reviewing the project estimates. Editing is disabled for you during this time.</p>
                                </div>
                            <?php endif; ?>
                        </div>

                    <?php elseif ($qcStatus === 'approved'): ?>
                        <div class="text-center py-5">
                            <div class="avatar-lg bg-soft-success text-success rounded-circle mx-auto mb-4 d-flex align-items-center justify-content-center" style="width: 70px; height: 70px;">
                                <i class="bi bi-patch-check-fill display-6"></i>
                            </div>
                            <h5 class="fw-bold text-success">QC Verified & Approved</h5>
                            <p class="text-muted small mb-4">This project has cleared Quality Control. Any further changes will require re-submission to QC.</p>
                            <button onclick="sendProjectToQC(<?= $project['id'] ?>)" class="btn btn-outline-dark btn-sm rounded-pill px-4">
                                <i class="bi bi-arrow-repeat me-1"></i> Re-verify if needed
                            </button>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

    <!-- Review History -->
    <?php if (!empty($qcHistory)): ?>
    <div class="card-footer bg-light bg-opacity-50 p-4 border-top">
        <h6 class="fw-bold text-dark mb-4 text-uppercase letter-spacing-1 small">Review History / Rounds</h6>
        <div class="history-list">
            <?php foreach ($qcHistory as $index => $h): ?>
                <div class="d-flex gap-3 mb-4 last-mb-0">
                    <div class="flex-shrink-0">
                        <div class="rounded-circle p-2 <?= in_array($h['status'], ['approved', 'qc_assigned']) ? 'bg-soft-success text-success' : 'bg-soft-secondary text-secondary' ?>" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                            <i class="bi <?= match($h['status']) {
                                'sent_to_qc' => 'bi-send',
                                'qc_assigned' => 'bi-person-check',
                                'qc_head_review_pending' => 'bi-shield-shaded',
                                'approved' => 'bi-check-all',
                                'rejected' => 'bi-arrow-left-circle',
                                default => 'bi-record'
                            } ?> fs-5"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 border-bottom pb-3">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <div>
                                <span class="fw-bold text-dark"><?= getQCStatusLabel($h['status']) ?></span>
                                <span class="text-muted mx-2">•</span>
                                <span class="small text-muted">by <?= htmlspecialchars($h['action_by_name'] ?? 'System') ?></span>
                            </div>
                            <span class="x-small text-muted"><?= date('d M Y, h:i A', strtotime($h['created_at'])) ?></span>
                        </div>
                        <?php if ($h['remarks']): ?>
                            <div class="small text-muted bg-white p-2 rounded-3 border border-light mt-2 italic">
                                "<?= htmlspecialchars($h['remarks']) ?>"
                            </div>
                        <?php endif; ?>
                        <?php if ($h['assigned_to_name']): ?>
                            <div class="x-small mt-2">
                                <span class="badge bg-soft-indigo text-indigo px-2">Assigned Reviewer: <?= htmlspecialchars($h['assigned_to_name']) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.bg-soft-indigo { background: rgba(79, 70, 229, 0.08) !important; color: #4f46e5; }
.text-indigo { color: #4f46e5; }
.btn-indigo { background: #4f46e5; color: white; border: none; }
.btn-indigo:hover { background: #4338ca; color: white; }
.btn-soft-danger { background: rgba(239, 68, 68, 0.1); color: #ef4444; border: none; }
.btn-soft-danger:hover { background: rgba(239, 68, 68, 0.2); color: #ef4444; }

.qc-timeline::before {
    content: '';
    position: absolute;
    left: 4px;
    top: 5px;
    bottom: 5px;
    width: 2px;
    background: #e2e8f0;
}

.timeline-item {
    position: relative;
}

.timeline-dot {
    position: absolute;
    left: -20px;
    top: 5px;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #cbd5e1;
    border: 2px solid white;
    z-index: 1;
}

.timeline-item.active .timeline-dot {
    background: #4f46e5;
    box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.2);
}

.timeline-item.active .fw-bold { color: #4f46e5; }

.timeline-item.success .timeline-dot { background: #10b981; }
.timeline-item.danger .timeline-dot { background: #ef4444; }

.last-mb-0:last-child { margin-bottom: 0 !important; }
.italic { font-style: italic; }
.x-small { font-size: 0.75rem; }
.h-scale { transition: transform 0.2s; }
.h-scale:hover { transform: scale(1.02); }
</style>

<script>
function sendProjectToQC(projectId) {
    const isApproved = '<?= $qcStatus ?>' === 'approved';
    const msg = isApproved 
        ? 'Project is already approved. Re-submitting will start a new review round and lock editing. Continue?' 
        : 'This will lock editing for Designers until QC review is complete. Proceed?';

    if(!confirm(msg)) return;
    
    erpApp.post('<?= BASE_PATH ?>/api/project/send-to-qc', { project_id: projectId }, function(res) {
        if(res.success) {
            erpApp.showToast('Project sent to QC successfully', 'success');
            reloadTab('qc');
        } else {
            erpApp.showToast(res.message || 'Error sending to QC', 'danger');
        }
    });
}

function assignQC(projectId) {
    const assigneeId = $('#qc_assignee_id').val();
    if(!assigneeId) { erpApp.showToast('Please select a QC member', 'warning'); return; }
    
    erpApp.post('<?= BASE_PATH ?>/api/project/qc-assign', { project_id: projectId, assignee_id: assigneeId }, function(res) {
        if(res.success) {
            erpApp.showToast('QC member assigned', 'success');
            reloadTab('qc');
        } else {
            erpApp.showToast(res.message || 'Error assigning QC', 'danger');
        }
    });
}

function submitToHead(projectId) {
    const remarks = $('#qc_remarks').val();
    erpApp.post('<?= BASE_PATH ?>/api/project/qc-submit-head', { project_id: projectId, remarks: remarks }, function(res) {
        if(res.success) {
            erpApp.showToast('Submitted for head review', 'success');
            reloadTab('qc');
        }
    });
}

function approveProject(projectId) {
    if(!confirm('Confirm project approval and close Quality Control?')) return;
    
    erpApp.post('<?= BASE_PATH ?>/api/project/qc-verify', { project_id: projectId }, function(res) {
        if(res.success) {
            erpApp.showToast('Project QC Approved!', 'success');
            reloadTab('qc');
        }
    });
}

function sendBackToDesigner(projectId) {
    const remarks = $('#qc_remarks').val();
    if(!remarks) { erpApp.showToast('Please provide remarks/reasons for sending back', 'warning'); return; }
    
    erpApp.post('<?= BASE_PATH ?>/api/project/qc-send-back', { project_id: projectId, remarks: remarks }, function(res) {
        if(res.success) {
            erpApp.showToast('Sent back to designer with remarks', 'warning');
            reloadTab('qc');
        }
    });
}
</script>
