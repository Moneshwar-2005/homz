<?php

class EstimateService
{
    private EstimateRepository $repo;
    private EmployeeRepository $empRepo;

    public function __construct(EstimateRepository $repo, EmployeeRepository $empRepo)
    {
        $this->repo = $repo;
        $this->empRepo = $empRepo;
    }

    public function datatable(array $params)
    {
        // Inject user-specific filters for the "Load" permission
        $params['user_branches'] = $this->repo->getUserBranches('load');
        $params['user_cities'] = $this->repo->getUserCities('load');
        $params['user_employee_id'] = Auth::user()->employee_id;

        return $this->repo->datatable($params);
    }

    public function getFormDependencies(): array
    {
        return [
            'branches' => $this->repo->getBranches(),
            'cities'   => $this->repo->getCities(),
            'user_branches' => $this->repo->getUserBranches('load'),
            'user_cities' => $this->repo->getUserCities('load'),
            'user_employee_id' => Auth::user()->employee_id,
            'employees' => $this->empRepo->getActiveEmployees(),
            'rms' => $this->empRepo->getEmployeesByPositions(['Relationship Manager']),
            'designers' => $this->empRepo->getEmployeesByPositions(['Interior Designer']),
            'qc_leads' => $this->empRepo->getEmployeesByPositions(['QC', '2D Designer'])
        ];
    }

    public function getClients()
    {
        return $this->repo->getAllCustomers();
    }



    public function getEstimateByToken($token)
    {
        return $this->repo->getEstimateByToken($token);
    }

    public function getEstimateById($id)
    {
        return $this->repo->getEstimateById($id);
    }

    public function getEstimateByCustomerId($customerId)
    {
        return $this->repo->getEstimateByCustomerId($customerId);
    }



    public function getProjectEstimates($customerId)
    {
        return $this->repo->getProjectEstimates($customerId);
    }

    public function saveEstimate(array $data)
    {
        return $this->repo->saveEstimate($data);
    }



    // --- Line Item (estimate_items) Methods ---

    public function getEstimateItems($estimateId)
    {
        return $this->repo->getEstimateItems($estimateId);
    }

    public function saveEstimateItems($estimateId, array $items)
    {
        $this->repo->clearEstimateItems($estimateId);
        foreach ($items as $item) {
            $item['estimate_id'] = $estimateId;
            $this->repo->saveEstimateItem($item);
        }
        return $this->recalculateEstimateTotal($estimateId);
    }

