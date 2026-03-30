<?php
set_time_limit(300);
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

require_once __DIR__ . '/../service/PurchaseOrderService.php';
require_once __DIR__ . '/../service/CompanyService.php';
require_once __DIR__ . '/../service/TimesheetService.php';
require_once __DIR__ . '/../classes/Database.php';
if (isset($_POST['action']) && in_array($_POST['action'], ['send_po_to_xero', 'process_subemployee_pos_in_xero'])) {
    require_once __DIR__ . '/../vendor/autoload.php';
    require_once __DIR__ . '/../xeroAPI/TokenStorage.php';
    require_once __DIR__ . '/../xeroAPI/TokenRefresh.php';
}

use Dotenv\Dotenv;
use XeroAPI\XeroPHP\ApiException;
use XeroAPI\XeroPHP\Models\Accounting\PurchaseOrder;
use XeroAPI\XeroPHP\Models\Accounting\LineItem;
use XeroAPI\XeroPHP\Models\Accounting\Contact;
use XeroAPI\XeroPHP\Models\Accounting\PurchaseOrders;
use XeroAPI\XeroPHP\Models\Accounting\LineAmountTypes;

header('Content-Type: application/json');

function getDefaultPOAccountCode(): ?string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $envSources = [
        'XERO_DEFAULT_PO_ACCOUNT_CODE',
        'XERO_DEFAULT_PURCHASE_ACCOUNT_CODE',
        'XERO_PURCHASE_ACCOUNT_CODE',
    ];

    foreach ($envSources as $key) {
        $val = getenv($key);
        if ($val !== false) {
            $trimmed = trim((string)$val);
            if ($trimmed !== '') {
                $cached = $trimmed;
                return $cached;
            }
        }
    }

    $cached = null;
    return $cached;
}

