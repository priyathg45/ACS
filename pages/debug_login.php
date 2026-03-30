<?php
ob_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();

require_once '../classes/System.php';
require_once '../service/UserService.php';

header('Content-Type: application/json');

// Check if debug mode is enabled
function isDebugModeEnabled(): bool {
    $debugMode = getenv('DEBUG_MODE');
    if ($debugMode === false && isset($_ENV['DEBUG_MODE'])) {
        $debugMode = $_ENV['DEBUG_MODE'];
    }
    
    if ($debugMode === false || $debugMode === null || $debugMode === '') {
        // Fallback: parse .env directly
        $envPath = realpath(__DIR__ . '/../.env');
        if ($envPath && is_readable($envPath)) {
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (str_starts_with(trim($line), '#')) continue;
                $pos = strpos($line, '=');
                if ($pos === false) continue;
                $k = trim(substr($line, 0, $pos));
                $v = trim(substr($line, $pos + 1));
                $v = trim($v, "\"'");
                if ($k === 'DEBUG_MODE') {
                    $debugMode = $v;
                    break;
                }
            }
        }
    }
    
    return strtolower(trim($debugMode)) === 'true';
}

// Check if user is admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'Admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit;
}

// Check if debug mode is enabled
if (!isDebugModeEnabled()) {
    echo json_encode(['status' => 'error', 'message' => 'Debug mode is not enabled']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = filter_var($_POST['user_id'], FILTER_VALIDATE_INT);
    
    if (!$userId) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid user ID']);
        exit;
    }
    
    $userService = new UserService();
    try {
        $user = $userService->debugLogin($userId);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Login failed: ' . $e->getMessage()]);
        exit;
    }
    
    if ($user) {
        session_regenerate_id(true);
        $_SESSION['user_first_name'] = $user->first_name;
        $_SESSION['user_last_name'] = $user->last_name;
        $_SESSION['user_id'] = $user->userID;
        $_SESSION['user_email'] = $user->email;
        $_SESSION['user_role'] = $user->role;
        $_SESSION['status'] = $user->status;
        $_SESSION['last_login'] = $user->last_login;
        $_SESSION['profile_picture'] = $user->profile_picture;
        $_SESSION['phone'] = $user->phone;
        $_SESSION['super'] = $user->super;
        $_SESSION['vehicle_compliance'] = $user->vehicle_compliance;
        $_SESSION['super_admin'] = $user->super_admin ?? null;
        
        ob_end_clean();
        echo json_encode([
            'status' => 'success',
            'message' => 'Debug login successful',
            'role' => $user->role
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'User not found or inactive']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
exit;
