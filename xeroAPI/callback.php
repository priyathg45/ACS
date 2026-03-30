<?php
session_start();

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../classes/Database.php';

use Dotenv\Dotenv;
use League\OAuth2\Client\Provider\GenericProvider;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use GuzzleHttp\Client as GuzzleClient;

// Function to display a consistent error message and redirect
function displayCallbackError($message, $userRole) {
    $redirectUrl = '';
    $dotenv = Dotenv::createImmutable(__DIR__ . '/../');
    $dotenv->load();

    if ($userRole === 'Accountant') {
        $redirectUrl = $_ENV['XERO_SETTINGS_ACCOUNTANT_PAGE_REDIRECT_URL'] ?? '../pages/accountant/acc_xerosettings.php';
    } elseif ($userRole === 'Admin') {
        $redirectUrl = $_ENV['XERO_SETTINGS_ADMIN_PAGE_REDIRECT_URL'] ?? '../pages/admin/systemsettings.php';
    } else {
        $redirectUrl = '../login.php';
    }

    error_log("Callback: Error displayed for role $userRole: $message");
    http_response_code(500);
    echo "<html><body><h1>Error</h1><p>" . htmlspecialchars($message) . "</p><a href='" . htmlspecialchars($redirectUrl) . "'>Return to dashboard</a></body></html>";
    exit;
}

try {
    // Load environment variables
    $dotenv = Dotenv::createImmutable(__DIR__ . '/../');
    $dotenv->load();
    $dotenv->required([
        'DB_HOST', 'DB_USER', 'DB_PASSWORD', 'DB_NAME',
        'XERO_REDIRECT_URI', 'XERO_AUTH_URL', 'XERO_TOKEN_URL', 'XERO_API_BASE',
        'XERO_SETTINGS_ADMIN_PAGE_REDIRECT_URL', 'XERO_SETTINGS_ACCOUNTANT_PAGE_REDIRECT_URL'
    ])->notEmpty();
} catch (Exception $e) {
    error_log("Callback: Failed to load .env: " . $e->getMessage());
    displayCallbackError("Failed to load configuration: " . $e->getMessage(), $_SESSION['user_role'] ?? null);
}

// Corrected: Fetch client_id and client_secret from the `settings` table
$db = new Database();
try {
    $stmt = $db->prepare("SELECT `values` FROM settings WHERE type = 'client_data' LIMIT 1");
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
} catch (Exception $e) {
    error_log("Callback: Failed to fetch client data: " . $e->getMessage());
    displayCallbackError("Failed to fetch client credentials: " . $e->getMessage(), $_SESSION['user_role'] ?? null);
}

// Initialize OAuth provider
$provider = new GenericProvider([
    'clientId'                => $clientId,
    'clientSecret'            => $clientSecret,
    'redirectUri'             => $_ENV['XERO_REDIRECT_URI'],
    'urlAuthorize'            => $_ENV['XERO_AUTH_URL'],
    'urlAccessToken'          => $_ENV['XERO_TOKEN_URL'],
    'urlResourceOwnerDetails' => $_ENV['XERO_API_BASE'] . '/Organisation',
    'scopes'                  => 'openid profile email offline_access accounting.transactions accounting.contacts accounting.settings payroll.employees payroll.employees.read payroll.payruns payroll.payslip payroll.settings payroll.settings.read',
    'scopeSeparator'          => ' '
]);

