<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Hardware</title>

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
    .floor-card, .room-card { 
        margin-bottom: 15px;
     }
    table th, table td { 
        font-size: 19px; 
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
      <h5>Estimate / <strong>Step 2</strong></h5>
      <h5 class="mt-2">Hardware</h5>
    </div>
<div class="container my-4">
  <h3>Floors for Hardware</h3>
  <div id="floors-container"></div>
  <button id="add-floor" class="btn btn-dark mt-2">+ Add Floor</button>

  <div class="d-flex justify-content-between mt-4">
   <a href="estimate.php" class="btn btn-dark">Back</a>
    <a href="service.php" class="btn btn-dark">Next</a>
  </div>
</div>

<script>
let floorCount = 0;

// Add a new floor
function addFloor() {
  floorCount++;
  const floorId = 'floor-' + floorCount;

  const floorCard = document.createElement('div');
  floorCard.className = 'card floor-card';
  floorCard.id = floorId;
  floorCard.innerHTML = `
    <div class="card-body">
      <div class="d-flex mb-2">
        <input type="text" class="form-control me-2" value="Floor ${floorCount}" placeholder="Floor Name">
        <button class="btn btn-outline-danger" onclick="deleteFloor('${floorId}')">Delete Floor</button>
        <button class="btn btn-outline-primary ms-2" onclick="addRoom('${floorId}')">+ Add Room</button>
      </div>
      <div id="${floorId}-rooms"></div>
    </div>
  `;
  
  document.getElementById('floors-container').appendChild(floorCard);
}

// Delete a floor
function deleteFloor(id) {
  document.getElementById(id).remove();
}

let roomCount = 0;

// Add a room to a floor
function addRoom(floorId) {
  roomCount++;
  const roomId = 'room-' + roomCount;
  const roomCard = document.createElement('div');
  roomCard.className = 'card room-card ms-3';
  roomCard.id = roomId;
  roomCard.innerHTML = `
    <div class="card-body">
      <div class="d-flex mb-2">
        <input type="text" class="form-control me-2" value="Room ${roomCount}" placeholder="Room Name">
        <button class="btn btn-outline-danger" onclick="deleteRoom('${roomId}')">Delete Room</button>
        <button class="btn btn-outline-primary ms-2" onclick="addProduct('${roomId}')">+ Add Product</button>
      </div>
      <div class="table-responsive">
        <table class="table table-bordered">
          <thead class="table-light">
            <tr>
              <th>Name</th>
              <th>Description</th>
              <th>Rate</th>
              <th>Discount</th>
              <th>Notes</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
    </div>
  `;
  
  document.getElementById(floorId + '-rooms').appendChild(roomCard);
}

// Delete a room
function deleteRoom(id) {
  document.getElementById(id).remove();
}

// Add a product row in a room
function addProduct(roomId) {
  const tbody = document.querySelector(`#${roomId} table tbody`);
  const row = document.createElement('tr');
  row.innerHTML = `
    <td><input type="text" class="form-control" placeholder="Name"></td>
    <td><input type="text" class="form-control" placeholder="Description"></td>
    <td><input type="number" class="form-control" placeholder="Rate"></td>
    <td><input type="number" class="form-control" placeholder="Discount %"></td>
    <td><input type="text" class="form-control" placeholder="Notes"></td>
    <td>
    <button class="btn btn-sm btn-danger" onclick="deleteProduct(this)">Delete</button> <br> <br>
    <button class="btn btn-sm btn-primary">Edit</button>
    </td>
  `;
  tbody.appendChild(row);
}

// Delete a product row
function deleteProduct(btn) {
  btn.closest('tr').remove();
}

// Initial floor
addFloor();

// Add floor button
document.getElementById('add-floor').addEventListener('click', addFloor);
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
