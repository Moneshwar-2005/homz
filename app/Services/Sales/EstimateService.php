<?php
class EstimateService
{
    private EstimateRepository $repo;
    private EmployeeRepository $empRepo;
    private PermissionRepository $permRepo;
    private MasterRepository $masterRepo;
    private EstimateActivityLogService $activityLog;
    private ProjectRepository $projRepo;

    public function __construct(
        EstimateRepository $repo,
        EmployeeRepository $empRepo,
        PermissionRepository $permRepo,
        MasterRepository $masterRepo,
        EstimateActivityLogService $activityLog,
        ProjectRepository $projRepo
    ) {
        $this->repo = $repo;
        $this->empRepo = $empRepo;
        $this->permRepo = $permRepo;
        $this->masterRepo = $masterRepo;
        $this->activityLog = $activityLog;
        $this->projRepo = $projRepo;
    }

    public function datatable(array $params)
    {
        $params['user_branches'] = $this->permRepo->getUserBranches('load');
        $params['user_cities'] = $this->permRepo->getUserCities('load');
        $params['user_employee_id'] = Auth::user()->employee_id;
        return $this->repo->datatable($params);
    }

    public function getFormDependencies(): array
    {
        return [
            'branches' => $this->masterRepo->getBranches(),
            'cities' => $this->masterRepo->getCities(),
            'user_branches' => $this->permRepo->getUserBranches('load'),
            'user_cities' => $this->permRepo->getUserCities('load'),
            'user_employee_id' => Auth::user()->employee_id,
            'employees' => $this->empRepo->getActiveEmployees(),
            'rms' => $this->empRepo->getEmployeesByPositions(['Relationship Manager']),
            'designers' => $this->getEmployeesWithWorkload(['Interior Designer']),
            'qc_team' => $this->empRepo->getEmployeesByPositions(['QC'])
        ];
    }

