<?php
$host = 'localhost';
$db   = 'selecthomegroup_hzihrm';
$user = 'root'; 
$pass = '';
$conn=mysqli_connect($host, $user, $pass, $db);
if (mysqli_connect_errno()) {
    echo 'DB Connection failed'. mysqli_connect_error();
    exit();
}

?>