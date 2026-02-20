<?php

class QCController
{
    private QCService $qcService;
    private EstimateActivityLogService $logger;

    public function __construct(QCService $qcService, EstimateActivityLogService $logger)
    {
        $this->qcService = $qcService;
        $this->logger = $logger;
    }

    /**
     * QC Dashboard - shows pending estimates
     */
    public function dashboard()
    {
        AuthMiddleware::check();

        $userId = $_SESSION['user_id'] ?? null;
        $userRole = $_SESSION['role'] ?? null;

        // Check if user has QC permissions
        // TODO: Implement proper permission check

        // Get pending estimates
        // If QC Head (has qc_assign permission), show all
        // If QC Member, show only assigned to them
        $hasQCAssignPermission = true; // TODO: Check actual permission

        $estimates = $hasQCAssignPermission
            ? $this->qcService->getPendingEstimates($userId, null)
            : $this->qcService->getPendingEstimates(null, $userId);

        // Get QC team members for assignment dropdown
        $qcMembers = $this->getQCTeamMembers();

        view('sales.qc.dashboard', [
            'title' => 'QC Dashboard',
            'estimates' => $estimates,
            'qcMembers' => $qcMembers
        ], 'app');
    }

    /**
     * Get pending estimates via AJAX
     */
    public function getPendingEstimates()
    {
        AuthMiddleware::check();

        $userId = $_SESSION['user_id'] ?? null;
        $hasQCAssignPermission = true; // TODO: Check actual permission

        $estimates = $hasQCAssignPermission
            ? $this->qcService->getPendingEstimates($userId, null)
            : $this->qcService->getPendingEstimates(null, $userId);

        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => $estimates]);
        exit;
    }

    /**
     * Assign QC member to estimate
     */
    public function assignQC()
    {
        AuthMiddleware::check();

        // Check permission
        if (!PermissionMiddleware::hasAction('assign')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'You do not have permission to assign QC members']);
            exit;
        }

        $estimateId = $_POST['estimate_id'] ?? null;
        $qcMemberId = $_POST['qc_member_id'] ?? null;
        $assignedBy = $_SESSION['user_id'] ?? null;

        if (!$estimateId || !$qcMemberId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Missing required fields']);
            exit;
        }

        $result = $this->qcService->assignQC($estimateId, $qcMemberId, $assignedBy);

        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    }

    /**
     * Reassign QC member
     */
    public function reassignQC()
    {
        AuthMiddleware::check();

        $estimateId = $_POST['estimate_id'] ?? null;
        $newQcMemberId = $_POST['qc_member_id'] ?? null;
        $assignedBy = $_SESSION['user_id'] ?? null;

        if (!$estimateId || !$newQcMemberId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Missing required fields']);
            exit;
        }

        // TODO: Check if user has qc_assign permission

        $result = $this->qcService->assignQC($estimateId, $newQcMemberId, $assignedBy);

        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    }

    /**
     * Approve estimate
     */
    public function approveEstimate()
    {
        AuthMiddleware::check();

        // Check permission
        if (!PermissionMiddleware::hasAction('approve')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'You do not have permission to approve estimates']);
            exit;
        }

        $estimateId = $_POST['estimate_id'] ?? null;
        $remarks = $_POST['remarks'] ?? null;
        $qcEmployeeId = $_SESSION['user_employee_id'] ?? null;
        $userId = $_SESSION['user_id'] ?? null;

        if (!$estimateId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Estimate ID is required']);
            exit;
        }

        $result = $this->qcService->approveQC($estimateId, $qcEmployeeId, $remarks);

        if ($result['success']) {
            $this->logger->logQCApproved($estimateId, $userId, $remarks);
        }

        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    }

    /**
     * Reject estimate
     */
    public function rejectEstimate()
    {
        AuthMiddleware::check();

        // Check permission
        if (!PermissionMiddleware::hasAction('reject')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'You do not have permission to reject estimates']);
            exit;
        }

        $estimateId = $_POST['estimate_id'] ?? null;
        $remarks = $_POST['remarks'] ?? null;
        $qcEmployeeId = $_SESSION['user_employee_id'] ?? null;
        $userId = $_SESSION['user_id'] ?? null;

        if (!$estimateId || !$remarks) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Estimate ID and remarks are required']);
            exit;
        }

        $result = $this->qcService->rejectQC($estimateId, $qcEmployeeId, $remarks);

        if ($result['success']) {
            $this->logger->logQCRejected($estimateId, $userId, $remarks);
        }

        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    }

    /**
     * View activity log for an estimate
     */
    public function viewActivityLog()
    {
        AuthMiddleware::check();

        $estimateId = $_GET['estimate_id'] ?? null;

        if (!$estimateId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Estimate ID is required']);
            exit;
        }

        $logs = $this->qcService->getQCActivityLog($estimateId);

        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => $logs]);
        exit;
    }

    /**
     * Get QC team members for assignment dropdown
     * @return array
     */
    private function getQCTeamMembers()
    {
        $repo = new EmployeeRepository();
        return $repo->fetchEmployees([
            'status' => 'Active',
            'job_position_like_in' => ['%QC%', '%Quality%', '%2D Designer%'],
            'fields' => ['e.employee_id', 'e.full_name', 'e.job_position'],
            'order_by' => 'e.full_name ASC'
        ]);
    }
}
