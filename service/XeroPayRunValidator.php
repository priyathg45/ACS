<?php
// services/XeroPayRunValidator.php

require_once __DIR__ . '/XeroDataFetcher.php';
require_once __DIR__ . '/XeroMapper.php';
require_once __DIR__ . '/XeroRateResolver.php';
require_once __DIR__ . '/XeroLineClassifier.php';
require_once __DIR__ . '/XeroSyncService.php';

/**
 * Service for validating pay runs before sending to Xero
 * Provides detailed preview of what will be sent
 */
class XeroPayRunValidator
{
    private PayRunService $payRunService;
    private XeroDataFetcher $dataFetcher;
    private XeroMapper $mapper;
    private XeroRateResolver $rateResolver;
    private XeroLineClassifier $classifier;
    private array $validationReport = [];

    public function __construct(PayRunService $payRunService)
    {
        $this->payRunService = $payRunService;
        $this->dataFetcher = XeroDataFetcher::getInstance();
        $this->mapper = new XeroMapper();
        $this->rateResolver = new XeroRateResolver($this->dataFetcher, $this->mapper);
        $this->classifier = new XeroLineClassifier();
    }

    /**
     * Validate pay run and generate detailed preview
     */
    public function validatePayRun(int $localPayRunId, string $xeroCalendarId, bool $sendLeaveToXero = true): array
    {
        $this->validationReport = [
            'timestamp' => (new DateTime())->format('Y-m-d H:i:s'),
            'isValid' => true,
            'blockingIssues' => [],
            'warnings' => [],
            'summary' => [],
            'employeeValidation' => [],
            'previewData' => [],
            'mappingReport' => [],
            'readyToSend' => false
        ];

        try {
            // Step 1: Check configured mappings
            if (!$this->mapper->hasConfiguredMappings()) {
                $this->addBlockingIssue('MAPPINGS_MISSING', 'Configuration', 'No Xero mappings configured in settings. Please configure mappings first.');
                $this->validationReport['isValid'] = false;
                $this->validationReport['readyToSend'] = false;
                return $this->validationReport;
            }

            // Step 2: Configure data fetcher
            $this->dataFetcher->setFetchLeaveTypes($sendLeaveToXero);
            $this->dataFetcher->setFetchSuperFunds(true);

            // Step 3: Fetch ALL Xero data (ONCE!)
            $xeroData = $this->dataFetcher->fetchAllData();

            // Add fetch logs to validation report
            foreach ($this->dataFetcher->getLog() as $logEntry) {
                $this->addSuccess('DATA_FETCH', 'Data Fetch', $logEntry);
            }

            // Step 4: Build mappings
            $employeesMap = $this->mapper->buildEmployeesMap($xeroData['employees']);
            $earningsMap = $this->mapper->buildEarningsMap($xeroData['earningsRates']);
            $reimbursementMap = $this->mapper->buildReimbursementMap($xeroData['reimbursementTypes']);
            $leaveMap = $sendLeaveToXero ? $this->mapper->buildLeaveMap($xeroData['leaveTypes']) : [];

            $this->addSuccess('MAPPINGS', 'Mappings', count($employeesMap) . ' employees, ' . count($earningsMap) . ' earnings rates, ' . count($reimbursementMap) . ' reimbursement types mapped.');

            // Step 5: Validate Local Pay Run
            $localPayRun = $this->validateLocalPayRun($localPayRunId);

            if (!$localPayRun) {
                return $this->validationReport;
            }

            // Step 6: Validate Payroll Calendar
            $this->validatePayrollCalendar($xeroCalendarId);

            // Step 7: Generate mapping report
            $this->validationReport['mappingReport'] = $this->mapper->generateMappingReport($xeroData);

            if (!empty($this->validationReport['mappingReport']['earnings']['xeroItemsNotMapped'])) {
                $this->addWarning('UNMAPPED_EARNINGS', 'Unmapped Xero Earnings', count($this->validationReport['mappingReport']['earnings']['xeroItemsNotMapped']) . ' Xero earnings rate(s) are not mapped in your settings.');
            }

            // Step 8: Generate preview
            $this->generateAdvancedPreview($localPayRun, $xeroData, $employeesMap, $earningsMap, $reimbursementMap, $leaveMap, $sendLeaveToXero);

            // Step 9: Generate summary
            $this->generateValidationSummary();

        } catch (Exception $e) {
            $this->addBlockingIssue('SYSTEM_ERROR', 'System Error', $e->getMessage());
        }

        $this->validationReport['isValid'] = empty($this->validationReport['blockingIssues']);
        $this->validationReport['readyToSend'] = $this->validationReport['isValid'];

        return $this->validationReport;
    }

