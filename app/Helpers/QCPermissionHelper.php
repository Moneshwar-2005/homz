<?php

/**
 * QC Permission Helper
 * Centralized logic for QC-related permissions and access control
 */
class QCPermissionHelper
{
    /**
     * Check if user can edit an estimate based on QC status
     * 
     * @param int $estimateId
     * @param string $userEmployeeId
     * @return array ['can_edit' => bool, 'reason' => string]
     */
    public static function canEditEstimate($estimateId, $userEmployeeId)
    {
        $db = Database::getConnection();

        // Get estimate details with project info
        $stmt = $db->prepare("
            SELECT 
                e.qc_status,
                e.qc_assigned_to,
                e.status as estimate_status,
                p.designer,
                p.relationship_manager,
                p.qc_team_member_id
            FROM estimates e
            LEFT JOIN projects p ON e.customer_id = p.id
            WHERE e.id = ?
        ");
        $stmt->execute([$estimateId]);
        $estimate = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$estimate) {
            return ['can_edit' => false, 'reason' => 'Estimate not found'];
        }

        // Check if user is QC Head
        $isQCHead = self::isQCHead($userEmployeeId);

        // Check if user is assigned QC member
        $isAssignedQC = ($estimate['qc_assigned_to'] == $userEmployeeId);

        // Check if user is designer
        $isDesigner = ($estimate['designer'] == $userEmployeeId);

        // Check if user is RM
        $isRM = ($estimate['relationship_manager'] == $userEmployeeId);

        // QC Status-based permissions
        switch ($estimate['qc_status']) {
            case 'pending':
            case null:
                // Not in QC yet - designer and RM can edit
                if ($isDesigner || $isRM || $isQCHead) {
                    return ['can_edit' => true, 'reason' => ''];
                }
                return ['can_edit' => false, 'reason' => 'You do not have permission to edit this estimate'];

            case 'sent_to_qc':
            case 'qc_in_progress':
                // In QC process - only QC Head and assigned QC can edit
                if ($isQCHead || $isAssignedQC) {
                    return ['can_edit' => true, 'reason' => ''];
                }
                return ['can_edit' => false, 'reason' => 'Estimate is currently with QC. Only QC team can edit.'];

            case 'qc_approved':
                // QC approved - designer can edit but will trigger re-approval
                if ($isDesigner || $isRM || $isQCHead) {
                    return [
                        'can_edit' => true,
                        'reason' => '',
                        'warning' => 'Editing this estimate will remove QC approval and require re-approval'
                    ];
                }
                return ['can_edit' => false, 'reason' => 'You do not have permission to edit this estimate'];

            case 'qc_rejected':
                // QC rejected - designer must fix and resubmit
                if ($isDesigner || $isRM || $isQCHead) {
                    return ['can_edit' => true, 'reason' => ''];
                }
                return ['can_edit' => false, 'reason' => 'You do not have permission to edit this estimate'];

            default:
                return ['can_edit' => false, 'reason' => 'Unknown QC status'];
        }
    }

    /**
     * Check if estimate PDF can be downloaded
     * 
     * @param int $estimateId
     * @return array ['can_download' => bool, 'reason' => string]
     */
    public static function canDownloadPDF($estimateId)
    {
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT 
                e.qc_status,
                e.qc_approved_at,
                e.last_edited_at,
                e.status as estimate_status
            FROM estimates e
            WHERE e.id = ?
        ");
        $stmt->execute([$estimateId]);
        $estimate = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$estimate) {
            return ['can_download' => false, 'reason' => 'Estimate not found'];
        }

        // For booked estimates, QC approval is required
        if ($estimate['estimate_status'] === 'booked') {
            // Must be QC approved
            if ($estimate['qc_status'] !== 'qc_approved') {
                return ['can_download' => false, 'reason' => 'Estimate must be QC approved before download'];
            }

            // Check if edited after approval
            if ($estimate['last_edited_at'] && $estimate['qc_approved_at']) {
                $editedTime = strtotime($estimate['last_edited_at']);
                $approvedTime = strtotime($estimate['qc_approved_at']);

                if ($editedTime > $approvedTime) {
                    return ['can_download' => false, 'reason' => 'Estimate was edited after QC approval. Re-approval required.'];
                }
            }
        }

        // All checks passed
        return ['can_download' => true, 'reason' => ''];
    }

    /**
     * Check if user is QC Head
     * 
     * @param string $userEmployeeId
     * @return bool
     */
    public static function isQCHead($userEmployeeId)
    {
        // Hardcoded bypass for superadmin
        if ($userEmployeeId === 'superadmin') {
            return true;
        }

        // Check if user has access to QC Dashboard or specific QC sub-permissions
        $db = Database::getConnection();

        // Method 1: Check Page Permissions (QC Dashboard)
        $stmt = $db->prepare("
            SELECT COUNT(*) as has_permission
            FROM page_permissions pp
            INNER JOIN pages p ON pp.page_id = p.id
            WHERE pp.employee_id = ? 
            AND (p.slug = 'qc' OR p.page_name LIKE '%QC Dashboard%')
        ");
        $stmt->execute([$userEmployeeId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result && $result['has_permission'] > 0) {
            return true;
        }

        // Method 2: Check Sub Permissions (Assignments)
        $stmt = $db->prepare("
            SELECT COUNT(*) as has_permission
            FROM sub_permission_assignments spa
            INNER JOIN sub_permissions sp ON spa.sub_permission_id = sp.id
            WHERE spa.employee_id = ? 
            AND (sp.slug LIKE '%qc%' OR sp.permission_name LIKE '%QC%')
        ");
        $stmt->execute([$userEmployeeId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result && $result['has_permission'] > 0) {
            return true;
        }

        // Method 2: Check job position
        $stmt = $db->prepare("
            SELECT job_position 
            FROM employee 
            WHERE employee_id = ?
        ");
        $stmt->execute([$userEmployeeId]);
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($employee) {
            $position = strtolower($employee['job_position']);
            if (
                strpos($position, 'qc head') !== false ||
                strpos($position, 'quality head') !== false ||
                strpos($position, 'qc manager') !== false
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if estimate requires QC review
     * Only booked estimates require QC
     * 
     * @param int $estimateId
     * @return bool
     */
    public static function requiresQC($estimateId)
    {
        $db = Database::getConnection();

        $stmt = $db->prepare("SELECT status FROM estimates WHERE id = ?");
        $stmt->execute([$estimateId]);
        $estimate = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$estimate) {
            return false;
        }

        // Only booked estimates require QC
        return $estimate['status'] === 'booked';
    }

    /**
     * Get QC status badge HTML
     * 
     * @param string $qcStatus
     * @return string
     */
    public static function getStatusBadge($qcStatus)
    {
        $badges = [
            'pending' => '<span class="badge bg-secondary">QC Pending</span>',
            'sent_to_qc' => '<span class="badge bg-info">Sent to QC</span>',
            'qc_in_progress' => '<span class="badge bg-warning">QC In Progress</span>',
            'qc_approved' => '<span class="badge bg-success">QC Approved</span>',
            'qc_rejected' => '<span class="badge bg-danger">QC Rejected</span>',
        ];

        return $badges[$qcStatus] ?? '<span class="badge bg-secondary">Unknown</span>';
    }
}
