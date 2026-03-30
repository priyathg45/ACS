<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();

require_once __DIR__ . '/../service/TimesheetService.php';
require_once __DIR__ . '/../service/NotificationService.php';
require_once __DIR__ . '/../classes/Database.php';

header('Content-Type: application/json');

$timesheetService = new TimesheetService();
$notificationService = new NotificationService();
$db = new Database();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

$input = json_decode(file_get_contents('php://input'), true);
if (json_last_error() !== JSON_ERROR_NONE && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action !== 'process_payroll' && $action !== 'process_weekly_payroll' && $action !== 'update_status' && $action !== 'update_weekly_status' && $action !== 'saveTimesheetItem' && $action !== 'update_timesheet_item') {
        error_log("JSON Decode Error: " . json_last_error_msg());
        echo json_encode(['success' => false, 'message' => 'Invalid JSON input.']);
        exit;
    }
}


switch ($action) {
    case 'getTimesheets':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        try {
            $userID = $input['userID'] ?? null;
            $role = $_SESSION['user_role'] ?? null;
            $weekStart = $input['weekStart'] ?? null;

            if (!$userID || !$role) {
                throw new Exception('Missing required parameters: userID or role. Please log in.');
            }

            $data = $timesheetService->getTimesheets($userID, $role, $weekStart);
            echo json_encode([
                'success' => true,
                'timesheets' => $data['timesheets'],
                'debug' => $data['debug']
            ]);
        } catch (Exception $e) {
            error_log("Error in getTimesheets: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'getLastWeekTimesheets':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        try {
            $userID = $input['userID'] ?? null;
            $role = $_SESSION['user_role'] ?? null;

            if (!$userID || !$role) {
                throw new Exception('Missing required parameters: userID or role. Please log in.');
            }

            $data = $timesheetService->getLastWeekTimesheets($userID, $role);
            echo json_encode([
                'success' => true,
                'timesheets' => $data['timesheets'],
                'debug' => $data['debug']
            ]);
        } catch (Exception $e) {
            error_log("Error in getLastWeekTimesheets: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'saveTimesheet': // deprecated
        error_log("WARNING: saveTimesheet action is deprecated. Use saveTimesheetItem instead.");
        echo json_encode(['success' => false, 'message' => "Deprecated 'saveTimesheet' action. Use 'saveTimesheetItem' instead."]);
        break;

    case 'submitTimesheet':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        try {
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Invalid JSON input: ' . json_last_error_msg());
            }

            $timesheetID = $input['timesheetID'] ?? null;
            $userID = $_SESSION['user_id'] ?? null;

            if (!$timesheetID || !$userID) {
                throw new Exception('Missing required parameters for submission.');
            }

            $result = $timesheetService->submitTimesheet($timesheetID, $userID);
            if (!$result['success']) {
                throw new Exception($result['error'] ?? 'Failed to submit timesheet.');
            }

            echo json_encode(['success' => true, 'message' => 'Timesheet submitted successfully.']);
        } catch (Exception $e) {
            error_log("Error in submitTimesheet (Job-Specific): " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'submitWeeklyTimesheet':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        try {
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Invalid JSON input: ' . json_last_error_msg());
            }

            $userID = $_SESSION['user_id'] ?? null;
            $weekStart = $input['weekStart'] ?? null;

            if (!$userID || !$weekStart) {
                throw new Exception('Missing required parameters: userID or weekStart.');
            }

            // Submit all timesheets for the week
            $result = $timesheetService->submitWeeklyTimesheet($userID, $weekStart);
            if (!$result['success']) {
                throw new Exception($result['error'] ?? 'Failed to submit weekly timesheet.');
            }

            echo json_encode(['success' => true, 'message' => 'Weekly timesheet submitted successfully.']);
        } catch (Exception $e) {
            error_log("Error in submitWeeklyTimesheet: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'get_paginated_timesheets':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        try {
            $perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 15;
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
            $rolesRaw = isset($_GET['role']) ? $_GET['role'] : 'DirectEmployee';
            $companyId = isset($_GET['company_id']) ? (int)$_GET['company_id'] : null;

            // NEW: allow comma-separated roles
            $employeeRoles = array_values(array_filter(array_map('trim', explode(',', $rolesRaw))));

            if (empty($employeeRoles)) {
                $employeeRoles = ['DirectEmployee'];
            }

            $offset = ($page - 1) * $perPage;

            $totalTimesheets = $timesheetService->getTimesheetCount($search, $employeeRoles, $companyId);
            $totalPages = $perPage > 0 ? ceil($totalTimesheets / $perPage) : 1;
            $timesheets = $timesheetService->getPaginatedTimesheets($perPage, $offset, $search, $employeeRoles, $companyId);

            echo json_encode([
                'success' => true,
                'timesheets' => $timesheets,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $totalTimesheets,
                    'total_pages' => $totalPages,
                    'start' => $totalTimesheets ? min($offset + 1, $totalTimesheets) : 0,
                    'end' => min($offset + $perPage, $totalTimesheets),
                    'search' => $search
                ]
            ]);
        } catch (Exception $e) {
            error_log("Error in get_paginated_timesheets: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'An error occurred while fetching timesheets: ' . $e->getMessage()]);
        }
        break;

    case 'get_timesheet_details':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        try {
            $timesheetID = $_GET['id'] ?? null;
            $subcontractorID = $_GET['subcontractorID'] ?? null;

            if (!$timesheetID) {
                throw new Exception('Timesheet ID not provided.');
            }

            if ($subcontractorID) {
                $db->query("
                    SELECT t.timesheetID
                    FROM timesheets t
                    JOIN company_employees ce ON t.userID = ce.userID
                    JOIN companies c ON ce.companyID = c.companyID
                    JOIN users u ON t.userID = u.userID
                    WHERE t.timesheetID = :timesheetID
                    AND c.subcontractorID = :subcontractorID
                    AND u.role = 'SubEmployee'
                ");
                $db->bind(':timesheetID', $timesheetID);
                $db->bind(':subcontractorID', $subcontractorID);
                if (!$db->single()) {
                    throw new Exception('You do not have permission to view this sub-employee timesheet.');
                }
            }

            $details = $timesheetService->getTimesheetDetailsById($timesheetID);
            if ($details) {
                echo json_encode(['success' => true, 'details' => $details]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Timesheet not found.']);
            }
        } catch (Exception $e) {
            error_log("Error in get_timesheet_details: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'An error occurred while fetching timesheet details: ' . $e->getMessage()]);
        }
        break;

    case 'get_weekly_timesheet_details':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        try {
            $userID = $_GET['user_id'] ?? null;
            $weekStart = $_GET['week_start'] ?? null;

            if (!$userID || !$weekStart) {
                throw new Exception('User ID or week start date not provided.');
            }

            $details = $timesheetService->getWeeklyTimesheetDetails($userID, $weekStart);
            if ($details) {
                echo json_encode(['success' => true, 'details' => $details]);
            } else {
                echo json_encode(['success' => false, 'message' => 'No timesheet found for this week.']);
            }
        } catch (Exception $e) {
            error_log("Error in get_weekly_timesheet_details: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'update_weekly_status':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        try {
            $userID = $input['userID'] ?? $_POST['userID'] ?? null;
            $weekStart = $input['week_start'] ?? $_POST['week_start'] ?? null;
            $status = $input['status'] ?? $_POST['status'] ?? null;
            $rejectionReason = $input['rejection_reason'] ?? $_POST['rejection_reason'] ?? null;
            $approverUserID = $_SESSION['user_id'] ?? null;
            $userRole = $_SESSION['user_role'] ?? null;

            if (!$userID || !$weekStart || !$status || !$approverUserID) {
                throw new Exception("Missing required parameters: userID, week_start, status, or approverUserID.");
            }

            if (!in_array($userRole, ['Admin', 'Manager', 'Subcontractor'])) {
                throw new Exception('Unauthorized user role to update timesheet status.');
            }

            if ($userRole === 'Subcontractor') {
                $db->query("
                SELECT ce.userID
                FROM company_employees ce
                JOIN companies c ON ce.companyID = c.companyID
                JOIN users u ON ce.userID = u.userID
                WHERE ce.userID = :employeeUserID
                AND c.subcontractorID = :approverUserID
                AND u.role = 'SubEmployee'
            ");
                $db->bind(':employeeUserID', $userID);
                $db->bind(':approverUserID', $approverUserID);
                if (!$db->single()) {
                    throw new Exception('You do not have permission to manage this sub-employee\'s timesheets.');
                }
            }

            $allowedStatuses = ['Approved', 'Rejected', 'Submitted', 'Draft', 'ProcessedForPayroll', 'ProcessedForPO'];
            if (!in_array($status, $allowedStatuses)) {
                throw new Exception("Invalid status provided: " . $status);
            }

            if ($timesheetService->updateWeeklyTimesheetStatus($userID, $weekStart, $status, $approverUserID, $rejectionReason)) {
                // Send timesheet status notification
                $notificationService->addTimesheetStatusNotification($userID, $weekStart, $status, $rejectionReason);
                echo json_encode(['success' => true, 'message' => "Timesheet status updated to $status for week starting $weekStart."]);
            } else {
                throw new Exception("Failed to update timesheet status for the week.");
            }
        } catch (Exception $e) {
            error_log("Error in update_weekly_status: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;
    case 'saveTimesheetItem':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        $storedFiles = [];

        try {
            $userID = $_SESSION['user_id'] ?? null;
            $sessionRole = $_SESSION['user_role'] ?? null;

            if (!$userID) {
                throw new Exception('Missing required parameters: userID.');
            }

            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
            $timesheetData = [];
            $workDate = null;
            $jobID = null;
            $jobIdSupplied = false;
            $attachmentApplied = false;

            if (stripos($contentType, 'application/json') !== false) {
                $jobIdSupplied = is_array($input) && array_key_exists('jobID', $input);
                $workDate = $input['workDate'] ?? null;
                $jobID = $jobIdSupplied ? ($input['jobID'] ?? null) : null;
                $timesheetData = $input['timesheetData'] ?? [];
            } else {
                $workDate = $_POST['workDate'] ?? null;
                $jobIdSupplied = array_key_exists('jobID', $_POST);
                $jobID = $jobIdSupplied ? $_POST['jobID'] : null;
                if ($jobID === 'null' || $jobID === '') {
                    $jobID = null;
                }

                $timesheetDataRaw = $_POST['timesheetData'] ?? null;
                if ($timesheetDataRaw !== null) {
                    $decoded = json_decode($timesheetDataRaw, true);
                    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                        throw new Exception('Invalid timesheetData payload.');
                    }
                    $timesheetData = $decoded;
                }

                $attachmentMap = [
                    'parking_receipt' => 'parking_receipt_path',
                    'other_expense_receipt' => 'other_expense_receipt_path'
                ];
                $allowedMimeTypes = [
                    'image/jpeg',
                    'image/png',
                    'image/gif',
                    'image/webp',
                    'image/heic',
                    'image/heif'
                ];

                $uploadsRoot = realpath(__DIR__ . '/../uploads');
                if ($uploadsRoot === false) {
                    throw new Exception('Uploads directory not found on server.');
                }
                $receiptsDir = $uploadsRoot . DIRECTORY_SEPARATOR . 'timesheet_receipts';
                if (!is_dir($receiptsDir) && !mkdir($receiptsDir, 0755, true) && !is_dir($receiptsDir)) {
                    throw new Exception('Failed to initialize receipts upload directory.');
                }

                foreach ($attachmentMap as $inputName => $columnName) {
                    if (!isset($_FILES[$inputName])) {
                        continue;
                    }
                    $existingProvided = [];
                    if (isset($timesheetData[$columnName]) && is_array($timesheetData[$columnName])) {
                        $existingProvided = array_filter($timesheetData[$columnName]);
                    }
                    $fileField = $_FILES[$inputName];
                    $fileNames = is_array($fileField['name']) ? $fileField['name'] : [$fileField['name']];
                    $fileTmpNames = is_array($fileField['tmp_name']) ? $fileField['tmp_name'] : [$fileField['tmp_name']];
                    $fileErrors = is_array($fileField['error']) ? $fileField['error'] : [$fileField['error']];
                    $newPathsForField = [];
                    foreach ($fileNames as $idx => $name) {
                        $errorCode = $fileErrors[$idx] ?? UPLOAD_ERR_NO_FILE;
                        if ($errorCode === UPLOAD_ERR_NO_FILE) {
                            continue;
                        }
                        if ($errorCode !== UPLOAD_ERR_OK) {
                            throw new Exception("Failed to upload file for {$inputName}. Error code: {$errorCode}");
                        }
                        $tmpPath = $fileTmpNames[$idx] ?? null;
                        if (!$tmpPath) {
                            throw new Exception('Temporary upload missing.');
                        }

                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $detectedMime = $finfo ? finfo_file($finfo, $tmpPath) : null;
                        if ($finfo) {
                            finfo_close($finfo);
                        }

                        if (!$detectedMime || !in_array($detectedMime, $allowedMimeTypes, true)) {
                            throw new Exception('Only image files (JPG, PNG, GIF, WEBP, HEIC) are supported for expense receipts.');
                        }

                        $extensionMap = [
                            'image/jpeg' => 'jpg',
                            'image/png' => 'png',
                            'image/gif' => 'gif',
                            'image/webp' => 'webp',
                            'image/heic' => 'heic',
                            'image/heif' => 'heif'
                        ];
                        $extension = $extensionMap[$detectedMime] ?? strtolower(pathinfo($name, PATHINFO_EXTENSION));
                        if (!$extension) {
                            throw new Exception('Unable to determine file extension for uploaded receipt.');
                        }

                        $newFilename = uniqid($inputName . '_', true) . '.' . $extension;
                        $destinationPath = $receiptsDir . DIRECTORY_SEPARATOR . $newFilename;

                        if (!move_uploaded_file($tmpPath, $destinationPath)) {
                            throw new Exception('Failed to store uploaded receipt on server.');
                        }

                        $relativePath = 'timesheet_receipts/' . $newFilename;
                        $newPathsForField[] = $relativePath;
                        $attachmentApplied = true;
                        $storedFiles[] = $destinationPath;
                    }
                    if (!empty($newPathsForField)) {
                        $timesheetData[$columnName] = array_values(array_filter(array_merge($existingProvided, $newPathsForField)));
                    } elseif (!empty($existingProvided)) {
                        $timesheetData[$columnName] = $existingProvided;
                    }
                }
            }

            if (isset($timesheetData['daily_travel_allowance'])) {
                $timesheetData['daily_travel_allowance'] = ((float)$timesheetData['daily_travel_allowance'] >= 1) ? 1 : 0;
            }

            if (!$workDate || !$jobIdSupplied || (empty($timesheetData) && !$attachmentApplied)) {
                throw new Exception('Missing required parameters: workDate, jobID, or no changes were supplied.');
            }

            // If the current user role is SubEmployee or Subcontractor, remove travel_kilometers and daily_travel_allowance
            // so they are not saved (these fields are not applicable for these roles).
            if (in_array($sessionRole, ['SubEmployee', 'Subcontractor'])) {
                if (isset($timesheetData['travel_kilometers'])) {
                    unset($timesheetData['travel_kilometers']);
                }
                if (isset($timesheetData['daily_travel_allowance'])) {
                    unset($timesheetData['daily_travel_allowance']);
                }
            }

            $result = $timesheetService->saveTimesheetItem($userID, $jobID, $workDate, $timesheetData);
            echo json_encode([
                'success' => true,
                'timesheetID' => $result['timesheetID'],
                'itemID' => $result['itemID'] ?? null,
                'message' => 'Timesheet item saved.'
            ]);

        } catch (Exception $e) {
            foreach ($storedFiles as $path) {
                if (is_string($path) && is_file($path)) {
                    @unlink($path);
                }
            }
            error_log("Error in saveTimesheetItem: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'process_payroll':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        try {
            $timesheetID = $_POST['timesheetID'] ?? null;
            if (!$timesheetID) {
                throw new Exception("Missing Timesheet ID.");
            }

            if (!is_numeric($timesheetID) || $timesheetID <= 0) {
                throw new Exception("Invalid Timesheet ID: Must be a positive integer.");
            }

            $db->query("SELECT timesheetID, status FROM timesheets WHERE timesheetID = :timesheetID");
            $db->bind(':timesheetID', $timesheetID);
            $timesheet = $db->single();
            if (!$timesheet) {
                throw new Exception("Timesheet ID {$timesheetID} not found.");
            }
            if ($timesheet->status !== 'Approved') {
                throw new Exception("Timesheet ID {$timesheetID} is in '{$timesheet->status}' status. Only Approved timesheets can be processed for payroll.");
            }

            if ($timesheetService->processTimesheetForPayroll($timesheetID)) {
                echo json_encode(['success' => true, 'message' => 'Timesheet successfully processed for payroll.']);
            } else {
                throw new Exception("An unknown error occurred during payroll processing for Timesheet ID {$timesheetID}.");
            }
        } catch (Exception $e) {
            $errorMessage = $e->getMessage();
            if (strpos($errorMessage, 'SQLSTATE[42S22]') !== false) {
                $errorMessage = "Database error: Invalid column referenced during payroll processing for Timesheet ID {$timesheetID}.";
            } elseif (strpos($errorMessage, 'Could not find a valid') !== false) {
                $errorMessage = "Pay rate error: {$errorMessage}";
            }
            error_log("Error in process_payroll for Timesheet ID {$timesheetID}: {$errorMessage} | User ID: " . ($_SESSION['user_id'] ?? 'Unknown') . " | Role: " . ($_SESSION['user_role'] ?? 'Unknown'));
            echo json_encode(['success' => false, 'message' => $errorMessage]);
        }
        break;

    case 'process_weekly_payroll':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        try {
            $userID = $_POST['userID'] ?? null;
            $weekStart = $_POST['week_start'] ?? null;
            $userRole = $_SESSION['user_role'] ?? null;

            if (!$userID || !$weekStart) {
                throw new Exception("Missing user ID or week start date.");
            }
            if (!in_array($userRole, ['Admin', 'Manager'])) {
                throw new Exception('Unauthorized user role to process payroll.');
            }

            if (!is_numeric($userID) || $userID <= 0) {
                throw new Exception("Invalid User ID: Must be a positive integer.");
            }
            $db->query("SELECT userID FROM users WHERE userID = :userID");
            $db->bind(':userID', $userID);
            if (!$db->single()) {
                throw new Exception("User ID {$userID} not found.");
            }

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $weekStart) || !strtotime($weekStart)) {
                throw new Exception("Invalid week start date format: Must be YYYY-MM-DD.");
            }
            $weekStartDate = new DateTime($weekStart);
            if ($weekStartDate->format('N') != 6) { // Saturday is 6
                throw new Exception("Week start date {$weekStart} is not a Saturday.");
            }

            if ($timesheetService->processWeeklyPayroll($userID, $weekStart)) {
                echo json_encode(['success' => true, 'message' => 'Timesheets successfully processed for payroll for week starting ' . $weekStart . '.']);
            } else {
                throw new Exception("An unknown error occurred during weekly payroll processing for User ID {$userID} on week starting {$weekStart}.");
            }
        } catch (Exception $e) {
            $errorMessage = $e->getMessage();
            if (strpos($errorMessage, 'SQLSTATE[42S22]') !== false) {
                $errorMessage = "Database error: Invalid column referenced during weekly payroll processing.";
            } elseif (strpos($errorMessage, 'Could not find a valid') !== false) {
                $errorMessage = "Pay rate error: {$errorMessage}";
            }
            error_log("Error in process_weekly_payroll for User ID {$userID}, Week {$weekStart}: {$errorMessage} | Role: " . ($userRole ?? 'Unknown'));
            echo json_encode(['success' => false, 'message' => $errorMessage]);
        }
        break;

    case 'update_status':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        try {
            $timesheetID = $_POST['timesheetID'] ?? null;
            $status = $_POST['status'] ?? null;
            $rejectionReason = $_POST['rejection_reason'] ?? null;
            $approverUserID = $_SESSION['user_id'] ?? null;
            $userRole = $_SESSION['user_role'] ?? null;

            if (!$timesheetID || !$status || !$approverUserID) {
                throw new Exception("Missing required parameters.");
            }

            $allowedStatuses = ['Approved', 'Rejected', 'Submitted', 'Draft', 'ProcessedForPayroll', 'ProcessedForPO'];
            if (!in_array($status, $allowedStatuses)) {
                throw new Exception("Invalid status provided: " . $status);
            }

            if ($userRole === 'Subcontractor') {
                $db->query("
                    SELECT t.timesheetID
                    FROM timesheets t
                    JOIN company_employees ce ON t.userID = ce.userID
                    JOIN companies c ON ce.companyID = c.companyID
                    WHERE t.timesheetID = :timesheetID AND c.subcontractorID = :approverUserID
                ");
                $db->bind(':timesheetID', $timesheetID);
                $db->bind(':approverUserID', $approverUserID);
                if (!$db->single()) {
                    throw new Exception('You do not have permission to update this timesheet.');
                }
                if (!in_array($status, ['Approved', 'Rejected'])) {
                    throw new Exception('Invalid status for subcontractor action.');
                }
            } elseif (!in_array($userRole, ['Admin', 'Manager'])) {
                throw new Exception('Unauthorized user role.');
            } else {
                if ($status === 'ProcessedForPO') {
                    $db->query("SELECT userID FROM timesheets WHERE timesheetID = :timesheetID AND status = 'Approved'");
                    $db->bind(':timesheetID', $timesheetID);
                    if (!$db->single()) {
                        throw new Exception('Only Approved timesheets can be processed for PO.');
                    }
                }
            }

            if ($timesheetService->updateTimesheetStatus($timesheetID, $status, $approverUserID, $rejectionReason)) {
                echo json_encode(['success' => true, 'message' => "Timesheet status updated to $status."]);
            } else {
                throw new Exception("Failed to update timesheet status.");
            }
        } catch (Exception $e) {
            error_log("Error in update_status: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'get_subemployee_companies':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        try {
            $userRole = $_SESSION['user_role'] ?? null;
            $subcontractorID = $_SESSION['user_id'] ?? null;

            if (!in_array($userRole, ['Admin', 'Subcontractor'])) {
                throw new Exception('Unauthorized user role to fetch sub-employee companies.');
            }

            $companies = [];
            if ($userRole === 'Subcontractor') {
                $db->query("SELECT companyID, name FROM companies WHERE subcontractorID = :subcontractorID");
                $db->bind(':subcontractorID', $subcontractorID);
                $company = $db->single();
                if ($company) {
                    $companies[] = $company;
                }
            } else {
                $companies = $timesheetService->getSubEmployeeCompaniesWithTimesheets();
            }

            echo json_encode([
                'success' => true,
                'companies' => $companies
            ]);
        } catch (Exception $e) {
            error_log("Error in get_subemployee_companies: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'An error occurred while fetching sub-employee companies: ' . $e->getMessage()]);
        }
        break;

    case 'update_timesheet_item':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        try {
            $timesheetID = $_POST['timesheetID'] ?? null;
            $fieldType = $_POST['fieldType'] ?? null;
            $value = $_POST['value'] ?? null;
            $workDate = $_POST['workDate'] ?? null;
            $userRole = $_SESSION['user_role'] ?? null;
            $approverUserID = $_SESSION['user_id'] ?? null;

            error_log("update_timesheet_item: Received data - timesheetID: $timesheetID, fieldType: $fieldType, value: $value, workDate: $workDate, userRole: $userRole, approverUserID: $approverUserID");

            if (!$timesheetID || !$fieldType || !isset($value) || !$approverUserID || !$workDate) {
                throw new Exception('Missing required parameters: timesheetID, fieldType, value, approverUserID, or workDate.');
            }

            if (!is_numeric($timesheetID) || $timesheetID <= 0) {
                throw new Exception('Invalid timesheetID: Must be a positive integer.');
            }

            if (!is_numeric($value) || $value < 0) {
                throw new Exception('Invalid value: Must be a non-negative number.');
            }

            if ($fieldType === 'daily_travel_allowance') {
                $value = ((float)$value >= 1) ? 1 : 0;
            }

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $workDate) || !strtotime($workDate)) {
                throw new Exception('Invalid workDate format: Must be YYYY-MM-DD.');
            }

            $allowedFields = [
                'regular_hours', 'overtime_1_5_hours', 'overtime_2_0_hours', 'travel_time_hours',
                'parking_cost', 'other_reimbursable_expenses', 'roster_dayoff', 'annual_leave',
                'sick_leave', 'school', 'public_holiday', 'shift_allowance_30_hours',
                'shift_allowance_100_hours', 'daily_travel_allowance', 'meal_allowance',
                'travel_kilometers', 'site_allowance_1', 'site_allowance_2'
            ];
            if (!in_array($fieldType, $allowedFields)) {
                throw new Exception("Invalid field type: $fieldType");
            }

            if ($userRole !== 'Admin') {
                throw new Exception('Only Admin users can edit timesheet items.');
            }

            // Do not allow Subcontractor (or SubEmployee) to update travel_kilometers or daily_travel_allowance
            if (in_array($fieldType, ['travel_kilometers', 'daily_travel_allowance']) && in_array($userRole, ['Subcontractor', 'SubEmployee'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Updating travel kilometers or daily travel is not allowed for your role.']);
                exit;
            }

            // NEW: Early backend guard – do not allow edits to locked statuses
            $db->query("SELECT status FROM timesheets WHERE timesheetID = :timesheetID");
            $db->bind(':timesheetID', $timesheetID);
            $tsRow = $db->single();
            if (!$tsRow) {
                throw new Exception("Timesheet ID $timesheetID not found.");
            }
            // Only block edits when the timesheet is rejected or already converted to a PO (admins bypass)
            $lockedStatuses = ['Rejected', 'ProcessedForPO'];
            if ($userRole !== 'Admin' && in_array($tsRow->status, $lockedStatuses)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => "Timesheet is in '{$tsRow->status}' status and cannot be edited."]);
                exit;
            }

            if ($timesheetService->updateTimesheetItem($timesheetID, $fieldType, $value, $approverUserID, $userRole, $workDate)) {
                echo json_encode(['success' => true, 'message' => "Timesheet item updated successfully for $fieldType."]);
            } else {
                throw new Exception("Failed to update timesheet item for $fieldType. No changes applied.");
            }
        } catch (Exception $e) {
            error_log("Error in update_timesheet_item for timesheetID $timesheetID, field $fieldType: " . $e->getMessage());
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => "Invalid action specified: '$action'"]);
        break;
}
