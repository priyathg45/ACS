<?php
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/ChatService.php';
require_once __DIR__ . '/../service/SystemService.php';
require_once __DIR__ . '/../service/UserService.php';

class JobService
{
    private $db;
    public SystemService $systemService;
    public UserService $userService;

    public function __construct()
    {
        $this->db = new Database();
        $this->systemService = new SystemService();
        $this->userService = new UserService();
    }

    public function addJob($data)
    {
        error_log("JobService: Starting addJob with data: " . print_r($data, true));
        $this->db->beginTransaction();
        try {
            $this->db->query(
                "INSERT INTO jobs (title, description, projectID, latitude, longitude, jobStatus, safetySheet, plan, siteAllowance, address, attachments, createdAt, updatedAt)  
                 VALUES (:title, :description, :projectID, :latitude, :longitude, :jobStatus, :safetySheet, :plan, :siteAllowance, :address, :attachments, NOW(), NOW())"
            );
            $this->db->bind(':title', $data['title']);
            $this->db->bind(':description', $data['description'] ?: null);
            $this->db->bind(':projectID', $data['projectID']);
            $this->db->bind(':latitude', $data['latitude'] ?: null);
            $this->db->bind(':longitude', $data['longitude'] ?: null);
            $this->db->bind(':jobStatus', $data['jobStatus']);
            $this->db->bind(':safetySheet', $data['safetySheet'] ?: null);
            $this->db->bind(':plan', $data['plan'] ?: null);
            $this->db->bind(':siteAllowance', $data['siteAllowance'] ?: null);
            $this->db->bind(':address', $data['address'] ?? null);
            $this->db->bind(':attachments', $data['attachments'] ?: null);

            $result = $this->db->execute();
            if (!$result) {
                throw new Exception('Failed to execute INSERT query');
            }
            $jobID = $this->db->getConn()->lastInsertId();
            error_log("JobService: Job inserted with ID: $jobID");

            if (!$jobID) {
                throw new Exception('No job ID returned after insertion');
            }

            $chatService = new ChatService();
            $chatGroupID = $chatService->createChatGroup($jobID, $data['title']);
            error_log("JobService: Chat group created with ID: $chatGroupID");

            $userFullName = isset($_SESSION['user_first_name'], $_SESSION['user_last_name'])
                ? $_SESSION['user_first_name'] . ' ' . $_SESSION['user_last_name']
                : 'Unknown';
            $this->systemService->logEvent(
                'jobs',
                'CREATE',
                $jobID,
                $data['title'],
                null,
                [
                    'title' => $data['title'],
                    'projectID' => $data['projectID'],
                    'jobStatus' => $data['jobStatus'],
                    'siteAllowance' => $data['siteAllowance'],
                    'address' => $data['address']
                ],
                'Job created successfully'
            );

            $this->db->commit();
            error_log("JobService: Transaction committed for jobID: $jobID");
            return $jobID;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("JobService: Error adding job - " . $e->getMessage() . "\nStack trace: " . $e->getTraceAsString());
            throw $e;
        }
    }

    public function editJob($jobID, $data)
    {
        error_log("JobService: Starting editJob for jobID: $jobID with data: " . print_r($data, true));
        $this->db->beginTransaction();
        try {
            $this->db->query("SELECT title, description, projectID, latitude, longitude, jobStatus, safetySheet, plan, siteAllowance, address, attachments FROM jobs WHERE jobID = :jobID");
            $this->db->bind(':jobID', $jobID);
            $oldJob = $this->db->single();

            $this->db->query(
                "UPDATE jobs  
                 SET title = :title,  
                     description = :description,  
                     projectID = :projectID,  
                     latitude = :latitude,  
                     longitude = :longitude,  
                     jobStatus = :jobStatus,
                     safetySheet = :safetySheet,  
                     plan = :plan,  
                     siteAllowance = :siteAllowance,  
                     address = :address,
                     attachments = :attachments,  
                     updatedAt = NOW()  
                 WHERE jobID = :jobID"
            );
            $this->db->bind(':jobID', $jobID);
            $this->db->bind(':title', $data['title']);
            $this->db->bind(':description', $data['description'] ?: null);
            $this->db->bind(':projectID', $data['projectID']);
            $this->db->bind(':latitude', $data['latitude'] ?: null);
            $this->db->bind(':longitude', $data['longitude'] ?: null);
            $this->db->bind(':jobStatus', $data['jobStatus']);
            $this->db->bind(':safetySheet', $data['safetySheet'] ?: null);
            $this->db->bind(':plan', $data['plan'] ?: null);
            $this->db->bind(':siteAllowance', $data['siteAllowance'] ?: null);
            $this->db->bind(':address', $data['address'] ?? null);
            $this->db->bind(':attachments', $data['attachments'] ?: null);

            $result = $this->db->execute();
            if (!$result) {
                throw new Exception('Failed to execute UPDATE query');
            }
            error_log("JobService: Job updated for jobID: $jobID");

            $userFullName = isset($_SESSION['user_first_name'], $_SESSION['user_last_name'])
                ? $_SESSION['user_first_name'] . ' ' . $_SESSION['user_last_name']
                : 'Unknown';
            $this->systemService->logEvent(
                'jobs',
                'UPDATE',
                $jobID,
                $data['title'],
                [
                    'title' => $oldJob->title,
                    'description' => $oldJob->description,
                    'projectID' => $oldJob->projectID,
                    'latitude' => $oldJob->latitude,
                    'longitude' => $oldJob->longitude,
                    'jobStatus' => $oldJob->jobStatus,
                    'safetySheet' => $oldJob->safetySheet,
                    'plan' => $oldJob->plan,
                    'siteAllowance' => $oldJob->siteAllowance,
                    'address' => $oldJob->address
                ],
                [
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'projectID' => $data['projectID'],
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'jobStatus' => $data['jobStatus'],
                    'safetySheet' => $data['safetySheet'],
                    'plan' => $data['plan'],
                    'siteAllowance' => $data['siteAllowance'],
                    'address' => $data['address']
                ],
                'Job updated successfully'
            );

            $chatService = new ChatService();
            $this->db->query("SELECT COUNT(*) as count FROM chatgroups WHERE jobID = :jobID");
            $this->db->bind(':jobID', $jobID);
            $result = $this->db->single();
            if ($result->count == 0) {
                error_log("JobService: Creating chat group during edit for jobID $jobID as none found.");
                $this->db->query("SELECT title FROM jobs WHERE jobID = :jobID");
                $this->db->bind(':jobID', $jobID);
                $job = $this->db->single();
                if ($job) {
                    $chatGroupID = $chatService->createChatGroup($jobID, $job->title);
                    error_log("JobService: Created chat groupID $chatGroupID for jobID $jobID");
                } else {
                    error_log("JobService: Cannot create chat group for non-existent jobID $jobID after job update.");
                }
            }

            $this->db->commit();
            error_log("JobService: Transaction committed for jobID: $jobID");
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("JobService: Error editing job $jobID - " . $e->getMessage() . "\nStack trace: " . $e->getTraceAsString());
            throw $e;
        }
    }


