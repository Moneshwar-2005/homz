<?php
require_once __DIR__ . '/app/Core/Database.php';
$pdo = Database::getConnection();
$stmt = $pdo->query("SHOW COLUMNS FROM estimate_items");
$cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($cols as $c) {
    echo $c['Field'] . " - " . $c['Type'] . "\n";
}
