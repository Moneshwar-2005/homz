<?php
require_once 'app/Core/Database.php';

try {
    $db = Database::getConnection();

    echo "Checking Tracking Table (Last 5 entries):\n";
    $stmt = $db->query("SELECT id, customer_id, step_id, task_name FROM project_timeline_tracking ORDER BY id DESC LIMIT 5");
    $tracks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($tracks);

    if ($tracks) {
        $ids = [];
        foreach ($tracks as $t) {
            if ($t['step_id'])
                $ids[] = $t['step_id'];
        }
        $ids = array_unique($ids);

        if (!empty($ids)) {
            $in = implode(',', $ids);
            echo "\nChecking Master Steps for IDs: $in\n";
            $stmt = $db->query("SELECT id, step_name FROM timeline_master_steps WHERE id IN ($in)");
            $masters = $stmt->fetchAll(PDO::FETCH_ASSOC);
            print_r($masters);
        } else {
            echo "\nNo linked step_ids found (all 0 or null).\n";
        }
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
