<?php

/**
 * ERP v2 Assign Permissions
 * Refactored for modularity. Line count reduced by ~40%.
 */
?>
<style>
    .permission-search {
        max-width: 320px;
    }

    .module-card {
        border-radius: 10px;
    }

    .module-header {
        font-weight: 600;
        font-size: 16px;
    }

    .page-box {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 12px;
    }

    .sub-box {
        padding-left: 22px;
        border-left: 2px solid #e5e7eb;
        margin-top: 10px;
    }

    .hidden {
        display: none;
    }

    .toggle-actions {
        cursor: pointer;
        color: #0d6efd;
    }

    .rotate {
        transform: rotate(180deg);
        transition: 0.2s ease;
    }

    .dropdown {
        position: relative;
    }

    .dropdown-content {
        display: none;
        position: absolute;
        width: 100%;
        background: #fff;
        border: 1px solid #ddd;
        max-height: 220px;
        overflow-y: auto;
        z-index: 10;
    }

    .dropdown-content a {
        display: block;
        padding: 8px 12px;
        color: #000;
        text-decoration: none;
    }

    .dropdown-content a:hover {
        background: #f1f1f1;
    }

    .show {
        display: block;
    }
</style>

<?php
$breadcrumb = [
    'title' => 'Assign Permissions',
    'items' => [['label' => 'Assign Permissions']],
    'buttons' => [
        [
            'label' => 'Manage Permissions',
            'icon' => 'bi bi-gear',
            'link' => '../superadmin/manage-permissions',
            'class' => 'btn-action'
        ]
    ]
];
include __DIR__ . '/../components/breadcrumb.php';
?>

<section class="section">
    <div class="container-fluid">
        <form method="POST" action="../superadmin/assign-permissions" id="permissionsForm">
            <!-- USER -->
            <div class="card mb-4">
                <div class="card-body">
                    <label class="fw-semibold">Select User</label>
                    <div class="dropdown">
                        <input id="employee_search" class="form-control" placeholder="Search employee"
                            onclick="document.getElementById('employeeDropdown').classList.add('show')"
                            oninput="filterEmployees()" autocomplete="off">
                        <div id="employeeDropdown" class="dropdown-content">
                            <?php foreach ($employees as $e): ?>
                                <a href="#" data-id="<?= htmlspecialchars($e['employee_id']) ?>">
                                    <?= htmlspecialchars($e['employee_id'] . ' - ' . $e['full_name']) ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <input type="hidden" name="employee_id" id="employee_id" required>
                </div>
            </div>

            <!-- SEARCH + GLOBAL -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <input id="permissionSearch" class="form-control permission-search" placeholder="Search modules">
                <button type="button" id="globalToggleBtn" class="btn btn-outline-dark btn-sm"
                    onclick="toggleAllPermissions()">Select All</button>
            </div>

            <!-- MODULES -->
            <?php foreach ($pagesByModule as $module => $modulePages):
                $moduleKey = md5($module); ?>
                <div class="card module-card module-section mb-4"
                    data-module-name="<?= strtolower(htmlspecialchars($module)) ?>">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="module-header"><?= htmlspecialchars($module) ?></span>
                            <button type="button" class="btn btn-sm btn-outline-dark" data-module="<?= $moduleKey ?>"
                                data-selected="false" onclick="toggleModulePermissions(this)">Select All</button>
                        </div>
                        <div class="row g-3">
                            <?php foreach ($modulePages as $page): ?>
                                <div class="col-md-4">
                                    <div class="page-box">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div class="form-check fw-semibold">
                                                <input type="checkbox" class="form-check-input page-checkbox"
                                                    name="assigned_pages[]" value="<?= (int) $page['id'] ?>"
                                                    id="page<?= (int) $page['id'] ?>" data-page="<?= (int) $page['id'] ?>"
                                                    data-module="<?= $moduleKey ?>">
                                                <label
                                                    for="page<?= (int) $page['id'] ?>"><?= htmlspecialchars($page['name']) ?></label>
                                            </div>
                                            <?php if (!empty($subPermissions[$page['id']])): ?>
                                                <span class="toggle-actions" onclick="toggleSubs(<?= (int) $page['id'] ?>)"><i
                                                        class="bi bi-chevron-down" id="chevron<?= (int) $page['id'] ?>"></i></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($subPermissions[$page['id']])): ?>
                                            <div class="sub-box hidden" id="subs<?= (int) $page['id'] ?>">
                                                <?php foreach ($subPermissions[$page['id']] as $sp): ?>
                                                    <div class="form-check small">
                                                        <input type="checkbox" class="form-check-input sub-checkbox"
                                                            name="assigned_sub_permissions[]" value="<?= (int) $sp['id'] ?>"
                                                            id="sub<?= (int) $sp['id'] ?>" data-page="<?= (int) $page['id'] ?>"
                                                            data-module="<?= $moduleKey ?>"
                                                            data-city-scope="<?= (int) ($sp['requires_city_scope'] ?? 0) ?>"
                                                            data-branch-scope="<?= (int) ($sp['requires_branch_scope'] ?? 0) ?>">
                                                        <label for="sub<?= (int) $sp['id'] ?>"
                                                            class="<?= ($sp['requires_city_scope'] || $sp['requires_branch_scope']) ? 'scoped-label' : '' ?>"
                                                            style="<?= ($sp['requires_city_scope'] || $sp['requires_branch_scope']) ? 'cursor:pointer;' : '' ?>">
                                                            <?= htmlspecialchars($sp['permission_name']) ?>
                                                            <?php if (!empty($sp['requires_city_scope'])): ?><i
                                                                    class="bi bi-geo-alt-fill text-info small"
                                                                    title="City Scope Required"></i><?php endif; ?>
                                                            <?php if (!empty($sp['requires_branch_scope'])): ?><i
                                                                    class="bi bi-building text-warning small"
                                                                    title="Branch Scope Required"></i><?php endif; ?>
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="text-end mt-4"><button class="btn btn-dark">Save Permissions</button></div>
        </form>
    </div>
</section>

<?php include 'partials/permission-modals.php'; ?>

<script>
    window.PERMISSION_DATA = {
        userPages: <?= json_encode($userPages, JSON_HEX_TAG) ?>,
        userSubs: <?= json_encode($userSubs, JSON_HEX_TAG) ?>,
        employees: <?= json_encode($employees, JSON_HEX_TAG) ?>,
        userCities: <?= json_encode($userCities, JSON_HEX_TAG) ?>,
        userBranches: <?= json_encode($userBranches, JSON_HEX_TAG) ?>
    };
</script>
<script src="<?= BASE_PATH ?>/public/js/assign-permissions.js?v=<?= time() ?>"></script>