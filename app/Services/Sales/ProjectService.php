<?php
class ProjectService
{
    private ProjectRepository $repo;
    private MasterRepository $masterRepo;
    private EstimateRepository $estRepo;
    private EmployeeRepository $empRepo;
    private MailService $mailService;
    private PdfService $pdfService;
    private EstimateService $estService;
    private NotificationService $notifService;
    private ClientUserRepository $clientUserRepo;
    private PermissionRepository $permRepo;

    public function __construct(
        ProjectRepository $repo,
        MasterRepository $masterRepo,
        EstimateRepository $estRepo,
        EmployeeRepository $empRepo,
        MailService $mailService,
        PdfService $pdfService,
        EstimateService $estService,
        NotificationService $notifService,
        ClientUserRepository $clientUserRepo,
        PermissionRepository $permRepo
    ) {
        $this->repo = $repo;
        $this->masterRepo = $masterRepo;
        $this->estRepo = $estRepo;
        $this->empRepo = $empRepo;
        $this->mailService = $mailService;
        $this->pdfService = $pdfService;
        $this->estService = $estService;
        $this->notifService = $notifService;
        $this->clientUserRepo = $clientUserRepo;
        $this->permRepo = $permRepo;
    }

    public function getProjectByBookingToken($token)
    {
        return $this->repo->getProjectByBookingToken($token);
    }

    public function handleClientBookingFinalization($token, $data)
    {
        $project = $this->repo->getProjectByBookingToken($token);
        if (!$project)
            return ['success' => false, 'error' => 'Invalid booking session.'];

        $signaturePath = null;
        if (!empty($data['signature'])) {
            $sigData = str_replace(['data:image/png;base64,', ' '], ['', '+'], $data['signature']);
            $decoded = base64_decode($sigData);
            $fileName = "sig_" . $project['id'] . "_" . time() . ".png";
            $uploadDir = "public/uploads/signatures/";
            if (!is_dir($uploadDir))
                mkdir($uploadDir, 0777, true);
            file_put_contents($uploadDir . $fileName, $decoded);
            $signaturePath = $uploadDir . $fileName;
        }

        $res = $this->repo->finalizeClientSignoff($project['id'], [
            'name' => $data['name'] ?? $project['name'],
            'contact_no' => $data['contact_no'] ?? $project['contact_no'],
            'alternate_no' => $data['alternate_no'] ?? $project['alternate_no'],
            'present_address' => $data['present_address'] ?? $project['present_address'],
            'pan_number' => $data['pan_number'] ?? $project['pan_number'],
            'gst_number' => $data['gst_number'] ?? null,
            'project_name' => $data['project_name'] ?? $project['project_name'],
            'house_type' => $data['house_type'] ?? $project['house_type'],
            'bhk_type' => $data['bhk_type'] ?? $project['bhk_type'],
            'flat_no' => $data['flat_no'] ?? $project['flat_no'],
            'project_address' => $data['project_address'] ?? $project['project_address'],
            'client_signature_path' => $signaturePath
        ]);

        if ($res) {
            $estimates = $this->estRepo->getProjectEstimates($project['id']);
            $bookedEstimate = null;
            foreach ($estimates as $e) {
                if ($e['status'] == 'booked') {
                    $this->estRepo->markAsCurrent($e['id'], $project['id']);
                    $bookedEstimate = $e;
                    break;
                }
            }

            if ($bookedEstimate) {
                // ALWAYS GENERATE FRESH CREDENTIALS FOR SECURITY & EASE OF USE
                $tempPassword = bin2hex(random_bytes(4)); // 8 chars
                $passwordHash = password_hash($tempPassword, PASSWORD_DEFAULT);

                // Save to dedicated client_users table
                $clientId = $this->clientUserRepo->createOrUpdateClient($project['email'], $passwordHash);

                // Formally link project to client
                $this->repo->update('projects', [
                    'client_user_id' => $clientId
                ], $project['id']);

                // 3. Send confirmation email (with temp pass if newly created)
                $this->mailService->sendBookingConfirmationEmail(
                    $project['email'],
                    $data['name'] ?? $project['name'],
                    $project['project_name'],
                    $project['booking_token'],
                    $bookedEstimate['id'],
                    $project['plan_pdf_path'],
                    $tempPassword // Only non-null if newly generated
                );

                // 4. Send Booking In-App Notification
                $notifTitle = "Project Booked Successfully";
                $notifMsg = "Project '{$project['project_name']}' has been officially booked!";
                $notifLink = "/projects/view/" . ($project['token'] ?? '');
                
                // Notify Team
                $team = $this->repo->getProjectTeam($project['id']);
                $teamUserIds = array_filter(array_column($team, 'user_id'));
                if (!empty($teamUserIds)) {
                    $this->notifService->notifyMultiple($teamUserIds, $notifTitle, $notifMsg, $notifLink, $project['id']);
                }

                // Notify Admins
                $adminIds = $this->permRepo->getUserIdsByRole(['SuperAdmin', 'Admin']);
                if (!empty($adminIds)) {
                    $this->notifService->notifyMultiple($adminIds, $notifTitle, $notifMsg, $notifLink, $project['id']);
                }
            }
        }
        return ['success' => (bool) $res];
    }

