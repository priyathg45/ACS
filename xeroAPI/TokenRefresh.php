<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/TokenStorage.php';
require_once __DIR__ . '/../classes/Database.php';

use Dotenv\Dotenv;
use League\OAuth2\Client\Provider\GenericProvider;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;

class TokenRefresh
{
    private $db;
    private $store;

    public function __construct()
    {
        $this->db = new Database();
        $this->store = new TokenStorage();
    }

    /**
     * Checks if a token is valid and refreshes it if necessary.
     * This method keeps the same signature to avoid breaking existing code.
     *
     * @param string|null $accessToken Current access token.
     * @param string|null $refreshToken Refresh token.
     * @return string|null New access token or null on failure.
     */
    public function checkToken(?string $accessToken, ?string $refreshToken): ?string
    {
        $tokens = $this->store->getTokens();

        if (empty($tokens) || empty($tokens['access_token']) || empty($tokens['refresh_token'])) {
            error_log("TokenRefresh: No tokens found in storage or incomplete token set. Re-authorization required.");
            return null;
        }

        $accessToken = $tokens['access_token'];
        $refreshToken = $tokens['refresh_token'];
        $expiryTimestamp = (int)$tokens['created_at'] + (int)$tokens['expires_in_seconds'];

        if ($expiryTimestamp <= (time() + 60)) {
            error_log("TokenRefresh: Token expired or expiring soon. Attempting to refresh.");
            return $this->refreshToken($refreshToken);
        }
        return $accessToken;
    }

    /**
     * Refreshes the access token using the refresh token.
     *
     * @param string $refreshToken The refresh token.
     * @return string|null New access token or null on failure.
     */
    private function refreshToken(string $refreshToken): ?string
    {
        error_log("TokenRefresh: Attempting to refresh token.");
        try {
            // Load environment variables and client data
            $dotenv = Dotenv::createImmutable(__DIR__ . '/../');
            $dotenv->load();

            $stmt = $this->db->prepare("SELECT `values` FROM settings WHERE type = 'client_data' LIMIT 1");
            $stmt->execute();
            $clientData = $stmt->fetch(PDO::FETCH_OBJ);
            if (!$clientData || empty($clientData->values)) {
                throw new Exception("No client data found in the settings table.");
            }
            $clientDataJson = json_decode($clientData->values, true);
            if (json_last_error() !== JSON_ERROR_NONE || empty($clientDataJson['client_id']) || empty($clientDataJson['client_secret'])) {
                throw new Exception("Invalid JSON or missing credentials in client data.");
            }
            $clientId = $clientDataJson['client_id'];
            $clientSecret = $clientDataJson['client_secret'];

            // Initialize OAuth provider
            $provider = new GenericProvider([
                'clientId'                => $clientId,
                'clientSecret'            => $clientSecret,
                'redirectUri'             => $_ENV['XERO_REDIRECT_URI'],
                'urlAuthorize'            => $_ENV['XERO_AUTH_URL'],
                'urlAccessToken'          => $_ENV['XERO_TOKEN_URL'],
                'urlResourceOwnerDetails' => $_ENV['XERO_API_BASE'] . '/Organisation'
            ]);

            $newAccessToken = $provider->getAccessToken('refresh_token', ['refresh_token' => $refreshToken]);
            $currentTokens = $this->store->getTokens();

            $tokens = [
                'id_token'           => $newAccessToken->getValues()['id_token'] ?? '',
                'access_token'       => $newAccessToken->getToken(),
                'refresh_token'      => $newAccessToken->getRefreshToken() ?? $refreshToken,
                'expires_in_seconds' => $newAccessToken->getExpires() ? ($newAccessToken->getExpires() - time()) : 0,
                'xero_tenant_id'     => $currentTokens['xero_tenant_id'] ?? '',
                'state'              => null
            ];

            error_log("TokenRefresh: New tokens received: " . json_encode(['access_token_start' => substr($tokens['access_token'], 0, 10), 'refresh_token_start' => substr($tokens['refresh_token'] ?? '', 0, 10), 'expires_in' => $tokens['expires_in_seconds']]));

            if ($this->store->saveTokens($tokens)) {
                error_log("TokenRefresh: Token refreshed and saved successfully.");
                return $tokens['access_token'];
            } else {
                throw new Exception("Failed to save refreshed tokens to storage.");
            }

        } catch (IdentityProviderException $e) {
            error_log("TokenRefresh: IdentityProviderException while refreshing token: " . $e->getMessage() . " | Response body: " . json_encode($e->getResponseBody()));
            $this->store->clearTokens();
            return null;
        } catch (Exception $e) {
            error_log("TokenRefresh: Failed to refresh token: " . $e->getMessage());
            return null;
        }
    }
}