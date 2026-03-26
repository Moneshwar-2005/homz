<?php

class ProductRepository extends BaseRepository
{
    // ─── READ ──────────────────────────────────────────────
    public function getAllProducts()
    {
        return $this->all('product_catalog', 'name ASC');
    }

    public function getProductById($id)
    {
        return $this->find('product_catalog', $id);
    }

    public function getProductsByFilters(array $filters = [], int $page = 1, int $perPage = 30): array
    {
        $sql = "SELECT pc.*, c.name as city_name, gt.group_name, gt.from_date, gt.to_date
                FROM product_catalog pc
                LEFT JOIN cities c ON c.id = pc.city_id
                LEFT JOIN group_types gt ON gt.group_no = pc.group_no
                WHERE 1=1";
        $params = [];

        if (!empty($filters['city_id'])) {
            $sql .= " AND pc.city_id = ?";
            $params[] = $filters['city_id'];
        }
        if (!empty($filters['group_no'])) {
            $sql .= " AND pc.group_no = ?";
            $params[] = $filters['group_no'];
        }
        if (!empty($filters['category'])) {
            $sql .= " AND pc.category = ?";
            $params[] = $filters['category'];
        }
        if (!empty($filters['status'])) {
            $sql .= " AND pc.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $sql .= " AND (pc.name LIKE ? OR pc.description LIKE ?)";
            $params[] = '%' . $filters['search'] . '%';
            $params[] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['product_type'])) {
            $sql .= " AND pc.product_type = ?";
            $params[] = $filters['product_type'];
        }

        $allowedSortColumns = ['name', 'category', 'finish', 'rate', 'discount', 'discounted_rate', 'status', 'product_type'];
        $sortColumn = 'pc.name';
        if (!empty($filters['sort']) && in_array($filters['sort'], $allowedSortColumns)) {
            $sortColumn = 'pc.' . $filters['sort'];
        }

        $order = 'ASC';
        if (!empty($filters['order']) && strtolower($filters['order']) === 'desc') {
            $order = 'DESC';
        }

