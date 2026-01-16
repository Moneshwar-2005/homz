<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();
$project = $db->query("SELECT id FROM projects LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if ($project) {
    $service = new ProjectService(new ProjectRepository(), new EstimateRepository(), new DocumentRepository(), new ReceiptRepository());
    $timeline = $service->getAdvancedTimeline($project['id']);
    echo "Project ID: " . $project['id'] . "\n";
    foreach ($timeline as $t) {
        echo "Step: " . $t['step_name'] . " | Expected: " . $t['expected_amount'] . " | P%: " . $t['payment_percentage'] . "\n";
    }
} else {
    echo "No projects found";
}
