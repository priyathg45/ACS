<?php
ob_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();

require_once '../classes/System.php';
require_once '../classes/DebugUtil.php';
require_once '../service/UserService.php';

header('Content-Type: application/json');

// Check if debug mode is enabled
if (!DebugUtil::isDebugModeEnabled()) {
    echo json_encode(['status' => 'error', 'message' => 'Debug mode is not enabled']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email format']);
        exit;
    }

    $userService = new UserService();
    try {
        $user = $userService->debugLoginByEmail($email);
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
            'message' => 'Debug login successful (no password required)',
            'role' => $user->role
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'User not found or inactive']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
exit;
