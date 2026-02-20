<?php
class EstimateController
{
    private EstimateService $service;
    private ProjectService $projectService;
    private RequestService $requestService;

    private EstimatePdfService $pdfService;
    private QCService $qcService;
    private EstimateActivityLogService $activityLogService;

    public function __construct(
        EstimateService $service,
        ProjectService $projectService,
        RequestService $requestService,
        EstimatePdfService $pdfService,
        QCService $qcService,
        EstimateActivityLogService $activityLogService
    ) {
        $this->service = $service;
        $this->projectService = $projectService;
        $this->requestService = $requestService;
        $this->pdfService = $pdfService;
        $this->qcService = $qcService;
        $this->activityLogService = $activityLogService;
    }

    // ... (rest of methods)

    public function download($token)
    {
        AuthMiddleware::check();

        // Check permission
        if (!PermissionMiddleware::hasAction('download')) {
            http_response_code(403);
            die("You do not have permission to download estimate PDFs.");
        }

        // Get estimate to check QC status
        $estimate = $this->service->getEstimateByToken($token);
        if (!$estimate) {
            http_response_code(404);
            die("Estimate not found.");
        }

        // Check QC download permission
        require_once __DIR__ . '/../../Helpers/QCPermissionHelper.php';
        $downloadPermission = QCPermissionHelper::canDownloadPDF($estimate['id']);

        if (!$downloadPermission['can_download']) {
            http_response_code(403);
            die("PDF Download Blocked: " . $downloadPermission['reason']);
        }

        try {
            $pdfContent = $this->pdfService->generatePdf($token);

            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="Estimate_' . $token . '.pdf"');
            header('Content-Length: ' . strlen($pdfContent));
            echo $pdfContent;
            exit;
        } catch (Exception $e) {
            die("Error generating PDF: " . $e->getMessage());
        }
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

        if (empty($projectToken) && !empty($_GET['project_id'])) {
            $project = $this->projectService->getProjectById($_GET['project_id']);
        } else {
            $project = $this->projectService->getProjectByToken($projectToken);
        }

        if (!$project) {
            die("Project not found. Token received: '" . htmlspecialchars($projectToken) . "'. GET: " . json_encode($_GET));
        }

        $estimate = null;
        $items = [];

        $isOption = ($_GET['mode'] ?? '') === 'option';
        $sourceReference = null;

        if ($sourceToken) {
            $source = $this->service->getEstimateByToken($sourceToken);
            if ($source) {
                $estimate = $source;
                $sourceReference = $source['quote_reference']; // Pass this to view

                unset($estimate['id'], $estimate['token'], $estimate['quote_reference'], $estimate['created_at'], $estimate['updated_at']);
                $estimate['estimate_type'] = $isOption ? 'option' : 'revision';
                $items = $this->service->getEstimateItems($source['id']);
                // Clear IDs from items so they are treated as new
                foreach ($items as &$item)
                    unset($item['id'], $item['estimate_id']);
            }
        }

        $priceGroupId = $project['price_group_id'] ?? $this->service->getGroupId($project['city_id'], $project['created_at']);

        view('sales.estimates.add', [
            'project' => $project,
            'estimate' => $estimate,
            'items' => $items,
            'complimentaries' => $this->service->getComplimentaries(),
            'project_complimentaries' => $this->projectService->getProjectComplimentaries($project['id']),
            'is_option' => $isOption,
            'source_reference' => $sourceReference,
            'price_group_id' => $priceGroupId,
            'is_locked' => false,
            'can_edit' => true,
            'can_download' => false,
            'requires_qc' => false,
            'is_qc_head' => false,
            'requests' => [],
            'activities' => [],
            'title' => 'New Estimate - ' . $project['name']
        ], 'app');
    }

