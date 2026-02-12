<?php
$pdo = new PDO("mysql:host=localhost;dbname=erp_v2", "root", "");
$stmt = $pdo->query("SELECT DISTINCT task_name FROM project_timeline_tracking");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Distinct Task Names:\n";
foreach ($rows as $r) {
    echo "{$r['task_name']}\n";
}
