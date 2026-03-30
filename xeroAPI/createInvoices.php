<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/TokenStorage.php';
require_once __DIR__ . '/TokenRefresh.php';
require_once __DIR__ . '/../service/InvoiceService.php';

use XeroAPI\XeroPHP\Api\AccountingApi;
use XeroAPI\XeroPHP\Configuration;
use XeroAPI\XeroPHP\Models\Accounting\Invoice;
use XeroAPI\XeroPHP\Models\Accounting\Invoices;
use XeroAPI\XeroPHP\Models\Accounting\LineItem;
use XeroAPI\XeroPHP\Models\Accounting\LineAmountTypes;
use XeroAPI\XeroPHP\Models\Accounting\Contact;

// Initialize services
session_start();
$invoiceService = new InvoiceService();
$store = new TokenStorage();
$refresh = new TokenRefresh();

error_log("createInvoices: Starting invoice creation process at " . date('Y-m-d H:i:s'));

// Check Xero tokens
$access_token = $store->get(null, 'access_token');
$refresh_token = $store->get(null, 'refresh_token');
$xero_tenant_id = $store->get(null, 'xero_tenant_id');

error_log("createInvoices: Access token - " . ($access_token ? 'Present' : 'Missing'));
error_log("createInvoices: Xero tenant ID - " . ($xero_tenant_id ? $xero_tenant_id : 'Missing'));

if (empty($access_token) || empty($xero_tenant_id)) {
    error_log("createInvoices: Xero not connected - Redirecting to authorization.php");
    $_SESSION['error'] = "Xero not connected. Please connect via the dashboard.";
    header("Location: invoices.php");
    exit;
}

