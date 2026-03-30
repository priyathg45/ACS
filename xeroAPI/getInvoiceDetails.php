<?php
require_once __DIR__ . '/../service/InvoiceService.php';

header('Content-Type: application/json');

try {
    $invoiceId = filter_input(INPUT_GET, 'invoice_id', FILTER_VALIDATE_INT);
    if ($invoiceId === false) {
        echo json_encode(['error' => 'Invalid invoice ID']);
        exit;
    }

    $invoiceService = new InvoiceService();
    $invoice = $invoiceService->getInvoiceDetails($invoiceId);

    // Normalize is_approved to boolean
    if (isset($invoice['is_approved'])) {
        $invoice['is_approved'] = (bool)$invoice['is_approved'];
    }

    echo json_encode($invoice);
} catch (Exception $e) {
    error_log("getInvoiceDetails: Failed to fetch invoice $invoiceId: " . $e->getMessage());
    echo json_encode(['error' => htmlspecialchars($e->getMessage())]);
}
?>