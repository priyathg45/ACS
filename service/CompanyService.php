<?php
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Company.php';
require_once __DIR__ . '/../service/SystemService.php';
require_once __DIR__ . '/../service/UserService.php';

class CompanyService
{
    private $db;
    private SystemService $systemService;

    private UserService $userService;

    public function __construct()
    {
        $this->db = new Database();
        $this->systemService = new SystemService();
        $this->userService = new UserService();
    }

    public function getAllCompanies($companyType = null)
    {
        $query = 'SELECT c.companyID, c.name, c.address_street, c.address_city, c.address_state, 
                  c.address_postal_code, c.address_country, c.email, c.phone, c.company_type, 
                  c.abn_acn, c.status, c.subcontractorID, u.first_name AS subcontractor_first_name, 
                  u.last_name AS subcontractor_last_name, c.xero_contact_id, c.createdAt, c.updatedAt
                  FROM companies c
                  LEFT JOIN users u ON c.subcontractorID = u.userID';
        $params = [];
        if ($companyType === 'Subcontractor') {
            $query .= ' WHERE c.company_type = :company_type';
            $params[':company_type'] = 'Subcontractor';
        } elseif ($companyType === 'LabourHireAgency') {
            $query .= ' WHERE c.company_type = :company_type';
            $params[':company_type'] = 'LabourHireAgency';
        } elseif ($companyType === 'non_subcontractor') {
            $query .= ' WHERE c.company_type NOT IN (:subcontractor_type, :labourhire_type)';
            $params[':subcontractor_type'] = 'Subcontractor';
            $params[':labourhire_type'] = 'LabourHireAgency';
        }
        $this->db->query($query);
        foreach ($params as $key => $value) {
            $this->db->bind($key, $value);
        }
        return $this->db->resultSet();
    }

