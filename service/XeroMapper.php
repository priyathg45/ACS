<?php
// services/XeroMapper.php

require_once __DIR__ . '/SettingsService.php';

/**
 * Service for mapping local system data to Xero items
 * Handles earnings rates, leave types, reimbursements, and employees
 */
class XeroMapper
{
    private array $configuredMappings;
    private SettingsService $settingsService;

    // Cached mappings
    private ?array $employeesMap = null;
    private ?array $earningsMap = null;
    private ?array $leaveMap = null;
    private ?array $reimbursementMap = null;

    // Detailed cache for additional data
    private array $earningsDetailsCache = [];

    public function __construct()
    {
        $this->settingsService = new SettingsService();
        $this->loadConfiguredMappings();
    }

    /**
     * Load mappings from settings
     */
    private function loadConfiguredMappings(): void
    {
        try {
            $settings = $this->settingsService->getSettings('xero_mapping');
            if ($settings && $settings->getValues() && isset($settings->getValues()['mappings'])) {
                $this->configuredMappings = $settings->getValues()['mappings'];
            } else {
                $this->configuredMappings = [];
            }
        } catch (Exception $e) {
            error_log("XeroMapper: Error loading configured mappings - " . $e->getMessage());
            $this->configuredMappings = [];
        }
    }

    /**
     * Build employee email to ID mapping
     */
    public function buildEmployeesMap(array $xeroEmployees): array
    {
        if ($this->employeesMap !== null) {
            return $this->employeesMap;
        }

        $this->employeesMap = array_reduce($xeroEmployees, function($carry, $emp) {
            $carry[strtolower($emp->getEmail())] = $emp->getEmployeeID();
            return $carry;
        }, []);

        return $this->employeesMap;
    }

    /**
     * Build earnings rate mapping (local name => Xero ID)
     */
    public function buildEarningsMap(array $xeroEarningsRates): array
    {
        if ($this->earningsMap !== null) {
            return $this->earningsMap;
        }

        $map = [];

        foreach ($xeroEarningsRates as $rate) {
            $xeroName = $rate->getName();

            // Cache detailed information
            $this->earningsDetailsCache[$rate->getEarningsRateID()] = [
                'id' => $rate->getEarningsRateID(),
                'name' => $xeroName,
                'accountCode' => $rate->getAccountCode(),
                'typeOfUnits' => $rate->getTypeOfUnits(),
                'rateType' => $rate->getRateType(),
                'ratePerUnit' => $rate->getRatePerUnit(),
                'multiplier' => $rate->getMultiplier()
            ];

            if (!isset($this->configuredMappings[$xeroName])) {
                continue;
            }

            $localNames = is_array($this->configuredMappings[$xeroName])
                ? $this->configuredMappings[$xeroName]
                : [$this->configuredMappings[$xeroName]];

            foreach ($localNames as $localName) {
                $map[$localName] = $rate->getEarningsRateID();
            }
        }

        $this->earningsMap = $map;
        return $map;
    }

    /**
     * Build leave type mapping (local name => Xero ID)
     */
    public function buildLeaveMap(array $xeroLeaveTypes): array
    {
        if ($this->leaveMap !== null) {
            return $this->leaveMap;
        }

        $map = [];

        // ADD THIS DEBUG LOGGING
        error_log("=== DEBUG: Building Leave Map ===");
        error_log("Configured Mappings: " . json_encode($this->configuredMappings));

        foreach ($xeroLeaveTypes as $leave) {
            $xeroName = $leave->getName();

            // ADD THIS DEBUG LOGGING
            error_log("Xero Leave Type Name: " . $xeroName);

            if (!isset($this->configuredMappings[$xeroName])) {
                error_log("  ❌ Not found in configured mappings");
                continue;
            }

            error_log("  ✅ Found in configured mappings");

            $localNames = is_array($this->configuredMappings[$xeroName])
                ? $this->configuredMappings[$xeroName]
                : [$this->configuredMappings[$xeroName]];

            foreach ($localNames as $localName) {
                $map[$localName] = $leave->getLeaveTypeID();
                error_log("    Mapped: $localName => " . $leave->getLeaveTypeID());
            }
        }

        error_log("Final Leave Map: " . json_encode($map));
        error_log("=== END DEBUG ===");

        $this->leaveMap = $map;
        return $map;
    }

    /**
     * Build reimbursement type mapping (local name => Xero ID)
     */
    public function buildReimbursementMap(array $xeroReimbursementTypes): array
    {
        if ($this->reimbursementMap !== null) {
            return $this->reimbursementMap;
        }

        $map = [];

        foreach ($xeroReimbursementTypes as $reimb) {
            $xeroName = $reimb->getName();

            if (!isset($this->configuredMappings[$xeroName])) {
                continue;
            }

            $localNames = is_array($this->configuredMappings[$xeroName])
                ? $this->configuredMappings[$xeroName]
                : [$this->configuredMappings[$xeroName]];

            foreach ($localNames as $localName) {
                $map[$localName] = $reimb->getReimbursementTypeID();
            }
        }

        $this->reimbursementMap = $map;
        return $map;
    }

