<?php

class ReportService
{
    private $db;

    public function __construct()
    {
        try {
            $this->db = new Database();
            error_log("ReportService: Database connection initialized successfully.");
        } catch (Exception $e) {
            error_log("ReportService: Failed to initialize database connection - " . $e->getMessage());
            throw new Exception('Database connection failed.');
        }
    }

    public function getEmployeeScheduleReport($startDate, $endDate)
    {
        error_log("ReportService: Starting getEmployeeScheduleReport with startDate=$startDate, endDate=$endDate");
        try {
            // Fetch Direct, Sub, and Contractor users with their related company context
            $this->db->query("
                SELECT
                    u.userID,
                    CONCAT(u.first_name, ' ', u.last_name) AS name,
                    u.role,
                    u.profile_picture,
                    u.super_admin,
                    c.name AS company_name,
                    c.companyID,
                    sc.companyID AS owned_company_id,
                    sc.name AS owned_company_name
                FROM users u
                LEFT JOIN company_employees ce ON u.userID = ce.userID
                LEFT JOIN companies c ON ce.companyID = c.companyID
                LEFT JOIN companies sc ON sc.subcontractorID = u.userID
                WHERE u.role IN ('DirectEmployee', 'SubEmployee', 'Subcontractor', 'LabourEmployee', 'Admin')
                  AND u.status = 'Active'
                ORDER BY
                    CASE 
                        WHEN u.role = 'Admin' THEN 0 
                        WHEN u.role = 'DirectEmployee' THEN 1
                        ELSE 2 
                    END,
                    COALESCE(c.name, sc.name, u.last_name, u.first_name),
                    u.last_name,
                    u.first_name
            ");
            $employees = $this->db->resultSet();

            // Fetch all job assignments within the date range
            $this->db->query("
            SELECT
                ja.userID,
                j.title,
                DATE(ja.startTime) AS job_date
            FROM job_assignments ja
            JOIN jobs j ON ja.jobID = j.jobID
            WHERE DATE(ja.startTime) BETWEEN :start_date AND :end_date
        ");
            $this->db->bind(':start_date', $startDate);
            $this->db->bind(':end_date', $endDate);
            $assignmentsResult = $this->db->resultSet();

            // Create a map of assignments for easy lookup
            $assignmentsMap = [];
            foreach ($assignmentsResult as $assignment) {
                $job_date = $assignment->job_date;
                if (!isset($assignmentsMap[$assignment->userID][$job_date])) {
                    $assignmentsMap[$assignment->userID][$job_date] = $assignment->title;
                } else {
                    // Handle multiple assignments on the same date by concatenating titles
                    $assignmentsMap[$assignment->userID][$job_date] .= ", " . $assignment->title;
                }
            }

            // Fetch leave assignments overlapping the requested date range
            $this->db->query("
                SELECT
                    la.userID,
                    la.assignmentType,
                    la.startTime,
                    la.endTime
                FROM leave_assignments la
                WHERE DATE(la.startTime) <= :end_date
                  AND DATE(la.endTime) >= :start_date
            ");
            $this->db->bind(':start_date', $startDate);
            $this->db->bind(':end_date', $endDate);
            $leaveAssignments = $this->db->resultSet();

            // Map leave days per user so we can display them in the calendar
            $leaveMap = [];
            foreach ($leaveAssignments as $leave) {
                $leaveStart = new DateTime($leave->startTime);
                $leaveEnd = new DateTime($leave->endTime);

                // Clamp to the report range and walk day-by-day
                $rangeStart = (clone $leaveStart);
                $rangeEnd = (clone $leaveEnd);
                $reportStart = new DateTime($startDate . ' 00:00:00');
                $reportEnd = new DateTime($endDate . ' 23:59:59');

                if ($rangeStart->getTimestamp() < $reportStart->getTimestamp()) {
                    $rangeStart = clone $reportStart;
                }
                if ($rangeEnd->getTimestamp() > $reportEnd->getTimestamp()) {
                    $rangeEnd = clone $reportEnd;
                }

                $rangeStart->setTime(0, 0, 0);
                $rangeEnd->setTime(0, 0, 0);

                $period = new DatePeriod($rangeStart, new DateInterval('P1D'), (clone $rangeEnd)->modify('+1 day'));
                foreach ($period as $date) {
                    $dateString = $date->format('Y-m-d');
                    $label = 'Leave';
                    if (!empty($leave->assignmentType)) {
                        $label .= ' - ' . $leave->assignmentType;
                    }
                    $leaveMap[$leave->userID][$dateString][] = $label;
                }
            }

            // Structure the final data
            $reportData = [
                'direct_employees' => [],
                'sub_contractors' => []
            ];
            $subContractorGroups = [];

            // Build an array of dates for the report period (inclusive) to avoid iterator exhaustion
            $period = new DatePeriod(
                new DateTime($startDate),
                new DateInterval('P1D'),
                (new DateTime($endDate))->modify('+1 day')
            );

            $periodDates = [];
            foreach ($period as $date) {
                $periodDates[] = $date->format('Y-m-d');
            }

            foreach ($employees as $employee) {
                $employeeData = [
                    'name' => $employee->name,
                    'role' => $employee->role,
                    'profile_picture' => $employee->profile_picture,
                    'super_admin' => $employee->super_admin,
                    'assignments' => [],
                    'is_contractor' => $employee->role === 'Subcontractor'
                ];

                // Populate assignments for each day in the period, giving leave precedence
                foreach ($periodDates as $dateString) {
                    if (!empty($leaveMap[$employee->userID][$dateString])) {
                        $uniqueLeaves = array_unique($leaveMap[$employee->userID][$dateString]);
                        $employeeData['assignments'][$dateString] = implode(' / ', $uniqueLeaves);
                        continue;
                    }

                    $employeeData['assignments'][$dateString] = $assignmentsMap[$employee->userID][$dateString] ?? 'Unassigned';
                }

                if ($employee->role === 'DirectEmployee' || $employee->role === 'Admin') {
                    $reportData['direct_employees'][] = $employeeData;
                    continue;
                }

                $companyName = $employee->company_name
                    ?: $employee->owned_company_name
                        ?: 'Uncategorized Sub-Employees';

                if (!isset($subContractorGroups[$companyName])) {
                    $subContractorGroups[$companyName] = [
                        'company_name' => $companyName,
                        'owner' => null,
                        'employees' => []
                    ];
                }

                if ($employeeData['is_contractor']) {
                    $subContractorGroups[$companyName]['owner'] = $employeeData;
                } else {
                    $subContractorGroups[$companyName]['employees'][] = $employeeData;
                }
            }

            if (!empty($reportData['direct_employees'])) {
                usort($reportData['direct_employees'], function ($a, $b) {
                    return strcasecmp($a['name'], $b['name']);
                });
            }

            ksort($subContractorGroups, SORT_NATURAL | SORT_FLAG_CASE);

            foreach ($subContractorGroups as $group) {
                $employeesList = [];

                if (!empty($group['owner'])) {
                    $employeesList[] = $group['owner'];
                }

                if (!empty($group['employees'])) {
                    usort($group['employees'], function ($a, $b) {
                        return strcasecmp($a['name'], $b['name']);
                    });
                    $employeesList = array_merge($employeesList, $group['employees']);
                }

                $reportData['sub_contractors'][] = [
                    'company_name' => $group['company_name'],
                    'employees' => $employeesList
                ];
            }

            error_log("ReportService: getEmployeeScheduleReport completed successfully.");
            return $reportData;

        } catch (Exception $e) {
            error_log("ReportService: Error in getEmployeeScheduleReport - " . $e->getMessage() . "\nStack trace: " . $e->getTraceAsString());
            throw $e;
        }
    }

    public function getUserReport($page = 1, $perPage = 15, $search = '', $startDate = null, $endDate = null)
    {
        error_log("ReportService: Starting getUserReport with page=$page, perPage=$perPage, search=$search, startDate=$startDate, endDate=$endDate");
        try {
            $offset = ($page - 1) * $perPage;
            $search = '%' . $search . '%';

            // Main query
            $this->db->query("
                SELECT 
                    u.userID,
                    CONCAT(u.first_name, ' ', u.last_name) AS employee_name,
                    u.role AS employee_type,
                    c.name AS company_name,
                    j.jobStatus AS job_status,
                    j.title AS job_title
                FROM users u
                LEFT JOIN company_employees ce ON u.userID = ce.userID 
                    AND u.role = 'SubEmployee'
                LEFT JOIN companies c ON ce.companyID = c.companyID
                LEFT JOIN job_assignments ja ON u.userID = ja.userID
                LEFT JOIN jobs j ON ja.jobID = j.jobID
                WHERE u.role IN ('DirectEmployee', 'SubEmployee')
                    AND CONCAT(u.first_name, ' ', u.last_name) LIKE :search
                    AND (
                        :start_date IS NULL 
                        OR (
                            j.dates IS NOT NULL 
                            AND JSON_LENGTH(j.dates) > 0 
                            AND EXISTS (
                                SELECT 1 
                                FROM JSON_TABLE(
                                    j.dates, 
                                    '$[*]' COLUMNS (job_date DATE PATH '$')
                                ) AS jt
                                WHERE jt.job_date >= :start_date
                            )
                        )
                    )
                    AND (
                        :end_date IS NULL 
                        OR (
                            j.dates IS NOT NULL 
                            AND JSON_LENGTH(j.dates) > 0 
                            AND EXISTS (
                                SELECT 1 
                                FROM JSON_TABLE(
                                    j.dates, 
                                    '$[*]' COLUMNS (job_date DATE PATH '$')
                                ) AS jt
                                WHERE jt.job_date <= :end_date
                            )
                        )
                    )
                GROUP BY u.userID, u.first_name, u.last_name, u.role, c.name, j.jobStatus, j.title
                ORDER BY u.first_name ASC
                LIMIT :perPage OFFSET :offset
            ");

            $this->db->bind(':search', $search);
            $this->db->bind(':start_date', $startDate ?: null);
            $this->db->bind(':end_date', $endDate ?: null);
            $this->db->bind(':perPage', $perPage, PDO::PARAM_INT);
            $this->db->bind(':offset', $offset, PDO::PARAM_INT);
            $results = $this->db->resultSet();

            // Count total records
            $this->db->query("
                SELECT COUNT(DISTINCT u.userID) AS total
                FROM users u
                LEFT JOIN job_assignments ja ON u.userID = ja.userID
                LEFT JOIN jobs j ON ja.jobID = j.jobID
                WHERE u.role IN ('DirectEmployee', 'SubEmployee')
                    AND CONCAT(u.first_name, ' ', u.last_name) LIKE :search
                    AND (
                        :start_date IS NULL 
                        OR (
                            j.dates IS NOT NULL 
                            AND JSON_LENGTH(j.dates) > 0 
                            AND EXISTS (
                                SELECT 1 
                                FROM JSON_TABLE(
                                    j.dates, 
                                    '$[*]' COLUMNS (job_date DATE PATH '$')
                                ) AS jt
                                WHERE jt.job_date >= :start_date
                            )
                        )
                    )
                    AND (
                        :end_date IS NULL 
                        OR (
                            j.dates IS NOT NULL 
                            AND JSON_LENGTH(j.dates) > 0 
                            AND EXISTS (
                                SELECT 1 
                                FROM JSON_TABLE(
                                    j.dates, 
                                    '$[*]' COLUMNS (job_date DATE PATH '$')
                                ) AS jt
                                WHERE jt.job_date <= :end_date
                            )
                        )
                    )
            ");
            $this->db->bind(':search', $search);
            $this->db->bind(':start_date', $startDate ?: null);
            $this->db->bind(':end_date', $endDate ?: null);
            $total = $this->db->single()->total;

            $report = [];
            foreach ($results as $row) {
                $report[] = [
                    'userID' => $row->userID,
                    'employee_name' => $row->employee_name ?: '-',
                    'employee_type' => $row->employee_type ?: '-',
                    'company_name' => $row->company_name ?: '-',
                    'job_status' => $row->job_status ?: '-',
                    'job_title' => $row->job_title ?: '-'
                ];
            }

            error_log("ReportService: getUserReport completed with " . count($report) . " records, total=$total.");
            return ['data' => $report, 'total' => $total];
        } catch (Exception $e) {
            error_log("ReportService: Error in getUserReport - " . $e->getMessage() . "\nStack trace: " . $e->getTraceAsString());
            throw $e;
        }
    }

    public function getJobReport($page = 1, $perPage = 15, $search = '', $startDate = null, $endDate = null)
    {
        error_log("ReportService: Starting getJobReport with page=$page, perPage=$perPage, search=$search, startDate=$startDate, endDate=$endDate");
        try {
            $offset = ($page - 1) * $perPage;
            $search = '%' . $search . '%';

            // Main query
            $this->db->query("
                SELECT 
                    j.jobID,
                    j.title AS job_title,
                    j.jobStatus AS job_status,
                    COALESCE(c.name, 'Direct Employee') AS company_name,
                    GROUP_CONCAT(DISTINCT CONCAT(u.first_name, ' ', u.last_name) SEPARATOR ', ') AS assigned_employees,
                    GROUP_CONCAT(DISTINCT jt.job_date SEPARATOR ',') AS job_dates
                FROM jobs j
                LEFT JOIN job_assignments ja ON j.jobID = ja.jobID
                LEFT JOIN users u ON ja.userID = u.userID
                LEFT JOIN company_employees ce ON u.userID = ce.userID AND u.role = 'SubEmployee'
                LEFT JOIN companies c ON ce.companyID = c.companyID
                LEFT JOIN JSON_TABLE(
                    j.dates,
                    '$[*]' COLUMNS (job_date DATE PATH '$')
                ) jt ON 1=1
                WHERE j.title LIKE :search
                    AND (
                        :start_date IS NULL 
                        OR EXISTS (
                            SELECT 1 
                            FROM JSON_TABLE(j.dates, '$[*]' COLUMNS (d DATE PATH '$')) AS jt_filter
                            WHERE jt_filter.d >= :start_date
                        )
                    )
                    AND (
                        :end_date IS NULL 
                        OR EXISTS (
                            SELECT 1 
                            FROM JSON_TABLE(j.dates, '$[*]' COLUMNS (d DATE PATH '$')) AS jt_filter
                            WHERE jt_filter.d <= :end_date
                        )
                    )
                GROUP BY j.jobID, j.title, j.jobStatus
                ORDER BY j.title ASC
                LIMIT :perPage OFFSET :offset
            ");

            $this->db->bind(':search', $search);
            $this->db->bind(':start_date', $startDate ?: null);
            $this->db->bind(':end_date', $endDate ?: null);
            $this->db->bind(':perPage', $perPage, PDO::PARAM_INT);
            $this->db->bind(':offset', $offset, PDO::PARAM_INT);
            $results = $this->db->resultSet();

            // Count total records
            $this->db->query("
                SELECT COUNT(DISTINCT j.jobID) AS total
                FROM jobs j
                WHERE j.title LIKE :search
                    AND (
                        :start_date IS NULL 
                        OR EXISTS (
                            SELECT 1 
                            FROM JSON_TABLE(j.dates, '$[*]' COLUMNS (d DATE PATH '$')) AS jt_filter
                            WHERE jt_filter.d >= :start_date
                        )
                    )
                    AND (
                        :end_date IS NULL 
                        OR EXISTS (
                            SELECT 1 
                            FROM JSON_TABLE(j.dates, '$[*]' COLUMNS (d DATE PATH '$')) AS jt_filter
                            WHERE jt_filter.d <= :end_date
                        )
                    )
            ");
            $this->db->bind(':search', $search);
            $this->db->bind(':start_date', $startDate ?: null);
            $this->db->bind(':end_date', $endDate ?: null);
            $total = $this->db->single()->total;

            $report = [];
            foreach ($results as $row) {
                $report[] = [
                    'jobID' => $row->jobID,
                    'job_title' => $row->job_title ?: '-',
                    'job_status' => $row->job_status ?: '-',
                    'company_name' => $row->company_name ?: '-',
                    'assigned_employees' => $row->assigned_employees ?: 'No employees assigned',
                    'job_dates' => $row->job_dates ?: '-'
                ];
            }

            error_log("ReportService: getJobReport completed with " . count($report) . " records, total=$total.");
            return ['data' => $report, 'total' => $total];
        } catch (Exception $e) {
            error_log("ReportService: Error in getJobReport - " . $e->getMessage() . "\nStack trace: " . $e->getTraceAsString());
            throw $e;
        }
    }

    public function getJobsList()
    {
        error_log("ReportService: Starting getJobsList");
        try {
            $this->db->query("
                SELECT jobID, title
                FROM jobs
                ORDER BY title ASC
            ");
            $results = $this->db->resultSet();
            error_log("ReportService: getJobsList completed with " . count($results) . " records.");
            return $results;
        } catch (Exception $e) {
            error_log("ReportService: Error in getJobsList - " . $e->getMessage() . "\nStack trace: " . $e->getTraceAsString());
            throw $e;
        }
    }

    public function getJobSummary($jobID)
    {
        error_log("ReportService: Starting getJobSummary for jobID=$jobID");
        try {
            $reportData = [
                'pay_runs' => [],
                'invoices' => []
            ];

            // Fetch Pay Runs
            $this->db->query("
                SELECT 
                    pr.pay_run_id,
                    pr.period_start_date,
                    pr.period_end_date,
                    pr.payment_date,
                    pr.status,
                    SUM(pl.amount) AS gross_amount
                FROM pay_runs pr
                JOIN payslips ps ON pr.pay_run_id = ps.pay_run_id
                JOIN payslip_lines pl ON ps.payslip_id = pl.payslip_id
                JOIN payrun_timesheet_link ptl ON pr.pay_run_id = ptl.pay_run_id
                JOIN timesheets t ON ptl.timesheet_id = t.timesheetID
                WHERE t.jobID = :jobID
                GROUP BY pr.pay_run_id
            ");
            $this->db->bind(':jobID', $jobID);
            $reportData['pay_runs'] = $this->db->resultSet();

            // Fetch Invoices
            $this->db->query("
                SELECT 
                    i.invoice_id,
                    i.invoice_number,
                    i.invoice_date,
                    i.due_date,
                    i.status,
                    i.subtotal,
                    i.gst_amount,
                    i.total_amount,
                    c.name AS company_name
                FROM invoices i
                JOIN companies c ON i.client_company_id = c.companyID
                WHERE i.invoice_id IN (
                    SELECT DISTINCT ii.invoice_id 
                    FROM invoice_items ii 
                    WHERE ii.job_id = :jobID
                )
                GROUP BY i.invoice_id
            ");
            $this->db->bind(':jobID', $jobID);
            $reportData['invoices'] = $this->db->resultSet();

            // Fetch Invoice Items
            $this->db->query("
                SELECT 
                    ii.invoice_item_id,
                    ii.invoice_id,
                    ii.job_id,
                    ii.description,
                    ii.quantity,
                    ii.unit_price,
                    ii.amount
                FROM invoice_items ii
                WHERE ii.job_id = :jobID
            ");
            $this->db->bind(':jobID', $jobID);
            $reportData['invoice_items'] = $this->db->resultSet();

            error_log("ReportService: getJobSummary completed successfully for jobID=$jobID");
            return $reportData;
        } catch (Exception $e) {
            error_log("ReportService: Error in getJobSummary - " . $e->getMessage() . "\nStack trace: " . $e->getTraceAsString());
            throw $e;
        }
    }

    public function getProfitabilityReport($startDate, $endDate, $jobIDs = [], $jobStatus = null)
    {
        error_log("ReportService: Starting getProfitabilityReport with startDate=$startDate, endDate=$endDate, jobIDs=" . json_encode($jobIDs) . ", jobStatus=$jobStatus");
        try {
            $report = [
                'jobs' => [],
                'payruns' => [],
                'invoices' => []
            ];

            $whereClauses = ["jt.job_date BETWEEN :start_date AND :end_date"];
            $queryParams = [
                ':start_date' => $startDate,
                ':end_date' => $endDate
            ];

            if (!empty($jobIDs)) {
                if (is_string($jobIDs)) $jobIDs = explode(',', $jobIDs);
                $jobIDPlaceholders = [];
                foreach ($jobIDs as $index => $id) {
                    $placeholder = ":filterJobID_" . $index;
                    $jobIDPlaceholders[] = $placeholder;
                    $queryParams[$placeholder] = $id;
                }
                $whereClauses[] = "j.jobID IN (" . implode(',', $jobIDPlaceholders) . ")";
            }

            if ($jobStatus !== null && $jobStatus !== 'All' && !empty($jobStatus)) {
                $whereClauses[] = "j.jobStatus = :job_status";
                $queryParams[':job_status'] = $jobStatus;
            }

            $sqlJobs = "
                SELECT j.jobID, j.title, jt.job_date AS date, j.jobStatus
                FROM jobs j
                JOIN JSON_TABLE(j.dates, '$[*]' COLUMNS (job_date DATE PATH '$')) AS jt ON 1=1
                WHERE " . implode(' AND ', $whereClauses) . "
                GROUP BY j.jobID, j.title, j.jobStatus, jt.job_date
                ORDER BY jt.job_date, j.jobID";
            $this->db->query($sqlJobs);
            foreach ($queryParams as $key => $value) $this->db->bind($key, $value);
            $report['jobs'] = $this->db->resultSet();

            $jobIDsFound = array_unique(array_column($report['jobs'], 'jobID'));
            if (empty($jobIDsFound)) return $report;

            $jobIDPlaceholdersForIn = [];
            $bindParamsForIn = [':start_date' => $startDate, ':end_date' => $endDate];
            foreach ($jobIDsFound as $index => $id) {
                $placeholder = ":inJobID_" . $index;
                $jobIDPlaceholdersForIn[] = $placeholder;
                $bindParamsForIn[$placeholder] = $id;
            }
            $jobIDsStringForIn = implode(',', $jobIDPlaceholdersForIn);

            $sqlPayRuns = "
                SELECT pr.pay_run_id, pr.period_start_date, pr.period_end_date, pr.payment_date, pr.status, SUM(pl.amount) AS total_gross, t.jobID
                FROM pay_runs pr
                JOIN payslips ps ON pr.pay_run_id = ps.pay_run_id
                JOIN payslip_lines pl ON ps.payslip_id = pl.payslip_id
                JOIN payrun_timesheet_link ptl ON pr.pay_run_id = ptl.pay_run_id
                JOIN timesheets t ON ptl.timesheet_id = t.timesheetID
                WHERE t.jobID IN (" . $jobIDsStringForIn . ") AND pr.period_end_date BETWEEN :start_date AND :end_date
                GROUP BY pr.pay_run_id, t.jobID ORDER BY pr.period_start_date ASC";
            $this->db->query($sqlPayRuns);
            foreach ($bindParamsForIn as $key => $value) $this->db->bind($key, $value);
            $report['payruns'] = $this->db->resultSet();

            $sqlInvoices = "
                SELECT i.invoice_id, i.invoice_number, i.invoice_date, i.total_amount, i.status, ii.job_id AS jobID
                FROM invoices i
                JOIN invoice_items ii ON i.invoice_id = ii.invoice_id
                WHERE ii.job_id IN (" . $jobIDsStringForIn . ") AND i.invoice_date BETWEEN :start_date AND :end_date
                GROUP BY i.invoice_id, ii.job_id ORDER BY i.invoice_date ASC";
            $this->db->query($sqlInvoices);
            foreach ($bindParamsForIn as $key => $value) $this->db->bind($key, $value);
            $report['invoices'] = $this->db->resultSet();

            $sqlInvoiceItems = "
                SELECT ii.*, i.invoice_number, i.status AS invoice_status, c.name AS company_name
                FROM invoice_items ii
                JOIN invoices i ON ii.invoice_id = i.invoice_id
                JOIN companies c ON i.client_company_id = c.companyID
                WHERE ii.job_id IN (" . $jobIDsStringForIn . ") AND i.invoice_date BETWEEN :start_date AND :end_date";
            $this->db->query($sqlInvoiceItems);
            foreach ($bindParamsForIn as $key => $value) $this->db->bind($key, $value);
            $report['invoice_items'] = $this->db->resultSet();

            error_log("ReportService: getProfitabilityReport completed successfully.");
            return $report;

        } catch (Exception $e) {
            error_log("ReportService: Error in getProfitabilityReport - " . $e->getMessage() . "\nStack trace: " . $e->getTraceAsString());
            throw $e;
        }
    }

    public function getEmployeesWithTimesheetsForJob($jobID)
    {
        error_log("ReportService: Starting getEmployeesWithTimesheetsForJob for jobID=$jobID");
        try {
            $this->db->query("
            SELECT DISTINCT u.userID, CONCAT(u.first_name, ' ', u.last_name) AS employee_name, u.role, c.name AS company_name
            FROM users u
            LEFT JOIN company_employees ce ON u.userID = ce.userID AND u.role = 'SubEmployee'
            LEFT JOIN companies c ON ce.companyID = c.companyID
            JOIN timesheets t ON u.userID = t.userID
            WHERE t.jobID = :jobID AND t.status IN ('Approved', 'ProcessedForPayroll', 'ProcessedForPO')
            ORDER BY u.first_name, u.last_name
        ");
            $this->db->bind(':jobID', $jobID);
            $results = $this->db->resultSet();
            error_log("ReportService: getEmployeesWithTimesheetsForJob completed with " . count($results) . " records.");
            return array_map(fn($row) => ['userID' => $row->userID, 'employee_name' => $row->employee_name, 'role' => $row->role, 'company_name' => $row->company_name], $results);
        } catch (Exception $e) {
            error_log("ReportService: Error in getEmployeesWithTimesheetsForJob - " . $e->getMessage());
            throw $e;
        }
    }

    public function getEmployeeTimesheetForJob($jobID, $userID)
    {
        error_log("ReportService: Starting getEmployeeTimesheetForJob for jobID=$jobID, userID=$userID");
        try {
            $this->db->query("
            SELECT t.*, u.first_name, u.last_name, j.title AS job_name
            FROM timesheets t
            JOIN users u ON t.userID = u.userID
            LEFT JOIN jobs j ON t.jobID = j.jobID
            WHERE t.userID = :userID AND t.jobID = :jobID AND t.status IN ('Approved', 'ProcessedForPayroll', 'ProcessedForPO')
        ");
            $this->db->bind(':jobID', $jobID);
            $this->db->bind(':userID', $userID);
            $timesheet = $this->db->single();

            if ($timesheet) {
                $this->db->query("SELECT * FROM timesheet_items WHERE timesheetID = :timesheetID ORDER BY work_date ASC");
                $this->db->bind(':timesheetID', $timesheet->timesheetID);
                $timesheet->items = $this->db->resultSet();
                // Initialize totals
                foreach (['regular_hours', 'overtime_1_5_hours', 'overtime_2_0_hours', 'travel_time_hours', 'parking_cost', 'other_reimbursable_expenses', 'meal_allowance'] as $prop) {
                    $timesheet->{"total_$prop"} = 0;
                }
                foreach ($timesheet->items as $item) {
                    foreach (['regular_hours', 'overtime_1_5_hours', 'overtime_2_0_hours', 'travel_time_hours', 'parking_cost', 'other_reimbursable_expenses'] as $prop) {
                        $timesheet->{"total_$prop"} += floatval($item->$prop ?? 0);
                    }
                    if (property_exists($item, 'meal_allowance')) {
                        $timesheet->total_meal_allowance += floatval($item->meal_allowance ?? 0);
                    }
                }
            }

            error_log("ReportService: getEmployeeTimesheetForJob completed for jobID=$jobID, userID=$userID");
            return $timesheet ?: (object)[];
        } catch (Exception $e) {
            error_log("ReportService: Error in getEmployeeTimesheetForJob - " . $e->getMessage());
            throw $e;
        }
    }

    public function getAllTimesheetsForJob($jobID)
    {
        error_log("ReportService: Starting getAllTimesheetsForJob for jobID=$jobID");
        try {
            $this->db->query("
            SELECT ti.*, t.status AS timesheet_status, CONCAT(u.first_name, ' ', u.last_name) AS employee_name
            FROM timesheet_items ti
            JOIN timesheets t ON ti.timesheetID = t.timesheetID
            JOIN users u ON t.userID = u.userID
            WHERE t.jobID = :jobID AND t.status IN ('Approved', 'ProcessedForPayroll', 'ProcessedForPO')
            ORDER BY u.first_name, u.last_name, ti.work_date ASC
        ");
            $this->db->bind(':jobID', $jobID);
            $results = $this->db->resultSet();
            error_log("ReportService: getAllTimesheetsForJob completed with " . count($results) . " records for jobID=$jobID");
            return $results;
        } catch (Exception $e) {
            error_log("ReportService: Error in getAllTimesheetsForJob - " . $e->getMessage());
            throw $e;
        }
    }

    public function getMergedInvoicesByJobId($jobID)
    {
        error_log("ReportService: Starting getMergedInvoicesByJobId for jobID=$jobID");
        try {
            $this->db->query("
            SELECT i.*, c.name AS company_name
            FROM invoices i
            JOIN companies c ON i.client_company_id = c.companyID
            WHERE EXISTS (SELECT 1 FROM invoice_items ii WHERE ii.invoice_id = i.invoice_id AND ii.job_id = :jobID)
            ORDER BY i.invoice_number
        ");
            $this->db->bind(':jobID', $jobID);
            $invoices = $this->db->resultSet();

            $invoiceIds = array_map(fn($inv) => $inv->invoice_id, $invoices);
            if (empty($invoiceIds)) return [];

            $placeholders = implode(',', array_fill(0, count($invoiceIds), '?'));
            $this->db->query("SELECT * FROM invoice_items WHERE invoice_id IN ($placeholders)");
            foreach ($invoiceIds as $k => $id) $this->db->bind($k + 1, $id);
            $items = $this->db->resultSet();

            $itemsByInvoice = [];
            foreach ($items as $item) $itemsByInvoice[$item->invoice_id][] = $item;

            foreach ($invoices as &$invoice) {
                $invoice->line_items = $itemsByInvoice[$invoice->invoice_id] ?? [];
            }

            error_log("ReportService: getMergedInvoicesByJobId completed for jobID=$jobID");
            return $invoices;
        } catch (Exception $e) {
            error_log("ReportService: Error in getMergedInvoicesByJobId - " . $e->getMessage());
            throw $e;
        }
    }

    public function getJobClient($jobID)
    {
        error_log("ReportService: Starting getJobClient for jobID=$jobID");
        try {
            $this->db->query("
                SELECT c.*
                FROM jobs j
                JOIN projects p ON j.projectID = p.projectID
                JOIN companies c ON p.client_company_id = c.companyID
                WHERE j.jobID = :jobID
            ");
            $this->db->bind(':jobID', $jobID);
            $result = $this->db->single();
            error_log("ReportService: getJobClient " . ($result ? "found client for" : "found no client for") . " jobID=$jobID");
            return $result;
        } catch (Exception $e) {
            error_log("ReportService: Error in getJobClient for jobID=$jobID - " . $e->getMessage());
            throw $e;
        }
    }
}

?>
