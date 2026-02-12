<?php
$pdo = new PDO("mysql:host=localhost;dbname=erp_v2;charset=utf8mb4", "root", "");

// Get Columns
$stmtCols = $pdo->query("DESCRIBE project_timeline_tracking");
$cols = $stmtCols->fetchAll(PDO::FETCH_COLUMN);
echo "Columns: " . implode(", ", $cols) . "\n\n";

$stmt = $pdo->prepare("SELECT * FROM project_timeline_tracking WHERE customer_id = ?");
$stmt->execute([2446]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Timeline for 2446:\n";
foreach ($rows as $r) {
    echo "ID: {$r['id']} | Task: " . ($r['task_name'] ?? 'N/A') . " | Status: " . ($r['status'] ?? 'N/A') . "\n";
}
