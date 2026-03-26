<?php

class DashboardController extends BaseController
{
    private ProjectRepository $projectRepo;
    private MasterRepository $masterRepo;

    public function __construct(
        ProjectRepository $projectRepo,
        MasterRepository $masterRepo
    ) {
        $this->projectRepo = $projectRepo;
        $this->masterRepo = $masterRepo;
    }

    public function index()
    {
        AuthMiddleware::check();

        $filter = $this->query('filter', 'month');
        $validFilters = ['day', 'week', 'month', 'year'];
        if (!in_array($filter, $validFilters)) {
            $filter = 'month';
        }

        $stats = $this->projectRepo->getDashboardStats($filter);

        $this->render('index', [
            'title' => 'ERP-Dashboard',
            'currentFilter' => $filter,
            'activeProjects' => $stats['active_projects'],
            'totalProjects' => $stats['total_projects'],
            'pendingEstimates' => $stats['active_leads'] ?? 0,
            'thisMonthRevenue' => $stats['revenue_this_month'],
            'recentActivity' => $stats['recent_activity'],
            'pendingTasks' => $stats['pending_tasks'],
            'upcomingDeadlines' => $stats['upcoming_deadlines'],
            'projectStatus' => $stats['project_status'],
            'totalEmployees' => $stats['total_employees'],
            'presentEmployees' => $stats['present_employees'],
            'pendingRequests' => $stats['pending_requests']
        ]);
    }

    public function projectAnalytics()
    {
        AuthMiddleware::check();

        $filters = [
            'city' => $this->query('city'),
            'branch' => $this->query('branch'),
        ];

        $stats = $this->projectRepo->getProjectAnalytics($filters);

        $this->render('sales/projects/dashboard', [
            'title' => 'Advanced Project Dashboard',
            'stats' => $stats,
            'cities' => $this->masterRepo->getCities(),
            'branches' => $this->masterRepo->getBranches(),
            'filters' => $filters
        ]);
    }
}
