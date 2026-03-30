<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
header("Pragma: no-cache"); // HTTP 1.0.
header("Expires: 0");
// Start session early so we can safely read/write session before any output
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$required_files = [
    '../components/head.php',
    '../components/footer.php',
    '../../operations/settings_operations.php',
    '../../xeroAPI/TokenStorage.php',
    '../../service/TokenService.php',
    '../../vendor/autoload.php'
];
foreach ($required_files as $file) {
    if (!file_exists(__DIR__ . '/' . $file)) {
        error_log("SystemSettings: Missing file: $file");
        http_response_code(500);
        echo "<html><body><h1>Error</h1><p>Missing required file: $file</p><a href='/systemsettings.php'>Return to settings</a></body></html>";
        exit;
    }
}

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../xeroAPI/TokenStorage.php';
require_once __DIR__ . '/../../service/TokenService.php';

use Dotenv\Dotenv;

try {
    $dotenv_path = __DIR__ . '/../..';
    if (!file_exists($dotenv_path . '/.env')) {
        $dotenv_path = __DIR__ . '/..';
        if (!file_exists($dotenv_path . '/.env')) {
            throw new Exception("No .env file found in $dotenv_path or parent directories. Please create a .env file with APP_BASE_URL.");
        }
    }
    $dotenv = Dotenv::createImmutable($dotenv_path);
    $dotenv->load();
    $dotenv->required(['APP_BASE_URL'])->notEmpty();
} catch (Exception $e) {
    error_log("SystemSettings: Failed to load .env: " . $e->getMessage());
    http_response_code(500);
    echo "<html><body><h1>Error</h1><p>Failed to load configuration: " . htmlspecialchars($e->getMessage()) . "</p><a href='/systemsettings.php'>Return to settings</a></body></html>";
    exit;
}

// Restrict to admins only
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: /login.php");
    exit;
}

$tokenService = new TokenService();
try {
    // Create or reuse CSRF token for this request
    $csrfToken = $tokenService->manageCsrfToken();
} catch (Exception $e) {
    error_log("SystemSettings: CSRF token error: " . $e->getMessage());
    http_response_code(500);
    echo "<html><body><h1>Error</h1><p>Failed to manage CSRF token: " . htmlspecialchars($e->getMessage()) . "</p><a href='/systemsettings.php'>Return to settings</a></body></html>";
    exit;
}

$store = new TokenStorage();
$access_token = $store->get(null, 'access_token');
$xero_tenant_id = $store->get(null, 'xero_tenant_id');
$isConnected = !empty($access_token) && !empty($xero_tenant_id);

// Prepare redirect URL (from env) used after actions
$redirectUrl = $_ENV['XERO_SETTINGS_ADMIN_PAGE_REDIRECT_URL'] ?? '/pages/admin/systemsettings.php';

// Handle disconnect BEFORE any output so that header() redirects work
if (isset($_GET['disconnect']) && $_GET['disconnect'] == '1') {
    if (!isset($_GET['csrf_token']) || $_GET['csrf_token'] !== $csrfToken) {
        error_log("SystemSettings: Invalid CSRF token for disconnection");
        // Redirect back without the disconnect param to avoid being stuck on the action URL
        $to = $redirectUrl . (strpos($redirectUrl, '?') !== false ? '&' : '?') . 'message=' . urlencode('Error: Invalid CSRF token');
        header('Location: ' . $to, true, 303);
        exit;
    } else {
        try {
            if ($store->clear(null)) {
                // Clear CSRF and redirect back to a clean URL (no disconnect param)
                $tokenService->clearCsrfToken();
                $to = $redirectUrl . (strpos($redirectUrl, '?') !== false ? '&' : '?') . 'message=' . urlencode('Disconnected successfully');
                header('Location: ' . $to, true, 303);
                exit;
            } else {
                throw new Exception("Failed to clear tokens");
            }
        } catch (Exception $e) {
            error_log("SystemSettings: Disconnect error: " . $e->getMessage());
            $to = $redirectUrl . (strpos($redirectUrl, '?') !== false ? '&' : '?') . 'message=' . urlencode('Error disconnecting: ' . $e->getMessage());
            header('Location: ' . $to, true, 303);
            exit;
        }
    }
}

