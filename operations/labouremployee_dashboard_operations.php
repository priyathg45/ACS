<?php
session_start();
header('Content-Type: application/json');

// Stop script execution if the request method is not GET.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
    exit;
}

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../service/DashboardService.php';

$action = $_GET['action'] ?? '';

// Ensure an action is specified.
if (empty($action)) {
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'error' => 'No action specified.']);
    exit;
}

// Ensure the user is authenticated.
$userID = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
if ($userID === 0) {
    http_response_code(401); // Unauthorized
    echo json_encode(['success' => false, 'error' => 'User not authenticated.']);
    exit;
}

$dashboardService = new DashboardService();
$response = ['success' => false, 'error' => 'An unknown error occurred.'];

try {
    switch ($action) {
        case 'getLabourEmployeeDashboardData':
            $data = $dashboardService->getLabourEmployeeDashboardData($userID);
            // Merge the success status with the data payload.
            $response = array_merge(['success' => true], $data);
            break;

        default:
            http_response_code(404); // Not Found
            $response = ['success' => false, 'error' => 'Invalid action for employee dashboard.'];
            error_log("labouremployee_dashboard_operations.php: Invalid action '{$action}' requested by userID {$userID}.");
            break;
    }
} catch (Exception $e) {
    // Log the detailed error for debugging purposes.
    error_log("API Error in labouremployee_dashboard_operations.php for action '{$action}': " . $e->getMessage());

    // Send a generic error response to the client.
    http_response_code(500); // Internal Server Error
    $response = ['success' => false, 'error' => 'An internal server error occurred. Please try again later.'];
}

echo json_encode($response);