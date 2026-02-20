<?php
require_once __DIR__ . '/app/Core/Database.php';
$pdo = Database::getConnection();
$stmt = $pdo->query("SHOW COLUMNS FROM estimate_items");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
