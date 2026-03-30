<?php

declare(strict_types=1);

require_once __DIR__ . '/../classes/Database.php';

class PayRunService
{
    public Database $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    /**
     * Gets a paginated list of all local pay runs.
     */
    public function getPaginatedPayRuns(int $limit, int $offset): array
    {
        $this->db->query("
            SELECT 
                pr.pay_run_id,
                pr.period_start_date,
                pr.period_end_date,
                pr.payment_date,
                pr.status,
                pr.xero_pay_run_id,
                COUNT(ps.payslip_id) AS payslip_count,
                SUM(ps.gross_amount) AS total_gross
            FROM pay_runs pr
            LEFT JOIN payslips ps ON pr.pay_run_id = ps.pay_run_id
            GROUP BY pr.pay_run_id
            ORDER BY pr.period_start_date DESC
            LIMIT :limit OFFSET :offset
        ");
        $this->db->bind(':limit', $limit);
        $this->db->bind(':offset', $offset);
        return $this->db->resultSet();
    }

    public function getPayRunCount(): int
    {
        $this->db->query("SELECT COUNT(*) as total FROM pay_runs");
        $result = $this->db->single();
        return (int) ($result->total ?? 0);
    }

    /**
     * Gets all details for a single pay run, including payslips and their lines.
     * Returns null if the pay run is not found.
     */
    public function getPayRunDetailsForXero(int $payRunId): ?object
    {
        try {
            // Get Pay Run Info
            $this->db->query("SELECT * FROM pay_runs WHERE pay_run_id = :id");
            $this->db->bind(':id', $payRunId);
            $payRun = $this->db->single();

            if (!$payRun) {
                return null;
            }

            // Get Payslips with Employee Info, INCLUDING ROLE
            $this->db->query("
                SELECT ps.*, u.first_name, u.last_name, u.email, u.role, u.profile_picture
                FROM payslips ps
                JOIN users u ON ps.employee_id = u.userID
                WHERE ps.pay_run_id = :id
            ");
            $this->db->bind(':id', $payRunId);
            $payslips = $this->db->resultSet() ?? [];

            // Get Payslip Lines for each Payslip
            foreach ($payslips as &$payslip) {
                $this->db->query("
                    SELECT line_description, hours, rate_applied, amount
                    FROM payslip_lines
                    WHERE payslip_id = :id
                ");
                $this->db->bind(':id', $payslip->payslip_id);
                $payslip->lines = $this->db->resultSet() ?? [];
            }

            $payRun->payslips = $payslips;
            return $payRun;
        } catch (Exception $e) {
            error_log("Error in getPayRunDetailsForXero for Pay Run ID {$payRunId}: " . $e->getMessage());
            // Re-throwing a more specific exception for the calling code to handle
            throw new Exception("Failed to retrieve pay run details.", 0, $e);
        }
    }

    /**
     * Updates the local database with IDs from Xero after processing.
     */
    public function updatePayRunWithXeroIds(int $localPayRunId, string $xeroPayRunId, array $payslipMappings): bool
    {
        $this->db->beginTransaction();
        try {
            // Update the pay_runs table
            $this->db->query("UPDATE pay_runs SET xero_pay_run_id = :xero_id, status = 'SENT_TO_XERO' WHERE pay_run_id = :local_id");
            $this->db->bind(':xero_id', $xeroPayRunId);
            $this->db->bind(':local_id', $localPayRunId);
            $this->db->execute();

            // Update each payslip
            foreach ($payslipMappings as $localPayslipId => $xeroPayslipId) {
                $this->db->query("UPDATE payslips SET xero_payslip_id = :xero_id WHERE payslip_id = :local_id");
                $this->db->bind(':xero_id', $xeroPayslipId);
                $this->db->bind(':local_id', $localPayslipId);
                $this->db->execute();
            }
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error in updatePayRunWithXeroIds for Pay Run ID {$localPayRunId}: " . $e->getMessage());
            throw $e;
        }
    }

    public function getTimesheetsByJobId(int $jobID): array
    {
        try {
            $this->db->query("
                SELECT 
                    t.timesheetID,
                    t.userID,
                    t.jobID,
                    t.total_regular_hours,
                    t.total_overtime_1_5_hours,
                    t.total_overtime_2_0_hours,
                    t.total_travel_time_hours,
                    t.total_parking_cost,
                    t.total_other_reimbursable_expenses,
                    t.total_shift_allowance_30_hours,
                    t.total_shift_allowance_100_hours,
                    t.status,
                    t.createdAt
                FROM timesheets t
                WHERE t.jobID = :jobID
                AND t.status IN ('Approved','ProcessedForPayroll','ProcessedForPO')
                ORDER BY t.createdAt DESC;
            ");
            $this->db->bind(':jobID', $jobID);
            return $this->db->resultSet() ?? [];
        } catch (Exception $e) {
            error_log("Error in getTimesheetsByJobId for job {$jobID}: " . $e->getMessage());
            throw $e;
        }
    }

    public function getTimesheetItemsByTimesheetId(int $timesheetID): array
    {
        try {
            $this->db->query("
                SELECT 
                    ti.itemID,
                    ti.timesheetID,
                    ti.work_date,
                    ti.regular_hours,
                    ti.overtime_1_5_hours,
                    ti.overtime_2_0_hours,
                    ti.travel_time_hours,
                    ti.parking_cost,
                    ti.other_reimbursable_expenses,
                    ti.meal_allowance,
                    ti.site_allowance_1,
                    ti.shift_allowance_30_hours,
                    ti.shift_allowance_100_hours,
                    ti.roster_dayoff,
                    ti.annual_leave,
                    ti.sick_leave,
                    ti.school,
                    ti.public_holiday
                FROM timesheet_items ti
                WHERE ti.timesheetID = :timesheetID
                ORDER BY ti.work_date ASC
            ");
            $this->db->bind(':timesheetID', $timesheetID);
            return $this->db->resultSet() ?? [];
        } catch (Exception $e) {
            error_log("Error in getTimesheetItemsByTimesheetId for timesheet {$timesheetID}: " . $e->getMessage());
            throw $e;
        }
    }

    public function getPayRunsByJobId(int $jobID): array
    {
        try {
            $this->db->query("
                SELECT
                    pr.*,
                    SUM(ps.gross_amount) as total_gross_amount
                FROM pay_runs pr
                JOIN payslips ps ON pr.pay_run_id = ps.pay_run_id
                JOIN timesheets t ON ps.timesheetID = t.timesheetID
                WHERE t.jobID = :jobID
                GROUP BY pr.pay_run_id
                ORDER BY pr.period_start_date DESC
            ");
            $this->db->bind(':jobID', $jobID);
            return $this->db->resultSet() ?? [];
        } catch (Exception $e) {
            error_log("Error in getPayRunsByJobId for job {$jobID}: " . $e->getMessage());
            throw $e;
        }
    }

    public function getSummaryPayRunsByJobId(int $jobID): array
    {
        try {
            $this->db->query("
                SELECT
                    pr.pay_run_id,
                    pr.period_start_date,
                    pr.period_end_date,
                    pr.payment_date,
                    pr.status,
                    SUM(ps.gross_amount) as total_gross_amount
                FROM pay_runs pr
                JOIN payrun_timesheet_link ptl ON pr.pay_run_id = ptl.pay_run_id
                JOIN timesheets t ON ptl.timesheet_id = t.timesheetID
                JOIN payslips ps ON pr.pay_run_id = ps.pay_run_id
                WHERE t.jobID = :jobID
                GROUP BY pr.pay_run_id
                ORDER BY pr.period_start_date DESC
            ");
            $this->db->bind(':jobID', $jobID);
            return $this->db->resultSet() ?? [];
        } catch (Exception $e) {
            error_log("Error in getSummaryPayRunsByJobId for job {$jobID}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Deletes payslip lines by description for a given employee in a pay run.
     * If no lines remain for a payslip, the payslip is deleted.
     * If no payslips remain in the pay run, the pay run is deleted.
     * Returns counts of affected items.
     */
    public function deletePayslipLinesByDescription(int $payRunId, int $employeeId, string $lineDescription): array
    {
        $lineDescription = trim($lineDescription);
        if ($payRunId <= 0 || $employeeId <= 0 || $lineDescription === '') {
            throw new InvalidArgumentException('Invalid pay run, employee, or line description provided.');
        }

        $this->db->beginTransaction();
        try {
            // Find the specific payslip for this employee in this pay run
            $this->db->query("
                SELECT payslip_id FROM payslips
                WHERE pay_run_id = :pay_run_id AND employee_id = :employee_id
            ");
            $this->db->bind(':pay_run_id', $payRunId);
            $this->db->bind(':employee_id', $employeeId);
            $payslip = $this->db->single();

            if (!$payslip) {
                $this->db->rollBack();
                throw new Exception('No matching payslip found for this employee and pay run.');
            }
            $payslipId = (int)$payslip->payslip_id;

            // Permanently delete the specified payslip lines
            $this->db->query("
                DELETE FROM payslip_lines
                WHERE payslip_id = :payslip_id AND line_description = :line_description
            ");
            $this->db->bind(':payslip_id', $payslipId);
            $this->db->bind(':line_description', $lineDescription);
            $this->db->execute();
            $affectedLines = $this->db->rowCount();

            if ($affectedLines === 0) {
                $this->db->rollBack();
                throw new Exception('No matching payslip lines were found for deletion.');
            }

            // Recalculate the gross amount for the affected payslip
            $this->db->query("
                UPDATE payslips
                SET gross_amount = (
                    SELECT COALESCE(SUM(amount), 0) FROM payslip_lines WHERE payslip_id = :payslip_id
                )
                WHERE payslip_id = :payslip_id
            ");
            $this->db->bind(':payslip_id', $payslipId);
            $this->db->execute();

            // Check if any lines remain for the payslip
            $this->db->query("SELECT COUNT(*) as line_count FROM payslip_lines WHERE payslip_id = :payslip_id");
            $this->db->bind(':payslip_id', $payslipId);
            $lineCountResult = $this->db->single();
            $remainingLines = (int)($lineCountResult->line_count ?? 0);

            // If no lines remain, delete the payslip
            if ($remainingLines === 0) {
                $this->db->query("DELETE FROM payslips WHERE payslip_id = :payslip_id");
                $this->db->bind(':payslip_id', $payslipId);
                $this->db->execute();
            }

            // Check if any payslips remain in the pay run
            $this->db->query("SELECT COUNT(*) as payslip_count FROM payslips WHERE pay_run_id = :pay_run_id");
            $this->db->bind(':pay_run_id', $payRunId);
            $payslipCountResult = $this->db->single();
            $remainingPayslips = (int)($payslipCountResult->payslip_count ?? 0);

            $payRunDeleted = false;
            // If no payslips remain, delete the entire pay run
            if ($remainingPayslips === 0) {
                $this->db->query("DELETE FROM pay_runs WHERE pay_run_id = :pay_run_id");
                $this->db->bind(':pay_run_id', $payRunId);
                $this->db->execute();
                $payRunDeleted = true;
            }

            $this->db->commit();

            return [
                'affected_lines' => $affectedLines,
                'pay_run_deleted' => $payRunDeleted
            ];
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}