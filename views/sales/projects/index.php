<?php
$breadcrumb = [
    'title' => 'Projects',
    'items' => [
        ['label' => 'Projects']
    ],
    'buttons' => []
];

if (PermissionMiddleware::hasPage('special_requests')) {
    $breadcrumb['buttons'][] = [
        'label' => 'View Requests',
        'icon' => 'bi bi-bell-fill',
        'link' => BASE_PATH . '/projects/requests',
        'class' => 'btn-action'
    ];
}

$breadcrumb['buttons'][] = [
    'label' => 'Export to Excel',
    'icon' => 'bi bi-file-earmark-excel',
    'onclick' => 'exportToExcel()',
    'class' => 'btn-action btn-outline-success ms-2'
];

if (PermissionMiddleware::hasAction('project_add')) {
    $breadcrumb['buttons'][] = [
        'label' => 'Add Project',
        'icon' => 'bi bi-plus-lg',
        'onclick' => 'addProject()',
        'class' => 'btn-action btn-primary-action'
    ];
}
include __DIR__ . '/../../components/breadcrumb.php';
?>

<ul class="nav nav-pills gap-2 mb-4" id="salesTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active px-4 py-2" id="registered-tab" data-bs-toggle="tab" type="button" role="tab"
            onclick="switchTab('registered')">Active</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link px-4 py-2" id="booked-tab" data-bs-toggle="tab" type="button" role="tab"
            onclick="switchTab('booked')">Booked</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link px-4 py-2" id="hold-tab" data-bs-toggle="tab" type="button" role="tab"
            onclick="switchTab('hold')">Hold</button>
    </li>
</ul>

<?php
$tableConfig = [
    'id' => 'salesTable',
    'title' => 'Estimates',

    'columns' => [
        'sno' => ['label' => 'S.No', 'visible' => true, 'locked' => true, 'sortable' => false],
        'project_reference' => ['label' => 'Project Reference', 'visible' => true, 'locked' => true, 'sortable' => true],
        'name' => ['label' => 'Customer Name', 'visible' => true, 'locked' => true, 'sortable' => true],
        'email' => ['label' => 'Email', 'visible' => true, 'sortable' => false],
        'project_name' => ['label' => 'Project', 'visible' => true, 'sortable' => true],
        'contact_no' => ['label' => 'Contact', 'visible' => true, 'sortable' => false],
        'branch_name' => ['label' => 'Branch', 'visible' => true, 'sortable' => true],
        'city_name' => ['label' => 'City', 'visible' => true, 'sortable' => true],
        'team_summary' => ['label' => 'Team', 'visible' => true, 'sortable' => false],
        'qc_status' => ['label' => 'QC Status', 'visible' => true, 'sortable' => true],
        'status' => ['label' => 'Status', 'visible' => true, 'sortable' => true]
    ],

    'search' => [
        'placeholder' => 'Search name / email / project name / project reference no',
        'fields' => ['name', 'email', 'project_name', 'project_reference']
    ],

    'filters' => [
        [
            'key' => 'city_id',
            'label' => 'City',
            'options' => array_map(fn($c) => [
                'value' => $c['id'],
                'label' => $c['name']
            ], array_filter($data['cities'], function ($c) use ($data) {
                if (empty($data['user_cities']))
                    return true;
                return in_array($c['id'], array_column($data['user_cities'], 'city_id'));
            }))
        ],
        [
            'key' => 'branch_id',
            'label' => 'Branch',
            'options' => array_map(fn($b) => [
                'value' => $b['id'],
                'label' => $b['branch_name'],
                'dataset' => ['city-id' => $b['city_id']]
            ], array_filter($data['branches'], function ($b) use ($data) {
                if (empty($data['user_branches']))
                    return true;
                return in_array($b['id'], array_column($data['user_branches'], 'branch_id'));
            }))
        ],
        [
            'key' => 'relationship_manager',
            'label' => 'Relationship Manager',
            'options' => array_map(fn($e) => [
                'value' => $e['employee_id'],
                'label' => $e['full_name'],
                'dataset' => ['city-id' => $e['city_id'], 'branch-id' => $e['branch_id']]
            ], $data['rms'])
        ],
        [
            'key' => 'designer',
            'label' => 'Designer',
            'options' => array_map(fn($e) => [
                'value' => $e['employee_id'],
                'label' => $e['full_name'],
                'dataset' => ['city-id' => $e['city_id'], 'branch-id' => $e['branch_id']]
            ], $data['designers'])
        ],
        [
            'key' => 'qc_team_member_id',
            'label' => 'QC Team',
            'options' => array_map(fn($e) => [
                'value' => $e['employee_id'],
                'label' => $e['full_name'],
                'dataset' => ['city-id' => $e['city_id'], 'branch-id' => $e['branch_id']]
            ], $data['qc_team'])
        ],
        [
            'key' => 'created_month',
            'label' => 'Created Month',
            'options' => array_map(fn($i) => [
                'value' => date('Y-m', strtotime("-$i months")),
                'label' => date('M Y', strtotime("-$i months"))
            ], range(0, 12))
        ],
        [
            'key' => 'booking_month',
            'label' => 'Booking Month',
            'options' => array_map(fn($i) => [
                'value' => date('Y-m', strtotime("-$i months")),
                'label' => date('M Y', strtotime("-$i months"))
            ], range(0, 12))
        ],
        [
            'key' => 'qc_status',
            'label' => 'QC Status',
            'options' => [
                ['value' => 'sent_to_qc', 'label' => 'Awaiting Assignment'],
                ['value' => 'qc_assigned', 'label' => 'Under Review'],
                ['value' => 'qc_head_review_pending', 'label' => 'Pending Head Approval'],
                ['value' => 'approved', 'label' => 'Verified & Approved'],
                ['value' => 'rejected', 'label' => 'Sent Back'],
            ]
        ]
    ],

    'initialFilters' => [
        'tab' => 'registered'
    ],
    'hideFilters' => !in_array($_SESSION['user_role'] ?? '', ['admin', 'superadmin']),
    'excludedTags' => ['tab'],
    'endpoint' => BASE_PATH . '/api/estimates'
];

