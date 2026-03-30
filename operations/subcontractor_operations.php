<?php
header('Content-Type: application/json');
require_once '../vendor/autoload.php';
require_once '../classes/Database.php';
require_once '../service/SubcontractorService.php';

use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

try {
    $subcontractorService = new SubcontractorService();
    $action = $_GET['action'] ?? $_POST['action'] ?? '';

    switch ($action) {
       case 'getAssignedJobs':
           $userID = $_GET['userID'] ?? null;
           $role = $_GET['role'] ?? null;
           $jobs = $subcontractorService->getAssignedJobs($userID, $role);
           echo json_encode($jobs);
           break;

        case 'getEmployees':
            $subcontractorID = $_GET['subcontractorID'] ?? null;
            $jobID = $_GET['jobID'] ?? null;
            $employees = $subcontractorService->getEmployees($subcontractorID, $jobID);
            echo json_encode($employees);
            break;

        case 'assignEmployees':
            $data = json_decode(file_get_contents('php://input'), true);
            $jobID = $data['jobID'] ?? null;
            $employeeIDs = $data['employeeIDs'] ?? [];
            if (!$jobID || empty($employeeIDs)) {
                echo json_encode(['success' => false, 'error' => 'Missing jobID or employeeIDs']);
                break;
            }
            $result = $subcontractorService->assignEmployees($jobID, $employeeIDs);
            echo json_encode($result);
            break;

        case 'updateAssignments':
            $data = json_decode(file_get_contents('php://input'), true);
            $jobID = $data['jobID'] ?? null;
            $employeeIDs = $data['employeeIDs'] ?? [];
            if (!$jobID || empty($employeeIDs)) {
                echo json_encode(['success' => false, 'error' => 'Missing jobID or employeeIDs']);
                break;
            }
            $result = $subcontractorService->updateAssignments($jobID, $employeeIDs);
            echo json_encode($result);
            break;

        case 'approveJob':
            $data = json_decode(file_get_contents('php://input'), true);
            $jobID = $data['jobID'] ?? null;
            if (!$jobID) {
                echo json_encode(['success' => false, 'error' => 'Missing jobID']);
                break;
            }
            $result = $subcontractorService->approveJob($jobID);
            echo json_encode($result);
            break;

        case 'rejectJob':
            $data = json_decode(file_get_contents('php://input'), true);
            $jobID = $data['jobID'] ?? null;
            if (!$jobID) {
                echo json_encode(['success' => false, 'error' => 'Missing jobID']);
                break;
            }
            $result = $subcontractorService->rejectJob($jobID);
            echo json_encode($result);
            break;

        case 'getApprovedJobs':
            $userID = $_GET['userID'] ?? null;
            $role = $_GET['role'] ?? null;
            $searchTerm = $_GET['search'] ?? '';
            $page = max(1, intval($_GET['page'] ?? 1));
            $limit = max(1, intval($_GET['limit'] ?? 8));
            $offset = ($page - 1) * $limit;
            $jobs = $subcontractorService->getApprovedJobs($userID, $role, $searchTerm, $limit, $offset);
            $total = $subcontractorService->getTotalApprovedJobs($userID, $role, $searchTerm);
            echo json_encode(['jobs' => $jobs, 'total' => $total]);
            break;

        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>