    public function getCompanyById($companyID)
    {
        $this->db->query('SELECT c.companyID, c.name, c.address_street, c.address_city, c.address_state, 
                          c.address_postal_code, c.address_country, c.email, c.phone, c.company_type, 
                          c.abn_acn, c.status, c.subcontractorID, u.first_name AS subcontractor_first_name, 
                          u.last_name AS subcontractor_last_name, c.xero_contact_id, c.createdAt, c.updatedAt
                          FROM companies c
                          LEFT JOIN users u ON c.subcontractorID = u.userID
                          WHERE c.companyID = :id');
        $this->db->bind(':id', $companyID);
        return $this->db->single();
    }

    public function getPaginatedCompanies($limit, $offset, $search = '', $companyType = null)
    {
        $query = 'SELECT c.companyID, c.name, c.address_street, c.address_city, c.address_state, 
                  c.address_postal_code, c.address_country, c.email, c.phone, c.company_type, 
                  c.abn_acn, c.status, c.subcontractorID, u.first_name AS subcontractor_first_name, 
                  u.last_name AS subcontractor_last_name, c.xero_contact_id
                  FROM companies c
                  LEFT JOIN users u ON c.subcontractorID = u.userID';
        $params = [];
        $where = [];
        if ($companyType === 'Subcontractor') {
            $where[] = 'c.company_type = :company_type';
            $params[':company_type'] = 'Subcontractor';
        } elseif ($companyType === 'LabourHireAgency') {
            $where[] = 'c.company_type = :company_type';
            $params[':company_type'] = 'LabourHireAgency';
        } elseif ($companyType === 'non_subcontractor') {
            $where[] = 'c.company_type NOT IN (:subcontractor_type, :labourhire_type)';
            $params[':subcontractor_type'] = 'Subcontractor';
            $params[':labourhire_type'] = 'LabourHireAgency';
        }
        if ($search) {
            $searchConditions = [
                'c.name LIKE :search',
                'c.email LIKE :search',
                'c.phone LIKE :search',
                'c.address_street LIKE :search',
                'c.address_city LIKE :search',
                'c.address_state LIKE :search',
                'c.address_postal_code LIKE :search',
                'c.address_country LIKE :search',
                'c.company_type LIKE :search',
                'c.abn_acn LIKE :search',
                'c.status LIKE :search'
            ];
            $where[] = '(' . implode(' OR ', $searchConditions) . ')';
            $params[':search'] = '%' . $search . '%';
        }
        if (!empty($where)) {
            $query .= ' WHERE ' . implode(' AND ', $where);
        }
        $query .= ' LIMIT :limit OFFSET :offset';

        $this->db->query($query);
        foreach ($params as $key => $value) {
            $this->db->bind($key, $value);
        }
        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', $offset, PDO::PARAM_INT);
        return $this->db->resultSet();
    }

    public function getCompanyCount($search = '', $companyType = null)
    {
        $query = 'SELECT COUNT(*) as total FROM companies';
        $params = [];
        $where = [];
        if ($companyType === 'Subcontractor') {
            $where[] = 'company_type = :company_type';
            $params[':company_type'] = 'Subcontractor';
        } elseif ($companyType === 'LabourHireAgency') {
            $where[] = 'company_type = :company_type';
            $params[':company_type'] = 'LabourHireAgency';
        } elseif ($companyType === 'non_subcontractor') {
            $where[] = 'company_type NOT IN (:subcontractor_type, :labourhire_type)';
            $params[':subcontractor_type'] = 'Subcontractor';
            $params[':labourhire_type'] = 'LabourHireAgency';
        }
        if ($search) {
            $searchConditions = [
                'name LIKE :search',
                'email LIKE :search',
                'phone LIKE :search',
                'address_street LIKE :search',
                'address_city LIKE :search',
                'address_state LIKE :search',
                'address_postal_code LIKE :search',
                'address_country LIKE :search',
                'company_type LIKE :search',
                'abn_acn LIKE :search',
                'status LIKE :search'
            ];
            $where[] = '(' . implode(' OR ', $searchConditions) . ')';
            $params[':search'] = '%' . $search . '%';
        }
        if (!empty($where)) {
            $query .= ' WHERE ' . implode(' AND ', $where);
        }
        $this->db->query($query);
        foreach ($params as $key => $value) {
            $this->db->bind($key, $value);
        }
        $this->db->execute();
        $row = $this->db->single();
        return $row->total;
    }

    public function checkEmailExists($email)
    {
        $this->db->query("SELECT * FROM companies WHERE email = :email LIMIT 1");
        $this->db->bind(':email', $email);
        $this->db->execute();
        $company = $this->db->single();
        return $company ? $company : false;
    }

    public function checkAbnAcnExists($abn_acn)
    {
        $this->db->query("SELECT * FROM companies WHERE abn_acn = :abn_acn LIMIT 1");
        $this->db->bind(':abn_acn', $abn_acn);
        $this->db->execute();
        $company = $this->db->single();
        return $company ? $company : false;
    }

    public function addCompany(array $companyData)
    {
        $this->db->query('INSERT INTO companies (name, address_street, address_city, address_state, 
                          address_postal_code, address_country, email, phone, company_type, abn_acn, 
                          status, subcontractorID, xero_contact_id, createdAt, updatedAt) 
                          VALUES (:name, :address_street, :address_city, :address_state, 
                          :address_postal_code, :address_country, :email, :phone, :company_type, 
                          :abn_acn, :status, :subcontractorID, :xero_contact_id, NOW(), NOW())');

        $this->db->bind(':name', $companyData['name']);
        $this->db->bind(':address_street', $companyData['address_street'] ?? null);
        $this->db->bind(':address_city', $companyData['address_city'] ?? null);
        $this->db->bind(':address_state', $companyData['address_state'] ?? null);
        $this->db->bind(':address_postal_code', $companyData['address_postal_code'] ?? null);
        $this->db->bind(':address_country', $companyData['address_country'] ?? null);
        $this->db->bind(':email', $companyData['email'] ?? null);
        $this->db->bind(':phone', $companyData['phone'] ?? null);
        $this->db->bind(':company_type', $companyData['company_type'] ?? null);
        $this->db->bind(':abn_acn', $companyData['abn_acn'] ?? null);
        $this->db->bind(':status', $companyData['status'] ?? 'Active');
        $this->db->bind(':subcontractorID', $companyData['subcontractorID'] ?? null);
        $this->db->bind(':xero_contact_id', $companyData['xero_contact_id'] ?? null);

        if ($this->db->execute()) {
            $companyId = $this->db->lastInsertId();
            $this->systemService->logEvent('companies', 'CREATE', $companyId, $companyData['name'], null, $companyData, 'Company created successfully');
            return $companyId;
        }
        return false;
    }

    public function updateCompany($companyId, array $companyData)
    {
        try {
            if (isset($companyData['email']) && !empty($companyData['email'])) {
                $this->db->query('SELECT companyID FROM companies WHERE email = :email AND companyID != :id');
                $this->db->bind(':email', $companyData['email']);
                $this->db->bind(':id', $companyId);
                $this->db->execute();
                if ($this->db->single()) {
                    throw new Exception('This email is already in use by another company.');
                }
            }

            if (isset($companyData['abn_acn']) && !empty($companyData['abn_acn'])) {
                $this->db->query('SELECT companyID FROM companies WHERE abn_acn = :abn_acn AND companyID != :id');
                $this->db->bind(':abn_acn', $companyData['abn_acn']);
                $this->db->bind(':id', $companyId);
                $this->db->execute();
                if ($this->db->single()) {
                    throw new Exception('This ABN/ACN is already in use by another company.');
                }
            }

            if (!in_array($companyData['company_type'], ['Subcontractor', 'OwnCompany'])) {
                $companyData['subcontractorID'] = null;
            }

            // If changing to non-LabourHireAgency or non-Subcontractor, clear respective employee assignments
            $currentCompany = $this->getCompanyById($companyId);
            if ($currentCompany->company_type === 'Subcontractor' && $companyData['company_type'] !== 'Subcontractor') {
                $this->assignEmployees($companyId, []);
            }
            if ($currentCompany->company_type === 'LabourHireAgency' && $companyData['company_type'] !== 'LabourHireAgency') {
                $this->assignLabourEmployees($companyId, []);
            }

            $query = 'UPDATE companies SET updatedAt = NOW()';
            $fields = [];
            $allowedFields = [
                'name', 'address_street', 'address_city', 'address_state', 'address_postal_code',
                'address_country', 'email', 'phone', 'company_type', 'abn_acn', 'status',
                'subcontractorID', 'xero_contact_id'
            ];

            foreach ($allowedFields as $field) {
                if (isset($companyData[$field])) {
                    $fields[] = "$field = :$field";
                }
            }
            if (array_key_exists('subcontractorID', $companyData)) {
                $fields[] = "subcontractorID = :subcontractorID";
            }

            if (!empty($fields)) {
                $query .= ', ' . implode(', ', $fields);
            }
            $query .= ' WHERE companyID = :id';

            $this->db->query($query);

            foreach ($allowedFields as $field) {
                if (isset($companyData[$field])) {
                    $this->db->bind(":$field", $companyData[$field]);
                }
            }
            if (array_key_exists('subcontractorID', $companyData)) {
                $this->db->bind(":subcontractorID", $companyData['subcontractorID']);
            }
            $this->db->bind(':id', $companyId);

            if ($this->db->execute()) {
                $this->systemService->logEvent('companies', 'UPDATE', $companyId, $companyData['name'] ?? 'Unknown', null, $companyData, 'Company updated successfully');
                return true;
            } else {
                $errorInfo = $this->db->errorInfo();
                throw new Exception('Failed to update company: ' . $errorInfo[2]);
            }
        } catch (Exception $e) {
            throw new Exception('Error updating company: ' . $e->getMessage());
        }
    }

    public function setActiveStatus($companyId, $status)
    {
        $this->db->query('UPDATE companies SET status = :status WHERE companyID = :id');
        $this->db->bind(':status', $status);
        $this->db->bind(':id', $companyId);
        return $this->db->execute();
    }
    public function assignEmployees($companyId, array $employeeIds)
    {
        try {
            $this->db->beginTransaction();

            // Get current assigned employee IDs
            $this->db->query('SELECT userID FROM company_employees WHERE companyID = :companyID');
            $this->db->bind(':companyID', $companyId);
            $currentEmployees = $this->db->resultSet();
            $currentEmployeeIds = array_column($currentEmployees, 'userID');

            // Validate new employee IDs
            $validEmployeeIds = [];
            if (!empty($employeeIds)) {
                $this->db->query('SELECT userID FROM users WHERE userID IN (' . implode(',', array_fill(0, count($employeeIds), '?')) . ') AND role = "SubEmployee" AND status = "Active"');
                foreach ($employeeIds as $index => $employeeId) {
                    $this->db->bind($index + 1, $employeeId);
                }
                $validEmployees = $this->db->resultSet();
                $validEmployeeIds = array_column($validEmployees, 'userID');

                // Check if all provided employee IDs are valid
                if (count($employeeIds) !== count($validEmployeeIds)) {
                    throw new Exception('One or more employee IDs are invalid or not active SubEmployees.');
                }
            }

            // Determine employees to add and remove
            $employeesToAdd = array_diff($validEmployeeIds, $currentEmployeeIds);
            $employeesToRemove = array_diff($currentEmployeeIds, $validEmployeeIds);

            // Remove employees that are no longer assigned
            if (!empty($employeesToRemove)) {
                $placeholders = implode(',', array_fill(0, count($employeesToRemove), '?'));
                $this->db->query("DELETE FROM company_employees WHERE companyID = ? AND userID IN ($placeholders)");
                $this->db->bind(1, $companyId);
                $index = 2;
                foreach ($employeesToRemove as $employeeId) {
                    $this->db->bind($index++, $employeeId);
                }
                $this->db->execute();
            }

            // Add new employees
            if (!empty($employeesToAdd)) {
                $placeholders = implode(',', array_fill(0, count($employeesToAdd), '(?, ?)'));
                $this->db->query("INSERT INTO company_employees (companyID, userID) VALUES $placeholders");
                $index = 1;
                foreach ($employeesToAdd as $employeeId) {
                    $this->db->bind($index++, $companyId);
                    $this->db->bind($index++, $employeeId);
                }
                $this->db->execute();
            }

            $this->db->commit();
            $this->systemService->logEvent('company_employees', 'UPDATE', $companyId, 'Company Employees', null, ['employeeIds' => $employeeIds], 'Employees assigned to company');
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw new Exception('Error assigning employees: ' . $e->getMessage());
        }
    }

    public function assignLabourEmployees($companyId, array $employeeIds)
    {
        try {
            $this->db->beginTransaction();

            // Delete existing labour employee assignments
            $this->db->query('DELETE FROM company_labour_employees WHERE companyID = :companyID');
            $this->db->bind(':companyID', $companyId);
            $this->db->execute();

            // Validate employee IDs
            if (!empty($employeeIds)) {
                $this->db->query('SELECT userID FROM users WHERE userID IN (' . implode(',', array_fill(0, count($employeeIds), '?')) . ') AND role = "LabourEmployee" AND status = "Active"');
                foreach ($employeeIds as $index => $employeeId) {
                    $this->db->bind($index + 1, $employeeId);
                }
                $validEmployees = $this->db->resultSet();
                $validEmployeeIds = array_column($validEmployees, 'userID');

                // Check if all provided employee IDs are valid
                if (count($employeeIds) !== count($validEmployeeIds)) {
                    throw new Exception('One or more employee IDs are invalid or not active LabourEmployees.');
                }

                // Batch insert
                if (!empty($validEmployeeIds)) {
                    $placeholders = implode(',', array_fill(0, count($validEmployeeIds), '(?, ?)'));
                    $this->db->query("INSERT INTO company_labour_employees (companyID, userID) VALUES $placeholders");
                    $index = 1;
                    foreach ($validEmployeeIds as $employeeId) {
                        $this->db->bind($index++, $companyId);
                        $this->db->bind($index++, $employeeId);
                    }
                    $this->db->execute();
                }
            }

            $this->db->commit();
            $this->systemService->logEvent('company_labour_employees', 'UPDATE', $companyId, 'Company Labour Employees', null, ['employeeIds' => $employeeIds], 'Labour employees assigned to company');
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw new Exception('Error assigning labour employees: ' . $e->getMessage());
        }
    }

    public function getAssignedEmployees($companyId)
    {
        $this->db->query('SELECT u.userID, u.first_name, u.last_name, u.email, u.role, u.status, u.profile_picture
                          FROM company_employees ce
                          JOIN users u ON ce.userID = u.userID
                          WHERE ce.companyID = :companyID');
        $this->db->bind(':companyID', $companyId);
        return $this->db->resultSet();
    }

    public function getAssignedLabourEmployees($companyId)
    {
        $this->db->query('SELECT u.userID, u.first_name, u.last_name, u.email, u.role, u.status, u.profile_picture
                          FROM company_labour_employees cle
                          JOIN users u ON cle.userID = u.userID
                          WHERE cle.companyID = :companyID');
        $this->db->bind(':companyID', $companyId);
        return $this->db->resultSet();
    }

    public function getAvailableSubcontractors()
    {
        $this->db->query('SELECT userID, first_name, last_name FROM users WHERE role = "Subcontractor" AND status = "Active"');
        return $this->db->resultSet();
    }

    public function getAvailableSubEmployees($excludeCompanyId = null)
    {
        $query = 'SELECT u.userID, u.first_name, u.last_name 
              FROM users u 
              WHERE u.role = "SubEmployee" 
              AND u.status = "Active"';

        // Only exclude sub-employees assigned to other companies
        if ($excludeCompanyId !== null) {
            $query .= ' AND (u.userID NOT IN (
                      SELECT ce.userID 
                      FROM company_employees ce 
                      WHERE ce.companyID != :companyID
                  ) OR u.userID IN (
                      SELECT ce.userID 
                      FROM company_employees ce 
                      WHERE ce.companyID = :companyID
                  ))';
        } else {
            $query .= ' AND u.userID NOT IN (
                      SELECT ce.userID 
                      FROM company_employees ce
                  )';
        }

        $this->db->query($query);
        if ($excludeCompanyId !== null) {
            $this->db->bind(':companyID', $excludeCompanyId);
        }
        return $this->db->resultSet();
    }

