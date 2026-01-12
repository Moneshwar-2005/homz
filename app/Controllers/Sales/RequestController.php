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
        echo json_encode(['success' => (bool)$res]);
        exit;
    }

    public function requests()
    {
        AuthMiddleware::check();
        $requests = $this->service->getPendingRequests();
        view('sales.requests', [
            'requests' => $requests,
            'title'    => 'Pending Requests'
        ], 'app');
    }

    public function updateRequestStatus()
    {
        AuthMiddleware::check();
        $id = $_POST['id'] ?? null;
        $status = $_POST['status'] ?? null;
        $res = $this->service->updateRequestStatus($id, $status);
        header('Content-Type: application/json');
        echo json_encode(['success' => (bool)$res]);
        exit;
    }

    public function updateRequest()
    {
        AuthMiddleware::check();
        $id = $_POST['request_id'] ?? null;
        $res = $this->service->updateRequest($id, $_POST);
        header('Content-Type: application/json');
        echo json_encode(['success' => (bool)$res]);
        exit;
    }
}
