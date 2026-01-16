<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();
$data = $db->query("SELECT id, name, status, booking_date FROM projects WHERE status = 'hold'")->fetchAll(PDO::FETCH_ASSOC);
print_r($data);
