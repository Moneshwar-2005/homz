<?php

class QCService
{
    private ProjectRepository $projRepo;
    private EstimateRepository $estRepo;
    private EmployeeRepository $empRepo;
    private NotificationService $notifService;
    private EstimateActivityLogService $logService;

    public function __construct(
        EstimateRepository $estRepo,
        ProjectRepository $projRepo,
        EmployeeRepository $empRepo,
        NotificationService $notifService,
        EstimateActivityLogService $logService
    ) {
        $this->estRepo = $estRepo;
        $this->projRepo = $projRepo;
        $this->empRepo = $empRepo;
        $this->notifService = $notifService;
        $this->logService = $logService;
    }

    public function getPendingProjects($filters = [])
    {
        $db = Database::connect();
        $where = ["p.qc_status = 'sent_to_qc'"];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = "(p.project_name LIKE ? OR p.name LIKE ? OR p.project_reference LIKE ?)";
            $params[] = "%{$filters['search']}%";
            $params[] = "%{$filters['search']}%";
            $params[] = "%{$filters['search']}%";
        }

        $whereSql = implode(" AND ", $where);
        $stmt = $db->prepare("
            SELECT p.*, p.name as client_name, p.token as project_token,
                   (SELECT full_name FROM employee WHERE employee_id = p.relationship_manager) as rm_name
            FROM projects p
            WHERE $whereSql
            ORDER BY p.updated_at DESC
        ");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAssignedProjects($assigneeId, $filters = [])
    {
        $db = Database::connect();
        $where = ["p.qc_status = 'qc_assigned'"];
        $params = [];
        
        if ($assigneeId) {
            $where[] = "p.qc_assigned_to = ?";
            $params[] = $assigneeId;
        }

        if (!empty($filters['search'])) {
            $where[] = "(p.project_name LIKE ? OR p.name LIKE ? OR p.project_reference LIKE ?)";
            $params[] = "%{$filters['search']}%";
            $params[] = "%{$filters['search']}%";
            $params[] = "%{$filters['search']}%";
        }

        $whereSql = implode(" AND ", $where);
        $stmt = $db->prepare("
            SELECT p.*, p.name as client_name, p.token as project_token
            FROM projects p
            WHERE $whereSql
            ORDER BY p.updated_at DESC
        ");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function sendToProjectQC($projectId, $sendBy)
    {
        // Reset QC state for a new round
        $res = $this->projRepo->updateQCStatus($projectId, 'sent_to_qc', [
            'qc_assigned_to' => null,
            'qc_assigned_at' => null,
            'qc_verified_at' => null,
            'qc_remarks'     => null,
            'updated_at'     => date('Y-m-d H:i:s')
        ]);

        if ($res) {
            // Log to History
            $this->projRepo->addQCHistory([
                'project_id' => $projectId,
                'status'     => 'sent_to_qc',
                'action_by'  => $sendBy,
                'remarks'    => 'Project submitted for Quality Control review.'
            ]);

            // Find current active estimate to log against it (for history continuity)
            $project = $this->projRepo->getProjectById($projectId);
            $estimates = $this->projRepo->getProjectEstimates($projectId);
            $currentEst = current(array_filter($estimates, fn($e) => !empty($e['is_current']))) ?: ($estimates[0] ?? null);
            
            if ($currentEst) {
                $this->logService->logSentToQC($currentEst['id'], $sendBy);
            }

            // Notify QC Heads
            $headIds = $this->getQCHeads();
            foreach ($headIds as $headId) {
                $this->notifService->notify(
                    $headId,
                    'Project Sent to QC',
                    'Project ' . ($project['project_reference'] ?? 'Ref') . ' has been sent for QC review.',
                    '/projects/view/' . $project['token']
                );
            }
        }
        return $res;
    }

    public function assignQC($projectId, $assigneeId, $assignedBy)
    {
        $res = $this->projRepo->updateQCStatus($projectId, 'qc_assigned', [
            'qc_assigned_to' => $assigneeId,
            'qc_assigned_at' => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s')
        ]);

        if ($res) {
            $assignee = $this->empRepo->findByEmployeeId($assigneeId);
            $assigneeName = $assignee['full_name'] ?? $assigneeId;

            // Log to History
            $this->projRepo->addQCHistory([
                'project_id'  => $projectId,
                'status'      => 'qc_assigned',
                'action_by'   => $assignedBy,
                'assigned_to' => $assigneeId,
                'remarks'     => "Project assigned to $assigneeName for review."
            ]);

            $project = $this->projRepo->getProjectById($projectId);
            $userId = $this->getUserIdByEmployeeId($assigneeId);
            
            // Log Activity on current estimate
            $estimates = $this->projRepo->getProjectEstimates($projectId);
            $currentEst = current(array_filter($estimates, fn($e) => !empty($e['is_current']))) ?: ($estimates[0] ?? null);
            
            if ($currentEst) {
                $this->logService->logQCAssigned($currentEst['id'], $_SESSION['user_id'] ?? 0, $assigneeName);
            }

            // Add to Project Team as QC role
            $this->projRepo->assignTeamMember($projectId, $assigneeId, 'QC', $assignedBy);

            if ($userId) {
                $this->notifService->notify(
                    $userId,
                    'QC Assignment',
                    'You have been assigned to verify Project: ' . ($project['project_reference'] ?? 'Ref'),
                    '/projects/view/' . $project['token']
                );
            }
        }
        return $res;
    }

    public function submitToHead($projectId, $remarks)
    {
        $res = $this->projRepo->updateQCStatus($projectId, 'qc_head_review_pending', [
            'qc_remarks' => $remarks,
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        if ($res) {
            // Log to History
            $this->projRepo->addQCHistory([
                'project_id' => $projectId,
                'status'     => 'qc_head_review_pending',
                'action_by'  => $_SESSION['user_employee_id'] ?? 0,
                'remarks'    => $remarks
            ]);

            $project = $this->projRepo->getProjectById($projectId);
            $estimates = $this->projRepo->getProjectEstimates($projectId);
            $currentEst = current(array_filter($estimates, fn($e) => !empty($e['is_current']))) ?: ($estimates[0] ?? null);
            
            if ($currentEst) {
                $this->logService->logSubmittedToHead($currentEst['id'], $_SESSION['user_id'] ?? 0, $remarks);
            }
            
            $headIds = $this->getQCHeads();
            foreach ($headIds as $headId) {
                $this->notifService->notify(
                    $headId,
                    'QC Review Submitted',
                    'A QC team member has submitted Project ' . ($project['project_reference'] ?? 'Ref') . ' for head review.',
                    '/projects/view/' . $project['token']
                );
            }
        }
        return $res;
    }

    public function verifyProject($projectId, $verifiedBy)
    {
        $res = $this->projRepo->updateQCStatus($projectId, 'approved', [
            'qc_verified_at' => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s')
        ]);

        if ($res) {
            // Log to History
            $this->projRepo->addQCHistory([
                'project_id' => $projectId,
                'status'     => 'approved',
                'action_by'  => $verifiedBy,
                'remarks'    => 'Project verified and approved by QC Head.'
            ]);

            $project = $this->projRepo->getProjectById($projectId);
            $estimates = $this->projRepo->getProjectEstimates($projectId);
            $currentEst = current(array_filter($estimates, fn($e) => !empty($e['is_current']))) ?: ($estimates[0] ?? null);
            
            if ($currentEst) {
                $this->logService->logQCApproved($currentEst['id'], $_SESSION['user_id'] ?? 0);
            }
            
            // Notify Designer
            $designerId = $this->getUserIdByEmployeeId($project['designer']);
            if ($designerId) {
                $this->notifService->notify(
                    $designerId,
                    'Project QC Approved',
                    'Project ' . ($project['project_reference'] ?? 'Ref') . ' has been verified and approved by QC.',
                    '/projects/view/' . $project['token']
                );
            }
        }
        return $res;
    }

    public function sendBack($projectId, $remarks)
    {
        $res = $this->projRepo->updateQCStatus($projectId, 'rejected', [
            'qc_remarks' => $remarks,
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        if ($res) {
            // Log to History
            $this->projRepo->addQCHistory([
                'project_id' => $projectId,
                'status'     => 'rejected',
                'action_by'  => $_SESSION['user_employee_id'] ?? 0,
                'remarks'    => $remarks
            ]);

            $project = $this->projRepo->getProjectById($projectId);
            $estimates = $this->projRepo->getProjectEstimates($projectId);
            $currentEst = current(array_filter($estimates, fn($e) => !empty($e['is_current']))) ?: ($estimates[0] ?? null);
            
            if ($currentEst) {
                $this->logService->logQCSentBack($currentEst['id'], $_SESSION['user_id'] ?? 0, $remarks);
            }
            
            // Notify Designer
            $designerId = $this->getUserIdByEmployeeId($project['designer']);
            if ($designerId) {
                $this->notifService->notify(
                    $designerId,
                    'Project QC Sent Back',
                    'Project ' . ($project['project_reference'] ?? 'Ref') . ' was sent back by QC. Remarks: ' . $remarks,
                    '/projects/view/' . $project['token']
                );
            }
        }
        return $res;
    }

    private function getUserIdByEmployeeId($empId)
    {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT id FROM users WHERE employee_id = ? LIMIT 1");
        $stmt->execute([$empId]);
        return $stmt->fetchColumn();
    }

    private function getQCHeads()
    {
        $db = Database::connect();
        $stmt = $db->prepare("
            SELECT u.id
            FROM sub_permission_assignments spa
            JOIN sub_permissions sp ON sp.id = spa.sub_permission_id
            JOIN users u ON u.employee_id = spa.employee_id
            WHERE sp.slug = 'project_team_assign' AND u.status = 'Active'
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
