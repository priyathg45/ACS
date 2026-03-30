<?php
ob_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start(); // Ensure session is started to access user data


require_once '../classes/System.php'; // Ensure this is correct for your setup
require_once '../service/UserService.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email format']);
        exit;
    }

    $userService = new UserService();
    try {
        $user = $userService->login($email, $password);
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
ob_end_clean();
        echo json_encode([
            'status' => 'success',
            'message' => 'Login successful',
            'role' => $user->role
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email or password']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
exit;