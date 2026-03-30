<?php
// Ensure necessary classes are included
require_once __DIR__ . '/../classes/Database.php';

class TimesheetService
{
    private const APP_TZ = 'Australia/Sydney'; // Use Australian Eastern Time (handles AEST/AEDT automatically)

    public $db;

    public function __construct()
    {
        // Ensure all PHP date()/strtotime() calls use Australia/Sydney
        // Note: This sets the global timezone, consistent with DashboardService pattern
        // All services in this application use Australia/Sydney timezone
        date_default_timezone_set(self::APP_TZ);

        $this->db = new Database();
    }
    private function getWeekDates($date)
    {
        // Ensure $date is a DateTime object with Australia/Sydney timezone
        if (!($date instanceof DateTime)) {
            $date = new DateTime($date, new DateTimeZone(self::APP_TZ));
        } else {
            // Ensure the DateTime object uses the correct timezone
            $date->setTimezone(new DateTimeZone(self::APP_TZ));
        }
        $dayOfWeek = (int)$date->format('N'); // 1 (Monday) to 7 (Sunday)
        $offset = ($dayOfWeek + 1) % 7; // Days to subtract to get to Saturday
        $startOfWeek = clone $date;
        $startOfWeek->modify("-$offset days"); // Move to Saturday of the week
        $weekDates = [];
        for ($i = 0; $i < 7; $i++) {
            $currentDate = clone $startOfWeek;
            $weekDates[] = $currentDate->modify("+$i days")->format('Y-m-d');
        }
        return $weekDates; // Returns [Saturday, Sunday, Monday, ..., Friday]
    }

