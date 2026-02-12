<?php

class ProductController
{
    protected ProductService $service;
    protected ProjectService $projectService;

    public function __construct(ProductService $service, ProjectService $projectService)
    {
        $this->service = $service;
        $this->projectService = $projectService;
    }

    public function index()
    {
        AuthMiddleware::check();
        $products = $this->service->getAllProducts();
        view('sales.products.index', ['products' => $products, 'title' => 'Product Management'], 'app');
    }

    public function create()
    {
        AuthMiddleware::check();
        $roomTypes = $this->service->getAllRoomTypes();
        view('sales.products.form', ['roomTypes' => $roomTypes, 'title' => 'Add Product'], 'app');
    }

    public function store()
    {
        AuthMiddleware::check();
        $data = $_POST;
        if (!empty($data)) {
            $this->service->saveProduct($data);
            header('Location: /sales/products');
            exit;
        }
    }

    public function edit()
    {
        AuthMiddleware::check();
        $id = $_GET['id'] ?? null;
        if ($id) {
            $product = $this->service->getProductById($id);
            $roomTypes = $this->service->getAllRoomTypes();
            view('sales.products.form', [
                'product' => $product,
                'roomTypes' => $roomTypes,
                'title' => 'Edit Product'
            ], 'app');
        } else {
            header('Location: /sales/products');
            exit;
        }
    }

    public function update()
    {
        AuthMiddleware::check();
        $data = $_POST;
        if (!empty($data) && !empty($data['id'])) {
            $this->service->saveProduct($data);
            header('Location: /sales/products');
            exit;
        }
    }

    public function delete()
    {
        AuthMiddleware::check();
        $id = $_POST['id'] ?? null;
        if ($id) {
            $this->service->deleteProduct($id);
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
            exit;
        }
    }

    public function apiSearch()
    {
        AuthMiddleware::check();
        $filters = [
            'search' => $_GET['search'] ?? '',
            'category' => $_GET['category'] ?? '',
            'group' => $_GET['group'] ?? '',
            'city_id' => $_GET['city_id'] ?? ''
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
}
