<?php
require 'app/Core/Database.php';
$db = Database::connect();
$stmt = Database::getConnection()->prepare("SELECT * FROM complimentaries WHERE id = 8");
$stmt->execute();
$res = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Complimentary ID 8:\n";
print_r($res);
