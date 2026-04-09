<?php
$modalConfig = [
    'id' => 'assignTeamModal',
    'title' => 'Manage Project Team',
    'size' => 'modal-xl',
    'form' => ['action' => BASE_PATH . '/api/project/save', 'method' => 'POST', 'ajax' => true]
];

ob_start(); ?>
<style>
    :root {
        --at-primary: #4361ee;
        --at-success: #2ec4b6;
        --at-warning: #ffb703;
        --at-danger: #ef233c;
        --at-info: #00b4d8;
        --at-secondary: #6c757d;
        --at-bg: #f8fafc;
        --at-border: #e2e8f0;
        --at-text-main: #1e293b;
        --at-text-muted: #64748b;
    }

    .assign-team-modal-content {
        background-color: var(--at-bg);
        border: none;
        border-radius: 20px;
        overflow: hidden;
    }

    .assign-team-section {
        background: #ffffff;
        border-radius: 16px;
        padding: 1.25rem;
        border: 1px solid var(--at-border);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        margin-bottom: 1.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
    }

    .assign-team-section:hover {
        border-color: #cbd5e1;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
        transform: translateY(-2px);
    }

    .role-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 14px;
        font-size: 1.25rem;
        transition: transform 0.3s ease;
    }

    .assign-team-section:hover .role-icon {
        transform: scale(1.1) rotate(5deg);
    }

    .section-header {
        display: flex;
        align-items: center;
        margin-bottom: 1.25rem;
        padding-bottom: 0.75rem;
        border-bottom: 1px solid #f1f5f9;
    }

    /* Selection List Styling */
    .designer-list-container {
        max-height: 280px;
        overflow-y: auto;
        padding-right: 4px;
        margin-top: 0.5rem;
    }

    .designer-item {
        padding: 12px 16px;
        border-radius: 12px;
        margin-bottom: 8px;
        transition: all 0.2s ease;
        cursor: pointer;
        display: flex;
        align-items: center;
        background: #f8fafc;
        border: 1px solid transparent;
        user-select: none;
    }

    .designer-item:hover {
        background: #f1f5f9;
        border-color: #e2e8f0;
    }

    .designer-item.selected {
        background: #eff6ff;
        border-color: #bfdbfe;
        box-shadow: 0 4px 6px -1px rgba(59, 130, 246, 0.1);
    }

    .designer-item input[type="checkbox"] {
        width: 20px;
        height: 20px;
        border-radius: 6px;
        border: 2px solid #cbd5e1;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .designer-item.selected input[type="checkbox"] {
        background-color: var(--at-primary);
        border-color: var(--at-primary);
    }

    /* Search Input Styling */
    .search-wrapper {
        position: relative;
        margin-bottom: 1rem;
    }

    .search-wrapper .bi-search {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--at-text-muted);
        pointer-events: none;
    }

    .search-input {
        padding-left: 42px !important;
        border-radius: 12px !important;
        border: 1.5px solid #e2e8f0 !important;
        background-color: #f8fafc !important;
        height: 44px !important;
        font-size: 0.95rem !important;
        transition: all 0.2s ease !important;
    }

    .search-input:focus {
        background-color: #fff !important;
        border-color: var(--at-primary) !important;
        box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.1) !important;
    }

    /* Workload Badges */
    .workload-pills {
        display: flex;
        gap: 6px;
        margin-left: auto;
    }

    .workload-pill {
        font-size: 11px;
        padding: 4px 8px;
        border-radius: 8px;
        font-weight: 700;
        letter-spacing: 0.025em;
        min-width: 32px;
        text-align: center;
    }

    .pill-active {
        background: #dcfce7;
        color: #166534;
    }

    .pill-hold {
        background: #fef3c7;
        color: #92400e;
    }

    .pill-booked {
        background: #dbeafe;
        color: #1e40af;
    }

    /* Custom Form Select */
    .at-select {
        height: 48px !important;
        border-radius: 12px !important;
        border: 1.5px solid #e2e8f0 !important;
        background-color: #f8fafc !important;
        font-weight: 500 !important;
        padding-left: 1rem !important;
        transition: all 0.2s ease !important;
    }

    .at-select:focus {
        border-color: var(--at-primary) !important;
        box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.1) !important;
    }

    /* Scrollbar */
    .designer-list-container::-webkit-scrollbar {
        width: 8px;
    }

    .designer-list-container::-webkit-scrollbar-track {
        background: transparent;
    }

    .designer-list-container::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 10px;
        border: 3px solid #ffffff;
    }

    .designer-list-container::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }

    .required-dot {
        color: var(--at-danger);
        font-size: 1.2rem;
        margin-left: 4px;
        display: inline-block;
        line-height: 0;
        vertical-align: middle;
    }

    .optional-badge {
        font-size: 10px;
        text-transform: uppercase;
        padding: 2px 6px;
        background: #f1f5f9;
        color: #64748b;
        border-radius: 4px;
        margin-left: 8px;
        font-weight: 700;
    }

    .no-results {
        display: none;
        padding: 2rem;
        text-align: center;
        color: var(--at-text-muted);
    }
