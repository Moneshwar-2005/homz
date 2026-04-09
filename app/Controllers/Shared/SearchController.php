<?php

class SearchController extends BaseController
{
    private ProjectRepository $projectRepo;
    private SidebarRepository $sidebarRepo;

    public function __construct(ProjectRepository $projectRepo, SidebarRepository $sidebarRepo)
    {
        $this->projectRepo = $projectRepo;
        $this->sidebarRepo = $sidebarRepo;
    }

    public function smartSearch()
    {
        $query = $this->query('q');
        if (empty($query) || strlen($query) < 2) {
            $this->jsonResponse(['success' => false, 'data' => []]);
        }

        $term = '%' . $query . '%';
        $results = [];

        // 1. Search Projects
        $stmt = $this->projectRepo->getDb()->prepare("
            SELECT id, project_name, project_reference, token, name as customer_name
            FROM projects 
            WHERE project_name LIKE ? OR project_reference LIKE ? OR name LIKE ?
            LIMIT 5
        ");
        $stmt->execute([$term, $term, $term]);
        $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($projects as $p) {
            $results[] = [
                'title' => $p['project_name'],
                'subtitle' => ($p['customer_name'] ?? 'N/A') . ' | ' . $p['project_reference'],
                'url' => BASE_PATH . '/projects/view/' . $p['token'],
                'type' => 'Project',
                'icon' => 'bi-briefcase'
            ];
        }

        // 2. Search Estimates
        $stmt = $this->projectRepo->getDb()->prepare("
            SELECT e.id, e.quote_reference, e.token, p.name as customer_name, p.project_name
            FROM estimates e
            JOIN projects p ON e.customer_id = p.id
            WHERE e.quote_reference LIKE ? OR p.name LIKE ? OR p.project_name LIKE ?
            LIMIT 5
        ");
        $stmt->execute([$term, $term, $term]);
        $estimates = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($estimates as $e) {
            $results[] = [
                'title' => $e['quote_reference'],
                'subtitle' => ($e['customer_name'] ?? 'No Customer') . ' | ' . ($e['project_name'] ?? ''),
                'url' => BASE_PATH . '/estimates/view/' . $e['token'],
                'type' => 'Estimate',
                'icon' => 'bi-file-earmark-text'
            ];
        }


        // 4. Search Menu / Modules (Dynamic from Sidebar)
        $employeeId = $_SESSION['user_employee_id'] ?? '';
        if ($employeeId) {
            $sidebarTree = $this->sidebarRepo->getSidebarTree($employeeId);
            foreach ($sidebarTree as $module => $pages) {
                foreach ($pages as $p) {
                    if (stripos($p['name'], $query) !== false || stripos($module, $query) !== false) {
                        $results[] = [
                            'title' => $p['name'],
                            'subtitle' => $module,
                            'url' => BASE_PATH . $p['link'],
                            'type' => 'System',
                            'icon' => $p['icon'] ?: 'bi-circle'
                        ];
                    }
                }
            }
        }

        $this->jsonResponse(['success' => true, 'data' => $results]);
    }
}
