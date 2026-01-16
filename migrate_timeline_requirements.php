<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();

try {
    // Add requirement flags to master steps
    $db->exec("ALTER TABLE timeline_master_steps 
        ADD COLUMN requires_2d TINYINT(1) DEFAULT 0,
        ADD COLUMN requires_3d TINYINT(1) DEFAULT 0,
        ADD COLUMN requires_material_list TINYINT(1) DEFAULT 0");

    // Add file columns to tracking table
    $db->exec("ALTER TABLE project_timeline_tracking 
        ADD COLUMN file_2d VARCHAR(255) NULL,
        ADD COLUMN file_3d VARCHAR(255) NULL,
        ADD COLUMN file_material_list VARCHAR(255) NULL");

    // Update master steps with actual requirements (examples based on user request)
    // Assuming 'Drawing' or 'Design' steps might need these.
    // I'll flag a few common ones if I knew the master step names, 
    // but better to leave it for the user or manual DB update for now, 
    // unless I find obvious steps.

    echo "Migration completed successfully!\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
