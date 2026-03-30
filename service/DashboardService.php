<?php
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../service/PayRunService.php';
require_once __DIR__ . '/../service/PurchaseOrderService.php';

class DashboardService
{
    private const APP_TZ = 'Australia/Sydney'; // Use Australian Eastern Time (handles AEST/AEDT automatically)

    private $db;
    private $payRunService;
    private $purchaseOrderService;

    public function __construct()
    {
        // Ensure all PHP date()/strtotime() calls use Australia/Sydney
        date_default_timezone_set(self::APP_TZ);

        $this->db = new Database();
        $this->payRunService = new PayRunService();
        $this->purchaseOrderService = new PurchaseOrderService();
    }

    public function getUnreadNotificationCount($userID)
    {
        try {
            $this->db->query("SELECT COUNT(*) as unread_count FROM notifications WHERE userID = :userID AND isRead = 0");
            $this->db->bind(':userID', $userID);
            $result = $this->db->single();
            return $result ? (int)$result->unread_count : 0;
        } catch (Exception $e) {
            error_log("DashboardService: Error fetching unread notification count for userID $userID - " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * List users who have required certificates assigned but no uploads (Used by Admin).
     *
     * Returns: array of rows with:
     * userID, first_name, last_name, email, role,
     * missingCertificates (array of objects), missingCount (int)
     */
    public function getUsersMissingRequiredCertificates(): array
    {
        // Fetches all active users assigned an active required certificate, but who have no upload for it.
        $this->db->query("
        SELECT
            u.userID,
            u.first_name,
            u.last_name,
            u.email,
            u.role,
            rc.requiredCertificateID,
            rc.name AS certificateName,
            urc.assignedAt
        FROM user_required_certificates urc
        INNER JOIN users u ON u.userID = urc.userID
        INNER JOIN required_certificates rc ON rc.requiredCertificateID = urc.requiredCertificateID AND rc.isActive = 1
        LEFT JOIN user_required_certificate_uploads urcu
            ON urcu.userID = urc.userID
            AND urcu.requiredCertificateID = urc.requiredCertificateID
        WHERE urcu.uploadID IS NULL
          AND u.status = 'Active'
        ORDER BY u.first_name, u.last_name, rc.name
    ");
        $rows = $this->db->resultSet();

        $grouped = [];
        foreach ($rows as $row) {
            $userID = (int)($row->userID ?? 0);
            if ($userID === 0) {
                continue;
            }

            if (!isset($grouped[$userID])) {
                $grouped[$userID] = [
                    'userID' => $userID,
                    'first_name' => (string)($row->first_name ?? ''),
                    'last_name' => (string)($row->last_name ?? ''),
                    'email' => (string)($row->email ?? ''),
                    'role' => (string)($row->role ?? ''),
                    'missingCertificates' => [],
                    'missingCount' => 0,
                ];
            }

            $grouped[$userID]['missingCertificates'][] = [
                'requiredCertificateID' => (int)($row->requiredCertificateID ?? 0),
                'name' => (string)($row->certificateName ?? ''),
                'assignedAt' => $row->assignedAt ?? null,
            ];
            $grouped[$userID]['missingCount']++;
        }

        // Convert associative array to indexed array before returning
        return array_values($grouped);
    }

    /**
     * Gets a single user's missing required certificate status.
     */
    private function getMissingRequiredCertificatesForUser(int $userID): array
    {
        $this->db->query("
            SELECT
                rc.name AS certificateName
            FROM user_required_certificates urc
            INNER JOIN required_certificates rc ON rc.requiredCertificateID = urc.requiredCertificateID AND rc.isActive = 1
            LEFT JOIN user_required_certificate_uploads urcu
                ON urcu.userID = urc.userID
                AND urcu.requiredCertificateID = urc.requiredCertificateID
            WHERE urcu.uploadID IS NULL
              AND urc.userID = :userID
        ");
        $this->db->bind(':userID', $userID);
        $rows = $this->db->resultSet();

        $missingCertificates = array_map(fn($row) => (string)($row->certificateName ?? ''), $rows);

        return [
            'missingCount' => count($missingCertificates),
            'message' => count($missingCertificates) > 0
                ? 'Missing ' . count($missingCertificates) . ' required document(s)'
                : 'All required certificates uploaded.',
            'isComplete' => count($missingCertificates) === 0
        ];
    }

    /**
     * List users who have vehicle compliance enabled and have missing vehicle compliance images.
     * If $onlyEnabled = false, include all users and still compute missing counts.
     *
     * Returns: array of rows with:
     * userID, first_name, last_name, email, role, vehicle_compliance,
     * last_upload_at (nullable),
     * missing_fields (string[]), missing_count (int)
     */
    public function getUsersMissingVehicleCompliance(bool $onlyEnabled = true): array
    {
        // Required image fields for "vehicle compliance"
        $required = [
            'odometer_image',
            'license_front_image',

            'service_sticker_image',
            'front_external_image',
            'rear_external_image',
            'drivers_side_external_image',
            'passenger_side_external_image',
            'cabin_internal_image',
            'cargo_area_rear_internal_image',
            'cargo_area_driver_side_internal_image',
            'cargo_area_passenger_side_internal_image',
        ];

        // Build SELECT with LEFT JOIN (we keep the latest visible doc per user if multiple exist)
        // We’ll grab ONE row per user by MAX(ud.updated_at/ud.uploaded_at) via a subquery.
        $latestDocSubquery = "
        SELECT ud1.*
        FROM user_documents ud1
        JOIN (
            SELECT userID, MAX(COALESCE(updated_at, uploaded_at)) AS last_ts
            FROM user_documents
            WHERE COALESCE(is_visible, 1) = 1
            GROUP BY userID
        ) t ON t.userID = ud1.userID AND t.last_ts = COALESCE(ud1.updated_at, ud1.uploaded_at)
        WHERE COALESCE(ud1.is_visible, 1) = 1
    ";

        $sql = "
        SELECT
            u.userID,
            u.first_name, u.last_name, u.email, u.role,
            u.vehicle_compliance,
            COALESCE(ud.uploaded_at, ud.updated_at) AS last_upload_at,
            " . implode(",\n            ", array_map(function($f){ return "ud.`$f`"; }, $required)) . ",
            ud.expiry_date
        FROM users u
        LEFT JOIN ($latestDocSubquery) ud ON ud.userID = u.userID
        " . ($onlyEnabled ? "WHERE u.vehicle_compliance = 1" : "") . "
        ORDER BY u.first_name, u.last_name
    ";

        $this->db->query($sql);
        $rows = $this->db->resultset();

        $tz = new DateTimeZone(self::APP_TZ);
        $today = new DateTimeImmutable('today', $tz);

        $out = [];
        foreach ($rows as $r) {
            $missing = [];
            foreach ($required as $f) {
                $v = $r->$f ?? null;
                // Treat NULL, empty string, or whitespace as missing
                if ($v === null || trim((string)$v) === '') {
                    $missing[] = $f;
                }
            }

            $expiryRaw = $r->expiry_date ?? null;
            $expiryOut = null;
            if ($expiryRaw !== null) {
                $expiryRaw = trim((string)$expiryRaw);
            }

            if ($expiryRaw === null || $expiryRaw === '') {
                $missing[] = 'expiry_date (missing)';
            } else {
                try {
                    $expiryDate = new DateTimeImmutable($expiryRaw, $tz);
                    $expiryOut = $expiryDate->format('Y-m-d');
                    if ($expiryDate < $today) {
                        $missing[] = 'expiry_date (expired ' . $expiryDate->format('d M Y') . ')';
                    }
                } catch (Exception $e) {
                    $expiryOut = $expiryRaw;
                    $missing[] = 'expiry_date (invalid)';
                }
            }

            // If no document row exists at all, everything is missing
            // (That's already covered because all fields will be NULL).
            $out[] = [
                'userID'           => (int)$r->userID,
                'first_name'       => (string)($r->first_name ?? ''),
                'last_name'        => (string)($r->last_name ?? ''),
                'email'            => (string)($r->email ?? ''),
                'role'             => (string)($r->role ?? ''),
                'vehicle_compliance' => (int)($r->vehicle_compliance ?? 0),
                'last_upload_at'   => $r->last_upload_at ?? null,
                'expiry_date'      => $expiryOut,
                'missing_fields'   => $missing,
                'missing_count'    => count($missing),
            ];
        }
        return $out;
    }

    public function getUnreadMessageCount($userID)
    {
        try {
            // Check if the user is an admin
            $this->db->query("SELECT role FROM users WHERE userID = :userID");
            $this->db->bind(':userID', $userID);
            $user = $this->db->single();
            $isAdmin = $user && $user->role === 'Admin';

            if ($isAdmin) {
                // Admins see unread messages across all chat groups
                $this->db->query("
                    SELECT COUNT(m.messageID) as unread_count
                    FROM messages m
                    LEFT JOIN message_read_status mrs ON m.messageID = mrs.messageID AND mrs.userID = :userID
                    WHERE mrs.readStatusID IS NULL
                ");
            } else {
                // Non-admins see unread messages only in groups they are members of
                $this->db->query("
                    SELECT COUNT(m.messageID) as unread_count
                    FROM messages m
                    JOIN chatgroup_members cgm ON m.groupID = cgm.groupID
                    LEFT JOIN message_read_status mrs ON m.messageID = mrs.messageID AND mrs.userID = :userID
                    WHERE cgm.userID = :userID AND mrs.readStatusID IS NULL
                ");
            }

            $this->db->bind(':userID', $userID);
            $result = $this->db->single();
            error_log("DashboardService: Unread messages for userID $userID: " . json_encode($result));
            return $result ? (int)$result->unread_count : 0;
        } catch (Exception $e) {
            error_log("DashboardService: Error fetching unread message count for userID $userID - " . $e->getMessage());
            return 0;
        }
    }

    private function getJobsForDate($date, $userID)
    {
        try {
            $this->db->query("
                SELECT j.jobID, j.title, j.address, ja.startTime
                FROM jobs j
                INNER JOIN job_assignments ja ON j.jobID = ja.jobID
                WHERE ja.userID = :userID 
                AND DATE(ja.startTime) = :target_date
                ORDER BY ja.startTime, j.title
            ");
            $this->db->bind(':target_date', $date);
            $this->db->bind(':userID', $userID);
            return $this->db->resultSet();
        } catch (Exception $e) {
            error_log("DashboardService: Error fetching jobs for user $userID on date $date - " . $e->getMessage());
            return [];
        }
    }

    public function getDashboardData($userID)
    {
        error_log("DashboardService: Fetching all dashboard data for user ID: $userID");
        try {
            // Compute dates in Australia/Sydney
            $tz = new DateTimeZone(self::APP_TZ);
            $todayDT = new DateTimeImmutable('today', $tz);
            $tomorrowDT = new DateTimeImmutable('tomorrow', $tz);
            $lastWeekDT = (new DateTimeImmutable('today', $tz))->modify('-7 days');
            $thirtyDaysFromNowDT = (new DateTimeImmutable('today', $tz))->modify('+30 days');

            $today = $todayDT->format('Y-m-d');
            $tomorrow = $tomorrowDT->format('Y-m-d');
            $lastWeekDate = $lastWeekDT->format('Y-m-d');
            $thirtyDaysFromNow = $thirtyDaysFromNowDT->format('Y-m-d');

            $notifications = $this->getUnreadNotificationCount($userID);
            $unreadMessages = $this->getUnreadMessageCount($userID);

            // Check the user's role to determine the correct view
            $this->db->query("SELECT role FROM users WHERE userID = :userID");
            $this->db->bind(':userID', $userID);
            $userRole = ($this->db->single())->role ?? 'Employee';

            $todaysJobsList = [];
            $tomorrowsJobsList = [];

            // Separate logic for admin/manager vs. other roles
            if (in_array($userRole, ['Admin', 'Manager'])) {
                // Admin/Manager: Get all jobs scheduled for today and tomorrow
                $this->db->query("
                    SELECT j.jobID, j.title, j.address, ja.startTime
                    FROM jobs j
                    INNER JOIN job_assignments ja ON j.jobID = ja.jobID
                    WHERE DATE(ja.startTime) = :today
                    ORDER BY ja.startTime, j.title
                ");
                $this->db->bind(':today', $today);
                $todaysJobsList = $this->db->resultSet();

                $this->db->query("
                    SELECT j.jobID, j.title, j.address, ja.startTime
                    FROM jobs j
                    INNER JOIN job_assignments ja ON j.jobID = ja.jobID
                    WHERE DATE(ja.startTime) = :tomorrow
                    ORDER BY ja.startTime, j.title
                ");
                $this->db->bind(':tomorrow', $tomorrow);
                $tomorrowsJobsList = $this->db->resultSet();
            } else {
                // All other roles: Get jobs for the specific user
                $todaysJobsList = $this->getJobsForDate($today, $userID);
                $tomorrowsJobsList = $this->getJobsForDate($tomorrow, $userID);
            }

            $this->db->query("SELECT COUNT(*) as count FROM users WHERE status = 'Active'");
            $totalUsers = ($this->db->single())->count ?? 0;

            $this->db->query("SELECT COUNT(*) as count FROM users WHERE status = 'Active' AND createdAt < :lastWeek");
            $this->db->bind(':lastWeek', $lastWeekDate);
            $lastWeekUsers = ($this->db->single())->count ?? 0;

            $totalUsersTrend = $lastWeekUsers > 0 ? round((($totalUsers - $lastWeekUsers) / $lastWeekUsers) * 100, 1) : ($totalUsers > 0 ? 100 : 0);

            $this->db->query("SELECT COUNT(*) as total FROM jobs WHERE jobStatus NOT IN ('Completed', 'Cancelled')");
            $totalJobs = ($this->db->single())->total ?? 0;

            $this->db->query("
                SELECT COUNT(j.jobID) as count
                FROM jobs j
                LEFT JOIN job_assignments ja ON j.jobID = ja.jobID
                WHERE ja.jobID IS NULL AND j.jobStatus NOT IN ('Completed', 'Cancelled')
            ");
            $unassignedJobs = ($this->db->single())->count ?? 0;

            // Expiring certificates: strictly in the next 30 days from AU perspective
            $this->db->query("
                SELECT COUNT(*) as count
                FROM certificates
                WHERE expiryDate BETWEEN :today AND :thirty_days
            ");
            $this->db->bind(':today', $today);
            $this->db->bind(':thirty_days', $thirtyDaysFromNow);
            $expiringCertificates = ($this->db->single())->count ?? 0;

            // Expired certificates: strictly before today (AU)
            $this->db->query("
                SELECT COUNT(*) as count
                FROM certificates
                WHERE expiryDate IS NOT NULL AND expiryDate < :today
            ");
            $this->db->bind(':today', $today);
            $expiredCertificates = ($this->db->single())->count ?? 0;

            // NEW: Missing Required Certificates (Admin view)
            $missingRequiredCertificateUsers = $this->getUsersMissingRequiredCertificates();
            $missingRequiredCertificateCount = count($missingRequiredCertificateUsers);

            $this->db->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM invoices WHERE status IN ('ISSUED', 'SENT_TO_XERO', 'PAID')");
            $totalInvoiced = ($this->db->single())->total ?? 0;

            $this->db->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM purchase_orders WHERE status IN ('ISSUED', 'SENT_TO_XERO', 'PAID')");
            $totalPO = ($this->db->single())->total ?? 0;

            $this->db->query("SELECT COALESCE(SUM(amount), 0) as total FROM payslip_lines");
            $totalPayRuns = ($this->db->single())->total ?? 0;

            $distributions = $this->getDistributions();
            $pendingData = $this->getPendingJobs(7);
            $completedData = $this->getCompletedJobs(7);

            // Accountant-specific financials
            $this->db->query("SELECT companyID FROM companies WHERE subcontractorID = :userID");
            $this->db->bind(':userID', $userID);
            $companyInfo = $this->db->single();
            $companyID = $companyInfo ? $companyInfo->companyID : null;
            $financials = ['totalPOAmount' => 0, 'outstandingPOAmount' => 0, 'outstandingPOCount' => 0, 'poStatusDistribution' => ['PAID' => 0, 'ISSUED' => 0, 'SENT_TO_XERO' => 0, 'DRAFT' => 0]];
            if ($companyID) {
                $this->db->query("
                    SELECT
                        status,
                        COUNT(purchase_order_id) as po_count,
                        COALESCE(SUM(total_amount), 0) as total_value
                    FROM purchase_orders
                    WHERE company_id = :companyID
                    GROUP BY status
                ");
                $this->db->bind(':companyID', $companyID);
                $poResults = $this->db->resultSet();
                foreach ($poResults as $row) {
                    $financials['totalPOAmount'] += (float)($row->total_value ?? 0);
                    if (isset($financials['poStatusDistribution'][$row->status])) {
                        $financials['poStatusDistribution'][$row->status] = (int)($row->po_count ?? 0);
                        if (in_array($row->status, ['ISSUED', 'SENT_TO_XERO'])) {
                            $financials['outstandingPOAmount'] += (float)($row->total_value ?? 0);
                            $financials['outstandingPOCount'] += (int)($row->po_count ?? 0);
                        }
                    }
                }
            }

            return array_merge([
                'notifications' => $notifications,
                'unreadMessages' => $unreadMessages,
                'totalUsers' => $totalUsers,
                'totalUsersTrend' => $totalUsersTrend,
                'todaysJobsList' => $todaysJobsList, // Array of jobs
                'tomorrowsJobsList' => $tomorrowsJobsList, // Array of jobs
                'totalJobs' => $totalJobs,
                'unassignedJobs' => $unassignedJobs,
                'expiringCertificates' => $expiringCertificates,
                'expiredCertificates' => $expiredCertificates,
                'missingRequiredCertificateCount' => $missingRequiredCertificateCount,
                'missingRequiredCertificateUsers' => $missingRequiredCertificateUsers, // Used for the modal
                'financialSummary' => ['totalInvoiced' => $totalInvoiced, 'totalPO' => $totalPO, 'totalPayRuns' => $totalPayRuns],
                'pendingJobs' => $pendingData['pendingJobs'],
                'pendingJobsTrend' => $pendingData['pendingJobsTrend'],
                'completedJobsCount' => $completedData['completedJobsCount'],
                'completedJobsTrend' => $completedData['completedJobsTrend'],
                'completedJobsDaily' => $completedData['completedJobsDaily'],
                'financials' => $financials
            ], $distributions);

        } catch (Exception $e) {
            error_log("DashboardService: CRITICAL error fetching dashboard data - " . $e->getMessage());
            throw $e;
        }
    }

    public function getRecentPayRuns($limit)
    {
        try {
            return $this->payRunService->getPaginatedPayRuns($limit, 0);
        } catch (Exception $e) {
            error_log("DashboardService: Error fetching recent pay runs - " . $e->getMessage());
            throw $e;
        }
    }

    public function getRecentPurchaseOrders($limit)
    {
        try {
            return $this->purchaseOrderService->getPaginatedPurchaseOrders($limit, 0);
        } catch (Exception $e) {
            error_log("DashboardService: Error fetching recent purchase orders - " . $e->getMessage());
            throw $e;
        }
    }

    private function getDistributions()
    {
        $this->db->query("SELECT jobStatus, COUNT(*) as count FROM jobs GROUP BY jobStatus");
        $jobStatusResults = $this->db->resultSet();
        $jobStatusDistribution = ['Pending' => 0, 'InProgress' => 0, 'Completed' => 0, 'Cancelled' => 0];
        foreach ($jobStatusResults as $result) {
            $statusKey = str_replace(' ', '', $result->jobStatus);
            if (array_key_exists($statusKey, $jobStatusDistribution)) {
                $jobStatusDistribution[$statusKey] = (int)$result->count;
            }
        }

        $this->db->query("SELECT status, COUNT(*) as count FROM projects GROUP BY status");
        $projectStatusResults = $this->db->resultSet();
        $projectStatusDistribution = ['Active' => 0, 'Completed' => 0, 'OnHold' => 0, 'Cancelled' => 0];
        foreach ($projectStatusResults as $result) {
            if (array_key_exists($result->status, $projectStatusDistribution)) {
                $projectStatusDistribution[$result->status] = (int)$result->count;
            }
        }

        $this->db->query("SELECT status, COUNT(*) as count FROM timesheets GROUP BY status");
        $timesheetStatusResults = $this->db->resultSet();
        $timesheetStatusDistribution = ['Draft' => 0, 'Submitted' => 0, 'Approved' => 0, 'Rejected' => 0, 'ProcessedForPayroll' => 0, 'ProcessedForPO' => 0];
        foreach ($timesheetStatusResults as $result) {
            if (array_key_exists($result->status, $timesheetStatusDistribution)) {
                $timesheetStatusDistribution[$result->status] = (int)$result->count;
            }
        }

        $this->db->query("SELECT role, COUNT(*) as count FROM users WHERE status = 'Active' GROUP BY role");
        $userRoleResults = $this->db->resultSet();
        $userRoleDistribution = ['Admin' => 0, 'DirectEmployee' => 0, 'SubEmployee' => 0, 'Manager' => 0, 'Subcontractor' => 0, 'Accountant' => 0];
        foreach ($userRoleResults as $result) {
            if (array_key_exists($result->role, $userRoleDistribution)) {
                $userRoleDistribution[$result->role] = (int)$result->count;
            }
        }

        return [
            'jobStatusDistribution' => $jobStatusDistribution,
            'projectStatusDistribution' => $projectStatusDistribution,
            'timesheetStatusDistribution' => $timesheetStatusDistribution,
            'userRoleDistribution' => $userRoleDistribution
        ];
    }

    public function getPendingJobs($period)
    {
        try {
            $date = date('Y-m-d', strtotime("-$period days"));
            $this->db->query("SELECT COUNT(*) as count FROM jobs WHERE jobStatus = 'Pending' AND createdAt >= :date");
            $this->db->bind(':date', $date);
            $pendingJobs = ($this->db->single())->count ?? 0;

            $previousPeriod = date('Y-m-d', strtotime("-" . ($period * 2) . " days"));
            $this->db->query("SELECT COUNT(*) as count FROM jobs WHERE jobStatus = 'Pending' AND createdAt >= :previousPeriod AND createdAt < :date");
            $this->db->bind(':previousPeriod', $previousPeriod);
            $this->db->bind(':date', $date);
            $lastPeriodPending = ($this->db->single())->count ?? 0;

            $pendingJobsTrend = $lastPeriodPending > 0 ? round((($pendingJobs - $lastPeriodPending) / $lastPeriodPending) * 100, 1) : ($pendingJobs > 0 ? 100 : 0);

            return [
                'pendingJobs' => $pendingJobs,
                'pendingJobsTrend' => $pendingJobsTrend
            ];
        } catch (Exception $e) {
            error_log("DashboardService: Error fetching pending jobs for period $period - " . $e->getMessage());
            throw $e;
        }
    }

    public function getCompletedJobs($period)
    {
        try {
            $date = date('Y-m-d', strtotime("-$period days"));
            $this->db->query("SELECT COUNT(*) as count FROM jobs WHERE jobStatus = 'Completed' AND updatedAt >= :date");
            $this->db->bind(':date', $date);
            $completedJobsCount = ($this->db->single())->count ?? 0;

            $previousPeriodStart = date('Y-m-d', strtotime("-" . ($period * 2) . " days"));
            $this->db->query("SELECT COUNT(*) as count FROM jobs WHERE jobStatus = 'Completed' AND updatedAt >= :previousPeriodStart AND updatedAt < :date");
            $this->db->bind(':previousPeriodStart', $previousPeriodStart);
            $this->db->bind(':date', $date);
            $lastPeriodCompleted = ($this->db->single())->count ?? 0;

            $completedJobsTrend = $lastPeriodCompleted > 0 ? round((($completedJobsCount - $lastPeriodCompleted) / $lastPeriodCompleted) * 100, 1) : ($completedJobsCount > 0 ? 100 : 0);

            $completedJobsDaily = ['labels' => [], 'counts' => []];
            for ($i = $period - 1; $i >= 0; $i--) {
                $loopDate = date('Y-m-d', strtotime("-$i days"));
                $this->db->query("SELECT COUNT(*) as count FROM jobs WHERE jobStatus = 'Completed' AND DATE(updatedAt) = :loopDate");
                $this->db->bind(':loopDate', $loopDate);
                $result = $this->db->single();
                $completedJobsDaily['labels'][] = date('M d', strtotime($loopDate));
                $completedJobsDaily['counts'][] = $result ? (int)$result->count : 0;
            }

            return [
                'completedJobsCount' => $completedJobsCount,
                'completedJobsTrend' => $completedJobsTrend,
                'completedJobsDaily' => $completedJobsDaily,
            ];
        } catch (Exception $e) {
            error_log("DashboardService: Error fetching completed jobs for period $period - " . $e->getMessage());
            throw $e;
        }
    }

    private function getCommonUserData($userID)
    {
        // Dates in Australia/Sydney
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));

        $todaysJobsList = $this->getJobsForDate($today, $userID);
        $tomorrowsJobsList = $this->getJobsForDate($tomorrow, $userID);
        $notifications = $this->getUnreadNotificationCount($userID);
        $unreadMessages = $this->getUnreadMessageCount($userID);

        $thirtyDaysFromNow = date('Y-m-d', strtotime('+30 days'));

        // Certificates expiring in the next 30 days (AU window only)
        $this->db->query("
            SELECT COUNT(*) as count
            FROM certificates
            WHERE userID = :userID
              AND expiryDate BETWEEN :today AND :thirty_days
        ");
        $this->db->bind(':userID', $userID);
        $this->db->bind(':today', $today);
        $this->db->bind(':thirty_days', $thirtyDaysFromNow);
        $expiringCertificates = ($this->db->single())->count ?? 0;

        // Certificates already expired (exclude permanent/null expiry) relative to AU today
        $this->db->query("
            SELECT COUNT(*) as count
            FROM certificates
            WHERE userID = :userID
              AND expiryDate IS NOT NULL
              AND expiryDate < :today
        ");
        $this->db->bind(':userID', $userID);
        $this->db->bind(':today', $today);
        $expiredCertificates = ($this->db->single())->count ?? 0;

        return [
            'notifications' => $notifications,
            'unreadMessages' => $unreadMessages,
            'todaysJobsList' => $todaysJobsList,
            'tomorrowsJobsList' => $tomorrowsJobsList,
            'expiringCertificates' => $expiringCertificates,
            'expiredCertificates' => $expiredCertificates,
        ];
    }

    private function getJobForUserByDate($userID, $date)
    {
        try {
            $this->db->query("
                SELECT j.jobID, j.title, j.address, j.startTime
                FROM jobs j
                JOIN job_assignments ja ON j.jobID = ja.jobID
                WHERE ja.userID = :userID AND JSON_CONTAINS(j.dates, :target_date)
                LIMIT 1
            ");
            $this->db->bind(':userID', $userID);
            $this->db->bind(':target_date', json_encode($date));
            return $this->db->single();
        } catch (Exception $e) {
            error_log("DashboardService: Error fetching job for user $userID on date $date - " . $e->getMessage());
            return null;
        }
    }

    public function getWeeklyHoursForUser($userID) {
        try {
            // Get the start and end of the current week (Saturday to Friday) in Australia/Sydney
            $startOfWeek = date('Y-m-d 00:00:00', strtotime('saturday last week'));
            $endOfWeek = date('Y-m-d 23:59:59', strtotime('friday this week'));

            $this->db->query("
                SELECT COALESCE(SUM(
                    total_regular_hours +
                    total_overtime_1_5_hours +
                    total_overtime_2_0_hours +
                    total_travel_time_hours +
                    total_shift_allowance_30_hours +
                    total_shift_allowance_100_hours
                ), 0) AS total_hours
                FROM timesheets
                WHERE userID = :userID
                  AND status IN ('Approved', 'Rejected', 'ProcessedForPayroll', 'ProcessedForPO')
                  AND createdAt BETWEEN :startOfWeek AND :endOfWeek
            ");
            $this->db->bind(':userID', $userID);
            $this->db->bind(':startOfWeek', $startOfWeek);
            $this->db->bind(':endOfWeek', $endOfWeek);

            $result = $this->db->single();
            return $result->total_hours;
        } catch (Exception $e) {
            error_log("DashboardService: Error fetching weekly hours for user $userID - " . $e->getMessage());
            return 0; // Return 0 if there's an error to avoid breaking the dashboard
        }
    }

    private function getActiveJobsForUser($userID)
    {
        try {
            $this->db->query("
                SELECT j.jobID, j.title
                FROM jobs j
                JOIN job_assignments ja ON j.jobID = ja.jobID
                WHERE ja.userID = :userID AND j.jobStatus NOT IN ('Completed', 'Cancelled')
                ORDER BY j.title
            ");
            $this->db->bind(':userID', $userID);
            return $this->db->resultSet();
        } catch (Exception $e) {
            error_log("DashboardService: Error fetching active jobs for user $userID - " . $e->getMessage());
            return [];
        }
    }

    private function getWeeklyJobSummary($userID)
    {
        $summary = ['labels' => [], 'data' => []];
        try {
            for ($i = 0; $i < 7; $i++) {
                $date = date('Y-m-d', strtotime("+$i days"));
                $dayLabel = ($i === 0) ? 'Today' : date('D, M j', strtotime($date));
                $summary['labels'][] = $dayLabel;

                $this->db->query("
                    SELECT COUNT(j.jobID) as job_count
                    FROM jobs j
                    JOIN job_assignments ja ON j.jobID = ja.jobID
                    WHERE ja.userID = :userID AND DATE(ja.startTime) = :target_date
                ");
                $this->db->bind(':userID', $userID);
                $this->db->bind(':target_date', $date);
                $result = $this->db->single();
                $summary['data'][] = $result ? (int)$result->job_count : 0;
            }
        } catch (Exception $e) {
            error_log("DashboardService: Error fetching weekly job summary for user $userID - " . $e->getMessage());
            return ['labels' => [], 'data' => []];
        }
        return $summary;
    }

    private function getEarningsSummary($userID)
    {
        try {
            $this->db->query("
                SELECT p.gross_amount, pr.payment_date
                FROM payslips p
                JOIN pay_runs pr ON p.pay_run_id = pr.pay_run_id
                WHERE p.employee_id = :userID AND pr.status IN ('COMPLETED', 'SENT_TO_XERO')
                ORDER BY pr.payment_date DESC
                LIMIT 1
            ");
            $this->db->bind(':userID', $userID);
            return $this->db->single();
        } catch (Exception $e) {
            error_log("DashboardService: Error fetching earnings summary for user $userID - " . $e->getMessage());
            return null;
        }
    }

    private function getComplianceStatus($userID)
    {
        $status = ['isComplete' => false, 'message' => 'Pending for this month'];
        try {
            $startOfMonth = date('Y-m-01 00:00:00');
            $this->db->query("
                SELECT updated_at FROM user_documents 
                WHERE userID = :userID AND updated_at >= :start_of_month
                LIMIT 1
            ");
            $this->db->bind(':userID', $userID);
            $this->db->bind(':start_of_month', $startOfMonth);
            $result = $this->db->single();

            if ($result) {
                $status['isComplete'] = true;
                $status['message'] = 'Completed for this month';
            }
            return $status;
        } catch (Exception $e) {
            error_log("DashboardService: Error fetching compliance status for user $userID - " . $e->getMessage());
            return $status;
        }
    }

    public function getEmployeeDashboardData($userID)
    {
        error_log("DashboardService: Fetching all employee dashboard data for user ID: $userID");
        try {
            // Step 1: Get user's basic info
            $this->db->query("SELECT role, first_name FROM users WHERE userID = :userID");
            $this->db->bind(':userID', $userID);
            $userInfo = $this->db->single();

            if (!$userInfo) {
                throw new Exception("User not found for ID: $userID");
            }

            // Step 2: Determine company name based on user role
            $companyName = 'No Company Assigned';
            if ($userInfo->role === 'DirectEmployee') {
                $this->db->query("SELECT name FROM companies WHERE company_type = 'OwnCompany' LIMIT 1");
                $companyResult = $this->db->single();
                if ($companyResult) {
                    $companyName = $companyResult->name;
                }
            } elseif ($userInfo->role === 'Subcontractor') {
                $this->db->query("SELECT name FROM companies WHERE subcontractorID = :userID LIMIT 1");
                $this->db->bind(':userID', $userID);
                $companyResult = $this->db->single();
                if ($companyResult) {
                    $companyName = $companyResult->name;
                }
            } elseif (in_array($userInfo->role, ['SubEmployee', 'LabourEmployee'])) {
                // Simplified lookup for employees of a company
                $employeeTable = ($userInfo->role === 'SubEmployee') ? 'company_employees' : 'company_labour_employees';
                $this->db->query("
                    SELECT c.name FROM companies c
                    JOIN {$employeeTable} ce ON c.companyID = ce.companyID
                    WHERE ce.userID = :userID LIMIT 1
                ");
                $this->db->bind(':userID', $userID);
                $companyResult = $this->db->single();
                if ($companyResult) {
                    $companyName = $companyResult->name;
                }
            }

            // Earnings summary depends on role
            $earningsSummary = null;
            if (in_array($userInfo->role, ['DirectEmployee', 'LabourEmployee'])) {
                $earningsSummary = $this->getEarningsSummaryForDirectEmployee($userID);
            } elseif (in_array($userInfo->role, ['SubEmployee', 'Subcontractor'])) {
                $earningsSummary = $this->getEarningsSummaryForSubcontractor($userID);
            }

            $commonData = $this->getCommonUserData($userID);
            $weeklyHours = $this->getWeeklyHoursForUser($userID);
            $weeklyJobSummary = $this->getWeeklyJobSummary($userID);
            $complianceStatus = $this->getComplianceStatus($userID);

            // NEW: Get user's missing required certificate status
            $certMissingStatus = $this->getMissingRequiredCertificatesForUser($userID);

            return array_merge($commonData, [
                'success' => true,
                'userInfo' => [
                    'first_name' => $userInfo->first_name,
                    'role' => $userInfo->role,
                    'companyName' => $companyName
                ],
                'weeklyHours' => $weeklyHours,
                'weeklyJobSummary' => $weeklyJobSummary,
                'earningsSummary' => $earningsSummary,
                'complianceStatus' => $complianceStatus,
                'certMissingStatus' => $certMissingStatus, // Pass status to dashboard
            ]);
        } catch (Exception $e) {
            error_log("DashboardService: CRITICAL error fetching employee dashboard data - " . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to load dashboard data'];
        }
    }

    private function getEarningsSummaryForDirectEmployee($userID)
    {
        try {
            $this->db->query("
                SELECT p.gross_amount, pr.payment_date, 'processed' as type
                FROM payslips p
                JOIN pay_runs pr ON p.pay_run_id = pr.pay_run_id
                WHERE p.employee_id = :userID AND pr.status IN ('COMPLETED', 'SENT_TO_XERO')
                ORDER BY pr.payment_date DESC
                LIMIT 1
            ");
            $this->db->bind(':userID', $userID);
            return $this->db->single();
        } catch (Exception $e) {
            error_log("DashboardService: Error fetching earnings summary for user $userID - " . $e->getMessage());
            return null;
        }
    }

    private function getEarningsSummaryForSubcontractor($userID)
    {
        try {
            $this->db->query("SELECT rateType, rateAmount FROM payrates WHERE userID = :userID AND effectiveEndDate IS NULL");
            $this->db->bind(':userID', $userID);
            $ratesResults = $this->db->resultSet();
            if (!$ratesResults) return null;

            $rates = [];
            foreach ($ratesResults as $rate) {
                $rates[$rate->rateType] = (float)$rate->rateAmount;
            }

            $startOfWeek = date('Y-m-d', strtotime('monday this week'));
            $this->db->query("
                SELECT 
                    SUM(total_regular_hours) as reg_hours, 
                    SUM(total_overtime_1_5_hours) as ot1_hours, 
                    SUM(total_overtime_2_0_hours) as ot2_hours, 
                    SUM(total_parking_cost) as parking,
                    SUM(total_other_reimbursable_expenses) as other_expenses,
                    SUM(total_travel_time_hours) as travel_hours
                FROM timesheets 
                WHERE userID = :userID AND status IN ('Submitted', 'Approved') AND createdAt >= :start_of_week
            ");
            $this->db->bind(':userID', $userID);
            $this->db->bind(':start_of_week', $startOfWeek);
            $timesheetTotals = $this->db->single();

            if (!$timesheetTotals) return null;

            $totalEarnings = 0;
            $totalEarnings += ($timesheetTotals->reg_hours ?: 0) * ($rates['BaseHourly'] ?: 0);
            $totalEarnings += ($timesheetTotals->ot1_hours ?: 0) * ($rates['Overtime1.5x'] ?: 0);
            $totalEarnings += ($timesheetTotals->travel_hours ?: 0) * ($rates['Travel'] ?: 0);
            $totalEarnings += ($timesheetTotals->parking ?: 0);
            $totalEarnings += ($timesheetTotals->other_expenses ?: 0);

            return (object)[
                'estimated_amount' => $totalEarnings,
                'period' => 'Current Week (Est.)',
                'type' => 'estimate'
            ];

        } catch (Exception $e) {
            error_log("DashboardService: Error fetching subcontractor earnings for user $userID - " . $e->getMessage());
            return null;
        }
    }

    public function getSubcontractorDashboardData($subcontractorUserID)
    {
        error_log("DashboardService: Fetching all subcontractor dashboard data for user ID: $subcontractorUserID");

        $this->db->query("SELECT companyID, name FROM companies WHERE subcontractorID = :subcontractorUserID");
        $this->db->bind(':subcontractorUserID', $subcontractorUserID);
        $companyInfo = $this->db->single();
        error_log("Company Info: " . json_encode($companyInfo));

        if (!$companyInfo) {
            throw new Exception("CRITICAL: No company is assigned to subcontractor user ID $subcontractorUserID.");
        }
        $companyID = $companyInfo->companyID;

        $this->db->query("SELECT userID FROM company_employees WHERE companyID = :companyID");
        $this->db->bind(':companyID', $companyID);
        $employeeResults = $this->db->resultSet();
        $employeeIDs = array_map(fn($row) => (int)$row->userID, $employeeResults);
        $employeeIdList = !empty($employeeIDs) ? implode(',', $employeeIDs) : 'NULL';
        error_log("Employee IDs: " . json_encode($employeeIDs));

        $this->db->query("
            SELECT
                status,
                COUNT(purchase_order_id) as po_count,
                COALESCE(SUM(total_amount), 0) as total_value
            FROM purchase_orders
            WHERE company_id = :companyID
            GROUP BY status
        ");
        $this->db->bind(':companyID', $companyID);
        $poResults = $this->db->resultSet();
        error_log("Purchase Order Results: " . json_encode($poResults));

        $poStatusDist = ['PAID' => 0, 'ISSUED' => 0, 'SENT_TO_XERO' => 0, 'DRAFT' => 0];
        $financials = ['totalPOAmount' => 0, 'outstandingPOAmount' => 0, 'outstandingPOCount' => 0];
        foreach ($poResults as $row) {
            $financials['totalPOAmount'] += (float)($row->total_value ?? 0);
            if (isset($poStatusDist[$row->status])) {
                $poStatusDist[$row->status] = (int)($row->po_count ?? 0);
                if (in_array($row->status, ['ISSUED', 'SENT_TO_XERO'])) {
                    $financials['outstandingPOAmount'] += (float)($row->total_value ?? 0);
                    $financials['outstandingPOCount'] += (int)($row->po_count ?? 0);
                }
            }
        }
        $financials['poStatusDistribution'] = $poStatusDist;

        $this->db->query("
            SELECT
                u.userID,
                CONCAT(u.first_name, ' ', u.last_name) as name,
                COALESCE((
                    SELECT SUM(total_regular_hours + total_overtime_1_5_hours + total_overtime_2_0_hours)
                    FROM timesheets ts
                    WHERE ts.userID = u.userID AND ts.status = 'Approved' AND ts.createdAt >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                ), 0) as approved_hours,
                COALESCE((
                    SELECT SUM(total_regular_hours + total_overtime_1_5_hours + total_overtime_2_0_hours)
                    FROM timesheets ts
                    WHERE ts.userID = u.userID AND ts.status = 'Submitted' AND ts.createdAt >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                ), 0) as pending_hours
            FROM users u
            WHERE u.userID IN ($employeeIdList)
            ORDER BY approved_hours DESC
        ");
        $employeeHours = $this->db->resultSet();
        error_log("Employee Hours: " . json_encode($employeeHours));

        $this->db->query("SELECT COUNT(DISTINCT jobID) as count FROM jobs WHERE jobStatus = 'InProgress' AND jobID IN (SELECT jobID FROM job_assignments WHERE userID IN ($employeeIdList))");
        $activeJobsCount = $this->db->single()->count ?? 0;
        error_log("Active Jobs Count: $activeJobsCount");

        $this->db->query("SELECT COUNT(*) as count FROM timesheets WHERE status = 'Submitted' AND userID IN ($employeeIdList)");
        $pendingTimesheetsCount = $this->db->single()->count ?? 0;
        error_log("Pending Timesheets Count: $pendingTimesheetsCount");

        // Use AU 'today' and +30 days instead of CURDATE()
        $todayAU = date('Y-m-d');
        $thirtyDaysAU = date('Y-m-d', strtotime('+30 days'));
        $this->db->query("
            SELECT COUNT(*) as count
            FROM certificates
            WHERE expiryDate BETWEEN :today AND :thirty_days
              AND userID IN ($employeeIdList)
        ");
        $this->db->bind(':today', $todayAU);
        $this->db->bind(':thirty_days', $thirtyDaysAU);
        $expiringCertificatesCount = $this->db->single()->count ?? 0;
        error_log("Expiring Certificates Count: " . $expiringCertificatesCount);

        $this->db->query("
            SELECT p.name as project_name, COALESCE(SUM(ti.regular_hours + ti.overtime_1_5_hours + ti.overtime_2_0_hours), 0) as total_hours
            FROM timesheet_items ti
            JOIN timesheets ts ON ti.timesheetID = ts.timesheetID
            JOIN jobs j ON ts.jobID = j.jobID
            JOIN projects p ON j.projectID = p.projectID
            WHERE ts.userID IN ($employeeIdList) AND ti.work_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            GROUP BY p.projectID
            ORDER BY total_hours DESC
            LIMIT 5
        ");
        $hoursByProjectResult = $this->db->resultSet();
        $hoursByProject = [
            'labels' => array_map(fn($r) => trim($r->project_name), $hoursByProjectResult),
            'data' => array_map(fn($r) => (float)($r->total_hours ?? 0), $hoursByProjectResult)
        ];
        error_log("Hours by Project: " . json_encode($hoursByProject));

        $this->db->query("
            SELECT
                ts.timesheetID, CONCAT('Timesheet for ', COALESCE(p.name, 'Unknown Project')) as title,
                CONCAT(u.first_name, ' ', u.last_name, ' (', u.role, ')') as subtitle,
                ts.status,
                CASE ts.status
                    WHEN 'Submitted' THEN 'warning'
                    WHEN 'Approved' THEN 'success'
                    WHEN 'Rejected' THEN 'danger'
                    ELSE 'secondary'
                END as badge_color
            FROM timesheets ts
            JOIN users u ON ts.userID = u.userID
            LEFT JOIN jobs j ON ts.jobID = j.jobID
            LEFT JOIN projects p ON j.projectID = p.projectID
            WHERE ts.userID IN ($employeeIdList)
            ORDER BY ts.updatedAt DESC
            LIMIT 5
        ");
        $recentTimesheets = $this->db->resultSet();
        error_log("Recent Timesheets: " . json_encode($recentTimesheets));

        $this->db->query("
            SELECT j.jobID, j.title, CONCAT(u.first_name, ' ', u.last_name, ' on ', DATE_FORMAT(j.updatedAt, '%b %d, %Y')) as subtitle
            FROM jobs j
            JOIN job_assignments ja ON j.jobID = ja.jobID
            JOIN users u ON ja.userID = u.userID
            WHERE j.jobStatus = 'Completed' AND ja.userID IN ($employeeIdList)
            ORDER BY j.updatedAt DESC
            LIMIT 5
        ");
        $completedJobs = $this->db->resultSet();
        error_log("Completed Jobs: " . json_encode($completedJobs));

        $result = [
            'companyDetails' => [
                'name' => $companyInfo->name
            ],
            'financials' => $financials,
            'team' => [
                'employeeCount' => count($employeeIDs),
                'employeeHours' => $employeeHours
            ],
            'operations' => [
                'activeJobsCount' => $activeJobsCount,
                'pendingTimesheetsCount' => $pendingTimesheetsCount,
                'expiringCertificatesCount' => $expiringCertificatesCount,
                'hoursByProject' => $hoursByProject
            ],
            'activity' => [
                'recentTimesheets' => $recentTimesheets,
                'completedJobs' => $completedJobs
            ]
        ];
        error_log("Final Dashboard Data: " . json_encode($result));
        return $result;
    }

    public function getLabourEmployeeDashboardData($userID)
    {
        error_log("DashboardService: Fetching all employee dashboard data for user ID: $userID");
        try {
            $this->db->query("
                SELECT 
                    u.role,
                    CASE
                        WHEN u.role = 'LabourEmployee' THEN 
                            (SELECT name FROM companies WHERE company_type = 'OwnCompany' LIMIT 1)
                        WHEN u.role = 'LabourEmployee' THEN 
                            COALESCE(c.name, 'No Company Assigned')
                        ELSE 
                            COALESCE(c.name, 'No Company Assigned')
                    END AS companyName
                FROM users u
                LEFT JOIN company_employees ce ON u.userID = ce.userID AND u.role IN ('SubEmployee', 'Subcontractor')
                LEFT JOIN company_labour_employees cle ON u.userID = cle.userID AND u.role = 'LabourEmployee'
                LEFT JOIN companies c ON (ce.companyID = c.companyID OR cle.companyID = c.companyID)
                WHERE u.userID = :userID
            ");
            $this->db->bind(':userID', $userID);
            $userInfo = $this->db->single();

            $earningsSummary = null;
            if ($userInfo) {
                if ($userInfo->role === 'DirectEmployee' || $userInfo->role === 'LabourEmployee') {
                    $earningsSummary = $this->getEarningsSummaryForLabourEmployee($userID);
                } elseif (in_array($userInfo->role, ['SubEmployee', 'Subcontractor'])) {
                    $earningsSummary = $this->getEarningsSummaryForSubcontractor($userID);
                }
            }

            $commonData = $this->getCommonUserData($userID);
            $weeklyHours = $this->getWeeklyHoursForUser($userID);
            $weeklyJobSummary = $this->getWeeklyJobSummary($userID);
            $complianceStatus = $this->getComplianceStatus($userID);

            // NEW: Get user's missing required certificate status
            $certMissingStatus = $this->getMissingRequiredCertificatesForUser($userID);

            return array_merge($commonData, [
                'userInfo' => $userInfo,
                'weeklyHours' => $weeklyHours,
                'weeklyJobSummary' => $weeklyJobSummary,
                'earningsSummary' => $earningsSummary,
                'complianceStatus' => $complianceStatus,
                'certMissingStatus' => $certMissingStatus, // Pass status to dashboard
            ]);

        } catch (Exception $e) {
            error_log("DashboardService: CRITICAL error fetching employee dashboard data - " . $e->getMessage());
            throw $e;
        }
    }

    private function getEarningsSummaryForLabourEmployee($userID)
    {
        try {
            $this->db->query("
                SELECT p.gross_amount, pr.payment_date, 'processed' as type
                FROM payslips p
                JOIN pay_runs pr ON p.pay_run_id = pr.pay_run_id
                WHERE p.employee_id = :userID AND pr.status IN ('COMPLETED', 'SENT_TO_XERO')
                ORDER BY pr.payment_date DESC
                LIMIT 1
            ");
            $this->db->bind(':userID', $userID);
            return $this->db->single();
        } catch (Exception $e) {
            error_log("DashboardService: Error fetching earnings summary for user $userID - " . $e->getMessage());
            return null;
        }
    }
}
?>
