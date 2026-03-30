<?php
session_start(); // Ensure session is started to access user_role

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/TokenStorage.php';
require_once __DIR__ . '/../classes/Database.php';

use Dotenv\Dotenv;
use League\OAuth2\Client\Provider\GenericProvider;

// Function to display role-based error message
function displayError($message, $userRole) {
    $redirectUrl = '';
    $dotenv = Dotenv::createImmutable(__DIR__ . '/../');
    $dotenv->load();

    // Determine redirect URL based on user role
    if ($userRole === 'Accountant') {
        $redirectUrl = $_ENV['XERO_SETTINGS_ACCOUNTANT_PAGE_REDIRECT_URL'] ?? '../pages/accountant/acc_xerosettings.php';
    } elseif ($userRole === 'Admin') {
        $redirectUrl = $_ENV['XERO_SETTINGS_ADMIN_PAGE_REDIRECT_URL'] ?? '../pages/admin/systemsettings.php';
    } else {
        // Fallback for undefined roles or unauthenticated users
        $redirectUrl = '../login.php';
    }

    error_log("Authorize: Error displayed for role $userRole: $message");
    http_response_code(500);
    echo "<html><body><h1>Error</h1><p>" . htmlspecialchars($message) . "</p><a href='$redirectUrl'>Return to dashboard</a></body></html>";
    exit;
}

try {
    // Load environment variables
    $dotenv = Dotenv::createImmutable(__DIR__ . '/../');
    $dotenv->load();
    $dotenv->required(['DB_HOST', 'DB_USER', 'DB_PASSWORD', 'DB_NAME', 'XERO_REDIRECT_URI', 'XERO_AUTH_URL', 'XERO_TOKEN_URL', 'XERO_API_BASE', 'APP_BASE_URL'])->notEmpty();
} catch (Exception $e) {
    error_log("Authorize: Failed to load .env: " . $e->getMessage());
    displayError("Failed to load configuration: " . $e->getMessage(), $_SESSION['user_role'] ?? null);
}

// Fetch client_id and client_secret from client_data
$db = new Database();
try {
    $stmt = $db->prepare("SELECT `values` FROM settings WHERE type = 'client_data' LIMIT 1");
    $stmt->execute();
    $clientData = $stmt->fetch(PDO::FETCH_OBJ);
    if (!$clientData) {
        throw new Exception("No client data found in database");
    }
    $clientDataJson = json_decode($clientData->values, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Invalid JSON in client data");
    }
    $clientId = $clientDataJson['client_id'] ?? null;
    $clientSecret = $clientDataJson['client_secret'] ?? null;
    if (!$clientId || !$clientSecret) {
        throw new Exception("Client ID or Client Secret missing in client data");
    }

} catch (Exception $e) {
    error_log("Authorize: Failed to fetch client data: " . $e->getMessage());
    displayError("Failed to fetch client credentials: " . $e->getMessage(), $_SESSION['user_role'] ?? null);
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

// Generate and store state in token_storage
$state = bin2hex(random_bytes(16));
try {
    $stmt = $db->prepare("INSERT INTO token_storage (state) VALUES (:state)");
    $stmt->bindValue(':state', $state);
    if (!$stmt->execute()) {
        throw new Exception("Failed to save state to database");
    }
    error_log("Authorize: Generated and stored state: " . $state);
} catch (Exception $e) {
    error_log("Authorize: Failed to store state: " . $e->getMessage());
    displayError("Failed to store state parameter: " . $e->getMessage(), $_SESSION['user_role'] ?? null);
}

// Redirect to Xero authorization URL
try {
    $authorizationUrl = $provider->getAuthorizationUrl(['state' => $state]);
    error_log("Authorize: Redirecting to $authorizationUrl");
    header('Location: ' . $authorizationUrl);
    exit;
} catch (Exception $e) {
    error_log("Authorize: Failed to generate authorization URL: " . $e->getMessage());
    displayError("Failed to initiate authorization: " . $e->getMessage(), $_SESSION['user_role'] ?? null);
}
?>