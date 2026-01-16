<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();

try {
    $db->exec("ALTER TABLE projects ADD COLUMN price_group_id VARCHAR(50) NULL AFTER city");
    echo "Migration successful!\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
