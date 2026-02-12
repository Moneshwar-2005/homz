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
     * @param int $userId
     * @return array
     */
    public function getUnread($userId)
    {
        return $this->repo->getUnread($userId);
    }

    /**
     * Get unread count
     * @param int $userId
     * @return int
     */
    public function unreadCount($userId)
    {
        return $this->repo->unreadCount($userId);
    }

    /**
     * Mark as read
     * @param int $notificationId
     * @param int $userId
     * @return bool
     */
    public function markAsRead($notificationId, $userId)
    {
        return $this->repo->markAsRead($notificationId, $userId);
    }

    /**
     * Send notification to user
     * @param int $userId
     * @param string $title
     * @param string $message
     * @param string|null $relatedUrl
     * @return bool
     */
    public function notify($userId, $title, $message, $relatedUrl = null)
    {
        return $this->repo->create($userId, $title, $message, $relatedUrl);
    }

    /**
     * Send notification to multiple users
     * @param array $userIds
     * @param string $title
     * @param string $message
     * @param string|null $relatedUrl
     * @return bool
     */
    public function notifyMultiple($userIds, $title, $message, $relatedUrl = null)
    {
        foreach ($userIds as $userId) {
            $this->notify($userId, $title, $message, $relatedUrl);
        }
        return true;
    }
}
