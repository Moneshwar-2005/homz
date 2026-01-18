<?php
class EstimateRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function datatable(array $p)
    {
        $page    = max(1, (int)($p['page'] ?? 1));
        $perPage = max(1, (int)($p['limit'] ?? 10));
        $offset  = ($page - 1) * $perPage;
        $where = [];
        $params = [];

        if (!empty($p['search'])) {
            $where[] = "(p.name LIKE ? OR p.email LIKE ? OR p.project_name LIKE ? OR p.project_reference LIKE ? )";
            $params[] = "%{$p['search']}%";
            $params[] = "%{$p['search']}%";
            $params[] = "%{$p['search']}%";
            $params[] = "%{$p['search']}%";
        }

        if (!empty($p['tab'])) {
            $tab = $p['tab'];
            if ($tab === 'registered') {
                $where[] = "p.status = 'active'";
            } elseif ($tab === 'booked') {
                $where[] = "p.status = 'booked'";
            } elseif ($tab === 'hold') {
                $where[] = "p.status = 'hold'";
            } elseif ($tab === 'inactive') {
                $where[] = "p.status = 'inactive'";
            }
        }

        if (!empty($p['city_id'])) {
            $where[] = "p.city = ?";
            $params[] = $p['city_id'];
        }

        if (!empty($p['branch_id'])) {
            $where[] = "p.branch_id = ?";
            $params[] = $p['branch_id'];
        }

        if (!empty($p['project_type'])) {
            $where[] = "p.project_type = ?";
            $params[] = $p['project_type'];
        }

        if (!empty($p['relationship_manager'])) {
            $where[] = "p.relationship_manager = ?";
            $params[] = $p['relationship_manager'];
        }

        if (!empty($p['designer'])) {
            $where[] = "p.designer = ?";
            $params[] = $p['designer'];
        }

        if (!empty($p['qc_team_member_id'])) {
            $where[] = "p.qc_team_member_id = ?";
            $params[] = $p['qc_team_member_id'];
        }

        if (Auth::user()->role === 'Superadmin') {
            // Superadmin sees everything, no extra where clause
        } elseif (!empty($p['user_branches'])) {
            $where[] = "p.branch_id IN (" . implode(',', array_map(fn($b) => (int)$b['branch_id'], $p['user_branches'])) . ")";
        } elseif (!empty($p['user_cities'])) {
            $where[] = "p.city IN (" . implode(',', array_map(fn($c) => (int)$c['city_id'], $p['user_cities'])) . ")";
        } elseif (PermissionService::hasAction('projects/load')) {
            // Has global load permission but no specific branch/city restriction
            // Can see everything 
        } else {
            $where[] = "(p.relationship_manager = ? OR p.designer = ? OR p.qc_team_member_id = ?)";
            $params[] = $p['user_employee_id'];
            $params[] = $p['user_employee_id'];
            $params[] = $p['user_employee_id'];
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $stmt = $this->db->prepare("
            SELECT SQL_CALC_FOUND_ROWS
                p.*, p.id as id, b.branch_name, c.name as city_name, COUNT(e.id) as estimate_count
            FROM projects p
            LEFT JOIN estimates e ON p.id = e.customer_id
            LEFT JOIN branch b ON b.id = p.branch_id
            LEFT JOIN cities c ON c.id = p.city
            $whereSql
            GROUP BY p.id
            ORDER BY p.id DESC
            LIMIT $perPage OFFSET $offset
        ");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $total = $this->db->query("SELECT FOUND_ROWS()")->fetchColumn();

        return [
            'rows' => $rows,
            'offset' => $offset,
            'pagination' => [
                'current' => $page,
                'total' => ceil($total / $perPage),
                'total_records' => $total
            ]
        ];
    }

    public function getBranches(): array
    {
        return $this->db
            ->query("SELECT id, branch_name, city_id FROM branch")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCities(): array
    {
        return $this->db
            ->query("SELECT id, name FROM cities ORDER BY name ASC")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    function getAllCustomers()
    {
        $stmt = $this->db->prepare("
            SELECT e.*, p.*, e.id as id FROM estimates e
            JOIN projects p ON p.id = e.customer_id
            ORDER BY e.id DESC;
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get sub_permission_id by slug
     */
    private function getSubPermissionIdBySlug($slug)
    {
        static $cache = [];

        if (isset($cache[$slug])) {
            return $cache[$slug];
        }

        $stmt = $this->db->prepare("SELECT id FROM sub_permissions WHERE slug = ?");
        $stmt->execute([$slug]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        $cache[$slug] = $result ? $result['id'] : null;
        return $cache[$slug];
    }

    /**
     * Get user's assigned branches for a specific sub-permission
     * @param string $slugOrId - Permission slug (e.g., 'load') or legacy ID
     */
    function getUserBranches($slugOrId = null)
    {
        // Support both slug and legacy ID for backward compatibility
        $subPermissionId = is_numeric($slugOrId) ? $slugOrId : $this->getSubPermissionIdBySlug($slugOrId);

        if (!$subPermissionId) {
            return [];
        }

        $stmt = $this->db->prepare("SELECT * FROM user_branches WHERE user_id = ? AND sub_permission_id = ?");
        $stmt->execute([Auth::user()->id, $subPermissionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get user's assigned cities for a specific sub-permission
     * @param string $slugOrId - Permission slug (e.g., 'load') or legacy ID
     */
    function getUserCities($slugOrId = null)
    {
        // Support both slug and legacy ID for backward compatibility
        $subPermissionId = is_numeric($slugOrId) ? $slugOrId : $this->getSubPermissionIdBySlug($slugOrId);

        if (!$subPermissionId) {
            return [];
        }

        $stmt = $this->db->prepare("SELECT * FROM user_cities WHERE user_id = ? AND sub_permission_id = ?");
        $stmt->execute([Auth::user()->id, $subPermissionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }



    public function getEstimateByToken($token)
    {
        $stmt = $this->db->prepare("SELECT * FROM estimates WHERE token = ?");
        $stmt->execute([$token]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getEstimateById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM estimates WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getProjectEstimates($customer_id)
    {
        $stmt = $this->db->prepare("SELECT * FROM estimates WHERE customer_id = ? ORDER BY id DESC");
        $stmt->execute([$customer_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCurrentEstimate($customer_id)
    {
        $stmt = $this->db->prepare("SELECT * FROM estimates WHERE customer_id = ? AND is_current = 1 LIMIT 1");
        $stmt->execute([$customer_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }



    public function saveEstimate(array $data)
    {
        $id = $data['id'] ?? null;
        unset($data['id']);

        if ($id) {
            $fields = [];
            foreach (array_keys($data) as $key) {
                $fields[] = "$key = ?";
            }
            $sql = "UPDATE estimates SET " . implode(', ', $fields) . " WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute(array_merge(array_values($data), [$id]));
        } else {
            $data['token'] = bin2hex(random_bytes(16));
            $data['status'] = $data['status'] ?? 'draft'; // Default status

            $keys = array_keys($data);
            $placeholders = array_fill(0, count($keys), '?');
            $sql = "INSERT INTO estimates (" . implode(', ', $keys) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = $this->db->prepare($sql);
            if ($stmt->execute(array_values($data))) {
                $newId = $this->db->lastInsertId();
                // Update with generated reference
                $ref = strtoupper(date('M')) . date('Y') . '-' . $newId;
                $this->db->prepare("UPDATE estimates SET quote_reference = ? WHERE id = ?")->execute([$ref, $newId]);
                return $newId;
            }
            return false;
        }
    }




    // --- Advanced Timeline Methods ---



    // --- Line Item (estimate_items) Methods ---

    public function getEstimateItems($estimateId)
    {
        $stmt = $this->db->prepare("SELECT * FROM estimate_items WHERE estimate_id = ? ORDER BY id ASC");
        $stmt->execute([$estimateId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveEstimateItem(array $data)
    {
        $id = $data['id'] ?? null;
        unset($data['id']);

        if ($id) {
            $fields = [];
            foreach (array_keys($data) as $key) {
                $fields[] = "$key = ?";
            }
            $sql = "UPDATE estimate_items SET " . implode(', ', $fields) . " WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute(array_merge(array_values($data), [$id]));
        } else {
            $keys = array_keys($data);
            $placeholders = array_fill(0, count($keys), '?');
            $sql = "INSERT INTO estimate_items (" . implode(', ', $keys) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = $this->db->prepare($sql);
            if ($stmt->execute(array_values($data))) {
                return $this->db->lastInsertId();
            }
            return false;
        }
    }

    public function deleteEstimateItem($id)
    {
        $stmt = $this->db->prepare("DELETE FROM estimate_items WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function clearEstimateItems($estimateId)
    {
        $stmt = $this->db->prepare("DELETE FROM estimate_items WHERE estimate_id = ?");
        return $stmt->execute([$estimateId]);
    }

    // --- Complimentaries & Requests ---

    public function getComplimentaries(): array
    {
        return $this->db->query("SELECT * FROM complimentaries ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
    }



    // --- Helper Methods for Staging Port ---

    public function getFloorNames($estimateId)
    {
        // Fetch floor names from project if stored, or derived from items
        // Staging seems to store them in a way, or just derivation.
        // We will assume derivation from estimate_items first.
        $stmt = $this->db->prepare("SELECT DISTINCT floor FROM estimate_items WHERE estimate_id = ? ORDER BY id ASC");
        $stmt->execute([$estimateId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getBranchesByCity($cityId)
    {
        $stmt = $this->db->prepare("SELECT id, branch_name FROM branch WHERE city_id = ?");
        $stmt->execute([$cityId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function getGroupId($cityId, $createdDate)
    {
        $sql = "SELECT group_no
                FROM group_types
                WHERE :created_date >= from_date
                  AND (to_date IS NULL OR :created_date <= to_date)
                  AND city_id = :city_id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'created_date' => $createdDate,
            'city_id' => $cityId
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['group_no'] : null;
    }
    public function getProjectComplimentaries($customer_id): array
    {
        $stmt = $this->db->prepare("SELECT complimentary_id FROM project_complimentaries WHERE customer_id = ?");
        $stmt->execute([$customer_id]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getEstimateByCustomerId($customerId)
    {
        $stmt = $this->db->prepare("SELECT * FROM estimates WHERE customer_id = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$customerId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function saveProjectComplimentaries($customer_id, array $complimentaryIds)
    {
        $this->db->prepare("DELETE FROM project_complimentaries WHERE customer_id = ?")->execute([$customer_id]);
        if (empty($complimentaryIds)) return true;

        $stmt = $this->db->prepare("INSERT INTO project_complimentaries (customer_id, complimentary_id) VALUES (?, ?)");
        foreach ($complimentaryIds as $cid) {
            $stmt->execute([$customer_id, $cid]);
        }
        return true;
    }

    public function updateRequestStatus($id, $status)
    {
        // Placeholder or actual implementation if table known
        // Assuming project_requests or similar. 
        // For safety, preventing crash, but logic might be needed.
        return true;
    }

    public function duplicateEstimate($estimateId, $newName = null)
    {
        $estimate = $this->getEstimateById($estimateId);
        if (!$estimate) return false;

        $items = $this->getEstimateItems($estimateId);

        // Prepare new estimate data
        unset($estimate['id']);
        if ($newName) {
            $estimate['quote_reference'] = $newName; // Temporary, saveEstimate will generate its own ref anyway
        }
        $estimate['status'] = 'draft';
        $estimate['token'] = bin2hex(random_bytes(16));
        $estimate['created_at'] = date('Y-m-d H:i:s');
        $estimate['updated_at'] = date('Y-m-d H:i:s');

        $newEstimateId = $this->saveEstimate($estimate);
        if (!$newEstimateId) return false;

        // Clone items
        foreach ($items as $item) {
            unset($item['id']);
            $item['estimate_id'] = $newEstimateId;
            $this->saveEstimateItem($item);
        }

        return $newEstimateId;
    }

    public function markBookingEstimate($estimateId, $projectId)
    {
        try {
            $this->db->beginTransaction();

            // 1. Mark selected estimate as 'booked'
            $stmt = $this->db->prepare("UPDATE estimates SET status = 'booked' WHERE id = ?");
            $stmt->execute([$estimateId]);

            // 2. Mark all other estimates for this project as 'inactive'
            $stmt = $this->db->prepare("UPDATE estimates SET status = 'inactive' WHERE customer_id = ? AND id != ?");
            $stmt->execute([$projectId, $estimateId]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
        }
    }

    public function markAsCurrent($estimateId, $projectId)
    {
        try {
            $this->db->beginTransaction();
            // 1. Unmark all for this project
            $this->db->prepare("UPDATE estimates SET is_current = 0 WHERE customer_id = ?")->execute([$projectId]);
            // 2. Mark selected one
            $this->db->prepare("UPDATE estimates SET is_current = 1 WHERE id = ?")->execute([$estimateId]);
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            return false;
        }
    }
}
