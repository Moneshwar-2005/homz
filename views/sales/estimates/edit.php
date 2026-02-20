<link href="<?= BASE_PATH ?>/public/assets/css/modules/estimate-sortable.css" rel="stylesheet">
<link href="<?= BASE_PATH ?>/public/css/qc-workflow.css" rel="stylesheet">

<?php
$breadcrumb = [
    'title' => 'Edit Estimate: ' . ($estimate['quote_reference'] ?? 'Estimate'),
    'items' => [
        ['label' => 'Projects', 'link' => BASE_PATH . '/projects'],
        ['label' => $project['name'], 'link' => BASE_PATH . '/projects/view/' . $project['token']],
        ['label' => 'Edit Estimate']
    ]
];
include __DIR__ . '/../../components/breadcrumb.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-12">

        <!-- QC Workflow Initialization -->
        <script>
            window.qcConfig = {
                canEdit: <?= json_encode($can_edit ?? true) ?>,
                editReason: <?= json_encode($edit_reason ?? '') ?>,
                editWarning: <?= json_encode($edit_warning ?? '') ?>,
                canDownload: <?= json_encode($can_download ?? true) ?>,
                downloadReason: <?= json_encode($download_reason ?? '') ?>,
                qcStatus: <?= json_encode($qc_status ?? 'pending') ?>,
                isQCHead: <?= json_encode($is_qc_head ?? false) ?>,
                requiresQC: <?= json_encode($requires_qc ?? false) ?>
            };
        </script>
        <script src="<?= BASE_PATH ?>/public/js/modules/qc-workflow.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (window.QCWorkflow) {
                    QCWorkflow.init(window.qcConfig);
                }
            });
        </script>

        <?php include __DIR__ . '/partials/form.php'; ?>
    </div>
</div>