<?php
require_once __DIR__ . '/../classes/Database.php';

class PayrollService {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    /**
     * Fetches all pay runs and their associated payslips for the history view.
     */
    public function getPayRunHistory() {
        $this->db->query("SELECT * FROM pay_runs ORDER BY id DESC");
        $runs = $this->db->resultSet();
        foreach ($runs as $run) {
            $this->db->query(
                "SELECT p.xero_payslip_id, e.name as employee_name 
                 FROM payslips p JOIN employees e ON p.employee_id = e.id 
                 WHERE p.pay_run_id = :id"
            );
            $this->db->bind(':id', $run->id);
            $run->payslips = $this->db->resultSet();
        }
        return $runs;
    }

    /**
     * Finds a locally stored pay run by its Xero ID to prevent duplicates.
     */
    public function findPayRunByXeroId($xeroId) {
        $this->db->query("SELECT id FROM pay_runs WHERE xero_pay_run_id = :xero_id");
        $this->db->bind(':xero_id', $xeroId);
        return $this->db->single();
    }

    /**
     * Creates a new pay run record in the local database.
     */
    public function createLocalPayRun($xeroId, $startDate, $endDate) {
        $this->db->query("INSERT INTO pay_runs (xero_pay_run_id, period_start_date, period_end_date, processed_at) VALUES (:xero_id, :start, :end, NOW())");
        $this->db->bind(':xero_id', $xeroId);
        $this->db->bind(':start', $startDate);
        $this->db->bind(':end', $endDate);
        $this->db->execute();
        return $this->db->getConn()->lastInsertId();
    }

    /**
     * Creates a new payslip record linked to a local pay run.
     */
    public function createLocalPayslip($localPayRunId, $timesheetId, $xeroPayslipId) {
        $this->db->query("INSERT INTO payslips (pay_run_id, timesheet_id, xero_payslip_id) VALUES (:pr_id, :ts_id, :xp_id)");
        $this->db->bind(':pr_id', $localPayRunId);
        $this->db->bind(':ts_id', $timesheetId);
        $this->db->bind(':xp_id', $xeroPayslipId);
        $this->db->execute();
        return $this->db->getConn()->lastInsertId();
    }

    /**
     * Creates a line item record for a local payslip.
     */
    public function createLocalPayslipLine($localPayslipId, $payItemId, $units, $costPerUnit) {
        $this->db->query("INSERT INTO payslip_lines (payslip_id, pay_item_id, units, cost_per_unit) VALUES (:p_id, :pi_id, :u, :cpu)");
        $this->db->bind(':p_id', $localPayslipId);
        $this->db->bind(':pi_id', $payItemId);
        $this->db->bind(':u', $units);
        $this->db->bind(':cpu', $costPerUnit);
        $this->db->execute();
    }

    /**
     * Gets all timesheets from the local DB that are approved but not yet processed.
     */
    public function getApprovedTimesheets() {
        $this->db->query("SELECT * FROM timesheets WHERE status = 'approved'");
        return $this->db->resultSet();
    }

    /**
     * Fetches the locally cached pay items.
     */
    public function getLocalPayItems() {
        $this->db->query("SELECT * FROM pay_items");
        return $this->db->resultSet();
    }

    /**
     * Gets an employee's record to find their Xero ID.
     */
    public function getEmployeeById($localEmployeeId) {
        $this->db->query("SELECT * FROM employees WHERE id = :id");
        $this->db->bind(':id', $localEmployeeId);
        return $this->db->single();
    }

    /**
     * Updates a timesheet's status to 'processed' after it's sent to Xero.
     */
    public function markTimesheetAsProcessed($timesheetId) {
        $this->db->query("UPDATE timesheets SET status = 'processed' WHERE id = :id");
        $this->db->bind(':id', $timesheetId);
        $this->db->execute();
    }
}