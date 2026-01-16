<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();

// Get the first project
$project = $db->query("SELECT * FROM projects LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if (!$project) {
    echo "No projects found\n";
    exit;
}

$customerId = $project['id'];
echo "Project ID: $customerId, Name: {$project['name']}\n";

// Check estimates
$estimates = $db->prepare("SELECT id, quote_reference, project_cost, is_current, status FROM estimates WHERE customer_id = ?");
$estimates->execute([$customerId]);
$estList = $estimates->fetchAll(PDO::FETCH_ASSOC);

echo "Estimates for customer $customerId:\n";
print_r($estList);

$currentEstimate = null;
foreach ($estList as $e) {
    if (!empty($e['is_current'])) {
        $currentEstimate = $e;
        break;
    }
}

if (!$currentEstimate) {
    foreach ($estList as $e) {
        if ($e['status'] == 'active' || $e['status'] == 'booked') {
            $currentEstimate = $e;
            break;
        }
    }
}

if ($currentEstimate) {
    echo "Current Estimate ID: {$currentEstimate['id']}, Cost: {$currentEstimate['project_cost']}\n";
} else {
    echo "No current/active estimate found.\n";
}

// Check timeline tracking
$tracking = $db->prepare("SELECT t.*, m.step_name, m.payment_percentage FROM project_timeline_tracking t JOIN timeline_master_steps m ON t.step_id = m.id WHERE t.customer_id = ?");
$tracking->execute([$customerId]);
$timeline = $tracking->fetchAll(PDO::FETCH_ASSOC);

echo "Timeline Tracking count: " . count($timeline) . "\n";
foreach ($timeline as $t) {
    echo "Step: {$t['step_name']}, P%: {$t['payment_percentage']}\n";
}
