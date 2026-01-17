<!-- Load Permission Scope Modal -->
<div class="modal fade" id="loadPermissionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title">Select <span id="modalSubPermissionName" class="text-primary fw-bold"></span> Scope</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-4">
                    <label class="form-label d-block fw-bold border-bottom pb-2">Permission Type</label>
                    <div class="d-flex gap-3 mt-2">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="load_scope_type" id="scopeAll" value="all" checked onchange="toggleScopeInputs()" form="permissionsForm">
                            <label class="form-check-label py-1 px-2 rounded hover-bg-light" for="scopeAll">All</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="load_scope_type" id="scopeCity" value="city" onchange="toggleScopeInputs()" form="permissionsForm">
                            <label class="form-check-label py-1 px-2 rounded hover-bg-light" for="scopeCity">City</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="load_scope_type" id="scopeBranch" value="branch" onchange="toggleScopeInputs()" form="permissionsForm">
                            <label class="form-check-label py-1 px-2 rounded hover-bg-light" for="scopeBranch">Branch</label>
                        </div>
                    </div>
                </div>

                <div id="citySelection" class="hidden border p-3 rounded bg-light" style="max-height: 250px; overflow-y: auto;">
                    <label class="fw-bold mb-2 d-block border-bottom pb-1">Select Cities</label>
                    <div class="row g-2">
                        <?php foreach ($cities as $c): ?>
                            <div class="col-6">
                                <div class="form-check">
                                    <input class="form-check-input city-scope-checkbox" type="checkbox" name="selected_cities[]" value="<?= $c['id'] ?>" id="scope_city_<?= $c['id'] ?>" form="permissionsForm">
                                    <label class="form-check-label small" for="scope_city_<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div id="branchSelection" class="hidden border p-3 rounded bg-light" style="max-height: 250px; overflow-y: auto;">
                    <label class="fw-bold mb-2 d-block border-bottom pb-1">Select Branches</label>
                    <div class="row g-2">
                        <?php foreach ($branches as $b): ?>
                            <div class="col-6">
                                <div class="form-check">
                                    <input class="form-check-input branch-scope-checkbox" type="checkbox" name="selected_branches[]" value="<?= $b['id'] ?>" id="scope_branch_<?= $b['id'] ?>" form="permissionsForm">
                                    <label class="form-check-label small" for="scope_branch_<?= $b['id'] ?>"><?= htmlspecialchars($b['branch_name']) ?></label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-dark px-4" onclick="confirmLoadScope()">Apply</button>
            </div>
        </div>
    </div>
</div>