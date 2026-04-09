<?php

class NotificationRepository extends BaseRepository
{
    /**
     * Get unread notifications for a user
     */
    public function getUnread($userId, $isSuperadmin = false)
    {
        $where = "WHERE user_id = ? AND is_read = 0";
        $params = [$userId];

        if (!$isSuperadmin) {
            $where .= " AND (project_id IS NULL OR project_id IN (SELECT project_id FROM project_team WHERE user_id = ? AND status = 'active'))";
            $params[] = $userId;
        }

        $stmt = $this->db->prepare("SELECT * FROM notifications $where ORDER BY created_at DESC LIMIT 20");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get unread notification count
     */
    public function unreadCount($userId, $isSuperadmin = false)
    {
        $where = "WHERE user_id = ? AND is_read = 0";
        $params = [$userId];

        if (!$isSuperadmin) {
            $where .= " AND (project_id IS NULL OR project_id IN (SELECT project_id FROM project_team WHERE user_id = ? AND status = 'active'))";
            $params[] = $userId;
        }

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM notifications $where");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Mark notification as read
     */
    public function markAsRead($notificationId, $userId)
    {
        $stmt = $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        return $stmt->execute([$notificationId, $userId]);
    }

    public function getAllByUser($userId, $isSuperadmin = false)
    {
        $where = "WHERE user_id = ? ";
        $params = [$userId];

        if (!$isSuperadmin) {
            $where .= " AND (project_id IS NULL OR project_id IN (SELECT project_id FROM project_team WHERE user_id = ? AND status = 'active'))";
            $params[] = $userId;
        }

        $stmt = $this->db->prepare("SELECT * FROM notifications $where ORDER BY created_at DESC LIMIT 100");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markAllAsRead($userId)
    {
        $stmt = $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        return $stmt->execute([$userId]);
    }

    /**
     * Create a new notification
     */
    public function create($userId, $title, $message, $relatedUrl = null, $projectId = null)
    {
        return $this->insert('notifications', [
            'user_id' => $userId,
            'project_id' => $projectId,
            'title' => $title,
            'message' => $message,
            'related_url' => $relatedUrl,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
}
