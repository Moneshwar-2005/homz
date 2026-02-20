<?php
define('BASE_PATH', '/ERP_V2');
require_once __DIR__ . '/app/Core/Database.php';
try {
    $db = Database::getConnection();
    echo "=== complimentaries schema ===\n";
    $stmt = $db->query('DESCRIBE complimentaries');
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row['Field'] . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
