<?php
require 'app/Core/Database.php';
$db = Database::connect();
$res = $db->query('DESCRIBE estimate_items')->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($res, JSON_PRETTY_PRINT);
