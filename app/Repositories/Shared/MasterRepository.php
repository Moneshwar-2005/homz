<?php

class MasterRepository extends BaseRepository
{
    /* ======================
       CITIES
    ======================= */
    public function getCities(): array
    {
        return $this->all('cities', 'name ASC');
    }

    /* ======================
       BRANCHES
    ======================= */
    public function getBranches(): array
    {
        return $this->all('branch', 'branch_name ASC');
    }

    public function getBranchesByCity($cityId): array
    {
        $stmt = $this->db->prepare("SELECT id, branch_name FROM branch WHERE city_id = ? ORDER BY branch_name ASC");
        $stmt->execute([$cityId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCityIdByBranch($branchId)
    {
        $branch = $this->find('branch', $branchId);
        return $branch ? $branch['city_id'] : null;
    }

    /* ======================
       COMPANIES
    ======================= */
    public function getCompanies(): array
    {
        return $this->all('company', 'name ASC');

    }

    /* ======================
       DEPARTMENTS
    ======================= */
    public function getDepartments(): array
    {
        return $this->all('department', 'department_name ASC');
    }

    /* ======================
       COMPLIMENTARIES
    ======================= */
    public function getComplimentaries(): array
    {
        return $this->all('complimentaries', 'name ASC');
    }

    public function getActiveComplimentaries(): array
    {
        $stmt = $this->db->query("SELECT * FROM complimentaries WHERE status = 'Active' ORDER BY name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getComplimentaryById($id)
    {
        return $this->find('complimentaries', $id);
    }

    public function updateComplimentary($id, $data)
    {
        return $this->update('complimentaries', [
            'name' => $data['name'],
            'cash_discount' => $data['cash_discount']
        ], $id);
    }

    public function toggleComplimentaryStatus($id)
    {
        $current = $this->getComplimentaryById($id);
        if (!$current)
            return false;

        $newStatus = ($current['status'] === 'Active') ? 'Inactive' : 'Active';
        return $this->update('complimentaries', ['status' => $newStatus], $id);
    }
}