    /**
     * Validate local pay run data
     */
    private function validateLocalPayRun(int $localPayRunId): ?object
    {
        try {
            $localPayRun = $this->payRunService->getPayRunDetailsForXero($localPayRunId);

            if (!$localPayRun || empty($localPayRun->payslips)) {
                $this->addBlockingIssue('LOCAL_DATA', 'Local Pay Run Data', 'Pay run not found or contains no payslips.');
                return null;
            }

            $this->addSuccess('LOCAL_DATA', 'Local Pay Run Data', count($localPayRun->payslips) . ' payslip(s) found.');
            return $localPayRun;

        } catch (Exception $e) {
            $this->addBlockingIssue('LOCAL_DATA', 'Local Pay Run Data', 'Failed to fetch: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Validate payroll calendar
     */
    private function validatePayrollCalendar(string $xeroCalendarId): void
    {
        try {
            $payrollCalendar = $this->dataFetcher->getPayrollCalendar($xeroCalendarId);

            if (!$payrollCalendar) {
                $this->addBlockingIssue('XERO_CALENDAR', 'Payroll Calendar', 'Selected payroll calendar not found in Xero.');
                return;
            }

            $startDate = XeroSyncService::parseXeroDate($payrollCalendar->getStartDate());
            $paymentDate = XeroSyncService::parseXeroDate($payrollCalendar->getPaymentDate());
            $calendarType = $payrollCalendar->getCalendarType();

            $today = new DateTime();
            if ($paymentDate < $today->modify('-7 days')) {
                $this->addWarning('PAYMENT_DATE', 'Payment Date', 'Payment date (' . $paymentDate->format('Y-m-d') . ') is more than 7 days in the past.');
            }

            $this->addSuccess('XERO_CALENDAR', 'Payroll Calendar', "Calendar type: {$calendarType}, Payment date: " . $paymentDate->format('Y-m-d'));

        } catch (Exception $e) {
            $this->addBlockingIssue('XERO_CALENDAR', 'Payroll Calendar', 'Failed to validate: ' . $e->getMessage());
        }
    }

    /**
     * Generate advanced preview of what will be sent to Xero
     */
    private function generateAdvancedPreview(
        object $localPayRun,
        array $xeroData,
        array $employeesMap,
        array $earningsMap,
        array $reimbursementMap,
        array $leaveMap,
        bool $sendLeaveToXero
    ): void {
        // Build employee email map
        $xeroEmployeesByEmail = [];
        foreach ($xeroData['employees'] as $emp) {
            $xeroEmployeesByEmail[strtolower($emp->getEmail())] = $emp->getEmployeeID();
        }

        foreach ($localPayRun->payslips as $localPayslip) {
            $employeeEmail = strtolower($localPayslip->email);

            if (!isset($xeroEmployeesByEmail[$employeeEmail])) {
                $this->addBlockingIssue(
                    'EMPLOYEE_MISSING',
                    "Employee: " . trim($localPayslip->first_name . ' ' . $localPayslip->last_name),
                    "Not found in Xero with email: {$localPayslip->email}"
                );

                // Add to employee validation with error
                $this->validationReport['employeeValidation'][] = [
                    'employeeName' => trim($localPayslip->first_name . ' ' . $localPayslip->last_name),
                    'employeeEmail' => $employeeEmail,
                    'role' => $localPayslip->role,
                    'isValid' => false,
                    'issues' => ["❌ Employee not found in Xero (email: {$localPayslip->email})"],
                    'warnings' => [],
                    'lineValidation' => []
                ];

                continue;
            }

            $xeroEmployeeId = $xeroEmployeesByEmail[$employeeEmail];
            $xeroEmployeeDetails = $this->dataFetcher->getEmployeeDetails($xeroEmployeeId);

            if (!$xeroEmployeeDetails) {
                $this->addWarning(
                    'EMPLOYEE_DETAILS',
                    "Employee: " . trim($localPayslip->first_name . ' ' . $localPayslip->last_name),
                    "Could not fetch detailed employee information from Xero"
                );
                continue;
            }

            $preview = $this->generateEmployeePreview(
                $localPayslip,
                $xeroEmployeeDetails,
                $earningsMap,
                $reimbursementMap,
                $leaveMap,
                $sendLeaveToXero
            );

            $this->validationReport['employeeValidation'][] = $preview['validation'];
            $this->validationReport['previewData'][] = $preview['preview'];
        }
    }

    /**
     * Generate preview for a single employee
     */
    private function generateEmployeePreview(
        object $localPayslip,
        object $xeroEmployee,
        array $earningsMap,
        array $reimbursementMap,
        array $leaveMap,
        bool $sendLeaveToXero
    ): array {
        $employeeName = trim($localPayslip->first_name . ' ' . $localPayslip->last_name);
        $employeeEmail = strtolower($localPayslip->email);

        $validation = [
            'employeeName' => $employeeName,
            'employeeEmail' => $employeeEmail,
            'role' => $localPayslip->role,
            'isValid' => true,
            'issues' => [],
            'warnings' => [],
            'lineValidation' => []
        ];

        $preview = [
            'employeeName' => $employeeName,
            'employeeEmail' => $employeeEmail,
            'role' => $localPayslip->role,
            'earningsPreview' => [],
            'superPreview' => null,
            'reimbursementPreview' => [],
            'leavePreview' => []
        ];

        $payTemplate = $xeroEmployee->getPayTemplate();

        // Super preview
        $superPreview = $this->generateSuperPreview($localPayslip, $xeroEmployee, $validation);
        $preview['superPreview'] = $superPreview;

        // Line previews
        if (!empty($localPayslip->lines)) {
            foreach ($localPayslip->lines as $line) {
                $linePreview = $this->generateLinePreview(
                    $line,
                    $earningsMap,
                    $reimbursementMap,
                    $leaveMap,
                    $xeroEmployee,
                    $payTemplate,
                    $validation,
                    $localPayslip,
                    $sendLeaveToXero
                );

                // Categorize by type
                switch ($linePreview['type']) {
                    case 'earnings':
                        $preview['earningsPreview'][] = $linePreview;
                        break;
                    case 'reimbursement':
                        $preview['reimbursementPreview'][] = $linePreview;
                        break;
                    case 'leave':
                        $preview['leavePreview'][] = $linePreview;
                        break;
                }

                $validation['lineValidation'][] = $linePreview['validation'];

                if (!$linePreview['validation']['isValid']) {
                    $validation['isValid'] = false;
                }
            }
        }

        return ['validation' => $validation, 'preview' => $preview];
    }

    /**
     * Generate super preview
     */
    private function generateSuperPreview(object $localPayslip, object $xeroEmployee, array &$validation): ?array
    {
        $superMemberships = $xeroEmployee->getSuperMemberships();

        if ($localPayslip->role === 'DirectEmployee') {
            if (empty($superMemberships)) {
                $validation['issues'][] = "❌ No superannuation membership configured in Xero";
                $validation['isValid'] = false;
                $this->addBlockingIssue('SUPER_MISSING', "Employee: {$localPayslip->first_name} {$localPayslip->last_name}", "No superannuation membership found in Xero. DirectEmployees require super configuration.");
                return null;
            }

            $superMembership = $superMemberships[0];
            $superMembershipId = $superMembership->getSuperMembershipID();
            $superFundId = $superMembership->getSuperFundID();

            // Get super fund details (cached)
            $xeroData = $this->dataFetcher->fetchAllData();
            $superFundDetails = $xeroData['superFunds'][$superFundId] ?? null;
            $fundName = $superFundDetails['name'] ?? 'Unknown Fund';

            // Check if there's a manual super line in local data
            $manualSuperLine = null;
            if (!empty($localPayslip->lines)) {
                foreach ($localPayslip->lines as $line) {
                    if (str_contains(strtolower($line->line_description), 'superannuation')) {
                        $manualSuperLine = $line;
                        break;
                    }
                }
            }

            if ($manualSuperLine) {
                // FIXED AMOUNT SUPER
                return [
                    'type' => 'FIXEDAMOUNT',
                    'membershipId' => $superMembershipId,
                    'fundName' => $fundName,
                    'fundId' => $superFundId,
                    'contributionType' => 'SGC',
                    'amount' => (float)$manualSuperLine->amount,
                    'expenseAccountCode' => '478',
                    'liabilityAccountCode' => '826',
                    'dataSource' => 'Local System (Manual Entry)',
                    'description' => $manualSuperLine->line_description
                ];
            } else {
                // PERCENTAGE OF EARNINGS
                return [
                    'type' => 'PERCENTAGEOFEARNINGS',
                    'membershipId' => $superMembershipId,
                    'fundName' => $fundName,
                    'fundId' => $superFundId,
                    'contributionType' => 'SGC',
                    'calculationType' => 'PERCENTAGEOFEARNINGS',
                    'percentage' => 12.00,
                    'expenseAccountCode' => '478',
                    'liabilityAccountCode' => '826',
                    'dataSource' => 'Automatic (12% of earnings)'
                ];
            }
        }

        // SubEmployee with manual super
        if (!empty($localPayslip->lines)) {
            foreach ($localPayslip->lines as $line) {
                if (str_contains(strtolower($line->line_description), 'superannuation')) {
                    if (empty($superMemberships)) {
                        $validation['warnings'][] = "⚠️ Manual super line found but no super membership in Xero";
                        return null;
                    }

                    $superMembership = $superMemberships[0];
                    $superFundId = $superMembership->getSuperFundID();
                    $xeroData = $this->dataFetcher->fetchAllData();
                    $superFundDetails = $xeroData['superFunds'][$superFundId] ?? null;
                    $fundName = $superFundDetails['name'] ?? 'Unknown Fund';

                    return [
                        'type' => 'FIXEDAMOUNT',
                        'membershipId' => $superMembership->getSuperMembershipID(),
                        'fundName' => $fundName,
                        'fundId' => $superFundId,
                        'contributionType' => 'SGC',
                        'amount' => (float)$line->amount,
                        'expenseAccountCode' => '478',
                        'liabilityAccountCode' => '826',
                        'dataSource' => 'Local System (SubEmployee)',
                        'description' => $line->line_description
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Generate line preview
     */
    private function generateLinePreview(
        object $line,
        array $earningsMap,
        array $reimbursementMap,
        array $leaveMap,
        object $xeroEmployee,
        ?object $payTemplate,
        array &$validation,
        object $localPayslip,
        bool $sendLeaveToXero
    ): array {
        $lineDescription = $line->line_description ?? 'Unknown';
        $lineDescriptionLower = strtolower($lineDescription);
        $hours = isset($line->hours) ? (float)$line->hours : 0.0;
        $amount = isset($line->amount) ? (float)$line->amount : 0.0;
        $localRate = isset($line->rate_applied) ? (float)$line->rate_applied : 0.0;

        $linePreview = [
            'type' => 'earnings',
            'description' => $lineDescription,
            'localHours' => $hours,
            'localRate' => $localRate,
            'localAmount' => $amount,
            'xeroHours' => null,
            'xeroRate' => null,
            'xeroAmount' => null,
            'dataSource' => [],
            'rateMismatch' => false,
            'matchStatus' => 'unknown',
            'validation' => [
                'description' => $lineDescription,
                'hours' => $hours,
                'rate' => $localRate,
                'amount' => $amount,
                'isValid' => true,
                'issues' => [],
                'warnings' => []
            ]
        ];

        // ✅ Special handling for Public Holiday to skip validation
        if (str_contains($lineDescriptionLower, 'public holiday')) {
            $linePreview['type'] = 'leave';
            $linePreview['matchStatus'] = 'skipped';
            $linePreview['validation']['warnings'][] = "✅ Public Holiday (display only, will not be sent to Xero)";
            $linePreview['validation']['isValid'] = true; // Mark as valid
            return $linePreview;
        }

        // Skip zero-value lines
        if ($hours == 0 && $amount == 0) {
            $linePreview['validation']['warnings'][] = "⚠️ Zero-value line (will be skipped)";
            $linePreview['matchStatus'] = 'skipped';
            return $linePreview;
        }

        // Detect line type
        $lineType = $this->classifier->detectLineType($lineDescription);
        $linePreview['type'] = $lineType;

        // Handle each type
        switch ($lineType) {
            case 'super':
                $linePreview['matchStatus'] = 'matched';
                $linePreview['xeroAmount'] = $amount;
                $linePreview['validation']['warnings'][] = "✅ Superannuation line (will be processed separately)";
                return $linePreview;

            case 'leave':
                if (!$sendLeaveToXero) {
                    $linePreview['validation']['warnings'][] = "⏩ Leave line (will be skipped as leave sending is disabled)";
                    $linePreview['matchStatus'] = 'skipped';
                } else {
                    $leaveType = $this->classifier->detectLeaveType($lineDescription);
                    if ($leaveType && isset($leaveMap[$leaveType])) {
                        $leaveTypeId = $leaveMap[$leaveType];

                        // ✅ CHECK IF EMPLOYEE HAS THIS LEAVE TYPE CONFIGURED
                        $leaveBalances = $xeroEmployee->getLeaveBalances();
                        $hasLeaveBalance = false;

                        if (empty($leaveBalances)) {
                            $linePreview['matchStatus'] = 'error';
                            $linePreview['validation']['issues'][] = "❌ Employee has no leave balances configured in Xero";
                            $linePreview['validation']['isValid'] = false;
                            $validation['isValid'] = false;
                        } else {
                            foreach ($leaveBalances as $balance) {
                                if ($balance->getLeaveTypeID() === $leaveTypeId) {
                                    $hasLeaveBalance = true;
                                    break;
                                }
                            }

                            if ($hasLeaveBalance) {
                                $linePreview['matchStatus'] = 'matched';
                                $linePreview['xeroTypeId'] = $leaveTypeId;
                                $linePreview['xeroHours'] = $hours;
                                $linePreview['validation']['warnings'][] = "✅ Leave type '{$leaveType}' configured for employee";
                            } else {
                                $linePreview['matchStatus'] = 'error';
                                $linePreview['validation']['issues'][] = "❌ Leave type '{$leaveType}' not configured in employee's Xero profile";
                                $linePreview['validation']['isValid'] = false;
                                $validation['isValid'] = false;
                            }
                        }
                    } else {
                        $linePreview['matchStatus'] = 'not_matched';
                        $linePreview['validation']['issues'][] = "❌ Leave type not mapped in Xero";
                        $linePreview['validation']['isValid'] = false;
                    }
                }
                return $linePreview;

            case 'reimbursement':
                $reimbursementType = $this->classifier->detectReimbursementType($lineDescription);
                if ($reimbursementType && isset($reimbursementMap[$reimbursementType])) {
                    $linePreview['matchStatus'] = 'matched';
                    $linePreview['xeroTypeId'] = $reimbursementMap[$reimbursementType];
                    $linePreview['xeroAmount'] = $amount;
                    $linePreview['dataSource'][] = "Mapped to Xero reimbursement: {$reimbursementType}";
                    $linePreview['validation']['warnings'][] = "✅ Reimbursement type '{$reimbursementType}' mapped";
                } elseif ($reimbursementType) {
                    $linePreview['matchStatus'] = 'not_matched';
                    $linePreview['validation']['issues'][] = "❌ Reimbursement type '{$reimbursementType}' not found in Xero";
                    $linePreview['validation']['isValid'] = false;
                }
                return $linePreview;

            case 'earnings':
                return $this->generateEarningsLinePreview(
                    $line,
                    $linePreview,
                    $earningsMap,
                    $xeroEmployee,
                    $payTemplate,
                    $validation
                );
        }

        return $linePreview;
    }

    /**
     * Generate earnings line preview
     */
    private function generateEarningsLinePreview(
        object $line,
        array $linePreview,
        array $earningsMap,
        object $xeroEmployee,
        ?object $payTemplate,
        array &$validation
    ): array {
        $rateName = $this->classifier->detectRateName($line->line_description ?? '');

        if ($rateName === null) {
            $linePreview['validation']['issues'][] = "❌ Could not determine earnings rate type";
            $linePreview['validation']['isValid'] = false;
            $linePreview['matchStatus'] = 'not_matched';
            return $linePreview;
        }

        if (!isset($earningsMap[$rateName])) {
            $linePreview['validation']['issues'][] = "❌ Earnings rate '{$rateName}' not mapped in settings";
            $linePreview['validation']['isValid'] = false;
            $linePreview['matchStatus'] = 'not_matched';
            return $linePreview;
        }

        $earningsRateId = $earningsMap[$rateName];
        $linePreview['xeroRateId'] = $earningsRateId;
        $linePreview['rateName'] = $rateName;
        $linePreview['matchStatus'] = 'matched';

        // Resolve rate
        $rateResolution = $this->rateResolver->resolveRate(
            $rateName,
            $earningsRateId,
            $xeroEmployee,
            $payTemplate,
            $line,
            $linePreview['localRate']
        );

        $linePreview['xeroRate'] = $rateResolution['rate'];
        $linePreview['xeroHours'] = $linePreview['localHours'];
        $linePreview['dataSource'] = $rateResolution['sources'];
        $linePreview['rateSource'] = $rateResolution['primarySource'];

        // Calculate what will be sent to Xero
        if ($linePreview['localHours'] > 0 && $rateResolution['rate'] > 0) {
            $linePreview['xeroAmount'] = round($linePreview['localHours'] * $rateResolution['rate'], 2);
        } elseif ($linePreview['localAmount'] > 0) {
            $linePreview['xeroAmount'] = $linePreview['localAmount'];
        }

        // Check for rate mismatch
        if ($linePreview['localRate'] > 0 && $rateResolution['rate'] > 0) {
            $difference = abs($linePreview['localRate'] - $rateResolution['rate']);
            if ($difference > 0.01) {
                $linePreview['rateMismatch'] = true;
                $linePreview['validation']['warnings'][] = "⚠️ Rate difference: Local ($" . number_format($linePreview['localRate'], 2) . ") vs Xero ($" . number_format($rateResolution['rate'],  2) . ") = $" . number_format($difference, 2);
            }
        }

        // Special handling for Site Allowance 1 (we send the rate)
        if ($rateName === 'Site Allowance 1') {
            if ($linePreview['localRate'] > 0) {
                $linePreview['xeroRate'] = $linePreview['localRate'];
                $linePreview['dataSource'][] = "Using local rate: $" . number_format($linePreview['localRate'], 2);
                $linePreview['validation']['warnings'][] = "✅ Site Allowance 1 will use your provided rate: $" . number_format($linePreview['localRate'], 2);
            } else {
                $linePreview['validation']['issues'][] = "❌ Site Allowance 1 requires a rate to be configured";
                $linePreview['validation']['isValid'] = false;
                $linePreview['matchStatus'] = 'error';
            }
        }

        // Special handling for multiplier rates
        if ($this->rateResolver->isMultiplierRate($rateName)) {
            $linePreview['isMultiplier'] = true;
            $linePreview['validation']['warnings'][] = "✅ Multiplier rate - Xero will calculate based on ordinary rate";
            $linePreview['dataSource'][] = "Multiplier rate - Xero calculates automatically";
        }

        // Special handling for Daily Travel Allowance
        if ($this->rateResolver->allowsSendWithoutRate($rateName)) {
            if ($rateResolution['rate'] > 0) {
                $linePreview['validation']['warnings'][] = "✅ Daily Travel Allowance will use Xero's rate: $" . number_format($rateResolution['rate'], 2);
            } else {
                $linePreview['validation']['warnings'][] = "⚠️ Daily Travel Allowance has no rate - will be sent without rate for Xero to calculate";
            }
        }

        // Validation for allowances requiring explicit rates
        if ($this->rateResolver->requiresExplicitRate($rateName)) {
            if ($rateResolution['rate'] <= 0 && $linePreview['localRate'] <= 0) {
                $linePreview['validation']['issues'][] = "❌ No rate found for '{$rateName}' - configure in Xero Pay Items or employee pay template";
                $linePreview['validation']['isValid'] = false;
            }
        }

        return $linePreview;
    }

    /**
     * Generate validation summary
     */
    private function generateValidationSummary(): void
    {
        $totalEmployees = count($this->validationReport['employeeValidation']);
        $validEmployees = count(array_filter($this->validationReport['employeeValidation'], fn($e) => $e['isValid']));
        $invalidEmployees = $totalEmployees - $validEmployees;

        $this->validationReport['summary'] = [
            'totalEmployees' => $totalEmployees,
            'validEmployees' => $validEmployees,
            'invalidEmployees' => $invalidEmployees,
            'totalBlockingIssues' => count($this->validationReport['blockingIssues']),
            'totalWarnings' => count($this->validationReport['warnings']),
        ];
    }

    /**
     * Add blocking issue
     */
    private function addBlockingIssue(string $code, string $category, string $message): void
    {
        $this->validationReport['blockingIssues'][] = [
            'code' => $code,
            'category' => $category,
            'message' => $message,
            'severity' => 'CRITICAL'
        ];
    }

    /**
     * Add warning
     */
    private function addWarning(string $code, string $category, string $message): void
    {
        $this->validationReport['warnings'][] = [
            'code' => $code,
            'category' => $category,
            'message' => $message,
            'severity' => 'WARNING'
        ];
    }

    /**
     * Add success message
     */
    private function addSuccess(string $code, string $category, string $message): void
    {
        if (!isset($this->validationReport['successes'])) {
            $this->validationReport['successes'] = [];
        }
        $this->validationReport['successes'][] = [
            'code' => $code,
            'category' => $category,
            'message' => $message
        ];
    }
}