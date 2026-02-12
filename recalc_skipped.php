<?php
// Recalculate Skipped Steps Logic
$pdo = new PDO("mysql:host=localhost;dbname=erp_v2;charset=utf8mb4", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Get all skipped steps
$stmt = $pdo->query("SELECT id, customer_id, planned_date, rescheduled_date FROM project_timeline_tracking WHERE status = 'skipped'");
$skipped = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Found " . count($skipped) . " skipped steps.\n";

foreach ($skipped as $s) {
    echo "Processing Step ID: {$s['id']} (Customer: {$s['customer_id']})\n";

    // Get full timeline for this customer
    $tStmt = $pdo->prepare("SELECT t.id, t.planned_date, t.rescheduled_date, m.gap_days 
                            FROM project_timeline_tracking t 
                            LEFT JOIN timeline_master_steps m ON t.step_id = m.id
                            WHERE t.customer_id = ? 
                            ORDER BY t.sort_order ASC, m.stage_number ASC, m.step_order ASC, t.created_at ASC");
    $tStmt->execute([$s['customer_id']]);
    $timeline = $tStmt->fetchAll(PDO::FETCH_ASSOC);

    $prevDate = null;
    foreach ($timeline as $t) {
        if ($t['id'] == $s['id']) {
            if ($prevDate) {
                // Found skipped step. Collapsing time.
                $newDate = $prevDate;
                $pdo->prepare("UPDATE project_timeline_tracking SET rescheduled_date = ? WHERE id = ?")->execute([$newDate, $s['id']]);
                echo "  -> Collapsed Date to $newDate\n";

                // Cascade
                $cascadeDate = new DateTime($newDate);
                $foundAnchor = false;
                foreach ($timeline as $subStep) {
                    if ($subStep['id'] == $s['id']) {
                        $foundAnchor = true;
                        continue;
                    }
                    if ($foundAnchor) {
                        $gap = $subStep['gap_days'] ?? 0;
                        // Simple addDays logic handling weekends not included here for simplicity, reusing DateTime add
                        // Assuming gap_days are calendar days roughly for this fix
                        $subStepDt = (clone $cascadeDate)->modify("+$gap days");
                        $dtStr = $subStepDt->format('Y-m-d');

                        $pdo->prepare("UPDATE project_timeline_tracking SET rescheduled_date = ? WHERE id = ?")->execute([$dtStr, $subStep['id']]);
                        echo "     -> Adjusted Step {$subStep['id']} to $dtStr\n";
                        $cascadeDate = $subStepDt;
                    }
                }
            } else {
                echo "  -> First step. Cannot collapse.\n";
            }
            break;
        }
        $prevDate = $t['rescheduled_date'] ?: $t['planned_date'];
    }
}
