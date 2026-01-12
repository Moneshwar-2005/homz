<div class="pagetitle">
    <h1>Product Management</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/dashboard">Dashboard</a></li>
            <li class="breadcrumb-item active">Products</li>
        </ol>
    </nav>
</div>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="card-title">All Products</h5>
                        <a href="/sales/products/create" class="btn btn-primary"><i class="bi bi-plus"></i> Add Product</a>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-striped datatable">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Category</th>
                                    <th>Description</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($products)): ?>
                                    <?php foreach ($products as $product): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($product['name'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($product['category'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($product['description'] ?? '') ?></td>
                                            <td>
                                                <a href="/sales/products/edit?id=<?= $product['id'] ?>" class="btn btn-sm btn-info"><i class="bi bi-pencil"></i></a>
                                                <button class="btn btn-sm btn-danger delete-product" data-id="<?= $product['id'] ?>"><i class="bi bi-trash"></i></button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center">No products found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
</section>

<script>
    document.querySelectorAll('.delete-product').forEach(btn => {
        btn.addEventListener('click', function() {
            if (confirm('Are you sure you want to delete this product?')) {
                const id = this.getAttribute('data-id');
                fetch('/sales/products/delete', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: 'id=' + id
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Failed to delete product');
                        }
                    });
            }
        });
    });
</script>