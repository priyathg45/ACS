<?php
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Notification.php';
require_once __DIR__ . '/../service/SystemService.php';
require_once __DIR__ . '/../service/UserService.php';
require_once __DIR__ . '/../service/DocumentService.php';
require_once __DIR__ . '/../service/EmailService.php';

class NotificationService
{
    private $db;
    private $systemService;
    private $userService;
    private $documentService;
    private $emailService;

    public function __construct()
    {
        $this->db = new Database();
        $this->systemService = new SystemService();
        $this->userService = new UserService();
        $this->documentService = new DocumentService();
        $this->emailService = new EmailService();
    }

    public function addNotification($userId, $message, $type = 'info', $targetPage = null)
    {
        $this->db->query('INSERT INTO notifications (userID, message, type, targetPage, createdAt) VALUES (:user_id, :message, :type, :target_page, NOW())');
        $this->db->bind(':user_id', $userId);
        $this->db->bind(':message', $message);
        $this->db->bind(':type', $type);
        $this->db->bind(':target_page', $targetPage);

        if ($this->db->execute()) {
            $notificationId = $this->db->lastInsertId();
            $user = $this->userService->getUserById($userId);
            $fullName = $user ? $user->first_name . ' ' . $user->last_name : 'Unknown';
            $this->systemService->logEvent(
                'notifications',
                'CREATE',
                $notificationId,
                $fullName,
                null,
                [
                    'user_id' => $userId,
                    'message' => $message,
                    'type' => $type,
                    'target_page' => $targetPage
                ],
                'Notification added'
            );
            return $notificationId;
        }
        return false;
    }

    public function getUserNotifications($userId, $limit = null, $offset = 0, $search = '')
    {
        $query = 'SELECT notificationID, userID, message, type, targetPage, isRead, createdAt, updatedAt 
                  FROM notifications 
                  WHERE userID = :user_id';
        if (!empty($search)) {
            $query .= ' AND message LIKE :search';
        }
        $query .= ' ORDER BY createdAt DESC';
        if ($limit !== null) {
            $query .= ' LIMIT :limit OFFSET :offset';
        }

        $this->db->query($query);
        $this->db->bind(':user_id', $userId);
        if (!empty($search)) {
            $this->db->bind(':search', '%' . $search . '%');
        }
        if ($limit !== null) {
            $this->db->bind(':limit', $limit, PDO::PARAM_INT);
            $this->db->bind(':offset', $offset, PDO::PARAM_INT);
        }
        return $this->db->resultSet();
    }

    public function markNotificationAsRead($notificationId)
    {
        $this->db->query('UPDATE notifications SET isRead = 1, updatedAt = NOW() WHERE notificationID = :id');
        $this->db->bind(':id', $notificationId);

        if ($this->db->execute()) {
            $notification = $this->getNotificationById($notificationId);
            if ($notification) {
                $user = $this->userService->getUserById($notification->userID);
                $fullName = $user ? $user->first_name . ' ' . $user->last_name : 'Unknown';
                $this->systemService->logEvent(
                    'notifications',
                    'UPDATE',
                    $notificationId,
                    $fullName,
                    ['isRead' => 0],
                    ['isRead' => 1],
                    'Notification marked as read'
                );
            }
            return true;
        }
        return false;
    }

    public function getUnreadNotificationCount($userId)
    {
        $this->db->query('SELECT COUNT(*) as unread FROM notifications WHERE userID = :user_id AND isRead = 0');
        $this->db->bind(':user_id', $userId);
        $this->db->execute();
        $row = $this->db->single();
        return $row->unread;
    }

    public function getNotificationCount($userId, $search = '')
    {
        $query = 'SELECT COUNT(*) as total FROM notifications WHERE userID = :user_id';
        if (!empty($search)) {
            $query .= ' AND message LIKE :search';
        }
        $this->db->query($query);
        $this->db->bind(':user_id', $userId);
        if (!empty($search)) {
            $this->db->bind(':search', '%' . $search . '%');
        }
        $this->db->execute();
        $row = $this->db->single();
        return $row->total;
    }

    private function getNotificationById($notificationId)
    {
        $this->db->query('SELECT * FROM notifications WHERE notificationID = :id');
        $this->db->bind(':id', $notificationId);
        return $this->db->single();
    }

