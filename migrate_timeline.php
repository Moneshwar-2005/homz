<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();

try {
    $db->exec("ALTER TABLE project_timeline_tracking ADD COLUMN mom_link VARCHAR(255) NULL AFTER status, ADD COLUMN delay_comments TEXT NULL AFTER mom_link");
    echo "Columns added successfully";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Columns already exist";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
