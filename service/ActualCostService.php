<?php
// service/ActualCostService.php

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/TimesheetService.php';
require_once __DIR__ . '/PayRateService.php';

class ActualCostService
{
    private $pdo;
    private $timesheetService;
    private $payRateService;

    public function __construct()
    {
        $db = new Database();
        $this->pdo = $db->getConn();
        $this->timesheetService = new TimesheetService();
        $this->payRateService = new PayRateService();
    }

    // Compute totals for a single user over the past $days (default 365)
    public function getActualCostForUser($userId, $days = 365)
    {
        $endDate = date('Y-m-d');
        $startDate = date('Y-m-d', strtotime("-$days days", strtotime($endDate)));

        // MODIFIED: Get user role once and pass it to the calculation methods
        $roleStmt = $this->pdo->prepare("SELECT role FROM users WHERE userID = :uid LIMIT 1");
        $roleStmt->execute([':uid' => $userId]);
        $roleRow = $roleStmt->fetch(PDO::FETCH_ASSOC);
        $role = $roleRow['role'] ?? 'DirectEmployee';

        // 1) Get detailed hours from timesheet_items (sum many hour-like columns)
        $hoursBreakdown = $this->getHoursBreakdownFromTimesheets($userId, $startDate, $endDate, $role);

        // 2) Compute total worker cost from timesheets using effective rates (mirrors master job sheet logic)
        $costResult = $this->getTotalCostFromTimesheets($userId, $startDate, $endDate, $role);
        $totalCost = $costResult['total_cost'];
        $rowsFound = $costResult['rows_count'];

        $totalHours = 0.0;
        foreach ($hoursBreakdown as $k => $v) {
            $totalHours += floatval($v);
        }

        $actualCost = ($totalHours > 0) ? ($totalCost / $totalHours) : 0.0;

        return [
            'user_id' => (int)$userId,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_cost' => round((float)$totalCost, 2),
            'total_hours' => round((float)$totalHours, 2),
            'hours_breakdown' => array_map(function($v){ return round((float)$v,2); }, $hoursBreakdown),
            'actual_cost' => round((float)$actualCost, 4),
            'rows_found' => (int)$rowsFound,
            'data_found' => ($rowsFound > 0)
        ];
    }

    // Batch process multiple user IDs and return associative array by user id
    public function getActualCostForUsers(array $userIds, $days = 365)
    {
        $results = [];
        foreach ($userIds as $uid) {
            $results[$uid] = $this->getActualCostForUser($uid, $days);
        }
        return $results;
    }

