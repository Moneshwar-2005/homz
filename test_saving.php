<?php
define('BASE_PATH', '/ERP_V2');
require_once __DIR__ . '/app/bootstrap.php';

try {
    $db = Database::getConnection();
    // Assuming BaseRepository and ProjectRepository are autoloaded by bootstrap or included.
    // If not, we might need manual includes.

    $repo = new ProjectRepository($db);

    $customerId = 2398;
    $estimateId = 2429;
    $complimentaries = [
        ['complimentary_id' => 6, 'apply_cash_discount' => 0]
    ];

    echo "Attempting to save complimentaries for customer $customerId, estimate $estimateId...\n";
    $result = $repo->saveProjectComplimentaries($customerId, $complimentaries, $estimateId);
    echo "Result: " . ($result ? 'Success' : 'Failure') . "\n";

    echo "Verifying data...\n";
    $stmt = $db->prepare('SELECT * FROM project_complimentaries WHERE estimate_id = ?');
    $stmt->execute([$estimateId]);
    print_r($stmt->fetchAll());

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
