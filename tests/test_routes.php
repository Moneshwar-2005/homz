<?php
/**
 * Route Definition Test
 * Verifies all routes point to existing controller files
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!defined('BASE_PATH'))
    define('BASE_PATH', '/ERP_V2');
require_once __DIR__ . '/../app/bootstrap.php';

echo "=== Route Definition Test ===\n\n";

$routeFile = __DIR__ . '/../routes/web.php';
$content = file_get_contents($routeFile);

// Extract all route definitions
preg_match_all("/route\(['\"](?:GET|POST)['\"],\s*['\"][^'\"]+['\"],\s*['\"](.*?)@(.*?)['\"]\)/", $content, $matches);

$routes = [];
for ($i = 0; $i < count($matches[0]); $i++) {
    $routes[] = [
        'controller' => $matches[1][$i],
        'action' => $matches[2][$i],
        'full' => $matches[0][$i]
    ];
}

echo "Found " . count($routes) . " route definitions\n\n";

$passed = 0;
$failed = 0;
$issues = [];

foreach ($routes as $route) {
    $controllerPath = __DIR__ . "/../app/Controllers/" . $route['controller'] . ".php";

    if (!file_exists($controllerPath)) {
        echo "✗ Missing controller file: " . $route['controller'] . "\n";
        $issues[] = "Missing: " . $route['controller'];
        $failed++;
        continue;
    }

    // Check if action method exists
    require_once $controllerPath;
    $parts = explode('/', $route['controller']);
    $className = end($parts);

    if (!class_exists($className)) {
        echo "✗ Class not found: $className\n";
        $issues[] = "Class not found: $className";
        $failed++;
        continue;
    }

    if (!method_exists($className, $route['action'])) {
        echo "✗ Method not found: {$className}::{$route['action']}()\n";
        $issues[] = "Method not found: {$className}::{$route['action']}()";
        $failed++;
        continue;
    }

    $passed++;
}

echo "\n=== Results ===\n";
echo "✓ Valid routes: $passed\n";
if ($failed > 0) {
    echo "✗ Invalid routes: $failed\n";
    echo "\nIssues:\n";
    foreach ($issues as $issue) {
        echo "  - $issue\n";
    }
}
echo "Total routes: " . ($passed + $failed) . "\n";

exit($failed > 0 ? 1 : 0);
