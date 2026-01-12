<?php
class RequestService
{
    private RequestRepository $repo;
    private EstimateRepository $estRepo;

    public function __construct(RequestRepository $repo, EstimateRepository $estRepo)
    {
        $this->repo = $repo;
        $this->estRepo = $estRepo;
    }

    public function saveRaiseRequest(array $data)
    {
        $estimateId = null;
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
        if (!is_array($types)) {
            // Handle single types or legacy format if strictly necessary, but assuming new format:
            return false;
        }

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
                'request_type' => $dbType, // e.g. 'special_discount'
                'reason' => $reason,
                'final_cost' => $finalCost ?? 0,
                'request_status' => 'pending',
                'created_by' => $createdBy
            ];

            if ($this->repo->saveRaiseRequest($rowData)) {
                $savedCount++;
            }
        }

        return $savedCount > 0;
    }

    public function getPendingRequests(): array
    {
        return $this->repo->getPendingRequests();
    }

    public function getRequestsByEstimate($estimateId): array
    {
        return $this->repo->getRequestsByEstimate($estimateId);
    }

    public function updateRequestStatus($id, $status)
    {
        return $this->repo->updateRequestStatus($id, $status);
    }

    public function updateRequest($id, array $data)
    {
        return $this->repo->updateRequest($id, $data);
    }
}
