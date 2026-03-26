<?php
require_once __DIR__ . '/../app/Core/Database.php';

$db = Database::connect();

$sql = "CREATE TABLE IF NOT EXISTS project_status_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    status VARCHAR(50) NOT NULL,
    start_date DATETIME NOT NULL,
    end_date DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

try {
    $db->exec($sql);
    echo "Table project_status_history created successfully\n";
} catch (Exception $e) {
    echo "Error creating table: " . $e->getMessage() . "\n";
}