    public function getJobDetails($jobID)
    {
        $this->db->query(
            "SELECT j.jobID, j.title, j.description, j.projectID, j.latitude, j.longitude, j.jobStatus, 
                j.safetySheet, j.plan, j.createdAt, j.siteAllowance, j.address, 
                j.attachments, p.billing_rate
        , (SELECT GROUP_CONCAT(DISTINCT 
            CONCAT(
                u.first_name, ' ', u.last_name, ' (', u.role, ', ', 
                DATE_FORMAT(ja.startTime, '%Y-%m-%d'), ' ', 
                TIME_FORMAT(ja.startTime, '%H:%i'), ' - ', 
                TIME_FORMAT(ja.endTime, '%H:%i'), ')'
            ) SEPARATOR ', ') 
        FROM users u 
        JOIN job_assignments ja ON u.userID = ja.userID 
        WHERE ja.jobID = j.jobID) AS assigned_users 
        FROM jobs j 
        LEFT JOIN projects p ON j.projectID = p.projectID 
        WHERE j.jobID = :jobID"
        );
        $this->db->bind(':jobID', $jobID);
        $results = $this->db->resultSet();

        if (empty($results)) {
            return null;
        }

        $job = $results[0];
        $job->assigned_users = $job->assigned_users ?: 'Unassigned';
        return $job;
    }
    public function get_job_info($jobID)
    {
        // Fetch main job details
        $this->db->query(
            "SELECT j.jobID, j.title, j.description, j.projectID, j.latitude, j.longitude, 
            j.jobStatus, j.safetySheet, j.plan, j.createdAt, 
            j.siteAllowance, j.address, j.attachments
     FROM jobs j 
     WHERE j.jobID = :jobID"
        );
        $this->db->bind(':jobID', $jobID);
        $job = $this->db->single();

        if (!$job) {
            return null;
        }

        // Fetch assigned users separately
        $this->db->query(
            "SELECT DISTINCT u.first_name, u.last_name, u.role
     FROM users u 
     JOIN job_assignments ja ON u.userID = ja.userID 
     WHERE ja.jobID = :jobID"
        );
        $this->db->bind(':jobID', $jobID);
        $assigned_users = $this->db->resultSet();

        // Attach assigned users to job object
        $job->assigned_users = $assigned_users ?: [];

        return $job;
    }

    public function getJobs($projectID)
    {
        $this->db->query(
            "SELECT j.jobID, j.title, j.description, j.projectID, j.latitude, j.longitude, j.jobStatus, j.safetySheet, j.plan, j.attachments, j.createdAt, j.updatedAt, j.siteAllowance, j.address
            , (SELECT GROUP_CONCAT(
                CASE
                    WHEN u.role = 'SubEmployee' THEN CONCAT(u.first_name, ' ', u.last_name, ' (SubEmployee)')
                    ELSE CONCAT(u.first_name, ' ', u.last_name, ' (Direct)')
                END SEPARATOR ', ')
             FROM users u
             JOIN job_assignments ja ON u.userID = ja.userID
             WHERE ja.jobID = j.jobID) AS assigned_users
            FROM jobs j
            WHERE j.projectID = :projectID
            GROUP BY j.jobID"
        );
        $this->db->bind(':projectID', $projectID);
        $results = $this->db->resultSet();

        foreach ($results as $job) {
            $job->assigned_users = $job->assigned_users ?: 'Unassigned';
        }
        return $results;
    }

