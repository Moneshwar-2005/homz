<?php
class EstimateController
{
    private EstimateService $service;
    private ProjectService $projectService;
    private RequestService $requestService;
    private $qcService;

    public function __construct(EstimateService $service, ProjectService $projectService, RequestService $requestService)
    {
        $this->service = $service;
        $this->projectService = $projectService;
        $this->requestService = $requestService;
        $this->qcService = new QCService();
    }

    public function index()
    {
        AuthMiddleware::check();
        PermissionService::hasPage('projects');

        $data = $this->service->getFormDependencies();
        $data['title'] = 'ERP - Projects';
        view('sales.projects.index', $data, 'app');
    }

    public function create()
    {
        AuthMiddleware::check();
        $projectToken = $_GET['project'] ?? '';
        $sourceToken = $_GET['source'] ?? '';

        $project = $this->projectService->getProjectByToken($projectToken);
        if (!$project) {
            die("Project not found");
        }

        $estimate = null;
        $items = [];

        if ($sourceToken) {
            $source = $this->service->getEstimateByToken($sourceToken);
            if ($source) {
                $estimate = $source;
                unset($estimate['id'], $estimate['token'], $estimate['quote_reference'], $estimate['created_at'], $estimate['updated_at']);
                $estimate['estimate_type'] = 'revision';
                $items = $this->service->getEstimateItems($source['id']);
                // Clear IDs from items so they are treated as new
                foreach ($items as &$item) unset($item['id'], $item['estimate_id']);
            }
        }

        view('sales.estimates.add', [
            'project'  => $project,
            'estimate' => $estimate,
            'items'    => $items,
            'complimentaries' => $this->service->getComplimentaries(),
            'project_complimentaries' => $this->projectService->getProjectComplimentaries($project['id']),
            'title'    => 'New Estimate - ' . $project['name']
        ], 'app');
    }

    public function contract($token)
    {
        AuthMiddleware::check();
        $estimate = $this->service->getEstimateByToken($token);

        if (!$estimate) {
            die("Estimate not found");
        }

        if ($estimate['status'] === 'booked') {
            die("This estimate is booked and locked from editing.");
        }

        $project = $this->projectService->getProjectById($estimate['customer_id']);
        $items = $this->service->getEstimateItems($estimate['id']);

        // Pass mode='contract' to the view
        view('sales.estimates.edit', [
            'estimate' => $estimate,
            'project' => $project,
            'items' => $items,
            'complimentaries' => $this->service->getComplimentaries(),
            'project_complimentaries' => $this->projectService->getProjectComplimentaries($project['id']),
            'mode' => 'contract',
            'title' => 'Edit Contract - ' . $estimate['quote_reference']
        ], 'app');
    }

    public function interim($token)
    {
        AuthMiddleware::check();
        $estimate = $this->service->getEstimateByToken($token);

        if (!$estimate) {
            die("Estimate not found");
        }

        if ($estimate['status'] === 'booked') {
            die("This estimate is booked and locked from editing.");
        }

        $project = $this->projectService->getProjectById($estimate['customer_id']);
        $items = $this->service->getEstimateItems($estimate['id']);

        view('sales.estimates.edit', [
            'estimate' => $estimate,
            'project' => $project,
            'items' => $items,
            'complimentaries' => $this->service->getComplimentaries(),
            'project_complimentaries' => $this->projectService->getProjectComplimentaries($project['id']),
            'mode' => 'interim',
            'title' => 'Edit Interim - ' . $estimate['quote_reference']
        ], 'app');
    }

    public function edit($token)
    {
        AuthMiddleware::check();

        // Check permission
        if (!PermissionMiddleware::hasAction('edit')) {
            http_response_code(403);
            die("You do not have permission to edit estimates.");
        }

        $estimate = $this->service->getEstimateByToken($token);

        if (!$estimate) {
            die("Estimate not found");
        }

        if ($estimate['status'] === 'booked') {
            die("This estimate is booked and locked from editing.");
        }

        $project = $this->projectService->getProjectById($estimate['customer_id']);
        $items = $this->service->getEstimateItems($estimate['id']);
        $complimentaries = $this->service->getComplimentaries();
        $projectComplimentaries = $this->projectService->getProjectComplimentaries($project['id']);

        view('sales.estimates.edit', [
            'estimate' => $estimate,
            'project' => $project,
            'items' => $items,
            'complimentaries' => $complimentaries,
            'project_complimentaries' => $projectComplimentaries,
            'mode' => 'estimate', // Default mode
            'title' => 'Edit Estimate - ' . $estimate['quote_reference']
        ], 'app');
    }

