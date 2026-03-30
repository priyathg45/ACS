<?php
// Start output buffering immediately to capture any stray whitespace or notices
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../service/PayRateService.php';

// Clear any buffered output (like PHP Notices or whitespace) before sending JSON headers
ob_clean();

header('Content-Type: application/json');

$payRateService = new PayRateService();
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $action = $_GET['action'] ?? '';
        switch ($action) {
            case 'get_all_employee_rates':
                $role = $_GET['role'] ?? 'DirectEmployee';
                $rates = $payRateService->getAllEmployeeRatesFormatted($role);
                echo json_encode(['success' => true, 'rates' => $rates]);
                exit; // Ensure script stops here
            case 'get_all_subbie_rates':
                $rates = $payRateService->getAllSubbieRatesFormatted();
                echo json_encode(['success' => true, 'rates' => $rates]);
                exit;
            case 'get_all_subcontractor_rates':
                $rates = $payRateService->getAllSubcontractorRatesFormatted();
                echo json_encode(['success' => true, 'rates' => $rates]);
                exit;
            case 'get_all_labouremployee_rates':
                $rates = $payRateService->getAllLabourEmployeeRatesFormatted();
                echo json_encode(['success' => true, 'rates' => $rates]);
                exit;

            case 'get_pivoted_history':
                $userID = $_GET['userID'] ?? null;
                if (!$userID) throw new Exception('User ID is required.');
                $result = $payRateService->getHistoryPivoted((int)$userID);
                echo json_encode([
                    'success' => true,
                    'employeeName' => $result['employeeName'],
                    'history' => $result['history']
                ]);
                exit;

            case 'get_user_rate_history_by_type':
                $userID = $_GET['userID'] ?? null;
                $rateType = $_GET['rateType'] ?? null;
                if (!$userID || !$rateType) throw new Exception('User ID and Rate Type are required.');
                $result = $payRateService->getUserRateHistoryByType((int)$userID, $rateType);
                echo json_encode([
                    'success' => true,
                    'employeeName' => $result['employeeName'],
                    'rateType' => $result['rateType'],
                    'history' => $result['history']
                ]);
                exit;

            case 'get_all_fixed_rates':
                $rates = $payRateService->getAllFixedRates();
                echo json_encode(['success' => true, 'rates' => $rates]);
                exit;
            case 'get_fixed_rate_history':
                $rateType = $_GET['rateType'] ?? null;
                if (!$rateType) throw new Exception('Rate Type is required.');
                $result = $payRateService->getFixedRateHistory($rateType);
                echo json_encode([
                    'success' => true,
                    'rateType' => $result['rateType'],
                    'history' => $result['history']
                ]);
                exit;
            case 'get_all_fixed_rates_history':
                $result = $payRateService->getAllFixedRatesHistory();
                echo json_encode(['success' => true, 'history' => $result['history']]);
                exit;
            default:
                throw new Exception('Invalid GET action specified.');
        }
    } elseif ($method === 'POST') {
        $payload = json_decode(file_get_contents('php://input'), true);
        if (!is_array($payload)) {
            throw new Exception('Invalid JSON payload.');
        }
        $action = $payload['action'] ?? '';
        switch ($action) {
            case 'add_rate':
                if (empty($payload['userID']) || empty($payload['rateType']) || !isset($payload['rateAmount'])) {
                    throw new Exception('Missing required parameters to add a rate.');
                }
                $payRateService->addRate($payload);
                echo json_encode(['success' => true, 'message' => 'New rate was added successfully.']);
                exit;
            case 'add_fixed_rate':
                if (empty($payload['rateType']) || !isset($payload['rateAmount'])) {
                    throw new Exception('Missing required parameters to add a fixed rate.');
                }
                $payRateService->addFixedRate($payload);
                echo json_encode(['success' => true, 'message' => 'New fixed rate was added successfully.']);
                exit;

            // Use these specific actions for the new card-based layout
            case 'update_period_start_by_id':
                if (empty($payload['rateID']) || empty($payload['newDate'])) {
                    throw new Exception('Missing parameters.');
                }
                $payRateService->updateRatePeriodStartById($payload['rateID'], $payload['newDate']);
                echo json_encode(['success' => true, 'message' => 'Period start updated successfully.']);
                exit;
            case 'update_period_end_by_id':
                if (empty($payload['rateID']) || empty($payload['newEndDate'])) {
                    throw new Exception('Missing parameters.');
                }
                $payRateService->updateRatePeriodEndById($payload['rateID'], $payload['newEndDate']);
                echo json_encode(['success' => true, 'message' => 'Period end updated successfully.']);
                exit;

            default:
                throw new Exception('Invalid POST action specified.');
        }
    } else {
        throw new Exception('Unsupported request method.');
    }
} catch (Exception $e) {
    ob_clean(); // Ensure error JSON is clean
    http_response_code(400);
    $msg = $e->getMessage();

    if (strpos($msg, "Data truncated for column 'rateType'") !== false) {
        $msg = "Database rejected the rateType (ENUM mismatch). Run the migration to add Xero* types or convert the column to VARCHAR.";
    }

    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}
?>