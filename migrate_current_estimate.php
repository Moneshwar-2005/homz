<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();

try {
    $db->exec("ALTER TABLE estimates ADD COLUMN is_current TINYINT(1) DEFAULT 0 AFTER estimate_type");
    echo "is_current field added to estimates table successfully\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
