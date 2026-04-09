<?php
$normalizedColumns = [];
$initialHidden = [];
foreach ($tableConfig['columns'] as $key => $val) {
    if (is_array($val)) {
        $normalizedColumns[$key] = [
            'label' => $val['label'] ?? '',
            'visible' => $val['visible'] ?? true,
            'locked' => $val['locked'] ?? false,
            'sortable' => $val['sortable'] ?? false,
        ];
    } else {
        $normalizedColumns[$key] = [
            'label' => $val,
            'visible' => true,
            'locked' => false,
            'sortable' => false,
        ];
    }
    if (!$normalizedColumns[$key]['visible']) {
        $initialHidden[] = $key;
    }
}
?>
<style>
    .advanced-table-container .card {
        border-radius: 32px;
        border: 1px solid rgba(0,0,0,0.05);
        box-shadow: 0 40px 100px -20px rgba(0,0,0,0.03);
        overflow: hidden;
    }

    .advanced-table-container .filter-section {
        background-color: #fff;
        border-bottom: 2px solid #f8fafc;
        padding: 1.5rem;
    }

    .advanced-table-container .form-control, 
    .advanced-table-container .form-select {
        border-radius: 10px;
        border: 1.5px solid #eef2f6;
        padding: 0.6rem 1rem;
        font-size: 0.875rem;
        color: #475569;
        transition: all 0.2s ease;
    }

    .advanced-table-container .form-control:focus, 
    .advanced-table-container .form-select:focus {
        border-color: #4361ee;
        box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.1);
        background-color: #fff;
    }

    .advanced-table-container .sort-header {
        cursor: pointer;
        user-select: none;
        white-space: nowrap;
        background-color: #f8fafc;
        color: #64748b;
        font-weight: 800;
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        padding: 20px 24px !important;
        border-top: none !important;
        border-bottom: 1px solid #f1f5f9 !important;
    }

    .advanced-table-container .sort-header:hover {
        background-color: #f1f5f9;
        color: #1e293b;
    }

    .advanced-table-container .table tbody td {
        padding: 16px 20px !important;
        border-bottom: 1px solid #f8fafc;
        white-space: nowrap;
    }

    .advanced-table-container .table thead th {
        border-bottom: 2px solid #f1f5f9;
        white-space: nowrap;
    }

    .advanced-table-container .card-title {
        font-size: 1rem;
        font-weight: 700;
        color: #1e293b;
        margin: 0;
    }

    .advanced-table-container .btn-outline-secondary {
        border-radius: 10px;
        border: 1.5px solid #eef2f6;
        color: #64748b;
        font-weight: 600;
        font-size: 0.875rem;
    }

    .advanced-table-container .btn-outline-secondary:hover {
        background-color: #f1f5f9;
        border-color: #cbd5e1;
        color: #1e293b;
    }

