<?php

class EstimateAjaxController
{
    private EstimateService $service;
    private ProjectService $projectService;
    private EstimateActivityLogService $logger;

    public function __construct(EstimateService $service, ProjectService $projectService, EstimateActivityLogService $logger)
    {
        $this->service = $service;
        $this->projectService = $projectService;
        $this->logger = $logger;
    }

    public function apiEstimates()
    {
        AuthMiddleware::check();
        $result = $this->service->datatable($_GET);
        $result['rows'] = renderView('sales.projects.partials.table-rows', [
            'rows' => $result['rows'],
            'offset' => $result['offset']
        ]);
        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    }



    public function saveEstimate()
    {
        AuthMiddleware::check();
        $data = $_POST;
        $itemsJson = $_POST['items_json'] ?? '[]';
        $items = json_decode($itemsJson, true) ?: [];
        $complimentaryIds = $_POST['complimentary_ids'] ?? [];
        $estimateId = $data['estimate_id'] ?? null;

        // Capture TRULY OLD total at the very beginning
        $oldTotal = 0;
        $oldEstimate = null;
        if ($estimateId) {
            $oldEstimate = $this->service->getEstimateById($estimateId);
            $oldTotal = (float) ($oldEstimate['project_cost'] ?? 0);
        }

        $id = $this->service->saveEstimate($data);
        if ($id) {
            $est = $this->service->getEstimateById($id);

            $customerId = $est['customer_id'] ?? $data['customer_id'] ?? $data['project_id'] ?? 0;
            // Only save complimentaries if explicitly provided (not on auto-save/refresh)
            if ($customerId && isset($_POST['complimentary_ids'])) {
                $this->projectService->saveProjectComplimentaries($customerId, $complimentaryIds, $id);
            }
            if (!empty($items)) {
                $this->service->saveEstimateItems($id, $items);
            }
        }

        // Fetch Tokens for redirection
        $projectId = $data['project_id'] ?? $data['customer_id'] ?? null;
        $projectToken = null;
        $estimateToken = null;
        $projectComplimentariesDetails = [];

        // Capture old total moved to top
        // ... (removed from here)

        if ($id) {
            $userRole = $_SESSION['user_role'] ?? Auth::role() ?? '';
            $isAdminOverride = in_array($userRole, ['Superadmin', 'Admin']) || (class_exists('PermissionService') && PermissionService::hasAction('admin'));
            $this->service->recalculateEstimateTotal($id, $isAdminOverride);
            $est = $this->service->getEstimateById($id);
            $estimateToken = $est['token'] ?? null;

            if ($projectId) {
                $project = $this->projectService->getProjectById($projectId);
                $projectToken = $project['token'] ?? null;


                // Auto-recalculate complimentaries whenever items or discounts change
                // (not being explicitly set via complimentary modal)
                if (!isset($_POST['complimentary_ids']) && $customerId) {
                    // Get new total after recalculation
                    $newTotal = (float) ($est['project_cost'] ?? 0);

                    // Check if items were modified OR any discount changed
                    $itemsModified = !empty($items);

                    $d1 = abs((float) ($_POST['additional_discount'] ?? 0) - (float) ($oldEstimate['additional_discount'] ?? 0)) > 0.01;
                    $d2 = abs((float) ($_POST['special_discount'] ?? 0) - (float) ($oldEstimate['special_discount'] ?? 0)) > 0.01;
                    $d3 = abs((float) ($_POST['branch_additional_discount'] ?? 0) - (float) ($oldEstimate['branch_additional_discount'] ?? 0)) > 0.01;
                    $d4 = abs((float) ($_POST['rm_additional_discount'] ?? 0) - (float) ($oldEstimate['rm_additional_discount'] ?? 0)) > 0.01;
                    $d5 = abs((float) ($_POST['festive_discount'] ?? 0) - (float) ($oldEstimate['festive_discount'] ?? 0)) > 0.01;

                    $discountChanged = ($d1 || $d2 || $d3 || $d4 || $d5);

                    error_log("Complimentary Auto-Update Check:");
                    error_log("  Old Total: " . $oldTotal);
                    error_log("  New Total: " . $newTotal);
                    error_log("  Items Modified: " . ($itemsModified ? 'Yes' : 'No'));
                    error_log("  Discount Changed: " . ($discountChanged ? 'Yes' : 'No'));
                    error_log("  Will Update: " . (($itemsModified || $discountChanged) ? 'YES' : 'NO'));

                    // Recalculate complimentaries on any item or discount change
                    if ($itemsModified || $discountChanged || ($_POST['is_final'] ?? '') === '1') {
                        error_log("AUTO-UPDATING COMPLIMENTARIES for customer $customerId with total $newTotal");

                        // Auto-select complimentaries based on new value thresholds
                        $this->autoUpdateComplimentaries($customerId, $newTotal, $id, $oldTotal);

                        // Recalculate total again after resetting discount
                        $this->service->recalculateEstimateTotal($id, $isAdminOverride);
                        $est = $this->service->getEstimateById($id);
                    }
                }

                // Fetch updated complimentaries for frontend
                $projectComplimentariesDetails = $this->projectService->getProjectComplimentaryDetails($projectId);
            }
        }

        header('Content-Type: application/json');
        echo json_encode([
            'success' => (bool) $id,
            'id' => $id,
            'project_token' => $projectToken,
            'estimate_token' => $estimateToken,
            'estimate' => $est ?? null,
            'items' => $this->service->getEstimateItems($id),
            'projectComplimentariesDetails' => $projectComplimentariesDetails
        ]);
        exit;
    }

