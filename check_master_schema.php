<?php
$pdo = new PDO("mysql:host=localhost;dbname=erp_v2", "root", "");
$stmt = $pdo->query("DESCRIBE timeline_master_steps");
$cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Columns in timeline_master_steps:\n";
foreach ($cols as $c) {
    echo "{$c['Field']} ({$c['Type']})\n";
}
