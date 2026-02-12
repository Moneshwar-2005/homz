<?php
/**
 * Database Integrity Check
 * Identifies potential data integrity issues
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!defined('BASE_PATH'))
    define('BASE_PATH', '/ERP_V2');
require_once __DIR__ . '/../app/Core/Database.php';

echo "=== Database Integrity Check ===\n\n";

$db = Database::getConnection();
$issues = [];

// Check 1: Orphaned estimates (estimates without valid projects)
echo "Check 1: Orphaned Estimates\n";
$stmt = $db->query("
    SELECT COUNT(*) as count 
    FROM estimates 
    WHERE customer_id NOT IN (SELECT id FROM projects)
");
$result = $stmt->fetch(PDO::FETCH_ASSOC);
if ($result['count'] > 0) {
    echo "⚠️  Found {$result['count']} orphaned estimates\n";
    $issues[] = "Orphaned estimates: {$result['count']}";
} else {
    echo "✓ No orphaned estimates\n";
}

// Check 2: Users without employees
echo "\nCheck 2: Users Without Employee Records\n";
$stmt = $db->query("
    SELECT COUNT(*) as count 
    FROM users 
    WHERE employee_id NOT IN (SELECT employee_id FROM employee)
");
$result = $stmt->fetch(PDO::FETCH_ASSOC);
if ($result['count'] > 0) {
    echo "⚠️  Found {$result['count']} users without employee records\n";
    $issues[] = "Users without employees: {$result['count']}";
} else {
    echo "✓ All users have employee records\n";
}

// Check 3: Active projects without estimates
echo "\nCheck 3: Projects Without Estimates\n";
$stmt = $db->query("
    SELECT COUNT(*) as count 
    FROM projects 
    WHERE id NOT IN (SELECT DISTINCT customer_id FROM estimates WHERE customer_id IS NOT NULL)
");
$result = $stmt->fetch(PDO::FETCH_ASSOC);
if ($result['count'] > 0) {
    echo "ℹ️  Found {$result['count']} projects without estimates (may be intentional)\n";
} else {
    echo "✓ All projects have estimates\n";
}

// Check 4: Duplicate email addresses
echo "\nCheck 4: Duplicate Email Addresses\n";
$stmt = $db->query("
    SELECT email, COUNT(*) as count 
    FROM users 
    GROUP BY email 
    HAVING count > 1
");
$duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (count($duplicates) > 0) {
    echo "⚠️  Found " . count($duplicates) . " duplicate email addresses\n";
    foreach ($duplicates as $dup) {
        echo "   - {$dup['email']} ({$dup['count']} times)\n";
        $issues[] = "Duplicate email: {$dup['email']}";
    }
} else {
    echo "✓ No duplicate email addresses\n";
}

// Check 5: Inactive users with active sessions
echo "\nCheck 5: User Status Consistency\n";
$stmt = $db->query("
    SELECT COUNT(*) as count 
    FROM users 
    WHERE status = 'Inactive' AND token IS NOT NULL
");
$result = $stmt->fetch(PDO::FETCH_ASSOC);
if ($result['count'] > 0) {
    echo "ℹ️  Found {$result['count']} inactive users with tokens (may be pending password resets)\n";
} else {
    echo "✓ No inactive users with tokens\n";
}

// Check 6: Estimate items without estimates
echo "\nCheck 6: Orphaned Estimate Items\n";
try {
    $stmt = $db->query("
        SELECT COUNT(*) as count 
        FROM estimate_items 
        WHERE estimate_id NOT IN (SELECT id FROM estimates)
    ");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($result['count'] > 0) {
        echo "⚠️  Found {$result['count']} orphaned estimate items\n";
        $issues[] = "Orphaned estimate items: {$result['count']}";
    } else {
        echo "✓ No orphaned estimate items\n";
    }
} catch (Exception $e) {
    echo "ℹ️  estimate_items table may not exist or has different structure\n";
}

// Summary
echo "\n=== Summary ===\n";
if (empty($issues)) {
    echo "✅ No critical data integrity issues found!\n";
} else {
    echo "⚠️  Found " . count($issues) . " potential issues:\n";
    foreach ($issues as $issue) {
        echo "   - $issue\n";
    }
}

echo "\n";
exit(empty($issues) ? 0 : 1);
