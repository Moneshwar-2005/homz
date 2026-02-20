<?php
/**
 * Migration: Add updated_at to product_requests
 */

require __DIR__ . '/../../app/bootstrap.php';

$db = Database::getConnection();

try {
    $db->exec("ALTER TABLE product_requests ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at");
    echo "✓ Added updated_at column to product_requests table.\n";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Column updated_at already exists.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
        exit(1);
    }
}
