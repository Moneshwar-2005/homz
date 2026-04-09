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

        $params = [
            'city' => $this->query('city'),
            'branch' => $this->query('branch'),
        ];

        $stats = $this->projectRepo->getDashboardStats($filter, $params);
        $analytics = $this->projectRepo->getProjectAnalytics($params);
        $recentProjects = $this->projectRepo->getRecentActiveProjects(4);
        
        $cities = $this->masterRepo->getCities();
        $branches = $this->masterRepo->getBranches();

        $this->render('index', [
            'title' => 'ERP-Dashboard',
            'currentFilter' => $filter,
            'currentParams' => $params,
            'cities' => $cities,
            'branches' => $branches,
            'activeProjects' => $stats['active_projects'],
            'totalProjects' => $stats['total_projects'],
            'pendingEstimates' => $stats['active_leads'] ?? 0,
            'thisMonthRevenue' => $stats['revenue_this_month'],
            'pendingRequests' => $stats['pending_requests'],
            'analytics' => $analytics,
            'recentProjects' => $recentProjects,
            'pendingApprovals' => $stats['pending_approvals'] ?? [],
            'mySubmissions' => $stats['my_submissions'] ?? []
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