$selected_setting = isset($_GET['setting']) ? $_GET['setting'] : 'xero';
$valid_settings = ['xero', 'email', 'external', 'xero_mapping', 'xero_invoice_items'];
if (!in_array($selected_setting, $valid_settings)) {
    $selected_setting = 'xero';
}

// Surface any message passed via redirect
if (!isset($message) && isset($_GET['message'])) {
    $message = $_GET['message'];
}

// Include header only after we've handled any redirects
include 'header.php';

require_once __DIR__ . '/../components/head.php';
?>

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

            <div id="loadingOverlay" class="d-none" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); z-index: 1000; display: flex; align-items: center; justify-content: center; flex-direction: column;">
                <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="text-white mt-2">Saving settings, please wait...</p>
            </div>
            <div class="card">
                <div class="row g-0">
                    <div class="col-12 col-md-2 border-end">
                        <div class="card-body">
                            <h4 class="subheader">System Settings</h4>
                            <div class="list-group list-group-transparent">
                                <a href="?setting=xero" class="list-group-item list-group-item-action d-flex align-items-center <?php echo $selected_setting === 'xero' ? 'active' : ''; ?>">Xero Settings</a>
                                <a href="?setting=xero_mapping" class="list-group-item list-group-item-action d-flex align-items-center <?php echo $selected_setting === 'xero_mapping' ? 'active' : ''; ?>">Xero Mapping</a>
                                <a href="?setting=xero_invoice_items" class="list-group-item list-group-item-action d-flex align-items-center <?php echo $selected_setting === 'xero_invoice_items' ? 'active' : ''; ?>">Xero Invoice Items</a>
                                <a href="./logs.php" class="list-group-item list-group-item-action d-flex align-items-center">System Logs</a>
                                <a href="?setting=email" class="list-group-item list-group-item-action d-flex align-items-center <?php echo $selected_setting === 'email' ? 'active' : ''; ?>">Email Settings</a>
                                <a href="?setting=external" class="list-group-item list-group-item-action d-flex align-items-center <?php echo $selected_setting === 'external' ? 'active' : ''; ?>">External Settings</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-10 d-flex flex-column">
                        <?php if ($selected_setting === 'xero'): ?>
                            <!-- Xero Settings -->
                            <div id="xero-settings" class="card-body">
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
                                <form id="xeroSettingsForm" class="needs-validation" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                    <h3 class="card-title">Xero Credentials</h3>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="form-label">Client ID</div>
                                            <input type="text" class="form-control" name="client_id" id="clientId" required>
                                            <div class="invalid-feedback">Please enter a valid Xero Client ID.</div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-label">Client Secret</div>
                                            <div class="input-group">
                                                <input type="password" class="form-control" name="client_secret" id="clientSecret" required>
                                                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="clientSecret">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                <div class="invalid-feedback">Please enter a valid Client Secret.</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-footer bg-transparent mt-3">
                                        <div class="btn-list justify-content-end">
                                            <a href="./dashboard.php" class="btn">Cancel</a>
                                            <button type="submit" class="btn btn-primary">Submit</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        <?php elseif ($selected_setting === 'email'): ?>

                            <div id="email-settings" class="card-body">
                                <h2 class="mb-4">Email Settings</h2>
                                <form id="emailSettingsForm" class="needs-validation" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                    <div class="mb-3">
                                        <label for="smtp_host" class="form-label">SMTP Host</label>
                                        <input type="text" class="form-control" id="smtp_host" name="smtp_host" placeholder="Enter SMTP host (e.g., smtp.gmail.com)" required>
                                        <div class="invalid-feedback">Please enter a valid SMTP host.</div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="smtp_port" class="form-label">SMTP Port</label>
                                        <input type="number" class="form-control" id="smtp_port" name="smtp_port" placeholder="Enter SMTP port (e.g., 587)" required min="1" max="65535">
                                        <div class="invalid-feedback">Please enter a valid SMTP port number (1-65535).</div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="smtp_from_name" class="form-label">From Name</label>
                                        <input type="text" class="form-control" id="smtp_from_name" name="smtp_from_name" placeholder="Enter from name (e.g., Advanced Contracting Security)" required>
                                        <div class="invalid-feedback">Please enter a valid from name.</div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="smtp_username" class="form-label">SMTP Username</label>
                                        <input type="text" class="form-control" id="smtp_username" name="smtp_username" placeholder="Enter SMTP username" required>
                                        <div class="invalid-feedback">Please enter the SMTP username.</div>
                                    </div>
                                    <div class="mb-3 position-relative">
                                        <label for="smtp_password" class="form-label">SMTP Password</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="smtp_password" name="smtp_password" placeholder="Enter SMTP password" required>
                                            <button type="button" class="btn btn-outline-secondary toggle-password" data-target="smtp_password">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <div class="invalid-feedback">Please enter the SMTP password.</div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="from_email" class="form-label">From Email</label>
                                        <input type="email" class="form-control" id="from_email" name="from_email" placeholder="Enter from email" required>
                                        <div class="invalid-feedback">Please enter a valid from email address.</div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="client_compliance_email" class="form-label">Client Compliance Email</label>
                                        <input type="email" class="form-control" id="client_compliance_email" name="client_compliance_email" placeholder="Enter client compliance email" required>
                                        <div class="invalid-feedback">Please enter a valid client compliance email address.</div>
                                    </div>
                                    <div class="form-footer">
                                        <div class="btn-list justify-content-end">
                                            <a href="./dashboard.php" class="btn">Cancel</a>
                                            <button type="submit" class="btn btn-primary">Save Settings</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        <?php elseif ($selected_setting === 'external'): ?>
                            <!-- External Settings -->
                            <div id="external-settings" class="card-body">
                                <h2 class="mb-4">External Settings</h2>
                                <form id="externalSettingsForm" class="needs-validation" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                    <div class="card">
                                        <div class="card-body">
                                            <h3 class="card-title">Google Maps API Key</h3>
                                            <p class="card-subtitle">Enter only the API key (e.g., AIzaSy...). Do not include the full URL.</p>
                                            <div class="input-icon">
                                                <input type="text" class="form-control" id="google_maps_api_key" name="google_maps_api_key" placeholder="Enter Google Maps API Key" required pattern="^AIza[0-9A-Za-z_-]+$" minlength="30">
                                                <div class="invalid-feedback">Please enter a valid Google Maps API key (starts with AIza, minimum 30 characters).</div>
                                            </div>
                                        </div>
                                        <div class="card-footer bg-transparent">
                                            <div class="row align-items-center">
                                                <div class="col">Learn more about <a href="https://developers.google.com/maps/documentation/javascript/get-api-key" target="_blank">Google Maps API</a></div>
                                                <div class="col-auto">
                                                    <div class="btn-list justify-content-end">
                                                        <a href="./dashboard.php" class="btn">Cancel</a>
                                                        <button type="submit" class="btn btn-primary">Save</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        <?php elseif ($selected_setting === 'xero_mapping'): ?>
                            <!-- Xero Mapping Settings -->
                            <div id="xero-mapping-settings" class="card-body">
                                <h2 class="mb-4">Xero Mapping</h2>
                                <p class="text-muted mb-4">Configure how system pay item names map to Xero pay item names. The system name is what your TSS system uses internally, and the Xero name is what appears in your Xero account.</p>
                                <form id="xeroMappingForm" class="needs-validation" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                    <div class="card">
                                        <div class="card-body">
                                            <div class="table-responsive">
                                                <table class="table table-striped">
                                                    <thead>
                                                    <tr>
                                                        <th>System Name (TSS)</th>
                                                        <th>Xero Name</th>
                                                    </tr>
                                                    </thead>
                                                    <tbody id="mappingTableBody">
                                                    <!-- Rows will be populated by JavaScript -->
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="card-footer bg-transparent">
                                            <div class="btn-list justify-content-end">
                                                <a href="./dashboard.php" class="btn">Cancel</a>
                                                <button type="submit" class="btn btn-primary">Save Mappings</button>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        <?php elseif ($selected_setting === 'xero_invoice_items'): ?>
                            <!-- Xero Invoice Items Settings -->
                            <div id="xero-invoice-items-settings" class="card-body">
                                <h2 class="mb-4">Xero Invoice Items</h2>
                                <p class="text-muted mb-4">Enter the Xero item codes and names that should be available when creating invoices. The 'Item Code' must match the code in Xero Inventory to populate correctly on invoices.</p>
                                <form id="xeroInvoiceItemsForm" class="needs-validation" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                    <div class="card">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-center mb-3">
                                                <h3 class="card-title mb-0">Items</h3>
                                                <button type="button" id="addInvoiceItemBtn" class="btn btn-outline-primary">
                                                    <i class="bi bi-plus-lg"></i> Add Item
                                                </button>
                                            </div>
                                            <div class="table-responsive">
                                                <table class="table table-striped align-middle">
                                                    <thead>
                                                    <tr>
                                                        <th style="width: 25%;">Xero Item Code</th>
                                                        <th style="width: 35%;">Xero Item Name</th>
                                                        <th style="width: 30%;">Notes (optional)</th>
                                                        <th style="width: 10%;">Actions</th>
                                                    </tr>
                                                    </thead>
                                                    <tbody id="invoiceItemsTableBody">
                                                    <!-- Rows will be populated via JS -->
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="card-footer bg-transparent">
                                            <div class="btn-list justify-content-end">
                                                <a href="./dashboard.php" class="btn">Cancel</a>
                                                <button type="submit" class="btn btn-primary">Save Items</button>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const xeroSettingsForm = document.getElementById('xeroSettingsForm');
            const emailSettingsForm = document.getElementById('emailSettingsForm');
            const externalSettingsForm = document.getElementById('externalSettingsForm');
            const xeroMappingForm = document.getElementById('xeroMappingForm');
            const xeroInvoiceItemsForm = document.getElementById('xeroInvoiceItemsForm');
            const loadingOverlay = document.getElementById('loadingOverlay');

            document.querySelectorAll('.toggle-password').forEach(button => {
                button.addEventListener('click', function () {
                    const targetId = this.getAttribute('data-target');
                    const input = document.getElementById(targetId);
                    const icon = this.querySelector('i');
                    if (input.type === 'password') {
                        input.type = 'text';
                        icon.classList.remove('bi-eye');
                        icon.classList.add('bi-eye-slash');
                    } else {
                        input.type = 'password';
                        icon.classList.remove('bi-eye-slash');
                        icon.classList.add('bi-eye');
                    }
                });
            });

            async function fetchXeroSettings() {
                try {
                    const response = await fetch('../../operations/settings_operations.php?action=get_client_data', {
                        method: 'GET',
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'same-origin',
                        cache: 'no-store'
                    });
                    if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
                    const result = await response.json();
                    console.log('fetchXeroSettings response:', result);
                    if (result.success && result.client_id) {
                        document.getElementById('clientId').value = result.client_id || '';
                        document.getElementById('clientSecret').value = result.client_secret || '';
                    } else {
                        document.getElementById('clientId').value = '';
                        document.getElementById('clientSecret').value = '';
                        console.warn('No Xero settings found:', result.message);
                    }
                } catch (error) {
                    console.error('Error fetching Xero settings:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to load Xero settings.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            }

            async function fetchEmailSettings() {
                try {
                    const response = await fetch('../../operations/settings_operations.php?action=get_email_settings', {
                        method: 'GET',
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'same-origin',
                        cache: 'no-store'
                    });
                    if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
                    const result = await response.json();
                    console.log('fetchEmailSettings response:', result);
                    if (result.success) {
                        document.getElementById('smtp_host').value = result.smtp_host || '';
                        document.getElementById('smtp_port').value = result.smtp_port || '';
                        document.getElementById('smtp_from_name').value = result.smtp_from_name || '';
                        document.getElementById('smtp_username').value = result.smtp_username || '';
                        document.getElementById('smtp_password').value = result.smtp_password || '';
                        document.getElementById('from_email').value = result.from_email || '';
                        document.getElementById('client_compliance_email').value = result.client_compliance_email || '';
                    } else {
                        document.getElementById('smtp_host').value = '';
                        document.getElementById('smtp_port').value = '';
                        document.getElementById('smtp_from_name').value = '';
                        document.getElementById('smtp_username').value = '';
                        document.getElementById('smtp_password').value = '';
                        document.getElementById('from_email').value = '';
                        document.getElementById('client_compliance_email').value = '';
                        console.warn('No email settings found:', result.message);
                    }
                } catch (error) {
                    console.error('Error fetching email settings:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to load email settings.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            }

            async function fetchExternalSettings() {
                try {
                    const response = await fetch('../../operations/settings_operations.php?action=get_google_maps_api_key', {
                        method: 'GET',
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'same-origin',
                        cache: 'no-store'
                    });
                    if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
                    const result = await response.json();
                    console.log('fetchExternalSettings response:', result);
                    if (result.success && result.google_maps_api_key) {
                        document.getElementById('google_maps_api_key').value = result.google_maps_api_key || '';
                    } else {
                        document.getElementById('google_maps_api_key').value = '';
                        console.warn('No external settings found:', result.message);
                    }
                } catch (error) {
                    console.error('Error fetching external settings:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to load external settings.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            }

            async function fetchXeroMapping() {
                try {
                    const response = await fetch('../../operations/settings_operations.php?action=get_xero_mapping', {
                        method: 'GET',
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'same-origin',
                        cache: 'no-store'
                    });
                    if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
                    const result = await response.json();
                    console.log('fetchXeroMapping response:', result);
                    if (result.success && result.mappings) {
                        populateMappingTable(result.mappings);
                    } else {
                        console.warn('No xero mapping found:', result.message);
                    }
                } catch (error) {
                    console.error('Error fetching xero mapping:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to load Xero mappings.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            }

            // Fetch Xero Invoice Items
            async function fetchXeroInvoiceItems() {
                try {
                    const response = await fetch('../../operations/settings_operations.php?action=get_xero_invoice_items', {
                        method: 'GET',
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'same-origin',
                        cache: 'no-store'
                    });
                    if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
                    const result = await response.json();
                    console.log('fetchXeroInvoiceItems response:', result);
                    const items = (result.success && Array.isArray(result.items)) ? result.items : [];
                    populateInvoiceItemsTable(items);
                } catch (error) {
                    console.error('Error fetching Xero invoice items:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to load Xero invoice items.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            }

            function populateMappingTable(mappings) {
                const tbody = document.getElementById('mappingTableBody');
                tbody.innerHTML = '';

                // Get unique system names from mappings (values)
                const systemNames = [...new Set(Object.values(mappings))].sort();

                systemNames.forEach(systemName => {
                    // Find the Xero name(s) that map to this system name
                    const xeroNames = Object.entries(mappings)
                        .filter(([xeroName, sysName]) => sysName === systemName)
                        .map(([xeroName, sysName]) => xeroName);

                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td><strong>${escapeHtml(systemName)}</strong></td>
                        <td>
                            <input type="text"
                                   class="form-control"
                                   name="mapping[${escapeHtml(systemName)}]"
                                   value="${escapeHtml(xeroNames.join(', '))}"
                                   placeholder="Enter Xero pay item name(s)"
                                   data-system-name="${escapeHtml(systemName)}">

                        </td>
                    `;
                    tbody.appendChild(row);
                });
            }

            // Populate Invoice Items table (supports array of strings or array of {name, notes})
            function populateInvoiceItemsTable(items) {
                const tbody = document.getElementById('invoiceItemsTableBody');
                if (!tbody) return;
                tbody.innerHTML = '';

                if (!Array.isArray(items) || items.length === 0) {
                    addInvoiceItemRow();
                    return;
                }

                items.forEach(item => {
                    if (typeof item === 'string') {
                        addInvoiceItemRow('', item, ''); // Legacy format: treat as name
                    } else if (item && typeof item === 'object') {
                        addInvoiceItemRow(item.code || '', item.name || '', item.notes || '');
                    }
                });
            }

            // Add a row to invoice items table
            function addInvoiceItemRow(itemCode = '', itemName = '', notes = '') {
                const tbody = document.getElementById('invoiceItemsTableBody');
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>
                        <input type="text" class="form-control invoice-item-code" placeholder="Enter Xero item code" value="${escapeHtml(itemCode)}" required>
                        <div class="invalid-feedback">Item code cannot be empty.</div>
                    </td>
                    <td>
                        <input type="text" class="form-control invoice-item-name" placeholder="Enter Xero item name" value="${escapeHtml(itemName)}" required>
                        <div class="invalid-feedback">Item name cannot be empty.</div>
                    </td>
                    <td>
                        <input type="text" class="form-control invoice-item-notes" placeholder="Optional notes" value="${escapeHtml(notes)}">
                    </td>
                    <td class="text-nowrap">
                        <button type="button" class="btn btn-outline-danger btn-sm remove-invoice-item-btn" title="Remove">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                `;
                tbody.appendChild(tr);
            }

            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = (text ?? '').toString();
                return div.innerHTML;
            }

            <?php if ($selected_setting === 'xero'): ?>
            fetchXeroSettings();
            <?php elseif ($selected_setting === 'email'): ?>
            fetchEmailSettings();
            <?php elseif ($selected_setting === 'external'): ?>
            fetchExternalSettings();
            <?php elseif ($selected_setting === 'xero_mapping'): ?>
            fetchXeroMapping();
            <?php elseif ($selected_setting === 'xero_invoice_items'): ?>
            fetchXeroInvoiceItems();
            <?php endif; ?>

            if (xeroSettingsForm) {
                xeroSettingsForm.addEventListener('submit', async function (e) {
                    e.preventDefault();
                    if (!xeroSettingsForm.checkValidity()) {
                        xeroSettingsForm.classList.add('was-validated');
                        return;
                    }
                    const formData = new FormData(xeroSettingsForm);
                    formData.append('action', 'save_client_data');
                    try {
                        loadingOverlay.classList.remove('d-none');
                        const response = await fetch('../../operations/settings_operations.php', {
                            method: 'POST',
                            body: formData,
                            credentials: 'same-origin'
                        });
                        const result = await response.json();
                        loadingOverlay.classList.add('d-none');
                        if (result.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: result.message || 'Xero settings saved successfully!',
                                timer: 1500,
                                showConfirmButton: false
                            });
                            await fetchXeroSettings();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: result.message || 'Failed to save Xero settings.',
                                timer: 1500,
                                showConfirmButton: false
                            });
                        }
                    } catch (error) {
                        loadingOverlay.classList.add('d-none');
                        console.error('Error saving Xero settings:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An error occurred. Please try again later.',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    }
                });
            }

            if (emailSettingsForm) {
                emailSettingsForm.addEventListener('submit', async function (e) {
                    e.preventDefault();
                    if (!emailSettingsForm.checkValidity()) {
                        emailSettingsForm.classList.add('was-validated');
                        return;
                    }
                    const formData = new FormData(emailSettingsForm);
                    formData.append('action', 'save_email_settings');
                    try {
                        loadingOverlay.classList.remove('d-none');
                        const response = await fetch('../../operations/settings_operations.php', {
                            method: 'POST',
                            body: formData,
                            credentials: 'same-origin'
                        });
                        const result = await response.json();
                        loadingOverlay.classList.add('d-none');
                        if (result.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: result.message || 'Email settings saved successfully!',
                                timer: 1500,
                                showConfirmButton: false
                            });
                            await fetchEmailSettings();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: result.message || 'Failed to save email settings.',
                                timer: 1500,
                                showConfirmButton: false
                            });
                        }
                    } catch (error) {
                        loadingOverlay.classList.add('d-none');
                        console.error('Error saving email settings:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An error occurred. Please try again later.',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    }
                });
            }

            if (externalSettingsForm) {
                externalSettingsForm.addEventListener('submit', async function (e) {
                    e.preventDefault();
                    if (!externalSettingsForm.checkValidity()) {
                        externalSettingsForm.classList.add('was-validated');
                        return;
                    }
                    const formData = new FormData(externalSettingsForm);
                    formData.append('action', 'save_google_maps_api_key');
                    try {
                        loadingOverlay.classList.remove('d-none');
                        const response = await fetch('../../operations/settings_operations.php', {
                            method: 'POST',
                            body: formData,
                            credentials: 'same-origin'
                        });
                        const result = await response.json();
                        loadingOverlay.classList.add('d-none');
                        if (result.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: result.message || 'External settings saved successfully!',
                                timer: 1500,
                                showConfirmButton: false
                            });
                            await fetchExternalSettings();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: result.message || 'Failed to save external settings.',
                                timer: 1500,
                                showConfirmButton: false
                            });
                        }
                    } catch (error) {
                        loadingOverlay.classList.add('d-none');
                        console.error('Error saving external settings:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An error occurred. Please try again later.',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    }
                });
            }

            if (xeroMappingForm) {
                xeroMappingForm.addEventListener('submit', async function (e) {
                    e.preventDefault();
                    if (!xeroMappingForm.checkValidity()) {
                        xeroMappingForm.classList.add('was-validated');
                        return;
                    }

                    // Collect mappings from the form
                    const mappings = {};
                    const inputs = xeroMappingForm.querySelectorAll('input[name^="mapping["]');
                    inputs.forEach(input => {
                        const systemName = input.dataset.systemName;
                        const xeroNamesString = input.value.trim();

                        if (xeroNamesString) {
                            // Split by comma and process each Xero name
                            const xeroNames = xeroNamesString.split(',').map(name => name.trim()).filter(name => name);
                            xeroNames.forEach(xeroName => {
                                mappings[xeroName] = systemName;
                            });
                        }
                    });

                    const formData = new FormData();
                    formData.append('action', 'save_xero_mapping');
                    formData.append('mappings', JSON.stringify(mappings));

                    try {
                        loadingOverlay.classList.remove('d-none');
                        const response = await fetch('../../operations/settings_operations.php', {
                            method: 'POST',
                            body: formData,
                            credentials: 'same-origin'
                        });
                        const result = await response.json();
                        loadingOverlay.classList.add('d-none');
                        if (result.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: result.message || 'Xero mapping saved successfully!',
                                timer: 1500,
                                showConfirmButton: false
                            });
                            await fetchXeroMapping();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: result.message || 'Failed to save Xero mapping.',
                                timer: 1500,
                                showConfirmButton: false
                            });
                        }
                    } catch (error) {
                        loadingOverlay.classList.add('d-none');
                        console.error('Error saving Xero mapping:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An error occurred. Please try again later.',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    }
                });
            }

            // Handlers for Xero Invoice Items
            if (xeroInvoiceItemsForm) {
                const addBtn = document.getElementById('addInvoiceItemBtn');
                addBtn?.addEventListener('click', function () {
                    addInvoiceItemRow();
                });

                // Delegate remove button
                xeroInvoiceItemsForm.addEventListener('click', function (e) {
                    const target = e.target.closest('.remove-invoice-item-btn');
                    if (target) {
                        const row = target.closest('tr');
                        if (row) row.remove();
                        const tbody = document.getElementById('invoiceItemsTableBody');
                        if (tbody && tbody.children.length === 0) {
                            addInvoiceItemRow();
                        }
                    }
                });

                xeroInvoiceItemsForm.addEventListener('submit', async function (e) {
                    e.preventDefault();

                    // Collect items as array of objects { code, name, notes }
                    const rows = xeroInvoiceItemsForm.querySelectorAll('#invoiceItemsTableBody tr');
                    const items = [];
                    let valid = true;

                    rows.forEach(row => {
                        const codeInput = row.querySelector('.invoice-item-code');
                        const nameInput = row.querySelector('.invoice-item-name');
                        const notesInput = row.querySelector('.invoice-item-notes');
                        const code = codeInput ? codeInput.value.trim() : '';
                        const name = nameInput ? nameInput.value.trim() : '';
                        const notes = notesInput ? notesInput.value.trim() : '';

                        if (code && name) {
                            items.push({ code, name, notes });
                            if (codeInput) codeInput.classList.remove('is-invalid');
                            if (nameInput) nameInput.classList.remove('is-invalid');
                        } else {
                            if (codeInput && !code) codeInput.classList.add('is-invalid');
                            if (nameInput && !name) nameInput.classList.add('is-invalid');
                            valid = false;
                        }
                    });

                    if (!valid) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Validation',
                            text: 'Please fill all item codes and names, or remove empty rows.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                        return;
                    }

                    const formData = new FormData();
                    formData.append('action', 'save_xero_invoice_items');
                    formData.append('items', JSON.stringify(items));

                    try {
                        loadingOverlay.classList.remove('d-none');
                        const response = await fetch('../../operations/settings_operations.php', {
                            method: 'POST',
                            body: formData,
                            credentials: 'same-origin'
                        });
                        const result = await response.json();
                        loadingOverlay.classList.add('d-none');
                        if (result.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: result.message || 'Xero invoice items saved successfully!',
                                timer: 1500,
                                showConfirmButton: false
                            });
                            await fetchXeroInvoiceItems();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: result.message || 'Failed to save Xero invoice items.',
                                timer: 1500,
                                showConfirmButton: false
                            });
                        }
                    } catch (error) {
                        loadingOverlay.classList.add('d-none');
                        console.error('Error saving Xero invoice items:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An error occurred. Please try again later.',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    }
                });

                // Auto-load when the Xero Invoice Items tab is selected
                <?php if (isset($selected_setting) && $selected_setting === 'xero_invoice_items'): ?>
                fetchXeroInvoiceItems();
                <?php endif; ?>
            }
        });
    </script>

<?php require_once __DIR__ . '/../components/footer.php'; ?>