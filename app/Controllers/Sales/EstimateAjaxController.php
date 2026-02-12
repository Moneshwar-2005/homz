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

        $id = $this->service->saveEstimate($data);
        if ($id) {
            $est = $this->service->getEstimateById($id);

            // Promote Draft to Registered on manual Final Save
            if (($_POST['is_final'] ?? '') === '1' && ($est['status'] ?? '') === 'draft') {
                $this->service->saveEstimate(['id' => $id, 'status' => 'registered']);
                $this->logger->logStatusChanged($id, $_SESSION['user_id'] ?? 0, 'draft', 'registered');
            }

            $customerId = $est['customer_id'] ?? $data['customer_id'] ?? 0;
            if ($customerId) {
                $this->projectService->saveProjectComplimentaries($customerId, $complimentaryIds);
            }
            if (!empty($items)) {
                $this->service->saveEstimateItems($id, $items);
            }
        }

        // Fetch Tokens for redirection
        $projectId = $data['project_id'] ?? $data['customer_id'] ?? null;
        $projectToken = null;
        $estimateToken = null;

        if ($id) {
            $est = $this->service->getEstimateById($id);
            $estimateToken = $est['token'] ?? null;

            if ($projectId) {
                $project = $this->projectService->getProjectById($projectId);
                $projectToken = $project['token'] ?? null;
            }
        }

        header('Content-Type: application/json');
        echo json_encode([
            'success' => (bool) $id,
            'id' => $id,
            'project_token' => $projectToken,
            'estimate_token' => $estimateToken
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
                $this->service->saveEstimate(['id' => $estimateId, $field => $value]);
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

        header('Content-Type: application/json');
        echo json_encode(['status' => $result ? 'success' : 'error', 'id' => $result]);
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

        if (!$discountType || $discountValue === null || !$customerId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Missing fields']);
            exit;
        }

        $estimate = $this->service->getEstimateByCustomerId($customerId);
        if (!$estimate) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Estimate not found']);
            exit;
        }

        $oldValue = $estimate[$discountType] ?? 0;
        $result = $this->service->saveEstimate(['id' => $estimate['id'], $discountType => $discountValue]);
        if ($result) {
            $this->service->recalculateEstimateTotal($estimate['id']);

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
        echo json_encode(['success' => (bool) $result]);
        exit;
    }

    public function updateComplimentaries()
    {
        AuthMiddleware::check();
        $customerId = $_POST['customer_id'] ?? null;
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

        $oldComplimentaries = $this->service->getProjectComplimentaries($customerId);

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

        error_log("Calling saveProjectComplimentaries with: " . print_r($formattedData, true));
        $result = $this->service->saveProjectComplimentaries($customerId, $formattedData);
        error_log("Save result: " . ($result ? 'true' : 'false'));

        // Recalculate estimate total to apply cash discounts
        $estimate = $this->service->getEstimateByCustomerId($customerId);
        if ($estimate) {
            error_log("Recalculating estimate ID: " . $estimate['id']);
            $this->service->recalculateEstimateTotal($estimate['id']);

            // Log activity
            $this->logger->logComplimentariesUpdated(
                $estimate['id'],
                $_SESSION['user_id'] ?? 0,
                ['ids' => $oldComplimentaries],
                ['ids' => $complimentaryIds]
            );
        }

        header('Content-Type: application/json');
        echo json_encode(['success' => (bool) $result]);
        exit;
    }
}
