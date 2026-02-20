<?php
require_once __DIR__ . '/app/Core/Database.php';
$pdo = Database::getConnection();

try {
    $stmt = $pdo->query("SHOW COLUMNS FROM estimate_items LIKE 'complimentary_id'");
    $column = $stmt->fetch();

    if (!$column) {
        echo "Adding 'complimentary_id' column to estimate_items...\n";
        $pdo->exec("ALTER TABLE estimate_items ADD COLUMN complimentary_id INT NULL AFTER product_id");
        echo "Column added successfully.\n";
    } else {
        echo "Column 'complimentary_id' already exists.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
