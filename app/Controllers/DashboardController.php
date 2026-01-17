<?php

class DashboardController
{
    private ProjectRepository $projectRepo;

    public function __construct(ProjectRepository $projectRepo)
    {
        $this->projectRepo = $projectRepo;
    }

    public function index()
    {
        AuthMiddleware::check();

        $stats = $this->projectRepo->getDashboardStats();

        // Pass individual stats or the whole array
        $data = [
            'title' => 'ERP-Dashboard',
            'activeProjects' => $stats['active_projects'],
            'pendingEstimates' => $stats['active_leads'] ?? 0, // Maps to 'active_leads' from repo
            'thisMonthRevenue' => $stats['revenue_this_month'],
            'recentActivity' => $stats['recent_activity'],
            'pendingTasks' => $stats['pending_tasks'],
            'upcomingDeadlines' => $stats['upcoming_deadlines'],
            'projectStatus' => $stats['project_status'],
            'totalEmployees' => $stats['total_employees'],
            'presentEmployees' => $stats['present_employees'],
            'pendingRequests' => $stats['pending_requests']
        ];

        view('index', $data, 'app');
    }

    public function projectAnalytics()
    {
        AuthMiddleware::check();

        // Basic permission check - ideally should be robust
        // if (Auth::user()->role !== 'Superadmin') { ... }

        $filters = [
            'city' => $_GET['city'] ?? null,
            'branch' => $_GET['branch'] ?? null,
        ];

        $stats = $this->projectRepo->getProjectAnalytics($filters);
        $cities = $this->projectRepo->getAllCities();
        $branches = $this->projectRepo->getAllBranches();

        $data = [
            'title' => 'Advanced Project Dashboard',
            'stats' => $stats,
            'cities' => $cities,
            'branches' => $branches,
            'filters' => $filters
        ];

        view('sales/projects/dashboard', $data, 'app');
    }
}
