<?php

class ProductController extends BaseController
{
    protected ProductService $service;
    protected ProjectService $projectService;
    protected ProductActivityLogService $logger;

    public function __construct(
        ProductService $service,
        ProjectService $projectService,
        ProductActivityLogService $logger
    ) {
        $this->service = $service;
        $this->projectService = $projectService;
        $this->logger = $logger;
    }

    /**
     * Main products page - city-group based listing with server-side pagination
     */
    public function index()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('products');

        $perPage = 30;
        $page = max(1, (int) ($this->query('page') ?? 1));
        $cityId = $this->query('city_id');
        $groupNo = $this->query('group_no');
        $category = $this->query('category');
        $status = $this->query('status');

        if (!$category && !$status && $this->query('search') === null) {
            $category = 'hardware';
            $status = 'active';
        }
        $productType = $this->query('product_type') ?? 'Standard';
        $search = $this->query('search');

        $cities = $this->service->getCities();
        $groupTypes = $this->service->getGroupTypes();

        // Default to first city if none selected
        if (!$cityId && !empty($cities)) {
            $cityId = $cities[0]['id'];
        }

        // Auto-select the ongoing group if none chosen
        if (!$groupNo && $cityId) {
            $ongoingGroup = $this->service->getOngoingGroupForCity((int) $cityId);
            if ($ongoingGroup) {
                $groupNo = $ongoingGroup['group_no'];
            } elseif (!empty($this->service->getGroupTypesByCity($cityId))) {
                // Fallback: most recent group
                $groups = $this->service->getGroupTypesByCity($cityId);
                $groupNo = $groups[0]['group_no'] ?? null;
            }
        }

        if (!$status) {
            $status = 'active';
        }

        $filters = [
            'city_id' => $cityId,
            'group_no' => $groupNo,
            'category' => $category,
            'status' => $status,
            'product_type' => $productType,
            'search' => $search
        ];

        $filters = array_filter($filters, function ($value) {
            return $value !== null && $value !== '';
        });

        // Paginated products + total count (two fast queries)
        $products = $this->service->getProductsByFilters($filters, $page, $perPage);
        $totalCount = $this->service->countProductsByFilters($filters);
        $totalPages = (int) ceil($totalCount / $perPage);

        // Groups for selected city only (lightweight)
        $cityGroups = $cityId ? $this->service->getGroupTypesByCity($cityId) : [];

        // Stats: lightweight aggregates only
        $stats = $this->service->getProductStats();
        $cityStats = $this->service->getProductCountByCity();

        // Pending badge count only — full list loaded via AJAX in offcanvas
        $pendingCount = 0;
        $canApprove = PermissionMiddleware::hasAction('product_approve');
        if ($canApprove) {
            $pendingCount = $this->service->getPendingRequestsCount();
        }

        $canAdd = PermissionMiddleware::hasAction('product_add');
        $canEdit = PermissionMiddleware::hasAction('product_edit');
        $canDelete = PermissionMiddleware::hasAction('product_delete');
        $canManageGroups = PermissionMiddleware::hasAction('product_manage_groups');

