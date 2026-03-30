<?php
// services/XeroSyncService.php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/XeroDataFetcher.php';
require_once __DIR__ . '/XeroMapper.php';
require_once __DIR__ . '/XeroRateResolver.php';
require_once __DIR__ . '/XeroLineClassifier.php';

use Dotenv\Dotenv;
use XeroAPI\XeroPHP\ApiException;
use XeroAPI\XeroPHP\Api\PayrollAuApi;
use XeroAPI\XeroPHP\Configuration;
use XeroAPI\XeroPHP\Models\PayrollAu\EarningsLine;
use XeroAPI\XeroPHP\Models\PayrollAu\LeaveApplication;
use XeroAPI\XeroPHP\Models\PayrollAu\LeavePeriod;
use XeroAPI\XeroPHP\Models\PayrollAu\PayRun;
use XeroAPI\XeroPHP\Models\PayrollAu\Payslip;
use XeroAPI\XeroPHP\Models\PayrollAu\PayslipLines;
use XeroAPI\XeroPHP\Models\PayrollAu\ReimbursementLine;
use XeroAPI\XeroPHP\Models\PayrollAu\SuperannuationCalculationType;
use XeroAPI\XeroPHP\Models\PayrollAu\SuperannuationContributionType;
use XeroAPI\XeroPHP\Models\PayrollAu\SuperannuationLine;

/**
 * Service for syncing pay runs to Xero
 * Uses shared data fetcher to minimize API calls
 */
class XeroSyncService
{
    private PayRunService $payRunService;
    private XeroDataFetcher $dataFetcher;
    private XeroMapper $mapper;
    private XeroRateResolver $rateResolver;
    private XeroLineClassifier $classifier;

    private PayrollAuApi $xeroApi;
    private string $xeroTenantId;

    private array $mappings = [];
    private array $log = [];
    private string $xeroPayRunId;
    private ?DateTime $xeroPayPeriodStartDate = null;
    private ?DateTime $xeroPayPeriodEndDate = null;
    private ?DateTime $xeroPaymentDate = null;
    private array $processedLeaveDescriptions = [];
    private array $report = [];
    private bool $isNewPayRun;

    private float $xeroHourFactor = 0.9;
    private float $xeroLeaveHourFactor = 0.9; // 7.2 / 8 = 0.9

    // Feature flags
    private string $sendLeaveToXero = 'enable';

    // Correct Super Codes
    private string $superExpenseCode = '65120';
    private string $superLiabilityCode = '222';

    public function __construct(PayRunService $payRunService)
    {
        $this->payRunService = $payRunService;
        $this->dataFetcher = XeroDataFetcher::getInstance();
        $this->mapper = new XeroMapper();
        $this->rateResolver = new XeroRateResolver($this->dataFetcher, $this->mapper);
        $this->classifier = new XeroLineClassifier();
    }