    private function getEmployeesWithWorkload(array $positions): array
    {
        $employees = $this->empRepo->getEmployeesByPositions($positions);
        $empIds = array_column($employees, 'employee_id');
        $workloads = !empty($empIds) ? $this->projRepo->getEmployeeWorkload($empIds) : [];

        foreach ($employees as &$emp) {
            $id = $emp['employee_id'];
            $emp['workload'] = $workloads[$id] ?? ['active' => 0, 'hold' => 0, 'booked' => 0, 'total' => 0];
        }
        return $employees;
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

    public function searchEstimates($query)
    {
        return $this->repo->searchEstimates($query);
    }

    public function getEstimateByCustomerId($customerId)
    {
        return $this->repo->getEstimateByCustomerId($customerId);
    }
    public function getProjectEstimates($customerId)
    {
        return $this->repo->getProjectEstimates($customerId);
    }
    public function saveEstimate(array $data, bool $quiet = false)
    {
        $id = $data['id'] ?? null;
        $oldData = [];


        if ($id) {
            $oldData = $this->repo->getEstimateById($id);
        }

        $res = $this->repo->saveEstimate($data);

        if ($quiet)
            return $res;

        $userId = Auth::check() ? Auth::user()->id : 0;

        // Log Creation
        if (!$id && $res) {
            $newId = $res; // Logic assumes res is ID on create
            if (is_numeric($res)) {
                $logData = $data;
                unset($logData['items_json']);
                unset($logData['token']);
                unset($logData['created_at']);
                unset($logData['updated_at']);
                $this->activityLog->logEstimateCreated($newId, $userId, $logData);
            }
        }
        // Log Update
        elseif ($id && $oldData) {
            $updates = [];
            $oldValues = [];

            foreach ($data as $key => $value) {
                if ($key === 'id')
                    continue;

                // Explicitly exclude large JSON blobs and auto-managed timestamps from logging
                if (in_array($key, ['items_json', 'created_at', 'updated_at', 'token'])) {
                    continue;
                }

                if (array_key_exists($key, $oldData)) {
                    $ov = $oldData[$key];
                    $nv = $value;

                    // Use epsilon for numeric comparison to avoid rounding noise
                    if (is_numeric($ov) && is_numeric($nv)) {
                        if (abs((float) $ov - (float) $nv) < 0.01)
                            continue;
                    } elseif ($ov == $nv) {
                        continue;
                    }

                    // Ignore empty string vs null
                    if (empty($ov) && empty($nv)) {
                        continue;
                    }

                    // Ignore date format differences (e.g. Y-m-d vs Y-m-d H:i:s)
                    if (strtotime($ov) && strtotime($nv)) {
                        if (date('Y-m-d', strtotime($ov)) == date('Y-m-d', strtotime($nv))) {
                            continue;
                        }
                    }

                    $updates[$key] = $nv;
                    $oldValues[$key] = $ov;
                }
            }

            if (!empty($updates)) {
                $this->activityLog->logEstimateUpdated($id, $userId, $oldValues, $updates);
            }
        }

        // AUTO-MARK AS CURRENT ON EDIT
        // If save was successful, ensure this estimate becomes the 'Current' one for the project
        $targetEstimateId = $id ?: $res;
        $targetCustomerId = $data['customer_id'] ?? $oldData['customer_id'] ?? null;

        if ($res && $targetEstimateId && $targetCustomerId) {
            $this->repo->markAsCurrent($targetEstimateId, $targetCustomerId);
        }

        return $res;
    }

    public function getEstimateItems($estimateId)
    {
        return $this->repo->getItems($estimateId);
    }

    public function saveEstimateItems($estimateId, array $items)
    {
        // 1. Fetch current items from DB to identify what to update/delete
        $oldItems = $this->repo->getItems($estimateId);
        $oldItemMap = [];
        foreach ($oldItems as $i) {
            if (isset($i['id']))
                $oldItemMap[$i['id']] = $i;
        }

        $userId = Auth::check() ? Auth::user()->id : 0;
        $fieldsToCompare = ['product_name', 'product_description', 'rate', 'finish', 'area', 'discount', 'category', 'room_name', 'floor', 'scope', 'complimentary_id'];

        // 1. Detect Room changes FIRST
        $oldRooms = array_unique(array_map('trim', array_filter(array_column($oldItems, 'room_name'))));
        $newRooms = array_unique(array_map('trim', array_filter(array_column($items, 'room_name'))));
        $deletedRooms = array_diff($oldRooms, $newRooms);
        $addedRooms = array_diff($newRooms, $oldRooms);

        // Map old items for room grouping when deleted
        $oldItemsByRoom = [];
        foreach ($oldItems as $oItem) {
            $room = trim($oItem['room_name'] ?? 'General');
            $oldItemsByRoom[$room][] = $oItem;
        }

        // Log Room Additions
        foreach ($addedRooms as $room) {
            $this->activityLog->logEstimateUpdated($estimateId, $userId, [], ['room' => $room], "Added room '{$room}'", 'added');
        }

        // 2. Loop through incoming items to Update or Insert
        $processedIds = [];
        $sortOrder = 0;
        // QC Status Logic removed
        $qcResetNeeded = false;

        // Helper to handle key variations
        $getVal = function ($arr, $k) {
            if ($k == 'product_name')
                return $arr['product_name'] ?? $arr['name'] ?? null;
            if ($k == 'product_description')
                return $arr['product_description'] ?? $arr['description'] ?? null;
            if ($k == 'room_name')
                return $arr['room_name'] ?? $arr['roomName'] ?? null;
            if ($k == 'floor')
                return $arr['floor'] ?? $arr['floorName'] ?? null;
            return $arr[$k] ?? null;
        };

        // Check for added rooms
        if (!empty($addedRooms)) {
            $qcResetNeeded = false; // Reset disabled
        }

        foreach ($items as $item) {
            // Skip blank rows – items with no product name should never be persisted
            $productName = trim($item['product_name'] ?? $item['name'] ?? '');
            if (empty($productName)) {
                continue;
            }

            $itemId = $item['id'] ?? null;
            $item['estimate_id'] = $estimateId;
            $item['sort_order'] = $sortOrder++;

            // ... (fuzzy match logic unchanged) ...

            // Fuzzy match with improved resilience (trim + case-insensitive)
            if (!$itemId) {
                // ... (fuzzy match details unchanged) ...
                $pName = trim($getVal($item, 'product_name') ?? '');
                $rName = trim($getVal($item, 'room_name') ?? '');
                $fName = trim($getVal($item, 'floor') ?? '');
                $rate = (float) $getVal($item, 'rate');
                $area = (float) $getVal($item, 'area');

                foreach ($oldItemMap as $oldId => $oItem) {
                    if (isset($processedIds[$oldId]))
                        continue;

                    if (
                        strcasecmp(trim($oItem['product_name'] ?? ''), $pName) === 0 &&
                        strcasecmp(trim($oItem['room_name'] ?? ''), $rName) === 0 &&
                        strcasecmp(trim($oItem['floor'] ?? ''), $fName) === 0 &&
                        abs((float) ($oItem['rate'] ?? 0) - $rate) < 0.01 &&
                        abs((float) ($oItem['area'] ?? 0) - $area) < 0.01
                    ) {
                        $itemId = $oldId;
                        $item['id'] = $itemId;
                        break;
                    }
                }
            }

            if ($itemId && isset($oldItemMap[$itemId])) {
                // --- UPDATE EXISTING ITEM ---
                $oItem = $oldItemMap[$itemId];
                $diff = [];
                $oldValues = [];
                $newValues = [];

                foreach ($fieldsToCompare as $f) {
                    $ov = $oItem[$f] ?? null;
                    $nv = $getVal($item, $f);

                    if ($nv === null) {
                        $exists = array_key_exists($f, $item) ||
                            ($f == 'product_name' && array_key_exists('name', $item)) ||
                            ($f == 'product_description' && array_key_exists('description', $item)) ||
                            ($f == 'room_name' && array_key_exists('roomName', $item)) ||
                            ($f == 'floor' && array_key_exists('floorName', $item));
                        if (!$exists)
                            continue;
                    }

                    if (is_numeric($ov) && is_numeric($nv)) {
                        if (abs((float) $ov - (float) $nv) > 0.001) {
                            $oldValues[$f] = $ov;
                            $newValues[$f] = $nv;
                            $diff[$f] = true;
                        }
                    } else {
                        $sov = trim((string) $ov);
                        $snv = trim((string) $nv);
                        if ($sov !== $snv && !(empty($sov) && empty($snv))) {
                            $oldValues[$f] = $ov;
                            $newValues[$f] = $nv;
                            $diff[$f] = true;
                        }
                    }
                }
                // Copy-paste diff logic end



                $this->repo->saveItem($item);

                if (!empty($diff)) {
                    $name = $getVal($item, 'product_name') ?? $oItem['product_name'] ?? 'Item';
                    $this->activityLog->logEstimateUpdated($estimateId, $userId, $oldValues, $newValues, "Updated item '{$name}'");
                    $qcResetNeeded = true;
                }
                $processedIds[$itemId] = true;
            } else {
                // --- INSERT NEW ITEM ---
                unset($item['id']);
                $newId = $this->repo->saveItem($item);
                $qcResetNeeded = false;
                if ($estimateId && !empty($oldItemMap)) {
                    $name = $getVal($item, 'product_name') ?? 'New Item';
                    $this->activityLog->logEstimateUpdated($estimateId, $userId, [], $item, "Added item '{$name}'", 'added');
                }
            }
        }

        // 3. DELETE remaining items
        foreach ($oldItemMap as $id => $oItem) {
            if (!isset($processedIds[$id])) {
                $this->repo->deleteItem($id);
                $qcResetNeeded = false;
                $room = trim($oItem['room_name'] ?? 'General');
                if ($estimateId && !in_array($room, $deletedRooms)) {
                    $this->activityLog->logEstimateUpdated($estimateId, $userId, $oItem, [], "Deleted item '{$oItem['product_name']}'", 'deleted');
                }
            }
        }

        // Log Room Deletions (with grouped item summary)
        foreach ($deletedRooms as $room) {
            $itemsInRoom = $oldItemsByRoom[$room] ?? [];
            $itemNames = array_map(fn($i) => $i['product_name'], $itemsInRoom);
            $oldVal = ['room' => $room];
            if (!empty($itemNames))
                $oldVal['products_removed'] = implode(', ', $itemNames);
            $this->activityLog->logEstimateUpdated($estimateId, $userId, $oldVal, [], "Deleted room '{$room}'", 'deleted');
            $qcResetNeeded = false;
        }

        // Logic related to QC reset removed.

        return $this->recalculateEstimateTotal($estimateId);
    }

    public function recalculateEstimateTotal($estimateId, $isAdminOverride = null)
    {
        if ($isAdminOverride === null) {
            $userRole = $_SESSION['user_role'] ?? Auth::role() ?? '';
            $isAdminOverride = in_array($userRole, ['Superadmin', 'Admin']) || 
                               (class_exists('PermissionService') && PermissionService::hasAction('admin'));
        }
        $items = $this->repo->getItems($estimateId);
        $baseTotal = 0;
        foreach ($items as $item) {
            $scope = $item['scope'] ?? 'normal';
            $isComp = (strtolower($item['category'] ?? '') === 'complimentary');
            if ($scope === 'normal' && !$isComp) {
                $baseTotal += (float) $item['offer_price'];
            }
        }

        $stmt = $this->repo->getDb()->prepare("SELECT e.*, p.created_at as project_created_at FROM estimates e JOIN projects p ON p.id = e.customer_id WHERE e.id = ?");
        $stmt->execute([$estimateId]);
        $est = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$est)
            return false;

        // Business Rule: Strict Discount Compliance
        // If the project value is below the ₹6,00,000 "mark", ALL tactical discounts must be 0.
        $markValue = 600000;

        $additionalDiscountInput = (float) ($est['additional_discount'] ?? 0);
        $additional = $additionalDiscountInput;
        $special = (float) ($est['special_discount'] ?? 0);
        $branch = (float) ($est['branch_additional_discount'] ?? 0);
        $rm = (float) ($est['rm_additional_discount'] ?? 0);
        $festive = (float) ($est['festive_discount'] ?? 0);

        $isDiscountLocked = (bool) ($est['is_discount_locked'] ?? false);
        $isAddLocked = (bool) ($est['is_additional_discount_locked'] ?? false);
        $isSpecLocked = (bool) ($est['is_special_discount_locked'] ?? false);
        $isFestLocked = (bool) ($est['is_festive_discount_locked'] ?? false);

        if (!$isDiscountLocked) {
            // Business Rule: Strict Discount Compliance
            if ($baseTotal < $markValue && !$isAdminOverride) {
                if (!$isAddLocked) {
                    $additional = 0;
                    $branch = 0;
                    $rm = 0;
                }
                if (!$isSpecLocked) $special = 0;
                if (!$isFestLocked) $festive = 0;
            } elseif ($baseTotal >= $markValue && !$isAdminOverride) {
                // Apply a default of at least 5% Additional if we're at or above the mark
                if (!$isAddLocked) {
                    if ($additional < 5) {
                        $additional = 5;
                    }

                    // Threshold Checks for "Other Discounts"
                    $branch = min($branch, 2);
                    $rm = min($rm, 3);
                    
                    // Combined Tactical Cap
                    if (($additional + $branch + $rm) > 10) {
                        $totalTactical = $additional + $branch + $rm;
                        $factor = 10 / $totalTactical;
                        $additional *= $factor;
                        $branch *= $factor;
                        $rm *= $factor;
                    }
                }

                if (!$isSpecLocked) {
                    $special = min($special, 5);
                }

                // Re-verify: If applying THESE choices pushes the PRE-GST value below the mark, strip them all (unless locked)
                $p1_check = $additional + $branch + $rm;
                $afterP1_check = $baseTotal - ($baseTotal * ($p1_check / 100));
                $afterSpecial_check = $afterP1_check - ($afterP1_check * ($special / 100));
                $preGst_check = $afterSpecial_check - ($afterSpecial_check * ($festive / 100));

                if ($preGst_check < $markValue) {
                    if (!$isAddLocked) {
                        $additional = 0;
                        $branch = 0;
                        $rm = 0;
                    }
                    if (!$isSpecLocked) $special = 0;
                    if (!$isFestLocked) $festive = 0;
                }
            }
        }

        $p1 = $additional + $branch + $rm;
        $afterP1 = $baseTotal - ($baseTotal * ($p1 / 100));
        $afterSpecial = $afterP1 - ($afterP1 * ($special / 100));
        $finalCost = $afterSpecial - ($afterSpecial * ($festive / 100));

        $compStmt = $this->repo->getDb()->prepare("SELECT SUM(c.cash_discount) as total_discount FROM project_complimentaries pc JOIN complimentaries c ON pc.complimentary_id = c.id WHERE pc.estimate_id = ? AND pc.apply_cash_discount = 1");
        $compStmt->execute([$estimateId]);
        $compRes = $compStmt->fetch(PDO::FETCH_ASSOC);
        if ($compRes && $compRes['total_discount'] > 0) {
            $finalCost -= (float) $compRes['total_discount'];
            if ($finalCost < 0)
                $finalCost = 0;
        }

        $newBookingSlab = 25000;
        if ($finalCost >= 2000000)
            $newBookingSlab = 100000;
        elseif ($finalCost >= 1500000)
            $newBookingSlab = 50000;

        $totalWithGST = $finalCost * (1 + ($est['gst_percentage'] ?? 18) / 100);
        $receiptsStmt = $this->repo->getDb()->prepare("SELECT payment_stage, SUM(amount) as paid_total FROM project_receipts WHERE customer_id = ? AND payment_stage IS NOT NULL GROUP BY payment_stage");
        $receiptsStmt->execute([$est['customer_id']]);
        $receipts = $receiptsStmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $stage1Locked = isset($receipts[1]) && $receipts[1] > 0;
        $stage1Amount = $stage1Locked ? (float) $est['booking_amount'] : $newBookingSlab;
        $baseForPercentages = $totalWithGST - $stage1Amount;

        $stages = [
            1 => ['weight' => 0, 'amount' => $stage1Amount, 'fixed' => true],
            2 => ['weight' => 0.10, 'amount' => (float) $est['stage2_amount'], 'fixed' => false],
            3 => ['weight' => 0.25, 'amount' => (float) $est['stage3_amount'], 'fixed' => false],
            4 => ['weight' => 0.25, 'amount' => (float) $est['stage4_amount'], 'fixed' => false],
            5 => ['weight' => 0.40, 'amount' => (float) $est['stage5_amount'], 'fixed' => false]
        ];

        $lockedTotal = 0;
        $unpaidWeights = 0;
        foreach ($stages as $num => $data) {
            if (isset($receipts[$num]) && $receipts[$num] > 0)
                $lockedTotal += $data['amount'];
            else {
                if (!$data['fixed'])
                    $unpaidWeights += $data['weight'];
            }
        }

        if (!$stage1Locked) {
            $remainingToDistribute = $baseForPercentages;
            foreach ($stages as $num => $data)
                if ($num != 1 && isset($receipts[$num]) && $receipts[$num] > 0)
                    $remainingToDistribute -= $data['amount'];
        } else
            $remainingToDistribute = $totalWithGST - $lockedTotal;

        if ($unpaidWeights > 0) {
            foreach ($stages as $num => &$data)
                if (!$data['fixed'] && (!isset($receipts[$num]) || $receipts[$num] <= 0))
                    $data['amount'] = round(($data['weight'] / $unpaidWeights) * $remainingToDistribute, 2);
        }

        $lastUnpaid = null;
        for ($i = 5; $i >= 1; $i--)
            if (!isset($receipts[$i]) || $receipts[$i] <= 0) {
                $lastUnpaid = $i;
                break;
            }
        if ($lastUnpaid) {
            $sum = 0;
            foreach ($stages as $num => $data)
                if ($num != $lastUnpaid)
                    $sum += $data['amount'];
            $stages[$lastUnpaid]['amount'] = round($totalWithGST - $sum, 2);
        }

        // If this is called from an item-update context, we might want to skip header logging
        // to avoid "double" logs (Item Update + Header Update).
        // However, we still save the data.
        return $this->saveEstimate([
            'id' => $estimateId,
            'project_cost' => $finalCost,
            'booking_amount' => $stages[1]['amount'],
            'stage2_amount' => $stages[2]['amount'],
            'stage3_amount' => $stages[3]['amount'],
            'stage4_amount' => $stages[4]['amount'],
            'stage5_amount' => $stages[5]['amount'],
            'additional_discount' => $additional,
            'special_discount' => $special,
            'branch_additional_discount' => $branch,
            'rm_additional_discount' => $rm,
            'festive_discount' => $festive
        ], true); // Set to QUIET by default for auto-recalculations
    }

