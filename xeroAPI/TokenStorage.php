<?php
require_once __DIR__ . '/../classes/Database.php';

class TokenStorage
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    /**
     * Saves or updates tokens and their associated data.
     *
     * @param array $tokens Associative array of tokens and metadata.
     * @return bool True on success, false on failure.
     */
    public function saveTokens(array $tokens): bool
    {
        try {
            // Check if a token record already exists.
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM token_storage");
            $stmt->execute();
            $exists = $stmt->fetchColumn() > 0;

            if ($exists) {
                // If a record exists, update it.
                $updateStmt = $this->db->prepare("
                    UPDATE token_storage SET
                        id_token = :id_token,
                        access_token = :access_token,
                        refresh_token = :refresh_token,
                        expires_in_seconds = :expires_in_seconds,
                        xero_tenant_id = :xero_tenant_id,
                        state = :state,
                        created_at = NOW()
                ");
                $updateStmt->bindValue(':id_token', $tokens['id_token'] ?? '');
                $updateStmt->bindValue(':access_token', $tokens['access_token'] ?? '');
                $updateStmt->bindValue(':refresh_token', $tokens['refresh_token'] ?? '');
                $updateStmt->bindValue(':expires_in_seconds', $tokens['expires_in_seconds'] ?? 0, PDO::PARAM_INT);
                $updateStmt->bindValue(':xero_tenant_id', $tokens['xero_tenant_id'] ?? '');
                $updateStmt->bindValue(':state', $tokens['state'] ?? null);
                return $updateStmt->execute();
            } else {
                // If no record exists, insert a new one.
                $insertStmt = $this->db->prepare("
                    INSERT INTO token_storage (id_token, access_token, refresh_token, expires_in_seconds, xero_tenant_id, state)
                    VALUES (:id_token, :access_token, :refresh_token, :expires_in_seconds, :xero_tenant_id, :state)
                ");
                $insertStmt->bindValue(':id_token', $tokens['id_token'] ?? '');
                $insertStmt->bindValue(':access_token', $tokens['access_token'] ?? '');
                $insertStmt->bindValue(':refresh_token', $tokens['refresh_token'] ?? '');
                $insertStmt->bindValue(':expires_in_seconds', $tokens['expires_in_seconds'] ?? 0, PDO::PARAM_INT);
                $insertStmt->bindValue(':xero_tenant_id', $tokens['xero_tenant_id'] ?? '');
                $insertStmt->bindValue(':state', $tokens['state'] ?? null);
                return $insertStmt->execute();
            }
        } catch (Exception $e) {
            error_log("TokenStorage: Failed to save tokens: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Retrieves all tokens from storage.
     *
     * @return array|null An associative array of token data, or null if not found.
     */
    public function getTokens(): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT access_token, refresh_token, expires_in_seconds, UNIX_TIMESTAMP(created_at) AS created_at, xero_tenant_id
                FROM token_storage
                ORDER BY created_at DESC
                LIMIT 1
            ");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ? $result : null;
        } catch (Exception $e) {
            error_log("TokenStorage: Failed to get tokens: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Clears all tokens from storage.
     *
     * @return bool True on success.
     */
    public function clearTokens(): bool
    {
        try {
            $stmt = $this->db->prepare("TRUNCATE TABLE token_storage");
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("TokenStorage: Failed to clear tokens: " . $e->getMessage());
            return false;
        }
    }

    // Kept for backward compatibility with your existing code
    public function get($request, string $key): ?string
    {
        try {
            $stmt = $this->db->prepare("SELECT $key FROM token_storage ORDER BY created_at DESC LIMIT 1");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_OBJ);
            return $result->$key ?? null;
        } catch (Exception $e) {
            error_log("TokenStorage: Failed to get $key: " . $e->getMessage());
            return null;
        }
    }

    // Kept for backward compatibility with your existing code
    public function clear($request, ?string $key = null): bool
    {
        try {
            if ($key) {
                $stmt = $this->db->prepare("UPDATE token_storage SET $key = NULL WHERE $key IS NOT NULL");
            } else {
                $stmt = $this->db->prepare("TRUNCATE TABLE token_storage");
            }
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("TokenStorage: Failed to clear $key: " . $e->getMessage());
            return false;
        }
    }
}