    /**
     * Process pay run and send to Xero
     */
    public function processPayRun(int $localPayRunId, string $xeroCalendarId, string $userId, bool $sendLeaveToXero = true): array
    {
        try {
            $this->sendLeaveToXero = $sendLeaveToXero ? 'enable' : 'disable';

            $this->report = [
                'payRunId' => $localPayRunId,
                'userId' => $userId,
                'timestamp' => (new DateTime())->format('Y-m-d H:i:s'),
                'status' => 'Success',
                'message' => '',
                'logs' => [],
                'xeroDetails' => [
                    'calendarId' => $xeroCalendarId,
                    'payRunId' => null,
                    'payPeriodStartDate' => null,
                    'payPeriodEndDate' => null,
                    'paymentDate' => null,
                ],
                'processedPayslips' => [],
                'failedPayslips' => [],
                'sentLeaveApplications' => [],
                'failedLeaveApplications' => [],
            ];

            // Initialize Xero API connection
            $this->xeroApi = $this->dataFetcher->getXeroApi();
            $this->xeroTenantId = $this->dataFetcher->getXeroTenantId();
            $this->log[] = "✅ Successfully connected to Xero.";

            // Fetch local pay run
            $localPayRun = $this->payRunService->getPayRunDetailsForXero($localPayRunId);
            $this->validateLocalPayRun($localPayRun);

            // Configure data fetcher
            $this->dataFetcher->setFetchLeaveTypes($sendLeaveToXero);
            $this->dataFetcher->setFetchSuperFunds(true);

            // Fetch and map Xero items (using cached data)
            $xeroData = $this->dataFetcher->fetchAllData();

            // Add fetch logs
            foreach ($this->dataFetcher->getLog() as $logEntry) {
                $this->log[] = $logEntry;
            }

            // Build mappings
            $this->mappings = [
                'employees' => $this->mapper->buildEmployeesMap($xeroData['employees']),
                'earnings' => $this->mapper->buildEarningsMap($xeroData['earningsRates']),
                'leave' => $sendLeaveToXero ? $this->mapper->buildLeaveMap($xeroData['leaveTypes']) : [],
                'reimbursement' => $this->mapper->buildReimbursementMap($xeroData['reimbursementTypes'])
            ];

            // Find or create draft pay run
            $this->isNewPayRun = $this->findOrCreateDraftPayRun($xeroCalendarId);

            $this->report['xeroDetails']['payRunId'] = $this->xeroPayRunId;
            $this->report['xeroDetails']['payPeriodStartDate'] = $this->xeroPayPeriodStartDate->format('Y-m-d');
            $this->report['xeroDetails']['payPeriodEndDate'] = $this->xeroPayPeriodEndDate->format('Y-m-d');
            $this->report['xeroDetails']['paymentDate'] = $this->xeroPaymentDate->format('Y-m-d');

            // Process leave applications (if enabled)
            if ($this->sendLeaveToXero === 'enable') {
                $this->processLeaveApplications($localPayRun->payslips);
            } else {
                $this->log[] = "⏩ Skipping Leave Application processing as 'sendLeaveToXero' is disabled.";
                $this->processedLeaveDescriptions = [];
            }

            // Create and populate payslips
            $processedPayslipIds = $this->createAndPopulatePayslips($localPayRun->payslips);

            // Update local database with Xero IDs
            $this->payRunService->updatePayRunWithXeroIds($localPayRunId, $this->xeroPayRunId, $processedPayslipIds);

            $this->report['logs'] = $this->log;
            $this->report['message'] = "Process complete.";

            if (!empty($this->report['failedPayslips']) || !empty($this->report['failedLeaveApplications'])) {
                $this->report['status'] = 'Warning';
                $this->report['message'] = "Process complete with some errors. Please check the report.";
            }

            return ['report' => $this->report];

        } catch (Exception $e) {
            $this->report['status'] = 'Error';
            $this->report['message'] = $this->getDetailedErrorMessage($e);
            $this->report['logs'] = $this->log;
            throw new Exception($e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Validate local pay run
     */
    private function validateLocalPayRun($localPayRun): void
    {
        if (!$localPayRun || empty($localPayRun->payslips)) {
            throw new Exception("Could not find local pay run data or pay run is empty.");
        }
        $this->log[] = "✅ Fetched local pay run with " . count($localPayRun->payslips) . " payslip(s).";
    }

    /**
     * Find or create draft pay run in Xero
     */
    private function findOrCreateDraftPayRun(string $xeroCalendarId): bool
    {
        $draftPayRuns = $this->xeroApi->getPayRuns($this->xeroTenantId, null, 'PayRunStatus=="DRAFT"')->getPayRuns();
        $xeroPayRun = array_filter($draftPayRuns, fn($pr) => $pr->getPayrollCalendarID() === $xeroCalendarId);
        $xeroPayRun = reset($xeroPayRun) ?: null;

        $payrollCalendar = $this->dataFetcher->getPayrollCalendar($xeroCalendarId);
        if (!$payrollCalendar) {
            throw new Exception("The selected payroll calendar was not found in Xero. Check if it's active and correctly configured.");
        }

        $isNewPayRun = false;
        if ($xeroPayRun) {
            $this->xeroPayRunId = $xeroPayRun->getPayRunID();
            $this->log[] = "➡️ Found existing draft pay run in Xero (ID: {$this->xeroPayRunId}) with the selected calendar.";
            $this->processCalendarDatesFromPayRun($xeroPayRun);
        } else {
            $payRunToCreate = new PayRun(['payroll_calendar_id' => $payrollCalendar->getPayrollCalendarID()]);
            $createdPayRun = $this->xeroApi->createPayRun($this->xeroTenantId, [$payRunToCreate]);
            $this->xeroPayRunId = $createdPayRun->getPayRuns()[0]->getPayRunID();
            $this->log[] = "✅ Created new draft pay run in Xero (ID: {$this->xeroPayRunId}) with the selected calendar.";
            $isNewPayRun = true;
            $this->processCalendarDatesFromCalendar($payrollCalendar);
        }

        return $isNewPayRun;
    }

    /**
     * Process calendar dates from existing pay run
     */
    private function processCalendarDatesFromPayRun($xeroPayRun): void
    {
        $this->xeroPayPeriodStartDate = $this->parseXeroDate($xeroPayRun->getPayRunPeriodStartDate());
        $this->xeroPayPeriodEndDate   = $this->parseXeroDate($xeroPayRun->getPayRunPeriodEndDate());
        $this->xeroPaymentDate        = $this->parseXeroDate($xeroPayRun->getPaymentDate());
        $this->log[] = "📅 Using existing pay run dates: {$this->xeroPayPeriodStartDate->format('Y-m-d')} to {$this->xeroPayPeriodEndDate->format('Y-m-d')} (Payment Date: {$this->xeroPaymentDate->format('Y-m-d')}).";
    }

    /**
     * Process calendar dates from calendar
     */
    private function processCalendarDatesFromCalendar($payrollCalendar): void
    {
        $this->xeroPayPeriodStartDate = $this->parseXeroDate($payrollCalendar->getStartDate());
        $this->xeroPaymentDate        = $this->parseXeroDate($payrollCalendar->getPaymentDate());
        $this->xeroPayPeriodEndDate   = $this->calculatePayPeriodEndDate($this->xeroPayPeriodStartDate, $payrollCalendar->getCalendarType());
        $this->log[] = "📅 Using selected payroll calendar dates: {$this->xeroPayPeriodStartDate->format('Y-m-d')} to {$this->xeroPayPeriodEndDate->format('Y-m-d')} (Payment Date: {$this->xeroPaymentDate->format('Y-m-d')}).";
    }

    /**
     * Parse Xero date format
     */
    public static function parseXeroDate(string $xeroDate): DateTime
    {
        if (preg_match('/^\/Date\((\d+)([+-]\d{4})\)\/$/', $xeroDate, $matches)) {
            $timestamp = (int)$matches[1] / 1000;
            $dateTime = new DateTime('@' . $timestamp);
            $dateTime->setTimezone(new DateTimeZone('UTC'));
            return $dateTime;
        }
        throw new Exception("Invalid Xero date format: $xeroDate");
    }

    /**
     * Calculate pay period end date
     */
    private function calculatePayPeriodEndDate(DateTime $startDate, string $calendarType): DateTime
    {
        $endDate = clone $startDate;
        switch ($calendarType) {
            case 'WEEKLY':      $endDate->modify('+6 days'); break;
            case 'FORTNIGHTLY': $endDate->modify('+13 days'); break;
            case 'FOURWEEKLY':  $endDate->modify('+27 days'); break;
            case 'MONTHLY':     $endDate->modify('+1 month -1 day'); break;
            case 'QUARTERLY':   $endDate->modify('+3 months -1 day'); break;
            default: throw new Exception("Unsupported Xero payroll calendar type: {$calendarType}");
        }
        return $endDate;
    }

    /**
     * Convert hours to Xero units
     */
    private function convertHoursToXeroUnits(float $hours): float
    {
        return round($hours * $this->xeroHourFactor, 2);
    }

    /**
     * Convert leave hours to Xero units using a specific factor.
     */
    private function convertLeaveHoursToXeroUnits(float $hours): float
    {
        return round($hours * $this->xeroLeaveHourFactor, 2);
    }

    /**
     * Process leave applications
     */
    private function processLeaveApplications(array $localPayslips): void
    {
        if ($this->sendLeaveToXero !== 'enable') {
            $this->processedLeaveDescriptions = [];
            return;
        }

        $leavesToProcess = [];
        $this->processedLeaveDescriptions = [];

        $existingLeaveApplications = [];

        // Build Xero filter using Y,m,d as attempted earlier
        $startYear = $this->xeroPayPeriodStartDate->format('Y');
        $startMonth = $this->xeroPayPeriodStartDate->format('n');
        $startDay = $this->xeroPayPeriodStartDate->format('j');

        $endYear = $this->xeroPayPeriodEndDate->format('Y');
        $endMonth = $this->xeroPayPeriodEndDate->format('n');
        $endDay = $this->xeroPayPeriodEndDate->format('j');

        $filter = "StartDate >= DateTime({$startYear}, {$startMonth}, {$startDay}) AND EndDate <= DateTime({$endYear}, {$endMonth}, {$endDay})";

        $this->log[] = "🔎 Leave applications filter: {$filter}";

        try {
            $existingLeaveResponse = $this->xeroApi->getLeaveApplications($this->xeroTenantId, $filter)->getLeaveApplications();
            $this->log[] = "ℹ️ Xero returned " . count($existingLeaveResponse) . " leave application(s) for the query.";

            // If many results, log first few for diagnostics
            if (count($existingLeaveResponse) > 50) {
                $sample = array_slice($existingLeaveResponse, 0, 10);
                foreach ($sample as $s) {
                    $emp = $s->getEmployeeID();
                    $lt = $s->getLeaveTypeID();
                    $units = $s->getLeavePeriods()[0]->getNumberOfUnits() ?? 0;
                    $appStart = null;
                    try {
                        $appStartRaw = $s->getStartDate() ?? $s->getLeavePeriods()[0]->getPayPeriodStartDate() ?? null;
                        if ($appStartRaw) {
                            // Try to parse Xero /Date(...) format, otherwise fallback to DateTime
                            try {
                                $appStart = self::parseXeroDate($appStartRaw)->format('Y-m-d');
                            } catch (Exception $ex) {
                                try {
                                    $d = new DateTime($appStartRaw);
                                    $appStart = $d->format('Y-m-d');
                                } catch (Exception $ex2) {
                                    $appStart = (string)$appStartRaw;
                                }
                            }
                        }
                    } catch (Exception $_) {
                        $appStart = 'unknown';
                    }
                    $this->log[] = "🔍 sample existing leave: emp={$emp} type={$lt} units={$units} start={$appStart}";
                }
            }

            // Build a robust map of existing leave applications but only for those that overlap our pay-run dates
            foreach ($existingLeaveResponse as $leaveApp) {
                $employeeId = $leaveApp->getEmployeeID();
                $leaveTypeId = $leaveApp->getLeaveTypeID();
                $units = $leaveApp->getLeavePeriods()[0]->getNumberOfUnits() ?? 0;

                // Try to determine the leave application's period start date
                $periodStart = null;
                $periodEnd = null;

                // Prefer LeaveApplication->StartDate/EndDate if present
                $rawStart = $leaveApp->getStartDate() ?? null;
                $rawEnd = $leaveApp->getEndDate() ?? null;

                // Fallback to the leavePeriod pay_period_start_date / pay_period_end_date
                $leavePeriods = $leaveApp->getLeavePeriods() ?? [];
                if (($rawStart === null || $rawEnd === null) && !empty($leavePeriods) && isset($leavePeriods[0])) {
                    $lp = $leavePeriods[0];
                    $rawStart = $rawStart ?? $lp->getPayPeriodStartDate() ?? null;
                    $rawEnd = $rawEnd ?? $lp->getPayPeriodEndDate() ?? null;
                }

                // Normalize rawStart/rawEnd into DateTime objects if possible
                $startDt = null;
                $endDt = null;

                if ($rawStart) {
                    try {
                        $startDt = self::parseXeroDate($rawStart);
                    } catch (Exception $ex) {
                        try {
                            $startDt = new DateTime($rawStart);
                        } catch (Exception $ex2) {
                            $startDt = null;
                        }
                    }
                }

                if ($rawEnd) {
                    try {
                        $endDt = self::parseXeroDate($rawEnd);
                    } catch (Exception $ex) {
                        try {
                            $endDt = new DateTime($rawEnd);
                        } catch (Exception $ex2) {
                            $endDt = null;
                        }
                    }
                }

                // If we couldn't parse startDt/endDt, still include the record conservatively, but flag it
                if ($startDt === null && $endDt === null) {
                    // fallback: include but we will mark the start as 'unknown' (less strict)
                    $this->log[] = "⚠️ Could not determine period for existing leave app (emp={$employeeId}, type={$leaveTypeId}). Will conservatively include it for dedupe.";
                    $key = "{$employeeId}-{$leaveTypeId}-unknown";
                    $existingLeaveApplications[$key] = (float)$units;
                    continue;
                }

                // If parsed, check whether it overlaps our pay run period
                // If endDt missing, treat as single-day starting at startDt
                $appStart = $startDt ?? $endDt;
                $appEnd = $endDt ?? $startDt;

                // Ensure timezone consistency
                if ($appStart instanceof DateTime) $appStart->setTimezone(new DateTimeZone('UTC'));
                if ($appEnd instanceof DateTime) $appEnd->setTimezone(new DateTimeZone('UTC'));

                $ourStart = clone $this->xeroPayPeriodStartDate;
                $ourStart->setTimezone(new DateTimeZone('UTC'));
                $ourEnd = clone $this->xeroPayPeriodEndDate;
                $ourEnd->setTimezone(new DateTimeZone('UTC'));

                // Overlap check: appStart <= ourEnd AND appEnd >= ourStart
                if ($appStart <= $ourEnd && $appEnd >= $ourStart) {
                    // Use the appStart date (Y-m-d) as the period key component
                    $periodKeyDate = $appStart->format('Y-m-d');
                    $key = "{$employeeId}-{$leaveTypeId}-{$periodKeyDate}";
                    $existingLeaveApplications[$key] = (float)$units;
                } else {
                    // Not overlapping — ignore (this prevents old-week entries from blocking)
                    continue;
                }
            }

            $this->log[] = "ℹ️ After client-side filtering there are " . count($existingLeaveApplications) . " existing leave application keys relevant to this pay run.";
        } catch (ApiException $e) {
            $this->log[] = "⚠️ Could not fetch existing leave applications: " . $this->getDetailedErrorMessage($e);
        }

        // Now iterate local payslips and prepare leave applications
        foreach ($localPayslips as $localPayslip) {
            if ($localPayslip->role === 'SubEmployee') {
                $this->log[] = "ℹ️ Skipping leave application processing for SubEmployee {$localPayslip->first_name}.";
                continue;
            }

            $xeroEmployeeId = $this->mappings['employees'][strtolower($localPayslip->email)] ?? null;
            if (!$xeroEmployeeId) continue;

            if (!is_array($localPayslip->lines) && !is_object($localPayslip->lines)) continue;

            foreach ($localPayslip->lines as $line) {
                if (!isset($line->hours) || !is_numeric($line->hours) || $line->hours <= 0) continue;

                $lineDescription = $line->line_description ?? '';
                $leaveType = $this->classifier->detectLeaveType($lineDescription);

                if ($leaveType && isset($this->mappings['leave'][$leaveType])) {
                    $leaveTypeId = $this->mappings['leave'][$leaveType];

                    // CHECK LEAVE BALANCE BEFORE CREATING APPLICATION
                    try {
                        $employeeDetails = $this->dataFetcher->getEmployeeDetails($xeroEmployeeId);
                        if ($employeeDetails) {
                            $leaveBalances = $employeeDetails->getLeaveBalances();

                            if (empty($leaveBalances)) {
                                $this->log[] = "⚠️ Skipping '{$leaveType}' for {$localPayslip->first_name} - no leave balances configured in Xero employee profile";
                                continue;
                            }

                            // Check if this specific leave type has a balance
                            $hasThisLeaveType = false;
                            foreach ($leaveBalances as $balance) {
                                if ($balance->getLeaveTypeID() === $leaveTypeId) {
                                    $hasThisLeaveType = true;
                                    break;
                                }
                            }

                            if (!$hasThisLeaveType) {
                                $this->log[] = "⚠️ Skipping '{$leaveType}' for {$localPayslip->first_name} - leave type not configured in employee's Xero profile";
                                continue;
                            }
                        }
                    } catch (Exception $e) {
                        $this->log[] = "⚠️ Could not verify leave balance for {$localPayslip->first_name}: " . $e->getMessage();
                        continue;
                    }

                    // Build the same-period key (we use the pay-run period start date)
                    $convertedLeaveHours = $this->convertLeaveHoursToXeroUnits((float)$line->hours);
                    $periodKeyDate = $this->xeroPayPeriodStartDate->format('Y-m-d');
                    $existingKey = "{$xeroEmployeeId}-{$leaveTypeId}-{$periodKeyDate}";

                    // Check existing (period-aware)
                    if (isset($existingLeaveApplications[$existingKey]) && (float)$existingLeaveApplications[$existingKey] === (float)$convertedLeaveHours) {
                        $this->log[] = "ℹ️ Skipping leave for {$localPayslip->first_name} ({$leaveType}) as an identical entry already exists in Xero for the period (Units: {$convertedLeaveHours}).";
                        $this->processedLeaveDescriptions[strtolower($localPayslip->email)][] = $lineDescription;
                        continue;
                    }

                    // Prepare leave application
                    try {
                        $leavePeriod = new LeavePeriod([
                            'number_of_units' => $convertedLeaveHours,
                            'pay_period_start_date' => $this->xeroPayPeriodStartDate->format('Y-m-d'),
                            'pay_period_end_date' => $this->xeroPayPeriodEndDate->format('Y-m-d'),
                            'leave_period_status' => 'SCHEDULED'
                        ]);

                        $leaveApplication = new LeaveApplication([
                            'employee_id' => $xeroEmployeeId,
                            'leave_type_id' => $leaveTypeId,
                            'title' => "$leaveType - {$convertedLeaveHours} Hours",
                            'start_date' => $this->xeroPayPeriodStartDate,
                            'end_date' => $this->xeroPayPeriodEndDate,
                            'leave_periods' => [$leavePeriod],
                        ]);

                        $leavesToProcess[] = [
                            'data' => $leaveApplication,
                            'localEmployeeName' => "{$localPayslip->first_name} {$localPayslip->last_name}"
                        ];
                        $this->processedLeaveDescriptions[strtolower($localPayslip->email)][] = $lineDescription;
                        $this->log[] = "📝 Prepared leave application for {$localPayslip->first_name} ({$leaveType} - {$convertedLeaveHours} Xero hours from {$line->hours} entered).";

                        $this->report['sentLeaveApplications'][] = [
                            'employeeName' => "{$localPayslip->first_name} {$localPayslip->last_name}",
                            'leaveType' => $leaveType,
                            'hours' => $line->hours,
                            'payPeriod' => $this->xeroPayPeriodStartDate->format('Y-m-d') . ' to ' . $this->xeroPayPeriodEndDate->format('Y-m-d'),
                        ];
                    } catch (Exception $e) {
                        $this->log[] = "❌ Error preparing leave for {$localPayslip->first_name} ({$leaveType}): {$e->getMessage()}";
                        error_log("Error in leave preparation for {$localPayslip->first_name} ({$leaveType}): {$e->getMessage()}");
                    }
                }
            }
        }

        if (!empty($leavesToProcess)) {
            $this->log[] = "✈️ Sending " . count($leavesToProcess) . " leave application(s) to Xero one-by-one...";
            foreach ($leavesToProcess as $item) {
                $leaveApp = $item['data'];
                $employeeName = $item['localEmployeeName'];

                try {
                    $this->xeroApi->createLeaveApplication($this->xeroTenantId, [$leaveApp]);
                    $this->log[] = "✅ Sent leave application for '{$leaveApp->getTitle()}' (" . ($leaveApp->getLeavePeriods()[0]->getNumberOfUnits() ?? 'N/A') . " hours).";
                    sleep(1);
                } catch (ApiException $e) {
                    $errorStructure = $this->getDetailedErrorStructure($e);

                    // Standard Log
                    $this->log[] = "❌ Failed to send leave application for '{$leaveApp->getTitle()}': " . $errorStructure['message'];

                    // Enhanced Report
                    $this->report['failedLeaveApplications'][] = [
                        'employeeName' => $employeeName,
                        'leaveType' => $leaveApp->getTitle(),
                        'errorSummary' => $errorStructure['message'],
                        'fullErrorDetails' => $errorStructure['raw'] // Valid JSON object/array
                    ];

                    // Keep Server Log for backend debugging
                    error_log("=== XERO LEAVE APPLICATION ERROR ===");
                    error_log("Leave: " . $leaveApp->getTitle());
                    error_log("Error: " . $errorStructure['message']);
                    error_log("=== END ERROR ===");
                    continue;
                }
            }
            $this->log[] = "✅ Finished processing leave applications. Pausing for Xero processing...";
            sleep(10);
        } else {
            $this->log[] = "ℹ️ No new leave applications to send to Xero for this period.";
        }
    }

    /**
     * Create and populate payslips
     */
    private function createAndPopulatePayslips(array $localPayslips): array
    {
        $processedPayslipIds = [];

        $xeroPayRunDetails = $this->xeroApi->getPayRun($this->xeroTenantId, $this->xeroPayRunId)->getPayRuns()[0];
        $existingXeroPayslips = $xeroPayRunDetails->getPayslips() ?? [];

        $existingPayslipsByXeroEmployeeId = array_reduce($existingXeroPayslips, fn($carry, $xp) =>
            $carry + [$xp->getEmployeeID() => $xp->getPayslipID()], []
        );

        $payslipsToCreate = [];
        foreach ($localPayslips as $localPayslip) {
            $xeroEmployeeId = $this->mappings['employees'][strtolower($localPayslip->email)] ?? null;
            if (!$xeroEmployeeId) continue;
            if (!isset($existingPayslipsByXeroEmployeeId[$xeroEmployeeId])) {
                $payslipsToCreate[] = new Payslip(['employee_id' => $xeroEmployeeId]);
            }
        }

        if (!empty($payslipsToCreate)) {
            try {
                $this->xeroApi->updatePayRun($this->xeroTenantId, $this->xeroPayRunId, [new PayRun(['payslips' => $payslipsToCreate])]);
                $this->log[] = "➡️ Added " . count($payslipsToCreate) . " new employees to the draft pay run. Pausing for processing...";
                sleep(10);
            } catch (ApiException $e) {
                $userMessage = $this->getDetailedErrorMessage($e);
                $this->log[] = "❌ Failed to add new employees to pay run: {$userMessage}";
                throw new ApiException("Failed to add new employees to pay run: {$userMessage}", $e->getCode(), $e->getResponseHeaders(), $e->getResponseBody());
            }
        } else {
            $this->log[] = "ℹ️ All " . count($localPayslips) . " payslips are for employees already in the draft pay run.";
        }

        $xeroPayRunDetails = $this->xeroApi->getPayRun($this->xeroTenantId, $this->xeroPayRunId)->getPayRuns()[0];
        $allXeroPayslips = $xeroPayRunDetails->getPayslips() ?? [];
        if (empty($allXeroPayslips)) {
            throw new Exception("Error: Xero pay run is empty after attempting to add employees.");
        }
        $this->log[] = "✅ Verified " . count($allXeroPayslips) . " payslips are in the Xero draft.";

        $localPayslipsByXeroEmployeeId = array_reduce($localPayslips, fn($carry, $lp) =>
            $carry + [($this->mappings['employees'][strtolower($lp->email)] ?? null) => $lp], []
        );

        foreach ($allXeroPayslips as $xeroPayslip) {
            $currentXeroEmployeeId = $xeroPayslip->getEmployeeID();
            $localPayslip = $localPayslipsByXeroEmployeeId[$currentXeroEmployeeId] ?? null;

            if ($localPayslip) {
                try {
                    $payslipId = $xeroPayslip->getPayslipID();
                    $this->updateSinglePayslip($payslipId, $localPayslip);
                    $processedPayslipIds[$localPayslip->payslip_id] = $payslipId;

                    $this->report['processedPayslips'][] = [
                        'localPayslipId' => $localPayslip->payslip_id,
                        'xeroPayslipId' => $payslipId,
                        'employeeName' => "{$localPayslip->first_name} {$localPayslip->last_name}",
                        'lines' => $localPayslip->lines,
                    ];
                } catch (Exception $e) {
                    $errorStructure = $this->getDetailedErrorStructure($e);

                    // Enhanced error logging to error_log
                    error_log("=== XERO PAYSLIP UPDATE FAILED ===");
                    error_log("Employee: {$localPayslip->first_name} {$localPayslip->last_name}");
                    error_log("Error: " . $errorStructure['message']);
                    error_log("=== END PAYSLIP ERROR ===\n");

                    // Add to service log
                    $this->log[] = "❌ Failed to update payslip for '{$localPayslip->first_name} {$localPayslip->last_name}': Check failedPayslips report";

                    // Save structured error to report
                    if (!isset($this->report['failedPayslips'])) {
                        $this->report['failedPayslips'] = [];
                    }

                    $this->report['failedPayslips'][] = [
                        'employeeName' => "{$localPayslip->first_name} {$localPayslip->last_name}",
                        'employeeEmail' => $localPayslip->email,
                        'role' => $localPayslip->role,
                        'payslipId' => $payslipId,
                        'errorSummary' => $errorStructure['message'],
                        'fullErrorDetails' => $errorStructure['raw'] // Valid JSON object/array
                    ];
                }
            }
            sleep(1);
        }

        return $processedPayslipIds;
    }

    /**
     * Update single payslip
     */
    private function updateSinglePayslip(string $xeroPayslipId, object $localPayslip): void
    {
        $earningsLines = [];
        $reimbursementLines = [];
        $superLines = [];

        $xeroEmployeeId = $this->mappings['employees'][strtolower($localPayslip->email)] ?? null;
        $xeroEmployeeDetails = $xeroEmployeeId ? $this->dataFetcher->getEmployeeDetails($xeroEmployeeId) : null;
        $superMembershipId = $xeroEmployeeDetails ? $this->getSuperMembershipId($xeroEmployeeDetails) : null;
        $isSuperProcessed = false;

        if (empty($localPayslip->lines)) {
            $this->log[] = "⚠️ Skipping update for {$localPayslip->first_name} as no payslip lines were found.";
            return;
        }

        foreach ($localPayslip->lines as $line) {
            $lineDescription = $line->line_description ?? '';
            $lineType = $this->classifier->detectLineType($lineDescription);
            $employeeEmailForLeaveCheck = strtolower($localPayslip->email);

            // Handle leave lines
            if ($lineType === 'leave') {
                if ($this->sendLeaveToXero === 'enable') {
                    if (isset($this->processedLeaveDescriptions[$employeeEmailForLeaveCheck])) {
                        $processedLeaveDescriptionsLower = array_map('strtolower', $this->processedLeaveDescriptions[$employeeEmailForLeaveCheck]);
                        if (in_array(strtolower($lineDescription), $processedLeaveDescriptionsLower)) {
                            $this->log[] = "ℹ️ Skipping '{$lineDescription}' for {$localPayslip->first_name} as it was processed as a Leave Application.";
                            continue;
                        }
                    }
                } else {
                    $this->log[] = "⏩ Skipping leave line '{$lineDescription}' for {$localPayslip->first_name} as 'sendLeaveToXero' is disabled.";
                    continue;
                }
            }

            // Handle super lines
            if ($lineType === 'super') {
                if ($this->tryProcessAsSuperLine($line, $superMembershipId, $superLines, $isSuperProcessed, $localPayslip)) {
                    continue;
                }
            }

            // Handle reimbursement lines
            if ($lineType === 'reimbursement') {
                if ($this->tryProcessAsReimbursementLine($line, $reimbursementLines, $localPayslip)) {
                    continue;
                }
            }

            // Handle earnings lines
            if ($lineType === 'earnings') {
                $this->tryProcessAsEarningsLine($line, $earningsLines, $localPayslip, $xeroEmployeeId, $xeroEmployeeDetails);
            }
        }

        // Add automatic super for DirectEmployee if not processed
        if ($localPayslip->role === 'DirectEmployee' && !$isSuperProcessed && $superMembershipId) {
            $superLines[] = new SuperannuationLine([
                'super_membership_id' => $superMembershipId,
                'contribution_type' => SuperannuationContributionType::SGC,
                'calculation_type' => SuperannuationCalculationType::PERCENTAGEOFEARNINGS,
                'percentage' => 12.00,
                'payment_date_for_this_period' => $this->xeroPaymentDate->format('Y-m-d'),
                'expense_account_code' => $this->superExpenseCode, // SENT: 65120
                'liability_account_code' => $this->superLiabilityCode // SENT: 222
            ]);
            $this->log[] = "✅ Prepared PERCENTAGEOFEARNINGS Super for DirectEmployee {$localPayslip->first_name} (12%) with explicit accounts.";
        }

        // Update payslip in Xero
        if (!empty($earningsLines) || !empty($reimbursementLines) || !empty($superLines)) {
            $payslipLines = new PayslipLines([
                'earnings_lines' => $earningsLines,
                'reimbursement_lines' => $reimbursementLines,
                'superannuation_lines' => $superLines
            ]);
            $this->xeroApi->updatePayslip($this->xeroTenantId, $xeroPayslipId, [$payslipLines]);
            $this->log[] = "✅ Updated payslip for employee '{$localPayslip->first_name}'.";
        } else {
            $this->log[] = "ℹ️ No non-leave earnings, reimbursement, or super lines to update for employee '{$localPayslip->first_name}'.";
        }
    }

    /**
     * Get super membership ID from employee
     */
    private function getSuperMembershipId(object $xeroEmployeeDetails): ?string
    {
        $superMemberships = $xeroEmployeeDetails->getSuperMemberships();
        return !empty($superMemberships) && isset($superMemberships[0]) ? $superMemberships[0]->getSuperMembershipID() : null;
    }

    /**
     * Try to process line as super
     */
    private function tryProcessAsSuperLine(object $line, ?string $superMembershipId, array &$superLines, bool &$isSuperProcessed, object $localPayslip): bool
    {
        $lineDescription = strtolower($line->line_description ?? '');
        if (str_contains($lineDescription, 'superannuation') && ($line->amount > 0)) {
            if ($isSuperProcessed) return true;
            if ($superMembershipId) {
                $superLines[] = new SuperannuationLine([
                    'super_membership_id' => $superMembershipId,
                    'contribution_type' => SuperannuationContributionType::SGC,
                    'calculation_type' => SuperannuationCalculationType::FIXEDAMOUNT,
                    'amount' => round(floatval($line->amount), 2),
                    'payment_date_for_this_period' => $this->xeroPaymentDate->format('Y-m-d'),
                    'expense_account_code' => $this->superExpenseCode, // CORRECT CODE 65120
                    'liability_account_code' => $this->superLiabilityCode // CORRECT CODE 222
                ]);
                $this->log[] = "✅ Prepared FIXEDAMOUNT Super for {$localPayslip->first_name} (Amount: {$line->amount}) using membership {$superMembershipId}.";
                $isSuperProcessed = true;
            } else {
                $this->log[] = "⚠️ Skipping Superannuation line for {$localPayslip->first_name} - no Xero Super Membership ID.";
            }
            return true;
        }
        return false;
    }

    /**
     * Try to process line as reimbursement
     */
    private function tryProcessAsReimbursementLine(object $line, array &$reimbursementLines, object $localPayslip): bool
    {
        $lineDescription = strtolower($line->line_description ?? '');
        $reimbursementType = $this->classifier->detectReimbursementType($lineDescription);

        if ($reimbursementType && ($line->amount > 0) && isset($this->mappings['reimbursement'][$reimbursementType])) {
            $reimbursementLines[] = new ReimbursementLine([
                'reimbursement_type_id' => $this->mappings['reimbursement'][$reimbursementType],
                'amount' => round(floatval($line->amount), 2),
                'description' => $line->line_description
            ]);
            $this->log[] = "✅ Prepared Reimbursement for {$localPayslip->first_name} ({$reimbursementType} - Amount: {$line->amount}).";
            return true;
        }

        if ($reimbursementType && !isset($this->mappings['reimbursement'][$reimbursementType])) {
            $this->log[] = "⚠️ Skipping Reimbursement '{$reimbursementType}' for {$localPayslip->first_name} - no Xero Reimbursement Type mapping found.";
            return true;
        }

        return false;
    }

    /**
     * Try to process line as earnings
     */
    private function tryProcessAsEarningsLine(object $line, array &$earningsLines, object $localPayslip, ?string $xeroEmployeeId, ?object $xeroEmployeeDetails): void
    {
        $hours  = isset($line->hours) ? (float)$line->hours : 0.0;
        $amount = isset($line->amount) ? (float)$line->amount : 0.0;

        if ($hours == 0 && $amount == 0) {
            $this->log[] = "ℹ️ Skipping zero-value earnings line for {$localPayslip->first_name} ('{$line->line_description}').";
            return;
        }

        if (!$xeroEmployeeId || !$xeroEmployeeDetails) {
            $this->log[] = "⚠️ Skipping {$localPayslip->first_name} - no Xero employee mapping found.";
            return;
        }

        $rateName = $this->classifier->detectRateName($line->line_description ?? '');

        if ($rateName === null) {
            $this->log[] = "⚠️ Line '{$line->line_description}' for {$localPayslip->first_name} could not be classified - skipping.";
            return;
        }

        $earningsRateId = $this->mappings['earnings'][$rateName] ?? null;
        if (!$earningsRateId) {
            $this->log[] = "⚠️ Skipping Earnings Line '{$rateName}' for {$localPayslip->first_name} - no Xero earnings rate mapping found.";
            return;
        }


        if ($rateName === 'Regular Hours' || $rateName === 'Shift Allowance 30%' || $rateName === 'Shift Allowance 100%') {
            $convertedHours = $this->convertHoursToXeroUnits($hours);
        } else {
            $convertedHours = round($hours, 2);
        }

        $localRate = isset($line->rate_applied) ? (float)$line->rate_applied : 0.0;
        $payTemplate = $xeroEmployeeDetails->getPayTemplate();

        // Fixed Amount Earnings (Site Allowance 2)
        if ($rateName === 'Site Allowance 2') {
            if ($amount > 0) {
                $earningsLines[] = new EarningsLine([
                    'earnings_rate_id' => $earningsRateId,
                    'fixed_amount'     => round($amount, 2),
                    'description'      => $line->line_description
                ]);
                $this->log[] = "✅ Fixed Amount Earnings for {$localPayslip->first_name} ({$rateName}) - {$amount}.";
            }
            return;
        }

        // Unit-Based Allowances
        if (in_array($rateName, ['Meal Allowance', 'Daily Travel Allowance', 'Travel Kilometers Reimbursement', 'Site Allowance 1'], true)) {
            $units = round($hours, 2);
            $allowSendWithoutRate = $this->rateResolver->allowsSendWithoutRate($rateName);

            $rateResolution = $this->rateResolver->resolveRate($rateName, $earningsRateId, $xeroEmployeeDetails, $payTemplate, $line, $localRate);
            $chosen = $rateResolution['rate'];

            if ($chosen > 0) {
                $earningsLines[] = new EarningsLine([
                    'earnings_rate_id' => $earningsRateId,
                    'number_of_units'  => $units,
                    'rate_per_unit'    => round($chosen, 2),
                    'description'      => $line->line_description,
                ]);
                $this->log[] = "✅ Units-based Allowance for {$localPayslip->first_name} ({$rateName}) - Units: {$units}, Rate: " . round($chosen, 2);
            } elseif ($allowSendWithoutRate) {
                $earningsLines[] = new EarningsLine([
                    'earnings_rate_id' => $earningsRateId,
                    'number_of_units'  => $units,
                    'description'      => $line->line_description,
                ]);
                $this->log[] = "✅ Units-based Allowance for {$localPayslip->first_name} ({$rateName}) - Units: {$units} (rate omitted, Xero will use configured rate)";
            } else {
                $this->log[] = "❌ BLOCKED Allowance '{$rateName}' for {$localPayslip->first_name} - no valid rate found. Please configure rate in Xero Pay Items or employee pay template.";
            }
            return;
        }

        // Multiplier Rates
        if ($this->rateResolver->isMultiplierRate($rateName)) {
            $earningsLines[] = new EarningsLine([
                'earnings_rate_id' => $earningsRateId,
                'number_of_units'  => round($convertedHours, 2),
                'description'      => $line->line_description,
            ]);
            $this->log[] = "✅ Multiplier-based Earnings for {$localPayslip->first_name} ({$rateName}) - Units: " . round($convertedHours, 2) . " (rate omitted to let Xero calculate).";
            return;
        }

        // Standard Hourly Earnings (INCLUDES Shift Allowances now)
        $rateResolution = $this->rateResolver->resolveRate($rateName, $earningsRateId, $xeroEmployeeDetails, $payTemplate, $line, $localRate);
        $chosen = $rateResolution['rate'];

        if ($rateName === 'Regular Hours' && $convertedHours == 0 && $amount > 0) {
            $this->log[] = "⚠️ Skipping redundant zero-hour Regular Hours line with non-zero amount ({$amount}) for {$localPayslip->first_name} to prevent duplicate entry.";
            return;
        }

        if ($chosen > 0 && $convertedHours > 0) {
            $earningsLines[] = new EarningsLine([
                'earnings_rate_id' => $earningsRateId,
                'number_of_units'  => round($convertedHours, 2),
                'rate_per_unit'    => round($chosen, 2),
                'description'      => $line->line_description,
            ]);
            $this->log[] = "✅ Hour-based Earnings for {$localPayslip->first_name} ({$rateName}) - Units: " . round($convertedHours, 2) . ", Rate: " . round($chosen, 2);
        } elseif ($amount > 0) {
            $earningsLines[] = new EarningsLine([
                'earnings_rate_id' => $earningsRateId,
                'fixed_amount'     => round($amount, 2),
                'description'      => $line->line_description,
            ]);
            $this->log[] = "ℹ️ Hour-based Earnings fallback as fixed_amount for {$localPayslip->first_name} ({$rateName}) - Amount: " . round($amount, 2);
        } else {
            $this->log[] = "❌ BLOCKED Earnings '{$rateName}' for {$localPayslip->first_name} - no valid rate or amount found (would cause Xero validation error).";
        }
    }

    /**
     * Helper to extract structured error information from ApiException
     */
    private function getDetailedErrorStructure(Exception $e): array
    {
        $result = [
            'message' => $e->getMessage(),
            'raw' => null
        ];

        if ($e instanceof ApiException) {
            $responseBody = $e->getResponseBody();
            $decodedBody = json_decode($responseBody, true);

            // Save raw object if possible, otherwise string
            $result['raw'] = $decodedBody ?: $responseBody;

            // Extract nice message
            if ($decodedBody) {
                if (isset($decodedBody['Message'])) {
                    $result['message'] = $decodedBody['Message'];
                }

                // Check for validation errors
                if (isset($decodedBody['Elements']) && is_array($decodedBody['Elements'])) {
                    $valErrors = [];
                    foreach ($decodedBody['Elements'] as $elem) {
                        if (isset($elem['ValidationErrors']) && is_array($elem['ValidationErrors'])) {
                            foreach ($elem['ValidationErrors'] as $ve) {
                                $valErrors[] = $ve['Message'] ?? 'Unknown Error';
                            }
                        }
                    }
                    if (!empty($valErrors)) {
                        $result['message'] .= " (" . implode(', ', array_unique($valErrors)) . ")";
                    }
                }
            }
        }

        return $result;
    }

    /**
     * Legacy string error message (wrapper for getDetailedErrorStructure)
     */
    private function getDetailedErrorMessage(Exception $e): string
    {
        $structure = $this->getDetailedErrorStructure($e);
        $output = $structure['message'] . "\n\n--- Full Details ---\n";

        if (is_array($structure['raw'])) {
            $output .= json_encode($structure['raw'], JSON_PRETTY_PRINT);
        } else {
            $output .= (string)$structure['raw'];
        }

        return $output;
    }

    private function formatDateForLog($date): string
    {
        if (is_string($date)) {
            return $date;
        } elseif ($date instanceof DateTime) {
            return $date->format('Y-m-d H:i:s');
        } elseif ($date === null) {
            return 'NULL';
        }
        return 'Invalid date type: ' . gettype($date);
    }
}