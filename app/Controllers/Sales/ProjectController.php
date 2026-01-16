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
        $res = $this->service->saveProject($_POST);
        header('Content-Type: application/json');

        if (is_array($res)) {
            echo json_encode(['success' => true, 'id' => $res['id'], 'token' => $res['token']]);
        } else {
            echo json_encode(['success' => (bool)$res]);
        }
        exit;
    }

    public function apiGetProject()
    {
        AuthMiddleware::check();
        $token = $_GET['token'] ?? $_GET['id'] ?? '';
        $project = $this->service->getProjectByToken($token);
        header('Content-Type: application/json');
        echo json_encode($project);
        exit;
    }

    public function viewProject($token)
    {
        AuthMiddleware::check();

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

        view('sales.projects.view', [
            'project'   => $project,
            'estimates' => $estimates,
            'timeline'  => $timeline,
            'documents' => $dashboard['documents'],
            'receipts'  => $dashboard['receipts'],
            'employees' => $employees,
            'title'     => 'Project Dashboard - ' . $project['name']
        ], 'app');
    }

    public function generateTimeline()
    {
        AuthMiddleware::check();
        $projectId = $_POST['project_id'] ?? null;
        if ($projectId) {
            $res = $this->service->generateProjectTimeline($projectId);
            header('Content-Type: application/json');
            echo json_encode(['success' => (bool)$res]);
            exit;
        }
        http_response_code(400);
        exit;
    }

    public function updateTimelineDate()
    {
        AuthMiddleware::check();
        $id = $_POST['id'] ?? null;
        $date = $_POST['date'] ?? null;

        if ($id && $date) {
            $res = $this->service->rescheduleTimelineStep($id, $date);
            header('Content-Type: application/json');
            echo json_encode(['success' => (bool)$res]);
            exit;
        }

        http_response_code(400);
        exit;
    }

    public function saveTimeline()
    {
        AuthMiddleware::check();
        $res = $this->service->saveTimeline($_POST);
        header('Content-Type: application/json');
        echo json_encode(['success' => (bool)$res]);
        exit;
    }

    public function saveReceipt()
    {
        AuthMiddleware::check();
        $res = $this->service->saveReceipt($_POST);
        header('Content-Type: application/json');
        echo json_encode(['success' => (bool)$res]);
        exit;
    }

    public function saveDocument()
    {
        AuthMiddleware::check();

        if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../../../public/uploads/projects/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

            $fileName = time() . '_' . basename($_FILES['file']['name']);
            $targetPath = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['file']['tmp_name'], $targetPath)) {
                $data = $_POST;
                $data['file_path'] = 'public/uploads/projects/' . $fileName;
                $data['uploaded_by'] = Auth::user()->employee_id; // Ensure uploaded_by is set
                $res = $this->service->saveDocument($data);

                header('Content-Type: application/json');
                echo json_encode(['success' => (bool)$res]);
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
        $id = $_POST['id'] ?? null;
        if ($id) {
            $res = $this->service->deleteDocument($id);
            header('Content-Type: application/json');
            echo json_encode(['success' => (bool)$res]);
            exit;
        }
        http_response_code(400);
        exit;
    }

    public function updateStatus()
    {
        AuthMiddleware::check();
        $token = $_POST['token'] ?? '';
        $status = $_POST['status'] ?? '';

        if ($token && $status) {
            $res = $this->service->updateProjectStatus($token, $status);
            header('Content-Type: application/json');
            echo json_encode(['success' => (bool)$res]);
            exit;
        }

        http_response_code(400);
        exit;
    }

    public function getBookingInfo()
    {
        AuthMiddleware::check();
        $token = $_GET['token'] ?? '';
        $res = $this->service->getBookingInfo($token);
        header('Content-Type: application/json');
        echo json_encode($res);
        exit;
    }

    public function confirmBooking()
    {
        AuthMiddleware::check();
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
        $res = $this->service->handleClientBookingFinalization($token);

        if ($res['success']) {
            redirect("/client/booking/{$token}"); // Refresh to show success state
        } else {
            die($res['error'] ?? 'Submission failed.');
        }
    }
}