include __DIR__ . '/../../components/advanced-table.php';
include_once __DIR__ . '/partials/modals/assign_team.php';
include __DIR__ . '/partials/modals/change_status.php';
include __DIR__ . '/partials/modals/booking_details.php';

?>
<script>
    // Default visible columns per tab. Keys listed here will be HIDDEN by default.
    const tabHiddenColumns = {
        booked:     ['email', 'contact_no', 'team_summary', 'status'],
        registered: ['email', 'contact_no', 'team_summary', 'status'],
        hold:       ['email', 'contact_no', 'team_summary', 'status']
    };

    function switchTab(tab) {
        erpTable.filter('salesTable', 'tab', tab);

        // Apply per-tab default column visibility
        const hiddenForTab = tabHiddenColumns[tab] || [];
        const s = erpTable.state['salesTable'];

        // Get all column keys from the checkboxes
        const allColKeys = Array.from(
            document.querySelectorAll('[id^="col_toggle_"]')
        ).map(el => el.id.replace('col_toggle_', ''));

        // Reset: show all non-locked columns, then hide only the tab defaults
        // (but preserve any user explicitly unchecked columns that are not in tab defaults)
        // Strategy: set hiddenColumns to exactly the tab defaults on tab switch
        s.hiddenColumns = [...hiddenForTab];

        // Sync checkboxes to reflect new visibility state
        allColKeys.forEach(key => {
            const cb = document.getElementById('col_toggle_' + key);
            if (!cb || cb.disabled) return;
            cb.checked = !hiddenForTab.includes(key);
        });

        erpTable.renderStyles('salesTable');

        // Update UI
        document.querySelectorAll('#salesTabs .nav-link').forEach(btn => btn.classList.remove('active'));
        document.getElementById(tab + '-tab').classList.add('active');
    }

    document.addEventListener('DOMContentLoaded', function () {
        const cityFilter = document.getElementById('filter_city_id');
        const branchFilter = document.getElementById('filter_branch_id');
        const rmFilter = document.getElementById('filter_relationship_manager');
        const designerFilter = document.getElementById('filter_designer');
        const qcFilter = document.getElementById('filter_qc_team_member_id');

        if (cityFilter && branchFilter) {
            const allBranches = Array.from(branchFilter.options);
            const allRMs = rmFilter ? Array.from(rmFilter.options) : [];
            const allDesigners = designerFilter ? Array.from(designerFilter.options) : [];
            const allQC = qcFilter ? Array.from(qcFilter.options) : [];

            function filterStaff() {
                const cityId = cityFilter.value;
                const branchId = branchFilter.value;

                const groups = [{
                    el: rmFilter,
                    all: allRMs,
                    key: 'relationship_manager'
                },
                {
                    el: designerFilter,
                    all: allDesigners,
                    key: 'designer'
                },
                {
                    el: qcFilter,
                    all: allQC,
                    key: 'qc_team_member_id'
                }
                ];

                groups.forEach(g => {
                    if (!g.el) return;
                    g.el.innerHTML = '';
                    g.el.appendChild(g.all[0]); // All option

                    g.all.slice(1).forEach(opt => {
                        const optCity = opt.dataset.cityId;
                        const optBranch = opt.dataset.branchId;

                        let show = true;
                        if (cityId && optCity && optCity != cityId) show = false;
                        if (branchId && optBranch && optBranch != branchId) show = false;

                        if (show) g.el.appendChild(opt);
                    });
                    g.el.value = '';
                    erpTable.filter('salesTable', g.key, '');
                });
            }

            cityFilter.addEventListener('change', function () {
                const selectedCityId = this.value;
                branchFilter.innerHTML = '';
                branchFilter.appendChild(allBranches[0]);

                allBranches.slice(1).forEach(option => {
                    const branchCityId = option.dataset.cityId;
                    if (!selectedCityId || branchCityId == selectedCityId) {
                        branchFilter.appendChild(option);
                    }
                });

                branchFilter.value = '';
                erpTable.filter('salesTable', 'branch_id', '');
                filterStaff();
            });

            branchFilter.addEventListener('change', filterStaff);
        }

        window.clearFilters = function() {
            erpTable.clearFilters('salesTable');
            if (cityFilter) cityFilter.value = '';
            if (branchFilter) branchFilter.value = '';
            if (typeof filterStaff === 'function') filterStaff();
        };

        // Apply column visibility for the initial tab on page load
        // (erpTable.init runs before this, so state is ready)
        const initialTab = (erpTable.state['salesTable']?.filters?.tab) || 'registered';
        // Defer to let erpTable finish initializing
        setTimeout(() => switchTab(initialTab), 0);

        // Handle direct action from dashboard (Auto-open Create Project)
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('action') === 'create') {
            if (typeof addProject === 'function') {
                setTimeout(() => {
                    addProject();
                    // Clean up URL without refreshing
                    const newUrl = window.location.pathname;
                    window.history.replaceState({}, document.title, newUrl);
                }, 500); // Slight delay to ensure DOM is ready
            }
        }
    });
