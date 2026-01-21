<?php
// views/sales/projects/designer_availability.php

$designers = $designers ?? [];
$filters = $filters ?? [];
$cities = $cities ?? [];
$branches = $branches ?? [];

// Calculate stats for the summary bar
$totalDesigners = count($designers);
$availableNow = count(array_filter($designers, fn($d) => $d['booked_count'] == 0));
$busyDesigners = $totalDesigners - $availableNow;
$avgLoad = $totalDesigners > 0 ? array_sum(array_column($designers, 'active_count')) / $totalDesigners : 0;
?>

<div class="availability-dashboard">
    <!-- Clean Header -->
    <div class="dashboard-header border-bottom bg-white">
        <div class="container-fluid px-4 py-4">
            <div class="d-flex justify-content-between align-items-start mb-4">
                <div>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-1"> 
                            <li class="breadcrumb-item"><a href="<?= BASE_PATH ?>/projects" class="text-decoration-none text-primary fw-medium">Sales</a></li>
                            <li class="breadcrumb-item active fw-bold text-dark" aria-current="page">Designer Availability</li>
                        </ol>
                    </nav>
                    <h2 class="fw-bold text-dark mb-0">Designer Availability</h2>
                    <p class="text-muted small mb-0">Monitor designer workloads and project timelines in real-time.</p>
                </div>

                <div class="d-flex gap-2">
                    <form action="" method="GET" class="d-flex gap-2" id="filterForm">
                        <select name="city" class="form-select filter-select" onchange="this.form.submit()">
                            <option value="">All Cities</option>
                            <?php foreach ($cities as $city): ?>
                                <option value="<?= $city['id'] ?>" <?= ($filters['city'] ?? '') == $city['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($city['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <select name="branch" class="form-select filter-select" onchange="this.form.submit()">
                            <option value="">All Branches</option>
                            <?php foreach ($branches as $branch): ?>
                                <option value="<?= $branch['id'] ?>" <?= ($filters['branch'] ?? '') == $branch['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($branch['branch_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
            </div>

            <!-- Enhanced Summary Bar -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="stat-minimal-card filter-card active h-100" data-filter="all">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <i class="bi bi-people text-muted"></i>
                            <span class="small text-muted fw-bold text-uppercase">All Designers</span>
                        </div>
                        <div class="h3 fw-bold text-dark mb-0"><?= $totalDesigners ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-minimal-card filter-card h-100" data-filter="busy">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <i class="bi bi-speedometer2 text-muted"></i>
                            <span class="small text-muted fw-bold text-uppercase">Assigned</span>
                        </div>
                        <div class="h3 fw-bold text-dark mb-0"><?= $busyDesigners ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-minimal-card filter-card border-start-success h-100" data-filter="free">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <i class="bi bi-calendar-check text-success"></i>
                            <span class="small text-muted fw-bold text-uppercase">Not Assigned</span>
                        </div>
                        <div class="h3 fw-bold text-success mb-0"><?= $availableNow ?></div>
                    </div>
                </div>
            </div>

            <!-- Search Section (Tabs removed) -->
            <div class="d-flex flex-wrap justify-content-end align-items-center gap-3">
                <div class="search-box">
                    <i class="bi bi-search"></i>
                    <input type="text" id="designerSearch" class="form-control" placeholder="Search by designer name...">
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container-fluid p-4">
        <div class="table-container border bg-white rounded-3 shadow-sm overflow-hidden">
            <table class="table align-middle mb-0" id="resourceTable">
                <thead>
                    <tr>
                        <th class="ps-4 sortable" data-sort="name">Designer <i class="bi bi-arrow-down-up ms-1"></i></th>
                        <th class="text-center sortable" data-sort="active">Active <i class="bi bi-arrow-down-up ms-1"></i></th>
                        <th class="text-center sortable" data-sort="hold">Hold <i class="bi bi-arrow-down-up ms-1"></i></th>
                        <th class="text-center sortable" data-sort="booked">Booked <i class="bi bi-arrow-down-up ms-1"></i></th>
                        <th class="text-center sortable" data-sort="total">Total <i class="bi bi-arrow-down-up ms-1"></i></th>
                        <th>Project Distribution</th>
                        <th class="text-end pe-4 sortable" data-sort="date">Next Available <i class="bi bi-arrow-down-up ms-1"></i></th>
                    </tr>
                </thead>
                <tbody id="designerList">
                    <?php foreach ($designers as $d): ?>
                        <tr class="designer-row"
                            data-name="<?= strtolower(htmlspecialchars($d['designer_name'])) ?>"
                            data-active="<?= $d['active_count'] ?>"
                            data-hold="<?= $d['hold_count'] ?>"
                            data-booked="<?= $d['booked_count'] ?>"
                            data-total="<?= $d['active_count'] + $d['hold_count'] + $d['booked_count'] ?>"
                            data-date="<?= $d['latest_end_date'] ? strtotime($d['latest_end_date']) : 0 ?>">
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="avatar-simple">
                                        <?= strtoupper(substr($d['designer_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark lh-1 mb-1"><?= htmlspecialchars($d['designer_name']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($d['branch_name']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                <?php if ($d['active_count'] > 0): ?>
                                    <span class="status-chip active">
                                        <span class="chip-count"><?= $d['active_count'] ?></span>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ($d['hold_count'] > 0): ?>
                                    <span class="status-chip hold">
                                        <span class="chip-count"><?= $d['hold_count'] ?></span>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ($d['booked_count'] > 0): ?>
                                    <span class="status-chip booked">
                                        <span class="chip-count"><?= $d['booked_count'] ?></span>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <span class="fw-bold text-dark small"><?= $d['active_count'] + $d['hold_count'] + $d['booked_count'] ?></span>
                            </td>
                            <td>
                                <div class="project-tags">
                                    <?php if (empty($d['projects'])): ?>
                                        <span class="text-success small fw-medium">
                                            <i class="bi bi-plus-circle me-1"></i> Ready for assignment
                                        </span>
                                    <?php else: ?>
                                        <div class="d-flex flex-wrap gap-1">
                                            <?php foreach ($d['projects'] as $p): ?>
                                                <?php $isHold = $p['status'] == 'hold'; ?>
                                                <div class="project-tag <?= $isHold ? 'status-hold' : '' ?>" title="<?= htmlspecialchars($p['project_name']) ?> (<?= ucfirst($p['status']) ?>)">
                                                    <span class="tag-name">
                                                        <?= htmlspecialchars($p['project_name']) ?>
                                                        <?php if ($p['current_step']): ?>
                                                            <span class="text-primary x-small fw-normal ms-1">• <?= htmlspecialchars($p['current_step']) ?></span>
                                                        <?php endif; ?>
                                                    </span>
                                                    <span class="tag-date"><?= $p['end_date'] ? date('d M', strtotime($p['end_date'])) : 'TBA' ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="text-end pe-4">
                                <?php if ($d['latest_end_date']): ?>
                                    <div class="fw-bold text-dark fs-14"><?= date('d M Y', strtotime($d['latest_end_date'])) ?></div>
                                    <small class="text-muted x-small">Earliest Free Slot</small>
                                <?php else: ?>
                                    <span class="badge badge-free px-3 py-2 rounded-pill">READY NOW</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div id="noResults" class="p-5 text-center d-none">
                <i class="bi bi-person-x h1 text-muted"></i>
                <p class="text-muted mt-2">No designers found matching your criteria.</p>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('designerSearch');
        const tabBtns = document.querySelectorAll('.tab-btn');
        const rows = document.querySelectorAll('.designer-row');
        const noResults = document.getElementById('noResults');

        let currentFilter = 'all';
        let searchQuery = '';

        function filterRows() {
            let visibleCount = 0;
            rows.forEach(row => {
                const name = row.dataset.name;
                const bookedCount = parseInt(row.dataset.booked);
                const totalCount = parseInt(row.dataset.total);

                let matchesSearch = name.includes(searchQuery.toLowerCase());
                let matchesTab = false;

                if (currentFilter === 'all') matchesTab = true;
                else if (currentFilter === 'free') matchesTab = (bookedCount === 0);
                else if (currentFilter === 'busy') matchesTab = (bookedCount > 0);

                if (matchesSearch && matchesTab) {
                    row.classList.remove('d-none');
                    visibleCount++;
                } else {
                    row.classList.add('d-none');
                }
            });

            noResults.classList.toggle('d-none', visibleCount > 0);
        }

        searchInput.addEventListener('input', (e) => {
            searchQuery = e.target.value;
            filterRows();
        });

        const filterCards = document.querySelectorAll('.filter-card');
        filterCards.forEach(card => {
            card.addEventListener('click', () => {
                filterCards.forEach(c => c.classList.remove('active'));
                card.classList.add('active');
                currentFilter = card.dataset.filter;
                filterRows();
            });
        });

        // Bidirectional Sorting
        const tableBody = document.getElementById('designerList');
        let currentSort = {
            key: '',
            dir: 'desc'
        };

        document.querySelectorAll('.sortable').forEach(header => {
            header.addEventListener('click', () => {
                const sortKey = header.dataset.sort;
                const dir = (currentSort.key === sortKey && currentSort.dir === 'asc') ? 'desc' : 'asc';
                currentSort = {
                    key: sortKey,
                    dir: dir
                };

                // Update UI Arrows
                document.querySelectorAll('.sortable i').forEach(i => i.className = 'bi bi-arrow-down-up ms-1 opacity-25');
                const icon = header.querySelector('i');
                icon.className = `bi bi-arrow-${dir === 'asc' ? 'up' : 'down'} ms-1 text-primary`;
                icon.classList.remove('opacity-25');

                const rowsArray = Array.from(rows);
                rowsArray.sort((a, b) => {
                    let valA, valB;
                    if (sortKey === 'name') {
                        valA = a.dataset.name;
                        valB = b.dataset.name;
                        return dir === 'asc' ? valA.localeCompare(valB) : valB.localeCompare(valA);
                    } else if (sortKey === 'active') {
                        valA = parseInt(a.dataset.active);
                        valB = parseInt(b.dataset.active);
                    } else if (sortKey === 'hold') {
                        valA = parseInt(a.dataset.hold);
                        valB = parseInt(b.dataset.hold);
                    } else if (sortKey === 'booked') {
                        valA = parseInt(a.dataset.booked);
                        valB = parseInt(b.dataset.booked);
                    } else if (sortKey === 'total') {
                        valA = parseInt(a.dataset.total);
                        valB = parseInt(b.dataset.total);
                    } else if (sortKey === 'date') {
                        valA = parseInt(a.dataset.date);
                        valB = parseInt(b.dataset.date);
                    }
                    return dir === 'asc' ? valA - valB : valB - valA;
                });

                tableBody.innerHTML = '';
                rowsArray.forEach(row => tableBody.appendChild(row));
            });
        });
    });
</script>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

    .availability-dashboard {
        background: #f8fafc;
        min-height: 100vh;
        font-family: 'Inter', sans-serif;
    }

    .stat-minimal-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        padding: 1.25rem;
        border-radius: 0.75rem;
        transition: all 0.2s;
    }

    .filter-card {
        cursor: pointer;
    }

    .filter-card:hover {
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        border-color: #cbd5e1;
        transform: translateY(-2px);
    }

    .filter-card.active {
        border-color: #4154f1;
        box-shadow: 0 0 0 2px rgba(65, 84, 241, 0.1);
        background: #fdfdff;
    }

    .filter-card[data-filter="all"].active {
        border-bottom: 3px solid #64748b;
    }

    .filter-card[data-filter="busy"].active {
        border-bottom: 3px solid #4154f1;
    }

    .filter-card[data-filter="free"].active {
        border-bottom: 3px solid #10b981;
    }

    .border-start-danger {
        border-left: 4px solid #ef4444 !important;
    }

    .border-start-success {
        border-left: 4px solid #10b981 !important;
    }

    /* Tabs */
    .tab-btn {
        border: none;
        background: transparent;
        padding: 0.5rem 1rem;
        font-size: 13px;
        font-weight: 600;
        color: #64748b;
        border-radius: 0.5rem;
        transition: all 0.2s;
    }

    .tab-btn.active {
        background: #ffffff;
        color: #0f172a;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
    }

    .tab-btn:hover:not(.active) {
        color: #0f172a;
    }

    /* Search */
    .search-box {
        position: relative;
        width: 300px;
    }

    .search-box i {
        position: absolute;
        left: 12px;
        top: 10px;
        color: #94a3b8;
    }

    .search-box .form-control {
        padding-left: 36px;
        border-radius: 0.75rem;
        border-color: #e2e8f0;
        font-size: 14px;
    }

    /* Table */
    .table thead th {
        background: #f8fafc;
        color: #64748b;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        font-weight: 700;
        padding: 1rem 0.5rem;
        border-bottom: 2px solid #f1f5f9;
    }

    .table thead th.sortable {
        cursor: pointer;
        user-select: none;
    }

    .table thead th.sortable:hover {
        color: #0f172a;
        background: #f1f5f9;
    }

    .avatar-simple {
        width: 40px;
        height: 40px;
        background: #f1f5f9;
        color: #475569;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        border: 1px solid #e2e8f0;
    }

    /* Load Indicators */
    .bar-free {
        background: #10b981;
    }

    .bar-opt {
        background: #3b82f6;
    }

    .bar-high {
        background: #f59e0b;
    }

    .bar-crit {
        background: #ef4444;
    }

    .status-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
    }

    .dot-free {
        background: #10b981;
        box-shadow: 0 0 6px #10b981;
    }

    .dot-opt {
        background: #3b82f6;
        box-shadow: 0 0 6px #3b82f6;
    }

    .dot-high {
        background: #f59e0b;
        box-shadow: 0 0 6px #f59e0b;
    }

    .dot-crit {
        background: #ef4444;
        box-shadow: 0 0 6px #ef4444;
    }

    /* Project Tags */
    .project-tag {
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        padding: 2px 8px;
        border-radius: 6px;
        font-size: 11px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        max-width: 160px;
    }

    .tag-name {
        font-weight: 600;
        color: #334155;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .tag-date {
        color: #94a3b8;
        font-size: 10px;
        border-left: 1px solid #cbd5e1;
        padding-left: 8px;
    }

    .project-tag.status-hold {
        border-color: #cbd5e1;
        background: #f8fafc;
        opacity: 0.75;
        border-style: dashed;
    }

    .project-tag.status-hold .tag-name {
        color: #94a3b8;
    }

    .project-tag.status-hold::after {
        content: '(Hold)';
        font-size: 9px;
        color: #94a3b8;
        font-weight: 700;
        text-transform: uppercase;
    }

    .badge-free {
        background: #dcfce7;
        color: #166534;
        font-weight: 700;
        font-size: 11px;
    }

    .fs-14 {
        font-size: 14px;
    }

    .x-small {
        font-size: 10px;
    }

    .uppercase {
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .fs-12 {
        font-size: 12px;
    }

    /* Status Chips */
    .status-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 6px;
        font-size: 10px;
        font-weight: 600;
        border: 1px solid transparent;
    }

    .status-chip.active {
        background: #e0f2fe;
        color: #0369a1;
        border-color: #bae6fd;
    }

    .status-chip.hold {
        background: #f1f5f9;
        color: #475569;
        border-color: #e2e8f0;
    }

    .status-chip.booked {
        background: #f0fdf4;
        color: #166534;
        border-color: #dcfce7;
    }

    .chip-count {
        background: rgba(255, 255, 255, 0.5);
        padding: 0 4px;
        border-radius: 4px;
        min-width: 14px;
        text-align: center;
    }
</style>