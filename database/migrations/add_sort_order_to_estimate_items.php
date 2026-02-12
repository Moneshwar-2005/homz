<?php
/**
 * Migration: Add sort_order column to estimate_items table
 * This allows preserving the visual order of items when they are rearranged
 */

require_once __DIR__ . '/../../app/Core/Database.php';

try {
    $db = Database::getConnection();

    // Check if column already exists
    $stmt = $db->query("SHOW COLUMNS FROM estimate_items LIKE 'sort_order'");
    $hasSortOrder = $stmt->rowCount() > 0;

    if (!$hasSortOrder) {
        echo "Adding sort_order column to estimate_items table...\n";
        $db->exec("ALTER TABLE estimate_items ADD COLUMN sort_order INT DEFAULT 0");
        echo "✓ Column added successfully\n";

        // Initialize sort_order for existing records based on their current ID order
        echo "Initializing sort_order for existing records...\n";
        $db->exec("
            UPDATE estimate_items ei1
            SET sort_order = (
                SELECT COUNT(*) - 1
                FROM estimate_items ei2 
                WHERE ei2.estimate_id = ei1.estimate_id 
                AND ei2.id <= ei1.id
            )
        ");
        echo "✓ Existing records updated\n";
    } else {
        echo "✓ sort_order column already exists\n";
    }

    echo "\nMigration completed successfully!\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
