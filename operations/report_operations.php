<?php
session_start();

// Configure error logging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/errors.log');

header('Content-Type: application/json');

// Helper function to calculate cost excluding 10% GST
function calculateCostExcludingGST($amount) {
    return round(floatval($amount) / 1.1, 2);  // Changed from * 0.9 to / 1.1
}

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../service/ReportService.php';
require_once __DIR__ . '/../service/JobService.php';
require_once __DIR__ . '/../service/InvoiceService.php';
require_once __DIR__ . '/../service/PayRunService.php';
require_once __DIR__ . '/../service/JobExpenseService.php';
require_once __DIR__ . '/../service/PayRateService.php';
require_once __DIR__ . '/../service/UserService.php';

$jobService = new JobService();
$invoiceService = new InvoiceService();
$payRunService = new PayRunService();
$jobExpenseService = new JobExpenseService();
$payRateService = new PayRateService();
$userService = new UserService();
$reportService = new ReportService();

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

error_log("report_operations: Request received with action: " . ($_POST['action'] ?? 'none'));

try {
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['Admin', 'Manager', 'Accountant'])) {
        throw new Exception('Unauthorized access.');
    }

    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'get_user_report':
            $page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
            $perPage = isset($_POST['per_page']) ? (int)$_POST['per_page'] : 15;
            $search = isset($_POST['search']) ? trim($_POST['search']) : '';
            $startDate = isset($_POST['start_date']) ? trim($_POST['start_date']) : null;
            $endDate = isset($_POST['end_date']) ? trim($_POST['end_date']) : null;

            $result = $reportService->getUserReport($page, $perPage, $search, $startDate, $endDate);
            $response['success'] = true;
            $response['data'] = $result['data'];
            $response['total'] = $result['total'];
            $response['message'] = 'User report generated successfully.';
            error_log("report_operations: get_user_report completed successfully.");
            break;

        case 'get_job_report':
            $page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
            $perPage = isset($_POST['per_page']) ? (int)$_POST['per_page'] : 15;
            $search = isset($_POST['search']) ? trim($_POST['search']) : '';
            $startDate = isset($_POST['start_date']) ? trim($_POST['start_date']) : null;
            $endDate = isset($_POST['end_date']) ? trim($_POST['end_date']) : null;

            $result = $reportService->getJobReport($page, $perPage, $search, $startDate, $endDate);
            $response['success'] = true;
            $response['data'] = $result['data'];
            $response['total'] = $result['total'];
            $response['message'] = 'Job report generated successfully.';
            error_log("report_operations: get_job_report completed successfully.");
            break;

        case 'get_employee_schedule_report':
            $startDate = isset($_POST['start_date']) ? trim($_POST['start_date']) : null;
            $endDate = isset($_POST['end_date']) ? trim($_POST['end_date']) : null;

            if (!$startDate || !$endDate) {
                throw new Exception("Start and end dates are required.");
            }

            $result = $reportService->getEmployeeScheduleReport($startDate, $endDate);
            $response['success'] = true;
            $response['data'] = $result;
            $response['message'] = 'Employee schedule report generated successfully.';
            error_log("report_operations: get_employee_schedule_report completed successfully.");
            break;

        case 'get_jobs_list':
            $result = $reportService->getJobsList();
            $response['success'] = true;
            $response['data'] = $result;
            $response['message'] = 'Jobs list fetched successfully.';
            error_log("report_operations: get_jobs_list completed successfully.");
            break;

        case 'get_job_summary':
            $jobID = isset($_POST['job_id']) ? (int)$_POST['job_id'] : null;
            if (!$jobID) {
                $response['message'] = "Job ID is required.";
                break;
            }
            $result = $reportService->getJobSummary($jobID);
            $response['success'] = true;
            $response['data'] = $result;
            $response['message'] = 'Job summary fetched successfully.';
            error_log("report_operations: get_job_summary completed successfully for jobID=$jobID");
            break;

        case 'get_profitability_report':
            $startDate = isset($_POST['start_date']) ? trim($_POST['start_date']) : null;
            $endDate = isset($_POST['end_date']) ? trim($_POST['end_date']) : null;

            if (!$startDate || !$endDate) {
                throw new Exception("Start and end dates are required for profitability report.");
            }

            $result = $reportService->getProfitabilityReport($startDate, $endDate);
            $response['success'] = true;
            $response['data'] = $result;
            $response['message'] = 'Profitability report generated successfully.';
            error_log("report_operations: get_profitability_report completed successfully.");
            break;

        case 'get_job_employees_with_timesheets':
            $jobID = isset($_POST['job_id']) ? (int)$_POST['job_id'] : null;
            if (!$jobID) {
                $response['message'] = 'Job ID is required.';
                break;
            }
            try {
                $employees = $reportService->getEmployeesWithTimesheetsForJob($jobID);
                $response['success'] = true;
                $response['data'] = $employees;
                $response['message'] = 'Employees with timesheets fetched successfully.';
                error_log("report_operations: get_job_employees_with_timesheets completed successfully for jobID=$jobID");
            } catch (Exception $e) {
                error_log("Error in get_job_employees_with_timesheets: " . $e->getMessage());
                $response['message'] = 'Error fetching employees: ' . $e->getMessage();
            }
            break;

        case 'get_employee_timesheet_for_job':
            $jobID = isset($_POST['job_id']) ? (int)$_POST['job_id'] : null;
            $userID = isset($_POST['user_id']) ? (int)$_POST['user_id'] : null;
            if (!$jobID || !$userID) {
                $response['message'] = 'Job ID and User ID are required.';
                break;
            }
            try {
                $timesheet = $reportService->getEmployeeTimesheetForJob($jobID, $userID);
                $response['success'] = true;
                $response['data'] = $timesheet;
                $response['message'] = 'Employee timesheet fetched successfully.';
                error_log("report_operations: get_employee_timesheet_for_job completed successfully for jobID=$jobID, userID=$userID");
            } catch (Exception $e) {
                error_log("Error in get_employee_timesheet_for_job: " . $e->getMessage());
                $response['message'] = 'Error fetching timesheet: ' . $e->getMessage();
            }
            break;

        case 'get_all_timesheets_for_job':
            $jobID = isset($_POST['job_id']) ? (int)$_POST['job_id'] : null;
            if (!$jobID) {
                $response['message'] = 'Job ID is required.';
                break;
            }
            try {
                $timesheets = $reportService->getAllTimesheetsForJob($jobID);
                $response['success'] = true;
                $response['data'] = $timesheets;
                $response['message'] = 'All timesheets fetched successfully.';
                error_log("report_operations: get_all_timesheets_for_job completed successfully for jobID=$jobID");
            } catch (Exception $e) {
                error_log("Error in get_all_timesheets_for_job: " . $e->getMessage());
                $response['message'] = 'Error fetching timesheets: ' . $e->getMessage();
            }
            break;

        case 'get_master_job_data':
            $jobID = $_POST['job_id'] ?? null;
            if (!$jobID) {
                $response['message'] = 'Job ID not provided.';
                break;
            }

            try {
                $data = [];

                $jobDetails = $jobService->getJobDetails((int)$jobID);
                if (!$jobDetails) {
                    throw new Exception("Job not found.");
                }
                $data['job_details'] = $jobDetails;

                $jobSiteAllowanceRate = (float)($jobDetails->siteAllowance ?? 0);

                $jobExpenses = $jobExpenseService->getJobExpensesByJobId((int)$jobID);
                $data['job_expenses'] = array_map(function($expense) {
                    if ($expense->linked_file_path) {
                        $expense->linked_file_url = '../../uploads/job_expenses/' . $expense->job_id . '/' . $expense->linked_file_path;
                    } else {
                        $expense->linked_file_url = null;
                    }
                    return $expense;
                }, $jobExpenses);

                $workerCostings = [];
                $totalLaborCost = 0;
                $totalTimesheetTravelCost = 0;
                $totalTimesheetParkingCost = 0;
                $totalTimesheetOtherExpenses = 0;
                $totalTimesheetMealAllowance = 0;
                $totalTimesheetSiteAllowance1 = 0;
                $totalTimesheetShiftAllowance30 = 0;
                $totalTimesheetShiftAllowance100 = 0;

                $timesheets = $payRunService->getTimesheetsByJobId((int)$jobID);

                foreach ($timesheets as $timesheet) {
                    $user = $userService->getUserById((int)$timesheet->userID);
                    $timesheetItems = $payRunService->getTimesheetItemsByTimesheetId((int)$timesheet->timesheetID);

                    $worker_regularHours = 0;
                    $worker_ot1_5_Hours = 0;
                    $worker_ot2_0_Hours = 0;
                    $worker_travelHours = 0;
                    $worker_parkingCost = 0;
                    $worker_otherExpenses = 0;
                    $worker_parkingCost_inc_gst = 0;
                    $worker_otherExpenses_inc_gst = 0;
                    $worker_mealAllowanceCost = 0;
                    $worker_siteAllowance1Hours = 0;
                    $worker_shiftAllowance30Hours = 0;
                    $worker_shiftAllowance100Hours = 0;
                    $worker_calculatedLaborCost = 0;
                    $worker_calculatedTravelCost = 0;
                    $worker_calculatedShiftAllowance30Cost = 0;
                    $worker_calculatedShiftAllowance100Cost = 0;

                    $effectiveBaseRate = 0;
                    $effectiveOt1_5_Rate = 0;
                    $effectiveOt2_0_Rate = 0;
                    $effectiveTravelRate = 0;
                    $effectiveMealRate = 0;
                    $effectiveShiftAllowance30Rate = 0;
                    $effectiveShiftAllowance100Rate = 0;

                    foreach ($timesheetItems as $item) {
                        $workDate = $item->work_date;

                        $baseRate = $payRateService->getEffectiveRateForUser($user->userID, $user->role, 'BaseHourly', $workDate);
                        $ot1_5_Rate = $payRateService->getEffectiveRateForUser($user->userID, $user->role, 'Overtime1.5x', $workDate);
                        $ot2_0_Rate = $payRateService->getEffectiveRateForUser($user->userID, $user->role, 'Overtime2.0x', $workDate);
                        $travelRate = $payRateService->getEffectiveRateForUser($user->userID, $user->role, 'Travel', $workDate);
                        $mealRate = $payRateService->getEffectiveRateForUser($user->userID, $user->role, 'MealAllowance', $workDate);

                        if (in_array($user->role, ['Subcontractor', 'SubEmployee'])) {
                            // Subcontractors and Subemployees use ShiftAllowance30 rate for all their shift hours.
                            $shiftAllowance30Rate = $payRateService->getEffectiveRateForUser($user->userID, 'Subcontractor', 'ShiftAllowance', $workDate);
                            $shiftAllowance100Rate = $shiftAllowance30Rate; // Use the same 30% rate for any 100% hours logged.
                        } else {
                            $shiftAllowance30Rate = $payRateService->getEffectiveRateForUser($user->userID, $user->role, 'ShiftAllowance30', $workDate);
                            $shiftAllowance100Rate = $payRateService->getEffectiveRateForUser($user->userID, $user->role, 'ShiftAllowance100', $workDate);
                        }

                        $effectiveBaseRate = $baseRate ? $baseRate->rateAmount : 0;
                        $effectiveOt1_5_Rate = $ot1_5_Rate ? $ot1_5_Rate->rateAmount : 0;
                        $effectiveOt2_0_Rate = $ot2_0_Rate ? $ot2_0_Rate->rateAmount : 0;
                        $effectiveTravelRate = $travelRate ? $travelRate->rateAmount : 0;
                        $effectiveMealRate = $mealRate ? $mealRate->rateAmount : 0;
                        $effectiveShiftAllowance30Rate = $shiftAllowance30Rate ? $shiftAllowance30Rate->rateAmount : 0;
                        $effectiveShiftAllowance100Rate = $shiftAllowance100Rate ? $shiftAllowance100Rate->rateAmount : 0;

                        $itemShift30Hours = (float)($item->shift_allowance_30_hours ?? 0);
                        $itemShift100Hours = (float)($item->shift_allowance_100_hours ?? 0);

                        $worker_calculatedLaborCost += ($item->regular_hours * $effectiveBaseRate) +
                            ($item->overtime_1_5_hours * $effectiveOt1_5_Rate) +
                            ($item->overtime_2_0_hours * $effectiveOt2_0_Rate);
                        $worker_calculatedTravelCost += ($item->travel_time_hours * $effectiveTravelRate);
                        $worker_calculatedShiftAllowance30Cost += ($itemShift30Hours * $effectiveShiftAllowance30Rate);
                        $worker_calculatedShiftAllowance100Cost += ($itemShift100Hours * $effectiveShiftAllowance100Rate);

                        $worker_regularHours += $item->regular_hours;
                        $worker_ot1_5_Hours += $item->overtime_1_5_hours;
                        $worker_ot2_0_Hours += $item->overtime_2_0_hours;
                        $worker_travelHours += $item->travel_time_hours;
                        $worker_parkingCost += calculateCostExcludingGST($item->parking_cost);
                        $worker_otherExpenses += calculateCostExcludingGST($item->other_reimbursable_expenses);
                        $worker_parkingCost_inc_gst += (float)($item->parking_cost ?? 0);
                        $worker_otherExpenses_inc_gst += (float)($item->other_reimbursable_expenses ?? 0);
                        $worker_shiftAllowance30Hours += $itemShift30Hours;
                        $worker_shiftAllowance100Hours += $itemShift100Hours;

                        $worker_siteAllowance1Hours += (property_exists($item, 'site_allowance_1') ? $item->site_allowance_1 : 0);

                        if (property_exists($item, 'meal_allowance') && $item->meal_allowance > 0) {
                            $worker_mealAllowanceCost += ($item->meal_allowance * $effectiveMealRate);
                        }
                    }

                    $worker_calculatedSiteAllowance1Cost = $worker_siteAllowance1Hours * $jobSiteAllowanceRate;

                    $totalLaborCost += $worker_calculatedLaborCost;
                    $totalTimesheetTravelCost += $worker_calculatedTravelCost;
                    $totalTimesheetParkingCost += $worker_parkingCost;
                    $totalTimesheetOtherExpenses += $worker_otherExpenses;
                    $totalTimesheetMealAllowance += $worker_mealAllowanceCost;
                    $totalTimesheetSiteAllowance1 += $worker_calculatedSiteAllowance1Cost;
                    $totalTimesheetShiftAllowance30 += $worker_calculatedShiftAllowance30Cost;
                    $totalTimesheetShiftAllowance100 += $worker_calculatedShiftAllowance100Cost;

                    $workerCostings[] = [
                        'userID' => $user->userID,
                        'name' => $user->first_name . ' ' . $user->last_name,
                        'role' => $user->role,
                        'timesheetID' => $timesheet->timesheetID,
                        'regular_hours' => $worker_regularHours,
                        'overtime_1_5_hours' => $worker_ot1_5_Hours,
                        'overtime_2_0_hours' => $worker_ot2_0_Hours,
                        'base_rate' => $effectiveBaseRate,
                        'ot1_5_rate' => $effectiveOt1_5_Rate,
                        'ot2_0_rate' => $effectiveOt2_0_Rate,
                        'travel_rate' => $effectiveTravelRate,
                        'travel_time_hours' => $worker_travelHours,
                        'parking_cost' => $worker_parkingCost,
                        'other_reimbursable_expenses' => $worker_otherExpenses,
                        'parking_cost_inc_gst' => $worker_parkingCost_inc_gst,
                        'other_reimbursable_expenses_inc_gst' => $worker_otherExpenses_inc_gst,
                        'meal_allowance' => $worker_mealAllowanceCost,
                        'site_allowance_1' => $worker_calculatedSiteAllowance1Cost,
                        'site_allowance_1_hours' => $worker_siteAllowance1Hours,
                        'site_allowance_1_rate' => $jobSiteAllowanceRate,
                        'shift_allowance_30_hours' => $worker_shiftAllowance30Hours,
                        'shift_allowance_30_rate' => $effectiveShiftAllowance30Rate,
                        'shift_allowance_30_cost' => $worker_calculatedShiftAllowance30Cost,
                        'shift_allowance_100_hours' => $worker_shiftAllowance100Hours,
                        'shift_allowance_100_rate' => $effectiveShiftAllowance100Rate,
                        'shift_allowance_100_cost' => $worker_calculatedShiftAllowance100Cost,
                        'calculated_labor_cost' => $worker_calculatedLaborCost,
                        'calculated_travel_cost' => $worker_calculatedTravelCost,
                        'timesheet_status' => $timesheet->status,
                    ];
                }

                $data['worker_costings'] = $workerCostings;

                $payRuns = $payRunService->getSummaryPayRunsByJobId((int)$jobID);
                $data['pay_runs'] = $payRuns;

                $invoices = $invoiceService->getMergedInvoicesByJobId((int)$jobID);
                $data['invoices'] = $invoices;

                $totalIncome = 0;
                foreach ($data['invoices'] as $invoice) {
                    $totalIncome += $invoice['subtotal'];
                }

                $totalCostFromTimesheets = $totalLaborCost + $totalTimesheetTravelCost + $totalTimesheetParkingCost + $totalTimesheetOtherExpenses + $totalTimesheetMealAllowance + $totalTimesheetSiteAllowance1 + $totalTimesheetShiftAllowance30 + $totalTimesheetShiftAllowance100;

                $totalDirectJobExpenses = 0;
                foreach ($data['job_expenses'] as $expense) {
                    $amount = (float)$expense->amount;
                    if (isset($expense->credit_or_debit) && strtolower($expense->credit_or_debit) === 'credit') {
                        $totalDirectJobExpenses -= $amount;
                    } else {
                        $totalDirectJobExpenses += $amount;
                    }
                }

                $totalCosts = $totalCostFromTimesheets + $totalDirectJobExpenses;

                $data['financial_summary'] = [
                    'total_income' => $totalIncome,
                    'total_labor_cost' => $totalLaborCost,
                    'total_timesheet_travel_cost' => $totalTimesheetTravelCost,
                    'total_timesheet_parking_cost' => $totalTimesheetParkingCost,
                    'total_timesheet_other_expenses' => $totalTimesheetOtherExpenses,
                    'total_timesheet_meal_allowance' => $totalTimesheetMealAllowance,
                    'total_timesheet_site_allowance_1' => $totalTimesheetSiteAllowance1,
                    'total_timesheet_shift_allowance_30' => $totalTimesheetShiftAllowance30,
                    'total_timesheet_shift_allowance_100' => $totalTimesheetShiftAllowance100,
                    'total_costs_from_timesheets' => $totalCostFromTimesheets,
                    'total_direct_job_expenses' => $totalDirectJobExpenses,
                    'overall_total_costs' => $totalCosts,
                    'net_profit' => $totalIncome - $totalCosts
                ];

                $response['success'] = true;
                $response['data'] = $data;
                $response['message'] = 'Master job data fetched successfully.';
            } catch (Exception $e) {
                error_log("Error in get_master_job_data: " . $e->getMessage() . "\nStack Trace: " . $e->getTraceAsString());
                $response['message'] = 'Error fetching master job data: ' . $e->getMessage();
            }
            break;

        case 'get_job_client':
            $jobID = isset($_POST['job_id']) ? (int)$_POST['job_id'] : null;
            if (!$jobID) {
                $response['message'] = 'Job ID is required.';
                break;
            }
            try {
                $client = $reportService->getJobClient($jobID);
                if ($client) {
                    $response['success'] = true;
                    $response['client'] = $client;
                    $response['message'] = 'Client company found for the job.';
                    error_log("report_operations: get_job_client completed successfully for jobID=$jobID");
                } else {
                    $response['success'] = false;
                    $response['message'] = 'No client company found for this job. The job may not be associated with a project or client.';
                    error_log("report_operations: No client found for jobID=$jobID");
                }
            } catch (Exception $e) {
                error_log("Error in get_job_client: " . $e->getMessage());
                $response['message'] = 'Error fetching client company: ' . $e->getMessage();
            }
            break;

        default:
            $response['message'] = 'Invalid action: ' . htmlspecialchars($action);
            break;
    }
} catch (Exception $e) {
    error_log("report_operations: Top-level Error - " . $e->getMessage() . "\nStack trace: " . $e->getTraceAsString());
    $response['success'] = false;
    $response['message'] = 'Server error: ' . $e->getMessage();
}

echo json_encode($response);
exit;