<?php

class ProductRepository extends BaseRepository
{
    public function getAllProducts()
    {
        return $this->all('product_catalog', 'name ASC');
    }

    public function getProductById($id)
    {
        return $this->find('product_catalog', $id);
    }

    public function searchProducts($filters = [])
    {
        $sql = "SELECT id, name, description, finish, rate, discount, discounted_rate, category, group_no, city_id, id as variant_id FROM product_catalog WHERE 1=1";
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
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveProduct($data)
    {
        $id = $data['id'] ?? null;
        unset($data['id']);
        if ($id) {
            return $this->update('product_catalog', $data, $id);
        } else {
            return $this->insert('product_catalog', $data);
        }
    }

    public function deleteProduct($id)
    {
        return $this->delete('product_catalog', $id);
    }

    public function getAllRoomTypes()
    {
        return $this->all('room_types', 'name ASC');
    }
}