// Refresh token if needed
$access_token = $refresh->checkToken($access_token, $refresh_token);
if (!$access_token) {
    error_log("createInvoices: Failed to refresh Xero access token - Redirecting to authorization.php");
    $_SESSION['error'] = "Failed to refresh Xero access token. Please reconnect.";
    header("Location: invoices.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    if (!isset($_POST['invoice_ids']) || empty($_POST['invoice_ids'])) {
        error_log("createInvoices: No invoice_ids provided in POST request");
        $_SESSION['error'] = "No invoices selected. Please select at least one approved invoice.";
        header("Location: invoices.php");
        exit;
    }

    error_log("createInvoices: Received POST request with invoice_ids: " . print_r($_POST['invoice_ids'], true));
    $invoice_ids = array_map('intval', $_POST['invoice_ids']);
    $invoicesToCreate = [];
    $invoiceIdMap = [];
    $failedInvoices = [];

    // Initialize Xero API
    $config = Configuration::getDefaultConfiguration()->setAccessToken($access_token);
    $apiInstance = new AccountingApi(new \GuzzleHttp\Client(), $config);

    foreach ($invoice_ids as $index => $id) {
        error_log("createInvoices: Processing invoice ID $id");
        $dbInvoice = $invoiceService->getInvoiceDetails($id);
        if (!$dbInvoice || isset($dbInvoice['error'])) {
            error_log("createInvoices: Invoice ID $id not found in database");
            $failedInvoices[$id] = "Not found in database.";
            continue;
        }

        // Validate invoice status
        if ($dbInvoice['status'] !== 'Approved') {
            error_log("createInvoices: Invoice ID $id is not Approved (status: {$dbInvoice['status']})");
            $failedInvoices[$id] = "Only approved invoices can be created in Xero.";
            continue;
        }

        // Validate invoice_created
        if ($dbInvoice['invoice_created'] === 'SUCCESS') {
            error_log("createInvoices: Invoice ID $id already created in Xero");
            $failedInvoices[$id] = "Already created in Xero.";
            continue;
        }

        // Validate required fields
        if (!isset($dbInvoice['contact_name']) || !isset($dbInvoice['contact_email']) ||
            !isset($dbInvoice['date']) || !isset($dbInvoice['due_date']) || !isset($dbInvoice['total'])) {
            error_log("createInvoices: Missing required fields for invoice ID $id: " . print_r($dbInvoice, true));
            $failedInvoices[$id] = "Missing required fields (contact_name, contact_email, date, due_date, or total).";
            continue;
        }

        // Validate contact_email format
        if (!filter_var($dbInvoice['contact_email'], FILTER_VALIDATE_EMAIL)) {
            error_log("createInvoices: Invalid contact_email for invoice ID $id: " . $dbInvoice['contact_email']);
            $failedInvoices[$id] = "Invalid contact email address.";
            continue;
        }

        // Validate json_payload
        if (!isset($dbInvoice['json_payload']) || !is_array($dbInvoice['json_payload']) || empty($dbInvoice['json_payload'])) {
            error_log("createInvoices: Missing or invalid json_payload for invoice ID $id");
            $failedInvoices[$id] = "Missing or invalid invoice details (json_payload).";
            continue;
        }

        $payload = $dbInvoice['json_payload'];
        if (!isset($payload['line_items']) || !is_array($payload['line_items']) || empty($payload['line_items'])) {
            error_log("createInvoices: Invalid or missing line_items for invoice ID $id");
            $failedInvoices[$id] = "Missing or invalid line items.";
            continue;
        }

        // Validate line item fields
        $lineItemData = $payload['line_items'][0];
        if (!isset($lineItemData['description']) || !isset($lineItemData['quantity']) ||
            !isset($lineItemData['unit_amount']) || !isset($lineItemData['account_code'])) {
            error_log("createInvoices: Incomplete line item data for invoice ID $id: " . print_r($lineItemData, true));
            $failedInvoices[$id] = "Incomplete line item data (missing description, quantity, unit_amount, or account_code).";
            continue;
        }

        // Check or create contact
        $contactName = $dbInvoice['contact_name'];
        $contactEmail = $dbInvoice['contact_email'];
        $where = 'Name=="' . addslashes($contactName) . '"';
        try {
            $contacts = $apiInstance->getContacts($xero_tenant_id, null, $where);
            $createdContact = count($contacts->getContacts()) > 0 ? $contacts->getContacts()[0] : null;

            if (!$createdContact) {
                $contact = new Contact();
                $contact->setName($contactName)
                    ->setEmailAddress($contactEmail)
                    ->setFirstName(explode(' ', $contactName)[0] ?? 'Unknown')
                    ->setLastName(explode(' ', $contactName)[1] ?? '')
                    ->setContactStatus('ACTIVE');
                $apiResponse = $apiInstance->createContacts($xero_tenant_id, ['contacts' => [$contact]]);
                $createdContact = $apiResponse->getContacts()[0];
                error_log("createInvoices: Created new contact for invoice ID $id: {$createdContact->getName()}, Email: {$contactEmail}, ID: {$createdContact->getContactId()}");
            } else {
                error_log("createInvoices: Found existing contact for invoice ID $id: {$createdContact->getName()}, Email: {$createdContact->getEmailAddress()}, ID: {$createdContact->getContactId()}");
            }
        } catch (\XeroAPI\XeroPHP\ApiException $e) {
            error_log("createInvoices: Failed to create/find contact for invoice ID $id: " . $e->getMessage());
            $failedInvoices[$id] = "Failed to create/find contact: " . htmlspecialchars($e->getMessage());
            continue;
        }

        // Create invoice
        $invoice = new Invoice();
        $invoice->setType('ACCREC')
            ->setStatus('AUTHORISED')
            ->setLineAmountTypes(LineAmountTypes::EXCLUSIVE)
            ->setContact($createdContact)
            ->setDate(new \DateTime($dbInvoice['date'], new \DateTimeZone('UTC')))
            ->setDueDate(new \DateTime($dbInvoice['due_date'], new \DateTimeZone('UTC')))
            ->setTotal((float)$dbInvoice['total']);

        $lineItem = new LineItem();
        $lineItem->setDescription($lineItemData['description'])
            ->setQuantity((float)$lineItemData['quantity'])
            ->setUnitAmount((float)$lineItemData['unit_amount'])
            ->setAccountCode($lineItemData['account_code']);
        $invoice->setLineItems([$lineItem]);

        $invoicesToCreate[] = $invoice;
        $invoiceIdMap[$index] = $id;
        error_log("createInvoices: Added invoice ID $id to creation list at index $index");
    }

    if (!empty($invoicesToCreate)) {
        error_log("createInvoices: Attempting to create " . count($invoicesToCreate) . " invoices in Xero");
        try {
            $invoices = new Invoices();
            $invoices->setInvoices($invoicesToCreate);
            $apiResponse = $apiInstance->createInvoices($xero_tenant_id, $invoices);

            $createdInvoices = $apiResponse->getInvoices();
            $_SESSION['message'] = "Successfully created " . count($createdInvoices) . " invoice(s) in Xero.";
            error_log("createInvoices: Successfully created invoices: " . json_encode(array_map(fn($i) => $i->getInvoiceId(), $createdInvoices)));

            foreach ($createdInvoices as $index => $xeroInvoice) {
                $localInvoiceId = $invoiceIdMap[$index] ?? null;
                if ($localInvoiceId) {
                    $xeroInvoiceNumber = $xeroInvoice->getInvoiceNumber();
                    if ($xeroInvoiceNumber) {
                        try {
                            $dbInvoice = $invoiceService->getInvoiceDetails($localInvoiceId);
                            $dbInvoice['invoice_number'] = $xeroInvoiceNumber;
                            $dbInvoice['invoice_created'] = 'SUCCESS';
                            $invoiceService->updateInvoice($localInvoiceId, $dbInvoice);
                            error_log("createInvoices: Updated invoice ID $localInvoiceId with Xero invoice number $xeroInvoiceNumber");
                        } catch (Exception $e) {
                            error_log("createInvoices: Failed to update invoice ID $localInvoiceId: " . $e->getMessage());
                            $failedInvoices[$localInvoiceId] = "Failed to update database: " . htmlspecialchars($e->getMessage());
                        }
                    } else {
                        error_log("createInvoices: Xero invoice number not found for invoice ID $localInvoiceId");
                        $invoiceService->updateInvoiceStatus($localInvoiceId, 'FAILED');
                        $failedInvoices[$localInvoiceId] = "Xero invoice number not generated.";
                    }
                }
            }
        } catch (\XeroAPI\XeroPHP\ApiException $e) {
            error_log("createInvoices: Xero API Error: " . $e->getMessage());
            $failedInvoices[0] = "Xero API error: " . htmlspecialchars($e->getMessage());
            foreach ($invoice_ids as $id) {
                $invoiceService->updateInvoiceStatus($id, 'FAILED');
                error_log("createInvoices: Marked invoice ID $id as FAILED due to Xero API error");
            }
        } catch (Exception $e) {
            error_log("createInvoices: General Error: " . $e->getMessage());
            $failedInvoices[0] = "General error: " . htmlspecialchars($e->getMessage());
            foreach ($invoice_ids as $id) {
                $invoiceService->updateInvoiceStatus($id, 'FAILED');
                error_log("createInvoices: Marked invoice ID $id as FAILED due to general error");
            }
        }
    } else {
        error_log("createInvoices: No valid invoices to create. Failed invoices: " . print_r($failedInvoices, true));
    }

    // Set error message if any invoices failed
    if (!empty($failedInvoices)) {
        $errorMessages = [];
        foreach ($failedInvoices as $id => $reason) {
            $errorMessages[] = $id ? "Invoice ID $id: $reason" : $reason;
        }
        $_SESSION['error'] = implode("\n", $errorMessages);
        error_log("createInvoices: Set error message: " . $_SESSION['error']);
    }

    // Redirect to invoices.php
    header("Location: ../pages/accountant/invoices.php");
    exit;
} else {
    error_log("createInvoices: Invalid request - Missing action or invoice_ids");
    $_SESSION['error'] = "Invalid request. Please select approved invoices to create.";
    header("Location: invoices.php");
    exit;
}
?>