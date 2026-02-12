<?php
require_once __DIR__ . '/app/Core/Database.php';

try {
    $db = Database::getConnection();
    // Check if column exists first
    $stmt = $db->query("SHOW COLUMNS FROM estimate_items LIKE 'dimensions'");
    if ($stmt->fetch()) {
        echo "Column 'dimensions' already exists.";
    } else {
        $sql = "ALTER TABLE estimate_items ADD COLUMN dimensions VARCHAR(255) DEFAULT NULL";
        $db->exec($sql);
        echo "Column 'dimensions' added successfully!";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
