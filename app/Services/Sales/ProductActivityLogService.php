<?php

class ProductActivityLogService
{
    protected ProductActivityLogRepository $repository;

    public function __construct(ProductActivityLogRepository $repository)
    {
        $this->repository = $repository;
    }

    public function log(
        ?int $productId,
        ?int $groupNo,
        string $actionType,
        string $actionDescription,
        ?array $oldValue = null,
        ?array $newValue = null
    ): bool {
        $userId = $_SESSION['user_id'] ?? 0;
        if (!$userId)
            return false;

        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

        return $this->repository->logActivity(
            $productId,
            $groupNo,
            $userId,
            $actionType,
            $actionDescription,
            $oldValue,
            $newValue,
            $ipAddress,
            $userAgent
        );
    }

    public function getRecentActivities(int $limit = 50): array
    {
        return $this->repository->getRecentActivities($limit);
    }
}
