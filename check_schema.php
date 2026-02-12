<?php
$pdo = new PDO("mysql:host=localhost;dbname=erp_v2;charset=utf8mb4", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function describe($db, $table)
{
    echo "--- $table ---\n";
    try {
        $stmt = $db->query("DESCRIBE $table");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $col) {
            echo "{$col['Field']} | {$col['Type']}\n";
        }
    } catch (Exception $e) {
        echo "Missing or Error: " . $e->getMessage() . "\n";
    }
}

describe($pdo, 'project_timeline_tracking');
describe($pdo, 'project_documents');
describe($pdo, 'estimates');
describe($pdo, 'timeline_master_steps');
