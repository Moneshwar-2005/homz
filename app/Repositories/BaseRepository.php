<?php

abstract class BaseRepository
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getDb(): PDO
    {
        return $this->db;
    }

    /**
     * Fetch a single record by dynamic criteria.
     */
    public function find(string $table, $id, string $idColumn = 'id')
    {
        $stmt = $this->db->prepare("SELECT * FROM $table WHERE $idColumn = ? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Fetch all records from a table.
     */
    public function all(string $table, ?string $orderBy = null)
    {
        $sql = "SELECT * FROM $table";
        if ($orderBy) {
            $sql .= " ORDER BY $orderBy";
        }
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Dynamic Insert.
     */
    public function insert(string $table, array $data)
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));

        $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
        $stmt = $this->db->prepare($sql);

        if ($stmt->execute(array_values($data))) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    /**
     * Dynamic Update.
     */
    public function update(string $table, array $data, $id, string $idColumn = 'id')
    {
        $fields = implode(' = ?, ', array_keys($data)) . ' = ?';
        $sql = "UPDATE $table SET $fields WHERE $idColumn = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute(array_merge(array_values($data), [$id]));
    }

    /**
     * Dynamic Delete.
     */
    public function delete(string $table, $id, string $idColumn = 'id')
    {
        $stmt = $this->db->prepare("DELETE FROM $table WHERE $idColumn = ?");
        return $stmt->execute([$id]);
    }
}
