<?php
session_start();
require_once __DIR__ . '/../service/NotificationService.php';
require_once __DIR__ . '/../classes/Notification.php';
header('Content-Type: application/json');

$notificationService = new NotificationService();

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'get_user_notifications':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $userId = $_SESSION['user_id'] ?? '';
            if (!$userId) {
                throw new Exception('User ID not provided');
            }

            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : null;
            $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
            $search = isset($_GET['search']) ? $_GET['search'] : '';

            $notifications = $notificationService->getUserNotifications($userId, $limit, $offset, $search);
            $notificationList = [];

            foreach ($notifications as $notification) {
                $notificationList[] = [
                    'notificationID' => $notification->notificationID,
                    'userID' => $notification->userID,
                    'message' => $notification->message,
                    'type' => $notification->type,
                    'targetPage' => $notification->targetPage,
                    'isRead' => $notification->isRead,
                    'createdAt' => $notification->createdAt,
                    'updatedAt' => $notification->updatedAt
                ];
            }

            echo json_encode([
                'success' => true,
                'notifications' => $notificationList
            ]);
        } catch (Exception $e) {
            error_log("Error in get_user_notifications: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    case 'mark_notification_read':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $notificationId = $_POST['notification_id'] ?? '';
            if (!$notificationId) {
                throw new Exception('Notification ID not provided');
            }

            if ($notificationService->markNotificationAsRead($notificationId)) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Notification marked as read'
                ]);
            } else {
                throw new Exception('Failed to mark notification as read');
            }
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

        case 'check_expiring_required_certificates':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $notificationsCreated = $notificationService->checkExpiringRequiredCertificates();
            echo json_encode([
                'success' => true,
                'message' => "$notificationsCreated notification(s) created for expiring required certificates."
            ]);
        } catch (Exception $e) {
            error_log("Error in check_expiring_required_certificates: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;


    case 'get_notification_count':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $userId = $_SESSION['user_id'] ?? '';
            if (!$userId) {
                throw new Exception('User ID not provided');
            }

            $search = isset($_GET['search']) ? $_GET['search'] : '';
            $count = $notificationService->getNotificationCount($userId, $search);

            echo json_encode([
                'success' => true,
                'count' => $count
            ]);
        } catch (Exception $e) {
            error_log("Error in get_notification_count: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    case 'get_unread_notification_count':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $userId = $_SESSION['user_id'] ?? '';
            if (!$userId) {
                throw new Exception('User ID not provided');
            }

            $count = $notificationService->getUnreadNotificationCount($userId);

            echo json_encode([
                'success' => true,
                'unread_count' => $count
            ]);
        } catch (Exception $e) {
            error_log("Error in get_unread_notification_count: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    case 'check_expiring_certificates':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $notificationsCreated = $notificationService->checkExpiringCertificates();
            echo json_encode([
                'success' => true,
                'message' => "$notificationsCreated notification(s) created for expiring certificates."
            ]);
        } catch (Exception $e) {
            error_log("Error in check_expiring_certificates: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    case 'check_expired_documents':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $notificationsCreated = $notificationService->checkExpiredDocuments();
            echo json_encode([
                'success' => true,
                'message' => "$notificationsCreated notification(s) created for expired documents."
            ]);
        } catch (Exception $e) {
            error_log("Error in check_expired_documents: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    case 'check_missing_documents':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $notificationsCreated = $notificationService->checkMissingDocuments();
            echo json_encode([
                'success' => true,
                'message' => "$notificationsCreated notification(s) created for missing documents."
            ]);
        } catch (Exception $e) {
            error_log("Error in check_missing_documents: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

exit;