<div class="pagetitle">
    <h1><?= isset($product) ? 'Edit Product' : 'Add Product' ?></h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/dashboard">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="/sales/products">Products</a></li>
            <li class="breadcrumb-item active"><?= isset($product) ? 'Edit' : 'Add' ?></li>
        </ol>
    </nav>
</div>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Product Details</h5>

                    <form action="<?= isset($product) ? '/sales/products/update' : '/sales/products/store' ?>" method="POST">
                        <?php if (isset($product)): ?>
                            <input type="hidden" name="id" value="<?= $product['id'] ?>">
                        <?php endif; ?>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">Product Name</label>
                                <input type="text" class="form-control" id="name" name="name"
                                    value="<?= htmlspecialchars($product['name'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="category" class="form-label">Category</label>
                                <select class="form-select" id="category" name="category">
                                    <option value="room" <?= (isset($product['category']) && $product['category'] == 'room') ? 'selected' : '' ?>>Room</option>
                                    <option value="service" <?= (isset($product['category']) && $product['category'] == 'service') ? 'selected' : '' ?>>Service</option>
                                    <option value="hardware" <?= (isset($product['category']) && $product['category'] == 'hardware') ? 'selected' : '' ?>>Hardware</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                        </div>

                        <h5 class="card-title mt-4">Pricing & Variants (Default)</h5>
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <label for="finish" class="form-label">Finish</label>
                                <input type="text" class="form-control" id="finish" name="finish"
                                    value="<?= htmlspecialchars($product['variants'][0]['finish'] ?? '') ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="rate" class="form-label">Rate</label>
                                <input type="number" step="0.01" class="form-control" id="rate" name="rate"
                                    value="<?= htmlspecialchars($product['variants'][0]['rate'] ?? 0) ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label for="discount" class="form-label">Discount %</label>
                                <input type="number" step="0.01" class="form-control" id="discount" name="discount"
                                    value="<?= htmlspecialchars($product['variants'][0]['discount'] ?? 0) ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="discounted_rate" class="form-label">Discounted Rate</label>
                                <input type="number" step="0.01" class="form-control" id="discounted_rate" name="discounted_rate"
                                    value="<?= htmlspecialchars($product['variants'][0]['discounted_rate'] ?? 0) ?>" readonly>
                            </div>
                        </div>

                        <h5 class="card-title mt-4">Room Availability</h5>
                        <div class="row mb-3">
                            <div class="col-12">
                                <?php
                                $selectedRooms = [];
                                if (isset($product['rooms'])) {
                                    $selectedRooms = array_column($product['rooms'], 'id');
                                }
                                ?>
                                <div class="d-flex flex-wrap gap-3">
                                    <?php foreach ($roomTypes as $room): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="rooms[]"
                                                value="<?= $room['id'] ?>" id="room_<?= $room['id'] ?>"
                                                <?= in_array($room['id'], $selectedRooms) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="room_<?= $room['id'] ?>">
                                                <?= htmlspecialchars($room['name']) ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="text-end">
                            <a href="/sales/products" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">Save Product</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</section>

<script>
    const rateInput = document.getElementById('rate');
    const discountInput = document.getElementById('discount');
    const discountedRateInput = document.getElementById('discounted_rate');

    function calculateDiscount() {
        const rate = parseFloat(rateInput.value) || 0;
        const discount = parseFloat(discountInput.value) || 0;
        const discounted = rate - (rate * (discount / 100));
        discountedRateInput.value = discounted.toFixed(2);
    }

    rateInput.addEventListener('input', calculateDiscount);
    discountInput.addEventListener('input', calculateDiscount);
</script>