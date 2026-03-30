<?php
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/SafetySheet.php';
require_once __DIR__ . '/../service/SystemService.php';
require_once __DIR__ . '/../service/UserService.php';

class SafetySheetService {
    private $db;
    private $systemService;
    private $userService;

    public function __construct() {
        $this->db = new Database();
        $this->systemService = new SystemService();
        $this->userService = new UserService();
    }

    public function uploadSafetySheet($safetySheet) {
        try {
            $this->db->query(
                "INSERT INTO safety_sheets (jobID, userID, fileName, filePath, uploadDate) 
                 VALUES (:jobID, :userID, :fileName, :filePath, NOW())"
            );
            $this->db->bind(':jobID', $safetySheet->getJobID());
            $this->db->bind(':userID', $safetySheet->getUserID());
            $this->db->bind(':fileName', $safetySheet->getFileName());
            $this->db->bind(':filePath', $safetySheet->getFilePath());

            if ($this->db->execute()) {
                $safetySheetId = $this->db->lastInsertId();
                $user = $this->userService->getUserById($safetySheet->getUserID());
                $fullName = $user ? $user->first_name . ' ' . $user->last_name : 'Unknown';
                $this->systemService->logEvent(
                    'safety_sheets',
                    'CREATE',
                    $safetySheetId,
                    $fullName,
                    null,
                    [
                        'jobID' => $safetySheet->getJobID(),
                        'userID' => $safetySheet->getUserID(),
                        'fileName' => $safetySheet->getFileName(),
                        'filePath' => $safetySheet->getFilePath()
                    ],
                    'Safety sheet uploaded'
                );
                return true;
            }
            return false;
        } catch (Exception $e) {
            error_log("SafetySheetService: Error uploading safety sheet - " . $e->getMessage());
            return false;
        }
    }

    public function getSafetySheets($jobID, $userID) {
        try {
            $query = "SELECT ss.*, CONCAT(u.first_name, ' ', u.last_name) as userName 
                     FROM safety_sheets ss 
                     LEFT JOIN users u ON ss.userID = u.userID 
                     WHERE ss.jobID = :jobID";
            
            if ($userID != 0) {
                $query .= " AND ss.userID = :userID";
            }
            
            $this->db->query($query);
            $this->db->bind(':jobID', $jobID);
            if ($userID != 0) {
                $this->db->bind(':userID', $userID);
            }
            
            return $this->db->resultSet();
        } catch (Exception $e) {
            error_log("SafetySheetService: Error fetching safety sheets - " . $e->getMessage());
            throw $e;
        }
    }
}
?>