    private function getHoursBreakdownFromTimesheets($userId, $startDate, $endDate, $role)
    {
        // MODIFIED: Role-based hour calculation.
        $isInternalEmployee = in_array($role, ['DirectEmployee', 'LabourEmployee', 'Admin']);

        // Base work hours applicable to all roles
        $sql = "SELECT
            COALESCE(SUM(ti.regular_hours),0) as regular_hours,
            COALESCE(SUM(ti.overtime_1_5_hours),0) as overtime_1_5_hours,
            COALESCE(SUM(ti.travel_time_hours),0) as travel_time_hours,
            COALESCE(SUM(ti.shift_allowance_30_hours),0) as shift_allowance_30_hours,
            COALESCE(SUM(ti.shift_allowance_100_hours),0) as shift_allowance_100_hours";

        // Add hour types specific to internal employees
        if ($isInternalEmployee) {
            $sql .= ",
            COALESCE(SUM(ti.overtime_2_0_hours),0) as overtime_2_0_hours,
            COALESCE(SUM(ti.roster_dayoff),0) as roster_dayoff,
            COALESCE(SUM(ti.annual_leave),0) as annual_leave,
            COALESCE(SUM(ti.sick_leave),0) as sick_leave,
            COALESCE(SUM(ti.school),0) as school,
            COALESCE(SUM(ti.public_holiday),0) as public_holiday";
        }

        $sql .= " FROM timesheets t
                  JOIN timesheet_items ti ON t.timesheetID = ti.timesheetID
                  WHERE t.userID = :uid
                  AND ti.work_date BETWEEN :start AND :end";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':uid' => $userId, ':start' => $startDate, ':end' => $endDate]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            // Base breakdown for all roles
            $breakdown = [
                'regular_hours' => floatval($row['regular_hours'] ?? 0),
                'overtime_1_5_hours' => floatval($row['overtime_1_5_hours'] ?? 0),
                'travel_time_hours' => floatval($row['travel_time_hours'] ?? 0),
                'shift_allowance_30_hours' => floatval($row['shift_allowance_30_hours'] ?? 0),
                'shift_allowance_100_hours' => floatval($row['shift_allowance_100_hours'] ?? 0),
            ];

            // Add fields for internal employees, ensuring they are zero for others
            if ($isInternalEmployee) {
                $breakdown['overtime_2_0_hours'] = floatval($row['overtime_2_0_hours'] ?? 0);
                $breakdown['roster_dayoff'] = floatval($row['roster_dayoff'] ?? 0);
                $breakdown['annual_leave'] = floatval($row['annual_leave'] ?? 0);
                $breakdown['sick_leave'] = floatval($row['sick_leave'] ?? 0);
                $breakdown['school'] = floatval($row['school'] ?? 0);
                $breakdown['public_holiday'] = floatval($row['public_holiday'] ?? 0);
            } else {
                // Explicitly set to 0 for Subcontractors/SubEmployees
                $breakdown['overtime_2_0_hours'] = 0.0;
                $breakdown['roster_dayoff'] = 0.0;
                $breakdown['annual_leave'] = 0.0;
                $breakdown['sick_leave'] = 0.0;
                $breakdown['school'] = 0.0;
                $breakdown['public_holiday'] = 0.0;
            }

            return $breakdown;

        } catch (PDOException $e) {
            error_log('ActualCostService getHoursBreakdownFromTimesheets error: ' . $e->getMessage());
            return []; // Return empty on error
        }
    }

    private function getTotalCostFromTimesheets($userId, $startDate, $endDate, $role)
    {
        // MODIFIED: Role-based cost calculation.
        $isInternalEmployee = in_array($role, ['DirectEmployee', 'LabourEmployee', 'Admin']);

        // Fetch all relevant timesheet items regardless of role first
        $sql = "SELECT ti.work_date, ti.regular_hours, ti.overtime_1_5_hours, ti.overtime_2_0_hours, ti.travel_time_hours, ti.parking_cost, ti.other_reimbursable_expenses
                FROM timesheets t
                JOIN timesheet_items ti ON t.timesheetID = ti.timesheetID
                WHERE t.userID = :uid
                AND ti.work_date BETWEEN :start AND :end";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':uid' => $userId, ':start' => $startDate, ':end' => $endDate]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $rowsCount = count($rows);
            if ($rowsCount === 0) return ['total_cost' => 0.0, 'rows_count' => 0];

            $rateCache = [];
            $totalCost = 0.0;

            foreach ($rows as $r) {
                $workDate = $r['work_date'];
                if (!isset($rateCache[$workDate])) {
                    $baseObj = $this->payRateService->getEffectiveRateForUser((int)$userId, $role, 'BaseHourly', $workDate);
                    $ot1Obj = $this->payRateService->getEffectiveRateForUser((int)$userId, $role, 'Overtime1.5x', $workDate);
                    $travelObj = $this->payRateService->getEffectiveRateForUser((int)$userId, $role, 'Travel', $workDate);

                    $rateCache[$workDate] = [
                        'base' => $baseObj && isset($baseObj->rateAmount) ? floatval($baseObj->rateAmount) : 0.0,
                        'ot1_5' => $ot1Obj && isset($ot1Obj->rateAmount) ? floatval($ot1Obj->rateAmount) : 0.0,
                        'travel' => $travelObj && isset($travelObj->rateAmount) ? floatval($travelObj->rateAmount) : 0.0,
                        'ot2_0' => 0.0 // Default to 0
                    ];

                    // MODIFIED: Only fetch Overtime 2.0x rate for internal employees
                    if ($isInternalEmployee) {
                        $ot2Obj = $this->payRateService->getEffectiveRateForUser((int)$userId, $role, 'Overtime2.0x', $workDate);
                        $rateCache[$workDate]['ot2_0'] = $ot2Obj && isset($ot2Obj->rateAmount) ? floatval($ot2Obj->rateAmount) : 0.0;
                    }
                }

                $rates = $rateCache[$workDate];

                $regular = floatval($r['regular_hours'] ?? 0);
                $ot1 = floatval($r['overtime_1_5_hours'] ?? 0);
                $travelH = floatval($r['travel_time_hours'] ?? 0);
                $parking = floatval($r['parking_cost'] ?? 0);
                $other = floatval($r['other_reimbursable_expenses'] ?? 0);

                // MODIFIED: Only include OT 2.0x for internal employees
                $ot2 = $isInternalEmployee ? floatval($r['overtime_2_0_hours'] ?? 0) : 0.0;

                $calculatedLaborCost = ($regular * $rates['base']) + ($ot1 * $rates['ot1_5']) + ($ot2 * $rates['ot2_0']);
                $calculatedTravelCost = ($travelH * $rates['travel']);

                $totalCost += $calculatedLaborCost + $calculatedTravelCost + $parking + $other;
            }

            return ['total_cost' => $totalCost, 'rows_count' => $rowsCount];
        } catch (PDOException $e) {
            error_log('ActualCostService getTotalCostFromTimesheets error: ' . $e->getMessage());
            return ['total_cost' => 0.0, 'rows_count' => 0];
        }
    }
}