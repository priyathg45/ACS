<?php
// Suppress notices and warnings to prevent JSON corruption
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', 0);

require_once __DIR__ . '/../service/ProjectService.php';

header('Content-Type: application/json');

// Super Admin helpers
function getSuperAdminNamesFromEnv(): array {
    // Hard-coded super admin names: do not read from .env anymore
    return ['andrew', 'other'];
}
function validateSuperAdminOrNull(?string $name): ?string {
    if ($name === null || $name === '') return null;
    $allowed = array_map('strtolower', getSuperAdminNamesFromEnv());
    $normalized = strtolower(trim($name));
    if (!in_array($normalized, $allowed, true)) {
        throw new Exception('Invalid super admin');
    }
    return $normalized;
}

try {
    $projectService = new ProjectService();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            $data = $_POST ?? [];
        }
        $action = $data['action'] ?? ($_POST['action'] ?? '');
    } else {
        $action = $_GET['action'] ?? '';
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        switch ($action) {
            case 'add':
                $superAdmin = validateSuperAdminOrNull($data['super_admin'] ?? null);
                $result = $projectService->addProject(
                    $data['name'] ?? '',
                    $data['client_company_id'] ?? null,
                    $data['description'] ?? '',
                    $data['startDate'] ?? null,
                    $data['endDate'] ?? null,
                    floatval($data['billing_rate'] ?? 0),
                    $data['status'] ?? 'Pending',
                    $superAdmin
                );
                echo json_encode(['success' => true, 'projectID' => $result]);
                break;

            case 'update':
                $superAdminUp = null;
                if (array_key_exists('super_admin', $data)) {
                    $superAdminUp = validateSuperAdminOrNull($data['super_admin']);
                }
                $projectService->updateProject(
                    intval($data['projectID'] ?? 0),
                    $data['name'] ?? '',
                    $data['client_company_id'] ?? null,
                    $data['description'] ?? '',
                    $data['startDate'] ?? null,
                    $data['endDate'] ?? null,
                    floatval($data['billing_rate'] ?? 0),
                    $data['status'] ?? 'Pending',
                    $superAdminUp
                );
                echo json_encode(['success' => true]);
                break;

            case 'update_status':
                $projectID = $_POST['projectID'] ?? ($data['projectID'] ?? 0);
                $status = $_POST['status'] ?? ($data['status'] ?? '');
                if (!$projectID || !$status) {
                    throw new Exception('Missing projectID or status for update_status action.');
                }
                $projectService->updateProjectStatus(intval($projectID), $status);
                echo json_encode(['success' => true]);
                break;

            case 'delete':
                $projectID = $_POST['projectID'] ?? ($data['projectID'] ?? 0);
                $force = filter_var($_POST['force'] ?? ($data['force'] ?? false), FILTER_VALIDATE_BOOLEAN);
                if (!$projectID) {
                    throw new Exception('Missing projectID for delete action.');
                }
                $projectService->deleteProject(intval($projectID), $force);
                echo json_encode(['success' => true]);
                break;

            default:
                throw new Exception('Invalid POST action: ' . $action);
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
        switch ($action) {
            case 'get_paginated':
                $page = intval($_GET['page'] ?? 1);
                $perPage = intval($_GET['per_page'] ?? 15);
                $search = $_GET['search'] ?? '';
                $owner = isset($_GET['owner']) ? trim($_GET['owner']) : '';

                $totalProjects = $projectService->getTotalProjects($search, $owner);
                $projects = $projectService->getPaginatedProjects($page, $perPage, $search, $owner);

                echo json_encode([
                    'success' => true,
                    'projects' => array_map(function($project) { return (array) $project; }, $projects),
                    'totalProjects' => $totalProjects,
                    'page' => $page,
                    'perPage' => $perPage
                ]);
                break;

            case 'getById':
                if (!isset($_GET['id'])) {
                    throw new Exception('Missing project ID for getById action.');
                }
                $project = $projectService->getProjectById(intval($_GET['id']));
                if ($project) {
                    echo json_encode(array_merge(['success' => true], (array) $project));
                } else {
                    echo json_encode(['success' => false, 'message' => 'Project not found']);
                }
                break;

            case 'canMarkCompleted':
                if (!isset($_GET['projectID'])) {
                    throw new Exception('Missing projectID for canMarkCompleted action.');
                }
                $canMark = $projectService->canMarkProjectCompleted(intval($_GET['projectID']));
                echo json_encode(['success' => true, 'canMarkCompleted' => $canMark]);
                break;

            // NEW: get job count for a project (to decide if force delete is needed)
            case 'get_job_count':
                if (!isset($_GET['projectID'])) {
                    throw new Exception('Missing projectID for get_job_count action.');
                }
                $count = $projectService->getProjectJobCount(intval($_GET['projectID']));
                echo json_encode(['success' => true, 'jobCount' => $count]);
                break;

            case 'get_clients':
                $clients = $projectService->getAllClients();
                echo json_encode($clients);
                break;

            default:
                throw new Exception('Invalid GET action: ' . $action);
        }
    } else {
        throw new Exception('Invalid request method');
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}