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
                            <input type="text" id="productFormula" class="form-control border-dark" placeholder="Ex: (1.5*8)*(1.5+2.3)">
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
                                    <textarea id="productDescription" class="form-control bg-white" rows="3" readonly></textarea>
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
                                    <input type="number" id="productDiscount" class="form-control bg-white" value="0" readonly>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="small text-muted mb-1">Discounted Rate</label>
                                    <input type="number" id="productDiscountedRate" class="form-control bg-white" readonly>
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