    public function getComplimentaries(): array
    {
        return $this->masterRepo->getActiveComplimentaries();
    }

    public function getFloorNames($customerId)
    {
        return $this->repo->getFloorNames($customerId);
    }
    public function getBranchesByCity($cityId)
    {
        return $this->masterRepo->getBranchesByCity($cityId);
    }

    public function saveEstimateItem(array $data)
    {
        $res = $this->repo->saveItem($data);
        if ($res && isset($data['estimate_id']))
            $this->recalculateEstimateTotal($data['estimate_id']);
        return $res;
    }

    public function getGroupId($cityId, $createdDate)
    {
        $stmt = $this->masterRepo->getDb()->prepare("SELECT group_no FROM group_types WHERE ? >= from_date AND (to_date IS NULL OR ? <= to_date) AND city_id = ? LIMIT 1");
        $stmt->execute([$createdDate, $createdDate, $cityId]);
        return $stmt->fetchColumn();
    }

    public function getUserBranches($slug)
    {
        return $this->permRepo->getUserBranches($slug);
    }
    public function getUserCities($slug)
    {
        return $this->permRepo->getUserCities($slug);
    }

    public function duplicateEstimate($estimateId, $newName = null)
    {
        $estimate = $this->repo->getEstimateById($estimateId);
        if (!$estimate)
            return false;
        
        $items = $this->repo->getItems($estimateId);
        unset($estimate['id']);
        if ($newName) {
            $estimate['estimate_label'] = $newName;
            $estimate['quote_reference'] = $newName; // Keep as fallback/ref
        }
        $estimate['status'] = 'active';
        $estimate['is_locked'] = 0; // Duplicates are unlocked by default
        $estimate['estimate_type'] = null; // Duplicates are not milestones by default
        $estimate['token'] = bin2hex(random_bytes(16));
        $estimate['created_at'] = date('Y-m-d H:i:s');
        $estimate['updated_at'] = date('Y-m-d H:i:s');

        // Reset all tactical discounts - they will be auto-recalculated
        $estimate['special_discount'] = 0;
        $estimate['rm_additional_discount'] = 0;
        $estimate['branch_additional_discount'] = 0;
        $estimate['festive_discount'] = 0;
        $estimate['additional_discount'] = 0;
        $estimate['project_cost'] = 0;

        $newId = $this->repo->saveEstimate($estimate);
        if (!$newId)
            return false;

        foreach ($items as $item) {
            unset($item['id']);
            $item['estimate_id'] = $newId;
            $this->repo->saveItem($item);
        }

        // Delete any copied complimentaries and recalculate totals from scratch
        $this->repo->getDb()->prepare("DELETE FROM project_complimentaries WHERE estimate_id = ?")->execute([$newId]);
        $this->recalculateEstimateTotal($newId);

        return $newId;
    }

