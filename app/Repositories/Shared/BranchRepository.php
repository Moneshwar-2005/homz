<?php

class BranchRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getAll(): array
    {
        return $this->db
            ->query("SELECT id, branch_name, city_id FROM branch")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByCity($cityId): array
    {
        $stmt = $this->db->prepare("SELECT id, branch_name FROM branch WHERE city_id = ?");
        $stmt->execute([$cityId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCityIdByBranch($branchId)
    {
        $stmt = $this->db->prepare("SELECT city_id FROM branch WHERE id = ?");
        $stmt->execute([$branchId]);
        return $stmt->fetchColumn();
    }
}
