<div class="pagetitle">
    <h1>Edit Complimentary</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= BASE_PATH ?>/dashboard">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?= BASE_PATH ?>/complimentaries">Complimentaries</a></li>
            <li class="breadcrumb-item active">Edit</li>
        </ol>
    </nav>
</div>

<section class="section">
    <div class="row">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Edit Details</h5>

                    <form action="<?= BASE_PATH ?>/complimentaries/update" method="POST">
                        <input type="hidden" name="id" value="<?= $complimentary['id'] ?>">

                        <div class="mb-3">
                            <label for="name" class="form-label">Name</label>
                            <input type="text" class="form-control" id="name" name="name"
                                value="<?= htmlspecialchars($complimentary['name'] ?? $complimentary['type'] ?? '') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="cash_discount" class="form-label">Cash Discount</label>
                            <input type="number" step="0.01" class="form-control" id="cash_discount" name="cash_discount"
                                value="<?= htmlspecialchars($complimentary['cash_discount'] ?? 0) ?>">
                            <div class="form-text">Amount to be deducted (if applicable).</div>
                        </div>

                        <div class="text-end">
                            <a href="<?= BASE_PATH ?>/complimentaries" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">Update</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</section>