    public function getJobsByUser($userID)
    {
        error_log("JobService: Fetching jobs for userID: $userID");
        try {
            $this->db->query('
              SELECT
                  j.jobID,
                  j.projectID,
                  j.title,
                  j.jobStatus,
                  j.latitude,
                  j.longitude,
                  j.siteAllowance
              FROM
                  jobs j
              JOIN
                  job_assignments ja ON j.jobID = ja.jobID
              WHERE
                  ja.userID = :userID
              GROUP BY
                  j.jobID, j.projectID, j.title, j.jobStatus, j.latitude, j.longitude, j.siteAllowance
              ORDER BY j.createdAt ASC
          ');
            $this->db->bind(':userID', $userID);
            $results = $this->db->resultSet();

            error_log("JobService: Jobs fetched for userID $userID: " . print_r($results, true));
            return $results;
        } catch (Exception $e) {
            error_log("JobService: Error fetching jobs for userID $userID - " . $e->getMessage());
            throw new Exception("Failed to fetch jobs: " . $e->getMessage());
        }
    }
    public function getAllJobs()
    {
        try {
            $this->db->query(
                "SELECT  
                    j.jobID,  
                    j.title,  
                    j.description,  
                    j.jobStatus, 
                    j.siteAllowance,
                    j.address,
                    IFNULL( 
                        CONCAT('[',  
                            GROUP_CONCAT(DISTINCT JSON_OBJECT( 
                                'userID', u.userID, 
                                'first_name', u.first_name, 
                                'last_name', u.last_name, 
                                'role', u.role, 
                                'profile_picture', u.profile_picture 
                            )), 
                        ']'), 
                    '[]') as assignedUsers 
                    , p.projectID 
                    , p.name AS projectName 
                 FROM  
                    jobs j 
                 LEFT JOIN  
                    projects p ON j.projectID = p.projectID 
                 LEFT JOIN  
                    job_assignments ja ON j.jobID = ja.jobID 
                 LEFT JOIN  
                    users u ON ja.userID = u.userID 
                 GROUP BY 
                    j.jobID 
                 ORDER BY  
                    j.createdAt DESC"
            );

            $results = $this->db->resultSet();
            $jobs = json_decode(json_encode($results), true);

            foreach ($jobs as &$job) {
                $job['assignedUsers'] = json_decode($job['assignedUsers'], true);
                $job['jobName'] = $job['title'];
                $job['status'] = $job['jobStatus'];
            }

            return $jobs;
        } catch (Exception $e) {
            error_log("Database Error in getAllJobs: " . $e->getMessage());
            throw new Exception("Could not retrieve jobs from the database.");
        }
    }

    public function getAssignedUsersForJob($jobID, $date = null) {
        $sql = "
            SELECT
                ja.userID,
                u.first_name,
                u.last_name,
                u.role,
                CASE
                    WHEN EXISTS (
                        SELECT 1
                        FROM company_employees ce
                        WHERE ce.userID = u.userID
                    ) THEN 1 ELSE 0
                END AS isSubEmployee,
                ja.startTime,
                ja.endTime,
                ja.self_assigned
            FROM job_assignments ja
            JOIN users u ON ja.userID = u.userID
            WHERE ja.jobID = :jobID
        ";

        if ($date) {
            $sql .= " AND DATE(ja.startTime) = :assignDate";
        }

        $sql .= " ORDER BY ja.startTime ASC, u.first_name ASC, u.last_name ASC";

        $this->db->query($sql);
        $this->db->bind(':jobID', $jobID);
        if ($date) {
            $this->db->bind(':assignDate', $date);
        }

        return $this->db->resultSet();
    }

    public function getAssignedUsersWithHoursForJob($jobID) {
        $this->db->query(
            "SELECT 
    u.first_name, 
    u.last_name, 
    CONCAT(u.first_name, ' ', u.last_name) AS full_name,
    COALESCE(ts_totals.regular_hours, 0) AS regular_hours,
    COALESCE(ts_totals.overtime_1_5_hours, 0) AS overtime_1_5_hours,
    COALESCE(ts_totals.overtime_2_0_hours, 0) AS overtime_2_0_hours,
    COALESCE(ts_totals.travel_time_hours, 0) AS travel_time_hours
FROM (
    SELECT DISTINCT userID, jobID
    FROM job_assignments
    WHERE jobID = :jobID
) ja
JOIN users u ON u.userID = ja.userID
LEFT JOIN (
    SELECT 
        ts.userID,
        ts.jobID,
        SUM(ts_items.regular_hours) AS regular_hours,
        SUM(ts_items.overtime_1_5_hours) AS overtime_1_5_hours,
        SUM(ts_items.overtime_2_0_hours) AS overtime_2_0_hours,
        SUM(ts_items.travel_time_hours) AS travel_time_hours
    FROM timesheets ts
    JOIN timesheet_items ts_items ON ts_items.timesheetID = ts.timesheetID
    GROUP BY ts.userID, ts.jobID
) ts_totals ON ts_totals.userID = ja.userID AND ts_totals.jobID = ja.jobID
ORDER BY u.first_name, u.last_name;

"
        );
        $this->db->bind(':jobID', $jobID);
        return $this->db->resultSet();
    }

    private function getAssignedUserIDs($jobID)
    {
        $this->db->query("SELECT userID FROM job_assignments WHERE jobID = :jobID");
        $this->db->bind(':jobID', $jobID);
        $results = $this->db->resultSet();
        return array_column($results, 'userID');
    }

    public function getPendingInProgressJobs($date = null) {
        $query =
            "SELECT 
                j.jobID,
                j.projectID,
                j.title,
                j.address,
                j.jobStatus,
                p.name AS project_name,
                p.super_admin AS project_super_admin,
             (SELECT GROUP_CONCAT(
                CONCAT(
                    u.first_name, ' ', u.last_name, ' (',
                    COALESCE(ja.startTime, 'N/A'), 
                    ' - ', COALESCE(ja.endTime, 'N/A'), ')'
                ) SEPARATOR ', ') 
             FROM users u 
             JOIN job_assignments ja ON u.userID = ja.userID 
             WHERE ja.jobID = j.jobID" . ($date ? " AND DATE(ja.startTime) = :date" : "") . ") AS assigned_users 
             FROM jobs j 
             LEFT JOIN projects p ON j.projectID = p.projectID
             WHERE j.jobStatus IN ('Pending', 'In Progress')
             GROUP BY j.jobID, j.projectID, j.title, j.address, j.jobStatus, p.name, p.super_admin";
        $this->db->query($query);
        if ($date) {
            $this->db->bind(':date', $date);
        }
        $results = $this->db->resultSet();
        foreach ($results as $job) {
            $job->assigned_users = $job->assigned_users ?: 'Unassigned';
            $job->assigned_users_details = $this->getAssignedUsersForJob($job->jobID, $date);
        }
        return $results;
    }
    public function getAssignmentDataPivotByDate($jobID) {
        // Get all timesheet items for the job with employee info
        $this->db->query(
            "SELECT 
                CONCAT(u.first_name, ' ', u.last_name) AS employee_name,
                ti.work_date,
                ti.regular_hours,
                ti.overtime_1_5_hours,
                ti.overtime_2_0_hours,
                ti.travel_time_hours
            FROM timesheet_items ti
            JOIN timesheets ts ON ti.timesheetID = ts.timesheetID
            JOIN users u ON ts.userID = u.userID
            WHERE ts.jobID = :jobID
            AND ts.status IN ('Approved', 'ProcessedForPayroll', 'ProcessedForPO')
            ORDER BY ti.work_date ASC, u.first_name, u.last_name"
        );
        $this->db->bind(':jobID', $jobID);
        $results = $this->db->resultSet();

        // Get all assigned employees for the job (even if they don't have timesheets)
        $this->db->query(
            "SELECT 
        CONCAT(u.first_name, ' ', u.last_name) AS employee_name
    FROM job_assignments ja
    JOIN users u ON ja.userID = u.userID
    WHERE ja.jobID = :jobID
    GROUP BY u.userID, u.first_name, u.last_name 
    ORDER BY u.first_name, u.last_name"
        );
        $this->db->bind(':jobID', $jobID);
        $assignedEmployees = $this->db->resultSet();

        // Process the data into pivot format
        $dates = [];
        $employees = [];
        $pivotData = [];

        // Build list of all employees
        foreach ($assignedEmployees as $emp) {
            $employees[] = $emp->employee_name;
            $pivotData[$emp->employee_name] = [];
        }

        // Process timesheet items
        foreach ($results as $item) {
            $employeeName = $item->employee_name;
            $workDate = $item->work_date;

            // Track unique dates
            if (!in_array($workDate, $dates)) {
                $dates[] = $workDate;
            }

            // Add employee if not already in list
            if (!in_array($employeeName, $employees)) {
                $employees[] = $employeeName;
                $pivotData[$employeeName] = [];
            }

            // Store individual hour components for this employee on this date
            $regularHours = floatval($item->regular_hours ?? 0);
            $overtime15Hours = floatval($item->overtime_1_5_hours ?? 0);
            $overtime20Hours = floatval($item->overtime_2_0_hours ?? 0);
            $travelTimeHours = floatval($item->travel_time_hours ?? 0);

            // If employee already has data for this date, add to it
            if (isset($pivotData[$employeeName][$workDate])) {
                $pivotData[$employeeName][$workDate]['regular'] += $regularHours;
                $pivotData[$employeeName][$workDate]['overtime_1_5'] += $overtime15Hours;
                $pivotData[$employeeName][$workDate]['overtime_2_0'] += $overtime20Hours;
                $pivotData[$employeeName][$workDate]['travel_time'] += $travelTimeHours;
            } else {
                $pivotData[$employeeName][$workDate] = [
                    'regular' => $regularHours,
                    'overtime_1_5' => $overtime15Hours,
                    'overtime_2_0' => $overtime20Hours,
                    'travel_time' => $travelTimeHours
                ];
            }
        }

        // Sort dates
        sort($dates);

        return [
            'dates' => $dates,
            'employees' => $employees,
            'data' => $pivotData
        ];
    }
    public function assignUsers($jobIDs, $users)
    {
        error_log("JobService: Starting assignUsers - jobIDs: " . print_r($jobIDs, true) . ", users: " . print_r($users, true));
        if (empty($jobIDs) || !is_array($jobIDs) || empty($users) || !is_array($users)) {
            error_log("JobService: Invalid input");
            throw new Exception('Invalid input: Job IDs and users must be non-empty arrays');
        }

        $this->db->beginTransaction();
        try {
            $chatService = new ChatService();
            foreach ($jobIDs as $jobID) {
                error_log("JobService: Processing jobID $jobID");
                $this->db->query("SELECT title FROM jobs WHERE jobID = :jobID");
                $this->db->bind(':jobID', $jobID);
                $jobTitleResult = $this->db->single();
                if (!$jobTitleResult) {
                    error_log("JobService: Job ID $jobID does not exist");
                    throw new Exception("Job ID $jobID does not exist");
                }
                $jobTitle = $jobTitleResult->title;

                // Get currently assigned user IDs for logging (fixed: no array_column on array of ints)
                $oldUserIDs = $this->getAssignedUserIDs($jobID);
                $oldUsers = [];
                foreach ($oldUserIDs as $userID) {
                    $user = $this->userService->getUserById($userID);
                    if ($user) {
                        $oldUsers[] = $user->first_name . ' ' . $user->last_name . ' (' . $user->role . ')';
                    }
                }

                // Get chat group for the job
                $this->db->query("SELECT groupID FROM chatgroups WHERE jobID = :jobID");
                $this->db->bind(':jobID', $jobID);
                $chatGroup = $this->db->single();
                error_log("JobService: Chat group query result for jobID $jobID: " . print_r($chatGroup, true));
                $groupID = $chatGroup ? $chatGroup->groupID : null;
                if (!$groupID) {
                    error_log("JobService: Creating chat group for jobID $jobID");
                    $groupID = $chatService->createChatGroup($jobID, $jobTitle);
                    error_log("JobService: Created chat groupID $groupID for jobID $jobID");
                }

                $newUsers = [];

                foreach ($users as $user) {
                    $userID = $user['userID'] ?? null;
                    $isSubEmployee = isset($user['isSubEmployee']) && $user['isSubEmployee'];
                    $startTime = $user['startTime'] ?? null;
                    $endTime = $user['endTime'] ?? null;
                    if (!is_numeric($userID)) {
                        error_log("JobService: Invalid userID: " . print_r($user, true));
                        throw new Exception('Invalid userID provided');
                    }
                    error_log("JobService: Processing userID $userID (isSubEmployee: $isSubEmployee, startTime: '$startTime', endTime: '$endTime') for jobID $jobID");

                    // Validate user
                    $this->db->query("SELECT role, first_name, last_name FROM users WHERE userID = :userID AND status = 'Active'");
                    $this->db->bind(':userID', $userID);
                    $userRecord = $this->db->single();
                    error_log("JobService: User validation result for userID $userID: " . print_r($userRecord, true));
                    if (!$userRecord) {
                        error_log("JobService: User ID $userID does not exist or is not active");
                        throw new Exception("User ID $userID does not exist or is not active");
                    }
                    if (!$isSubEmployee && $userRecord->role === 'SubEmployee') {
                        error_log("JobService: User ID $userID is a SubEmployee but marked as direct.");
                    }

                    // Validate timestamp format (YYYY-MM-DD HH:MM:SS)
                    $datetimeFormat = '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/';
                    if (!$startTime || !preg_match($datetimeFormat, $startTime)) {
                        error_log("JobService: Invalid startTime format for userID $userID: '$startTime'");
                        throw new Exception("Invalid startTime format for userID $userID: $startTime");
                    }
                    if (!$endTime || !preg_match($datetimeFormat, $endTime)) {
                        error_log("JobService: Invalid endTime format for userID $userID: '$endTime'");
                        throw new Exception("Invalid endTime format for userID $userID: $endTime");
                    }

                    // Validate timestamp is valid date/time
                    try {
                        $startDateTime = DateTime::createFromFormat('Y-m-d H:i:s', $startTime);
                        if ($startDateTime === false) {
                            error_log("JobService: DateTime validation failed for startTime: '$startTime' for userID $userID");
                            throw new Exception("Invalid startTime format for userID $userID: $startTime");
                        }
                        $endDateTime = DateTime::createFromFormat('Y-m-d H:i:s', $endTime);
                        if ($endDateTime === false) {
                            error_log("JobService: DateTime validation failed for endTime: '$endTime' for userID $userID");
                            throw new Exception("Invalid endTime format for userID $userID: $endTime");
                        }
                        if ($endDateTime <= $startDateTime) {
                            error_log("JobService: endTime ($endTime) is not after startTime ($startTime) for userID $userID");
                            throw new Exception("endTime must be after startTime for userID $userID");
                        }
                    } catch (Exception $e) {
                        error_log("JobService: Timestamp validation error for userID $userID: " . $e->getMessage());
                        throw new Exception("Invalid timestamp format for userID $userID: " . $e->getMessage());
                    }

                    // Check if user is already assigned to this job on the same date
                    $startDate = $startDateTime->format('Y-m-d');
                    $this->db->query("SELECT COUNT(*) as count FROM job_assignments WHERE jobID = :jobID AND userID = :userID AND DATE(startTime) = :startDate");
                    $this->db->bind(':jobID', $jobID, PDO::PARAM_INT);
                    $this->db->bind(':userID', $userID, PDO::PARAM_INT);
                    $this->db->bind(':startDate', $startDate, PDO::PARAM_STR);
                    $count = $this->db->single()->count;
                    error_log("JobService: Existing assignment check for jobID $jobID, userID $userID on date $startDate: count = $count");

                    $selfAssignedValue = null;
                    if (array_key_exists('selfAssigned', $user)) {
                        $selfAssignedValue = $user['selfAssigned'] ? 1 : 0;
                    }

                    if ($count > 0) {
                        // Update existing assignment
                        error_log("JobService: Updating existing assignment for jobID $jobID, userID $userID");
                        if ($selfAssignedValue === null) {
                            $this->db->query("UPDATE job_assignments SET startTime = :startTime, endTime = :endTime WHERE jobID = :jobID AND userID = :userID AND DATE(startTime) = :startDate");
                        } else {
                            $this->db->query("UPDATE job_assignments SET startTime = :startTime, endTime = :endTime, self_assigned = :self_assigned WHERE jobID = :jobID AND userID = :userID AND DATE(startTime) = :startDate");
                            $this->db->bind(':self_assigned', $selfAssignedValue, PDO::PARAM_INT);
                        }
                        $this->db->bind(':jobID', $jobID, PDO::PARAM_INT);
                        $this->db->bind(':userID', $userID, PDO::PARAM_INT);
                        $this->db->bind(':startTime', $startTime, PDO::PARAM_STR);
                        $this->db->bind(':endTime', $endTime, PDO::PARAM_STR);
                        $this->db->bind(':startDate', $startDate, PDO::PARAM_STR);
                        $this->db->execute();
                    } else {
                        // Insert new assignment
                        error_log("JobService: Inserting new assignment for jobID $jobID, userID $userID");
                        $this->db->query("INSERT INTO job_assignments (jobID, userID, startTime, endTime, self_assigned) VALUES (:jobID, :userID, :startTime, :endTime, :self_assigned)");
                        $this->db->bind(':jobID', $jobID, PDO::PARAM_INT);
                        $this->db->bind(':userID', $userID, PDO::PARAM_INT);
                        $this->db->bind(':startTime', $startTime, PDO::PARAM_STR);
                        $this->db->bind(':endTime', $endTime, PDO::PARAM_STR);
                        $this->db->bind(':self_assigned', $selfAssignedValue ?? 0, PDO::PARAM_INT);
                        $this->db->execute();
                    }

                    // Add user to chat group
                    error_log("JobService: Adding userID $userID to chat groupID $groupID");
                    $chatService->addChatMember($groupID, $userID);

                    $newUsers[] = $userRecord->first_name . ' ' . $userRecord->last_name . ' (' . $userRecord->role . ', ' . ($startTime ?: 'N/A') . ' - ' . ($endTime ?: 'N/A') . ')';
                }

                // Log the assignment
                $userFullName = isset($_SESSION['user_first_name'], $_SESSION['user_last_name'])
                    ? $_SESSION['user_first_name'] . ' ' . $_SESSION['user_last_name']
                    : 'Unknown';
                $this->systemService->logEvent(
                    'job_assignments',
                    'UPDATE',
                    $jobID,
                    $jobTitle,
                    ['assigned_users' => $oldUsers ? implode(', ', $oldUsers) : 'None'],
                    ['assigned_users' => $newUsers ? implode(', ', $newUsers) : 'None'],
                    'Users assigned to job'
                );
            }

            $this->db->commit();
            error_log("JobService: Successfully assigned/updated users to jobIDs");
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("JobService: Error assigning users - " . $e->getMessage() . "\nStack trace: " . $e->getTraceAsString());
            throw $e;
        }
    }

    public function unassignUsers($jobID, $userIDs)
    {
        $this->db->beginTransaction();
        try {
            $chatService = new ChatService();

            // Fetch old assigned users for logging
            $oldAssignedUserIDs = $this->getAssignedUserIDs($jobID);
            $oldUsers = [];
            foreach ($oldAssignedUserIDs as $userID) {
                $user = $this->userService->getUserById($userID);
                if ($user) {
                    $oldUsers[] = $user->first_name . ' ' . $user->last_name . ' (' . $user->role . ')';
                }
            }

            // Create named placeholders for userIDs
            $placeholders = [];
            $bindings = [':jobID' => $jobID];
            foreach ($userIDs as $index => $userID) {
                $placeholder = ":userID$index";
                $placeholders[] = $placeholder;
                $bindings[$placeholder] = $userID;
            }
            $placeholdersString = implode(',', $placeholders);

            // Unassign users from the job
            $this->db->query("DELETE FROM job_assignments WHERE jobID = :jobID AND userID IN ($placeholdersString)");
            foreach ($bindings as $key => $value) {
                $this->db->bind($key, $value, is_numeric($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $this->db->execute();

            // Fetch new assigned users for logging
            $newAssignedUserIDs = $this->getAssignedUserIDs($jobID);
            $newUsers = [];
            foreach ($newAssignedUserIDs as $userID) {
                $user = $this->userService->getUserById($userID);
                if ($user) {
                    $newUsers[] = $user->first_name . ' ' . $user->last_name . ' (' . $user->role . ')';
                }
            }

            // Log the unassignment (fixed binding/query style)
            $this->db->query("SELECT title FROM jobs WHERE jobID = :jobID");
            $this->db->bind(':jobID', $jobID);
            $jobRow = $this->db->single();
            $jobTitle = $jobRow->title ?? 'Unknown Job';

            $unassignedUsersNames = [];
            foreach ($userIDs as $userID) {
                $user = $this->userService->getUserById($userID);
                if ($user) {
                    $unassignedUsersNames[] = $user->first_name . ' ' . $user->last_name . ' (' . $user->role . ')';
                }
            }

            $this->systemService->logEvent(
                'job_assignments',
                'UPDATE',
                $jobID,
                $jobTitle,
                ['unassigned_users' => implode(', ', $unassignedUsersNames)],
                ['assigned_users' => implode(', ', $newUsers)],
                'Users unassigned from job'
            );

            $this->db->commit();
            error_log("JobService: Successfully unassigned users from jobID: $jobID");
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("JobService: Error unassigning users - " . $e->getMessage() . "\nStack trace: " . $e->getTraceAsString());
            throw $e;
        }
    }

    public function updateJobStatus($jobID, $status)
    {
        try {
            $this->db->query("SELECT jobStatus, title FROM jobs WHERE jobID = :jobID");
            $this->db->bind(':jobID', $jobID);
            $oldJob = $this->db->single();

            $this->db->query(
                'UPDATE jobs  
                 SET jobStatus = :jobStatus,  
                     updatedAt = NOW()  
                 WHERE jobID = :jobID'
            );
            $this->db->bind(':jobID', $jobID);
            $this->db->bind(':jobStatus', $status);
            if ($this->db->execute()) {
                $userFullName = isset($_SESSION['user_first_name'], $_SESSION['user_last_name'])
                    ? $_SESSION['user_first_name'] . ' ' . $_SESSION['user_last_name']
                    : 'Unknown';
                $this->systemService->logEvent(
                    'jobs',
                    'UPDATE',
                    $jobID,
                    $oldJob->title,
                    ['jobStatus' => $oldJob->jobStatus],
                    ['jobStatus' => $status],
                    'Job status updated to ' . $status
                );
                return true;
            }
        } catch (Exception $e) {
            error_log("JobService: Failed to update job status for jobID $jobID - " . $e->getMessage());
            return false;
        }
    }

    // Delete a job and related data (assignments, files), with logging
    public function deleteJob($jobID)
    {
        error_log("JobService: Starting deleteJob for jobID: $jobID");
        $this->db->beginTransaction();
        try {
            // Fetch job to get details and verify existence
            $this->db->query("SELECT title, plan, safetySheet, attachments FROM jobs WHERE jobID = :jobID");
            $this->db->bind(':jobID', $jobID);
            $job = $this->db->single();
            if (!$job) {
                throw new Exception('Job not found');
            }

            // Delete child assignments first
            $this->db->query("DELETE FROM job_assignments WHERE jobID = :jobID");
            $this->db->bind(':jobID', $jobID);
            $this->db->execute();

            // Delete the job record
            $this->db->query("DELETE FROM jobs WHERE jobID = :jobID");
            $this->db->bind(':jobID', $jobID);
            $this->db->execute();

            // Remove files on disk if present
            if (!empty($job->plan)) {
                $plans = explode(',', $job->plan);
                foreach ($plans as $planFile) {
                    $planPath = __DIR__ . '/../uploads/plans/' . trim($planFile);
                    if (file_exists($planPath)) {
                        @unlink($planPath);
                        error_log("JobService: Deleted plan file: $planPath");
                    }
                }
            }
            if (!empty($job->safetySheet)) {
                $sheets = explode(',', $job->safetySheet);
                foreach ($sheets as $sheetFile) {
                    $sheetPath = __DIR__ . '/../uploads/safety_sheets/' . trim($sheetFile);
                    if (file_exists($sheetPath)) {
                        @unlink($sheetPath);
                        error_log("JobService: Deleted safety sheet file: $sheetPath");
                    }
                }
            }
            if (!empty($job->attachments)) {
                $attachments = json_decode($job->attachments, true);
                if ($attachments) {
                    foreach ($attachments as $type => $files) {
                        foreach ($files as $file) {
                            $attachPath = __DIR__ . '/../uploads/attachments/' . trim($file);
                            if (file_exists($attachPath)) {
                                @unlink($attachPath);
                                error_log("JobService: Deleted attachment file: $attachPath");
                            }
                        }
                    }
                }
            }

            // Log deletion
            $this->systemService->logEvent(
                'jobs',
                'DELETE',
                $jobID,
                $job->title,
                ['plan' => $job->plan, 'safetySheet' => $job->safetySheet],
                null,
                'Job deleted'
            );

            $this->db->commit();
            error_log("JobService: Successfully deleted jobID: $jobID");
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("JobService: Error deleting job $jobID - " . $e->getMessage());
            throw $e;
        }
    }

    public function getJobDetailsForAssignment($jobIDs)
    {
        error_log("JobService: Fetching job details for assignment with jobIDs: " . print_r($jobIDs, true));
        try {
            // Use named placeholders to avoid HY093 and binding ambiguity
            $jobIDs = array_map('intval', $jobIDs);
            if (empty($jobIDs)) {
                return [];
            }
            $placeholders = [];
            foreach ($jobIDs as $idx => $id) {
                $placeholders[] = ":id$idx";
            }
            $inClause = implode(',', $placeholders);
            $this->db->query("SELECT jobID, dates FROM jobs WHERE jobID IN ($inClause)");
            foreach ($jobIDs as $idx => $id) {
                $this->db->bind(":id$idx", $id, PDO::PARAM_INT);
            }
            $results = $this->db->resultSet();
            foreach ($results as &$job) {
                $job->dates = json_decode($job->dates, true) ?: [];
            }
            error_log("JobService: Job details fetched: " . print_r($results, true));
            return $results;
        } catch (Exception $e) {
            error_log("JobService: Error fetching job details for assignment - " . $e->getMessage());
            throw $e;
        }
    }

    public function getAllChatJobs()
    {
        error_log("JobService: Fetching all jobs for chat");
        try {
            $this->db->query(' 
                SELECT j.jobID, j.projectID, j.title 
                FROM jobs j 
                ORDER BY j.jobID ASC 
            ');
            $results = $this->db->resultSet();
            error_log("JobService: All jobs fetched: " . print_r($results, true));
            return $results;
        } catch (Exception $e) {
            error_log("JobService: Error fetching all jobs - " . $e->getMessage());
            throw new Exception("Failed to fetch all jobs: " . $e->getMessage());
        }
    }


    public function getJobsForCalendar()
    {
        try {
            $this->db->query(
                "SELECT 
                    ja.assignmentID,
                    j.jobID,
                    j.title,
                    j.description,
                    j.jobStatus,
                    ja.startTime,
                    ja.endTime,
                    u.userID,
                    u.first_name AS user_first_name,
                    u.last_name AS user_last_name,
                    u.role AS user_role,
                    u.profile_picture,
                    p.super_admin AS project_super_admin
                 FROM 
                    jobs j
                 JOIN 
                    job_assignments ja ON j.jobID = ja.jobID
                 JOIN 
                    users u ON ja.userID = u.userID
                 LEFT JOIN 
                    projects p ON j.projectID = p.projectID
                 ORDER BY 
                    ja.startTime ASC"
            );
            $results = $this->db->resultSet();
            error_log("JobService: Jobs fetched for calendar: " . print_r($results, true));
            return $results;
        } catch (Exception $e) {
            error_log("JobService: Error fetching jobs for calendar - " . $e->getMessage());
            throw new Exception("Failed to fetch jobs for calendar: " . $e->getMessage());
        }
    }

    public function getJobDates($jobID)
    {
        try {
            $this->db->query(
                "SELECT 
                DATE(ja.startTime) AS date
             FROM 
                job_assignments ja
             WHERE 
                ja.jobID = :jobID
             GROUP BY 
                DATE(ja.startTime)
             ORDER BY 
                MIN(ja.startTime) ASC"
            );
            $this->db->bind(':jobID', $jobID);
            $results = $this->db->resultSet();
            $dates = array_column($results, 'date');
            error_log("JobService: Dates fetched for jobID $jobID: " . print_r($dates, true));
            return $dates;
        } catch (Exception $e) {
            error_log("JobService: Error fetching dates for jobID $jobID - " . $e->getMessage());
            throw new Exception("Failed to fetch job dates: " . $e->getMessage());
        }
    }

    public function getUserJobAssignments($jobID, $userID)
    {
        $jobID = (int)$jobID;
        $userID = (int)$userID;
        if ($jobID <= 0 || $userID <= 0) {
            throw new Exception('Valid job and user IDs are required.');
        }

        $this->db->query(
            "SELECT 
                assignmentID,
                DATE(startTime) AS date,
                startTime,
                endTime
             FROM job_assignments
             WHERE jobID = :jobID
               AND userID = :userID
             ORDER BY startTime ASC"
        );
        $this->db->bind(':jobID', $jobID, PDO::PARAM_INT);
        $this->db->bind(':userID', $userID, PDO::PARAM_INT);
        $rows = $this->db->resultSet();

        return array_map(static function ($row) {
            return [
                'assignmentID' => isset($row->assignmentID) ? (int)$row->assignmentID : null,
                'date' => $row->date ?? null,
                'startTime' => $row->startTime ?? null,
                'endTime' => $row->endTime ?? null
            ];
        }, $rows);
    }

    public function removeUserAssignmentsForDates($jobID, $userID, array $dates)
    {
        $jobID = (int)$jobID;
        $userID = (int)$userID;
        if ($jobID <= 0 || $userID <= 0) {
            throw new Exception('Valid job and user IDs are required.');
        }

        $normalizedDates = [];
        foreach ($dates as $date) {
            $dateString = trim((string)$date);
            if ($dateString === '') {
                continue;
            }
            $dateObj = DateTime::createFromFormat('Y-m-d', $dateString);
            if ($dateObj === false) {
                throw new Exception("Invalid date format: {$dateString}");
            }
            $normalizedDates[] = $dateObj->format('Y-m-d');
        }

        $normalizedDates = array_values(array_unique($normalizedDates));
        if (empty($normalizedDates)) {
            return 0;
        }

        $placeholders = [];
        foreach ($normalizedDates as $index => $date) {
            $placeholders[] = ":date{$index}";
        }

        $sql = sprintf(
            "DELETE FROM job_assignments 
             WHERE jobID = :jobID 
               AND userID = :userID 
               AND DATE(startTime) IN (%s)",
            implode(', ', $placeholders)
        );

        $this->db->query($sql);
        $this->db->bind(':jobID', $jobID, PDO::PARAM_INT);
        $this->db->bind(':userID', $userID, PDO::PARAM_INT);
        foreach ($normalizedDates as $index => $date) {
            $this->db->bind(":date{$index}", $date, PDO::PARAM_STR);
        }
        $this->db->execute();

        return $this->db->rowCount();
    }

    public function getJobsByDate($date)
    {
        $this->db->query(
            "SELECT j.jobID, j.title, j.address, j.jobStatus, j.dates,
             (SELECT GROUP_CONCAT(
                CONCAT(
                    u.first_name, ' ', u.last_name, ' (', u.role, ')'
                ) SEPARATOR ', ')
             FROM users u
             JOIN job_assignments ja ON u.userID = ja.userID
             WHERE ja.jobID = j.jobID) AS assigned_users
             FROM jobs j
             WHERE JSON_CONTAINS(j.dates, :date_json, '$')
             GROUP BY j.jobID"
        );
        $date_json = json_encode($date);
        $this->db->bind(':date_json', $date_json);
        $results = $this->db->resultSet();

        foreach ($results as $job) {
            $job->assigned_users = $job->assigned_users ?: 'Unassigned';
            $job->dates = json_decode($job->dates, true) ?: [];
        }
        return $results;
    }

    public function addJobAttachments($jobID, $files, $type) {
        $uploadDir = $type === 'plan' ? '../uploads/plans/' : '../uploads/safety_sheets/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Get existing attachments
        $this->db->query(
            "SELECT " . ($type === 'plan' ? 'plan' : 'safetySheet') . " 
         FROM jobs 
         WHERE jobID = :jobID"
        );
        $this->db->bind(':jobID', $jobID);
        $result = $this->db->single();
        $existingFiles = $result ? explode(',', $result->{$type === 'plan' ? 'plan' : 'safetySheet'} ?? '') : [];

        $newFileNames = [];
        foreach ($files as $file) {
            if ($file['error'] === UPLOAD_ERR_OK) {
                $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png'];
                $fileType = $file['type'];
                if (!in_array($fileType, $allowedTypes)) {
                    throw new Exception('Invalid file type. Only PDF, JPG, and PNG are allowed.');
                }

                $fileName = uniqid() . '-' . basename($file['name']);
                $targetFile = $uploadDir . $fileName;

                if (move_uploaded_file($file['tmp_name'], $targetFile)) {
                    $newFileNames[] = $fileName;
                } else {
                    throw new Exception('Failed to upload file: ' . $file['name']);
                }
            }
        }

        // Combine existing and new files, removing duplicates
        $allFileNames = array_unique(array_merge($existingFiles, $newFileNames));

        // Update the database with all filenames
        if (!empty($allFileNames)) {
            $this->db->query(
                "UPDATE jobs 
             SET " . ($type === 'plan' ? 'plan' : 'safetySheet') . " = :files 
             WHERE jobID = :jobID"
            );
            $this->db->bind(':files', implode(',', $allFileNames));
            $this->db->bind(':jobID', $jobID);
            $this->db->execute();
        }

        return $newFileNames;
    }

    public function removeJobAttachment($jobID, $fileName, $type) {
        // Get current attachments
        $this->db->query(
            "SELECT " . ($type === 'plan' ? 'plan' : 'safetySheet') . " 
         FROM jobs 
         WHERE jobID = :jobID"
        );
        $this->db->bind(':jobID', $jobID);
        $result = $this->db->single();

        if ($result) {
            $currentFiles = explode(',', $result->{$type === 'plan' ? 'plan' : 'safetySheet'});
            $newFiles = array_diff($currentFiles, [$fileName]);

            // Update database
            $this->db->query(
                "UPDATE jobs 
             SET " . ($type === 'plan' ? 'plan' : 'safetySheet') . " = :files 
             WHERE jobID = :jobID"
            );
            $this->db->bind(':files', implode(',', $newFiles));
            $this->db->bind(':jobID', $jobID);
            $this->db->execute();

            // Remove file from disk
            $filePath = '../uploads/' . ($type === 'plan' ? 'plans/' : 'safety_sheets/') . $fileName;
            if (file_exists($filePath)) {
                unlink($filePath);
            }

            return true;
        }
        return false;
    }

    public function createLeaveAssignments($assignmentType, array $userIDs, $startTime, $endTime)
    {
        $assignmentType = trim((string)$assignmentType);
        if ($assignmentType === '') {
            throw new Exception('Assignment type is required.');
        }

        if (empty($userIDs)) {
            throw new Exception('At least one user must be selected for leave.');
        }

        $start = new DateTime($startTime);
        $end = new DateTime($endTime);

        if ($end <= $start) {
            throw new Exception('End time must be after start time.');
        }

        $startFormatted = $start->format('Y-m-d H:i:s');
        $endFormatted = $end->format('Y-m-d H:i:s');

        $this->db->beginTransaction();
        try {
            foreach ($userIDs as $userID) {
                $userID = (int)$userID;
                if ($userID <= 0) {
                    throw new Exception('Invalid user ID provided.');
                }

                $this->db->query("
                    SELECT COUNT(*) AS count
                    FROM leave_assignments
                    WHERE userID = :userID
                      AND startTime < :endTime
                      AND endTime > :startTime
                ");
                $this->db->bind(':userID', $userID);
                $this->db->bind(':startTime', $startFormatted);
                $this->db->bind(':endTime', $endFormatted);
                $existing = $this->db->single();

                if (!empty($existing->count)) {
                    throw new Exception('User already has a leave assignment during the selected time.');
                }

                $this->db->query("
                    INSERT INTO leave_assignments (userID, assignmentType, startTime, endTime)
                    VALUES (:userID, :assignmentType, :startTime, :endTime)
                ");
                $this->db->bind(':userID', $userID);
                $this->db->bind(':assignmentType', $assignmentType);
                $this->db->bind(':startTime', $startFormatted);
                $this->db->bind(':endTime', $endFormatted);
                $this->db->execute();
            }

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function deleteLeaveAssignment($assignmentID)
    {
        $assignmentID = (int)$assignmentID;
        if ($assignmentID <= 0) {
            throw new Exception('Invalid assignment ID provided.');
        }

        $this->db->query("DELETE FROM leave_assignments WHERE assignmentID = :assignmentID");
        $this->db->bind(':assignmentID', $assignmentID);
        $this->db->execute();
    }

    public function getLeaveAssignmentsByDate($date)
    {
        if (!$date) {
            throw new Exception('Date is required to fetch leave assignments.');
        }

        $this->db->query("
            SELECT
                la.assignmentID,
                la.userID,
                la.assignmentType,
                la.startTime,
                la.endTime,
                u.first_name,
                u.last_name,
                u.role
            FROM leave_assignments la
            INNER JOIN users u ON la.userID = u.userID
            WHERE DATE(la.startTime) <= :date
              AND DATE(la.endTime) >= :date
            ORDER BY la.startTime ASC
        ");
        $this->db->bind(':date', $date);
        return $this->db->resultSet();
    }

    // NEW: Get jobs assigned to a user for a specific date (YYYY-MM-DD) based on job_assignments.startTime
    public function getJobsForUserByDate($userID, $date)
    {
        error_log("JobService: getJobsForUserByDate userID=$userID date=$date");
        $this->db->query('
            SELECT
                j.jobID,
                j.projectID,
                j.title,
                j.jobStatus,
                j.latitude,
                j.longitude,
                j.siteAllowance,
                j.address,
                ja.startTime,
                ja.endTime
            FROM jobs j
            INNER JOIN job_assignments ja ON j.jobID = ja.jobID
            WHERE ja.userID = :userID
              AND DATE(ja.startTime) = :date
            ORDER BY ja.startTime ASC
        ');
        $this->db->bind(':userID', $userID);
        $this->db->bind(':date', $date);
        return $this->db->resultSet();
    }
    public function getSiteAllowanceForJob(int $jobId): float
    {
        try {
            $this->db->query("SELECT siteAllowance FROM jobs WHERE jobID = :job_id");
            $this->db->bind(':job_id', $jobId, PDO::PARAM_INT);
            $result = $this->db->single();
            if (!$result) {
                error_log("[".date('Y-m-d H:i:s T')."] No site allowance found for job ID {$jobId}. Returning 0.");
                return 0.0;
            }
            return (float) $result->siteAllowance;
        } catch (Exception $e) {
            error_log("[".date('Y-m-d H:i:s T')."] Error in getSiteAllowanceForJob for job_id {$jobId}: {$e->getMessage()}");
            return 0.0;
        }
    }
}