        $this->render('sales.products.index', [
            'products' => $products,
            'totalCount' => $totalCount,
            'totalPages' => $totalPages,
            'currentPage' => $page,
            'perPage' => $perPage,
            'cities' => $cities,
            'groupTypes' => $groupTypes,
            'cityGroups' => $cityGroups,
            'stats' => $stats,
            'cityStats' => $cityStats,
            'pendingCount' => $pendingCount,
            'filters' => $filters,
            'selectedCityId' => $cityId,
            'selectedGroupNo' => $groupNo,
            'selectedProductType' => $productType,
            'canAdd' => $canAdd,
            'canEdit' => $canEdit,
            'canDelete' => $canDelete,
            'canApprove' => $canApprove,
            'canManageGroups' => $canManageGroups,
            'title' => 'Product Management'
        ]);
    }

    /**
     * Add product form
     */
    public function create()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('products');
        PermissionMiddleware::action('product_add');

        $cities = $this->service->getCities();
        $groupTypes = $this->service->getGroupTypes();

        $this->render('sales.products.form', [
            'cities' => $cities,
            'groupTypes' => $groupTypes,
            'title' => 'Add Product'
        ]);
    }

    /**
     * Store new product
     */
    public function store()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('products');
        PermissionMiddleware::action('product_add');

        $data = $this->request();
        if (!empty($data)) {
            $isAdmin = PermissionMiddleware::hasAction('product_approve');
            $this->service->saveProduct($data, $isAdmin);
            header('Location: ' . BASE_PATH . '/sales/products');
            exit;
        }
    }

    /**
     * Quick store new product via API
     */
    public function apiStore()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('products');

        $data = $this->request();
        if (!empty($data)) {
            // Direct if has product_add or product_approve
            $hasDirectPermission = PermissionMiddleware::hasAction('product_add') || PermissionMiddleware::hasAction('product_approve');
            $productId = $this->service->saveProduct($data, $hasDirectPermission);

            if ($productId) {
                $this->jsonResponse([
                    'success' => true,
                    'message' => $hasDirectPermission ? 'Product added successfully.' : 'Product request submitted for approval.',
                    'product_id' => $productId
                ]);
            }
        }
        $this->jsonResponse(['success' => false, 'message' => 'Failed to add product.'], 400);
    }

    /**
     * Edit product form
     */
    public function edit()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('products');
        PermissionMiddleware::action('product_edit');

        $id = $this->query('id');
        if ($id) {
            $product = $this->service->getProductById($id);
            $cities = $this->service->getCities();
            $groupTypes = $this->service->getGroupTypes();
            $pendingRequest = $this->service->getPendingRequestByProduct($id);
            $canApprove = PermissionMiddleware::hasAction('product_approve');

            $this->render('sales.products.form', [
                'product' => $product,
                'cities' => $cities,
                'groupTypes' => $groupTypes,
                'pendingRequest' => $pendingRequest,
                'canApprove' => $canApprove,
                'title' => 'Edit Product'
            ]);
        } else {
            header('Location: ' . BASE_PATH . '/sales/products');
            exit;
        }
    }

    /**
     * Update product
     */
    public function update()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('products');
        PermissionMiddleware::action('product_edit');

        $data = $this->request();
        if (!empty($data) && !empty($data['id'])) {
            $isAdmin = PermissionMiddleware::hasAction('product_approve');
            $this->service->saveProduct($data, $isAdmin);
            header('Location: ' . BASE_PATH . '/sales/products');
            exit;
        }
    }

    /**
     * Delete product
     */
    public function delete()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('products');
        PermissionMiddleware::action('product_delete');

        $id = $this->request('id');
        if ($id) {
            $this->service->deleteProduct($id);
            $this->jsonResponse(['success' => true]);
        }
        $this->jsonResponse(['success' => false], 400);
    }

    /**
     * Approve a product request (admin only)
     */
    public function approveRequest()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('products');
        PermissionMiddleware::action('product_approve');

        $requestId = $this->request('request_id');
        $remarks = $this->request('remarks');
        $employeeId = $_SESSION['user_employee_id'] ?? null;

        if ($requestId && $employeeId) {
            $result = $this->service->approveRequest($requestId, $employeeId, $remarks);
            $this->jsonResponse(['success' => $result]);
        }
        $this->jsonResponse(['success' => false], 400);
    }

    /**
     * Reject a product request (admin only)
     */
    public function rejectRequest()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('products');
        PermissionMiddleware::action('product_approve');

        $requestId = $this->request('request_id');
        $remarks = $this->request('remarks');
        $employeeId = $_SESSION['user_employee_id'] ?? null;

        if ($requestId && $employeeId) {
            $result = $this->service->rejectRequest($requestId, $employeeId, $remarks);
            $this->jsonResponse(['success' => $result]);
        }
        $this->jsonResponse(['success' => false], 400);
    }

    /**
     * Get pending requests as JSON (for admin panel)
     */
    public function apiPendingRequests()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('products');
        PermissionMiddleware::action('product_approve');

        $requests = $this->service->getPendingRequests();
        $this->jsonResponse($requests);
    }

    /**
     * Get all requests history as JSON
     */
    public function apiRequestHistory()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('products');

        $requests = $this->service->getAllRequests();
        $this->jsonResponse($requests);
    }

    /**
     * Save group type (admin only)
     */
    public function saveGroupType()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('products');
        PermissionMiddleware::action('product_manage_groups');

        $data = $this->request();
        if (!empty($data)) {
            $this->service->saveGroupType($data);
            $this->jsonResponse(['success' => true]);
        }
        $this->jsonResponse(['success' => false], 400);
    }

    public function apiBulkAdd()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('products');
        PermissionMiddleware::action('product_add');

        $cityId = (int) $this->request('city_id');
        $groupNo = (int) $this->request('group_no');
        $productsJson = $this->request('products');
        $products = json_decode($productsJson, true);

        if ($cityId && $groupNo && !empty($products)) {
            $count = $this->service->bulkSaveProducts($products, $cityId, $groupNo);
            $this->jsonResponse(['success' => true, 'count' => $count]);
        }
        $this->jsonResponse(['success' => false, 'message' => 'Invalid data'], 400);
    }

    public function apiBulkEdit()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('products');
        PermissionMiddleware::action('product_edit');

        $productsJson = $this->request('products');
        $products = json_decode($productsJson, true);

        if (!empty($products) && is_array($products)) {
            $count = 0;
            $isAdmin = PermissionMiddleware::hasAction('product_approve');
            foreach ($products as $p) {
                if (!empty($p['id'])) {
                    $this->service->saveProduct($p, $isAdmin);
                    $count++;
                }
            }
            $this->jsonResponse(['success' => true, 'count' => $count]);
        }
        $this->jsonResponse(['success' => false, 'message' => 'Invalid data'], 400);
    }

    /**
     * Delete group type (admin only)
     */
    public function deleteGroupType()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('products');
        PermissionMiddleware::action('product_manage_groups');

        $groupNo = $this->request('group_no');
        if ($groupNo) {
            $this->service->deleteGroupType($groupNo);
            $this->jsonResponse(['success' => true]);
        }
        $this->jsonResponse(['success' => false], 400);
    }

    /**
     * Duplicate a group within the same city (admin only).
     * Dates are automatic: source closes today, new group starts tomorrow.
     */
    public function duplicateGroup()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('products');
        PermissionMiddleware::action('product_manage_groups');

        $sourceGroupNo = (int) $this->request('source_group_no');
        $newGroupName = trim($this->request('new_group_name') ?? '');

        if (!$sourceGroupNo || !$newGroupName) {
            $this->jsonResponse(['success' => false, 'message' => 'Source group and new name required'], 400);
        }

        try {
            $copiedCount = $this->service->duplicateGroup($sourceGroupNo, $newGroupName);
            $this->jsonResponse([
                'success' => true,
                'copied' => $copiedCount,
                'closed_on' => date('d M Y'),
                'starts_on' => date('d M Y', strtotime('+1 day')),
            ]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Get groups for a city (AJAX)
     */
    public function apiGetGroups()
    {
        AuthMiddleware::check();
        $cityId = $this->query('city_id');
        $groups = $cityId ? $this->service->getGroupTypesByCity($cityId) : $this->service->getGroupTypes();
        $this->jsonResponse($groups);
    }

    /**
     * Get products filtered (AJAX for table reload)
     */
    public function apiGetProducts()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('products');

        $perPage = (int) ($this->query('limit') ?? 30);
        $page = max(1, (int) ($this->query('page') ?? 1));

        $filters = array_filter([
            'city_id' => $this->query('city_id'),
            'group_no' => $this->query('group_no'),
            'category' => $this->query('category'),
            'status' => $this->query('status'),
            'product_type' => $this->query('product_type'),
            'search' => $this->query('search'),
            'sort' => $this->query('sort'),
            'order' => $this->query('order'),
        ]);

        $products = $this->service->getProductsByFilters($filters, $page, $perPage);
        $totalCount = $this->service->countProductsByFilters($filters);
        $totalPages = (int) ceil($totalCount / $perPage);

        // Render HTML for rows
        $rowsHtml = renderView('sales.products.partials.table-rows', [
            'rows' => $products
        ]);

        $this->jsonResponse([
            'rows' => $rowsHtml,
            'pagination' => [
                'current' => $page,
                'total' => $totalPages,
                'total_records' => $totalCount
            ]
        ]);
    }

    /**
     * Bulk status update
     */
    public function bulkStatusUpdate()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('products');
        PermissionMiddleware::action('product_approve');

        $ids = json_decode($this->request('ids'), true);
        $status = $this->request('status');

        if (!empty($ids) && in_array($status, ['active', 'inactive'])) {
            $this->service->bulkUpdateStatus($ids, $status);
            $this->jsonResponse(['success' => true]);
        }
        $this->jsonResponse(['success' => false], 400);
    }

    /**
     * Product search API (used by estimates)
     */
    public function apiSearch()
    {
        AuthMiddleware::check();
        $filters = [
            'search' => $_GET['search'] ?? '',
            'category' => $_GET['category'] ?? '',
            'group' => $_GET['group'] ?? '',
            'city_id' => $_GET['city_id'] ?? '',
            'product_type' => $_GET['product_type'] ?? ''
        ];
        $mode = $_GET['mode'] ?? '';
        $customerId = $_GET['customer_id'] ?? null;

        $products = $this->service->searchProducts($filters);

        if ($mode === 'contract' && $customerId) {
            $projectCompIds = $this->projectService->getProjectComplimentaries($customerId);
            $allComps = $this->projectService->getComplimentaries();

            foreach ($allComps as $comp) {
                if (in_array($comp['id'], $projectCompIds)) {
                    $products[] = [
                        'id' => 'comp_' . $comp['id'],
                        'name' => $comp['name'] . ' (Complimentary)',
                        'description' => 'Complimentary Item',
                        'finish' => '',
                        'rate' => 0,
                        'discount' => 0,
                        'discounted_rate' => 0,
                        'category' => 'room',
                        'group_no' => '',
                        'city_id' => ''
                    ];
                }
            }
        }

        header('Content-Type: application/json');
        echo json_encode($products);
        exit;
    }
    /**
     * Get recent product activity log (AJAX)
     */
    public function apiGetActivityLog()
    {
        AuthMiddleware::check();
        PermissionMiddleware::page('products');

        $limit = (int) ($this->query('limit') ?? 50);
        $logs = $this->logger->getRecentActivities($limit);

        // Format dates and descriptions if needed
        foreach ($logs as &$log) {
            $log['formatted_date'] = date('d M Y, H:i', strtotime($log['created_at']));

            // Clean up description if it's too technical
            if ($log['action_type'] === 'bulk_status_changed') {
                $ids = json_decode($log['old_value'] ?? '[]', true)['ids'] ?? [];
                $status = json_decode($log['new_value'] ?? '[]', true)['status'] ?? '';
                $log['action_description'] = "Bulk updated " . count($ids) . " products to " . ucfirst($status);
            }

            // Generate Diff for updates
            $log['diff'] = [];
            if ($log['action_type'] === 'updated' && !empty($log['old_value']) && !empty($log['new_value'])) {
                $old = json_decode($log['old_value'], true);
                $new = json_decode($log['new_value'], true);

                $fieldsToTrack = ['name', 'rate', 'discount', 'status', 'category', 'finish', 'group_name', 'from_date', 'to_date'];
                foreach ($fieldsToTrack as $f) {
                    $oldVal = $old[$f] ?? null;
                    $newVal = $new[$f] ?? null;
                    if ($oldVal != $newVal && ($oldVal !== null || $newVal !== null)) {
                        $log['diff'][] = [
                            'field' => ucfirst(str_replace('_', ' ', $f)),
                            'old' => $oldVal,
                            'new' => $newVal
                        ];
                    }
                }
            }
        }

        $this->jsonResponse($logs);
    }
}
