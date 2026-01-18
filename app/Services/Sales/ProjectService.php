<?php
class ProjectService
{
    private ProjectRepository $repo;
    private EstimateRepository $estRepo;
    private EmployeeRepository $empRepo;
    private MailService $mailService;
    private PdfService $pdfService;

    private EstimateService $estService;

    public function __construct(
        ProjectRepository $repo,
        EstimateRepository $estRepo,
        EmployeeRepository $empRepo,
        MailService $mailService,
        PdfService $pdfService,
        EstimateService $estService
    ) {
        $this->repo = $repo;
        $this->estRepo = $estRepo;
        $this->empRepo = $empRepo;
        $this->mailService = $mailService;
        $this->pdfService = $pdfService;
        $this->estService = $estService;
    }

    public function getProjectByBookingToken($token)
    {
        return $this->repo->getProjectByBookingToken($token);
    }

    public function handleClientBookingFinalization($token, $data)
    {
        $project = $this->repo->getProjectByBookingToken($token);
        if (!$project) return ['success' => false, 'error' => 'Invalid booking session.'];

        // Handle Signature
        $signaturePath = null;
        if (!empty($data['signature'])) {
            $sigData = $data['signature'];
            $sigData = str_replace('data:image/png;base64,', '', $sigData);
            $sigData = str_replace(' ', '+', $sigData);
            $decoded = base64_decode($sigData);

            $fileName = "sig_" . $project['id'] . "_" . time() . ".png";
            $uploadDir = "public/uploads/signatures/";
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            file_put_contents($uploadDir . $fileName, $decoded);
            $signaturePath = $uploadDir . $fileName;
        }

        $res = $this->repo->finalizeClientSignoff($project['id'], [
            'name' => $data['name'] ?? $project['name'],
            'contact_no' => $data['contact_no'] ?? $project['contact_no'],
            'alternate_no' => $data['alternate_no'] ?? $project['alternate_no'],
            'present_address' => $data['present_address'] ?? $project['present_address'],
            'pan_number' => !empty($data['pan_number']) ? $data['pan_number'] : $project['pan_number'],
            'gst_number' => $data['gst_number'] ?? null,
            'project_name' => $data['project_name'] ?? $project['project_name'],
            'house_type' => $data['house_type'] ?? $project['house_type'],
            'bhk_type' => $data['bhk_type'] ?? $project['bhk_type'],
            'flat_no' => $data['flat_no'] ?? $project['flat_no'],
            'project_address' => $data['project_address'] ?? $project['project_address'],
            'client_signature_path' => $signaturePath,
            'status' => 'booked' // Ensure status is updated
        ]);

        if ($res) {
            // Also mark the booked estimate (find the one with 'booked' status or registered)
            $estimates = $this->estRepo->getProjectEstimates($project['id']);
            $bookedEstimate = null;
            foreach ($estimates as $e) {
                if ($e['status'] == 'booked') {
                    $this->estRepo->markAsCurrent($e['id'], $project['id']);
                    $bookedEstimate = $e;
                    break;
                }
            }

            // Send confirmation mail with document links
            if ($bookedEstimate) {
                $this->mailService->sendBookingConfirmationEmail(
                    $project['email'],
                    $data['name'] ?? $project['name'],
                    $data['project_name'] ?? $project['project_name'],
                    $project['booking_token'],
                    $bookedEstimate['id'],
                    $project['plan_pdf_path']
                );
            }
        }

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
        $rms = $this->empRepo->getEmployeesByPositions(['Relationship Manager']);
        $designers = $this->empRepo->getEmployeesByPositions(['Interior Designer']);
        $qcLeads = $this->empRepo->getEmployeesByPositions(['QC', '2D Designer']);

        $allEmployees = array_merge($rms, $designers, $qcLeads);
        $empIds = array_unique(array_column($allEmployees, 'employee_id'));
        $workloads = $this->repo->getEmployeeWorkload($empIds);

        $attachWorkload = function (&$emp) use ($workloads) {
            $id = $emp['employee_id'];
            $emp['workload'] = $workloads[$id] ?? ['active' => 0, 'hold' => 0, 'booked' => 0, 'total' => 0];
        };

        array_walk($rms, $attachWorkload);
        array_walk($designers, $attachWorkload);
        array_walk($qcLeads, $attachWorkload);

        // Sort designers by total workload (least to most)
        usort($designers, function ($a, $b) {
            return $a['workload']['total'] <=> $b['workload']['total'];
        });

        return [
            'rms' => $rms,
            'designers' => $designers,
            'qc_leads' => $qcLeads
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
        if (!empty($existing)) return $existing;

        // 2. Get proposed steps
        $proposed = $this->getProposedTimeline($customerId);

        // 3. Save them (default behavior)
        return $this->saveProjectTimeline($customerId, $proposed);
    }

    public function getProposedTimeline($customerId)
    {
        $project = $this->repo->getProjectById($customerId);
        $estimates = $this->estRepo->getProjectEstimates($customerId);
        $totalBudget = 0;
        foreach ($estimates as $e) {
            if ($e['status'] == 'active' || $e['status'] == 'booked') {
                $totalBudget += (float)$e['project_cost'];
            }
        }

        $bookingDate = $project['booking_date'] ?: date('Y-m-d');
        return $this->calculateTimelineSteps($bookingDate, $totalBudget);
    }

    public function calculateTimelineSteps($bookingDate, $budget)
    {
        $steps = $this->repo->getMasterSteps();
        $startDate = new \DateTime($bookingDate);
        $currentDate = clone $startDate;
        $proposedSteps = [];

        foreach ($steps as $step) {
            if ($step['is_conditional'] && $step['conditional_type'] === 'budget') {
                if ($budget < (float)$step['condition_value']) continue;
            }

            $gap = (int)$step['gap_days'];
            if ($gap > 0) $currentDate->modify("+$gap days");

            $proposedSteps[] = [
                'step_id' => $step['id'],
                'step_name' => $step['step_name'],
                'stage_label' => $step['stage_label'],
                'stage_number' => $step['stage_number'],
                'planned_date' => $currentDate->format('Y-m-d')
            ];
        }

        return $proposedSteps;
    }

    public function saveProjectTimeline($customerId, array $steps)
    {
        $this->repo->clearProjectTimeline($customerId);
        foreach ($steps as $step) {
            $this->repo->createTrackingEntry($customerId, $step['step_id'], $step['planned_date']);
        }
        return true;
    }

    public function rescheduleTimelineStep($trackingId, $newDate, $moms = null, $comments = null, $cascade = false, $status = 'pending', $paidAmount = null, $isPaid = 0, $paymentDate = null, $files = [])
    {
        // 1. Get current entry to calculate offset
        $entry = $this->repo->getTrackingEntry($trackingId);
        if (!$entry) return false;

        $customerId = $entry['customer_id'];

        // 2. Validation for completed status
        if ($status === 'completed') {
            // Check master step requirements
            $timeline = $this->repo->getTrackingTimeline($customerId);
            $currentStep = null;
            foreach ($timeline as $t) {
                if ($t['id'] == $trackingId) {
                    $currentStep = $t;
                    break;
                }
            }

            if ($currentStep) {
                $missing = [];
                if ($currentStep['requires_2d'] && empty($currentStep['file_2d']) && empty($files['file_2d'])) {
                    $missing[] = "2D File";
                }
                if ($currentStep['requires_3d'] && empty($currentStep['file_3d']) && empty($files['file_3d'])) {
                    $missing[] = "3D File";
                }
                if ($currentStep['requires_material_list'] && empty($currentStep['file_material_list']) && empty($files['file_material_list'])) {
                    $missing[] = "Material List";
                }

                if (!empty($missing)) {
                    return ['error' => 'Missing mandatory uploads: ' . implode(', ', $missing)];
                }
            }
        }

        // 3. Update the anchor entry
        $res = $this->repo->updateTrackingDate($trackingId, $newDate, $moms, $comments, $status, $paidAmount, $isPaid, $paymentDate, $files);
        if (!$res) return false;

        if ($cascade) {
            // 4. Sequential recalculation based on durations (gap_days)
            try {
                // Fetch all steps for this customer (ordered by stage/step)
                $allSteps = $this->repo->getTrackingTimeline($customerId);
                $foundAnchor = false;
                $prevDate = new \DateTime($newDate);

                foreach ($allSteps as $step) {
                    if ($step['id'] == $trackingId) {
                        $foundAnchor = true;
                        continue;
                    }

                    if ($foundAnchor) {
                        $gap = (int)$step['gap_days'];
                        $stepDt = clone $prevDate;
                        if ($gap > 0) $stepDt->modify("+$gap days");
                        $newStepDate = $stepDt->format('Y-m-d');
                        $prevDate = clone $stepDt;

                        $this->repo->updateTrackingDate($step['id'], $newStepDate, $step['moms'], $step['delay_comments'], $step['status'], $step['paid_amount'], $step['is_paid'], $step['payment_date']);
                    }
                }
            } catch (\Exception $e) { /* Log error */
            }
        }

        if ($res) {
            // New: If marked as paid, auto-create a receipt linked to the stage
            if ($isPaid && $paidAmount > 0) {
                $this->repo->saveReceipt([
                    'customer_id' => $customerId,
                    'amount' => $paidAmount,
                    'payment_date' => $paymentDate ?: date('Y-m-d'),
                    'payment_mode' => 'System (Timeline)',
                    'transaction_ref' => 'Timeline Step: ' . ($entry['step_name'] ?? $trackingId),
                    'remarks' => 'Auto-generated from timeline update',
                    'payment_stage' => (isset($entry['stage_number']) ? $entry['stage_number'] : null)
                ]);

                // Recalculate to lock stage amounts
                $timelineEstimate = $this->estRepo->getCurrentEstimate($customerId) ?: ($this->estRepo->getProjectEstimates($customerId)[0] ?? null);
                if ($timelineEstimate) {
                    $this->estService->recalculateEstimateTotal($timelineEstimate['id']);
                }
            }
            return true;
        }
        return false;
    }

    public function getAdvancedTimeline($customerId)
    {
        $timeline = $this->repo->getTrackingTimeline($customerId);

        // Calculate total estimate budget
        $estimates = $this->estRepo->getProjectEstimates($customerId);
        $totalBudget = 0;
        $currentEstimate = null;

        foreach ($estimates as $e) {
            if (!empty($e['is_current'])) {
                $currentEstimate = $e;
                break;
            }
        }

        if (!$currentEstimate) {
            foreach ($estimates as $e) {
                if ($e['status'] == 'active' || $e['status'] == 'booked' || $e['status'] == 'registered') {
                    $currentEstimate = $e;
                    break;
                }
            }
        }

        if (!$currentEstimate && !empty($estimates)) {
            $currentEstimate = $estimates[0];
        }

        if ($currentEstimate) {
            $totalBudget = (float)$currentEstimate['project_cost'];
        }

        // Attach calculated payment amounts
        foreach ($timeline as &$t) {
            if ($t['is_paid']) {
                $t['expected_amount'] = (float)$t['paid_amount'];
            } else {
                // Slab logic for Booking Amount
                if (strpos($t['step_name'], 'Booking') !== false) {
                    if ($totalBudget >= 2000000) {
                        $t['expected_amount'] = 100000;
                    } elseif ($totalBudget >= 1500000) {
                        $t['expected_amount'] = 50000;
                    } else {
                        $t['expected_amount'] = 25000;
                    }
                } else {
                    $t['expected_amount'] = ($totalBudget * (float)$t['payment_percentage']) / 100;
                }
            }
        }

        return $timeline;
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

        // 4. Save Project Booking Data
        $saveData = [
            'booking_date' => $data['booking_date'],
            'designer_id' => $data['designer_id'],
            'payment_proof_path' => $paymentProofPath,
            'plan_pdf_path' => $planPdfPath,
            'booking_token' => bin2hex(random_bytes(16)), // For client form
        ];
        $this->repo->saveBookingData($project['id'], $saveData);

        // 5. Create Stage 1 Receipt
        $estimate = $this->estRepo->getEstimateById($bookingEstimateId);
        if ($estimate) {
            $this->repo->saveReceipt([
                'customer_id' => $project['id'],
                'amount' => $estimate['booking_amount'],
                'payment_date' => $data['booking_date'],
                'payment_mode' => 'System (Booking)',
                'transaction_ref' => 'Initial Booking',
                'remarks' => 'Auto-generated during project booking',
                'payment_stage' => 1
            ]);

            // Trigger recalculation to ensure everything is synced and locked
            $this->estService->recalculateEstimateTotal($bookingEstimateId);
        }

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

    public function markEstimateAsCurrent($estimateId, $projectId)
    {
        return $this->estRepo->markAsCurrent($estimateId, $projectId);
    }

    public function getDesignerAvailability($filters = [])
    {
        return $this->repo->getDesignerAvailability($filters);
    }

    public function getAllCities()
    {
        return $this->repo->getAllCities();
    }

    public function getFilteredCities(array $cityIds)
    {
        return $this->repo->getFilteredCities($cityIds);
    }

    public function getAllBranches()
    {
        return $this->repo->getAllBranches();
    }

    public function getFilteredBranches(array $branchIds)
    {
        return $this->repo->getFilteredBranches($branchIds);
    }

    public function getBranchCityId($branchId)
    {
        return $this->repo->getBranchCityId($branchId);
    }
}
