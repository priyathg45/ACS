<?php
require_once __DIR__ . '/../classes/Database.php';

class PayRateService
{
    private $db;
    private $appAcceptedRateTypes = [
        'BaseHourly',
        'Overtime1.5x',
        'Overtime2.0x',
        'Travel',
        'Allowance',
        'MealAllowance',
        'Shift',
        'ShiftAllowance',
        'ShiftAllowance30',
        'ShiftAllowance100',
        'XeroBaseHourly',
        'XeroOvertime1.5x',
        'XeroOvertime2.0x',
        'XeroTravel',
        'XeroShiftAllowance',
        'XeroShiftAllowance30',
        'XeroShiftAllowance100'
    ];
    private $cachedDbAllowedRateTypes = null;

    public function __construct()
    {
        $this->db = new Database();

        // Extend accepted rate types for Admin Xero columns (added for new requirement)
        $this->appAcceptedRateTypes = array_values(array_unique(array_merge($this->appAcceptedRateTypes, [
            'XeroOvertime2.0x',
            'XeroShiftAllowance30',
            'XeroShiftAllowance100'
        ])));
    }

    /* ------------------------- Helper Methods ------------------------- */

    private function getAppAcceptedRateTypes(): array
    {
        return $this->appAcceptedRateTypes;
    }

