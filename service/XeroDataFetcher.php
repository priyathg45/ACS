<?php
// services/XeroDataFetcher.php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../xeroAPI/TokenStorage.php';
require_once __DIR__ . '/../xeroAPI/TokenRefresh.php';

use Dotenv\Dotenv;
use XeroAPI\XeroPHP\ApiException;
use XeroAPI\XeroPHP\Api\PayrollAuApi;
use XeroAPI\XeroPHP\Configuration;

/**
 * Singleton service for fetching and caching Xero data
 * Reduces API calls by caching all frequently accessed data
 */
class XeroDataFetcher
{
    private static ?XeroDataFetcher $instance = null;
    private PayrollAuApi $xeroApi;
    private string $xeroTenantId;

    // Cached data
    private ?array $employees = null;
    private ?array $earningsRates = null;
    private ?array $leaveTypes = null;
    private ?array $reimbursementTypes = null;
    private ?array $superFunds = null;
    private array $employeeDetailsCache = [];
    private array $payrollCalendarsCache = [];

    // Feature flags (controlled by caller)
    private bool $fetchLeaveTypes = false;
    private bool $fetchSuperFunds = true;

    // Logging
    private array $log = [];

    // Cache timestamp
    private ?int $cacheTimestamp = null;
    private int $cacheExpirySeconds = 3600; // 1 hour cache

    private function __construct()
    {
        $this->initializeXeroApi();
    }

    /**
     * Get singleton instance
     */
    public static function getInstance(): XeroDataFetcher
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize Xero API connection
     */
    private function initializeXeroApi(): void
    {
        try {
            $dotenv = Dotenv::createImmutable(__DIR__ . '/../');
            $dotenv->load();

            $store = new TokenStorage();
            $refresh = new TokenRefresh();
            $accessToken = $refresh->checkToken($store->get(null, 'access_token'), $store->get(null, 'refresh_token'));
            $this->xeroTenantId = $store->get(null, 'xero_tenant_id');

            if (!$accessToken || !$this->xeroTenantId) {
                throw new Exception("Not connected to Xero. Please re-authenticate.");
            }

            $config = Configuration::getDefaultConfiguration()->setAccessToken($accessToken);
            $this->xeroApi = new PayrollAuApi(new GuzzleHttp\Client(), $config);

            $this->log[] = "✅ Successfully connected to Xero.";
        } catch (Exception $e) {
            $this->log[] = "❌ Failed to connect to Xero: " . $e->getMessage();
            throw $e;
        }
    }

    /**
     * Set whether to fetch leave types (skip if disabled)
     */
    public function setFetchLeaveTypes(bool $fetch): void
    {
        $this->fetchLeaveTypes = $fetch;
    }

    /**
     * Set whether to fetch super funds
     */
    public function setFetchSuperFunds(bool $fetch): void
    {
        $this->fetchSuperFunds = $fetch;
    }

    /**
     * Set cache expiry time in seconds
     */
    public function setCacheExpiry(int $seconds): void
    {
        $this->cacheExpirySeconds = $seconds;
    }

    /**
     * Get Xero API instance
     */
    public function getXeroApi(): PayrollAuApi
    {
        return $this->xeroApi;
    }

    /**
     * Get Xero Tenant ID
     */
    public function getXeroTenantId(): string
    {
        return $this->xeroTenantId;
    }

