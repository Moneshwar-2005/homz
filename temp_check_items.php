<?php
require 'app/Core/Database.php';
$db = Database::connect();
$stmt = Database::getConnection()->prepare("SELECT id, product_name, category, scope, offer_price, active_status FROM estimate_items WHERE estimate_id = 1");
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Items for Estimate 1:\n";
foreach ($items as $i) {
    echo "ID: {$i['id']}, Name: {$i['product_name']}, Cat: {$i['category']}, Scope: {$i['scope']}, Price: {$i['offer_price']}, Status: {$i['active_status']}\n";
}
