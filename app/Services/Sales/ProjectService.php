<?php
class ProjectService
{
    private ProjectRepository $repo;
    private EstimateRepository $estRepo;
    private EmployeeRepository $empRepo;

    public function __construct(ProjectRepository $repo, EstimateRepository $estRepo, EmployeeRepository $empRepo)
    {
        $this->repo = $repo;
        $this->estRepo = $estRepo;
        $this->empRepo = $empRepo;
    }

    public function getProjectByToken($token)
    {
        return $this->repo->getProjectByToken($token);
    }

    public function getProjectById($id)
    {
        return $this->repo->getProjectById($id);
    }

    public function saveProject(array $data)
    {
        return $this->repo->saveProject($data);
    }

    public function getProjectEstimates($customerId)
    {
        return $this->estRepo->getProjectEstimates($customerId);
    }

    public function getEmployees(): array
    {
        return [
            'all' => $this->empRepo->getActiveEmployees(),
            'rms' => $this->empRepo->getEmployeesByPositions(['Relationship Manager']),
            'designers' => $this->empRepo->getEmployeesByPositions(['Interior Designer']),
            'qc_leads' => $this->empRepo->getEmployeesByPositions(['QC', '2D Designer'])
        ];
    }

    public function getProjectDashboardData($customerId)
    {
        return [
            'timeline' => $this->repo->getTimeline($customerId),
            'documents' => $this->repo->getDocuments($customerId),
            'receipts' => $this->repo->getReceipts($customerId)
        ];
    }

    public function updateProjectStatus($token, $status)
    {
        return $this->repo->updateStatusByToken($token, $status);
    }

    public function saveTimeline($data)
    {
        return $this->repo->saveTimeline($data);
    }

    public function saveReceipt($data)
    {
        return $this->repo->saveReceipt($data);
    }

    public function saveDocument($data)
    {
        return $this->repo->saveDocument($data);
    }

    public function deleteDocument($id)
    {
        $doc = $this->repo->getDocumentById($id);
        if ($doc && file_exists(__DIR__ . '/../../../' . $doc['file_path'])) {
            unlink(__DIR__ . '/../../../' . $doc['file_path']);
        }
        return $this->repo->deleteDocument($id);
    }

    public function generateProjectTimeline($customerId)
    {
        // 1. Check if already generated
        $existing = $this->repo->getTrackingTimeline($customerId);
        if (!empty($existing)) {
            return $existing;
        }

        // 2. Fetch Project Estimates to calculate budget
        // Note: We need access to estimates here. Inject EstimateRepository?
        $estimates = $this->estRepo->getProjectEstimates($customerId);
        $totalBudget = 0;
        foreach ($estimates as $e) {
            if ($e['status'] == 'active' || $e['status'] == 'booked') {
                $totalBudget += $e['project_cost'];
            }
        }

        // 3. Generate from today (or ideally booking date, defaulting to today)
        return $this->generateTimelineFromBooking($customerId, date('Y-m-d'), $totalBudget);
    }

    public function generateTimelineFromBooking($customerId, $bookingDate, $budget)
    {
        $steps = $this->repo->getMasterSteps();
        $startDate = new DateTime($bookingDate);
        $currentDate = clone $startDate;

        $this->repo->clearProjectTimeline($customerId);

        foreach ($steps as $step) {
            // Check condition
            if ($step['is_conditional']) {
                if ($step['conditional_type'] === 'budget') {
                    if ($budget < (float)$step['condition_value']) {
                        continue;
                    }
                }
            }

            // Calculate Date
            $gap = (int)$step['gap_days'];
            if ($gap > 0) {
                $currentDate->modify("+$gap days");
            }

            $this->repo->createTrackingEntry($customerId, $step['id'], $currentDate->format('Y-m-d'));
        }

        return true;
    }

    public function rescheduleTimelineStep($trackingId, $newDate)
    {
        return $this->repo->updateTrackingDate($trackingId, $newDate);
    }

    public function getAdvancedTimeline($customerId)
    {
        return $this->repo->getTrackingTimeline($customerId);
    }

    // Complimentaries

    public function getProjectComplimentaries($customerId): array
    {
        return $this->repo->getProjectComplimentaries($customerId);
    }

    public function saveProjectComplimentaries($customerId, array $complimentaryIds)
    {
        return $this->repo->saveProjectComplimentaries($customerId, $complimentaryIds);
    }
}
