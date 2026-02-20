<?php
require_once __DIR__ . '/public/index.php';
$container = new Container();
$service = $container->resolve(ProjectService::class);
$timeline = $service->getAdvancedTimeline(2457);
foreach ($timeline as $t) {
    if ($t['id'] == 407) {
        echo "Step 407:\n";
        echo "Ideal: " . $t['step_ideal'] . "\n";
        echo "Base: " . $t['base_expected'] . "\n";
        echo "Expected: " . $t['expected_amount'] . "\n";
        echo "Deficit: " . ($t['adjustment_amount'] ?? 'N/A') . "\n";
        print_r($t);
    }
}
