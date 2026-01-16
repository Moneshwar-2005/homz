<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();

$db->exec("UPDATE timeline_master_steps SET requires_2d = 1 WHERE step_name LIKE '%2D%'");
$db->exec("UPDATE timeline_master_steps SET requires_3d = 1 WHERE step_name LIKE '%3D%'");
$db->exec("UPDATE timeline_master_steps SET requires_material_list = 1 WHERE step_name LIKE '%Material%'");

echo "Master steps flagged successfully!\n";