</style>
<div class="advanced-table-container">
    <div class="card mb-4 border-0">
        <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center border-bottom">
            <div class="d-flex align-items-center gap-3">
                <i class="bi bi-list-task fs-5 text-primary me-1"></i>
                <h5 class="card-title fw-bold text-dark mb-0"><?= $tableConfig['title'] ?></h5>
            </div>

            <!-- Global Search -->
            <?php if (isset($tableConfig['search'])): ?>
            <div class="flex-grow-1 mx-4" style="max-width: 400px;">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-0"><i class="bi bi-search text-muted"></i></span>
                    <input
                        type="text"
                        class="form-control border-0 bg-light"
                        placeholder="<?= $tableConfig['search']['placeholder'] ?>"
                        oninput="erpTable.search('<?= $tableConfig['id'] ?>', this.value)"
                        style="outline: none; box-shadow: none;">
                </div>
            </div>
            <?php endif; ?>

            <div class="d-flex align-items-center gap-2">
                <!-- Advanced Filters Button (Conditional) -->
                <?php if (!($tableConfig['hideFilters'] ?? false)): ?>
                    <div class="btn-group btn-group-sm rounded-pill border overflow-hidden p-0 bg-light">
                        <button class="btn btn-light border-0 px-3 fw-bold" type="button" 
                                onclick="erpTable.toggleFilters('<?= $tableConfig['id'] ?>')">
                            <i class="bi bi-sliders me-1 text-primary"></i> Filter
                        </button>
                        <button class="btn btn-light border-0 px-2" type="button" 
                                title="Clear All Filters"
                                onclick="if(typeof clearFilters === 'function') clearFilters(); else erpTable.clearFilters('<?= $tableConfig['id'] ?>')">
                            <i class="bi bi-x-circle text-danger"></i>
                        </button>
                    </div>
                <?php endif; ?>

                <!-- Column selector -->
                <div class="dropdown">
                    <button class="btn btn-outline-secondary dropdown-toggle btn-sm px-3" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-columns-gap me-1 text-muted"></i> Columns
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 p-2">
                        <?php foreach ($normalizedColumns as $key => $col): ?>
                            <li>
                                <div class="form-check dropdown-item py-1 rounded-3 d-flex align-items-center">
                                    <input
                                        class="form-check-input mt-0"
                                        type="checkbox"
                                        <?= $col['visible'] ? 'checked' : '' ?>
                                        <?= $col['locked'] ? 'disabled' : '' ?>
                                        onchange="erpTable.toggleColumn('<?= $tableConfig['id'] ?>', '<?= $key ?>')"
                                        id="col_toggle_<?= $key ?>">
                                    <label class="form-check-label w-100 ms-2" style="cursor: pointer; font-size: 0.85rem;" for="col_toggle_<?= $key ?>">
                                        <?= $col['label'] ?>
                                    </label>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Limit Selector -->
                <div style="min-width: 110px;">
                    <select
                        class="form-select form-select-sm"
                        onchange="erpTable.setLimit('<?= $tableConfig['id'] ?>', this.value)">
                        <option value="10">10 Rows</option>
                        <option value="25">25 Rows</option>
                        <option value="50">50 Rows</option>
                        <option value="100">100 Rows</option>
                        <option value="5000">All</option>
                    </select>
                </div>
            </div>
        </div>

        <?php if (!($tableConfig['hideFilters'] ?? false)): ?>
        <div class="filter-section d-none" id="filter_section_<?= $tableConfig['id'] ?>">
            <div class="row g-4">
                <?php
                $groupMeta = [
                    'LOCATION' => ['icon' => 'bi-geo-alt-fill', 'keys' => ['city_id', 'branch_id']],
                    'TEAM ASSIGNMENT' => ['icon' => 'bi-people-fill', 'keys' => ['relationship_manager', 'designer', 'qc_team_member_id']],
                    'TIMELINE FILTER' => ['icon' => 'bi-calendar-event-fill', 'keys' => ['created_month', 'booking_month']]
                ];

                $filtersByKey = [];
                foreach ($tableConfig['filters'] as $f) {
                    $filtersByKey[$f['key']] = $f;
                }

                foreach ($groupMeta as $groupLabel => $meta):
                    $availableKeys = array_intersect($meta['keys'], array_keys($filtersByKey));
                    if (empty($availableKeys)) continue;
                ?>
                    <div class="col-lg-4">
                        <div class="p-3 rounded-4 border border-dashed h-100" style="background-color: #fbfcfe; border-color: #cbd5e1 !important;">
                            <div class="d-flex align-items-center mb-3">
                                <span class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 24px; height: 24px;">
                                    <i class="bi <?= $meta['icon'] ?>" style="font-size: 0.75rem;"></i>
                                </span>
                                <h6 class="mb-0 text-muted fw-bold" style="font-size: 0.8rem; letter-spacing: 0.05em;"><?= $groupLabel ?></h6>
                            </div>
                            <div class="row g-2">
                                <?php foreach ($availableKeys as $key): 
                                    $f = $filtersByKey[$key];
                                ?>
                                    <div class="col-6">
                                        <select
                                            class="form-select border-0 shadow-sm"
                                            id="filter_<?= $f['key'] ?>"
                                            style="height: 42px; border-radius: 12px; font-size: 0.85rem;"
                                            onchange="erpTable.filter('<?= $tableConfig['id'] ?>','<?= $f['key'] ?>',this.value)">
                                            <option value="">All</option>
                                            <?php foreach ($f['options'] as $o): ?>
                                                <option value="<?= $o['value'] ?>"
                                                    <?php if (!empty($o['dataset'])): ?>
                                                        <?php foreach ($o['dataset'] as $dKey => $dVal): ?>
                                                            data-<?= $dKey ?>="<?= $dVal ?>"
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>><?= $o['label'] ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <label class="d-block mt-2 text-muted fw-bold text-uppercase ms-1" style="font-size: 0.65rem; letter-spacing: 0.05em;"><?= $f['label'] ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>                              
                <!-- Any ungrouped filters -->
                <?php 
                $groupedKeys = [];
                foreach($groupMeta as $m) $groupedKeys = array_merge($groupedKeys, $m['keys']);
                
                foreach ($tableConfig['filters'] as $f): 
                    if (in_array($f['key'], $groupedKeys)) continue;
                ?>
                    <div class="col-lg-2">
                        <select
                            class="form-select border shadow-sm"
                            id="filter_<?= $f['key'] ?>"
                            style="height: 42px; border-radius: 12px;"
                            onchange="erpTable.filter('<?= $tableConfig['id'] ?>','<?= $f['key'] ?>',this.value)">
                            <option value="">All</option>
                            <?php foreach ($f['options'] as $o): ?>
                                <option value="<?= $o['value'] ?>"
                                    <?php if (!empty($o['dataset'])): ?>
                                        <?php foreach ($o['dataset'] as $dKey => $dVal): ?>
                                            data-<?= $dKey ?>="<?= $dVal ?>"
                                        <?php endforeach; ?>
                                    <?php endif; ?>><?= $o['label'] ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label class="d-block mt-1 text-muted fw-bold text-uppercase ms-1" style="font-size: 0.65rem;"><?= $f['label'] ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Active Filters Display -->
        <div class="px-4 pt-3 pb-1" id="active_filters_<?= $tableConfig['id'] ?>" 
             data-excluded-tags="<?= htmlspecialchars(json_encode($tableConfig['excludedTags'] ?? [])) ?>">
            <!-- Tags populated by JS -->
        </div>



        <div class="card-body p-0">
            <div class="table-responsive bg-white erp-table-scroller" style="min-height: 400px; overflow-x: auto !important;">
                <table class="table table-hover mb-0" id="<?= $tableConfig['id'] ?>">
                    <thead>
                        <tr>
                            <?php foreach ($normalizedColumns as $key => $col): ?>
                                <th class="col-<?= $key ?> sort-header <?= $col['sortable'] ? '' : 'no-sort' ?>"
                                    <?= $col['sortable'] ? 'data-sort="' . $key . '" onclick="erpTable.sortBy(\'' . $tableConfig['id'] . '\', \'' . $key . '\')"' : '' ?>>
                                    <?= $col['label'] ?>
                                    <?php if ($col['sortable']): ?>
                                        <i class="bi bi-arrow-down-up sort-icon ms-1 opacity-25" style="font-size: 0.7rem;"></i>
                                    <?php endif; ?>
                                </th>
                            <?php endforeach; ?>
                            <th class="sort-header no-sort">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="table-border-bottom-0">
                        <!-- Content loaded via AJAX -->
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer bg-white py-3 px-4 border-top-0">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                <div class="text-muted small fw-medium" id="pagination_info_<?= $tableConfig['id'] ?>">
                    Showing 0 to 0 of 0 entries
                </div>
                <nav aria-label="Table navigation">
                    <ul class="pagination pagination-sm mb-0 gap-1" id="<?= $tableConfig['id'] ?>_pagination">
                        <!-- Pagination links -->
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        erpTable.init(
            '<?= $tableConfig['id'] ?>',
            '<?= $tableConfig['endpoint'] ?>',
            <?= json_encode($tableConfig['search']['fields']) ?>,
            <?= json_encode($initialHidden) ?>,
            <?= json_encode($tableConfig['initialFilters'] ?? (object)[]) ?>
        );
    });

    // Hard Override: Prevent multiple dropdowns from staying open simultaneously inside any Data-Table
    document.addEventListener('show.bs.dropdown', function(event) {
        if (!event.target.closest('.table-responsive')) return;
        
        // Find ALL currently open dropdown menus in this specific table wrapper
        const wrapper = event.target.closest('.table-responsive');
        wrapper.querySelectorAll('.dropdown-menu.show').forEach(menu => {
            const toggleElement = menu.previousElementSibling;
            // Only hide the ones that are NOT the one currently being opened
            if (toggleElement && toggleElement !== event.target) {
                const bsInstance = bootstrap.Dropdown.getInstance(toggleElement);
                if (bsInstance) bsInstance.hide();
            }
        });
    });
</script>