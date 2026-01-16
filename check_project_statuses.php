<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();
$statuses = $db->query("SELECT DISTINCT status FROM projects")->fetchAll(PDO::FETCH_COLUMN);
print_r($statuses);
