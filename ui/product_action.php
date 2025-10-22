<?php
include 'db.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'add') {
  $category = $_POST['category'];
  $group_no = $_POST['group_no']; 
  $city_id = 1; 

  foreach ($_POST['name'] as $i => $name) {
    $desc = $_POST['description'][$i];
    $finish = $_POST['finish'][$i];
    $rate = $_POST['rate'][$i];
    $discount = $_POST['discount'][$i];
    $discounted_rate = $_POST['discounted_rate'][$i];

    $query = "INSERT INTO product_catalog 
              (name, description, finish, rate, discount, discounted_rate, category, group_no, city_id, status)
              VALUES 
              ('$name', '$desc', '$finish', '$rate', '$discount', '$discounted_rate', '$category', '$group_no', '$city_id', 'active')";
    
    mysqli_query($conn, $query);
  }
  echo "Products added successfully!";
}

elseif ($action === 'get') {
  $id = $_GET['id'];
  $result = mysqli_query($conn, "SELECT * FROM product_catalog WHERE id=$id");
  echo json_encode(mysqli_fetch_assoc($result));
}

elseif ($action === 'update') {
  $id = $_POST['id'];
  $name = $_POST['name'][0];
  $desc = $_POST['description'][0];
  $finish = $_POST['finish'][0];
  $rate = $_POST['rate'][0];
  $discount = $_POST['discount'][0];
  $discounted_rate = $_POST['discounted_rate'][0];

  $query = "UPDATE product_catalog 
            SET name='$name', description='$desc', finish='$finish', rate='$rate',
                discount='$discount', discounted_rate='$discounted_rate' 
            WHERE id=$id";
  mysqli_query($conn, $query);
  echo "Product updated successfully!";
}

elseif ($action === 'delete') {
  $id = $_POST['id'];
  mysqli_query($conn, "DELETE FROM product_catalog WHERE id=$id");
  echo "Product deleted successfully!";
}


?>
  