    public function autoSave()
    {
        AuthMiddleware::check();
        $estimateId = $_POST['estimate_id'] ?? null;
        $field = $_POST['field'] ?? '';
        $value = $_POST['value'] ?? '';

        if (!$field) {
            echo json_encode(['status' => 'error', 'message' => 'Field missing']);
            exit;
        }

        $customerId = null;
        if ($estimateId) {
            $est = $this->service->getEstimateById($estimateId);
            $customerId = $est['customer_id'] ?? null;
        }

        $projectFields = ['name', 'phone', 'email', 'project_name', 'bhk_type', 'city', 'branch', 'floors'];
        $estimateFields = ['proposal_date', 'expiry_date', 'gst_percentage'];

        if ($field === 'num_floors')
            $field = 'floors';
        if ($field === 'branch')
            $field = 'branch_id';

        $response = ['status' => 'success'];

        if (in_array($field, $projectFields) || $field === 'name') {
            $data = $customerId ? ['id' => $customerId] : [];
            $data[$field] = $value;
            if ($customerId || $field === 'name') {
                $res = $this->projectService->saveProject($data);
                if (is_array($res) && isset($res['id'])) {
                    $customerId = $res['id'];
                    if (!$estimateId) {
                        $estId = $this->service->saveEstimate(['customer_id' => $customerId]);
                        $response['estimate_id'] = $estId;
                    }
                }
            }
        } elseif (in_array($field, $estimateFields)) {
            if ($estimateId) {
                $userRole = $_SESSION['user_role'] ?? Auth::role() ?? '';
            $isAdminOverride = in_array($userRole, ['Superadmin', 'Admin']) || (class_exists('PermissionService') && PermissionService::hasAction('admin'));
                $this->service->saveEstimate(['id' => $estimateId, $field => $value]);
                $this->service->recalculateEstimateTotal($estimateId, $isAdminOverride);
                $response['estimate'] = $this->service->getEstimateById($estimateId);
                $this->logger->logEstimateUpdated($estimateId, $_SESSION['user_id'] ?? 0, [], [$field => $value], "Updated " . ucwords(str_replace('_', ' ', $field)));
            }
        }

        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }

    public function getBranches()
    {
        AuthMiddleware::check();
        $cityId = $_GET['city_id'] ?? null;
        $branches = $cityId ? $this->service->getBranchesByCity($cityId) : $this->service->getFormDependencies()['branches'];
        header('Content-Type: application/json');
        echo json_encode($branches);
        exit;
    }

    public function fetchGroupId()
    {
        AuthMiddleware::check();
        $data = json_decode(file_get_contents('php://input'), true);

        $groupId = null;
        $projectId = $data['project_id'] ?? null;

        if ($projectId) {
            $project = $this->projectService->getProjectById($projectId);
            if ($project && !empty($project['price_group_id'])) {
                $groupId = $project['price_group_id'];
            }
        }

        if (!$groupId) {
            $groupId = $this->service->getGroupId($data['city_id'] ?? null, $data['created_date'] ?? date('Y-m-d'));
        }

        header('Content-Type: application/json');
        echo json_encode(['group_id' => $groupId]);
        exit;
    }

