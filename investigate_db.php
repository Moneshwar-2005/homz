<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();

function describe($table)
{
    global $db;
    echo "\nTable: $table\n";
    $stmt = $db->query("DESCRIBE $table");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        print_r($row);
    }
}

describe('timeline_master_steps');
describe('project_timeline_tracking');
