<?php
$modalConfig = [
    'id'    => 'assignTeamModal',
    'title' => 'Assign Project Team',
    'form'  => ['action' => BASE_PATH . '/api/project/save', 'method' => 'POST', 'ajax' => true]
];

ob_start(); ?>
<input type="hidden" name="token" id="assign_project_token">
<div class="mb-3">
    <label class="form-label small fw-bold">Relationship Manager</label>
    <select name="relationship_manager" id="assign_rm" class="form-select">
        <option value="">Select RM</option>
        <?php foreach ($employees as $emp): ?>
            <option value="<?= $emp['employee_id'] ?>"><?= $emp['full_name'] ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="mb-0">
    <label class="form-label small fw-bold">Designer</label>
    <select name="designer" id="assign_designer" class="form-select">
        <option value="">Select Designer</option>
        <?php foreach ($employees as $emp): ?>
            <option value="<?= $emp['employee_id'] ?>"><?= $emp['full_name'] ?></option>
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
    function assignTeam(token) {
        const modal = new bootstrap.Modal(document.getElementById('assignTeamModal'));
        document.getElementById('assign_project_token').value = token;

        fetch('<?= BASE_PATH ?>/api/project/get?token=' + token)
            .then(r => r.json())
            .then(data => {
                document.getElementById('assign_rm').value = data.relationship_manager || '';
                document.getElementById('assign_designer').value = data.designer || '';
                modal.show();
            });
    }

    // Note: The component handles form submission if it's a standard erp_form_ajax.js or similar.
    // However, if we need custom success handling logic, we might need a manual listener or erp_ajax.
    // The index.php uses a manual onsubmit for the offcanvas form.
    document.getElementById('assignTeamModal').querySelector('form').onsubmit = function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        fetch(this.action, {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    location.reload();
                } else {
                    alert('Error updating assignment');
                }
            });
    };
</script>