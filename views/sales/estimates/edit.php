<link href="<?= BASE_PATH ?>/public/assets/css/modules/estimate-sortable.css" rel="stylesheet">

<div class="row justify-content-center">
    <div class="col-lg-12">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= BASE_PATH ?>/projects" class="text-dark">Projects</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_PATH ?>/projects/view/<?= $project['token'] ?>"
                        class="text-dark"><?= htmlspecialchars($project['name']) ?></a></li>
                <li class="breadcrumb-item active"><?= htmlspecialchars($estimate['quote_reference']) ?></li>
            </ol>
        </nav>
        <?php include __DIR__ . '/partials/form.php'; ?>
    </div>
</div>