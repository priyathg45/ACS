<?php
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../service/UserService.php';

class SubcontractorService {
    private $db;
    private $userService;

    public function __construct() {
        $this->db = new Database();
        $this->userService = new UserService();
    }

     public function getAssignedJobs($userID, $role) {
             if (!$userID || !$role) {
                 return [];
             }

             // Updated query to fetch project name instead of projectID
             $query = "
             SELECT
                 j.jobID,
                 j.title,
                 j.description,
                 p.name AS projectName,
                 j.jobStatus,
                 j.createdAt,
                 j.updatedAt,
                 j.is_approved,
                 j.latitude,
                 j.longitude,
                 MIN(ja.startTime) AS startTime
             FROM jobs j
             INNER JOIN job_assignments ja ON j.jobID = ja.jobID
             INNER JOIN projects p ON j.projectID = p.projectID
             WHERE ja.userID = :userID
                OR ja.userID IN (
                    SELECT ce.userID
                    FROM company_employees ce
                    INNER JOIN companies c ON ce.companyID = c.companyID
                    WHERE c.subcontractorID = :userID
                )
             GROUP BY j.jobID
             ORDER BY j.jobID DESC
             ";

             $this->db->query($query);
             $this->db->bind(':userID', $userID);
             $results = $this->db->resultSet();

             return $results;
         }

    public function getEmployees($subcontractorID, $jobID = null) {
        if (!$subcontractorID) {
            return [];
        }

        $this->db->query(
            "SELECT u.userID, u.first_name, u.last_name, u.email, u.role, u.status, u.profile_picture
             FROM users u
             JOIN company_employees ce ON u.userID = ce.userID
             WHERE ce.companyID IN (SELECT companyID FROM companies WHERE subcontractorID = :subcontractorID)
             AND u.role = 'SubEmployee' AND u.status = 'Active'"
        );
        $this->db->bind(':subcontractorID', $subcontractorID);
        $allEmployees = $this->db->resultSet();

        if ($jobID) {
            $this->db->query(
                "SELECT userID FROM job_assignments WHERE jobID = :jobID"
            );
            $this->db->bind(':jobID', $jobID);
            $assignedEmployeeIDs = array_column($this->db->resultSet(), 'userID');

            return [
                'availableEmployees' => array_filter($allEmployees, fn($e) => !in_array($e->userID, $assignedEmployeeIDs)),
                'assignedEmployees' => $assignedEmployeeIDs
            ];
        }

        return $allEmployees;
    }

    public function assignEmployees($jobID, $employeeIDs) {
        $this->db->beginTransaction();

        try {
            // Determine assigned_user_id (only for SubEmployee)
            $assignedUserID = null;
            if (!empty($employeeIDs)) {
                // Check if the first employee is a SubEmployee
                $this->db->query("SELECT role FROM users WHERE userID = :userID");
                $this->db->bind(':userID', $employeeIDs[0]);
                $user = $this->db->single();
                if ($user && $user->role === 'SubEmployee') {
                    $assignedUserID = $employeeIDs[0];
                }
            }

            // Update jobs table with assigned_user_id
            $this->db->query(
                "UPDATE jobs 
                 SET assigned_user_id = :assigned_user_id, updatedAt = NOW() 
                 WHERE jobID = :jobID"
            );
            $this->db->bind(':assigned_user_id', $assignedUserID);
            $this->db->bind(':jobID', $jobID);
            $this->db->execute();

            // Notify the assigned SubEmployee (if assigned_user_id was set)
            if ($assignedUserID) {
                $this->userService->addNotification($assignedUserID, "You have been assigned to job ID $jobID");
            }

            // Ensure no SubEmployee entries are added to job_assignments
            $validEmployeeIDs = [];
            foreach ($employeeIDs as $employeeID) {
                $this->db->query("SELECT role FROM users WHERE userID = :userID");
                $this->db->bind(':userID', $employeeID);
                $user = $this->db->single();
                if ($user && in_array($user->role, ['Subcontractor', 'DirectEmployee'])) {
                    $validEmployeeIDs[] = $employeeID;
                }
            }

            // Insert assignments for Subcontractor and DirectEmployee only
            if (!empty($validEmployeeIDs)) {
                $stmt = $this->db->prepare("INSERT INTO job_assignments (jobID, userID) VALUES (:jobID, :userID)");
                foreach ($validEmployeeIDs as $employeeID) {
                    $stmt->bindParam(':jobID', $jobID);
                    $stmt->bindParam(':userID', $employeeID);
                    $stmt->execute();
                    $this->userService->addNotification($employeeID, "You have been assigned to job ID $jobID");
                }
            }

            $this->db->commit();
            return ['success' => true];
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['success' => false, 'error' => 'Failed to assign employees: ' . $e->getMessage()];
        }
    }

