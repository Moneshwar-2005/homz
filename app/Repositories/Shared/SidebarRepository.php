<?php
class SidebarRepository extends BaseRepository
{
    public function getSidebarTree(string $employeeId): array
    {
        $stmt = $this->db->prepare("
            SELECT p.id, p.name, p.module, p.slug, p.icon, p.link
            FROM page_permissions pp
            JOIN pages p ON p.id = pp.page_id
            WHERE pp.employee_id = ? 
              AND p.module != 'QC'
              AND p.name NOT LIKE '%QC%'
              AND p.name NOT LIKE '%Designer Availability%'
              AND p.link NOT LIKE '%/qc%'
            ORDER BY p.module, p.name
        ");

        $stmt->execute([$employeeId]);
        $pages = $stmt->fetchAll();

        $tree = [];
        foreach ($pages as $p) {
            $tree[$p['module']][] = $p;
        }

        return $tree;
    }
}
