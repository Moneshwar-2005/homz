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
        $stmt = $this->db->prepare("INSERT INTO project_receipts (customer_id, amount, payment_date, payment_mode, transaction_ref, remarks) VALUES (?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['customer_id'],
            $data['amount'],
            $data['payment_date'],
            $data['payment_mode'],
            $data['transaction_ref'],
            $data['remarks']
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
}
