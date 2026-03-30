<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../xeroAPI/TokenStorage.php';
require_once __DIR__ . '/../../service/TokenService.php';

use Dotenv\Dotenv;

// Load environment variables
try {
    $dotenv = Dotenv::createImmutable(__DIR__ . '/../../');
    $dotenv->load();
    $dotenv->required(['APP_BASE_URL','XERO_SETTINGS_ACCOUNTANT_PAGE_REDIRECT_URL'])->notEmpty();
} catch (Exception $e) {
    error_log("Settings: Failed to load .env: " . $e->getMessage());
    http_response_code(500);
    echo "<html><body><h1>Error</h1><p>Failed to load configuration: " . htmlspecialchars($e->getMessage()) . "</p><a href='/acc_xerosettings.php'>Return to settings</a></body></html>";
    exit;
}

// Initialize TokenService and manage CSRF token
$tokenService = new TokenService();
try {
    $csrfToken = $tokenService->manageCsrfToken();
} catch (Exception $e) {
    http_response_code(500);
    echo "<html><body><h1>Error</h1><p>Failed to manage CSRF token: " . htmlspecialchars($e->getMessage()) . "</p><a href='/acc_xerosettings.php'>Return to settings</a></body></html>";
    exit;
}

// Check connection status
$store = new TokenStorage();
$access_token = $store->get(null, 'access_token');
$xero_tenant_id = $store->get(null, 'xero_tenant_id');
$isConnected = !empty($access_token) && !empty($xero_tenant_id);

// Handle disconnection
if (isset($_GET['disconnect']) && $_GET['disconnect'] == '1') {
    if (!isset($_GET['csrf_token']) || $_GET['csrf_token'] !== $csrfToken) {
        error_log("Settings: Invalid CSRF token");
        $message = "Error: Invalid CSRF token";
    } else {
        try {
            if ($store->clear(null)) {
                $tokenService->clearCsrfToken();
                header('location: ' . htmlspecialchars($_ENV['XERO_SETTINGS_ACCOUNTANT_PAGE_REDIRECT_URL']) . '?message=Disconnected successfully');
                exit;
            } else {
                throw new Exception("Failed to clear tokens");
            }
        } catch (Exception $e) {
            error_log("Settings: Disconnect error: " . $e->getMessage());
            $message = "Error disconnecting: " . htmlspecialchars($e->getMessage());
        }
    }
}
?>

<?php include 'header.php'; ?>
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <h2 class="page-title mt-3">System Settings</h2>
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="row g-0">
                    <div class="col-12 col-md-3 border-end">
                        <div class="card-body">
                            <h4 class="subheader">System settings</h4>
                            <div class="list-group list-group-transparent">
                                <a href="#" class="list-group-item list-group-item-action d-flex align-items-center active">Xero Settings</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-9 d-flex flex-column">
                        <div class="card-body">
                            <h2 class="mb-4">Xero Account</h2>
                            <div class="text-center mb-3">
                                <p class="text-<?php echo $isConnected ? 'green' : 'yellow'; ?>">
                                    Status: <?php echo $isConnected ? 'Connected to Xero' : 'Not Connected'; ?>
                                </p>
                            </div>
                            <div class="text-center mb-3">
                                <?php if (!$isConnected): ?>
                                    <a href="<?php echo htmlspecialchars($_ENV['APP_BASE_URL']); ?>/authorization.php" class="btn btn-azure">
                                        <i class="ti ti-link me-2"></i> Connect to Xero
                                    </a>
                                <?php else: ?>
                                    <a href="?disconnect=1&csrf_token=<?php echo htmlspecialchars($csrfToken); ?>" class="btn btn-red">
                                        Disconnect from Xero
                                    </a>
                                <?php endif; ?>
                            </div>
                            <?php if (isset($message)): ?>
                                <div class="alert alert-<?php echo strpos($message, 'Error') === false ? 'success' : 'danger'; ?> mb-3">
                                    <?php echo nl2br(htmlspecialchars($message)); ?>
                                </div>
                            <?php endif; ?>
                            <form id="xeroSettingsForm">
                                <input type="hidden" name="id" id="clientDataId" value="">
                                <h3 class="card-title">Xero Credentials</h3>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="form-label">Client ID</div>
                                        <input type="text" class="form-control" name="client_id" id="clientId" required>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-label">Client Secret</div>
                                        <input type="password" class="form-control" name="client_secret" id="clientSecret" required>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="card-footer bg-transparent mt-auto">
                            <div class="btn-list justify-content-end">
                                <a href="#" class="btn">Cancel</a>
                                <button type="submit" form="xeroSettingsForm" class="btn btn-primary">Submit</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        document.getElementById('xeroSettingsForm').addEventListener('submit', async function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            const clientDataId = document.getElementById('clientDataId').value;
            formData.append('action', clientDataId ? 'update_client_data' : 'add_client_data');

            try {
                const response = await fetch('../../operations/settings_operations.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();
                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: result.message || 'Xero settings saved successfully!',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: result.message || 'Failed to save Xero settings. Please try again.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            } catch (error) {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An error occurred. Please try again later.',
                    timer: 1500,
                    showConfirmButton: false
                });
            }
        });

        // Fetch existing client data on page load
        document.addEventListener('DOMContentLoaded', async function() {
            try {
                const response = await fetch('../../operations/settings_operations.php?action=get_client_data');
                const result = await response.json();
                if (result.success && result.client_data) {
                    document.getElementById('clientDataId').value = result.client_data.id;
                    document.getElementById('clientId').value = result.client_data.client_id;
                    document.getElementById('clientSecret').value = result.client_data.client_secret;
                }
            } catch (error) {
                console.error('Error fetching client data:', error);
            }
        });
    </script>
<?php include '../components/footer.php'; ?>