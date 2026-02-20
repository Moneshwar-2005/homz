<?php

class ProductService
{
    protected ProductRepository $repository;
    protected ProductActivityLogService $logger;
    protected NotificationService $notificationService;
    protected PermissionRepository $permissionRepo;

    public function __construct(
        ProductRepository $repository,
        ProductActivityLogService $logger,
        NotificationService $notificationService,
        PermissionRepository $permissionRepo
    ) {
        $this->repository = $repository;
        $this->logger = $logger;
        $this->notificationService = $notificationService;
        $this->permissionRepo = $permissionRepo;
    }

    // ─── READ ──────────────────────────────────────────────
    public function getAllProducts()
    {
        return $this->repository->getAllProducts();
    }

    public function getProductById($id)
    {
        return $this->repository->getProductById($id);
    }

    public function getProductsByFilters(array $filters = [], int $page = 1, int $perPage = 30)
    {
        return $this->repository->getProductsByFilters($filters, $page, $perPage);
    }

    public function countProductsByFilters(array $filters = []): int
    {
        return $this->repository->countProductsByFilters($filters);
    }

    public function getOngoingGroupForCity(int $cityId): ?array
    {
        return $this->repository->getOngoingGroupForCity($cityId);
    }

    public function getPendingRequestsCount(): int
    {
        return $this->repository->getPendingRequestsCount();
    }

    public function searchProducts($filters)
    {
        return $this->repository->searchProducts($filters);
    }

    // ─── CITIES & GROUPS ──────────────────────────────────
    public function getCities()
    {
        return $this->repository->getCities();
    }

    public function getGroupTypes()
    {
        return $this->repository->getGroupTypes();
    }

    public function getGroupTypesByCity($cityId)
    {
        return $this->repository->getGroupTypesByCity($cityId);
    }

    public function saveGroupType($data)
    {
        $saveData = [
            'group_name' => $data['group_name'] ?? '',
            'city_id' => $data['city_id'] ?? 1,
            'from_date' => $data['from_date'] ?? null,
            'to_date' => !empty($data['to_date']) ? $data['to_date'] : null
        ];

        $isUpdate = !empty($data['group_no']);

        // Successor Logic: If creating a NEW group and an ongoing one exists for the city,
        // treat it as a succession (duplicate old product list into new).
        if (!$isUpdate) {
            $ongoingGroup = $this->repository->getOngoingGroupForCity((int) $saveData['city_id']);
            if ($ongoingGroup) {
                try {
                    return $this->duplicateGroup($ongoingGroup['group_no'], $saveData['group_name']);
                } catch (Exception $e) {
                    // Fallback to normal insert if duplication fails
                }
            }
        }

        $oldGroup = $isUpdate ? $this->repository->find('group_types', $data['group_no'], 'group_no') : null;

        $result = $this->repository->saveGroupType($saveData);

        if ($result) {
            $groupNo = $isUpdate ? $data['group_no'] : $result;
            $this->logger->log(
                null,
                $groupNo,
                $isUpdate ? 'group_updated' : 'group_added',
                ($isUpdate ? "Updated" : "Added") . " group: {$saveData['group_name']}",
                $oldGroup,
                $saveData
            );
        }
        return $result;
    }

    public function deleteGroupType($groupNo)
    {
        $oldGroup = $this->repository->find('group_types', $groupNo, 'group_no');
        if (!$oldGroup)
            return false;

        $wasOngoing = empty($oldGroup['to_date']);
        $cityId = $oldGroup['city_id'];

        $result = $this->repository->deleteGroupType($groupNo);

        if ($result) {
            $this->logger->log(null, $groupNo, 'group_deleted', "Deleted group: " . ($oldGroup['group_name'] ?? $groupNo), $oldGroup);

            // If we deleted an ongoing group, make the previous one ongoing
            if ($wasOngoing) {
                $groups = $this->repository->getGroupTypesByCity($cityId);
                if (!empty($groups)) {
                    // Sorting is already by from_date in getGroupTypesByCity. The last one is the latest.
                    $latestRemaining = end($groups);
                    $this->repository->saveGroupType([
                        'group_no' => $latestRemaining['group_no'],
                        'to_date' => null
                    ]);
                    $this->logger->log(null, $latestRemaining['group_no'], 'group_updated', "Restored group as 'Ongoing' after deleting the successor.");
                }
            }
        }
        return $result;
    }

    public function duplicateGroup(int $sourceGroupNo, string $newGroupName): int
    {
        if (empty($newGroupName)) {
            throw new Exception("New group name is required");
        }
        $newGroupNo = $this->repository->duplicateGroup($sourceGroupNo, $newGroupName);
        if ($newGroupNo) {
            $this->logger->log(null, $newGroupNo, 'group_duplicated', "Duplicated group $sourceGroupNo into $newGroupName ($newGroupNo)");
        }
        return $newGroupNo;
    }

