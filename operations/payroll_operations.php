<?php
header('Content-Type: application/json');

// Required files
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../service/PayrollService.php';
require_once __DIR__ . '/../xero_setup.php'; // Your Xero API and Tenant ID setup

// --- Main Controller ---
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? $_GET['action'] ?? null;

// Instantiate the service that handles DB logic
$payrollService = new PayrollService();

try {
    switch ($action) {
        case 'get_pay_run_history':
            $history = $payrollService->getPayRunHistory();
            echo json_encode(['success' => true, 'history' => $history]);
            break;

        case 'process_approved_timesheets':
            $xero = getXeroAPI(); // Assume this function returns your configured Xero API instance
            $tenantId = getTenantId();

            // Step 1: Find or Create Draft Pay Run in Xero
            // This Xero-specific logic stays in the operations file
            $getPayRunsResponse = $xero->getPayRuns($tenantId, null, 'PayRunStatus=="DRAFT"');
            $xeroPayRunID = !empty($getPayRunsResponse->getPayRuns()) ? $getPayRunsResponse->getPayRuns()[0]->getPayRunID() : null;

            if (!$xeroPayRunID) {
                // Logic to create a new pay run and add employees (as established previously)
                // ... (This block of Xero API calls remains the same)
            }

            // Step 2: Record Pay Run in local DB using the service
            $localPayRun = $payrollService->findPayRunByXeroId($xeroPayRunID);
            if (!$localPayRun) {
                $xeroPayRunDetails = $xero->getPayRun($tenantId, $xeroPayRunID)->getPayRuns()[0];
                $localPayRunId = $payrollService->createLocalPayRun(
                    $xeroPayRunID,
                    $xeroPayRunDetails->getPayRunPeriodStartDate(),
                    $xeroPayRunDetails->getPayRunPeriodEndDate()
                );
            } else {
                $localPayRunId = $localPayRun->id;
            }

            // Step 3: Fetch approved timesheets using the service
            $approvedTimesheets = $payrollService->getApprovedTimesheets();
            if (empty($approvedTimesheets)) {
                throw new Exception("No approved timesheets found to process.");
            }

            // Step 4: Get Pay Items and create a map for easy lookup
            $localPayItems = $payrollService->getLocalPayItems();
            $payItemMap = [];
            foreach ($localPayItems as $item) { $payItemMap[$item->id] = $item; }

            // Step 5: Get the full Xero Pay Run to map employees to payslip IDs
            $xeroPayRun = $xero->getPayRun($tenantId, $xeroPayRunID)->getPayRuns()[0];
            $employeePayslipMap = [];
            foreach ($xeroPayRun->getPayslips() as $p) {
                $employeePayslipMap[$p->getEmployeeID()] = $p->getPayslipID();
            }

            // Step 6: Loop through each timesheet and process it
            $processedCount = 0;
            foreach ($approvedTimesheets as $timesheet) {
                $employee = $payrollService->getEmployeeById($timesheet->employee_id);
                $xeroEmployeeId = $employee->xero_employee_id;
                $xeroPayslipId = $employeePayslipMap[$xeroEmployeeId] ?? null;

                if (!$xeroPayslipId) continue; // Skip if employee not in this Xero pay run

                // ... Build the earnings/deduction lines payload for the Xero API ...

                // After calling $xero->updatePayslip()...
                // Record everything in the local database using the service
                $localPayslipId = $payrollService->createLocalPayslip($localPayRunId, $timesheet->id, $xeroPayslipId);

                // ... Loop through timesheet lines and call $payrollService->createLocalPayslipLine(...) ...

                $payrollService->markTimesheetAsProcessed($timesheet->id);
                $processedCount++;
            }

            echo json_encode(['success' => true, 'message' => "Successfully processed {$processedCount} timesheets."]);
            break;

        default:
            throw new Exception('Invalid Action');
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}