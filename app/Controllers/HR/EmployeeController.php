<?php

class EmployeeController extends BaseController
{
    private EmployeeService $service;

    public function __construct(EmployeeService $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        AuthMiddleware::check();
        $data = $this->service->getFormDependencies();
        $this->render('employee.index', $data);
    }

    public function apiEmployees()
    {
        AuthMiddleware::check();
        $result = $this->service->datatable($this->query());

        // Convert raw rows into HTML using the partial
        $result['rows'] = renderView('employee.partials.table-rows', [
            'rows' => $result['rows'],
            'offset' => $result['offset']
        ]);

        $this->jsonResponse($result);
    }

    public function create()
    {
        AuthMiddleware::check();
        $data = $this->service->getFormDependencies();
        $this->render('employee.create', $data);
    }

    public function store()
    {
        AuthMiddleware::check();

        try {
            $this->service->register($this->request());
            redirectWithFlash('success', 'Employee registered successfully', BASE_PATH . '/employees/create');
        } catch (Exception $e) {
            redirectWithFlash('error', $e->getMessage(), BASE_PATH . '/employees/create');
        }
    }

    public function statusUpdate()
    {
        AuthMiddleware::check();
        $data = json_decode(file_get_contents('php://input'), true);

        try {
            $this->service->statusUpdate($data['id'], $data['status']);
            $this->jsonResponse(['success' => true, 'message' => 'Employee status updated']);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function view($id)
    {
        AuthMiddleware::check();
        // PermissionService::hasPage('employee');

        $employee = $this->service->getById($id);
        $this->render('employee.view', ['employee' => $employee]);
    }
}
