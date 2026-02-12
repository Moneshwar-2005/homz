<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();
$stmt = $db->query("DESCRIBE project_timeline_tracking");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $row) {
    echo $row['Field'] . " | " . $row['Type'] . " | " . $row['Null'] . "\n";
}
