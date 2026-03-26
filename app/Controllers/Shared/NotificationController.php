<?php

class NotificationController extends BaseController
{
    private NotificationService $service;

    public function __construct(NotificationService $service)
    {
        $this->service = $service;
    }

    public function read()
    {
        AuthMiddleware::check();

        $id = (int) $this->query('id', 0);
        $go = $this->query('go', '/dashboard');

        if ($id <= 0) {
            $this->redirect('/dashboard');
        }

        $this->service->markAsRead($id, $this->userId());

        // Redirect to actual page
        $this->redirect($go);
    }

    public function markAllRead()
    {
        AuthMiddleware::check();
        $this->service->markAllRead($this->userId());
        $this->redirect($_SERVER['HTTP_REFERER'] ?? '/dashboard');
    }
}