    /**
     * Fetch all Xero data with intelligent caching
     */
    public function fetchAllData(bool $forceRefresh = false): array
    {
        if (!$forceRefresh && $this->isCacheValid()) {
            $this->log[] = "✅ Using cached Xero data (cached at " . date('Y-m-d H:i:s', $this->cacheTimestamp) . ")";
            return $this->getCachedData();
        }

        $this->log = [];
        $this->log[] = "🔄 Fetching fresh Xero data...";

        try {
            // Fetch employees (always needed)
            $this->employees = $this->fetchEmployees();

            // Fetch pay items in one call
            $this->log[] = "🔄 Fetching pay items...";
            $payItems = $this->xeroApi->getPayItems($this->xeroTenantId)->getPayItems();

            $this->earningsRates = $payItems->getEarningsRates();
            $this->reimbursementTypes = $payItems->getReimbursementTypes();

            // Conditionally fetch leave types
            if ($this->fetchLeaveTypes) {
                $this->leaveTypes = $payItems->getLeaveTypes();
                $this->log[] = "✅ Fetched " . count($this->leaveTypes) . " leave types";
            } else {
                $this->leaveTypes = [];
                $this->log[] = "⏩ Skipped fetching leave types (disabled)";
            }

            $this->log[] = "✅ Fetched " . count($this->employees) . " active employees";
            $this->log[] = "✅ Fetched " . count($this->earningsRates) . " earnings rates";
            $this->log[] = "✅ Fetched " . count($this->reimbursementTypes) . " reimbursement types";

            // Conditionally fetch super funds
            if ($this->fetchSuperFunds) {
                $this->superFunds = $this->fetchSuperFunds();
                $this->log[] = "✅ Fetched " . count($this->superFunds) . " super funds";
            } else {
                $this->superFunds = [];
                $this->log[] = "⏩ Skipped fetching super funds (disabled)";
            }

            // Update cache timestamp
            $this->cacheTimestamp = time();

        } catch (ApiException $e) {
            $this->log[] = "❌ Failed to fetch Xero data: " . $this->getDetailedErrorMessage($e);
            throw $e;
        } catch (Exception $e) {
            $this->log[] = "❌ Unexpected error: " . $e->getMessage();
            throw $e;
        }

        return $this->getCachedData();
    }

    /**
     * Fetch employees from Xero
     */
    private function fetchEmployees(): array
    {
        $this->log[] = "🔄 Fetching active employees...";
        $employees = $this->xeroApi->getEmployees($this->xeroTenantId, null, 'Status=="ACTIVE"')->getEmployees();

        if (empty($employees)) {
            throw new Exception("No 'Active' employees found in your Xero account.");
        }

        return $employees;
    }

    /**
     * Get detailed employee information (cached)
     */
    public function getEmployeeDetails(string $employeeId, bool $forceRefresh = false): ?object
    {
        if (!$forceRefresh && isset($this->employeeDetailsCache[$employeeId])) {
            return $this->employeeDetailsCache[$employeeId];
        }

        try {
            $detailedEmp = $this->xeroApi->getEmployee($this->xeroTenantId, $employeeId)->getEmployees()[0];
            $this->employeeDetailsCache[$employeeId] = $detailedEmp;
            return $detailedEmp;
        } catch (ApiException $e) {
            $this->log[] = "⚠️ Failed to fetch details for employee: " . $employeeId;
            return null;
        }
    }

    /**
     * Fetch super funds (only unique ones from active employees)
     */
    private function fetchSuperFunds(): array
    {
        $funds = [];
        $fetchedFundIds = [];

        $this->log[] = "🔄 Fetching super funds...";

        // Get all unique super fund IDs from cached employees
        foreach ($this->employees as $emp) {
            $empDetails = $this->getEmployeeDetails($emp->getEmployeeID());
            if (!$empDetails) continue;

            $superMemberships = $empDetails->getSuperMemberships();
            if (empty($superMemberships)) continue;

            foreach ($superMemberships as $membership) {
                $fundId = $membership->getSuperFundID();
                if (!$fundId || in_array($fundId, $fetchedFundIds)) continue;

                try {
                    $fund = $this->xeroApi->getSuperFund($this->xeroTenantId, $fundId)->getSuperFunds()[0];

                    // Build fund data with only available methods
                    $fundData = [
                        'id' => $fundId,
                        'name' => $fund->getName(),
                        'abn' => $fund->getABN()
                    ];

                    // Add optional fields if they exist
                    if (method_exists($fund, 'getUSI')) {
                        $fundData['usi'] = $fund->getUSI();
                    }

                    if (method_exists($fund, 'getBSB')) {
                        $fundData['bsb'] = $fund->getBSB();
                    }

                    if (method_exists($fund, 'getAccountNumber')) {
                        $fundData['accountNumber'] = $fund->getAccountNumber();
                    }

                    if (method_exists($fund, 'getAccountName')) {
                        $fundData['accountName'] = $fund->getAccountName();
                    }

                    if (method_exists($fund, 'getElectronicServiceAddress')) {
                        $fundData['electronicServiceAddress'] = $fund->getElectronicServiceAddress();
                    }

                    $funds[$fundId] = $fundData;
                    $fetchedFundIds[] = $fundId;

                } catch (Exception $e) {
                    $this->log[] = "⚠️ Could not fetch super fund: " . $fundId . " - " . $e->getMessage();
                }
            }
        }

        return $funds;
    }

