<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();
$cols = $db->query("DESCRIBE estimates")->fetchAll(PDO::FETCH_ASSOC);
foreach ($cols as $c) {
    echo $c['Field'] . "\n";
}
