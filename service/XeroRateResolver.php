<?php
class XeroRateResolver
{
    private XeroDataFetcher $dataFetcher;
    private XeroMapper $mapper;

    public function __construct(XeroDataFetcher $dataFetcher, XeroMapper $mapper)
    {
        $this->dataFetcher = $dataFetcher;
        $this->mapper = $mapper;
    }

    /**
     * Resolve rate from multiple sources with priority
     */
    public function resolveRate(
        string $rateName,
        string $earningsRateId,
        object $xeroEmployee,
        ?object $payTemplate,
        object $line,
        float $localRate
    ): array {
        $sources = [];
        $candidates = [];

        if (str_contains(strtolower($rateName), 'shift allowance')) {
            $baseRate = 0.0;


            if ($payTemplate) {
                $ordinaryEarningsRateID = method_exists($xeroEmployee, 'getOrdinaryEarningsRateID')
                    ? $xeroEmployee->getOrdinaryEarningsRateID()
                    : null;

                if ($ordinaryEarningsRateID) {
                    foreach ($payTemplate->getEarningsLines() as $templateLine) {
                        if ($templateLine->getEarningsRateID() === $ordinaryEarningsRateID) {
                            $baseRate = (float)$templateLine->getRatePerUnit();
                            $sources[] = "Base Rate found in Pay Template: $" . number_format($baseRate, 2);
                            break;
                        }
                    }
                }
            }

            // 2. Fallback: Try 'OrdinaryEarningsRate' property directly
            if ($baseRate <= 0 && method_exists($xeroEmployee, 'getOrdinaryEarningsRate')) {
                $baseRate = (float)$xeroEmployee->getOrdinaryEarningsRate();
                if ($baseRate > 0) {
                    $sources[] = "Base Rate from Employee Profile: $" . number_format($baseRate, 2);
                }
            }

            // 3. Calculate the allowance rate
            if ($baseRate > 0) {
                $multiplier = 0.0;
                if (str_contains($rateName, '30%')) $multiplier = 0.30;
                if (str_contains($rateName, '50%')) $multiplier = 0.50;
                if (str_contains($rateName, '100%')) $multiplier = 1.00;

                if ($multiplier > 0) {
                    $calculatedRate = $baseRate * $multiplier;
                    return [
                        'rate' => $calculatedRate,
                        'sources' => array_merge(["Calculated Shift Allowance ({$multiplier}x)"], $sources),
                        'primarySource' => "Calculated: $" . number_format($baseRate, 2) . " * {$multiplier}",
                        'allCandidates' => [$calculatedRate]
                    ];
                }
            }
        }



        // Priority 1: Xero Pay Template (highest priority for standard items)
        if ($payTemplate) {
            $templateEarnings = $payTemplate->getEarningsLines();
            if ($templateEarnings) {
                foreach ($templateEarnings as $earning) {
                    if ($earning->getEarningsRateID() === $earningsRateId) {
                        $templateRate = $earning->getRatePerUnit();
                        if ($templateRate !== null && (float)$templateRate > 0) {
                            $candidates[] = (float)$templateRate;
                            $sources[] = "Xero Pay Template: $" . number_format((float)$templateRate, 2);
                        }
                    }
                }
            }
        }

        // Priority 2: Xero Earnings Rate Default
        $earningsDetails = $this->mapper->getEarningsDetails($earningsRateId);
        if ($earningsDetails && isset($earningsDetails['ratePerUnit']) && (float)$earningsDetails['ratePerUnit'] > 0) {
            $candidates[] = (float)$earningsDetails['ratePerUnit'];
            $sources[] = "Xero Pay Item Default: $" . number_format((float)$earningsDetails['ratePerUnit'], 2);
        }

        // Priority 3: Local Rate (from your system)
        if ($localRate > 0) {
            $candidates[] = $localRate;
            $sources[] = "Local System: $" . number_format($localRate, 2);
        }

        // Priority 4: Employee Ordinary Rate (for regular hours only)
        if ($rateName === 'Regular Hours') {
            $ordinaryRate = method_exists($xeroEmployee, 'getOrdinaryEarningsRate')
                ? $xeroEmployee->getOrdinaryEarningsRate()
                : null;
            if ($ordinaryRate !== null && (float)$ordinaryRate > 0) {
                $candidates[] = (float)$ordinaryRate;
                $sources[] = "Employee Ordinary Rate: $" . number_format((float)$ordinaryRate, 2);
            }
        }

        $finalRate = !empty($candidates) ? $candidates[0] : 0.0;
        $primarySource = !empty($sources) ? $sources[0] : 'No rate found';

        return [
            'rate' => $finalRate,
            'sources' => $sources,
            'primarySource' => $primarySource,
            'allCandidates' => $candidates
        ];
    }

    /**
     * Check if rate is a multiplier-based rate (Xero calculates automatically)
     * NOTE: Shift Allowances are REMOVED from here so we calculate them manually
     */
    public function isMultiplierRate(string $rateName): bool
    {
        return in_array($rateName, [
            'Overtime 1.5x',
            'Overtime 2.0x'
            // 'Shift Allowance 30%', // Removed: Calculated manually now
            // 'Shift Allowance 50%', // Removed: Calculated manually now
            // 'Shift Allowance 100%' // Removed: Calculated manually now
        ]);
    }

    /**
     * Check if rate allows sending without explicit rate (Xero will use configured rate)
     */
    public function allowsSendWithoutRate(string $rateName): bool
    {
        return $rateName === 'Daily Travel Allowance';
    }

    /**
     * Check if rate requires explicit configuration
     */
    public function requiresExplicitRate(string $rateName): bool
    {
        return in_array($rateName, [
            'Site Allowance 1',
            'Meal Allowance'
        ]);
    }
}