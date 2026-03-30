<?php
session_start();
require_once __DIR__ . '/../service/UserService.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../service/RequiredCertificateService.php';
header('Content-Type: application/json');

$userService = new UserService();
$requiredCertificateService = new RequiredCertificateService();

// Helpers for reading .env values robustly
function tss_env_get(string $key): ?string {
    // 1) Try getenv and $_ENV
    $val = getenv($key);
    if ($val === false && isset($_ENV[$key])) {
        $val = $_ENV[$key];
    }

    // 2) Fallback: parse .env directly (cached)
    if ($val === false || $val === null || $val === '') {
        static $envCache = null;
        if ($envCache === null) {
            $envCache = [];
            $envPath = realpath(__DIR__ . '/../.env'); // operations/.. => repo root
            if ($envPath && is_readable($envPath)) {
                $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                foreach ($lines as $line) {
                    if (str_starts_with(trim($line), '#')) continue;
                    $pos = strpos($line, '=');
                    if ($pos === false) continue;
                    $k = trim(substr($line, 0, $pos));
                    $v = trim(substr($line, $pos + 1));
                    // strip surrounding quotes
                    $v = trim($v, "\"'");
                    $envCache[$k] = $v;
                }
            }
        }
        if (isset($envCache[$key])) {
            $val = $envCache[$key];
        }
    }

    if ($val === false) {
        $val = null;
    }
    // Normalize whitespace and strip surrounding quotes again to be safe
    if ($val !== null) {
        $val = trim($val);
        $val = trim($val, "\"'");
    }
    return $val !== '' ? $val : null;
}

// Helpers for Super Admins from .env
function getSuperAdminNamesFromEnv(): array {
    // Hard-coded super admin names: do not read from .env anymore
    return ['andrew', 'other'];
}

function validateSuperAdminOrNull(?string $name): ?string {
    if ($name === null || $name === '') {
        return null;
    }
    $allowed = array_map('strtolower', getSuperAdminNamesFromEnv());
    $normalized = strtolower(trim($name));
    if (!in_array($normalized, $allowed, true)) {
        throw new Exception('Invalid super admin');
    }
    // Return normalized (lowercase) value to keep stored values consistent
    return $normalized;
}

// Debug: Log incoming request data
error_log("Request Method: " . $_SERVER['REQUEST_METHOD']);
error_log("POST Data: " . print_r($_POST, true));
error_log("GET Data: " . print_r($_GET, true));

// Handle JSON payload for POST requests
$action = $_POST['action'] ?? $_GET['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($action)) {
    $input = file_get_contents('php://input');
    error_log("Raw Input: " . $input);
    if ($input) {
        $jsonData = json_decode($input, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $action = $jsonData['action'] ?? '';
            $_POST = array_merge($_POST, $jsonData); // Merge JSON data into $_POST
        } else {
            error_log("JSON Decode Error: " . json_last_error_msg());
        }
    }
}

error_log("Action Received: " . $action);

if (empty($action)) {
    error_log("No action provided in request");
    echo json_encode(['success' => false, 'message' => 'No action provided']);
    exit;
}

