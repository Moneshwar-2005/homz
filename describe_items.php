<?php
require_once 'app/Core/Database.php';

try {
    $db = Database::getConnection();
    $stmt = $db->query("DESCRIBE estimate_items");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($columns, JSON_PRETTY_PRINT);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
