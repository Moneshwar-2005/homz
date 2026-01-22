<?php

class ProductRepository
{
    protected $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function getAllProducts()
    {
        $stmt = $this->pdo->query("SELECT * FROM product_catalog ORDER BY name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProductById($id)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM product_catalog WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        return $product;
    }

    public function searchProducts($filters = [])
    {
        $sql = "
            SELECT 
                id, 
                name, 
                description, 
                finish, 
                rate, 
                discount, 
                discounted_rate, 
                category, 
                group_no, 
                city_id,
                id as variant_id
            FROM product_catalog
            WHERE 1=1
        ";

        $params = [];

        if (!empty($filters['search'])) {
            $sql .= " AND name LIKE ?";
            $params[] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['category'])) {
            $sql .= " AND category = ?";
            $params[] = $filters['category'];
        }

        if (!empty($filters['city_id'])) {
            $sql .= " AND (city_id = ? OR city_id IS NULL)";
            $params[] = $filters['city_id'];
        }

        if (!empty($filters['group'])) {
            $sql .= " AND (group_no = ? OR group_no IS NULL)";
            $params[] = $filters['group'];
        }

        $sql .= " ORDER BY name ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveProduct($data)
    {
        try {
            $this->pdo->beginTransaction();

            $id = $data['id'] ?? null;

            if ($id) {
                // Update
                $sql = "UPDATE product_catalog SET 
                        name = ?, description = ?, category = ?, city_id = ?, group_no = ?,
                        finish = ?, rate = ?, discount = ?, discounted_rate = ?
                        WHERE id = ?";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([
                    $data['name'],
                    $data['description'],
                    $data['category'],
                    $data['city_id'] ?? null,
                    $data['group_no'] ?? null,
                    $data['finish'] ?? null,
                    $data['rate'] ?? 0,
                    $data['discount'] ?? 0,
                    $data['discounted_rate'] ?? 0,
                    $id
                ]);
            } else {
                // Insert
                $sql = "INSERT INTO product_catalog (
                        name, description, category, city_id, group_no,
                        finish, rate, discount, discounted_rate
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([
                    $data['name'],
                    $data['description'],
                    $data['category'],
                    $data['city_id'] ?? null,
                    $data['group_no'] ?? null,
                    $data['finish'] ?? null,
                    $data['rate'] ?? 0,
                    $data['discount'] ?? 0,
                    $data['discounted_rate'] ?? 0
                ]);
                $id = $this->pdo->lastInsertId();
            }

            $this->pdo->commit();
            return $id;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function deleteProduct($id)
    {
        $stmt = $this->pdo->prepare("DELETE FROM product_catalog WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getAllRoomTypes()
    {
        $stmt = $this->pdo->query("SELECT * FROM room_types ORDER BY name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