    public function saveEstimateProduct()
    {
        AuthMiddleware::check();
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        if (!$data) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Invalid JSON input']);
            exit;
        }

        $estimateId = $data['estimate_id'] ?? null;
        $itemId = $data['id'] ?? null;
        $oldItem = null;

        if ($itemId && $estimateId) {
            try {
                $allItems = $this->service->getEstimateItems($estimateId);
                foreach ($allItems as $item) {
                    if (($item['id'] ?? 0) == $itemId) {
                        $oldItem = $item;
                        break;
                    }
                }
            } catch (Exception $e) {
            }
        }

        $result = $this->service->saveEstimateItem($data);

        if ($result && $estimateId) {
            $userId = $_SESSION['user_id'] ?? 0;

            // Helper to handle key variations
            $getVal = function ($arr, $k) {
                if ($k == 'product_name')
                    return $arr['product_name'] ?? $arr['name'] ?? null;
                if ($k == 'product_description')
                    return $arr['product_description'] ?? $arr['description'] ?? null;
                return $arr[$k] ?? null;
            };

            if ($oldItem) {
                $diff = [];
                $oldVals = [];
                $newVals = [];
                $keys = ['product_name', 'product_description', 'rate', 'finish', 'area', 'discount', 'category'];

                foreach ($keys as $k) {
                    $ov = $getVal($oldItem, $k);
                    $nv = $getVal($data, $k);

                    // Skip if value is missing from payload to avoid false 'null' updates
                    if ($nv === null) {
                        $exists = array_key_exists($k, $data);
                        if (!$exists) {
                            if ($k == 'product_name')
                                $exists = array_key_exists('name', $data);
                            elseif ($k == 'product_description')
                                $exists = array_key_exists('description', $data);
                        }
                        if (!$exists)
                            continue;
                    }

                    if ($ov != $nv) {
                        // Ignore empty string vs null
                        if (empty($ov) && empty($nv)) {
                            continue;
                        }
                        // Ignore whitespace differences
                        if (is_string($ov) && is_string($nv) && trim($ov) === trim($nv)) {
                            continue;
                        }
                        // Numeric check
                        if (is_numeric($ov) && is_numeric($nv) && abs((float) $ov - (float) $nv) < 0.001)
                            continue;

                        $diff[$k] = true;
                        $oldVals[$k] = $ov;
                        $newVals[$k] = $nv;
                    }
                }

                if (!empty($diff)) {
                    $name = $getVal($data, 'product_name') ?? 'Item';
                    $this->logger->logEstimateUpdated($estimateId, $userId, $oldVals, $newVals, "Updated item '{$name}'");
                }
            } else {
                // Log Addition
                $name = $getVal($data, 'product_name') ?? 'New Item';
                $this->logger->logEstimateUpdated($estimateId, $userId, [], $data, "Added item '{$name}'", 'added');
            }
        }

        if ($estimateId) {
            $userRole = $_SESSION['user_role'] ?? Auth::role() ?? '';
            $isAdminOverride = in_array($userRole, ['Superadmin', 'Admin']) || (class_exists('PermissionService') && PermissionService::hasAction('admin'));
            $this->service->recalculateEstimateTotal($estimateId, $isAdminOverride);
            $freshEst = $this->service->getEstimateById($estimateId);
        }

