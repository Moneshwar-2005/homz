<?php

class SuperAdminManagePermissionController extends BaseController
{
    private SuperAdminManagePermissionService $service;

    public function __construct(SuperAdminManagePermissionService $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('manage_permissions');
        $_SESSION['active_module'] = 'superadmin';

        $this->render('superadmin/manage_permissions', [
            'groupedPages' => $this->service->getGroupedPages(),
            'icons' => $this->service->getIcons(),
            'modules' => $this->service->getModules()
        ]);
    }

    public function pageAction()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('manage_permissions');
        $this->service->handlePage($this->request());
        $this->redirect('/superadmin/manage-permissions');
    }

    public function subAction()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('manage_permissions');
        $this->service->handleSubPermission($this->request());
        $this->redirect('/superadmin/manage-permissions');
    }
}
