<?php
require_once 'app/Core/Database.php';

try {
    $db = Database::getConnection();

    $sql = "CREATE TABLE IF NOT EXISTS project_timeline_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tracking_id INT NOT NULL,
        old_date DATE NULL,
        new_date DATE NULL,
        reason TEXT NULL,
        type VARCHAR(50) DEFAULT 'reschedule',
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (tracking_id)
    )";

    $db->exec($sql);
    echo "Table project_timeline_logs created successfully.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
