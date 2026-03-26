<?php

class EstimateActivityLogRepository extends BaseRepository
{
    /**
     * Log an activity for an estimate
     */
    public function logActivity(
        int $estimateId,
        int $userId,
        string $actionType,
        string $actionDescription,
        ?array $oldValue = null,
        ?array $newValue = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): bool {
        $data = [
            'estimate_id' => $estimateId,
            'user_id' => $userId,
            'action_type' => $actionType,
            'action_description' => $actionDescription,
            'old_value' => $oldValue ? json_encode($oldValue) : null,
            'new_value' => $newValue ? json_encode($newValue) : null,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'created_at' => date('Y-m-d H:i:s')
        ];

        return (bool) $this->insert('estimate_activity_log', $data);
    }

    /**
     * Get all activities for an estimate
     */
    public function getEstimateActivities(int $estimateId, ?int $limit = null): array
    {
        $sql = "SELECT eal.*, e.full_name as user_name, u.email as user_email 
                FROM estimate_activity_log eal 
                LEFT JOIN users u ON eal.user_id = u.id 
                LEFT JOIN employee e ON u.employee_id = e.employee_id 
                WHERE eal.estimate_id = ? 
                ORDER BY eal.created_at DESC, eal.id DESC";

        if ($limit) {
            $sql .= " LIMIT " . (int) $limit;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$estimateId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Check if a specific action has already been logged for an estimate
     */
    public function hasAction(int $estimateId, string $actionType): bool
    {
        $sql = "SELECT COUNT(*) FROM estimate_activity_log WHERE estimate_id = ? AND action_type = ?";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$estimateId, $actionType]);
            return (int) $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }
}
