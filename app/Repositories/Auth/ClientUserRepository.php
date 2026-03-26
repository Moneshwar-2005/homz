<?php
class ClientUserRepository extends BaseRepository
{
    public function findActiveByEmail(string $email): ?ClientUser
    {
        $stmt = $this->db->prepare("SELECT * FROM client_users WHERE email = ? AND status = 'Active' LIMIT 1");
        $stmt->execute([$email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? new ClientUser($row) : null;
    }

    public function findById($id): ?ClientUser
    {
        $row = $this->find('client_users', $id);
        return $row ? new ClientUser($row) : null;
    }

    public function createOrUpdateClient(string $email, string $passwordHash): int
    {
        $existing = $this->findActiveByEmail($email);
        if ($existing) {
            $this->update('client_users', ['password_hash' => $passwordHash], $existing->id);
            return (int) $existing->id;
        } else {
            $this->insert('client_users', [
                'email' => $email,
                'password_hash' => $passwordHash,
                'status' => 'Active'
            ]);
            return (int) $this->db->lastInsertId();
        }
    }
}
