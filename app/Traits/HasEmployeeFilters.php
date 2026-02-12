<?php

trait HasEmployeeFilters
{
    /**
     * Fetch employees with flexible filtering and user join
     * 
     * @param array $filters Associative array of filter criteria
     * @return array Array of employee records
     */
    public function fetchEmployees(array $filters = []): array
    {
        // Default filters
        $filters = array_merge([
            'status' => ['Active'],
            'with_relationships' => false,
            'order_by' => 'e.full_name ASC'
        ], $filters);

        // Build SELECT clause
        if (!empty($filters['fields'])) {
            $select = implode(', ', $filters['fields']);
        } elseif ($filters['with_relationships']) {
            $select = "e.*, 
                u.status as user_status,
                u.role,
                d.department_name, 
                b.branch_name, 
                ct.name as city_name";
        } else {
            $select = "e.employee_id, e.full_name, e.job_position, e.branch_id, u.status as user_status";
        }

        // Build JOIN clause
        $joins = "JOIN users u ON e.employee_id = u.employee_id";

        // Determine if we need branch/city joins
        $needsBranchJoin = $filters['with_relationships']
            || !empty($filters['city_ids'])
            || !empty($filters['branch_ids'])
            || (!empty($filters['fields']) && (
                in_array('b.city_id', $filters['fields']) ||
                in_array('b.branch_name', $filters['fields']) ||
                array_filter($filters['fields'], fn($f) => str_starts_with($f, 'b.'))
            ));

        if ($filters['with_relationships']) {
            $joins .= "\nLEFT JOIN department d ON e.department_id = d.id";
            $joins .= "\nLEFT JOIN branch b ON e.branch_id = b.id";
            $joins .= "\nLEFT JOIN cities ct ON b.city_id = ct.id";
        } elseif ($needsBranchJoin) {
            $joins .= "\nLEFT JOIN branch b ON e.branch_id = b.id";
            if (!empty($filters['city_ids'])) {
                $joins .= "\nLEFT JOIN cities ct ON b.city_id = ct.id";
            }
        }

        // Build WHERE clause
        $where = [];
        $params = [];

        if (!empty($filters['status'])) {
            $statuses = is_array($filters['status']) ? $filters['status'] : [$filters['status']];
            $placeholders = implode(',', array_fill(0, count($statuses), '?'));
            $where[] = "u.status IN ($placeholders)";
            $params = array_merge($params, $statuses);
        }

        if (!empty($filters['job_positions'])) {
            $positions = is_array($filters['job_positions']) ? $filters['job_positions'] : [$filters['job_positions']];
            $placeholders = implode(',', array_fill(0, count($positions), '?'));
            $where[] = "e.job_position IN ($placeholders)";
            $params = array_merge($params, $positions);
        }

        if (!empty($filters['job_position_like'])) {
            $where[] = "e.job_position LIKE ?";
            $params[] = $filters['job_position_like'];
        }

        if (!empty($filters['job_position_like_in'])) {
            $likes = (array) $filters['job_position_like_in'];
            $likeClauses = [];
            foreach ($likes as $like) {
                $likeClauses[] = "e.job_position LIKE ?";
                $params[] = $like;
            }
            if ($likeClauses) {
                $where[] = "(" . implode(' OR ', $likeClauses) . ")";
            }
        }

        if (!empty($filters['branch_ids'])) {
            $branches = is_array($filters['branch_ids']) ? $filters['branch_ids'] : [$filters['branch_ids']];
            $placeholders = implode(',', array_fill(0, count($branches), '?'));
            $where[] = "e.branch_id IN ($placeholders)";
            $params = array_merge($params, $branches);
        }

        if (!empty($filters['city_ids'])) {
            $cities = is_array($filters['city_ids']) ? $filters['city_ids'] : [$filters['city_ids']];
            $placeholders = implode(',', array_fill(0, count($cities), '?'));
            $where[] = "b.city_id IN ($placeholders)";
            $params = array_merge($params, $cities);
        }

        if (!empty($filters['department_ids'])) {
            $departments = is_array($filters['department_ids']) ? $filters['department_ids'] : [$filters['department_ids']];
            $placeholders = implode(',', array_fill(0, count($departments), '?'));
            $where[] = "e.department_id IN ($placeholders)";
            $params = array_merge($params, $departments);
        }

        if (!empty($filters['employee_ids'])) {
            $empIds = is_array($filters['employee_ids']) ? $filters['employee_ids'] : [$filters['employee_ids']];
            $placeholders = implode(',', array_fill(0, count($empIds), '?'));
            $where[] = "e.employee_id IN ($placeholders)";
            $params = array_merge($params, $empIds);
        }

        if (!empty($filters['search'])) {
            $where[] = "(e.full_name LIKE ? OR e.official_email LIKE ?)";
            $params[] = "%{$filters['search']}%";
            $params[] = "%{$filters['search']}%";
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $orderBy = $filters['order_by'] ?? 'e.full_name ASC';
        $limitSql = !empty($filters['limit']) ? "LIMIT " . (int) $filters['limit'] : '';

        $sql = "SELECT $select FROM employee e $joins $whereSql ORDER BY $orderBy $limitSql";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