    public function contract($token)
    {
        AuthMiddleware::check();
        $estimate = $this->service->getEstimateByToken($token);

        if (!$estimate) {
            die("Estimate not found");
        }

        if ($estimate['status'] === 'booked' || ($estimate['is_locked'] ?? 0) == 1) {
            die("This estimate is locked from editing.");
        }

        $project = $this->projectService->getProjectById($estimate['customer_id']);
        $items = $this->service->getEstimateItems($estimate['id']);

        $priceGroupId = $project['price_group_id'] ?? $this->service->getGroupId($project['city_id'], $project['created_at']);

        // Pass mode='contract' to the view
        view('sales.estimates.edit', [
            'estimate' => $estimate,
            'project' => $project,
            'items' => $items,
            'complimentaries' => $this->service->getComplimentaries(),
            'project_complimentaries' => $this->projectService->getProjectComplimentaries($project['id'], $estimate['id']),
            'projectComplimentariesDetails' => $this->projectService->getProjectComplimentaryDetails($project['id'], $estimate['id']),
            'mode' => 'contract',
            'price_group_id' => $priceGroupId,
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

        if ($estimate['status'] === 'booked' || ($estimate['is_locked'] ?? 0) == 1) {
            die("This estimate is locked from editing.");
        }

        $project = $this->projectService->getProjectById($estimate['customer_id']);
        $items = $this->service->getEstimateItems($estimate['id']);

        $priceGroupId = $project['price_group_id'] ?? $this->service->getGroupId($project['city_id'], $project['created_at']);

        view('sales.estimates.edit', [
            'estimate' => $estimate,
            'project' => $project,
            'items' => $items,
            'complimentaries' => $this->service->getComplimentaries(),
            'project_complimentaries' => $this->projectService->getProjectComplimentaries($project['id']),
            'mode' => 'interim',
            'price_group_id' => $priceGroupId,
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

        $isLocked = ($estimate['status'] === 'booked' || ($estimate['is_locked'] ?? 0) == 1);

        $project = $this->projectService->getProjectById($estimate['customer_id']);
        $items = $this->service->getEstimateItems($estimate['id']);
        $complimentaries = $this->service->getComplimentaries();
        $projectComplimentaries = $this->projectService->getProjectComplimentaries($project['id'], $estimate['id']);
        $projectComplimentariesDetails = $this->projectService->getProjectComplimentaryDetails($project['id'], $estimate['id']);

        // Fetch requests for this estimate
        $requests = $this->requestService->getRequestsByEstimate($estimate['id']);

        // Fetch activity log
        $activities = $this->activityLogService->getFormattedTimeline($estimate['id']);

        $priceGroupId = $project['price_group_id'] ?? $this->service->getGroupId($project['city_id'], $project['created_at']);
        $floorNames = $this->service->getFloorNames($estimate['id']);
        if (empty($floorNames) && !empty($project['id'])) {
            $floorNames = $this->service->getFloorNames($project['id']);
        }

        // QC Permission Checks
        require_once __DIR__ . '/../../Helpers/QCPermissionHelper.php';
        $userEmployeeId = Auth::user()->employee_id ?? null;

        $qcPermission = QCPermissionHelper::canEditEstimate($estimate['id'], $userEmployeeId);
        $downloadPermission = QCPermissionHelper::canDownloadPDF($estimate['id']);
        $requiresQC = QCPermissionHelper::requiresQC($estimate['id']);
        $isQCHead = QCPermissionHelper::isQCHead($userEmployeeId);

        view('sales.estimates.edit', [
            'estimate' => $estimate,
            'project' => $project,
            'items' => $items,
            'complimentaries' => $complimentaries,
            'project_complimentaries' => $projectComplimentaries,
            'projectComplimentariesDetails' => $projectComplimentariesDetails,
            'mode' => 'estimate', // Default mode
            'is_locked' => $isLocked,
            'price_group_id' => $priceGroupId,
            'floor_names' => $floorNames,
            'requests' => $requests,
            'activities' => $activities,
            // QC-related data
            'can_edit' => $qcPermission['can_edit'],
            'edit_reason' => $qcPermission['reason'] ?? '',
            'edit_warning' => $qcPermission['warning'] ?? '',
            'can_download' => $downloadPermission['can_download'],
            'download_reason' => $downloadPermission['reason'] ?? '',
            'requires_qc' => $requiresQC,
            'is_qc_head' => $isQCHead,
            'qc_status' => $estimate['qc_status'] ?? 'pending',
            'title' => 'Edit Estimate - ' . $estimate['quote_reference']
        ], 'app');
    }

    public function view($token)
    {
        header('Location: ' . BASE_PATH . '/estimates/edit/' . $token);
        exit;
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

        $estimateId = $_POST['estimate_id'] ?? null;
        $userId = $_SESSION['user_id'] ?? null;

        if (!$estimateId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Estimate ID is required']);
            exit;
        }

        // Check if user has permission to edit/manage this estimate
        require_once __DIR__ . '/../../Helpers/QCPermissionHelper.php';
        $userEmployeeId = Auth::user()->employee_id ?? null;
        $perm = QCPermissionHelper::canEditEstimate($estimateId, $userEmployeeId);

        if (!$perm['can_edit']) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'You do not have permission to send this estimate to QC. ' . ($perm['reason'] ?? '')]);
            exit;
        }

        $result = $this->qcService->sendToQC($estimateId, $userId);

        if ($result['success']) {
            $this->activityLogService->logSentToQC($estimateId, $userId);
        }

        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    }
    public function save()
    {
        AuthMiddleware::check();
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);

        if (empty($data['project_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Project ID required']);
            exit;
        }

        $project = $this->projectService->getProjectById($data['project_id']);
        if (!$project) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Invalid Project']);
            exit;
        }

