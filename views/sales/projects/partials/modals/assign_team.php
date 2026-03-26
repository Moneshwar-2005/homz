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
    <!-- Left Column: Primary Core Roles -->
    <div class="col-lg-6">

        <!-- RM Section (Required) -->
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
                    $pos = strtolower($emp['job_position'] ?? '');
                    if (strpos($pos, 'relationship manager') !== false):
                ?>
                    <option value="<?= $emp['employee_id'] ?>" 
                            data-city-id="<?= $emp['city_id'] ?? '' ?>"
                            data-branch-id="<?= $emp['branch_id'] ?? '' ?>">
                        <?= htmlspecialchars($emp['full_name']) ?>
                    </option>
                <?php endif; endforeach; ?>
            </select>
        </div>



        <!-- Designers Section (Multi) -->
        <div class="assign-team-section mb-lg-0">
            <div class="section-header">
                <div class="role-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-palette"></i>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold">Primary Designer</h6>
                    <small class="text-muted">Select the main project contributor</small>
                </div>
            </div>

            <div class="search-wrapper">
                <i class="bi bi-search"></i>
                <input type="text" id="designerSearch" class="form-control search-input"
                    placeholder="Search designers...">
            </div>

            <div class="designer-list-container" id="designer_list">
                <?php foreach ($employees as $emp):
                    $pos = strtolower($emp['job_position'] ?? '');
                    if (strpos($pos, 'interior') === false)
                        continue;
                    $w = $emp['workload']; ?>
                    <label class="designer-item" data-id="<?= $emp['employee_id'] ?>" data-city-id="<?= $emp['city_id'] ?>"
                        data-branch-id="<?= $emp['branch_id'] ?>" data-name="<?= strtolower($emp['full_name']) ?>"
                        data-position="<?= strtolower($emp['job_position'] ?? '') ?>">
                        <input type="radio" name="designer[]" value="<?= $emp['employee_id'] ?>"
                            class="form-check-input me-3 designer-radio">
                        <div class="d-flex flex-column">
                            <span class="fw-bold text-dark"
                                style="font-size: 0.9rem;"><?= htmlspecialchars($emp['full_name']) ?></span>
                            <small class="text-muted" style="font-size: 0.75rem;">
                                <?= htmlspecialchars($emp['job_position'] ?? 'No Position') ?>
                            </small>
                        </div>
                        <div class="workload-pills ms-auto">
                            <span class="workload-pill pill-active" title="Active Projects"><?= $w['active'] ?></span>
                            <span class="workload-pill pill-hold" title="On Hold"><?= $w['hold'] ?></span>
                            <span class="workload-pill pill-booked" title="Booked"><?= $w['booked'] ?></span>
                        </div>
                    </label>
                <?php endforeach; ?>
                <div class="no-results" id="designerNoResults">
                    <i class="bi bi-search d-block mb-2 fs-4 opacity-50"></i>
                    No designers found matching your search
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                <small class="text-muted"><i class="bi bi-geo-alt me-1"></i> Location filtered</small>
                <span id="designerCount" class="badge bg-light text-dark fw-bold" style="font-size: 0.7rem;"></span>
            </div>
        </div>
    </div>

    <!-- Right Column: Support & Other Roles -->
    <div class="col-lg-6">

        <!-- Leadership Section (Optional) -->
        <div class="assign-team-section">
            <div class="section-header">
                <div class="role-icon bg-info bg-opacity-10 text-info">
                    <i class="bi bi-diagram-3"></i>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold">Support & Management<span class="optional-badge">Optional</span></h6>
                    <small class="text-muted">Additional oversight roles</small>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label x-small fw-bold text-muted text-uppercase mb-2">Project Manager</label>
                    <select name="project_manager" id="assign_project_manager" class="form-select at-select">
                        <option value="">None</option>
                        <?php foreach ($employees as $emp): 
                            $pos = strtolower($emp['job_position'] ?? '');
                            if (strpos($pos, 'project manager') !== false):
                        ?>
                            <option value="<?= $emp['employee_id'] ?>" 
                                    data-city-id="<?= $emp['city_id'] ?? '' ?>"
                                    data-branch-id="<?= $emp['branch_id'] ?? '' ?>">
                                <?= htmlspecialchars($emp['full_name']) ?>
                            </option>
                        <?php endif; endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label x-small fw-bold text-muted text-uppercase mb-2">Zonal Manager</label>
                    <select name="zonal_manager" id="assign_zonal_manager" class="form-select at-select">
                        <option value="">None</option>
                        <?php foreach ($employees as $emp): 
                            $pos = strtolower($emp['job_position'] ?? '');
                            if (strpos($pos, 'zonal manager') !== false):
                        ?>
                            <option value="<?= $emp['employee_id'] ?>" 
                                    data-city-id="<?= $emp['city_id'] ?? '' ?>"
                                    data-branch-id="<?= $emp['branch_id'] ?? '' ?>">
                                <?= htmlspecialchars($emp['full_name']) ?>
                            </option>
                        <?php endif; endforeach; ?>
                    </select>
                </div>
                <div class="col-md-12">
                    <label class="form-label x-small fw-bold text-muted text-uppercase mb-2">CRM Contact</label>
                    <select name="crm" id="assign_crm" class="form-select at-select">
                        <option value="">None</option>
                        <?php foreach ($employees as $emp): 
                            $pos = strtolower($emp['job_position'] ?? '');
                            if (strpos($pos, 'crm') !== false):
                        ?>
                            <option value="<?= $emp['employee_id'] ?>" data-city-id="<?= $emp['city_id'] ?>"
                                data-branch-id="<?= $emp['branch_id'] ?>">
                                <?= htmlspecialchars($emp['full_name']) ?>
                            </option>
                        <?php endif; endforeach; ?>
                    </select>
                </div>
                <div class="col-md-12">
                    <label class="form-label x-small fw-bold text-muted text-uppercase mb-2">QC Team Member</label>
                    <select name="qc_team_member_id" id="assign_qc" class="form-select at-select">
                        <option value="">None</option>
                        <?php foreach ($employees as $emp): 
                            $pos = strtolower($emp['job_position'] ?? '');
                            if (strpos($pos, 'qc') !== false):
                        ?>
                            <option value="<?= $emp['employee_id'] ?>" 
                                    data-city-id="<?= $emp['city_id'] ?? '' ?>"
                                    data-branch-id="<?= $emp['branch_id'] ?? '' ?>">
                                <?= htmlspecialchars($emp['full_name']) ?> (QC)
                            </option>
                        <?php endif; endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <!-- Other Stakeholders Section (Optional) -->
        <div class="assign-team-section mb-0">
            <div class="section-header">
                <div class="role-icon bg-secondary bg-opacity-10 text-secondary">
                    <i class="bi bi-people"></i>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold">Other Stakeholders<span class="optional-badge">Optional</span></h6>
                    <small class="text-muted">Additional contributors & observers</small>
                </div>
            </div>

            <div class="search-wrapper">
                <i class="bi bi-search"></i>
                <input type="text" id="otherSearch" class="form-control search-input" placeholder="Search others...">
            </div>

            <div class="designer-list-container" id="other_list">
                <?php foreach ($employees as $emp): ?>
                    <label class="designer-item other-item" data-id="<?= $emp['employee_id'] ?>"
                        data-city-id="<?= $emp['city_id'] ?>" data-branch-id="<?= $emp['branch_id'] ?>"
                        data-name="<?= strtolower($emp['full_name']) ?>"
                        data-position="<?= strtolower($emp['job_position'] ?? '') ?>">
                        <input type="checkbox" name="other_members[]" value="<?= $emp['employee_id'] ?>"
                            class="form-check-input me-3 other-checkbox">
                        <div class="d-flex flex-column">
                            <span class="fw-bold text-dark"
                                style="font-size: 0.9rem;"><?= htmlspecialchars($emp['full_name']) ?></span>
                            <small class="text-muted" style="font-size: 0.75rem;">
                                <?= htmlspecialchars($emp['job_position'] ?? 'No Position') ?>
                            </small>
                        </div>
                    </label>
                <?php endforeach; ?>
                <div class="no-results" id="otherNoResults">
                    <i class="bi bi-search d-block mb-2 fs-4 opacity-50"></i>
                    No one found matching your search
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                <span id="otherCount" class="badge bg-light text-dark fw-bold" style="font-size: 0.7rem;"></span>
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