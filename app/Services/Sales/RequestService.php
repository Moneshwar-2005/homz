<?php
class RequestService
{
    private ProjectRepository $projectRepo;
    private EstimateRepository $estRepo;
    private NotificationService $notifService;
    private EmployeeRepository $empRepo;

    private PermissionRepository $permRepo;
    private ?EstimateService $estService;

    public function __construct(
        ProjectRepository $projectRepo,
        EstimateRepository $estRepo,
        NotificationService $notifService,
        EmployeeRepository $empRepo,
        ?PermissionRepository $permRepo = null,
        ?EstimateService $estService = null
    ) {
        $this->projectRepo = $projectRepo;
        $this->estRepo = $estRepo;
        $this->notifService = $notifService;
        $this->empRepo = $empRepo;
        $this->permRepo = $permRepo ?? new PermissionRepository();
        $this->estService = $estService;
    }

    public function saveRaiseRequest(array $data)
    {
        $estimateId = $data['estimate_id'] ?? null;
        $finalCost = 0;

        if (!empty($data['estimate_token'])) {
            $est = $this->estRepo->getEstimateByToken($data['estimate_token']);
            if ($est) {
                $estimateId = $est['id'];
                $finalCost = $est['project_cost'] ?? 0;
            }
        }

        // If we have an ID but no cost yet, load it
        if ($estimateId && $finalCost == 0) {
            $est = $this->estRepo->getEstimateById($estimateId);
            $finalCost = $est['project_cost'] ?? 0;
        }

        $customerId = $data['customer_id'] ?? ($est['customer_id'] ?? null);
        $createdBy = $_SESSION['user_employee_id'] ?? Auth::id();
        $savedCount = 0;

        error_log("[RequestService] Saving request with data: " . json_encode($data));
        error_log("[RequestService] Derived ID: $estimateId, Cust: $customerId, Creator: $createdBy");

        $types = $data['request_types'] ?? [];
        if (!is_array($types) || empty($types)) {
            error_log("[RequestService] ABORT: No request types selected.");
            return false;
        }

        foreach ($types as $type) {
            $reason = '';
            $dbType = $type;

            $requestedVal = 0;
            if ($type === 'special_discount') {
                $dbType = 'special_discount';
                $reason = $data['reason_special_discount'] ?? '';
                $requestedVal = $data['requested_value_special_discount'] ?? 0;
            } elseif ($type === 'branch_head_discount') {
                $dbType = 'branch_additional_discount';
                $reason = $data['reason_branch_head_discount'] ?? '';
                $requestedVal = $data['requested_value_branch_head_discount'] ?? 0;
            } elseif ($type === 'complimentary') {
                $dbType = 'complimentary_discount';
                $reason = $data['reason_complimentary'] ?? '';
            }

            $rowData = [
                'customer_id' => $customerId,
                'estimate_id' => $estimateId,
                'request_type' => $dbType,
                'reason' => $reason,
                'requested_value' => $requestedVal,
                'final_cost' => $finalCost,
                'request_status' => 'pending',
                'created_by' => $createdBy
            ];

            error_log("[RequestService] Attempting insert: " . json_encode($rowData));
            if ($this->projectRepo->saveRaiseRequest($rowData)) {
                $savedCount++;
                error_log("[RequestService] Success! Inserted ID: " . $this->projectRepo->getDb()->lastInsertId());
            } else {
                $err = $this->projectRepo->getDb()->errorInfo();
                error_log("[RequestService] FAILED to save $dbType. PDO Error: " . json_encode($err));
            }
        }

        if ($savedCount > 0) {
            $project = $this->projectRepo->getProjectById($customerId);
            $projectName = $project['name'] ?? $project['project_name'] ?? 'Unknown Project';
            $cityId      = (int) ($project['city'] ?? 0);
            $typeLabels  = implode(', ', array_map(fn($t) => ucwords(str_replace('_', ' ', $t)), $types));

            // 1. City-scoped approvers (have 'special_requests_approve' permission for this city)
            $approverIds = [];
            if ($cityId) {
                $approverIds = $this->permRepo->getUsersBySubPermissionForCity('special_requests_approve', $cityId);
            }

            // 2. All Superadmin / Admin users (always notified)
            $adminIds = $this->permRepo->getUserIdsByRole(['SuperAdmin']);

            // Merge & deduplicate
            $recipientIds = array_values(array_unique(array_merge($approverIds, $adminIds)));

            if (!empty($recipientIds)) {
                $this->notifService->notifyMultiple(
                    $recipientIds,
                    'New Raise Request',
                    "A new request ($typeLabels) has been raised for project: $projectName.",
                    '/projects/requests',
                    $customerId
                );
            }
        }

        return $savedCount > 0;
    }

