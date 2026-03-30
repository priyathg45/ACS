<?php
require_once __DIR__ . '/../classes/Database.php';

class ProjectService {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    public function addProject($name, $clientCompanyId, $description, $startDate, $endDate, $billingRate, $status, $superAdmin = null) {
        $conn = $this->db->getConn();
        $stmt = $conn->prepare(
            "INSERT INTO projects (name, client_company_id, description, startDate, endDate, billing_rate, status, super_admin, createdAt, updatedAt)
             VALUES (:name, :client_company_id, :description, :startDate, :endDate, :billing_rate, :status, :super_admin, NOW(), NOW())"
        );
        $stmt->execute([
            ':name' => $name,
            ':client_company_id' => $clientCompanyId,
            ':description' => $description ?: null,
            ':startDate' => $startDate,
            ':endDate' => $endDate,
            ':billing_rate' => $billingRate,
            ':status' => $status,
            ':super_admin' => $superAdmin ?: null
        ]);
        return $conn->lastInsertId();
    }

    public function updateProject($projectID, $name, $clientCompanyId, $description, $startDate, $endDate, $billingRate, $status, $superAdmin = null) {
        $conn = $this->db->getConn();
        $stmt = $conn->prepare(
            "UPDATE projects
             SET name = :name, client_company_id = :client_company_id, description = :description, startDate = :startDate,
                 endDate = :endDate, billing_rate = :billing_rate, status = :status, super_admin = :super_admin, updatedAt = NOW()
             WHERE projectID = :projectID"
        );
        $stmt->execute([
            ':projectID' => $projectID,
            ':name' => $name,
            ':client_company_id' => $clientCompanyId,
            ':description' => $description ?: null,
            ':startDate' => $startDate,
            ':endDate' => $endDate,
            ':billing_rate' => $billingRate,
            ':status' => $status,
            ':super_admin' => $superAdmin ?: null
        ]);
    }

    public function updateProjectStatus($projectID, $status) {
        $conn = $this->db->getConn();
        $validStatuses = ['Pending', 'InProgress', 'Completed', 'OnHold', 'Cancelled'];
        if (!in_array($status, $validStatuses)) {
            throw new Exception('Invalid status value: ' . $status);
        }
        if ($status === 'Completed' && !$this->canMarkProjectCompleted($projectID)) {
            throw new Exception('Cannot mark project as completed: not all jobs are completed.');
        }
        $stmt = $conn->prepare(
            "UPDATE projects
             SET status = :status, updatedAt = NOW()
             WHERE projectID = :projectID"
        );
        $stmt->execute([
            ':projectID' => $projectID,
            ':status' => $status
        ]);
    }

    public function canMarkProjectCompleted($projectID) {
        $conn = $this->db->getConn();
        $stmt = $conn->prepare(
            "SELECT COUNT(*) as total, SUM(CASE WHEN jobStatus = 'Completed' THEN 1 ELSE 0 END) as completed
             FROM jobs
             WHERE projectID = :projectID"
        );
        $stmt->execute([':projectID' => $projectID]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'] == 0 || $result['total'] == $result['completed'];
    }

    public function getPaginatedProjects($page, $perPage, $search = '', $owner = '') {
        $offset = ($page - 1) * $perPage;
        $search = trim($search ?? '');
        $owner = trim($owner ?? '');

        $conditions = [];
        if ($search !== '') {
            $conditions[] = "(p.name LIKE :search
                OR c.name LIKE :search
                OR p.description LIKE :search
                OR p.status LIKE :search
                OR p.super_admin LIKE :search)";
        }
        if ($owner !== '') {
            $conditions[] = 'p.super_admin = :owner';
        }

        $whereClause = '';
        if (!empty($conditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $conditions);
        }

        $sql = "
            SELECT p.*, c.name AS clientName
            FROM projects p
            LEFT JOIN companies c ON p.client_company_id = c.companyID
            $whereClause
            ORDER BY p.createdAt DESC
            LIMIT :perPage OFFSET :offset
        ";

        $this->db->query($sql);
        if ($search !== '') {
            $this->db->bind(':search', '%' . $search . '%');
        }
        if ($owner !== '') {
            $this->db->bind(':owner', $owner);
        }
        $this->db->bind(':perPage', $perPage, PDO::PARAM_INT);
        $this->db->bind(':offset', $offset, PDO::PARAM_INT);

        return $this->db->resultSet();
    }

