<?php
/**
 * QC Workflow Backend Test Script
 * Tests all QC-related functionality
 */

// Bootstrap the application
require_once 'app/bootstrap.php';

class QCBackendTester
{
    private $db;
    private $qcService;
    private $testResults = [];

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->qcService = new QCService();
    }

    public function runAllTests()
    {
        echo "=== QC Workflow Backend Tests ===\n\n";

        // Test 1: Database Schema
        $this->testDatabaseSchema();

        // Test 2: Get a booked estimate
        $bookedEstimate = $this->getBookedEstimate();
        if (!$bookedEstimate) {
            echo "⚠️  No booked estimates found. Creating test data...\n";
            $bookedEstimate = $this->createTestEstimate();
        }

        if ($bookedEstimate) {
            // Test 3: Send to QC (booked estimate)
            $this->testSendToQC($bookedEstimate['id'], true);

            // Test 4: Try to send draft estimate to QC (should fail)
            $draftEstimate = $this->getDraftEstimate();
            if ($draftEstimate) {
                $this->testSendToQC($draftEstimate['id'], false);
            }

            // Test 5: QC Permission Checks
            $this->testPermissions($bookedEstimate['id']);

            // Test 6: Approval workflow
            $this->testApprovalWorkflow($bookedEstimate['id']);
        }

        // Print summary
        $this->printSummary();
    }

    private function testDatabaseSchema()
    {
        echo "Test 1: Database Schema\n";
        echo "------------------------\n";

        // Check estimate_items columns
        $stmt = $this->db->query("DESCRIBE estimate_items");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $hasQCApprovedAt = in_array('qc_approved_at', $columns);
        $hasEditedAfterQC = in_array('edited_after_qc', $columns);

        $this->recordTest(
            'estimate_items has qc_approved_at column',
            $hasQCApprovedAt
        );

        $this->recordTest(
            'estimate_items has edited_after_qc column',
            $hasEditedAfterQC
        );

        // Check estimates qc_status default
        $stmt = $this->db->query("SHOW COLUMNS FROM estimates LIKE 'qc_status'");
        $qcStatusCol = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->recordTest(
            'estimates.qc_status has proper enum values',
            strpos($qcStatusCol['Type'], 'qc_approved') !== false
        );

        echo "\n";
    }

    private function getBookedEstimate()
    {
        $stmt = $this->db->query("
            SELECT e.*, p.designer, p.relationship_manager 
            FROM estimates e 
            LEFT JOIN projects p ON e.customer_id = p.id 
            WHERE e.status = 'booked' 
            LIMIT 1
        ");
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function getDraftEstimate()
    {
        $stmt = $this->db->query("
            SELECT e.* 
            FROM estimates e 
            WHERE e.status = 'draft' 
            LIMIT 1
        ");
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function createTestEstimate()
    {
        // This is just a placeholder - you would need actual project data
        echo "⚠️  Cannot create test estimate without valid project data\n";
        return null;
    }

    private function testSendToQC($estimateId, $shouldSucceed)
    {
        $testName = $shouldSucceed ?
            "Test 2: Send booked estimate to QC (should succeed)" :
            "Test 3: Send non-booked estimate to QC (should fail)";

        echo "$testName\n";
        echo str_repeat("-", strlen($testName)) . "\n";

        $result = $this->qcService->sendToQC($estimateId, 1); // Using user ID 1 for test

        $this->recordTest(
            $shouldSucceed ? 'Booked estimate sent to QC successfully' : 'Non-booked estimate rejected',
            $result['success'] === $shouldSucceed,
            $result['message']
        );

        if ($shouldSucceed && $result['success']) {
            // Verify qc_status was updated
            $stmt = $this->db->prepare("SELECT qc_status FROM estimates WHERE id = ?");
            $stmt->execute([$estimateId]);
            $estimate = $stmt->fetch(PDO::FETCH_ASSOC);

            $this->recordTest(
                'QC status updated to sent_to_qc',
                $estimate['qc_status'] === 'sent_to_qc'
            );
        }

        echo "\n";
    }

    private function testPermissions($estimateId)
    {
        echo "Test 4: Permission Checks\n";
        echo "-------------------------\n";

        // Test 1: Check if booked estimate requires QC
        $requiresQC = QCPermissionHelper::requiresQC($estimateId);
        $this->recordTest(
            'Booked estimate requires QC',
            $requiresQC === true
        );

        // Test 2: Check download permissions (should fail if not approved)
        $canDownload = QCPermissionHelper::canDownloadPDF($estimateId);
        $this->recordTest(
            'PDF download blocked when not QC approved',
            $canDownload['can_download'] === false,
            $canDownload['reason']
        );

        // Test 3: Status badge generation
        $badge = QCPermissionHelper::getStatusBadge('sent_to_qc');
        $this->recordTest(
            'Status badge generated correctly',
            !empty($badge) && strpos($badge, 'badge') !== false
        );

        echo "\n";
    }

    private function testApprovalWorkflow($estimateId)
    {
        echo "Test 5: Approval Workflow\n";
        echo "-------------------------\n";

        // Step 1: Assign QC member
        $qcMemberId = $this->getQCMember();
        if (!$qcMemberId) {
            echo "⚠️  No QC members found. Skipping approval tests.\n\n";
            return;
        }

        $result = $this->qcService->assignQC($estimateId, $qcMemberId, 1);
        $this->recordTest(
            'QC member assigned successfully',
            $result['success'],
            $result['message']
        );

        // Step 2: Approve estimate
        if ($result['success']) {
            $result = $this->qcService->approveQC($estimateId, $qcMemberId, 'Test approval');
            $this->recordTest(
                'Estimate approved by QC',
                $result['success'],
                $result['message']
            );

            if ($result['success']) {
                // Step 3: Check if items were marked with qc_approved_at
                $stmt = $this->db->prepare("
                    SELECT COUNT(*) as total,
                           SUM(CASE WHEN qc_approved_at IS NOT NULL THEN 1 ELSE 0 END) as approved
                    FROM estimate_items 
                    WHERE estimate_id = ?
                ");
                $stmt->execute([$estimateId]);
                $itemStats = $stmt->fetch(PDO::FETCH_ASSOC);

                $this->recordTest(
                    'All items marked with qc_approved_at timestamp',
                    $itemStats['total'] == $itemStats['approved'],
                    "Approved: {$itemStats['approved']}/{$itemStats['total']}"
                );

                // Step 4: Check if edited_after_qc flags were reset
                $stmt = $this->db->prepare("
                    SELECT COUNT(*) as edited_count
                    FROM estimate_items 
                    WHERE estimate_id = ? AND edited_after_qc = 1
                ");
                $stmt->execute([$estimateId]);
                $editedCount = $stmt->fetchColumn();

                $this->recordTest(
                    'All edited_after_qc flags reset to 0',
                    $editedCount == 0,
                    "Edited items: $editedCount"
                );

                // Step 5: Test reset on edit
                $this->testResetOnEdit($estimateId);
            }
        }

        echo "\n";
    }

    private function testResetOnEdit($estimateId)
    {
        echo "\nTest 6: Reset QC Approval on Edit\n";
        echo "----------------------------------\n";

        // Simulate an edit
        $result = $this->qcService->resetQCApproval($estimateId, 1);

        $this->recordTest(
            'QC approval reset successfully',
            $result === true
        );

        if ($result) {
            // Check if qc_status was reset
            $stmt = $this->db->prepare("SELECT qc_status, qc_approved_at FROM estimates WHERE id = ?");
            $stmt->execute([$estimateId]);
            $estimate = $stmt->fetch(PDO::FETCH_ASSOC);

            $this->recordTest(
                'QC status reset to sent_to_qc',
                $estimate['qc_status'] === 'sent_to_qc'
            );

            $this->recordTest(
                'QC approved_at timestamp cleared',
                $estimate['qc_approved_at'] === null
            );

            // Check if items were marked as edited
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as edited_count
                FROM estimate_items 
                WHERE estimate_id = ? AND edited_after_qc = 1
            ");
            $stmt->execute([$estimateId]);
            $editedCount = $stmt->fetchColumn();

            $this->recordTest(
                'Items marked as edited_after_qc',
                $editedCount > 0,
                "Edited items: $editedCount"
            );
        }
    }

    private function getQCMember()
    {
        $stmt = $this->db->query("
            SELECT employee_id 
            FROM employee 
            WHERE job_position LIKE '%QC%' OR job_position LIKE '%Quality%'
            LIMIT 1
        ");
        return $stmt->fetchColumn();
    }

    private function recordTest($testName, $passed, $message = '')
    {
        $status = $passed ? '✅ PASS' : '❌ FAIL';
        $this->testResults[] = [
            'name' => $testName,
            'passed' => $passed,
            'message' => $message
        ];

        echo "$status: $testName";
        if ($message) {
            echo " ($message)";
        }
        echo "\n";
    }

    private function printSummary()
    {
        echo "\n";
        echo "=================================\n";
        echo "Test Summary\n";
        echo "=================================\n";

        $total = count($this->testResults);
        $passed = count(array_filter($this->testResults, fn($r) => $r['passed']));
        $failed = $total - $passed;

        echo "Total Tests: $total\n";
        echo "Passed: $passed ✅\n";
        echo "Failed: $failed " . ($failed > 0 ? '❌' : '✅') . "\n";
        echo "\n";

        if ($failed > 0) {
            echo "Failed Tests:\n";
            foreach ($this->testResults as $result) {
                if (!$result['passed']) {
                    echo "  - {$result['name']}\n";
                    if ($result['message']) {
                        echo "    Message: {$result['message']}\n";
                    }
                }
            }
        }

        echo "\n";
        echo ($failed === 0 ? '🎉 All tests passed!' : '⚠️  Some tests failed. Review the output above.') . "\n";
    }
}

// Run tests
try {
    $tester = new QCBackendTester();
    $tester->runAllTests();
} catch (Exception $e) {
    echo "❌ Test execution failed: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