    public function getPendingRequests(): array
    {
        return $this->projectRepo->getPendingRequests();
    }
    public function getRequests($status = null, array $cityIds = [], $employeeId = null, $isSuperadmin = false, array $filters = []): array
    {
        return $this->projectRepo->getRequests($status, $cityIds, $employeeId, $isSuperadmin, $filters);
    }
    public function getUserCities($actionSlug)
    {
        $permRepo = new PermissionRepository();
        return $permRepo->getUserCities($actionSlug);
    }
    public function getRequestsByEstimate($estimateId): array
    {
        return $this->projectRepo->getRequestsByEstimate($estimateId);
    }
    public function updateRequestStatus($id, $status, $approvedBy = null, array $modifiedValues = [])
    {
        // 1. Update the Request Status & Audit Trail
        $res = $this->projectRepo->updateRequestStatus($id, $status, $approvedBy);

        if ($res) {
            $req = $this->projectRepo->getRequestById($id);
            if ($req && !empty($req['estimate_id'])) {
                $estimateId = $req['estimate_id'];
                $customerId = $req['customer_id'];
                $type = $req['request_type'];

                // 2. Perform Physical Update based on Request Type
                if ($type === 'special_discount' && isset($modifiedValues['special_discount'])) {
                    $this->estRepo->update('estimates', ['special_discount' => $modifiedValues['special_discount']], $estimateId);
                } 
                elseif ($type === 'branch_head_discount' && isset($modifiedValues['branch_head_discount'])) {
                    $this->estRepo->update('estimates', ['branch_additional_discount' => $modifiedValues['branch_head_discount']], $estimateId);
                }
                elseif ($type === 'complimentary' || $type === 'complimentary_discount') {
                    $cIds = $modifiedValues['complimentary_ids'] ?? [];
                    $cashMap = $modifiedValues['complimentary_cashback'] ?? [];
                    $compData = [];
                    foreach ($cIds as $compId) {
                        $compData[] = [
                            'id' => $compId,
                            'cashback' => (isset($cashMap[$compId]) && $cashMap[$compId] == 1 ? 1 : 0)
                        ];
                    }
                    $this->estRepo->saveProjectComplimentaries($customerId, $compData, $estimateId);
                }

                // Recalculate Estimate Total if service is available
                if ($this->estService) {
                    $this->estService->recalculateEstimateTotal($estimateId);
                }
            }

            // 3. Notify Stakeholders (Requester, Team members, Admins)
            if ($req && !empty($req['created_by'])) { // Ensure $req is valid and has a creator
                $statusText = ucfirst($status);
                $projectName = $req['project_name'] ?? 'Project';
                $projectId = $req['customer_id'];
                
                $notifTitle = "Special Request " . $statusText;
                $notifMsg = "A special request for '$projectName' has been $statusText.";
                $notifLink = '/estimates/edit/' . ($req['estimate_token'] ?? '') . '?tab=requests'; 

                // 3a. Notify Original Requester
                if (!empty($req['user_id'])) {
                    $this->notifService->notify($req['user_id'], $notifTitle, $notifMsg, $notifLink, $projectId);
                }

                // 3b. Notify Project Team 
                $team = $this->projectRepo->getProjectTeam($projectId);
                foreach ($team as $member) {
                    if (!empty($member['user_id']) && $member['employee_id'] != $req['created_by']) { // Avoid duplicate if they are same
                        $this->notifService->notify($member['user_id'], $notifTitle, $notifMsg, $notifLink, $projectId);
                    }
                }

                // 3c. Notify Admins
                $admins = $this->empRepo->getAdmins();
                foreach ($admins as $adminId) {
                   if ($adminId != ($req['user_id'] ?? 0)) { // Avoid duplicate
                        $this->notifService->notify($adminId, $notifTitle, $notifMsg, $notifLink, $projectId);
                   }
                }
            }
        }

        return $res;
    }

    public function getComplimentaries()
    {
        return $this->estRepo->getComplimentaries();
    }
    public function getProjectComplimentaryDetails($customerId)
    {
        return $this->estRepo->getProjectComplimentaryDetails($customerId);
    }
    public function getProjectComplimentaryIds($customerId)
    {
        return $this->estRepo->getProjectComplimentaries($customerId);
    }
    public function updateRequest($id, array $data)
    {
        return $this->projectRepo->updateRequest($id, $data);
    }
    public function deleteRequest($id)
    {
        $req = $this->projectRepo->getRequestById($id);
        if (!$req)
            return false;

        // Only allow the original requester or Superadmin to delete
        if ($req['created_by'] != Auth::user()->employee_id && Auth::user()->role !== 'SuperAdmin') {
            return false;
        }

        // Also check if request is still pending
        if ($req['request_status'] !== 'pending') {
            return false;
        }

        return $this->projectRepo->deleteRaiseRequest($id);
    }
}
