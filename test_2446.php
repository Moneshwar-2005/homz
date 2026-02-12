<?php
$pdo = new PDO("mysql:host=localhost;dbname=erp_v2;charset=utf8mb4", "root", "");
// Use the ORDER BY clause from ProjectRepository to match logic
// ORDER BY t.sort_order ASC, m.stage_number ASC, m.step_order ASC, t.created_at ASC
// We can't easily join here without complex query, but let's try basic order
$sql = "SELECT t.id, t.task_name, t.planned_date, t.rescheduled_date, t.status 
        FROM project_timeline_tracking t 
        LEFT JOIN timeline_master_steps m ON t.step_id = m.id
        WHERE t.customer_id = 2446 
        ORDER BY t.sort_order ASC, m.stage_number ASC, m.step_order ASC, t.created_at ASC";
$stmt = $pdo->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Count: " . count($rows) . "\n";
foreach ($rows as $r) {
    echo "ID: {$r['id']} | Status: {$r['status']} | Date: " . ($r['rescheduled_date'] ?: $r['planned_date']) . " | Name: {$r['task_name']}\n";
}
