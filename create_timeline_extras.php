<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();

// Create MOMs table
try {
    $db->exec("CREATE TABLE IF NOT EXISTS timeline_moms (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tracking_id INT NOT NULL,
        mom_text TEXT NOT NULL,
        mom_date DATE NOT NULL,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (tracking_id) REFERENCES project_timeline_tracking(id) ON DELETE CASCADE
    )");
    echo "Created timeline_moms table.\n";
} catch (Exception $e) {
    echo "Error creating timeline_moms: " . $e->getMessage() . "\n";
}

// Create Comments table
try {
    $db->exec("CREATE TABLE IF NOT EXISTS timeline_comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tracking_id INT NOT NULL,
        comment_text TEXT NOT NULL,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (tracking_id) REFERENCES project_timeline_tracking(id) ON DELETE CASCADE
    )");
    echo "Created timeline_comments table.\n";
} catch (Exception $e) {
    echo "Error creating timeline_comments: " . $e->getMessage() . "\n";
}