    /**
     * Get detailed earnings rate information
     */
    public function getEarningsDetails(string $earningsRateId): ?array
    {
        return $this->earningsDetailsCache[$earningsRateId] ?? null;
    }

    /**
     * Check if any mappings are configured
     */
    public function hasConfiguredMappings(): bool
    {
        return !empty($this->configuredMappings);
    }

    /**
     * Get all configured mappings
     */
    public function getConfiguredMappings(): array
    {
        return $this->configuredMappings;
    }

    /**
     * Generate detailed mapping report
     */
    public function generateMappingReport(array $xeroData): array
    {
        $report = [
            'configuredMappings' => count($this->configuredMappings),
            'earnings' => [
                'matched' => [],
                'xeroItemsNotMapped' => []
            ],
            'leave' => [
                'matched' => [],
                'xeroItemsNotMapped' => []
            ],
            'reimbursement' => [
                'matched' => [],
                'xeroItemsNotMapped' => []
            ]
        ];

        $mappedXeroEarnings = [];
        $mappedXeroLeave = [];
        $mappedXeroReimbursement = [];

        // Check earnings mappings
        foreach ($xeroData['earningsRates'] as $rate) {
            $xeroName = $rate->getName();
            if (isset($this->configuredMappings[$xeroName])) {
                $localNames = is_array($this->configuredMappings[$xeroName])
                    ? $this->configuredMappings[$xeroName]
                    : [$this->configuredMappings[$xeroName]];

                $report['earnings']['matched'][] = [
                    'xeroName' => $xeroName,
                    'localNames' => $localNames,
                    'ratePerUnit' => $rate->getRatePerUnit(),
                    'multiplier' => $rate->getMultiplier(),
                    'accountCode' => $rate->getAccountCode()
                ];
                $mappedXeroEarnings[] = $xeroName;
            }
        }

        // Check leave mappings (only if fetched)
        if (!empty($xeroData['leaveTypes'])) {
            foreach ($xeroData['leaveTypes'] as $leave) {
                $xeroName = $leave->getName();
                if (isset($this->configuredMappings[$xeroName])) {
                    $localNames = is_array($this->configuredMappings[$xeroName])
                        ? $this->configuredMappings[$xeroName]
                        : [$this->configuredMappings[$xeroName]];

                    $report['leave']['matched'][] = [
                        'xeroName' => $xeroName,
                        'localNames' => $localNames
                    ];
                    $mappedXeroLeave[] = $xeroName;
                }
            }
        }

        // Check reimbursement mappings
        foreach ($xeroData['reimbursementTypes'] as $reimb) {
            $xeroName = $reimb->getName();
            if (isset($this->configuredMappings[$xeroName])) {
                $localNames = is_array($this->configuredMappings[$xeroName])
                    ? $this->configuredMappings[$xeroName]
                    : [$this->configuredMappings[$xeroName]];

                $report['reimbursement']['matched'][] = [
                    'xeroName' => $xeroName,
                    'localNames' => $localNames
                ];
                $mappedXeroReimbursement[] = $xeroName;
            }
        }

        // Find unmapped Xero items
        foreach ($xeroData['earningsRates'] as $rate) {
            if (!in_array($rate->getName(), $mappedXeroEarnings)) {
                $report['earnings']['xeroItemsNotMapped'][] = [
                    'xeroName' => $rate->getName(),
                    'ratePerUnit' => $rate->getRatePerUnit(),
                    'multiplier' => $rate->getMultiplier(),
                    'accountCode' => $rate->getAccountCode()
                ];
            }
        }

        if (!empty($xeroData['leaveTypes'])) {
            foreach ($xeroData['leaveTypes'] as $leave) {
                if (!in_array($leave->getName(), $mappedXeroLeave)) {
                    $report['leave']['xeroItemsNotMapped'][] = $leave->getName();
                }
            }
        }

        foreach ($xeroData['reimbursementTypes'] as $reimb) {
            if (!in_array($reimb->getName(), $mappedXeroReimbursement)) {
                $report['reimbursement']['xeroItemsNotMapped'][] = $reimb->getName();
            }
        }

        return $report;
    }

    /**
     * Clear all cached mappings
     */
    public function clearCache(): void
    {
        $this->employeesMap = null;
        $this->earningsMap = null;
        $this->leaveMap = null;
        $this->reimbursementMap = null;
        $this->earningsDetailsCache = [];
    }
}