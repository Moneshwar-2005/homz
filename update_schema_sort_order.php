<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();

try {
    $db->exec("ALTER TABLE project_timeline_tracking ADD COLUMN sort_order INT DEFAULT 0 AFTER task_name");
    echo "Added sort_order column.\n";
} catch (Exception $e) {
    echo "sort_order might already exist or error: " . $e->getMessage() . "\n";
}