    public function getAvailableLabourEmployees($excludeCompanyId = null)
    {
        $query = 'SELECT u.userID, u.first_name, u.last_name 
                  FROM users u 
                  WHERE u.role = "LabourEmployee" 
                  AND u.status = "Active" 
                  AND u.userID NOT IN (
                      SELECT cle.userID 
                      FROM company_labour_employees cle
                  )';
        if ($excludeCompanyId !== null) {
            $query .= ' OR u.userID IN (
                          SELECT cle.userID 
                          FROM company_labour_employees cle 
                          WHERE cle.companyID = :companyID
                      )';
        }
        $this->db->query($query);
        if ($excludeCompanyId !== null) {
            $this->db->bind(':companyID', $excludeCompanyId);
        }
        return $this->db->resultSet();
    }

    public function logEvent($tableName, $operation, $recordId, $companyName, $oldData = null, $newData = null, $additionalInfo = null)
    {
        $this->db->query('INSERT INTO systemlog (TableName, Operation, RecordID, OldData, NewData, UserName, UserFullName, LogDateTime, AdditionalInfo)
                          VALUES (:tableName, :operation, :recordId, :oldData, :newData, :userName, :userFullName, CURRENT_TIMESTAMP, :additionalInfo)');
        $this->db->bind(':tableName', $tableName);
        $this->db->bind(':operation', $operation);
        $this->db->bind(':recordId', $recordId);
        $this->db->bind(':oldData', $oldData ? json_encode($oldData) : null);
        $this->db->bind(':newData', $newData ? json_encode($newData) : null);
        $this->db->bind(':userName', $_SESSION['user_email'] ?? 'Unknown');
        $this->db->bind(':userFullName', $companyName ?? 'Unknown');
        $this->db->bind(':additionalInfo', $additionalInfo);
        return $this->db->execute();
    }
}
?>