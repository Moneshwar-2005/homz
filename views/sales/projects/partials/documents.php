<div class="d-flex justify-content-end mb-3">
    <button class="btn btn-sm btn-primary" onclick="openUploadModal()"> <i class="bi bi-upload"></i> Upload</button>
</div>

<div class="row">
    <?php
    $hasSystemDocs = !empty($project['payment_proof_path']) || !empty($project['plan_pdf_path']) || !empty($project['client_signature_path']) || ($project['status'] === 'booked');
    if (empty($documents) && !$hasSystemDocs):
    ?>
        <div class="col-12 text-center text-muted py-4">No documents uploaded.</div>
    <?php else: ?>
        <!-- System Generated / Booking Documents -->

        <?php if ($project['status'] === 'booked'): ?>
            <div class="col-md-4 mb-3">
                <div class="card h-100 border shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center mb-2">
                            <i class="bi bi-file-earmark-check h1 text-primary mb-0 me-3"></i>
                            <div class="overflow-hidden">
                                <h6 class="mb-1 text-truncate">Booking Form</h6>
                                <small class="text-muted">Generated from booking data</small>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2 mt-2">
                            <a href="<?= BASE_PATH ?>/projects/booking-form/<?= $project['token'] ?>" target="_blank" class="btn btn-xs btn-outline-primary" title="View/Download"><i class="bi bi-download"></i> Download</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($project['payment_proof_path'])): ?>
            <div class="col-md-4 mb-3">
                <div class="card h-100 border shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center mb-2">
                            <i class="bi bi-cash-stack h1 text-success mb-0 me-3"></i>
                            <div class="overflow-hidden">
                                <h6 class="mb-1 text-truncate">Payment Proof</h6>
                                <small class="text-muted">Uploaded during booking</small>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2 mt-2">
                            <a href="<?= BASE_PATH ?>/<?= $project['payment_proof_path'] ?>" target="_blank" class="btn btn-xs btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                            <a href="<?= BASE_PATH ?>/<?= $project['payment_proof_path'] ?>" download class="btn btn-xs btn-outline-secondary" title="Download"><i class="bi bi-download"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($project['plan_pdf_path'])): ?>
            <div class="col-md-4 mb-3">
                <div class="card h-100 border shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center mb-2">
                            <i class="bi bi-map h1 text-danger mb-0 me-3"></i>
                            <div class="overflow-hidden">
                                <h6 class="mb-1 text-truncate">Project Plan</h6>
                                <small class="text-muted">Uploaded during booking</small>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2 mt-2">
                            <a href="<?= BASE_PATH ?>/<?= $project['plan_pdf_path'] ?>" target="_blank" class="btn btn-xs btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                            <a href="<?= BASE_PATH ?>/<?= $project['plan_pdf_path'] ?>" download class="btn btn-xs btn-outline-secondary" title="Download"><i class="bi bi-download"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($project['client_signature_path'])): ?>
            <div class="col-md-4 mb-3">
                <div class="card h-100 border shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center mb-2">
                            <i class="bi bi-pen h1 text-dark mb-0 me-3"></i>
                            <div class="overflow-hidden">
                                <h6 class="mb-1 text-truncate">Client Signature</h6>
                                <small class="text-muted">Confirmed on <?= ($project['signoff_date'] && $project['signoff_date'] !== '0000-00-00') ? date('d M Y', strtotime($project['signoff_date'])) : '-' ?></small>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2 mt-2">
                            <a href="<?= BASE_PATH ?>/<?= $project['client_signature_path'] ?>" target="_blank" class="btn btn-xs btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                            <a href="<?= BASE_PATH ?>/<?= $project['client_signature_path'] ?>" download class="btn btn-xs btn-outline-secondary" title="Download"><i class="bi bi-download"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php foreach ($documents as $d): ?>
            <div class="col-md-4 mb-3">
                <div class="card h-100 border shadow-sm">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center mb-2">
                            <i class="bi bi-file-earmark-text h1 text-primary mb-0 me-3"></i>
                            <div class="overflow-hidden">
                                <h6 class="mb-1 text-truncate" title="<?= $d['title'] ?>"><?= $d['title'] ?></h6>
                                <small class="text-muted"><?= date('d M Y', strtotime($d['created_at'])) ?></small>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2 mt-2">
                            <a href="<?= BASE_PATH ?>/<?= $d['file_path'] ?>" target="_blank" class="btn btn-xs btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                            <a href="<?= BASE_PATH ?>/<?= $d['file_path'] ?>" download class="btn btn-xs btn-outline-secondary" title="Download"><i class="bi bi-download"></i></a>
                            <button class="btn btn-xs btn-outline-danger" onclick="deleteDocument(<?= $d['id'] ?>)" title="Delete"><i class="bi bi-trash"></i></button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Upload Modal -->
<?php
ob_start();
?>
<input type="hidden" name="customer_id" value="<?= $project['id'] ?>">
<div class="mb-3">
    <label class="form-label small">Title</label>
    <input type="text" class="form-control" name="title" required>
</div>
<div class="mb-3">
    <label class="form-label small">File</label>
    <input type="file" class="form-control" name="file" required>
</div>
<?php
$modalBody = ob_get_clean();

ob_start();
?>
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
<button type="submit" class="btn btn-primary">Upload</button>
<?php
$modalFooter = ob_get_clean();

$modalConfig = [
    'id' => 'uploadModal',
    'title' => 'Upload Document',
    'form' => [
        'action' => '',
        'method' => 'POST'
    ]
];
include __DIR__ . '/../../../components/modal.php';
?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof bootstrap !== 'undefined') {
            const uploadModal = new bootstrap.Modal(document.getElementById('uploadModal'));

            window.openUploadModal = function() {
                uploadModal.show();
            }

            const uploadForm = document.querySelector('#uploadModal form');
            if (uploadForm) {
                uploadForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const formData = new FormData(this);

                    fetch('<?= BASE_PATH ?>/projects/documents/upload', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                location.reload();
                            } else {
                                alert('Upload failed');
                            }
                        });
                });
            }

            window.deleteDocument = function(id) {
                if (!confirm('Are you sure?')) return;

                const formData = new FormData();
                formData.append('id', id);

                fetch('<?= BASE_PATH ?>/projects/documents/delete', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Delete failed');
                        }
                    });
            }
        }
    });
</script>