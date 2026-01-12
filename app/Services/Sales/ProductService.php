<?php

class ProductService
{
    protected $repository;

    public function __construct()
    {
        $this->repository = new ProductRepository();
    }

    public function getAllProducts()
    {
        return $this->repository->getAllProducts();
    }

    public function getProductById($id)
    {
        return $this->repository->getProductById($id);
    }

    public function searchProducts($filters)
    {
        return $this->repository->searchProducts($filters);
    }

    public function saveProduct($data)
    {
        // Add any validation logic here
        // Calculate discounted rate if not provided?
        if (isset($data['rate']) && isset($data['discount'])) {
            $rate = floatval($data['rate']);
            $discount = floatval($data['discount']);
            $data['discounted_rate'] = $rate - ($rate * ($discount / 100));
        }

        return $this->repository->saveProduct($data);
    }

    public function deleteProduct($id)
    {
        return $this->repository->deleteProduct($id);
    }

    public function getAllRoomTypes()
    {
        return $this->repository->getAllRoomTypes();
    }
}
