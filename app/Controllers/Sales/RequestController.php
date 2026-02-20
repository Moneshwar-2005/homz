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

        $cityIds = [];
        $employeeId = Auth::user()->employee_id;
        $isSuperadmin = Auth::user()->role === 'Superadmin';

        if (!$isSuperadmin) {
            $userCities = $this->service->getUserCities('special_requests_approve');
            if (!empty($userCities)) {
                $cityIds = array_column($userCities, 'city_id');
            }
        }

        $requests = $this->service->getRequests($status, $cityIds, $employeeId, $isSuperadmin);
        view('sales.requests', [
            'requests' => $requests,
            'status' => $status,
            'title' => ucfirst($status) . ' Requests'
        ], 'app');
    }

    public function updateRequestStatus()
    {
        AuthMiddleware::check();
        $id = $_POST['id'] ?? null;
        $status = $_POST['status'] ?? null;

        $permission = ($status === 'approved') ? 'special_requests_approve' : 'special_requests_reject';
        if (!PermissionMiddleware::hasAction($permission)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => "You do not have permission to $status requests"]);
            exit;
        }

        $res = $this->service->updateRequestStatus($id, $status);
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
}
