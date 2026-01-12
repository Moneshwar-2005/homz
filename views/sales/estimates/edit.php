<div class="row justify-content-center">
    <div class="col-lg-10">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= BASE_PATH ?>/projects" class="text-dark">Projects</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_PATH ?>/projects/view/<?= $project['token'] ?>" class="text-dark"><?= htmlspecialchars($project['name']) ?></a></li>
                <li class="breadcrumb-item active"><?= htmlspecialchars($estimate['quote_reference']) ?></li>
            </ol>
        </nav>

        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="card-header bg-primary text-white p-4">
                <h4 class="mb-0"><i class="bi bi-pencil-square me-2"></i> Edit Estimate</h4>
                <p class="text-white-50 mb-0 small mt-1">Updating reference: <strong><?= htmlspecialchars($estimate['quote_reference']) ?></strong></p>
            </div>
            <div class="card-body p-4 p-lg-5">
                <?php include __DIR__ . '/partials/form.php'; ?>
            </div>
        </div>
    </div>
</div>