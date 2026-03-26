<?php
// views/sales/projects/dashboard.php

// Ensure variables are set to avoid undefined errors
$kpi = $stats['kpi'] ?? [];
$funnel = $stats['funnel'] ?? [];
$stages = $stats['stages'] ?? [];
$topBranches = $stats['top_branches'] ?? [];
$bookingTrend = $stats['booking_trend'] ?? [];
$revenueTrend = $stats['revenue_trend'] ?? [];
$topDesigners = $stats['top_designers'] ?? [];
$paymentStatus = $stats['payment_status'] ?? [];
$avgProjectValue = $stats['avg_project_value'] ?? 0;
$projectTypes = $stats['project_types'] ?? [];
$filters = $filters ?? [];
?>

<div class="analytics-dashboard">
    <!-- Enhanced Header with Modern Gradient -->
    <div class="dashboard-header position-relative overflow-hidden">
        <!-- Background Decorations -->
        <div class="bg-decoration-1"></div>
        <div class="bg-decoration-2"></div>

        <div class="container-fluid position-relative z-1">
            <div class="row align-items-center py-5">
                <div class="col-md-7">
                    <a href="<?= BASE_PATH ?>/dashboard"
                        class="text-white-50 text-decoration-none d-inline-flex align-items-center mb-3 hover-opacity">
                        <i class="bi bi-arrow-left-circle me-2 fs-5"></i> Back to Dashboard
                    </a>
                    <h1 class="fw-bold text-white mb-2 display-6" style="letter-spacing: -1.5px;">Project Analytics</h1>
                    <p class="text-white-50 mb-0 fs-5 opacity-75">Visualizing performance, trends, and growth metrics
                    </p>
                    <div class="d-flex gap-3 mt-4">
                        <a href="<?= BASE_PATH ?>/dashboard/designer-analytics"
                            class="btn btn-glass rounded-pill px-4 py-2">
                            <i class="bi bi-person-badge me-2"></i> Designer Performance
                        </a>
                        <button class="btn btn-glass rounded-pill px-4 py-2" onclick="window.print()">
                            <i class="bi bi-printer me-2"></i> Export Report
                        </button>
                    </div>
                </div>
                <div class="col-md-5 mt-4 mt-md-0">
                    <div class="glass-panel p-4 float-md-end" style="min-width: 320px;">
                        <h6 class="text-white-50 fw-bold mb-3 text-uppercase small tracking-widest">Global Filters</h6>
                        <form action="" method="GET" class="d-flex flex-column gap-3">
                            <div class="filter-group">
                                <label class="text-white-50 small mb-1 ms-2">Select City</label>
                                <select name="city" class="form-select filter-select-modern"
                                    onchange="this.form.submit()">
                                    <option value="">All Cities</option>
                                    <?php foreach ($cities as $city): ?>
                                        <option value="<?= $city['id'] ?>" <?= ($filters['city'] ?? '') == $city['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($city['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label class="text-white-50 small mb-1 ms-2">Select Branch</label>
                                <select name="branch" class="form-select filter-select-modern"
                                    onchange="this.form.submit()">
                                    <option value="">All Branches</option>
                                    <?php foreach ($branches as $branch): ?>
                                        <option value="<?= $branch['id'] ?>" <?= ($filters['branch'] ?? '') == $branch['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($branch['branch_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid p-4">
        <!-- Enhanced KPI Cards with Gradients -->
        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6">
                <a href="<?= BASE_PATH ?>/projects" class="text-decoration-none">
                    <div class="kpi-card kpi-primary">
                        <div class="kpi-icon">
                            <i class="bi bi-briefcase"></i>
                        </div>
                        <div class="kpi-content">
                            <h6 class="kpi-label">Total Projects</h6>
                            <h2 class="kpi-value"><?= number_format($kpi['total_projects'] ?? 0) ?></h2>
                            <div class="kpi-meta">
                                <span class="badge bg-success-subtle text-success">
                                    <i class="bi bi-play-circle-fill"></i> <?= $kpi['active_projects'] ?? 0 ?> Active
                                </span>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-xl-3 col-md-6">
                <a href="<?= BASE_PATH ?>/estimates" class="text-decoration-none">
                    <div class="kpi-card kpi-success">
                        <div class="kpi-icon">
                            <i class="bi bi-currency-rupee"></i>
                        </div>
                        <div class="kpi-content">
                            <h6 class="kpi-label">Pipeline Value</h6>
                            <h2 class="kpi-value">₹<?= number_format(($kpi['total_value'] ?? 0) / 100000, 1) ?>L</h2>
                            <div class="kpi-meta">
                                <span class="text-muted small">Avg:
                                    ₹<?= number_format($avgProjectValue / 100000, 1) ?>L</span>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="kpi-card kpi-info">
                    <div class="kpi-icon">
                        <i class="bi bi-wallet2"></i>
                    </div>
                    <div class="kpi-content">
                        <h6 class="kpi-label">Collected</h6>
                        <h2 class="kpi-value">₹<?= number_format(($kpi['collected_amount'] ?? 0) / 100000, 1) ?>L</h2>
                        <div class="kpi-meta">
                            <span class="badge bg-danger-subtle text-danger">
                                ₹<?= number_format(($kpi['pending_amount'] ?? 0) / 100000, 1) ?>L Pending
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="kpi-card kpi-warning">
                    <div class="kpi-icon">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <div class="kpi-content">
                        <h6 class="kpi-label">Conversion Rate</h6>
                        <h2 class="kpi-value"><?= number_format($kpi['conversion_rate'] ?? 0, 1) ?>%</h2>
                        <div class="kpi-meta">
                            <span class="text-muted small">Leads to Projects</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Revenue Analytics Row -->
        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="chart-card">
                    <div class="chart-header">
                        <h5 class="chart-title">Revenue Trend</h5>
                        <span class="text-muted small">Last 6 Months</span>
                    </div>
                    <div class="chart-body">
                        <div id="revenueTrendChart"></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="chart-card">
                    <div class="chart-header">
                        <h5 class="chart-title">Project Types</h5>
                    </div>
                    <div class="chart-body">
                        <div id="projectTypesChart"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="row g-4 mb-4">
            <!-- Sales Funnel -->
            <div class="col-lg-5">
                <div class="chart-card">
                    <div class="chart-header">
                        <h5 class="chart-title">Sales Funnel</h5>
                        <span class="badge bg-primary-subtle text-primary">Live Data</span>
                    </div>
                    <div class="chart-body">
                        <div id="salesFunnelChart"></div>
                    </div>
                </div>
            </div>

            <!-- Project Stages -->
            <div class="col-lg-7">
                <div class="chart-card">
                    <div class="chart-header">
                        <h5 class="chart-title">Project Stages Distribution</h5>
                    </div>
                    <div class="chart-body">
                        <div id="projectStagesChart"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Team Performance & Payment Status -->
        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="chart-card">
                    <div class="chart-header">
                        <h5 class="chart-title">Top Designers</h5>
                        <span class="text-muted small">By Project Count</span>
                    </div>
                    <div class="chart-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="ps-3">Rank</th>
                                        <th>Designer</th>
                                        <th class="text-center">Projects</th>
                                        <th class="text-end pe-3">Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($topDesigners)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-muted">No data available</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($topDesigners as $index => $designer): ?>
                                            <tr>
                                                <td class="ps-3">
                                                    <div class="rank-badge rank-<?= $index + 1 ?>"><?= $index + 1 ?></div>
                                                </td>
                                                <td class="fw-medium"><?= htmlspecialchars($designer['designer_name']) ?></td>
                                                <td class="text-center">
                                                    <span
                                                        class="badge bg-primary-subtle text-primary"><?= $designer['project_count'] ?></span>
                                                </td>
                                                <td class="text-end pe-3">
                                                    <span
                                                        class="fw-bold text-success">₹<?= number_format($designer['total_revenue'] / 100000, 2) ?>L</span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="chart-card">
                    <div class="chart-header">
                        <h5 class="chart-title">Payment Collection Status</h5>
                    </div>
                    <div class="chart-body">
                        <div id="paymentStatusChart"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Booking Trends & Top Branches -->
        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="chart-card">
                    <div class="chart-header">
                        <h5 class="chart-title">Booking Trends</h5>
                        <span class="text-muted small">Last 6 Months</span>
                    </div>
                    <div class="chart-body">
                        <div id="bookingTrendChart"></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="chart-card">
                    <div class="chart-header">
                        <h5 class="chart-title">Top Branches</h5>
                        <span class="text-muted small">By Revenue</span>
                    </div>
                    <div class="chart-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <tbody>
                                    <?php if (empty($topBranches)): ?>
                                        <tr>
                                            <td class="text-center py-4 text-muted">No data available</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($topBranches as $index => $branch): ?>
                                            <tr>
                                                <td class="ps-3" style="width: 40px;">
                                                    <div class="rank-badge rank-<?= $index + 1 ?>"><?= $index + 1 ?></div>
                                                </td>
                                                <td class="fw-medium"><?= htmlspecialchars($branch['name']) ?></td>
                                                <td class="text-end pe-3">
                                                    <span
                                                        class="fw-bold text-success">₹<?= number_format($branch['revenue'] / 100000, 2) ?>L</span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ApexCharts Script -->
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
    document.addEventListener("DOMContentLoaded", () => {
        // 1. Revenue Trend Chart
        const revenueMonths = <?= json_encode(array_keys($revenueTrend)) ?>;
        const revenueValues = <?= json_encode(array_values($revenueTrend)) ?>;

        new ApexCharts(document.querySelector("#revenueTrendChart"), {
            series: [{
                name: 'Revenue',
                data: revenueValues
            }],
            chart: {
                type: 'line',
                height: 280,
                toolbar: {
                    show: false
                }
            },
            stroke: {
                curve: 'smooth',
                width: 3
            },
            markers: {
                size: 5,
                colors: ['#10B981'],
                strokeWidth: 2,
                strokeColors: '#fff'
            },
            xaxis: {
                categories: revenueMonths
            },
            colors: ['#10B981'],
            tooltip: {
                theme: 'light',
                y: {
                    formatter: (val) => '₹' + (val / 100000).toFixed(2) + 'L'
                }
            },
            grid: {
                borderColor: '#f1f1f1'
            }
        }).render();

        // 2. Project Types Pie Chart
        const typeLabels = <?= json_encode(array_keys($projectTypes)) ?>;
        const typeData = <?= json_encode(array_values($projectTypes)) ?>;

        new ApexCharts(document.querySelector("#projectTypesChart"), {
            series: typeData,
            chart: {
                type: 'pie',
                height: 280
            },
            labels: typeLabels,
            colors: ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'],
            legend: {
                position: 'bottom',
                fontSize: '13px'
            },
            dataLabels: {
                enabled: true
            }
        }).render();

        // 3. Sales Funnel Chart
        const funnelData = {
            series: [{
                name: "Count",
                data: [
                    <?= $funnel['leads'] ?? 0 ?>,
                    <?= $funnel['estimates'] ?? 0 ?>,
                    <?= $funnel['booked'] ?? 0 ?>
                ]
            }],
            categories: ['Leads', 'Estimates', 'Booked']
        };

        new ApexCharts(document.querySelector("#salesFunnelChart"), {
            series: funnelData.series,
            chart: {
                type: 'bar',
                height: 280,
                toolbar: {
                    show: false
                }
            },
            plotOptions: {
                bar: {
                    borderRadius: 8,
                    horizontal: true,
                    distributed: true,
                    barHeight: '70%',
                    dataLabels: {
                        position: 'top'
                    }
                }
            },
            colors: ['#60A5FA', '#3B82F6', '#2563EB'],
            dataLabels: {
                enabled: true,
                style: {
                    fontSize: '14px',
                    fontWeight: 'bold',
                    colors: ['#fff']
                }
            },
            xaxis: {
                categories: funnelData.categories
            },
            tooltip: {
                theme: 'light'
            },
            legend: {
                show: false
            },
            grid: {
                show: false
            }
        }).render();

        // 4. Project Stages Donut
        const stageLabels = <?= json_encode(array_keys($stages)) ?>;
        const stageData = <?= json_encode(array_values($stages)) ?>;

        new ApexCharts(document.querySelector("#projectStagesChart"), {
            series: stageData,
            chart: {
                type: 'donut',
                height: 280
            },
            labels: stageLabels,
            colors: ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'],
            plotOptions: {
                pie: {
                    donut: {
                        size: '65%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Total Projects',
                                fontSize: '16px',
                                fontWeight: 600
                            }
                        }
                    }
                }
            },
            legend: {
                position: 'right',
                fontSize: '14px'
            },
            dataLabels: {
                enabled: true
            },
            responsive: [{
                breakpoint: 480,
                options: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }]
        }).render();

        // 5. Payment Status Chart
        const paymentData = [
            <?= $paymentStatus['fully_paid'] ?? 0 ?>,
            <?= $paymentStatus['partially_paid'] ?? 0 ?>,
            <?= $paymentStatus['unpaid'] ?? 0 ?>
        ];

        new ApexCharts(document.querySelector("#paymentStatusChart"), {
            series: paymentData,
            chart: {
                type: 'donut',
                height: 280
            },
            labels: ['Fully Paid', 'Partially Paid', 'Unpaid'],
            colors: ['#10B981', '#F59E0B', '#EF4444'],
            plotOptions: {
                pie: {
                    donut: {
                        size: '65%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Total Projects',
                                fontSize: '16px',
                                fontWeight: 600
                            }
                        }
                    }
                }
            },
            legend: {
                position: 'bottom',
                fontSize: '14px'
            },
            dataLabels: {
                enabled: true
            }
        }).render();

        // 6. Booking Trend Area Chart
        const months = <?= json_encode(array_keys($bookingTrend)) ?>;
        const bookingCounts = <?= json_encode(array_values($bookingTrend)) ?>;

        new ApexCharts(document.querySelector("#bookingTrendChart"), {
            series: [{
                name: 'Projects Booked',
                data: bookingCounts
            }],
            chart: {
                type: 'area',
                height: 280,
                toolbar: {
                    show: false
                }
            },
            dataLabels: {
                enabled: false
            },
            stroke: {
                curve: 'smooth',
                width: 3
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.5,
                    opacityTo: 0.1,
                    stops: [0, 90, 100]
                }
            },
            xaxis: {
                categories: months
            },
            colors: ['#6366F1'],
            tooltip: {
                theme: 'light'
            },
            grid: {
                borderColor: '#f1f1f1'
            }
        }).render();
    });
