<?php
class UserRepository extends BaseRepository
{
    /* ====================== 
       LOGIN
    ======================= */

    public function findActiveByEmail(string $email): ?User
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ? AND status = 'Active' LIMIT 1");
        $stmt->execute([$email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? new User($row) : null;
    }

    public function findById($id): ?User
    {
        $row = $this->find('users', $id);
        return $row ? new User($row) : null;
    }

    /* ======================
       FORGOT PASSWORD
    ======================= */

    public function saveResetToken(int $userId, string $token): void
    {
        $this->update('users', ['token' => $token], $userId);
    }

    public function findByResetToken(string $token): ?User
    {
        $row = $this->find('users', $token, 'token');
        return $row ? new User($row) : null;
    }

    public function updatePassword(int $userId, string $hash): void
    {
        $this->update('users', ['password_hash' => $hash, 'token' => null], $userId);
    }

    public function createUser(array $data): void
    {
        $this->insert('users', [
            'employee_id' => $data['employee_id'],
            'email' => $data['email'],
            'password_hash' => $data['password_hash'],
            'role' => $data['role'],
            'token' => $data['token'],
            'status' => $data['status']
        ]);
    }

    public function getUserIdByEmployeeId(string $employeeId): ?int
    {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE employee_id = ? LIMIT 1");
        $stmt->execute([$employeeId]);
        $id = $stmt->fetchColumn();
        return $id ? (int) $id : null;
    }
}