        // Prepare estimate data
        $estData = [
            'id' => !empty($data['estimate_id']) ? $data['estimate_id'] : null,
            'customer_id' => $data['project_id'],
            'created_at' => $data['created_at'] ?? date('Y-m-d'),
            'proposal_date' => $data['proposal_date'] ?? $data['created_at'] ?? date('Y-m-d'),
            'status' => $data['status'] ?? 'draft',
            'is_option' => !empty($data['is_option']) ? 1 : 0,
            'source_reference' => $data['source_reference'] ?? null,
            // 'quote_reference' is handled by saveEstimate if new
        ];

        // Save Header
        $estId = $this->service->saveEstimate($estData);

        if (!$estId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Failed to save estimate header']);
            exit;
        }

        // Save Items
        if (isset($data['items']) && is_array($data['items'])) {
            $mappedItems = [];
            foreach ($data['items'] as $item) {
                $mappedItems[] = [
                    'id' => $item['id'] ?? null,
                    'room_name' => $item['room_name'] ?? $item['roomName'] ?? 'General',
                    'floor' => $item['floor'] ?? $item['floorName'] ?? 'Floor 1',
                    'product_name' => $item['name'] ?? $item['product_name'] ?? 'Unknown',
                    'product_description' => $item['description'] ?? $item['product_description'] ?? '',
                    'finish' => $item['finish'] ?? '',
                    'rate' => $item['rate'] ?? 0,
                    'discount' => $item['discount'] ?? 0,
                    'discounted_rate' => $item['discounted_rate'] ?? 0,
                    'area' => $item['area'] ?? 0,
                    'actual_price' => $item['actual_price'] ?? 0,
                    'offer_price' => $item['offer_price'] ?? 0,
                    'category' => $item['category'] ?? 'room',
                    'note' => $item['note'] ?? ''
                ];
            }
            $this->service->saveEstimateItems($estId, $mappedItems);
        }

        $this->service->recalculateEstimateTotal($estId);
        $updatedItems = $this->service->getEstimateItems($estId);
        $estimate = $this->service->getEstimateById($estId);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'id' => $estId,
            'project_token' => $project['token'] ?? '',
            'estimate_token' => $estimate['token'] ?? '',
            'items' => $updatedItems
        ]);
        exit;
    }
    public function duplicateOption()
    {
        AuthMiddleware::check();
        $sourceToken = $_POST['source_token'] ?? null;

        if (!$sourceToken) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Source token required']);
            exit;
        }

        $source = $this->service->getEstimateByToken($sourceToken);
        if (!$source) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Estimate not found']);
            exit;
        }

        $newId = $this->service->duplicateAsOption($source['id']);

        if ($newId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Failed to duplicate']);
        }
        exit;
    }

    public function getActivityLog()
    {
        AuthMiddleware::check();
        $estimateId = $_GET['estimate_id'] ?? null;

        if (!$estimateId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Estimate ID required']);
            exit;
        }

        $logs = $this->activityLogService->getFormattedTimeline($estimateId);

        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'logs' => $logs]);
        exit;
    }
}
