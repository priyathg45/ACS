<?php
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/RequiredCertificate.php';
require_once __DIR__ . '/../service/SystemService.php';
require_once __DIR__ . '/../service/UserService.php';

class RequiredCertificateService
{
    private $db;
    public SystemService $systemService;
    private UserService $userService;

    public function __construct()
    {
        $this->db = new Database();
        $this->systemService = new SystemService();
        $this->userService = new UserService();
    }

    // Get all required certificates
    public function getAllRequiredCertificates()
    {
        $this->db->query('SELECT * FROM required_certificates WHERE isActive = 1 ORDER BY name');
        return $this->db->resultSet();
    }

    // Get required certificates for a specific user
    public function getUserRequiredCertificates($userID)
    {
        $this->db->query('
            SELECT rc.*, urc.assignedAt 
            FROM required_certificates rc
            INNER JOIN user_required_certificates urc ON rc.requiredCertificateID = urc.requiredCertificateID
            WHERE urc.userID = :userID AND rc.isActive = 1
            ORDER BY rc.name
        ');
        $this->db->bind(':userID', $userID);
        return $this->db->resultSet();
    }

    // Get user uploads for required certificates
    public function getUserRequiredCertificateUploads($userID)
    {
        $this->db->query('
            SELECT urcu.*, rc.name as certificateName
            FROM user_required_certificate_uploads urcu
            INNER JOIN required_certificates rc ON urcu.requiredCertificateID = rc.requiredCertificateID
            WHERE urcu.userID = :userID
            ORDER BY rc.name
        ');
        $this->db->bind(':userID', $userID);
        return $this->db->resultSet();
    }

    // Get required certificates with upload status for a user
    public function getUserRequiredCertificatesWithStatus($userID)
    {
        $this->db->query('
            SELECT 
                rc.*,
                urc.assignedAt,
                urcu.uploadID,
                urcu.issueDate,
                urcu.expiryDate,
                urcu.certificateImage,
                urcu.certificateImageBack,
                urcu.uploadedAt,
                urcu.updatedAt,
                CASE WHEN urcu.uploadID IS NOT NULL THEN 1 ELSE 0 END as hasUpload
            FROM required_certificates rc
            INNER JOIN user_required_certificates urc ON rc.requiredCertificateID = urc.requiredCertificateID
            LEFT JOIN user_required_certificate_uploads urcu ON rc.requiredCertificateID = urcu.requiredCertificateID AND urcu.userID = :userID
            WHERE urc.userID = :userID AND rc.isActive = 1
            ORDER BY rc.name
        ');
        $this->db->bind(':userID', $userID);
        return $this->db->resultSet();
    }

    // Assign required certificates to a user
    public function assignRequiredCertificatesToUser($userID, $requiredCertificateIDs)
    {
        try {
            // Remove existing assignments for this user
            $this->db->query('DELETE FROM user_required_certificates WHERE userID = :userID');
            $this->db->bind(':userID', $userID);
            $this->db->execute();

            // Add new assignments
            if (!empty($requiredCertificateIDs)) {
                foreach ($requiredCertificateIDs as $certID) {
                    $this->db->query('
                        INSERT INTO user_required_certificates (userID, requiredCertificateID) 
                        VALUES (:userID, :requiredCertificateID)
                    ');
                    $this->db->bind(':userID', $userID);
                    $this->db->bind(':requiredCertificateID', $certID);
                    $this->db->execute();
                }
            }

            // Log the action
            $user = $this->userService->getUserById($userID);
            $fullName = $user ? $user->first_name . ' ' . $user->last_name : 'Unknown';

            $this->systemService->logEvent(
                'user_required_certificates',
                'ASSIGN',
                $userID,
                $fullName,
                null,
                [
                    'userID' => $userID,
                    'requiredCertificateIDs' => $requiredCertificateIDs
                ],
                'Required certificates assigned to user'
            );

            return true;
        } catch (Exception $e) {
            error_log('Error assigning required certificates: ' . $e->getMessage());
            return false;
        }
    }

    // Upload a required certificate for a user
    public function uploadRequiredCertificate(UserRequiredCertificateUpload $upload)
    {
        try {
            // Check if upload already exists for this user and certificate
            $this->db->query('
                SELECT uploadID FROM user_required_certificate_uploads 
                WHERE userID = :userID AND requiredCertificateID = :requiredCertificateID
            ');
            $this->db->bind(':userID', $upload->getUserID());
            $this->db->bind(':requiredCertificateID', $upload->getRequiredCertificateID());
            $existing = $this->db->single();

            if ($existing) {
                // Update existing upload
                $this->db->query('
                    UPDATE user_required_certificate_uploads 
                    SET issueDate = :issueDate, expiryDate = :expiryDate, certificateImage = :certificateImage, certificateImageBack = :certificateImageBack
                    WHERE uploadID = :uploadID
                ');
                $this->db->bind(':issueDate', $upload->getIssueDate());
                $this->db->bind(':expiryDate', $upload->getExpiryDate());
                $this->db->bind(':certificateImage', $upload->getCertificateImage());
                 $this->db->bind(':certificateImageBack', $upload->getCertificateImageBack());
                $this->db->bind(':uploadID', $existing->uploadID);

                $result = $this->db->execute();
                $uploadID = $existing->uploadID;
                $action = 'UPDATE';
            } else {
                // Create new upload
                $this->db->query('
                    INSERT INTO user_required_certificate_uploads 
                     (userID, requiredCertificateID, issueDate, expiryDate, certificateImage, certificateImageBack) 
                    VALUES (:userID, :requiredCertificateID, :issueDate, :expiryDate, :certificateImage, :certificateImageBack)
                ');
                $this->db->bind(':userID', $upload->getUserID());
                $this->db->bind(':requiredCertificateID', $upload->getRequiredCertificateID());
                $this->db->bind(':issueDate', $upload->getIssueDate());
                $this->db->bind(':expiryDate', $upload->getExpiryDate());
                $this->db->bind(':certificateImage', $upload->getCertificateImage());
                  $this->db->bind(':certificateImageBack', $upload->getCertificateImageBack());

                $result = $this->db->execute();
                $uploadID = $this->db->lastInsertId();
                $action = 'CREATE';
            }

            if ($result) {
                // Log the action
                $user = $this->userService->getUserById($upload->getUserID());
                $fullName = $user ? $user->first_name . ' ' . $user->last_name : 'Unknown';

                $this->systemService->logEvent(
                    'user_required_certificate_uploads',
                    $action,
                    $uploadID,
                    $fullName,
                    null,
                    [
                        'userID' => $upload->getUserID(),
                        'requiredCertificateID' => $upload->getRequiredCertificateID(),
                        'issueDate' => $upload->getIssueDate(),
                        'expiryDate' => $upload->getExpiryDate(),
                         'certificateImage' => $upload->getCertificateImage(),
                        'certificateImageBack' => $upload->getCertificateImageBack()
                    ],
                    'Required certificate uploaded'
                );
                return $uploadID;
            }

            return false;
        } catch (Exception $e) {
            error_log('Error uploading required certificate: ' . $e->getMessage());
            return false;
        }
    }

    // Delete a required certificate upload
    public function deleteRequiredCertificateUpload($uploadID)
    {
        try {
            // Get the upload details before deleting
            $this->db->query('SELECT * FROM user_required_certificate_uploads WHERE uploadID = :uploadID');
            $this->db->bind(':uploadID', $uploadID);
            $upload = $this->db->single();

            if (!$upload) {
                return false;
            }

            // Delete the upload record
            $this->db->query('DELETE FROM user_required_certificate_uploads WHERE uploadID = :uploadID');
            $this->db->bind(':uploadID', $uploadID);

            if ($this->db->execute()) {
                // Log the action
                $user = $this->userService->getUserById($upload->userID);
                $fullName = $user ? $user->first_name . ' ' . $user->last_name : 'Unknown';

                $this->systemService->logEvent(
                    'user_required_certificate_uploads',
                    'DELETE',
                    $uploadID,
                    $fullName,
                    [
                        'userID' => $upload->userID,
                        'requiredCertificateID' => $upload->requiredCertificateID,
                        'certificateImage' => $upload->certificateImage
                    ],
                    null,
                    'Required certificate upload deleted'
                );
                return true;
            }

            return false;
        } catch (Exception $e) {
            error_log('Error deleting required certificate upload: ' . $e->getMessage());
            return false;
        }
    }
}