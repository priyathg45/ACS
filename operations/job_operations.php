<?php
session_start();
header('Content-Type: application/json');
require_once '../vendor/autoload.php';
require_once '../classes/Database.php';
require_once '../service/JobService.php';
require_once '../service/UserService.php';
require_once '../service/ChatService.php';
require_once '../service/TimesheetService.php';

use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

try {
    error_log("job_operations.php: Session user_id: " . ($_SESSION['user_id'] ?? 'Not set'));
    $jobService = new JobService();
    $userService = new UserService();
    $chatService = new ChatService();

    $input = json_decode(file_get_contents('php://input'), true) ?? [];

    $action = $_POST['action'] ?? $input['action'] ?? $_GET['action'] ?? '';
    error_log("job_operations.php: Action received: '$action'");
    error_log("job_operations.php: POST data: " . print_r($_POST, true));
    error_log("job_operations.php: FILES data: " . print_r($_FILES, true));
    error_log("job_operations.php: JSON input: " . print_r($input, true));

    switch ($action) {
        case 'add':
            error_log("job_operations.php: Add action started");
            try {


                $jobData = [
                    'title' => $_POST['title'] ?? '',
                    'description' => $_POST['description'] ?? '',
                    'projectID' => $_POST['projectID'] ?? 0,
                    'latitude' => $_POST['latitude'] ?? null,
                    'longitude' => $_POST['longitude'] ?? null,
                    'jobStatus' => $_POST['jobStatus'] ?? 'Pending',
                    'safetySheet' => '',
                    'plan' => '',
                    'siteAllowance' => $_POST['siteAllowance'] ?? null,
                    'address' => $_POST['address'] ?? null,
                    'attachments' => null
                ];

                // Handle multiple Safety Sheet attachments
                $safetySheetNames = [];
                if (isset($_FILES['safetySheet'])) {
                    $uploadDir = '../uploads/safety_sheets/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    foreach ($_FILES['safetySheet']['tmp_name'] as $key => $tmp_name) {
                        if ($_FILES['safetySheet']['error'][$key] === UPLOAD_ERR_OK) {
                            $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png'];
                            $fileType = $_FILES['safetySheet']['type'][$key];
                            if (!in_array($fileType, $allowedTypes)) {
                                throw new Exception('Invalid file type for safety sheet. Only PDF, JPG, and PNG are allowed.');
                            }
                            $fileName = uniqid() . '-' . basename($_FILES['safetySheet']['name'][$key]);
                            $targetFile = $uploadDir . $fileName;
                            if (move_uploaded_file($tmp_name, $targetFile)) {
                                $safetySheetNames[] = $fileName;
                            } else {
                                throw new Exception('Failed to upload safety sheet: ' . $_FILES['safetySheet']['name'][$key]);
                            }
                        }
                    }
                }
                $jobData['safetySheet'] = implode(',', $safetySheetNames);

                // Handle multiple Plan attachments
                $planNames = [];
                if (isset($_FILES['plan'])) {
                    $uploadDir = '../uploads/plans/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    foreach ($_FILES['plan']['tmp_name'] as $key => $tmp_name) {
                        if ($_FILES['plan']['error'][$key] === UPLOAD_ERR_OK) {
                            $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png'];
                            $fileType = $_FILES['plan']['type'][$key];
                            if (!in_array($fileType, $allowedTypes)) {
                                throw new Exception('Invalid file type for plan. Only PDF, JPG, and PNG are allowed.');
                            }
                            $fileName = uniqid() . '-' . basename($_FILES['plan']['name'][$key]);
                            $targetFile = $uploadDir . $fileName;
                            if (move_uploaded_file($tmp_name, $targetFile)) {
                                $planNames[] = $fileName;
                            } else {
                                throw new Exception('Failed to upload plan: ' . $_FILES['plan']['name'][$key]);
                            }
                        }
                    }
                }
                $jobData['plan'] = implode(',', $planNames);

                // Handle dynamic attachments
                $attachments = [];
                if (isset($_FILES['dynamic_attachments'])) {
                    $uploadDir = '../uploads/attachments/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    foreach ($_FILES['dynamic_attachments']['name'] as $type => $filesNames) {
                        $attachments[$type] = [];
                        foreach ($filesNames as $key => $name) {
                            if ($_FILES['dynamic_attachments']['error'][$type][$key] === UPLOAD_ERR_OK) {
                                $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png'];
                                $fileType = $_FILES['dynamic_attachments']['type'][$type][$key];
                                if (!in_array($fileType, $allowedTypes)) {
                                    throw new Exception('Invalid file type for attachment. Only PDF, JPG, and PNG are allowed.');
                                }
                                $fileName = uniqid() . '-' . basename($name);
                                $targetFile = $uploadDir . $fileName;
                                if (move_uploaded_file($_FILES['dynamic_attachments']['tmp_name'][$type][$key], $targetFile)) {
                                    $attachments[$type][] = $fileName;
                                } else {
                                    throw new Exception('Failed to upload attachment: ' . $name);
                                }
                            }
                        }
                    }
                }
                $jobData['attachments'] = !empty($attachments) ? json_encode($attachments) : null;

                error_log("job_operations.php: Job data prepared: " . print_r($jobData, true));

                $jobID = $jobService->addJob($jobData);
                error_log("job_operations.php: Job added with ID: $jobID");
                if (!$jobID) {
                    throw new Exception('Failed to create job: No job ID returned');
                }
                echo json_encode(['success' => true, 'jobID' => $jobID]);
            } catch (Exception $e) {
                error_log("job_operations.php: Add error - " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        case 'edit':
            error_log("job_operations.php: Edit action started");
            try {
                $jobID = $_POST['jobID'] ?? null;
                if (!$jobID) throw new Exception('Job ID is required for editing');

                $existingJob = $jobService->getJobDetails($jobID);
                if (!$existingJob) {
                    throw new Exception('Job not found for editing.');
                }

                $jobData = [
                    'title' => $_POST['title'] ?? '',
                    'description' => $_POST['description'] ?? '',
                    'projectID' => $_POST['projectID'] ?? 0,
                    'latitude' => $_POST['latitude'] ?? null,
                    'longitude' => $_POST['longitude'] ?? null,
                    'jobStatus' => $_POST['jobStatus'] ?? 'Pending',
                    'safetySheet' => $existingJob->safetySheet,
                    'plan' => $existingJob->plan,
                    'siteAllowance' => $_POST['siteAllowance'] ?? null,
                    'address' => $_POST['address'] ?? null,
                    'attachments' => $existingJob->attachments
                ];
                error_log("job_operations.php: Job data prepared for edit (initial): " . print_r($jobData, true));

                // Handle Safety Sheet attachments
                $deletedSafety = isset($_POST['deleted_safetySheets']) ? $_POST['deleted_safetySheets'] : [];
                $existingSafety = explode(',', $existingJob->safetySheet ?? '');
                $remainingSafety = array_diff($existingSafety, $deletedSafety);
                foreach ($deletedSafety as $del) {
                    $filePath = '../Uploads/safety_sheets/' . trim($del);
                    if (file_exists($filePath)) {
                        unlink($filePath);
                        error_log("job_operations.php: Deleted safety sheet file: $filePath");
                    }
                }

                $safetySheetNames = [];
                if (isset($_FILES['safetySheet'])) {
                    $uploadDir = '../Uploads/safety_sheets/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    foreach ($_FILES['safetySheet']['tmp_name'] as $key => $tmp_name) {
                        if ($_FILES['safetySheet']['error'][$key] === UPLOAD_ERR_OK) {
                            $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png'];
                            $fileType = $_FILES['safetySheet']['type'][$key];
                            if (!in_array($fileType, $allowedTypes)) {
                                throw new Exception('Invalid file type for safety sheet. Only PDF, JPG, and PNG are allowed.');
                            }
                            $fileName = uniqid() . '-' . basename($_FILES['safetySheet']['name'][$key]);
                            $targetFile = $uploadDir . $fileName;
                            if (move_uploaded_file($tmp_name, $targetFile)) {
                                $safetySheetNames[] = $fileName;
                            } else {
                                throw new Exception('Failed to upload safety sheet: ' . $_FILES['safetySheet']['name'][$key]);
                            }
                        }
                    }
                }
                $jobData['safetySheet'] = implode(',', array_merge($remainingSafety, $safetySheetNames));

                // Handle Plan attachments
                $deletedPlans = isset($_POST['deleted_plans']) ? $_POST['deleted_plans'] : [];
                $existingPlans = explode(',', $existingJob->plan ?? '');
                $remainingPlans = array_diff($existingPlans, $deletedPlans);
                foreach ($deletedPlans as $del) {
                    $filePath = '../Uploads/plans/' . trim($del);
                    if (file_exists($filePath)) {
                        unlink($filePath);
                        error_log("job_operations.php: Deleted plan file: $filePath");
                    }
                }

                $planNames = [];
                if (isset($_FILES['plan'])) {
                    $uploadDir = '../Uploads/plans/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    foreach ($_FILES['plan']['tmp_name'] as $key => $tmp_name) {
                        if ($_FILES['plan']['error'][$key] === UPLOAD_ERR_OK) {
                            $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png'];
                            $fileType = $_FILES['plan']['type'][$key];
                            if (!in_array($fileType, $allowedTypes)) {
                                throw new Exception('Invalid file type for plan. Only PDF, JPG, and PNG are allowed.');
                            }
                            $fileName = uniqid() . '-' . basename($_FILES['plan']['name'][$key]);
                            $targetFile = $uploadDir . $fileName;
                            if (move_uploaded_file($tmp_name, $targetFile)) {
                                $planNames[] = $fileName;
                            } else {
                                throw new Exception('Failed to upload plan: ' . $_FILES['plan']['name'][$key]);
                            }
                        }
                    }
                }
                $jobData['plan'] = implode(',', array_merge($remainingPlans, $planNames));

                // Handle dynamic attachments
                $existingAttachments = json_decode($existingJob->attachments ?? '{}', true);
                $deletedAttachments = isset($_POST['deleted_attachments']) ? $_POST['deleted_attachments'] : [];
                foreach ($deletedAttachments as $type => $deletedFiles) {
                    if (isset($existingAttachments[$type])) {
                        $existingAttachments[$type] = array_diff($existingAttachments[$type], $deletedFiles);
                        foreach ($deletedFiles as $del) {
                            $filePath = '../Uploads/attachments/' . trim($del);
                            if (file_exists($filePath)) {
                                unlink($filePath);
                                error_log("job_operations.php: Deleted attachment file: $filePath");
                            }
                        }
                    }
                }

                // Remove empty attachment types
                foreach ($existingAttachments as $type => $files) {
                    if (empty($files)) {
                        unset($existingAttachments[$type]);
                        error_log("job_operations.php: Removed empty attachment type: $type");
                    }
                }

                // Handle new dynamic attachments
                if (isset($_FILES['dynamic_attachments'])) {
                    $uploadDir = '../Uploads/attachments/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    foreach ($_FILES['dynamic_attachments']['name'] as $type => $filesNames) {
                        if (!isset($existingAttachments[$type])) {
                            $existingAttachments[$type] = [];
                        }
                        foreach ($filesNames as $key => $name) {
                            if ($_FILES['dynamic_attachments']['error'][$type][$key] === UPLOAD_ERR_OK) {
                                $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png'];
                                $fileType = $_FILES['dynamic_attachments']['type'][$type][$key];
                                if (!in_array($fileType, $allowedTypes)) {
                                    throw new Exception('Invalid file type for attachment. Only PDF, JPG, and PNG are allowed.');
                                }
                                $fileName = uniqid() . '-' . basename($name);
                                $targetFile = $uploadDir . $fileName;
                                if (move_uploaded_file($_FILES['dynamic_attachments']['tmp_name'][$type][$key], $targetFile)) {
                                    $existingAttachments[$type][] = $fileName;
                                } else {
                                    throw new Exception('Failed to upload attachment: ' . $name);
                                }
                            }
                        }
                    }
                }

                // Set attachments to NULL if no attachments remain
                $jobData['attachments'] = !empty($existingAttachments) && count($existingAttachments) > 0 ? json_encode($existingAttachments) : null;

                error_log("job_operations.php: Final job data for edit: " . print_r($jobData, true));
                $jobService->editJob($jobID, $jobData);
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                error_log("job_operations.php: Edit error - " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;
        case 'get':
            $projectID = $_GET['projectID'] ?? 0;
            $date = $_GET['date'] ?? null;
            if ($date) {
                $jobs = $jobService->getJobsByDate($date);
            } else {
                $jobs = $jobService->getJobs($projectID);
            }
            echo json_encode(['success' => true, 'jobs' => $jobs]);
            break;

        case 'getPendingInProgressJobs':
            try {
                $date = $_GET['date'] ?? null;
                $jobs = $jobService->getPendingInProgressJobs($date);
                echo json_encode(['success' => true, 'jobs' => $jobs]);
            } catch (Exception $e) {
                error_log("job_operations.php: getPendingInProgressJobs - " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        case 'getUserJobs':
            error_log("job_operations.php: getUserJobs action started");
            if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                error_log("job_operations.php: Invalid request method for getUserJobs: " . $_SERVER['REQUEST_METHOD']);
                echo json_encode(['success' => false, 'message' => 'Invalid request method']);
                exit;
            }
            try {
                $userID = $_SESSION['user_id'] ?? '';
                if (!$userID) {
                    error_log("job_operations.php: getUserJobs - No user session");
                    throw new Exception('User not authenticated');
                }
                // Return only today's assigned jobs
                $today = date('Y-m-d');
                $jobs = $jobService->getJobsForUserByDate($userID, $today);
                error_log("job_operations.php: Returning jobs for userID $userID: " . print_r($jobs, true));
                echo json_encode(['success' => true, 'jobs' => $jobs]);
            } catch (Exception $e) {
                error_log("job_operations.php: Error in getUserJobs: " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            break;

        case 'getAllJobs':
            error_log("job_operations.php: getAllJobs action started");
            if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                error_log("job_operations.php: Invalid request method for getAllJobs: " . $_SERVER['REQUEST_METHOD']);
                echo json_encode(['success' => false, 'message' => 'Invalid request method']);
                exit;
            }
            try {
                $userID = $_SESSION['user_id'] ?? '';
                $userRole = $_SESSION['user_role'] ?? '';
                if (!$userID) {
                    error_log("job_operations.php: getAllJobs - No user session");
                    throw new Exception('User not authenticated');
                }
                $jobs = [];
                if ($userRole === 'Admin') {
                    error_log("job_operations.php: getAllJobs - Fetching all jobs for Admin");
                    $jobs = $jobService->getAllChatJobs();
                } else {
                    error_log("job_operations.php: getAllJobs - Fetching assigned jobs for userID $userID");
                    $jobs = $jobService->getJobsByUser($userID);
                }
                $formattedJobs = array_map(function ($job) {
                    return [
                        'jobID' => $job->jobID,
                        'projectID' => $job->projectID,
                        'title' => $job->title,
                        'startTime' => $job->startTime ? date('H:i', strtotime($job->startTime)) : null,
                        'endTime' => $job->endTime ? date('H:i', strtotime($job->endTime)) : null
                    ];
                }, $jobs);
                error_log("job_operations.php: Returning jobs: " . print_r($formattedJobs, true));
                echo json_encode(['success' => true, 'jobs' => $formattedJobs]);
            } catch (Exception $e) {
                error_log("job_operations.php: Error in getAllJobs: " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            break;

        case 'getAssignedUsersForJobs':
            try {
                $jobIDs = $input['jobIDs'] ?? [];
                error_log("job_operations.php: getAssignedUsersForJobs - jobIDs: " . print_r($jobIDs, true));
                if (!is_array($jobIDs) || empty($jobIDs)) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Job IDs must be a non-empty array']);
                    exit;
                }
                $assignedUsers = $jobService->getAssignedUsersForJobs($jobIDs);
                echo json_encode(['success' => true, 'assignedUsers' => $assignedUsers]);
            } catch (Exception $e) {
                error_log("job_operations.php: getAssignedUsersForJobs - " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        case 'getAssignableUsers':
            try {
                $jobIDs = $input['jobIDs'] ?? $_POST['jobIDs'] ?? $_GET['jobIDs'] ?? [];
                error_log("job_operations.php: getAssignableUsers - jobIDs: " . print_r($jobIDs, true));
                $data = $userService->getAssignableUsers($jobIDs);
                echo json_encode([
                    'success' => true,
                    'directEmployees' => $data['directEmployees'],
                    'subEmployees' => $data['subEmployees'],
                    'labourEmployees' => $data['labourEmployees'],
                    'subcontractors' => $data['subcontractors'],
                    'admins' => $data['admins']
                ]);
            } catch (Exception $e) {
                error_log("job_operations.php: getAssignableUsers - " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        case 'assignUsers':
            try {
                $jobIDs = $input['jobIDs'] ?? [];
                $users = $input['users'] ?? [];
                error_log("job_operations.php: assignUsers - jobIDs: " . print_r($jobIDs, true) . ", users: " . print_r($users, true));
                if (!is_array($jobIDs) || empty($jobIDs) || !is_array($users)) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Job IDs must be a non-empty array and users must be an array']);
                    exit;
                }
                foreach ($jobIDs as $jobID) {
                    if (!is_numeric($jobID)) {
                        throw new Exception("Invalid jobID: $jobID");
                    }
                }
                foreach ($users as $user) {
                    if (!isset($user['userID']) || !is_numeric($user['userID'])) {
                        throw new Exception("Invalid userID: " . print_r($user, true));
                    }
                    // Validate timestamp format (YYYY-MM-DD HH:MM:SS)
                    $datetimeFormat = '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/';
                    if (isset($user['startTime']) && $user['startTime'] && !preg_match($datetimeFormat, $user['startTime'])) {
                        throw new Exception("Invalid startTime format for userID {$user['userID']}: {$user['startTime']}");
                    }
                    if (isset($user['endTime']) && $user['endTime'] && !preg_match($datetimeFormat, $user['endTime'])) {
                        throw new Exception("Invalid endTime format for userID {$user['userID']}: {$user['endTime']}");
                    }
                    // Validate timestamps are valid dates
                    if (!empty($user['startTime'])) {
                        $startDateTime = DateTime::createFromFormat('Y-m-d H:i:s', $user['startTime']);
                        if ($startDateTime === false) {
                            throw new Exception("Invalid startTime format for userID {$user['userID']}: {$user['startTime']}");
                        }
                    }
                    if (!empty($user['endTime'])) {
                        $endDateTime = DateTime::createFromFormat('Y-m-d H:i:s', $user['endTime']);
                        if ($endDateTime === false) {
                            throw new Exception("Invalid endTime format for userID {$user['userID']}: {$user['endTime']}");
                        }
                    }
                    // Validate endTime is after startTime
                    if (!empty($user['startTime']) && !empty($user['endTime'])) {
                        $startDateTime = DateTime::createFromFormat('Y-m-d H:i:s', $user['startTime']);
                        $endDateTime = DateTime::createFromFormat('Y-m-d H:i:s', $user['endTime']);
                        if ($endDateTime <= $startDateTime) {
                            throw new Exception("endTime must be after startTime for userID {$user['userID']}");
                        }
                    }
                }
                $jobService->assignUsers($jobIDs, $users);
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                error_log("job_operations.php: assignUsers - " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        case 'getUserJobAssignments':
            try {
                $jobID = isset($_GET['jobID']) ? (int)$_GET['jobID'] : (int)($input['jobID'] ?? 0);
                $userID = isset($_GET['userID']) ? (int)$_GET['userID'] : (int)($input['userID'] ?? 0);

                if ($jobID <= 0 || $userID <= 0) {
                    throw new Exception('Valid jobID and userID are required.');
                }

                $assignments = $jobService->getUserJobAssignments($jobID, $userID);
                echo json_encode(['success' => true, 'assignments' => $assignments]);
            } catch (Exception $e) {
                error_log("job_operations.php: getUserJobAssignments - " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        case 'removeUserJobAssignments':
            try {
                $jobID = isset($input['jobID']) ? (int)$input['jobID'] : (isset($_POST['jobID']) ? (int)$_POST['jobID'] : 0);
                $userID = isset($input['userID']) ? (int)$input['userID'] : (isset($_POST['userID']) ? (int)$_POST['userID'] : 0);
                $dates = $input['dates'] ?? ($_POST['dates'] ?? []);

                if ($jobID <= 0 || $userID <= 0) {
                    throw new Exception('Valid jobID and userID are required.');
                }
                if (!is_array($dates)) {
                    throw new Exception('Dates must be provided as an array.');
                }

                $removed = $jobService->removeUserAssignmentsForDates($jobID, $userID, $dates);
                echo json_encode(['success' => true, 'removed' => $removed]);
            } catch (Exception $e) {
                error_log("job_operations.php: removeUserJobAssignments - " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        case 'createLeaveAssignment':
            try {
                $assignmentType = isset($input['assignmentType']) ? trim($input['assignmentType']) : '';
                $userIDs = $input['userIDs'] ?? [];
                $startTime = $input['startTime'] ?? null;
                $endTime = $input['endTime'] ?? null;

                if ($assignmentType === '' || !$startTime || !$endTime) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Assignment type, start time, and end time are required']);
                    exit;
                }

                if (!is_array($userIDs) || empty($userIDs)) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'User IDs must be provided as a non-empty array']);
                    exit;
                }

                foreach ($userIDs as $userID) {
                    if (!is_numeric($userID)) {
                        throw new Exception('Invalid user ID provided.');
                    }
                }

                $startDateTime = DateTime::createFromFormat('Y-m-d H:i:s', $startTime);
                $endDateTime = DateTime::createFromFormat('Y-m-d H:i:s', $endTime);

                if (!$startDateTime || !$endDateTime) {
                    throw new Exception('Invalid date format. Expected Y-m-d H:i:s');
                }

                if ($endDateTime <= $startDateTime) {
                    throw new Exception('End time must be after start time.');
                }

                $jobService->createLeaveAssignments($assignmentType, $userIDs, $startDateTime->format('Y-m-d H:i:s'), $endDateTime->format('Y-m-d H:i:s'));

                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                error_log("job_operations.php: createLeaveAssignment - " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        case 'deleteLeaveAssignment':
            try {
                $assignmentID = $input['assignmentID'] ?? ($_POST['assignmentID'] ?? null);
                if (!$assignmentID || !is_numeric($assignmentID)) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Valid assignmentID is required']);
                    exit;
                }

                $jobService->deleteLeaveAssignment((int)$assignmentID);
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                error_log("job_operations.php: deleteLeaveAssignment - " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        case 'getLeaveAssignments':
            try {
                $date = $input['date'] ?? ($_GET['date'] ?? null);
                if (!$date) {
                    throw new Exception('Date parameter is required');
                }

                $dateObj = DateTime::createFromFormat('Y-m-d', $date);
                if (!$dateObj) {
                    throw new Exception('Invalid date format. Expected Y-m-d');
                }

                $assignments = $jobService->getLeaveAssignmentsByDate($dateObj->format('Y-m-d'));
                echo json_encode(['success' => true, 'assignments' => $assignments]);
            } catch (Exception $e) {
                error_log("job_operations.php: getLeaveAssignments - " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        case 'unassignUsers':
            try {
                $jobID = $input['jobID'] ?? null;
                $userIDs = $input['userIDs'] ?? [];
                error_log("job_operations.php: unassignUsers - jobID: $jobID, userIDs: " . print_r($userIDs, true));

                if ($_SESSION['user_role'] !== 'Admin') {
                    throw new Exception('Only admins can unassign users.');
                }
                if (!$jobID || !is_array($userIDs) || empty($userIDs)) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Job ID and user IDs must be provided as a non-empty array']);
                    exit;
                }

                // Unassign users from job assignments
                $jobService->unassignUsers($jobID, $userIDs);

                // Remove users from the chat group
                $db = new Database();
                $db->query("SELECT groupID FROM chatgroups WHERE jobID = :jobID");
                $db->bind(':jobID', $jobID);
                $result = $db->single();
                if ($result) {
                    $groupID = $result->groupID;
                    foreach ($userIDs as $userID) {
                        if (!is_numeric($userID)) {
                            error_log("job_operations.php: Invalid userID for chat group removal: $userID");
                            continue;
                        }
                        $success = $chatService->removeChatMember($groupID, $userID);
                        if (!$success) {
                            error_log("job_operations.php: Failed to remove userID $userID from chat groupID $groupID for jobID $jobID");
                        } else {
                            error_log("job_operations.php: Successfully removed userID $userID from chat groupID $groupID for jobID $jobID");
                        }
                    }
                } else {
                    error_log("job_operations.php: No chat group found for jobID $jobID");
                }

                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                error_log("job_operations.php: unassignUsers - " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        case 'getJobDetailsForAssignment':
            try {
                $jobIDs = $input['jobIDs'] ?? [];
                error_log("job_operations.php: getJobDetailsForAssignment - jobIDs: " . print_r($jobIDs, true));
                if (!is_array($jobIDs) || empty($jobIDs)) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Job IDs must be a non-empty array']);
                    exit;
                }
                $jobs = $jobService->getJobDetailsForAssignment($jobIDs);
                echo json_encode(['success' => true, 'jobs' => $jobs]);
            } catch (Exception $e) {
                error_log("job_operations.php: getJobDetailsForAssignment - " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        case 'get_job_info':
            $jobID = $_GET['jobID'] ?? 0;
            $job = $jobService->get_job_info($jobID);
            if ($job) {
                echo json_encode(['success' => true, 'job' => $job]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Job not found']);
            }
            break;

        case 'getJobDetails':
            $jobID = $_GET['jobID'] ?? 0;
            $job = $jobService->getJobDetails($jobID);
            if ($job) {
                echo json_encode(['success' => true, 'job' => $job]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Job not found']);
            }
            break;
            
        case 'getAssignmentData':
            $jobID = $_GET['jobID'] ?? 0;
           $assignmentData = $jobService->getAssignmentDataPivotByDate($jobID);
            echo json_encode(['success' => true, 'assignmentData' => $assignmentData]);
            break;


        case 'updateStatus':
            $jobID = $input['jobID'] ?? null;
            $status = $input['status'] ?? null;
            if (!$jobID || !$status) {
                throw new Exception('Job ID and status are required');
            }
            $jobService->updateJobStatus($jobID, $status);
            echo json_encode(['success' => true]);
            break;

        case 'delete':
            try {
                $jobID = $input['jobID'] ?? ($_POST['jobID'] ?? null);
                if (!$jobID || !is_numeric($jobID)) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Valid jobID is required']);
                    exit;
                }

                $jobService->deleteJob((int)$jobID);
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                error_log("job_operations.php: delete - " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        case 'get_job_dates':
            error_log("job_operations.php: get_job_dates action started for jobID: " . $_GET['jobID']);
            try {
                $jobID = isset($_GET['jobID']) ? (int)$_GET['jobID'] : 0;
                if ($jobID <= 0) {
                    throw new Exception("Invalid job ID provided.");
                }
                $dates = $jobService->getJobDates($jobID);
                error_log("job_operations.php: Returning dates for jobID $jobID: " . print_r($dates, true));
                echo json_encode(['success' => true, 'dates' => $dates]);
            } catch (Exception $e) {
                error_log("job_operations.php: get_job_dates - " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;


        case 'get_all_jobs_for_calendar':
            error_log("job_operations.php: get_all_jobs_for_calendar action started");
            try {
                $jobs = $jobService->getJobsForCalendar();
                error_log("job_operations.php: Returning jobs for calendar: " . print_r($jobs, true));
                echo json_encode(['success' => true, 'jobs' => $jobs]);
            } catch (Exception $e) {
                error_log("job_operations.php: get_all_jobs_for_calendar - " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        case 'addAttachments':
            try {
                $jobID = $_POST['jobID'] ?? null;
                $type = $_POST['type'] ?? null; // 'plan' or 'safetySheet'

                if (!$jobID || !$type) {
                    throw new Exception('Job ID and type are required');
                }

                if (!isset($_FILES['files'])) {
                    throw new Exception('No files uploaded');
                }

                $files = [];
                foreach ($_FILES['files']['name'] as $key => $name) {
                    if ($_FILES['files']['error'][$key] === UPLOAD_ERR_OK) {
                        $files[] = [
                            'name' => $name,
                            'type' => $_FILES['files']['type'][$key],
                            'tmp_name' => $_FILES['files']['tmp_name'][$key],
                            'error' => $_FILES['files']['error'][$key],
                            'size' => $_FILES['files']['size'][$key]
                        ];
                    }
                }

                $fileNames = $jobService->addJobAttachments($jobID, $files, $type);
                echo json_encode(['success' => true, 'files' => $fileNames]);
            } catch (Exception $e) {
                error_log("job_operations.php: addAttachments - " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        case 'removeAttachment':
            try {
                $jobID = $input['jobID'] ?? null;
                $fileName = $input['fileName'] ?? null;
                $type = $input['type'] ?? null; // 'plan' or 'safetySheet'

                if (!$jobID || !$fileName || !$type) {
                    throw new Exception('Job ID, file name, and type are required');
                }

                $success = $jobService->removeJobAttachment($jobID, $fileName, $type);
                echo json_encode(['success' => $success]);
            } catch (Exception $e) {
                error_log("job_operations.php: removeAttachment - " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;

        default:
            error_log("job_operations.php: Invalid action received: '$action'");
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    error_log("job_operations.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
