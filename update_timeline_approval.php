<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();

try {
    $db->exec("ALTER TABLE project_timeline_tracking ADD COLUMN delay_request_date DATE NULL");
    $db->exec("ALTER TABLE project_timeline_tracking ADD COLUMN delay_request_reason TEXT NULL");
    $db->exec("ALTER TABLE project_timeline_tracking ADD COLUMN delay_request_status ENUM('none', 'pending', 'approved', 'rejected') DEFAULT 'none'");
    echo "Added delay request columns.\n";
} catch (Exception $e) {
    // Columns might exist
    echo "Error (might exist): " . $e->getMessage() . "\n";
}
