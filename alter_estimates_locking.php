<?php
$pdo = new PDO("mysql:host=localhost;dbname=erp_v2", "root", "");

$queries = [
    "ALTER TABLE estimates ADD COLUMN is_locked TINYINT(1) DEFAULT 0",
    "ALTER TABLE estimates ADD COLUMN locked_at_step_id INT(11) DEFAULT NULL",
    "ALTER TABLE estimates ADD COLUMN parent_estimate_id INT(11) DEFAULT NULL",
    "ALTER TABLE estimates ADD COLUMN locked_at_stage INT(11) DEFAULT NULL"
];

foreach ($queries as $q) {
    try {
        $pdo->exec($q);
        echo "Executed: $q\n";
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
