<?php
session_start();
require_once __DIR__ . '/../service/EmailService.php';
require_once __DIR__ . '/../service/UserService.php';
header('Content-Type: application/json');

$emailService = new EmailService();
$userService = new UserService();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

function sendJson($success, $message, $data = []) {
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}

switch ($action) {
    case 'send_test_email':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendJson(false, 'Invalid request method');
        }

        $toEmail = trim($_POST['to_email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $body = trim($_POST['body'] ?? '');

        if (!$toEmail || !$subject || !$body) {
            sendJson(false, 'Missing required fields');
        }

        $email = new Email();
        $email->setToEmail($toEmail);
        $email->setSubject($subject);
        $email->setBody($body);

        $result = $emailService->sendEmail($email);
        sendJson($result['success'], $result['message']);
        break;

    case 'send_reset_link':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendJson(false, 'Invalid request method');
        }

        $email = trim($_POST['email'] ?? '');

        if (!$email) {
            sendJson(false, 'Email is required');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            sendJson(false, 'Invalid email format');
        }

        $user = $userService->getUserByEmail($email);
        if (!$user) {
            sendJson(false, 'Email not found in our records');
        }

        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $resetLink = "http://localhost/TSS1/TSS/pages/reset_password.php?token=$token";

        if ($userService->insertPasswordResetToken($user->userID, $token, $expiresAt)) {
            $fullName = $user->first_name . ' ' . $user->last_name;
            $result = $emailService->sendPasswordResetEmail($email, $resetLink, $fullName);
            sendJson($result['success'], $result['message']);
        } else {
            sendJson(false, 'Failed to generate reset token');
        }
        break;

    default:
        sendJson(false, 'Invalid action');
}
?>