    public function getTotalProjects($search = '', $owner = '') {
        $search = trim($search ?? '');
        $owner = trim($owner ?? '');

        $conditions = [];
        if ($search !== '') {
            $conditions[] = "(p.name LIKE :search
                OR c.name LIKE :search
                OR p.description LIKE :search
                OR p.status LIKE :search
                OR p.super_admin LIKE :search)";
        }
        if ($owner !== '') {
            $conditions[] = 'p.super_admin = :owner';
        }

        $whereClause = '';
        if (!empty($conditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $conditions);
        }

        $sql = "
            SELECT COUNT(p.projectID) as total
            FROM projects p
            LEFT JOIN companies c ON p.client_company_id = c.companyID
            $whereClause
        ";

        $this->db->query($sql);
        if ($search !== '') {
            $this->db->bind(':search', '%' . $search . '%');
        }
        if ($owner !== '') {
            $this->db->bind(':owner', $owner);
        }
        $row = $this->db->single();
        return $row ? intval($row->total) : 0;
    }

    public function getProjectById($projectID) {
        $this->db->query("SELECT * FROM projects WHERE projectID = :projectID");
        $this->db->bind(':projectID', $projectID);
        return $this->db->single();
    }

    public function getAllClients() {
        $this->db->query("SELECT companyID, name FROM companies WHERE company_type = 'Client' AND status = 'Active' ORDER BY name ASC");
        return $this->db->resultSet();
    }

    // NEW: count jobs per project
    public function getProjectJobCount(int $projectID): int {
        $conn = $this->db->getConn();
        $stmt = $conn->prepare("SELECT COUNT(*) FROM jobs WHERE projectID = :projectID");
        $stmt->execute([':projectID' => $projectID]);
        return (int)$stmt->fetchColumn();
    }

    // NEW: delete project, optionally cascading related data
    public function deleteProject(int $projectID, bool $force = false): bool {
        $conn = $this->db->getConn();
        $conn->beginTransaction();
        try {
            // Ensure project exists
            $stmt = $conn->prepare("SELECT projectID FROM projects WHERE projectID = :projectID");
            $stmt->execute([':projectID' => $projectID]);
            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                throw new Exception('Project not found.');
            }

            // Gather job IDs linked to project
            $stmt = $conn->prepare("SELECT jobID FROM jobs WHERE projectID = :projectID");
            $stmt->execute([':projectID' => $projectID]);
            $jobIDs = $stmt->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($jobIDs) && !$force) {
                throw new Exception('Cannot delete project: there are jobs associated with this project.');
            }

            if (!empty($jobIDs)) {
                $jobPH = implode(',', array_fill(0, count($jobIDs), '?'));

                // 1) Timesheets and related
                $tsStmt = $conn->prepare("SELECT timesheetID FROM timesheets WHERE jobID IN ($jobPH)");
                $tsStmt->execute($jobIDs);
                $timesheetIDs = $tsStmt->fetchAll(PDO::FETCH_COLUMN);

                if (!empty($timesheetIDs)) {
                    $tsPH = implode(',', array_fill(0, count($timesheetIDs), '?'));

                    $getPayrunAndPayslipIDs = $conn->prepare("
                        SELECT DISTINCT ptl.pay_run_id, ps.payslip_id
                        FROM payrun_timesheet_link ptl
                        JOIN payslips ps ON ptl.pay_run_id = ps.pay_run_id
                        WHERE ptl.timesheet_id IN ($tsPH)
                    ");
                    $getPayrunAndPayslipIDs->execute($timesheetIDs);
                    $relatedIDs = $getPayrunAndPayslipIDs->fetchAll(PDO::FETCH_ASSOC);

                    $payrunIDs = array_column($relatedIDs, 'pay_run_id');
                    $payslipIDs = array_column($relatedIDs, 'payslip_id');

                    if (!empty($payslipIDs)) {
                        $psPH = implode(',', array_fill(0, count($payslipIDs), '?'));
                        $delPayslips = $conn->prepare("DELETE FROM payslips WHERE payslip_id IN ($psPH)");
                        $delPayslips->execute($payslipIDs);
                    }

                    if (!empty($payrunIDs)) {
                        $prPH = implode(',', array_fill(0, count($payrunIDs), '?'));
                        $delPayruns = $conn->prepare("DELETE FROM pay_runs WHERE pay_run_id IN ($prPH)");
                        $delPayruns->execute($payrunIDs);
                    }

                    $delPayrunLinks = $conn->prepare("DELETE FROM payrun_timesheet_link WHERE timesheet_id IN ($tsPH)");
                    $delPayrunLinks->execute($timesheetIDs);

                    $delPoLinks = $conn->prepare("DELETE FROM po_timesheet_link WHERE timesheet_id IN ($tsPH)");
                    $delPoLinks->execute($timesheetIDs);

                    $delTsItems = $conn->prepare("DELETE FROM timesheet_items WHERE timesheetID IN ($tsPH)");
                    $delTsItems->execute($timesheetIDs);

                    $delTimesheets = $conn->prepare("DELETE FROM timesheets WHERE timesheetID IN ($tsPH)");
                    $delTimesheets->execute($timesheetIDs);
                }

                // 2) Chat data linked via job chatgroups
                $getGroups = $conn->prepare("SELECT groupID FROM chatgroups WHERE jobID IN ($jobPH)");
                $getGroups->execute($jobIDs);
                $groupIDs = $getGroups->fetchAll(PDO::FETCH_COLUMN);

                if (!empty($groupIDs)) {
                    $grpPH = implode(',', array_fill(0, count($groupIDs), '?'));

                    $delMrs = $conn->prepare("
                        DELETE mrs FROM message_read_status mrs
                        JOIN messages m ON mrs.messageID = m.messageID
                        WHERE m.groupID IN ($grpPH)
                    ");
                    $delMrs->execute($groupIDs);

                    $delMsgs = $conn->prepare("DELETE FROM messages WHERE groupID IN ($grpPH)");
                    $delMsgs->execute($groupIDs);

                    $delMembers = $conn->prepare("DELETE FROM chatgroup_members WHERE groupID IN ($grpPH)");
                    $delMembers->execute($groupIDs);

                    $delGroups = $conn->prepare("DELETE FROM chatgroups WHERE groupID IN ($grpPH)");
                    $delGroups->execute($groupIDs);
                }

                // 3) Job assignments
                $delAssignments = $conn->prepare("DELETE FROM job_assignments WHERE jobID IN ($jobPH)");
                $delAssignments->execute($jobIDs);

                // 4) Optionally clean job_expenses
                $delExpenses = $conn->prepare("DELETE FROM job_expenses WHERE job_id IN ($jobPH)");
                $delExpenses->execute($jobIDs);

                // 5) Finally delete jobs
                $delJobs = $conn->prepare("DELETE FROM jobs WHERE jobID IN ($jobPH)");
                $delJobs->execute($jobIDs);
            }

            $delProject = $conn->prepare("DELETE FROM projects WHERE projectID = :projectID");
            $delProject->execute([':projectID' => $projectID]);

            if ($delProject->rowCount() === 0) {
                throw new Exception('Project not deleted.');
            }

            $conn->commit();
            return true;
        } catch (Exception $e) {
            $conn->rollBack();
            throw $e;
        }
    }
}