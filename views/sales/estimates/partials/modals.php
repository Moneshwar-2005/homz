<!-- Complimentary Selection Modal -->
<div class="modal fade" id="complimentaryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold"><i class="bi bi-gift-fill me-2"></i> Select Complimentary</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-4">Select an authorized project complimentary to add to this room. These
                    items
                    are grounded in the project value thresholds.</p>
                <div id="complimentaryList" class="list-group">
                    <!-- Dynamic List -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Discounts Modal -->
<div class="modal fade" id="multiDiscountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-percent me-2 text-info"></i> Manage Discounts</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 bg-light">
                <p class="text-muted small mb-4">
                    Adjust the additional discounts for this estimate. Note that the total combined discount (Additional + Branch + RM) cannot exceed <span class="fw-bold text-dark">10%</span>.
                </p>
                <div id="discountAlerts" class="alert alert-danger d-none py-2 small fw-bold"></div>
                <form id="multiDiscountForm">
                    <div class="bg-white p-3 rounded-3 shadow-sm border border-light">
                        <!-- Additional Discount -->
                        <div class="mb-3 d-flex justify-content-between align-items-center border-bottom pb-2">
                            <div>
                                <label class="fw-bold text-dark mb-0">Additional</label>
                                <div class="x-small text-muted">Base discount (Max 10%)</div>
                            </div>
                            <div style="width: 100px;">
                                <div class="input-group input-group-sm">
                                    <input type="number" class="form-control text-center fw-bold multi-disc-input" id="md_additional" max="10" min="0" step="1">
                                    <span class="input-group-text bg-light">%</span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Special Discount -->
                        <div class="mb-3 d-flex justify-content-between align-items-center border-bottom pb-2">
                            <div>
                                <label class="fw-bold text-dark mb-0">Special</label>
                                <div class="x-small text-muted">Special offer (Max 5%)</div>
                            </div>
                            <div style="width: 100px;">
                                <div class="input-group input-group-sm">
                                    <input type="number" class="form-control text-center fw-bold multi-disc-input" id="md_special" max="5" min="0" step="1">
                                    <span class="input-group-text bg-light">%</span>
                                </div>
                            </div>
                        </div>

                        <!-- Branch Head Discount -->
                        <div class="mb-3 d-flex justify-content-between align-items-center border-bottom pb-2">
                            <div>
                                <label class="fw-bold text-dark mb-0">Branch Head</label>
                                <div class="x-small text-muted">BH specific (Max 2%)</div>
                            </div>
                            <div style="width: 100px;">
                                <div class="input-group input-group-sm">
                                    <input type="number" class="form-control text-center fw-bold multi-disc-input" id="md_branch" max="2" min="0" step="1">
                                    <span class="input-group-text bg-light">%</span>
                                </div>
                            </div>
                        </div>

                        <!-- Relationship Manager Discount -->
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <label class="fw-bold text-dark mb-0">Relationship Manager</label>
                                <div class="x-small text-muted">RM specific (Max 3%)</div>
                            </div>
                            <div style="width: 100px;">
                                <div class="input-group input-group-sm">
                                    <input type="number" class="form-control text-center fw-bold multi-disc-input" id="md_rm" max="3" min="0" step="1">
                                    <span class="input-group-text bg-light">%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-0 bg-white">
                <button type="button" class="btn btn-outline-secondary px-4 fw-bold" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-dark px-4 fw-bold" onclick="saveMultiDiscounts()">Update Discounts</button>
            </div>
        </div>
    </div>
</div>

<!-- Admin Project Complimentary Override Modal -->
<div class="modal fade" id="adminComplimentaryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header shadow-sm" style="background: linear-gradient(135deg, #1a1c1e 0%, #2d3436 100%);">
                <h5 class="modal-title fw-bold text-white"><i class="bi bi-gift-fill me-2 text-warning"></i> Modify Complimentaries (Admin)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 bg-light">
                <p class="text-muted small mb-4">
                    As an admin, you can manually override the complimentary items offered on this estimate, or convert an item into a cash discount.
                </p>
                <form id="adminComplimentaryForm">
                    <div id="adminComplimentaryList" class="row g-3">
                        <!-- Populated by JS -->
                    </div>
                </form>
            </div>
            <div class="modal-footer border-0 bg-white">
                <button type="button" class="btn btn-outline-secondary px-4 fw-bold" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-dark px-4 fw-bold" onclick="saveAdminComplimentaries()">Save Changes</button>
            </div>
        </div>
    </div>
</div>

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title">Add Product</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4">
                    <input type="hidden" id="productId">
                    <input type="hidden" id="group_id" name="group_id">

                    <div class="col-md-6">
                        <div class="mb-3 position-relative">
                            <label class="form-label fw-bold">Search Product</label>
                            <input type="text" id="productSearch" class="form-control border-dark"
                                placeholder="Type to search product" autocomplete="off">
                            <div id="productSearchList" class="list-group position-absolute w-100 shadow"
                                style="z-index: 1000;"></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Name</label>
                            <input type="text" id="productName" class="form-control border-dark">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Dimensions (Formula)</label>
                            <input type="text" id="productFormula" class="form-control border-dark"
                                placeholder="Ex: (1.5*8)*(1.5+2.3)">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Notes</label>
                            <textarea id="productNotes" class="form-control border-dark" rows="4"></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card p-3 bg-light border-0">
                            <h6 class="mb-3 fw-bold text-secondary">Product Information</h6>
                            <div class="row">
                                <div class="col-12 mb-2">
                                    <label class="small text-muted mb-1">Description</label>
                                    <textarea id="productDescription" class="form-control bg-white" rows="3"
                                        readonly></textarea>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="small text-muted mb-1">Finish</label>
                                    <input type="text" id="productFinish" class="form-control bg-white" readonly>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="small text-muted mb-1">Rate</label>
                                    <input type="number" id="productRate" class="form-control bg-white" readonly>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="small text-muted mb-1">Discount %</label>
                                    <input type="number" id="productDiscount" class="form-control bg-white" value="0"
                                        readonly>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="small text-muted mb-1">Discounted Rate</label>
                                    <input type="number" id="productDiscountedRate" class="form-control bg-white"
                                        readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="small text-muted mb-1">Area / Quantity</label>
                                    <input type="number" id="productArea" class="form-control bg-white" readonly>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-dark px-4" id="saveProduct">Add Product</button>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

<!-- Activity Log Offcanvas -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="activityLogOffcanvas" aria-labelledby="activityLogOffcanvasLabel"
    style="width: 400px;">
    <div class="offcanvas-header border-bottom bg-white justify-content-between align-items-center">
        <h5 class="offcanvas-title fw-bold text-dark m-0" id="activityLogOffcanvasLabel">
            <i class="bi bi-clock-history me-2 text-dark"></i> Activity Log
        </h5>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body bg-light p-0">
        <div id="activityLogContent" class="p-3">
            <div class="text-center py-5 text-muted">
                <div class="spinner-border text-dark" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2 small">Loading activities...</p>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../projects/partials/modals/raise_request.php'; ?>