<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();

$projects = $db->query("SELECT id, name FROM projects")->fetchAll(PDO::FETCH_ASSOC);
foreach ($projects as $p) {
    $customerId = $p['id'];
    $tracking = $db->prepare("SELECT COUNT(*) FROM project_timeline_tracking WHERE customer_id = ?");
    $tracking->execute([$customerId]);
    $count = $tracking->fetchColumn();

    if ($count > 0) {
        echo "Found project with timeline: ID $customerId, Name: {$p['name']}\n";
        // Check its value
        $estRepo = new EstimateRepository();
        $estimates = $estRepo->getProjectEstimates($customerId);
        $currentEst = null;
        foreach ($estimates as $e) {
            if (!empty($e['is_current'])) {
                $currentEst = $e;
                break;
            }
        }
        if (!$currentEst) {
            foreach ($estimates as $e) {
                if ($e['status'] == 'active' || $e['status'] == 'booked') {
                    $currentEst = $e;
                    break;
                }
            }
        }

        if ($currentEst) {
            echo "  Current Est found: {$currentEst['quote_reference']}, Cost: {$currentEst['project_cost']}\n";
        } else {
            echo "  NO current/active estimate found!\n";
            // Check ANY estimate
            if (count($estimates) > 0) {
                echo "  Has other estimates: " . implode(', ', array_map(function ($e) {
                    return $e['status'];
                }, $estimates)) . "\n";
            }
        }
    }
}
