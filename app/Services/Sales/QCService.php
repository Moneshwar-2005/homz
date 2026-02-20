<?php

class QCService
{
    private $estRepo;

    public function __construct()
    {
        // Ensure dependencies are loaded
        require_once __DIR__ . '/../../Repositories/Sales/EstimateRepository.php';
        require_once __DIR__ . '/../../Repositories/Shared/NotificationRepository.php';
        require_once __DIR__ . '/../Shared/NotificationService.php';

        $this->estRepo = new EstimateRepository();
    }

    /**
     * Get pending estimates for QC review
     * @param int|null $qcHeadId - If provided, shows all pending estimates (for QC Head)
     * @param int|null $qcMemberId - If provided, shows only estimates assigned to this member
     * @return array
     */
    public function getPendingEstimates($qcHeadId = null, $qcMemberId = null)
    {
        $db = Database::getConnection();

        $sql = "SELECT 
                    e.id,
                    e.token,
                    e.quote_reference,
                    e.customer_id,
                    e.qc_status,
                    e.qc_assigned_to,
                    e.qc_assigned_at,
                    e.qc_approved_at,
                    e.qc_remarks,
                    e.created_at,
                    p.name as client_name,
                    p.project_name,
                    p.city,
                    designer.full_name as designer_name,
                    qc_member.full_name as qc_member_name
                FROM estimates e
                LEFT JOIN projects p ON e.customer_id = p.id
                LEFT JOIN employee designer ON p.designer = designer.employee_id
                LEFT JOIN employee qc_member ON e.qc_assigned_to = qc_member.employee_id
                WHERE e.qc_status IN ('sent_to_qc', 'qc_in_progress', 'qc_rejected')";

        $params = [];

        if ($qcMemberId) {
            $sql .= " AND e.qc_assigned_to = ?";
            $params[] = $qcMemberId;
        }

        $sql .= " ORDER BY 
                    CASE e.qc_status
                        WHEN 'sent_to_qc' THEN 1
                        WHEN 'qc_in_progress' THEN 2
                        WHEN 'qc_rejected' THEN 3
                    END,
                    e.created_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get complete activity log for an estimate
     * @param int $estimateId
     * @return array
     */
    public function getQCActivityLog($estimateId)
    {
        $db = Database::getConnection();

        $sql = "SELECT 
                    l.*,
                    e.full_name as performed_by_name,
                    e.job_position
                FROM estimate_qc_logs l
                LEFT JOIN employee e ON l.performed_by = e.employee_id
                WHERE l.estimate_id = ?
                ORDER BY l.created_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute([$estimateId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Log QC activity (immutable audit trail)
     * @param int $estimateId
     * @param string $action
     * @param int $performedBy
     * @param string|null $previousValue
     * @param string|null $newValue
     * @param string|null $remarks
     * @return bool
     */
    public function logActivity($estimateId, $action, $performedBy, $previousValue = null, $newValue = null, $remarks = null)
    {
        $db = Database::getConnection();

        $sql = "INSERT INTO estimate_qc_logs 
                (estimate_id, action, performed_by, previous_value, new_value, remarks, ip_address)
                VALUES (?, ?, ?, ?, ?, ?, ?)";

        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;

        $stmt = $db->prepare($sql);
        return $stmt->execute([
            $estimateId,
            $action,
            $performedBy,
            $previousValue,
            $newValue,
            $remarks,
            $ipAddress
        ]);
    }

    /**
     * Send estimate to QC
     * @param int $estimateId
     * @param int $sentBy
     * @return array
     */
    public function sendToQC($estimateId, $sentBy)
    {
        $db = Database::getConnection();

        try {
            $db->beginTransaction();

            // Verify estimate is booked
            $stmt = $db->prepare("SELECT status FROM estimates WHERE id = ?");
            $stmt->execute([$estimateId]);
            $estimate = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$estimate) {
                throw new \Exception('Estimate not found');
            }

            if ($estimate['status'] !== 'booked') {
                throw new \Exception('Only booked estimates can be sent to QC');
            }

            // Update estimate status
            $stmt = $db->prepare("UPDATE estimates SET qc_status = 'sent_to_qc', last_edited_at = NOW(), last_edited_by = ? WHERE id = ?");
            $stmt->execute([$sentBy, $estimateId]);

            // Log activity
            $this->logActivity($estimateId, 'sent_to_qc', $sentBy, null, 'sent_to_qc', 'Estimate sent to QC for review');

            // Notify QC Head
            $this->notifyQCHead($estimateId, $sentBy);

            $db->commit();
            return ['success' => true, 'message' => 'Estimate sent to QC successfully'];
        } catch (\Exception $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Failed to send estimate to QC: ' . $e->getMessage()];
        }
    }

    /**
     * Assign QC member to estimate
     * @param int $estimateId
     * @param int $qcMemberId
     * @param int $assignedBy
     * @return array
     */
    public function assignQC($estimateId, $qcMemberId, $assignedBy)
    {
        $db = Database::getConnection();

        try {
            $db->beginTransaction();

            // Get current assignment
            $stmt = $db->prepare("SELECT qc_assigned_to, qc_assigned_by FROM estimates WHERE id = ?");
            $stmt->execute([$estimateId]);
            $current = $stmt->fetch(PDO::FETCH_ASSOC);

            $action = $current['qc_assigned_to'] ? 'reassigned' : 'assigned';
            $previousValue = $current['qc_assigned_to'];

            // Update assignment
            $stmt = $db->prepare("UPDATE estimates SET 
                qc_status = 'qc_in_progress',
                qc_assigned_to = ?,
                qc_assigned_by = ?,
                qc_assigned_at = NOW()
                WHERE id = ?");
            $stmt->execute([$qcMemberId, $assignedBy, $estimateId]);

            // Log activity
            $this->logActivity(
                $estimateId,
                $action,
                $assignedBy,
                $previousValue,
                $qcMemberId,
                $action === 'reassigned' ? 'QC member reassigned' : 'QC member assigned'
            );

            // Notify QC member
            $this->notifyQCMember($estimateId, $qcMemberId, $action);

            $db->commit();
            return ['success' => true, 'message' => 'QC member ' . $action . ' successfully'];
        } catch (\Exception $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Failed to assign QC member: ' . $e->getMessage()];
        }
    }

    /**
     * Approve estimate
     * @param int $estimateId
     * @param int $qcMemberId
     * @param string|null $remarks
     * @return array
     */
    public function approveQC($estimateId, $qcMemberId, $remarks = null)
    {
        $db = Database::getConnection();

        try {
            $db->beginTransaction();

            // Verify QC member is assigned to this estimate
            $stmt = $db->prepare("SELECT qc_assigned_to, status FROM estimates WHERE id = ?");
            $stmt->execute([$estimateId]);
            $estimate = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($estimate['qc_assigned_to'] != $qcMemberId) {
                throw new \Exception('You are not assigned to this estimate');
            }

            // Verify estimate is booked (QC only for booked estimates)
            if ($estimate['status'] !== 'booked') {
                throw new \Exception('QC approval is only required for booked estimates');
            }

            $approvalTime = date('Y-m-d H:i:s');

            // Update estimate status
            $stmt = $db->prepare("UPDATE estimates SET 
                qc_status = 'qc_approved',
                qc_approved_at = ?,
                qc_approved_by = ?,
                qc_remarks = ?
                WHERE id = ?");
            $stmt->execute([$approvalTime, $qcMemberId, $remarks, $estimateId]);

            // Mark all items as QC approved and reset edited flag
            $stmt = $db->prepare("UPDATE estimate_items SET 
                qc_approved_at = ?,
                edited_after_qc = 0
                WHERE estimate_id = ?");
            $stmt->execute([$approvalTime, $estimateId]);

            // Log activity
            $this->logActivity($estimateId, 'approved', $qcMemberId, 'qc_in_progress', 'qc_approved', $remarks);

            // Notify designer
            $this->notifyDesigner($estimateId, 'approved', $remarks);

            $db->commit();
            return ['success' => true, 'message' => 'Estimate approved successfully'];
        } catch (\Exception $e) {
            $db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Reject estimate
     * @param int $estimateId
     * @param int $qcMemberId
     * @param string $remarks (mandatory)
     * @return array
     */
    public function rejectQC($estimateId, $qcMemberId, $remarks)
    {
        if (empty($remarks)) {
            return ['success' => false, 'message' => 'Remarks are mandatory for rejection'];
        }

        $db = Database::getConnection();

        try {
            $db->beginTransaction();

            // Verify QC member is assigned to this estimate
            $stmt = $db->prepare("SELECT qc_assigned_to FROM estimates WHERE id = ?");
            $stmt->execute([$estimateId]);
            $estimate = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($estimate['qc_assigned_to'] != $qcMemberId) {
                throw new \Exception('You are not assigned to this estimate');
            }

            // Update status
            $stmt = $db->prepare("UPDATE estimates SET 
                qc_status = 'qc_rejected',
                qc_remarks = ?
                WHERE id = ?");
            $stmt->execute([$remarks, $estimateId]);

            // Log activity
            $this->logActivity($estimateId, 'rejected', $qcMemberId, 'qc_in_progress', 'qc_rejected', $remarks);

            // Notify designer
            $this->notifyDesigner($estimateId, 'rejected', $remarks);

            $db->commit();
            return ['success' => true, 'message' => 'Estimate rejected'];
        } catch (\Exception $e) {
            $db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Reset QC approval when estimate is edited
     * @param int $estimateId
     * @param int $editedBy
     * @return bool
     */
    public function resetQCApproval($estimateId, $editedBy)
    {
        $db = Database::getConnection();

        try {
            $db->beginTransaction();

            // Get current status
            $stmt = $db->prepare("SELECT qc_status, qc_approved_at FROM estimates WHERE id = ?");
            $stmt->execute([$estimateId]);
            $estimate = $stmt->fetch(PDO::FETCH_ASSOC);

            // Only reset if it was approved
            if ($estimate['qc_status'] === 'qc_approved') {
                $stmt = $db->prepare("UPDATE estimates SET 
                    qc_status = 'sent_to_qc',
                    qc_approved_at = NULL,
                    qc_approved_by = NULL,
                    last_edited_at = NOW(),
                    last_edited_by = ?
                    WHERE id = ?");
                $stmt->execute([$editedBy, $estimateId]);

                // Log activity
                $this->logActivity(
                    $estimateId,
                    'edited',
                    $editedBy,
                    'qc_approved',
                    'sent_to_qc',
                    'Estimate edited after approval - QC approval reset'
                );

                // Notify QC Head
                $this->notifyQCHead($estimateId, $editedBy);
            }

            $db->commit();
            return true;
        } catch (\Exception $e) {
            $db->rollBack();
            return false;
        }
    }

    /**
     * Check if user can edit estimate
     * @param int $estimateId
     * @param int $userId
     * @return bool
     */
    public function canEdit($estimateId, $userId)
    {
        $db = Database::getConnection();

        $stmt = $db->prepare("SELECT qc_status, qc_assigned_to FROM estimates WHERE id = ?");
        $stmt->execute([$estimateId]);
        $estimate = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$estimate)
            return false;

        // If not in QC, anyone can edit
        if ($estimate['qc_status'] === 'pending')
            return true;

        // If approved or rejected, designer can edit
        if (in_array($estimate['qc_status'], ['qc_approved', 'qc_rejected']))
            return true;

        // If in QC process, only assigned QC member can edit
        if (in_array($estimate['qc_status'], ['sent_to_qc', 'qc_in_progress'])) {
            return $estimate['qc_assigned_to'] == $userId;
        }

        return false;
    }

    /**
     * Check if estimate can be downloaded
     * @param int $estimateId
     * @return bool
     */
    public function canDownload($estimateId)
    {
        $db = Database::getConnection();

        $stmt = $db->prepare("SELECT qc_status, qc_approved_at, last_edited_at FROM estimates WHERE id = ?");
        $stmt->execute([$estimateId]);
        $estimate = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$estimate)
            return false;

        // Must be QC approved
        if ($estimate['qc_status'] !== 'qc_approved')
            return false;

        // If edited after approval, download is blocked
        if ($estimate['last_edited_at'] && $estimate['qc_approved_at']) {
            return strtotime($estimate['last_edited_at']) <= strtotime($estimate['qc_approved_at']);
        }

        return true;
    }

    /**
     * Notify QC Head of new estimate
     * @param int $estimateId
     * @param int $sentBy
     */
    private function notifyQCHead($estimateId, $sentBy)
    {
        $db = Database::getConnection();

        // Get estimate details
        $stmt = $db->prepare("SELECT e.quote_reference, p.project_name, p.name as client_name, e.token 
                              FROM estimates e 
                              LEFT JOIN projects p ON e.customer_id = p.id 
                              WHERE e.id = ?");
        $stmt->execute([$estimateId]);
        $estimate = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$estimate)
            return;

        // Get users with access to QC Dashboard page
        $stmt = $db->query("
            SELECT DISTINCT e.employee_id 
            FROM employee e 
            INNER JOIN users u ON e.employee_id = u.employee_id
            INNER JOIN user_pages up ON e.employee_id = up.user_id
            INNER JOIN pages p ON up.page_id = p.id
            WHERE p.name = 'QC Dashboard' 
            AND u.status = 'Active'
        ");
        $qcUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // If no users found with page permission, fallback to job position
        if (empty($qcUsers)) {
            $employeeRepo = new EmployeeRepository();
            $qcUsers = $employeeRepo->fetchEmployees([
                'status' => 'Active',
                'job_position_like_in' => ['%QC%', '%Quality%'],
                'fields' => ['e.employee_id']
            ]);
        }

        if (empty($qcUsers))
            return; // No QC users found

        $notificationRepo = new NotificationRepository();
        $notificationService = new NotificationService($notificationRepo);

        foreach ($qcUsers as $user) {
            $title = "New Estimate for QC Review";
            $message = "Estimate {$estimate['quote_reference']} for {$estimate['client_name']} has been sent for QC review.";
            $url = "/estimates/edit/" . $estimate['token'];

            $notificationService->notify($user['employee_id'], $title, $message, $url);
        }
    }

    /**
     * Notify QC Member of assignment
     * @param int $estimateId
     * @param int $qcMemberId
     * @param string $action
     */
    private function notifyQCMember($estimateId, $qcMemberId, $action)
    {
        $db = Database::getConnection();

        // Get estimate details
        $stmt = $db->prepare("SELECT e.quote_reference, p.project_name, p.name as client_name, e.token
                              FROM estimates e 
                              LEFT JOIN projects p ON e.customer_id = p.id 
                              WHERE e.id = ?");
        $stmt->execute([$estimateId]);
        $estimate = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$estimate)
            return;

        $notificationRepo = new NotificationRepository();
        $notificationService = new NotificationService($notificationRepo);

        $title = $action === 'reassigned' ? "Estimate Reassigned to You" : "New Estimate Assigned for QC";
        $message = "Estimate {$estimate['quote_reference']} for {$estimate['client_name']} - {$estimate['project_name']} has been " .
            ($action === 'reassigned' ? 'reassigned' : 'assigned') . " to you for QC review.";
        $url = "/estimates/edit/" . $estimate['token'];

        $notificationService->notify($qcMemberId, $title, $message, $url);
    }

    /**
     * Notify Designer of QC decision
     * @param int $estimateId
     * @param string $action
     * @param string|null $remarks
     */
    private function notifyDesigner($estimateId, $action, $remarks)
    {
        $db = Database::getConnection();

        // Get estimate and designer details
        $stmt = $db->prepare("SELECT e.quote_reference, e.token, p.project_name, p.name as client_name, p.designer
                              FROM estimates e 
                              LEFT JOIN projects p ON e.customer_id = p.id 
                              WHERE e.id = ?");
        $stmt->execute([$estimateId]);
        $estimate = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$estimate || !$estimate['designer'])
            return;

        $notificationRepo = new NotificationRepository();
        $notificationService = new NotificationService($notificationRepo);

        $title = $action === 'approved' ? "Estimate QC Approved" : "Estimate QC Rejected";
        $message = "Estimate {$estimate['quote_reference']} for {$estimate['client_name']} - {$estimate['project_name']} has been " .
            ($action === 'approved' ? 'approved' : 'rejected') . " by QC.";

        if ($remarks && $action === 'rejected') {
            $message .= " Remarks: " . $remarks;
        }

        $url = "/estimates/edit/" . $estimate['token'];

        $notificationService->notify($estimate['designer'], $title, $message, $url);
    }
}
