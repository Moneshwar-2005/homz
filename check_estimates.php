<?php
define('BASE_PATH', '/ERP_V2');
require_once __DIR__ . '/app/Core/Database.php';
try {
    $db = Database::getConnection();
    echo "=== complimentaries table ===\n";
    $stmt = $db->query('SELECT id, name FROM complimentaries');
    print_r($stmt->fetchAll());
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
