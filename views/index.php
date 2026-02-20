<?php
$user = Auth::user();
$role = $user->role ?? 'employee';
$breadcrumb = [
    'title' => 'Dashboard',
    'items' => [['label' => 'Dashboard']],
];
?>
<div class="row align-items-center mb-4">
    <div class="col-12">
        <?php include __DIR__ . '/components/breadcrumb.php'; ?>
    </div>
</div>

<div class="d-flex justify-content-end mb-4"
    style="margin-top: -65px; position: relative; z-index: 10; margin-right: 32px;">
    <div class="d-inline-flex bg-white rounded-pill p-1 shadow-sm border">
        <button class="btn btn-sm btn-white rounded-pill px-3 fw-bold text-muted border-0">Day</button>
        <button class="btn btn-sm btn-warning rounded-pill px-3 fw-bold text-white shadow-sm border-0">Week</button>
        <button class="btn btn-sm btn-white rounded-pill px-3 fw-bold text-muted border-0">Month</button>
        <button class="btn btn-sm btn-white rounded-pill px-3 fw-bold text-muted border-0">Year</button>
    </div>
</div>

<section class="section dashboard">
    <div class="row">

        <!-- LEFT COLUMN (Main Stats & Charts) -->
        <div class="col-lg-8">
            <div class="row g-4">

                <!-- Welcome / Hero Card (Gradient) -->
                <div class="col-12">
                    <div class="card border-0 bg-gradient-brand text-white overflow-hidden position-relative">
                        <div class="card-body p-4 d-flex justify-content-between align-items-center">
                            <div class="z-1">
                                <h4 class="mb-1 fw-bold">Good Morning,
                                    <?= htmlspecialchars(explode(' ', $_SESSION['employee_name'] ?? 'User')[0]) ?>!
                                </h4>
                                <p class="mb-0 opacity-75">You have <?= $pendingTasks ?? 0 ?> tasks and
                                    <?= $pendingRequests ?? 0 ?> approvals pending today.
                                </p>
                            </div>
                            <div class="d-none d-md-block z-1 text-end">
                                <p class="mb-0 opacity-75 small text-uppercase">Total Revenue</p>
                                <h3 class="fw-bold mb-0">₹<?= number_format($thisMonthRevenue ?? 0) ?></h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Module Cards Row -->
                <div class="col-md-3">
                    <a href="<?= BASE_PATH ?>/employees" class="text-decoration-none">
                        <div class="card border-0 h-100 hover-lift">
                            <div class="card-body p-3 d-flex align-items-center">
                                <div class="stat-icon bg-purple-light text-purple rounded-3 me-3"><i
                                        class="bi bi-people"></i></div>
                                <div>
                                    <h6 class="mb-0 fw-bold text-dark">Employees</h6>
                                    <small class="text-muted"><?= $totalEmployees ?? 0 ?> Active</small>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="<?= BASE_PATH ?>/projects" class="text-decoration-none">
                        <div class="card border-0 h-100 hover-lift">
                            <div class="card-body p-3 d-flex align-items-center">
                                <div class="stat-icon bg-info-light text-info rounded-3 me-3"><i
                                        class="bi bi-cone-striped"></i></div>
                                <div>
                                    <h6 class="mb-0 fw-bold text-dark">Active Projects</h6>
                                    <small class="text-muted"><?= $activeProjects ?? 0 ?> Projects</small>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 h-100">
                        <div class="card-body p-3 d-flex align-items-center">
                            <div class="stat-icon bg-danger-light text-danger rounded-3 me-3"><i
                                    class="bi bi-list-check"></i></div>
                            <div>
                                <h6 class="mb-0 fw-bold text-dark">Pending Tasks</h6>
                                <small class="text-muted"><?= $pendingTasks ?? 0 ?> Tasks</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Second Row of Module Cards -->
                <div class="col-md-4">
                    <div class="card border-0 h-100">
                        <div class="card-body p-3 d-flex align-items-center">
                            <div class="stat-icon bg-success-light text-success rounded-3 me-3"><i
                                    class="bi bi-currency-rupee"></i></div>
                            <div>
                                <h6 class="mb-0 fw-bold text-dark">Monthly Revenue</h6>
                                <small class="text-muted">₹<?= number_format($thisMonthRevenue ?? 0) ?></small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 h-100">
                        <div class="card-body p-3 d-flex align-items-center">
                            <div class="stat-icon bg-warning-light text-warning rounded-3 me-3"><i
                                    class="bi bi-file-text"></i></div>
                            <div>
                                <h6 class="mb-0 fw-bold text-dark">Requests</h6>
                                <small class="text-muted"><?= $pendingRequests ?? 0 ?> Pending</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 h-100">
                        <div class="card-body p-3 d-flex align-items-center">
                            <div class="stat-icon bg-primary-light text-primary rounded-3 me-3"><i
                                    class="bi bi-calendar-event"></i></div>
                            <div>
                                <h6 class="mb-0 fw-bold text-dark">Upcoming</h6>
                                <small class="text-muted"><?= count($upcomingDeadlines ?? []) ?> Deadlines</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Revenue Trend Card with Chart -->
                <div class="col-md-6">
                    <div class="card border-0 h-100">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark">Revenue Trend</h6>
                                    <small class="text-muted">Last 7 days</small>
                                </div>
                                <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-2">
                                    <i class="bi bi-arrow-up"></i> 15.5%
                                </span>
                            </div>
                            <div id="revenueTrendChart"></div>
                            <div class="mt-3 d-flex justify-content-between">
                                <div>
                                    <small class="text-muted d-block">Today</small>
                                    <span class="fw-bold">₹45,230</span>
                                </div>
                                <div>
                                    <small class="text-muted d-block">Average</small>
                                    <span
                                        class="fw-bold">₹<?= number_format(($thisMonthRevenue ?? 0) / max(date('d'), 1)) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Project Status Distribution -->
                <div class="col-md-6">
                    <div class="card border-0 h-100">
                        <div class="card-body p-4">
                            <h6 class="fw-bold mb-3 text-dark">Project Status</h6>
                            <div class="row align-items-center">
                                <div class="col-6">
                                    <div id="projectStatusChart"></div>
                                </div>
                                <div class="col-6">
                                    <div class="mb-2">
                                        <div class="d-flex align-items-center mb-1">
                                            <span class="badge bg-success me-2"
                                                style="width: 12px; height: 12px;"></span>
                                            <small class="text-muted">Active</small>
                                        </div>
                                        <h6 class="mb-0 ms-3"><?= $projectStatus['active'] ?? 0 ?></h6>
                                    </div>
                                    <div class="mb-2">
                                        <div class="d-flex align-items-center mb-1">
                                            <span class="badge bg-warning me-2"
                                                style="width: 12px; height: 12px;"></span>
                                            <small class="text-muted">Booked</small>
                                        </div>
                                        <h6 class="mb-0 ms-3"><?= $projectStatus['booked'] ?? 0 ?></h6>
                                    </div>
                                    <div>
                                        <div class="d-flex align-items-center mb-1">
                                            <span class="badge bg-info me-2" style="width: 12px; height: 12px;"></span>
                                            <small class="text-muted">Completed</small>
                                        </div>
                                        <h6 class="mb-0 ms-3"><?= $projectStatus['completed'] ?? 0 ?></h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Performance Metrics Card -->
                <div class="col-md-6">
                    <div class="card border-0 h-100 bg-light">
                        <div class="card-body p-4">
                            <h6 class="fw-bold mb-3 text-dark">This Month's Performance</h6>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <small class="text-muted">Projects Completed</small>
                                    <small class="fw-bold"><?= $projectStatus['completed'] ?? 0 ?> /
                                        <?= ($projectStatus['active'] ?? 0) + ($projectStatus['completed'] ?? 0) ?></small>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-success" role="progressbar"
                                        style="width: <?= (($projectStatus['completed'] ?? 0) / max((($projectStatus['active'] ?? 0) + ($projectStatus['completed'] ?? 0)), 1)) * 100 ?>%">
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <small class="text-muted">Revenue Target</small>
                                    <small class="fw-bold">₹<?= number_format($thisMonthRevenue ?? 0) ?> / ₹50L</small>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-warning" role="progressbar"
                                        style="width: <?= min((($thisMonthRevenue ?? 0) / 5000000) * 100, 100) ?>%">
                                    </div>
                                </div>
                            </div>
                            <div>
                                <div class="d-flex justify-content-between mb-1">
                                    <small class="text-muted">Lead Conversion</small>
                                    <small
                                        class="fw-bold"><?= round((($activeProjects ?? 0) / max(($pendingEstimates ?? 0) + ($activeProjects ?? 0), 1)) * 100) ?>%</small>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-info" role="progressbar"
                                        style="width: <?= round((($activeProjects ?? 0) / max(($pendingEstimates ?? 0) + ($activeProjects ?? 0), 1)) * 100) ?>%">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions Card -->
                <div class="col-md-6">
                    <div class="card border-0 h-100"
                        style="background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);">
                        <div class="card-body p-4 text-white">
                            <h6 class="fw-bold mb-3">Quick Actions</h6>
                            <div class="d-grid gap-2">
                                <a href="<?= BASE_PATH ?>/estimates/add" class="btn btn-light btn-sm fw-bold text-dark">
                                    <i class="bi bi-plus-circle me-2"></i>New Estimate
                                </a>
                                <a href="<?= BASE_PATH ?>/projects" class="btn btn-light btn-sm fw-bold text-dark">
                                    <i class="bi bi-folder-plus me-2"></i>View Projects
                                </a>
                                <a href="<?= BASE_PATH ?>/dashboard/analytics"
                                    class="btn btn-light btn-sm fw-bold text-dark">
                                    <i class="bi bi-graph-up me-2"></i>MD Analytics
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card border-0 h-100">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0 text-dark">Upcoming Deadlines</h6>
                                <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill px-2">Next 7
                                    Days</span>
                            </div>
                            <div class="deadline-list">
                                <?php if (!empty($upcomingDeadlines)): ?>
                                    <?php foreach ($upcomingDeadlines as $deadline): ?>
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="bg-danger bg-opacity-10 text-danger rounded-3 p-2 me-3 d-flex flex-column align-items-center justify-content-center"
                                                style="width: 45px;">
                                                <span class="fw-bold lh-1"
                                                    style="font-size:10px;"><?= strtoupper(date('M', strtotime($deadline['planned_date']))) ?></span>
                                                <span
                                                    class="fw-bold lh-1 fs-5"><?= date('d', strtotime($deadline['planned_date'])) ?></span>
                                            </div>
                                            <div>
                                                <h6 class="mb-0 fw-bold small text-truncate">
                                                    <?= htmlspecialchars($deadline['step_name']) ?>
                                                </h6>
                                                <p class="text-muted small mb-0">
                                                    <?= htmlspecialchars($deadline['project_name']) ?>
                                                </p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted small text-center my-4">No upcoming deadlines.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity List -->
                <div class="col-md-6">
                    <div class="card border-0 h-100">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0 text-dark">Recent Activity</h6>
                                <button class="btn btn-xs btn-light rounded-2"><i class="bi bi-three-dots"></i></button>
                            </div>
                            <div class="activity-list">
                                <?php if (!empty($recentActivity)): ?>
                                    <?php foreach (array_slice($recentActivity, 0, 4) as $activity): ?>
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="activity-icon-sm bg-light text-dark rounded-circle me-3 flex-shrink-0">
                                                <i class="bi bi-check-lg small"></i>
                                            </div>
                                            <div class="overflow-hidden">
                                                <p class="mb-0 fw-bold text-truncate small">
                                                    <?= htmlspecialchars($activity['title']) ?>
                                                </p>
                                                <p class="mb-0 text-muted col-10 text-truncate" style="font-size: 10px;">
                                                    <?= htmlspecialchars($activity['project_name']) ?>
                                                </p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted small text-center my-4">No recent activity.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- RIGHT COLUMN (Sidebar) -->
        <div class="col-lg-4 mt-4 mt-lg-0">
            <div class="card border-0 h-100 sidebar-card bg-white">
                <div class="card-body p-4">

                    <!-- Circular Progress -->
                    <div class="text-center mb-5 mt-2">
                        <div class="position-relative d-inline-block">
                            <div id="completionChart"></div>
                            <div class="position-absolute top-50 start-50 translate-middle text-center">
                                <h2 class="fw-bold mb-0">68%</h2>
                                <p class="text-muted small mb-0">Completion</p>
                            </div>
                        </div>
                        <h3 class="fw-bold mt-3">₹<?= number_format(($thisMonthRevenue ?? 0) + 124840) ?></h3>
                        <p class="text-muted small">Projected Revenue</p>

                        <!-- Progress Bar -->
                        <div class="progress mt-3 rounded-pill" style="height: 6px;">
                            <div class="progress-bar bg-purple" role="progressbar" style="width: 40%"></div>
                            <div class="progress-bar bg-warning" role="progressbar" style="width: 30%"></div>
                            <div class="progress-bar bg-light" role="progressbar" style="width: 30%"></div>
                        </div>
                    </div>

                    <!-- Stats List -->
                    <div class="stats-list mt-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-purple-light text-purple rounded-3 me-3"><i
                                        class="bi bi-file-earmark-text"></i></div>
                                <div>
                                    <h6 class="mb-0 fw-bold text-dark">Estimates</h6>
                                </div>
                            </div>
                            <span class="fw-bold text-dark"><?= $pendingEstimates ?? 0 ?></span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-warning-light text-warning rounded-3 me-3"><i
                                        class="bi bi-list-check"></i></div>
                                <div>
                                    <h6 class="mb-0 fw-bold text-dark">Pending Tasks</h6>
                                </div>
                            </div>
                            <span class="fw-bold text-dark"><?= $pendingTasks ?? 0 ?></span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-info-light text-info rounded-3 me-3"><i
                                        class="bi bi-people"></i></div>
                                <div>
                                    <h6 class="mb-0 fw-bold text-dark">Leads</h6>
                                </div>
                            </div>
                            <span class="fw-bold text-dark"><?= $pendingEstimates ?? 0 ?></span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-danger-light text-danger rounded-3 me-3"><i
                                        class="bi bi-building"></i></div>
                                <div>
                                    <h6 class="mb-0 fw-bold text-dark">Projects</h6>
                                </div>
                            </div>
                            <span class="fw-bold text-dark"><?= $activeProjects ?? 0 ?></span>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>