    /**
     * Loads allowed DB rate types.
     * If column is VARCHAR, returns the app list (no ENUM restriction).
     * If ENUM, parses its definition from information_schema.
     */
    private function loadDbAllowedRateTypes(): array
    {
        if ($this->cachedDbAllowedRateTypes !== null) {
            return $this->cachedDbAllowedRateTypes;
        }

        try {
            $this->db->query("
                SELECT COLUMN_TYPE 
                FROM information_schema.COLUMNS
                WHERE TABLE_NAME = 'payrates'
                  AND COLUMN_NAME = 'rateType'
                  AND TABLE_SCHEMA = DATABASE()
                LIMIT 1
            ");
            $col = $this->db->single();
            if (!$col || !isset($col->COLUMN_TYPE)) {
                // Fail safe: assume no restriction
                $this->cachedDbAllowedRateTypes = $this->getAppAcceptedRateTypes();
                return $this->cachedDbAllowedRateTypes;
            }

            $colType = $col->COLUMN_TYPE;

            if (!str_starts_with(strtolower($colType), 'enum(')) {
                // Not an enum => treat as unrestricted (VARCHAR, etc.)
                $this->cachedDbAllowedRateTypes = $this->getAppAcceptedRateTypes();
                return $this->cachedDbAllowedRateTypes;
            }

            // Parse ENUM('a','b',...)
            $enumContent = substr($colType, 5, -1); // remove enum( and trailing )
            $parts = preg_split("/','/", trim($enumContent, "'"));
            $enumValues = array_map('trim', $parts);
            $this->cachedDbAllowedRateTypes = $enumValues;
            return $enumValues;
        } catch (\Throwable $e) {
            // On error, default to app list
            error_log("Failed loading DB allowed rate types: " . $e->getMessage());
            $this->cachedDbAllowedRateTypes = $this->getAppAcceptedRateTypes();
            return $this->cachedDbAllowedRateTypes;
        }
    }

    private function assertRateTypeAllowed(string $rateType)
    {
        $appList = $this->getAppAcceptedRateTypes();
        if (!in_array($rateType, $appList, true)) {
            throw new Exception("Invalid rateType '$rateType'. Must be one of: " . implode(', ', $appList));
        }

        $dbList = $this->loadDbAllowedRateTypes();
        if (!in_array($rateType, $dbList, true)) {
            $missing = array_diff($appList, $dbList);
            $message = "Database schema does not yet allow rateType '$rateType'. ";
            $message .= "Missing DB ENUM values: " . implode(', ', $missing) . ". ";
            $message .= "Run the migration to add Xero* types OR convert column to VARCHAR.";
            throw new Exception($message);
        }
    }

    /* ------------------------- Retrieval Queries ------------------------- */

    public function getAllEmployeeRatesFormatted($role = 'DirectEmployee')
    {
        $allowedRoles = ['DirectEmployee', 'Admin'];
        if (!in_array($role, $allowedRoles, true)) {
            throw new Exception("Unsupported employee role filter provided: {$role}.");
        }

        $this->db->query("
            SELECT
                u.userID,
                CONCAT(u.first_name, ' ', u.last_name) AS employeeName,
                u.role,
                u.profile_picture,
                u.super,

                /* Added Xero columns for Admin/Employees (new requirement) */
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'XeroBaseHourly'        AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS XeroBaseHourly,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'XeroOvertime1.5x'      AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS XeroOvertime1_5x,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'XeroOvertime2.0x'      AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS XeroOvertime2_0x,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'XeroTravel'            AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS XeroTravel,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'XeroShiftAllowance30'  AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS XeroShiftAllowance30,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'XeroShiftAllowance100' AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS XeroShiftAllowance100,

                /* Existing columns */
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'BaseHourly'       AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC LIMIT 1) AS BaseHourly,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'Overtime1.5x'     AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC LIMIT 1) AS Overtime1_5x,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'Overtime2.0x'     AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC LIMIT 1) AS Overtime2_0x,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'Travel'           AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC LIMIT 1) AS Travel,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'ShiftAllowance30'  AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC LIMIT 1) AS ShiftAllowance30,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'ShiftAllowance100' AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC LIMIT 1) AS ShiftAllowance100
            FROM users u
            WHERE u.role = :role
            ORDER BY employeeName;
        ");
        $this->db->bind(':role', $role);
        return $this->db->resultSet();
    }

    public function getAllSubbieRatesFormatted()
    {
        $this->db->query("
            SELECT
                u.userID,
                CONCAT(u.first_name, ' ', u.last_name) AS subEmployeeName,
                u.profile_picture,
                c.name AS companyName,
                u.super,

                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'XeroBaseHourly'       AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS XeroBaseHourly,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'BaseHourly'           AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS BaseHourly,

                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'XeroOvertime1.5x'     AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS XeroOvertime1_5x,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'Overtime1.5x'         AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS Overtime1_5x,

                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'XeroTravel'           AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS XeroTravel,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'Travel'               AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS Travel,

                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'XeroShiftAllowance'   AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS XeroShiftAllowance,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'ShiftAllowance'       AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS ShiftAllowance,

                sc.userID AS subcontractorID,
                CONCAT(sc.first_name, ' ', sc.last_name) AS subcontractorName
            FROM users u
            LEFT JOIN company_employees ce ON u.userID = ce.userID
            LEFT JOIN companies c ON ce.companyID = c.companyID AND c.company_type = 'Subcontractor'
            LEFT JOIN users sc ON c.subcontractorID = sc.userID
            WHERE u.role = 'SubEmployee'
            ORDER BY subcontractorName, subEmployeeName;
        ");
        return $this->db->resultSet();
    }

    public function getAllLabourEmployeeRatesFormatted()
    {
        $this->db->query("
            SELECT
                u.userID,
                CONCAT(u.first_name, ' ', u.last_name) AS labouremployeeName,
                u.role,
                u.profile_picture,
                u.super,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'BaseHourly'       AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC LIMIT 1) AS BaseHourly,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'Overtime1.5x'     AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC LIMIT 1) AS Overtime1_5x,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'Overtime2.0x'     AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC LIMIT 1) AS Overtime2_0x,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'Travel'           AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC LIMIT 1) AS Travel,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'ShiftAllowance30'  AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC LIMIT 1) AS ShiftAllowance30,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = u.userID AND pr.rateType = 'ShiftAllowance100' AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC LIMIT 1) AS ShiftAllowance100
            FROM users u
            WHERE u.role = 'LabourEmployee'
            ORDER BY labouremployeeName;
        ");
        return $this->db->resultSet();
    }

    public function getAllSubcontractorRatesFormatted()
    {
        $this->db->query("
            SELECT
                sc.userID,
                CONCAT(sc.first_name, ' ', sc.last_name) AS subcontractorName,
                sc.profile_picture,
                c.name AS companyName,
                sc.super,

                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = sc.userID AND pr.rateType = 'XeroBaseHourly'       AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS XeroBaseHourly,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = sc.userID AND pr.rateType = 'BaseHourly'           AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS BaseHourly,

                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = sc.userID AND pr.rateType = 'XeroOvertime1.5x'     AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS XeroOvertime1_5x,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = sc.userID AND pr.rateType = 'Overtime1.5x'         AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS Overtime1_5x,

                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = sc.userID AND pr.rateType = 'XeroTravel'           AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS XeroTravel,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = sc.userID AND pr.rateType = 'Travel'               AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS Travel,

                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = sc.userID AND pr.rateType = 'XeroShiftAllowance'   AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS XeroShiftAllowance,
                (SELECT pr.rateAmount FROM payrates pr WHERE pr.userID = sc.userID AND pr.rateType = 'ShiftAllowance'       AND pr.effectiveStartDate <= CURDATE() AND (pr.effectiveEndDate IS NULL OR pr.effectiveEndDate >= CURDATE()) ORDER BY pr.effectiveStartDate DESC, pr.rateID DESC LIMIT 1) AS ShiftAllowance

            FROM companies c
            INNER JOIN users sc ON c.subcontractorID = sc.userID
            WHERE c.company_type = 'Subcontractor'
            ORDER BY subcontractorName;
        ");
        return $this->db->resultSet();
    }

    /* ------------------------- Add Rate ------------------------- */

    public function addRate($data)
    {
        $userID     = $data['userID'];
        $rateType   = $data['rateType'];
        $rateAmount = $data['rateAmount'];
        $currentDate = date('Y-m-d');

        $this->assertRateTypeAllowed($rateType);

        if (!is_numeric($userID) || (int)$userID <= 0) {
            throw new Exception('Invalid userID: Must be a positive integer.');
        }
        if (!is_numeric($rateAmount) || (float)$rateAmount < 0) {
            throw new Exception('Invalid rateAmount: Must be a non-negative number.');
        }

        // Same-day active rate?
        $this->db->query("
            SELECT rateID, rateAmount
            FROM payrates
            WHERE userID = :userID
              AND rateType = :rateType
              AND effectiveStartDate = :currentDate
              AND effectiveEndDate IS NULL
            LIMIT 1
        ");
        $this->db->bind(':userID', $userID);
        $this->db->bind(':rateType', $rateType);
        $this->db->bind(':currentDate', $currentDate);
        $todayActiveRate = $this->db->single();

        if ($todayActiveRate) {
            if ((float)$todayActiveRate->rateAmount !== (float)$rateAmount) {
                $this->db->query("UPDATE payrates SET rateAmount = :rateAmount WHERE rateID = :rateID");
                $this->db->bind(':rateAmount', $rateAmount);
                $this->db->bind(':rateID', $todayActiveRate->rateID);
                return $this->db->execute();
            }
            return true;
        }

        // Close previous active
        $this->db->query("
            SELECT rateID
            FROM payrates
            WHERE userID = :userID
              AND rateType = :rateType
              AND effectiveEndDate IS NULL
            ORDER BY effectiveStartDate DESC, rateID DESC
            LIMIT 1
        ");
        $this->db->bind(':userID', $userID);
        $this->db->bind(':rateType', $rateType);
        $previousActiveRate = $this->db->single();

        if ($previousActiveRate) {
            $yesterday = date('Y-m-d', strtotime('-1 day', strtotime($currentDate)));
            $this->db->query("UPDATE payrates SET effectiveEndDate = :endDate WHERE rateID = :rateID");
            $this->db->bind(':endDate', $yesterday);
            $this->db->bind(':rateID', $previousActiveRate->rateID);
            $this->db->execute();
        }

        // Insert new
        $this->db->query("
            INSERT INTO payrates (userID, rateType, rateAmount, effectiveStartDate, effectiveEndDate)
            VALUES (:userID, :rateType, :rateAmount, :effectiveStartDate, NULL)
        ");
        $this->db->bind(':userID', $userID);
        $this->db->bind(':rateType', $rateType);
        $this->db->bind(':rateAmount', $rateAmount);
        $this->db->bind(':effectiveStartDate', $currentDate);
        return $this->db->execute();
    }

    /* ------------------------- Rate Date Updates (Specific Record with Auto-Adjust) ------------------------- */

    /**
     * Updates the start date of a specific rate ID.
     * AUTOMATION: If a previous record exists, its END date is updated to (NewStart - 1 day).
     */
    public function updateRatePeriodStartById($rateID, $newDate)
    {
        if (!$rateID || !$newDate) throw new Exception("Missing parameters");

        $today = date('Y-m-d');
        if ($newDate > $today) throw new Exception("Period start date cannot be in the future.");

        // 1. Get current rate info to identify user/type
        $this->db->query("SELECT userID, rateType, effectiveStartDate, effectiveEndDate FROM payrates WHERE rateID = :rateID");
        $this->db->bind(':rateID', $rateID);
        $currentRate = $this->db->single();
        if (!$currentRate) throw new Exception("Rate record not found.");

        // Validation: New Start Date cannot be after its own End Date (if set)
        if ($currentRate->effectiveEndDate && $newDate > $currentRate->effectiveEndDate) {
            throw new Exception("New start date cannot be after the current period's end date ({$currentRate->effectiveEndDate}).");
        }

        // 2. Find the PREVIOUS record (the one ending before this one starts)
        // We look for the latest start date that is strictly less than current start
        $this->db->query("
            SELECT rateID, effectiveStartDate 
            FROM payrates 
            WHERE userID = :userID 
              AND rateType = :rateType
              AND effectiveStartDate < :currentStart 
            ORDER BY effectiveStartDate DESC 
            LIMIT 1
        ");
        $this->db->bind(':userID', $currentRate->userID);
        $this->db->bind(':rateType', $currentRate->rateType);
        $this->db->bind(':currentStart', $currentRate->effectiveStartDate);
        $prevRate = $this->db->single();

        $this->db->beginTransaction();

        try {
            // Update the current record's start date
            $this->db->query("UPDATE payrates SET effectiveStartDate = :newDate WHERE rateID = :rateID");
            $this->db->bind(':newDate', $newDate);
            $this->db->bind(':rateID', $rateID);
            $this->db->execute();

            // If a previous record exists, automatically update its END date
            if ($prevRate) {
                // New End Date for previous record = New Start Date - 1 Day
                $newPrevEnd = date('Y-m-d', strtotime($newDate . ' -1 day'));

                // Sanity check: Previous period end cannot be before its own start
                if ($newPrevEnd < $prevRate->effectiveStartDate) {
                    throw new Exception("Date adjustment invalid: Previous period would end before it starts.");
                }

                $this->db->query("UPDATE payrates SET effectiveEndDate = :newPrevEnd WHERE rateID = :prevRateID");
                $this->db->bind(':newPrevEnd', $newPrevEnd);
                $this->db->bind(':prevRateID', $prevRate->rateID);
                $this->db->execute();
            }

            $this->db->endTransaction();
            return true;
        } catch (Exception $e) {
            $this->db->cancelTransaction();
            throw $e;
        }
    }

    /**
     * Updates the end date of a specific rate ID.
     * AUTOMATION: If a next record exists, its START date is updated to (NewEnd + 1 day).
     */
    public function updateRatePeriodEndById($rateID, $newEndDate)
    {
        if (!$rateID || !$newEndDate) throw new Exception("Missing parameters");

        // 1. Get current rate info
        $this->db->query("SELECT userID, rateType, effectiveStartDate FROM payrates WHERE rateID = :rateID");
        $this->db->bind(':rateID', $rateID);
        $currentRate = $this->db->single();
        if (!$currentRate) throw new Exception("Rate record not found.");

        // Validation: End date cannot be before start date
        if ($newEndDate < $currentRate->effectiveStartDate) {
            throw new Exception("Period end date cannot be before period start date.");
        }

        // 2. Find the NEXT record (the one starting after this one starts)
        $this->db->query("
            SELECT rateID, effectiveStartDate, effectiveEndDate 
            FROM payrates 
            WHERE userID = :userID 
              AND rateType = :rateType
              AND effectiveStartDate > :currentStart 
            ORDER BY effectiveStartDate ASC 
            LIMIT 1
        ");
        $this->db->bind(':userID', $currentRate->userID);
        $this->db->bind(':rateType', $currentRate->rateType);
        $this->db->bind(':currentStart', $currentRate->effectiveStartDate);
        $nextRate = $this->db->single();

        $this->db->beginTransaction();

        try {
            // Update current record's end date
            $this->db->query("UPDATE payrates SET effectiveEndDate = :newEndDate WHERE rateID = :rateID");
            $this->db->bind(':newEndDate', $newEndDate);
            $this->db->bind(':rateID', $rateID);
            $this->db->execute();

            // If a next record exists, automatically update its START date
            if ($nextRate) {
                // New Start Date for next record = New End Date + 1 Day
                $newNextStart = date('Y-m-d', strtotime($newEndDate . ' +1 day'));

                $today = date('Y-m-d');
                if ($newNextStart > $today) {
                    throw new Exception("Resulting next period start date ($newNextStart) cannot be in the future.");
                }

                // Sanity check: Next period start cannot be after its own end (if end is set)
                if ($nextRate->effectiveEndDate && $newNextStart > $nextRate->effectiveEndDate) {
                    throw new Exception("Date adjustment invalid: Next period would start after it ends.");
                }

                $this->db->query("UPDATE payrates SET effectiveStartDate = :newNextStart WHERE rateID = :nextRateID");
                $this->db->bind(':newNextStart', $newNextStart);
                $this->db->bind(':nextRateID', $nextRate->rateID);
                $this->db->execute();
            }

            $this->db->endTransaction();
            return true;
        } catch (Exception $e) {
            $this->db->cancelTransaction();
            throw $e;
        }
    }

    /* ------------------------- History Retrieval (New Method) ------------------------- */

    /**
     * Get history for a specific user and specific rate type (non-pivoted).
     */
    public function getUserRateHistoryByType($userID, $rateType)
    {
        $this->db->query("SELECT CONCAT(first_name, ' ', last_name) AS employeeName FROM users WHERE userID = :userID");
        $this->db->bind(':userID', $userID);
        $employee = $this->db->single();
        $employeeName = $employee ? $employee->employeeName : 'Unknown Employee';

        $this->db->query("
            SELECT rateID, rateAmount, effectiveStartDate, effectiveEndDate
            FROM payrates
            WHERE userID = :userID
              AND rateType = :rateType
            ORDER BY effectiveStartDate DESC
        ");
        $this->db->bind(':userID', $userID);
        $this->db->bind(':rateType', $rateType);
        $history = $this->db->resultSet();

        return [
            'employeeName' => $employeeName,
            'rateType' => $rateType,
            'history' => $history
        ];
    }

    /* ------------------------- History (Pivoted - kept for backward compat) ------------------------- */

    public function getHistoryPivoted($userID)
    {
        $this->db->query("SELECT CONCAT(first_name, ' ', last_name) AS employeeName FROM users WHERE userID = :userID");
        $this->db->bind(':userID', $userID);
        $employee = $this->db->single();
        $employeeName = $employee ? $employee->employeeName : 'Unknown Employee';

        $this->db->query("
            SELECT rateType, rateAmount, effectiveStartDate, effectiveEndDate, rateID
            FROM payrates
            WHERE userID = :userID
              AND rateType != 'Shift'
            ORDER BY effectiveStartDate ASC, rateID ASC
        ");
        $this->db->bind(':userID', $userID);
        $allRates = $this->db->resultSet();

        if (empty($allRates)) {
            return ['employeeName' => $employeeName, 'history' => []];
        }

        $allPossibleRateTypes = $this->getAppAcceptedRateTypes();
        $currentRatesState = array_fill_keys($allPossibleRateTypes, null);
        $currentPeriodStart = null;
        $periodChanges = [];

        foreach ($allRates as $rate) {
            $start = $rate->effectiveStartDate;
            if ($start !== $currentPeriodStart) {
                if ($currentPeriodStart !== null) {
                    $periodChanges[$currentPeriodStart] = $currentRatesState;
                }
                $currentPeriodStart = $start;
            }
            if (in_array($rate->rateType, $allPossibleRateTypes, true)) {
                $currentRatesState[$rate->rateType] = $rate->rateAmount;
            }
        }
        if ($currentPeriodStart !== null) {
            $periodChanges[$currentPeriodStart] = $currentRatesState;
        }

        $dates = array_keys($periodChanges);
        sort($dates);

        $pivoted = [];
        foreach ($dates as $i => $start) {
            $end = isset($dates[$i + 1]) ? date('Y-m-d', strtotime($dates[$i + 1] . ' -1 day')) : null;
            $pivoted[] = [
                'periodStart' => $start,
                'periodEnd'   => $end,
                'rates'       => $periodChanges[$start]
            ];
        }

        usort($pivoted, fn($a,$b)=>strtotime($b['periodStart']) - strtotime($a['periodStart']));
        return ['employeeName' => $employeeName, 'history' => $pivoted];
    }

    /* ------------------------- Fixed Rates (unchanged) ------------------------- */

    public function getRateByUserIdAndType(int $userID, string $rateType, $date = null)
    {
        if ($rateType === 'Shift') {
            return null;
        }
        $accepted = $this->getAppAcceptedRateTypes();
        if (!in_array($rateType, $accepted, true)) {
            error_log("Requested unknown rateType '$rateType' for user $userID.");
            return null;
        }

        $query = "SELECT rateAmount FROM payrates WHERE userID = :userID AND rateType = :rateType";
        $binds = [':userID' => $userID, ':rateType' => $rateType];

        if ($date) {
            $query .= " AND effectiveStartDate <= :date AND (effectiveEndDate IS NULL OR effectiveEndDate >= :date) ORDER BY effectiveStartDate DESC LIMIT 1";
            $binds[':date'] = $date;
        } else {
            $query .= " ORDER BY effectiveStartDate DESC LIMIT 1";
        }

        $this->db->query($query);
        foreach ($binds as $k => $v) {
            $this->db->bind($k, $v);
        }
        return $this->db->single();
    }

    public function getEffectiveRateForUser(int $employeeUserID, string $employeeRole, string $rateType, $date = null)
    {
        if ($rateType === 'Shift') return null;
        if (in_array($rateType, ['MealAllowance', 'TravelKilometres'], true)) {
            return $this->getFixedRateByType($rateType, $date);
        }
        return $this->getRateByUserIdAndType($employeeUserID, $rateType, $date);
    }

    public function getAllFixedRates()
    {
        $this->db->query("
            SELECT rateID, rateType, rateAmount, effectiveStartDate, effectiveEndDate
            FROM fixed_rates
            WHERE effectiveStartDate <= CURDATE()
              AND (effectiveEndDate IS NULL OR effectiveEndDate >= CURDATE())
            ORDER BY rateType, effectiveStartDate DESC
        ");
        return $this->db->resultSet();
    }

    public function addFixedRate($data)
    {
        $rateType = $data['rateType'];
        $rateAmount = $data['rateAmount'];
        $currentDate = date('Y-m-d');
        $valid = ['MealAllowance','TravelKilometres'];
        if (!in_array($rateType, $valid, true)) {
            throw new Exception("Invalid rateType: '$rateType'. Must be one of: " . implode(', ', $valid));
        }
        if (!is_numeric($rateAmount) || (float)$rateAmount < 0) {
            throw new Exception('Invalid rateAmount: Must be a non-negative number.');
        }

        $this->db->query("
            SELECT rateID, rateAmount
            FROM fixed_rates
            WHERE rateType = :rateType
              AND effectiveStartDate = :currentDate
              AND effectiveEndDate IS NULL
            LIMIT 1
        ");
        $this->db->bind(':rateType', $rateType);
        $this->db->bind(':currentDate', $currentDate);
        $today = $this->db->single();

        if ($today) {
            if ((float)$today->rateAmount !== (float)$rateAmount) {
                $this->db->query("UPDATE fixed_rates SET rateAmount = :rateAmount WHERE rateID = :rateID");
                $this->db->bind(':rateAmount', $rateAmount);
                $this->db->bind(':rateID', $today->rateID);
                return $this->db->execute();
            }
            return true;
        }

        $this->db->query("
            SELECT rateID
            FROM fixed_rates
            WHERE rateType = :rateType
              AND effectiveEndDate IS NULL
            ORDER BY effectiveStartDate DESC, rateID DESC
            LIMIT 1
        ");
        $this->db->bind(':rateType', $rateType);
        $prev = $this->db->single();
        if ($prev) {
            $yesterday = date('Y-m-d', strtotime('-1 day', strtotime($currentDate)));
            $this->db->query("UPDATE fixed_rates SET effectiveEndDate = :endDate WHERE rateID = :rateID");
            $this->db->bind(':endDate', $yesterday);
            $this->db->bind(':rateID', $prev->rateID);
            $this->db->execute();
        }

        $this->db->query("
            INSERT INTO fixed_rates (rateType, rateAmount, effectiveStartDate, effectiveEndDate)
            VALUES (:rateType, :rateAmount, :effectiveStartDate, NULL)
        ");
        $this->db->bind(':rateType', $rateType);
        $this->db->bind(':rateAmount', $rateAmount);
        $this->db->bind(':effectiveStartDate', $currentDate);
        return $this->db->execute();
    }

    public function getFixedRateByType(string $rateType, $date = null)
    {
        $valid = ['MealAllowance','TravelKilometres'];
        if (!in_array($rateType, $valid, true)) return null;

        $query = "SELECT rateAmount FROM fixed_rates WHERE rateType = :rateType";
        $binds = [':rateType' => $rateType];
        if ($date) {
            $query .= " AND effectiveStartDate <= :date AND (effectiveEndDate IS NULL OR effectiveEndDate >= :date) ORDER BY effectiveStartDate DESC LIMIT 1";
            $binds[':date'] = $date;
        } else {
            $query .= " ORDER BY effectiveStartDate DESC LIMIT 1";
        }
        $this->db->query($query);
        foreach ($binds as $k => $v) {
            $this->db->bind($k, $v);
        }
        return $this->db->single();
    }

    public function getFixedRateHistory($rateType)
    {
        $this->db->query("
            SELECT rateType, rateAmount, effectiveStartDate, effectiveEndDate, rateID
            FROM fixed_rates
            WHERE rateType = :rateType
            ORDER BY effectiveStartDate ASC, rateID ASC
        ");
        $this->db->bind(':rateType', $rateType);
        $rows = $this->db->resultSet();
        if (empty($rows)) return ['rateType'=>$rateType,'history'=>[]];

        $valid = ['MealAllowance','TravelKilometres'];
        $state = array_fill_keys($valid, null);
        $startCurrent = null;
        $periods = [];

        foreach ($rows as $r) {
            $s = $r->effectiveStartDate;
            if ($s !== $startCurrent) {
                if ($startCurrent !== null) {
                    $periods[$startCurrent] = $state;
                }
                $startCurrent = $s;
            }
            if (in_array($r->rateType, $valid, true)) {
                $state[$r->rateType] = $r->rateAmount;
            }
        }
        if ($startCurrent !== null) {
            $periods[$startCurrent] = $state;
        }

        $dates = array_keys($periods);
        sort($dates);
        $history = [];
        foreach ($dates as $i => $s) {
            $end = isset($dates[$i+1]) ? date('Y-m-d', strtotime($dates[$i+1].' -1 day')) : null;
            $history[] = ['periodStart'=>$s,'periodEnd'=>$end,'rates'=>$periods[$s]];
        }
        usort($history, fn($a,$b)=>strtotime($b['periodStart'])-strtotime($a['periodStart']));
        return ['rateType'=>$rateType,'history'=>$history];
    }

    public function getAllFixedRatesHistory()
    {
        $this->db->query("
            SELECT rateType, rateAmount, effectiveStartDate, effectiveEndDate, rateID
            FROM fixed_rates
            ORDER BY effectiveStartDate ASC, rateID ASC
        ");
        $rows = $this->db->resultSet();
        if (empty($rows)) return ['history'=>[]];

        $valid = ['MealAllowance','TravelKilometres'];
        $state = array_fill_keys($valid, null);
        $current = null;
        $periods = [];

        foreach ($rows as $r) {
            $s = $r->effectiveStartDate;
            if ($s !== $current) {
                if ($current !== null) {
                    $periods[$current] = $state;
                }
                $current = $s;
            }
            if (in_array($r->rateType, $valid, true)) {
                $state[$r->rateType] = $r->rateAmount;
            }
        }
        if ($current !== null) {
            $periods[$current] = $state;
        }

        $dates = array_keys($periods);
        sort($dates);
        $history = [];
        foreach ($dates as $i => $s) {
            $end = isset($dates[$i+1]) ? date('Y-m-d', strtotime($dates[$i+1].' -1 day')) : null;
            $history[] = ['periodStart'=>$s,'periodEnd'=>$end,'rates'=>$periods[$s]];
        }
        usort($history, fn($a,$b)=>strtotime($b['periodStart'])-strtotime($a['periodStart']));
        return ['history'=>$history];
    }
}
?>