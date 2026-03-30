<?php
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../service/JobService.php';
require_once __DIR__ . '/../service/PayRunService.php';
require_once __DIR__ . '/../service/PurchaseOrderService.php';
require_once __DIR__ . '/../service/InvoiceService.php';

class PRService {
    private $db;
    private $jobService;
    private $payRunService;
    private $poService;
    private $invoiceService;

    public function __construct() {
        $this->db = new Database();
        $this->jobService = new JobService();
        $this->payRunService = new PayRunService();
        $this->poService = new PurchaseOrderService();
        $this->invoiceService = new InvoiceService();
    }

    public function getProfitabilityReport($startDate, $endDate) {
        // Validate dates (as of June 25, 2025, 04:18 PM +0530)
        $startDate = date('Y-m-d', strtotime($startDate));
        $endDate = date('Y-m-d', strtotime($endDate));
        if ($startDate > $endDate) {
            throw new Exception('Start date must be before end date');
        }

        // Fetch data for each category
        $jobs = $this->getJobsInDateRange($startDate, $endDate);
        $payruns = $this->getPayrunsInDateRange($startDate, $endDate);
        $purchaseOrders = $this->getPurchaseOrdersInDateRange($startDate, $endDate);
        $invoices = $this->getInvoicesInDateRange($startDate, $endDate);

        return [
            'jobs' => $jobs,
            'payruns' => $payruns,
            'purchase_orders' => $purchaseOrders,
            'invoices' => $invoices
        ];
    }

    private function getJobsInDateRange($startDate, $endDate) {
        // Note: 'total_cost' is excluded from display as per request, using 0.00 as placeholder.
        // To calculate actual cost, consider joining with payslip_lines or purchase_order_items if applicable.
        $sql = "SELECT jobID, title, 0.00 AS total_cost FROM jobs WHERE date BETWEEN :startDate AND :endDate AND jobStatus = 'Completed'";
        $stmt = $this->db->prepare($sql);
        if ($stmt === false) {
            throw new Exception('Prepare failed for jobs query');
        }
        $stmt->execute(['startDate' => $startDate, 'endDate' => $endDate]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getPayrunsInDateRange($startDate, $endDate) {
        // Calculate total_gross by joining with payslips and summing gross_amount
        $sql = "SELECT pr.pay_run_id, pr.period_start_date, pr.period_end_date, COALESCE(SUM(p.gross_amount), 0) AS total_gross 
                FROM pay_runs pr 
                LEFT JOIN payslips p ON p.pay_run_id = pr.pay_run_id 
                WHERE pr.period_start_date BETWEEN :startDate AND :endDate 
                GROUP BY pr.pay_run_id, pr.period_start_date, pr.period_end_date";
        $stmt = $this->db->prepare($sql);
        if ($stmt === false) {
            throw new Exception('Prepare failed for payruns query');
        }
        $stmt->execute(['startDate' => $startDate, 'endDate' => $endDate]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getPurchaseOrdersInDateRange($startDate, $endDate) {
        // Use 'name' from companies table as company_name
        $sql = "SELECT po.po_number, c.name AS company_name, po.total_amount 
                FROM purchase_orders po 
                JOIN companies c ON po.company_id = c.companyID 
                WHERE po_date BETWEEN :startDate AND :endDate";
        $stmt = $this->db->prepare($sql);
        if ($stmt === false) {
            throw new Exception('Prepare failed for purchase orders query');
        }
        $stmt->execute(['startDate' => $startDate, 'endDate' => $endDate]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getInvoicesInDateRange($startDate, $endDate) {
        // Use 'name' from companies table as client_name
        $sql = "SELECT i.invoice_number, c.name AS client_name, i.total_amount 
                FROM invoices i 
                JOIN companies c ON i.client_company_id = c.companyID 
                WHERE invoice_date BETWEEN :startDate AND :endDate";
        $stmt = $this->db->prepare($sql);
        if ($stmt === false) {
            throw new Exception('Prepare failed for invoices query');
        }
        $stmt->execute(['startDate' => $startDate, 'endDate' => $endDate]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>