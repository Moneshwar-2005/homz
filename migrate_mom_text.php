<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();

try {
    // Rename mom_link to moms and change type to TEXT
    $db->exec("ALTER TABLE project_timeline_tracking CHANGE COLUMN mom_link moms TEXT NULL");
    echo "Column mom_link renamed to moms and changed to TEXT successfully";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
