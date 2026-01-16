<?php
class ProjectService
{
    private ProjectRepository $repo;
    private EstimateRepository $estRepo;
    private EmployeeRepository $empRepo;
    private MailService $mailService;
    private PdfService $pdfService;

    public function __construct(
        ProjectRepository $repo,
        EstimateRepository $estRepo,
        EmployeeRepository $empRepo,
        MailService $mailService,
        PdfService $pdfService
    ) {
        $this->repo = $repo;
        $this->estRepo = $estRepo;
        $this->empRepo = $empRepo;
        $this->mailService = $mailService;
        $this->pdfService = $pdfService;
    }

    public function getProjectByBookingToken($token)
    {
        return $this->repo->getProjectByBookingToken($token);
    }

    public function handleClientBookingFinalization($token)
    {
        $project = $this->repo->getProjectByBookingToken($token);
        if (!$project) return ['success' => false, 'error' => 'Invalid booking session.'];

        $res = $this->repo->finalizeClientSignoff($project['id']);
        return ['success' => (bool)$res];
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

    public function getEstimateItems($estimateId)
    {
        return $this->estRepo->getEstimateItems($estimateId);
    }

    // Complimentaries

    public function getProjectComplimentaries($customerId): array
    {
        return $this->repo->getProjectComplimentaries($customerId);
    }

    public function getProjectComplimentaryDetails($customerId): array
    {
        return $this->repo->getProjectComplimentaryDetails($customerId);
    }

    public function saveProjectComplimentaries($customerId, array $complimentaryIds)
    {
        return $this->repo->saveProjectComplimentaries($customerId, $complimentaryIds);
    }

    public function getBookingInfo($token)
    {
        $project = $this->repo->getProjectByToken($token);
        if (!$project) return ['error' => 'Project not found'];

        $estimates = $this->estRepo->getProjectEstimates($project['id']);

        return [
            'project' => $project,
            'estimates' => $estimates
        ];
    }

    public function confirmBooking(array $data, array $files)
    {
        $token = $data['token'] ?? '';
        $project = $this->repo->getProjectByToken($token);
        if (!$project) return ['success' => false, 'error' => 'Project not found'];

        $bookingEstimateId = $data['booking_estimate_id'];

        // 1. Mark booking estimate and inactive others
        $this->estRepo->markBookingEstimate($bookingEstimateId, $project['id']);

        // 2. Duplicate as Interim
        $this->estRepo->duplicateEstimate($bookingEstimateId, 'Interim');

        // 3. Handle File Uploads
        $paymentProofPath = $this->handleFileUpload($files['payment_proof'], 'public/uploads/payments/');
        $planPdfPath = $this->handleFileUpload($files['plan_pdf'], 'public/uploads/plans/');

        // 4. Generate PDF Proposal (Needed for path)
        $estimate = $this->estRepo->getEstimateById($bookingEstimateId);
        $items = $this->estRepo->getEstimateItems($bookingEstimateId);
        $complimentaries = $this->repo->getProjectComplimentaries($project['id']);

        $pdfBinary = $this->pdfService->generateProposalPdf($project, $estimate, $items, $complimentaries);

        $pdfDir = 'public/uploads/proposals/';
        $pdfFilename = 'proposal_' . $project['id'] . '_' . time() . '.pdf';
        $fullPdfDir = __DIR__ . '/../../../' . $pdfDir;
        if (!is_dir($fullPdfDir)) mkdir($fullPdfDir, 0777, true);
        file_put_contents($fullPdfDir . $pdfFilename, $pdfBinary);

        // 5. Save Project Booking Data
        $saveData = [
            'booking_date' => $data['booking_date'],
            'designer_id' => $data['designer_id'],
            'payment_proof_path' => $paymentProofPath,
            'plan_pdf_path' => $planPdfPath,
            'booking_token' => bin2hex(random_bytes(16)), // For client form
            'proposal_pdf_path' => $pdfDir . $pdfFilename
        ];
        $this->repo->saveBookingData($project['id'], $saveData);

        // 6. Send Email to Client
        $this->mailService->sendProposalBookingLink(
            $project['email'],
            $project['name'],
            $project['project_name'],
            $saveData['booking_token']
        );

        return ['success' => true, 'token' => $token];
    }

    private function handleFileUpload($file, $targetDir)
    {
        if (!isset($file['name']) || $file['error'] !== UPLOAD_ERR_OK) return null;

        $fullTargetDir = __DIR__ . '/../../../' . $targetDir;
        if (!is_dir($fullTargetDir)) {
            mkdir($fullTargetDir, 0777, true);
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = bin2hex(random_bytes(8)) . '.' . $ext;
        $targetPath = $fullTargetDir . $filename;

        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            return $targetDir . $filename;
        }
        return null;
    }
}
