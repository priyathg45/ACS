<?php
session_start();
date_default_timezone_set('Australia/Sydney');
header('Content-Type: application/json');
require_once '../vendor/autoload.php';
require_once '../classes/Database.php';
require_once '../service/ChatService.php';

use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

try {
    $chatService = new ChatService();
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    $userID = $_SESSION['user_id'] ?? null;

    if (!$userID && in_array($action, ['sendMessage', 'markAsRead', 'markAllAsRead', 'getChatGroups', 'checkNewMessagesForAllGroups', 'removeChatMember', 'getMessageReaders'])) {
        throw new Exception('User not authenticated.');
    }

    switch ($action) {
        case 'getMessages':
            $jobID = $_GET['jobID'] ?? 0;
            if (!$jobID) {
                throw new Exception('Job ID is required');
            }
            if ($_SESSION['user_role'] !== 'Admin' && !$chatService->checkChatGroupMembership($jobID, $userID)) {
                throw new Exception('User not authorized to access this chat.');
            }
            $messages = $chatService->getMessages($jobID);
            echo json_encode($messages);
            break;

        case 'getMessageReaders':
            $messageID = $_POST['messageID'] ?? null;
            $senderID = $_POST['senderID'] ?? null;
            if (!$messageID || !$senderID) {
                throw new Exception('Message ID and sender ID are required');
            }
            $readers = $chatService->getMessageReaders($messageID, $senderID);
            echo json_encode(['success' => true, 'readers' => $readers]);
            break;

        case 'sendMessage':
            $jobID = $_POST['jobID'] ?? null;
            $content = $_POST['content'] ?? '';
            $location = $_POST['location'] ?? null;
            $replyToMessageID = $_POST['replyToMessageID'] ?? null;
            $imageUrl = null;

            if (!$jobID) {
                throw new Exception('Job ID is required');
            }
            if ($_SESSION['user_role'] !== 'Admin' && !$chatService->checkChatGroupMembership($jobID, $userID)) {
                throw new Exception('User not authorized to send messages in this chat.');
            }

            if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/../Uploads/chat_images/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $fileName = uniqid() . '-' . basename($_FILES['image']['name']);
                $uploadFile = $uploadDir . $fileName;

                $imageFileType = strtolower(pathinfo($uploadFile, PATHINFO_EXTENSION));
                $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
                if (!in_array($imageFileType, $allowedTypes)) {
                    throw new Exception('Invalid file type. Only JPG, JPEG, PNG, & GIF files are allowed.');
                }

                if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadFile)) {
                    $imageUrl = 'Uploads/chat_images/' . $fileName;
                } else {
                    throw new Exception('Failed to upload image.');
                }
            }

            if (empty($content) && is_null($imageUrl) && is_null($location)) {
                throw new Exception('Message content, an image, or a location is required');
            }

            $success = $chatService->sendMessage($jobID, $content, $userID, $imageUrl, $location, $replyToMessageID);
            if ($success) {
                echo json_encode(['success' => true]);
            } else {
                throw new Exception('Failed to send message.');
            }
            break;

        case 'markAsRead':
            $messageID = $_POST['messageID'] ?? null;
            if (!$messageID) {
                throw new Exception('Message ID is required');
            }
            $success = $chatService->markMessageAsRead($messageID, $userID);
            echo json_encode(['success' => $success]);
            break;

        case 'markAllAsRead':
            $jobID = $_POST['jobID'] ?? null;
            if (!$jobID) {
                throw new Exception('Job ID is required');
            }
            if ($_SESSION['user_role'] !== 'Admin' && !$chatService->checkChatGroupMembership($jobID, $userID)) {
                throw new Exception('User not authorized to mark messages as read in this chat.');
            }
            $success = $chatService->markAllMessagesAsRead($jobID, $userID);
            echo json_encode(['success' => $success]);
            break;

        case 'checkNewMessages':
            $jobID = $_GET['jobID'] ?? null;
            if (!$jobID) {
                throw new Exception('Job ID is required');
            }
            if ($_SESSION['user_role'] !== 'Admin' && !$chatService->checkChatGroupMembership($jobID, $userID)) {
                throw new Exception('User not authorized to check new messages in this chat.');
            }
            $hasNewMessages = $chatService->checkNewMessages($jobID, $userID);
            echo json_encode(['hasNewMessages' => $hasNewMessages]);
            break;

        case 'checkNewMessagesForAllGroups':
            $result = $chatService->checkNewMessagesForAllGroups($userID);
            echo json_encode($result);
            break;

        case 'getChatGroups':
            if (!$userID) {
                throw new Exception('User not authenticated.');
            }
            $groups = $chatService->getUserChatGroups($userID);
            echo json_encode($groups);
            break;

        case 'getAllChatGroups':
            $groups = $chatService->getAllChatGroups($userID);
            echo json_encode($groups);
            break;

        case 'getParticipants':
            $jobID = $_GET['jobID'] ?? 0;
            if (!$jobID) {
                throw new Exception('Job ID is required to get participants.');
            }
            if ($_SESSION['user_role'] !== 'Admin' && !$chatService->checkChatGroupMembership($jobID, $userID)) {
                throw new Exception('User not authorized to view participants in this chat.');
            }
            $participants = $chatService->getChatGroupParticipants($jobID);
            echo json_encode(['success' => true, 'participants' => $participants]);
            break;

        case 'removeChatMember':
            $jobID = $_POST['jobID'] ?? null;
            $targetUserID = $_POST['targetUserID'] ?? null;
            if ($_SESSION['user_role'] !== 'Admin') {
                throw new Exception('Only admins can remove users from chat groups.');
            }
            if (!$jobID || !$targetUserID) {
                throw new Exception('Job ID and target user ID are required.');
            }
            $this->db->query("SELECT groupID FROM chatgroups WHERE jobID = :jobID");
            $this->db->bind(':jobID', $jobID);
            $result = $this->db->single();
            if (!$result) {
                throw new Exception('Chat group not found for jobID ' . $jobID);
            }
            $groupID = $result->groupID;
            $success = $chatService->removeChatMember($groupID, $targetUserID);
            echo json_encode(['success' => $success]);
            break;

        default:
            error_log("chat_operations.php: Invalid action received: '$action'");
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (Exception $e) {
    error_log("chat_operations.php: Error - " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>