<?php
$repo = new SidebarRepository();
$employeeId = $_SESSION['user_employee_id'] ?? null;
$sidebarTree = $repo->getSidebarTree($employeeId);


$module_icons = [
    'HR' => 'assets/icons/sidebar/hr_icon.png',
    'Sales' => 'assets/icons/sidebar/sales_icon.png',
    'My HR' => 'assets/icons/sidebar/assign.png',
    'Presales' => 'assets/icons/sidebar/presales_icon.png',
    'Management' => 'assets/icons/sidebar/management_icon.png',
    'Designers' => 'assets/icons/sidebar/designer_icon.png',
    'Marketing' => 'assets/icons/sidebar/marketing_icon.png',
    'CRM' => 'assets/icons/sidebar/crm_icon.png',
    'Operations' => 'assets/icons/sidebar/operations_icon.png',
    'Accounts' => 'assets/icons/sidebar/accounts_icon.png',
    'IT' => 'assets/icons/sidebar/it_icon.png',
    'Architects' => 'assets/icons/sidebar/architect_icon.png',
    'Admin' => 'assets/icons/sidebar/admin_icon.png',
    'Superadmin' => 'bi bi-shield-lock-fill',
    'Super Admin Panel' => 'bi bi-shield-lock-fill',
];

$currentUri = str_replace(BASE_PATH, '', $_SERVER['REQUEST_URI']);
$currentUri = strtok($currentUri, '?'); // Remove query string
$currentUri = rtrim($currentUri, '/'); // Normalize trailing slash
?>

<aside id="sidebar" class="sidebar d-flex flex-column justify-content-between">
    <ul class="sidebar-nav">

        <!-- Dashboard -->
        <li class="nav-item">
            <a class="nav-link <?= ($currentUri === '/dashboard' || $currentUri === '') ? 'active' : '' ?>"
                href="<?= BASE_PATH ?>/dashboard" title="Dashboard">
                <i class="bi bi-house-door"></i>
            </a>
        </li>

        <!-- Modules -->
        <?php
        foreach ($sidebarTree as $module => $pages):
            $module_icon = $module_icons[$module] ?? 'bi bi-folder';
            $isModuleActive = false;

            // Check if any page in this module is active
            foreach ($pages as $page) {
                // Normalize page link
                $pageLink = rtrim($page['link'], '/');
                if ($currentUri === $pageLink || ($pageLink !== '' && strpos($currentUri, $pageLink) === 0)) {
                    $isModuleActive = true;
                    break;
                }
            }
            ?>

            <li class="nav-item position-relative">
                <a class="nav-link sidebar-icon-link <?= $isModuleActive ? 'active' : '' ?>" href="#"
                    title="<?= htmlspecialchars($module) ?>">
                    <?php if (str_ends_with($module_icon, '.png')): ?>
                        <img src="<?= BASE_PATH ?>/public/<?= $module_icon ?>"
                            style="width:25px; <?= $isModuleActive ? '' : 'filter: grayscale(1) opacity(0.7); transition: all 0.3s;' ?>">
                    <?php else: ?>
                        <i class="<?= $module_icon ?>"></i>
                    <?php endif; ?>
                </a>

                <!-- Flyout Pages -->
                <ul class="submenu flyout">
                    <li class="flyout-header"><?= htmlspecialchars($module) ?></li>
                    <?php foreach ($pages as $p):
                        $pLink = rtrim($p['link'], '/');
                        $isPageActive = ($currentUri === $pLink);
                        ?>
                        <li>
                            <a href="<?= BASE_PATH ?><?= $p['link']; ?>" title="<?= $p['name']; ?>"
                                class="<?= $isPageActive ? 'active' : '' ?>">
                                <i class="<?= $p['icon']; ?>"></i>
                                <?= $p['name']; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </li>
        <?php endforeach; ?>

    </ul>

    <!-- Bottom -->
    <ul class="sidebar-nav mt-auto">
        <li class="nav-item">
            <a class="nav-link <?= ($currentUri === '/guide') ? 'active' : '' ?>" title="User Guide"
                href="<?= BASE_PATH ?>/guide">
                <i class="bi bi-question-circle-fill"></i>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($currentUri === '/settings') ? 'active' : '' ?>" title="Settings"
                href="#">
                <i class="bi bi-gear-fill"></i>
            </a>
        </li>
    </ul>
</aside>