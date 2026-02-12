<?php
$pdo = new PDO("mysql:host=localhost;dbname=erp_v2", "root", "");
$stmt = $pdo->query("DESCRIBE estimates");
$cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Columns in estimates table:\n";
foreach ($cols as $c) {
    echo "{$c['Field']} ({$c['Type']})\n";
}
