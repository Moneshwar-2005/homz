<?php
require_once 'app/bootstrap.php';
$db = new PDO('mysql:host=localhost;dbname=erp_v2', 'root', '');
$db->exec("ALTER TABLE projects ADD COLUMN present_address TEXT AFTER alternate_no");
echo "Migration successful: present_address column added.";
