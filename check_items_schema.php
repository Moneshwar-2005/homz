<?php
$pdo = new PDO("mysql:host=localhost;dbname=erp_v2", "root", "");
$stmt = $pdo->query("DESCRIBE estimate_items");
$cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Columns in estimate_items:\n";
foreach ($cols as $c) {
    echo "{$c['Field']} ({$c['Type']})\n";
}
