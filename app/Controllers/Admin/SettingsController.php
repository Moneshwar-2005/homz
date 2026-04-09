<?php

class SettingsController extends BaseController
{
    private SettingsService $settingsService;

    public function __construct(SettingsService $settingsService)
    {
        $this->settingsService = $settingsService;
    }

    public function index()
    {
        AuthMiddleware::check();
        // PermissionMiddleware::page('system_settings'); // We'll add this slug to the DB later

        $_SESSION['active_module'] = 'superadmin';

        $settings = $this->settingsService->getAll();
        
        $groups = [
            'Email (SMTP)' => [],
            'General' => []
        ];

        foreach ($settings as $s) {
            if (strpos($s['setting_key'], 'SMTP_') === 0) {
                $groups['Email (SMTP) Spart'][] = $s;
            } else {
                $groups['General'][] = $s;
            }
        }

        $this->render('admin/settings', [
            'groups' => $groups
        ]);
    }

    public function update()
    {
        AuthMiddleware::check();
        
        $data = $this->request();
        $settings = $data['settings'] ?? [];

        foreach ($settings as $key => $value) {
            // Check if this setting was originally encrypted
            // This is a simple way; in a real app you might want more metadata
            if (strpos($key, 'PASS') !== false) {
                $this->settingsService->set($key, $value, true);
            } else {
                $this->settingsService->set($key, $value, false);
            }
        }

        $_SESSION['success_message'] = "Settings updated successfully.";
        $this->redirect('/admin/settings');
    }
}
