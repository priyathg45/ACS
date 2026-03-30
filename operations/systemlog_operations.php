<?php
session_start();
require_once __DIR__ . '/../service/UserService.php';
header('Content-Type", "application/json');

$userService = new UserService();

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'get_paginated_logs':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            error_log("Invalid request method for get_paginated_logs: " . $_SERVER['REQUEST_METHOD']);
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 5;
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $offset = ($page - 1) * $perPage;

            $logs = $userService->getPaginatedLogs($perPage, $offset);
            $totalLogs = $userService->getLogCount();

            $logList = [];
            foreach ($logs as $log) {
                $logList[] = [
                    'LogID' => $log->LogID,
                    'TableName' => $log->TableName,
                    'Operation' => $log->Operation,
                    'UserFullName' => $log->UserFullName,
                    'LogDateTime' => $log->LogDateTime,
                    'NewData' => $log->NewData,
                    'AdditionalInfo' => $log->AdditionalInfo
                ];
            }

            echo json_encode([
                'success' => true,
                'logs' => $logList,
                'totalLogs' => $totalLogs
            ]);
        } catch (Exception $e) {
            error_log("Error in get_paginated_logs: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

exit;