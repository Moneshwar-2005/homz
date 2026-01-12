<?php
class RequestRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function saveRaiseRequest(array $data)
    {
        $keys = array_keys($data);
        $placeholders = array_fill(0, count($keys), '?');
        $sql = "INSERT INTO raise_requests (" . implode(', ', $keys) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(array_values($data));
    }

    public function getPendingRequests(): array
    {
        return $this->db->query("
            SELECT r.*, p.project_name, p.project_reference, e.quote_reference
            FROM raise_requests r
            JOIN projects p ON p.id = r.customer_id
            LEFT JOIN estimates e ON e.id = r.estimate_id
            WHERE r.request_status = 'pending'
            ORDER BY r.created_at DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRequestsByEstimate($estimateId): array
    {
        $stmt = $this->db->prepare("
            SELECT r.*, p.project_name, p.project_reference, e.quote_reference
            FROM raise_requests r
            JOIN projects p ON p.id = r.customer_id
            LEFT JOIN estimates e ON e.id = r.estimate_id
            WHERE r.estimate_id = ?
            ORDER BY r.created_at DESC
        ");
        $stmt->execute([$estimateId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateRequestStatus($id, $status)
    {
        $stmt = $this->db->prepare("UPDATE raise_requests SET request_status = ? WHERE id = ?");
        return $stmt->execute([$status, $id]);
    }

    public function updateRequest($id, array $data)
    {
        $stmt = $this->db->prepare("UPDATE raise_requests SET reason = ? WHERE id = ?");
        return $stmt->execute([$data['reason'], $id]);
    }
}
