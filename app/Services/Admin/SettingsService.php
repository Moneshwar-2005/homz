<?php

class SettingsService
{
    private PDO $db;
    private EncryptionService $encryptionService;
    private static array $cache = [];

    public function __construct(EncryptionService $encryptionService)
    {
        $this->db = Database::getConnection();
        $this->encryptionService = $encryptionService;
    }

    /**
     * Get a setting value by key
     */
    public function get(string $key, $default = null)
    {
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }

        $stmt = $this->db->prepare("SELECT setting_value, is_encrypted FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();

        if (!$row) {
            return $default;
        }

        $val = $row['setting_value'];
        if ($row['is_encrypted']) {
            $val = $this->encryptionService->decrypt($val);
        }

        self::$cache[$key] = $val;
        return $val;
    }

    /**
     * Set a setting value
     */
    public function set(string $key, string $value, bool $encrypt = false, ?string $description = null): bool
    {
        if ($encrypt) {
            $value = $this->encryptionService->encrypt($value);
        }

        $stmt = $this->db->prepare("
            INSERT INTO system_settings (setting_key, setting_value, is_encrypted, description)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                setting_value = VALUES(setting_value),
                is_encrypted = VALUES(is_encrypted),
                description = IFNULL(VALUES(description), description)
        ");

        $res = $stmt->execute([$key, $value, $encrypt ? 1 : 0, $description]);
        if ($res) {
            unset(self::$cache[$key]);
        }
        return $res;
    }

    /**
     * Get all settings for the UI
     */
    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT * FROM system_settings ORDER BY setting_key");
        $rows = $stmt->fetchAll();
        
        foreach ($rows as &$row) {
            if ($row['is_encrypted']) {
                $row['setting_value'] = $this->encryptionService->decrypt($row['setting_value']);
            }
        }
        return $rows;
    }
}
