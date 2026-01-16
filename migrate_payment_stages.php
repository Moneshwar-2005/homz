<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();

try {
    $db->beginTransaction();

    // 1. Stage 1: Add Booking Amount at start
    $db->exec("UPDATE timeline_master_steps SET step_order = step_order + 1 WHERE stage_number = 1");
    $db->exec("INSERT INTO timeline_master_steps (stage_number, stage_label, step_name, step_order, gap_days, payment_percentage) 
               VALUES (1, 'Stage 1', 'Booking Amount', 1, 0, 0.00)");

    // 2. Stage 2: Add 10% Collection at start
    $db->exec("UPDATE timeline_master_steps SET step_order = step_order + 1 WHERE stage_number = 2");
    $db->exec("INSERT INTO timeline_master_steps (stage_number, stage_label, step_name, step_order, gap_days, payment_percentage) 
               VALUES (2, 'Stage 2', '10% Collection', 1, 0, 10.00)");

    // 3. Stage 3: Add 25% Collection at start
    $db->exec("UPDATE timeline_master_steps SET step_order = step_order + 1 WHERE stage_number = 3");
    $db->exec("INSERT INTO timeline_master_steps (stage_number, stage_label, step_name, step_order, gap_days, payment_percentage) 
               VALUES (3, 'Stage 3', '25% Collection', 1, 0, 25.00)");

    // 4. Stage 4: Add 25% Collection at start
    $db->exec("UPDATE timeline_master_steps SET step_order = step_order + 1 WHERE stage_number = 4");
    $db->exec("INSERT INTO timeline_master_steps (stage_number, stage_label, step_name, step_order, gap_days, payment_percentage) 
               VALUES (4, 'Stage 4', '25% Collection', 1, 0, 25.00)");

    // 5. Stage 4: Add 40% Collection after Signoff
    // Signoff was Order 1, moved to 2. Handover was 2, moved to 3.
    // We want 40% at Order 3 (after signoff), moving Handover to 4.
    $db->exec("UPDATE timeline_master_steps SET step_order = step_order + 1 WHERE stage_number = 4 AND step_order >= 3");
    $db->exec("INSERT INTO timeline_master_steps (stage_number, stage_label, step_name, step_order, gap_days, payment_percentage) 
               VALUES (4, 'Stage 4', 'Final 40% Collection', 3, 0, 40.00)");

    $db->commit();
    echo "Payment stages inserted successfully\n";
} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    echo "Error: " . $e->getMessage() . "\n";
}
