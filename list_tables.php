<?php
require 'app/Core/Database.php';
$db = Database::connect();
$res = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
echo json_encode($res, JSON_PRETTY_PRINT);
