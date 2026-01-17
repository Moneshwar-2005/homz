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
    (function() {
        // Store original options for filtering
        let allOptions = {};

        function assignTeam(token) {
            const modalEl = document.getElementById('assignTeamModal');
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            document.getElementById('assign_project_token').value = token;

            const dropdowns = ['assign_rm', 'assign_designer', 'assign_qc'];
            if (Object.keys(allOptions).length === 0) {
                dropdowns.forEach(id => {
                    allOptions[id] = Array.from(document.getElementById(id).options);
                });
            }

            fetch('<?= BASE_PATH ?>/api/project/get?token=' + token)
                .then(r => r.json())
                .then(data => {
                    document.getElementById('assign_project_id').value = data.id;
                    const cityId = data.city;
                    const branchId = data.branch_id;

                    [{
                            id: 'assign_rm',
                            val: data.relationship_manager
                        },
                        {
                            id: 'assign_designer',
                            val: data.designer
                        },
                        {
                            id: 'assign_qc',
                            val: data.qc_team_member_id
                        }
                    ].forEach(cfg => {
                        const el = document.getElementById(cfg.id);
                        el.innerHTML = '';
                        el.appendChild(allOptions[cfg.id][0]); // Placeholder

                        allOptions[cfg.id].slice(1).forEach(opt => {
                            const optCity = opt.dataset.cityId;
                            const optBranch = opt.dataset.branchId;

                            let show = true;
                            if (cityId && optCity && optCity != cityId) show = false;
                            if (branchId && optBranch && optBranch != branchId) show = false;

                            if (show) el.appendChild(opt);
                        });
                        el.value = cfg.val || '';
                    });

                    modal.show();
                });
        }
        window.assignTeam = assignTeam;
    })();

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
                    bootstrap.Modal.getInstance(document.getElementById('assignTeamModal')).hide();
                    if (typeof erpTable !== 'undefined' && erpTable.load) {
                        erpTable.load('salesTable');
                    } else {
                        location.reload();
                    }
                } else {
                    alert('Error updating assignment');
                }
            });
    };
</script>