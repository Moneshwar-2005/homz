<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/Repositories/Sales/ProjectRepository.php';

$repo = new ProjectRepository(new PDO("mysql:host=localhost;dbname=erp_v2;charset=utf8mb4", "root", ""));

$id = $_GET['id'] ?? 80;
$status = $_GET['status'] ?? 'completed';

echo "Attempting to update ID $id to $status...\n";

$res = $repo->updateTrackingDate($id, date('Y-m-d'), 'Test MOM', 'Test Comment', $status);

if ($res) {
    echo "Success! Database updated.\n";
} else {
    echo "Failure! Database update failed.\n";
}
