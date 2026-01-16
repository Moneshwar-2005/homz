<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();

echo "--- projects ---\n";
$cols = $db->query("DESCRIBE projects")->fetchAll(PDO::FETCH_ASSOC);
foreach ($cols as $c) echo $c['Field'] . " (" . $c['Type'] . ")\n";

echo "\n--- project_documents ---\n";
$cols = $db->query("DESCRIBE project_documents")->fetchAll(PDO::FETCH_ASSOC);
foreach ($cols as $c) echo $c['Field'] . " (" . $c['Type'] . ")\n";