    public function importEstimate($sourceId, $targetProjectId, $newLabel)
    {
        $source = $this->repo->getEstimateById($sourceId);
        if (!$source) return false;

        $items = $this->repo->getItems($sourceId);
        
        // Prepare new estimate data
        unset($source['id']);
        $source['customer_id'] = $targetProjectId;
        $source['estimate_label'] = $newLabel;
        $source['quote_reference'] = 'IMP-' . date('ymd') . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        $source['status'] = 'active';
        $source['is_locked'] = 0;
        $source['estimate_type'] = null;
        $source['token'] = bin2hex(random_bytes(16));
        $source['created_at'] = date('Y-m-d H:i:s');
        $source['updated_at'] = date('Y-m-d H:i:s');

        // Reset values to be recalculated
        $source['special_discount'] = 0;
        $source['rm_additional_discount'] = 0;
        $source['branch_additional_discount'] = 0;
        $source['festive_discount'] = 0;
        $source['additional_discount'] = 0;
        $source['project_cost'] = 0;

        $newId = $this->repo->saveEstimate($source);
        if (!$newId) return false;

        foreach ($items as $item) {
            unset($item['id']);
            $item['estimate_id'] = $newId;
            $this->repo->saveItem($item);
        }

        // Ensure we recalculate to match the target project's context if needed
        $this->recalculateEstimateTotal($newId);
        
        return $newId;
    }
    public function duplicateAsOption($sourceId)
    {
        $source = $this->repo->getEstimateById($sourceId);
        if (!$source)
            return false;

        $items = $this->repo->getItems($sourceId);

        $newEstimate = $source;
        unset($newEstimate['id'], $newEstimate['token'], $newEstimate['created_at'], $newEstimate['updated_at']);

        $newEstimate['status'] = 'active';
        $newEstimate['is_option'] = 1;
        $newEstimate['source_reference'] = $source['quote_reference'];
        $newEstimate['created_at'] = date('Y-m-d H:i:s');
        $newEstimate['is_current'] = 0;
        $newEstimate['is_locked'] = 0;

        // Reset all tactical discounts - will be recalculated from item values
        $newEstimate['special_discount'] = 0;
        $newEstimate['rm_additional_discount'] = 0;
        $newEstimate['branch_additional_discount'] = 0;
        $newEstimate['festive_discount'] = 0;
        $newEstimate['additional_discount'] = 0;
        $newEstimate['project_cost'] = 0;

        $newId = $this->repo->saveEstimate($newEstimate);

        if ($newId) {
            foreach ($items as $item) {
                unset($item['id']);
                $item['estimate_id'] = $newId;
                $this->repo->saveItem($item);
            }

            // Remove any complimentaries copied over and recalculate from scratch
            $this->repo->getDb()->prepare("DELETE FROM project_complimentaries WHERE estimate_id = ?")->execute([$newId]);
            $this->recalculateEstimateTotal($newId);

            return $newId;
        }
        return false;
    }
    public function updateQCStatus($id, $status)
    {
        return $this->repo->update('estimates', [
            'qc_status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ], $id);
    }
    /**
     * Toggle estimate hold status.
     * @param int|string $id Estimate ID
     * @param bool $isHold True to put on hold, false to reactivate
     * @return bool
     */
    public function toggleHold($id, $isHold)
    {
        $estimate = $this->repo->getEstimateById($id);
        if (!$estimate) return false;

        $userId = Auth::user()->id ?? 0;
        $currentStatus = $estimate['status'] ?? 'active';

        if ($isHold) {
            // Put on Hold
            if ($currentStatus === 'on_hold') return true;

            $data = [
                'id' => $id,
                'status' => 'on_hold',
                'previous_status' => $currentStatus,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            $res = $this->repo->update('estimates', $data, $id);
            if ($res) {
                $this->activityLog->logEstimateHold($id, $userId, $currentStatus);
            }
            return $res;
        } else {
            // Reactivate
            if ($currentStatus !== 'on_hold') return true;

            $targetStatus = $estimate['previous_status'] ?: 'active';
            $data = [
                'id' => $id,
                'status' => $targetStatus,
                'previous_status' => null,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            $res = $this->repo->update('estimates', $data, $id);
            if ($res) {
                $this->activityLog->logEstimateReactivated($id, $userId, $targetStatus);
            }
            return $res;
        }
    }
}
