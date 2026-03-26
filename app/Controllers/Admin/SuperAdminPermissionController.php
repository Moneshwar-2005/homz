<?php

class SuperAdminPermissionController extends BaseController
{
    private SuperAdminPermissionService $service;

    public function __construct(SuperAdminPermissionService $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('assign_permissions');
        $_SESSION['active_module'] = 'superadmin';

        $this->render('superadmin/assign_permissions', [
            'employees' => $this->service->getEmployees(),
            'pagesByModule' => $this->service->getPagesGrouped(),
            'subPermissions' => $this->service->getSubPermissions(),
            'userPages' => $this->service->getUserPageAssignments(),
            'userSubs' => $this->service->getUserSubAssignments(),
            'cities' => $this->service->getCities(),
            'branches' => $this->service->getBranches(),
            'userCities' => $this->service->getUserCitiesAssignments(),
            'userBranches' => $this->service->getUserBranchesAssignments(),
        ]);
    }

    public function store()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('assign_permissions');
        $this->service->update($this->request());
        $this->redirect('/superadmin/assign-permissions');
    }
}
