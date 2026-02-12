<?php
$pdo = new PDO("mysql:host=localhost;dbname=erp_v2", "root", "");
$stmt = $pdo->query("SHOW TABLES");
$rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo "Tables in erp_v2:\n";
foreach ($rows as $r) {
    echo $r . "\n";
}
