<?php
class RequestService
{
    private ProjectRepository $projectRepo;
    private EstimateRepository $estRepo;
    private NotificationService $notifService;
    private EmployeeRepository $empRepo;

    public function __construct(
        ProjectRepository $projectRepo,
        EstimateRepository $estRepo,
        NotificationService $notifService,
        EmployeeRepository $empRepo
    ) {
        $this->projectRepo = $projectRepo;
        $this->estRepo = $estRepo;
        $this->notifService = $notifService;
        $this->empRepo = $empRepo;
    }

    public function saveRaiseRequest(array $data)
    {
        $estimateId = null;
        $finalCost = 0;
        if (!empty($data['estimate_token'])) {
            $est = $this->estRepo->getEstimateByToken($data['estimate_token']);
            if ($est) {
                $estimateId = $est['id'];
                $finalCost = $est['project_cost'] ?? 0;
            }
        }

        $customerId = $data['customer_id'] ?? null;
        $createdBy = Auth::user()->employee_id;
        $savedCount = 0;

        $types = $data['request_types'] ?? [];
        if (!is_array($types))
            return false;

        foreach ($types as $type) {
            $reason = '';
            $dbType = $type;

            if ($type === 'discount') {
                $dbType = 'special_discount';
                $reason = $data['reason_discount'] ?? '';
            } elseif ($type === 'additional_discount') {
                $dbType = 'branch_additional_discount';
                $reason = $data['reason_additional_discount'] ?? '';
            } elseif ($type === 'complimentary') {
                $dbType = 'complimentary_discount';
                $reason = $data['reason_complimentary'] ?? '';
            }

            $rowData = [
                'customer_id' => $customerId,
                'estimate_id' => $estimateId,
                'request_type' => $dbType,
                'reason' => $reason,
                'final_cost' => $finalCost,
                'request_status' => 'pending',
                'created_by' => $createdBy
            ];

            if ($this->projectRepo->saveRaiseRequest($rowData)) {
                $savedCount++;
            }
        }

        if ($savedCount > 0) {
            $managers = $this->empRepo->getManagers();
            $managerIds = array_column($managers, 'employee_id');
            $project = $this->projectRepo->getProjectById($customerId);
            $projectName = $project['project_name'] ?? 'Unknown Project';

            $this->notifService->notifyMultiple(
                $managerIds,
                'New Discount Request',
                "New discount request raised for Project: $projectName",
                '/projects/requests'
            );
        }

        return $savedCount > 0;
    }

    public function getPendingRequests(): array
    {
        return $this->projectRepo->getPendingRequests();
    }
    public function getRequests($status = null, array $cityIds = [], $employeeId = null, $isSuperadmin = false): array
    {
        return $this->projectRepo->getRequests($status, $cityIds, $employeeId, $isSuperadmin);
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
    public function updateRequestStatus($id, $status)
    {
        $res = $this->projectRepo->updateRequestStatus($id, $status);

        if ($res) {
            $req = $this->projectRepo->getRequestById($id);
            if ($req && !empty($req['created_by'])) {
                $this->notifService->notify(
                    $req['created_by'],
                    'Request ' . ucfirst($status),
                    "Your discount request for '{$req['project_name']}' has been " . ucfirst($status) . ".",
                    '/projects/view/' . ($req['token'] ?? '') // Or just link to dashboard if token missing, let's assume token is in project
                );
            }
        }
        return $res;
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
        if ($req['created_by'] != Auth::user()->employee_id && Auth::user()->role !== 'Superadmin') {
            return false;
        }

        // Also check if request is still pending
        if ($req['request_status'] !== 'pending') {
            return false;
        }

        return $this->projectRepo->deleteRaiseRequest($id);
    }
}