</script>

<style>
    /* Dashboard Header */
    .dashboard-header {
        background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
        margin: -24px -24px 24px -24px;
        padding-bottom: 40px;
    }

    .bg-decoration-1 {
        position: absolute;
        top: -100px;
        right: -100px;
        width: 400px;
        height: 400px;
        background: radial-gradient(circle, rgba(99, 102, 241, 0.15) 0%, transparent 70%);
        border-radius: 50%;
    }

    .bg-decoration-2 {
        position: absolute;
        bottom: -50px;
        left: -50px;
        width: 300px;
        height: 300px;
        background: radial-gradient(circle, rgba(139, 92, 246, 0.1) 0%, transparent 70%);
        border-radius: 50%;
    }

    /* Modern Glass UI Components */
    .glass-panel {
        background: rgba(255, 255, 255, 0.05);
        backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 20px;
    }

    .btn-glass {
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.2);
        color: white !important;
        transition: all 0.3s ease;
    }

    .btn-glass:hover {
        background: rgba(255, 255, 255, 0.2);
        border-color: rgba(255, 255, 255, 0.4);
        transform: translateY(-2px);
    }

    .filter-select-modern {
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.2);
        color: white !important;
        border-radius: 12px;
        padding: 10px 15px;
    }

    .filter-select-modern option {
        background: #1e293b;
        color: white;
    }

    /* Enhanced KPI Cards */
    .kpi-card {
        background: white;
        border-radius: 24px;
        padding: 28px;
        position: relative;
        overflow: hidden;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.05);
        display: flex;
        align-items: center;
        gap: 25px;
        height: 100%;
        border: 1px solid #f1f5f9;
    }

    .kpi-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.1);
        border-color: #e2e8f0;
    }

    .kpi-icon {
        width: 72px;
        height: 72px;
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 32px;
        flex-shrink: 0;
        box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.1);
    }

    .kpi-primary .kpi-icon {
        background: linear-gradient(135deg, #4f46e5, #7c3aed);
        color: white;
    }

    .kpi-success .kpi-icon {
        background: linear-gradient(135deg, #059669, #10b981);
        color: white;
    }

    .kpi-info .kpi-icon {
        background: linear-gradient(135deg, #0284c7, #3b82f6);
        color: white;
    }

    .kpi-warning .kpi-icon {
        background: linear-gradient(135deg, #d97706, #f59e0b);
        color: white;
    }

    .kpi-label {
        font-size: 14px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 6px;
    }

    .kpi-value {
        font-size: 36px;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 6px;
        line-height: 1;
        letter-spacing: -1px;
    }

    /* Chart Cards */
    .chart-card {
        background: white;
        border-radius: 24px;
        box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.05);
        overflow: hidden;
        height: 100%;
        border: 1px solid #f1f5f9;
    }

    .chart-header {
        padding: 24px 28px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .chart-title {
        font-size: 20px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.5px;
    }

    /* Rank Badges */
    .rank-badge {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 14px;
    }

    .rank-1 {
        background: #fef3c7;
        color: #d97706;
    }

    .rank-2 {
        background: #f1f5f9;
        color: #475569;
    }

    .rank-3 {
        background: #fff7ed;
        color: #ea580c;
    }

    .hover-opacity {
        transition: opacity 0.2s;
    }

    .hover-opacity:hover {
        opacity: 0.8;
    }

    .tracking-widest {
        letter-spacing: 2px;
    }

    .tracking-wider {
        letter-spacing: 1px;
    }

    @media (max-width: 768px) {
        .dashboard-header {
            text-align: center;
        }

        .glass-panel {
            float: none !important;
            margin-top: 20px;
        }
    }
</style>