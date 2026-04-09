<?php
class RequestController
{
    private RequestService $service;

    public function __construct(RequestService $service)
    {
        $this->service = $service;
    }

    public function saveRaiseRequest()
    {
        AuthMiddleware::check();
        $res = $this->service->saveRaiseRequest($_POST);
        header('Content-Type: application/json');
        echo json_encode(['success' => (bool) $res]);
        exit;
    }

    public function requests()
    {
        AuthMiddleware::check();
        $status = $_GET['status'] ?? 'pending';
        $viewType = $_GET['view'] ?? 'received'; // 'received' or 'raised'

        $cityIds = [];
        $employeeId = Auth::user()->employee_id;
        $isSuperadmin = PermissionService::hasAction('admin') || strtolower(Auth::role() ?? '') === 'superadmin';
        $hasApproveAll = PermissionService::hasAction('special_requests_approve');
        $hasBHOnly     = PermissionService::hasAction('special_requests_bh_view');

        if (!$isSuperadmin) {
            $permissionToUse = $hasApproveAll ? 'special_requests_approve' : ($hasBHOnly ? 'special_requests_bh_view' : null);
            if ($permissionToUse) {
                $userCities = $this->service->getUserCities($permissionToUse);
                if (!empty($userCities)) {
                    $cityIds = array_column($userCities, 'city_id');
                }
            }
        }

        $filters = [
            'search' => $_GET['search'] ?? '',
            'branch_id' => $_GET['branch_id'] ?? '',
            'city_id' => $_GET['city_id'] ?? ''
        ];

        // Apply BH Only constraint if they don't have approve-all power
        if (!$isSuperadmin && !$hasApproveAll && $hasBHOnly) {
            $filters['request_type'] = 'branch_additional_discount';
        }

        $requests = $this->service->getRequests($status, $cityIds, $employeeId, $isSuperadmin, $filters);
        $complimentaries = $this->service->getComplimentaries();
        
        $masterRepo = new MasterRepository();
        $cities = $masterRepo->getCities();
        
        // Show filtered branches if city is selected
        if (!empty($filters['city_id'])) {
            $branches = $masterRepo->getBranchesByCity($filters['city_id']);
        } else {
            $branches = $masterRepo->getBranches();
        }

        view('sales.requests', [
            'requests' => $requests,
            'status' => $status,
            'viewType' => $viewType,
            'title' => ucfirst($status) . ' Requests',
            'employeeId' => $employeeId,
            'isSuperadmin' => $isSuperadmin,
            'complimentaries' => $complimentaries,
            'branches' => $branches,
            'cities' => $cities,
            'filters' => $filters
        ], 'app');
    }

    public function updateRequestStatus()
    {
        AuthMiddleware::check();
        $id = $_POST['id'] ?? null;
        $status = $_POST['status'] ?? null;
        $approvedBy = Auth::user()->employee_id;

        $permission = ($status === 'approved') ? 'special_requests_approve' : 'special_requests_reject';
        if (!PermissionMiddleware::hasAction($permission) && strtolower(Auth::role() ?? '') !== 'superadmin') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => "You do not have permission to $status requests"]);
            exit;
        }

        $res = $this->service->updateRequestStatus($id, $status, $approvedBy, $_POST);
        header('Content-Type: application/json');
        echo json_encode(['success' => (bool) $res]);
        exit;
    }

    public function updateRequest()
    {
        AuthMiddleware::check();
        $id = $_POST['request_id'] ?? null;
        $res = $this->service->updateRequest($id, $_POST);
        header('Content-Type: application/json');
        echo json_encode(['success' => (bool) $res]);
        exit;
    }
    public function deleteRequest()
    {
        AuthMiddleware::check();
        $id = $_POST['id'] ?? null;
        $res = $this->service->deleteRequest($id);
        header('Content-Type: application/json');
        echo json_encode(['success' => (bool) $res]);
        exit;
    }

    public function getProjectComplimentaries()
    {
        header('Content-Type: application/json');
        AuthMiddleware::check();
        $customerId = $_GET['customer_id'] ?? null;
        if (!$customerId) {
            echo json_encode(['success' => false, 'message' => 'Missing customer ID']);
            exit;
        }
        $ids = $this->service->getProjectComplimentaryIds($customerId);
        echo json_encode(['success' => true, 'ids' => $ids]);
        exit;
    }
    public function getProjectComplimentariesDetailed()
    {
        header('Content-Type: application/json');
        AuthMiddleware::check();
        $customerId = $_GET['customer_id'] ?? null;
        if (!$customerId) {
            echo json_encode(['success' => false, 'message' => 'Missing customer ID']);
            exit;
        }
        $items = $this->service->getProjectComplimentaryDetails($customerId);
        echo json_encode(['success' => true, 'items' => $items]);
        exit;
    }
}