</script>

<style>
    /* Premium Nav Pills Style */
    .nav-pills .nav-link {
        color: #6c757d;
        font-size: 0.9rem;
        font-weight: 500;
        border-radius: 12px;
        padding: 10px 24px;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        border: 1px solid transparent;
    }

    .nav-pills .nav-link:hover {
        background-color: #f1f5f9;
        color: #1e293b;
    }

    .nav-pills .nav-link.active {
        background-color: #fff;
        color: #4361ee;
        font-weight: 700;
        border-color: #e2e8f0;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
    }

    /* ── Column Width Constraints ───────────────────────── */
    #salesTable { table-layout: fixed; width: 100%; }

    #salesTable .col-sno            { width: 52px;  min-width: 52px; }
    #salesTable .col-project_reference { width: 155px; min-width: 140px; }
    #salesTable .col-name           { width: 220px; min-width: 180px; }
    #salesTable .col-email          { width: 190px; min-width: 160px; }
    #salesTable .col-project_name   { width: 160px; min-width: 120px; }
    #salesTable .col-contact_no     { width: 130px; min-width: 110px; }
    #salesTable .col-branch_name    { width: 100px; min-width: 80px;  }
    #salesTable .col-city_name      { width: 100px; min-width: 80px;  }
    #salesTable .col-team_summary   { width: 180px; min-width: 150px; }
    #salesTable .col-qc_status      { width: 130px; min-width: 110px; }
    #salesTable .col-status         { width: 100px; min-width: 90px;  }
    /* Actions column — always last */
    #salesTable thead th:last-child,
    #salesTable tbody td:last-child { width: 60px;  min-width: 60px; text-align: center; }

    /* Truncate long text in fixed cells */
    #salesTable tbody td { overflow: hidden; text-overflow: ellipsis; }
    /* Name cell: avatar + text block side by side, text wraps naturally */
    #salesTable .col-name > div            { align-items: flex-start !important; flex-wrap: nowrap; }
    #salesTable .col-name .customer-name-text {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        display: block;
        font-size: 0.875rem;
    }

    /* Table Redesign Styles */
    #salesTable tbody tr {
        transition: background-color 0.2s ease, box-shadow 0.2s ease;
        border-bottom: 1px solid #f1f5f9;
        /* Force position relative to allow z-index layering */
        position: relative;
    }

    #salesTable tbody tr:hover {
        background-color: #f8fafc !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);
        z-index: 10;
        /* slight bump on hover */
    }

    /* Magic CSS: If any dropdown inside this row is open, send this entire row to the absolute top of the screen stacking context so NO row underneath can intercept the hover! */
    #salesTable tbody tr:has(.dropdown-menu.show) {
        z-index: 1050 !important;
    }

    .project-ref-pill {
        background-color: #f1f5f9;
        color: #475569;
        font-weight: 600;
        font-size: 0.7rem;
        padding: 4px 10px;
        border-radius: 8px;
        letter-spacing: 0.025em;
        border: 1px solid #e2e8f0;
    }

    .customer-avatar {
        width: 34px;
        height: 34px;
        min-width: 34px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.78rem;
        letter-spacing: -0.02em;
    }

    .x-small {
        font-size: 0.75rem;
    }

    /* Team Summary Styles */
    .team-badges-container {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
        max-width: 250px;
    }

    .role-badge {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        color: #475569;
        padding: 2px 10px;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .role-badge small {
        color: #94a3b8;
        font-size: 0.65rem;
        margin-left: 4px;
        font-weight: 400;
    }

    /* Status Pill Styles */
    .status-pill {
        display: inline-flex;
        align-items: center;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.02em;
    }

    .status-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        margin-right: 8px;
    }

    .status-active {
        background: #dcfce7;
        color: #166534;
    }

    .status-active .status-dot {
        background: #22c55e;
        box-shadow: 0 0 8px #22c55e;
    }

    .status-booked {
        background: #dbeafe;
        color: #1e40af;
    }

    .status-booked .status-dot {
        background: #3b82f6;
        box-shadow: 0 0 8px #3b82f6;
    }

    .status-hold {
        background: #fef3c7;
        color: #92400e;
    }

    .status-hold .status-dot {
        background: #f59e0b;
        box-shadow: 0 0 8px #f59e0b;
    }

    .status-inactive {
        background: #f1f5f9;
        color: #475569;
    }

    .status-inactive .status-dot {
        background: #94a3b8;
    }

    /* Action Buttons */
    .btn-icon-light {
        width: 34px;
        height: 34px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        border: none;
        background: transparent;
        color: #94a3b8;
        transition: all 0.2s ease;
    }

    .btn-icon-light:hover {
        background: #f1f5f9;
        color: #1e293b;
    }

    /* Custom Dropdown for Actions */
    .dropdown-item {
        font-size: 0.85rem;
        font-weight: 500;
        color: #475569;
        transition: all 0.2s ease;
    }

    .dropdown-item:hover {
        background-color: #f8fafc;
        color: #1e293b;
        transform: translateX(4px);
    }
</style>

<?php include __DIR__ . '/partials/modals/edit_project.php'; ?>

<script>
    function exportToExcel() {
        const filters = erpTable.getFilters('salesTable');
        const search = erpTable.getSearch('salesTable');
        const queryParams = new URLSearchParams({ ...filters, search }).toString();
        window.location.href = window.BASE_PATH + '/api/project/export?' + queryParams;
    }
</script>
</script>