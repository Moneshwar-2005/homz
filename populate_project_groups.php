<?php
require_once __DIR__ . '/app/bootstrap.php';
$db = Database::getConnection();

// Mock repo to use the logic
require_once __DIR__ . '/app/Repositories/Sales/ProjectRepository.php';
$repo = new ProjectRepository();

$projects = $db->query("SELECT id, city, created_at FROM projects WHERE price_group_id IS NULL OR price_group_id = ''")->fetchAll(PDO::FETCH_ASSOC);

echo "Found " . count($projects) . " projects to update.\n";

foreach ($projects as $p) {
    if (!$p['city']) continue;
    $date = date('Y-m-d', strtotime($p['created_at']));
    $groupId = $repo->getGroupId($p['city'], $date);
    if ($groupId) {
        $db->prepare("UPDATE projects SET price_group_id = ? WHERE id = ?")->execute([$groupId, $p['id']]);
        echo "Updated project {$p['id']} with group {$groupId}\n";
    }
}
echo "Done!\n";
