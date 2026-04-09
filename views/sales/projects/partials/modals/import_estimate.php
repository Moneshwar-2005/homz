<?php
$modalConfig = [
    'id'    => 'importEstimateModal',
    'title' => 'Import Estimate from Other Projects',
    'size'  => 'modal-lg'
];

ob_start(); ?>
<div class="p-2">
    <div id="import_step_1">
        <div class="mb-4">
            <label class="form-label fw-bold">1. Search Estimate</label>
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" id="import_search_query" class="form-control border-start-0 ps-0" placeholder="Search by Project Name, Client, or Estimate # (min 2 chars)..." autocomplete="off">
            </div>
            <div class="form-text small">Search for any estimate across all projects to use as a template.</div>
        </div>

        <div id="import_results_container" class="border rounded-3 overflow-hidden bg-light mb-3" style="display: none; max-height: 350px; overflow-y: auto;">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light sticky-top">
                    <tr>
                        <th class="ps-3 py-2 small text-uppercase text-muted">Project & Client</th>
                        <th class="py-2 small text-uppercase text-muted">Estimate Ref</th>
                        <th class="py-2 small text-uppercase text-muted text-end">Value</th>
                        <th class="py-2 text-center" style="width: 100px;">Action</th>
                    </tr>
                </thead>
                <tbody id="import_results_body">
                    <!-- Results populated via JS -->
                </tbody>
            </table>
        </div>
        
        <div id="import_empty_state" class="text-center py-5 border rounded-3 bg-light text-muted" style="display: block;">
            <i class="bi bi-search fs-1 opacity-25 d-block mb-3"></i>
            <p class="mb-0">Start typing to search across all estimates...</p>
        </div>
    </div>

    <!-- Step 2: Naming -->
    <div id="import_step_2" style="display: none;">
        <div class="text-center py-4">
            <div class="avatar-lg bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 60px; height: 60px;">
                <i class="bi bi-file-earmark-check fs-2"></i>
            </div>
            <h5 class="fw-bold">Confirm Import</h5>
            <p class="text-muted">You are importing items from <span id="selected_est_ref" class="fw-bold text-dark"></span></p>
        </div>

        <div class="mb-4">
            <label class="form-label fw-bold">New Estimate Name</label>
            <input type="text" id="import_target_label" class="form-control form-control-lg" placeholder="e.g., Imported from #EST-1234">
            <div class="form-text mt-2">All items, quantities, and rates from the source will be copied to your new estimate.</div>
        </div>

        <div class="d-grid gap-2">
            <button type="button" class="btn btn-primary btn-lg py-3 rounded-3 fw-bold" id="btnFinalizeImport">
                Finalize Import & Start Editing
            </button>
            <button type="button" class="btn btn-link text-muted" onclick="backToStep1()">
                <i class="bi bi-arrow-left me-1"></i> Back to Search
            </button>
        </div>
    </div>

    <!-- Hidden form for submission -->
    <form id="import_submit_form" style="display: none;">
        <input type="hidden" name="source_id" id="import_source_id">
        <input type="hidden" name="project_id" value="<?= $project['id'] ?>">
    </form>
</div>
<?php $modalBody = ob_get_clean(); ?>

<?php ob_start(); ?>
<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
<?php $modalFooter = ob_get_clean(); ?>

<?php include __DIR__ . '/../../../../components/modal.php'; ?>

<script>
(function() {
    const searchQuery = document.getElementById('import_search_query');
    const resultsContainer = document.getElementById('import_results_container');
    const resultsBody = document.getElementById('import_results_body');
    const emptyState = document.getElementById('import_empty_state');
    
    const step1 = document.getElementById('import_step_1');
    const step2 = document.getElementById('import_step_2');
    const selectedRefSpan = document.getElementById('selected_est_ref');
    const targetLabelInput = document.getElementById('import_target_label');
    const sourceIdInput = document.getElementById('import_source_id');
    const finalizeBtn = document.getElementById('btnFinalizeImport');

    let searchTimeout = null;

    searchQuery.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const q = this.value.trim();
        
        if (q.length < 2) {
            resultsContainer.style.display = 'none';
            emptyState.style.display = 'block';
            emptyState.innerHTML = '<i class="bi bi-search fs-1 opacity-25 d-block mb-3"></i><p class="mb-0">Start typing to search...</p>';
            return;
        }

        searchTimeout = setTimeout(() => {
            fetch('<?= BASE_PATH ?>/api/estimates/search?q=' + encodeURIComponent(q))
                .then(r => r.json())
                .then(data => {
                    resultsBody.innerHTML = '';
                    if (!data || data.length === 0) {
                        resultsContainer.style.display = 'none';
                        emptyState.style.display = 'block';
                        emptyState.innerHTML = '<i class="bi bi-info-circle fs-1 opacity-25 d-block mb-3"></i><p class="mb-0">No estimates found matching "' + q + '"</p>';
                        return;
                    }

                    data.forEach(est => {
                        const tr = document.createElement('tr');
                        const total = (parseFloat(est.project_cost || 0) * (1 + (parseInt(est.gst_percentage || 18)/100))).toLocaleString('en-IN', {
                            maximumFractionDigits: 0,
                            style: 'currency',
                            currency: 'INR'
                        });

                        tr.innerHTML = `
                            <td class="ps-3 py-3">
                                <div class="fw-bold text-dark">${est.project_name}</div>
                                <div class="small text-muted">${est.client_name}</div>
                            </td>
                            <td class="py-3">
                                <div class="text-primary fw-medium">${est.quote_reference}</div>
                                <div class="x-small text-muted">${new Date(est.created_at).toLocaleDateString()}</div>
                            </td>
                            <td class="py-3 text-end fw-bold text-dark">${total}</td>
                            <td class="text-center py-3 pe-3">
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="selectForImport('${est.id}', '${est.quote_reference}')">
                                    Select
                                </button>
                            </td>
                        `;
                        resultsBody.appendChild(tr);
                    });
                    resultsContainer.style.display = 'block';
                    emptyState.style.display = 'none';
                });
        }, 300);
    });

    window.selectForImport = function(sourceId, ref) {
        sourceIdInput.value = sourceId;
        selectedRefSpan.textContent = ref;
        targetLabelInput.value = 'Imported from ' + ref;
        
        step1.style.display = 'none';
        step2.style.display = 'block';
        setTimeout(() => targetLabelInput.focus(), 100);
    };

    window.backToStep1 = function() {
        step2.style.display = 'none';
        step1.style.display = 'block';
    };

    finalizeBtn.addEventListener('click', function() {
        const label = targetLabelInput.value.trim();
        if (!label) {
            alert('Please provide a name for the estimate');
            return;
        }

        const formData = new FormData();
        formData.append('source_id', sourceIdInput.value);
        formData.append('project_id', '<?= $project['id'] ?>');
        formData.append('label', label);

        const originalHtml = this.innerHTML;
        this.disabled = true;
        this.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Importing...';

        fetch('<?= BASE_PATH ?>/api/estimates/import', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                window.location.href = '<?= BASE_PATH ?>/estimates/edit/' + res.token;
            } else {
                alert(res.error || 'Import failed');
                this.disabled = false;
                this.innerHTML = originalHtml;
            }
        })
        .catch(err => {
            console.error(err);
            alert('An unexpected error occurred');
            this.disabled = false;
            this.innerHTML = originalHtml;
        });
    });
})();
</script>
</script>
