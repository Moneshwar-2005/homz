<?php
// Simple router test script

// Setup environment
error_reporting(E_ALL);
ini_set('display_errors', 1);
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/ERP_V2/api/employees';
echo "DEBUG: Setting up session...\n";
$_SESSION = [
    'user_id' => 1,
    'user_role' => 'Admin',
    'employee_id' => 'HZI001'
];

echo "DEBUG: Defining BASE_PATH...\n";
if (!defined('BASE_PATH'))
    define('BASE_PATH', '/ERP_V2');

echo "DEBUG: Requiring bootstrap...\n";
require_once __DIR__ . '/../app/bootstrap.php';
echo "DEBUG: Bootstrap loaded.\n";

// Capture output
echo "DEBUG: Requiring web.php...\n";
ob_start();
require_once __DIR__ . '/../routes/web.php';
$output = ob_get_clean();

echo "DEBUG: Response from /api/employees:\n";
echo $output;
echo "\n";
