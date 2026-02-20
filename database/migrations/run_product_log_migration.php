<?php
/**
 * Migration: Create Product Activity Log Table
 * 
 * Run: C:\xampp\php\php.exe database/migrations/run_product_log_migration.php
 */

require __DIR__ . '/../../app/bootstrap.php';

$db = Database::getConnection();

try {
    $sql = file_get_contents(__DIR__ . '/create_product_activity_log.sql');
    $db->exec($sql);
    echo "✓ product_activity_log table created or already exists.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
