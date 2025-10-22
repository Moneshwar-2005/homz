<?php
include 'db.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

  <style>
    body {
      background: linear-gradient(white, #ecececff);
      min-height: 100vh;
      overflow-x: hidden;
    }

    .sidebar {
      width: 70px;
      background-color: #0e0f0f;
      position: fixed;
      top: 0;
      bottom: 0;
      left: 0;
      display: flex;
      flex-direction: column;
      align-items: center;
      padding-top: 20px;
    }

    .sidebar i,a {
      font-size: 1.5rem;
      color: white;
      margin: 25px 0;
      cursor: pointer;
      transition: 0.3s;
    }

    .sidebar i:hover {
      color: #ffcf3f;
    }

    .main-content {
      margin-left: 100px;
      padding: 20px 40px;
    }

    .header-logo {
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .header-logo img {
      height: 70px;
    }

    .header-right i {
      font-size: 1.7rem;
      margin-left: 20px;
      cursor: pointer;
      color: rgb(0, 0, 0);
      transition: 0.3s;
    }

    .header-right i:hover {
      color: #ffcf3f;
    }
    li{
      font-size: 1.3rem;
    }
   
  </style>
</head>

<body>

  <div class="sidebar">
    <a href="index.php"><i class="bi bi-house-door"></i></a>
   <a href="estimate.php"> <i class="bi bi-menu-button-wide"></i></a>
    <i class="bi bi-journal"></i>
    <i class="bi bi-gear"></i>
  </div>

  <div class="main-content">
    <div class="header-logo mb-5">
      <a href="#"><img src="hzi.png" alt="Homzinterio-Logo"></a>
      <div class="header-right">
        <i class="bi bi-bell"></i>
        <i class="bi bi-box-arrow-right"></i>
      </div>
    </div>

    <div class="text-muted">
      <h5>Dashboard / <strong>Product Catalog</strong></h5>
      <h5 class="mt-2">Product Catalog</h5>
    </div>

    <?php
    $city_id = 1;
    $res = mysqli_query($conn, "SELECT * FROM group_types");
    ?>

    <ul class="nav nav-tabs mt-4" id="monthTabs" role="tablist">
      <?php
      $first = true;
      while ($row = mysqli_fetch_assoc($res)) {
        $group_name = $row['group_name'];
        $group_no = $row['group_no'];
        $active = $first ? 'active' : '';
        $first = false;
      ?>
        <li class="nav-item" role="presentation">
          <button class="nav-link <?= $active ?>" id="tab-<?= $group_no ?>"
            data-bs-toggle="tab" data-bs-target="#group-<?= $group_no ?>"
            type="button" role="tab">
            <?= htmlspecialchars($group_name) ?>
          </button>
        </li>
      <?php } ?>
    </ul>

    <?php
    // Fetch all group data again for rendering
    $groups = mysqli_query($conn, "SELECT * FROM group_types");
    $categories = ['hardware', 'room', 'service'];
    ?>

    <div class="tab-content mt-3">
      <?php
      $first_tab = true;
      while ($group = mysqli_fetch_assoc($groups)):
        $group_no = $group['group_no'];
        $group_name = $group['group_name'];
        $isActive = $first_tab ? 'show active' : '';
        $first_tab = false;
      ?>
        <!-- <?= htmlspecialchars($group_name) ?> Tab -->
        <div class="tab-pane fade <?= $isActive ?>" id="group-<?= htmlspecialchars($group_no) ?>" role="tabpanel">
          <div class="accordion" id="accordion<?= htmlspecialchars($group_no) ?>">
            <?php foreach ($categories as $cat):
              $catTitle = ucfirst($cat);
              $result = mysqli_query($conn, "
                SELECT * FROM product_catalog 
                WHERE category='$cat' AND group_no=$group_no AND city_id=$city_id
              ");
            ?>
              <div class="accordion-item mt-2">
                <h2 class="accordion-header">
                  <button class="accordion-button collapsed" type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#collapse<?= htmlspecialchars($group_no . '_' . $catTitle) ?>">
                    <?= $catTitle ?>
                  </button>
                </h2>

                <div id="collapse<?= htmlspecialchars($group_no . '_' . $catTitle) ?>" class="accordion-collapse collapse">
                  <div class="accordion-body">
                    <button class="btn btn-primary addProductBtn" data-category="<?= $cat ?>" data-group="<?= $group_no ?>">
                      <i class="bi bi-plus-square"></i> Add Product
                    </button>
                    <br><br>

                    <?php if (mysqli_num_rows($result) > 0): ?>
                      <table class="table table-bordered table-striped">
                        <tr>
                          <th>Name</th>
                          <th>Description</th>
                          <th>Rate</th>
                          <th>Finish</th>
                          <th>Type</th>
                          <th>Discount</th>
                          <th>Discounted Rate</th>
                          <th>Category</th>
                          <th>Status</th>
                          <th>Actions</th>
                        </tr>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                          <tr>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= htmlspecialchars($row['description']) ?></td>
                            <td><?= htmlspecialchars($row['rate']) ?></td>
                            <td><?= htmlspecialchars($row['finish']) ?></td>
                            <td><?= htmlspecialchars($row['type']) ?></td>
                            <td><?= htmlspecialchars($row['discount']) ?></td>
                            <td><?= htmlspecialchars($row['discounted_rate']) ?></td>
                            <td><?= htmlspecialchars($row['category']) ?></td>
                            <td><?= htmlspecialchars($row['status']) ?></td>
                            <td>
                              <button class="btn btn-sm btn-warning editProduct bi bi-pen" data-id="<?= $row['id'] ?>"></button>
                              <br><br>
                              <button class="btn btn-sm btn-danger deleteProduct bi bi-trash3" data-id="<?= $row['id'] ?>"></button>
                            </td>
                          </tr>
                        <?php endwhile; ?>
                      </table>
                    <?php else: ?>
                      <p>No <?= htmlspecialchars($catTitle) ?> found.</p>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endwhile; ?>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="productModal" tabindex="-1">
      <div class="modal-dialog modal-xl">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="modalTitle">Bulk Add Products</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <form id="productForm">
              <input type="hidden" name="category" id="modalCategory">
              <input type="hidden" name="group_no" id="modalGroup">
              <table class="table table-bordered" id="productTable">
                <thead>
                  <tr>
                    <th>SL No.</th>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Finish</th>
                    <th>Rate</th>
                    <th>Discount (%)</th>
                    <th>Discounted Rate</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td>1</td>
                    <td><input type="text" name="name[]" class="form-control" required></td>
                    <td><textarea name="description[]" class="form-control"></textarea></td>
                    <td><input type="text" name="finish[]" class="form-control"></td>
                    <td><input type="number" name="rate[]" class="form-control rate" step="0.01"></td>
                    <td><input type="number" name="discount[]" class="form-control discount" step="0.01"></td>
                    <td><input type="number" name="discounted_rate[]" class="form-control discounted_rate" readonly></td>
                    <td><button type="button" class="btn btn-danger btn-sm removeRow">x</button></td>
                  </tr>
                </tbody>
              </table>
              <button type="button" class="btn btn-secondary" id="addRow">+ Add Row</button>
            </form>
          </div>
          <div class="modal-footer">
            <button class="btn btn-primary" id="saveAll">Save All</button>
            <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          </div>
        </div>
      </div>
    </div>
  </div> <!-- end main-content -->

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  <script>
    document.addEventListener("DOMContentLoaded", function () {
      const addRowBtn = document.getElementById('addRow');
      const productTable = document.querySelector('#productTable tbody');
      const saveAllBtn = document.getElementById('saveAll');
      const modalCategory = document.getElementById('modalCategory');

      // Add Row
      addRowBtn.addEventListener('click', () => {
        const rowCount = productTable.rows.length + 1;
        const newRow = document.createElement('tr');
        newRow.innerHTML = `
          <td>${rowCount}</td>
          <td><input type="text" name="name[]" class="form-control" required></td>
          <td><textarea name="description[]" class="form-control"></textarea></td>
          <td><input type="text" name="finish[]" class="form-control"></td>
          <td><input type="number" name="rate[]" class="form-control rate" step="0.01"></td>
          <td><input type="number" name="discount[]" class="form-control discount" step="0.01"></td>
          <td><input type="number" name="discounted_rate[]" class="form-control discounted_rate" readonly></td>
          <td><button type="button" class="btn btn-danger btn-sm removeRow">x</button></td>`;
        productTable.appendChild(newRow);
      });

      // Remove Row
      document.addEventListener('click', (e) => {
        if (e.target.classList.contains('removeRow')) {
          e.target.closest('tr').remove();
        }
      });

      // Calculate Discount
      document.addEventListener('input', (e) => {
        if (e.target.classList.contains('rate') || e.target.classList.contains('discount')) {
          const row = e.target.closest('tr');
          const rate = parseFloat(row.querySelector('.rate').value) || 0;
          const discount = parseFloat(row.querySelector('.discount').value) || 0;
          const discounted = rate - (rate * discount / 100);
          row.querySelector('.discounted_rate').value = discounted.toFixed(2);
        }
      });

      // Open Modal for Add Product
      document.querySelectorAll('.addProductBtn').forEach(btn => {
        btn.addEventListener('click', (e) => {
          e.preventDefault();
          modalCategory.value = btn.getAttribute('data-category');
          document.getElementById('modalGroup').value = btn.getAttribute('data-group');
          document.getElementById('modalTitle').textContent =
            "Bulk Add Products - " + btn.getAttribute('data-category').toUpperCase();
          new bootstrap.Modal(document.getElementById('productModal')).show();
        });
      });

      // Save All
      saveAllBtn.addEventListener('click', () => {
        const formData = new FormData(document.getElementById('productForm'));
        formData.append('action', 'add');
        fetch('product_action.php', { method: 'POST', body: formData })
          .then(res => res.text())
          .then(data => {
            alert(data);
            location.reload();
          });
      });

      // Delete Product
      document.addEventListener('click', (e) => {
        if (e.target.classList.contains('deleteProduct')) {
          if (confirm("Are you sure you want to delete this product?")) {
            const id = e.target.dataset.id;
            fetch('product_action.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
              body: 'action=delete&id=' + id
            })
              .then(res => res.text())
              .then(data => {
                alert(data);
                location.reload();
              });
          }
        }
      });

      // Edit Product
      document.addEventListener('click', (e) => {
        if (e.target.classList.contains('editProduct')) {
          const id = e.target.dataset.id;
          fetch('product_action.php?action=get&id=' + id)
            .then(res => res.json())
            .then(product => {
              productTable.innerHTML = `
                <tr>
                  <td>1</td>
                  <td><input type="text" name="name[]" value="${product.name}" class="form-control"></td>
                  <td><textarea name="description[]" class="form-control">${product.description}</textarea></td>
                  <td><input type="text" name="finish[]" value="${product.finish}" class="form-control"></td>
                  <td><input type="number" name="rate[]" value="${product.rate}" class="form-control rate"></td>
                  <td><input type="number" name="discount[]" value="${product.discount}" class="form-control discount"></td>
                  <td><input type="number" name="discounted_rate[]" value="${product.discounted_rate}" class="form-control discounted_rate" readonly></td>
                  <td><button type="button" class="btn btn-danger btn-sm removeRow">x</button></td>
                </tr>`;
              document.getElementById('modalTitle').textContent = "Edit Product";
              const modal = new bootstrap.Modal(document.getElementById('productModal'));
              modal.show();
              saveAllBtn.onclick = function () {
                const formData = new FormData(document.getElementById('productForm'));
                formData.append('action', 'update');
                formData.append('id', id);
                fetch('product_action.php', { method: 'POST', body: formData })
                  .then(res => res.text())
                  .then(data => {
                    alert(data);
                    modal.hide();
                    location.reload();
                  });
              };
            });
        }
      });
    });
  </script>
</body>
</html>
