<?php
require_once __DIR__ . '/../app/Core/Database.php';
$db = Database::connect();
$stmt = $db->query("SELECT name, link FROM pages");
foreach($stmt->fetchAll() as $row) { echo $row['name'] . " (" . $row['link'] . ")\n"; }
