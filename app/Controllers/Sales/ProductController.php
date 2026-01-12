<?php

class ProductController
{
    protected $service;

    public function __construct()
    {
        $this->service = new ProductService();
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
            // Manual instantiation to access Project/Estimate logic
            global $pdo;
            $projectRepo = new ProjectRepository();
            $estRepo = new EstimateRepository();
            $empRepo = new EmployeeRepository();
            $projectService = new ProjectService($projectRepo, $estRepo, $empRepo);

            $projectCompIds = $projectService->getProjectComplimentaries($customerId);

            // Get all complimentaries from ProjectRepo (using helper method or raw query if needed, 
            // but we added getComplimentaries to ProjectRepo earlier)
            $allComps = $projectRepo->getComplimentaries();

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
