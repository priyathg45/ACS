<?php
require_once __DIR__ . '/../classes/Database.php';

class TokenService {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    /**
     * Manages CSRF token: retrieves existing token or generates and stores a new one.
     * @return string The CSRF token.
     * @throws Exception If database operations fail.
     */
    public function manageCsrfToken(): string {
        try {
            // Check if csrf_token column exists
            $stmt = $this->db->prepare("SHOW COLUMNS FROM token_storage LIKE 'csrf_token'");
            $stmt->execute();
            if ($stmt->rowCount() === 0) {
                throw new Exception("CSRF token column missing in token_storage table");
            }

            // Retrieve latest CSRF token
            $stmt = $this->db->prepare("SELECT csrf_token FROM token_storage WHERE csrf_token IS NOT NULL ORDER BY created_at DESC LIMIT 1");
            $stmt->execute();
            $csrfToken = $stmt->fetch(PDO::FETCH_OBJ)->csrf_token ?? null;

            // Generate and store new token if none exists
            if (!$csrfToken) {
                $csrfToken = bin2hex(random_bytes(32));
                $stmt = $this->db->prepare("INSERT INTO token_storage (csrf_token) VALUES (:csrf_token)");
                $stmt->bindValue(':csrf_token', $csrfToken);
                if (!$stmt->execute()) {
                    throw new Exception("Failed to insert CSRF token");
                }
                error_log("TokenService: Generated and stored CSRF token: $csrfToken");
            }

            return $csrfToken;
        } catch (Exception $e) {
            error_log("TokenService: Failed to manage CSRF token: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Clears CSRF token from the database.
     * @throws Exception If database operation fails.
     */
    public function clearCsrfToken(): void {
        try {
            $stmt = $this->db->prepare("UPDATE token_storage SET csrf_token = NULL WHERE csrf_token IS NOT NULL");
            $stmt->execute();
            error_log("TokenService: CSRF token cleared successfully");
        } catch (Exception $e) {
            error_log("TokenService: Failed to clear CSRF token: " . $e->getMessage());
            throw $e;
        }
    }
}
?>