    public function getProjectByToken($token)
    {
        $project = $this->repo->getProjectByToken($token);
        if ($project) {
            $group = null;
            // 1. Try by stored price_group_id first
            if (!empty($project['price_group_id']) && !empty($project['city'])) {
                $group = $this->repo->getGroupDetailsByNo($project['price_group_id'], $project['city']);
            }
            // 2. Fallback to date-based if not found
            if (!$group && !empty($project['city']) && !empty($project['created_at'])) {
                $group = $this->repo->getGroupDetails($project['city'], date('Y-m-d', strtotime($project['created_at'])));
            }

            if ($group) {
                $project['group_no'] = $group['group_no'];
                $project['group_name'] = $group['group_name'];
            } else {
                $project['group_no'] = $project['price_group_id'] ?? null;
            }
            $project['team'] = $this->repo->getProjectTeam($project['id']);
        }
        return $project;
    }
    public function getProjectById($id)
    {
        $project = $this->repo->getProjectById($id);
        if ($project) {
            $group = null;
            // 1. Try by stored price_group_id first
            if (!empty($project['price_group_id']) && !empty($project['city'])) {
                $group = $this->repo->getGroupDetailsByNo($project['price_group_id'], $project['city']);
            }
            // 2. Fallback to date-based if not found
            if (!$group && !empty($project['city']) && !empty($project['created_at'])) {
                $group = $this->repo->getGroupDetails($project['city'], date('Y-m-d', strtotime($project['created_at'])));
            }

            if ($group) {
                $project['group_no'] = $group['group_no'];
                $project['group_name'] = $group['group_name'];
            } else {
                $project['group_no'] = $project['price_group_id'] ?? null;
            }
            $project['team'] = $this->repo->getProjectTeam($project['id']);
        }
        return $project;
    }
    public function saveProject(array $data)
    {
        $isNew = empty($data['id']);

        $projectData = $data;
        
        if (empty($projectData['gst_percentage'])) {
            $projectData['gst_percentage'] = 18;
        }

        // Fields related to team members that are handled via the project_team table
        // and may not exist as columns in the primary 'projects' table.
        unset(
            $projectData['designer'],
            $projectData['other_members'],
            $projectData['relationship_manager'],
            $projectData['qc_team_member_id'],
            $projectData['project_manager'],
            $projectData['zonal_manager'],
            $projectData['crm']
        );
        
        // Handle floor_names array if sent
        if (!empty($projectData['floor_names']) && is_array($projectData['floor_names'])) {
            $projectData['floor_names'] = implode(', ', array_filter($projectData['floor_names']));
        }

        $saveResult = $this->repo->saveProject($projectData);

        // $saveResult is an array if new (['id' => ..., 'token' => ...]), or true if update
        $projectId = $isNew ? ($saveResult['id'] ?? null) : $data['id'];

        if ($projectId) {
            // Team Assignment
            $currentUser = $_SESSION['user_employee_id'] ?? 0;
            $teamUpdated = $this->assignTeamMembers($projectId, $data, $currentUser);

            // If team update failed but project saved, we might want to know, 
            // but for now we follow the project save result.
            if ($isNew) {
                // Auto-assign the creator of the project to the team section
                if ($currentUser) {
                    $this->repo->assignTeamMember($projectId, $currentUser, 'Other', $currentUser);
                }

                $projectName = $data['project_name'] ?? 'Unknown';

                if (!empty($data['designer'])) {
                    $project = $this->repo->getProjectById($projectId);
                    $designers = is_array($data['designer']) ? $data['designer'] : [$data['designer']];
                    foreach ($designers as $did) {
                        if (!empty($did)) {
                            $this->notifService->notify(
                                $did,
                                'New Project Assigned',
                                'You have been assigned to new project: ' . $projectName,
                                '/projects/view/' . ($project['token'] ?? '')
                            );
                        }
                    }
                }
            }
        }

        return $saveResult;
    }
    public function getProjectEstimates($customerId)
    {
        return $this->estRepo->getProjectEstimates($customerId);
    }
    public function getProjectRequests($customerId)
    {
        return $this->repo->getRequestsByProject($customerId);
    }

