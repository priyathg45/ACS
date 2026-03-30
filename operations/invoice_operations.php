<?php
set_time_limit(300);
ini_set('display_errors', 1); error_reporting(E_ALL);
session_start();

require_once __DIR__ . '/../service/InvoiceService.php';
// Include Xero files only when sending an invoice
if (isset($_POST['action']) && $_POST['action'] === 'send_invoice_to_xero') {
    require_once __DIR__ . '/../vendor/autoload.php';
    require_once __DIR__ . '/../xeroAPI/TokenStorage.php';
    require_once __DIR__ . '/../xeroAPI/TokenRefresh.php';
    require_once __DIR__ . '/../service/PurchaseOrderService.php';
}

use Dotenv\Dotenv;
use XeroAPI\XeroPHP\ApiException;
use XeroAPI\XeroPHP\Models\Accounting\Invoice;
use XeroAPI\XeroPHP\Models\Accounting\LineItem;
use XeroAPI\XeroPHP\Models\Accounting\Contact;
use XeroAPI\XeroPHP\Models\Accounting\Invoices;

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$invoiceService = new InvoiceService();

switch ($action) {
    case 'get_all_jobs_for_client':
        $clientId = $_GET['client_id'] ?? null;
        if (!$clientId) {
            echo json_encode(['success' => false, 'message' => 'Client ID not provided.']);
            exit;
        }
        try {
            $jobs = $invoiceService->getAllJobsForClient((int)$clientId);
            echo json_encode(['success' => true, 'jobs' => $jobs]);
        } catch (Exception $e) {
            error_log("Error in get_all_jobs_for_client: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Error fetching jobs: ' . $e->getMessage()]);
        }
        break;

    case 'generate_invoice':
        $payload = isset($_POST['payload']) ? json_decode($_POST['payload'], true) : null;
        $clientId = $_POST['client_id'] ?? null;
        $jobIds = $_POST['job_ids'] ?? [];

        if ($payload) {
            try {
                $newInvoiceId = $invoiceService->generateInvoiceFromPayload($payload);
                $generatedInvoiceDetails = $invoiceService->getInvoiceDetails($newInvoiceId);
                echo json_encode(['success' => true, 'message' => 'Draft invoice generated successfully!', 'invoice_id' => $newInvoiceId, 'invoice' => $generatedInvoiceDetails]);
            } catch (Exception $e) {
                error_log("Invoice generation from payload failed: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Error generating invoice: ' . $e->getMessage()]);
            }
        } else if ($clientId && !empty($jobIds)) {
            try {
                $newInvoiceId = $invoiceService->generateInvoiceFromJobs($clientId, $jobIds);
                $generatedInvoiceDetails = $invoiceService->getInvoiceDetails($newInvoiceId);
                echo json_encode(['success' => true, 'message' => 'Draft invoice generated successfully!', 'invoice_id' => $newInvoiceId, 'invoice' => $generatedInvoiceDetails]);
            } catch (Exception $e) {
                error_log("Invoice generation failed: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Error generating invoice: ' . $e->getMessage()]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Payload or Client ID and at least one Job ID are required.']);
        }
        break;

    case 'get_invoices':
        try {
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $limit = 15;
            $offset = ($page - 1) * $limit;
            $invoices = $invoiceService->getPaginatedInvoices($limit, $offset);
            $total = $invoiceService->getInvoiceCount();
            $validInvoices = array_filter($invoices, function($invoice) {
                if (!isset($invoice->invoice_id, $invoice->invoice_number, $invoice->client_name, $invoice->invoice_date, $invoice->status)) {
                    error_log("Invalid invoice in get_invoices: " . json_encode($invoice));
                    return false;
                }
                $invoice->job_titles = $invoice->job_titles ?? '';
                return true;
            });
            error_log("get_invoices: Fetched " . count($validInvoices) . " valid invoices out of " . count($invoices) . ", page $page, limit $limit");
            echo json_encode([
                'success' => true,
                'invoices' => array_values($validInvoices),
                'pagination' => ['current_page' => $page, 'total_pages' => ceil($total / $limit)]
            ]);
        } catch (Exception $e) {
            error_log("Error in get_invoices: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Error fetching invoices: ' . $e->getMessage()]);
        }
        break;

    case 'get_invoice_details':
        try {
            $invoiceId = $_GET['id'] ?? null;
            if (!$invoiceId) throw new Exception("Invoice ID required.");
            $details = $invoiceService->getInvoiceDetails($invoiceId);
            if (!$details) throw new Exception("Invoice not found.");

            $response = [
                'success' => true,
                'invoice' => [
                    'invoice_id' => $details->invoice_id ?? null,
                    'invoice_number' => $details->invoice_number ?? '',
                    'invoice_date' => $details->invoice_date ?? date('Y-m-d'),
                    'due_date' => $details->due_date ?? date('Y-m-d', strtotime('+30 days')),
                    'status' => $details->status ?? 'DRAFT',
                    'client_company_id' => $details->client_company_id ?? '',
                    'client_name' => $details->client_name ?? 'Unknown Client',
                    'subtotal' => $details->subtotal ?? 0,
                    'gst_amount' => $details->gst_amount ?? 0,
                    'total_amount' => $details->total_amount ?? 0,
                    'xero_invoice_id' => $details->xero_invoice_id ?? null,
                    'xero_contact_id' => $details->xero_contact_id ?? null,
                    'reference' => $details->reference ?? null,
                    'items' => array_map(function($item) {
                        return [
                            'invoice_item_id' => $item->invoice_item_id ?? null,
                            'job_id' => $item->job_id ?? null,
                            'description' => $item->description ?? '',
                            'item_name' => $item->item_name ?? null,
                            'quantity' => $item->quantity ?? 0,
                            'unit_price' => $item->unit_price ?? 0,
                            'amount' => $item->amount ?? 0,
                            'job_expense_id' => $item->job_expense_id ?? null,
                            'is_xero_linked' => $item->is_xero_linked ?? false
                        ];
                    }, $details->items ?? [])
                ]
            ];
            error_log("get_invoice_details for invoice $invoiceId: " . json_encode($response));
            echo json_encode($response);
        } catch (Exception $e) {
            error_log("Error in get_invoice_details for invoice " . ($_GET['id'] ?? 'unknown') . ": " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Error retrieving invoice details: ' . $e->getMessage()]);
        }
        break;

    case 'get_job_invoice_details':
        try {
            $jobId = $_GET['job_id'] ?? null;
            if (!$jobId) throw new Exception("Job ID required.");
            $details = $invoiceService->getJobInvoiceDetails($jobId);
            error_log("get_job_invoice_details for job $jobId: " . json_encode($details));
            if (!$details || empty($details->line_items)) {
                echo json_encode(['success' => false, 'message' => $details->message ?? 'No line items found for this job.']);
            } else {
                echo json_encode(['success' => true, 'line_items' => $details->line_items, 'message' => $details->message ?? 'Line items retrieved successfully.']);
            }
        } catch (Exception $e) {
            error_log("Error in get_job_invoice_details: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Error retrieving job details: ' . $e->getMessage() ]);
        }
        break;

    case 'preview_invoice':
        try {
            $clientId = $_GET['client_id'] ?? null;
            $jobId = $_GET['job_id'] ?? null;
            if (!$clientId || !$jobId) throw new Exception("Client ID and Job ID required.");

            $preview = $invoiceService->previewInvoiceFromJob((int)$clientId, (int)$jobId);

            error_log("preview_invoice for job $jobId: " . json_encode($preview));
            if (!$preview || empty($preview->line_items)) {
                echo json_encode(['success' => true, 'preview' => (object)[
                    'client_company_id' => $clientId,
                    'client_name' => $invoiceService->getClientNameById($clientId),
                    'invoice_id' => null,
                    'invoice_number' => 'DRAFT-' . time(),
                    'invoice_date' => date('Y-m-d'),
                    'due_date' => date('Y-m-d', strtotime('+30 days')),
                    'status' => 'DRAFT',
                    'line_items' => [],
                    'subtotal' => 0,
                    'gst_amount' => 0,
                    'total_amount' => 0,
                    'is_xero_linked' => false,
                    'reference' => null
                ], 'message' => 'No job expenses found for this job. A blank invoice preview has been generated.']);
            } else {
                echo json_encode(['success' => true, 'preview' => $preview, 'message' => $preview->status === 'SENT_TO_XERO' ? 'This invoice has been sent to Xero. You can add new line items to create a new draft invoice.' : 'Invoice preview generated successfully.']);
            }
        } catch (Exception $e) {
            error_log("Error in preview_invoice: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Error generating invoice preview: ' . $e->getMessage()]);
        }
        break;

    case 'send_invoice_to_xero':
        $localInvoiceId = $_POST['invoice_id'] ?? null;
        if (!$localInvoiceId) {
            echo json_encode(['success' => false, 'message' => 'Invoice ID not provided.']);
            exit;
        }

        try {
            $dotenv = Dotenv::createImmutable(__DIR__ . '/../'); $dotenv->load();
            $store = new TokenStorage(); $refresh = new TokenRefresh();
            $access_token = $refresh->checkToken($store->get(null, 'access_token'), $store->get(null, 'refresh_token'));
            $xero_tenant_id = $store->get(null, 'xero_tenant_id');
            if (!$access_token || !$xero_tenant_id) throw new Exception("Not connected to Xero.");

            $config = XeroAPI\XeroPHP\Configuration::getDefaultConfiguration()->setAccessToken($access_token);
            $accountingApi = new XeroAPI\XeroPHP\Api\AccountingApi(new GuzzleHttp\Client(), $config);

            $invoice = $invoiceService->getInvoiceDetails($localInvoiceId);
            if (!$invoice) throw new Exception("Local Invoice not found.");
            if ($invoice->status !== 'DRAFT') throw new Exception("This invoice's status is '{$invoice->status}' and it cannot be sent to Xero again.");

            $xeroContactId = $invoice->xero_contact_id;
            $xeroContact = null;

            if (!empty($xeroContactId)) {
                try {
                    $xeroContact = $accountingApi->getContact($xero_tenant_id, $xeroContactId)->getContacts()[0];
                } catch (ApiException $e) {
                    if ($e->getCode() == 404) {
                        $invoiceService->updateCompanyXeroContactId($invoice->client_company_id, null);
                        $xeroContactId = null;
                    } else {
                        throw $e;
                    }
                }
            }

            if (empty($xeroContact)) {
                $where = 'Name=="' . addslashes($invoice->client_name) . '"';
                $contacts = $accountingApi->getContacts($xero_tenant_id, null, $where)->getContacts();

                if (!empty($contacts)) {
                    $xeroContact = $contacts[0];
                } else {
                    $newContactRequest = new Contact(['name' => $invoice->client_name]);
                    $xeroContact = $accountingApi->createContacts($xero_tenant_id, ['contacts' => [$newContactRequest]])->getContacts()[0];
                }

                $invoiceService->updateCompanyXeroContactId($invoice->client_company_id, $xeroContact->getContactID());
            }

            // Build Xero LineItems, mapping our saved item_name to Xero ItemCode when possible
            $lineItems = [];
            foreach ($invoice->items as $item) {
                $lineItemData = [
                    'description'  => $item->description,
                    'quantity'     => $item->quantity,
                    'unit_amount'  => $item->unit_price,
                    'account_code' => '200'
                ];

                // If an item_name is present, try to set the Xero Item Code so the "Item" column is populated
                if (!empty($item->item_name)) {
                    try {
                        // Prefer a Code match
                        $where = 'Code=="' . addslashes($item->item_name) . '"';
                        $found = $accountingApi->getItems($xero_tenant_id, null, $where)->getItems();

                        // Fallback: some orgs may use Name rather than Code to store a recognizable label
                        if (empty($found)) {
                            $where = 'Name=="' . addslashes($item->item_name) . '"';
                            $found = $accountingApi->getItems($xero_tenant_id, null, $where)->getItems();
                        }

                        if (!empty($found)) {
                            // Use the item's Code for the line so Xero shows it in the "Item" column
                            $lineItemData['item_code'] = $found[0]->getCode();
                        } else {
                            // If not found, proceed without item_code (Xero will still accept the line with description)
                            error_log("Xero Items lookup: no item found for '{$item->item_name}', sending line without item_code.");
                        }
                    } catch (Exception $e) {
                        error_log("Xero Items lookup failed for '{$item->item_name}': " . $e->getMessage());
                    }
                }

                $lineItems[] = new LineItem($lineItemData);
            }

            $xeroInvoice = new Invoice([
                'type'       => 'ACCREC',
                'contact'    => $xeroContact,
                'date'       => new DateTime($invoice->invoice_date),
                'due_date'   => new DateTime($invoice->due_date),
                'line_items' => $lineItems,
                'status'     => 'DRAFT',
                'reference'  => $invoice->reference ?? null
            ]);

            $invoicesToCreate = new Invoices();
            $invoicesToCreate->setInvoices([$xeroInvoice]);

            $result = $accountingApi->createInvoices($xero_tenant_id, $invoicesToCreate, true);
            $createdXeroInvoice = $result->getInvoices()[0];
            $xeroInvoiceId = $createdXeroInvoice->getInvoiceID();
            $xeroInvoiceNumber = $createdXeroInvoice->getInvoiceNumber();

            $invoiceService->updateInvoiceWithXeroId($localInvoiceId, $xeroInvoiceId, $xeroInvoiceNumber);

            echo json_encode(['success' => true, 'message' => "Successfully sent Invoice {$xeroInvoiceNumber} to Xero!"]);
        } catch (ApiException $e) {
            $responseBody = $e->getResponseBody();
            $decodedBody = json_decode($responseBody);
            $errorMessage = $decodedBody->Elements[0]->ValidationErrors[0]->Message ?? ($decodedBody->Detail ?? $e->getMessage());
            error_log("Xero API error in send_invoice_to_xero: " . $errorMessage);
            echo json_encode(['success' => false, 'message' => "Xero API Error: " . $errorMessage]);
        } catch (Exception $e) {
            error_log("Error in send_invoice_to_xero: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => "An error occurred: " . $e->getMessage()]);
        }
        break;

    case 'save_invoice':
        if (!isset($_POST['payload'])) {
            echo json_encode(['success' => false, 'message' => 'No payload provided']);
            exit;
        }
        $payload = json_decode($_POST['payload'], true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            echo json_encode(['success' => false, 'message' => 'Invalid JSON payload']);
            exit;
        }
        try {
            if (isset($payload['invoice_id']) && is_numeric($payload['invoice_id']) && $payload['invoice_id'] > 0) {
                $invoiceId = $invoiceService->updateInvoiceFromPayload($payload['invoice_id'], $payload);
                $updatedInvoiceDetails = $invoiceService->getInvoiceDetails($invoiceId);
                echo json_encode(['success' => true, 'message' => 'Invoice updated successfully!', 'invoice_id' => $invoiceId, 'invoice' => $updatedInvoiceDetails]);
            } else {
                $newInvoiceId = $invoiceService->generateInvoiceFromPayload($payload);
                $generatedInvoiceDetails = $invoiceService->getInvoiceDetails($newInvoiceId);
                echo json_encode(['success' => true, 'message' => 'Invoice saved successfully!', 'invoice_id' => $newInvoiceId, 'invoice' => $generatedInvoiceDetails]);
            }
        } catch (Exception $e) {
            error_log("Error saving invoice: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Error saving invoice: ' . $e->getMessage()]);
        }
        break;

    case 'delete_invoice':
        $invoiceId = $_POST['invoice_id'] ?? null;
        if (!$invoiceId || !is_numeric($invoiceId)) {
            echo json_encode(['success' => false, 'message' => 'Valid Invoice ID is required.']);
            exit;
        }
        try {
            $invoiceService->deleteInvoice((int)$invoiceId);
            echo json_encode(['success' => true, 'message' => 'Invoice deleted successfully.']);
        } catch (Exception $e) {
            error_log("Error deleting invoice $invoiceId: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Error deleting invoice: ' . $e->getMessage()]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>