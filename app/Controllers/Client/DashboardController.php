<?php

class DashboardController
{
    private ProjectService $projectService;

    public function __construct(ProjectService $projectService)
    {
        $this->projectService = $projectService;
    }

    public function index()
    {
        AuthMiddleware::check();

        // Ensure only 'client' role can access this
        if ($_SESSION['user_role'] !== 'client') {
            header('Location: /dashboard');
            exit;
        }

        $clientId = $_SESSION['user_id'] ?? 0;

        // Find project by client_user_id ONLY — email fallback is unreliable
        // (multiple projects can share the same email e.g. internal/admin emails)
        $db = Database::getConnection();
        $project = null;

        if ($clientId > 0) {
            $stmt = $db->prepare("
                SELECT * FROM projects 
                WHERE client_user_id = ? 
                ORDER BY status = 'booked' DESC, id DESC 
                LIMIT 1
            ");
            $stmt->execute([$clientId]);
            $project = $stmt->fetch();
        }

        if (!$project) {
            die("No project linked to your account. Please contact your project manager.");
        }

        // Set proper name in session for layout
        $_SESSION['employee_name'] = $project['name'];

        // Fetch advanced data
        $timeline = $this->projectService->getAdvancedTimeline($project['id']);
        $dashboardData = $this->projectService->getProjectDashboardData($project['id']);
        $estimates = $this->projectService->getProjectEstimates($project['id']);
        $projectDetails = $this->projectService->getProjectById($project['id']);
        $team = $this->projectService->getProjectTeam($project['id']);
        $complimentaries = $this->projectService->getProjectComplimentaryDetails($project['id']);
        
        $warranty = null;
        if (!empty($projectDetails['is_handover'])) {
            $warrantyRepo = new WarrantyRepository();
            $warrantyService = new WarrantyService($warrantyRepo);
            $warranty = $warrantyService->getWarranty($project['id']);
        }

        // Enrich timeline with logs
        foreach ($timeline as &$item) {
            $item['logs'] = $this->projectService->getTimelineLogs($item['id']);
        }

        view('client.dashboard', [
            'project' => $projectDetails,
            'timeline' => $timeline,
            'documents' => $dashboardData['documents'],
            'receipts' => $dashboardData['receipts'],
            'estimates' => $estimates,
            'team' => $team,
            'complimentaries' => $complimentaries,
            'warranty' => $warranty
        ], 'client');
    }
}
