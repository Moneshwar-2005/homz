<?php
class EstimateController
{
    private EstimateService $service;
    private ProjectService $projectService;
    private RequestService $requestService;

    private EstimatePdfService $pdfService;
    private EstimateActivityLogService $activityLogService;

    public function __construct(
        EstimateService $service,
        ProjectService $projectService,
        RequestService $requestService,
        EstimatePdfService $pdfService,
        EstimateActivityLogService $activityLogService
    ) {
        $this->service = $service;
        $this->projectService = $projectService;
        $this->requestService = $requestService;
        $this->pdfService = $pdfService;
        $this->activityLogService = $activityLogService;
    }

    // ... (rest of methods)

    public function download($token)
    {
        AuthMiddleware::check();

        $isClient = ($_SESSION['user_role'] ?? '') === 'client';

        // Check permission if it's an employee
        // Permission 'download' removed as per plan; available to all authenticated users by default.
        if (!$isClient && !Auth::check()) {
            http_response_code(403);
            die("You must be logged in to download estimate PDFs.");
        }

        // Get estimate to check QC status & project
        $estimate = $this->service->getEstimateByToken($token);
        if (!$estimate) {
            http_response_code(404);
            die("Estimate not found.");
        }

        if ($isClient) {
            // Verify this estimate's project belongs to the logged in client
            $project = $this->projectService->getProjectById($estimate['customer_id']);
            if (!$project || $project['client_user_id'] != $_SESSION['user_id']) {
                http_response_code(403);
                die("You are not authorized to view this document.");
            }
        } else {
            // Download blocked until QC verifies for booked projects
            $project = $this->projectService->getProjectById($estimate['customer_id']);
            $qcStatus = $estimate['qc_status'] ?? 'pending';
            $isBooked = ($project['status'] === 'booked');
            
            $canDownload = true;
            if ($isBooked && $qcStatus !== 'verified') {
                $canDownload = false;
            }

            if (!$canDownload) {
                http_response_code(403);
                die("PDF Download Blocked: QC verification required for booked projects.");
            }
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

        $priceGroupId = $project['price_group_id'] ?? $this->service->getGroupId($project['city'], $project['created_at']);

        // Fetch floor names from the project so they appear immediately on create
        $rawFloorNames = $project['floor_names'] ?? 'Ground Floor';
        $floorNamesArray = array_map('trim', explode(',', $rawFloorNames));

        $projectComplimentariesDetails = $this->projectService->getProjectComplimentaryDetails($project['id'], null);

        view('sales.estimates.add', [
            'project' => $project,
            'estimate' => $estimate,
            'items' => $items,
            'complimentaries' => $this->service->getComplimentaries(),
            'project_complimentaries' => $this->projectService->getProjectComplimentaries($project['id']),
            'projectComplimentariesDetails' => $projectComplimentariesDetails,
            'is_option' => $isOption,
            'source_reference' => $sourceReference,
            'price_group_id' => $priceGroupId,
            'is_locked' => false,
            'can_edit' => true,
            'can_download' => false,
            'requires_qc' => false,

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

        $priceGroupId = $project['price_group_id'] ?? $this->service->getGroupId($project['city'], $project['created_at']);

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

        $priceGroupId = $project['price_group_id'] ?? $this->service->getGroupId($project['city'], $project['created_at']);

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

        $estimate = $this->service->getEstimateByToken($token);
        if (!$estimate) {
            die("Estimate not found");
        }

        // Check permission: 
        // 1. General edit permission OR 
        // 2. Assigned QC member OR 
        // 3. QC Head with assignment permission
        $isAssignee = ($estimate['qc_assignee_id'] === $_SESSION['user_employee_id']);
        $isQCHead = PermissionMiddleware::hasAction('project_team_assign');
        
        if (!PermissionMiddleware::hasAction('estimate_edit') && !$isAssignee && !$isQCHead) {
            http_response_code(403);
            die("You do not have permission to edit estimates.");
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

        $priceGroupId = $project['price_group_id'] ?? $this->service->getGroupId($project['city'], $project['created_at']);
        $floorNames = $this->service->getFloorNames($estimate['id']);
        if (empty($floorNames) && !empty($project['id'])) {
            $floorNames = $this->service->getFloorNames($project['id']);
        }

        $qcStatus = $estimate['qc_status'] ?? 'pending';
        $isQCInProgress = in_array($qcStatus, ['sent_to_qc', 'assigned', 'submitted_to_head']);
        
        $canEdit = !$isLocked;
        if ($isQCInProgress) {
            $isAssignee = ($estimate['qc_assignee_id'] === $_SESSION['user_employee_id']);
            $isQCHead = PermissionService::hasAction('project_team_assign');
            if (!$isAssignee && !$isQCHead) {
                $canEdit = false;
            }
        }

        $canDownload = ($qcStatus === 'verified' || ($project['status'] !== 'booked'));
        $requiresQC = ($project['status'] === 'booked' && $qcStatus !== 'verified');
        $isQCHead = PermissionService::hasAction('project_team_assign');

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
            'can_edit' => $canEdit,
            'edit_reason' => '',
            'edit_warning' => '',
            'can_download' => $canDownload,
            'download_reason' => '',
            'requires_qc' => $requiresQC,

            'title' => 'Edit Estimate - ' . $estimate['quote_reference']
        ], 'app');
    }

    public function compare()
    {
        AuthMiddleware::check();
        
        $tokens = $_GET['tokens'] ?? '';
        if (empty($tokens)) {
            die("No estimates selected for comparison.");
        }
        
        $tokenList = explode(',', $tokens);
        if (count($tokenList) < 2) {
            die("Please select at least two estimates to compare.");
        }
        
        $estimates = [];
        $project = null;
        
        foreach ($tokenList as $token) {
            $estimate = $this->service->getEstimateByToken(trim($token));
            if ($estimate) {
                $estimates[] = $estimate;
                if (!$project) {
                    $project = $this->projectService->getProjectById($estimate['customer_id']);
                }
            }
        }
        
        if (empty($estimates)) {
            die("Invalid estimates.");
        }
        
        // Fetch items for each estimate
        $compareData = [];
        foreach ($estimates as $est) {
            $est['items'] = $this->service->getEstimateItems($est['id']);
            $compareData[] = $est;
        }
        
        view('sales.estimates.compare', [
            'project' => $project,
            'compareData' => $compareData,
            'title' => 'Compare Estimates - ' . ($project['project_name'] ?? $project['name'] ?? 'Project')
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
        $projectComplimentariesDetails = $this->projectService->getProjectComplimentaryDetails($project['id'], $estimate['id']);

        // Fetch requests for this estimate
        $requests = $this->requestService->getRequestsByEstimate($estimate['id']);

        // Activity log for view page
        $activities = $this->activityLogService->getFormattedTimeline($estimate['id']);

        view('sales.estimates.view_new', [
            'estimate' => $estimate,
            'project' => $project,
            'items' => $items,
            'projectComplimentariesDetails' => $projectComplimentariesDetails,
            'requests' => $requests,
            'activities' => $activities,
            'title' => 'View Estimate - ' . $estimate['quote_reference']
        ], 'app');
    }




    /* designerAvailability removed */

    public function sendToQC()
    {
        AuthMiddleware::check();
        $estimateId = $_POST['estimate_id'] ?? null;
        if (!$estimateId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Estimate ID required']);
            exit;
        }

        // Search by token if it's not numeric
        if (!is_numeric($estimateId)) {
            $estimate = $this->service->getEstimateByToken($estimateId);
            $estimateId = $estimate['id'] ?? null;
        }

        if (!$estimateId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Invalid Estimate']);
            exit;
        }

        $res = $this->service->updateQCStatus($estimateId, 'sent_to_qc');
        
        if ($res) {
            // 3. Notify QC Heads (whoever has 'qc_assign' permission)
            $db = Database::connect();
            $stmt = $db->prepare("
                SELECT u.id
                FROM sub_permission_assignments spa
                JOIN sub_permissions sp ON sp.id = spa.sub_permission_id
                JOIN users u ON u.employee_id = spa.employee_id
                WHERE sp.slug = 'project_team_assign' AND u.status = 'Active'
            ");
            $stmt->execute();
            $recipientIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

            if (empty($recipientIds)) {
                // Fallback to SuperAdmins
                $stmt = $db->prepare("SELECT id FROM users WHERE role = 'SuperAdmin' AND status = 'Active'");
                $stmt->execute();
                $recipientIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
            }

            // Log the activity
            $this->activityLogService->logSentToQC($estimateId, $_SESSION['user_id'] ?? 0);

            if (!empty($recipientIds)) {
                $notifService = new NotificationService(new NotificationRepository());
                $estimateData = $this->service->getEstimateById($estimateId);
                foreach ($recipientIds as $userId) {
                    $notifService->notify(
                        $userId,
                        'Estimate Sent to QC',
                        'A new estimate (' . ($estimateData['quote_reference'] ?? 'Ref') . ') has been sent for QC review.',
                        '/sales/qc/queue'
                    );
                }
            }
            
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
            exit;
        }

        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Status update failed']);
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
    public function apiSearch()
    {
        AuthMiddleware::check();
        $query = $_GET['q'] ?? '';
        if (strlen($query) < 2) {
            header('Content-Type: application/json');
            echo json_encode([]);
            exit;
        }

        $results = $this->service->searchEstimates($query);
        header('Content-Type: application/json');
        echo json_encode($results);
        exit;
    }

    public function apiImport()
    {
        AuthMiddleware::check();
        $sourceId = $_POST['source_id'] ?? null;
        $targetProjectId = $_POST['project_id'] ?? null;
        $label = $_POST['label'] ?? 'Imported Estimate';

        if (!$sourceId || !$targetProjectId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Source and Target IDs required']);
            exit;
        }

        $newId = $this->service->importEstimate($sourceId, $targetProjectId, $label);
        if ($newId) {
            $newEst = $this->service->getEstimateById($newId);
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'token' => $newEst['token'] ?? '']);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Failed to import estimate']);
        }
        exit;
    }
}