    public function getEmployees(): array
    {
        $allEmployees = $this->empRepo->fetchEmployees([
            'status' => 'Active',
            'fields' => ['e.employee_id', 'e.full_name', 'e.job_position', 'e.branch_id', 'b.city_id']
        ]);

        $empIds = array_unique(array_column($allEmployees, 'employee_id'));
        $workloads = !empty($empIds) ? $this->repo->getEmployeeWorkload($empIds) : [];

        foreach ($allEmployees as &$emp) {
            $id = $emp['employee_id'];
            $emp['workload'] = $workloads[$id] ?? ['active' => 0, 'hold' => 0, 'booked' => 0, 'total' => 0];
        }

        $designers = array_filter($allEmployees, fn($e) => stripos($e['job_position'] ?? '', 'designer') !== false);
        $qcTeam = array_filter($allEmployees, fn($e) => stripos($e['job_position'] ?? '', 'Quality Control') !== false);
        $rms = array_filter($allEmployees, fn($e) => stripos($e['job_position'] ?? '', 'Relationship Manager') !== false);

        return [
            'employees' => $allEmployees, 
            'designers' => array_values($designers),
            'qc_team' => array_values($qcTeam),
            'rms' => array_values($rms)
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
    public function resetProjectTimeline($customerId)
    {
        return $this->repo->clearProjectTimeline($customerId);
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
        $existing = $this->repo->getTrackingTimeline($customerId);
        if (!empty($existing))
            return $existing;
        $proposed = $this->getProposedTimeline($customerId);
        return $this->saveProjectTimeline($customerId, $proposed);
    }

    public function getProposedTimeline($customerId)
    {
        $project = $this->repo->getProjectById($customerId);
        $estimates = $this->estRepo->getProjectEstimates($customerId);
        $totalBudget = array_reduce($estimates, function ($carry, $e) {
            return ($e['status'] == 'active' || $e['status'] == 'booked') ? $carry + (float) $e['project_cost'] : $carry;
        }, 0);
        return $this->calculateTimelineSteps($project['booking_date'] ?: date('Y-m-d'), $totalBudget);
    }

    public function calculateTimelineSteps($bookingDate, $budget)
    {
        $steps = $this->repo->getMasterSteps();
        $currentDate = new \DateTime($bookingDate);
        $proposedSteps = [];
        foreach ($steps as $step) {
            if ($step['is_conditional'] && $step['conditional_type'] === 'budget' && $budget < (float) $step['condition_value'])
                continue;
            if ($step['gap_days'] > 0)
                $currentDate->modify("+{$step['gap_days']} days");
            $proposedSteps[] = ['step_id' => $step['id'], 'step_name' => $step['step_name'], 'stage_label' => $step['stage_label'], 'stage_number' => $step['stage_number'], 'planned_date' => $currentDate->format('Y-m-d'), 'gap_days' => $step['gap_days']];
        }
        return $proposedSteps;
    }

    public function saveProjectTimeline($customerId, array $steps)
    {
        $this->repo->clearProjectTimeline($customerId);

        $masterSteps = $this->repo->getMasterSteps();
        $masterStepsById = [];
        foreach ($masterSteps as $ms)
            $masterStepsById[$ms['id']] = $ms;

        foreach ($steps as $index => $step) {
            $stepId = !empty($step['step_id']) ? $step['step_id'] : null;
            $taskName = $step['task_name'] ?? null;

            $status = 'pending';
            $paid = 0;
            $paidAmt = 0;
            $nameToCheck = $taskName;
            if ($stepId && isset($masterStepsById[$stepId])) {
                $nameToCheck = $masterStepsById[$stepId]['step_name'];
            }

            if ($nameToCheck && stripos($nameToCheck, 'Booking') !== false && $index == 0) {
                // Find associated booking estimate
                $estimates = $this->estRepo->getProjectEstimates($customerId);
                $bookingEst = current(array_filter($estimates, fn($e) => $e['status'] == 'booked' || !empty($e['booking_amount']))) ?: ($estimates[0] ?? null);
                if ($bookingEst) {
                    $status = 'completed';
                    $paid = 1;
                    $paidAmt = (float) ($bookingEst['booking_amount'] ?: 0);
                }
            }

            $this->repo->createTrackingEntry($customerId, $stepId, $step['planned_date'], $taskName, $index, $status, $paid, $paidAmt);
        }
        if (count($steps) > 0) {
            $project = $this->repo->getProjectById($customerId);
            if ($project) {
                // 1. Send Email to client
                if (!empty($project['email'])) {
                    // Fetch full timeline details to include in email
                    $fullTimeline = $this->repo->getTrackingTimeline($customerId);
                    $this->mailService->sendTimelineGeneratedEmail($project['email'], $project['name'], $project['project_name'], $fullTimeline);
                }

                // 2. Notify Project Team & Client
                $notifTitle = "Timeline Generated";
                $notifMsg = "Project '{$project['project_name']}' timeline has been generated.";
                $notifLink = "/projects/view/" . ($project['token'] ?? '');

                // Notify Team
                $team = $this->repo->getProjectTeam($customerId);
                $teamUserIds = array_filter(array_column($team, 'user_id'));
                if (!empty($teamUserIds)) {
                    $this->notifService->notifyMultiple($teamUserIds, $notifTitle, $notifMsg, $notifLink, $customerId);
                }

                // Notify Admins
                $adminIds = $this->permRepo->getUserIdsByRole(['SuperAdmin', 'Admin']);
                if (!empty($adminIds)) {
                    $this->notifService->notifyMultiple($adminIds, $notifTitle, $notifMsg, $notifLink, $customerId);
                }
            }
        }

        return true;
    }

    public function rescheduleTimelineStep($trackingId, $newDate, $moms = null, $comments = null, $cascade = false, $status = 'pending', $paidAmount = null, $isPaid = 0, $paymentDate = null, $files = [], $newMOMText = null, $newMOMDate = null, $estimateId = null, $lockEstimateId = null, $lockEstimateType = null)
    {
        $entry = $this->repo->getTrackingEntry($trackingId);
        if (!$entry)
            return false;
        $customerId = $entry['customer_id'];

        // Handle New MOM
        if (!empty($newMOMText)) {
            $this->repo->addMOM($trackingId, $newMOMText, $newMOMDate ?: date('Y-m-d'), $_SESSION['user_id'] ?? null);
        }

        if ($status === 'completed') {
            $timeline = $this->repo->getTrackingTimeline($customerId);
            $currentStep = current(array_filter($timeline, fn($t) => $t['id'] == $trackingId));
            if ($currentStep) {
                $missing = [];
                if ($currentStep['requires_2d'] && empty($currentStep['file_2d']) && empty($files['file_2d']))
                    $missing[] = "2D File";
                if ($currentStep['requires_3d'] && empty($currentStep['file_3d']) && empty($files['file_3d']))
                    $missing[] = "3D File";
                if ($currentStep['requires_material_list'] && empty($currentStep['file_material_list']) && empty($files['file_material_list']))
                    $missing[] = "Material List";
                if (!empty($missing))
                    return ['error' => 'Missing mandatory uploads: ' . implode(', ', $missing)];

                /* Contract Verification Hook Removed */
                if (stripos($currentStep['step_name'] ?? '', 'Contract') !== false) {
                     // No longer redirecting to QC headspace
                }
            }
        }

        // Direct Reschedule (Approval Logic Removed)
        $currentPlanned = $entry['rescheduled_date'] ?: $entry['planned_date'];

        // Logic: If SKIPPED, collapse time (set date to previous step's date) to ensure "0 delay" effect
        if ($status === 'skipped') {
            $timeline = $this->repo->getTrackingTimeline($customerId);
            $prevStepDate = null;
            foreach ($timeline as $t) {
                if ($t['id'] == $trackingId)
                    break;
                $prevStepDate = $t['rescheduled_date'] ?: $t['planned_date'];
            }
            if ($prevStepDate) {
                $newDate = $prevStepDate;
            }
        }

        if ($newDate != $currentPlanned || $status === 'skipped') {
            $type = ($status === 'skipped') ? 'skipped' : 'reschedule';
            $this->repo->logTimelineChange($trackingId, $currentPlanned, $newDate, $comments, $type, $_SESSION['user_id'] ?? null);
        }
        $res = $this->repo->updateTrackingDate($trackingId, $newDate, $moms, $comments, $status, $paidAmount, $isPaid, $paymentDate, $files, $estimateId);
        if ($res) {
            $docMap = [
                'file_2d' => '2D Design',
                'file_3d' => '3D Model',
                'file_material_list' => 'Material List',
                'payment_proof' => 'Payment Proof'
            ];
            foreach ($docMap as $key => $label) {
                if (!empty($files[$key]) && is_string($files[$key])) {
                    $this->repo->addDocument($customerId, $label . ' (' . ($entry['step_name'] ?? 'Step') . ')', 'public/uploads/projects/' . $files[$key]);
                }
            }
        }
        if (!$res)
            return false;

        // Cascade is now allowed for Skipped steps to ensure future dates shift back
        if ($status === 'skipped') {
            $cascade = true;
        }

        if ($cascade) {
            try {
                $allSteps = $this->repo->getTrackingTimeline($customerId);
                $foundAnchor = false;
                $prevDate = new \DateTime($newDate);
                foreach ($allSteps as $step) {
                    if ($step['id'] == $trackingId) {
                        $foundAnchor = true;
                        continue;
                    }
                    if ($foundAnchor) {
                        $stepDt = (clone $prevDate)->modify("+{$step['gap_days']} days");
                        $newStepDate = $stepDt->format('Y-m-d');
                        $prevDate = $stepDt;
                        $this->repo->updateTrackingDate($step['id'], $newStepDate, $step['moms'], $step['delay_comments'], $step['status'], $step['paid_amount'], $step['is_paid'], $step['payment_date']);
                    }
                }
            } catch (\Exception $e) {
            }
        }

        // Estimate Locking & Duplication (If explicitly requested)
        if ($res && $lockEstimateId) {
            $estToLock = $this->estRepo->getEstimateById($lockEstimateId);

            // Only act if the estimate is NOT yet locked
            if ($estToLock && empty($estToLock['is_locked'])) {
                // Manual Override Lock via Dropdown
                $this->estRepo->lockEstimate($lockEstimateId, $trackingId, $entry['stage_number'] ?? null, $lockEstimateType);
                // Duplicate for continued work
                $this->estService->duplicateEstimate($lockEstimateId, 'Working Draft');
                $this->estService->recalculateEstimateTotal($lockEstimateId);
            }
        } else if ($res && $estimateId && stripos($entry['step_name'], 'Contract') !== false) {
            // Legacy automatic auto-lock for Contract Steps
            $est = $this->estRepo->getEstimateById($estimateId);
            if ($est && empty($est['is_locked'])) {
                $this->estRepo->lockAllProjectEstimates($customerId, $trackingId, $entry['stage_number'] ?? null);
                $this->estService->duplicateEstimate($estimateId, 'Post-Contract Draft');
                $this->estService->recalculateEstimateTotal($estimateId);
            }
        }

        if ($res && $isPaid && $paidAmount > 0) {
            $this->repo->saveReceipt(['customer_id' => $customerId, 'amount' => $paidAmount, 'payment_date' => $paymentDate ?: date('Y-m-d'), 'payment_mode' => 'System (Timeline)', 'transaction_ref' => 'Timeline Step: ' . ($entry['step_name'] ?? $trackingId), 'remarks' => 'Auto-generated from timeline update', 'payment_stage' => $entry['stage_number'] ?? null]);

            if (!$estimateId) {
                $timelineEstimate = $this->estRepo->getCurrentEstimate($customerId) ?: ($this->estRepo->getProjectEstimates($customerId)[0] ?? null);
                if ($timelineEstimate)
                    $this->estService->recalculateEstimateTotal($timelineEstimate['id']);
            }
        }

        // Check if Project is Fully Completed
        if ($status === 'completed') {
            $allSteps = $this->repo->getTrackingTimeline($customerId);
            $isComplete = true;
            foreach ($allSteps as $step) {
                // If any step is not completed/skipped, then project is not fully done
                // Exception: The current step we just updated might still show as pending in $allSteps if fetched before DB commit?
                // Actually we just updated it. But let's check local $status too.
                if ($step['id'] == $trackingId)
                    continue;
                if (!in_array($step['status'], ['completed', 'skipped'])) {
                    $isComplete = false;
                    break;
                }
            }
            if ($isComplete) {
                // Check if this was indeed the last step or a critical handover
                $project = $this->repo->getProjectById($customerId);
                $newStatus = ($project['is_handover'] == 1) ? 'handed over' : 'completed';
                $this->repo->updateStatusByToken($project['token'], $newStatus);
            }
        }

        if ($res && $status === 'completed') {
            $this->handleStepPostCompletion($entry, $customerId);
        }

        return $res;
    }

    private function handleStepPostCompletion($entry, $customerId)
    {
        $stepName = $entry['step_name'] ?? '';
        $project = $this->repo->getProjectById($customerId);
        $projectName = $project['name'] ?? 'Unknown Project';
        $token = $project['token'] ?? '';
        
        $permissionRepo = new PermissionRepository();
        $notifService = new NotificationService(new NotificationRepository());

        // 2. Handover & Warranty
        if (stripos($stepName, 'Handover') !== false) {
            $this->repo->update('projects', [
                'is_handover' => 1,
                'handover_date' => date('Y-m-d'),
                'status' => 'handed over'
            ], $customerId, 'id');
            
            // Generate Warranty
            $warrantyRepo = new WarrantyRepository();
            $warrantyService = new WarrantyService($warrantyRepo);
            $warrantyService->generateWarranty($customerId);

            // Notify CRM/Support for after-sales
            $userIds = $permissionRepo->getUsersBySubPermission('view'); 
            $notifService->notifyMultiple($userIds, "Project Handed Over", "Project '$projectName' has been handed over. Post-sale support activated.", "/projects/view/$token");
        }
    }

    public function getAdvancedTimeline($customerId)
    {
        $timeline = $this->repo->getTrackingTimeline($customerId);
        $estimates = $this->estRepo->getProjectEstimates($customerId);
        $currentEstimate = current(array_filter($estimates, fn($e) => empty($e['is_locked']) && !in_array($e['status'], ['inactive', 'lost', 'snapshot'])))
            ?: current(array_filter($estimates, fn($e) => !empty($e['estimate_type'])))
            ?: current(array_filter($estimates, fn($e) => in_array($e['status'], ['active', 'booked', 'registered'])))
            ?: ($estimates[0] ?? null);
        $baseBudget = $currentEstimate ? (float) $currentEstimate['project_cost'] : 0;
        $gstPercent = $currentEstimate ? (float) ($currentEstimate['gst_percentage'] ?? 18) : 18;
        $totalBudget = $baseBudget * (1 + $gstPercent / 100);
        $bookingAmount = $currentEstimate ? (float) ($currentEstimate['booking_amount'] ?: 0) : 0;
        // Booking amounts are treated as flat inclusive figures by default

        $totalIdealSoFar = 0;
        $totalActualCollected = 0;

        $totalPercentageSoFar = 0;
        $totalFixedIdealSoFar = 0;
        $firstPercentageStepFound = false;

        $foundNextPending = false;
        $adjustmentBreakdown = [];

        foreach ($timeline as &$t) {
            $isPaid = (bool) $t['is_paid'];
            $isBooking = strpos($t['step_name'], 'Booking') !== false;

            // 1. Calculate the 'Ideal' amount this step should have contributed to the total budget
            $stepIdeal = 0;
            $stepPercentage = (float) $t['payment_percentage'];

            if ($isBooking) {
                if ($isPaid && (float) $t['paid_amount'] > 0) {
                    // If booking is already paid, keep its ideal fixed to what was paid
                    $stepIdeal = (float) $t['paid_amount'];
                } else {
                    // Use estimate's defined booking amount if available, otherwise fallback to bracket logic
                    $stepIdeal = ($bookingAmount > 0) ? $bookingAmount : (($totalBudget >= 2000000) ? 100000 : (($totalBudget >= 1500000) ? 50000 : 25000));
                }
                $totalFixedIdealSoFar += $stepIdeal;
            } else {
                $stepIdeal = ($totalBudget * $stepPercentage) / 100;

                // Inclusive logic: first percentage step includes previous fixed booking
                if (!$firstPercentageStepFound && $stepPercentage > 0) {
                    $t['is_inclusive_step'] = true;
                    $t['booking_deduction'] = $totalFixedIdealSoFar;
                    $stepIdeal = $stepIdeal - $totalFixedIdealSoFar;
                    $firstPercentageStepFound = true;
                }
                $totalPercentageSoFar += $stepPercentage;
            }

            $t['step_ideal'] = $stepIdeal;

            // NEW: Historical Calculation for Paid Steps
            // This calculates what the "Base" was at the time of payment based on the linked estimate
            if ($isPaid && !empty($t['estimate_id'])) {
                // Find estimate in array
                $histEst = null;
                foreach ($estimates as $est) {
                    if ($est['id'] == $t['estimate_id']) {
                        $histEst = $est;
                        break;
                    }
                }

                if ($histEst) {
                    $histGst = (float) ($histEst['gst_percentage'] ?? 18);
                    $histBudget = ((float) $histEst['project_cost']) * (1 + $histGst / 100);
                    if ($isBooking) {
                        $histBase = ((float) ($histEst['booking_amount'] ?: 0)) * (1 + $histGst / 100);
                        // If actual paid matches booking amount, assume base was that amount
                        if (abs((float) $t['paid_amount'] - $histBase) < 1)
                            $histBase = (float) $t['paid_amount'];
                    } else {
                        $histBase = ($histBudget * $stepPercentage) / 100;
                        // Handle inclusive step logic historically
                        if (isset($t['is_inclusive_step']) && $t['is_inclusive_step']) {
                            $histBooking = ((float) ($histEst['booking_amount'] ?: 0));
                            $t['booking_deduction'] = $histBooking;
                            $histBase = max(0, $histBase - $histBooking);
                        }
                    }
                    $t['base_expected'] = $histBase;
                    $t['base_tax_percent'] = $histGst;
                    $t['historical_project_cost'] = $histBudget;
                    $t['adjustment_amount'] = (float) $t['paid_amount'] - $histBase;
                }
            }

            if (!isset($t['historical_project_cost'])) {
                $t['historical_project_cost'] = $totalBudget;
            }

            // Track the deficit arriving AT this step from all previous milestones
            $deficit = $totalIdealSoFar - $totalActualCollected;
            $t['carry_forward_amount'] = $deficit;

            if ($isPaid || in_array($t['status'], ['skipped', 'completed'])) {
                // If already paid (or skipped/completed), expected is what was actually paid
                $paid = (float) $t['paid_amount'];
                $t['expected_amount'] = $paid;

                // Track if this step was underpaid relative to current ideal
                $t['step_paid'] = $paid;
                $t['step_deficit'] = $stepIdeal - $paid;

                if ($stepIdeal > ($paid + 1)) {
                    $adjustmentBreakdown[] = [
                        'name' => $t['step_name'],
                        'ideal' => $stepIdeal,
                        'paid' => $paid,
                        'diff' => $stepIdeal - $paid
                    ];
                }

                $totalActualCollected += $paid;
                $totalIdealSoFar += $stepIdeal;
            } else {
                if (!$foundNextPending && ($isBooking || $stepPercentage > 0)) {
                    // This is the NEXT action step. 
                    $t['base_expected'] = $stepIdeal;
                    $t['adjustment_amount'] = $deficit;
                    $t['adjustment_breakdown'] = $adjustmentBreakdown;

                    $calcTarget = $stepIdeal + $deficit;
                    $t['expected_amount'] = max(0, $calcTarget);

                    if ($t['expected_amount'] > 1) {
                        $foundNextPending = true;
                    } else {
                        // This step is mathematically 'covered' by previous surpluses
                        // We must update the counters so the excess flows to the next step
                        $totalIdealSoFar += $stepIdeal;
                        // totalActualCollected doesn't change because no NEW money was collected for this step
                    }
                } else {
                    // Future steps or non-payment steps just show their standard portion
                    $t['base_expected'] = $stepIdeal;
                    $t['adjustment_amount'] = 0;
                    $t['expected_amount'] = $stepIdeal;
                }
            }
        }
        return $timeline;
    }

    public function getProjectByTrackingId($trackingId)
    {
        $entry = $this->repo->getTrackingEntry($trackingId);
        if (!$entry)
            return null;
        return $this->repo->getProjectById($entry['customer_id']);
    }

    public function getEstimateItems($estimateId)
    {
        return $this->estService->getEstimateItems($estimateId);
    }
    public function getProjectComplimentaries($customerId, $estimateId = null): array
    {
        return $this->repo->getProjectComplimentaries($customerId, $estimateId);
    }
    public function getComplimentaries(): array
    {
        return $this->masterRepo->getComplimentaries();
    }
    public function getProjectComplimentaryDetails($customerId, $estimateId = null): array
    {
        return $this->repo->getProjectComplimentaryDetails($customerId, $estimateId);
    }
    public function saveProjectComplimentaries($customerId, array $complimentaryIds, $estimateId = null)
    {
        return $this->repo->saveProjectComplimentaries($customerId, $complimentaryIds, $estimateId);
    }

    public function getStatusHistory($projectId)
    {
        return $this->repo->getStatusHistory($projectId);
    }

    public function getBookingInfo($token)
    {
        $project = $this->repo->getProjectByBookingToken($token);
        if (!$project)
            return ['success' => false, 'error' => 'Project not found'];
            
        return [
            'success' => true,
            'project' => $project, 
            'estimates' => $this->estRepo->getProjectEstimates($project['id'])
        ];
    }

    public function confirmBooking(array $data, array $files)
    {
        $project = $this->repo->getProjectByBookingToken($data['token'] ?? '');
        if (!$project)
            return ['success' => false, 'error' => 'Project not found'];

        // If no estimate is selected, find the 'Current' one automatically
        $estimateId = !empty($data['booking_estimate_id']) ? $data['booking_estimate_id'] : null;
        if (!$estimateId) {
            $currentEst = $this->estRepo->getCurrentEstimate($project['id']);
            if ($currentEst) {
                $estimateId = $currentEst['id'];
            }
        }

        if (!$estimateId) {
            return ['success' => false, 'error' => 'No active estimate found to book. Please create an estimate first.'];
        }

        $this->estRepo->markBookingEstimate($estimateId, $project['id']);
        $this->estService->duplicateEstimate($estimateId, 'booking-copy');

        $saveData = [
            'booking_date' => $data['booking_date'],
            'designer_id' => $data['designer_id'],
            'payment_proof_path' => $this->handleFileUpload($files['payment_proof'], 'public/uploads/payments/'),
            'plan_pdf_path' => $this->handleFileUpload($files['plan_pdf'], 'public/uploads/plans/'),
            'booking_token' => bin2hex(random_bytes(16)),
        ];

        if (!empty($data['lead_id'])) {
            $saveData['lead_id'] = $data['lead_id'];
        }
        if (!empty($data['lead_source'])) {
            $saveData['lead_source'] = $data['lead_source'];
        }
        $this->repo->saveBookingData($project['id'], $saveData);
        
        // Formally generate the baseline timeline upon BH booking
        // $this->generateProjectTimeline($project['id']); // Removed as per request

        // Sync to project_team
        $currentUser = $_SESSION['user_employee_id'] ?? null;
        if (!empty($data['designer_id'])) {
            $this->assignTeamMembers($project['id'], ['designer' => $data['designer_id']], $currentUser);
        }

        $estimate = $this->estRepo->getEstimateById($estimateId);
        if ($estimate) {
            $this->repo->saveReceipt(['customer_id' => $project['id'], 'amount' => $estimate['booking_amount'], 'payment_date' => $data['booking_date'], 'payment_mode' => 'System (Booking)', 'transaction_ref' => 'Initial Booking', 'remarks' => 'Auto-generated during project booking', 'payment_stage' => 1]);

            $this->estService->recalculateEstimateTotal($estimateId);
        }
        $this->mailService->sendProposalBookingLink($project['email'], $project['name'], $project['project_name'], $saveData['booking_token']);

        if (!empty($data['designer_id'])) {
            $this->notifService->notify(
                $data['designer_id'],
                'Project Booked',
                "Great news! Project '{$project['project_name']}' has been confirmed and booked.",
                '/projects/view/' . $project['token']
            );
        }

        return ['success' => true, 'token' => $project['token']];
    }

    private function handleFileUpload($file, $targetDir)
    {
        if (!isset($file['name']) || $file['error'] !== UPLOAD_ERR_OK)
            return null;
        $fullTargetDir = __DIR__ . '/../../../' . $targetDir;
        if (!is_dir($fullTargetDir))
            mkdir($fullTargetDir, 0777, true);
        $filename = bin2hex(random_bytes(8)) . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
        return move_uploaded_file($file['tmp_name'], $fullTargetDir . $filename) ? $targetDir . $filename : null;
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
        return $this->masterRepo->getCities();
    }
    public function getFilteredCities(array $cityIds)
    {
        return $this->masterRepo->getCities();
    }
    public function getAllBranches()
    {
        return $this->masterRepo->getBranches();
    }
    public function getFilteredBranches(array $branchIds)
    {
        return $this->masterRepo->getBranches();
    }
    public function getBranchCityId($branchId)
    {
        return $this->masterRepo->getCityIdByBranch($branchId);
    }

    // MOM & Comments
    public function addMOM($trackingId, $text, $date, $userId)
    {
        return $this->repo->addMOM($trackingId, $text, $date, $userId);
    }
    public function getMOMs($trackingId)
    {
        $moms = $this->repo->getMOMs($trackingId);
        $logs = $this->repo->getTimelineLogs($trackingId);

        foreach ($logs as $log) {
            $text = "<strong>" . ucfirst(str_replace('_', ' ', $log['type'])) . "</strong>";
            if ($log['reason'])
                $text .= ": " . $log['reason'];
            if ($log['old_date'] && $log['new_date'] && $log['old_date'] != $log['new_date']) {
                $text .= "<br><span class='text-muted small'>Rescheduled: {$log['old_date']} &rarr; {$log['new_date']}</span>";
            }

            $moms[] = [
                'mom_text' => $text,
                'mom_date' => date('Y-m-d', strtotime($log['created_at'])),
                'created_at' => $log['created_at'],
                'user_name' => $log['user_name'] ?? 'System'
            ];
        }

        // Sort descending
        usort($moms, function ($a, $b) {
            $t1 = isset($a['created_at']) ? strtotime($a['created_at']) : strtotime($a['mom_date']);
            $t2 = isset($b['created_at']) ? strtotime($b['created_at']) : strtotime($b['mom_date']);
            return $t2 - $t1;
        });

        return $moms;
    }
    public function addComment($trackingId, $text, $userId)
    {
        return $this->repo->addComment($trackingId, $text, $userId);
    }
    public function getComments($trackingId)
    {
        return $this->repo->getComments($trackingId);
    }
    public function getMasterData()
    {
        return [
            'cities' => $this->masterRepo->getCities() ?? [],
            'branches' => $this->masterRepo->getBranches() ?? [],
        ];
    }
    public function renameEstimate($estimateId, $label)
    {
        return $this->estRepo->update('estimates', ['estimate_label' => $label], $estimateId);
    }
    public function getProjectTeam($projectId)
    {
        return $this->repo->getProjectTeam($projectId);
    }

    public function getProjectTeamHistory($projectId)
    {
        return $this->repo->getProjectTeamHistory($projectId);
    }

    public function assignTeamMembers($projectId, $data, $assignedBy)
    {
        // If this payload doesn't contain any team assignment fields, it's a regular project edit/auto-save.
        // Skip team assignment entirely instead of wiping out existing members.
        if (
            !array_key_exists('relationship_manager', $data) &&
            !array_key_exists('branch_head_id', $data) &&
            !array_key_exists('city_head_id', $data) &&
            !array_key_exists('qc_head_id', $data) &&
            !array_key_exists('qc_member_id', $data) &&
            !array_key_exists('project_manager', $data) &&
            !array_key_exists('zonal_manager', $data) &&
            !array_key_exists('crm', $data) &&
            !array_key_exists('designer', $data) &&
            !array_key_exists('other_members', $data)
        ) {
            return true;
        }

        $db = Database::connect();
        $db->beginTransaction();
        try {
            // Ensure $assignedBy is not null if your schema requires it
            $assignedBy = $assignedBy ?: 0;

            $singleRoles = [
                'Relationship Manager' => 'relationship_manager',
                'Branch Head'         => 'branch_head_id',
                'City Head'           => 'city_head_id',
                'QC Head'             => 'qc_head_id',
                'QC Member'           => 'qc_member_id',
                'Project Manager'     => 'project_manager',
                'Zonal Manager'       => 'zonal_manager',
                'CRM'                 => 'crm'
            ];

            foreach ($singleRoles as $roleName => $inputName) {
                // Clear existing record for this role (except multi-roles)
                $this->repo->clearRoleMembers($projectId, $roleName, $assignedBy);
                if (!empty($data[$inputName])) {
                    $this->repo->assignTeamMember($projectId, $data[$inputName], $roleName, $assignedBy);
                }
            }

            // Handle Designer (Multi-select support)
            $this->repo->clearRoleMembers($projectId, 'Designer', $assignedBy);
            if (!empty($data['designer'])) {
                $designers = is_array($data['designer']) ? $data['designer'] : [$data['designer']];
                foreach ($designers as $did) {
                    if (!empty($did) && is_string($did)) {
                        $this->repo->assignTeamMember($projectId, $did, 'Designer', $assignedBy);
                    }
                }
            }

            // Handle Other Members (Array)
            $this->repo->clearRoleMembers($projectId, 'Other', $assignedBy);
            if (!empty($data['other_members'])) {
                $others = is_array($data['other_members']) ? $data['other_members'] : [$data['other_members']];
                foreach ($others as $oid) {
                    if (!empty($oid)) {
                        $this->repo->assignTeamMember($projectId, $oid, 'Other', $assignedBy);
                    }
                }
            }

            $db->commit();
            return true;
        } catch (Throwable $t) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Error in assignTeamMembers: " . $t->getMessage());
            return false;
        }
    }

    public function exportToExcel(array $params)
    {
        // Increase limits for export
        $params['limit'] = 10000;
        $params['page'] = 1;
        
        $params['user_branches'] = $this->permRepo->getUserBranches('load');
        $params['user_cities'] = $this->permRepo->getUserCities('load');
        $params['user_employee_id'] = $_SESSION['user_employee_id'] ?? 0;

        $result = $this->estRepo->datatable($params);
        $projects = $result['rows'] ?? [];

        $filename = "projects_export_" . date('Y-m-d_His') . ".csv";
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);

        $output = fopen('php://output', 'w');
        
        // CSV Header
        fputcsv($output, [
            'ID', 'Project Reference', 'Client Name', 'Email', 'Contact', 'Project Name', 
            'City', 'Branch', 'Status', 'BHK', 'Type', 'Floors', 'Lead ID', 
            'Lead Source', 'Created At'
        ]);

        foreach ($projects as $p) {
            fputcsv($output, [
                $p['id'],
                $p['project_reference'],
                $p['name'],
                $p['email'],
                $p['contact_no'],
                $p['project_name'],
                $p['city_name'],
                $p['branch_name'],
                ucfirst($p['status']),
                $p['bhk_type'],
                ucfirst($p['project_type']),
                $p['floors'],
                $p['lead_id'],
                $p['lead_source'],
                $p['created_at']
            ]);
        }
        fclose($output);
        exit;
    }

    public function getTimelineLogs($trackingId)
    {
        return $this->repo->getTimelineLogs($trackingId);
    }

    public function getEstimateDetails($estimateId)
    {
        return $this->estRepo->getEstimateItems($estimateId);
    }

    public function getCities()
    {
        return $this->masterRepo->getCities();
    }

    public function getQCHistory($projectId)
    {
        return $this->repo->getQCHistory($projectId);
    }
}
