<?php
/**
 * Controller Dependency Injection Test
 * Verifies all controllers can be instantiated via DI container
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!defined('BASE_PATH'))
    define('BASE_PATH', '/ERP_V2');
require_once __DIR__ . '/../app/bootstrap.php';

echo "=== Controller DI Test ===\n\n";

$controllers = [
    'Auth/AuthController',
    'HR/EmployeeController',
    'Sales/EstimateController',
    'Sales/EstimateAjaxController',
    'Sales/ProjectController',
    'Sales/QCController',
    'Sales/ProductController',
    'Sales/RequestController',
    'Admin/SuperAdminPermissionController',
    'Admin/SuperAdminManagePermissionController',
    'Admin/ComplimentaryController',
    'Shared/DashboardController',
    'Shared/NotificationController'
];

$container = new Container();
$passed = 0;
$failed = 0;

foreach ($controllers as $controllerPath) {
    $parts = explode('/', $controllerPath);
    $className = end($parts);

    try {
        // Load the controller file
        require_once __DIR__ . "/../app/Controllers/$controllerPath.php";

        // Try to resolve via container
        $instance = $container->resolve($className);

        echo "✓ $className instantiated successfully\n";
        $passed++;
    } catch (Exception $e) {
        echo "✗ $className failed: " . $e->getMessage() . "\n";
        $failed++;
    }
}

echo "\n=== Results ===\n";
echo "Passed: $passed\n";
echo "Failed: $failed\n";
echo "Total: " . ($passed + $failed) . "\n";

exit($failed > 0 ? 1 : 0);
