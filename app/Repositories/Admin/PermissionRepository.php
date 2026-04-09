<?php
class PermissionRepository extends BaseRepository
{
    /**
     * Get page permissions (pages user can access)
     */
    public function getPagePermissions(string $employeeId): array
    {
        $stmt = $this->db->prepare("
            SELECT p.slug
            FROM page_permissions pp
            JOIN pages p ON p.id = pp.page_id
            WHERE pp.employee_id = ?
        ");
        $stmt->execute([$employeeId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Get action permissions (sub permissions)
     */
    public function getSubPermissions(string $employeeId): array
    {
        $stmt = $this->db->prepare("
            SELECT sp.slug
            FROM sub_permission_assignments spa
            JOIN sub_permissions sp ON sp.id = spa.sub_permission_id
            WHERE spa.employee_id = ?
        ");
        $stmt->execute([$employeeId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Get all user IDs that have a specific sub-permission
     */
    public function getUsersBySubPermission(string $slug): array
    {
        $stmt = $this->db->prepare("
            SELECT u.id
            FROM sub_permission_assignments spa
            JOIN sub_permissions sp ON sp.id = spa.sub_permission_id
            JOIN users u ON u.employee_id = spa.employee_id
            WHERE sp.slug = ? AND u.status = 'active'
        ");
        $stmt->execute([$slug]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Get all active user IDs by role(s)
     */
    public function getUserIdsByRole(array $roles): array
    {
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        $stmt = $this->db->prepare("
            SELECT DISTINCT id FROM users
            WHERE role IN ($placeholders) AND status = 'active'
        ");
        $stmt->execute($roles);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Get all user IDs that have a specific sub-permission, filtered by city if the permission requires it
     */
    public function getUsersBySubPermissionForCity(string $slug, int $cityId): array
    {
        $stmt = $this->db->prepare("
            SELECT DISTINCT u.id
            FROM sub_permission_assignments spa
            JOIN sub_permissions sp ON sp.id = spa.sub_permission_id
            JOIN users u ON u.employee_id = spa.employee_id
            WHERE sp.slug = ? AND u.status = 'active'
            AND (sp.requires_city_scope = 0 OR EXISTS (
                SELECT 1 FROM user_cities uc 
                WHERE uc.user_id = u.id AND uc.sub_permission_id = sp.id AND uc.city_id = ?
            ))
        ");
        $stmt->execute([$slug, $cityId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Get sub_permission_id by slug
     */
    public function getSubPermissionIdBySlug($slug)
    {
        static $cache = [];
        if (isset($cache[$slug]))
            return $cache[$slug];

        $result = $this->find('sub_permissions', $slug, 'slug');
        $cache[$slug] = $result ? $result['id'] : null;
        return $cache[$slug];
    }

    public function getUserBranches($slugOrId = null)
    {
        $userId = Auth::user()->id ?? null;
        if (!$userId)
            return [];

        $subPermissionId = is_numeric($slugOrId) ? $slugOrId : $this->getSubPermissionIdBySlug($slugOrId);
        if (!$subPermissionId)
            return [];

        $stmt = $this->db->prepare("SELECT * FROM user_branches WHERE user_id = ? AND sub_permission_id = ?");
        $stmt->execute([$userId, $subPermissionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUserCities($slugOrId = null)
    {
        $userId = Auth::user()->id ?? null;
        if (!$userId)
            return [];

        $subPermissionId = is_numeric($slugOrId) ? $slugOrId : $this->getSubPermissionIdBySlug($slugOrId);
        if (!$subPermissionId)
            return [];

        $stmt = $this->db->prepare("SELECT * FROM user_cities WHERE user_id = ? AND sub_permission_id = ?");
        $stmt->execute([$userId, $subPermissionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ======================
       ADMIN METHODS
    ======================= */

    public function getAllPages(): array
    {
        return $this->all('pages', 'module, name');
    }

    public function getSubPermissionsByPage(): array
    {
        $stmt = $this->db->query("
            SELECT sp.*, sp.requires_city_scope as has_city_constraint, sp.requires_branch_scope as has_branch_constraint
            FROM sub_permissions sp ORDER BY sp.page_id, sp.permission_name
        ");
        $subs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $grouped = [];
        foreach ($subs as $sub)
            $grouped[$sub['page_id']][] = $sub;
        return $grouped;
    }

    public function getActiveEmployeeUsers(): array
    {
        $stmt = $this->db->query("SELECT employee.*, users.id as user_id FROM employee LEFT JOIN users ON employee.employee_id = users.employee_id WHERE users.status = 'active' ORDER BY full_name");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUserPageAssignments(): array
    {
        $stmt = $this->db->query("SELECT employee_id, page_id FROM page_permissions");
        $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $grouped = [];
        foreach ($assignments as $a)
            $grouped[$a['employee_id']][] = $a['page_id'];
        return $grouped;
    }

    public function getUserSubAssignments(): array
    {
        $stmt = $this->db->query("SELECT employee_id, sub_permission_id FROM sub_permission_assignments");
        $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $grouped = [];
        foreach ($assignments as $a)
            $grouped[$a['employee_id']][] = $a['sub_permission_id'];
        return $grouped;
    }

    public function getUserCitiesAssignments(): array
    {
        $stmt = $this->db->query("SELECT user_id, city_id, sub_permission_id FROM user_cities");
        $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $grouped = [];
        foreach ($assignments as $a)
            $grouped[$a['user_id']][$a['sub_permission_id']][] = $a['city_id'];
        return $grouped;
    }

    public function getUserBranchesAssignments(): array
    {
        $stmt = $this->db->query("SELECT user_id, branch_id, sub_permission_id FROM user_branches");
        $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $grouped = [];
        foreach ($assignments as $a)
            $grouped[$a['user_id']][$a['sub_permission_id']][] = $a['branch_id'];
        return $grouped;
    }

    public function updatePermissions($employeeId, array $pageIds, array $subPermissionIds, array $cities, array $branches): void
    {
        $userRow = $this->find('users', $employeeId, 'employee_id');
        $userId = $userRow ? (int) $userRow['id'] : null;
        if (!$userId)
            throw new Exception("User not found for employee_id: {$employeeId}");

        $placeholders = implode(',', array_fill(0, count($subPermissionIds) ?: 0, '?'));
        $scopedSubs = [];
        if (!empty($subPermissionIds)) {
            $stmt = $this->db->prepare("SELECT id, requires_city_scope, requires_branch_scope FROM sub_permissions WHERE id IN ($placeholders)");
            $stmt->execute($subPermissionIds);
            $scopedSubs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        $this->delete('page_permissions', $employeeId, 'employee_id');
        $this->delete('sub_permission_assignments', $employeeId, 'employee_id');
        $this->delete('user_cities', $userId, 'user_id');
        $this->delete('user_branches', $userId, 'user_id');

        foreach ($pageIds as $pageId)
            $this->insert('page_permissions', ['employee_id' => $employeeId, 'page_id' => $pageId]);
        foreach ($subPermissionIds as $subId)
            $this->insert('sub_permission_assignments', ['employee_id' => $employeeId, 'sub_permission_id' => $subId]);

        foreach ($scopedSubs as $sub) {
            if ($sub['requires_city_scope']) {
                foreach ($cities as $cityId)
                    $this->insert('user_cities', ['user_id' => $userId, 'city_id' => $cityId, 'sub_permission_id' => $sub['id']]);
            }
            if ($sub['requires_branch_scope']) {
                foreach ($branches as $branchId)
                    $this->insert('user_branches', ['user_id' => $userId, 'branch_id' => $branchId, 'sub_permission_id' => $sub['id']]);
            }
        }
    }

    public function addPage(array $data): void
    {
        $this->insert('pages', [
            'page_name' => $data['page_name'],
            'page_url' => $data['page_url'],
            'module' => $data['module'],
            'icon' => $data['icon'] ?? null
        ]);
    }

    public function updatePage(array $data): void
    {
        $id = $data['id'];
        $this->update('pages', [
            'name' => $data['page_name'] ?? $data['name'],
            'link' => $data['page_url'] ?? $data['link'],
            'module' => $data['module'],
            'icon' => $data['icon'] ?? null
        ], $id);
    }

    public function deletePage(int $id): void
    {
        $this->delete('pages', $id);
    }

    public function addSubPermission(array $data): void
    {
        $this->insert('sub_permissions', [
            'page_id' => $data['page_id'],
            'permission_name' => $data['permission_name'],
            'slug' => $data['slug'],
            'requires_city_scope' => isset($data['requires_city_scope']) ? 1 : 0,
            'requires_branch_scope' => isset($data['requires_branch_scope']) ? 1 : 0
        ]);
    }

    public function updateSubPermission(array $data): void
    {
        $id = $data['id'];
        $this->update('sub_permissions', [
            'page_id' => $data['page_id'],
            'permission_name' => $data['permission_name'],
            'slug' => $data['slug'],
            'requires_city_scope' => isset($data['requires_city_scope']) ? 1 : 0,
            'requires_branch_scope' => isset($data['requires_branch_scope']) ? 1 : 0
        ], $id);
    }

    public function deleteSubPermission(int $id): void
    {
        $this->delete('sub_permissions', $id);
    }
}
