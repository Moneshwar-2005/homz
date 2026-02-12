<?php

class SuperAdminPermissionService
{
    private PermissionRepository $repo;
    private EmployeeRepository $employeeRepo;
    private MasterRepository $masterRepo;
    private NotificationService $notifService;

    public function __construct(
        PermissionRepository $repo,
        EmployeeRepository $employeeRepo,
        MasterRepository $masterRepo,
        NotificationService $notifService
    ) {
        $this->repo = $repo;
        $this->employeeRepo = $employeeRepo;
        $this->masterRepo = $masterRepo;
        $this->notifService = $notifService;
    }

    public function getEmployees(): array
    {
        return $this->repo->getActiveEmployeeUsers();
    }

    public function getPagesGrouped(): array
    {
        $pages = $this->repo->getAllPages();
        $grouped = [];
        foreach ($pages as $p)
            $grouped[$p['module']][] = $p;
        return $grouped;
    }

    public function getSubPermissions(): array
    {
        return $this->repo->getSubPermissionsByPage();
    }
    public function getUserPageAssignments(): array
    {
        return $this->repo->getUserPageAssignments();
    }
    public function getUserSubAssignments(): array
    {
        return $this->repo->getUserSubAssignments();
    }
    public function getCities(): array
    {
        return $this->masterRepo->getCities();
    }
    public function getBranches(): array
    {
        return $this->masterRepo->getBranches();
    }
    public function getUserCitiesAssignments(): array
    {
        return $this->repo->getUserCitiesAssignments();
    }
    public function getUserBranchesAssignments(): array
    {
        return $this->repo->getUserBranchesAssignments();
    }

    public function update(array $data): void
    {
        $this->repo->updatePermissions(
            $data['employee_id'],
            $data['assigned_pages'] ?? [],
            $data['assigned_sub_permissions'] ?? [],
            $data['selected_cities'] ?? [],
            $data['selected_branches'] ?? []
        );

        $employee = $this->employeeRepo->getEmployeeById($data['employee_id']);
        $employeeName = $employee ? $employee->full_name : $data['employee_id'];

        $this->notifService->notify(
            $_SESSION['user_id'],
            'System Notification',
            'Permissions have been assigned to ' . $employeeName,
            '/dashboard'
        );

        if ($data['employee_id'] != $_SESSION['user_id']) {
            $this->notifService->notify(
                $data['employee_id'],
                'Permissions Updated',
                'Your system permissions have been updated by Administrator.',
                '/dashboard'
            );
        }
    }
}