    public function recalculateEstimateTotal($estimateId)
    {
        $items = $this->repo->getEstimateItems($estimateId);
        $baseTotal = 0;
        foreach ($items as $item) {
            $baseTotal += (float)$item['offer_price'];
        }

        // Fetch estimate for discounts
        $stmt = Database::getConnection()->prepare("
            SELECT e.*, p.created_at as project_created_at 
            FROM estimates e 
            JOIN projects p ON p.id = e.customer_id 
            WHERE e.id = ?
        ");
        $stmt->execute([$estimateId]);
        $est = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$est) return false;

        $special = (float)($est['special_discount'] ?? 0);
        $branch = (float)($est['branch_additional_discount'] ?? 0);
        $rm = (float)($est['rm_additional_discount'] ?? 0);
        $festive = (float)($est['festive_discount'] ?? 0);
        $additionalDiscountInput = (float)($est['additional_discount'] ?? 0);

        // Determine additional discount based on project created_at (Staging logic)
        $createdAt = $est['project_created_at'];
        $createdDate = $createdAt ? new DateTime($createdAt) : new DateTime();
        $august1 = new DateTime('2025-08-01');
        $nov4 = new DateTime('2025-11-04');
        $additional = 0.0;

        if ($createdDate < $august1) {
            $additional = max(0, min($additionalDiscountInput, 100));
        } elseif ($createdDate >= $august1 && $createdDate <= $nov4) {
            $additional = 5.0;
        } else {
            // After Nov 4, 2025 - apply additional discount only if baseTotal >= 600000
            if ($baseTotal >= 600000) {
                $additional = max(5, min($additionalDiscountInput, 100));
            }
        }

        // Apply discounts in sequence (Staging Logic)
        // Step 1: Base - (Additional + Branch + RM)%
        $p1 = $additional + $branch + $rm;
        $afterP1 = $baseTotal - ($baseTotal * ($p1 / 100));

        // Step 2: AfterP1 - Special%
        $afterSpecial = $afterP1 - ($afterP1 * ($special / 100));

        // Step 3: AfterSpecial - Festive%
        $finalCost = $afterSpecial - ($afterSpecial * ($festive / 100));

        // Booking Slab logic (from staging)
        $bookingAmount = 25000;
        if ($finalCost >= 2000000) {
            $bookingAmount = 100000;
        } elseif ($finalCost >= 1500000) {
            $bookingAmount = 50000;
        }

        // --- Stage Payment Calculation with Locking ---
        $totalWithGST = $finalCost * (1 + ($est['gst_percentage'] ?? 18) / 100);

        // Fetch existing receipts for this project to check for locked stages
        $receiptsStmt = Database::getConnection()->prepare("SELECT payment_stage, SUM(amount) as paid_total FROM project_receipts WHERE customer_id = ? AND payment_stage IS NOT NULL GROUP BY payment_stage");
        $receiptsStmt->execute([$est['customer_id']]);
        $receipts = $receiptsStmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $stages = [
            1 => ['weight' => 0.10, 'amount' => (float)($est['booking_amount'] ?: $bookingAmount)],
            2 => ['weight' => 0.10, 'amount' => (float)$est['stage2_amount']],
            3 => ['weight' => 0.25, 'amount' => (float)$est['stage3_amount']],
            4 => ['weight' => 0.25, 'amount' => (float)$est['stage4_amount']],
            5 => ['weight' => 0.40, 'amount' => (float)$est['stage5_amount']]
        ];

        $lockedTotal = 0;
        $unpaidWeights = 0;
        foreach ($stages as $num => $data) {
            if (isset($receipts[$num]) && $receipts[$num] > 0) {
                $lockedTotal += $data['amount'];
            } else {
                $unpaidWeights += $data['weight'];
            }
        }

        $remainingToDistribute = $totalWithGST - $lockedTotal;

        // Redistribution
        if ($unpaidWeights > 0) {
            foreach ($stages as $num => &$data) {
                if (!isset($receipts[$num]) || $receipts[$num] <= 0) {
                    $data['amount'] = round(($data['weight'] / $unpaidWeights) * $remainingToDistribute, 2);
                }
            }
        }

        // Ensure total matches exactly (adjustment on last unpaid stage)
        $lastUnpaid = null;
        for ($i = 5; $i >= 1; $i--) {
            if (!isset($receipts[$i]) || $receipts[$i] <= 0) {
                $lastUnpaid = $i;
                break;
            }
        }

        if ($lastUnpaid) {
            $sum = 0;
            foreach ($stages as $num => $data) if ($num != $lastUnpaid) $sum += $data['amount'];
            $stages[$lastUnpaid]['amount'] = round($totalWithGST - $sum, 2);
        }

        // Auto-assign complimentaries based on finalCost (Matched staging's finalCost check)
        $this->autoAssignComplimentaries($estimateId, $finalCost);

        // Update Estimate
        return $this->repo->saveEstimate([
            'id' => $estimateId,
            'project_cost' => $finalCost,
            'booking_amount' => $stages[1]['amount'],
            'stage2_amount' => $stages[2]['amount'],
            'stage3_amount' => $stages[3]['amount'],
            'stage4_amount' => $stages[4]['amount'],
            'stage5_amount' => $stages[5]['amount'],
            'additional_discount' => $additional,
        ]);
    }

    private function autoAssignComplimentaries($estimateId, $baseTotal)
    {
        $est = $this->repo->getEstimateById($estimateId);
        if (!$est) return;

        $customerId = $est['customer_id'];
        $complimentaryId = null;

        if ($baseTotal >= 2000000) {
            $complimentaryId = 8;
        } elseif ($baseTotal >= 1500000) {
            $complimentaryId = 7;
        } elseif ($baseTotal >= 1000000) {
            $complimentaryId = 6;
        } elseif ($baseTotal >= 600000) {
            $complimentaryId = 11;
        }

        if ($complimentaryId) {
            $this->repo->saveProjectComplimentaries($customerId, [$complimentaryId]);
        }
    }

    // --- Complimentaries & Requests ---

    public function getComplimentaries(): array
    {
        return $this->repo->getComplimentaries();
    }

    public function getProjectComplimentaries($customerId): array
    {
        return $this->repo->getProjectComplimentaries($customerId);
    }

    public function saveProjectComplimentaries($customerId, array $complimentaryIds)
    {
        return $this->repo->saveProjectComplimentaries($customerId, $complimentaryIds);
    }



    public function updateRequestStatus($id, $status)
    {
        return $this->repo->updateRequestStatus($id, $status);
    }

    // --- Helper Methods for Staging Port ---

    public function getFloorNames($customerId)
    {
        return $this->repo->getFloorNames($customerId);
    }

    public function getBranchesByCity($cityId)
    {
        return $this->repo->getBranchesByCity($cityId);
    }

    public function saveAutoSaveField(array $data)
    {
        // Identify if field belongs to project or estimate based on naming or explicit table
        // Staging usually mixes them.

        // If estimate_id is provided, we might update estimate or project?
        // Staging `autosave_new.php` updates both.

        // We will return repo calls from controller logic for now.
        return true;
    }

    public function saveEstimateItem(array $data)
    {
        $res = $this->repo->saveEstimateItem($data);
        if ($res && isset($data['estimate_id'])) {
            $this->recalculateEstimateTotal($data['estimate_id']);
        }
        return $res;
    }
    public function getGroupId($cityId, $createdDate)
    {
        return $this->repo->getGroupId($cityId, $createdDate);
    }

    public function getUserBranches($slug)
    {
        return $this->repo->getUserBranches($slug);
    }

    public function getUserCities($slug)
    {
        return $this->repo->getUserCities($slug);
    }
}
