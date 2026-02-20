<?php
class ProjectController
{
    private ProjectService $service;

    public function __construct(ProjectService $service)
    {
        $this->service = $service;
    }

    public function saveProject()
    {
        AuthMiddleware::check();

        $isEdit = !empty($_POST['id']);
        $permission = $isEdit ? 'edit' : 'create';

        if (!PermissionMiddleware::hasAction($permission)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => "You do not have permission to " . ($isEdit ? "edit" : "create") . " projects"]);
            exit;
        }

        $res = $this->service->saveProject($_POST);
        header('Content-Type: application/json');

        if (is_array($res)) {
            echo json_encode(['success' => true, 'id' => $res['id'], 'token' => $res['token']]);
        } else {
            echo json_encode(['success' => (bool) $res]);
        }
        exit;
    }

    public function apiGetProject()
    {
        AuthMiddleware::check();

        if (!PermissionMiddleware::hasAction('view')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }

        $token = $_GET['token'] ?? $_GET['id'] ?? '';
        $project = $this->service->getProjectByToken($token);
        header('Content-Type: application/json');
        echo json_encode($project);
        exit;
    }

    public function viewProject($token)
    {
        AuthMiddleware::check();

        if (!PermissionMiddleware::hasAction('view')) {
            http_response_code(403);
            die("You do not have permission to view projects.");
        }

        $project = $this->service->getProjectByToken($token);
        if (!$project) {
            http_response_code(404);
            echo "Project not found";
            exit;
        }

        // Use repo/service directly for estimates? 
        // We need to fetch estimates to show them in the list.
        // ProjectService has injected EstimateRepository, so we can access it via a new wrapper method 
        // or just rely on ProjectService returning it if we add it.
        // I'll assume I'll add getProjectEstimates to ProjectService or used Reflection? No.
        // I will add getProjectEstimates to ProjectService.

        // Wait, I haven't added getProjectEstimates to ProjectService yet.
        // But I CANNOT edit ProjectService while creating ProjectController in one step? 
        // I'll rely on it availability, and update ProjectService immediately after if I missed it.
        // Actually, looking at my ProjectService creation step... I did NOT include getProjectEstimates explicitly public.
        // I included getProjectDashboardData which returns timeline, docs, receipts.
        // I need to add getProjectEstimates to ProjectService.
        // I will add it to this controller code assuming it exists, and then update Service.

        // Actually, better: I can inject EstimateService into this Controller too?
        // No, trying to separate concerns. ProjectController shouldn't depend on EstimateService just for a list.
        // The list of estimates is part of the Project View.
        // I'll stick to ProjectService providing it.

        $estimates = $this->service->getProjectEstimates($project['id']);
        $dashboard = $this->service->getProjectDashboardData($project['id']);

        // Override timeline with advanced data
        $timeline = $this->service->getAdvancedTimeline($project['id']);

        // We need 'employees' for some dropdowns? 
        // EstimateController used $this->service->getFormDependencies() which used EmployeeRepo.
        // ProjectService doesn't have getFormDependencies.
        // I should probably fetch active employees here or via ProjectService.
        // For now, I'll avoid breaking it by adding getActiveEmployees to ProjectService or assuming static access/EmployeeService injection.
        // Let's assume ProjectService has a method getFormDependencies equivalent or I'll add it.
        // I'll add getEmployees to ProjectService.

        $employees = $this->service->getEmployees();
        $requests = $this->service->getProjectRequests($project['id']);
        $masterData = $this->service->getMasterData();

        view('sales.projects.view', array_merge($employees, $masterData, [
            'project' => $project,
            'estimates' => $estimates,
            'timeline' => $timeline,
            'documents' => $dashboard['documents'],
            'requests' => $requests,
            'receipts' => $dashboard['receipts'],
            'title' => 'Project Dashboard - ' . $project['name']
        ]), 'app');
    }

    public function generateTimeline()
    {
        AuthMiddleware::check();

        if (!PermissionMiddleware::hasAction('create_timeline')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }

        $projectId = $_POST['project_id'] ?? $_GET['project_id'] ?? null;
        if ($projectId) {
            $res = $this->service->getProposedTimeline($projectId);
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'steps' => $res]);
            exit;
        }
        http_response_code(400);
        exit;
    }

    public function apiSaveProjectTimeline()
    {
        AuthMiddleware::check();

        if (!PermissionMiddleware::hasAction('edit_timeline')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }

        $projectId = $_POST['project_id'] ?? null;
        $steps = $_POST['steps'] ?? [];

        if ($projectId && !empty($steps)) {
            $res = $this->service->saveProjectTimeline($projectId, $steps);
            header('Content-Type: application/json');
            echo json_encode(['success' => (bool) $res]);
            exit;
        }

        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid data']);
        exit;
    }

    public function updateTimelineDate()
    {
        AuthMiddleware::check();

        if (!PermissionMiddleware::hasAction('edit_timeline')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }

        $id = $_POST['id'] ?? null;
        $date = $_POST['date'] ?? null;
        $moms = $_POST['moms'] ?? null;
        $comments = $_POST['delay_comments'] ?? null;
        $cascade = isset($_POST['cascade']) && $_POST['cascade'] == '1';
        $status = $_POST['status'] ?? 'pending';
        if ($status === 'reschedule')
            $status = 'pending';
        $paidAmount = $_POST['paid_amount'] ?? null;
        $isPaid = isset($_POST['is_paid']) && $_POST['is_paid'] == '1' ? 1 : 0;
        $paymentDate = ($isPaid && !empty($_POST['payment_date'])) ? $_POST['payment_date'] : null;
        $estimateId = $_POST['estimate_id'] ?? null;

        if ($id && $date) {
            $isPaymentStep = isset($_POST['is_payment_step']) && $_POST['is_payment_step'] == '1';

            // Ensure payment proof is provided ONLY if it's a payment update
            if ($isPaymentStep && $isPaid && empty($_FILES['payment_proof']['name'])) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Payment proof is mandatory for recorded payments.']);
                exit;
            }

            $files = [];
            $uploadDir = "public/uploads/projects/";
            if (!is_dir($uploadDir))
                mkdir($uploadDir, 0777, true);

            foreach (['file_2d', 'file_3d', 'file_material_list', 'payment_proof'] as $fileKey) {
                if (!empty($_FILES[$fileKey]['name'])) {
                    $ext = pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION);
                    $fileName = $fileKey . "_" . $id . "_" . time() . "." . $ext;
                    $targetFile = $uploadDir . $fileName;
                    if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $targetFile)) {
                        $files[$fileKey] = $fileName;
                    }
                }
            }

            $newMOMText = $_POST['new_mom_text'] ?? null;
            $newMOMDate = $_POST['new_mom_date'] ?? null;

            $res = $this->service->rescheduleTimelineStep($id, $date, $moms, $comments, $cascade, $status, $paidAmount, $isPaid, $paymentDate, $files, $newMOMText, $newMOMDate, $estimateId);

            header('Content-Type: application/json');
            if (is_array($res)) {
                if (isset($res['error'])) {
                    echo json_encode(['success' => false, 'message' => $res['error']]);
                } else {
                    echo json_encode($res);
                }
            } else {
                echo json_encode(['success' => (bool) $res]);
            }
            exit;
        }

        http_response_code(400);
        exit;
    }

    public function saveTimeline()
    {
        AuthMiddleware::check();

        if (!PermissionMiddleware::hasAction('edit_timeline')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }

        $res = $this->service->saveTimeline($_POST);
        header('Content-Type: application/json');
        echo json_encode(['success' => (bool) $res]);
        exit;
    }

    public function saveReceipt()
    {
        AuthMiddleware::check();

        if (!PermissionMiddleware::hasAction('upload_receipts')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }

        $res = $this->service->saveReceipt($_POST);
        header('Content-Type: application/json');
        echo json_encode(['success' => (bool) $res]);
        exit;
    }

    public function saveDocument()
    {
        AuthMiddleware::check();

        if (!PermissionMiddleware::hasAction('upload_documents')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }

        if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $maxSize = 5 * 1024 * 1024; // 5MB
            if ($_FILES['file']['size'] > $maxSize) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'File size exceeds 5MB limit']);
                exit;
            }

            $uploadDir = __DIR__ . '/../../../public/uploads/projects/';
            if (!is_dir($uploadDir))
                mkdir($uploadDir, 0777, true);

            $fileName = time() . '_' . basename($_FILES['file']['name']);
            $targetPath = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['file']['tmp_name'], $targetPath)) {
                $data = $_POST;
                $data['file_path'] = 'public/uploads/projects/' . $fileName;
                $data['uploaded_by'] = Auth::user()->employee_id; // Ensure uploaded_by is set
                $res = $this->service->saveDocument($data);

                header('Content-Type: application/json');
                echo json_encode(['success' => (bool) $res]);
                exit;
            }
        }

        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Upload failed']);
        exit;
    }

    public function deleteDocument()
    {
        AuthMiddleware::check();

        if (!PermissionMiddleware::hasAction('delete_document')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }

        $id = $_POST['id'] ?? null;
        if ($id) {
            $res = $this->service->deleteDocument($id);
            header('Content-Type: application/json');
            echo json_encode(['success' => (bool) $res]);
            exit;
        }
        http_response_code(400);
        exit;
    }

    public function updateStatus()
    {
        AuthMiddleware::check();

        if (!PermissionMiddleware::hasAction('edit')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }

        $token = $_POST['token'] ?? '';
        $status = $_POST['status'] ?? '';

        if ($token && $status) {
            $res = $this->service->updateProjectStatus($token, $status);
            header('Content-Type: application/json');
            echo json_encode(['success' => (bool) $res]);
            exit;
        }

        http_response_code(400);
        exit;
    }

    public function getBookingInfo()
    {
        AuthMiddleware::check();

        if (!PermissionMiddleware::hasAction('view')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }

        $token = $_GET['token'] ?? '';
        $res = $this->service->getBookingInfo($token);
        header('Content-Type: application/json');
        echo json_encode($res);
        exit;
    }

    public function confirmBooking()
    {
        AuthMiddleware::check();

        if (!PermissionMiddleware::hasAction('edit')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }

        $res = $this->service->confirmBooking($_POST, $_FILES);
        header('Content-Type: application/json');
        echo json_encode($res);
        exit;
    }

    public function showClientBookingForm($token)
    {
        $project = $this->service->getProjectByBookingToken($token);
        if (!$project) {
            die("Invalid or expired booking link.");
        }

        // Fetch estimates to find the one marked as 'booked'
        $estimates = $this->service->getProjectEstimates($project['id']);
        $bookingEstimate = null;
        foreach ($estimates as $e) {
            if ($e['status'] === 'booked') {
                $bookingEstimate = $e;
                break;
            }
        }

        if (!$bookingEstimate) {
            die("Booking details not found or not yet confirmed by admin.");
        }

        $items = $this->service->getEstimateItems($bookingEstimate['id']);
        $complimentaries = $this->service->getProjectComplimentaryDetails($project['id']);

        view('sales.projects.client_booking', [
            'project' => $project,
            'estimate' => $bookingEstimate,
            'items' => $items,
            'complimentaries' => $complimentaries,
            'title' => 'Confirm Your Booking - Homzinterio'
        ], 'empty'); // Use empty layout for client-facing public page
    }

    public function handleClientSubmission()
    {
        $token = $_POST['booking_token'] ?? '';
        $res = $this->service->handleClientBookingFinalization($token, $_POST);

        if ($res['success']) {
            redirect("/client/booking/{$token}"); // Refresh to show success state
        } else {
            die($res['error'] ?? 'Submission failed.');
        }
    }

    public function viewProposalPDF($token)
    {
        $project = $this->service->getProjectByBookingToken($token);
        if (!$project) {
            die("Invalid or expired proposal link.");
        }

        $estimates = $this->service->getProjectEstimates($project['id']);
        $bookingEstimate = null;
        foreach ($estimates as $e) {
            if ($e['status'] === 'booked') {
                $bookingEstimate = $e;
                break;
            }
        }

        if (!$bookingEstimate) {
            die("Proposal details not found.");
        }

        $items = $this->service->getEstimateItems($bookingEstimate['id']);
        $complimentaries = $this->service->getProjectComplimentaryDetails($project['id']);

        // Inject PdfService (or get from container if possible, but constructor is already handling it in Service)
        // Wait, ProjectController doesn't have PdfService. ProjectService DOES.
        // I should probably move the PDF generation logic to ProjectService and just return binary here.
        // Actually, PdfService is a class, I can just instantiate it here or pass from Service.

        $pdfService = new PdfService();
        $pdfBinary = $pdfService->generateProposalPdf($project, $bookingEstimate, $items, $complimentaries);

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="proposal_' . $project['project_reference'] . '.pdf"');
        echo $pdfBinary;
        exit;
    }

    public function markEstimateAsCurrent()
    {
        AuthMiddleware::check();

        if (!PermissionMiddleware::hasAction('mark_current')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }

        $estimateId = $_POST['estimate_id'] ?? null;
        $projectId = $_POST['project_id'] ?? null;

        if ($estimateId && $projectId) {
            $res = $this->service->markEstimateAsCurrent($estimateId, $projectId);
            header('Content-Type: application/json');
            echo json_encode(['success' => (bool) $res]);
            exit;
        }

        http_response_code(400);
    }

    public function renameEstimate()
    {
        AuthMiddleware::check();

        $estimateId = $_POST['estimate_id'] ?? null;
        $label = $_POST['estimate_label'] ?? null;

        if ($estimateId) {
            $res = $this->service->renameEstimate($estimateId, $label);
            header('Content-Type: application/json');
            echo json_encode(['success' => (bool) $res]);
            exit;
        }

        http_response_code(400);
        exit;
    }

    public function downloadBookingForm($token)
    {
        $project = $this->service->getProjectByBookingToken($token);
        if (!$project)
            die("Project not found.");

        $estimates = $this->service->getProjectEstimates($project['id']);
        $bookingEstimate = null;
        foreach ($estimates as $e) {
            if ($e['status'] === 'booked') {
                $bookingEstimate = $e;
                break;
            }
        }

        if (!$bookingEstimate)
            die("No confirmed booking found.");

        $items = $this->service->getEstimateItems($bookingEstimate['id']);
        $complimentaries = $this->service->getProjectComplimentaryDetails($project['id']);

        $pdfService = new PdfService();
        $pdfBinary = $pdfService->generateBookingFormPdf($project, $bookingEstimate, $items, $complimentaries);

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="Booking_Form_' . $project['project_reference'] . '.pdf"');
        echo $pdfBinary;
        exit;
    }
    // MOM & Comments API
    public function addMOM()
    {
        header('Content-Type: application/json');
        $trackingId = $_POST['tracking_id'] ?? null;
        $text = $_POST['text'] ?? null;
        $date = $_POST['date'] ?? date('Y-m-d');
        if (!$trackingId || !$text) {
            echo json_encode(['success' => false, 'message' => 'Missing ID or Text']);
            exit;
        }
        $this->service->addMOM($trackingId, $text, $date, $_SESSION['user_id'] ?? null);
        echo json_encode(['success' => true]);
        exit;
    }

    public function getMOMs()
    {
        header('Content-Type: application/json');
        $trackingId = $_GET['tracking_id'] ?? null;
        if (!$trackingId) {
            echo json_encode(['success' => false]);
            exit;
        }
        $moms = $this->service->getMOMs($trackingId);
        echo json_encode(['success' => true, 'data' => $moms]);
        exit;
    }

    public function addComment()
    {
        header('Content-Type: application/json');
        $trackingId = $_POST['tracking_id'] ?? null;
        $text = $_POST['text'] ?? null;
        if (!$trackingId || !$text) {
            echo json_encode(['success' => false, 'message' => 'Missing ID or Text']);
            exit;
        }
        $this->service->addComment($trackingId, $text, $_SESSION['user_id'] ?? null);
        echo json_encode(['success' => true]);
        exit;
    }

    public function getComments()
    {
        header('Content-Type: application/json');
        $trackingId = $_GET['tracking_id'] ?? null;
        if (!$trackingId) {
            echo json_encode(['success' => false]);
            exit;
        }
        $comments = $this->service->getComments($trackingId);
        echo json_encode(['success' => true, 'data' => $comments]);
        exit;
    }
    public function resetTimeline()
    {
        AuthMiddleware::check();
        if (!PermissionMiddleware::hasAction('edit_timeline')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }

        $projectId = $_POST['project_id'] ?? null;
        if ($projectId) {
            $res = $this->service->resetProjectTimeline($projectId);
            header('Content-Type: application/json');
            echo json_encode(['success' => (bool) $res]);
            exit;
        }
        http_response_code(400);
        exit;
    }
}
