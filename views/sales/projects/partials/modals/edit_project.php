<?php
// Shared Project Edit/Add Offcanvas
$cities = $cities ?? [];
$branches = $branches ?? [];
?>

<div class="offcanvas offcanvas-end" tabindex="-1" id="projectOffcanvas" aria-labelledby="projectOffcanvasLabel" style="width: 550px;">
    <div class="offcanvas-header border-bottom bg-light">
        <h5 id="projectOffcanvasLabel" class="fw-bold mb-0">Project Details</h5>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <form id="projectForm" novalidate>
            <input type="hidden" name="id" id="proj_id">
            <div class="row g-3">
                <div class="col-md-12">
                    <label class="form-label fw-medium small">Client Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="proj_name" class="form-control" required>
                </div>
                <div class="col-md-12">
                    <label class="form-label fw-medium small">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" id="proj_email" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-medium small">Contact No <span class="text-danger">*</span></label>
                    <input type="text" name="contact_no" id="proj_contact" class="form-control" required maxlength="10">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-medium small">Alternate No</label>
                    <input type="text" name="alternate_no" id="proj_alternate" class="form-control" maxlength="10">
                </div>
                <div class="col-md-12">
                    <label class="form-label fw-medium small">Present Address</label>
                    <textarea name="present_address" id="proj_present_address" class="form-control" rows="2"></textarea>
                </div>
                <div class="col-md-12">
                    <label class="form-label fw-medium small">Project Name</label>
                    <input type="text" name="project_name" id="proj_project_name" class="form-control">
                </div>
                <div class="col-md-12">
                    <label class="form-label fw-medium small">Project Address</label>
                    <textarea name="project_address" id="proj_address" class="form-control" rows="2"></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-medium small">City <span class="text-danger">*</span></label>
                    <select name="city" id="proj_city" class="form-select" required onchange="filterProjectBranches(this.value)">
                        <option value="">Select City</option>
                        <?php foreach ($cities as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= $c['name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-medium small">Branch <span class="text-danger">*</span></label>
                    <select name="branch_id" id="proj_branch" class="form-select" required>
                        <option value="">Select Branch</option>
                        <?php foreach ($branches as $b): ?>
                            <option value="<?= $b['id'] ?>" data-city="<?= $b['city_id'] ?>"><?= $b['branch_name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-12">
                    <label class="form-label fw-medium small">PAN Number</label>
                    <input type="text" name="pan_number" id="proj_pan" class="form-control">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-medium small">House Type</label>
                    <select name="house_type" id="proj_house_type" class="form-select">
                        <option value="flat">Flat</option>
                        <option value="villa">Villa</option>
                        <option value="independent house">Independent House</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-medium small">Flat No</label>
                    <input type="text" name="flat_no" id="proj_flat_no" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-medium small">BHK Type <span class="text-danger">*</span></label>
                    <select name="bhk_type" id="proj_bhk" class="form-select" required>
                        <option value="">Select BHK</option>
                        <option value="1BHK">1 BHK</option>
                        <option value="2BHK">2 BHK</option>
                        <option value="3BHK">3 BHK</option>
                        <option value="4BHK">4 BHK</option>
                        <option value="5BHK">5 BHK</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-medium small">Project Type <span class="text-danger">*</span></label>
                    <select name="project_type" id="proj_type" class="form-select" required>
                        <option value="standard">Standard</option>
                        <option value="premium">Premium</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-medium small">No of Floors <span class="text-danger">*</span></label>
                    <input type="number" name="floors" id="proj_floors" class="form-control" required min="1">
                </div>
                <div class="col-md-12">
                    <label class="form-label fw-medium small">Floor Names <span class="text-danger">*</span></label>
                    <div id="floor_names_container" class="row g-2">
                        <!-- Dynamic inputs -->
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-medium small">Lead ID</label>
                    <input type="text" name="lead_id" id="proj_lead_id" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-medium small">Lead Source</label>
                    <input type="text" name="lead_source" id="proj_lead_source" class="form-control" list="sourceOptions">
                    <datalist id="sourceOptions">
                        <option value="Ads"><option value="Reference"><option value="Walk-in"><option value="Social Media"><option value="Website">
                    </datalist>
                </div>

                <div class="mt-4 border-top pt-3 d-grid">
                    <button type="submit" class="btn btn-dark fw-bold py-2">Save Project Details</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    (function() {
        const form = document.getElementById('projectForm');
        const floorsInput = document.getElementById('proj_floors');
        const floorContainer = document.getElementById('floor_names_container');

        window.filterProjectBranches = function(cityId, autoSelect = true) {
            const branchSelect = document.getElementById('proj_branch');
            const options = branchSelect.querySelectorAll('option');
            let found = false;
            options.forEach(opt => {
                if (!opt.value) return;
                if (opt.dataset.city == cityId) {
                    opt.style.display = '';
                    if (!found && autoSelect) { branchSelect.value = opt.value; found = true; }
                } else { opt.style.display = 'none'; }
            });
            if (!found && autoSelect) branchSelect.value = '';
        }

        window.updateFloorInputs = function(count, floorNames = []) {
            floorContainer.innerHTML = '';
            for (let i = 1; i <= count; i++) {
                const val = floorNames[i - 1] || 'Floor ' + i;
                const div = document.createElement('div');
                div.className = 'col-md-6';
                div.innerHTML = `<input type="text" name="floor_names[]" class="form-control form-control-sm" value="${val}" placeholder="Floor ${i} Name">`;
                floorContainer.appendChild(div);
            }
        }

        floorsInput.addEventListener('input', function() {
            updateFloorInputs(parseInt(this.value) || 0);
        });

        window.addProject = function() {
            form.reset();
            document.getElementById('proj_id').value = '';
            updateFloorInputs(0);
            document.getElementById('projectOffcanvasLabel').innerText = 'Add New Project';
            document.getElementById('proj_city').disabled = false;
            document.getElementById('proj_type').disabled = false;
            bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('projectOffcanvas')).show();
        }

        window.editProject = function(token) {
            fetch(window.BASE_PATH + '/api/project/get?token=' + token)
                .then(r => r.json())
                .then(data => {
                    document.getElementById('proj_id').value = data.id;
                    document.getElementById('proj_name').value = data.name;
                    document.getElementById('proj_email').value = data.email;
                    document.getElementById('proj_contact').value = data.contact_no;
                    document.getElementById('proj_alternate').value = data.alternate_no;
                    document.getElementById('proj_project_name').value = data.project_name;
                    document.getElementById('proj_address').value = data.project_address;
                    document.getElementById('proj_city').value = data.city;
                    filterProjectBranches(data.city, false);
                    document.getElementById('proj_branch').value = data.branch_id;
                    document.getElementById('proj_house_type').value = data.house_type;
                    document.getElementById('proj_bhk').value = data.bhk_type;
                    document.getElementById('proj_pan').value = data.pan_number || '';
                    document.getElementById('proj_flat_no').value = data.flat_no || '';
                    document.getElementById('proj_floors').value = data.floors || '';
                    const floorNames = (data.floor_names || '').split(',').map(s => s.trim());
                    updateFloorInputs(data.floors || 0, floorNames);
                    document.getElementById('proj_type').value = data.project_type || 'standard';
                    document.getElementById('proj_present_address').value = data.present_address || '';
                    document.getElementById('proj_lead_id').value = data.lead_id || '';
                    document.getElementById('proj_lead_source').value = data.lead_source || '';

                    // Restriction: City and Type locked in edit
                    document.getElementById('proj_city').disabled = true;
                    document.getElementById('proj_type').disabled = true;

                    document.getElementById('projectOffcanvasLabel').innerText = 'Edit Project';
                    bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('projectOffcanvas')).show();
                });
        }

        form.onsubmit = function(e) {
            e.preventDefault();
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...';

            const formData = new FormData(this);
            // Ensure disabled fields are included if needed (or backend uses existing)
            // But usually disabled fields are NOT sent. Backend should handle.

            fetch(window.BASE_PATH + '/api/project/save', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    bootstrap.Offcanvas.getInstance(document.getElementById('projectOffcanvas'))?.hide();
                    if (res.token) {
                        window.location.href = window.BASE_PATH + '/projects/view/' + res.token;
                    } else {
                        if (typeof erpTable !== 'undefined') { erpTable.load('salesTable'); }
                        else { window.location.reload(); }
                    }
                } else {
                    alert('Error saving project: ' + (res.message || 'Unknown error'));
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }
            })
            .catch(err => {
                console.error(err);
                alert('An unexpected error occurred');
                submitBtn.disabled = false; submitBtn.innerHTML = originalText;
            });
        }
    })();
</script>