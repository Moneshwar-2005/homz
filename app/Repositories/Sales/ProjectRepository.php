<?php
class ProjectRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getProjectByToken($token)
    {
        $stmt = $this->db->prepare("
            SELECT p.*, 
                   c.name as city_name, 
                   b.branch_name,
                   rm.full_name as rm_name,
                   des.full_name as designer_name,
                   qc.full_name as qc_name
            FROM projects p
            LEFT JOIN cities c ON p.city = c.id
            LEFT JOIN branch b ON p.branch_id = b.id
            LEFT JOIN employee rm ON p.relationship_manager = rm.employee_id
            LEFT JOIN employee des ON p.designer = des.employee_id
            LEFT JOIN employee qc ON p.qc_team_member_id = qc.employee_id
            WHERE p.token = ?
        ");
        $stmt->execute([$token]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getProjectByBookingToken($token)
    {
        $stmt = $this->db->prepare("
            SELECT p.*, 
                   c.name as city_name, 
                   b.branch_name,
                   rm.full_name as rm_name,
                   des.full_name as designer_name,
                   qc.full_name as qc_name
            FROM projects p
            LEFT JOIN cities c ON p.city = c.id
            LEFT JOIN branch b ON p.branch_id = b.id
            LEFT JOIN employee rm ON p.relationship_manager = rm.employee_id
            LEFT JOIN employee des ON p.designer = des.employee_id
            LEFT JOIN employee qc ON p.qc_team_member_id = qc.employee_id
            WHERE p.booking_token = ? OR p.token = ?
        ");
        $stmt->execute([$token, $token]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getProjectById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function saveProject(array $data)
    {
        $id = $data['id'] ?? null;
        unset($data['id']);

        if ($id) {
            $fields = [];
            foreach (array_keys($data) as $key) {
                $fields[] = "$key = ?";
            }
            $sql = "UPDATE projects SET " . implode(', ', $fields) . " WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute(array_merge(array_values($data), [$id]));
        } else {
            $data['token'] = bin2hex(random_bytes(16));
            $data['status'] = $data['status'] ?? 'active'; // Default status

            if (!empty($data['city'])) {
                $data['price_group_id'] = $this->getGroupId($data['city'], date('Y-m-d'));
            }

            $keys = array_keys($data);
            $placeholders = array_fill(0, count($keys), '?');
            $sql = "INSERT INTO projects (" . implode(', ', $keys) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = $this->db->prepare($sql);
            if ($stmt->execute(array_values($data))) {
                $newId = $this->db->lastInsertId();
                // Update with generated reference
                // Format: MMMYYYY-ID (e.g. DEC2025-2492)
                $ref = strtoupper(date('M')) . date('Y') . '-' . $newId;
                $this->db->prepare("UPDATE projects SET project_reference = ? WHERE id = ?")->execute([$ref, $newId]);

                return ['id' => $newId, 'token' => $data['token']];
            }
            return false;
        }
    }

    public function updateStatusByToken($token, $status)
    {
        $stmt = $this->db->prepare("UPDATE projects SET status = ? WHERE token = ?");
        return $stmt->execute([$status, $token]);
    }

    public function getTimeline($customer_id)
    {
        $stmt = $this->db->prepare("SELECT * FROM project_timeline WHERE customer_id = ? ORDER BY event_date DESC, created_at DESC");
        $stmt->execute([$customer_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDocuments($customer_id)
    {
        $stmt = $this->db->prepare("SELECT * FROM project_documents WHERE customer_id = ? ORDER BY created_at DESC");
        $stmt->execute([$customer_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getReceipts($customer_id)
    {
        $stmt = $this->db->prepare("SELECT * FROM project_receipts WHERE customer_id = ? ORDER BY payment_date DESC");
        $stmt->execute([$customer_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveTimeline($data)
    {
        $stmt = $this->db->prepare("INSERT INTO project_timeline (customer_id, title, description, event_date, created_by) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['customer_id'],
            $data['title'],
            $data['description'],
            $data['event_date'],
            Auth::user()->id
        ]);
    }

    public function saveReceipt($data)
    {
        $stmt = $this->db->prepare("INSERT INTO project_receipts (customer_id, amount, payment_date, payment_mode, transaction_ref, remarks, payment_stage) VALUES (?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['customer_id'],
            $data['amount'],
            $data['payment_date'],
            $data['payment_mode'],
            $data['transaction_ref'],
            $data['remarks'],
            $data['payment_stage'] ?? null
        ]);
    }

    public function saveDocument($data)
    {
        $stmt = $this->db->prepare("INSERT INTO project_documents (customer_id, title, file_path, uploaded_by) VALUES (?, ?, ?, ?)");
        return $stmt->execute([
            $data['customer_id'],
            $data['title'],
            $data['file_path'],
            $data['uploaded_by'] ?? ($_SESSION['user_id'] ?? 0)
        ]);
    }



    public function getDocumentById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM project_documents WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function deleteDocument($id)
    {
        $stmt = $this->db->prepare("DELETE FROM project_documents WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // --- Advanced Timeline Methods ---

    public function getMasterSteps()
    {
        return $this->db->query("SELECT * FROM timeline_master_steps ORDER BY stage_number ASC, step_order ASC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTrackingTimeline($customer_id)
    {
        // Fetch tracking data joined with master steps
        $stmt = $this->db->prepare("
            SELECT t.*, m.stage_number, m.stage_label, m.step_name, m.step_order, m.is_conditional, m.gap_days, m.payment_percentage,
                   m.requires_2d, m.requires_3d, m.requires_material_list
            FROM project_timeline_tracking t
            JOIN timeline_master_steps m ON t.step_id = m.id
            WHERE t.customer_id = ?
            ORDER BY m.stage_number ASC, m.step_order ASC
        ");
        $stmt->execute([$customer_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function clearProjectTimeline($customer_id)
    {
        $stmt = $this->db->prepare("DELETE FROM project_timeline_tracking WHERE customer_id = ?");
        return $stmt->execute([$customer_id]);
    }

    public function createTrackingEntry($customer_id, $stepId, $plannedDate)
    {
        $stmt = $this->db->prepare("INSERT INTO project_timeline_tracking (customer_id, step_id, planned_date, status) VALUES (?, ?, ?, 'pending')");
        return $stmt->execute([$customer_id, $stepId, $plannedDate]);
    }

    public function updateTrackingDate($id, $date, $moms = null, $comments = null, $status = 'pending', $paidAmount = null, $isPaid = 0, $paymentDate = null, $files = [])
    {
        $fields = [
            "rescheduled_date = ?",
            "moms = ?",
            "delay_comments = ?",
            "status = ?",
            "paid_amount = ?",
            "is_paid = ?",
            "payment_date = ?"
        ];
        $params = [$date, $moms, $comments, $status, $paidAmount, $isPaid, $paymentDate];

        if (!empty($files['file_2d'])) {
            $fields[] = "file_2d = ?";
            $params[] = $files['file_2d'];
        }
        if (!empty($files['file_3d'])) {
            $fields[] = "file_3d = ?";
            $params[] = $files['file_3d'];
        }
        if (!empty($files['file_material_list'])) {
            $fields[] = "file_material_list = ?";
            $params[] = $files['file_material_list'];
        }

        $params[] = $id;
        $sql = "UPDATE project_timeline_tracking SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function getTrackingEntry($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM project_timeline_tracking WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // --- Complimentaries ---

    public function getComplimentaries(): array
    {
        return $this->db->query("SELECT * FROM complimentaries ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProjectComplimentaryDetails($customer_id): array
    {
        $stmt = $this->db->prepare("
            SELECT c.* 
            FROM project_complimentaries pc
            JOIN complimentaries c ON pc.complimentary_id = c.id
            WHERE pc.customer_id = ?
        ");
        $stmt->execute([$customer_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProjectComplimentaries($customer_id): array
    {
        $stmt = $this->db->prepare("SELECT complimentary_id FROM project_complimentaries WHERE customer_id = ?");
        $stmt->execute([$customer_id]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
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

    public function saveBookingData($projectId, $data)
    {
        $sql = "UPDATE projects SET 
                booking_date = ?, 
                designer = ?, 
                payment_proof_path = ?, 
                plan_pdf_path = ?,
                booking_token = ?,
                proposal_pdf_path = ?,
                status = 'booked'
                WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['booking_date'],
            $data['designer_id'],
            $data['payment_proof_path'],
            $data['plan_pdf_path'],
            $data['booking_token'],
            $data['proposal_pdf_path'] ?? null,
            $projectId
        ]);
    }

    public function finalizeClientSignoff($projectId, $data)
    {
        $stmt = $this->db->prepare("UPDATE projects SET 
                name = ?,
                contact_no = ?,
                alternate_no = ?,
                present_address = ?,
                pan_number = ?, 
                gst_number = ?, 
                project_name = ?,
                house_type = ?,
                bhk_type = ?,
                flat_no = ?,
                project_address = ?,
                client_signature_path = ?
                WHERE id = ?");
        return $stmt->execute([
            $data['name'] ?? null,
            $data['contact_no'] ?? null,
            $data['alternate_no'] ?? null,
            $data['present_address'] ?? null,
            $data['pan_number'] ?? null,
            $data['gst_number'] ?? null,
            $data['project_name'] ?? null,
            $data['house_type'] ?? null,
            $data['bhk_type'] ?? null,
            $data['flat_no'] ?? null,
            $data['project_address'] ?? null,
            $data['client_signature_path'] ?? null,
            $projectId
        ]);
    }

    public function getGroupId($cityId, $createdDate)
    {
        $sql = "SELECT group_no
                FROM group_types
                WHERE ? >= from_date
                  AND (to_date IS NULL OR ? <= to_date)
                  AND city_id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$createdDate, $createdDate, $cityId]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['group_no'] : null;
    }

    // --- Dashboard Aggregation Methods ---

    public function getProjectAnalytics(array $filters = [])
    {
        $where = "WHERE 1=1";
        $params = [];

        if (!empty($filters['city'])) {
            $where .= " AND p.city = ?";
            $params[] = $filters['city'];
        }
        if (!empty($filters['branch'])) {
            $where .= " AND p.branch_id = ?";
            $params[] = $filters['branch'];
        }

        // 1. KPIs
        // Total and Active Projects
        $sql = "SELECT 
                    COUNT(*) as total, 
                    SUM(CASE WHEN status IN ('active', 'wip') THEN 1 ELSE 0 END) as active 
                FROM projects p $where";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $projectCounts = $stmt->fetch(PDO::FETCH_ASSOC);

        // Financials (Total Estimate Value & Collected)
        // Note: Joining estimates for value, payments for receipts
        $sqlValue = "
            SELECT SUM(e.project_cost) 
            FROM projects p
            JOIN estimates e ON p.id = e.customer_id AND e.active_status = 'active' 
            $where AND p.status != 'cancelled'
        ";
        $stmt = $this->db->prepare($sqlValue);
        $stmt->execute($params);
        $totalValue = $stmt->fetchColumn() ?: 0;

        $sqlCollected = "
            SELECT SUM(r.amount) 
            FROM projects p
            JOIN project_receipts r ON p.id = r.customer_id
            $where
        ";
        $stmt = $this->db->prepare($sqlCollected);
        $stmt->execute($params);
        $collectedAmount = $stmt->fetchColumn() ?: 0;

        // Conversion Rate (Approximation: Booked / (Active Leads + Booked))
        // Assuming 'pending' status in projects implies a lead/prospect if strictly cleaner data not available
        // Or using estimates count. Let's use Estimates vs Projects.
        $totalEstimates = $this->db->query("SELECT COUNT(*) FROM estimates")->fetchColumn();
        $conversionRate = $totalEstimates > 0 ? ($projectCounts['total'] / $totalEstimates) * 100 : 0;

        $kpi = [
            'total_projects' => $projectCounts['total'],
            'active_projects' => $projectCounts['active'],
            'total_value' => $totalValue,
            'collected_amount' => $collectedAmount,
            'pending_amount' => $totalValue - $collectedAmount,
            'conversion_rate' => $conversionRate
        ];

        // 2. Funnel (Leads -> Estimates -> Booked)
        // Leads: All inactive/pending projects + estimates without projects
        // Using simplified metrics for now
        $funnel = [
            'leads' => $totalEstimates + 50, // Mocking +50 for uncaptured leads if no lead table
            'estimates' => $totalEstimates,
            'booked' => $projectCounts['total']
        ];

        // 3. Stages Distribution
        // Group by high-level stages. Assuming columns or timeline status mappings.
        // If 'timeline_stage' exists in projects, use it. Else use 'status'.
        $sqlStages = "SELECT status, COUNT(*) as count FROM projects p $where GROUP BY status";
        $stmt = $this->db->prepare($sqlStages);
        $stmt->execute($params);
        $rawStages = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        // Normalize keys if needed
        $stages = [
            'Design' => ($rawStages['design'] ?? 0) + ($rawStages['active'] ?? 0),
            'Production' => $rawStages['production'] ?? 0,
            'Execution' => $rawStages['execution'] ?? 0,
            'Handover' => $rawStages['completed'] ?? 0
        ];

        // 4. Booking Trend (Last 6 Months)
        $bookingTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = date('Y-m-01', strtotime("-$i months"));
            $monthEnd = date('Y-m-t', strtotime("-$i months"));
            $monthLabel = date('M', strtotime("-$i months"));

            $sqlTrend = "SELECT COUNT(*) FROM projects p $where AND created_at BETWEEN ? AND ?";
            $stmt = $this->db->prepare($sqlTrend);
            // Must merge params with date range
            $trendParams = array_merge($params, [$monthStart, $monthEnd]);
            $stmt->execute($trendParams);
            $bookingTrend[$monthLabel] = $stmt->fetchColumn();
        }

        // 5. Top Branches by Revenue
        // Joining branch table
        $sqlBranches = "
            SELECT b.branch_name as name, SUM(e.project_cost) as revenue
            FROM projects p
            JOIN branch b ON p.branch_id = b.id
            JOIN estimates e ON p.id = e.customer_id AND e.active_status = 'active'
            $where
            GROUP BY b.branch_name
            ORDER BY revenue DESC
            LIMIT 5
        ";
        $stmt = $this->db->prepare($sqlBranches);
        $stmt->execute($params);
        $topBranches = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 6. Monthly Revenue Trend (Last 6 Months)
        $revenueTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = date('Y-m-01', strtotime("-$i months"));
            $monthEnd = date('Y-m-t', strtotime("-$i months"));
            $monthLabel = date('M Y', strtotime("-$i months"));

            $sqlRevenue = "SELECT COALESCE(SUM(e.project_cost), 0) 
                          FROM projects p 
                          JOIN estimates e ON p.id = e.customer_id AND e.active_status = 'active'
                          $where AND p.created_at BETWEEN ? AND ?";
            $stmt = $this->db->prepare($sqlRevenue);
            $revenueParams = array_merge($params, [$monthStart, $monthEnd]);
            $stmt->execute($revenueParams);
            $revenueTrend[$monthLabel] = $stmt->fetchColumn();
        }

        // 7. Top Designers (by project count)
        $sqlDesigners = "
            SELECT 
                e.full_name as designer_name,
                COUNT(p.id) as project_count,
                COALESCE(SUM(est.project_cost), 0) as total_revenue
            FROM projects p
            JOIN employee e ON p.designer = e.id
            LEFT JOIN estimates est ON p.id = est.customer_id AND est.active_status = 'active'
            $where AND p.status = 'booked'
            GROUP BY p.designer, e.full_name
            ORDER BY project_count DESC
            LIMIT 5
        ";
        $stmt = $this->db->prepare($sqlDesigners);
        $stmt->execute($params);
        $topDesigners = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 8. Payment Collection Status
        $sqlPaymentStatus = "
            SELECT 
                COUNT(CASE WHEN r.amount >= (e.project_cost * 0.9) THEN 1 END) as fully_paid,
                COUNT(CASE WHEN r.amount < (e.project_cost * 0.9) AND r.amount > 0 THEN 1 END) as partially_paid,
                COUNT(CASE WHEN r.amount IS NULL OR r.amount = 0 THEN 1 END) as unpaid
            FROM projects p
            LEFT JOIN estimates e ON p.id = e.customer_id AND e.active_status = 'active'
            LEFT JOIN (
                SELECT customer_id, SUM(amount) as amount 
                FROM project_receipts 
                GROUP BY customer_id
            ) r ON p.id = r.customer_id
            $where AND p.status = 'booked'
        ";
        $stmt = $this->db->prepare($sqlPaymentStatus);
        $stmt->execute($params);
        $paymentStatus = $stmt->fetch(PDO::FETCH_ASSOC);

        // 9. Average Project Value
        $sqlAvgValue = "
            SELECT AVG(e.project_cost) as avg_value
            FROM projects p
            JOIN estimates e ON p.id = e.customer_id AND e.active_status = 'active'
            $where AND p.status = 'booked'
        ";
        $stmt = $this->db->prepare($sqlAvgValue);
        $stmt->execute($params);
        $avgProjectValue = $stmt->fetchColumn() ?: 0;

        // 10. Project Type Distribution
        $sqlProjectTypes = "
            SELECT project_type, COUNT(*) as count
            FROM projects p
            $where AND project_type IS NOT NULL
            GROUP BY project_type
            ORDER BY count DESC
        ";
        $stmt = $this->db->prepare($sqlProjectTypes);
        $stmt->execute($params);
        $projectTypes = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        return [
            'kpi' => $kpi,
            'funnel' => $funnel,
            'stages' => $stages,
            'booking_trend' => $bookingTrend,
            'top_branches' => $topBranches,
            'revenue_trend' => $revenueTrend,
            'top_designers' => $topDesigners,
            'payment_status' => $paymentStatus,
            'avg_project_value' => $avgProjectValue,
            'project_types' => $projectTypes
        ];
    }

    public function getDesignerAvailability($filters = [])
    {
        $repo = new \EmployeeRepository();
        $params = [
            'status' => 'Active',
            'job_position_like' => '%Designer%',
            'fields' => ['e.full_name as designer_name', 'e.employee_id', 'b.branch_name', 'c.name as city_name', 'e.job_position'],
            'order_by' => 'e.full_name ASC'
        ];

        // Handle Branch/City Permissions
        if (!empty($filters['user_branches'])) {
            $allowedBranches = array_column($filters['user_branches'], 'branch_id');
            if (!empty($filters['branch'])) {
                // Intersect permission branches with selected branch
                $params['branch_ids'] = array_intersect($allowedBranches, [$filters['branch']]);
            } else {
                $params['branch_ids'] = $allowedBranches;
            }
        } elseif (!empty($filters['user_cities'])) {
            $allowedCities = array_column($filters['user_cities'], 'city_id');
            if (!empty($filters['city'])) {
                $params['city_ids'] = array_intersect($allowedCities, [$filters['city']]);
            } else {
                $params['city_ids'] = $allowedCities;
            }
        } else {
            // No permissions set, just use filters
            if (!empty($filters['city'])) {
                $params['city_ids'] = [$filters['city']];
            }
            if (!empty($filters['branch'])) { // Logic change: originally AND if both set? Original was additive.
                $params['branch_ids'] = [$filters['branch']];
                // fetchEmployees ANDs branch_ids and city_ids if both present.
                // Original: branch_id IN (city_branches) AND branch_id = filter
                // fetch: WHERE b.city_id IN (...) AND e.branch_id IN (...)
                // This is correct.
            }
        }

        // Handle explicit branch filter if not handled by permissions above (e.g. admin view)
        if (empty($filters['user_branches']) && !empty($filters['branch'])) {
            $params['branch_ids'] = [$filters['branch']];
        }

        $employees = $repo->fetchEmployees($params);

        if (empty($employees)) return [];

        $empIds = array_column($employees, 'employee_id');
        $placeholders = implode(',', array_fill(0, count($empIds), '?'));

        // Fetch all active/booked/hold projects for these employees
        // Also get the current active step (first pending step)
        $projectSql = "
            SELECT 
                p.id,
                p.project_name, 
                p.status, 
                p.designer as designer_id,
                (
                    SELECT s.step_name 
                    FROM project_timeline_tracking t 
                    JOIN timeline_master_steps s ON t.step_id = s.id 
                    WHERE t.customer_id = p.id AND t.status = 'pending' 
                    ORDER BY s.step_order ASC LIMIT 1
                ) as current_step,
                (
                    SELECT MAX(planned_date) 
                    FROM project_timeline_tracking 
                    WHERE customer_id = p.id
                ) as end_date
            FROM projects p
            WHERE p.designer IN ($placeholders)
              AND p.status IN ('active', 'ongoing', 'booked', 'hold')
        ";

        $stmt = $this->db->prepare($projectSql);
        $stmt->execute($empIds);
        $allProjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Map projects to designers
        $designerProjects = [];
        foreach ($allProjects as $proj) {
            $designerProjects[$proj['designer_id']][] = $proj;
        }

        foreach ($employees as &$d) {
            $d['projects'] = $designerProjects[$d['employee_id']] ?? [];
            $d['active_count'] = 0;
            $d['hold_count'] = 0;
            $d['booked_count'] = 0;
            $d['latest_end_date'] = null;

            if (!empty($d['projects'])) {
                foreach ($d['projects'] as $p) {
                    if ($p['status'] === 'hold') {
                        $d['hold_count']++;
                    } elseif ($p['status'] === 'booked') {
                        $d['booked_count']++;
                    } else {
                        $d['active_count']++;
                    }
                }
                $dates = array_filter(array_column($d['projects'], 'end_date'));
                if (!empty($dates)) {
                    $d['latest_end_date'] = max($dates);
                }
            }
        }

        return $employees;
    }

    public function getEmployeeWorkload(array $employeeIds): array
    {
        if (empty($employeeIds)) return [];
        $placeholders = implode(',', array_fill(0, count($employeeIds), '?'));

        $sql = "
            SELECT 
                designer as employee_id,
                status,
                COUNT(*) as count
            FROM projects 
            WHERE designer IN ($placeholders)
              AND status IN ('active', 'ongoing', 'booked', 'hold')
            GROUP BY designer, status
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($employeeIds);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $workload = [];
        foreach ($employeeIds as $id) {
            $workload[$id] = [
                'active' => 0,
                'hold' => 0,
                'booked' => 0,
                'total' => 0
            ];
        }

        foreach ($results as $row) {
            $id = $row['employee_id'];
            $count = (int)$row['count'];
            $status = $row['status'];

            if ($status === 'hold') {
                $workload[$id]['hold'] += $count;
            } elseif ($status === 'booked') {
                $workload[$id]['booked'] += $count;
            } else {
                $workload[$id]['active'] += $count;
            }
            $workload[$id]['total'] += $count;
        }

        return $workload;
    }

    public function getDashboardStats()
    {
        // 1. Active Projects Count
        $activeProjects = $this->db->query("SELECT COUNT(*) FROM projects WHERE status IN ('active', 'ongoing')")->fetchColumn();

        // 2. Pending Timeline Tasks (Global)
        $pendingTasks = $this->db->query("SELECT COUNT(*) FROM project_timeline_tracking WHERE status = 'pending'")->fetchColumn();

        // 3. Current Month Revenue (Sum of receipts)
        $startOfMonth = date('Y-m-01');
        $endOfMonth = date('Y-m-t');
        $stmt = $this->db->prepare("SELECT SUM(amount) FROM project_receipts WHERE payment_date BETWEEN ? AND ?");
        $stmt->execute([$startOfMonth, $endOfMonth]);
        $revenue = $stmt->fetchColumn() ?: 0;

        // 4. Activity Feed (Last 5 events)
        // Combining Timeline updates and Receipts for a feed
        // This is a simplified union.
        // For now, let's just get the last 5 timeline completions.
        $recentActivity = $this->db->query("
            SELECT t.rescheduled_date as event_date, s.step_name as title, p.project_name
            FROM project_timeline_tracking t
            JOIN timeline_master_steps s ON t.step_id = s.id
            JOIN projects p ON t.customer_id = p.id
            WHERE t.status = 'completed'
            ORDER BY t.updated_at DESC
            LIMIT 5
        ")->fetchAll(PDO::FETCH_ASSOC);

        // 5. Active Leads
        $activeLeads = $this->db->query("SELECT COUNT(*) FROM estimates WHERE status = 'active'")->fetchColumn();

        // 6. Upcoming Deadlines (Next 7 days, from project_timeline_tracking)
        // Assuming 'planned_date' is the deadline for a step.
        $upcomingDeadlines = $this->db->query("
            SELECT t.planned_date, s.step_name, p.project_name
            FROM project_timeline_tracking t
            JOIN timeline_master_steps s ON t.step_id = s.id
            JOIN projects p ON t.customer_id = p.id
            WHERE t.status = 'pending' 
              AND t.planned_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
            ORDER BY t.planned_date ASC
            LIMIT 5
        ")->fetchAll(PDO::FETCH_ASSOC);

        // 7. Project Status Distribution
        $statusBreakdown = $this->db->query("
            SELECT status, COUNT(*) as count 
            FROM projects 
            GROUP BY status
        ")->fetchAll(PDO::FETCH_KEY_PAIR);

        // 8. Module Stats (HR & Requests)
        $totalEmployees = $this->db->query("
            SELECT COUNT(*) 
            FROM employee e 
            JOIN users u ON e.employee_id = u.employee_id 
            WHERE u.status = 'Active'
        ")->fetchColumn();
        // Check for 'attendance' table existence logic or try/catch. Assuming table exists based on controller.
        $presentEmployees = 0;
        try {
            $presentEmployees = $this->db->query("SELECT COUNT(*) FROM attendance WHERE date = CURDATE() AND status = 'present'")->fetchColumn();
        } catch (\Exception $e) { /* Ignore if table missing */
        }

        $pendingRequests = 0;
        try {
            $pendingRequests = $this->db->query("SELECT COUNT(*) FROM raise_requests WHERE request_status = 'pending'")->fetchColumn();
        } catch (\Exception $e) { /* Ignore */
        }

        return [
            'active_projects' => $activeProjects,
            'pending_tasks' => $pendingTasks,
            'revenue_this_month' => $revenue,
            'active_leads' => $activeLeads,
            'recent_activity' => $recentActivity,
            'upcoming_deadlines' => $upcomingDeadlines,
            'project_status' => $statusBreakdown,
            'total_employees' => $totalEmployees,
            'present_employees' => $presentEmployees,
            'pending_requests' => $pendingRequests
        ];
    }

    public function getAllCities()
    {
        return $this->db->query("SELECT id, name FROM cities ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getFilteredCities(array $cityIds)
    {
        if (empty($cityIds)) return [];
        $ids = implode(',', array_map('intval', $cityIds));
        return $this->db->query("SELECT id, name FROM cities WHERE id IN ($ids) ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllBranches()
    {
        return $this->db->query("SELECT id, branch_name FROM branch ORDER BY branch_name ASC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getFilteredBranches(array $branchIds)
    {
        if (empty($branchIds)) return [];
        $ids = implode(',', array_map('intval', $branchIds));
        return $this->db->query("SELECT id, branch_name FROM branch WHERE id IN ($ids) ORDER BY branch_name ASC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBranchCityId($branchId)
    {
        $stmt = $this->db->prepare("SELECT city_id FROM branch WHERE id = ?");
        $stmt->execute([(int)$branchId]);
        return $stmt->fetchColumn();
    }
}