    public function updateAssignments($jobID, $employeeIDs) {
        $this->db->beginTransaction();

        try {
            // Delete existing job_assignments for the job
            $this->db->query("DELETE FROM job_assignments WHERE jobID = :jobID");
            $this->db->bind(':jobID', $jobID);
            $this->db->execute();

            // Determine assigned_user_id (only for SubEmployee)
            $assignedUserID = null;
            if (!empty($employeeIDs)) {
                $this->db->query("SELECT role FROM users WHERE userID = :userID");
                $this->db->bind(':userID', $employeeIDs[0]);
                $user = $this->db->single();
                if ($user && $user->role === 'SubEmployee') {
                    $assignedUserID = $employeeIDs[0];
                }
            }

            // Update jobs table with assigned_user_id
            $this->db->query(
                "UPDATE jobs 
                 SET assigned_user_id = :assigned_user_id, updatedAt = NOW() 
                 WHERE jobID = :jobID"
            );
            $this->db->bind(':assigned_user_id', $assignedUserID);
            $this->db->bind(':jobID', $jobID);
            $this->db->execute();

            // Notify the assigned SubEmployee (if assigned_user_id was set)
            if ($assignedUserID) {
                $this->userService->addNotification($assignedUserID, "You have been assigned to job ID $jobID");
            }

            // Insert assignments for Subcontractor and DirectEmployee only
            $validEmployeeIDs = [];
            foreach ($employeeIDs as $employeeID) {
                $this->db->query("SELECT role FROM users WHERE userID = :userID");
                $this->db->bind(':userID', $employeeID);
                $user = $this->db->single();
                if ($user && in_array($user->role, ['Subcontractor', 'DirectEmployee'])) {
                    $validEmployeeIDs[] = $employeeID;
                }
            }

            if (!empty($validEmployeeIDs)) {
                $stmt = $this->db->prepare("INSERT INTO job_assignments (jobID, userID) VALUES (:jobID, :userID)");
                foreach ($validEmployeeIDs as $employeeID) {
                    $stmt->bindParam(':jobID', $jobID);
                    $stmt->bindParam(':userID', $employeeID);
                    $stmt->execute();
                    $this->userService->addNotification($employeeID, "You have been assigned to job ID $jobID");
                }
            }

            $this->db->commit();
            return ['success' => true];
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['success' => false, 'error' => 'Failed to update assignments: ' . $e->getMessage()];
        }
    }

    public function approveJob($jobID) {
        $this->db->query(
            "UPDATE jobs 
             SET is_approved = 1, updatedAt = NOW() 
             WHERE jobID = :jobID"
        );
        $this->db->bind(':jobID', $jobID);
        if ($this->db->execute()) {
            $userID = $_SESSION['user_id'] ?? null;
            if ($userID) {
                $this->userService->addNotification($userID, "Job ID $jobID has been approved");
            }
            return ['success' => true];
        } else {
            $error = $this->db->getConn()->errorInfo();
            return ['success' => false, 'error' => 'Failed to approve job: ' . print_r($error, true)];
        }
    }

    public function getApprovedJobs($userID, $role, $searchTerm, $limit, $offset) {
        if (!$userID || !$role) {
            return [];
        }

        $query = "SELECT j.jobID, j.title, j.description, j.projectID, j.date, j.jobStatus, 
                     j.safetySheet, j.createdAt, j.updatedAt, j.assigned_user_id, 
                     j.is_approved, j.latitude, j.longitude, j.dates,
                     CONCAT(u.first_name, ' ', u.last_name) AS assigned_worker_name
              FROM jobs j
              LEFT JOIN users u ON j.assigned_user_id = u.userID
              WHERE j.is_approved = 1";
        if ($searchTerm) {
            $query .= " AND (LOWER(j.title) LIKE :search OR LOWER(j.description) LIKE :search)";
        }
        $query .= " LIMIT :limit OFFSET :offset";

        $this->db->query($query);
        if ($searchTerm) {
            $this->db->bind(':search', '%' . strtolower($searchTerm) . '%');
        }
        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', $offset, PDO::PARAM_INT);
        return $this->db->resultSet();
    }

    public function getTotalApprovedJobs($userID, $role, $searchTerm) {
        if (!$userID || !$role) {
            return 0;
        }

        $query = "SELECT COUNT(*) as total
                  FROM jobs j
                  LEFT JOIN job_assignments ja ON j.jobID = ja.jobID
                  LEFT JOIN users u2 ON ja.userID = u2.userID
                  WHERE j.is_approved = 1
                  AND ja.userID = :userID";
        if ($role === 'Subcontractor') {
            $query .= " AND u2.role = 'Subcontractor' AND u2.status = 'Active'";
        } elseif ($role === 'DirectEmployee') {
            $query .= " AND u2.role = 'DirectEmployee' AND u2.status = 'Active'";
        } elseif ($role === 'SubEmployee') {
            $query .= " AND u2.role = 'SubEmployee' AND u2.status = 'Active'";
        }
        if ($searchTerm) {
            $query .= " AND (LOWER(j.title) LIKE :search OR LOWER(j.description) LIKE :search)";
        }

        $this->db->query($query);
        $this->db->bind(':userID', $userID);
        if ($searchTerm) {
            $this->db->bind(':search', '%' . strtolower($searchTerm) . '%');
        }
        $result = $this->db->single();
        return $result ? $result->total : 0;
    }

    public function rejectJob($jobID) {
        $this->db->beginTransaction();
        try {
            $this->db->query(
                "DELETE FROM job_assignments WHERE jobID = :jobID"
            );
            $this->db->bind(':jobID', $jobID);
            $this->db->execute();

            $this->db->query(
                "UPDATE jobs 
                 SET is_approved = 0, assigned_user_id = NULL, updatedAt = NOW() 
                 WHERE jobID = :jobID"
            );
            $this->db->bind(':jobID', $jobID);
            $this->db->execute();

            // Notify admin (assuming admin userID is 1, adjust as needed)
            $adminID = 1; // Replace with actual admin ID
            $this->userService->addNotification($adminID, "Job ID $jobID was rejected by subcontractor. Please reassign.");

            $this->db->commit();
            return ['success' => true];
        } catch (Exception $e) {
            $this->db->rollBack();
            $error = $this->db->getConn()->errorInfo();
            return ['success' => false, 'error' => 'Failed to reject job: ' . print_r($error, true)];
        }
    }
}
?>