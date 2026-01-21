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
    <!-- Enhanced Header with Gradient -->
    <div class="dashboard-header">
        <div class="container-fluid">
            <div class="row align-items-center py-4">
                <div class="col-md-6">
                    <a href="<?= BASE_PATH ?>/dashboard" class="text-white text-decoration-none d-inline-flex align-items-center mb-2">
                        <i class="bi bi-arrow-left me-2"></i> Back to Dashboard
                    </a>
                    <h2 class="fw-bold text-white mb-1">Project Analytics</h2>
                    <p class="text-white-50 mb-0">Comprehensive insights and performance metrics</p>
                    <a href="<?= BASE_PATH ?>/dashboard/designer-analytics" class="btn btn-sm btn-outline-light mt-3 rounded-pill px-3">
                        <i class="bi bi-person-badge me-2"></i> View Designer Analytics
                    </a>
                </div> 
                <div class="col-md-6">
                    <form action="" method="GET" class="d-flex justify-content-end gap-2 flex-wrap">
                        <select name="city" class="form-select form-select-sm filter-select" onchange="this.form.submit()">
                            <option value="">All Cities</option>
                            <?php foreach ($cities as $city): ?>
                                <option value="<?= $city['id'] ?>" <?= ($filters['city'] ?? '') == $city['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($city['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <select name="branch" class="form-select form-select-sm filter-select" onchange="this.form.submit()">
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
                                <span class="text-muted small">Avg: ₹<?= number_format($avgProjectValue / 100000, 1) ?>L</span>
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
                                                    <span class="badge bg-primary-subtle text-primary"><?= $designer['project_count'] ?></span>
                                                </td>
                                                <td class="text-end pe-3">
                                                    <span class="fw-bold text-success">₹<?= number_format($designer['total_revenue'] / 100000, 2) ?>L</span>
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
                                                    <span class="fw-bold text-success">₹<?= number_format($branch['revenue'] / 100000, 2) ?>L</span>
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
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        margin: -24px -24px 24px -24px;
    }

    /* Filter Selects */
    .filter-select {
        background: rgba(255, 255, 255, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.3);
        color: white;
        border-radius: 20px;
        padding: 6px 16px;
        min-width: 150px;
    }

    .filter-select option {
        color: #333;
    }

    .filter-select:focus {
        background: rgba(255, 255, 255, 0.3);
        border-color: rgba(255, 255, 255, 0.5);
        color: white;
        box-shadow: 0 0 0 0.2rem rgba(255, 255, 255, 0.25);
    }

    /* Enhanced KPI Cards */
    .kpi-card {
        background: white;
        border-radius: 16px;
        padding: 24px;
        position: relative;
        overflow: hidden;
        transition: all 0.3s ease;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        display: flex;
        align-items: center;
        gap: 20px;
        height: 100%;
    }

    .kpi-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
    }

    .kpi-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
    }

    .kpi-primary::before {
        background: linear-gradient(90deg, #3B82F6, #60A5FA);
    }

    .kpi-success::before {
        background: linear-gradient(90deg, #10B981, #34D399);
    }

    .kpi-info::before {
        background: linear-gradient(90deg, #06B6D4, #22D3EE);
    }

    .kpi-warning::before {
        background: linear-gradient(90deg, #F59E0B, #FBBF24);
    }

    .kpi-icon {
        width: 64px;
        height: 64px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        flex-shrink: 0;
    }

    .kpi-primary .kpi-icon {
        background: linear-gradient(135deg, #3B82F6, #60A5FA);
        color: white;
    }

    .kpi-success .kpi-icon {
        background: linear-gradient(135deg, #10B981, #34D399);
        color: white;
    }

    .kpi-info .kpi-icon {
        background: linear-gradient(135deg, #06B6D4, #22D3EE);
        color: white;
    }

    .kpi-warning .kpi-icon {
        background: linear-gradient(135deg, #F59E0B, #FBBF24);
        color: white;
    }

    .kpi-content {
        flex: 1;
    }

    .kpi-label {
        font-size: 13px;
        font-weight: 600;
        color: #6B7280;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 8px;
    }

    .kpi-value {
        font-size: 32px;
        font-weight: 700;
        color: #111827;
        margin-bottom: 8px;
        line-height: 1;
    }

    .kpi-meta {
        font-size: 13px;
    }

    /* Chart Cards */
    .chart-card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        overflow: hidden;
        height: 100%;
    }

    .chart-header {
        padding: 20px 24px;
        border-bottom: 1px solid #F3F4F6;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .chart-title {
        font-size: 18px;
        font-weight: 700;
        color: #111827;
        margin: 0;
    }

    .chart-body {
        padding: 24px;
    }

    /* Rank Badges */
    .rank-badge {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 12px;
    }

    .rank-1 {
        background: linear-gradient(135deg, #FBBF24, #F59E0B);
        color: white;
    }

    .rank-2 {
        background: linear-gradient(135deg, #D1D5DB, #9CA3AF);
        color: white;
    }

    .rank-3 {
        background: linear-gradient(135deg, #F97316, #EA580C);
        color: white;
    }

    .rank-4,
    .rank-5 {
        background: #F3F4F6;
        color: #6B7280;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .kpi-card {
            flex-direction: column;
            text-align: center;
        }

        .kpi-value {
            font-size: 28px;
        }
    }
</style>