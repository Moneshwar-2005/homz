<?php
// Ensure $cities and $branches are available
$cities = $cities ?? [];
$branches = $branches ?? [];
?>
<!-- Project Offcanvas -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="projectOffcanvas" aria-labelledby="projectOffcanvasLabel"
    style="width: 500px;">
    <div class="offcanvas-header border-bottom">
        <h5 id="projectOffcanvasLabel">Project Details</h5>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <form id="projectForm" novalidate>
            <input type="hidden" name="id" id="proj_id">
            <div class="row g-3">
                <div class="col-md-12">
                    <label class="form-label">Client Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="proj_name" class="form-control" required>
                </div>
                <div class="col-md-12">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" id="proj_email" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Contact No <span class="text-danger">*</span></label>
                    <input type="text" name="contact_no" id="proj_contact" class="form-control" required maxlength="10"
                        minlength="10" pattern="[0-9]{10}" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Alternate No</label>
                    <input type="text" name="alternate_no" id="proj_alternate" class="form-control" maxlength="10"
                        minlength="10" pattern="[0-9]{10}" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                </div>
                <div class="col-md-12">
                    <label class="form-label">Present Address</label>
                    <textarea name="present_address" id="proj_present_address" class="form-control" rows="2"></textarea>
                </div>
                <div class="col-md-12">
                    <label class="form-label">Project Name</label>
                    <input type="text" name="project_name" id="proj_project_name" class="form-control">
                </div>
                <div class="col-md-12">
                    <label class="form-label">Project Address</label>
                    <textarea name="project_address" id="proj_address" class="form-control" rows="2"></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">City</label>
                    <select name="city" id="proj_city" class="form-select">
                        <option value="">Select City</option>
                        <?php foreach ($cities as $c): ?>
                            <option value="<?= $c['id'] ?>">
                                <?= $c['name'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Branch</label>
                    <select name="branch_id" id="proj_branch" class="form-select">
                        <option value="">Select Branch</option>
                        <?php foreach ($branches as $b): ?>
                            <option value="<?= $b['id'] ?>">
                                <?= $b['branch_name'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">PAN Number</label>
                    <input type="text" name="pan_number" id="proj_pan" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">GST Percentage</label>
                    <input type="number" step="0.01" name="gst_percentage" id="proj_gst" class="form-control">
                </div>

                <div class="col-md-6">
                    <label class="form-label">House Type</label>
                    <select name="house_type" id="proj_house_type" class="form-select">
                        <option value="flat">Flat</option>
                        <option value="villa">Villa</option>
                        <option value="independent house">Independent House</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Flat No</label>
                    <input type="text" name="flat_no" id="proj_flat_no" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">BHK Type</label>
                    <input type="text" name="bhk_type" id="proj_bhk" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Floors</label>
                    <input type="number" name="floors" id="proj_floors" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Lead ID</label>
                    <input type="text" name="lead_id" id="proj_lead_id" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Lead Source</label>
                    <input type="text" name="lead_source" id="proj_lead_source" class="form-control"
                        list="sourceOptions">
                    <datalist id="sourceOptions">
                        <option value="Ads">
                        <option value="Reference">
                        <option value="Walk-in">
                        <option value="Social Media">
                        <option value="Website">
                    </datalist>
                </div>


                <div class="mt-4 border-top pt-3 d-grid">
                    <button type="submit" class="btn btn-dark">Save Project</button>
                </div>
        </form>
    </div>
</div>