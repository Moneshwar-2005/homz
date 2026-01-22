<?php

class EmployeeRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getAll(array $status): array
    {
        return $this->fetchEmployees([
            'status' => $status,
            'with_relationships' => true,
            'fields' => [
                'e.id',
                'u.status',
                'e.employee_id',
                'e.full_name',
                'e.official_email',
                'e.official_number',
                'e.ctc',
                'e.ctc_in_words',
                'e.date_of_joining',
                'e.job_position',
                'd.department_name',
                'd.id as department_id',
                'b.branch_name',
                'b.id as branch_id',
                'c.name AS company_name',
                'u.role'
            ],
            'order_by' => 'e.employee_id DESC'
        ]);
    }

    public function datatable(array $p)
    {
        $page    = max(1, (int)($p['page'] ?? 1));
        $perPage = max(1, (int)($p['limit'] ?? 10));
        $offset  = ($page - 1) * $perPage;

        $where = [];
        $params = [];

        if (!empty($p['search'])) {
            $where[] = "(e.full_name LIKE ? OR e.official_email LIKE ?)";
            $params[] = "%{$p['search']}%";
            $params[] = "%{$p['search']}%";
        }

        if (!empty($p['department_id'])) {
            $where[] = "e.department_id = ?";
            $params[] = $p['department_id'];
        }

        if (!empty($p['branch_id'])) {
            $where[] = "e.branch_id = ?";
            $params[] = $p['branch_id'];
        }

        if (!empty($p['job_position'])) {
            $where[] = "e.job_position = ?";
            $params[] = $p['job_position'];
        }

        if (!empty($p['city_id'])) {
            $where[] = "b.city_id = ?";
            $params[] = $p['city_id'];
        }

        if (!empty($p['status'])) {
            $status = is_array($p['status']) ? $p['status'] : explode(',', $p['status']);
            $placeholders = implode(',', array_fill(0, count($status), '?'));
            $where[] = "u.status IN ($placeholders)";
            foreach ($status as $s) {
                $params[] = $s;
            }
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $stmt = $this->db->prepare("
            SELECT SQL_CALC_FOUND_ROWS
                e.*, d.department_name, b.branch_name, c.name as city_name, u.status as user_status
            FROM employee e
            LEFT JOIN department d ON d.id = e.department_id
            LEFT JOIN branch b ON b.id = e.branch_id
            LEFT JOIN cities c ON c.id = b.city_id 
            LEFT JOIN users u ON u.employee_id = e.employee_id
            $whereSql
            ORDER BY e.id DESC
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


    public function getEmployeeById(string $employeeId): ?Employee
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM employee
            WHERE employee_id = ?
            LIMIT 1
        ");
        $stmt->execute([$employeeId]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->mapToModel($row) : null;
    }

    private function mapToModel(array $row): Employee
    {
        return new Employee($row);
    }

    public function getBranches(): array
    {
        return $this->db
            ->query("SELECT id, branch_name, city_id FROM branch")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBranchesByCity($cityId): array
    {
        $stmt = $this->db->prepare("SELECT id, branch_name FROM branch WHERE city_id = ?");
        $stmt->execute([$cityId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDepartments(): array
    {
        return $this->db
            ->query("SELECT id, department_name FROM department")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCompanies(): array
    {
        return $this->db
            ->query("SELECT id, name FROM company")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCities(): array
    {
        return $this->db
            ->query("SELECT id, name FROM cities ORDER BY name ASC")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getManagers(): array
    {
        return $this->fetchEmployees([
            'job_positions' => ['Manager', 'HR', 'MD'],
            'status' => 'Active',
            'fields' => ['e.employee_id', 'e.full_name']
        ]);
    }

    public function getJobPositions(): array
    {
        return $this->db
            ->query("
                SELECT DISTINCT job_position
                FROM employee
                ORDER BY job_position ASC;
            ")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createEmployee(array $d): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO employee 
            (employee_id, full_name, official_email, official_number,
             date_of_joining, job_position, branch_id, department_id, company_id, employee_image)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $d['employee_id'],
            $d['full_name'],
            $d['official_email'],
            $d['official_number'],
            $d['date_of_joining'],
            $d['job_position'],
            $d['branch_id'],
            $d['department_id'],
            $d['company_id'],
            'hzi.png'
        ]);

        // Create user login
        $userRepo = new UserRepository();

        $userRepo->createUser([
            'employee_id'   => $d['employee_id'],
            'email'         => $d['official_email'],
            'password_hash' => password_hash('homz@2025', PASSWORD_DEFAULT),
            'role'          => 'Employee',
            'token'         => bin2hex(random_bytes(16)),
            'status'        => 'Active'
        ]);
    }

    public function getCityIdByEmployee($employeeId)
    {
        $stmt = $this->db->prepare("SELECT b.city_id FROM employee e 
                                     JOIN branch b ON e.branch_id = b.id 
                                     WHERE e.employee_id = ?");
        $stmt->execute([$employeeId]);
        return $stmt->fetchColumn();
    }

    public function getCityName($cityId)
    {
        $stmt = $this->db->prepare("SELECT name FROM cities WHERE id = ?");
        $stmt->execute([$cityId]);
        return $stmt->fetchColumn();
    }

    public function findByEmployeeId(string $employeeId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM employee WHERE employee_id = ?");
        $stmt->execute([$employeeId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    function statusUpdate($id, $status)
    {
        $stmt = $this->db->prepare("UPDATE users SET status = ? WHERE employee_id = ?");
        $stmt->execute([
            $status,
            $id
        ]);
    }

    public function getActiveEmployees(): array
    {
        return $this->fetchEmployees([
            'status' => 'Active',
            'fields' => ['e.employee_id', 'e.full_name', 'e.job_position']
        ]);
    }

    public function getEmployeesByPositions(array $positions): array
    {
        if (empty($positions)) return [];

        return $this->fetchEmployees([
            'status' => 'Active',
            'job_positions' => $positions,
            'fields' => ['e.employee_id', 'e.full_name', 'e.job_position', 'e.branch_id', 'b.city_id']
        ]);
    }

    /**
     * Fetch employees with flexible filtering and user join
     * 
     * @param array $filters Associative array of filter criteria:
     *   - 'status' => string|array User status(es), default ['Active']
     *   - 'job_positions' => array Job positions to filter
     *   - 'job_position_like' => string LIKE pattern for job position
     *   - 'job_position_like_in' => array Array of LIKE patterns (OR condition)
     *   - 'branch_ids' => array Branch IDs to filter
     *   - 'city_ids' => array City IDs to filter (joins through branch)
     *   - 'department_ids' => array Department IDs to filter
     *   - 'employee_ids' => array Specific employee IDs
     *   - 'search' => string Search in name or email
     *   - 'fields' => array Custom fields to select (defaults to common set)
     *   - 'with_relationships' => bool Include department/branch/company/city (default false)
     *   - 'order_by' => string Order clause (default 'e.full_name ASC')
     *   - 'limit' => int Limit results
     * 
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
                c.name as company_name,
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
            $joins .= "\nLEFT JOIN company c ON e.company_id = c.id";
            $joins .= "\nLEFT JOIN cities ct ON b.city_id = ct.id";
        } elseif ($needsBranchJoin) {
            $joins .= "\nLEFT JOIN branch b ON e.branch_id = b.id";
            if (!empty($filters['city_ids'])) {
                // Only join cities table if filtering by city
                $joins .= "\nLEFT JOIN cities ct ON b.city_id = ct.id";
            }
        }

        // Build WHERE clause
        $where = [];
        $params = [];

        // Status filter
        if (!empty($filters['status'])) {
            $statuses = is_array($filters['status']) ? $filters['status'] : [$filters['status']];
            $placeholders = implode(',', array_fill(0, count($statuses), '?'));
            $where[] = "u.status IN ($placeholders)";
            $params = array_merge($params, $statuses);
        }

        // Job position filter
        if (!empty($filters['job_positions'])) {
            $positions = is_array($filters['job_positions']) ? $filters['job_positions'] : [$filters['job_positions']];
            $placeholders = implode(',', array_fill(0, count($positions), '?'));
            $where[] = "e.job_position IN ($placeholders)";
            $params = array_merge($params, $positions);
        }

        // Job position LIKE filter (single)
        if (!empty($filters['job_position_like'])) {
            $where[] = "e.job_position LIKE ?";
            $params[] = $filters['job_position_like'];
        }

        // Job position LIKE filter (multiple/array)
        if (!empty($filters['job_position_like_in'])) {
            $likes = (array)$filters['job_position_like_in'];
            $likeClauses = [];
            foreach ($likes as $like) {
                $likeClauses[] = "e.job_position LIKE ?";
                $params[] = $like;
            }
            if ($likeClauses) {
                $where[] = "(" . implode(' OR ', $likeClauses) . ")";
            }
        }

        // Branch filter
        if (!empty($filters['branch_ids'])) {
            $branches = is_array($filters['branch_ids']) ? $filters['branch_ids'] : [$filters['branch_ids']];
            $placeholders = implode(',', array_fill(0, count($branches), '?'));
            $where[] = "e.branch_id IN ($placeholders)";
            $params = array_merge($params, $branches);
        }

        // City filter (requires branch join)
        if (!empty($filters['city_ids'])) {
            $cities = is_array($filters['city_ids']) ? $filters['city_ids'] : [$filters['city_ids']];
            $placeholders = implode(',', array_fill(0, count($cities), '?'));
            $where[] = "b.city_id IN ($placeholders)";
            $params = array_merge($params, $cities);
        }

        // Department filter
        if (!empty($filters['department_ids'])) {
            $departments = is_array($filters['department_ids']) ? $filters['department_ids'] : [$filters['department_ids']];
            $placeholders = implode(',', array_fill(0, count($departments), '?'));
            $where[] = "e.department_id IN ($placeholders)";
            $params = array_merge($params, $departments);
        }

        // Employee IDs filter
        if (!empty($filters['employee_ids'])) {
            $empIds = is_array($filters['employee_ids']) ? $filters['employee_ids'] : [$filters['employee_ids']];
            $placeholders = implode(',', array_fill(0, count($empIds), '?'));
            $where[] = "e.employee_id IN ($placeholders)";
            $params = array_merge($params, $empIds);
        }

        // Search filter
        if (!empty($filters['search'])) {
            $where[] = "(e.full_name LIKE ? OR e.official_email LIKE ?)";
            $params[] = "%{$filters['search']}%";
            $params[] = "%{$filters['search']}%";
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        // Build ORDER BY
        $orderBy = $filters['order_by'] ?? 'e.full_name ASC';

        // Build LIMIT
        $limitSql = !empty($filters['limit']) ? "LIMIT " . (int)$filters['limit'] : '';

        // Execute query
        $sql = "SELECT $select 
                FROM employee e
                $joins
                $whereSql
                ORDER BY $orderBy
                $limitSql";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