    /**
     * Get payroll calendar details (cached)
     */
    public function getPayrollCalendar(string $calendarId, bool $forceRefresh = false): ?object
    {
        if (!$forceRefresh && isset($this->payrollCalendarsCache[$calendarId])) {
            return $this->payrollCalendarsCache[$calendarId];
        }

        try {
            $calendar = $this->xeroApi->getPayrollCalendar($this->xeroTenantId, $calendarId)->getPayrollCalendars()[0] ?? null;
            if ($calendar) {
                $this->payrollCalendarsCache[$calendarId] = $calendar;
            }
            return $calendar;
        } catch (ApiException $e) {
            $this->log[] = "⚠️ Failed to fetch payroll calendar: " . $calendarId;
            return null;
        }
    }

    /**
     * Get all payroll calendars
     */
    public function getAllPayrollCalendars(): array
    {
        try {
            return $this->xeroApi->getPayrollCalendars($this->xeroTenantId)->getPayrollCalendars();
        } catch (ApiException $e) {
            $this->log[] = "⚠️ Failed to fetch payroll calendars: " . $e->getMessage();
            return [];
        }
    }

    /**
     * Check if cache is still valid
     */
    private function isCacheValid(): bool
    {
        if ($this->cacheTimestamp === null) {
            return false;
        }

        $cacheAge = time() - $this->cacheTimestamp;
        return $cacheAge < $this->cacheExpirySeconds &&
            $this->employees !== null &&
            $this->earningsRates !== null;
    }

    /**
     * Get all cached data
     */
    private function getCachedData(): array
    {
        return [
            'employees' => $this->employees,
            'earningsRates' => $this->earningsRates,
            'leaveTypes' => $this->leaveTypes,
            'reimbursementTypes' => $this->reimbursementTypes,
            'superFunds' => $this->superFunds,
            'cacheTimestamp' => $this->cacheTimestamp,
            'log' => $this->log
        ];
    }

    /**
     * Clear all cached data
     */
    public function clearCache(): void
    {
        $this->employees = null;
        $this->earningsRates = null;
        $this->leaveTypes = null;
        $this->reimbursementTypes = null;
        $this->superFunds = null;
        $this->employeeDetailsCache = [];
        $this->payrollCalendarsCache = [];
        $this->cacheTimestamp = null;
        $this->log[] = "🗑️ Cache cleared";
    }

    /**
     * Get execution log
     */
    public function getLog(): array
    {
        return $this->log;
    }

    /**
     * Get detailed error message from ApiException
     */
    private function getDetailedErrorMessage(ApiException $e): string
    {
        $responseBody = $e->getResponseBody();
        $decodedBody = json_decode($responseBody);
        if ($decodedBody && (isset($decodedBody->Message) || isset($decodedBody->Detail))) {
            return $decodedBody->Message ?? $decodedBody->Detail;
        }
        return $e->getMessage();
    }
}