<?php
class ProjectRepository extends BaseRepository
{
    public function getProjectByToken($token)
    {
        $stmt = $this->db->prepare("
            SELECT p.*, c.name as city_name, b.branch_name, rm.full_name as rm_name, des.full_name as designer_name, qc.full_name as qc_name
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
            SELECT p.*, c.name as city_name, b.branch_name, rm.full_name as rm_name, des.full_name as designer_name, qc.full_name as qc_name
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
        return $this->find('projects', $id);
    }

    public function saveProject(array $data)
    {
        $id = $data['id'] ?? null;
        unset($data['id']);

        if ($id) {
            $this->update('projects', $data, $id);
            return true;
        } else {
            $data['token'] = bin2hex(random_bytes(16));
            $data['status'] = $data['status'] ?? 'active';
            if (!empty($data['city']))
                $data['price_group_id'] = $this->getGroupId($data['city'], date('Y-m-d'));

            $newId = $this->insert('projects', $data);
            if ($newId) {
                $ref = strtoupper(date('M')) . date('Y') . '-' . $newId;
                $this->update('projects', ['project_reference' => $ref], $newId);
                return ['id' => $newId, 'token' => $data['token']];
            }
            return false;
        }
    }

    public function updateStatusByToken($token, $status)
    {
        return $this->update('projects', ['status' => $status], $token, 'token');
    }

    public function getTimeline($customer_id)
    {
        $stmt = $this->db->prepare("SELECT * FROM project_timeline WHERE customer_id = ? ORDER BY event_date DESC, created_at DESC");
        $stmt->execute([$customer_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveTimeline($data)
    {
        return $this->insert('project_timeline', [
            'customer_id' => $data['customer_id'],
            'title' => $data['title'],
            'description' => $data['description'],
            'event_date' => $data['event_date'],
            'created_by' => Auth::user()->id
        ]);
    }

    public function getReceipts($customer_id)
    {
        $stmt = $this->db->prepare("SELECT * FROM project_receipts WHERE customer_id = ? ORDER BY payment_date DESC");
        $stmt->execute([$customer_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveReceipt($data)
    {
        return $this->insert('project_receipts', [
            'customer_id' => $data['customer_id'],
            'amount' => $data['amount'],
            'payment_date' => $data['payment_date'],
            'payment_mode' => $data['payment_mode'],
            'transaction_ref' => $data['transaction_ref'],
            'remarks' => $data['remarks'],
            'payment_stage' => $data['payment_stage'] ?? null
        ]);
    }

    public function getDocuments($customer_id)
    {
        $stmt = $this->db->prepare("SELECT * FROM project_documents WHERE customer_id = ? ORDER BY created_at DESC");
        $stmt->execute([$customer_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveDocument($data)
    {
        return $this->insert('project_documents', [
            'customer_id' => $data['customer_id'],
            'title' => $data['title'],
            'file_path' => $data['file_path'],
            'uploaded_by' => $data['uploaded_by'] ?? ($_SESSION['user_id'] ?? 0)
        ]);
    }

    public function getDocumentById($id)
    {
        return $this->find('project_documents', $id);
    }
    public function deleteDocument($id)
    {
        return $this->delete('project_documents', $id);
    }
    public function getMasterSteps()
    {
        return $this->all('timeline_master_steps', 'stage_number ASC, step_order ASC');
    }

    public function getTrackingTimeline($customer_id)
    {
        $stmt = $this->db->prepare("
            SELECT t.*, 
                   COALESCE(m.stage_number, 99) as stage_number, 
                   COALESCE(m.stage_label, 'Custom Tasks') as stage_label, 
               CASE WHEN t.task_name IS NOT NULL AND t.task_name != '' THEN t.task_name ELSE m.step_name END as step_name,
               m.step_order, m.is_conditional, m.gap_days, m.payment_percentage,
                   m.requires_2d, m.requires_3d, m.requires_material_list
            FROM project_timeline_tracking t
            LEFT JOIN timeline_master_steps m ON t.step_id = m.id
            WHERE t.customer_id = ?
            ORDER BY t.sort_order ASC, m.stage_number ASC, m.step_order ASC, t.created_at ASC
        ");
        $stmt->execute([$customer_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function clearProjectTimeline($customer_id)
    {
        return $this->delete('project_timeline_tracking', $customer_id, 'customer_id');
    }

    public function createTrackingEntry($customer_id, $stepId, $plannedDate, $taskName = null, $sortOrder = 0, $status = 'pending', $isPaid = 0, $paidAmount = 0)
    {
        return $this->insert('project_timeline_tracking', [
            'customer_id' => $customer_id,
            'step_id' => $stepId,
            'task_name' => $taskName,
            'planned_date' => $plannedDate,
            'sort_order' => $sortOrder,
            'status' => $status,
            'is_paid' => $isPaid,
            'paid_amount' => $paidAmount
        ]);
    }

    public function updateTrackingDate($id, $date, $moms = null, $comments = null, $status = 'pending', $paidAmount = null, $isPaid = 0, $paymentDate = null, $files = [], $estimateId = null)
    {
        // Strict Sanitization
        $id = is_array($id) ? ($id[0] ?? 0) : $id;
        $date = is_array($date) ? ($date[0] ?? date('Y-m-d')) : $date;
        $paymentDate = is_array($paymentDate) ? ($paymentDate[0] ?? null) : $paymentDate;
        $estimateId = is_array($estimateId) ? ($estimateId[0] ?? null) : $estimateId;

        $data = [
            'rescheduled_date' => $date,
            'moms' => is_array($moms) ? json_encode($moms) : $moms,
            'delay_comments' => is_array($comments) ? json_encode($comments) : $comments,
            'status' => is_array($status) ? ($status[0] ?? 'pending') : $status,
            'paid_amount' => is_array($paidAmount) ? ($paidAmount[0] ?? null) : $paidAmount,
            'is_paid' => (int) $isPaid,
            'payment_date' => $paymentDate,
            'estimate_id' => $estimateId
        ];

        if (!empty($files['file_2d']) && is_string($files['file_2d']))
            $data['file_2d'] = $files['file_2d'];
        if (!empty($files['file_3d']) && is_string($files['file_3d']))
            $data['file_3d'] = $files['file_3d'];
        if (!empty($files['file_material_list']) && is_string($files['file_material_list']))
            $data['file_material_list'] = $files['file_material_list'];
        if (!empty($files['payment_proof']) && is_string($files['payment_proof']))
            $data['payment_proof'] = $files['payment_proof'];

        if ($status === 'completed') {
            // Use the provided $date (planned/rescheduled) as the completion date
            $data['actual_completion_date'] = $date;
        } elseif ($status !== 'skipped') { // Keep null/old date if skipped? No, skipped usually has no completed_at
            $data['actual_completion_date'] = null;
        }

        return $this->update('project_timeline_tracking', $data, $id);
    }

    public function getProjectEstimates($projectId)
    {
        $stmt = $this->db->prepare("SELECT * FROM estimates WHERE customer_id = ? ORDER BY created_at DESC");
        $stmt->execute([$projectId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addDocument($projectId, $title, $path, $uploadedBy = null)
    {
        return $this->insert('project_documents', [
            'customer_id' => $projectId,
            'title' => $title,
            'file_path' => $path,
            'uploaded_by' => $uploadedBy ?? ($_SESSION['user_id'] ?? 0),
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }

    public function getTrackingEntry($id)
    {
        $stmt = $this->db->prepare("
            SELECT t.*, 
                   COALESCE(m.stage_number, 99) as stage_number, 
                   COALESCE(m.stage_label, 'Custom Tasks') as stage_label, 
               CASE WHEN t.task_name IS NOT NULL AND t.task_name != '' THEN t.task_name ELSE m.step_name END as step_name
            FROM project_timeline_tracking t
            LEFT JOIN timeline_master_steps m ON t.step_id = m.id
            WHERE t.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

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

        $projectCounts = $this->db->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status IN ('active', 'wip') THEN 1 ELSE 0 END) as active FROM projects p $where");
        $projectCounts->execute($params);
        $projectCounts = $projectCounts->fetch(PDO::FETCH_ASSOC);

        $totalValue = $this->db->prepare("SELECT SUM(e.project_cost) FROM projects p JOIN estimates e ON p.id = e.customer_id AND e.active_status = 'active' $where AND p.status != 'cancelled'");
        $totalValue->execute($params);
        $totalValue = $totalValue->fetchColumn() ?: 0;

        $collectedAmount = $this->db->prepare("SELECT SUM(r.amount) FROM projects p JOIN project_receipts r ON p.id = r.customer_id $where");
        $collectedAmount->execute($params);
        $collectedAmount = $collectedAmount->fetchColumn() ?: 0;

        $totalEstimates = $this->db->query("SELECT COUNT(*) FROM estimates")->fetchColumn();

        $bookingTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $mStart = date('Y-m-01', strtotime("-$i months"));
            $mEnd = date('Y-m-t', strtotime("-$i months"));
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM projects p $where AND created_at BETWEEN ? AND ?");
            $stmt->execute(array_merge($params, [$mStart, $mEnd]));
            $bookingTrend[date('M', strtotime("-$i months"))] = $stmt->fetchColumn();
        }

        $stages = $this->db->prepare("SELECT status, COUNT(*) as count FROM projects p $where GROUP BY status");
        $stages->execute($params);
        $rawStages = $stages->fetchAll(PDO::FETCH_KEY_PAIR);

        return [
            'kpi' => ['total_projects' => $projectCounts['total'], 'active_projects' => $projectCounts['active'], 'total_value' => $totalValue, 'collected_amount' => $collectedAmount, 'pending_amount' => $totalValue - $collectedAmount, 'conversion_rate' => $totalEstimates > 0 ? ($projectCounts['total'] / $totalEstimates) * 100 : 0],
            'funnel' => ['leads' => $totalEstimates + 50, 'estimates' => $totalEstimates, 'booked' => $projectCounts['total']],
            'stages' => ['Design' => ($rawStages['design'] ?? 0) + ($rawStages['active'] ?? 0), 'Production' => $rawStages['production'] ?? 0, 'Execution' => $rawStages['execution'] ?? 0, 'Handover' => $rawStages['completed'] ?? 0],
            'booking_trend' => $bookingTrend
        ];
    }

    public function getDesignerAvailability($filters = [])
    {
        $repo = new EmployeeRepository();
        $params = ['status' => 'Active', 'job_position_like' => '%Designer%', 'fields' => ['e.full_name as designer_name', 'e.employee_id', 'b.branch_name', 'ct.name as city_name', 'e.job_position'], 'order_by' => 'e.full_name ASC', 'with_relationships' => true];
        if (!empty($filters['user_branches'])) {
            $allowedBranches = array_column($filters['user_branches'], 'branch_id');
            $params['branch_ids'] = !empty($filters['branch']) ? array_intersect($allowedBranches, [$filters['branch']]) : $allowedBranches;
        } elseif (!empty($filters['user_cities'])) {
            $allowedCities = array_column($filters['user_cities'], 'city_id');
            $params['city_ids'] = !empty($filters['city']) ? array_intersect($allowedCities, [$filters['city']]) : $allowedCities;
        } else {
            if (!empty($filters['city']))
                $params['city_ids'] = [$filters['city']];
            if (!empty($filters['branch']))
                $params['branch_ids'] = [$filters['branch']];
        }
        $employees = $repo->fetchEmployees($params);
        if (empty($employees))
            return [];
        $empIds = array_column($employees, 'employee_id');
        $placeholders = implode(',', array_fill(0, count($empIds), '?'));
        $stmt = $this->db->prepare("SELECT p.id, p.project_name, p.status, p.designer as designer_id, (SELECT s.step_name FROM project_timeline_tracking t JOIN timeline_master_steps s ON t.step_id = s.id WHERE t.customer_id = p.id AND t.status = 'pending' ORDER BY s.step_order ASC LIMIT 1) as current_step, (SELECT MAX(planned_date) FROM project_timeline_tracking WHERE customer_id = p.id) as end_date FROM projects p WHERE p.designer IN ($placeholders) AND p.status IN ('active', 'ongoing', 'booked', 'hold')");
        $stmt->execute($empIds);
        $allProjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $designerProjects = [];
        foreach ($allProjects as $proj)
            $designerProjects[$proj['designer_id']][] = $proj;
        foreach ($employees as &$d) {
            $d['projects'] = $designerProjects[$d['employee_id']] ?? [];
            $d['active_count'] = 0;
            $d['hold_count'] = 0;
            $d['booked_count'] = 0;
            $d['latest_end_date'] = null;
            foreach ($d['projects'] as $p) {
                if ($p['status'] === 'hold')
                    $d['hold_count']++;
                elseif ($p['status'] === 'booked')
                    $d['booked_count']++;
                else
                    $d['active_count']++;
            }
            $dates = array_filter(array_column($d['projects'], 'end_date'));
            if (!empty($dates))
                $d['latest_end_date'] = max($dates);
        }
        return $employees;
    }

    public function getEmployeeWorkload(array $employeeIds): array
    {
        if (empty($employeeIds))
            return [];
        $placeholders = implode(',', array_fill(0, count($employeeIds), '?'));
        $stmt = $this->db->prepare("SELECT designer as employee_id, status, COUNT(*) as count FROM projects WHERE designer IN ($placeholders) AND status IN ('active', 'ongoing', 'booked', 'hold') GROUP BY designer, status");
        $stmt->execute($employeeIds);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $workload = [];
        foreach ($employeeIds as $id)
            $workload[$id] = ['active' => 0, 'hold' => 0, 'booked' => 0, 'total' => 0];
        foreach ($results as $row) {
            $id = $row['employee_id'];
            $count = (int) $row['count'];
            $status = $row['status'];
            if ($status === 'hold')
                $workload[$id]['hold'] += $count;
            elseif ($status === 'booked')
                $workload[$id]['booked'] += $count;
            else
                $workload[$id]['active'] += $count;
            $workload[$id]['total'] += $count;
        }
        return $workload;
    }

    public function getDashboardStats()
    {
        $activeProjects = $this->db->query("SELECT COUNT(*) FROM projects WHERE status IN ('active', 'ongoing')")->fetchColumn();
        $pendingTasks = $this->db->query("SELECT COUNT(*) FROM project_timeline_tracking WHERE status = 'pending'")->fetchColumn();
        $stmt = $this->db->prepare("SELECT SUM(amount) FROM project_receipts WHERE payment_date BETWEEN ? AND ?");
        $stmt->execute([date('Y-m-01'), date('Y-m-t')]);
        $revenue = $stmt->fetchColumn() ?: 0;
        $recentActivity = $this->db->query("SELECT t.rescheduled_date as event_date, s.step_name as title, p.project_name FROM project_timeline_tracking t JOIN timeline_master_steps s ON t.step_id = s.id JOIN projects p ON t.customer_id = p.id WHERE t.status = 'completed' ORDER BY t.updated_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
        $activeLeads = $this->db->query("SELECT COUNT(*) FROM estimates WHERE status = 'active'")->fetchColumn();
        $upcomingDeadlines = $this->db->query("SELECT t.planned_date, s.step_name, p.project_name FROM project_timeline_tracking t JOIN timeline_master_steps s ON t.step_id = s.id JOIN projects p ON t.customer_id = p.id WHERE t.status = 'pending' AND t.planned_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) ORDER BY t.planned_date ASC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
        $statusBreakdown = $this->db->query("SELECT status, COUNT(*) as count FROM projects GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
        $totalEmployees = $this->db->query("SELECT COUNT(*) FROM employee e JOIN users u ON e.employee_id = u.employee_id WHERE u.status = 'Active'")->fetchColumn();
        $presentEmployees = 0;
        try {
            $presentEmployees = $this->db->query("SELECT COUNT(*) FROM attendance WHERE date = CURDATE() AND status = 'present'")->fetchColumn();
        } catch (Exception $e) {
        }
        $pendingRequestsCount = 0;
        try {
            $pendingRequestsCount = $this->db->query("SELECT COUNT(*) FROM raise_requests WHERE request_status = 'pending'")->fetchColumn();
        } catch (Exception $e) {
        }
        return ['active_projects' => $activeProjects, 'pending_tasks' => $pendingTasks, 'revenue_this_month' => $revenue, 'active_leads' => $activeLeads, 'recent_activity' => $recentActivity, 'upcoming_deadlines' => $upcomingDeadlines, 'project_status' => $statusBreakdown, 'total_employees' => $totalEmployees, 'present_employees' => $presentEmployees, 'pending_requests' => $pendingRequestsCount];
    }

    public function getProjectComplimentaryDetails($customer_id, $estimate_id = null): array
    {
        if ($estimate_id) {
            $stmt = $this->db->prepare("SELECT c.*, pc.apply_cash_discount FROM project_complimentaries pc JOIN complimentaries c ON pc.complimentary_id = c.id WHERE pc.estimate_id = ?");
            $stmt->execute([$estimate_id]);
        } else {
            $stmt = $this->db->prepare("SELECT c.*, pc.apply_cash_discount FROM project_complimentaries pc JOIN complimentaries c ON pc.complimentary_id = c.id WHERE pc.customer_id = ?");
            $stmt->execute([$customer_id]);
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProjectComplimentaries($customer_id, $estimate_id = null): array
    {
        if ($estimate_id) {
            $stmt = $this->db->prepare("SELECT complimentary_id FROM project_complimentaries WHERE estimate_id = ?");
            $stmt->execute([$estimate_id]);
        } else {
            $stmt = $this->db->prepare("SELECT complimentary_id FROM project_complimentaries WHERE customer_id = ?");
            $stmt->execute([$customer_id]);
        }
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function saveProjectComplimentaries($customer_id, array $complimentaryIds, $estimate_id = null)
    {
        if ($estimate_id) {
            $this->db->prepare("DELETE FROM project_complimentaries WHERE estimate_id = ?")->execute([$estimate_id]);
        } else {
            $this->db->prepare("DELETE FROM project_complimentaries WHERE customer_id = ?")->execute([$customer_id]);
        }

        if (!empty($complimentaryIds)) {
            foreach ($complimentaryIds as $item) {
                $data = [
                    'customer_id' => $customer_id,
                    'complimentary_id' => is_array($item) ? ($item['id'] ?? $item['complimentary_id']) : $item,
                    'apply_cash_discount' => is_array($item) ? ($item['apply_cash_discount'] ?? 0) : 0
                ];
                if ($estimate_id) {
                    $data['estimate_id'] = $estimate_id;
                }
                $this->insert('project_complimentaries', $data);
            }
        }

        // --- NEW: Remove estimate_items that are no longer authorized ---
        if ($estimate_id) {
            $authorizedIds = array_map(function ($c) {
                return is_array($c) ? ($c['complimentary_id'] ?? $c['id']) : $c;
            }, $complimentaryIds);

            if (empty($authorizedIds)) {
                $this->db->prepare("DELETE FROM estimate_items WHERE estimate_id = ? AND category = 'complimentary' AND complimentary_id IS NOT NULL")
                    ->execute([$estimate_id]);
            } else {
                $placeholders = implode(',', array_fill(0, count($authorizedIds), '?'));
                $sql = "DELETE FROM estimate_items WHERE estimate_id = ? AND category = 'complimentary' AND complimentary_id IS NOT NULL AND complimentary_id NOT IN ($placeholders)";
                $params = array_merge([$estimate_id], $authorizedIds);
                $this->db->prepare($sql)->execute($params);
            }
        }

        return true;
    }

    public function saveBookingData($projectId, $data)
    {
        return $this->update('projects', ['booking_date' => $data['booking_date'], 'designer' => $data['designer_id'], 'payment_proof_path' => $data['payment_proof_path'], 'plan_pdf_path' => $data['plan_pdf_path'], 'booking_token' => $data['booking_token'], 'proposal_pdf_path' => $data['proposal_pdf_path'] ?? null, 'status' => 'booked'], $projectId);
    }

    public function finalizeClientSignoff($projectId, $data)
    {
        unset($data['status']);
        return $this->update('projects', $data, $projectId);
    }

    public function getGroupId($cityId, $createdDate)
    {
        $stmt = $this->db->prepare("SELECT group_no FROM group_types WHERE ? >= from_date AND (to_date IS NULL OR ? <= to_date) AND city_id = ? LIMIT 1");
        $stmt->execute([$createdDate, $createdDate, $cityId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['group_no'] : null;
    }

    /* ======================
       RAISE REQUESTS
    ======================= */
    public function saveRaiseRequest(array $data)
    {
        return $this->insert('raise_requests', $data);
    }
    public function getPendingRequests(): array
    {
        return $this->getRequests('pending');
    }
    public function getRequests($status = null, array $approveCityIds = [], $employeeId = null, $isSuperadmin = false): array
    {
        $where = "WHERE 1=1";
        $params = [];
        if ($status) {
            $where .= " AND r.request_status = ?";
            $params[] = $status;
        }

        if (!$isSuperadmin && $employeeId) {
            $subWhere = "(r.created_by = ?";
            $params[] = $employeeId;

            if (!empty($approveCityIds)) {
                $placeholders = implode(',', array_fill(0, count($approveCityIds), '?'));
                $subWhere .= " OR (r.created_by != ? AND p.city IN ($placeholders))";
                $params[] = $employeeId;
                $params = array_merge($params, $approveCityIds);
            }

            $subWhere .= ")";
            $where .= " AND $subWhere";
        }

        $sql = "SELECT r.*, p.project_name, p.project_reference, e.quote_reference, e.token as estimate_token, u.full_name as created_by_name FROM raise_requests r JOIN projects p ON p.id = r.customer_id LEFT JOIN estimates e ON e.id = r.estimate_id LEFT JOIN employee u ON u.employee_id = r.created_by $where ORDER BY r.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function getRequestsByEstimate($estimateId): array
    {
        $sql = "SELECT r.*, p.project_name, p.project_reference, e.quote_reference, u.full_name as created_by_name 
                FROM raise_requests r 
                JOIN projects p ON p.id = r.customer_id 
                LEFT JOIN estimates e ON e.id = r.estimate_id 
                LEFT JOIN employee u ON u.employee_id = r.created_by 
                WHERE r.estimate_id = ? 
                ORDER BY r.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$estimateId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function getRequestsByProject($projectId): array
    {
        $sql = "SELECT r.*, p.project_name, p.project_reference, e.quote_reference, e.token as estimate_token, u.full_name as created_by_name 
                FROM raise_requests r 
                JOIN projects p ON p.id = r.customer_id 
                LEFT JOIN estimates e ON e.id = r.estimate_id 
                LEFT JOIN employee u ON u.employee_id = r.created_by 
                WHERE r.customer_id = ? 
                ORDER BY r.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$projectId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function updateRequestStatus($id, $status)
    {
        return $this->update('raise_requests', ['request_status' => $status], $id);
    }
    public function updateRequest($id, array $data)
    {
        return $this->update('raise_requests', ['reason' => $data['reason']], $id);
    }
    public function getRequestById($id)
    {
        $stmt = $this->db->prepare("SELECT r.*, p.project_name, u.full_name as created_by_name FROM raise_requests r JOIN projects p ON p.id = r.customer_id LEFT JOIN employee u ON u.employee_id = r.created_by WHERE r.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    public function deleteRaiseRequest($id)
    {
        return $this->delete('raise_requests', $id);
    }
    public function addMOM($trackingId, $text, $date, $userId = null)
    {
        return $this->insert('timeline_moms', [
            'tracking_id' => $trackingId,
            'mom_text' => $text,
            'mom_date' => $date,
            'created_by' => $userId
        ]);
    }

    public function getMOMs($trackingId)
    {
        $stmt = $this->db->prepare("SELECT * FROM timeline_moms WHERE tracking_id = ? ORDER BY created_at DESC");
        $stmt->execute([$trackingId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addComment($trackingId, $text, $userId = null)
    {
        return $this->insert('timeline_comments', [
            'tracking_id' => $trackingId,
            'comment_text' => $text,
            'created_by' => $userId
        ]);
    }

    public function getComments($trackingId)
    {
        $stmt = $this->db->prepare("SELECT * FROM timeline_comments WHERE tracking_id = ? ORDER BY created_at DESC");
        $stmt->execute([$trackingId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function submitDelayRequest($trackingId, $date, $reason)
    {
        return $this->update('project_timeline_tracking', [
            'delay_request_date' => $date,
            'delay_request_reason' => $reason,
            'delay_request_status' => 'pending'
        ], ['id' => $trackingId]);
    }
    public function logTimelineChange($trackingId, $oldDate, $newDate, $reason, $type = 'reschedule', $userId = null)
    {
        return $this->insert('project_timeline_logs', [
            'tracking_id' => $trackingId,
            'old_date' => $oldDate,
            'new_date' => $newDate,
            'reason' => $reason,
            'type' => $type,
            'created_by' => $userId
        ]);
    }

    public function getTimelineLogs($trackingId)
    {
        $stmt = $this->db->prepare("SELECT l.*, u.full_name as user_name FROM project_timeline_logs l LEFT JOIN employee u ON u.employee_id = l.created_by WHERE l.tracking_id = ? ORDER BY l.created_at DESC");
        $stmt->execute([$trackingId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
