<?php

class EstimateActivityLogService
{
    private $logRepository;

    public function __construct(EstimateActivityLogRepository $logRepository)
    {
        $this->logRepository = $logRepository;
    }

    /**
     * Log estimate creation
     */
    public function logEstimateCreated(int $estimateId, int $userId, array $estimateData): bool
    {
        if ($this->logRepository->hasAction($estimateId, 'created')) {
            return true;
        }

        return $this->logRepository->logActivity(
            $estimateId,
            $userId,
            'created',
            'Estimate created',
            null,
            $estimateData,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );
    }

    /**
     * Log estimate update
     */
    public function logEstimateUpdated(int $estimateId, int $userId, array $oldData, array $newData, string $description = 'Estimate updated', string $type = 'updated'): bool
    {
        return $this->logRepository->logActivity(
            $estimateId,
            $userId,
            $type,
            $description,
            $oldData,
            $newData,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );
    }

    /**
     * Log status change
     */
    public function logStatusChanged(int $estimateId, int $userId, string $oldStatus, string $newStatus): bool
    {
        return $this->logRepository->logActivity(
            $estimateId,
            $userId,
            'status_changed',
            "Status changed from {$oldStatus} to {$newStatus}",
            ['status' => $oldStatus],
            ['status' => $newStatus],
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );
    }

    /**
     * Log sent to QC
     */
    public function logSentToQC(int $estimateId, int $userId): bool
    {
        return $this->logRepository->logActivity(
            $estimateId,
            $userId,
            'sent_to_qc',
            'Estimate sent to QC for review',
            null,
            null,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );
    }

    /**
     * Log QC approval
     */
    public function logQCApproved(int $estimateId, int $userId, ?string $comments = null): bool
    {
        return $this->logRepository->logActivity(
            $estimateId,
            $userId,
            'qc_approved',
            'Estimate approved by QC' . ($comments ? ": {$comments}" : ''),
            null,
            $comments ? ['comments' => $comments] : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );
    }

    /**
     * Log QC rejection
     */
    public function logQCRejected(int $estimateId, int $userId, string $reason): bool
    {
        return $this->logRepository->logActivity(
            $estimateId,
            $userId,
            'qc_rejected',
            "Estimate rejected by QC: {$reason}",
            null,
            ['reason' => $reason],
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );
    }

    /**
     * Log PDF download
     */
    public function logDownloaded(int $estimateId, int $userId): bool
    {
        return $this->logRepository->logActivity(
            $estimateId,
            $userId,
            'downloaded',
            'Estimate PDF downloaded',
            null,
            null,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );
    }

    /**
     * Log discount change
     */
    public function logDiscountChanged(int $estimateId, int $userId, string $discountType, float $oldValue, float $newValue): bool
    {
        return $this->logRepository->logActivity(
            $estimateId,
            $userId,
            'discount_changed',
            "{$discountType} changed from {$oldValue}% to {$newValue}%",
            [$discountType => $oldValue],
            [$discountType => $newValue],
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );
    }

    /**
     * Log complimentaries update
     */
    public function logComplimentariesUpdated(int $estimateId, int $userId, array $oldComplimentaries, array $newComplimentaries): bool
    {
        return $this->logRepository->logActivity(
            $estimateId,
            $userId,
            'complimentaries_updated',
            'Complimentaries updated',
            $oldComplimentaries,
            $newComplimentaries,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );
    }

    /**
     * Get all activities for an estimate
     */
    public function getEstimateActivities(int $estimateId, ?int $limit = null): array
    {
        return $this->logRepository->getEstimateActivities($estimateId, $limit);
    }

    /**
     * Get formatted activity timeline
     */
    public function getFormattedTimeline(int $estimateId): array
    {
        $activities = $this->logRepository->getEstimateActivities($estimateId);

        return array_map(function ($activity) {
            return [
                'id' => $activity['id'],
                'timestamp' => $activity['created_at'],
                'user' => $activity['user_name'] ?? 'System',
                'action' => $this->formatActionType($activity['action_type']),
                'description' => $activity['action_description'],
                'icon' => $this->getActionIcon($activity['action_type']),
                'color' => $this->getActionColor($activity['action_type']),
                'details' => [
                    'old_value' => $activity['old_value'] ? json_decode($activity['old_value'], true) : null,
                    'new_value' => $activity['new_value'] ? json_decode($activity['new_value'], true) : null,
                ]
            ];
        }, $activities);
    }

    /**
     * Format action type for display
     */
    private function formatActionType(string $actionType): string
    {
        $map = [
            'created' => 'Created',
            'updated' => 'Updated',
            'status_changed' => 'Status Changed',
            'sent_to_qc' => 'Sent to QC',
            'qc_approved' => 'QC Approved',
            'qc_rejected' => 'QC Rejected',
            'downloaded' => 'Downloaded',
            'discount_changed' => 'Discount Changed',
            'complimentaries_updated' => 'Complimentaries Updated',
            'deleted' => 'Deleted',
            'added' => 'Added',
        ];

        return $map[$actionType] ?? ucwords(str_replace('_', ' ', $actionType));
    }

    /**
     * Get Bootstrap icon for action type
     */
    private function getActionIcon(string $actionType): string
    {
        $map = [
            'created' => 'bi-plus-circle',
            'updated' => 'bi-pencil-square',
            'status_changed' => 'bi-arrow-left-right',
            'sent_to_qc' => 'bi-send',
            'qc_approved' => 'bi-check-circle',
            'qc_rejected' => 'bi-x-circle',
            'downloaded' => 'bi-download',
            'discount_changed' => 'bi-percent',
            'complimentaries_updated' => 'bi-gift',
            'deleted' => 'bi-trash-fill',
            'added' => 'bi-plus-circle-fill',
        ];

        return $map[$actionType] ?? 'bi-info-circle';
    }

    /**
     * Get color for action type
     */
    private function getActionColor(string $actionType): string
    {
        $map = [
            'created' => 'success',
            'updated' => 'primary',
            'status_changed' => 'info',
            'sent_to_qc' => 'warning',
            'qc_approved' => 'success',
            'qc_rejected' => 'danger',
            'downloaded' => 'secondary',
            'discount_changed' => 'warning',
            'complimentaries_updated' => 'info',
            'deleted' => 'danger',
            'added' => 'success',
        ];

        return $map[$actionType] ?? 'secondary';
    }
}
