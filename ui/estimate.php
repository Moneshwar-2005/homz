<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Collect form data
  $title = $_POST['title'];
  $first_name = $_POST['first_name'];
  $project_name = $_POST['project'];
  $branch = $_POST['branch'];
  $gst = $_POST['GST'];
  $bhk = $_POST['BHK'];
  $floors = $_POST['floors'];
  $proposal_date = $_POST['proposaldate'];
  $expiry_date = $_POST['expirydate'];

  // Insert into DB
  $sql = "INSERT INTO project_customers 
          (name, project_name, branch_id, gst_percentage, bhk_type, floors, proposal_date, expiry_date)
          VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

  $stmt = $conn->prepare($sql);
  $stmt->bind_param("sssissss", $first_name, $project_name, $branch, $gst, $bhk, $floors, $proposal_date, $expiry_date);

  if ($stmt->execute()) {
    echo "<script>alert('Customer details saved successfully!');</script>";
  } else {
    echo "<script>alert('Error saving data!');</script>";
  }

  $stmt->close();
  $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Customer Details</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <style>
    body {
      background: linear-gradient(white, #ececec);
      min-height: 100vh;
      overflow-x: hidden;
    }
    .sidebar {
      width: 70px;
      background-color: #0e0f0f;
      position: fixed;
      top: 0; bottom: 0; left: 0;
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
    form {
      background: #fff;
      padding: 30px;
      border-radius: 15px;
      box-shadow: 0 4px 10px rgba(0,0,0,0.1);
      font-size: 1.5rem;
    }
  </style>
</head>
<body>
  <div class="sidebar">
     <a href="index.php"><i class="bi bi-house-door"></i></a>
    <a href="estimate.php"><i class="bi bi-menu-button-wide"></i></a>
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
      <h5>Estimate / <strong>Step 1</strong></h5>
      <h5 class="mt-2">Customer Details</h5>
    </div>

    <form method="POST" class="mt-4">
      <div class="row g-3">
        <div class="col-md-2">
          <label class="form-label">Title</label>
          <select name="title" class="form-select" required>
            <option value="" disabled selected>Select</option>
            <option>Mr.</option>
            <option>Mrs.</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Customer Name</label>
          <input type="text" name="first_name" class="form-control" placeholder="Customer Name" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Project Name</label>
          <input type="text" name="project" class="form-control" placeholder="Project Name" required>
        </div>
        <div class="col-md-2">
          <label class="form-label">Branch</label>
          <select name="branch" class="form-select" required>
            <option value="" disabled selected>Select</option>
            <option>HSR</option>
            <option>HRBR</option>
            <option>JP NAGAR</option>
            <option>DOMMASANDRA</option>
            <option>WHITE FIELD</option>
            <option>GACHIBOWLI</option>
            <option>HOMZINTERIO FACTORY</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">GST (%)</label>
          <input type="text" name="GST" class="form-control" value="18" readonly>
        </div>
        <div class="col-md-2">
          <label class="form-label">BHK</label>
          <select name="BHK" class="form-select" required>
            <option value="" disabled selected>Select</option>
            <option>1 BHK</option>
            <option>2 BHK</option>
            <option>3 BHK</option>
            <option>4 BHK</option>
            <option>5 BHK</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Floors</label>
          <select name="floors" class="form-select" required>
            <option value="" disabled selected>Select</option>
            <option>1 Floor</option>
            <option>2 Floors</option>
            <option>3 Floors</option>
            <option>4 Floors</option>
            <option>5 Floors</option>
            <option>6 Floors</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Proposal Date</label>
          <input type="date" name="proposaldate" id="proposaldate" class="form-control" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">Expiry Date</label>
          <input type="date" name="expirydate" id="expirydate" class="form-control" readonly>
        </div>
      </div>
      <div class="text-end mt-4">
        <button type="submit" class="btn btn-dark px-4">Save</button>
        <a class="btn btn-dark px-4" href="hardware.php">Next</a>
      </div>
    </form>
  </div>

  <script>
    document.getElementById('proposaldate').addEventListener('change', function() {
      const proposalDate = new Date(this.value);
      if (isNaN(proposalDate)) return;

      // Add 6 days
      proposalDate.setDate(proposalDate.getDate() + 6);

      // Format YYYY-MM-DD
      const yyyy = proposalDate.getFullYear();
      const mm = String(proposalDate.getMonth() + 1).padStart(2, '0');
      const dd = String(proposalDate.getDate()).padStart(2, '0');

      document.getElementById('expirydate').value = `${yyyy}-${mm}-${dd}`;
    });
  </script>
</body>
</html>
