<?php
require_once __DIR__ . '/../../service/InvoiceService.php';

header('Content-Type: application/json');

try {
    $invoiceId = filter_input(INPUT_GET, 'invoice_id', FILTER_VALIDATE_INT);
    if ($invoiceId === false || $invoiceId <= 0) {
        error_log("get_invoice: Invalid invoice ID provided: " . $_GET['invoice_id']);
        echo json_encode(['success' => false, 'message' => 'Invalid invoice ID']);
        exit;
    }

    $invoiceService = new InvoiceService();
    $invoice = $invoiceService->getInvoiceDetails($invoiceId);

    if (!$invoice) {
        error_log("get_invoice: Invoice $invoiceId not found");
        echo json_encode(['success' => false, 'message' => 'Invoice not found']);
        exit;
    }

    // Ensure status is set
    $invoice->status = $invoice->status ?? 'DRAFT';
    // Normalize is_approved to boolean if present
    if (isset($invoice->is_approved)) {
        $invoice->is_approved = (bool)$invoice->is_approved;
    }

    error_log("get_invoice: Fetched details for invoice $invoiceId");
    echo json_encode(['success' => true, 'details' => $invoice]);
} catch (Exception $e) {
    error_log("get_invoice: Failed to fetch invoice $invoiceId: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error retrieving invoice details: ' . htmlspecialchars($e->getMessage())]);
}
?>