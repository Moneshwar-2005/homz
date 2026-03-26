<?php

class WarrantyRepository extends BaseRepository
{
    public function getByProjectId($projectId)
    {
        $stmt = $this->db->prepare("SELECT * FROM warranty_cards WHERE project_id = ?");
        $stmt->execute([$projectId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function saveWarranty(array $data)
    {
        return $this->insert('warranty_cards', $data);
    }
}
