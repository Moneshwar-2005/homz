<?php
/**
 * Migration: Add Product Management permissions
 * 
 * This creates:
 * 1. The "Products" page (if not existing with right slug)
 * 2. Sub-permissions: product_add, product_edit, product_delete, product_approve, product_manage_groups
 * 
 * Run: C:\xampp\php\php.exe database/migrations/add_product_permissions.php
 */

require __DIR__ . '/../../app/bootstrap.php';

$db = Database::getConnection();

try {
    $db->beginTransaction();

    // Check if products page already exists
    $stmt = $db->prepare("SELECT id FROM pages WHERE slug = 'products'");
    $stmt->execute();
    $page = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($page) {
        $pageId = $page['id'];
        echo "Products page already exists with ID: $pageId\n";

        // Update the link to /sales/products
        $db->prepare("UPDATE pages SET link = '/sales/products', name = 'Products' WHERE id = ?")
            ->execute([$pageId]);
        echo "Updated page link to /sales/products\n";
    } else {
        // Create the products page
        $stmt = $db->prepare("INSERT INTO pages (name, module, slug, icon, link) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(['Products', 'Sales', 'products', 'bi bi-box-seam', '/sales/products']);
        $pageId = $db->lastInsertId();
        echo "Created Products page with ID: $pageId\n";
    }

    // Define sub-permissions
    $subPermissions = [
        ['slug' => 'product_add', 'permission_name' => 'Add Product', 'requires_city_scope' => 0, 'requires_branch_scope' => 0],
        ['slug' => 'product_edit', 'permission_name' => 'Edit Product', 'requires_city_scope' => 0, 'requires_branch_scope' => 0],
        ['slug' => 'product_delete', 'permission_name' => 'Delete Product', 'requires_city_scope' => 0, 'requires_branch_scope' => 0],
        ['slug' => 'product_approve', 'permission_name' => 'Approve/Reject Product', 'requires_city_scope' => 0, 'requires_branch_scope' => 0],
        ['slug' => 'product_manage_groups', 'permission_name' => 'Manage Pricing Groups', 'requires_city_scope' => 0, 'requires_branch_scope' => 0],
    ];

    foreach ($subPermissions as $sp) {
        // Check if already exists
        $check = $db->prepare("SELECT id FROM sub_permissions WHERE page_id = ? AND slug = ?");
        $check->execute([$pageId, $sp['slug']]);

        if ($check->fetch()) {
            echo "Sub-permission '{$sp['slug']}' already exists, skipping.\n";
            continue;
        }

        $stmt = $db->prepare("INSERT INTO sub_permissions (page_id, slug, permission_name, requires_city_scope, requires_branch_scope) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$pageId, $sp['slug'], $sp['permission_name'], $sp['requires_city_scope'], $sp['requires_branch_scope']]);
        echo "Created sub-permission: {$sp['permission_name']} ({$sp['slug']})\n";
    }

    $db->commit();
    echo "\n✓ Product permissions migration completed successfully!\n";
    echo "\nNext steps:\n";
    echo "1. Go to Super Admin → Assign Permissions\n";
    echo "2. Assign 'Products' page to users who need access\n";
    echo "3. Assign sub-permissions:\n";
    echo "   - 'Add Product' — for users who can create new products\n";
    echo "   - 'Edit Product' — for users who can modify products\n";
    echo "   - 'Delete Product' — for users who can remove products\n";
    echo "   - 'Approve/Reject Product' — for admins who approve product requests\n";
    echo "   - 'Manage Pricing Groups' — for admins who manage city groups\n";

} catch (Exception $e) {
    $db->rollBack();
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
