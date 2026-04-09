<?php
class EstimateRepository extends BaseRepository
{
    public function datatable(array $p)
    {
        $page = max(1, (int) ($p['page'] ?? 1));
        $perPage = max(1, (int) ($p['limit'] ?? 10));
        $offset = ($page - 1) * $perPage;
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
            if ($tab === 'registered')
                $where[] = "p.status = 'active'";
            elseif ($tab === 'booked')
                $where[] = "p.status = 'booked'";
            elseif ($tab === 'hold')
                $where[] = "p.status = 'hold'";
            elseif ($tab === 'inactive')
                $where[] = "p.status = 'inactive'";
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

        // Role-based filters using project_team
        if (!empty($p['relationship_manager'])) {
            $where[] = "EXISTS (SELECT 1 FROM project_team pt WHERE pt.project_id = p.id AND pt.employee_id = ? AND pt.role = 'Relationship Manager' AND pt.status = 'active')";
            $params[] = $p['relationship_manager'];
        }
        if (!empty($p['designer'])) {
            $where[] = "EXISTS (SELECT 1 FROM project_team pt WHERE pt.project_id = p.id AND pt.employee_id = ? AND pt.role = 'Designer' AND pt.status = 'active')";
            $params[] = $p['designer'];
        }
        if (!empty($p['qc_team_member_id'])) {
            $where[] = "EXISTS (SELECT 1 FROM project_team pt WHERE pt.project_id = p.id AND pt.employee_id = ? AND pt.role = 'QC' AND pt.status = 'active')";
            $params[] = $p['qc_team_member_id'];
        }
        if (!empty($p['created_month'])) {
            $where[] = "DATE_FORMAT(p.created_at, '%Y-%m') = ?";
            $params[] = $p['created_month'];
        }
        if (!empty($p['booking_month'])) {
            $where[] = "DATE_FORMAT(p.booking_date, '%Y-%m') = ?";
            $params[] = $p['booking_month'];
        }
        if (!empty($p['qc_status'])) {
            $where[] = "p.qc_status = ?";
            $params[] = $p['qc_status'];
        }

        $isAdminRole = in_array(strtolower($_SESSION['user_role'] ?? ''), ['admin', 'superadmin']);
        if ($isAdminRole || PermissionService::hasAction('admin')) {
            // No extra filter
        } elseif (!empty($p['user_branches'])) {
            $where[] = "p.branch_id IN (" . implode(',', array_map(fn($b) => (int) $b['branch_id'], $p['user_branches'])) . ")";
        } elseif (!empty($p['user_cities'])) {
            $where[] = "p.city IN (" . implode(',', array_map(fn($c) => (int) $c['city_id'], $p['user_cities'])) . ")";
        } elseif (PermissionService::hasAction('load')) {
            // Global load
        } else {
            $where[] = "EXISTS (SELECT 1 FROM project_team pt WHERE pt.project_id = p.id AND pt.employee_id = ? AND pt.status = 'active')";
            $params[] = $p['user_employee_id'];
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        // Sorting
        $allowedSort = [
            'project_reference' => 'p.project_reference',
            'name' => 'p.name',
            'project_name' => 'p.project_name',
            'branch_name' => 'b.branch_name',
            'city_name' => 'c.name',
            'status' => 'p.status'
        ];

        $sort = $p['sort'] ?? '';
        $order = (isset($p['order']) && strtolower($p['order']) === 'asc') ? 'ASC' : 'DESC';
        $orderBy = "p.id DESC"; // Default

        if (!empty($sort) && isset($allowedSort[$sort])) {
            $orderBy = $allowedSort[$sort] . " " . $order;
        }

        $stmt = $this->db->prepare("
            SELECT SQL_CALC_FOUND_ROWS p.*, p.id as id, b.branch_name, c.name as city_name, COUNT(e.id) as estimate_count,
                   (SELECT GROUP_CONCAT(CONCAT(e.full_name, ' (', pt.role, ')') SEPARATOR ', ')
                    FROM project_team pt JOIN employee e ON pt.employee_id = e.employee_id
                    WHERE pt.project_id = p.id AND pt.status = 'active') as team_summary
            FROM projects p
            LEFT JOIN estimates e ON p.id = e.customer_id
            LEFT JOIN branch b ON b.id = p.branch_id
            LEFT JOIN cities c ON c.id = p.city
            $whereSql GROUP BY p.id ORDER BY $orderBy LIMIT $perPage OFFSET $offset
        ");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $total = $this->db->query("SELECT FOUND_ROWS()")->fetchColumn();

        return ['rows' => $rows, 'offset' => $offset, 'pagination' => ['current' => $page, 'total' => ceil($total / $perPage), 'total_records' => $total]];
    }

    public function getAllCustomers()
    {
        return $this->db->query("SELECT e.*, p.*, e.id as id FROM estimates e JOIN projects p ON p.id = e.customer_id ORDER BY e.id DESC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getEstimateByToken($token)
    {
        $stmt = $this->db->prepare("SELECT e.*, p.name as customer_name, p.project_name, p.relationship_manager, p.project_reference, p.branch_id, p.city as city_id FROM estimates e LEFT JOIN projects p ON e.customer_id = p.id WHERE e.token = ?");
        $stmt->execute([$token]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getEstimateById($id)
    {
        $stmt = $this->db->prepare("SELECT e.*, p.name as client_name, p.project_name
                                    FROM estimates e 
                                    JOIN projects p ON e.customer_id = p.id
                                    WHERE e.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function searchEstimates($query)
    {
        $q = "%$query%";
        // Search by project name, customer name, or estimate label/ref
        $sql = "SELECT e.id, e.estimate_label, e.quote_reference, e.project_cost, e.gst_percentage, e.created_at,
                       p.project_name, p.name as client_name
                FROM estimates e
                JOIN projects p ON e.customer_id = p.id
                WHERE (p.project_name LIKE ? OR p.name LIKE ? OR e.estimate_label LIKE ? OR e.quote_reference LIKE ?)
                ORDER BY e.created_at DESC
                LIMIT 20";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$q, $q, $q, $q]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function getProjectEstimates($customer_id)
    {
        $stmt = $this->db->prepare("
            SELECT e.*, 
            COALESCE(e.proposal_date, e.created_at) as proposal_date,
            (SELECT GROUP_CONCAT(COALESCE(s.step_name, t.task_name) SEPARATOR ', ') 
             FROM project_timeline_tracking t 
             LEFT JOIN timeline_master_steps s ON t.step_id = s.id
             WHERE t.estimate_id = e.id) as linked_step_names 
            FROM estimates e 
            WHERE e.customer_id = ? 
            ORDER BY e.id DESC
        ");
        $stmt->execute([$customer_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function getCurrentEstimate($customerId)
    {
        $stmt = $this->db->prepare("SELECT * FROM estimates WHERE customer_id = ? AND status NOT IN ('inactive', 'lost', 'snapshot') ORDER BY (is_locked = 0) DESC, id DESC LIMIT 1");
        $stmt->execute([$customerId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function saveEstimate(array $data)
    {
        // 1. Resolve ID (handle both keys)
        $id = $data['id'] ?? $data['estimate_id'] ?? null;
        if (empty($id))
            $id = null; // Ensure empty string becomes null

        $isOption = !empty($data['is_option']);
        $sourceRef = $data['source_reference'] ?? null;

        // 2. Clean Data for DB
        unset($data['id']);
        unset($data['estimate_id']);
        unset($data['is_option']);
        unset($data['source_reference']);
        unset($data['project_id']);
        unset($data['items_json']);
        unset($data['complimentary_ids']);
        unset($data['group_id']);
        unset($data['name']);
        unset($data['is_final']);
        unset($data['client_name']);
        unset($data['project_name']);
        unset($data['customer_name']);

        if ($id) {
            $this->update('estimates', $data, $id);
            return $id;
        } else {
            $data['token'] = bin2hex(random_bytes(16));
            $data['status'] = $data['status'] ?? 'active';
            $newId = $this->insert('estimates', $data);

            if ($newId) {
                $monthStr = strtoupper(date('M'));
                $yearStr = date('Y');
                $prefix = "{$monthStr}{$yearStr}-";
                
                $stmt = $this->db->prepare("SELECT quote_reference FROM estimates WHERE quote_reference LIKE ? ORDER BY id DESC LIMIT 1");
                $stmt->execute([$prefix . '%']);
                $lastRef = $stmt->fetchColumn();
                
                if ($lastRef) {
                    $parts = explode('-', $lastRef);
                    $lastNum = (int) end($parts);
                    $nextNum = str_pad($lastNum + 1, 4, '0', STR_PAD_LEFT);
                } else {
                    $nextNum = '0001';
                }
                
                $ref = $prefix . $nextNum;
                $label = "Estimate-" . $newId;
                $this->update('estimates', ['quote_reference' => $ref, 'estimate_label' => $label], $newId);
                return $newId;
            }
            return false;
        }
    }

    public function getEstimateByCustomerId($customerId)
    {
        $stmt = $this->db->prepare("SELECT * FROM estimates WHERE customer_id = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$customerId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function markBookingEstimate($estimateId, $projectId)
    {
        try {
            $this->db->beginTransaction();
            
            // 1. Mark this one as Booked and Lock it under Booking Milestone
            $this->update('estimates', [
                'status' => 'booked',
                'is_locked' => 1,
                'estimate_type' => 'Booking',
                'estimate_label' => 'Booking',
                'updated_at' => date('Y-m-d H:i:s')
            ], $estimateId);

            // 2. Note: Requirement changed - do NOT mark other estimates as inactive anymore.
            // Keeping them available in the working list per user request.

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction())
                $this->db->rollBack();
            return false;
        }
    }

    public function markAsCurrent($estimateId, $projectId)
    {
        try {
            $this->db->beginTransaction();
            $this->update('estimates', ['is_current' => 0], $projectId, 'customer_id');
            $this->update('estimates', ['is_current' => 1], $estimateId);
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction())
                $this->db->rollBack();
            return false;
        }
    }

    public function lockEstimate($estimateId, $stepId, $stageNumber, $lockEstimateType = null)
    {
        $updateFields = [
            'is_locked' => 1,
            'locked_at_step_id' => $stepId,
            'locked_at_stage' => $stageNumber,
            'is_current' => 0
        ];

        if ($lockEstimateType) {
            $updateFields['estimate_type'] = $lockEstimateType;
        }

        return $this->update('estimates', $updateFields, $estimateId);
    }

    public function lockAllProjectEstimates($projectId, $stepId, $stageNumber)
    {
        return $this->update('estimates', [
            'is_locked' => 1,
            'locked_at_step_id' => $stepId,
            'locked_at_stage' => $stageNumber
        ], $projectId, 'customer_id');
    }

    public function duplicateEstimate($estimateId)
    {
        $old = $this->getEstimateById($estimateId);
        if (!$old)
            return false;

        $items = $this->getItems($estimateId);

        try {
            $this->db->beginTransaction();

            $new = $old;
            unset($new['id']);
            unset($new['created_at']);
            unset($new['updated_at']);
            $new['token'] = bin2hex(random_bytes(16));
            $new['is_locked'] = 0;
            $new['locked_at_step_id'] = null;
            $new['locked_at_stage'] = null;
            $new['is_current'] = 0; // Drafts are NOT current by default. The locked contract remains current.
            $new['parent_estimate_id'] = $estimateId;
            $new['status'] = 'active';

            $newId = $this->insert('estimates', $new);
            if (!$newId)
                throw new Exception("Failed to insert new estimate");

            $newRef = strtoupper(date('M')) . date('Y') . '-' . $newId;
            $this->update('estimates', ['quote_reference' => $newRef, 'estimate_label' => $old['estimate_label'] ?? null], $newId);

            foreach ($items as $item) {
                unset($item['id']);
                unset($item['created_at']);
                $item['estimate_id'] = $newId;
                $this->insert('estimate_items', $item);
            }

            $this->db->commit();
            return $newId;
        } catch (Exception $e) {
            if ($this->db->inTransaction())
                $this->db->rollBack();
            return false;
        }
    }

    /* ======================
       ESTIMATE ITEMS
    ======================= */
    public function getItems($estimateId)
    {
        $stmt = $this->db->prepare("SELECT * FROM estimate_items WHERE estimate_id = ? AND product_name IS NOT NULL AND TRIM(product_name) != '' ORDER BY sort_order ASC, id ASC");
        $stmt->execute([$estimateId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveItem(array $data)
    {
        // Map Frontend Keys to DB Columns
        if (isset($data['name'])) {
            $data['product_name'] = $data['name'];
            unset($data['name']);
        }
        if (isset($data['description'])) {
            $data['product_description'] = $data['description'];
            unset($data['description']);
        }

        $id = $data['id'] ?? null;
        unset($data['id']);

        // Ensure empty ID doesn't try to update
        if (empty($id)) {
            return $this->insert('estimate_items', $data);
        }

        // For updates, return the ID if successful, otherwise false
        $result = $this->update('estimate_items', $data, $id);
        return $result ? $id : false;
    }

    public function deleteItem($id)
    {
        return $this->delete('estimate_items', $id);
    }
    public function clearItemsByEstimateId($estimateId)
    {
        return $this->delete('estimate_items', $estimateId, 'estimate_id');
    }
    public function getFloorNames($estimateId)
    {
        $stmt = $this->db->prepare("SELECT DISTINCT floor FROM estimate_items WHERE estimate_id = ? ORDER BY id ASC");
        $stmt->execute([$estimateId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /* ======================
       ACTIVITY LOGS
    ======================= */
    public function logActivity($data): bool
    {
        return (bool) $this->insert('estimate_activity_log', $data);
    }

    public function getEstimateActivities(int $estimateId, ?int $limit = null): array
    {
        $sql = "SELECT eal.*, e.full_name as user_name, u.email as user_email FROM estimate_activity_log eal LEFT JOIN users u ON eal.user_id = u.id LEFT JOIN employee e ON u.employee_id = e.employee_id WHERE eal.estimate_id = ? ORDER BY eal.created_at DESC";
        if ($limit)
            $sql .= " LIMIT ?";
        $stmt = $this->db->prepare($sql);
        $limit ? $stmt->execute([$estimateId, $limit]) : $stmt->execute([$estimateId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function markOthersAsRegistered($customerId, $excludeId)
    {
        // Update ONLY 'active' estimates to 'registered'.
        // This preserves 'booked', 'draft', 'lost', 'on_hold'.
        // 'active' implies submitted to client but not yet decided.
        $stmt = $this->db->prepare("UPDATE estimates SET status = 'registered' WHERE customer_id = ? AND id != ? AND status = 'active'");
        return $stmt->execute([$customerId, $excludeId]);
    }

    public function findEstimateByProjectAndDate($projectId, $createdAt)
    {
        $stmt = $this->db->prepare("SELECT id FROM estimates WHERE customer_id = ? AND created_at = ? LIMIT 1");
        $stmt->execute([$projectId, $createdAt]);
        return $stmt->fetchColumn();
    }

    public function getEstimateItems($estimateId)
    {
        return $this->getItems($estimateId);
    }

    public function getProjectComplimentaries($customerId)
    {
        $stmt = $this->db->prepare("SELECT complimentary_id FROM project_complimentaries WHERE customer_id = ?");
        try {
            $stmt->execute([$customerId]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (Exception $e) {
            return [];
        }
    }

    public function getProjectComplimentaryDetails($customerId): array
    {
        $stmt = $this->db->prepare("SELECT c.*, pc.apply_cash_discount FROM project_complimentaries pc JOIN complimentaries c ON pc.complimentary_id = c.id WHERE pc.customer_id = ?");
        $stmt->execute([$customerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getEstimateComplimentaryDetails($estimateId): array
    {
        $stmt = $this->db->prepare("SELECT c.*, pc.apply_cash_discount FROM project_complimentaries pc JOIN complimentaries c ON pc.complimentary_id = c.id WHERE pc.estimate_id = ?");
        $stmt->execute([$estimateId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getComplimentaries()
    {
        return $this->all('complimentaries');
    }
    public function saveProjectComplimentaries($customerId, array $complimentaryData, $estimateId = null)
    {
        try {
            $this->db->beginTransaction();
            
            // Delete existing for this project (or estimate if specific)
            $where = "customer_id = ?";
            $params = [$customerId];
            if ($estimateId) {
                $where .= " AND estimate_id = ?";
                $params[] = $estimateId;
            }
            $stmt = $this->db->prepare("DELETE FROM project_complimentaries WHERE $where");
            $stmt->execute($params);

            foreach ($complimentaryData as $item) {
                $this->insert('project_complimentaries', [
                    'customer_id' => $customerId,
                    'estimate_id' => $estimateId,
                    'complimentary_id' => $item['id'],
                    'apply_cash_discount' => $item['cashback']
                ]);
            }

            // Sync with Rooms: Remove items from estimate_items that are no longer authorized
            if ($estimateId) {
                $newIds = array_column($complimentaryData, 'id');
                if (empty($newIds)) {
                     // None selected -> Remove all complimentary items from rooms
                     $syncStmt = $this->db->prepare("DELETE FROM estimate_items WHERE estimate_id = ? AND complimentary_id IS NOT NULL");
                     $syncStmt->execute([$estimateId]);
                } else {
                     $placeholders = implode(',', array_fill(0, count($newIds), '?'));
                     $syncStmt = $this->db->prepare("DELETE FROM estimate_items WHERE estimate_id = ? AND complimentary_id IS NOT NULL AND complimentary_id NOT IN ($placeholders)");
                     $syncStmt->execute(array_merge([$estimateId], $newIds));
                }
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            return false;
        }
    }
}
