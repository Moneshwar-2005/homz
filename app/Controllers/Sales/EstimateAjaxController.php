<?php

class EstimateAjaxController
{
    private EstimateService $service;
    private ProjectService $projectService;

    public function __construct(EstimateService $service, ProjectService $projectService)
    {
        $this->service = $service;
        $this->projectService = $projectService;
    }

    public function apiEstimates()
    {
        AuthMiddleware::check();
        $result = $this->service->datatable($_GET);
        $result['rows'] = renderView('sales.projects.partials.table-rows', [
            'rows'   => $result['rows'],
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
            $customerId = $est['customer_id'] ?? $data['customer_id'] ?? 0;
            if ($customerId) {
                $this->projectService->saveProjectComplimentaries($customerId, $complimentaryIds);
            }
            if (!empty($items)) {
                $this->service->saveEstimateItems($id, $items);
            }
        }
        header('Content-Type: application/json');
        echo json_encode(['success' => (bool)$id, 'id' => $id]);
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

        if ($field === 'num_floors') $field = 'floors';
        if ($field === 'branch') $field = 'branch_id';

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
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Invalid JSON input']);
            exit;
        }
        $result = $this->service->saveEstimateItem($data);
        header('Content-Type: application/json');
        echo json_encode(['status' => $result ? 'success' : 'error', 'id' => $result]);
        exit;
    }

    public function getAllEstimateItems()
    {
        AuthMiddleware::check();
        $items = $this->service->getEstimateItems($_GET['customer_id'] ?? 0);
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

        $result = $this->service->saveEstimate(['id' => $estimate['id'], $discountType => $discountValue]);
        if ($result) $this->service->recalculateEstimateTotal($estimate['id']);

        header('Content-Type: application/json');
        echo json_encode(['success' => (bool)$result]);
        exit;
    }

    public function updateComplimentaries()
    {
        AuthMiddleware::check();
        $result = $this->service->saveProjectComplimentaries($_POST['customer_id'] ?? null, $_POST['complimentary_ids'] ?? []);
        header('Content-Type: application/json');
        echo json_encode(['success' => (bool)$result]);
        exit;
    }
}
