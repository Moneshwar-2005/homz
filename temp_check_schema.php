<?php
require 'app/Core/Database.php';
$db = Database::connect();
$stmt = Database::getConnection()->query("DESCRIBE project_complimentaries");
$res = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($res, JSON_PRETTY_PRINT);
