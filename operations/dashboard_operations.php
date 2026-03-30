<?php
session_start();
header('Content-Type: application/json');

// Autoload or require necessary files
require_once '../classes/Database.php';
require_once '../service/DashboardService.php';

$dashboardService = new DashboardService();
$action = $_GET['action'] ?? '';

// Basic input validation
if (empty($action)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid action specified.']);
    exit;
}

// Ensure user is authenticated for most actions
$userID = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
if ($userID === 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'User not authenticated.']);
    exit;
}

try {
    switch ($action) {
        case 'getDashboardData': {
            $data = $dashboardService->getDashboardData($userID);
            echo json_encode(array_merge(['success' => true], $data));
            break;
        }

        case 'getPendingJobs': {
            $period = isset($_GET['period']) ? (int)$_GET['period'] : 7;
            if ($period <= 0) throw new InvalidArgumentException('Invalid period specified.');
            $data = $dashboardService->getPendingJobs($period);
            echo json_encode(array_merge(['success' => true], $data));
            break;
        }
case 'getVehicleComplianceGaps': {
    // optional: ?onlyEnabled=0 to include everyone
    $onlyEnabled = isset($_GET['onlyEnabled']) ? (bool)intval($_GET['onlyEnabled']) : true;
    $rows = $dashboardService->getUsersMissingVehicleCompliance($onlyEnabled);

    echo json_encode([
        'success' => true,
        'rows'    => $rows,
        // quick KPIs if you want them at API level
        'counts'  => [
            'total'     => count($rows),
            'incomplete'=> array_reduce($rows, fn($a,$r)=> $a + ((int)$r['missing_count']>0 ? 1:0), 0),
        ],
    ]);
    break;
}

        case 'getCompletedJobs': {
            $period = isset($_GET['period']) ? (int)$_GET['period'] : 7;
            if ($period <= 0) throw new InvalidArgumentException('Invalid period specified.');
            $data = $dashboardService->getCompletedJobs($period);
            echo json_encode(array_merge(['success' => true], $data));
            break;
        }

        case 'getRecentPayRuns': {
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5;
            if ($limit <= 0) throw new InvalidArgumentException('Invalid limit specified.');
            $data = $dashboardService->getRecentPayRuns($limit);
            echo json_encode(['success' => true, 'payRuns' => $data]);
            break;
        }

        case 'getRecentPurchaseOrders': {
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5;
            if ($limit <= 0) throw new InvalidArgumentException('Invalid limit specified.');
            $data = $dashboardService->getRecentPurchaseOrders($limit);
            echo json_encode(['success' => true, 'purchaseOrders' => $data]);
            break;
        }

        default: {
            http_response_code(404);
            error_log("dashboard_operations.php: Invalid action received: '$action'");
            echo json_encode(['success' => false, 'error' => 'Invalid action.']);
            break;
        }
    }
} catch (Exception $e) {
    error_log("dashboard_operations.php: Error processing action '$action' - " . $e->getMessage());
    http_response_code(500); // Internal Server Error
    echo json_encode(['success' => false, 'error' => 'An internal server error occurred. Please try again later.']);
}