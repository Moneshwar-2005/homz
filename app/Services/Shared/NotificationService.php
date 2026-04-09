<?php

class NotificationService
{
    private $repo;

    public function __construct(NotificationRepository $repo)
    {
        $this->repo = $repo;
    }

    /**
     * Get unread notifications
     */
    public function getUnread($userId)
    {
        $isSuperadmin = ($_SESSION['user_role'] ?? '') === 'superadmin' || ($_SESSION['user_role'] ?? '') === 'admin';
        return $this->repo->getUnread($userId, $isSuperadmin);
    }

    /**
     * Get unread count
     */
    public function unreadCount($userId)
    {
        $isSuperadmin = ($_SESSION['user_role'] ?? '') === 'superadmin' || ($_SESSION['user_role'] ?? '') === 'admin';
        return $this->repo->unreadCount($userId, $isSuperadmin);
    }

    /**
     * Mark as read
     */
    public function markAsRead($notificationId, $userId)
    {
        return $this->repo->markAsRead($notificationId, $userId);
    }

    /**
     * Send in-app notification + Web Push to a single user
     */
    public function notify($userId, $title, $message, $relatedUrl = null, $projectId = null)
    {
        // 1. Save in-app notification to DB
        $result = $this->repo->create($userId, $title, $message, $relatedUrl, $projectId);

        // 2. Send Web Push notification (non-blocking, best-effort)
        try {
            require_once __DIR__ . '/../../Helpers/WebPushSender.php';
            $url = $relatedUrl ?? '/CRM/dashboard';
            WebPushSender::sendToUser((int) $userId, $title, $message, $url);
        } catch (Exception $e) {
            error_log('[NotificationService] Push failed: ' . $e->getMessage());
        }

        return $result;
    }

    /**
     * Send notification to multiple users
     */
    public function notifyMultiple($userIds, $title, $message, $relatedUrl = null, $projectId = null)
    {
        foreach ($userIds as $userId) {
            $this->notify($userId, $title, $message, $relatedUrl, $projectId);
        }
        return true;
    }
    public function getAllByUser($userId)
    {
        $isSuperadmin = ($_SESSION['user_role'] ?? '') === 'superadmin' || ($_SESSION['user_role'] ?? '') === 'admin';
        return $this->repo->getAllByUser($userId, $isSuperadmin);
    }

    public function markAllRead($userId)
    {
        return $this->repo->markAllAsRead($userId);
    }
}
