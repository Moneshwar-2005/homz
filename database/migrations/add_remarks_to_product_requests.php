<?php
/**
 * Migration: Add admin_remarks to product_requests
 * 
 * Run: C:\xampp\php\php.exe database/migrations/add_remarks_to_product_requests.php
 */

require __DIR__ . '/../../app/bootstrap.php';

$db = Database::getConnection();

try {
    $db->exec("ALTER TABLE product_requests ADD COLUMN admin_remarks TEXT AFTER status");
    echo "✓ Added admin_remarks column to product_requests table.\n";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Column admin_remarks already exists.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
        exit(1);
    }
}
