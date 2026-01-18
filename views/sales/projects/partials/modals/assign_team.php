<?php
$modalConfig = [
    'id'    => 'assignTeamModal',
    'title' => 'Assign Project Team',
    'form'  => ['action' => BASE_PATH . '/api/project/save', 'method' => 'POST', 'ajax' => true]
];

ob_start(); ?>
<input type="hidden" name="token" id="assign_project_token">
<input type="hidden" name="id" id="assign_project_id">
<div class="mb-3">
    <label class="form-label small fw-bold">Relationship Manager</label>
    <select name="relationship_manager" id="assign_rm" class="form-select">
        <option value="">Select RM</option>
        <?php foreach ($rms as $emp):
            $w = $emp['workload'];
            $label = "{$emp['full_name']} ({$w['active']}A, {$w['hold']}H, {$w['booked']}B)";
        ?>
            <option value="<?= $emp['employee_id'] ?>" data-city-id="<?= $emp['city_id'] ?>" data-branch-id="<?= $emp['branch_id'] ?>"><?= $label ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="mb-3">
    <label class="form-label small fw-bold">Designer</label>
    <select name="designer" id="assign_designer" class="form-select">
        <option value="">Select Designer</option>
        <?php foreach ($designers as $emp):
            $w = $emp['workload'];
            $label = "{$emp['full_name']} ({$w['active']}A, {$w['hold']}H, {$w['booked']}B)";
        ?>
            <option value="<?= $emp['employee_id'] ?>" data-city-id="<?= $emp['city_id'] ?>" data-branch-id="<?= $emp['branch_id'] ?>"><?= $label ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="mb-0">
    <label class="form-label small fw-bold">QC Lead</label>
    <select name="qc_team_member_id" id="assign_qc" class="form-select">
        <option value="">Select QC</option>
        <?php foreach ($qc_leads as $emp):
            $w = $emp['workload'];
            $label = "{$emp['full_name']} ({$w['active']}A, {$w['hold']}H, {$w['booked']}B)";
        ?>
            <option value="<?= $emp['employee_id'] ?>" data-city-id="<?= $emp['city_id'] ?>" data-branch-id="<?= $emp['branch_id'] ?>"><?= $label ?></option>
        <?php endforeach; ?>
    </select>
</div>
<?php $modalBody = ob_get_clean(); ?>

<?php ob_start(); ?>
<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
<button type="submit" class="btn btn-dark btn-sm px-4">Save Assignment</button>
<?php $modalFooter = ob_get_clean(); ?>

<?php include __DIR__ . '/../../../../components/modal.php'; ?>

<script>
    window.BASE_PATH = '<?= BASE_PATH ?>';
</script>
<script src="<?= BASE_PATH ?>/public/assets/js/sales/projects/modals/assign-team.js"></script>