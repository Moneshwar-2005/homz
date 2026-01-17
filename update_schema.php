<?php
require_once 'app/core/Database.php';

try {
    $db = Database::getConnection();

    // Check if columns exist first
    $stmt = $db->query("DESCRIBE projects");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('lead_id', $columns)) {
        echo "Adding lead_id column...\n";
        $db->query("ALTER TABLE projects ADD COLUMN lead_id VARCHAR(50) DEFAULT NULL AFTER id");
    } else {
        echo "lead_id column already exists.\n";
    }

    if (!in_array('lead_source', $columns)) {
        echo "Adding lead_source column...\n";
        $db->query("ALTER TABLE projects ADD COLUMN lead_source VARCHAR(100) DEFAULT NULL AFTER project_reference");
    } else {
        echo "lead_source column already exists.\n";
    }

    echo "Schema update completed successfully.\n";
} catch (PDOException $e) {
    echo "Error updating schema: " . $e->getMessage() . "\n";
}
