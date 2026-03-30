<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/CompanyService.php';
require_once __DIR__ . '/TimesheetService.php';
require_once __DIR__ . '/JobService.php';

class PurchaseOrderService
{
    private $db;
    private $companyService;
    private $timesheetService;
    private $jobService;

    public function __construct()
    {
        $this->db = new Database();
        $this->companyService = new CompanyService();
        $this->timesheetService = new TimesheetService();
        $this->jobService = new JobService();
    }

    /**
     * Return one row per company + week (po_date) including SubEmployee and Subcontractor POs.
     * - po_date is the single week-end date used to split rows.
     * - job_names shows distinct jobs from linked timesheets for that company-week.
     */
    public function getPaginatedSubEmployeePOs($limit, $offset)
    {
        try {
            $this->db->query("
            SELECT
                c.companyID AS company_id,
                c.name AS company_name,
                pg.po_date AS po_date,
                -- Distinct job names for this company + week from linked timesheets
                (
                    SELECT GROUP_CONCAT(DISTINCT j2.title ORDER BY j2.title SEPARATOR ', ')
                    FROM purchase_orders po2
                    JOIN po_timesheet_link ptl2 ON ptl2.purchase_order_id = po2.purchase_order_id
                    JOIN timesheets t2 ON t2.timesheetID = ptl2.timesheet_id
                    JOIN users u2 ON u2.userID = t2.userID
                    LEFT JOIN jobs j2 ON j2.jobID = t2.jobID
                    WHERE po2.company_id = c.companyID
                      AND po2.po_date = pg.po_date
                      AND j2.title IS NOT NULL
                ) AS job_names,
                pg.total_amount AS total_amount,
                pg.status AS status
            FROM (
                -- Aggregate at company + po_date to get a single row per week per company
                SELECT
                    po.company_id,
                    po.po_date,
                    SUM(po.total_amount) AS total_amount,
                    CASE
                        WHEN SUM(CASE WHEN po.status = 'DRAFT' THEN 1 ELSE 0 END) > 0 THEN 'DRAFT'
                        WHEN SUM(CASE WHEN po.status = 'SENT_TO_XERO' THEN 1 ELSE 0 END) > 0 THEN 'SENT_TO_XERO'
                        WHEN SUM(CASE WHEN po.status = 'PAID' THEN 1 ELSE 0 END) > 0 THEN 'PAID'
                        ELSE MAX(po.status)
                    END AS status
                FROM purchase_orders po
                GROUP BY po.company_id, po.po_date
            ) pg
            JOIN companies c ON c.companyID = pg.company_id
            WHERE pg.total_amount > 0
            ORDER BY pg.po_date DESC, c.name ASC
            LIMIT :limit OFFSET :offset
        ");
            $this->db->bind(':limit', $limit, PDO::PARAM_INT);
            $this->db->bind(':offset', $offset, PDO::PARAM_INT);
            $result = $this->db->resultSet();
            if ($result === false) {
                throw new Exception('Database query returned no results or failed.');
            }
            return $result;
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Error in getPaginatedSubEmployeePOs: {$e->getMessage()}");
            throw new Exception("Failed to fetch company-week POs: {$e->getMessage()}");
        }
    }

    public function getSubEmployeePODetails($companyId)
    {
        try {
            $company = $this->companyService->getCompanyById($companyId);
            if (!$company) {
                throw new Exception('Invalid Company ID. The specified company does not exist.');
            }

            $this->db->query("
                SELECT
                    po.po_date,
                    MAX(po.status) AS status,
                    SUM(po.total_amount) AS total_amount,
                    GROUP_CONCAT(po.purchase_order_id) AS po_ids
                FROM purchase_orders po
                WHERE po.company_id = :id
                GROUP BY po.po_date
                ORDER BY po.po_date DESC
            ");
            $this->db->bind(':id', $companyId);
            $poGroups = $this->db->resultSet();

            $poByDate = [];
            foreach ($poGroups as $group) {
                $poIds = explode(',', $group->po_ids);
                $purchaseOrders = [];
                foreach ($poIds as $poId) {
                    $po = $this->getPurchaseOrderDetails($poId);
                    if ($po) {
                        $date = new DateTime($po->po_date ?? 'now');
                        $po->po_date = $date->format('Y-m-d');
                        $purchaseOrders[] = $po;
                    }
                }
                $poByDate[] = [
                    'po_date' => $group->po_date,
                    'status' => $group->status,
                    'total_amount' => $group->total_amount,
                    'purchase_orders' => $purchaseOrders
                ];
            }

            return [
                'company_id' => $companyId,
                'company_name' => $company->name,
                'po_by_date' => $poByDate
            ];
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Error in getSubEmployeePODetails for company_id {$companyId}: {$e->getMessage()}");
            throw $e;
        }
    }

    public function getPaginatedPurchaseOrders($limit, $offset)
    {
        try {
            $this->db->query("
                SELECT po.*, c.name as company_name
                FROM purchase_orders po
                JOIN companies c ON po.company_id = c.companyID
                ORDER BY po.po_date DESC
                LIMIT :limit OFFSET :offset
            ");
            $this->db->bind(':limit', $limit, PDO::PARAM_INT);
            $this->db->bind(':offset', $offset, PDO::PARAM_INT);
            return $this->db->resultSet();
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Error in getPaginatedPurchaseOrders: {$e->getMessage()}");
            throw new Exception("Failed to fetch purchase orders: {$e->getMessage()}");
        }
    }

    public function getPurchaseOrderCount()
    {
        try {
            $this->db->query('SELECT COUNT(*) as total FROM purchase_orders');
            $result = $this->db->single();
            return $result ? $result->total : 0;
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Error in getPurchaseOrderCount: {$e->getMessage()}");
            throw new Exception("Failed to count purchase orders: {$e->getMessage()}");
        }
    }

    public function getPurchaseOrderDetails($poId)
    {
        try {
            if (!is_numeric($poId) || $poId <= 0) {
                throw new Exception("Invalid Purchase Order ID: {$poId}.");
            }
            $this->db->query("
                SELECT po.*, c.name as company_name, c.xero_contact_id, c.email as company_email, c.phone as company_phone
                FROM purchase_orders po
                JOIN companies c ON po.company_id = c.companyID
                WHERE po.purchase_order_id = :po_id
            ");
            $this->db->bind(':po_id', $poId);
            $purchaseOrder = $this->db->single();

            if ($purchaseOrder) {
                $this->db->query('SELECT * FROM purchase_order_items WHERE purchase_order_id = :po_id ORDER BY po_item_id ASC');
                $this->db->bind(':po_id', $poId);
                $purchaseOrder->items = $this->db->resultSet();
            } else {
                throw new Exception("Purchase Order not found for ID: {$poId}.");
            }

            return $purchaseOrder;
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Error in getPurchaseOrderDetails for po_id {$poId}: {$e->getMessage()}");
            throw $e;
        }
    }

    public function generatePoForSubEmployeeCompany(int $companyId, array $timesheetIds, string $weekStart)
    {
        try {
            if (empty($timesheetIds)) {
                throw new Exception('No timesheets selected for Purchase Order generation.');
            }
            if (!is_numeric($companyId) || $companyId <= 0) {
                throw new Exception("Invalid Company ID: {$companyId}.");
            }

            $company = $this->companyService->getCompanyById($companyId);
            if (!$company) {
                throw new Exception('Invalid Company ID. The specified company does not exist.');
            }

            $weekEndDate = (new DateTime($weekStart))->modify('+6 days')->format('Y-m-d');
            $weekEndDateFormatted = 'Week End ' . (new DateTime($weekEndDate))->format('d/m/y');

            $this->db->beginTransaction();

            $this->db->query("
                SELECT purchase_order_id FROM purchase_orders
                WHERE company_id = :cid AND status = 'DRAFT' AND po_date BETWEEN :start_date AND :end_date
                LIMIT 1
            ");
            $this->db->bind(':cid', $companyId);
            $this->db->bind(':start_date', $weekStart);
            $this->db->bind(':end_date', $weekEndDate);
            $existingPO = $this->db->single();

            $poId = null;
            if ($existingPO) {
                $poId = $existingPO->purchase_order_id;
                $timesheetIdPlaceholders = implode(',', array_fill(0, count($timesheetIds), '?'));
                $sql = "DELETE FROM purchase_order_items WHERE purchase_order_id = ? AND timesheet_id IN ($timesheetIdPlaceholders)";
                $this->db->query($sql);
                $this->db->bind(1, $poId);
                foreach ($timesheetIds as $index => $tsId) {
                    $this->db->bind($index + 2, $tsId);
                }
                $this->db->execute();
            } else {
                $poNumber = 'PO-' . time() . '-' . $companyId;
                $this->db->query("
                    INSERT INTO purchase_orders (company_id, po_number, po_date, status, subtotal, gst_amount, total_amount, po_reference)
                    VALUES (:cid, :po_num, :po_date, 'DRAFT', 0, 0, 0, :po_reference)
                ");
                $this->db->bind(':cid', $companyId);
                $this->db->bind(':po_num', $poNumber);
                $this->db->bind(':po_date', $weekEndDate);
                $this->db->bind(':po_reference', $weekEndDateFormatted);
                $this->db->execute();
                if (!$this->db->lastInsertId()) {
                    throw new Exception('Failed to create new purchase order: No purchase_order_id generated.');
                }
                $poId = $this->db->lastInsertId();
            }

            // Aggregate data across all timesheets
            $aggregatedData = [];
            foreach ($timesheetIds as $tsId) {
                $timesheet = $this->getTimesheetDataForPO($tsId);
                if (!$timesheet) {
                    $timestamp = date('Y-m-d H:i:s T');
                    error_log("[$timestamp] Skipping invalid sub-employee timesheet ID: {$tsId}");
                    continue;
                }

                $employeeKey = "{$timesheet->first_name} {$timesheet->last_name}";
                if (!isset($aggregatedData[$employeeKey])) {
                    $aggregatedData[$employeeKey] = [
                        'total_regular_hours' => 0,
                        'total_overtime_1_5_hours' => 0,
                        'total_travel_time_hours' => 0,
                        'total_parking_cost' => 0,
                        'total_other_reimbursable_expenses' => 0,
                        'site_allowances_by_job' => [], // Changed
                        'total_site_allowance_2' => 0,
                        'total_daily_travel_allowance' => 0,
                        'total_meal_allowance' => 0,
                        'total_travel_kilometers' => 0,
                        'total_shift_allowance_30_hours' => 0,
                        'total_shift_allowance_100_hours' => 0,
                        'baseHourlyRate' => $timesheet->baseHourlyRate,
                        'overtime1_5xRate' => $timesheet->overtime1_5xRate,
                        'travelRate' => $timesheet->travelRate,
                        'mealAllowanceRate' => $timesheet->mealAllowanceRate,
                        'travelKilometersRate' => $timesheet->travelKilometersRate,
                        'shiftAllowance30Rate' => $timesheet->shiftAllowance30Rate,
                        'shiftAllowance100Rate' => $timesheet->shiftAllowance100Rate,
                        'super' => $timesheet->super,
                        'userID' => $timesheet->userID,
                        'user_role' => $timesheet->user_role ?? null,
                        'timesheetIDs' => [],
                        'jobIDs' => []
                    ];
                }

                $aggregatedData[$employeeKey]['total_regular_hours'] += $timesheet->total_regular_hours;
                $aggregatedData[$employeeKey]['total_overtime_1_5_hours'] += $timesheet->total_overtime_1_5_hours;
                $aggregatedData[$employeeKey]['total_travel_time_hours'] += $timesheet->total_travel_time_hours;
                $aggregatedData[$employeeKey]['total_parking_cost'] += $timesheet->total_parking_cost;
                $aggregatedData[$employeeKey]['total_other_reimbursable_expenses'] += $timesheet->total_other_reimbursable_expenses;

                // NEW: Aggregate site allowance days per job
                if ($timesheet->total_site_allowance_1 > 0 && $timesheet->jobID) {
                    if (!isset($aggregatedData[$employeeKey]['site_allowances_by_job'][$timesheet->jobID])) {
                        $aggregatedData[$employeeKey]['site_allowances_by_job'][$timesheet->jobID] = 0;
                    }
                    $aggregatedData[$employeeKey]['site_allowances_by_job'][$timesheet->jobID] += $timesheet->total_site_allowance_1;
                }

                $aggregatedData[$employeeKey]['total_site_allowance_2'] += $timesheet->total_site_allowance_2;
                $aggregatedData[$employeeKey]['total_daily_travel_allowance'] += $timesheet->total_daily_travel_allowance;
                $aggregatedData[$employeeKey]['total_meal_allowance'] += $timesheet->total_meal_allowance;
                $aggregatedData[$employeeKey]['total_travel_kilometers'] += $timesheet->total_travel_kilometers;
                $aggregatedData[$employeeKey]['total_shift_allowance_30_hours'] += $timesheet->total_shift_allowance_30_hours;
                $aggregatedData[$employeeKey]['total_shift_allowance_100_hours'] += $timesheet->total_shift_allowance_100_hours;
                $aggregatedData[$employeeKey]['timesheetIDs'][] = $timesheet->timesheetID;
                if ($timesheet->jobID && !in_array($timesheet->jobID, $aggregatedData[$employeeKey]['jobIDs'])) {
                    $aggregatedData[$employeeKey]['jobIDs'][] = $timesheet->jobID;
                }
            }

            // Create PO items from aggregated data
            foreach ($aggregatedData as $employeeKey => $data) {
                $timesheet = (object)$data;
                $tsWeekEndDate = date('d/m/y', strtotime($weekEndDate));

                $timesheetTotalForSuper = 0;

                if ($timesheet->total_regular_hours > 0 && $timesheet->baseHourlyRate > 0) {
                    $description = "{$employeeKey} Regular Hours Week End {$tsWeekEndDate}";
                    $amount = round($timesheet->total_regular_hours * $timesheet->baseHourlyRate, 2);
                    if ($amount > 0) {
                        $this->addPoItem($poId, null, $description, $timesheet->total_regular_hours, $timesheet->baseHourlyRate, $amount);
                        $hoursForSuper = $timesheet->total_regular_hours > 40 ? 40 : $timesheet->total_regular_hours;
                        $timesheetTotalForSuper += round($hoursForSuper * $timesheet->baseHourlyRate, 2);
                    }
                }

                if ($timesheet->total_overtime_1_5_hours > 0 && $timesheet->overtime1_5xRate > 0) {
                    $description = "{$employeeKey} Overtime (1.5x) Week End {$tsWeekEndDate}";
                    $unitPrice = $timesheet->overtime1_5xRate;
                    $amount = round($timesheet->total_overtime_1_5_hours * $unitPrice, 2);
                    if ($amount > 0) {
                        $this->addPoItem($poId, null, $description, $timesheet->total_overtime_1_5_hours, $unitPrice, $amount);
                    }
                }

                if ($timesheet->total_travel_time_hours > 0 && $timesheet->travelRate > 0) {
                    $description = "{$employeeKey} Travel Time Week End {$tsWeekEndDate}";
                    $unitPrice = $timesheet->travelRate;
                    $amount = round($timesheet->total_travel_time_hours * $unitPrice, 2);
                    if ($amount > 0) {
                        $this->addPoItem($poId, null, $description, $timesheet->total_travel_time_hours, $unitPrice, $amount);
                    }
                }

                if ($timesheet->total_parking_cost > 0) {
                    $description = "{$employeeKey} Parking {$tsWeekEndDate}";
                    $amount = round($timesheet->total_parking_cost, 2);
                    if ($amount > 0) {
                        $this->addPoItem($poId, null, $description, 1, $amount, $amount);
                    }
                }

                if ($timesheet->total_other_reimbursable_expenses > 0) {
                    $description = "{$employeeKey} Other Expenses Week End {$tsWeekEndDate}";
                    $amount = round($timesheet->total_other_reimbursable_expenses, 2);
                    if ($amount > 0) {
                        $this->addPoItem($poId, null, $description, 1, $amount, $amount);
                    }
                }

                // NEW: Create separate line items for each job's site allowance
                if (!empty($timesheet->site_allowances_by_job)) {
                    foreach ($timesheet->site_allowances_by_job as $jobId => $quantity) {
                        if ($quantity <= 0) continue;

                        $jobInfo = $this->jobService->get_job_info($jobId);
                        $jobTitle = $jobInfo ? $jobInfo->title : "Job #{$jobId}";
                        $siteAllowanceRate = $this->jobService->getSiteAllowanceForJob($jobId);

                        if ($siteAllowanceRate > 0) {
                            $description = "{$employeeKey} Site Allowance ({$jobTitle}) Week End {$tsWeekEndDate}";
                            $amount = round($quantity * $siteAllowanceRate, 2);
                            if ($amount > 0) {
                                $this->addPoItem($poId, null, $description, $quantity, $siteAllowanceRate, $amount);
                            }
                        } else {
                            // Fallback for safety, though should not be common if data is clean
                            error_log("PurchaseOrderService: Zero site allowance rate for job ID {$jobId} but allowance days were logged.");
                        }
                    }
                }

                if ($timesheet->total_site_allowance_2 > 0) {
                    $description = "{$employeeKey} Site Allowance 2 Week End {$tsWeekEndDate}";
                    $amount = round($timesheet->total_site_allowance_2, 2);
                    if ($amount > 0) {
                        $this->addPoItem($poId, null, $description, 1, $amount, $amount);
                    }
                }

                if ($timesheet->total_daily_travel_allowance > 0) {
                    $description = "{$employeeKey} Daily Travel Allowance Week End {$tsWeekEndDate}";
                    $amount = round($timesheet->total_daily_travel_allowance, 2);
                    if ($amount > 0) {
                        $this->addPoItem($poId, null, $description, 1, $amount, $amount);
                    }
                }

                if ($timesheet->total_meal_allowance > 0 && $timesheet->mealAllowanceRate > 0) {
                    $description = "{$employeeKey} Meal Allowance Week End {$tsWeekEndDate}";
                    $unitPrice = $timesheet->mealAllowanceRate;
                    $amount = round($timesheet->total_meal_allowance * $unitPrice, 2);
                    if ($amount > 0) {
                        $this->addPoItem($poId, null, $description, $timesheet->total_meal_allowance, $unitPrice, $amount);
                    }
                }

                if ($timesheet->total_travel_kilometers > 0 && $timesheet->travelKilometersRate > 0) {
                    $description = "{$employeeKey} Travel Kilometers Week End {$tsWeekEndDate}";
                    $unitPrice = $timesheet->travelKilometersRate;
                    $amount = round($timesheet->total_travel_kilometers * $unitPrice, 2);
                    if ($amount > 0) {
                        $this->addPoItem($poId, null, $description, $timesheet->total_travel_kilometers, $unitPrice, $amount);
                    }
                }

                if ($timesheet->total_shift_allowance_30_hours > 0 && $timesheet->shiftAllowance30Rate > 0) {
                    $description = "{$employeeKey} Shift Allowance (30%) Week End {$tsWeekEndDate}";
                    $unitPrice = $timesheet->shiftAllowance30Rate;
                    $amount = round($timesheet->total_shift_allowance_30_hours * $unitPrice, 2);
                    if ($amount > 0) {
                        $this->addPoItem($poId, null, $description, $timesheet->total_shift_allowance_30_hours, $unitPrice, $amount);
                    }
                }

                if ($timesheet->total_shift_allowance_100_hours > 0 && $timesheet->shiftAllowance100Rate > 0) {
                    $description = "{$employeeKey} Shift Allowance (100%) Week End {$tsWeekEndDate}";
                    $unitPrice = $timesheet->shiftAllowance100Rate;
                    $amount = round($timesheet->total_shift_allowance_100_hours * $unitPrice, 2);
                    if ($amount > 0) {
                        $this->addPoItem($poId, null, $description, $timesheet->total_shift_allowance_100_hours, $unitPrice, $amount);
                    }
                }

                // Super for Sub-Employees (non-Subcontractors)
                if ($timesheetTotalForSuper > 0 && $timesheet->super && strcasecmp($timesheet->user_role ?? '', 'SubEmployee') === 0) {
                    $superAmount = round($timesheetTotalForSuper * 0.12, 2);
                    foreach ($timesheet->timesheetIDs as $tsId) {
                        $this->timesheetService->processSubEmployeeSuperannuation($timesheet->userID, $tsId, $superAmount, $weekStart);
                    }
                }

                // Super for Subcontractors (only if super is enabled)
                if ($timesheetTotalForSuper > 0 && $timesheet->super && strcasecmp($timesheet->user_role ?? '', 'Subcontractor') === 0) {
                    $superAmount = round($timesheetTotalForSuper * 0.12, 2);
                    foreach ($timesheet->timesheetIDs as $tsId) {
                        $this->timesheetService->processSubcontractorSuperannuation($timesheet->userID, $tsId, $superAmount, $weekStart);
                    }
                }

                // Link timesheets to PO
                $linkSql = 'INSERT INTO po_timesheet_link (purchase_order_id, timesheet_id) VALUES (:po_id, :ts_id)';
                foreach ($timesheet->timesheetIDs as $tsId) {
                    $this->db->query($linkSql);
                    $this->db->bind(':po_id', $poId);
                    $this->db->bind(':ts_id', $tsId);
                    $this->db->execute();
                }

                // Mark timesheets
                $tsPlaceholders = implode(',', array_fill(0, count($timesheet->timesheetIDs), '?'));
                $this->db->query("UPDATE timesheets SET status = 'ProcessedForPO' WHERE timesheetID IN ($tsPlaceholders)");
                foreach ($timesheet->timesheetIDs as $index => $tsId) {
                    $this->db->bind($index + 1, $tsId);
                }
                $this->db->execute();
            }

            $this->updatePOTotals($poId);
            $this->db->commit();
            return $poId;
        } catch (Exception $e) {
            $this->db->rollBack();
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Error in generatePoForSubEmployeeCompany for company_id {$companyId}, timesheet_ids " . json_encode($timesheetIds) . ": {$e->getMessage()}");
            throw $e;
        }
    }

    public function generatePoForAdmin(array $timesheetIds, string $weekStart)
    {
        try {
            if (empty($timesheetIds)) {
                throw new Exception('No timesheets selected for Purchase Order generation.');
            }
            if (!$weekStart) {
                throw new Exception('Week start date not provided.');
            }

            $placeholders = implode(',', array_fill(0, count($timesheetIds), '?'));
            $this->db->query("
                SELECT
                    t.timesheetID,
                    u.role,
                    COALESCE(
                        (SELECT ce.companyID FROM company_employees ce WHERE ce.userID = u.userID LIMIT 1),
                        (SELECT c.companyID FROM companies c WHERE c.subcontractorID = u.userID AND c.company_type = 'Subcontractor' LIMIT 1),
                        (SELECT c.companyID FROM companies c WHERE c.subcontractorID = u.userID AND c.company_type = 'OwnCompany' LIMIT 1),
                        (SELECT c.companyID FROM companies c WHERE c.company_type = 'OwnCompany' LIMIT 1)
                    ) AS companyID
                FROM timesheets t
                JOIN users u ON t.userID = u.userID
                WHERE t.timesheetID IN ($placeholders) AND t.status = 'Approved'
            ");

            foreach ($timesheetIds as $i => $id) {
                $this->db->bind($i + 1, $id);
            }
            $rows = $this->db->resultSet();

            if (!$rows || count($rows) === 0) {
                throw new Exception('No approved timesheets found for the provided IDs.');
            }

            $byCompany = [];
            foreach ($rows as $r) {
                $tsId = (int)$r->timesheetID;
                $cid = isset($r->companyID) ? (int)$r->companyID : null;

                if ($cid) {
                    $byCompany[$cid][] = $tsId;
                } else {
                    throw new Exception("Could not determine a company for timesheet ID {$tsId}. Ensure an 'OwnCompany' type company exists and is correctly assigned.");
                }
            }

            $createdPoIds = [];

            foreach ($byCompany as $companyId => $tsIds) {
                $createdPoIds[$companyId] = $this->generatePoForSubEmployeeCompany((int)$companyId, $tsIds, $weekStart);
            }

            return $createdPoIds;
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Error in generatePoForAdmin for timesheet_ids " . json_encode($timesheetIds) . ": {$e->getMessage()}");
            throw $e;
        }
    }

    private function addPoItem($poId, $tsId, $description, $quantity, $unitPrice, $amount, $itemCode = null)
    {
        try {
            $this->db->query("
                INSERT INTO purchase_order_items (purchase_order_id, timesheet_id, item_code, description, quantity, unit_price, amount)
                VALUES (:po_id, :ts_id, :item_code, :desc, :qty, :price, :amount)
            ");
            $this->db->bind(':po_id', $poId);
            $this->db->bind(':ts_id', $tsId);
            $this->db->bind(':item_code', $itemCode);
            $this->db->bind(':desc', $description);
            $this->db->bind(':qty', $quantity);
            $this->db->bind(':price', $unitPrice);
            $this->db->bind(':amount', $amount);
            $this->db->execute();
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Error in addPoItem for po_id {$poId}, ts_id {$tsId}: {$e->getMessage()}");
            throw $e;
        }
    }

    public function updatePoItemCode(int $poItemId, ?string $itemCode): bool
    {
        try {
            if ($poItemId <= 0) {
                throw new InvalidArgumentException('Invalid PO item ID supplied.');
            }

            $normalizedCode = null;
            if ($itemCode !== null) {
                $trimmed = trim($itemCode);
                $normalizedCode = ($trimmed === '') ? null : $trimmed;
            }

            $this->db->query("
                UPDATE purchase_order_items
                SET item_code = :item_code
                WHERE po_item_id = :po_item_id
            ");
            $this->db->bind(':item_code', $normalizedCode);
            $this->db->bind(':po_item_id', $poItemId, PDO::PARAM_INT);
            $this->db->execute();
            return true;
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Error in updatePoItemCode for po_item_id {$poItemId}: {$e->getMessage()}");
            throw $e;
        }
    }

    private function updatePOTotals($poId)
    {
        try {
            $this->db->query('SELECT SUM(amount) as subtotal FROM purchase_order_items WHERE purchase_order_id = :po_id');
            $this->db->bind(':po_id', $poId);
            $subtotal = $this->db->single()->subtotal ?? 0;

            $gstAmount = round($subtotal * 0.10, 2);
            $totalAmount = round($subtotal + $gstAmount, 2);

            $this->db->query("
                UPDATE purchase_orders
                SET subtotal = :sub, gst_amount = :gst, total_amount = :total
                WHERE purchase_order_id = :po_id
            ");
            $this->db->bind(':sub', $subtotal);
            $this->db->bind(':gst', $gstAmount);
            $this->db->bind(':total', $totalAmount);
            $this->db->bind(':po_id', $poId);
            $this->db->execute();
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Error in updatePOTotals for po_id {$poId}: {$e->getMessage()}");
            throw $e;
        }
    }

    private function getTimesheetDataForPO($timesheetId)
    {
        try {
            $this->db->query("
                SELECT
                    t.*,
                    u.first_name,
                    u.last_name,
                    u.super,
                    u.role AS user_role,
                    (SELECT pr_bh.rateAmount FROM payrates pr_bh
                     WHERE pr_bh.userID = t.userID AND pr_bh.rateType = 'XeroBaseHourly'
                       AND pr_bh.effectiveStartDate <= t.createdAt
                       AND (pr_bh.effectiveEndDate IS NULL OR pr_bh.effectiveEndDate >= t.createdAt)
                     ORDER BY pr_bh.effectiveStartDate DESC, pr_bh.rateID DESC LIMIT 1) AS baseHourlyRate,
                    (SELECT pr_ot.rateAmount FROM payrates pr_ot
                     WHERE pr_ot.userID = t.userID AND pr_ot.rateType = 'XeroOvertime1.5x'
                       AND pr_ot.effectiveStartDate <= t.createdAt
                       AND (pr_ot.effectiveEndDate IS NULL OR pr_ot.effectiveEndDate >= t.createdAt)
                     ORDER BY pr_ot.effectiveStartDate DESC, pr_ot.rateID DESC LIMIT 1) AS overtime1_5xRate,
                    (SELECT pr_tr.rateAmount FROM payrates pr_tr
                     WHERE pr_tr.userID = t.userID AND pr_tr.rateType = 'XeroTravel'
                       AND pr_tr.effectiveStartDate <= t.createdAt
                       AND (pr_tr.effectiveEndDate IS NULL OR pr_tr.effectiveEndDate >= t.createdAt)
                     ORDER BY pr_tr.effectiveStartDate DESC, pr_tr.rateID DESC LIMIT 1) AS travelRate,
                    (SELECT pr_sa30.rateAmount FROM payrates pr_sa30
                     WHERE pr_sa30.userID = t.userID
                       AND pr_sa30.rateType IN (
                           'XeroShiftAllowance30',
                           'XeroShiftAllowance',
                           'ShiftAllowance30',
                           'ShiftAllowance'
                       )
                       AND pr_sa30.effectiveStartDate <= t.createdAt
                       AND (pr_sa30.effectiveEndDate IS NULL OR pr_sa30.effectiveEndDate >= t.createdAt)
                     ORDER BY CASE
                                WHEN pr_sa30.rateType = 'XeroShiftAllowance30' THEN 0
                                WHEN pr_sa30.rateType = 'XeroShiftAllowance' THEN 1
                                WHEN pr_sa30.rateType = 'ShiftAllowance30' THEN 2
                                ELSE 3
                              END,
                              pr_sa30.effectiveStartDate DESC,
                              pr_sa30.rateID DESC LIMIT 1) AS shiftAllowance30Rate,
                    (SELECT pr_sa100.rateAmount FROM payrates pr_sa100
                     WHERE pr_sa100.userID = t.userID AND pr_sa100.rateType = 'XeroShiftAllowance100'
                       AND pr_sa100.effectiveStartDate <= t.createdAt
                       AND (pr_sa100.effectiveEndDate IS NULL OR pr_sa100.effectiveEndDate >= t.createdAt)
                     ORDER BY pr_sa100.effectiveStartDate DESC, pr_sa100.rateID DESC LIMIT 1) AS shiftAllowance100Rate,
                    (SELECT fr_ma.rateAmount FROM fixed_rates fr_ma
                     WHERE fr_ma.rateType = 'MealAllowance'
                       AND fr_ma.effectiveStartDate <= t.createdAt
                       AND (fr_ma.effectiveEndDate IS NULL OR fr_ma.effectiveEndDate >= t.createdAt)
                     ORDER BY fr_ma.effectiveStartDate DESC LIMIT 1) AS mealAllowanceRate,
                    (SELECT fr_tk.rateAmount FROM fixed_rates fr_tk
                     WHERE fr_tk.rateType = 'TravelKilometres'
                       AND fr_tk.effectiveStartDate <= t.createdAt
                       AND (fr_tk.effectiveEndDate IS NULL OR fr_tk.effectiveEndDate >= t.createdAt)
                     ORDER BY fr_tk.effectiveStartDate DESC LIMIT 1) AS travelKilometersRate
                FROM timesheets t
                JOIN users u ON t.userID = u.userID
                WHERE t.timesheetID = :ts_id AND t.status = 'Approved'
            ");
            $this->db->bind(':ts_id', $timesheetId);
            $timesheet = $this->db->single();

            if (!$timesheet) {
                return null;
            }

            $timesheet->baseHourlyRate = floatval($timesheet->baseHourlyRate ?? 0);
            $timesheet->overtime1_5xRate = floatval($timesheet->overtime1_5xRate ?? ($timesheet->baseHourlyRate * 1.5));
            $timesheet->travelRate = floatval($timesheet->travelRate ?? $timesheet->baseHourlyRate);
            $timesheet->shiftAllowance30Rate = floatval($timesheet->shiftAllowance30Rate ?? ($timesheet->baseHourlyRate * 0.3));
            $timesheet->shiftAllowance100Rate = floatval($timesheet->shiftAllowance100Rate ?? $timesheet->baseHourlyRate);
            $timesheet->mealAllowanceRate = floatval($timesheet->mealAllowanceRate ?? 0);
            $timesheet->travelKilometersRate = floatval($timesheet->travelKilometersRate ?? 0);
            $timesheet->super = (bool)($timesheet->super ?? 0);
            $timesheet->user_role = $timesheet->user_role ?? null;

            if ($timesheet->baseHourlyRate <= 0) {
                if (strcasecmp($timesheet->user_role ?? '', 'Subcontractor') === 0) {
                    $timestamp = date('Y-m-d H:i:s T');
                    error_log("[$timestamp] Notice: No BaseHourly rate for subcontractor user {$timesheet->userID} at {$timesheet->createdAt}. Proceeding without hourly charges.");
                } else {
                    throw new Exception("Critical: No valid BaseHourly rate found for user {$timesheet->userID} at timesheet creation date {$timesheet->createdAt}. Cannot calculate PO items.");
                }
            }

            return $timesheet;
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Error in getTimesheetDataForPO for timesheet_id {$timesheetId}: {$e->getMessage()}");
            throw $e;
        }
    }

    public function updatePurchaseOrderWithXeroId($localPoId, $xeroPoId, $xeroPoNumber)
    {
        try {
            $this->db->query("
                UPDATE purchase_orders
                SET status = 'SENT_TO_XERO', xero_purchase_order_id = :xero_id, po_number = :po_num
                WHERE purchase_order_id = :local_id
            ");
            $this->db->bind(':xero_id', $xeroPoId);
            $this->db->bind(':po_num', $xeroPoNumber);
            $this->db->bind(':local_id', $localPoId);
            return $this->db->execute();
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Error in updatePurchaseOrderWithXeroId for po_id {$localPoId}: {$e->getMessage()}");
            throw $e;
        }
    }

    public function updateCompanyXeroContactId(int $localCompanyId, string $xeroContactId = null): bool
    {
        try {
            $this->db->query("
                UPDATE companies
                SET xero_contact_id = :xero_id
                WHERE companyID = :company_id
            ");
            $this->db->bind(':xero_id', $xeroContactId);
            $this->db->bind(':company_id', $localCompanyId);
            return $this->db->execute();
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Error in updateCompanyXeroContactId for company_id {$localCompanyId}: {$e->getMessage()}");
            throw $e;
        }
    }

    public function getPurchaseOrdersByJobId(int $jobID)
    {
        try {
            $this->db->query("
                SELECT
                    po.purchase_order_id,
                    po.po_number,
                    po.po_date,
                    po.status,
                    po.subtotal,
                    po.gst_amount,
                    po.total_amount,
                    c.name as company_name
                FROM purchase_orders po
                JOIN purchase_order_items poi ON po.purchase_order_id = poi.purchase_order_id
                JOIN timesheets t ON poi.timesheet_id = t.timesheetID
                JOIN companies c ON po.company_id = c.companyID
                WHERE t.jobID = :jobID
                GROUP BY po.purchase_order_id
                ORDER BY po.po_date DESC
            ");
            $this->db->bind(':jobID', $jobID);
            return $this->db->resultSet();
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Error in getPurchaseOrdersByJobId for job_id {$jobID}: {$e->getMessage()}");
            throw $e;
        }
    }

    public function getPurchaseOrderItemsByJobId(int $jobID)
    {
        try {
            $this->db->query("
                SELECT
                    poi.po_item_id,
                    poi.purchase_order_id,
                    poi.item_code,
                    po.po_number,
                    c.name as company_name,
                    poi.description,
                    poi.quantity,
                    poi.unit_price,
                    poi.amount,
                    po.po_date,
                    po.status as po_status
                FROM purchase_order_items poi
                JOIN purchase_orders po ON poi.purchase_order_id = po.purchase_order_id
                JOIN timesheets t ON poi.timesheet_id = t.timesheetID
                JOIN companies c ON po.company_id = c.companyID
                WHERE t.jobID = :jobID
                ORDER BY po.po_date DESC, po.po_number ASC, poi.po_item_id ASC
            ");
            $this->db->bind(':jobID', $jobID);
            return $this->db->resultSet();
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Error in getPurchaseOrderItemsByJobId for job_id {$jobID}: {$e->getMessage()}");
            throw $e;
        }
    }

    /**
     * Count distinct company-week rows that have SubEmployee or Subcontractor timesheets linked.
     */
    public function getSubEmployeePOCount()
    {
        try {
            $this->db->query("
                SELECT COUNT(*) AS total FROM (
                    SELECT po.company_id, po.po_date
                    FROM purchase_orders po
                    JOIN po_timesheet_link ptl ON ptl.purchase_order_id = po.purchase_order_id
                    JOIN timesheets t ON t.timesheetID = ptl.timesheet_id
                    JOIN users u ON u.userID = t.userID
                    WHERE u.role IN ('SubEmployee', 'Subcontractor')
                    GROUP BY po.company_id, po.po_date
                    HAVING SUM(po.total_amount) > 0
                ) x
            ");
            $result = $this->db->single();
            return $result ? (int)$result->total : 0;
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Error in getSubEmployeePOCount: {$e->getMessage()}");
            throw new Exception("Failed to count company-week POs: {$e->getMessage()}");
        }
    }

    public function getMergedPurchaseOrdersByJobId($jobId)
    {
        try {
            $this->db->query("
                SELECT DISTINCT po.purchase_order_id, po.po_number, po.po_date, po.status,
                    po.subtotal, po.gst_amount, po.total_amount,
                    c.companyID AS company_id, c.name AS company_name
                FROM purchase_orders po
                LEFT JOIN companies c ON po.company_id = c.companyID
                JOIN po_timesheet_link ptl ON po.purchase_order_id = ptl.purchase_order_id
                JOIN timesheets t ON ptl.timesheet_id = t.timesheetID
                WHERE t.jobID = :job_id
                ORDER BY po.po_date DESC
            ");
            $this->db->bind(':job_id', $jobId);
            $poIdsAndDetails = $this->db->resultSet();

            if (empty($poIdsAndDetails)) {
                error_log("PurchaseOrderService: No POs found linked to timesheets for jobID=$jobId");
                return [];
            }

            $poIdList = [];
            foreach ($poIdsAndDetails as $po) {
                $poIdList[] = $po->purchase_order_id;
            }
            $inClause = implode(',', array_fill(0, count($poIdList), '?'));

            $this->db->query("
                SELECT
                    poi.po_item_id,
                    poi.purchase_order_id,
                    poi.item_code,
                    poi.description AS item_description,
                    poi.quantity,
                    poi.unit_price,
                    poi.amount AS line_item_amount
                FROM purchase_order_items poi
                WHERE poi.purchase_order_id IN ($inClause)
                ORDER BY poi.purchase_order_id, poi.po_item_id
            ");

            foreach ($poIdList as $index => $poId) {
                $this->db->bind($index + 1, $poId);
            }
            $lineItems = $this->db->resultSet();

            $poMap = [];
            foreach ($poIdsAndDetails as $po) {
                $po->line_items = [];
                $poMap[$po->purchase_order_id] = $po;
            }

            foreach ($lineItems as $item) {
                if (isset($poMap[$item->purchase_order_id])) {
                    $poMap[$item->purchase_order_id]->line_items[] = $item;
                }
            }

            return array_values($poMap);

        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Error in getMergedPurchaseOrdersByJobId for job_id {$jobId}: {$e->getMessage()}");
            throw $e;
        }
    }

    private function getTimesheetWeek(array $timesheetIds)
    {
        $placeholders = implode(',', array_fill(0, count($timesheetIds), '?'));

        $this->db->query("
            SELECT
                MIN(work_date) AS min_work_date,
                MAX(work_date) AS max_work_date
            FROM timesheet_items
            WHERE timesheetID IN ($placeholders)
        ");

        foreach ($timesheetIds as $index => $id) {
            $this->db->bind($index + 1, $id);
        }

        $dates = $this->db->single();

        if (!$dates || !$dates->min_work_date || !$dates->max_work_date) {
            throw new Exception('Could not determine work dates from the provided timesheets.');
        }

        $start = new DateTime($dates->min_work_date);
        $end = new DateTime($dates->max_work_date);

        $weekStartDate = (clone $start)->modify('last monday')->format('Y-m-d');
        $weekEndDate = (clone $end)->modify('this sunday')->format('Y-m-d');

        return ['start' => $weekStartDate, 'end' => $weekEndDate];
    }

    public function updatePoReference(int $companyId, string $poDate, ?string $reference)
    {
        try {
            if ($companyId <= 0) {
                throw new InvalidArgumentException('Invalid Company ID.');
            }
            if (!DateTime::createFromFormat('Y-m-d', $poDate)) {
                throw new InvalidArgumentException('Invalid PO Date format.');
            }

            $this->db->query("
                UPDATE purchase_orders
                SET po_reference = :reference
                WHERE company_id = :company_id AND po_date = :po_date
            ");
            $this->db->bind(':reference', $reference);
            $this->db->bind(':company_id', $companyId, PDO::PARAM_INT);
            $this->db->bind(':po_date', $poDate);
            $this->db->execute();

            return true;
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Error in updatePoReference for company_id {$companyId}, po_date {$poDate}: {$e->getMessage()}");
            throw $e;
        }
    }
}