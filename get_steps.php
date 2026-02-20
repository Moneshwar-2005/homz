<?php
require_once 'app/Core/Database.php';

try {
    $db = Database::getConnection();
    $stmt = $db->query("SELECT * FROM timeline_master_steps ORDER BY stage_number ASC, step_order ASC");
    $steps = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($steps, JSON_PRETTY_PRINT);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