    public function view($token)
    {
        AuthMiddleware::check();
        $estimate = $this->service->getEstimateByToken($token);

        if (!$estimate) {
            die("Estimate not found");
        }

        $project = $this->projectService->getProjectById($estimate['customer_id']);
        $items = $this->service->getEstimateItems($estimate['id']);

        // Fetch complimentaries
        $complimentaries = $this->service->getComplimentaries();
        $projectComplimentaries = $this->projectService->getProjectComplimentaries($estimate['customer_id']);

        // Fetch requests for this estimate
        $requests = $this->requestService->getRequestsByEstimate($estimate['id']);

        // Permission-based checks (using sub-permissions)
        $canEditSpecialDiscount = PermissionService::hasAction('edit_special_discount');
        $canEditDefaultDiscount = PermissionService::hasAction('edit_default_discount');
        $canEditBranchDiscount = PermissionService::hasAction('edit_branch_discount');
        $canEditRmDiscount = PermissionService::hasAction('edit_rm_discount');
        $canEditComplimentaries = PermissionService::hasAction('edit_complimentaries');

        // Determine editability flags
        $finalCost = $estimate['project_cost'] ?? 0;
        $addDisc = (int)($estimate['additional_discount'] ?? 0);
        $addeditable = ($addDisc != 10);
        $editable = ($finalCost > 599999);

        view('sales.estimates.view', [
            'estimate' => $estimate,
            'project'  => $project,
            'items'    => $items,
            'complimentaries' => $complimentaries,
            'projectComplimentaries' => $projectComplimentaries,
            'requests' => $requests,
            'canEditSpecialDiscount' => $canEditSpecialDiscount,
            'canEditDefaultDiscount' => $canEditDefaultDiscount,
            'canEditBranchDiscount' => $canEditBranchDiscount,
            'canEditRmDiscount' => $canEditRmDiscount,
            'canEditComplimentaries' => $canEditComplimentaries,
            'addeditable' => $addeditable,
            'editable' => $editable,
            'title'    => 'Estimate - ' . $estimate['quote_reference']
        ], 'app');
    }

    public function download($token)
    {
        AuthMiddleware::check();

        // Check permission
        if (!PermissionMiddleware::hasAction('download')) {
            http_response_code(403);
            die("You do not have permission to download estimate PDFs.");
        }

        die("PDF Download Service is not yet ported.");
    }

    public function designerAvailability()
    {
        AuthMiddleware::check();
        PermissionService::hasPage('projects');

        $filters = [
            'city' => $_GET['city'] ?? '',
            'branch' => $_GET['branch'] ?? '',
            'search' => $_GET['search'] ?? ''
        ];

        // Fetch user permissions for 'load'
        $userBranches = $this->service->getUserBranches('load');
        $userCities = $this->service->getUserCities('load');

        $filters['user_branches'] = $userBranches;
        $filters['user_cities'] = $userCities;

        $designers = $this->projectService->getDesignerAvailability($filters);

        // Filter dropdown options by permission scope
        if (Auth::user()->role === 'Superadmin') {
            $cities = $this->projectService->getAllCities();
            $branches = $this->projectService->getAllBranches();
        } else {
            if (!empty($userBranches)) {
                $branchIds = array_map(fn($b) => $b['branch_id'], $userBranches);
                $branches = $this->projectService->getFilteredBranches($branchIds);
                // For branches, we show cities they belong to
                $cityIds = array_unique(array_map(fn($b) => $this->projectService->getBranchCityId($b['branch_id']), $userBranches));
                $cities = $this->projectService->getFilteredCities($cityIds);
            } elseif (!empty($userCities)) {
                $cityIds = array_map(fn($c) => $c['city_id'], $userCities);
                $cities = $this->projectService->getFilteredCities($cityIds);
                // For cities, we show all branches in those cities
                $allBranches = $this->projectService->getAllBranches();
                $branches = array_filter($allBranches, function ($b) use ($cityIds) {
                    $branchCityId = $this->projectService->getBranchCityId($b['id']);
                    return in_array($branchCityId, $cityIds);
                });
            } else {
                $cities = $this->projectService->getAllCities();
                $branches = $this->projectService->getAllBranches();
            }
        }

        view('sales.projects.designer_availability', [
            'title' => 'Designer Availability & Workload',
            'designers' => $designers,
            'cities' => $cities,
            'branches' => $branches,
            'filters' => $filters
        ], 'app');
    }

    /**
     * Send estimate to QC for review
     */
    public function sendToQC()
    {
        AuthMiddleware::check();

        // Check permission
        if (!PermissionMiddleware::hasAction('send_to_qc')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'You do not have permission to send estimates to QC']);
            exit;
        }

        $estimateId = $_POST['estimate_id'] ?? null;
        $userId = $_SESSION['user_id'] ?? null;

        if (!$estimateId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Estimate ID is required']);
            exit;
        }

        $result = $this->qcService->sendToQC($estimateId, $userId);

        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    }
}