    public function checkExpiringCertificates()
    {
        // Calculate date 2 weeks from now
        $twoWeeksFromNow = date('Y-m-d', strtotime('+2 weeks'));
        $today = date('Y-m-d');

        // Query renewable certificates expiring within 2 weeks
        $this->db->query("
            SELECT c.certificateID, c.userID, c.name, c.expiryDate
            FROM certificates c
            WHERE c.certificateType = 'Renewable'
            AND c.expiryDate BETWEEN :today AND :twoWeeksFromNow
        ");
        $this->db->bind(':today', $today);
        $this->db->bind(':twoWeeksFromNow', $twoWeeksFromNow);
        $certificates = $this->db->resultSet();

        $notificationsCreated = 0;

        foreach ($certificates as $certificate) {
            $userId = $certificate->userID;
            $certificateName = $certificate->name;
            $certificateId = $certificate->certificateID;
            $expiryDate = $certificate->expiryDate;

            // Check if a notification for this certificate already exists
            $this->db->query("
                SELECT COUNT(*) as count
                FROM notifications
                WHERE userID = :userId
                AND message LIKE :message
                AND createdAt >= :recentDate
            ");
            $this->db->bind(':userId', $userId);
            $this->db->bind(':message', "%Certificate '$certificateName' is expiring on $expiryDate%");
            $this->db->bind(':recentDate', date('Y-m-d', strtotime('-1 day')));
            $row = $this->db->single();

            if ($row->count == 0) {
                // Create notification
                $message = "Certificate '$certificateName' is expiring on $expiryDate. Please renew it.";
                $type = 'warning';
                $targetPage = "certificates.php?certificateID=$certificateId";

                $notificationId = $this->addNotification($userId, $message, $type, $targetPage);
                if ($notificationId) {
                    $notificationsCreated++;
                    $user = $this->userService->getUserById($userId);
                    $fullName = $user ? $user->first_name . ' ' . $user->last_name : 'Unknown';
                    $this->systemService->logEvent(
                        'certificates',
                        'CHECK',
                        $certificateId,
                        $fullName,
                        null,
                        [
                            'notification_id' => $notificationId,
                            'certificate_name' => $certificateName,
                            'expiry_date' => $expiryDate
                        ],
                        'Notification created for expiring certificate'
                    );
                }
            }
        }

        return $notificationsCreated;
    }
     public function checkExpiringRequiredCertificates()
    {
        // Calculate date 2 weeks from now
        $twoWeeksFromNow = date('Y-m-d', strtotime('+2 weeks'));
        $today = date('Y-m-d');

       // Query required certificate uploads that are expired or expiring within 2 weeks
        $this->db->query("
            SELECT 
                urcu.uploadID, 
                urcu.userID, 
                urcu.requiredCertificateID, 
                urcu.expiryDate,
                rc.name as certificateName
            FROM user_required_certificate_uploads urcu
            INNER JOIN required_certificates rc ON urcu.requiredCertificateID = rc.requiredCertificateID
            WHERE urcu.expiryDate IS NOT NULL 
           AND urcu.expiryDate <= :twoWeeksFromNow
            AND rc.isActive = 1
        ");
        
        $this->db->bind(':twoWeeksFromNow', $twoWeeksFromNow);
        $certificates = $this->db->resultSet();

        $notificationsCreated = 0;

        foreach ($certificates as $certificate) {
            $userId = $certificate->userID;
            $certificateName = $certificate->certificateName;
            $uploadId = $certificate->uploadID;
            $expiryDate = $certificate->expiryDate;
            $isExpired = $expiryDate < $today;

            // Check if a notification for this required certificate already exists
            $this->db->query("
                SELECT COUNT(*) as count
                FROM notifications
                WHERE userID = :userId
                AND message LIKE :message
                AND createdAt >= :recentDate
            ");
            $this->db->bind(':userId', $userId);
           if ($isExpired) {
                $this->db->bind(':message', "%Required Certificate '$certificateName' expired on $expiryDate%");
            } else {
                $this->db->bind(':message', "%Required Certificate '$certificateName' is expiring on $expiryDate%");
            }
            $this->db->bind(':recentDate', date('Y-m-d', strtotime('-1 day')));
            $row = $this->db->single();

            if ($row->count == 0) {
                // Create notification
                if ($isExpired) {
                    $message = "Required Certificate '$certificateName' expired on $expiryDate. Please upload a renewed certificate.";
                    $type = 'error';
                } else {
                    $message = "Required Certificate '$certificateName' is expiring on $expiryDate. Please upload a renewed certificate.";
                    $type = 'warning';
                }
                $targetPage = "certificates.php";

                $notificationId = $this->addNotification($userId, $message, $type, $targetPage);
                if ($notificationId) {
                    $notificationsCreated++;
                    $user = $this->userService->getUserById($userId);
                    $fullName = $user ? $user->first_name . ' ' . $user->last_name : 'Unknown';
                    $this->systemService->logEvent(
                        'user_required_certificate_uploads',
                        'CHECK',
                        $uploadId,
                        $fullName,
                        null,
                        [
                            'notification_id' => $notificationId,
                            'certificate_name' => $certificateName,
                            'expiry_date' => $expiryDate,
                          'required_certificate_id' => $certificate->requiredCertificateID,
                            'is_expired' => $isExpired
                        ],
                        $isExpired ? 'Notification created for expired required certificate' : 'Notification created for expiring required certificate'
                    );
                }
            }
        }

        return $notificationsCreated;
    }

    public function checkExpiredDocuments()
    {
        $today = date('Y-m-d');

        // Query documents that are expired
        $this->db->query("
             SELECT d.documentID, d.userID, d.expiry_date
            FROM user_documents d
            JOIN users u ON d.userID = u.userID
            WHERE d.expiry_date <= :today
            AND d.is_visible = 1
            AND u.vehicle_compliance = 1
        ");
        $this->db->bind(':today', $today);
        $documents = $this->db->resultSet();

        $notificationsCreated = 0;

        foreach ($documents as $document) {
            $userId = $document->userID;
            $documentId = $document->documentID;
            $expiryDate = $document->expiry_date;

          
          
                // Create notification
                $message = "Your documents expired on $expiryDate. Please upload updated documents.";
                $type = 'warning';
                $targetPage = "monthlyVerification.php";

                $notificationId = $this->addNotification($userId, $message, $type, $targetPage);
                if ($notificationId) {
                    $notificationsCreated++;
                    $user = $this->userService->getUserById($userId);
                    $fullName = $user ? $user->first_name . ' ' . $user->last_name : 'Unknown';
                    $this->systemService->logEvent(
                        'user_documents',
                        'CHECK',
                        $documentId,
                        $fullName,
                        null,
                        [
                            'notification_id' => $notificationId,
                            'expiry_date' => $expiryDate
                        ],
                        'Notification created for expired document'
                    );
                    if ($user && !empty($user->email)) {
                        $this->emailService->sendDocumentExpiryNotification(
                            $user->email,
                            $fullName,
                            $expiryDate
                        );
                    }
              
            }
        }

        return $notificationsCreated;
    }

   public function checkMissingDocuments()
{
    $users = $this->documentService->getUsersWithoutCurrentMonthDocuments();
    $notificationsCreated = 0;
    $today = date('Y-m-d');

    foreach ($users as $user) {
        $userId = $user->userID;

        // Check if a notification for missing documents already exists for today
        $this->db->query("
            SELECT COUNT(*) as count
            FROM notifications
            WHERE userID = :userId
            AND message LIKE :message
            AND DATE(createdAt) = :today
        ");
        $this->db->bind(':userId', $userId);
        $this->db->bind(':message', "%Please upload all required documents for this month%");
        $this->db->bind(':today', $today);
        $row = $this->db->single();

        if ($row->count == 0) {
            // Create notification
            $message = "Please upload all required documents for this month";
            $type = 'warning';
            $targetPage = "monthlyVerification.php";

            $notificationId = $this->addNotification($userId, $message, $type, $targetPage);
            if ($notificationId) {
                $notificationsCreated++;
                $user = $this->userService->getUserById($userId);
                $fullName = $user ? $user->first_name . ' ' . $user->last_name : 'Unknown';
                $this->systemService->logEvent(
                    'user_documents',
                    'CHECK',
                    $notificationId, // Use notificationId as RecordID
                    $fullName,
                    null,
                    [
                        'notification_id' => $notificationId,
                        'message' => $message
                    ],
                    'Notification created for missing documents'
                );
            }
        }
    }

    return $notificationsCreated;
}

public function addTimesheetStatusNotification($userId, $weekStart, $status, $rejectionReason = null)
    {
        $message = '';
        $type = 'info';
        $targetPage = "timesheet.php";

        if ($status === 'Approved') {
            $message = "Your timesheet for the week starting $weekStart has been approved.";
            $type = 'success';
        } elseif ($status === 'Rejected') {
            $message = "Your timesheet for the week starting $weekStart has been rejected. Reason: " . ($rejectionReason ?: 'No reason provided.');
            $type = 'error';
        }

        if ($message) {
            $this->db->query('INSERT INTO notifications (userID, message, type, targetPage, createdAt) VALUES (:user_id, :message, :type, :target_page, NOW())');
            $this->db->bind(':user_id', $userId);
            $this->db->bind(':message', $message);
            $this->db->bind(':type', $type);
            $this->db->bind(':target_page', $targetPage);

            if ($this->db->execute()) {
                $notificationId = $this->db->lastInsertId();
                $user = $this->userService->getUserById($userId);
                $fullName = $user ? $user->first_name . ' ' . $user->last_name : 'Unknown';
                $this->systemService->logEvent(
                    'notifications',
                    'CREATE',
                    $notificationId,
                    $fullName,
                    null,
                    [
                        'user_id' => $userId,
                        'message' => $message,
                        'type' => $type,
                        'target_page' => $targetPage,
                        'week_start' => $weekStart,
                        'status' => $status,
                        'rejection_reason' => $rejectionReason
                    ],
                    'Timesheet status notification added'
                );
                return $notificationId;
            }
        }
        return false;
    }
}
