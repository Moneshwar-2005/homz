<?php
try {
    $pdo = new PDO("mysql:host=localhost;dbname=erp_v2;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("ALTER TABLE project_timeline_tracking ADD COLUMN payment_proof VARCHAR(255) DEFAULT NULL, ADD COLUMN estimate_id INT(11) DEFAULT NULL");
    echo "Columns added.";
} catch (Exception $e) {
    echo $e->getMessage();
}
