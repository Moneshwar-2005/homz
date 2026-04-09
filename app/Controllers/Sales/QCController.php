<?php

class QCController
{
    private QCService $service;
    private ProjectService $projService;

    public function __construct(QCService $service, ProjectService $projService)
    {
        $this->service = $service;
        $this->projService = $projService;
    }

    public function sendToQC()
    {
        AuthMiddleware::check();
        if (!PermissionMiddleware::hasAction('qc_submit') && !PermissionMiddleware::hasAction('project_edit')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }

        $projectId = $_POST['project_id'] ?? null;
        if (!$projectId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Project ID is required']);
            exit;
        }

        $res = $this->service->sendToProjectQC($projectId, $_SESSION['user_employee_id']);

        header('Content-Type: application/json');
        echo json_encode(['success' => (bool) $res]);
        exit;
    }

    public function assignQC()
    {
        AuthMiddleware::check();
        PermissionMiddleware::action('project_team_assign');

        $projectId = $_POST['project_id'] ?? null;
        $assigneeId = $_POST['assignee_id'] ?? null;

        if (!$projectId || !$assigneeId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Project and Assignee are required']);
            exit;
        }

        $assignedBy = $_SESSION['user_employee_id'];
        $res = $this->service->assignQC($projectId, $assigneeId, $assignedBy);

        header('Content-Type: application/json');
        echo json_encode(['success' => (bool) $res]);
        exit;
    }

    public function submitToHead()
    {
        AuthMiddleware::check();
        if (!PermissionMiddleware::hasAction('qc_review')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized. Missing qc_review permission.']);
            exit;
        }

        $projectId = $_POST['project_id'] ?? null;
        $remarks = $_POST['remarks'] ?? '';

        if (!$projectId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Project ID is required']);
            exit;
        }

        $res = $this->service->submitToHead($projectId, $remarks);

        header('Content-Type: application/json');
        echo json_encode(['success' => (bool) $res]);
        exit;
    }

    public function verifyProject()
    {
        AuthMiddleware::check();
        if (!PermissionMiddleware::hasAction('qc_verify')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized. Missing qc_verify permission.']);
            exit;
        }

        $projectId = $_POST['project_id'] ?? null;
        if (!$projectId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Project ID is required']);
            exit;
        }

        $res = $this->service->verifyProject($projectId, $_SESSION['user_employee_id']);

        header('Content-Type: application/json');
        echo json_encode(['success' => (bool) $res]);
        exit;
    }

    public function sendBackToDesigner()
    {
        AuthMiddleware::check();
        if (!PermissionMiddleware::hasAction('qc_send_back')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized. Missing qc_send_back permission.']);
            exit;
        }

        $projectId = $_POST['project_id'] ?? null;
        $remarks = $_POST['remarks'] ?? '';

        if (!$projectId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Project ID is required']);
            exit;
        }

        $res = $this->service->sendBack($projectId, $remarks);

        header('Content-Type: application/json');
        echo json_encode(['success' => (bool) $res]);
        exit;
    }
}