    // ─── PRODUCT CRUD ─────────────────────────────────────
    public function saveProduct($data, $isAdmin = false)
    {
        // Calculate discounted rate
        if (isset($data['rate']) && isset($data['discount'])) {
            $rate = floatval($data['rate']);
            $discount = floatval($data['discount']);
            $data['discounted_rate'] = round($rate - ($rate * ($discount / 100)), 2);
        }

        // Set status based on who is adding
        if (empty($data['id'])) { // Only for NEW products
            if ($isAdmin) {
                $data['status'] = 'active';      // Admin → goes live immediately
            } else {
                $data['status'] = 'inactive';    // Non-admin → needs approval
            }
        }

        $isUpdate = !empty($data['id']);
        $oldProduct = $isUpdate ? $this->repository->getProductById($data['id']) : null;

        $productId = $this->repository->saveProduct($data);

        // If created by non-admin, create a request for approval
        if (!$isAdmin && !$isUpdate && $productId) {
            $employeeId = $_SESSION['user_employee_id'] ?? null;
            if ($employeeId) {
                $this->repository->createRequest($productId, $employeeId);
                $this->logger->log($productId, $data['group_no'] ?? null, 'created', "Requested new product: {$data['name']}", null, $data);

                // Notify Admins
                $adminUserIds = $this->permissionRepo->getUsersBySubPermission('product_approve');
                if (!empty($adminUserIds)) {
                    $this->notificationService->notifyMultiple(
                        $adminUserIds,
                        "New Product Request",
                        "A new product '{$data['name']}' has been requested and needs your approval.",
                        BASE_PATH . "/sales/products"
                    );
                }
            }
        } else if ($productId) {
            $this->logger->log(
                $productId,
                $data['group_no'] ?? null,
                $isUpdate ? 'updated' : 'created',
                ($isUpdate ? "Updated" : "Created") . " product: {$data['name']}",
                $oldProduct,
                $data
            );
        }

        return $productId;
    }

    public function deleteProduct($id)
    {
        $product = $this->repository->getProductById($id);
        $result = $this->repository->deleteProduct($id);
        if ($result) {
            $this->logger->log($id, $product['group_no'] ?? null, 'deleted', "Deleted product: " . ($product['name'] ?? $id), $product);
        }
        return $result;
    }

    public function bulkUpdateStatus(array $ids, string $status)
    {
        $result = $this->repository->bulkUpdateStatus($ids, $status);
        if ($result && !empty($ids)) {
            $this->logger->log(null, null, 'bulk_status_changed', "Changed status of " . count($ids) . " products to $status", ['ids' => $ids], ['status' => $status]);
        }
        return $result;
    }

    // ─── APPROVAL WORKFLOW ────────────────────────────────
    public function getPendingRequests()
    {
        return $this->repository->getPendingRequests();
    }

    public function getAllRequests()
    {
        return $this->repository->getAllRequests();
    }

    public function getPendingRequestByProduct($productId)
    {
        return $this->repository->getPendingRequestByProduct($productId);
    }

    public function approveRequest($requestId, $approvedBy, $remarks = null)
    {
        $request = $this->repository->getRequestById($requestId);
        if (!$request)
            return false;

        // Update request status
        $this->repository->updateRequestStatus($requestId, 'approved', $approvedBy, $remarks);

        // Activate the product
        $this->repository->bulkUpdateStatus([$request['product_id']], 'active');

        $this->logger->log(
            $request['product_id'],
            null,
            'approved',
            "Approved request for: " . ($request['product_name'] ?? "Product #{$request['product_id']}") . ($remarks ? " ($remarks)" : ""),
            $request
        );

        return true;
    }

    public function rejectRequest($requestId, $approvedBy, $remarks = null)
    {
        $request = $this->repository->getRequestById($requestId);
        if (!$request)
            return false;

        $this->repository->updateRequestStatus($requestId, 'rejected', $approvedBy, $remarks);

        $this->logger->log(
            $request['product_id'],
            null,
            'rejected',
            "Rejected request for: " . ($request['product_name'] ?? "Product #{$request['product_id']}") . ($remarks ? ": $remarks" : ""),
            $request
        );

        return true;
    }

    public function bulkSaveProducts(array $products, int $cityId, int $groupNo)
    {
        $count = 0;
        foreach ($products as $p) {
            if (empty($p['name']))
                continue;

            $p['city_id'] = $cityId;
            $p['group_no'] = $groupNo;
            $p['status'] = 'active'; // Bulk add is usually an admin action

            if ($this->repository->saveProduct($p)) {
                $count++;
            }
        }

        if ($count > 0) {
            $this->logger->log(null, $groupNo, 'bulk_added', "Bulk added $count products to group $groupNo");
        }

        return $count;
    }

    // ─── STATS ────────────────────────────────────────────
    public function getProductStats()
    {
        return $this->repository->getProductStats();
    }

    public function getProductCountByCity()
    {
        return $this->repository->getProductCountByCity();
    }

    public function getProductCountByCityAndGroup()
    {
        return $this->repository->getProductCountByCityAndGroup();
    }

    public function getAllRoomTypes()
    {
        return $this->repository->getAllRoomTypes();
    }
}
