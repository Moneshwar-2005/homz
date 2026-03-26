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
        return $this->repo->getUnread($userId);
    }

    /**
     * Get unread count
     */
    public function unreadCount($userId)
    {
        return $this->repo->unreadCount($userId);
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
    public function notify($userId, $title, $message, $relatedUrl = null)
    {
        // 1. Save in-app notification to DB
        $result = $this->repo->create($userId, $title, $message, $relatedUrl);

        // 2. Send Web Push notification (non-blocking, best-effort)
        try {
            require_once __DIR__ . '/../../Helpers/WebPushSender.php';
            $url = $relatedUrl ?? '/ERP_V2/dashboard';
            WebPushSender::sendToUser((int) $userId, $title, $message, $url);
        } catch (Exception $e) {
            error_log('[NotificationService] Push failed: ' . $e->getMessage());
        }

        return $result;
    }

    /**
     * Send notification to multiple users
     */
    public function notifyMultiple($userIds, $title, $message, $relatedUrl = null)
    {
        foreach ($userIds as $userId) {
            $this->notify($userId, $title, $message, $relatedUrl);
        }
        return true;
    }
    public function getAllByUser($userId)
    {
        return $this->repo->getAllByUser($userId);
    }

    public function markAllRead($userId)
    {
        return $this->repo->markAllAsRead($userId);
    }
}