</style>

<input type="hidden" name="token" id="assign_project_token">
<input type="hidden" name="id" id="assign_project_id">

<div class="row g-4">
    <!-- Left Column: Operations & Design -->
    <div class="col-lg-4">
        <!-- Design Section -->
        <div class="assign-team-section">
            <div class="section-header">
                <div class="role-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-palette"></i>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold">Primary Designer</h6>
                    <small class="text-muted">Main project contributor</small>
                </div>
            </div>
            <div class="search-wrapper">
                <i class="bi bi-search"></i>
                <input type="text" id="designerSearch" class="form-control search-input" placeholder="Search designers...">
            </div>
            <div class="designer-list-container" id="designer_list">
                <?php foreach ($employees as $emp):
                    $pos = strtolower($emp['job_position'] ?? '');
                    if (strpos($pos, 'interior') === false) continue;
                    $w = $emp['workload']; ?>
                    <label class="designer-item" data-id="<?= $emp['employee_id'] ?>" data-name="<?= strtolower($emp['full_name']) ?>" data-position="<?= strtolower($emp['job_position'] ?? '') ?>">
                        <input type="radio" name="designer[]" value="<?= $emp['employee_id'] ?>" class="form-check-input me-3 designer-radio">
                        <div class="d-flex flex-column">
                            <span class="fw-bold text-dark" style="font-size: 0.9rem;"><?= htmlspecialchars($emp['full_name']) ?></span>
                            <small class="text-muted" style="font-size: 0.75rem;"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($emp['branch_name'] ?? 'N/A') ?></small>
                        </div>
                        <div class="workload-pills ms-auto">
                            <span class="workload-pill pill-active"><?= $w['active'] ?? 0 ?></span>
                        </div>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Sales Section -->
        <div class="assign-team-section">
            <div class="section-header">
                <div class="role-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-person-badge"></i>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold">Relationship Manager</h6>
                    <small class="text-muted">Primary client liaison</small>
                </div>
            </div>
            <select name="relationship_manager" id="assign_rm" class="form-select at-select">
                <option value="">Select Relationship Manager</option>
                <?php foreach ($employees as $emp): 
                    if (stripos($emp['job_position'] ?? '', 'relationship manager') !== false): ?>
                    <option value="<?= $emp['employee_id'] ?>"><?= htmlspecialchars($emp['full_name']) ?></option>
                <?php endif; endforeach; ?>
            </select>
        </div>
    </div>

    <!-- Middle Column: Leadership & QC -->
    <div class="col-lg-4">
        <!-- QC Section -->
        <div class="assign-team-section">
            <div class="section-header">
                <div class="role-icon bg-danger bg-opacity-10 text-danger">
                    <i class="bi bi-shield-check"></i>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold">Quality Control</h6>
                    <small class="text-muted">Inspection & standards</small>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label x-small fw-bold text-muted text-uppercase">QC Head</label>
                <select name="qc_head_id" id="assign_qc_head" class="form-select at-select">
                    <option value="">Select QC Head</option>
                    <?php foreach ($employees as $emp): 
                        if (stripos($emp['job_position'] ?? '', 'qc') !== false): ?>
                        <option value="<?= $emp['employee_id'] ?>"><?= htmlspecialchars($emp['full_name']) ?></option>
                    <?php endif; endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label x-small fw-bold text-muted text-uppercase">QC Member</label>
                <select name="qc_member_id" id="assign_qc_member" class="form-select at-select">
                    <option value="">Select QC Member</option>
                    <?php foreach ($employees as $emp): 
                        if (stripos($emp['job_position'] ?? '', 'qc') !== false): ?>
                        <option value="<?= $emp['employee_id'] ?>"><?= htmlspecialchars($emp['full_name']) ?></option>
                    <?php endif; endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Support Section -->
        <div class="assign-team-section">
            <div class="section-header">
                <div class="role-icon bg-info bg-opacity-10 text-info">
                    <i class="bi bi-people"></i>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold">Customer & Site Support</h6>
                    <small class="text-muted">Execution & Support</small>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label x-small fw-bold text-muted text-uppercase">CRM</label>
                <select name="crm" id="assign_crm" class="form-select at-select">
                    <option value="">Select CRM</option>
                    <?php foreach ($employees as $emp): 
                        if (stripos($emp['job_position'] ?? '', 'crm') !== false || stripos($emp['job_position'] ?? '', 'customer relations') !== false): ?>
                        <option value="<?= $emp['employee_id'] ?>"><?= htmlspecialchars($emp['full_name']) ?></option>
                    <?php endif; endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label x-small fw-bold text-muted text-uppercase">Project Manager</label>
                <select name="project_manager" id="assign_project_manager" class="form-select at-select">
                    <option value="">Select Project Manager</option>
                    <?php foreach ($employees as $emp): 
                        if (stripos($emp['job_position'] ?? '', 'project manager') !== false || stripos($emp['job_position'] ?? '', 'pm') !== false): ?>
                        <option value="<?= $emp['employee_id'] ?>"><?= htmlspecialchars($emp['full_name']) ?></option>
                    <?php endif; endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <!-- Right Column: Regional Management -->
    <div class="col-lg-4">
        <!-- Regional Section -->
        <div class="assign-team-section">
            <div class="section-header">
                <div class="role-icon bg-warning bg-opacity-10 text-warning">
                    <i class="bi bi-diagram-3"></i>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold">Regional Management</h6>
                    <small class="text-muted">Auto-assigned based on location</small>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label x-small fw-bold text-muted text-uppercase">Branch Head</label>
                <select name="branch_head_id" id="assign_branch_head" class="form-select at-select">
                    <option value="">Select Branch Head</option>
                    <?php foreach ($employees as $emp): 
                        if (stripos($emp['job_position'] ?? '', 'branch head') !== false): ?>
                        <option value="<?= $emp['employee_id'] ?>"><?= htmlspecialchars($emp['full_name']) ?></option>
                    <?php endif; endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label x-small fw-bold text-muted text-uppercase">City Head</label>
                <select name="city_head_id" id="assign_city_head" class="form-select at-select">
                    <option value="">Select City Head</option>
                    <?php foreach ($employees as $emp): 
                        if (stripos($emp['job_position'] ?? '', 'director') !== false || stripos($emp['job_position'] ?? '', 'president') !== false): ?>
                        <option value="<?= $emp['employee_id'] ?>"><?= htmlspecialchars($emp['full_name']) ?></option>
                    <?php endif; endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label x-small fw-bold text-muted text-uppercase">Zonal Manager</label>
                <select name="zonal_manager" id="assign_zonal_manager" class="form-select at-select">
                    <option value="">Select Zonal Manager</option>
                    <?php foreach ($employees as $emp): 
                        if (stripos($emp['job_position'] ?? '', 'zonal manager') !== false): ?>
                        <option value="<?= $emp['employee_id'] ?>"><?= htmlspecialchars($emp['full_name']) ?></option>
                    <?php endif; endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Others Section -->
        <div class="assign-team-section mb-0">
            <div class="section-header">
                <div class="role-icon bg-secondary bg-opacity-10 text-secondary">
                    <i class="bi bi-plus-circle"></i>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold">Other Stakeholders</h6>
                    <small class="text-muted">Observers & contributors</small>
                </div>
            </div>
            <div class="search-wrapper">
                <i class="bi bi-search"></i>
                <input type="text" id="otherSearch" class="form-control search-input" placeholder="Search anyone else...">
            </div>
            <div class="designer-list-container" id="other_list">
                <?php foreach ($employees as $emp): ?>
                    <label class="designer-item other-item" data-id="<?= $emp['employee_id'] ?>" data-name="<?= strtolower($emp['full_name']) ?>">
                        <input type="checkbox" name="other_members[]" value="<?= $emp['employee_id'] ?>" class="form-check-input me-3 other-checkbox">
                        <div class="d-flex flex-column">
                            <span class="fw-bold text-dark" style="font-size: 0.9rem;"><?= htmlspecialchars($emp['full_name']) ?></span>
                            <small class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($emp['job_position'] ?? '') ?></small>
                        </div>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<select id="assign_designer" class="d-none" multiple></select>

<?php $modalBody = ob_get_clean(); ?>

<?php ob_start(); ?>
<div class="d-flex gap-2 justify-content-end w-100">
    <button type="button" class="btn btn-light px-4 py-2 fw-bold" style="border-radius: 10px; font-size: 0.85rem;"
        data-bs-dismiss="modal">Cancel</button>
    <button type="submit" class="btn btn-dark px-4 py-2 fw-bold shadow-sm"
        style="border-radius: 10px; font-size: 0.85rem;" id="submitAssignTeam">
        <i class="bi bi-check-lg me-1"></i> Update Team Configuration
    </button>
</div>
<?php $modalFooter = ob_get_clean(); ?>

<?php
$modalConfig['dialogClass'] = 'modal-dialog-centered';
$modalConfig['contentClass'] = 'assign-team-modal-content';
include __DIR__ . '/../../../../components/modal.php';
?>

<script>
    window.BASE_PATH = '<?= BASE_PATH ?>';
</script>
<script src="<?= BASE_PATH ?>/public/assets/js/sales/projects/modals/assign-team.js"></script>