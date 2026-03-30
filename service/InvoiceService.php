<?php
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/JobExpenseService.php';

class InvoiceService {
    private $db;
    private $jobExpenseService;

    public function __construct() {
        try {
            $this->db = new Database();
            $this->jobExpenseService = new JobExpenseService();
            error_log("InvoiceService: Database connection established.");
        } catch (Exception $e) {
            error_log("InvoiceService: Failed to connect to database: " . $e->getMessage());
            throw $e;
        }
    }

    public function getClientList() {
        try {
            $query = "SELECT companyID, name FROM companies WHERE company_type = 'Client' AND status = 'Active' ORDER BY name ASC";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_OBJ);
        } catch (PDOException $e) {
            error_log("Error fetching client list: " . $e->getMessage());
            throw new Exception("Failed to fetch client list.");
        }
    }

    public function getAllJobsForClient(int $clientId): array {
        try {
            $query = "
                SELECT j.jobID, j.title, j.date, j.jobStatus
                FROM jobs j
                INNER JOIN projects p ON j.projectID = p.projectID
                WHERE p.client_company_id = :clientId
                ORDER BY j.date DESC";
            $stmt = $this->db->prepare($query);
            $stmt->execute(['clientId' => $clientId]);
            return $stmt->fetchAll(PDO::FETCH_OBJ);
        } catch (PDOException $e) {
            error_log("Error fetching jobs for client $clientId: " . $e->getMessage());
            throw new Exception("Failed to fetch jobs for client.");
        }
    }

    public function getClientNameById(int $clientId): string {
        try {
            $query = "SELECT name FROM companies WHERE companyID = :clientId";
            $stmt = $this->db->prepare($query);
            $stmt->execute(['clientId' => $clientId]);
            $result = $stmt->fetch(PDO::FETCH_OBJ);
            return $result ? $result->name : 'Unknown Client';
        } catch (PDOException $e) {
            error_log("Error fetching client name for ID $clientId: " . $e->getMessage());
            return 'Unknown Client';
        }
    }

    public function generateInvoiceFromJobs($clientCompanyId, $jobIds) {
        if (empty($jobIds)) {
            throw new Exception("No job IDs provided.");
        }

        try {
            $this->db->beginTransaction();

            $invoiceNumber = 'INV-' . time();

            // Dynamic insert supporting optional 'reference' column
            $columns = "client_company_id, invoice_number, invoice_date, due_date, status";
            $placeholders = ":clientId, :invoiceNumber, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'DRAFT'";
            $params = [
                'clientId' => $clientCompanyId,
                'invoiceNumber' => $invoiceNumber
            ];
            if ($this->columnExists('invoices', 'reference')) {
                $columns .= ", reference";
                $placeholders .= ", :reference";
                $params['reference'] = null;
            }

            $query = "INSERT INTO invoices ($columns) VALUES ($placeholders)";
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $invoiceId = $this->db->lastInsertId();

            $totalAmountExclGST = 0;

            foreach ($jobIds as $jobId) {
                $billableData = $this->getBillableDataForJob($jobId);

                if ($billableData->total_billable_hours > 0) {
                    $amount = $billableData->total_billable_hours * $billableData->billing_rate;

                    // No item_name during auto-generation from jobs
                    $query = "INSERT INTO invoice_items (invoice_id, job_id, description"
                        . ($this->columnExists('invoice_items', 'item_name') ? ", item_name" : "")
                        . ", quantity, unit_price, amount"
                        . ($this->columnExists('invoice_items', 'job_expense_id') ? ", job_expense_id" : "")
                        . ($this->columnExists('invoice_items', 'is_xero_linked') ? ", is_xero_linked" : "")
                        . ") VALUES (:invoiceId, :jobId, :description"
                        . ($this->columnExists('invoice_items', 'item_name') ? ", :itemName" : "")
                        . ", :quantity, :unitPrice, :amount"
                        . ($this->columnExists('invoice_items', 'job_expense_id') ? ", :jobExpenseId" : "")
                        . ($this->columnExists('invoice_items', 'is_xero_linked') ? ", :isXeroLinked" : "")
                        . ")";
                    $stmt = $this->db->prepare($query);
                    $params = [
                        'invoiceId' => $invoiceId,
                        'jobId' => $jobId,
                        'description' => "Labour for Job: " . $billableData->job_title,
                        'quantity' => $billableData->total_billable_hours,
                        'unitPrice' => $billableData->billing_rate,
                        'amount' => $amount
                    ];
                    if ($this->columnExists('invoice_items', 'item_name')) {
                        $params['itemName'] = null;
                    }
                    if ($this->columnExists('invoice_items', 'job_expense_id')) {
                        $params['jobExpenseId'] = $billableData->job_expense_id;
                    }
                    if ($this->columnExists('invoice_items', 'is_xero_linked')) {
                        $params['isXeroLinked'] = 0;
                    }
                    $stmt->execute($params);
                    $totalAmountExclGST += $amount;
                }

                if ($billableData->total_parking_cost > 0) {
                    $query = "INSERT INTO invoice_items (invoice_id, job_id, description"
                        . ($this->columnExists('invoice_items', 'item_name') ? ", item_name" : "")
                        . ", quantity, unit_price, amount"
                        . ($this->columnExists('invoice_items', 'job_expense_id') ? ", job_expense_id" : "")
                        . ($this->columnExists('invoice_items', 'is_xero_linked') ? ", is_xero_linked" : "")
                        . ") VALUES (:invoiceId, :jobId, :description"
                        . ($this->columnExists('invoice_items', 'item_name') ? ", :itemName" : "")
                        . ", :quantity, :unitPrice, :amount"
                        . ($this->columnExists('invoice_items', 'job_expense_id') ? ", :jobExpenseId" : "")
                        . ($this->columnExists('invoice_items', 'is_xero_linked') ? ", :isXeroLinked" : "")
                        . ")";
                    $stmt = $this->db->prepare($query);
                    $params = [
                        'invoiceId' => $invoiceId,
                        'jobId' => $jobId,
                        'description' => "Parking for Job: " . $billableData->job_title,
                        'quantity' => 1,
                        'unitPrice' => $billableData->total_parking_cost,
                        'amount' => $billableData->total_parking_cost
                    ];
                    if ($this->columnExists('invoice_items', 'item_name')) {
                        $params['itemName'] = null;
                    }
                    if ($this->columnExists('invoice_items', 'job_expense_id')) {
                        $params['jobExpenseId'] = $billableData->job_expense_id;
                    }
                    if ($this->columnExists('invoice_items', 'is_xero_linked')) {
                        $params['isXeroLinked'] = 0;
                    }
                    $stmt->execute($params);
                    $totalAmountExclGST += $billableData->total_parking_cost;
                }
            }

            if ($totalAmountExclGST <= 0) {
                $this->db->rollBack();
                throw new Exception("No billable items found for the selected jobs.");
            }

            $gstAmount = $totalAmountExclGST * 0.10;
            $totalAmountInclGST = $totalAmountExclGST + $gstAmount;

            $query = "UPDATE invoices SET subtotal = :subtotal, gst_amount = :gstAmount, total_amount = :totalAmount WHERE invoice_id = :invoiceId";
            $stmt = $this->db->prepare($query);
            $stmt->execute([
                'subtotal' => $totalAmountExclGST,
                'gstAmount' => $gstAmount,
                'totalAmount' => $totalAmountInclGST,
                'invoiceId' => $invoiceId
            ]);

            $this->db->commit();
            return $invoiceId;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error generating invoice from jobs: " . $e->getMessage());
            throw $e;
        }
    }

    public function generateInvoiceFromPayload($payload) {
        if (!isset($payload['client_company_id'], $payload['invoice_number'], $payload['invoice_date'], $payload['due_date'], $payload['line_items']) || empty($payload['line_items'])) {
            throw new Exception("Invalid payload: Missing required fields or no line items.");
        }

        try {
            $this->db->beginTransaction();

            // Dynamic insert including optional 'reference'
            $columns = "client_company_id, invoice_number, invoice_date, due_date, status, subtotal, gst_amount, total_amount";
            $placeholders = ":clientId, :invoiceNumber, :invoiceDate, :dueDate, 'DRAFT', :subtotal, :gstAmount, :totalAmount";
            $params = [
                'clientId' => $payload['client_company_id'],
                'invoiceNumber' => $payload['invoice_number'],
                'invoiceDate' => $payload['invoice_date'],
                'dueDate' => $payload['due_date'],
                'subtotal' => $payload['subtotal'],
                'gstAmount' => $payload['gst_amount'],
                'totalAmount' => $payload['total_amount']
            ];
            if ($this->columnExists('invoices', 'reference')) {
                $columns .= ", reference";
                $placeholders .= ", :reference";
                $params['reference'] = isset($payload['reference']) ? $payload['reference'] : null;
            }

            $query = "INSERT INTO invoices ($columns) VALUES ($placeholders)";
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $invoiceId = $this->db->lastInsertId();

            foreach ($payload['line_items'] as $item) {
                if (!isset($item['description'], $item['quantity'], $item['unit_price'], $item['amount'])) {
                    $this->db->rollBack();
                    throw new Exception("Invalid line item: Missing required fields.");
                }

                $query = "INSERT INTO invoice_items (invoice_id, job_id, description"
                    . ($this->columnExists('invoice_items', 'item_name') ? ", item_name" : "")
                    . ", quantity, unit_price, amount"
                    . ($this->columnExists('invoice_items', 'job_expense_id') ? ", job_expense_id" : "")
                    . ($this->columnExists('invoice_items', 'is_xero_linked') ? ", is_xero_linked" : "")
                    . ") VALUES (:invoiceId, :jobId, :description"
                    . ($this->columnExists('invoice_items', 'item_name') ? ", :itemName" : "")
                    . ", :quantity, :unitPrice, :amount"
                    . ($this->columnExists('invoice_items', 'job_expense_id') ? ", :jobExpenseId" : "")
                    . ($this->columnExists('invoice_items', 'is_xero_linked') ? ", :isXeroLinked" : "")
                    . ")";
                $stmt = $this->db->prepare($query);
                $params = [
                    'invoiceId' => $invoiceId,
                    'jobId' => isset($item['job_id']) ? $item['job_id'] : null,
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'unitPrice' => $item['unit_price'],
                    'amount' => $item['amount']
                ];
                if ($this->columnExists('invoice_items', 'item_name')) {
                    $params['itemName'] = isset($item['item_name']) ? $item['item_name'] : null;
                }
                if ($this->columnExists('invoice_items', 'job_expense_id')) {
                    $params['jobExpenseId'] = isset($item['job_expense_id']) ? $item['job_expense_id'] : null;
                }
                if ($this->columnExists('invoice_items', 'is_xero_linked')) {
                    $params['isXeroLinked'] = isset($item['is_xero_linked']) ? ((bool)$item['is_xero_linked'] ? 1 : 0) : 0;
                }
                $stmt->execute($params);
            }

            $this->db->commit();
            return $invoiceId;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error generating invoice from payload: " . $e->getMessage());
            throw $e;
        }
    }

    public function getInvoiceItemsByJobId(int $jobID) {
        try {
            $query = "
                SELECT 
                    ii.invoice_item_id,
                    ii.job_id,
                    ii.description" .
                ($this->columnExists('invoice_items', 'item_name') ? ", ii.item_name" : "") . ",
                    ii.quantity,
                    ii.unit_price,
                    ii.amount,
                    i.invoice_number,
                    i.invoice_date,
                    i.status AS invoice_status,
                    COALESCE(c.name, 'Unknown Client') AS company_name" .
                ($this->columnExists('invoice_items', 'job_expense_id') ? ", ii.job_expense_id" : "") .
                ($this->columnExists('invoice_items', 'is_xero_linked') ? ", ii.is_xero_linked" : "") . "
                FROM invoice_items ii
                INNER JOIN invoices i ON ii.invoice_id = i.invoice_id
                LEFT JOIN companies c ON i.client_company_id = c.companyID
                WHERE ii.job_id = :jobId";
            $stmt = $this->db->prepare($query);
            $stmt->execute(['jobId' => $jobID]);
            $results = $stmt->fetchAll(PDO::FETCH_OBJ);

            $invoiceItems = array_map(function($item) {
                return (object)[
                    'invoice_item_id' => $item->invoice_item_id ?? null,
                    'job_id' => $item->job_id ?? null,
                    'description' => $item->description ?? '',
                    'item_name' => property_exists($item, 'item_name') ? $item->item_name : null,
                    'quantity' => $item->quantity ?? 0,
                    'unit_price' => $item->unit_price ?? 0,
                    'amount' => $item->amount ?? 0,
                    'invoice_number' => $item->invoice_number ?? '',
                    'invoice_date' => $item->invoice_date ?? '',
                    'invoice_status' => $item->invoice_status ?? '',
                    'company_name' => $item->company_name ?? 'Unknown Client',
                    'job_expense_id' => property_exists($item, 'job_expense_id') ? $item->job_expense_id : null,
                    'is_xero_linked' => property_exists($item, 'is_xero_linked') ? (bool)$item->is_xero_linked : false
                ];
            }, $results);

            error_log("InvoiceService: getInvoiceItemsByJobId fetched " . count($invoiceItems) . " invoice items for jobID=$jobID");
            return $invoiceItems;
        } catch (PDOException $e) {
            error_log("InvoiceService: Error fetching invoice items for job $jobID: " . $e->getMessage());
            throw new Exception("Failed to fetch invoice items for job.");
        }
    }

    public function previewInvoiceFromJob($clientCompanyId, $jobId) {
        try {
            $clientName = $this->getClientNameById($clientCompanyId);
            $billableData = $this->getBillableDataForJob($jobId);

            $existingInvoice = $this->getInvoicesByJobId($jobId);
            if (!empty($existingInvoice) && $existingInvoice[0]->status === 'SENT_TO_XERO') {
                $invoiceDetails = $this->getInvoiceDetails($existingInvoice[0]->invoice_id);
                $lineItems = array_map(function($item) {
                    return [
                        'description' => $item->description,
                        'item_name' => property_exists($item, 'item_name') ? $item->item_name : null,
                        'quantity' => $item->quantity,
                        'unit_price' => $item->unit_price,
                        'amount' => $item->amount,
                        'job_id' => $item->job_id,
                        'job_expense_id' => property_exists($item, 'job_expense_id') ? $item->job_expense_id : null,
                        'invoice_item_id' => $item->invoice_item_id,
                        'is_xero_linked' => property_exists($item, 'is_xero_linked') ? (bool)$item->is_xero_linked : true
                    ];
                }, $invoiceDetails->items);

                return (object)[
                    'client_company_id' => $clientCompanyId,
                    'client_name' => $clientName,
                    'invoice_id' => $invoiceDetails->invoice_id,
                    'invoice_number' => $invoiceDetails->invoice_number,
                    'invoice_date' => $invoiceDetails->invoice_date,
                    'due_date' => $invoiceDetails->due_date,
                    'status' => $invoiceDetails->status,
                    'reference' => $invoiceDetails->reference ?? null,
                    'line_items' => $lineItems,
                    'subtotal' => $invoiceDetails->subtotal,
                    'gst_amount' => $invoiceDetails->gst_amount,
                    'total_amount' => $invoiceDetails->total_amount
                ];
            }

            $lineItems = [];
            if ($billableData->total_billable_hours > 0) {
                $amount = $billableData->total_billable_hours * $billableData->billing_rate;
                $lineItems[] = [
                    'description' => "Labour for Job: " . $billableData->job_title,
                    'item_name' => null,
                    'quantity' => $billableData->total_billable_hours,
                    'unit_price' => $billableData->billing_rate,
                    'amount' => $amount,
                    'job_id' => $jobId,
                    'job_expense_id' => null,
                    'is_xero_linked' => false
                ];
            }
            if ($billableData->total_parking_cost > 0) {
                $lineItems[] = [
                    'description' => "Parking for Job: " . $billableData->job_title,
                    'item_name' => null,
                    'quantity' => 1,
                    'unit_price' => $billableData->total_parking_cost,
                    'amount' => $billableData->total_parking_cost,
                    'job_id' => $jobId,
                    'job_expense_id' => property_exists($billableData, 'job_expense_id') ? $billableData->job_expense_id : null,
                    'is_xero_linked' => false
                ];
            }

            if (empty($lineItems)) {
                $lineItems[] = [
                    'description' => "Miscellaneous",
                    'item_name' => null,
                    'quantity' => 1,
                    'unit_price' => 50.00,
                    'amount' => 50.00,
                    'job_id' => $jobId,
                    'job_expense_id' => null,
                    'is_xero_linked' => false
                ];
            }

            $subtotal = array_sum(array_column($lineItems, 'amount'));
            $gstAmount = $subtotal * 0.10;
            $totalAmount = $subtotal + $gstAmount;

            return (object)[
                'client_company_id' => $clientCompanyId,
                'client_name' => $clientName,
                'invoice_id' => null,
                'invoice_number' => 'DRAFT-' . time(),
                'invoice_date' => date('Y-m-d'),
                'due_date' => date('Y-m-d', strtotime('+30 days')),
                'status' => 'DRAFT',
                'reference' => null,
                'line_items' => $lineItems,
                'subtotal' => $subtotal,
                'gst_amount' => $gstAmount,
                'total_amount' => $totalAmount
            ];
        } catch (Exception $e) {
            error_log("Error previewing invoice for job $jobId: " . $e->getMessage());
            return (object)[
                'client_company_id' => $clientCompanyId,
                'client_name' => $this->getClientNameById($clientCompanyId),
                'invoice_id' => null,
                'invoice_number' => 'DRAFT-' . time(),
                'invoice_date' => date('Y-m-d'),
                'due_date' => date('Y-m-d', strtotime('+30 days')),
                'status' => 'DRAFT',
                'line_items' => [],
                'subtotal' => 0,
                'gst_amount' => 0,
                'total_amount' => 0,
                'reference' => null,
                'message' => "Error generating preview: " . $e->getMessage()
            ];
        }
    }

    public function getPaginatedInvoices($limit, $offset) {
        try {
            $query = "
                SELECT 
                    i.invoice_id,
                    i.invoice_number,
                    i.invoice_date,
                    i.due_date,
                    i.status,
                    i.subtotal,
                    i.gst_amount,
                    i.total_amount,
                    c.name AS client_name,
                    GROUP_CONCAT(DISTINCT j.title ORDER BY j.title SEPARATOR ', ') AS job_titles
                FROM invoices i
                LEFT JOIN companies c ON i.client_company_id = c.companyID
                LEFT JOIN invoice_items ii ON i.invoice_id = ii.invoice_id
                LEFT JOIN jobs j ON ii.job_id = j.jobID
                GROUP BY i.invoice_id
                ORDER BY i.invoice_date DESC, i.invoice_id DESC
                LIMIT :limit OFFSET :offset
            ";

            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            $stmt->execute();
            $invoices = $stmt->fetchAll(PDO::FETCH_OBJ);

            error_log("getPaginatedInvoices: Fetched " . count($invoices) . " invoices with job titles, limit=$limit, offset=$offset");
            return $invoices;
        } catch (PDOException $e) {
            error_log("Error in getPaginatedInvoices: " . $e->getMessage());
            throw new Exception("Failed to fetch paginated invoices: " . $e->getMessage());
        }
    }

    public function getInvoiceCount() {
        try {
            $query = "SELECT COUNT(*) FROM invoices";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Error in getInvoiceCount: " . $e->getMessage());
            throw new Exception("Failed to fetch invoice count: " . $e->getMessage());
        }
    }

    public function getInvoiceDetails($invoiceId) {
        if (!is_numeric($invoiceId) || $invoiceId <= 0) {
            throw new Exception("Invalid invoice ID.");
        }

        try {
            $referenceSelect = $this->columnExists('invoices', 'reference') ? "i.reference" : "NULL as reference";
            $query = "
            SELECT 
                i.invoice_id, 
                i.invoice_number, 
                i.invoice_date, 
                i.due_date, 
                i.status, 
                i.subtotal, 
                i.gst_amount, 
                i.total_amount, 
                i.client_company_id,
                i.xero_invoice_id,
                $referenceSelect,
                COALESCE(c.name, 'Unknown Client') as client_name, 
                c.xero_contact_id
            FROM invoices i
            LEFT JOIN companies c ON i.client_company_id = c.companyID
            WHERE i.invoice_id = :invoiceId";
            $stmt = $this->db->prepare($query);
            $stmt->execute(['invoiceId' => $invoiceId]);
            $invoice = $stmt->fetch(PDO::FETCH_OBJ);

            if (!$invoice) {
                throw new Exception("Invoice not found.");
            }

            // Initialize items array to avoid null issues
            $invoice->items = [];

            // Fetch line items with optional fields
            $query = "
            SELECT 
                invoice_item_id, 
                job_id, 
                description" .
                ($this->columnExists('invoice_items', 'item_name') ? ", item_name" : "") . ",
                quantity, 
                unit_price, 
                amount" .
                ($this->columnExists('invoice_items', 'job_expense_id') ? ", job_expense_id" : "") .
                ($this->columnExists('invoice_items', 'is_xero_linked') ? ", is_xero_linked" : "") .
                " FROM invoice_items 
            WHERE invoice_id = :invoiceId";
            $stmt = $this->db->prepare($query);
            $stmt->execute(['invoiceId' => $invoiceId]);
            $items = $stmt->fetchAll(PDO::FETCH_OBJ);

            // Ensure items have all expected fields
            $invoice->items = array_map(function($item) {
                return (object)[
                    'invoice_item_id' => $item->invoice_item_id ?? null,
                    'job_id' => $item->job_id ?? null,
                    'description' => $item->description ?? '',
                    'item_name' => property_exists($item, 'item_name') ? $item->item_name : null,
                    'quantity' => $item->quantity ?? 0,
                    'unit_price' => $item->unit_price ?? 0,
                    'amount' => $item->amount ?? 0,
                    'job_expense_id' => property_exists($item, 'job_expense_id') ? $item->job_expense_id : null,
                    'is_xero_linked' => property_exists($item, 'is_xero_linked') ? (bool)$item->is_xero_linked : false
                ];
            }, $items);

            // Ensure all expected fields are present
            $invoice->client_name = $invoice->client_name ?? 'Unknown Client';
            $invoice->subtotal = $invoice->subtotal ?? 0;
            $invoice->gst_amount = $invoice->gst_amount ?? 0;
            $invoice->total_amount = $invoice->total_amount ?? 0;
            $invoice->invoice_date = $invoice->invoice_date ?? date('Y-m-d');
            $invoice->due_date = $invoice->due_date ?? date('Y-m-d', strtotime('+30 days'));

            error_log("getInvoiceDetails for invoice $invoiceId: Fetched successfully");
            return $invoice;

        } catch (PDOException $e) {
            error_log("Error fetching invoice details for ID $invoiceId: " . $e->getMessage());
            throw new Exception("Failed to fetch invoice details: " . $e->getMessage());
        }
    }

    public function getInvoicesByJobId(int $jobID) {
        try {
            $query = "
                SELECT 
                    i.invoice_id, 
                    i.invoice_number, 
                    i.invoice_date, 
                    i.due_date, 
                    i.status, 
                    i.subtotal, 
                    i.gst_amount, 
                    i.total_amount, 
                    c.name AS client_name
                FROM invoices i
                LEFT JOIN companies c ON i.client_company_id = c.companyID
                WHERE EXISTS (
                    SELECT 1 
                    FROM invoice_items ii 
                    WHERE ii.invoice_id = i.invoice_id 
                    AND ii.job_id = :jobId
                )
                GROUP BY i.invoice_id, i.invoice_number, i.invoice_date, i.due_date, i.status, i.subtotal, i.gst_amount, i.total_amount, c.name";
            $stmt = $this->db->prepare($query);
            $stmt->execute(['jobId' => $jobID]);
            $results = $stmt->fetchAll(PDO::FETCH_OBJ);
            error_log("InvoiceService: getInvoicesByJobId fetched " . count($results) . " invoices for jobID=$jobID");
            return $results;
        } catch (PDOException $e) {
            error_log("InvoiceService: Error fetching invoices for job $jobID: " . $e->getMessage());
            throw new Exception("Failed to fetch invoices for job.");
        }
    }

    public function getJobInvoiceDetails($jobId) {
        try {
            $query = "
                SELECT ii.invoice_item_id, ii.job_id, ii.description" .
                ($this->columnExists('invoice_items', 'item_name') ? ", ii.item_name" : "") . ",
                ii.quantity, ii.unit_price, ii.amount, i.status" .
                ($this->columnExists('invoice_items', 'job_expense_id') ? ", ii.job_expense_id" : "") .
                ($this->columnExists('invoice_items', 'is_xero_linked') ? ", ii.is_xero_linked" : "") . "
                FROM invoice_items ii
                INNER JOIN invoices i ON ii.invoice_id = i.invoice_id
                WHERE ii.job_id = :jobId AND i.status IN ('DRAFT', 'SENT_TO_XERO')";
            $stmt = $this->db->prepare($query);
            $stmt->execute(['jobId' => $jobId]);
            $items = $stmt->fetchAll(PDO::FETCH_OBJ);

            if ($items) {
                return (object)[
                    'line_items' => array_map(function($item) {
                        return [
                            'invoice_item_id' => $item->invoice_item_id,
                            'job_id' => $item->job_id,
                            'description' => $item->description,
                            'item_name' => property_exists($item, 'item_name') ? $item->item_name : null,
                            'quantity' => $item->quantity,
                            'unit_price' => $item->unit_price,
                            'amount' => $item->amount,
                            'job_expense_id' => property_exists($item, 'job_expense_id') ? $item->job_expense_id : null,
                            'is_xero_linked' => property_exists($item, 'is_xero_linked') ? (bool)$item->is_xero_linked : false
                        ];
                    }, $items),
                    'message' => 'Line items retrieved from existing invoice.'
                ];
            }

            $billableData = $this->getBillableDataForJob($jobId);
            $lineItems = [];

            if ($billableData->total_billable_hours > 0) {
                $amount = $billableData->total_billable_hours * $billableData->billing_rate;
                $lineItems[] = [
                    'description' => "Labour for Job: " . $billableData->job_title,
                    'item_name' => null,
                    'quantity' => $billableData->total_billable_hours,
                    'unit_price' => $billableData->billing_rate,
                    'amount' => $amount,
                    'job_id' => $jobId,
                    'job_expense_id' => null,
                    'is_xero_linked' => false
                ];
            }

            if ($billableData->total_parking_cost > 0) {
                $lineItems[] = [
                    'description' => "Parking for Job: " . $billableData->job_title,
                    'item_name' => null,
                    'quantity' => 1,
                    'unit_price' => $billableData->total_parking_cost,
                    'amount' => $billableData->total_parking_cost,
                    'job_id' => $jobId,
                    'job_expense_id' => property_exists($billableData, 'job_expense_id') ? $billableData->job_expense_id : null,
                    'is_xero_linked' => false
                ];
            }

            if (empty($lineItems)) {
                return (object)[
                    'line_items' => [],
                    'message' => 'No billable data found for this job.'
                ];
            }

            return (object)[
                'line_items' => $lineItems,
                'message' => 'Line items generated from billable data.'
            ];
        } catch (PDOException $e) {
            error_log("Error fetching job invoice details for job $jobId: " . $e->getMessage());
            return (object)[
                'line_items' => [],
                'message' => 'Error retrieving job invoice details: ' . $e->getMessage()
            ];
        }
    }

    public function updateInvoiceFromPayload($invoiceId, $payload) {
        if (!isset($payload['client_company_id'], $payload['invoice_number'], $payload['invoice_date'], $payload['due_date'], $payload['line_items']) || empty($payload['line_items'])) {
            throw new Exception("Invalid payload: Missing required fields or no line items.");
        }

        try {
            $query = "SELECT status FROM invoices WHERE invoice_id = :invoiceId";
            $stmt = $this->db->prepare($query);
            $stmt->execute(['invoiceId' => $invoiceId]);
            $invoice = $stmt->fetch(PDO::FETCH_OBJ);

            if (!$invoice) {
                throw new Exception("Invoice not found.");
            }
            if ($invoice->status !== 'DRAFT') {
                throw new Exception("Only DRAFT invoices can be updated.");
            }

            $this->db->beginTransaction();

            // Dynamic SET for optional 'reference'
            $setParts = [
                "client_company_id = :clientId",
                "invoice_number = :invoiceNumber",
                "invoice_date = :invoiceDate",
                "due_date = :dueDate",
                "subtotal = :subtotal",
                "gst_amount = :gstAmount",
                "total_amount = :totalAmount"
            ];
            $params = [
                'clientId' => $payload['client_company_id'],
                'invoiceNumber' => $payload['invoice_number'],
                'invoiceDate' => $payload['invoice_date'],
                'dueDate' => $payload['due_date'],
                'subtotal' => $payload['subtotal'],
                'gstAmount' => $payload['gst_amount'],
                'totalAmount' => $payload['total_amount'],
                'invoiceId' => $invoiceId
            ];
            if ($this->columnExists('invoices', 'reference')) {
                $setParts[] = "reference = :reference";
                $params['reference'] = isset($payload['reference']) ? $payload['reference'] : null;
            }

            $query = "UPDATE invoices SET " . implode(', ', $setParts) . " WHERE invoice_id = :invoiceId";
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);

            $query = "DELETE FROM invoice_items WHERE invoice_id = :invoiceId";
            $stmt = $this->db->prepare($query);
            $stmt->execute(['invoiceId' => $invoiceId]);

            foreach ($payload['line_items'] as $item) {
                if (!isset($item['description'], $item['quantity'], $item['unit_price'], $item['amount'])) {
                    $this->db->rollBack();
                    throw new Exception("Invalid line item: Missing required fields.");
                }
                $query = "INSERT INTO invoice_items (invoice_id, job_id, description"
                    . ($this->columnExists('invoice_items', 'item_name') ? ", item_name" : "")
                    . ", quantity, unit_price, amount"
                    . ($this->columnExists('invoice_items', 'job_expense_id') ? ", job_expense_id" : "")
                    . ($this->columnExists('invoice_items', 'is_xero_linked') ? ", is_xero_linked" : "")
                    . ") VALUES (:invoiceId, :jobId, :description"
                    . ($this->columnExists('invoice_items', 'item_name') ? ", :itemName" : "")
                    . ", :quantity, :unitPrice, :amount"
                    . ($this->columnExists('invoice_items', 'job_expense_id') ? ", :jobExpenseId" : "")
                    . ($this->columnExists('invoice_items', 'is_xero_linked') ? ", :isXeroLinked" : "")
                    . ")";
                $stmt = $this->db->prepare($query);
                $params = [
                    'invoiceId' => $invoiceId,
                    'jobId' => isset($item['job_id']) ? $item['job_id'] : null,
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'unitPrice' => $item['unit_price'],
                    'amount' => $item['amount']
                ];
                if ($this->columnExists('invoice_items', 'item_name')) {
                    $params['itemName'] = isset($item['item_name']) ? $item['item_name'] : null;
                }
                if ($this->columnExists('invoice_items', 'job_expense_id')) {
                    $params['jobExpenseId'] = isset($item['job_expense_id']) ? $item['job_expense_id'] : null;
                }
                if ($this->columnExists('invoice_items', 'is_xero_linked')) {
                    $params['isXeroLinked'] = isset($item['is_xero_linked']) ? ((bool)$item['is_xero_linked'] ? 1 : 0) : 0;
                }
                $stmt->execute($params);
            }

            $this->db->commit();
            return $invoiceId;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error updating invoice $invoiceId: " . $e->getMessage());
            throw $e;
        }
    }

    public function updateInvoiceWithXeroId($localInvoiceId, $xeroInvoiceId, $xeroInvoiceNumber) {
        try {
            $query = "UPDATE invoices SET status = 'SENT_TO_XERO', xero_invoice_id = :xeroInvoiceId, invoice_number = :xeroInvoiceNumber WHERE invoice_id = :localInvoiceId";
            $stmt = $this->db->prepare($query);
            $stmt->execute([
                'xeroInvoiceId' => $xeroInvoiceId,
                'xeroInvoiceNumber' => $xeroInvoiceNumber,
                'localInvoiceId' => $localInvoiceId
            ]);

            if ($this->columnExists('invoice_items', 'is_xero_linked')) {
                $query = "UPDATE invoice_items SET is_xero_linked = 1 WHERE invoice_id = :localInvoiceId";
                $stmt = $this->db->prepare($query);
                $stmt->execute(['localInvoiceId' => $localInvoiceId]);
            }

            return true;
        } catch (PDOException $e) {
            error_log("Error updating invoice with Xero ID: " . $e->getMessage());
            throw new Exception("Failed to update invoice with Xero ID.");
        }
    }

    public function updateCompanyXeroContactId($companyId, $xeroContactId) {
        try {
            $query = "UPDATE companies SET xero_contact_id = :xeroContactId WHERE companyID = :companyId";
            $stmt = $this->db->prepare($query);
            $stmt->execute([
                'xeroContactId' => $xeroContactId,
                'companyId' => $companyId
            ]);
            return true;
        } catch (PDOException $e) {
            error_log("Error updating company Xero contact ID: " . $e->getMessage());
            throw new Exception("Failed to update company Xero contact ID.");
        }
    }

    public function getBillableDataForJob(int $jobId) {
        try {
            $query = "
                SELECT 
                    j.jobID,
                    j.title as job_title,
                    p.billing_rate,
                    COALESCE(SUM(t.total_regular_hours + t.total_overtime_1_5_hours + t.total_overtime_2_0_hours + t.total_travel_time_hours), 0) as total_billable_hours,
                    COALESCE(SUM(t.total_parking_cost), 0) as total_parking_cost,
                    t.job_expense_id
                FROM jobs j
                INNER JOIN projects p ON j.projectID = p.projectID
                LEFT JOIN timesheets t ON j.jobID = t.jobID
                WHERE j.jobID = :jobId
                GROUP BY j.jobID, j.title, p.billing_rate, t.job_expense_id";
            $stmt = $this->db->prepare($query);
            $stmt->execute(['jobId' => $jobId]);
            $result = $stmt->fetch(PDO::FETCH_OBJ);

            if (!$result) {
                throw new Exception("Job not found or no billable data available.");
            }
            return $result;
        } catch (PDOException $e) {
            error_log("Error fetching billable data for job $jobId: " . $e->getMessage());
            throw new Exception("Failed to fetch billable data for job.");
        }
    }

    public function isExpenseLinkedToInvoice($invoiceItemId, $invoiceId) {
        try {
            $query = "SELECT COUNT(*) as count FROM invoice_items WHERE invoice_item_id = :invoiceItemId AND invoice_id = :invoiceId";
            $stmt = $this->db->prepare($query);
            $stmt->execute([
                'invoiceItemId' => $invoiceItemId,
                'invoiceId' => $invoiceId
            ]);
            return $stmt->fetch(PDO::FETCH_OBJ)->count > 0;
        } catch (PDOException $e) {
            error_log("Error checking expense linkage: " . $e->getMessage());
            return false;
        }
    }

    // New method to check if a column exists in a table
    private function columnExists($table, $column) {
        try {
            $query = "SHOW COLUMNS FROM $table LIKE :column";
            $stmt = $this->db->prepare($query);
            $stmt->execute(['column' => $column]);
            return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
        } catch (PDOException $e) {
            error_log("Error checking column $column in table $table: " . $e->getMessage());
            return false;
        }
    }

    public function getMergedInvoicesByJobId(int $jobID): array {
        try {
            error_log("InvoiceService: Starting getMergedInvoicesByJobId for jobID=$jobID");

            $query = "
                SELECT 
                    i.invoice_id,
                    i.invoice_number,
                    i.invoice_date,
                    i.due_date,
                    i.status,
                    i.subtotal,
                    i.gst_amount,
                    i.total_amount,
                    COALESCE(c.name, 'Unknown Client') AS company_name,
                    ii.invoice_item_id,
                    ii.description AS item_description" .
                ($this->columnExists('invoice_items', 'item_name') ? ", ii.item_name" : "") . ",
                    ii.quantity,
                    ii.unit_price,
                    ii.amount AS line_item_amount" .
                ($this->columnExists('invoice_items', 'job_expense_id') ? ", ii.job_expense_id" : "") .
                ($this->columnExists('invoice_items', 'is_xero_linked') ? ", ii.is_xero_linked" : "") . "
                FROM invoices i
                LEFT JOIN companies c ON i.client_company_id = c.companyID
                LEFT JOIN invoice_items ii ON i.invoice_id = ii.invoice_id
                WHERE EXISTS (
                    SELECT 1 
                    FROM invoice_items ii2 
                    WHERE ii2.invoice_id = i.invoice_id 
                    AND ii2.job_id = :jobID
                )
                ORDER BY i.invoice_number, ii.invoice_item_id";

            $stmt = $this->db->prepare($query);
            $stmt->execute(['jobID' => $jobID]);
            $results = $stmt->fetchAll(PDO::FETCH_OBJ);

            $invoices = [];
            $currentInvoiceId = null;
            $currentInvoice = null;

            foreach ($results as $row) {
                if ($row->invoice_id !== $currentInvoiceId) {
                    if ($currentInvoice !== null) {
                        $invoices[] = $currentInvoice;
                    }
                    $currentInvoice = [
                        'invoice_id' => $row->invoice_id,
                        'invoice_number' => $row->invoice_number,
                        'invoice_date' => $row->invoice_date,
                        'due_date' => $row->due_date,
                        'status' => $row->status,
                        'subtotal' => $row->subtotal,
                        'gst_amount' => $row->gst_amount,
                        'total_amount' => $row->total_amount,
                        'company_name' => $row->company_name,
                        'line_items' => []
                    ];
                    $currentInvoiceId = $row->invoice_id;
                }

                if ($row->invoice_item_id) {
                    $currentInvoice['line_items'][] = [
                        'invoice_item_id' => $row->invoice_item_id,
                        'description' => $row->item_description,
                        'item_name' => property_exists($row, 'item_name') ? $row->item_name : null,
                        'quantity' => $row->quantity,
                        'unit_price' => $row->unit_price,
                        'amount' => $row->line_item_amount,
                        'job_expense_id' => property_exists($row, 'job_expense_id') ? $row->job_expense_id : null,
                        'is_xero_linked' => property_exists($row, 'is_xero_linked') ? (bool)$row->is_xero_linked : false
                    ];
                }
            }

            if ($currentInvoice !== null) {
                $invoices[] = $currentInvoice;
            }

            error_log("InvoiceService: getMergedInvoicesByJobId completed with " . count($invoices) . " invoices for jobID=$jobID");
            return $invoices;
        } catch (PDOException $e) {
            error_log("InvoiceService: Error in getMergedInvoicesByJobId for jobID=$jobID: " . $e->getMessage());
            throw new Exception("Failed to fetch merged invoices for job.");
        }
    }

    // Delete an invoice (only if DRAFT)
    public function deleteInvoice(int $invoiceId): bool {
        try {
            $stmt = $this->db->prepare("SELECT status FROM invoices WHERE invoice_id = :id");
            $stmt->execute(['id' => $invoiceId]);
            $row = $stmt->fetch(PDO::FETCH_OBJ);

            if (!$row) {
                throw new Exception("Invoice not found.");
            }
            if ($row->status !== 'DRAFT') {
                throw new Exception("Only DRAFT invoices can be deleted.");
            }

            $this->db->beginTransaction();

            $delItems = $this->db->prepare("DELETE FROM invoice_items WHERE invoice_id = :id");
            $delItems->execute(['id' => $invoiceId]);

            $delInv = $this->db->prepare("DELETE FROM invoices WHERE invoice_id = :id");
            $delInv->execute(['id' => $invoiceId]);

            $this->db->commit();
            error_log("InvoiceService: Deleted invoice $invoiceId (DRAFT).");
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("InvoiceService: Error deleting invoice $invoiceId: " . $e->getMessage());
            throw $e;
        }
    }
}
?>