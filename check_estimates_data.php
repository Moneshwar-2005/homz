<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();
$data = $db->query("SELECT quote_reference, quote_no FROM estimates LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
print_r($data);
