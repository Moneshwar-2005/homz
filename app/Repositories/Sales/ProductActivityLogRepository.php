<?php

class ProductActivityLogRepository extends BaseRepository
{
    /**
     * Log an activity for a product or group
     */
    public function logActivity(
        ?int $productId,
        ?int $groupNo,
        int $userId,
        string $actionType,
        string $actionDescription,
        ?array $oldValue = null,
        ?array $newValue = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): bool {
        $data = [
            'product_id' => $productId,
            'group_no' => $groupNo,
            'user_id' => $userId,
            'action_type' => $actionType,
            'action_description' => $actionDescription,
            'old_value' => $oldValue ? json_encode($oldValue) : null,
            'new_value' => $newValue ? json_encode($newValue) : null,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'created_at' => date('Y-m-d H:i:s')
        ];

        return (bool) $this->insert('product_activity_log', $data);
    }

    /**
     * Get recent activities for product management
     */
    public function getRecentActivities(int $limit = 50): array
    {
        $sql = "SELECT pal.*, e.full_name as user_name, u.email as user_email, 
                       pc.name as product_name, gt.group_name, c.name as city_name
                FROM product_activity_log pal
                LEFT JOIN users u ON pal.user_id = u.id
                LEFT JOIN employee e ON u.employee_id = e.employee_id
                LEFT JOIN product_catalog pc ON pal.product_id = pc.id
                LEFT JOIN group_types gt ON COALESCE(pal.group_no, pc.group_no) = gt.group_no
                LEFT JOIN cities c ON COALESCE(gt.city_id, pc.city_id) = c.id
                ORDER BY pal.created_at DESC, pal.id DESC
                LIMIT " . (int) $limit;

        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
