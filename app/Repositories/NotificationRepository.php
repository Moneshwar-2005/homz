<?php

class NotificationRepository
{
    /**
     * Get unread notifications for a user
     * @param int $userId
     * @return array
     */
    public function getUnread($userId)
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM notifications 
                WHERE user_id = ? AND is_read = 0 
                ORDER BY created_at DESC 
                LIMIT 10";

        $stmt = $db->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get unread notification count
     * @param int $userId
     * @return int
     */
    public function unreadCount($userId)
    {
        $db = Database::getConnection();

        $sql = "SELECT COUNT(*) FROM notifications 
                WHERE user_id = ? AND is_read = 0";

        $stmt = $db->prepare($sql);
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Mark notification as read
     * @param int $notificationId
     * @return bool
     */
    public function markAsRead($notificationId)
    {
        $db = Database::getConnection();

        $sql = "UPDATE notifications SET is_read = 1 WHERE id = ?";

        $stmt = $db->prepare($sql);
        return $stmt->execute([$notificationId]);
    }

    /**
     * Create a new notification
     * @param int $userId
     * @param string $title
     * @param string $message
     * @param string|null $relatedUrl
     * @return bool
     */
    public function create($userId, $title, $message, $relatedUrl = null)
    {
        $db = Database::getConnection();

        $sql = "INSERT INTO notifications (user_id, title, message, related_url, created_at) 
                VALUES (?, ?, ?, ?, NOW())";

        $stmt = $db->prepare($sql);
        return $stmt->execute([$userId, $title, $message, $relatedUrl]);
    }
}