        $limit = (int) $perPage;
        $offset = (int) (($page - 1) * $perPage);
        $sql .= " ORDER BY $sortColumn $order LIMIT $limit OFFSET $offset";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Count total products matching the same filters (for pagination).
     */
    public function countProductsByFilters(array $filters = []): int
    {
        $sql = "SELECT COUNT(*) FROM product_catalog pc WHERE 1=1";
        $params = [];

        if (!empty($filters['city_id'])) {
            $sql .= " AND pc.city_id = ?";
            $params[] = $filters['city_id'];
        }
        if (!empty($filters['group_no'])) {
            $sql .= " AND pc.group_no = ?";
            $params[] = $filters['group_no'];
        }
        if (!empty($filters['category'])) {
            $sql .= " AND pc.category = ?";
            $params[] = $filters['category'];
        }
        if (!empty($filters['status'])) {
            $sql .= " AND pc.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $sql .= " AND (pc.name LIKE ? OR pc.description LIKE ?)";
            $params[] = '%' . $filters['search'] . '%';
            $params[] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['product_type'])) {
            $sql .= " AND pc.product_type = ?";
            $params[] = $filters['product_type'];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Get the currently ongoing group for a city
     * (from_date <= today AND (to_date >= today OR to_date IS NULL))
     */
    public function getOngoingGroupForCity(int $cityId): ?array
    {
        $today = date('Y-m-d');
        $stmt = $this->db->prepare("
            SELECT * FROM group_types
            WHERE city_id = ?
              AND (from_date IS NULL OR from_date <= ?)
              AND (to_date IS NULL OR to_date >= ?)
            ORDER BY from_date DESC
            LIMIT 1
        ");
        $stmt->execute([$cityId, $today, $today]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Lightweight count for badge (no JOIN overhead).
     */
    public function getPendingRequestsCount(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM product_requests WHERE status = 'pending'");
        return (int) $stmt->fetchColumn();
    }

    public function searchProducts($filters = [])
    {
        $sql = "SELECT id, name, description, finish, rate, discount, discounted_rate, category, group_no, city_id, product_type, id as variant_id FROM product_catalog WHERE 1=1";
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
        if (!empty($filters['product_type'])) {
            $sql .= " AND (product_type = ? OR product_type IS NULL)";
            $params[] = $filters['product_type'];
        }

        $sql .= " ORDER BY name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ─── CITIES & GROUPS ──────────────────────────────────
    public function getCities()
    {
        return $this->all('cities', 'name ASC');
    }

    public function getGroupTypes()
    {
        $stmt = $this->db->query("
            SELECT gt.*, c.name as city_name 
            FROM group_types gt 
            LEFT JOIN cities c ON c.id = gt.city_id 
            ORDER BY gt.city_id, gt.from_date DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getGroupTypesByCity($cityId)
    {
        $stmt = $this->db->prepare("
            SELECT gt.*, c.name as city_name 
            FROM group_types gt 
            LEFT JOIN cities c ON c.id = gt.city_id 
            WHERE gt.city_id = ? 
            ORDER BY gt.from_date DESC
        ");
        $stmt->execute([$cityId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getGroupTypeByNo($groupNo)
    {
        return $this->find('group_types', $groupNo, 'group_no');
    }

    public function saveGroupType($data)
    {
        $groupNo = $data['group_no'] ?? null;
        unset($data['group_no']);
        if ($groupNo) {
            return $this->update('group_types', $data, $groupNo, 'group_no');
        } else {
            return $this->insert('group_types', $data);
        }
    }

    public function deleteGroupType($groupNo)
    {
        return $this->delete('group_types', $groupNo, 'group_no');
    }

    /**
     * Duplicate a group within the same city.
     * - Closes source group: sets its to_date = today
     * - New group: from_date = tomorrow, to_date = null (ongoing)
     * - Copies all products from source into the new group
     */
    public function duplicateGroup(int $sourceGroupNo, string $newGroupName): int
    {
        $source = $this->find('group_types', $sourceGroupNo, 'group_no');
        if (!$source) {
            throw new Exception("Source group not found");
        }

        $cityId = (int) $source['city_id'];
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));

        // 1. Close the source group today
        $this->update('group_types', ['to_date' => $today], $sourceGroupNo, 'group_no');

        // 2. Create the new group starting tomorrow as ongoing
        $newGroupNo = $this->insert('group_types', [
            'group_name' => $newGroupName,
            'city_id' => $cityId,
            'from_date' => $tomorrow,
            'to_date' => null,
        ]);

        if (!$newGroupNo) {
            throw new Exception("Failed to create new group");
        }

        // 3. Copy all products from source group into new group
        $stmt = $this->db->prepare("
            INSERT INTO product_catalog
                (name, description, finish, room_id, rate, type, discount, discounted_rate, city_id, group_no, category, status)
            SELECT
                name, description, finish, room_id, rate, type, discount, discounted_rate, city_id, ?, category, 'active'
            FROM product_catalog
            WHERE group_no = ? AND city_id = ?
        ");
        $stmt->execute([$newGroupNo, $sourceGroupNo, $cityId]);

        return $stmt->rowCount();
    }

    // ─── PRODUCT CRUD ─────────────────────────────────────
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

    public function bulkUpdateStatus(array $ids, string $status)
    {
        if (empty($ids))
            return false;
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("UPDATE product_catalog SET status = ? WHERE id IN ($placeholders)");
        return $stmt->execute(array_merge([$status], $ids));
    }

    // ─── PRODUCT REQUESTS (APPROVAL WORKFLOW) ─────────────
    public function getPendingRequests()
    {
        $stmt = $this->db->query("
            SELECT pr.*, COALESCE(pc.name, 'Deleted Product') as product_name, pc.category, pc.rate, pc.city_id, pc.group_no,
                   pc.finish, pc.description, pc.discount, pc.discounted_rate, pc.status as product_status, pc.product_type,
                   c.name as city_name, gt.group_name,
                   e.full_name as requested_by_name
            FROM product_requests pr
            LEFT JOIN product_catalog pc ON pc.id = pr.product_id
            LEFT JOIN cities c ON c.id = pc.city_id
            LEFT JOIN group_types gt ON gt.group_no = pc.group_no
            LEFT JOIN employee e ON e.employee_id = pr.requested_by
            WHERE pr.status = 'pending'
            ORDER BY pr.created_at DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllRequests()
    {
        $stmt = $this->db->query("
            SELECT pr.*, COALESCE(pc.name, 'Deleted Product') as product_name, pc.category, pc.rate, pc.city_id, pc.group_no,
                   pc.finish, pc.description, pc.discount, pc.discounted_rate, pc.status as product_status,
                   c.name as city_name, gt.group_name,
                   e.full_name as requested_by_name,
                   e2.full_name as approved_by_name
            FROM product_requests pr
            LEFT JOIN product_catalog pc ON pc.id = pr.product_id
            LEFT JOIN cities c ON c.id = pc.city_id
            LEFT JOIN group_types gt ON gt.group_no = pc.group_no
            LEFT JOIN employee e ON e.employee_id = pr.requested_by
            LEFT JOIN employee e2 ON e2.employee_id = pr.approved_by
            ORDER BY pr.updated_at DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createRequest($productId, $requestedBy)
    {
        return $this->insert('product_requests', [
            'product_id' => $productId,
            'requested_by' => $requestedBy,
            'status' => 'pending'
        ]);
    }

    public function getPendingRequestByProduct($productId)
    {
        $stmt = $this->db->prepare("SELECT * FROM product_requests WHERE product_id = ? AND status = 'pending' LIMIT 1");
        $stmt->execute([$productId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateRequestStatus($requestId, $status, $approvedBy, $remarks = null)
    {
        return $this->update('product_requests', [
            'status' => $status,
            'approved_by' => $approvedBy,
            'admin_remarks' => $remarks,
            'updated_at' => date('Y-m-d H:i:s')
        ], $requestId);
    }


    public function getRequestById($id)
    {
        $stmt = $this->db->prepare("
            SELECT pr.*, COALESCE(pc.name, 'Product Deleted') as product_name
            FROM product_requests pr
            LEFT JOIN product_catalog pc ON pr.product_id = pc.id
            WHERE pr.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // ─── STATS ────────────────────────────────────────────
    public function getProductStats()
    {
        $stats = [];

        $stmt = $this->db->query("SELECT COUNT(*) FROM product_catalog");
        $stats['total'] = $stmt->fetchColumn();

        $stmt = $this->db->query("SELECT COUNT(*) FROM product_catalog WHERE status = 'active'");
        $stats['active'] = $stmt->fetchColumn();

        $stmt = $this->db->query("SELECT COUNT(*) FROM product_catalog WHERE status = 'inactive'");
        $stats['inactive'] = $stmt->fetchColumn();

        $stmt = $this->db->query("SELECT COUNT(*) FROM product_requests WHERE status = 'pending'");
        $stats['pending_requests'] = $stmt->fetchColumn();

        return $stats;
    }

    public function getProductCountByCity()
    {
        $stmt = $this->db->query("
            SELECT c.name as city_name, c.id as city_id, COUNT(pc.id) as product_count
            FROM cities c
            LEFT JOIN product_catalog pc ON pc.city_id = c.id
            GROUP BY c.id, c.name
            ORDER BY c.name
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProductCountByCityAndGroup()
    {
        $stmt = $this->db->query("
            SELECT c.name as city_name, c.id as city_id, gt.group_no, gt.group_name, 
                   gt.from_date, gt.to_date, COUNT(pc.id) as product_count
            FROM group_types gt
            LEFT JOIN cities c ON c.id = gt.city_id
            LEFT JOIN product_catalog pc ON pc.group_no = gt.group_no AND pc.city_id = gt.city_id
            GROUP BY gt.group_no, gt.city_id
            ORDER BY c.name, gt.from_date
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllRoomTypes()
    {
        // Room types don't exist as a separate table; derive from categories
        return [];
    }
}
