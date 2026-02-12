<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== ERP V2 Basic System Test ===\n\n";

// Test 1: Database Connection
echo "Test 1: Database Connection\n";
try {
    if (!defined('BASE_PATH'))
        define('BASE_PATH', '/ERP_V2');
    require_once __DIR__ . '/../app/Core/Database.php';
    $db = Database::getConnection();
    echo "✓ Database connection successful\n";
    echo "  Database: " . DB_NAME . "\n\n";
} catch (Exception $e) {
    echo "✗ Database connection failed: " . $e->getMessage() . "\n\n";
    exit(1);
}

// Test 2: Autoloader
echo "Test 2: Autoloader\n";
try {
    require_once __DIR__ . '/../app/bootstrap.php';
    echo "✓ Bootstrap loaded successfully\n\n";
} catch (Exception $e) {
    echo "✗ Bootstrap failed: " . $e->getMessage() . "\n\n";
    exit(1);
}

// Test 3: User Repository
echo "Test 3: User Repository\n";
try {
    $userRepo = new UserRepository();
    $stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE status = 'Active'");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "✓ UserRepository instantiated\n";
    echo "  Active users in database: " . $result['count'] . "\n\n";
} catch (Exception $e) {
    echo "✗ UserRepository failed: " . $e->getMessage() . "\n\n";
}

// Test 4: Dependency Injection Container
echo "Test 4: Dependency Injection Container\n";
try {
    $container = new Container();
    $authController = $container->resolve('AuthController');
    echo "✓ Container resolved AuthController\n";
    echo "  Class: " . get_class($authController) . "\n\n";
} catch (Exception $e) {
    echo "✗ Container failed: " . $e->getMessage() . "\n\n";
}

// Test 5: Check critical tables
echo "Test 5: Database Tables\n";
$tables = ['users', 'employee', 'projects', 'estimates', 'permissions'];
foreach ($tables as $table) {
    try {
        $stmt = $db->query("SELECT COUNT(*) FROM $table");
        $count = $stmt->fetchColumn();
        echo "✓ Table '$table' exists ($count records)\n";
    } catch (Exception $e) {
        echo "✗ Table '$table' missing or error\n";
    }
}

echo "\n=== Test Complete ===\n";