</section>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        // 1. Revenue Trend Sparkline Chart
        new ApexCharts(document.querySelector("#revenueTrendChart"), {
            series: [{
                name: 'Revenue',
                data: [28000, 32000, 29000, 41000, 39000, 44000, 45230]
            }],
            chart: {
                height: 80,
                type: 'area',
                sparkline: {
                    enabled: true
                }
            },
            stroke: {
                curve: 'smooth',
                width: 2,
                colors: ['#2e7d32']
            },
            fill: {
                type: "gradient",
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.4,
                    opacityTo: 0.1,
                    stops: [0, 90, 100]
                }
            },
            colors: ['#2e7d32'],
            tooltip: {
                y: {
                    formatter: func tion(val) {
                        return '₹' + val.toLocaleString();
                    }
                }
            }
        }).render();

        // 2. Project Status Donut Chart
        const activeCount = <?= $projectStatus['active'] ?? 0 ?>;
        const bookedCount = <?= $projectStatus['booked'] ?? 0 ?>;
        const completedCount = <?= $projectStatus['completed'] ?? 0 ?>;

        new ApexCharts(document.querySelector("#projectStatusChart"), {
            series: [activeCount, bookedCount, completedCount],
            chart: {
                height: 180,
                type: 'donut'
            },
            labels: ['Active', 'Booked', 'Completed'],
            colors: ['#2e7d32', '#fbad18', '#4fc3f7'],
            plotOptions: {
                pie: {
                    donut: {
                        size: '65%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Total',
                                fontSize: '14px',
                                formatter: fun ction(w) {
                                    return w.globals.seriesTotals.reduce((a, b) => a + b, 0);
                                }
                            }
                        }
                    }
                }
            },
            legend: {
                show: false
            },
            dataLabels: {
                enabled: false
            }
        }).render();

        // 3. Activity Wave Chart
        new ApexCharts(document.querySelector("#activityChart"), {
            series: [{
                name: 'Activity',
                data: [31, 40, 28, 51, 42, 109, 100]
            }],
            chart: {
                height: 150,
                type: 'area',
                toolbar: {
                    show: false
                },
                zoom: {
                    enabled: false
                }
            },
            dataLabels: {
                enabled: false
            },
            stroke: {
                curve: 'smooth',
                width: 2,
                colors: ['#9370db']
            }, // Purple like reference
            xaxis: {
                type: 'datetime',
                categories: ["2018-09-19T00:00:00.000Z", "2018-09-19T01:30:00.000Z", "2018-09-19T02:30:00.000Z", "2018-09-19T03:30:00.000Z", "2018-09-19T04:30:00.000Z", "2018-09-19T05:30:00.000Z", "2018-09-19T06:30:00.000Z"]
            },
            yaxis: {
                show: false
            },
            xaxis: {
                show: false,
                labels: {
                    show: false
                },
                axisBorder: {
                    show: false
                },
                axisTicks: {
                    show: false
                }
            },
            grid: {
                show: false
            },
            fill: {
                type: "gradient",
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.7,
                    opacityTo: 0.1,
                    stops: [0, 90, 100],
                    colorStops: [{
                        offset: 0,
                        color: "#9370db",
                        opacity: 0.4
                    }, {
                        offset: 100,
                        color: "#fff",
                        opacity: 0
                    }]
                }
            },
            tooltip: {
                x: {
                    format: 'dd/MM/yy HH:mm'
                }
            },
        }).render();

        // 2. Payments Bar Chart
        new ApexCharts(document.querySelector("#paymentsChart"), {
            series: [{
                name: 'Payments',
                data: [44, 55, 41, 67, 22, 43, 21]
            }],
            chart: {
                height: 150,
                type: 'bar',
                toolbar: {
                    show: false
                }
            },
            plotOptions: {
                bar: {
                    borderRadius: 5,
                    columnWidth: '50%'
                }
            },
            dataLabels: {
                enabled: false
            },
            stroke: {
                width: 0
            },
            colors: ['#fff0f0'], // Default color
            xaxis: {
                categories: ['Mn', 'Tu', 'Wd', 'Th', 'Fr', 'St', 'Sn'],
                labels: {
                    style: {
                        fontSize: '10px'
                    }
                },
                axisBorder: {
                    show: false
                },
                axisTicks: {
                    show: false
                }
            },
            yaxis: {
                show: false
            },
            grid: {
                show: false
            },
            fill: {
                colors: [fu nction({
                    value,
                    seriesIndex,
                    w
                }) {
                    if(value > 60) return '#fbad18'; // Highlight bar
        return '#fce6c5'; // Softer bars
    }]
            }
        }).render();

    // 3. Completion Radial Chart
    new ApexCharts(document.querySelector("#completionChart"), {
        series: [68],
        chart: {
            height: 250,
            type: 'radialBar'
        },
        plotOptions: {
            radialBar: {
                hollow: {
                    size: '70%'
                },
                track: {
                    background: '#f8f9fa'
                },
                dataLabels: {
                    show: false
                }
            }
        },
        stroke: {
            lineCap: 'round'
        },
        colors: ['#9370db'], // Purple ring
    }).render();
    });
