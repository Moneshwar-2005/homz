<?php
require 'app/Core/Database.php';
$db = Database::connect();
$res = $db->query('DESCRIBE estimate_items')->fetchAll(PDO::FETCH_ASSOC);
foreach ($res as $row) {
    if (stripos($row['Field'], 'comp') !== false || stripos($row['Field'], 'scope') !== false || stripos($row['Field'], 'type') !== false) {
        echo $row['Field'] . " - " . $row['Type'] . "\n";
    }
}