// Handle OAuth callback
try {
    $receivedState = $_GET['state'] ?? '';
    $receivedCode = $_GET['code'] ?? '';

    // Validate state
    if (empty($receivedState)) {
        throw new Exception("Missing state parameter in callback URL.");
    }

    $stmt = $db->prepare("SELECT state FROM token_storage WHERE state = :state ORDER BY created_at DESC LIMIT 1");
    $stmt->bindValue(':state', $receivedState);
    $stmt->execute();
    $storedState = $stmt->fetchColumn();

    if (!$storedState || $receivedState !== $storedState) {
        throw new Exception("Authorization failed due to an invalid state parameter.");
    }

    // Handle OAuth errors
    if (isset($_GET['error'])) {
        $errorDescription = $_GET['error_description'] ?? 'No description';
        throw new Exception("OAuth Error: " . $errorDescription);
    }

    if (empty($receivedCode)) {
        throw new Exception("Missing authorization code.");
    }

    // Exchange code for access token
    $accessToken = $provider->getAccessToken('authorization_code', [
        'code' => $receivedCode
    ]);

    // Prepare tokens
    $tokens = [
        'id_token'           => $accessToken->getValues()['id_token'] ?? '',
        'access_token'       => $accessToken->getToken(),
        'refresh_token'      => $accessToken->getRefreshToken(),
        'expires_in_seconds' => $accessToken->getExpires() - time(),
        'xero_tenant_id'     => '',
    ];

    // Fetch tenant ID
    $client = new GuzzleClient();
    $response = $client->get($_ENV['XERO_API_BASE'] . '/connections', [
        'headers' => [
            'Authorization' => 'Bearer ' . $tokens['access_token'],
            'Accept'        => 'application/json'
        ]
    ]);

    $connections = json_decode($response->getBody(), true);
    if (empty($connections) || !isset($connections[0]['tenantId'])) {
        throw new Exception("Failed to retrieve xero_tenant_id.");
    }
    $tokens['xero_tenant_id'] = $connections[0]['tenantId'];

    // Update the existing state record with tokens and remove the state value to prevent reuse
    $stmt = $db->prepare("UPDATE token_storage SET id_token = :id_token, access_token = :access_token, refresh_token = :refresh_token, expires_in_seconds = :expires_in_seconds, xero_tenant_id = :xero_tenant_id, state = NULL WHERE state = :state");
    $stmt->bindValue(':id_token', $tokens['id_token']);
    $stmt->bindValue(':access_token', $tokens['access_token']);
    $stmt->bindValue(':refresh_token', $tokens['refresh_token']);
    $stmt->bindValue(':expires_in_seconds', $tokens['expires_in_seconds'], PDO::PARAM_INT);
    $stmt->bindValue(':xero_tenant_id', $tokens['xero_tenant_id']);
    $stmt->bindValue(':state', $receivedState);
    $stmt->execute();

    if ($stmt->rowCount() === 0) {
        $stmt = $db->prepare("INSERT INTO token_storage (id_token, access_token, refresh_token, expires_in_seconds, xero_tenant_id) VALUES (:id_token, :access_token, :refresh_token, :expires_in_seconds, :xero_tenant_id)");
        $stmt->bindValue(':id_token', $tokens['id_token']);
        $stmt->bindValue(':access_token', $tokens['access_token']);
        $stmt->bindValue(':refresh_token', $tokens['refresh_token']);
        $stmt->bindValue(':expires_in_seconds', $tokens['expires_in_seconds'], PDO::PARAM_INT);
        $stmt->bindValue(':xero_tenant_id', $tokens['xero_tenant_id']);
        if (!$stmt->execute()) {
            throw new Exception("Failed to save tokens to database.");
        }
    }
    error_log("Callback: Tokens saved successfully to token_storage");

    // Get user role from session
    if (!isset($_SESSION['user_role'])) {
        throw new Exception("User not logged in or role not found.");
    }

    $userRole = $_SESSION['user_role'];
    error_log("Callback: User role: $userRole");

    // Redirect based on user role
    $redirectUrl = '';
    if ($userRole === 'Accountant') {
        $redirectUrl = $_ENV['XERO_SETTINGS_ACCOUNTANT_PAGE_REDIRECT_URL'];
    } elseif ($userRole === 'Admin') {
        $redirectUrl = $_ENV['XERO_SETTINGS_ADMIN_PAGE_REDIRECT_URL'];
    } else {
        throw new Exception("Invalid user role: $userRole");
    }

    header("Location: " . $redirectUrl);
    exit;

} catch (IdentityProviderException $e) {
    $errorDetails = $e->getResponseBody() ? json_encode($e->getResponseBody()) : $e->getMessage();
    error_log("Callback: Token exchange failed: $errorDetails | Redirect URI: " . $_ENV['XERO_REDIRECT_URI'] . " | Client ID: $clientId");
    displayCallbackError("Token Exchange Error: " . $e->getMessage(), $_SESSION['user_role'] ?? null);
} catch (Exception $e) {
    error_log("Callback: General error: " . $e->getMessage());
    displayCallbackError("Error: " . $e->getMessage(), $_SESSION['user_role'] ?? null);
}