function configurePoLineItemAccounting(
    LineItem $lineItem,
             $poItem,
    ?string $poNumber,
    ?XeroAPI\XeroPHP\Api\AccountingApi $accountingApi,
    ?string $tenantId
): void
{
    $code = '';
    if (isset($poItem->item_code)) {
        $code = trim((string)$poItem->item_code);
    }

    if ($code !== '') {
        $lineItem->setItemCode($code);

        if ($accountingApi && $tenantId) {
            static $itemAccountCache = [];
            if (!array_key_exists($code, $itemAccountCache)) {
                try {
                    $where = 'Code=="' . addslashes($code) . '"';
                    $itemsResponse = $accountingApi->getItems($tenantId, null, $where);
                    $items = $itemsResponse->getItems();
                    if (!empty($items)) {
                        $item = $items[0];
                        $purchaseDetails = $item->getPurchaseDetails();
                        $salesDetails = $item->getSalesDetails();
                        $itemAccountCache[$code] = [
                            'purchase_account_code' => $purchaseDetails ? $purchaseDetails->getAccountCode() : null,
                            'purchase_tax_type' => $purchaseDetails ? $purchaseDetails->getTaxType() : null,
                            'sales_account_code' => $salesDetails ? $salesDetails->getAccountCode() : null,
                            'sales_tax_type' => $salesDetails ? $salesDetails->getTaxType() : null,
                        ];
                    } else {
                        $itemAccountCache[$code] = null;
                    }
                } catch (Exception $e) {
                    $timestamp = date('Y-m-d H:i:s T', strtotime('2025-11-10 08:19:53'));
                    error_log("[$timestamp] Warning: Failed to fetch Xero item by code '{$code}': {$e->getMessage()}");
                    $itemAccountCache[$code] = null;
                }
            }

            $meta = $itemAccountCache[$code];
            if ($meta) {
                if (!empty($meta['purchase_account_code'])) {
                    $lineItem->setAccountCode($meta['purchase_account_code']);
                }
                if (!empty($meta['purchase_tax_type'])) {
                    $lineItem->setTaxType($meta['purchase_tax_type']);
                }
            }
        }
        return;
    }

    $defaultAccountCode = getDefaultPOAccountCode();
    if ($defaultAccountCode) {
        $lineItem->setAccountCode($defaultAccountCode);
        return;
    }

    $context = $poNumber ? " (PO# {$poNumber})" : '';
    throw new Exception("Unable to determine an account code for a purchase order line{$context}. Please assign an item code or configure XERO_DEFAULT_PO_ACCOUNT_CODE in the environment.");
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$poService = new PurchaseOrderService();
$companyService = new CompanyService();

switch ($action) {
    case 'get_purchase_orders':
        try {
            $page = isset($_GET['page']) && is_numeric($_GET['page']) && $_GET['page'] > 0 ? (int)$_GET['page'] : 1;
            $perPage = 15;
            $offset = ($page - 1) * $perPage;
            $pos = $poService->getPaginatedPurchaseOrders($perPage, $offset);
            $total = $poService->getPurchaseOrderCount();
            echo json_encode([
                'success' => true,
                'purchaseOrders' => $pos,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'total_pages' => ceil($total / $perPage)
                ]
            ]);
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T', strtotime('2025-11-10 08:19:53'));
            error_log("[$timestamp] Error in get_purchase_orders: {$e->getMessage()}");
            echo json_encode(['success' => false, 'message' => "Failed to fetch purchase orders: {$e->getMessage()}"]);
        }
        break;

    case 'get_paginated_subemployee_pos':
        try {
            $page = isset($_GET['page']) && is_numeric($_GET['page']) && $_GET['page'] > 0 ? (int)$_GET['page'] : 1;
            $perPage = 15;
            $offset = ($page - 1) * $perPage;

            $subemployeeCompanies = $poService->getPaginatedSubEmployeePOs($perPage, $offset);
            $total = $poService->getSubEmployeePOCount();

            echo json_encode([
                'success' => true,
                'subemployeeCompanies' => $subemployeeCompanies,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'total_pages' => ceil($total / $perPage)
                ]
            ]);
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T', strtotime('2025-11-10 08:19:53'));
            error_log("[$timestamp] Error in get_paginated_subemployee_pos: {$e->getMessage()}");
            echo json_encode(['success' => false, 'message' => "Failed to fetch sub-employee companies: {$e->getMessage()}"]);
        }
        break;

    case 'get_po_details':
        try {
            $poId = $_GET['id'] ?? null;
            if (!$poId || !is_numeric($poId) || $poId <= 0) {
                throw new Exception("Invalid Purchase Order ID.");
            }
            $details = $poService->getPurchaseOrderDetails($poId);
            if (!$details) {
                throw new Exception("Purchase Order not found.");
            }
            echo json_encode(['success' => true, 'details' => $details]);
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T', strtotime('2025-11-10 08:19:53'));
            error_log("[$timestamp] Error in get_po_details: {$e->getMessage()}");
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'update_po_item_code':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            break;
        }

        $poItemId = $_POST['po_item_id'] ?? null;
        if (!$poItemId || !is_numeric($poItemId) || (int)$poItemId <= 0) {
            echo json_encode(['success' => false, 'message' => 'A valid PO item ID is required.']);
            break;
        }

        $itemCode = $_POST['item_code'] ?? null;
        try {
            $poService->updatePoItemCode((int)$poItemId, $itemCode);
            echo json_encode(['success' => true, 'message' => 'Item code updated successfully.']);
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T', strtotime('2025-11-10 08:19:53'));
            error_log("[$timestamp] Error in update_po_item_code: {$e->getMessage()}");
            echo json_encode(['success' => false, 'message' => "Failed to update item code: {$e->getMessage()}"]);
        }
        break;

    case 'update_po_reference':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            break;
        }
        try {
            $companyId = $_POST['company_id'] ?? null;
            $poDate = $_POST['po_date'] ?? null;
            $poReference = $_POST['po_reference'] ?? null;

            if (!$companyId || !is_numeric($companyId) || (int)$companyId <= 0) {
                throw new Exception('A valid Company ID is required.');
            }
            if (!$poDate) {
                throw new Exception('A PO date is required.');
            }

            $poService->updatePoReference((int)$companyId, $poDate, $poReference);
            echo json_encode(['success' => true, 'message' => 'PO reference updated successfully.']);
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T');
            error_log("[$timestamp] Error in update_po_reference: {$e->getMessage()}");
            echo json_encode(['success' => false, 'message' => "Failed to update PO reference: {$e->getMessage()}"]);
        }
        break;

    case 'get_subemployee_po_details':
        try {
            $companyId = isset($_GET['company_id']) ? (int)$_GET['company_id'] : 0;
            if ($companyId <= 0 || !is_numeric($companyId)) {
                throw new Exception("Invalid Company ID.");
            }

            $company = $companyService->getCompanyById($companyId);
            if (!$company) {
                throw new Exception("Invalid Company ID. The specified company does not exist.");
            }

            // optional single-week filter
            $requestedPoDate = isset($_GET['po_date']) ? trim($_GET['po_date']) : null;

            $details = $poService->getSubEmployeePODetails($companyId);
            if (!$details) {
                throw new Exception("No purchase orders found for this sub-employee company.");
            }

            // If a specific po_date was requested, filter to that week only
            if (!empty($requestedPoDate) && !empty($details['po_by_date'])) {
                $filtered = [];
                $reqDateNorm = (new DateTime($requestedPoDate))->format('Y-m-d');
                foreach ($details['po_by_date'] as $group) {
                    if (!isset($group['po_date'])) continue;
                    $groupDateNorm = (new DateTime($group['po_date']))->format('Y-m-d');
                    if ($groupDateNorm === $reqDateNorm) {
                        $filtered[] = $group;
                    }
                }
                $details['po_by_date'] = $filtered;
            }

            echo json_encode(['success' => true, 'details' => $details]);
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T', strtotime('2025-11-10 08:19:53'));
            error_log("[$timestamp] Error in get_subemployee_po_details for company_id {$companyId}: {$e->getMessage()}");
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'send_po_to_xero':
        try {
            $companyId = $_POST['company_id'] ?? null;
            if (!$companyId || !is_numeric($companyId) || $companyId <= 0) {
                throw new Exception("Company ID not provided or invalid.");
            }

            $processLog = [];
            $timestamp = date('Y-m-d H:i:s T');
            $dotenv = Dotenv::createImmutable(__DIR__ . '/../');
            $dotenv->load();
            $store = new TokenStorage();
            $refresh = new TokenRefresh();
            $access_token = $refresh->checkToken($store->get(null, 'access_token'), $store->get(null, 'refresh_token'));
            $xero_tenant_id = $store->get(null, 'xero_tenant_id');
            if (!$access_token || !$xero_tenant_id) {
                throw new Exception("Not connected to Xero.");
            }
            $config = XeroAPI\XeroPHP\Configuration::getDefaultConfiguration()->setAccessToken($access_token);
            $accountingApi = new XeroAPI\XeroPHP\Api\AccountingApi(new GuzzleHttp\Client(), $config);
            $processLog[] = "[$timestamp] ✅ Successfully connected to Xero.";

            $company = $companyService->getCompanyById($companyId);
            if (!$company) {
                throw new Exception("Invalid Company ID {$companyId}. The specified company does not exist.");
            }

            $processLog[] = "[$timestamp] ✅ Fetched company: '{$company->name}'.";

            $db = new Database();
            $db->query("SELECT purchase_order_id FROM purchase_orders WHERE company_id = :id AND status = 'DRAFT'");
            $db->bind(':id', $companyId);
            $draftPOs = $db->resultSet();
            $processLog[] = "[$timestamp] 🔍 Found " . count($draftPOs) . " draft POs.";
            if (empty($draftPOs)) {
                throw new Exception("No draft purchase orders found for company ID {$companyId}.");
            }

            $xeroContactId = $company->xero_contact_id;
            $xeroContact = null;

            if (!empty($xeroContactId)) {
                $processLog[] = "[$timestamp] 🔍 Verifying stored Xero Contact ID: {$xeroContactId}...";
                try {
                    $xeroContact = $accountingApi->getContact($xero_tenant_id, $xeroContactId)->getContacts()[0];
                    $processLog[] = "[$timestamp] ✅ Verification successful for '{$xeroContact->getName()}'.";
                } catch (ApiException $e) {
                    $processLog[] = "[$timestamp] ⚠️ Stored Xero Contact ID is invalid. Clearing and re-syncing...";
                    $poService->updateCompanyXeroContactId($companyId, null);
                    $xeroContactId = null;
                }
            }

            if (empty($xeroContact)) {
                $where = 'Name=="' . addslashes($company->name) . '"';
                $processLog[] = "[$timestamp] 🔍 No valid local ID. Searching Xero for contact where: {$where}";
                $contacts = $accountingApi->getContacts($xero_tenant_id, null, $where)->getContacts();

                if (!empty($contacts)) {
                    $xeroContact = $contacts[0];
                    $xeroContactId = $xeroContact->getContactID();
                    $processLog[] = "[$timestamp] ✅ Found existing contact in Xero with ID: {$xeroContactId}.";
                } else {
                    $processLog[] = "[$timestamp] ⚠️ No existing contact found. Creating new contact...";
                    $newContactRequest = new Contact(['name' => $company->name]);
                    $xeroContact = $accountingApi->createContacts($xero_tenant_id, ['contacts' => [$newContactRequest]])->getContacts()[0];
                    $xeroContactId = $xeroContact->getContactID();
                    $processLog[] = "[$timestamp] ✅ Successfully created new Xero contact with ID: {$xeroContactId}.";
                }
                $poService->updateCompanyXeroContactId($companyId, $xeroContactId);
            }

            $processLog[] = "[$timestamp] ⚙️ Building consolidated Purchase Order for Xero...";

            $purchaseOrder = new PurchaseOrder();
            $purchaseOrder->setContact($xeroContact);
            // Use the earliest po_date as the PO date for the consolidated order
            $db->query("SELECT MIN(po_date) as earliest_date, MIN(po_reference) as first_reference FROM purchase_orders WHERE company_id = :id AND status = 'DRAFT'");
            $db->bind(':id', $companyId);
            $poMeta = $db->single();
            $earliestDate = $poMeta->earliest_date;
            $firstReference = $poMeta->first_reference;

            $purchaseOrder->setDate(new DateTime($earliestDate));
            if (!empty($firstReference)) {
                $purchaseOrder->setReference($firstReference);
            }
            $purchaseOrder->setStatus('AUTHORISED');
            $purchaseOrder->setLineAmountTypes(LineAmountTypes::EXCLUSIVE);

            $lineItems = [];
            foreach ($draftPOs as $draftPO) {
                $po = $poService->getPurchaseOrderDetails($draftPO->purchase_order_id);
                if (!$po) {
                    $processLog[] = "[$timestamp] ⚠️ Skipping invalid PO ID: {$draftPO->purchase_order_id}.";
                    continue;
                }
                foreach ($po->items as $item) {
                    if (!isset($item->quantity) || !isset($item->unit_price) || empty($item->description)) {
                        $processLog[] = "[$timestamp] ⚠️ Skipping invalid item in PO {$po->po_number}: " . json_encode($item);
                    } else {
                        $lineItem = new LineItem();
                        $lineItem->setDescription($item->description . " (PO# {$po->po_number})");
                        $lineItem->setQuantity($item->quantity);
                        $lineItem->setUnitAmount($item->unit_price);
                        $lineItem->setTaxType('INPUT');
                        configurePoLineItemAccounting($lineItem, $item, $po->po_number ?? null, $accountingApi, $xero_tenant_id);
                        $lineItems[] = $lineItem;
                    }
                }
            }
            $purchaseOrder->setLineItems($lineItems);

            $processLog[] = "[$timestamp] 📦 Final object being sent to Xero: " . json_encode($purchaseOrder, JSON_PRETTY_PRINT);

            $db->beginTransaction();
            $processLog[] = "[$timestamp] 🚀 Sending consolidated Purchase Order to Xero...";
            $result = $accountingApi->createPurchaseOrders($xero_tenant_id, new PurchaseOrders(['purchaseOrders' => [$purchaseOrder]]), true);
            $createdXeroPO = $result->getPurchaseOrders()[0];
            $xeroPoIdResult = $createdXeroPO->getPurchaseOrderID();
            $xeroPoNumber = $createdXeroPO->getPurchaseOrderNumber();
            $processLog[] = "[$timestamp] ✅ Xero responded with new PO Number: {$xeroPoNumber}.";

            foreach ($draftPOs as $draftPO) {
                $poService->updatePurchaseOrderWithXeroId($draftPO->purchase_order_id, $xeroPoIdResult, $xeroPoNumber);
            }
            $processLog[] = "[$timestamp] 💾 Finalizing local database records for " . count($draftPOs) . " POs.";
            $db->commit();

            $finalMessage = "Successfully sent consolidated Purchase Order {$xeroPoNumber} to Xero for " . count($draftPOs) . " draft POs!";
            echo json_encode(['success' => true, 'message' => $finalMessage, 'log' => $processLog]);
        } catch (ApiException $e) {
            $db->rollBack();
            $responseBody = $e->getResponseBody();
            $decodedBody = json_decode($responseBody);
            $errorMessage = $decodedBody->Elements[0]->ValidationErrors[0]->Message ?? ($decodedBody->Detail ?? $e->getMessage());
            $finalMessage = "[$timestamp] An API error occurred.\n\n--- LOG ---\n" . implode("\n", $processLog) . "\n\n❌ Error: " . $errorMessage;
            error_log("[$timestamp] Error in send_po_to_xero for company_id {$companyId}: {$finalMessage}");
            echo json_encode(['success' => false, 'message' => $finalMessage, 'log' => $processLog]);
        } catch (Exception $e) {
            $db->rollBack();
            $finalMessage = "[$timestamp] A critical error occurred.\n\n--- LOG ---\n" . implode("\n", $processLog) . "\n\n❌ Error: " . $e->getMessage();
            error_log("[$timestamp] Error in send_po_to_xero for company_id {$companyId}: {$finalMessage}");
            echo json_encode(['success' => false, 'message' => $finalMessage, 'log' => $processLog]);
        }
        break;

    case 'process_subemployee_pos_in_xero':
        try {
            $companyId = isset($_POST['company_id']) ? (int)$_POST['company_id'] : 0;
            if ($companyId <= 0 || !is_numeric($companyId)) {
                throw new Exception("Invalid Company ID.");
            }

            $company = $companyService->getCompanyById($companyId);
            if (!$company) {
                throw new Exception("Invalid Company ID. The specified company does not exist.");
            }

            // NEW: restrict processing to a specific week if provided
            $poDateParam = isset($_POST['po_date']) ? trim($_POST['po_date']) : null;
            $poDate = $poDateParam ? (new DateTime($poDateParam))->format('Y-m-d') : null;

            $processLog = [];
            $dotenv = Dotenv::createImmutable(__DIR__ . '/../');
            $dotenv->load();
            $store = new TokenStorage();
            $refresh = new TokenRefresh();
            $access_token = $refresh->checkToken($store->get(null, 'access_token'), $store->get(null, 'refresh_token'));
            $xero_tenant_id = $store->get(null, 'xero_tenant_id');
            if (!$access_token || !$xero_tenant_id) {
                throw new Exception("Not connected to Xero.");
            }
            $config = XeroAPI\XeroPHP\Configuration::getDefaultConfiguration()->setAccessToken($access_token);
            $accountingApi = new XeroAPI\XeroPHP\Api\AccountingApi(new GuzzleHttp\Client(), $config);
            $processLog[] = "✅ Successfully connected to Xero.";
            $processLog[] = "✅ Fetched company: '{$company->name}'." . ($poDate ? " Filtering week ending on {$poDate}." : "");

            $db = new Database();
            $sql = "SELECT purchase_order_id FROM purchase_orders WHERE company_id = :id AND status = 'DRAFT'";
            if ($poDate) {
                $sql .= " AND po_date = :pdate";
            }
            $db->query($sql);
            $db->bind(':id', $companyId);
            if ($poDate) {
                $db->bind(':pdate', $poDate);
            }
            $draftPOs = $db->resultSet();
            $processLog[] = "🔍 Found " . count($draftPOs) . " draft POs" . ($poDate ? " for week {$poDate}" : "") . ".";
            if (empty($draftPOs)) {
                $msg = $poDate ? "No draft purchase orders found for the selected week." : "No draft purchase orders found for this sub-employee company.";
                throw new Exception($msg);
            }

            // Resolve/Create Xero contact
            $xeroContactId = $company->xero_contact_id;
            $xeroContact = null;
            if (!empty($xeroContactId)) {
                $processLog[] = "🔍 Verifying stored Xero Contact ID: {$xeroContactId}...";
                try {
                    $xeroContact = $accountingApi->getContact($xero_tenant_id, $xeroContactId)->getContacts()[0];
                    $processLog[] = "✅ Verification successful for '{$xeroContact->getName()}'.";
                } catch (ApiException $e) {
                    $processLog[] = "⚠️ Stored Xero Contact ID is invalid. Clearing and re-syncing...";
                    $poService->updateCompanyXeroContactId($companyId, null);
                    $xeroContactId = null;
                }
            }

            if (empty($xeroContact)) {
                $where = 'Name=="' . addslashes($company->name) . '"';
                $processLog[] = "🔍 Searching Xero for contact where: {$where}";
                $contacts = $accountingApi->getContacts($xero_tenant_id, null, $where)->getContacts();
                if (!empty($contacts)) {
                    $xeroContact = $contacts[0];
                    $xeroContactId = $xeroContact->getContactID();
                    $processLog[] = "✅ Found existing contact in Xero with ID: {$xeroContactId}.";
                } else {
                    $processLog[] = "⚠️ No existing contact found. Creating new contact...";
                    $newContactRequest = new Contact(['name' => $company->name]);
                    $xeroContact = $accountingApi->createContacts($xero_tenant_id, ['contacts' => [$newContactRequest]])->getContacts()[0];
                    $xeroContactId = $xeroContact->getContactID();
                    $processLog[] = "✅ Created new Xero contact with ID: {$xeroContactId}.";
                }
                $poService->updateCompanyXeroContactId($companyId, $xeroContactId);
            }

            $processedCount = 0;
            $failedPOs = [];
            $db->beginTransaction();
            foreach ($draftPOs as $draftPO) {
                $po = $poService->getPurchaseOrderDetails($draftPO->purchase_order_id);
                if (!$po) {
                    $processLog[] = "⚠️ Skipping invalid PO ID: {$draftPO->purchase_order_id}.";
                    $failedPOs[] = "PO ID {$draftPO->purchase_order_id} could not be found.";
                    continue;
                }

                $processLog[] = "⚙️ Building Purchase Order {$po->po_number} for Xero...";
                $purchaseOrder = new PurchaseOrder();
                $purchaseOrder->setContact($xeroContact);
                $purchaseOrder->setDate(new DateTime($po->po_date));
                if (!empty($po->po_reference)) {
                    $purchaseOrder->setReference($po->po_reference);
                }
                $purchaseOrder->setStatus('AUTHORISED');
                $purchaseOrder->setLineAmountTypes(LineAmountTypes::EXCLUSIVE);

                $lineItems = [];
                foreach ($po->items as $item) {
                    if (!isset($item->quantity) || !isset($item->unit_price) || empty($item->description)) {
                        $processLog[] = "⚠️ Skipping invalid item in PO {$po->po_number}: " . json_encode($item);
                        continue;
                    }
                    $lineItem = new LineItem();
                    $lineItem->setDescription($item->description);
                    $lineItem->setQuantity($item->quantity);

                    $unitPrice = (float)$item->unit_price;
                    $amount = (float)$item->amount;
                    $quantity = (float)$item->quantity;

                    if (strpos($item->description, 'Other Expenses') !== false || strpos($item->description, 'Parking') !== false) {
                        // Current amount already has 10% GST added
                        // To get original value: amount_with_gst / 1.1 = original_amount
                        $amount = round($amount / 1.1, 2); // Remove 10% GST to get original amount
                        $unitPrice = ($quantity > 0) ? round($amount / $quantity, 2) : $amount; // Recalculate unit price
                    }

                    $lineItem->setUnitAmount($unitPrice);
                    $lineItem->setTaxType('INPUT');
                    configurePoLineItemAccounting($lineItem, $item, $po->po_number ?? null, $accountingApi, $xero_tenant_id);
                    $lineItems[] = $lineItem;
                }
                $purchaseOrder->setLineItems($lineItems);

                $purchaseOrders = new PurchaseOrders();
                $purchaseOrders->setPurchaseOrders([$purchaseOrder]);
                $processLog[] = "🚀 Sending PO {$po->po_number} to Xero...";
                try {
                    $result = $accountingApi->createPurchaseOrders($xero_tenant_id, $purchaseOrders, true);
                    $createdPO = $result->getPurchaseOrders()[0];
                    $xeroPoId = $createdPO->getPurchaseOrderID();
                    $xeroPoNumber = $createdPO->getPurchaseOrderNumber();
                    $poService->updatePurchaseOrderWithXeroId($draftPO->purchase_order_id, $xeroPoId, $xeroPoNumber);
                    $processLog[] = "✅ Processed PO {$xeroPoNumber}.";
                    $processedCount++;
                } catch (ApiException $e) {
                    $responseBody = $e->getResponseBody();
                    $decodedBody = json_decode($responseBody);
                    $errorMessage = $decodedBody->Elements[0]->ValidationErrors[0]->Message ?? ($decodedBody->Detail ?? $e->getMessage());
                    $processLog[] = "❌ Failed to process PO {$po->po_number}: {$errorMessage}";
                    $failedPOs[] = "PO #{$po->po_number}: {$errorMessage}";
                }
            }
            $db->commit();

            $reportData = [
                'timestamp' => date('Y-m-d H:i:s T'),
                'company_id' => $companyId,
                'company_name' => $company->name,
                'po_date' => $poDate,
                'processed_count' => $processedCount,
                'failed_count' => count($failedPOs),
                'failed' => $failedPOs,
                'log' => $processLog,
            ];

            if ($processedCount > 0) {
                $finalMessage = "Successfully sent $processedCount purchase order(s) to Xero" . ($poDate ? " for week ending {$poDate}" : "") . "!";
                echo json_encode(['success' => true, 'message' => $finalMessage, 'report' => $reportData]);
            } else {
                $finalMessage = "Failed to send any purchase orders to Xero. Please review the detailed report.";
                echo json_encode(['success' => false, 'message' => $finalMessage, 'report' => $reportData]);
            }
        } catch (ApiException $e) {
            if (isset($db) && method_exists($db, 'rollBack')) $db->rollBack();
            $responseBody = $e->getResponseBody();
            $decodedBody = json_decode($responseBody);
            $errorMessage = $decodedBody->Elements[0]->ValidationErrors[0]->Message ?? ($decodedBody->Detail ?? $e->getMessage());
            $finalMessage = "An API error occurred.\n\n--- LOG ---\n" . implode("\n", $processLog) . "\n\n❌ Error: " . $errorMessage;
            $timestamp = date('Y-m-d H:i:s T', strtotime('2025-11-10 08:19:53'));
            error_log("[$timestamp] Error in process_subemployee_pos_in_xero for company_id {$companyId}: {$finalMessage}");
            echo json_encode(['success' => false, 'message' => $finalMessage, 'log' => $processLog]);
        } catch (Exception $e) {
            if (isset($db) && method_exists($db, 'rollBack')) $db->rollBack();
            $finalMessage = "A critical error occurred.\n\n--- LOG ---\n" . implode("\n", $processLog ?? []) . "\n\n❌ Error: " . $e->getMessage();
            $timestamp = date('Y-m-d H:i:s T', strtotime('2025-11-10 08:19:53'));
            error_log("[$timestamp] Error in process_subemployee_pos_in_xero for company_id {$companyId}: {$finalMessage}");
            echo json_encode(['success' => false, 'message' => $finalMessage, 'log' => ($processLog ?? [])]);
        }
        break;

    case 'generate_po':
        try {
            $companyId = $_POST['company_id'] ?? null;
            $timesheetIds = $_POST['timesheet_ids'] ?? [];
            $weekStart = $_POST['week_start'] ?? null;

            if (!$companyId || !is_numeric($companyId) || $companyId <= 0) {
                throw new Exception("Invalid Company ID.");
            }
            if (empty($timesheetIds)) {
                throw new Exception("At least one Sub-Employee Timesheet ID is required.");
            }
            if (!$weekStart) {
                throw new Exception("Week start date not provided.");
            }

            $company = $companyService->getCompanyById($companyId);
            if (!$company) {
                throw new Exception("Invalid Company ID. The specified company does not exist.");
            }

            $db = new Database();
            foreach ($timesheetIds as $tsId) {
                $db->query("
                    SELECT createdAt FROM timesheets WHERE timesheetID = :ts_id AND status = 'Approved'
                ");
                $db->bind(':ts_id', $tsId);
                $timesheet = $db->single();
                if (!$timesheet) {
                    throw new Exception("Timesheet ID {$tsId} is not approved or does not exist.");
                }
                $createdAt = $timesheet->createdAt;

                $db->query("
                    SELECT rateAmount FROM fixed_rates
                    WHERE rateType = 'MealAllowance'
                    AND effectiveStartDate <= :createdAt
                    AND (effectiveEndDate IS NULL OR effectiveEndDate >= :createdAt)
                    ORDER BY effectiveStartDate DESC LIMIT 1
                ");
                $db->bind(':createdAt', $createdAt);
                $mealRate = $db->single();
                if (!$mealRate || $mealRate->rateAmount <= 0) {
                    throw new Exception("No valid Meal Allowance rate found for timesheet ID {$tsId} at creation date {$createdAt}. Please define a rate in the fixed_rates table.");
                }

                $db->query("
                    SELECT rateAmount FROM fixed_rates
                    WHERE rateType = 'TravelKilometres'
                    AND effectiveStartDate <= :createdAt
                    AND (effectiveEndDate IS NULL OR effectiveEndDate >= :createdAt)
                    ORDER BY effectiveStartDate DESC LIMIT 1
                ");
                $db->bind(':createdAt', $createdAt);
                $travelRate = $db->single();
                if (!$travelRate || $travelRate->rateAmount <= 0) {
                    throw new Exception("No valid Travel Kilometres rate found for timesheet ID {$tsId} at creation date {$createdAt}. Please define a rate in the fixed_rates table.");
                }
            }

            $newPoId = $poService->generatePoForSubEmployeeCompany($companyId, $timesheetIds, $weekStart);
            echo json_encode([
                'success' => true,
                'message' => 'Purchase Order generated successfully for sub-employee timesheets!',
                'purchase_order_id' => $newPoId
            ]);
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T', strtotime('2025-11-10 08:19:53'));
            $errorMessage = $e->getMessage();
            if (strpos($errorMessage, 'No valid pay rate found') !== false) {
                $errorMessage .= " Please ensure pay rates are defined for all sub-employees in the payRates table for the provided timesheets.";
            } elseif (strpos($errorMessage, 'po_number') !== false) {
                $errorMessage .= " Please verify the purchase_orders table schema and ensure po_number is provided.";
            }
            error_log("[$timestamp] Error in generate_po for company_id {$companyId}, timesheet_ids " . json_encode($timesheetIds) . ": {$errorMessage}");
            echo json_encode(['success' => false, 'message' => "Failed to generate Purchase Order for sub-employee timesheets: {$errorMessage}"]);
        }
        break;

    case 'generate_po_admin':
        try {
            $timesheetIds = $_POST['timesheet_ids'] ?? [];
            $weekStart = $_POST['week_start'] ?? null;

            if (empty($timesheetIds)) {
                throw new Exception("At least one Timesheet ID is required.");
            }
            if (!$weekStart) {
                throw new Exception("Week start date not provided.");
            }

            $poIdsByCompany = $poService->generatePoForAdmin($timesheetIds, $weekStart);

            echo json_encode([
                'success' => true,
                'message' => 'Purchase Order(s) generated successfully!',
                'purchase_order_ids' => $poIdsByCompany
            ]);
        } catch (Exception $e) {
            $timestamp = date('Y-m-d H:i:s T', strtotime('2025-11-10 08:19:53'));
            $errorMessage = $e->getMessage();
            error_log("[$timestamp] Error in generate_po_admin for timesheet_ids " . json_encode($_POST['timesheet_ids'] ?? []) . ": {$errorMessage}");
            echo json_encode(['success' => false, 'message' => "Failed to generate Purchase Order(s): {$errorMessage}"]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
        break;
}
?>