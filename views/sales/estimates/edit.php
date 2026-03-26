<link href="<?= BASE_PATH ?>/public/assets/css/modules/estimate-sortable.css" rel="stylesheet">
<link href="<?= BASE_PATH ?>/public/css/qc-workflow.css" rel="stylesheet">

<?php
$breadcrumb = [
    'title' => 'Edit Estimate: ' . ($estimate['quote_reference'] ?? 'Estimate'),
    'items' => [
        ['label' => 'Projects', 'link' => BASE_PATH . '/projects'],
        ['label' => 'Project View', 'link' => BASE_PATH . '/projects/view/' . $project['token']],
        ['label' => 'Estimate']
    ],
    'buttons' => [
        [
            'label' => 'Raise Request',
            'icon' => 'bi bi-megaphone-fill',
            'onclick' => 'openRaiseRequestModal()',
            'class' => 'btn-action btn-warning-action'
        ]
    ]
];
include __DIR__ . '/../../components/breadcrumb.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-12">

        <?php include __DIR__ . '/partials/form.php'; ?>
    </div>
</div>