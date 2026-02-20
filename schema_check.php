<?php
define('BASE_PATH', '/ERP_V2');
require_once __DIR__ . '/app/Core/Database.php';

try {
    $db = Database::getConnection();

    echo "=== DATA DUMP ===\n";
    $stmt = $db->query("SELECT * FROM project_complimentaries ORDER BY id DESC LIMIT 5");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        print_r($row);
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
