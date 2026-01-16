<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();
$data = $db->query("SELECT step_name, payment_percentage FROM timeline_master_steps")->fetchAll(PDO::FETCH_ASSOC);
print_r($data);