</script>

<style>
    /* New Palette based on 'Purse' UI */
    :root {
        --text-dark: #1b2559;
        --card-bg: #ffffff;
        --accent-purple: #9370db;
        /* Reference image purple */
        --accent-yellow: #fbad18;
    }

    body {
        background-color: #f4f7fe;
        /* Light background */
    }

    .card {
        border-radius: 20px;
        box-shadow: 0px 3px 20px rgba(112, 144, 176, 0.08);
        /* Very soft shadow */
    }

    .bg-gradient-brand {
        background: linear-gradient(135deg, #fbad18 0%, #ff8c00 100%);
        /* Yellow Spectrum: Brand Yellow to Dark Orange */
    }

    .bg-purple {
        background-color: #9370db !important;
    }

    .text-purple {
        color: #9370db !important;
    }

    .bg-purple-light {
        background-color: #f2effb !important;
    }

    .bg-warning-light {
        background-color: #fff8e8 !important;
    }

    .bg-info-light {
        background-color: #eef2ff !important;
    }

    .bg-danger-light {
        background-color: #fff0f0 !important;
    }

    .bg-success-light {
        background-color: #e8f5e9 !important;
    }

    .text-success {
        color: #2e7d32 !important;
    }

    .bg-primary-light {
        background-color: #e3f2fd !important;
    }

    .btn-white {
        background: #fff;
        border: 1px solid transparent;
    }

    .btn-white:hover {
        border-color: #e0e0e0;
    }

    .activity-icon-sm {
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .stat-icon {
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }

    .hover-lift {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .hover-lift:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1) !important;
    }
</style>