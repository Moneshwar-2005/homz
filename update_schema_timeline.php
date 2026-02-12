<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();

try {
    $db->exec("ALTER TABLE project_timeline_tracking ADD COLUMN task_name VARCHAR(255) AFTER step_id");
    echo "Added task_name column.\n";
} catch (Exception $e) {
    echo "task_name might already exist or error: " . $e->getMessage() . "\n";
}

try {
    $db->exec("ALTER TABLE project_timeline_tracking MODIFY step_id INT(11) NULL");
    echo "Modified step_id to be nullable.\n";
} catch (Exception $e) {
    echo "Error modifying step_id: " . $e->getMessage() . "\n";
}
