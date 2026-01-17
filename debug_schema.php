<?php
require_once 'app/core/Database.php';

$db = Database::getConnection();
$stmt = $db->query("DESCRIBE projects");
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($columns as $col) {
    echo $col['Field'] . "\n";
}