switch ($action) {
    case 'get_user':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            error_log("Invalid request method for get_user: " . $_SERVER['REQUEST_METHOD']);
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $userID = $_GET['id'] ?? $_SESSION['user_id'];

            if (!$userID) {
                error_log("User ID not provided in get_user request");
                throw new Exception('User ID not provided');
            }

            $user = $userService->getUserById($userID);

            if ($user) {
                if ($userID == ($_SESSION['user_id'] ?? null)) {
                    $_SESSION['user_first_name'] = $user->first_name;
                    $_SESSION['user_last_name'] = $user->last_name;
                    $_SESSION['user_email'] = $user->email;
                    $_SESSION['phone'] = $user->phone;
                    $_SESSION['user_role'] = $user->role;
                    $_SESSION['status'] = $user->status;
                    $_SESSION['profile_picture'] = $user->profile_picture;
                    $_SESSION['last_login'] = $user->last_login;
                    $_SESSION['super'] = $user->super;
                    $_SESSION['vehicle_compliance'] = $user->vehicle_compliance;
                    $_SESSION['super_admin'] = $user->super_admin ?? null;
                }

                echo json_encode([
                    'success' => true,
                    'user' => [
                        'userID' => $user->userID,
                        'first_name' => $user->first_name,
                        'last_name' => $user->last_name,
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'role' => $user->role,
                        'status' => $user->status,
                        'profile_picture' => $user->profile_picture,
                        'last_login' => $user->last_login,
                        'createdAt' => $user->createdAt,
                        'super' => $user->super,
                        'vehicle_compliance' => $user->vehicle_compliance,
                        'super_admin' => $user->super_admin ?? null
                    ]
                ]);
            } else {
                error_log("User not found for ID: $userID");
                throw new Exception('User not found');
            }
        } catch (Exception $e) {
            error_log("Error in get_user: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    case 'add_user':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }
        try {
            $requiredFields = ['first_name', 'last_name', 'email', 'password', 'role'];
            foreach ($requiredFields as $field) {
                if (empty($_POST[$field])) {
                    throw new Exception("Missing required field: $field");
                }
            }

            if ($userService->checkEmailExists($_POST['email'])) {
                throw new Exception('Email already exists');
            }

            $validRoles = ['Admin', 'DirectEmployee', 'SubEmployee', 'Manager', 'Subcontractor', 'Accountant', 'LabourEmployee'];
            if (!in_array($_POST['role'], $validRoles)) {
                throw new Exception('Invalid role');
            }

            $superAdmin = null;
            if (isset($_POST['super_admin'])) {
                $superAdmin = validateSuperAdminOrNull($_POST['super_admin']);
            }

            $userData = [
                'first_name' => $_POST['first_name'],
                'last_name' => $_POST['last_name'],
                'email' => $_POST['email'],
                'password' => password_hash($_POST['password'], PASSWORD_BCRYPT),
                'role' => $_POST['role'],
                'status' => $_POST['status'] ?? 'Active',
                'phone' => $_POST['phone'] ?? null,
                'super' => isset($_POST['super']) ? (int)$_POST['super'] : 0,
                'vehicle_compliance' => isset($_POST['vehicle_compliance']) ? (int)$_POST['vehicle_compliance'] : 0,
                'super_admin' => $superAdmin
            ];

            if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../uploads/avatars/';
                if (!is_dir($uploadDir)) {
                    if (!mkdir($uploadDir, 0755, true)) {
                        throw new Exception('Failed to create upload directory');
                    }
                }

                $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
                $fileType = $_FILES['profile_picture']['type'];
                if (!in_array($fileType, $allowedTypes)) {
                    throw new Exception('Invalid file type. Only JPEG and PNG are allowed.');
                }

                $fileName = uniqid() . '-' . basename($_FILES['profile_picture']['name']);
                $targetFile = $uploadDir . $fileName;

                if (!move_uploaded_file($_FILES['profile_picture']['tmp_name'], $targetFile)) {
                    throw new Exception('Failed to upload profile picture');
                }

                $userData['profile_picture'] = $fileName;
            }

            $userId = $userService->addUser($userData);

            if ($userId) {
                // Handle required certificates assignment
                if (isset($_POST['required_certificates']) && is_array($_POST['required_certificates'])) {
                    $requiredCertificateService->assignRequiredCertificatesToUser($userId, $_POST['required_certificates']);
                }
                echo json_encode([
                    'success' => true,
                    'message' => 'User created successfully',
                    'userId' => $userId
                ]);
            } else {
                throw new Exception('Failed to create user');
            }
        } catch (Exception $e) {
            error_log("Error in add_user: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    case 'update_user':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $userID = $_POST['user_id'] ?? $_SESSION['user_id'];

            if (!$userID) {
                throw new Exception('User ID not provided');
            }

            $currentUser = $userService->getUserById($userID);
            if (!$currentUser) {
                throw new Exception('User not found');
            }

            $userData = [
                'first_name' => $_POST['first_name'] ?? $currentUser->first_name,
                'last_name' => $_POST['last_name'] ?? $currentUser->last_name,
                'email' => $_POST['email'] ?? $currentUser->email,
                'phone' => $_POST['phone'] ?? $currentUser->phone,
                'role' => $_POST['role'] ?? $currentUser->role,
                'status' => $_POST['status'] ?? $currentUser->status,
                'super' => isset($_POST['super']) ? (int)$_POST['super'] : $currentUser->super,
                'vehicle_compliance' => isset($_POST['vehicle_compliance']) ? (int)$_POST['vehicle_compliance'] : $currentUser->vehicle_compliance
            ];

            // Optional super_admin update (only if provided)
            if (array_key_exists('super_admin', $_POST)) {
                $userData['super_admin'] = validateSuperAdminOrNull($_POST['super_admin']);
            }

            if (isset($_POST['delete_picture']) && $_POST['delete_picture'] == '1') {
                $userData['profile_picture'] = null;
                if ($currentUser->profile_picture) {
                    $filePath = '../uploads/avatars/' . $currentUser->profile_picture;
                    if (file_exists($filePath)) {
                        unlink($filePath);
                    }
                }
            }

            if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../uploads/avatars/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $fileName = uniqid() . '-' . basename($_FILES['profile_picture']['name']);
                $targetFile = $uploadDir . $fileName;

                if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $targetFile)) {
                    $userData['profile_picture'] = $fileName;
                    if ($currentUser->profile_picture) {
                        $oldFilePath = '../uploads/avatars/' . $currentUser->profile_picture;
                        if (file_exists($oldFilePath)) {
                            unlink($oldFilePath);
                        }
                    }
                } else {
                    throw new Exception('Failed to upload profile picture');
                }
            }

            if (!empty($_POST['password']) && !empty($_POST['current_password'])) {
                $currentPassword = $_POST['current_password'];
                $newPassword = $_POST['password'];
                $userService->updatePassword($userID, $currentPassword, $newPassword);
            } elseif (!empty($_POST['password']) && empty($_POST['current_password'])) {
                throw new Exception('Current password is required to change password');
            }

            if (!empty($userData['role'])) {
                $validRoles = ['Admin', 'DirectEmployee', 'SubEmployee', 'Manager', 'Subcontractor', 'Accountant', 'LabourEmployee'];
                if (!in_array($userData['role'], $validRoles)) {
                    throw new Exception('Invalid role');
                }
            }

            if (!empty($userData['status'])) {
                $validStatuses = ['Active', 'Inactive'];
                if (!in_array($userData['status'], $validStatuses)) {
                    throw new Exception('Invalid status');
                }
            }

            $userService->updateUser($userID, $userData);

            // Handle required certificates assignment if provided
            if (isset($_POST['required_certificates']) && is_array($_POST['required_certificates'])) {
                $requiredCertificateService->assignRequiredCertificatesToUser($userID, $_POST['required_certificates']);
            }

            if ($userID == ($_SESSION['user_id'] ?? null)) {
                $_SESSION['user_first_name'] = $userData['first_name'];
                $_SESSION['user_last_name'] = $userData['last_name'];
                $_SESSION['user_email'] = $userData['email'];
                $_SESSION['phone'] = $userData['phone'];
                $_SESSION['user_role'] = $userData['role'];
                $_SESSION['status'] = $userData['status'];
                $_SESSION['super'] = $userData['super'];
                if (isset($userData['profile_picture'])) {
                    $_SESSION['profile_picture'] = $userData['profile_picture'];
                }
                if (isset($userData['super_admin'])) {
                    $_SESSION['super_admin'] = $userData['super_admin'];
                }
            }

            echo json_encode([
                'success' => true,
                'message' => 'User updated successfully'
            ]);
        } catch (Exception $e) {
            error_log("Error in update_user: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    case 'toggle_status':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $userId = $_POST['user_id'] ?? '';
            $status = $_POST['status'] ?? '';

            if (!$userId || !$status) {
                throw new Exception('Missing required parameters');
            }

            if (!in_array($status, ['Active', 'Inactive'])) {
                throw new Exception('Invalid status value');
            }

            $userService->setActiveStatus($userId, $status);

            echo json_encode([
                'success' => true,
                'message' => 'User status updated successfully'
            ]);
        } catch (Exception $e) {
            error_log("Error in toggle_status: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    case 'toggle_super':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            error_log("Invalid request method for toggle_super: " . $_SERVER['REQUEST_METHOD']);
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            // Check if the current user is an Admin
            if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'Admin') {
                throw new Exception('Unauthorized: Only Admins can toggle super status');
            }

            $userId = $_POST['user_id'] ?? '';
            $super = isset($_POST['super']) ? (int)$_POST['super'] : 0;

            if (!$userId) {
                throw new Exception('Missing user ID');
            }

            if (!in_array($super, [0, 1])) {
                throw new Exception('Invalid super value');
            }

            $userService->setSuperStatus($userId, $super);

            echo json_encode([
                'success' => true,
                'message' => 'Super status updated successfully'
            ]);
        } catch (Exception $e) {
            error_log("Error in toggle_super: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    case 'get_paginated_users':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 5;
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $search = isset($_GET['search']) ? $_GET['search'] : '';
            $role = isset($_GET['role']) ? trim($_GET['role']) : '';
            $status = isset($_GET['status']) ? trim($_GET['status']) : '';
            $offset = ($page - 1) * $perPage;

            $users = $userService->getPaginatedUsers($perPage, $offset, $search, $role, $status);
            $totalUsers = $userService->getUserCount($search, $role, $status);

            $userList = [];
            foreach ($users as $user) {
                $userList[] = [
                    'userID' => $user->userID,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $user->role,
                    'status' => $user->status,
                    'profile_picture' => $user->profile_picture,
                    'super' => $user->super,
                    'super_admin' => $user->super_admin ?? null
                ];
            }

            echo json_encode([
                'success' => true,
                'users' => $userList,
                'totalUsers' => $totalUsers
            ]);
        } catch (Exception $e) {
            error_log("Error in get_paginated_users: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    case 'get_all_Employees':
        try {
            $users = $userService->getAllDirectAndSubEmployees();
            if (empty($users)) {
                echo json_encode(['success' => true, 'users' => []]);
            } else {
                $userList = [];
                foreach ($users as $user) {
                    $userList[] = [
                        'userID' => $user->userID,
                        'first_name' => $user->first_name,
                        'last_name' => $user->last_name,
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'role' => $user->role,
                        'status' => $user->status,
                        'profile_picture' => $user->profile_picture,
                        'last_login' => $user->last_login,
                        'createdAt' => $user->createdAt,
                        'super' => $user->super
                    ];
                }
                echo json_encode(['success' => true, 'users' => $userList]);
            }
        } catch (Exception $e) {
            error_log("Error in get_all_Employees: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'get_sub_employees':
        try {
            $users = $userService->getSubEmployees();
            if (empty($users)) {
                echo json_encode(['success' => true, 'users' => []]);
            } else {
                $userList = [];
                foreach ($users as $user) {
                    $userList[] = [
                        'userID' => $user->userID,
                        'first_name' => $user->first_name,
                        'last_name' => $user->last_name,
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'role' => $user->role,
                        'status' => $user->status,
                        'profile_picture' => $user->profile_picture,
                        'last_login' => $user->last_login,
                        'createdAt' => $user->createdAt,
                        'super' => $user->super
                    ];
                }
                echo json_encode(['success' => true, 'users' => $userList]);
            }
        } catch (Exception $e) {
            error_log("Error in get_sub_employees: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'reset_password':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $token = $_POST['token'] ?? '';
            $newPassword = $_POST['newPassword'] ?? '';
            $confirmPassword = $_POST['confirmPassword'] ?? '';

            if (!$token || !$newPassword || !$confirmPassword) {
                throw new Exception('Token and passwords are required');
            }

            if ($newPassword !== $confirmPassword) {
                throw new Exception('Passwords do not match');
            }

            if (strlen($newPassword) < 8) {
                throw new Exception('Password must be at least 8 characters long');
            }

            $userId = $userService->validateResetToken($token);
            if (!$userId) {
                throw new Exception('Invalid or expired token');
            }

            if ($userService->resetPassword($userId, $newPassword)) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Password reset successfully'
                ]);
            } else {
                throw new Exception('Failed to reset password');
            }
        } catch (Exception $e) {
            error_log("Error in reset_password: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    // Admin-initiated reset password for another user (no length requirement)
    case 'admin_reset_password':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            // Ensure session exists and current user is an Admin
            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }

            if (empty($_SESSION['user_role']) || $_SESSION['user_role'] !== 'Admin') {
                throw new Exception('Unauthorized: admin privileges required');
            }

            $userId = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
            $newPassword = $_POST['newPassword'] ?? '';
            $confirmPassword = $_POST['confirmPassword'] ?? '';

            if (!$userId || !isset($_POST['newPassword']) || !isset($_POST['confirmPassword'])) {
                throw new Exception('User and password fields are required');
            }

            if ($newPassword !== $confirmPassword) {
                throw new Exception('Passwords do not match');
            }

            // Note: No length or complexity requirements for admin-set passwords per request.
            // Ensure target user exists
            $targetUser = $userService->getUserById($userId);
            if (!$targetUser) {
                throw new Exception('Target user not found');
            }

            // Use existing resetPassword method
            if ($userService->resetPassword($userId, $newPassword)) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Password reset successfully for ' . ($targetUser->email ?? 'the user')
                ]);
            } else {
                throw new Exception('Failed to reset password');
            }
        } catch (Exception $e) {
            error_log("Error in admin_reset_password: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    case 'get_direct_employees':
        try {
            $users = $userService->getDirectEmployees();
            if (empty($users)) {
                echo json_encode(['success' => true, 'users' => []]);
            } else {
                $userList = [];
                foreach ($users as $user) {
                    $userList[] = [
                        'userID' => $user->userID,
                        'first_name' => $user->first_name,
                        'last_name' => $user->last_name,
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'role' => $user->role,
                        'status' => $user->status,
                        'profile_picture' => $user->profile_picture,
                        'last_login' => $user->last_login,
                        'createdAt' => $user->createdAt,
                        'super' => $user->super
                    ];
                }
                echo json_encode(['success' => true, 'users' => $userList]);
            }
        } catch (Exception $e) {
            error_log("Error in get_direct_employees: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'get_labour_employees':
        try {
            $users = $userService->getLabourEmployees();
            if (empty($users)) {
                echo json_encode(['success' => true, 'users' => []]);
            } else {
                $userList = [];
                foreach ($users as $user) {
                    $userList[] = [
                        'userID' => $user->userID,
                        'first_name' => $user->first_name,
                        'last_name' => $user->last_name,
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'role' => $user->role,
                        'status' => $user->status,
                        'profile_picture' => $user->profile_picture,
                        'last_login' => $user->last_login,
                        'createdAt' => $user->createdAt,
                        'super' => $user->super
                    ];
                }
                echo json_encode(['success' => true, 'users' => $userList]);
            }
        } catch (Exception $e) {
            error_log("Error in get_direct_employees: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;
    case 'get_admins':
        try {
            $admins = $userService->getAdmins();
            echo json_encode(['success' => true, 'admins' => $admins]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    default:
        error_log("Invalid action received: " . $action);
        echo json_encode(['success' => false, 'message' => 'Invalid action: ' . htmlspecialchars($action)]);
        break;
}

exit;
?>