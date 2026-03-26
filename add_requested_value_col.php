<?php
require 'app/Core/Database.php';
$db = Database::connect();
try {
    $db->exec("ALTER TABLE raise_requests ADD COLUMN requested_value DECIMAL(15,2) DEFAULT 0 AFTER reason");
    echo "Column requested_value added successfully.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
