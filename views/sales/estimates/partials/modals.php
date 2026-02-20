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

<script>
    function openActivityLog() {
        const offcanvas = new bootstrap.Offcanvas(document.getElementById('activityLogOffcanvas'));
        offcanvas.show();
        loadActivityLog();
    }

    async function loadActivityLog() {
        const content = document.getElementById('activityLogContent');
        const estimateId = document.getElementById('estimateIdInput')?.value;

        if (!estimateId || estimateId === '0') {
            content.innerHTML = `
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-info-circle display-4 opacity-25"></i>
                    <p class="mt-3">Save the estimate or refresh the page to view the activity log history.</p>
                </div>
            `;
            return;
        }

        content.innerHTML = `
        <div class="text-center py-5 text-muted">
            <div class="spinner-border text-dark" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2 small">Fetching history...</p>
        </div>
    `;

        try {
            const baseUrl = window.BASE_URL || '';
            const response = await fetch(`${baseUrl}/api/estimates/activity-log?estimate_id=${estimateId}`);
            const data = await response.json();

            if (data.success && data.logs.length > 0) {
                let html = '<div class="timeline position-relative ps-4 border-start border-2 border-secondary border-opacity-10 ms-2 my-2">';

                data.logs.forEach(log => {
                    const date = new Date(log.timestamp).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
                    const time = new Date(log.timestamp).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });

                    html += `
                    <div class="timeline-item position-relative mb-4">
                        <div class="position-absolute top-0 start-0 translate-middle bg-white border border-${log.color} text-${log.color} rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 32px; height: 32px; left: -2px !important;">
                            <i class="bi ${log.icon} small"></i>
                        </div>
                        <div class="ps-4">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="badge bg-${log.color} bg-opacity-10 text-${log.color} border border-${log.color} border-opacity-25 rounded-pill px-2 py-1" style="font-size: 0.7rem;">${log.action}</span>
                                        <small class="text-muted" style="font-size: 0.7rem;">${date} ${time}</small>
                                    </div>
                                    <p class="mb-1 fw-medium text-dark small">${log.description}</p>
                                    <div class="d-flex align-items-center justify-content-between">
                                        <small class="text-muted fst-italic" style="font-size: 0.7rem;">by ${log.user}</small>
                                    </div>
                                    ${renderLogDetails(log)}
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                });

                html += '</div>';
                content.innerHTML = html;
            } else {
                content.innerHTML = `
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-clock-history display-4 opacity-25"></i>
                    <p class="mt-3">No activity recorded yet.</p>
                </div>
            `;
            }
        } catch (error) {
            console.error('Error loading logs:', error);
            content.innerHTML = '<div class="alert alert-danger m-3">Failed to load activity log.</div>';
        }
    }

    function renderLogDetails(log) {
        if (!log.details) return '';
        let detailsHtml = '';
        let diffHtml = '';

        if (log.details.old_value || log.details.new_value) {
            // Handle cases where one or both values exist
            const oldVal = log.details.old_value || {};
            const newVal = log.details.new_value || {};
            const isDeletion = log.details.old_value && !log.details.new_value;
            const isAddition = log.details.new_value && !log.details.old_value;

            if (typeof (newVal || oldVal) === 'object' && !Array.isArray(newVal || oldVal)) {
                const keys = new Set([...Object.keys(oldVal), ...Object.keys(newVal)]);
                keys.forEach(key => {
                    if (key === 'id' || key === 'estimate_id') return;
                    let ov = oldVal[key];
                    let nv = newVal[key];

                    if (ov != nv) {
                        let dO = (ov === null || ov === undefined) ? '-' : (typeof ov === 'object' ? JSON.stringify(ov) : ov);
                        let dN = (nv === null || nv === undefined) ? '-' : (typeof nv === 'object' ? JSON.stringify(nv) : nv);

                        const isListKey = key.includes('products') || key.includes('room');

                        diffHtml += `<div class="d-flex text-muted small mb-1">
                            <span class="me-2 fw-medium text-capitalize text-dark opacity-75" style="min-width: 100px;">${key.replace(/_/g, ' ')}:</span>
                            ${!isAddition ? `<span class="${isListKey ? '' : 'text-decoration-line-through'} me-2 opacity-50">${dO}</span>` : ''}
                            ${!isDeletion ? `<span class="text-success fw-medium">${isAddition ? '' : '→ '}${dN}</span>` : ''}
                        </div>`;
                    }
                });
            }

            if (diffHtml) {
                detailsHtml += `
                    <div class="mt-2">
                        <button class="btn btn-xs btn-link text-decoration-none p-0 small text-primary fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#logDetails-${log.id}">
                            <i class="bi bi-eye-fill me-1"></i> View details
                        </button>
                        <div class="collapse mt-2 border-top pt-2" id="logDetails-${log.id}">
                            ${diffHtml}
                        </div>
                    </div>
                `;
            }
        } else if (log.details.comments) {
            detailsHtml += `<div class="mt-2 p-2 bg-info bg-opacity-10 text-dark rounded small fst-italic border-start border-3 border-info">"${log.details.comments}"</div>`;
        } else if (log.details.reason) {
            detailsHtml += `<div class="mt-2 p-2 bg-danger bg-opacity-10 text-danger rounded small fst-italic border-start border-3 border-danger">Reason: "${log.details.reason}"</div>`;
        }

        return detailsHtml;
    }
</script>