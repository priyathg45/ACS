<?php
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Settings.php';
require_once __DIR__ . '/../service/SystemService.php';

class SettingsService {
    private $db;
    private $systemService;

    public function __construct() {
        $this->db = new Database();
        $this->systemService = new SystemService();
    }

    public function getSettings($type) {
        try {
            $this->db->query('SELECT id, type, `values`, created_at, updated_at FROM settings WHERE type = :type LIMIT 1');
            $this->db->bind(':type', $type);
            $row = $this->db->single();
            
            if ($row) {
                $settings = new Settings(
                    $row->id,
                    $row->type,
                    json_decode($row->values, true),
                    $row->created_at,
                    $row->updated_at
                );
                return $settings;
            }
            return null;
        } catch (Exception $e) {
            error_log("SettingsService: Error fetching settings for type {$type} - " . $e->getMessage());
            throw $e;
        }
    }

    public function saveSettings($type, $values) {
        try {
            $this->db->query('
                INSERT INTO settings (type, `values`, created_at, updated_at)
                VALUES (:type, :values, NOW(), NOW())
                ON DUPLICATE KEY UPDATE `values` = :values, updated_at = NOW()
            ');
            $this->db->bind(':type', $type);
            $this->db->bind(':values', json_encode($values));
            
            if ($this->db->execute()) {
                $this->systemService->logEvent(
                    'settings',
                    'UPDATE',
                    $type,
                    'System',
                    null,
                    $values,
                    "Settings for {$type} updated"
                );
                return true;
            }
            return false;
        } catch (Exception $e) {
            error_log("SettingsService: Error saving settings for type {$type} - " . $e->getMessage());
            throw $e;
        }
    }
}
?>