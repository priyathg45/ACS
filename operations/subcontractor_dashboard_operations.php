<?php
session_start();
header('Content-Type: application/json');

// Ensure the user is authenticated and is a subcontractor
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'Subcontractor') {
    http_response_code(403); // Forbidden
    echo json_encode(['success' => false, 'error' => 'Access denied.']);
    exit;
}

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../service/DashboardService.php';

$action = $_GET['action'] ?? '';
$userID = (int)$_SESSION['user_id'];

if ($action !== 'getSubcontractorDashboard') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid action specified.']);
    exit;
}

try {
    $dashboardService = new DashboardService();
    // The period variable is no longer needed, so it has been removed from the function call.
    $data = $dashboardService->getSubcontractorDashboardData($userID);

    echo json_encode(['success' => true, ...$data]);

} catch (Exception $e) {
    error_log("Subcontractor Dashboard Error for user {$userID}: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'An internal server error occurred while fetching dashboard data. Details: ' . $e->getMessage()]);
}
?>