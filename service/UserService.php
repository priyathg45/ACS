<?php
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../service/SystemService.php';

class UserService
{
    public $db;
    public SystemService $systemService;

    public function __construct()
    {
        $this->db = new Database();
        $this->systemService = new SystemService();
    }

    public function login($email, $password)
    {
        $this->db->query('SELECT userID, first_name, last_name, email, password, role, status, profile_picture, last_login, phone, super, vehicle_compliance, super_admin
                          FROM users 
                          WHERE email = :email');
        $this->db->bind(':email', $email);
        $user = $this->db->single();

        if ($user && password_verify($password, $user->password)) {
            $this->db->query('UPDATE users SET last_login = NOW() WHERE userID = :id');
            $this->db->bind(':id', $user->userID);
            $this->db->execute();

            $fullName = $user->first_name . ' ' . $user->last_name;
            $this->systemService->logEvent('users', 'LOGIN', $user->userID, $fullName, null, ['email' => $email], 'User logged in successfully');

            $_SESSION['user_id'] = $user->userID;
            $_SESSION['user_first_name'] = $user->first_name;
            $_SESSION['user_last_name'] = $user->last_name;
            $_SESSION['user_email'] = $user->email;
            $_SESSION['user_role'] = $user->role;
            $_SESSION['status'] = $user->status;
            $_SESSION['last_login'] = $user->last_login;
            $_SESSION['profile_picture'] = $user->profile_picture;
            $_SESSION['phone'] = $user->phone;
            $_SESSION['super'] = $user->super;
            $_SESSION['vehicle_compliance'] = $user->vehicle_compliance;
            $_SESSION['super_admin'] = $user->super_admin ?? null;
            return $user;
        }

        return false;
    }

    public function debugLogin($userId)
    {
        $this->db->query('SELECT userID, first_name, last_name, email, role, status, profile_picture, last_login, phone, super, vehicle_compliance, super_admin
                          FROM users 
                          WHERE userID = :id AND status = "Active"');
        $this->db->bind(':id', $userId);
        $user = $this->db->single();

        if ($user) {
            $this->db->query('UPDATE users SET last_login = NOW() WHERE userID = :id');
            $this->db->bind(':id', $user->userID);
            $this->db->execute();

            $fullName = $user->first_name . ' ' . $user->last_name;
            $adminName = $_SESSION['user_first_name'] . ' ' . $_SESSION['user_last_name'];
            $this->systemService->logEvent('users', 'DEBUG_LOGIN', $user->userID, $fullName, null, ['admin' => $adminName, 'email' => $user->email], 'Admin logged in as user via debug mode');

            return $user;
        }

        return false;
    }

    public function debugLoginByEmail($email)
    {
        $this->db->query('SELECT userID, first_name, last_name, email, role, status, profile_picture, last_login, phone, super, vehicle_compliance, super_admin
                          FROM users 
                          WHERE email = :email AND status = "Active"');
        $this->db->bind(':email', $email);
        $user = $this->db->single();

        if ($user) {
            $this->db->query('UPDATE users SET last_login = NOW() WHERE userID = :id');
            $this->db->bind(':id', $user->userID);
            $this->db->execute();

            $fullName = $user->first_name . ' ' . $user->last_name;
            $this->systemService->logEvent('users', 'DEBUG_LOGIN_PAGE', $user->userID, $fullName, null, ['email' => $user->email], 'User logged in via debug mode page (no password)');

            return $user;
        }

        return false;
    }

    public function checkEmailExists($email)
    {
        $this->db->query('SELECT userID, first_name, last_name, email, phone, role, status, profile_picture, last_login, createdAt, updatedAt, super, super_admin 
                          FROM users WHERE email = :email LIMIT 1');
        $this->db->bind(':email', $email);
        $this->db->execute();
        $user = $this->db->single();
        return $user ? $user : false;
    }

    public function insertPasswordResetToken($userId, $token, $expiresAt)
    {
        $this->db->query("INSERT INTO password_resets (user_id, token, expires_at) VALUES (:user_id, :token, :expires_at)");
        $this->db->bind(':user_id', $userId);
        $this->db->bind(':token', $token);
        $this->db->bind(':expires_at', $expiresAt);
        return $this->db->execute();
    }

    public function validateResetToken($token)
    {
        $this->db->query("SELECT user_id, expires_at FROM password_resets WHERE token = :token");
        $this->db->bind(':token', $token);
        $record = $this->db->single();

        if ($record && strtotime($record->expires_at) > time()) {
            return $record->user_id;
        }
        return false;
    }

    public function resetPassword($userId, $newPassword)
    {
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        $this->db->query("UPDATE users SET password = :password WHERE userID = :id");
        $this->db->bind(':password', $hashedPassword);
        $this->db->bind(':id', $userId);

        if ($this->db->execute()) {
            $this->db->query("DELETE FROM password_resets WHERE user_id = :user_id");
            $this->db->bind(':user_id', $userId);
            $this->db->execute();

            $user = $this->getUserById($userId);
            $fullName = $user->first_name . ' ' . $user->last_name;
            $this->systemService->logEvent('users', 'PASSWORD_RESET', $userId, $fullName, null, ['password' => 'reset'], 'User password reset successfully');
            return true;
        }
        return false;
    }

    public function updateLastLogin($userId)
    {
        $this->db->query("UPDATE users SET last_login = NOW() WHERE userID = :id");
        $this->db->bind(':id', $userId);
        return $this->db->execute();
    }

    public function getAllUsers()
    {
        $this->db->query('SELECT userID, first_name, last_name, email, phone, profile_picture, role, status, createdAt, updatedAt, super, super_admin 
                          FROM users');
        return $this->db->resultSet();
    }

    public function getUserById($userID)
    {
        $this->db->query('SELECT userID, first_name, last_name, email, phone, role, status, profile_picture, last_login, createdAt, updatedAt, password, super, vehicle_compliance, super_admin
                          FROM users WHERE userID = :id');
        $this->db->bind(':id', $userID);
        return $this->db->single();
    }

    public function updateUserProfile($userId, $newFirstName, $newLastName, $currentPassword, $newPassword)
    {
        $user = $this->getUserById($userId);

        if ($user && password_verify($currentPassword, $user->password)) {
            $newPassword = password_hash($newPassword, PASSWORD_DEFAULT);

            $this->db->query('UPDATE users SET first_name = :first_name, last_name = :last_name, password = :password WHERE userID = :id');
            $this->db->bind(':first_name', $newFirstName);
            $this->db->bind(':last_name', $newLastName);
            $this->db->bind(':password', $newPassword);
            $this->db->bind(':id', $userId);

            $this->db->execute();
        }
    }

    public function updateProfilePicture($userId, $profilePicturePath)
    {
        $this->db->query('UPDATE users SET profile_picture = :profile_picture WHERE userID = :id');
        $this->db->bind(':profile_picture', $profilePicturePath);
        $this->db->bind(':id', $userId);
        return $this->db->execute();
    }

    public function updatePassword($userId, $currentPassword, $newPassword)
    {
        $user = $this->getUserById($userId);

        if (!$user) {
            throw new Exception('User not found');
        }

        if (!password_verify($currentPassword, $user->password)) {
            throw new Exception('Current password is incorrect');
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

        $this->db->query('UPDATE users SET password = :password WHERE userID = :id');
        $this->db->bind(':password', $hashedPassword);
        $this->db->bind(':id', $userId);

        if ($this->db->execute()) {
            $fullName = $user->first_name . ' ' . $user->last_name;
            $this->systemService->logEvent('users', 'UPDATE', $userId, $fullName, null, ['password' => 'updated'], 'User password updated');
            return true;
        }

        throw new Exception('Failed to update password');
    }

    public function setSuperStatus($userId, $super)
    {
        $user = $this->getUserById($userId);
        if (!$user) {
            throw new Exception('User not found');
        }

        $this->db->query('UPDATE users SET super = :super WHERE userID = :id');
        $this->db->bind(':super', $super, PDO::PARAM_INT);
        $this->db->bind(':id', $userId);

        if ($this->db->execute()) {
            $fullName = $user->first_name . ' ' . $user->last_name;
            $this->systemService->logEvent('users', 'UPDATE', $userId, $fullName, ['super' => $user->super], ['super' => $super], 'Super status updated');
            return true;
        }

        throw new Exception('Failed to update super status');
    }

    public function getPaginatedAssignUsers($limit, $offset, $search = '', $role = 'worker')
    {
        $query = 'SELECT userID, first_name, last_name, email, role, status, profile_picture, phone, super 
                  FROM users 
                  WHERE role IN (:role1, :role2) 
                  AND status = "active"';

        if ($search) {
            $query .= ' AND (first_name LIKE :search 
                            OR last_name LIKE :search 
                            OR email LIKE :search 
                            OR phone LIKE :search 
                            OR profile_picture LIKE :search 
                            OR super LIKE :search)';
        }

        $query .= ' LIMIT :limit OFFSET :offset';

        $this->db->query($query);
        $this->db->bind(':role1', 'DirectEmployee');
        $this->db->bind(':role2', 'SubEmployee');
        if ($search) {
            $this->db->bind(':search', '%' . $search . '%');
        }
        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', $offset, PDO::PARAM_INT);

        return $this->db->resultSet();
    }

    public function setActiveStatus($userId, $status)
    {
        $this->db->query('UPDATE users SET status = :status WHERE userID = :id');
        $this->db->bind(':status', $status);
        $this->db->bind(':id', $userId);
        return $this->db->execute();
    }

    public function addUser(array $userData)
    {
        $this->db->query('INSERT INTO users (first_name, last_name, email, password, phone, role, status, profile_picture, createdAt, updatedAt, super, vehicle_compliance, super_admin) 
                          VALUES (:first_name, :last_name, :email, :password, :phone, :role, :status, :profile_picture, NOW(), NOW(), :super, :vehicle_compliance, :super_admin)');
        $this->db->bind(':first_name', $userData['first_name']);
        $this->db->bind(':last_name', $userData['last_name']);
        $this->db->bind(':email', $userData['email']);
        $this->db->bind(':password', $userData['password']);
        $this->db->bind(':phone', $userData['phone'] ?? null);
        $this->db->bind(':role', $userData['role']);
        $this->db->bind(':status', $userData['status']);
        $this->db->bind(':profile_picture', $userData['profile_picture'] ?? null);
        $this->db->bind(':super', $userData['super'] ?? 0, PDO::PARAM_INT);
        $this->db->bind(':vehicle_compliance', $userData['vehicle_compliance'] ?? 0, PDO::PARAM_INT);
        $this->db->bind(':super_admin', $userData['super_admin'] ?? null);

        if ($this->db->execute()) {
            $userId = $this->db->lastInsertId();
            $fullName = $userData['first_name'] . ' ' . $userData['last_name'];
            $this->systemService->logEvent('users', 'CREATE', $userId, $fullName, null, $userData, 'User created successfully');
            return $userId;
        }
        return false;
    }

    public function getUsersByRole($roles)
    {
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        $this->db->query(
            "SELECT userID, first_name, last_name, role, super 
             FROM users 
             WHERE role IN ($placeholders) AND status = 'Active'"
        );
        foreach ($roles as $index => $role) {
            $this->db->bind($index + 1, $role);
        }
        return $this->db->resultSet();
    }

    public function getUserByEmail($email)
    {
        $this->db->query('SELECT userID, first_name, last_name, email, phone, role, status, profile_picture, last_login, createdAt, updatedAt, password, super, super_admin 
                          FROM users WHERE email = :email');
        $this->db->bind(':email', $email);
        return $this->db->single();
    }

    public function getAllDirectAndSubEmployees()
    {
        $this->db->query('SELECT userID, first_name, last_name, email, phone, role, status, profile_picture, last_login, createdAt, updatedAt, super 
                          FROM users 
                          WHERE role IN ("DirectEmployee", "SubEmployee") AND status = "Active"');
        return $this->db->resultSet();
    }

    private function getUserByUsername($username)
    {
        $this->db->query('SELECT * FROM users WHERE email = :email');
        $this->db->bind(':email', $username);
        return $this->db->single();
    }

    public function updateUser($userId, array $userData)
    {
        try {
            if (isset($userData['email'])) {
                $this->db->query('SELECT userID FROM users WHERE email = :email AND userID != :id');
                $this->db->bind(':email', $userData['email']);
                $this->db->bind(':id', $userId);
                $this->db->execute();
                if ($this->db->single()) {
                    throw new Exception('This email is already in use by another user.');
                }
            }

            $query = 'UPDATE users SET updatedAt = NOW()';
            $fields = [];
            $allowedFields = ['first_name', 'last_name', 'email', 'phone', 'role', 'status', 'password', 'profile_picture', 'super', 'vehicle_compliance', 'super_admin'];

            foreach ($allowedFields as $field) {
                if (isset($userData[$field])) {
                    $fields[] = "$field = :$field";
                }
            }

            if (!empty($fields)) {
                $query .= ', ' . implode(', ', $fields);
            }
            $query .= ' WHERE userID = :id';

            $this->db->query($query);

            foreach ($allowedFields as $field) {
                if (isset($userData[$field])) {
                    $this->db->bind(":$field", $userData[$field]);
                }
            }
            $this->db->bind(':id', $userId);

            if ($this->db->execute()) {
                return true;
            } else {
                throw new Exception('Failed to update user');
            }
        } catch (Exception $e) {
            throw new Exception('Error updating user: ' . $e->getMessage());
        }
    }

    public function getUserCount($search = '', $role = '', $status = '')
    {
        $query = 'SELECT COUNT(*) as total FROM users';
        $conditions = [];

        if ($search) {
            $conditions[] = '(first_name LIKE :search 
                          OR last_name LIKE :search 
                          OR email LIKE :search 
                          OR phone LIKE :search 
                          OR role LIKE :search 
                          OR status LIKE :search 
                          OR profile_picture LIKE :search 
                          OR super LIKE :search
                          OR super_admin LIKE :search)';
        }
        if (!empty($role)) {
            $conditions[] = 'role = :role';
        }
        if (!empty($status)) {
            $conditions[] = 'status = :status';
        }

        if (!empty($conditions)) {
            $query .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $this->db->query($query);

        if ($search) {
            $this->db->bind(':search', '%' . $search . '%');
        }
        if (!empty($role)) {
            $this->db->bind(':role', $role);
        }
        if (!empty($status)) {
            $this->db->bind(':status', $status);
        }

        $this->db->execute();
        $row = $this->db->single();
        return $row->total;
    }

    public function getPaginatedLogs($limit, $offset)
    {
        $this->db->query('SELECT LogID, TableName, Operation, RecordID, OldData, NewData, UserName, UserFullName, LogDateTime, AdditionalInfo
                          FROM systemlog
                          ORDER BY LogDateTime DESC 
                          LIMIT :limit OFFSET :offset');
        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', $offset, PDO::PARAM_INT);
        return $this->db->resultSet();
    }

    public function getLogCount()
    {
        $this->db->query('SELECT COUNT(*) as total FROM systemlog');
        $this->db->execute();
        $row = $this->db->single();
        return $row->total;
    }

    public function getPaginatedUsers($limit, $offset, $search = '', $role = '', $status = '')
    {
        $query = 'SELECT userID, first_name, last_name, email, role, status, profile_picture, phone, super, super_admin 
                  FROM users';
        $conditions = [];

        if ($search) {
            $conditions[] = '(first_name LIKE :search 
                          OR last_name LIKE :search 
                          OR email LIKE :search 
                          OR phone LIKE :search 
                          OR role LIKE :search 
                          OR status LIKE :search 
                          OR profile_picture LIKE :search 
                          OR super LIKE :search
                          OR super_admin LIKE :search)';
        }
        if (!empty($role)) {
            $conditions[] = 'role = :role';
        }
        if (!empty($status)) {
            $conditions[] = 'status = :status';
        }

        if (!empty($conditions)) {
            $query .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $query .= ' LIMIT :limit OFFSET :offset';

        $this->db->query($query);

        if ($search) {
            $this->db->bind(':search', '%' . $search . '%');
        }
        if (!empty($role)) {
            $this->db->bind(':role', $role);
        }
        if (!empty($status)) {
            $this->db->bind(':status', $status);
        }

        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', $offset, PDO::PARAM_INT);
        return $this->db->resultSet();
    }

    public function addNotification($userId, $message)
    {
        $this->db->query('INSERT INTO notifications (userID, message, createdAt) VALUES (:user_id, :message, NOW())');
        $this->db->bind(':user_id', $userId);
        $this->db->bind(':message', $message);
        if ($this->db->execute()) {
            $user = $this->getUserById($userId);
            $fullName = $user->first_name . ' ' . $user->last_name;
            $this->logEvent('notifications', 'CREATE', $this->db->lastInsertId(), $fullName, null, ['message' => $message], 'Notification added');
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

    public function getUserNotifications($userId, $limit = null, $offset = 0, $search = '')
    {
        $query = 'SELECT notificationID, userID, message, targetPage, isRead, createdAt, updatedAt 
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
                $user = $this->getUserById($notification->userID);
                $fullName = $user->first_name . ' ' . $user->last_name;
                $this->logEvent('notifications', 'UPDATE', $notificationId, $fullName, ['isRead' => 0], ['isRead' => 1], 'Notification marked as read');
            }
            return true;
        }
        return false;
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

    public function getAssignableUsers($jobIDs = []) {
        error_log("UserService: Fetching assignable users with jobIDs: " . print_r($jobIDs, true));
        try {
            // Fetch Direct Employees
            $this->db->query(
                "SELECT u.userID, u.first_name, u.last_name, u.email, u.role, u.status, u.profile_picture, u.super_admin
                 FROM users u
                 WHERE u.role = 'DirectEmployee' AND u.status = 'Active'"
            );
            $directEmployees = $this->db->resultSet() ?: [];

            // Fetch Sub Employees
            $this->db->query(
                "SELECT u.userID, u.first_name, u.last_name, u.email, u.role, u.status, u.profile_picture, c.name AS company_name, u.super_admin
                 FROM users u
                 LEFT JOIN company_employees ce ON u.userID = ce.userID
                 LEFT JOIN companies c ON ce.companyID = c.companyID
                 WHERE u.role = 'SubEmployee' AND u.status = 'Active' AND (c.company_type = 'Subcontractor' OR c.company_type IS NULL)"
            );
            $subEmployees = $this->db->resultSet() ?: [];

            // Fetch Labour Employees
            $this->db->query(
                "SELECT u.userID, u.first_name, u.last_name, u.email, u.role, u.status, u.profile_picture, c.name AS company_name, u.super_admin
                 FROM users u
                 LEFT JOIN company_labour_employees ce ON u.userID = ce.userID
                 LEFT JOIN companies c ON ce.companyID = c.companyID
                 WHERE u.role = 'LabourEmployee' AND u.status = 'Active' AND (c.company_type = 'LabourHireAgency' OR c.company_type IS NULL)"
            );
            $labourEmployees = $this->db->resultSet() ?: [];

            // Fetch Subcontractors
            $this->db->query(
                "SELECT u.userID, u.first_name, u.last_name, u.email, u.role, u.status, u.profile_picture, c.name AS company_name, u.super_admin
                 FROM users u
                 LEFT JOIN company_employees ce ON u.userID = ce.userID
                 LEFT JOIN companies c ON ce.companyID = c.companyID
                 WHERE u.role = 'Subcontractor' AND u.status = 'Active' AND (c.company_type = 'Subcontractor' OR c.company_type IS NULL)"
            );
            $subcontractors = $this->db->resultSet() ?: [];

            // Fetch Admins
            $this->db->query(
                "SELECT u.userID, u.first_name, u.last_name, u.email, u.role, u.status, u.profile_picture, u.super_admin
                 FROM users u
                 WHERE u.role = 'Admin' AND u.status = 'Active'"
            );
            $admins = $this->db->resultSet() ?: [];

            if (!empty($jobIDs)) {
                $jobIDs = array_map('intval', $jobIDs);
                $placeholders = implode(',', array_fill(0, count($jobIDs), '?'));
                $this->db->query("SELECT jobID, dates FROM jobs WHERE jobID IN ($placeholders)");
                foreach ($jobIDs as $index => $jobID) {
                    $this->db->bind($index + 1, $jobID);
                }
                $jobs = $this->db->resultSet();
                $selectedJobDates = [];
                foreach ($jobs as $job) {
                    $dates = json_decode($job->dates, true) ?: [];
                    $selectedJobDates = array_merge($selectedJobDates, $dates);
                }
                $selectedJobDates = array_unique($selectedJobDates);

                foreach ($directEmployees as &$employee) {
                    $employee->conflictingDates = $this->getConflictingDates($employee->userID, $selectedJobDates);
                }
                foreach ($subEmployees as &$employee) {
                    $employee->conflictingDates = $this->getConflictingDates($employee->userID, $selectedJobDates);
                }
                foreach ($labourEmployees as &$employee) {
                    $employee->conflictingDates = $this->getConflictingDates($employee->userID, $selectedJobDates);
                }
                foreach ($subcontractors as &$subcontractor) {
                    $subcontractor->conflictingDates = $this->getConflictingDates($subcontractor->userID, $selectedJobDates);
                }
                foreach ($admins as &$admin) {
                    $admin->conflictingDates = $this->getConflictingDates($admin->userID, $selectedJobDates);
                }
            }

            error_log("UserService: Returning directEmployees: " . count($directEmployees) . ", subEmployees: " . count($subEmployees) . ", labourEmployees: " . count($labourEmployees) . ", subcontractors: " . count($subcontractors) . ", admins: " . count($admins));
            return [
                'directEmployees' => $directEmployees,
                'subEmployees' => $subEmployees,
                'labourEmployees' => $labourEmployees,
                'subcontractors' => $subcontractors,
                'admins' => $admins
            ];
        } catch (Exception $e) {
            error_log("UserService: Error fetching assignable users - " . $e->getMessage());
            throw $e;
        }
    }


    private function getConflictingDates($userID, $selectedJobDates)
    {
        error_log("UserService: Checking conflicting dates for userID: $userID");
        try {
            $this->db->query(
                "SELECT j.dates 
                 FROM jobs j 
                 JOIN job_assignments ja ON j.jobID = ja.jobID 
                 WHERE ja.userID = :userID"
            );
            $this->db->bind(':userID', $userID);
            $results = $this->db->resultSet();
            $conflictingDates = [];
            foreach ($results as $job) {
                $jobDates = json_decode($job->dates, true) ?: [];
                $conflicts = array_intersect($jobDates, $selectedJobDates);
                $conflictingDates = array_merge($conflictingDates, $conflicts);
            }
            return array_unique($conflictingDates);
        } catch (Exception $e) {
            error_log("UserService: Error checking conflicting dates for userID $userID - " . $e->getMessage());
            throw $e;
        }
    }

    public function logEvent($tableName, $operation, $recordId, $userFullName, $oldData = null, $newData = null, $additionalInfo = null)
    {
        $this->db->query('INSERT INTO systemlog (TableName, Operation, RecordID, OldData, NewData, UserName, UserFullName, LogDateTime, AdditionalInfo)
                          VALUES (:tableName, :operation, :recordId, :oldData, :newData, :userName, :userFullName, CURRENT_TIMESTAMP, :additionalInfo)');
        $this->db->bind(':tableName', $tableName);
        $this->db->bind(':operation', $operation);
        $this->db->bind(':recordId', $recordId);
        $this->db->bind(':oldData', $oldData ? json_encode($oldData) : null);
        $this->db->bind(':newData', $newData ? json_encode($newData) : null);
        $this->db->bind(':userName', $_SESSION['user_email'] ?? 'Unknown');
        $this->db->bind(':userFullName', $userFullName ?? 'Unknown');
        $this->db->bind(':additionalInfo', $additionalInfo);
        return $this->db->execute();
    }

    public function getSubEmployees()
    {
        $this->db->query('SELECT userID, first_name, last_name, email, phone, role, status, profile_picture, last_login, createdAt, updatedAt, super 
                          FROM users 
                          WHERE role = "SubEmployee" AND status = "Active"');
        return $this->db->resultSet();
    }

    public function getDirectEmployees()
    {
        $this->db->query('SELECT userID, first_name, last_name, email, phone, role, status, profile_picture, last_login, createdAt, updatedAt, super 
                          FROM users 
                          WHERE role = "DirectEmployee" AND status = "Active"');
        return $this->db->resultSet();
    }

    public function getLabourEmployees()
    {
        $this->db->query('SELECT userID, first_name, last_name, email, phone, role, status, profile_picture, last_login, createdAt, updatedAt, super 
                          FROM users 
                          WHERE role = "LabourEmployee" AND status = "Active"');
        return $this->db->resultSet();
    }
    public function getAdmins()
    {
        return $this->getUsersByRole(['Admin']);
    }
}
?>