    public function getTimesheets($userID, $role, $weekStart = null) {
        $debug = ['userID' => $userID, 'role' => $role, 'providedWeekStart' => $weekStart];

        try {
            // --- MODIFIED LOGIC START ---
            $weekDates = [];
            $weekStartDate = null;
            $timesheetPeriodFound = false;

            if ($weekStart) {
                $weekDates = $this->getWeekDates($weekStart);
                $weekStartDate = reset($weekDates);
            } else {
                // Original logic for when no weekStart is provided
                $currentWeekDates = $this->getWeekDates(new DateTime('now', new DateTimeZone(self::APP_TZ)));
                $nextWeekDates = $this->getWeekDates(new DateTime('+7 days', new DateTimeZone(self::APP_TZ)));

                // Fetch all assignments first to decide which week to show
                $this->db->query('
                SELECT ja.startTime
                FROM job_assignments ja
                WHERE ja.userID = :userID
            ');
                $this->db->bind(':userID', $userID);
                $allAssignments = $this->db->resultSet();

                $assignedDates = array_map(function($a) {
                    return (new DateTime($a->startTime, new DateTimeZone(self::APP_TZ)))->format('Y-m-d');
                }, $allAssignments);

                foreach ($currentWeekDates as $date) {
                    if (in_array($date, $assignedDates)) {
                        $weekDates = $currentWeekDates;
                        $timesheetPeriodFound = true;
                        break;
                    }
                }

                if (!$timesheetPeriodFound) {
                    foreach ($nextWeekDates as $date) {
                        if (in_array($date, $assignedDates)) {
                            $weekDates = $nextWeekDates;
                            $timesheetPeriodFound = true;
                            break;
                        }
                    }
                }

                if (!$timesheetPeriodFound) {
                    $weekDates = $currentWeekDates;
                    error_log("TimesheetService: No assignments found for current or next week. Defaulting to current week.");
                }
                $weekStartDate = reset($weekDates);
            }
            // --- MODIFIED LOGIC END ---

            $this->db->query('
            SELECT j.jobID, j.title AS job_name, ja.startTime, ja.endTime, j.siteAllowance
            FROM jobs j
            JOIN job_assignments ja ON j.jobID = ja.jobID
            WHERE ja.userID = :userID
            AND ja.startTime BETWEEN :weekStart AND :weekEnd
            ORDER BY j.jobID ASC
        ');
            $this->db->bind(':userID', $userID);
            $this->db->bind(':weekStart', $weekStartDate);
            $this->db->bind(':weekEnd', date('Y-m-d', strtotime($weekStartDate . ' +7 days')));
            $allJobAssignments = $this->db->resultSet();
            $debug['allJobAssignments'] = $allJobAssignments;
            $debug['finalWeekStart'] = $weekStartDate;


            $assignedDatesMap = [];
            $jobDetailsMap = [];

            foreach ($allJobAssignments as $assignment) {
                $jobDetailsMap[$assignment->jobID] = [
                    'title' => $assignment->job_name,
                    'startTime' => $assignment->startTime,
                    'endTime' => $assignment->endTime,
                    'siteAllowance' => floatval($assignment->siteAllowance)
                ];
                $assignmentDate = (new DateTime($assignment->startTime, new DateTimeZone(self::APP_TZ)))->format('Y-m-d');
                if (!isset($assignedDatesMap[$assignmentDate])) {
                    $assignedDatesMap[$assignmentDate] = [];
                }
                $assignedDatesMap[$assignmentDate][] = $assignment->jobID;
            }

            foreach ($assignedDatesMap as $date => $jobIDs) {
                sort($assignedDatesMap[$date]);
            }

            $debug['assignedDatesMap'] = $assignedDatesMap;
            $debug['weekDates'] = $weekDates;

            $existingTimesheetItemsByDateAndJob = [];
            $overallRejectionReason = null;
            $overallStatus = 'Draft';

            if (!empty($weekDates)) {
                $placeholders = [];
                $bindings = [':userID' => $userID];
                foreach ($weekDates as $index => $date) {
                    $placeholder = ':date' . $index;
                    $placeholders[] = $placeholder;
                    $bindings[$placeholder] = $date;
                }

                $this->db->query('
                SELECT ti.*, t.timesheetID, t.jobID, t.status AS timesheet_status, t.rejection_reason,
                       COALESCE(j.title, "Unassigned") AS job_name, u.first_name, u.last_name, 
                       COALESCE(j.siteAllowance, 0) AS siteAllowance
                FROM timesheet_items ti
                JOIN timesheets t ON ti.timesheetID = t.timesheetID
                LEFT JOIN jobs j ON t.jobID = j.jobID
                JOIN users u ON t.userID = u.userID
                WHERE t.userID = :userID
                AND ti.work_date IN (' . implode(',', $placeholders) . ')
                ORDER BY ti.work_date ASC, t.jobID ASC
            ');
                foreach ($bindings as $key => $value) {
                    $this->db->bind($key, $value);
                }
                $existingTimesheetItems = $this->db->resultSet();
                $debug['existingTimesheetItems'] = $existingTimesheetItems;

                foreach ($existingTimesheetItems as $item) {
                    $jobIDToUse = $item->jobID ?? '0';
                    if ($item->timesheet_status === 'Rejected' && $item->rejection_reason) {
                        $overallRejectionReason = $item->rejection_reason;
                        $overallStatus = 'Rejected';
                    }
                    $existingTimesheetItemsByDateAndJob[$item->work_date][$jobIDToUse] = [
                        'timesheetID' => $item->timesheetID,
                        'job_name' => $item->job_name,
                        'timesheet_status' => $item->timesheet_status,
                        'siteAllowance' => floatval($item->siteAllowance ?? 0),
                        'rejection_reason' => $item->rejection_reason,
                        'item_details' => $item
                    ];
                }
            }

            $unifiedTimesheet = [
                'userID' => $userID,
                'first_name' => '',
                'last_name' => '',
                'week_start_date' => $weekStartDate,
                'status' => $overallStatus,
                'rejection_reason' => $overallRejectionReason,
                'items' => [],
                'isSubmitted' => true
            ];

            $this->db->query('SELECT first_name, last_name FROM users WHERE userID = :userID');
            $this->db->bind(':userID', $userID);
            $user = $this->db->single();
            if ($user) {
                $unifiedTimesheet['first_name'] = $user->first_name;
                $unifiedTimesheet['last_name'] = $user->last_name;
            }

            foreach ($weekDates as $date) {
                $jobIDsOnDate = $assignedDatesMap[$date] ?? [];

                if (isset($existingTimesheetItemsByDateAndJob[$date]['0']) || empty($jobIDsOnDate)) {
                    $itemEntry = [
                        'work_date' => $date,
                        'jobID' => null,
                        'job_name' => 'Unassigned',
                        'timesheetID' => null,
                        'status' => 'N/A',
                        'regular_hours' => 0,
                        'overtime_1_5_hours' => 0,
                        'overtime_2_0_hours' => 0,
                        'travel_time_hours' => 0,
                        'shift_allowance_30_hours' => 0,
                        'shift_allowance_100_hours' => 0,
                        'site_allowance_1' => 0,
                        'site_allowance_2' => 0,
                        'daily_travel_allowance' => 0,
                        'meal_allowance' => 0,
                        'travel_kilometers' => 0,
                        'parking_cost' => 0,
                        'other_reimbursable_expenses' => 0,
                        'parking_receipt_path' => null,
                        'other_expense_receipt_path' => null,
                        'job_site_allowance' => 0,
                        'job_note' => '',
                        'startTime' => null,
                        'endTime' => null,
                        'rejection_reason' => null
                    ];

                    if (isset($existingTimesheetItemsByDateAndJob[$date]['0'])) {
                        $existingItemData = $existingTimesheetItemsByDateAndJob[$date]['0']['item_details'];
                        $itemEntry['timesheetID'] = $existingTimesheetItemsByDateAndJob[$date]['0']['timesheetID'];
                        $itemEntry['status'] = $existingTimesheetItemsByDateAndJob[$date]['0']['timesheet_status'];
                        $itemEntry['rejection_reason'] = $existingTimesheetItemsByDateAndJob[$date]['0']['rejection_reason'];
                        $itemEntry['regular_hours'] = floatval($existingItemData->regular_hours);
                        $itemEntry['overtime_1_5_hours'] = floatval($existingItemData->overtime_1_5_hours);
                        $itemEntry['overtime_2_0_hours'] = floatval($existingItemData->overtime_2_0_hours);
                        $itemEntry['travel_time_hours'] = floatval($existingItemData->travel_time_hours);
                        $itemEntry['shift_allowance_30_hours'] = floatval($existingItemData->shift_allowance_30_hours ?? 0);
                        $itemEntry['shift_allowance_100_hours'] = floatval($existingItemData->shift_allowance_100_hours ?? 0);
                        $itemEntry['site_allowance_1'] = floatval($existingItemData->site_allowance_1 ?? 0);
                        $itemEntry['site_allowance_2'] = floatval($existingItemData->site_allowance_2 ?? 0);
                        $itemEntry['daily_travel_allowance'] = $this->normalizeDailyTravelAllowance($existingItemData->daily_travel_allowance ?? 0);
                        $itemEntry['meal_allowance'] = floatval($existingItemData->meal_allowance ?? 0);
                        $itemEntry['travel_kilometers'] = floatval($existingItemData->travel_kilometers ?? 0);
                        $itemEntry['parking_cost'] = floatval($existingItemData->parking_cost);
                        $itemEntry['other_reimbursable_expenses'] = floatval($existingItemData->other_reimbursable_expenses);
                        $itemEntry['parking_receipt_path'] = $existingItemData->parking_receipt_path ?? null;
                        $itemEntry['other_expense_receipt_path'] = $existingItemData->other_expense_receipt_path ?? null;
                        $itemEntry['job_note'] = isset($existingItemData->job_note) ? (string)$existingItemData->job_note : '';
                        if ($role !== 'SubEmployee') {
                            $itemEntry['roster_dayoff'] = floatval($existingItemData->roster_dayoff);
                            $itemEntry['annual_leave'] = floatval($existingItemData->annual_leave);
                            $itemEntry['sick_leave'] = floatval($existingItemData->sick_leave);
                            $itemEntry['school'] = floatval($existingItemData->school);
                            $itemEntry['public_holiday'] = floatval($existingItemData->public_holiday);
                        }
                    }
                    $unifiedTimesheet['items'][] = $itemEntry;
                }

                foreach ($jobIDsOnDate as $jobID) {
                    $jobNameForDay = $jobDetailsMap[$jobID]['title'] ?? 'Unknown Job';
                    $jobSiteAllowance = $jobDetailsMap[$jobID]['siteAllowance'] ?? 0;
                    $startTime = $jobDetailsMap[$jobID]['startTime'] ?? null;
                    $endTime = $jobDetailsMap[$jobID]['endTime'] ?? null;

                    $itemEntry = [
                        'work_date' => $date,
                        'jobID' => $jobID,
                        'job_name' => $jobNameForDay,
                        'timesheetID' => null,
                        'status' => 'Draft',
                        'regular_hours' => 0,
                        'overtime_1_5_hours' => 0,
                        'overtime_2_0_hours' => 0,
                        'travel_time_hours' => 0,
                        'shift_allowance_30_hours' => 0,
                        'shift_allowance_100_hours' => 0,
                        'site_allowance_1' => 0,
                        'site_allowance_2' => 0,
                        'daily_travel_allowance' => 0,
                        'meal_allowance' => 0,
                        'travel_kilometers' => 0,
                        'parking_cost' => 0,
                        'other_reimbursable_expenses' => 0,
                        'parking_receipt_path' => null,
                        'other_expense_receipt_path' => null,
                        'job_site_allowance' => $jobSiteAllowance,
                        'job_note' => '',
                        'startTime' => $startTime,
                        'endTime' => $endTime,
                        'rejection_reason' => null
                    ];

                    if ($role !== 'SubEmployee') {
                        $itemEntry['roster_dayoff'] = 0;
                        $itemEntry['annual_leave'] = 0;
                        $itemEntry['sick_leave'] = 0;
                        $itemEntry['school'] = 0;
                        $itemEntry['public_holiday'] = 0;
                    }

                    if (isset($existingTimesheetItemsByDateAndJob[$date][$jobID])) {
                        $existingItemData = $existingTimesheetItemsByDateAndJob[$date][$jobID]['item_details'];
                        $itemEntry['timesheetID'] = $existingItemData->timesheetID;
                        $itemEntry['status'] = $existingItemData->timesheet_status;
                        $itemEntry['rejection_reason'] = $existingTimesheetItemsByDateAndJob[$date][$jobID]['rejection_reason'];
                        $itemEntry['regular_hours'] = floatval($existingItemData->regular_hours);
                        $itemEntry['overtime_1_5_hours'] = floatval($existingItemData->overtime_1_5_hours);
                        $itemEntry['overtime_2_0_hours'] = floatval($existingItemData->overtime_2_0_hours);
                        $itemEntry['travel_time_hours'] = floatval($existingItemData->travel_time_hours);
                        $itemEntry['shift_allowance_30_hours'] = floatval($existingItemData->shift_allowance_30_hours ?? 0);
                        $itemEntry['shift_allowance_100_hours'] = floatval($existingItemData->shift_allowance_100_hours ?? 0);
                        $itemEntry['site_allowance_1'] = floatval($existingItemData->site_allowance_1 ?? 0);
                        $itemEntry['site_allowance_2'] = floatval($existingItemData->site_allowance_2 ?? 0);
                        $itemEntry['daily_travel_allowance'] = $this->normalizeDailyTravelAllowance($existingItemData->daily_travel_allowance ?? 0);
                        $itemEntry['meal_allowance'] = floatval($existingItemData->meal_allowance ?? 0);
                        $itemEntry['travel_kilometers'] = floatval($existingItemData->travel_kilometers ?? 0);
                        $itemEntry['parking_cost'] = floatval($existingItemData->parking_cost);
                        $itemEntry['other_reimbursable_expenses'] = floatval($existingItemData->other_reimbursable_expenses);
                        $itemEntry['parking_receipt_path'] = $existingItemData->parking_receipt_path ?? null;
                        $itemEntry['other_expense_receipt_path'] = $existingItemData->other_expense_receipt_path ?? null;
                        $itemEntry['job_note'] = isset($existingItemData->job_note) ? (string)$existingItemData->job_note : '';
                        if ($role !== 'SubEmployee') {
                            $itemEntry['roster_dayoff'] = floatval($existingItemData->roster_dayoff);
                            $itemEntry['annual_leave'] = floatval($existingItemData->annual_leave);
                            $itemEntry['sick_leave'] = floatval($existingItemData->sick_leave);
                            $itemEntry['school'] = floatval($existingItemData->school);
                            $itemEntry['public_holiday'] = floatval($existingItemData->public_holiday);
                        }
                        $itemEntry['startTime'] = $startTime;
                        $itemEntry['endTime'] = $endTime;
                    }

                    if (!in_array($itemEntry['status'], ['Submitted', 'Approved', 'ProcessedForPayroll', 'ProcessedForPO', 'N/A'])) {
                        $unifiedTimesheet['isSubmitted'] = false;
                        $unifiedTimesheet['status'] = 'Draft';
                    }
                    $unifiedTimesheet['items'][] = $itemEntry;
                }
            }

            $allAssignedJobsSubmitted = true;
            foreach ($unifiedTimesheet['items'] as $item) {
                if ($item['jobID'] !== null) {
                    if ($item['status'] === 'Draft' || $item['status'] === 'Rejected') {
                        $allAssignedJobsSubmitted = false;
                        $unifiedTimesheet['isSubmitted'] = false;
                        break;
                    }
                }
            }
            if ($allAssignedJobsSubmitted && $unifiedTimesheet['isSubmitted']) {
                $unifiedTimesheet['status'] = 'Submitted';
            }

            usort($unifiedTimesheet['items'], function ($a, $b) {
                $dateComparison = strtotime($a['work_date']) - strtotime($b['work_date']);
                if ($dateComparison === 0) {
                    if ($a['jobID'] === null && $b['jobID'] !== null) return -1;
                    if ($a['jobID'] !== null && $b['jobID'] === null) return 1;
                    return ($a['jobID'] ?? 0) <=> ($b['jobID'] ?? 0);
                }
                return $dateComparison;
            });

            return [
                'success' => true,
                'timesheets' => [$unifiedTimesheet],
                'message' => 'Timesheets fetched successfully.',
                'debug' => $debug
            ];
        } catch (Exception $e) {
            $debug['error'] = $e->getMessage();
            error_log("Error in getTimesheets: " . $e->getMessage() . "\nStack: " . $e->getTraceAsString());
            return [
                'success' => false,
                'timesheets' => [],
                'message' => $e->getMessage(),
                'debug' => $debug
            ];
        }
    }

    public function saveTimesheetItem($userID, $jobID, $workDate, $timesheetItemData)
    {
        error_log("TimesheetService: saveTimesheetItem called for UserID: $userID, JobID: " . ($jobID ?? 'NULL') . ", WorkDate: $workDate");

        $jobID = ($jobID === null || $jobID === '') ? 0 : (int)$jobID;
        $workDateObj = new DateTime($workDate, new DateTimeZone(self::APP_TZ));
        $weekStart = $this->getWeekStart($workDateObj);

        // Find the main timesheet record using userID, jobID, AND week_start_date
        $query = 'SELECT timesheetID, status FROM timesheets WHERE userID = :userID AND week_start_date = :weekStart AND jobID ';
        $query .= ($jobID === 0) ? 'IS NULL' : '= :jobID_val';
        $query .= ' LIMIT 1';

        $this->db->query($query);
        $this->db->bind(':userID', $userID);
        $this->db->bind(':weekStart', $weekStart);
        if ($jobID !== 0) {
            $this->db->bind(':jobID_val', $jobID);
        }
        $mainTimesheet = $this->db->single();

        $currentTimesheetID = null;
        if ($mainTimesheet) {
            $currentTimesheetID = $mainTimesheet->timesheetID;
            if (!in_array($mainTimesheet->status, ['Draft', 'Rejected'])) {
                throw new Exception("Timesheet for job ID " . ($jobID === 0 ? 'unassigned' : $jobID) . " for week starting {$weekStart} is already " . $mainTimesheet->status . ". Cannot save changes.");
            }
        } else {
            $this->db->query('
            INSERT INTO timesheets (userID, jobID, week_start_date, status, createdAt, updatedAt)
            VALUES (:userID, :jobID_val, :weekStart, "Draft", NOW(), NOW())
        ');
            $this->db->bind(':userID', $userID);
            $this->db->bind(':jobID_val', $jobID === 0 ? null : $jobID);
            $this->db->bind(':weekStart', $weekStart);
            $this->db->execute();
            $currentTimesheetID = $this->db->lastInsertId();
            if (!$currentTimesheetID) {
                throw new Exception("Failed to create main timesheet record for UserID: $userID, JobID: " . ($jobID === 0 ? 'unassigned' : $jobID) . " for week starting {$weekStart}.");
            }
            error_log("TimesheetService: Created new main timesheetID: $currentTimesheetID for UserID: $userID, JobID: " . ($jobID === 0 ? 'unassigned' : $jobID) . " for week starting {$weekStart}.");
        }

        $this->db->query('
        SELECT * FROM timesheet_items
        WHERE timesheetID = :timesheetID AND work_date = :workDate
    ');
        $this->db->bind(':timesheetID', $currentTimesheetID);
        $this->db->bind(':workDate', $workDate);
        $existingItem = $this->db->single();
        $itemIdForResponse = $existingItem ? (int)$existingItem->itemID : null;

        $fields = [
            'regular_hours' => floatval($timesheetItemData['regular_hours'] ?? 0),
            'overtime_1_5_hours' => floatval($timesheetItemData['overtime_1_5_hours'] ?? 0),
            'overtime_2_0_hours' => floatval($timesheetItemData['overtime_2_0_hours'] ?? 0),
            'travel_time_hours' => floatval($timesheetItemData['travel_time_hours'] ?? 0),
            'shift_allowance_30_hours' => floatval($timesheetItemData['shift_allowance_30_hours'] ?? 0),
            'shift_allowance_100_hours' => floatval($timesheetItemData['shift_allowance_100_hours'] ?? 0),
            'site_allowance_1' => floatval($timesheetItemData['site_allowance_1'] ?? 0),
            'site_allowance_2' => floatval($timesheetItemData['site_allowance_2'] ?? 0),
            'daily_travel_allowance' => $this->normalizeDailyTravelAllowance($timesheetItemData['daily_travel_allowance'] ?? 0),
            'meal_allowance' => $this->normalizeMealAllowance($timesheetItemData['meal_allowance'] ?? 0),
            'travel_kilometers' => floatval($timesheetItemData['travel_kilometers'] ?? 0),
            'parking_cost' => floatval($timesheetItemData['parking_cost'] ?? 0),
            'other_reimbursable_expenses' => floatval($timesheetItemData['other_reimbursable_expenses'] ?? 0),
            'roster_dayoff' => floatval($timesheetItemData['roster_dayoff'] ?? 0),
            'annual_leave' => floatval($timesheetItemData['annual_leave'] ?? 0),
            'sick_leave' => floatval($timesheetItemData['sick_leave'] ?? 0),
            'school' => floatval($timesheetItemData['school'] ?? 0),
            'public_holiday' => floatval($timesheetItemData['public_holiday'] ?? 0)
        ];

        if (array_key_exists('job_note', $timesheetItemData)) {
            $note = trim((string)$timesheetItemData['job_note']);
            $fields['job_note'] = ($note === '') ? null : $note;
        } elseif ($existingItem && property_exists($existingItem, 'job_note')) {
            $fields['job_note'] = $existingItem->job_note;
        } else {
            $fields['job_note'] = null;
        }

        $attachmentFields = ['parking_receipt_path', 'other_expense_receipt_path'];
        foreach ($attachmentFields as $attachmentField) {
            if (array_key_exists($attachmentField, $timesheetItemData)) {
                $incoming = $timesheetItemData[$attachmentField];
                $incomingList = is_array($incoming) ? $incoming : ($incoming ? [$incoming] : []);
                $finalList = array_values(array_unique(array_filter($incomingList)));
                $fields[$attachmentField] = $finalList ? json_encode($finalList) : null;
            } elseif (!$existingItem) {
                // Ensure new inserts have explicit nulls for attachment columns
                $fields[$attachmentField] = null;
            } else {
                $fields[$attachmentField] = $existingItem->{$attachmentField};
            }
        }

        if ($jobID === 0) {
            $nonLeaveAndAllowanceFields = [
                'regular_hours', 'overtime_1_5_hours', 'overtime_2_0_hours', 'travel_time_hours',
                'shift_allowance_30_hours', 'shift_allowance_100_hours', 'site_allowance_2',
                'meal_allowance', 'travel_kilometers', 'parking_cost', 'other_reimbursable_expenses'
            ];
            foreach ($nonLeaveAndAllowanceFields as $field) {
                $fields[$field] = 0;
            }
            $fields['job_note'] = null;
        }

        $this->db->beginTransaction();
        try {
            if ($existingItem) {
                $updateFields = [];
                foreach ($fields as $field => $value) {
                    $updateFields[] = "$field = :$field";
                }
                $this->db->query('
                UPDATE timesheet_items
                SET ' . implode(', ', $updateFields) . ', updatedAt = NOW()
                WHERE itemID = :itemID
            ');
                $this->db->bind(':itemID', $existingItem->itemID);
            } else {
                $insertColumns = array_keys($fields);
                $insertValues = array_map(fn($col) => ":$col", $insertColumns);
                $this->db->query('
                INSERT INTO timesheet_items (
                    timesheetID, work_date, ' . implode(', ', $insertColumns) . ', createdAt, updatedAt
                )
                VALUES (:timesheetID, :workDate, ' . implode(', ', $insertValues) . ', NOW(), NOW())
            ');
                $this->db->bind(':timesheetID', $currentTimesheetID);
                $this->db->bind(':workDate', $workDate);
            }

            foreach ($fields as $field => $value) {
                $this->db->bind(":$field", $value);
            }
            $this->db->execute();
            if (!$existingItem) {
                $itemIdForResponse = (int)$this->db->lastInsertId();
            }

            $this->recalculateTimesheetTotals((int)$currentTimesheetID);
            $this->recalculateWeekTotalsForUser((int)$userID, $weekStart);

            $this->db->commit();
            error_log("TimesheetService: saveTimesheetItem committed for TimesheetID: $currentTimesheetID");
            return [
                'success' => true,
                'timesheetID' => $currentTimesheetID,
                'itemID' => $itemIdForResponse
            ];
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("TimesheetService: Error saving timesheet item for UserID: $userID, JobID: " . ($jobID === 0 ? 'unassigned' : $jobID) . ", WorkDate: $workDate - " . $e->getMessage() . "\nStack trace: " . $e->getTraceAsString());
            throw $e;
        }
    }

    private function recalculateTimesheetTotals(int $timesheetID): void
    {
        $this->db->query('
            SELECT
                COALESCE(SUM(regular_hours), 0) as total_regular_hours,
                COALESCE(SUM(overtime_1_5_hours), 0) as total_overtime_1_5_hours,
                COALESCE(SUM(overtime_2_0_hours), 0) as total_overtime_2_0_hours,
                COALESCE(SUM(travel_time_hours), 0) as total_travel_time_hours,
                COALESCE(SUM(shift_allowance_30_hours), 0) as total_shift_allowance_30_hours,
                COALESCE(SUM(shift_allowance_100_hours), 0) as total_shift_allowance_100_hours,
                COALESCE(SUM(site_allowance_1), 0) as total_site_allowance_1,
                COALESCE(SUM(site_allowance_2), 0) as total_site_allowance_2,
                COALESCE(SUM(daily_travel_allowance), 0) as total_daily_travel_allowance,
                COALESCE(SUM(meal_allowance), 0) as total_meal_allowance,
                COALESCE(SUM(travel_kilometers), 0) as total_travel_kilometers,
                COALESCE(SUM(parking_cost), 0) as total_parking_cost,
                COALESCE(SUM(other_reimbursable_expenses), 0) as total_other_reimbursable_expenses,
                COALESCE(SUM(roster_dayoff), 0) as total_roster_dayoff,
                COALESCE(SUM(annual_leave), 0) as total_annual_leave,
                COALESCE(SUM(sick_leave), 0) as total_sick_leave,
                COALESCE(SUM(school), 0) as total_school,
                COALESCE(SUM(public_holiday), 0) as total_public_holiday
            FROM timesheet_items
            WHERE timesheetID = :timesheetID
        ');
        $this->db->bind(':timesheetID', $timesheetID);
        $totals = $this->db->single();

        if (!$totals) {
            $totals = (object)[
                'total_regular_hours' => 0,
                'total_overtime_1_5_hours' => 0,
                'total_overtime_2_0_hours' => 0,
                'total_travel_time_hours' => 0,
                'total_shift_allowance_30_hours' => 0,
                'total_shift_allowance_100_hours' => 0,
                'total_site_allowance_1' => 0,
                'total_site_allowance_2' => 0,
                'total_daily_travel_allowance' => 0,
                'total_meal_allowance' => 0,
                'total_travel_kilometers' => 0,
                'total_parking_cost' => 0,
                'total_other_reimbursable_expenses' => 0,
                'total_roster_dayoff' => 0,
                'total_annual_leave' => 0,
                'total_sick_leave' => 0,
                'total_school' => 0,
                'total_public_holiday' => 0,
            ];
        }

        $this->db->query('
            UPDATE timesheets
            SET total_regular_hours = :total_regular_hours,
                total_overtime_1_5_hours = :total_overtime_1_5_hours,
                total_overtime_2_0_hours = :total_overtime_2_0_hours,
                total_travel_time_hours = :total_travel_time_hours,
                total_shift_allowance_30_hours = :total_shift_allowance_30_hours,
                total_shift_allowance_100_hours = :total_shift_allowance_100_hours,
                total_site_allowance_1 = :total_site_allowance_1,
                total_site_allowance_2 = :total_site_allowance_2,
                total_daily_travel_allowance = :total_daily_travel_allowance,
                total_meal_allowance = :total_meal_allowance,
                total_travel_kilometers = :total_travel_kilometers,
                total_parking_cost = :total_parking_cost,
                total_other_reimbursable_expenses = :total_other_reimbursable_expenses,
                roster_dayoff = :total_roster_dayoff,
                annual_leave = :total_annual_leave,
                sick_leave = :total_sick_leave,
                school = :total_school,
                public_holiday = :total_public_holiday,
                updatedAt = NOW()
            WHERE timesheetID = :timesheetID
        ');
        $this->db->bind(':timesheetID', $timesheetID);
        $this->db->bind(':total_regular_hours', floatval($totals->total_regular_hours));
        $this->db->bind(':total_overtime_1_5_hours', floatval($totals->total_overtime_1_5_hours));
        $this->db->bind(':total_overtime_2_0_hours', floatval($totals->total_overtime_2_0_hours));
        $this->db->bind(':total_travel_time_hours', floatval($totals->total_travel_time_hours));
        $this->db->bind(':total_shift_allowance_30_hours', floatval($totals->total_shift_allowance_30_hours));
        $this->db->bind(':total_shift_allowance_100_hours', floatval($totals->total_shift_allowance_100_hours));
        $this->db->bind(':total_site_allowance_1', floatval($totals->total_site_allowance_1));
        $this->db->bind(':total_site_allowance_2', floatval($totals->total_site_allowance_2));
        $this->db->bind(':total_daily_travel_allowance', floatval($totals->total_daily_travel_allowance));
        $this->db->bind(':total_meal_allowance', floatval($totals->total_meal_allowance));
        $this->db->bind(':total_travel_kilometers', floatval($totals->total_travel_kilometers));
        $this->db->bind(':total_parking_cost', floatval($totals->total_parking_cost));
        $this->db->bind(':total_other_reimbursable_expenses', floatval($totals->total_other_reimbursable_expenses));
        $this->db->bind(':total_roster_dayoff', floatval($totals->total_roster_dayoff));
        $this->db->bind(':total_annual_leave', floatval($totals->total_annual_leave));
        $this->db->bind(':total_sick_leave', floatval($totals->total_sick_leave));
        $this->db->bind(':total_school', floatval($totals->total_school));
        $this->db->bind(':total_public_holiday', floatval($totals->total_public_holiday));
        $this->db->execute();
    }

    private function recalculateWeekTotalsForUser(int $userID, string $weekStart): void
    {
        $this->db->query('
            SELECT timesheetID
            FROM timesheets
            WHERE userID = :userID AND week_start_date = :weekStart
        ');
        $this->db->bind(':userID', $userID);
        $this->db->bind(':weekStart', $weekStart);
        $timesheetRows = $this->db->resultSet();

        foreach ($timesheetRows as $row) {
            $tsId = isset($row->timesheetID) ? (int)$row->timesheetID : null;
            if ($tsId) {
                $this->recalculateTimesheetTotals($tsId);
            }
        }
    }

    public function submitTimesheet($timesheetID, $userID)
    {
        $this->db->beginTransaction();
        try {
            $this->db->query("SELECT status FROM timesheets WHERE timesheetID = :timesheetID AND userID = :userID");
            $this->db->bind(':timesheetID', $timesheetID);
            $this->db->bind(':userID', $userID);
            $currentTimesheet = $this->db->single();

            if (!$currentTimesheet) {
                throw new Exception("Timesheet not found or does not belong to you.");
            }
            if (!in_array($currentTimesheet->status, ['Draft', 'Rejected'])) {
                throw new Exception("Timesheet is already " . $currentTimesheet->status . ". Cannot submit.");
            }

            $this->db->query('
                UPDATE timesheets
                SET status = "Submitted",
                    updatedAt = NOW()
                WHERE timesheetID = :timesheetID
            ');
            $this->db->bind(':timesheetID', $timesheetID);
            $this->db->execute();

            $this->db->commit();
            return ['success' => true];
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error in submitTimesheet: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function processSubEmployeeSuperannuation(int $userID, int $timesheetID, float $superAmount, string $weekStart): bool
    {
        try {
            $weekEnd = date('Y-m-d', strtotime($weekStart . ' +6 days'));
            $paymentDate = date('Y-m-d', strtotime($weekStart . ' +7 days'));

            // Find or create the pay run for the specified week
            $this->db->query('
                SELECT pay_run_id FROM pay_runs
                WHERE period_start_date = :start AND period_end_date = :end
            ');
            $this->db->bind(':start', $weekStart);
            $this->db->bind(':end', $weekEnd);
            $payRun = $this->db->single();

            $payRunId = $payRun ? $payRun->pay_run_id : null;
            if (!$payRunId) {
                $this->db->query('
                    INSERT INTO pay_runs (period_start_date, period_end_date, payment_date, status)
                    VALUES (:start, :end, :payment, "PROCESSED_LOCALLY")
                ');
                $this->db->bind(':start', $weekStart);
                $this->db->bind(':end', $weekEnd);
                $this->db->bind(':payment', $paymentDate);
                $this->db->execute();
                $payRunId = $this->db->lastInsertId();
                if (!$payRunId) {
                    throw new Exception("Failed to create new pay run.");
                }
                error_log("TimesheetService: Created new pay run ID: {$payRunId} for period {$weekStart} to {$weekEnd}");
            }

            // Find or create the payslip for the user in this pay run
            $this->db->query('
                SELECT payslip_id FROM payslips
                WHERE pay_run_id = :pay_run_id AND employee_id = :employee_id
            ');
            $this->db->bind(':pay_run_id', $payRunId);
            $this->db->bind(':employee_id', $userID);
            $payslip = $this->db->single();

            $payslipId = $payslip ? $payslip->payslip_id : null;
            if (!$payslipId) {
                // Removed timesheetID column from payslips INSERT; link via payrun_timesheet_link instead
                $this->db->query('
                    INSERT INTO payslips (pay_run_id, employee_id, gross_amount)
                    VALUES (:pay_run_id, :employee_id, 0)
                ');
                $this->db->bind(':pay_run_id', $payRunId);
                $this->db->bind(':employee_id', $userID);
                $this->db->execute();
                $payslipId = $this->db->lastInsertId();
                if (!$payslipId) {
                    throw new Exception("Failed to create new payslip for user {$userID} in pay run {$payRunId}.");
                }
                error_log("TimesheetService: Created new payslip ID: {$payslipId} for user {$userID} in pay run {$payRunId}");
            } else {
                // If a payslip already exists, remove any old superannuation line for this week to prevent duplicates.
                $this->db->query("DELETE FROM payslip_lines WHERE payslip_id = :payslip_id AND line_description LIKE '%Superannuation (12%)%'");
                $this->db->bind(':payslip_id', $payslipId);
                $this->db->execute();
            }

            // Ensure pay run to timesheet link exists for traceability
            $this->db->query('
                SELECT 1 FROM payrun_timesheet_link
                WHERE pay_run_id = :pr_id AND timesheet_id = :ts_id
                LIMIT 1
            ');
            $this->db->bind(':pr_id', $payRunId);
            $this->db->bind(':ts_id', $timesheetID);
            $linkExists = $this->db->single();
            if (!$linkExists) {
                $this->db->query('
                    INSERT INTO payrun_timesheet_link (pay_run_id, timesheet_id)
                    VALUES (:pr_id, :ts_id)
                ');
                $this->db->bind(':pr_id', $payRunId);
                $this->db->bind(':ts_id', $timesheetID);
                $this->db->execute();
                error_log("TimesheetService: Linked timesheet {$timesheetID} to pay run {$payRunId}.");
            }

            $this->db->query("SELECT first_name, last_name FROM users WHERE userID = :userID");
            $this->db->bind(':userID', $userID);
            $employee = $this->db->single();
            $employeeName = $employee ? "{$employee->first_name} {$employee->last_name}" : "Sub-Employee {$userID}";

            $superDesc = "{$employeeName} Superannuation (12%) Week Ending " . date('d/m/y', strtotime($weekEnd));
            $this->db->query('
                INSERT INTO payslip_lines (payslip_id, line_description, hours, rate_applied, amount)
                VALUES (:p_id, :desc, :h, :r, :a)
            ');
            $this->db->bind(':p_id', $payslipId);
            $this->db->bind(':desc', $superDesc);
            $this->db->bind(':h', 0);
            $this->db->bind(':r', 0);
            $this->db->bind(':a', $superAmount);
            $this->db->execute();
            error_log("TimesheetService: Added super line for payslip {$payslipId}: Amount {$superAmount}");

            // Update payslip gross amount
            $this->db->query('
                UPDATE payslips SET gross_amount = (SELECT COALESCE(SUM(amount), 0) FROM payslip_lines WHERE payslip_id = :payslip_id_sum)
                WHERE payslip_id = :payslip_id_update
            ');
            $this->db->bind(':payslip_id_sum', $payslipId);
            $this->db->bind(':payslip_id_update', $payslipId);
            $this->db->execute();
            error_log("TimesheetService: Updated payslip {$payslipId} gross amount.");

            return true;
        } catch (Exception $e) {
            error_log("Error in processSubEmployeeSuperannuation for UserID {$userID}, TimesheetID {$timesheetID}: {$e->getMessage()}\nTrace: {$e->getTraceAsString()}");
            throw $e;
        }
    }

    //processSubcontractorSuperannuation
    public function processSubcontractorSuperannuation(int $userID, int $timesheetID, float $superAmount, string $weekStart): bool
    {
        try {
            $weekEnd = date('Y-m-d', strtotime($weekStart . ' +6 days'));
            $paymentDate = date('Y-m-d', strtotime($weekStart . ' +7 days'));

            // Find or create the pay run for the specified week
            $this->db->query('
                SELECT pay_run_id FROM pay_runs
                WHERE period_start_date = :start AND period_end_date = :end
            ');
            $this->db->bind(':start', $weekStart);
            $this->db->bind(':end', $weekEnd);
            $payRun = $this->db->single();

            $payRunId = $payRun ? $payRun->pay_run_id : null;
            if (!$payRunId) {
                $this->db->query('
                    INSERT INTO pay_runs (period_start_date, period_end_date, payment_date, status)
                    VALUES (:start, :end, :payment, "PROCESSED_LOCALLY")
                ');
                $this->db->bind(':start', $weekStart);
                $this->db->bind(':end', $weekEnd);
                $this->db->bind(':payment', $paymentDate);
                $this->db->execute();
                $payRunId = $this->db->lastInsertId();
                if (!$payRunId) {
                    throw new Exception("Failed to create new pay run.");
                }
                error_log("TimesheetService: Created new pay run ID: {$payRunId} for period {$weekStart} to {$weekEnd}");
            }

            // Find or create the payslip for the user in this pay run
            $this->db->query('
                SELECT payslip_id FROM payslips
                WHERE pay_run_id = :pay_run_id AND employee_id = :employee_id
            ');
            $this->db->bind(':pay_run_id', $payRunId);
            $this->db->bind(':employee_id', $userID);
            $payslip = $this->db->single();

            $payslipId = $payslip ? $payslip->payslip_id : null;
            if (!$payslipId) {
                // Removed timesheetID column from payslips INSERT; link via payrun_timesheet_link instead
                $this->db->query('
                    INSERT INTO payslips (pay_run_id, employee_id, gross_amount)
                    VALUES (:pay_run_id, :employee_id, 0) 
                ');
                $this->db->bind(':pay_run_id', $payRunId);
                $this->db->bind(':employee_id', $userID);
                $this->db->execute();
                $payslipId = $this->db->lastInsertId();
                if (!$payslipId) {
                    throw new Exception("Failed to create new payslip for user {$userID} in pay run {$payRunId}.");
                }
                error_log("TimesheetService: Created new payslip ID: {$payslipId} for user {$userID} in pay run {$payRunId}");
            } else {
                // If a payslip already exists, remove any old superannuation line for this week to prevent duplicates.
                $this->db->query("DELETE FROM payslip_lines WHERE payslip_id = :payslip_id AND line_description LIKE '%Superannuation (12%)%'");
                $this->db->bind(':payslip_id', $payslipId);
                $this->db->execute();
            }

            // Ensure pay run to timesheet link exists for traceability
            $this->db->query('
                SELECT 1 FROM payrun_timesheet_link
                WHERE pay_run_id = :pr_id AND timesheet_id = :ts_id
                LIMIT 1
            ');
            $this->db->bind(':pr_id', $payRunId);
            $this->db->bind(':ts_id', $timesheetID);
            $linkExists = $this->db->single();
            if (!$linkExists) {
                $this->db->query('
                    INSERT INTO payrun_timesheet_link (pay_run_id, timesheet_id)
                    VALUES (:pr_id, :ts_id)
                ');
                $this->db->bind(':pr_id', $payRunId);
                $this->db->bind(':ts_id', $timesheetID);
                $this->db->execute();
                error_log("TimesheetService: Linked timesheet {$timesheetID} to pay run {$payRunId}.");
            }

            $this->db->query("SELECT first_name, last_name FROM users WHERE userID = :userID");
            $this->db->bind(':userID', $userID);
            $employee = $this->db->single();
            $employeeName = $employee ? "{$employee->first_name} {$employee->last_name}" : "Subcontractor {$userID}";
            $superDesc = "{$employeeName} Superannuation (12%) Week Ending " . date('d/m/y', strtotime($weekEnd));
            $this->db->query('
                INSERT INTO payslip_lines (payslip_id, line_description, hours, rate_applied, amount)
                VALUES (:p_id, :desc, :h, :r, :a) 
            ');
            $this->db->bind(':p_id', $payslipId);
            $this->db->bind(':desc', $superDesc);
            $this->db->bind(':h', 0);
            $this->db->bind(':r', 0);
            $this->db->bind(':a', $superAmount);
            $this->db->execute();
            error_log("TimesheetService: Added super line for payslip {$payslipId}: Amount {$superAmount}");
            // Update payslip gross amount
            $this->db->query('
                UPDATE payslips SET gross_amount = (SELECT COALESCE(SUM(amount), 0) FROM payslip_lines WHERE payslip_id = :payslip_id_sum)
                WHERE payslip_id = :payslip_id_update
            ');
            $this->db->bind(':payslip_id_sum', $payslipId);
            $this->db->bind(':payslip_id_update', $payslipId);
            $this->db->execute();
            error_log("TimesheetService: Updated payslip {$payslipId} gross amount.");
            return true;
        } catch (Exception $e) {
            error_log("Error in processSubcontractorSuperannuation for UserID {$userID}, TimesheetID {$timesheetID}: {$e->getMessage()}\nTrace: {$e->getTraceAsString()}");
            throw $e;

        }
    }

    public function getPaginatedTimesheets($limit, $offset, $search = '', $employeeRoles = ['DirectEmployee'], $companyId = null)
    {
        if (!is_array($employeeRoles)) {
            $employeeRoles = array_map('trim', explode(',', (string)$employeeRoles));
        }
        $employeeRoles = array_filter($employeeRoles);
        if (empty($employeeRoles)) {
            $employeeRoles = ['DirectEmployee'];
        }

        // Build placeholders for roles
        $rolePlaceholders = [];
        foreach ($employeeRoles as $idx => $role) {
            $rolePlaceholders[] = ":role{$idx}";
        }

        // Expression to derive week start (Saturday)
        $WEEK_START_EXPR = 'DATE_SUB(ti.work_date, INTERVAL (WEEKDAY(ti.work_date) + 2) % 7 DAY)';

        // Base FROM/JOIN section
        $baseFrom = '
            FROM timesheets t
            JOIN users u ON t.userID = u.userID
            JOIN timesheet_items ti ON t.timesheetID = ti.timesheetID
            LEFT JOIN jobs j ON t.jobID = j.jobID
            LEFT JOIN company_employees ce ON u.userID = ce.userID AND u.role = "SubEmployee"
            LEFT JOIN companies c ON (
                ce.companyID = c.companyID
                OR c.subcontractorID = u.userID
            )
            WHERE u.role IN (' . implode(',', $rolePlaceholders) . ')
        ';

        $whereClauses = [];

        if ($search) {
            $whereClauses[] = '(u.first_name LIKE :search OR u.last_name LIKE :search OR j.title LIKE :search)';
        }

        if ($companyId) {
            $hasSubEmployee   = in_array('SubEmployee', $employeeRoles);
            $hasSubcontractor = in_array('Subcontractor', $employeeRoles);

            if ($hasSubEmployee && $hasSubcontractor) {
                $whereClauses[] = '(
                    (u.role = "SubEmployee" AND ce.companyID = :companyId)
                    OR
                    (u.role = "Subcontractor" AND c.companyID = :companyId)
                )';
            } elseif ($hasSubEmployee) {
                $whereClauses[] = '(u.role = "SubEmployee" AND ce.companyID = :companyId)';
            } elseif ($hasSubcontractor) {
                $whereClauses[] = '(u.role = "Subcontractor" AND c.companyID = :companyId)';
            }
        }

        $whereSql = '';
        if (!empty($whereClauses)) {
            $whereSql = ' AND ' . implode(' AND ', $whereClauses);
        }

        // Aggregated weekly status with deterministic precedence:
        // ProcessedForPO/ProcessedForPayroll > Approved > Rejected > Submitted > Draft
        $aggregatedStatusExpr = "
            CASE
                WHEN SUM(CASE WHEN t.status IN ('ProcessedForPO','ProcessedForPayroll') THEN 1 ELSE 0 END) > 0
                     THEN CASE
                              WHEN SUM(CASE WHEN t.status = 'ProcessedForPO' THEN 1 ELSE 0 END) > 0 THEN 'ProcessedForPO'
                              ELSE 'ProcessedForPayroll'
                          END
                WHEN SUM(CASE WHEN t.status = 'Approved' THEN 1 ELSE 0 END) > 0 THEN 'Approved'
                WHEN SUM(CASE WHEN t.status = 'Rejected' THEN 1 ELSE 0 END) > 0 THEN 'Rejected'
                WHEN SUM(CASE WHEN t.status = 'Submitted' THEN 1 ELSE 0 END) > 0 THEN 'Submitted'
                ELSE 'Draft'
            END
        ";

        $query = '
            SELECT
                MIN(t.timesheetID) AS timesheetID,
                u.userID,
                u.first_name,
                u.last_name,
                u.role,
                ' . $WEEK_START_EXPR . ' AS week_start_date,
                GROUP_CONCAT(DISTINCT j.title ORDER BY j.title SEPARATOR ", ") AS job_names,
                ' . $aggregatedStatusExpr . ' AS status,
                MIN(t.createdAt) AS createdAt,
                COALESCE(SUM(ti.regular_hours), 0) AS total_regular_hours,
                COALESCE(SUM(ti.overtime_1_5_hours), 0) AS total_overtime_1_5_hours,
                COALESCE(SUM(ti.overtime_2_0_hours), 0) AS total_overtime_2_0_hours,
                COALESCE(SUM(ti.travel_time_hours), 0) AS total_travel_time_hours,
                COALESCE(SUM(ti.parking_cost), 0) AS total_parking_cost,
                COALESCE(SUM(ti.other_reimbursable_expenses), 0) AS total_other_reimbursable_expenses
            ' . $baseFrom . $whereSql . '
            GROUP BY
                u.userID,
                u.first_name,
                u.last_name,
                u.role,
                ' . $WEEK_START_EXPR . '
            ORDER BY week_start_date DESC, u.last_name ASC, u.first_name ASC
            LIMIT :limit OFFSET :offset
        ';

        $this->db->query($query);

        foreach ($employeeRoles as $idx => $role) {
            $this->db->bind(":role{$idx}", $role);
        }
        if ($search) {
            $this->db->bind(':search', '%' . $search . '%');
        }
        if ($companyId) {
            $this->db->bind(':companyId', $companyId);
        }
        $this->db->bind(':limit', (int)$limit, PDO::PARAM_INT);
        $this->db->bind(':offset', (int)$offset, PDO::PARAM_INT);

        return $this->db->resultSet();
    }

    public function getTimesheetCount($search = '', $employeeRoles = ['DirectEmployee'], $companyId = null)
    {
        if (!is_array($employeeRoles)) {
            $employeeRoles = array_map('trim', explode(',', (string)$employeeRoles));
        }
        $employeeRoles = array_filter($employeeRoles);
        if (empty($employeeRoles)) {
            $employeeRoles = ['DirectEmployee'];
        }

        $rolePlaceholders = [];
        foreach ($employeeRoles as $idx => $role) {
            $rolePlaceholders[] = ":role{$idx}";
        }

        $WEEK_START_EXPR = 'DATE_SUB(ti.work_date, INTERVAL (WEEKDAY(ti.work_date) + 2) % 7 DAY)';

        $baseFrom = '
            FROM timesheets t
            JOIN users u ON t.userID = u.userID
            JOIN timesheet_items ti ON t.timesheetID = ti.timesheetID
            LEFT JOIN jobs j ON t.jobID = j.jobID
            LEFT JOIN company_employees ce ON u.userID = ce.userID AND u.role = "SubEmployee"
            LEFT JOIN companies c ON (
                ce.companyID = c.companyID
                OR c.subcontractorID = u.userID
            )
            WHERE u.role IN (' . implode(',', $rolePlaceholders) . ')
        ';

        $whereClauses = [];

        if ($search) {
            $whereClauses[] = '(u.first_name LIKE :search OR u.last_name LIKE :search OR j.title LIKE :search)';
        }

        if ($companyId) {
            $hasSubEmployee   = in_array('SubEmployee', $employeeRoles);
            $hasSubcontractor = in_array('Subcontractor', $employeeRoles);

            if ($hasSubEmployee && $hasSubcontractor) {
                $whereClauses[] = '(
                    (u.role = "SubEmployee" AND ce.companyID = :companyId)
                    OR
                    (u.role = "Subcontractor" AND c.companyID = :companyId)
                )';
            } elseif ($hasSubEmployee) {
                $whereClauses[] = '(u.role = "SubEmployee" AND ce.companyID = :companyId)';
            } elseif ($hasSubcontractor) {
                $whereClauses[] = '(u.role = "Subcontractor" AND c.companyID = :companyId)';
            }
        }

        $whereSql = '';
        if (!empty($whereClauses)) {
            $whereSql = ' AND ' . implode(' AND ', $whereClauses);
        }

        $query = '
            SELECT COUNT(*) AS total FROM (
                SELECT
                    u.userID,
                    ' . $WEEK_START_EXPR . ' AS week_start_group
                ' . $baseFrom . $whereSql . '
                GROUP BY
                    u.userID,
                    ' . $WEEK_START_EXPR . '
            ) AS grouped
        ';

        $this->db->query($query);

        foreach ($employeeRoles as $idx => $role) {
            $this->db->bind(":role{$idx}", $role);
        }
        if ($search) {
            $this->db->bind(':search', '%' . $search . '%');
        }
        if ($companyId) {
            $this->db->bind(':companyId', $companyId);
        }

        $this->db->execute();
        $row = $this->db->single();
        return $row ? (int)$row->total : 0;
    }

    public function getTimesheetDetailsById($timesheetID)
    {
        $this->db->query('
        SELECT
            t.*,
            u.first_name,
            u.last_name,
            j.title AS job_name,
            ce.companyID
        FROM timesheets t
        JOIN users u ON t.userID = u.userID
        JOIN jobs j ON t.jobID = j.jobID
        LEFT JOIN company_employees ce ON u.userID = ce.userID
        WHERE t.timesheetID = :timesheetID
    ');
        $this->db->bind(':timesheetID', $timesheetID);
        $timesheet = $this->db->single();

        if ($timesheet) {
            $this->db->query('
            SELECT
                ti.*,
                t.status
            FROM timesheet_items ti
            JOIN timesheets t ON ti.timesheetID = t.timesheetID
            WHERE ti.timesheetID = :timesheetID
            ORDER BY ti.work_date ASC
        ');
            $this->db->bind(':timesheetID', $timesheetID);
            $timesheet->items = $this->db->resultSet();

            $timesheet->total_regular_hours = 0;
            $timesheet->total_overtime_1_5_hours = 0;
            $timesheet->total_overtime_2_0_hours = 0;
            $timesheet->total_travel_time_hours = 0;
            $timesheet->total_parking_cost = 0;
            $timesheet->total_other_reimbursable_expenses = 0;
            $timesheet->total_shift_allowance_30_hours = 0;
            $timesheet->total_shift_allowance_100_hours = 0;
            $timesheet->total_daily_travel_allowance = 0;
            $timesheet->total_meal_allowance = 0;
            $timesheet->total_travel_kilometers = 0;
            $timesheet->total_site_allowance_1 = 0;
            $timesheet->total_site_allowance_2 = 0;

            foreach ($timesheet->items as $item) {
                $timesheet->total_regular_hours += floatval($item->regular_hours);
                $timesheet->total_overtime_1_5_hours += floatval($item->overtime_1_5_hours);
                $timesheet->total_overtime_2_0_hours += floatval($item->overtime_2_0_hours);
                $timesheet->total_travel_time_hours += floatval($item->travel_time_hours);
                $timesheet->total_parking_cost += floatval($item->parking_cost);
                $timesheet->total_other_reimbursable_expenses += floatval($item->other_reimbursable_expenses);
                $timesheet->total_shift_allowance_30_hours += floatval($item->shift_allowance_30_hours);
                $timesheet->total_shift_allowance_100_hours += floatval($item->shift_allowance_100_hours);
                $timesheet->total_daily_travel_allowance += floatval($item->daily_travel_allowance);
                $timesheet->total_meal_allowance += floatval($item->meal_allowance);
                $timesheet->total_travel_kilometers += floatval($item->travel_kilometers);
                $timesheet->total_site_allowance_1 += floatval($item->site_allowance_1);
                $timesheet->total_site_allowance_2 += floatval($item->site_allowance_2);
            }
        }

        return $timesheet;
    }

    public function getWeeklyTimesheetDetails($userID, $weekStart)
    {
        $weekEnd = date('Y-m-d', strtotime($weekStart . ' +6 days'));

        /*
         * Problem:
         * Subcontractors are not in company_employees, so ce.companyID is NULL.
         * Frontend then posts company_id = null to generate_po -> "Invalid Company ID."
         *
         * Fix:
         * Derive a companyID for subcontractors by looking up (one) company they own.
         * We use a scalar subquery:
         * (SELECT c.companyID FROM companies c WHERE c.subcontractorID = u.userID LIMIT 1)
         * Then COALESCE with ce.companyID (sub-employee case).
         *
         * NOTE: If a subcontractor can own multiple companies and you need to pick a
         * specific one (e.g., the one whose sub-employee timesheets are being viewed),
         * you may need to extend this logic later to choose based on week/date or an
         * explicit company selection in the UI.
         */

        $this->db->query('
            SELECT
                u.userID,
                u.first_name,
                u.last_name,
                u.profile_picture,
                u.role,
                COALESCE(
                    ce.companyID,
                    (SELECT c.companyID FROM companies c WHERE c.subcontractorID = u.userID LIMIT 1)
                ) AS companyID,
                :weekStart AS week_start_date,
                COALESCE(
                    (SELECT status FROM timesheets WHERE userID = u.userID AND status = "Approved"  AND timesheetID IN (SELECT timesheetID FROM timesheet_items WHERE work_date BETWEEN :weekStart_sub1 AND :weekEnd_sub1) LIMIT 1),
                    (SELECT status FROM timesheets WHERE userID = u.userID AND status = "Submitted" AND timesheetID IN (SELECT timesheetID FROM timesheet_items WHERE work_date BETWEEN :weekStart_sub2 AND :weekEnd_sub2) LIMIT 1),
                    (SELECT status FROM timesheets WHERE userID = u.userID AND status = "Rejected"  AND timesheetID IN (SELECT timesheetID FROM timesheet_items WHERE work_date BETWEEN :weekStart_sub3 AND :weekEnd_sub3) LIMIT 1),
                    (SELECT status FROM timesheets WHERE userID = u.userID AND status = "Draft"     AND timesheetID IN (SELECT timesheetID FROM timesheet_items WHERE work_date BETWEEN :weekStart_sub4 AND :weekEnd_sub4) LIMIT 1),
                    "N/A"
                ) AS status,
                (SELECT GROUP_CONCAT(DISTINCT rejection_reason)
                   FROM timesheets
                  WHERE userID = u.userID
                    AND status = "Rejected"
                    AND rejection_reason IS NOT NULL
                    AND timesheetID IN (
                        SELECT timesheetID
                          FROM timesheet_items
                         WHERE work_date BETWEEN :weekStart_sub5 AND :weekEnd_sub5
                    )
                ) AS rejection_reason,
                MIN(t.createdAt) AS createdAt,
                MAX(t.approved_by_userID) AS approved_by_userID,
                MAX(t.approved_at) AS approved_at
            FROM users u
            LEFT JOIN company_employees ce ON u.userID = ce.userID
            LEFT JOIN timesheets t ON u.userID = t.userID
            LEFT JOIN timesheet_items ti
                ON t.timesheetID = ti.timesheetID
               AND ti.work_date BETWEEN :weekStart AND :weekEnd
            WHERE u.userID = :userID
            GROUP BY u.userID, companyID
        ');
        $this->db->bind(':userID', $userID);
        $this->db->bind(':weekStart', $weekStart);
        $this->db->bind(':weekEnd', $weekEnd);
        $this->db->bind(':weekStart_sub1', $weekStart);
        $this->db->bind(':weekEnd_sub1', $weekEnd);
        $this->db->bind(':weekStart_sub2', $weekStart);
        $this->db->bind(':weekEnd_sub2', $weekEnd);
        $this->db->bind(':weekStart_sub3', $weekStart);
        $this->db->bind(':weekEnd_sub3', $weekEnd);
        $this->db->bind(':weekStart_sub4', $weekStart);
        $this->db->bind(':weekEnd_sub4', $weekEnd);
        $this->db->bind(':weekStart_sub5', $weekStart);
        $this->db->bind(':weekEnd_sub5', $weekEnd);
        $summary = $this->db->single();

        if ($summary) {
            $this->db->query('
                SELECT
                    ti.*,
                    j.title AS job_name,
                    t.jobID,
                    t.status AS status
                FROM timesheet_items ti
                JOIN timesheets t ON ti.timesheetID = t.timesheetID
                LEFT JOIN jobs j ON t.jobID = j.jobID
                WHERE t.userID = :userID
                  AND ti.work_date BETWEEN :weekStart AND :weekEnd
                  AND (
                        ti.regular_hours > 0 OR
                        ti.overtime_1_5_hours > 0 OR
                        ti.overtime_2_0_hours > 0 OR
                        ti.travel_time_hours > 0 OR
                        ti.parking_cost > 0 OR
                        ti.other_reimbursable_expenses > 0 OR
                        ti.roster_dayoff > 0 OR
                        ti.annual_leave > 0 OR
                        ti.sick_leave > 0 OR
                        ti.school > 0 OR
                        ti.public_holiday > 0 OR
                        ti.shift_allowance_30_hours > 0 OR
                        ti.shift_allowance_100_hours > 0 OR
                        ti.daily_travel_allowance > 0 OR
                        ti.meal_allowance > 0 OR
                        ti.travel_kilometers > 0 OR
                        ti.site_allowance_1 > 0 OR
                        ti.site_allowance_2 > 0
                  )
                ORDER BY ti.work_date ASC
            ');
            $this->db->bind(':userID', $userID);
            $this->db->bind(':weekStart', $weekStart);
            $this->db->bind(':weekEnd', $weekEnd);
            $items = $this->db->resultSet();
            $summary->items = $items;

            // Initialize totals
            $summary->total_regular_hours = 0;
            $summary->total_overtime_1_5_hours = 0;
            $summary->total_overtime_2_0_hours = 0;
            $summary->total_travel_time_hours = 0;
            $summary->total_parking_cost = 0;
            $summary->total_other_reimbursable_expenses = 0;
            $summary->total_roster_dayoff = 0;
            $summary->total_annual_leave = 0;
            $summary->total_sick_leave = 0;
            $summary->total_school = 0;
            $summary->total_public_holiday = 0;
            $summary->total_shift_allowance_30_hours = 0;
            $summary->total_shift_allowance_100_hours = 0;
            $summary->total_daily_travel_allowance = 0;
            $summary->total_meal_allowance = 0;
            $summary->total_travel_kilometers = 0;
            $summary->total_site_allowance_1 = 0;
            $summary->total_site_allowance_2 = 0;

            $uniqueJobNames = [];

            foreach ($items as $item) {
                $summary->total_regular_hours               += (float)$item->regular_hours;
                $summary->total_overtime_1_5_hours          += (float)$item->overtime_1_5_hours;
                $summary->total_overtime_2_0_hours          += (float)$item->overtime_2_0_hours;
                $summary->total_travel_time_hours           += (float)$item->travel_time_hours;
                $summary->total_parking_cost                += (float)$item->parking_cost;
                $summary->total_other_reimbursable_expenses += (float)$item->other_reimbursable_expenses;
                $summary->total_roster_dayoff               += (float)$item->roster_dayoff;
                $summary->total_annual_leave                += (float)$item->annual_leave;
                $summary->total_sick_leave                  += (float)$item->sick_leave;
                $summary->total_school                      += (float)$item->school;
                $summary->total_public_holiday              += (float)$item->public_holiday;
                $summary->total_shift_allowance_30_hours    += (float)$item->shift_allowance_30_hours;
                $summary->total_shift_allowance_100_hours   += (float)$item->shift_allowance_100_hours;
                $summary->total_daily_travel_allowance      += (float)$item->daily_travel_allowance;
                $summary->total_meal_allowance              += (float)$item->meal_allowance;
                $summary->total_travel_kilometers           += (float)$item->travel_kilometers;
                $summary->total_site_allowance_1            += (float)$item->site_allowance_1;
                $summary->total_site_allowance_2            += (float)$item->site_allowance_2;

                if ($item->job_name && !in_array($item->job_name, $uniqueJobNames, true)) {
                    $uniqueJobNames[] = $item->job_name;
                }
            }

            $summary->job_names = implode(', ', $uniqueJobNames);
            return $summary;
        }

        return false;
    }

    public function updateTimesheetStatus($timesheetID, $status, $approverUserID, $rejectionReason = null)
    {
        $allowedStatus = ['Approved', 'Rejected', 'Submitted', 'Draft', 'ProcessedForPayroll', 'ProcessedForPO'];
        if (!in_array($status, $allowedStatus)) {
            throw new Exception("Invalid status provided.");
        }

        $this->db->query('
            UPDATE timesheets
            SET status = :status,
                approved_by_userID = :approved_by_userID,
                rejection_reason = :rejection_reason,
                approved_at = CASE WHEN :status = "Approved" THEN NOW() ELSE NULL END,
                updatedAt = NOW()
            WHERE timesheetID = :timesheetID
        ');
        $this->db->bind(':status', $status);
        $this->db->bind(':approved_by_userID', $approverUserID);
        $this->db->bind(':rejection_reason', $rejectionReason);
        $this->db->bind(':timesheetID', $timesheetID);
        return $this->db->execute();
    }

    public function updateWeeklyTimesheetStatus($userID, $weekStart, $status, $approverUserID, $rejectionReason = null)
    {
        $allowedStatus = ['Approved', 'Rejected', 'Submitted', 'Draft', 'ProcessedForPayroll', 'ProcessedForPO'];
        if (!in_array($status, $allowedStatus)) {
            throw new Exception("Invalid status provided for weekly update.");
        }

        $weekEnd = date('Y-m-d', strtotime($weekStart . ' +6 days'));

        $this->db->beginTransaction();
        try {
            $this->db->query('
                SELECT DISTINCT t.timesheetID
                FROM timesheets t
                JOIN timesheet_items ti ON t.timesheetID = ti.timesheetID
                WHERE t.userID = :userID
                AND ti.work_date BETWEEN :weekStart AND :weekEnd
                AND t.status IN ("Draft", "Submitted", "Rejected")
            ');
            $this->db->bind(':userID', $userID);
            $this->db->bind(':weekStart', $weekStart);
            $this->db->bind(':weekEnd', $weekEnd);
            $timesheetIDsToUpdate = $this->db->resultSet();

            if (empty($timesheetIDsToUpdate)) {
                $this->db->rollBack();
                return true;
            }

            foreach ($timesheetIDsToUpdate as $ts) {
                $this->updateTimesheetStatus($ts->timesheetID, $status, $approverUserID, $rejectionReason);
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error in updateWeeklyTimesheetStatus: " . $e->getMessage() . "\nStack: " . $e->getTraceAsString());
            throw new Exception("Failed to update weekly timesheet status: " . $e->getMessage());
        }
    }

    public function processTimesheetForPayroll($timesheetID)
    {
        $this->db->beginTransaction();
        try {
            $this->db->query('
                SELECT t.*, j.dates AS job_dates, j.siteAllowance
                FROM timesheets t
                JOIN jobs j ON t.jobID = j.jobID
                WHERE t.timesheetID = :timesheetID AND t.status = "Approved"
            ');
            $this->db->bind(':timesheetID', $timesheetID);
            $timesheet = $this->db->single();

            if (!$timesheet) {
                throw new Exception("Timesheet #{$timesheetID} not found or is not in 'Approved' status.");
            }

            $employeeID = $timesheet->userID;
            $jobDates = json_decode($timesheet->job_dates, true) ?? [];
            $effectiveDate = !empty($jobDates) ? min($jobDates) : date('Y-m-d');

            // --- Site Allowance Rate from Job ---
            $jobSiteAllowanceRate = (float)($timesheet->siteAllowance ?? 0);
            // ------------------------------------

            $fixedRateTypeMap = [
                'meal_allowance' => 'MealAllowance',
                'travel_kilometers' => 'TravelKilometres',
            ];

            $getRate = function($rateType) use ($employeeID, $effectiveDate, $fixedRateTypeMap) {
                $dbInstance = $this->db;
                $fixedRateType = $fixedRateTypeMap[$rateType] ?? null;

                // Existing logic to fetch general pay rates (non-site-allowance)
                if ($fixedRateType) {
                    $dbInstance->query('
                        SELECT rateAmount FROM fixed_rates
                        WHERE rateType = :rateType
                        AND effectiveStartDate <= :effectiveDate
                        AND (effectiveEndDate IS NULL OR effectiveEndDate >= :effectiveDate)
                        ORDER BY effectiveStartDate DESC
                        LIMIT 1
                    ');
                    $dbInstance->bind(':rateType', $fixedRateType);
                    $dbInstance->bind(':effectiveDate', $effectiveDate);
                } else {
                    $dbInstance->query('
                        SELECT rateAmount FROM payrates
                        WHERE userID = :userID
                        AND rateType = :rateType
                        AND effectiveStartDate <= :effectiveDate
                        AND (effectiveEndDate IS NULL OR effectiveEndDate >= :effectiveDate)
                        ORDER BY effectiveStartDate DESC
                        LIMIT 1
                    ');
                    $dbInstance->bind(':userID', $employeeID);
                    $dbInstance->bind(':rateType', $rateType);
                    $dbInstance->bind(':effectiveDate', $effectiveDate);
                }

                $result = $dbInstance->single();
                if ($result) {
                    return (float)$result->rateAmount;
                }

                if ($fixedRateType) {
                    $dbInstance->query('
                        SELECT rateAmount FROM fixed_rates
                        WHERE rateType = :rateType
                        ORDER BY effectiveStartDate DESC
                        LIMIT 1
                    ');
                    $dbInstance->bind(':rateType', $fixedRateType);
                } else {
                    $dbInstance->query('
                        SELECT rateAmount FROM payrates
                        WHERE userID = :userID
                        AND rateType = :rateType
                        ORDER BY effectiveStartDate DESC
                        LIMIT 1
                    ');
                    $dbInstance->bind(':userID', $employeeID);
                    $dbInstance->bind(':rateType', $rateType);
                }

                $fallback = $dbInstance->single();
                if ($fallback) {
                    return (float)$fallback->rateAmount;
                }

                $rateSource = $fixedRateType ? 'fixed rate' : 'pay rate';
                throw new Exception("Could not find a valid '{$rateType}' {$rateSource} for User #{$employeeID} on date {$effectiveDate}.");
            };

            $periodStartDate = !empty($jobDates) ? min($jobDates) : date('Y-m-d');
            $periodEndDate = !empty($jobDates) ? max($jobDates) : date('Y-m-d');
            $paymentDate = date('Y-m-d', strtotime($periodEndDate . ' +7 days'));

            $this->db->query('
                SELECT pay_run_id FROM pay_runs
                WHERE period_start_date = :start AND period_end_date = :end
            ');
            $this->db->bind(':start', $periodStartDate);
            $this->db->bind(':end', $periodEndDate);
            $payRun = $this->db->single();

            $payRunId = $payRun ? $payRun->pay_run_id : null;
            if (!$payRunId) {
                $this->db->query('
                    INSERT INTO pay_runs (period_start_date, period_end_date, payment_date, status)
                    VALUES (:start, :end, :payment, "PROCESSED_LOCALLY")
                ');
                $this->db->bind(':start', $periodStartDate);
                $this->db->bind(':end', $periodEndDate);
                $this->db->bind(':payment', $paymentDate);
                $this->db->execute();
                $payRunId = $this->db->lastInsertId();
            }

            // Removed timesheetID from payslip insert for consistency with schema
            $this->db->query('
                INSERT INTO payslips (pay_run_id, employee_id)
                VALUES (:pay_run_id, :emp_id)
            ');
            $this->db->bind(':pay_run_id', $payRunId);
            $this->db->bind(':emp_id', $employeeID);
            $this->db->execute();
            $payslipId = $this->db->lastInsertId();

            $totalGrossAmount = 0;
            $linesToProcess = [
                ['hours' => $timesheet->total_regular_hours, 'rateType' => 'BaseHourly', 'desc' => 'Regular Hours'],
                ['hours' => $timesheet->total_overtime_1_5_hours, 'rateType' => 'Overtime1.5x', 'desc' => 'Overtime 1.5x'],
                ['hours' => $timesheet->total_overtime_2_0_hours, 'rateType' => 'Overtime2.0x', 'desc' => 'Overtime 2.0x'],
                ['hours' => $timesheet->total_travel_time_hours, 'rateType' => 'Travel', 'desc' => 'Travel Time'],
                ['hours' => $timesheet->total_shift_allowance_30_hours, 'rateType' => 'ShiftAllowance30', 'desc' => 'Shift Allowance 30%'],
                ['hours' => $timesheet->total_shift_allowance_100_hours, 'rateType' => 'ShiftAllowance100', 'desc' => 'Shift Allowance 100%'],

                // --- MODIFIED: Site Allowance uses Job's siteAllowance as the rate ---
                ['hours' => $timesheet->total_site_allowance_1, 'rateType' => 'SiteAllowance1', 'desc' => 'Site Allowance 1', 'is_site_allowance' => true],
                ['hours' => $timesheet->total_site_allowance_2, 'rateType' => 'SiteAllowance2', 'desc' => 'Site Allowance 2', 'is_site_allowance' => true],
                // --------------------------------------------------------------------

                ['hours' => $timesheet->total_daily_travel_allowance, 'rateType' => 'DailyTravelAllowance', 'desc' => 'Daily Travel Allowance'],
                ['hours' => $timesheet->total_meal_allowance, 'rateType' => 'meal_allowance', 'desc' => 'Meal Allowance'],
                ['hours' => $timesheet->total_travel_kilometers, 'rateType' => 'travel_kilometers', 'desc' => 'Travel Kilometres Reimbursement'],
                ['hours' => $timesheet->total_parking_cost, 'rateType' => 'Parking', 'desc' => 'Parking Cost Reimbursement'],
                ['hours' => $timesheet->total_other_reimbursable_expenses, 'rateType' => 'OtherExpense', 'desc' => 'Other Expenses Reimbursement'],
                ['hours' => $timesheet->roster_dayoff, 'rateType' => 'RosterDayOff', 'desc' => 'Roster Day Off'],
                ['hours' => $timesheet->total_annual_leave, 'rateType' => 'AnnualLeave', 'desc' => 'Annual Leave'],
                ['hours' => $timesheet->total_sick_leave, 'rateType' => 'SickLeave', 'desc' => 'Sick Leave'],
                ['hours' => $timesheet->total_school, 'rateType' => 'School', 'desc' => 'School Leave'],
                ['hours' => $timesheet->total_public_holiday, 'rateType' => 'PublicHoliday', 'desc' => 'Public Holiday']
            ];

            foreach ($linesToProcess as $line) {
                if ($line['hours'] > 0) {
                    $isLeaveType = in_array($line['rateType'], ['RosterDayOff', 'AnnualLeave', 'SickLeave', 'School', 'PublicHoliday']);
                    $isAllowanceOrExpense = in_array($line['rateType'], ['meal_allowance', 'travel_kilometers', 'Parking', 'OtherExpense', 'ShiftAllowance30', 'ShiftAllowance100']);

                    // --- NEW LOGIC for Site Allowances ---
                    if (isset($line['is_site_allowance']) && $line['is_site_allowance']) {
                        $rate = $jobSiteAllowanceRate;
                        $amount = $line['hours'] * $rate;
                    }
                    // --- END NEW LOGIC ---
                    elseif ($line['rateType'] === 'DailyTravelAllowance') {
                        $rate = 0;
                        $amount = 0;
                    } elseif ($isLeaveType) {
                        $rate = 0;
                        $amount = 0;
                    } else {
                        // Standard logic for other types
                        $rate = $isAllowanceOrExpense ? 1 : $getRate($line['rateType']);
                        $amount = $line['hours'] * $rate;
                    }

                    $this->db->query('
                        INSERT INTO payslip_lines (payslip_id, line_description, hours, rate_applied, amount)
                        VALUES (:p_id, :desc, :h, :r, :a)
                    ');
                    $this->db->bind(':p_id', $payslipId);
                    $this->db->bind(':desc', $line['desc']);
                    $this->db->bind(':h', $line['hours']);
                    $this->db->bind(':r', $rate);
                    $this->db->bind(':a', $amount);
                    $this->db->execute();

                    $totalGrossAmount += $amount;
                }
            }

            $this->db->query('
                UPDATE payslips SET gross_amount = :gross
                WHERE payslip_id = :payslip_id
            ');
            $this->db->bind(':gross', $totalGrossAmount);
            $this->db->bind(':payslip_id', $payslipId);
            $this->db->execute();

            $this->db->query('
                UPDATE timesheets SET status = "ProcessedForPayroll", updatedAt = NOW()
                WHERE timesheetID = :timesheetID
            ');
            $this->db->bind(':timesheetID', $timesheetID);
            $this->db->execute();

            // Ensure the timesheet is linked to the pay run for traceability
            $this->db->query('
                SELECT 1 FROM payrun_timesheet_link
                WHERE pay_run_id = :pr_id AND timesheet_id = :ts_id
                LIMIT 1
            ');
            $this->db->bind(':pr_id', $payRunId);
            $this->db->bind(':ts_id', $timesheetID);
            $exists = $this->db->single();
            if (!$exists) {
                $this->db->query('
                    INSERT INTO payrun_timesheet_link (pay_run_id, timesheet_id)
                    VALUES (:pr_id, :ts_id)
                ');
                $this->db->bind(':pr_id', $payRunId);
                $this->db->bind(':ts_id', $timesheetID);
                $this->db->execute();
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Payroll Processing Failed for Timesheet #{$timesheetID}: " . $e->getMessage());
            throw new Exception("Payroll processing failed: " . $e->getMessage());
        }
    }

    public function getSubEmployeeCompaniesWithTimesheets()
    {
        // Returns total and per-status counts for timesheets grouped by WEEK per company.
        // Multiple timesheets in the same week count as 1.
        // "Awaiting PO" only counts weeks where timesheets are Approved but NOT yet ProcessedForPO.
        $this->db->query('
        SELECT
            c.companyID,
            c.name,
            COUNT(DISTINCT CONCAT(t.userID, "-", t.week_start_date)) AS total_timesheet_count,
            COUNT(DISTINCT CONCAT(t.userID, "-", t.week_start_date)) AS approved_timesheet_count,
            COUNT(DISTINCT CASE WHEN t.status = "Draft" THEN CONCAT(t.userID, "-", t.week_start_date) END) AS draft_count,
            COUNT(DISTINCT CASE WHEN t.status = "Submitted" THEN CONCAT(t.userID, "-", t.week_start_date) END) AS submitted_count,
            COUNT(DISTINCT CASE 
                WHEN t.status = "Approved" 
                AND NOT EXISTS (
                    SELECT 1 FROM timesheets t2 
                    WHERE t2.userID = t.userID 
                    AND t2.week_start_date = t.week_start_date 
                    AND t2.status = "ProcessedForPO"
                )
                THEN CONCAT(t.userID, "-", t.week_start_date) 
            END) AS approved_count,
            COUNT(DISTINCT CASE WHEN t.status = "Rejected" THEN CONCAT(t.userID, "-", t.week_start_date) END) AS rejected_count,
            COUNT(DISTINCT CASE WHEN t.status = "ProcessedForPayroll" THEN CONCAT(t.userID, "-", t.week_start_date) END) AS processed_for_payroll_count,
            COUNT(DISTINCT CASE WHEN t.status = "ProcessedForPO" THEN CONCAT(t.userID, "-", t.week_start_date) END) AS processed_for_po_count
        FROM companies c
        LEFT JOIN company_employees ce ON c.companyID = ce.companyID
        LEFT JOIN users ue ON ce.userID = ue.userID AND ue.role = "SubEmployee"
        LEFT JOIN users us ON us.userID = c.subcontractorID AND us.role = "Subcontractor"
        LEFT JOIN timesheets t ON (
            (t.userID = ue.userID AND ue.role = "SubEmployee") OR
            (t.userID = us.userID AND us.role = "Subcontractor")
        )
        WHERE t.status IN ("Submitted","Approved","ProcessedForPO","ProcessedForPayroll","Rejected","Draft")
        GROUP BY c.companyID, c.name
        HAVING total_timesheet_count > 0
        ORDER BY c.name
    ');
        return $this->db->resultSet();
    }

    public function processWeeklyPayroll($userID, $weekStart)
    {
        $weekEnd = date('Y-m-d', strtotime($weekStart . ' +6 days'));
        $this->db->beginTransaction();

        try {
            $this->db->query('
            SELECT
                COALESCE(SUM(ti.regular_hours), 0) as total_regular_hours,
                COALESCE(SUM(ti.overtime_1_5_hours), 0) as total_overtime_1_5_hours,
                COALESCE(SUM(ti.overtime_2_0_hours), 0) as total_overtime_2_0_hours,
                COALESCE(SUM(ti.travel_time_hours), 0) as total_travel_time_hours,
                COALESCE(SUM(ti.parking_cost), 0) as total_parking_cost,
                COALESCE(SUM(ti.other_reimbursable_expenses), 0) as total_other_reimbursable_expenses,
                COALESCE(SUM(ti.roster_dayoff), 0) as total_roster_dayoff,
                COALESCE(SUM(ti.annual_leave), 0) as total_annual_leave,
                COALESCE(SUM(ti.sick_leave), 0) as total_sick_leave,
                COALESCE(SUM(ti.school), 0) as total_school,
                COALESCE(SUM(ti.public_holiday), 0) as total_public_holiday,
                COALESCE(SUM(ti.shift_allowance_30_hours), 0) as total_shift_allowance_30_hours,
                COALESCE(SUM(ti.shift_allowance_100_hours), 0) as total_shift_allowance_100_hours,
                COALESCE(SUM(ti.daily_travel_allowance), 0) as total_daily_travel_allowance,
                COALESCE(SUM(ti.meal_allowance), 0) as total_meal_allowance,
                COALESCE(SUM(ti.travel_kilometers), 0) as total_travel_kilometers,
                COALESCE(SUM(ti.site_allowance_1), 0) as total_site_allowance_1,
                COALESCE(SUM(ti.site_allowance_2), 0) as total_site_allowance_2,
                MIN(ti.work_date) as effective_date,
                GROUP_CONCAT(DISTINCT t.timesheetID) as associated_timesheet_ids,
                -- Fetch distinct site allowance rates from linked jobs
                GROUP_CONCAT(DISTINCT j.siteAllowance) AS site_allowance_rates 
            FROM timesheet_items ti
            JOIN timesheets t ON ti.timesheetID = t.timesheetID
            JOIN users u ON t.userID = u.userID
            LEFT JOIN jobs j ON t.jobID = j.jobID -- NEW JOIN
            WHERE t.userID = :userID
            AND ti.work_date BETWEEN :weekStart AND :weekEnd
            AND t.status IN ("Approved", "ProcessedForPayroll")
        ');
            $this->db->bind(':userID', $userID);
            $this->db->bind(':weekStart', $weekStart);
            $this->db->bind(':weekEnd', $weekEnd);
            $aggregatedData = $this->db->single();

            $hasData = false;
            if ($aggregatedData) {
                foreach ($aggregatedData as $key => $value) {
                    // Check if any hour/cost value is greater than zero
                    if (str_starts_with($key, 'total_') && $value > 0) {
                        $hasData = true;
                        break;
                    }
                }
            }

            if (!$hasData) {
                $this->db->rollBack();
                throw new Exception("No approved timesheet data found for this user and week to process payroll.");
            }

            // --- Site Allowance Rate Check (Fixes Deprecation Warning) ---
            // Coalesce to an empty string to avoid explode(null) warning
            $rawSiteAllowanceRates = (string)($aggregatedData->site_allowance_rates ?? '');
            $siteAllowanceRates = array_filter(array_unique(explode(',', $rawSiteAllowanceRates)));
            $jobSiteAllowanceRate = 0;

            if (count($siteAllowanceRates) > 1) {
                // Throw error if multiple distinct rates are found for a single aggregated payroll run
                throw new Exception("Multiple conflicting Site Allowance rates found for approved timesheets this week. Site allowances cannot be processed under a single aggregated payroll run.");
            } elseif (count($siteAllowanceRates) === 1) {
                $jobSiteAllowanceRate = (float)reset($siteAllowanceRates);
            }
            // -----------------------------------------------------------

            $effectiveDate = $aggregatedData->effective_date ?? $weekStart;

            $getRate = function ($rateType, $isFixedRate = false) use ($userID, $effectiveDate) {
                $dbInstance = $this->db;

                $table = $isFixedRate ? 'fixed_rates' : 'payrates';
                $userCondition = $isFixedRate ? '' : 'userID = :userID AND';

                // First attempt: Find a rate active on the effective date
                $dbInstance->query("
                SELECT rateAmount FROM {$table}
                WHERE {$userCondition} rateType = :rateType
                AND effectiveStartDate <= :effectiveDate
                AND (effectiveEndDate IS NULL OR effectiveEndDate >= :effectiveDate)
                ORDER BY effectiveStartDate DESC
                LIMIT 1
            ");

                if (!$isFixedRate) {
                    $dbInstance->bind(':userID', $userID);
                }
                $dbInstance->bind(':rateType', $rateType);
                $dbInstance->bind(':effectiveDate', $effectiveDate);
                $result = $dbInstance->single();

                if ($result) {
                    return $result->rateAmount;
                }

                // Fallback: Find the most recent rate for the user
                error_log("Pay rate for '{$rateType}' on {$effectiveDate} not found for User #{$userID}. Using most recent rate as a fallback.");
                $dbInstance->query("
                SELECT rateAmount FROM {$table}
                WHERE {$userCondition} rateType = :rateType
                ORDER BY effectiveStartDate DESC
                LIMIT 1
            ");

                if (!$isFixedRate) {
                    $dbInstance->bind(':userID', $userID);
                }
                $dbInstance->bind(':rateType', $rateType);
                $fallbackResult = $dbInstance->single();

                if ($fallbackResult) {
                    return $fallbackResult->rateAmount;
                }

                // If still no rate is found, throw an exception
                throw new Exception("Could not find a valid '{$rateType}' pay rate for User #{$userID}.");
            };

            $payRunId = null;
            $this->db->query('
            SELECT pay_run_id FROM pay_runs
            WHERE period_start_date = :start AND period_end_date = :end
        ');
            $this->db->bind(':start', $weekStart);
            $this->db->bind(':end', $weekEnd);
            $existingPayRun = $this->db->single();

            if ($existingPayRun) {
                $payRunId = $existingPayRun->pay_run_id;
            } else {
                $this->db->query('
                INSERT INTO pay_runs (period_start_date, period_end_date, payment_date, status)
                VALUES (:start, :end, :payment, "PROCESSED_LOCALLY")
            ');
                $this->db->bind(':start', $weekStart);
                $this->db->bind(':end', $weekEnd);
                $this->db->bind(':payment', date('Y-m-d', strtotime($weekEnd . ' +7 days')));
                $this->db->execute();
                $payRunId = $this->db->lastInsertId();
            }

            $this->db->query('
            SELECT payslip_id FROM payslips
            WHERE pay_run_id = :pay_run_id AND employee_id = :emp_id
        ');
            $this->db->bind(':pay_run_id', $payRunId);
            $this->db->bind(':emp_id', $userID);
            $existingPayslip = $this->db->single();

            if ($existingPayslip) {
                $payslipId = $existingPayslip->payslip_id;
                $this->db->query('DELETE FROM payslip_lines WHERE payslip_id = :payslip_id');
                $this->db->bind(':payslip_id', $payslipId);
                $this->db->execute();
            } else {
                $this->db->query('
                INSERT INTO payslips (pay_run_id, employee_id)
                VALUES (:pay_run_id, :emp_id)
            ');
                $this->db->bind(':pay_run_id', $payRunId);
                $this->db->bind(':emp_id', $userID);
                $this->db->execute();
                $payslipId = $this->db->lastInsertId();
            }


            $totalGrossAmount = 0;
            $linesToProcess = [
                ['value_key' => 'total_regular_hours', 'rate_type' => 'BaseHourly', 'desc' => 'Regular Hours', 'is_hours' => true, 'is_fixed' => false, 'is_site_allowance' => false],
                ['value_key' => 'total_overtime_1_5_hours', 'rate_type' => 'Overtime1.5x', 'desc' => 'Overtime 1.5x', 'is_hours' => true, 'is_fixed' => false, 'is_site_allowance' => false],
                ['value_key' => 'total_overtime_2_0_hours', 'rate_type' => 'Overtime2.0x', 'desc' => 'Overtime 2.0x', 'is_hours' => true, 'is_fixed' => false, 'is_site_allowance' => false],
                ['value_key' => 'total_travel_time_hours', 'rate_type' => 'Travel', 'desc' => 'Travel Time', 'is_hours' => true, 'is_fixed' => false, 'is_site_allowance' => false],
                ['value_key' => 'total_roster_dayoff', 'rate_type' => 'RosterDayOff', 'desc' => 'Roster Day Off', 'is_hours' => true, 'is_leave' => true, 'is_fixed' => false, 'is_site_allowance' => false],
                ['value_key' => 'total_annual_leave', 'rate_type' => 'AnnualLeave', 'desc' => 'Annual Leave', 'is_hours' => true, 'is_leave' => true, 'is_fixed' => false, 'is_site_allowance' => false],
                ['value_key' => 'total_sick_leave', 'rate_type' => 'SickLeave', 'desc' => 'Sick Leave', 'is_hours' => true, 'is_leave' => true, 'is_fixed' => false, 'is_site_allowance' => false],
                ['value_key' => 'total_school', 'rate_type' => 'School', 'desc' => 'School Leave', 'is_hours' => true, 'is_leave' => true, 'is_fixed' => false, 'is_site_allowance' => false],
                ['value_key' => 'total_public_holiday', 'rate_type' => 'PublicHoliday', 'desc' => 'Public Holiday', 'is_hours' => true, 'is_leave' => true, 'is_fixed' => false, 'is_site_allowance' => false],
                ['value_key' => 'total_parking_cost', 'rate_type' => 'Parking', 'desc' => 'Parking Cost Reimbursement', 'is_hours' => false, 'is_fixed' => false, 'is_site_allowance' => false],
                ['value_key' => 'total_other_reimbursable_expenses', 'rate_type' => 'OtherExpense', 'desc' => 'Other Expenses Reimbursement', 'is_hours' => false, 'is_fixed' => false, 'is_site_allowance' => false],
                ['value_key' => 'total_shift_allowance_30_hours', 'rate_type' => 'ShiftAllowance30', 'desc' => 'Shift Allowance 30%', 'is_hours' => true, 'is_fixed' => false, 'is_site_allowance' => false],
                ['value_key' => 'total_shift_allowance_100_hours', 'rate_type' => 'ShiftAllowance100', 'desc' => 'Shift Allowance 100%', 'is_hours' => true, 'is_fixed' => false, 'is_site_allowance' => false],
                ['value_key' => 'total_daily_travel_allowance', 'rate_type' => 'DailyTravelAllowance', 'desc' => 'Daily Travel Allowance', 'is_hours' => true, 'is_fixed' => false, 'is_site_allowance' => false],
                ['value_key' => 'total_meal_allowance', 'rate_type' => 'MealAllowance', 'desc' => 'Meal Allowance', 'is_hours' => true, 'is_fixed' => true, 'is_site_allowance' => false],
                ['value_key' => 'total_travel_kilometers', 'rate_type' => 'TravelKilometres', 'desc' => 'Travel Kilometres Reimbursement', 'is_hours' => true, 'is_fixed' => true, 'is_site_allowance' => false],
                // Site Allowances use the job rate
                ['value_key' => 'total_site_allowance_1', 'rate_type' => 'SiteAllowance1', 'desc' => 'Site Allowance 1', 'is_hours' => true, 'is_fixed' => false, 'is_site_allowance' => true],
                ['value_key' => 'total_site_allowance_2', 'rate_type' => 'SiteAllowance2', 'desc' => 'Site Allowance 2', 'is_hours' => true, 'is_fixed' => false, 'is_site_allowance' => true]
            ];

            foreach ($linesToProcess as $line) {
                $value = $aggregatedData->{$line['value_key']};
                if ($value > 0) {
                    $rate = 0;
                    $amount = 0;
                    $hoursToRecord = 0;

                    // Logic for Site Allowance (using job's siteAllowance as rate)
                    if ($line['is_site_allowance']) {
                        $hoursToRecord = $value;
                        $rate = $jobSiteAllowanceRate;
                        $amount = $hoursToRecord * $rate;
                    }
                    // Logic for Hours/Leave/Other Allowances
                    elseif ($line['is_hours']) {
                        $hoursToRecord = $value;
                        if ($line['rate_type'] === 'DailyTravelAllowance') {
                            $rate = 0;
                            $amount = 0;
                        } elseif (isset($line['is_leave']) && $line['is_leave']) {
                            $rate = 0;
                        } elseif ($line['is_fixed']) {
                            $rate = $getRate($line['rate_type'], true);
                            $amount = $value * $rate;
                            $hoursToRecord = $value;
                        } else {
                            $rate = $getRate($line['rate_type']);
                            $amount = $hoursToRecord * $rate;
                        }
                    }
                    // Logic for Non-Hour Expenses (e.g., parking/other expenses)
                    else {
                        $hoursToRecord = 0;
                        if ($line['is_fixed']) {
                            $rate = $getRate($line['rate_type'], true);
                            $amount = $value * $rate;
                        } else {
                            $rate = 1; // Expense amounts are already the final amount
                            $amount = $value;
                        }
                    }

                    $this->db->query('
                    INSERT INTO payslip_lines (payslip_id, line_description, hours, rate_applied, amount)
                    VALUES (:p_id, :desc, :h, :r, :a)
                ');
                    $this->db->bind(':p_id', $payslipId);
                    $this->db->bind(':desc', $line['desc']);
                    $this->db->bind(':h', $hoursToRecord);
                    $this->db->bind(':r', $rate);
                    $this->db->bind(':a', $amount);
                    $this->db->execute();

                    $totalGrossAmount += $amount;
                }
            }

            $this->db->query('
            UPDATE payslips SET gross_amount = :gross
            WHERE payslip_id = :payslip_id
        ');
            $this->db->bind(':gross', $totalGrossAmount);
            $this->db->bind(':payslip_id', $payslipId);
            $this->db->execute();

            $associatedTimesheetIDs = explode(',', $aggregatedData->associated_timesheet_ids);
            $associatedTimesheetIDs = array_filter($associatedTimesheetIDs);

            // Loop through associated timesheets and create links
            $linkSql = "INSERT INTO payrun_timesheet_link (pay_run_id, timesheet_id) VALUES (:pr_id, :ts_id)";
            foreach ($associatedTimesheetIDs as $tsId) {
                // Check if link already exists before inserting (if no unique constraint, better to check)
                $this->db->query("SELECT 1 FROM payrun_timesheet_link WHERE pay_run_id = :pr_id AND timesheet_id = :ts_id LIMIT 1");
                $this->db->bind(':pr_id', $payRunId);
                $this->db->bind(':ts_id', $tsId);
                if (!$this->db->single()) {
                    $this->db->query($linkSql);
                    $this->db->bind(':pr_id', $payRunId);
                    $this->db->bind(':ts_id', $tsId);
                    $this->db->execute();
                }
            }

            if (!empty($associatedTimesheetIDs)) {
                $inClauseNamed = array_map(function($index) { return ":id" . $index; }, array_keys($associatedTimesheetIDs));
                $inClause = implode(', ', $inClauseNamed);

                $this->db->query("
                UPDATE timesheets
                SET status = 'ProcessedForPayroll', updatedAt = NOW()
                WHERE timesheetID IN ({$inClause})
                AND userID = :userID
                AND status IN ('Approved', 'ProcessedForPayroll')
            ");

                foreach ($associatedTimesheetIDs as $index => $tsID) {
                    $this->db->bind(":id" . $index, $tsID);
                }
                $this->db->bind(':userID', $userID);
                $this->db->execute();
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Payroll Processing Failed for User {$userID} Week {$weekStart}: {$e->getMessage()}");
            throw new Exception("Weekly payroll processing failed: " . $e->getMessage());
        }
    }

    public function updateTimesheetItem($timesheetID, $fieldType, $value, $userID, $userRole, $workDate)
    {
        $allowedFields = [
            'regular_hours', 'overtime_1_5_hours', 'overtime_2_0_hours', 'travel_time_hours',
            'parking_cost', 'other_reimbursable_expenses', 'roster_dayoff', 'annual_leave',
            'sick_leave', 'school', 'public_holiday', 'shift_allowance_30_hours',
            'shift_allowance_100_hours', 'daily_travel_allowance', 'meal_allowance',
            'travel_kilometers', 'site_allowance_1', 'site_allowance_2'
        ];

        if (!in_array($fieldType, $allowedFields)) {
            throw new Exception("Invalid field type: $fieldType");
        }

        if (!is_numeric($timesheetID) || $timesheetID <= 0) {
            throw new Exception("Invalid timesheetID: Must be a positive integer.");
        }

        if (!is_numeric($value) || $value < 0) {
            throw new Exception("Invalid value: Must be a non-negative number.");
        }

        if ($userRole !== 'Admin') {
            throw new Exception('Only Admin users can edit timesheet items.');
        }

        if ($fieldType === 'meal_allowance') {
            $value = $this->normalizeMealAllowance($value);
        }

        if (empty($workDate) || !DateTime::createFromFormat('Y-m-d', $workDate)) {
            throw new Exception("Invalid workDate: Must be a valid date in Y-m-d format.");
        }

        error_log("updateTimesheetItem: timesheetID: $timesheetID, fieldType: $fieldType, value: $value, userID: $userID, userRole: $userRole, workDate: $workDate");

        $this->db->query("SELECT userID, status, week_start_date FROM timesheets WHERE timesheetID = :timesheetID");
        $this->db->bind(':timesheetID', $timesheetID);
        $timesheet = $this->db->single();
        if (!$timesheet) {
            throw new Exception("Timesheet ID $timesheetID not found.");
        }

        if ($userRole === 'Subcontractor') {
            $this->db->query("
            SELECT t.timesheetID
            FROM timesheets t
            JOIN company_employees ce ON t.userID = ce.userID
            JOIN companies c ON ce.companyID = c.companyID
            JOIN users u ON t.userID = u.userID
            WHERE t.timesheetID = :timesheetID
            AND c.subcontractorID = :approverUserID
            AND u.role = 'SubEmployee'
        ");
            $this->db->bind(':timesheetID', $timesheetID);
            $this->db->bind(':approverUserID', $userID);
            if (!$this->db->single()) {
                throw new Exception("You do not have permission to update this sub-employee timesheet.");
            }
        }

        $editableStatuses = ['Draft', 'Submitted', 'Approved', 'ProcessedForPayroll'];
        if ($userRole !== 'Admin' && !in_array($timesheet->status, $editableStatuses, true)) {
            throw new Exception("Cannot update timesheet in '{$timesheet->status}' status. Only Draft, Submitted, Approved, or ProcessedForPayroll timesheets can be edited.");
        }
        $timesheetWeekStart = $timesheet->week_start_date ?? $this->getWeekStart($workDate);
        $shouldRefreshPayroll = in_array($timesheet->status, ['Approved', 'ProcessedForPayroll'], true);

        $this->db->beginTransaction();
        try {
            // Check if timesheet item exists
            $this->db->query("
            SELECT itemID FROM timesheet_items
            WHERE timesheetID = :timesheetID AND work_date = :workDate
        ");
            $this->db->bind(':timesheetID', $timesheetID);
            $this->db->bind(':workDate', $workDate);
            $existingItem = $this->db->single();

            if (!$existingItem) {
                // Create new timesheet item with all fields initialized
                $this->db->query("
                INSERT INTO timesheet_items (
                    timesheetID, work_date, regular_hours, overtime_1_5_hours, overtime_2_0_hours,
                    travel_time_hours, parking_cost, other_reimbursable_expenses, parking_receipt_path,
                    other_expense_receipt_path, roster_dayoff,
                    annual_leave, sick_leave, school, public_holiday, shift_allowance_30_hours,
                    shift_allowance_100_hours, daily_travel_allowance, meal_allowance, travel_kilometers,
                    site_allowance_1, site_allowance_2, createdAt, updatedAt
                ) VALUES (
                    :timesheetID, :workDate, 0, 0, 0, 0, 0, 0, NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, NOW(), NOW()
                )
            ");
                $this->db->bind(':timesheetID', $timesheetID);
                $this->db->bind(':workDate', $workDate);
                $this->db->execute();
                error_log("TimesheetService: Created new timesheet item for timesheetID: $timesheetID, workDate: $workDate");
            }

            // Update the specific field
            $this->db->query("
            UPDATE timesheet_items
            SET $fieldType = :value, updatedAt = NOW()
            WHERE timesheetID = :timesheetID AND work_date = :workDate
        ");
            if ($fieldType === 'daily_travel_allowance') {
                $sanitizedValue = $this->normalizeDailyTravelAllowance($value);
            } elseif ($fieldType === 'meal_allowance') {
                $sanitizedValue = $this->normalizeMealAllowance($value);
            } else {
                $sanitizedValue = number_format((float)$value, 2, '.', '');
            }

            $this->db->bind(':value', $sanitizedValue);
            $this->db->bind(':timesheetID', $timesheetID);
            $this->db->bind(':workDate', $workDate);
            $rowCount = $this->db->execute();
            if ($rowCount === 0) {
                throw new Exception("No rows updated for timesheetID: $timesheetID, workDate: $workDate, field: $fieldType");
            }

            // Update totals in timesheets table
            $this->recalculateTimesheetTotals((int)$timesheetID);
            $this->recalculateWeekTotalsForUser((int)$timesheet->userID, $timesheetWeekStart);

            $this->db->commit();
            error_log("TimesheetService: updateTimesheetItem committed for TimesheetID: $timesheetID, Field: $fieldType, Value: $value, WorkDate: $workDate");
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("TimesheetService: Error updating timesheet item for TimesheetID: $timesheetID, Field: $fieldType, WorkDate: $workDate - " . $e->getMessage());
            throw $e;
        }

        // If this timesheet has already been through payroll, rebuild the pay run so viewpayrun reflects the edit
        if ($shouldRefreshPayroll) {
            $this->processWeeklyPayroll((int)$timesheet->userID, $timesheetWeekStart);
        }

        return true;
    }

    private function normalizeDailyTravelAllowance($value): int
    {
        if (!is_numeric($value)) {
            return 0;
        }

        return ((float)$value >= 1) ? 1 : 0;
    }

    private function normalizeMealAllowance($value): int
    {
        if (!is_numeric($value)) {
            return 0;
        }

        $normalized = (int)floor((float)$value);
        if ($normalized < 0) {
            $normalized = 0;
        } elseif ($normalized > 5) {
            $normalized = 5;
        }

        return $normalized;
    }

    private function getWeekStart($date)
    {
        if (!($date instanceof DateTime)) {
            $date = new DateTime($date, new DateTimeZone(self::APP_TZ));
        } else {
            $date->setTimezone(new DateTimeZone(self::APP_TZ));
        }
        $dayOfWeek = (int)$date->format('N'); // 1 (Mon) to 7 (Sun)
        $daysToSubtract = ($dayOfWeek + 1) % 7; // For Sat=0, ..., Fri=6, where day of week is 1-7
        $startOfWeek = clone $date;
        $startOfWeek->modify("-{$daysToSubtract} days");
        return $startOfWeek->format('Y-m-d');
    }

    private function decodeAttachmentField($value): array
    {
        if (!$value) {
            return [];
        }
        if (is_array($value)) {
            return array_filter($value);
        }
        $trimmed = trim((string)$value);
        if ($trimmed === '') {
            return [];
        }
        $decoded = json_decode($trimmed, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return array_filter($decoded);
        }
        return [$trimmed];
    }
}
