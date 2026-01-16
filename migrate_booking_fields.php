<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();

try {
    $db->exec("ALTER TABLE projects ADD COLUMN gst_number VARCHAR(50) NULL AFTER pan_number");
    $db->exec("ALTER TABLE projects ADD COLUMN client_signature_path VARCHAR(255) NULL AFTER proposal_pdf_path");
    echo "Migration successful!\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
