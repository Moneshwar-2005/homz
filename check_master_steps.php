<?php
$pdo = new PDO("mysql:host=localhost;dbname=erp_v2", "root", "");
$stmt = $pdo->query("SELECT * FROM timeline_master_steps ORDER BY sort_order ASC");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Timeline Master Steps:\n";
foreach ($rows as $r) {
    echo "ID: {$r['id']} | Name: {$r['step_name']} | %: {$r['payment_percentage']}\n";
}
