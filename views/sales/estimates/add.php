<div class="row justify-content-center">
    <div class="col-lg-10">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= BASE_PATH ?>/projects" class="text-dark">Projects</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_PATH ?>/projects/view/<?= $project['token'] ?>" class="text-dark"><?= htmlspecialchars($project['name']) ?></a></li>
                <li class="breadcrumb-item active">New Estimate</li>
            </ol>
        </nav>

        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="card-header bg-dark text-white p-4">
                <h4 class="mb-0"><i class="bi bi-file-earmark-plus me-2"></i> Create New Estimate</h4>
                <p class="text-white-50 mb-0 small mt-1">Fill in the details below to generate a new project estimate.</p>
            </div>
            <div class="card-body p-4 p-lg-5">
                <?php include __DIR__ . '/partials/form.php'; ?>
            </div>
        </div>
    </div>
</div>