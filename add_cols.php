<?php
require_once __DIR__ . '/app/Core/Database.php';
try {
    $db = Database::getConnection();
    $db->exec("ALTER TABLE raise_requests ADD COLUMN approved_by INT NULL AFTER request_status, ADD COLUMN approved_at DATETIME NULL AFTER approved_by");
    echo "Columns added to raise_requests successfully.\n";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        echo "Columns already exist.\n";
    } else {
        echo "Error adding columns: " . $e->getMessage() . "\n";
    }
}
?>
