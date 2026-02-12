<?php
require 'app/core/Database.php';

$token = 'e824306fea2fe95c4033532037df6e56';

try {
    $db = (new Database())->connect();

    // Get Project ID
    $stmt = $db->prepare("SELECT id FROM projects WHERE token = ?");
    $stmt->execute([$token]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$project) {
        die("Project not found.\n");
    }

    // Get Estimates
    $estStmt = $db->prepare("SELECT id, quote_reference, status, is_current, is_locked FROM estimates WHERE customer_id = ? AND status = 'booked'");
    $estStmt->execute([$project['id']]);
    $estimates = $estStmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Booked Estimates:\n";
    echo json_encode($estimates, JSON_PRETTY_PRINT);

    // Also check for inactive ones to see if it got lost
    $estStmt2 = $db->prepare("SELECT id, quote_reference, status FROM estimates WHERE customer_id = ? AND status = 'inactive'");
    $estStmt2->execute([$project['id']]);
    $estimates2 = $estStmt2->fetchAll(PDO::FETCH_ASSOC);
    echo "\nInactive Estimates:\n";
    echo json_encode($estimates2, JSON_PRETTY_PRINT);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