        header('Content-Type: application/json');
        echo json_encode([
            'status' => $result ? 'success' : 'error',
            'id' => $result,
            'estimate' => $freshEst ?? null
        ]);
        exit;
    }

    public function getAllEstimateItems()
    {
        AuthMiddleware::check();
        // Accept both estimate_id (preferred) and customer_id (legacy) for backwards compatibility
        $estimateId = $_GET['estimate_id'] ?? $_GET['customer_id'] ?? 0;
        $items = $this->service->getEstimateItems($estimateId);
        header('Content-Type: application/json');
        echo json_encode($items);
        exit;
    }

    public function getFloorNames()
    {
        AuthMiddleware::check();
        $floors = $this->service->getFloorNames($_GET['customer_id'] ?? 0);
        header('Content-Type: application/json');
        echo json_encode($floors);
        exit;
    }

    public function updateDiscount()
    {
        AuthMiddleware::check();
        $discountType = $_POST['discount_type'] ?? null;
        $discountValue = $_POST['discount_value'] ?? null;
        $customerId = $_POST['customer_id'] ?? null;

        $estimate = $this->service->getEstimateByCustomerId($customerId);

        if (!$discountType || $discountValue === null || !$customerId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Missing fields']);
            exit;
        }

        if (!$estimate) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Estimate not found']);
            exit;
        }

        if (!empty($estimate['is_discount_locked'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Discounts are locked']);
            exit;
        }

        // Permission mapping for discount types
        $permissionMap = [
            'additional_discount' => 'discount_additional_edit',
            'special_discount'    => 'discount_special_edit',
            'branch_additional_discount' => 'discount_branch_edit',
            'rm_additional_discount'     => 'discount_rm_edit',
            'festive_discount'           => 'discount_festive_edit'
        ];

        $permission = $permissionMap[$discountType] ?? 'admin';
        if (!PermissionMiddleware::hasAction($permission) && !PermissionMiddleware::hasAction('admin')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Permission denied for this discount type']);
            exit;
        }

        $oldValue = $estimate[$discountType] ?? 0;
        $oldTotalValue = (float) ($estimate['project_cost'] ?? 0);

        $userRole = $_SESSION['user_role'] ?? Auth::role() ?? '';
            $isAdminOverride = in_array($userRole, ['Superadmin', 'Admin']) || (class_exists('PermissionService') && PermissionService::hasAction('admin'));
        $result = $this->service->saveEstimate(['id' => $estimate['id'], $discountType => $discountValue]);
        if ($result) {
            $this->service->recalculateEstimateTotal($estimate['id'], $isAdminOverride);

            // Re-fetch to get new total for complimentary check
            $updatedEst = $this->service->getEstimateById($estimate['id']);
            $this->autoUpdateComplimentaries($customerId, (float) ($updatedEst['project_cost'] ?? 0), $estimate['id'], (float) $oldTotalValue);

            // Log activity
            $this->logger->logDiscountChanged(
                $estimate['id'],
                $_SESSION['user_id'] ?? 0,
                ucwords(str_replace('_', ' ', $discountType)),
                (float) $oldValue,
                (float) $discountValue
            );
        }

        header('Content-Type: application/json');
        $finalEst = $result ? $this->service->getEstimateById($estimate['id']) : null;
        echo json_encode([
            'success' => (bool) $result,
            'estimate' => $finalEst,
            'projectComplimentariesDetails' => $result ? $this->projectService->getProjectComplimentaryDetails($customerId) : []
        ]);
        exit;
    }

    public function updateComplimentaries()
    {
        AuthMiddleware::check();
        $customerId = $_POST['customer_id'] ?? null;
        $estimateId = $_POST['estimate_id'] ?? null; // Moved up for tripwire
        $complimentaryIds = $_POST['complimentary_ids'] ?? [];
        $applyCashDiscount = $_POST['apply_cash_discount'] ?? [];

        error_log("=== UPDATE COMPLIMENTARIES ===");
        error_log("customer_id: " . $customerId);
        error_log("complimentary_ids: " . print_r($complimentaryIds, true));
        error_log("apply_cash_discount: " . print_r($applyCashDiscount, true));

        if (!$customerId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Customer ID required']);
            exit;
        }

        $estimate = $estimateId ? $this->service->getEstimateById($estimateId) : $this->service->getEstimateByCustomerId($customerId);
        if ($estimate && !empty($estimate['is_complimentary_locked'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Complimentaries are locked']);
            exit;
        }

        if (!PermissionMiddleware::hasAction('discount_complimentary_edit') && !PermissionMiddleware::hasAction('admin')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Permission denied to edit complimentaries']);
            exit;
        }

        $oldComplimentaries = $this->projectService->getProjectComplimentaries($customerId);

        // Format the data with cash discount flags
        $formattedData = [];
        foreach ($complimentaryIds as $id) {
            $applyCash = isset($applyCashDiscount[$id]) ? 1 : 0;
            $formattedData[] = [
                'complimentary_id' => $id,
                'apply_cash_discount' => $applyCash
            ];
            error_log("Formatted: ID=$id, apply_cash=$applyCash");
        }

        $estimateId = $_POST['estimate_id'] ?? null;
        $userRole = $_SESSION['user_role'] ?? Auth::role() ?? '';
            $isAdminOverride = in_array($userRole, ['Superadmin', 'Admin']) || (class_exists('PermissionService') && PermissionService::hasAction('admin'));
        error_log("Calling saveProjectComplimentaries with: " . print_r($formattedData, true) . ", EstimateID: " . $estimateId);
        $result = $this->projectService->saveProjectComplimentaries($customerId, $formattedData, $estimateId);
        error_log("Save result: " . ($result ? 'true' : 'false'));

        // Recalculate estimate total to apply cash discounts
        if ($estimateId) {
            error_log("Recalculating estimate ID: " . $estimateId);
            $this->service->recalculateEstimateTotal($estimateId, $isAdminOverride);
            $estimate = $this->service->getEstimateById($estimateId);
        } else {
            $estimate = $this->service->getEstimateByCustomerId($customerId);
            if ($estimate) {
                $this->service->recalculateEstimateTotal($estimate['id'], $isAdminOverride);
                $estimate = $this->service->getEstimateById($estimate['id']);
            }
        }

        if ($estimate) {
            $this->logger->logComplimentariesUpdated(
                $estimate['id'],
                $_SESSION['user_id'] ?? 0,
                ['ids' => $oldComplimentaries],
                ['ids' => $complimentaryIds]
            );
        }
        header('Content-Type: application/json');
        echo json_encode([
            'success' => (bool) $result,
            'estimate' => $estimate,
            'projectComplimentariesDetails' => $this->projectService->getProjectComplimentaryDetails($customerId, $estimateId)
        ]);
        exit;
    }

    public function toggleEstimateLock()
    {
        AuthMiddleware::check();
        $estimateId = $_POST['estimate_id'] ?? null;
        $type = $_POST['type'] ?? ''; 
        $locked = (int) ($_POST['locked'] ?? 0);

        $map = [
            'discount' => 'is_discount_locked',
            'complimentary' => 'is_complimentary_locked',
            'additional_discount' => 'is_additional_discount_locked',
            'special_discount' => 'is_special_discount_locked',
            'festive_discount' => 'is_festive_discount_locked'
        ];

        if (!$estimateId || !isset($map[$type])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Invalid input']);
            exit;
        }

        // Permission check for locking
        $permMap = [
            'discount' => 'admin',
            'complimentary' => 'discount_complimentary_edit',
            'additional_discount' => 'discount_additional_edit',
            'special_discount' => 'discount_special_edit',
            'festive_discount' => 'discount_festive_edit'
        ];
        $perm = $permMap[$type] ?? 'admin';
        if (!PermissionMiddleware::hasAction($perm) && !PermissionMiddleware::hasAction('admin')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Permission denied to lock/unlock this field']);
            exit;
        }

        $field = $map[$type];
        $result = $this->service->saveEstimate(['id' => $estimateId, $field => $locked]);

        header('Content-Type: application/json');
        echo json_encode(['success' => (bool) $result, 'estimate' => $this->service->getEstimateById($estimateId)]);
        exit;
    }

    public function toggleComplimentaryLock()
    {
        AuthMiddleware::check();
        $estimateId = $_POST['estimate_id'] ?? null;
        $complimentaryId = $_POST['complimentary_id'] ?? null;
        $locked = (int) ($_POST['locked'] ?? 0);

        if (!$estimateId || !$complimentaryId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Invalid input']);
            exit;
        }

        $db = Database::connect();
        $stmt = $db->prepare("UPDATE project_complimentaries SET is_locked = ? WHERE estimate_id = ? AND complimentary_id = ?");
        $result = $stmt->execute([$locked, $estimateId, $complimentaryId]);

        header('Content-Type: application/json');
        echo json_encode(['success' => (bool) $result]);
        exit;
    }

    private function autoUpdateComplimentaries($customerId, $estimateTotal, $estimateId = null, $oldTotal = null)
    {
        if ($estimateId) {
            $est = $this->service->getEstimateById($estimateId);
            if (!empty($est['is_complimentary_locked'])) {
                error_log("Complimentaries are locked for estimate $estimateId. Skipping auto-update.");
                return;
            }
        }
        $existing = $this->projectService->getProjectComplimentaryDetails($customerId, $estimateId);

        // Value Protection: Only trigger if the project value has actually changed.
        // This ensures the assignment rules are checked whenever items/prices move,
        // but preserves stability on standard refreshes or saves without value changes.
        if ($oldTotal !== null && abs((float) $estimateTotal - (float) $oldTotal) < 0.01 && !empty($existing)) {
            error_log("Project value unchanged. Skipping complimentary update.");
            return;
        }

        $appliedCashDiscount = 0;
        foreach ($existing as $e) {
            if (!empty($e['apply_cash_discount'])) {
                $appliedCashDiscount += (float) ($e['cash_discount'] ?? 0);
            }
        }

        $stableTotal = $estimateTotal + $appliedCashDiscount;
        error_log("Complimentary Recalculation: Threshold Check Total: " . $stableTotal);

        $existingMap = [];
        foreach ($existing as $e) {
            $existingMap[$e['id']] = $e['apply_cash_discount'] ?? 0;
        }

        // Get all active complimentaries
        $allComplimentaries = $this->service->getComplimentaries();

        // Determine which complimentaries to auto-select based on pre-GST value
        $autoSelectedIds = [];

        // Helper to check keywords
        $matches = function ($name, $mustHave, $mustNotHave = []) {
            foreach ($mustHave as $word) {
                if (strpos($name, $word) === false)
                    return false;
            }
            foreach ($mustNotHave as $word) {
                if (strpos($name, $word) !== false)
                    return false;
            }
            return true;
        };

        // Get existing complimentaries for THIS estimate
        // We sum existing cash discounts to check thresholds against PRE-discount total (stability)
        $existing = $this->projectService->getProjectComplimentaryDetails($customerId, $estimateId);
        $existingMap = [];
        $appliedCashDiscount = 0;
        foreach ($existing as $e) {
            $existingMap[$e['id']] = $e['apply_cash_discount'] ?? 0;
            if ($e['apply_cash_discount']) {
                $appliedCashDiscount += (float) ($e['cash_discount'] ?? 0);
            }
        }

        $stableTotal = $estimateTotal + $appliedCashDiscount;
        error_log("Complimentary Logic: Threshold Check Total: " . $stableTotal . " (Base: " . $estimateTotal . " + Discount: " . $appliedCashDiscount . ")");

        foreach ($allComplimentaries as $comp) {
            $name = strtolower($comp['name']);
            $compId = $comp['id'];
            $applyCash = $existingMap[$compId] ?? 0; // Preserve existing choice

            if ($stableTotal >= 1000000) {
                // Slab: ₹10 Lakhs and Above - 2ft Chimney
                if ($matches($name, ['chimney'], [])) {
                    $autoSelectedIds[] = ['complimentary_id' => $compId, 'apply_cash_discount' => $applyCash];
                }
            }
        }

        error_log("Auto-selected complimentaries count: " . count($autoSelectedIds));

        // Only update if there are complimentaries to set
        if (!empty($autoSelectedIds)) {
            error_log("Saving " . count($autoSelectedIds) . " complimentaries for customer $customerId, estimate $estimateId");
            $this->projectService->saveProjectComplimentaries($customerId, $autoSelectedIds, $estimateId);
        } else {
            error_log("Clearing complimentaries for customer $customerId, estimate $estimateId (below threshold or no matches)");
            // Clear complimentaries if below threshold
            $this->projectService->saveProjectComplimentaries($customerId, [], $estimateId);
        }
    }

    private function getSlab($total)
    {
        if ($total >= 2000000)
            return 3; // Slab 3: 20L+
        if ($total >= 1000000)
            return 2; // Slab 2: 10L-20L
        if ($total >= 600000)
            return 1;  // Slab 1: 6L-10L
        return 0; // Slab 0: Below 6L
    }
    public function toggleHold()
    {
        AuthMiddleware::check();
        $estimateId = $_POST['estimate_id'] ?? null;
        $isHold = (int) ($_POST['hold'] ?? 0);

        if (!$estimateId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Estimate ID missing']);
            exit;
        }

        $res = $this->service->toggleHold($estimateId, (bool) $isHold);
        header('Content-Type: application/json');
        echo json_encode(['success' => (bool) $res]);
        exit;
    }
}
