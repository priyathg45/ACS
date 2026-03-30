<?php
session_start();
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Settings.php';
require_once __DIR__ . '/../service/SettingsService.php';
header('Content-Type: application/json');

use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

$settingsService = new SettingsService();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

function sendJson($success, $message, $data = []) {
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}

switch ($action) {
    case 'save_email_settings':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendJson(false, 'Invalid request method');
        }

        $smtpHost = trim($_POST['smtp_host'] ?? '');
        $smtpPort = trim($_POST['smtp_port'] ?? '');
        $smtpFromName = trim($_POST['smtp_from_name'] ?? '');
        $smtpUsername = trim($_POST['smtp_username'] ?? '');
        $smtpPassword = trim($_POST['smtp_password'] ?? '');
        $fromEmail = trim($_POST['from_email'] ?? '');
        $clientComplianceEmail = trim($_POST['client_compliance_email'] ?? '');

        if (!$smtpHost || !$smtpPort || !$smtpFromName || !$smtpUsername || !$smtpPassword || !$fromEmail || !$clientComplianceEmail) {
            sendJson(false, 'All fields are required');
        }

        if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL) || !filter_var($clientComplianceEmail, FILTER_VALIDATE_EMAIL)) {
            sendJson(false, 'Invalid email format');
        }

        if (!is_numeric($smtpPort) || $smtpPort <= 0) {
            sendJson(false, 'Invalid SMTP port number');
        }

        $values = [
            'smtp_host' => $smtpHost,
            'smtp_port' => $smtpPort,
            'smtp_from_name' => $smtpFromName,
            'smtp_username' => $smtpUsername,
            'smtp_password' => $smtpPassword,
            'from_email' => $fromEmail,
            'client_compliance_email' => $clientComplianceEmail
        ];

        try {
            $result = $settingsService->saveSettings('email_settings', $values);
            sendJson($result, $result ? 'Email settings saved successfully' : 'Failed to save email settings');
        } catch (Exception $e) {
            sendJson(false, $e->getMessage());
        }
        break;

    case 'get_email_settings':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            sendJson(false, 'Invalid request method for get_email_settings');
        }

        $settings = $settingsService->getSettings('email_settings');
        if ($settings && $settings->getValues()) {
            sendJson(true, 'Email settings retrieved successfully', $settings->getValues());
        } else {
            sendJson(false, 'No email settings found', [
                'smtp_host' => '',
                'smtp_port' => '',
                'smtp_from_name' => '',
                'smtp_username' => '',
                'smtp_password' => '',
                'from_email' => '',
                'client_compliance_email' => ''
            ]);
        }
        break;

    case 'save_client_data':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendJson(false, 'Invalid request method');
        }

        $clientId = trim($_POST['client_id'] ?? '');
        $clientSecret = trim($_POST['client_secret'] ?? '');

        if (!$clientId || !$clientSecret) {
            sendJson(false, 'Missing required fields');
        }

        $values = [
            'client_id' => $clientId,
            'client_secret' => $clientSecret
        ];

        try {
            $result = $settingsService->saveSettings('client_data', $values);
            sendJson($result, $result ? 'Client data saved successfully' : 'Failed to save client data');
        } catch (Exception $e) {
            sendJson(false, $e->getMessage());
        }
        break;

    case 'get_client_data':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            sendJson(false, 'Invalid request method');
        }

        $settings = $settingsService->getSettings('client_data');
        if ($settings && $settings->getValues()) {
            sendJson(true, 'Client data retrieved successfully', [
                'id' => $settings->getId(),
                'client_id' => $settings->getValues()['client_id'],
                'client_secret' => $settings->getValues()['client_secret'],
                'created_at' => $settings->getCreatedAt()
            ]);
        } else {
            sendJson(true, 'No client data found', ['client_data' => null]);
        }
        break;

    case 'save_google_maps_api_key':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendJson(false, 'Invalid request method');
        }

        $googleMapsApiKey = trim($_POST['google_maps_api_key'] ?? '');
        if (empty($googleMapsApiKey)) {
            sendJson(false, 'Google Maps API key is required');
        }

        if (!preg_match('/^AIza[0-9A-Za-z_-]+$/', $googleMapsApiKey) || strlen($googleMapsApiKey) < 30) {
            sendJson(false, 'Invalid Google Maps API key format');
        }

        $values = ['google_maps_api_key' => $googleMapsApiKey];
        try {
            $result = $settingsService->saveSettings('external_settings', $values);
            sendJson($result, $result ? 'Google Maps API key saved successfully' : 'Failed to save Google Maps API key');
        } catch (Exception $e) {
            sendJson(false, $e->getMessage());
        }
        break;

    case 'get_google_maps_api_key':
        $settings = $settingsService->getSettings('external_settings');
        if ($settings && $settings->getValues()) {
            sendJson(true, 'Google Maps API key retrieved successfully', [
                'id' => $settings->getId(),
                'google_maps_api_key' => $settings->getValues()['google_maps_api_key'],
                'updated_at' => $settings->getUpdatedAt()
            ]);
        } else {
            sendJson(true, 'No Google Maps API key found', ['settings' => null]);
        }
        break;

    case 'save_xero_mapping':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendJson(false, 'Invalid request method');
        }

        $mappingsJson = $_POST['mappings'] ?? '';
        if (empty($mappingsJson)) {
            sendJson(false, 'Mappings data is required');
        }

        $mappings = json_decode($mappingsJson, true);
        if (!is_array($mappings)) {
            sendJson(false, 'Invalid mappings format');
        }

        $values = ['mappings' => $mappings];
        try {
            $result = $settingsService->saveSettings('xero_mapping', $values);
            sendJson($result, $result ? 'Xero mapping saved successfully' : 'Failed to save Xero mapping');
        } catch (Exception $e) {
            sendJson(false, $e->getMessage());
        }
        break;

    case 'get_xero_mapping':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            sendJson(false, 'Invalid request method');
        }

        $settings = $settingsService->getSettings('xero_mapping');
        if ($settings && $settings->getValues()) {
            sendJson(true, 'Xero mapping retrieved successfully', [
                'id' => $settings->getId(),
                'mappings' => $settings->getValues()['mappings'] ?? [],
                'updated_at' => $settings->getUpdatedAt()
            ]);
        } else {
            $defaultMappings = [
                'Ordinary Hours' => 'Regular Hours',
                'Overtime 1.5x' => 'Overtime 1.5x',
                'Overtime 2.0x' => 'Overtime 2.0x',
                'Travel Allowance' => 'Travel Time',
                'Site Allowance 1' => 'Site Allowance 1',
                'Shift Allowance 30%' => 'Shift Allowance 30%',
                'Shift Allowance 100%' => 'Shift Allowance 100%',
                'Daily Travel Allowance' => 'Daily Travel Allowance',
                'Meal Allowance' => 'Meal Allowance',
                'Travel Kilometers' => 'Travel Kilometers Reimbursement',
                'Site Allowance 2' => 'Site Allowance 2',
                'Annual Leave' => 'Annual Leave',
                'Sick Leave' => 'Sick Leave',
                'Personal (Sick/Carer\'s) Leave' => 'Sick Leave',
                'Roster Day Off' => 'Roster Day Off',
                'Public Holiday' => 'Public Holiday',
                'School' => 'School',
                'Parking' => 'Parking',
                'Other Reimbursable Costs' => 'Other Reimbursable Costs',
            ];
            sendJson(true, 'No Xero mapping found, returning defaults', ['mappings' => $defaultMappings]);
        }
        break;

    // UPDATED: Save Xero invoice items with code, name, and notes
    case 'save_xero_invoice_items':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendJson(false, 'Invalid request method');
        }

        $itemsJson = $_POST['items'] ?? '';
        if (empty($itemsJson)) {
            sendJson(false, 'Items data is required');
        }

        $itemsRaw = json_decode($itemsJson, true);
        if (!is_array($itemsRaw)) {
            sendJson(false, 'Invalid items format');
        }

        // Normalize to array of objects: { code: string, name: string, notes: string }
        $byCode = [];
        foreach ($itemsRaw as $row) {
            if (is_array($row)) {
                $code = isset($row['code']) ? trim((string)$row['code']) : '';
                $name = isset($row['name']) ? trim((string)$row['name']) : '';
                $notes = isset($row['notes']) ? trim((string)$row['notes']) : '';
            } else {
                continue;
            }
            if ($code === '' || $name === '') continue;

            if (!isset($byCode[$code])) {
                $byCode[$code] = ['code' => $code, 'name' => $name, 'notes' => $notes];
            } else {
                // Update existing entry, prefer non-empty notes
                $byCode[$code]['name'] = $name;
                if ($byCode[$code]['notes'] === '' && $notes !== '') {
                    $byCode[$code]['notes'] = $notes;
                }
            }
        }
        $finalItems = array_values($byCode);

        try {
            $result = $settingsService->saveSettings('xero_invoice_items', ['items' => $finalItems]);
            sendJson($result, $result ? 'Xero invoice items saved successfully' : 'Failed to save Xero invoice items', [
                'items' => $finalItems
            ]);
        } catch (Exception $e) {
            sendJson(false, $e->getMessage());
        }
        break;

    // UPDATED: Get Xero invoice items, normalize legacy formats
    case 'get_xero_invoice_items':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            sendJson(false, 'Invalid request method');
        }

        $settings = $settingsService->getSettings('xero_invoice_items');
        if ($settings && $settings->getValues()) {
            $vals = $settings->getValues();
            $items = [];

            if (isset($vals['items']) && is_array($vals['items'])) {
                foreach ($vals['items'] as $row) {
                    if (is_string($row)) {
                        // Legacy format: string only (treat as name, empty code)
                        $items[] = ['code' => '', 'name' => $row, 'notes' => ''];
                    } elseif (is_array($row)) {
                        $code = isset($row['code']) ? (string)$row['code'] : '';
                        $name = isset($row['name']) ? (string)$row['name'] : '';
                        $notes = isset($row['notes']) ? (string)$row['notes'] : '';
                        if (trim($name) !== '') {
                            $items[] = ['code' => $code, 'name' => $name, 'notes' => $notes];
                        }
                    }
                }
            }

            sendJson(true, 'Xero invoice items retrieved successfully', [
                'items' => $items,
                'updated_at' => $settings->getUpdatedAt()
            ]);
        } else {
            sendJson(true, 'No Xero invoice items found', ['items' => []]);
        }
        break;

    default:
        sendJson(false, 'Invalid action');
}