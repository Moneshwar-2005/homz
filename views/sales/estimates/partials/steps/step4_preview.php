<!-- Step 4: Preview -->
<div class="form-step d-none" id="step4">
    <div class="row">
        <div class="col-md-3">
            <div class="card pt-0 shadow-lg border-0 rounded-3">
                <div class="card-header bg-secondary text-white text-center py-3 rounded-top">
                    <h5 class="mb-0">Customer Information</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between">
                            <strong>Project Name:</strong>
                            <span><?= htmlspecialchars($customer['project_name'] ?? '') ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <strong>Project Ref:</strong>
                            <span><?= htmlspecialchars($customer['project_reference'] ?? '') ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <strong>City:</strong> <span><?= htmlspecialchars($customer['city_name'] ?? '') ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <strong>BHK Type:</strong> <span><?= htmlspecialchars($customer['bhk_type'] ?? '') ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <strong>Proposal Date:</strong>
                            <input type="date" class="form-control form-control-sm w-50" name="created_at"
                                value="<?= $estimate['created_at'] ?? date('Y-m-d') ?>" onchange="myAutoSave(this)">
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-md-9">
            <div class="card shadow-lg border-0 rounded-3">
                <div class="card-header bg-dark text-white text-center py-3 rounded-top">
                    <h5 class="mb-0">Estimate Preview</h5>
                </div>
                <div class="card-body">
                    <div id="previewContainer"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="text-end mt-4">
        <button type="button" class="btn btn-outline-dark prev-step me-2 px-4 shadow-sm"><i
                class="bi bi-arrow-left"></i> Previous</button>
        <button type="submit" class="btn btn-success px-5 shadow-sm">
            <i class="bi bi-check-circle-fill me-2"></i> Final Save Estimate
        </button>
    </div>
</div>