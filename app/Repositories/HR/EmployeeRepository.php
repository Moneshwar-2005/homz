<?php

class EmployeeRepository extends BaseRepository
{
    use HasEmployeeFilters;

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
        $page = max(1, (int) ($p['page'] ?? 1));
        $perPage = max(1, (int) ($p['limit'] ?? 10));
        $offset = ($page - 1) * $perPage;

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
            foreach ($status as $s)
                $params[] = $s;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $stmt = $this->db->prepare("
            SELECT SQL_CALC_FOUND_ROWS e.*, d.department_name, b.branch_name, c.name as city_name, u.status as user_status
            FROM employee e
            LEFT JOIN department d ON d.id = e.department_id
            LEFT JOIN branch b ON b.id = e.branch_id
            LEFT JOIN cities c ON c.id = b.city_id 
            LEFT JOIN users u ON u.employee_id = e.employee_id
            $whereSql ORDER BY e.id DESC LIMIT $perPage OFFSET $offset
        ");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $total = $this->db->query("SELECT FOUND_ROWS()")->fetchColumn();

        return ['rows' => $rows, 'offset' => $offset, 'pagination' => ['current' => $page, 'total' => ceil($total / $perPage), 'total_records' => $total]];
    }

    public function getEmployeeById(string $employeeId): ?Employee
    {
        $row = $this->find('employee', $employeeId, 'employee_id');
        return $row ? new Employee($row) : null;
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
        return $this->db->query("SELECT DISTINCT job_position FROM employee ORDER BY job_position ASC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createEmployee(array $d): void
    {
        $this->insert('employee', [
            'employee_id' => $d['employee_id'],
            'full_name' => $d['full_name'],
            'official_email' => $d['official_email'],
            'official_number' => $d['official_number'],
            'date_of_joining' => $d['date_of_joining'],
            'job_position' => $d['job_position'],
            'branch_id' => $d['branch_id'] ?? null,
            'department_id' => $d['department_id'] ?? null,
            'company_id' => $d['company_id'] ?? null,
            'employee_image' => 'hzi.png'
        ]);

        (new UserRepository())->createUser([
            'employee_id' => $d['employee_id'],
            'email' => $d['official_email'],
            'password_hash' => password_hash('homz@2025', PASSWORD_DEFAULT),
            'role' => 'Employee',
            'token' => bin2hex(random_bytes(16)),
            'status' => 'Active'
        ]);
    }

    public function findByEmployeeId(string $employeeId): ?array
    {
        return $this->find('employee', $employeeId, 'employee_id') ?: null;
    }

    public function statusUpdate($id, $status)
    {
        $this->update('users', ['status' => $status], $id, 'employee_id');
    }

    public function getActiveEmployees(): array
    {
        return $this->fetchEmployees(['status' => 'Active', 'fields' => ['e.employee_id', 'e.full_name', 'e.job_position']]);
    }

    public function getEmployeesByPositions(array $positions): array
    {
        return empty($positions) ? [] : $this->fetchEmployees(['status' => 'Active', 'job_positions' => $positions, 'fields' => ['e.employee_id', 'e.full_name', 'e.job_position', 'e.branch_id', 'b.city_id']]);
    }

    public function getAdmins(): array
    {
        return $this->db->query("SELECT DISTINCT employee_id FROM users WHERE role IN ('SuperAdmin', 'Admin') AND status = 'Active'")->fetchAll(PDO::FETCH_COLUMN);
    }
}
