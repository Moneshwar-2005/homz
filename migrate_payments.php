<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();

try {
    // 1. Add payment_percentage to master steps
    $db->exec("ALTER TABLE timeline_master_steps ADD COLUMN payment_percentage DECIMAL(5,2) DEFAULT 0.00 AFTER gap_days");

    // 2. Add payment fields to tracking
    $db->exec("ALTER TABLE project_timeline_tracking 
        ADD COLUMN paid_amount DECIMAL(15,2) DEFAULT NULL,
        ADD COLUMN is_paid TINYINT(1) DEFAULT 0,
        ADD COLUMN payment_date DATE DEFAULT NULL AFTER is_paid");

    echo "Payment fields added successfully\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
