<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/TokenStorage.php';
require_once __DIR__ . '/TokenRefresh.php';
require_once __DIR__ . '/../classes/Database.php';

use Dotenv\Dotenv;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use XeroAPI\XeroPHP\ApiException;

// Accounting API Models
use XeroAPI\XeroPHP\AccountingObjectSerializer;
use XeroAPI\XeroPHP\Models\Accounting\Account;
use XeroAPI\XeroPHP\Models\Accounting\Contact;
use XeroAPI\XeroPHP\Models\Accounting\Contacts;
use XeroAPI\XeroPHP\Models\Accounting\Invoice;
use XeroAPI\XeroPHP\Models\Accounting\Invoices;
use XeroAPI\XeroPHP\Models\Accounting\LineItem;
use XeroAPI\XeroPHP\Models\Accounting\LineAmountTypes;
use XeroAPI\XeroPHP\Models\Accounting\PurchaseOrder;
use XeroAPI\XeroPHP\Models\Accounting\PurchaseOrders;

// Payroll AU API Models
use XeroAPI\XeroPHP\Models\PayrollAu\Employee;
use XeroAPI\XeroPHP\Models\PayrollAu\Employees;
use XeroAPI\XeroPHP\Models\PayrollAu\HomeAddress;
use XeroAPI\XeroPHP\Models\PayrollAu\PayRun;
use XeroAPI\XeroPHP\Models\PayrollAu\PayRuns;
use XeroAPI\XeroPHP\Models\PayrollAu\Payslip;
use XeroAPI\XeroPHP\Models\PayrollAu\EarningsLine;
use XeroAPI\XeroPHP\Models\PayrollAu\PayslipLines;
use XeroAPI\XeroPHP\Models\PayrollAu\SuperannuationLine;


// Function to convert JWK to PEM public key
function jwkToPem(array $jwk): string {
    try {
        if (!isset($jwk['kty']) || $jwk['kty'] !== 'RSA' || !isset($jwk['n']) || !isset($jwk['e']) || !isset($jwk['alg'])) {
            throw new Exception("Invalid JWK: Missing kty, n, e, or alg");
        }

        // Log raw JWK
        error_log("AuthorizedResource: JWK raw - kty: {$jwk['kty']}, alg: {$jwk['alg']}, n: {$jwk['n']}, e: {$jwk['e']}");

        // Decode base64url-encoded modulus and exponent
        $modulus = JWT::urlsafeB64Decode($jwk['n']);
        $exponent = JWT::urlsafeB64Decode($jwk['e']);

        if (empty($modulus) || empty($exponent)) {
            throw new Exception("Empty modulus or exponent after decoding");
        }

        // Log decoded values
        error_log("AuthorizedResource: JWK decoded - n: " . base64_encode($modulus) . ", e: " . base64_encode($exponent));

        // Ensure positive integer for modulus
        $modulus = "\x00" . $modulus;
        $modLen = strlen($modulus);
        $expLen = strlen($exponent);

        // ASN.1 DER encoding
        $modHeader = pack('Ca*a', 2, $modLen, $modulus);
        $expHeader = pack('Ca*a', 2, $expLen, $exponent);
        $keyData = $modHeader . $expHeader;
        $keyLen = strlen($keyData);
        $seqHeader = pack('Ca*a', 48, $keyLen, $keyData);
        $bitString = pack('Ca*a', 3, strlen($seqHeader) + 1, "\x00" . $seqHeader);
        $oid = pack('H*', '300d06092a864886f70d0101010500'); // RSA OID
        $keyBlock = $oid . $bitString;
        $keyBlockLen = strlen($keyBlock);
        $finalSeq = pack('Ca*a', 48, $keyBlockLen, $keyBlock);

        // Convert to PEM
        $pem = "-----BEGIN PUBLIC KEY-----\n";
        $pem .= chunk_split(base64_encode($finalSeq), 64, "\n");
        $pem .= "-----END PUBLIC KEY-----\n";

        // Verify PEM
        $publicKey = openssl_get_publickey($pem);
        if ($publicKey === false) {
            throw new Exception("Invalid PEM key: " . openssl_error_string());
        }
        openssl_free_key($publicKey);

        error_log("AuthorizedResource: Generated PEM: " . $pem);

        if (empty($pem)) {
            throw new Exception("Generated PEM is empty");
        }

        return $pem;
    } catch (Exception $e) {
        error_log("AuthorizedResource: jwkToPem error: " . $e->getMessage());
        throw $e; // Rethrow to handle in caller
    }
}

// Load environment variables
try {
    $dotenv = Dotenv::createImmutable(__DIR__ . '/../');
    $dotenv->load();
    $dotenv->required(['APP_BASE_URL'])->notEmpty();
} catch (Exception $e) {
    error_log("AuthorizedResource: Failed to load .env: " . $e->getMessage());
    http_response_code(500);
    echo "<html><body><h1>Error</h1><p>Failed to load configuration: " . htmlspecialchars($e->getMessage()) . "</p><a href='/../TSS/xeroAPI/authorizedResource.php'>Return to dashboard</a></body></html>";
    exit;
}

// Enable error reporting for debugging
ini_set('display_errors', 'On');
error_reporting(E_ALL);

// Generate CSRF token and store in token_storage
$db = new Database();
try {
    $stmt = $db->prepare("SHOW COLUMNS FROM token_storage LIKE 'csrf_token'");
    $stmt->execute();
    if ($stmt->rowCount() === 0) {
        throw new Exception("CSRF token column missing in token_storage table");
    }

    $stmt = $db->prepare("SELECT csrf_token FROM token_storage WHERE csrf_token IS NOT NULL ORDER BY created_at DESC LIMIT 1");
    $stmt->execute();
    $csrfToken = $stmt->fetch(PDO::FETCH_OBJ)->csrf_token ?? null;
    if (!$csrfToken) {
        $csrfToken = bin2hex(random_bytes(32));
        $stmt = $db->prepare("INSERT INTO token_storage (csrf_token) VALUES (:csrf_token)");
        $stmt->bindValue(':csrf_token', $csrfToken);
        if (!$stmt->execute()) {
            throw new Exception("Failed to insert CSRF token");
        }
        error_log("AuthorizedResource: Generated and stored CSRF token: $csrfToken");
    }
} catch (Exception $e) {
    error_log("AuthorizedResource: Failed to manage CSRF token: " . $e->getMessage());
    http_response_code(500);
    echo "<html><body><h1>Error</h1><p>Failed to manage CSRF token: " . htmlspecialchars($e->getMessage()) . "</p><a href='/../TSS/xeroAPI/authorizedResource.php'>Return to dashboard</a></body></html>";
    exit;
}

// Initialize TokenStorage and check connection status
$store = new TokenStorage();
$access_token = $store->get(null, 'access_token');
$refresh_token = $store->get(null, 'refresh_token');
$xero_tenant_id = $store->get(null, 'xero_tenant_id');
$id_token = $store->get(null, 'id_token');
$isConnected = !empty($access_token) && !empty($xero_tenant_id);

// Handle disconnection
if (isset($_GET['disconnect']) && $_GET['disconnect'] == '1') {
    if (!isset($_GET['csrf_token']) || $_GET['csrf_token'] !== $csrfToken) {
        error_log("AuthorizedResource: Invalid CSRF token");
        $message = "Error: Invalid CSRF token";
    } else {
        try {
            if ($store->clear(null)) {
                error_log("Disconnect: Tokens cleared successfully");
                $stmt = $db->prepare("UPDATE token_storage SET csrf_token = NULL WHERE csrf_token IS NOT NULL");
                $stmt->execute();
                header('Location: ' . $_ENV['APP_BASE_URL'] . '/authorizedResource.php');
                exit;
            } else {
                throw new Exception("Failed to clear tokens");
            }
        } catch (Exception $e) {
            error_log("Disconnect: Error: " . $e->getMessage());
            $message = "Error disconnecting: " . htmlspecialchars($e->getMessage());
        }
    }
}

// Handle API actions (if connected)
$message = "No API calls";
if ($isConnected) {
    try {
        // Refresh token if expired
        $refresh = new TokenRefresh();
        $access_token = $refresh->checkToken($access_token, $refresh_token);
        if (!$access_token) {
            throw new Exception("Failed to refresh access token");
        }

        // Decode id_token
        try {
            if (empty($id_token)) {
                throw new Exception("No id_token available");
            }

            // Log id_token
            error_log("AuthorizedResource: id_token: " . substr($id_token, 0, 50) . "...");

            // Fetch Xero's JWKS
            $jwks_url = 'https://identity.xero.com/.well-known/openid-configuration/jwks';
            $client = new GuzzleHttp\Client();
            try {
                $response = $client->get($jwks_url);
                $jwks = json_decode($response->getBody(), true);
            } catch (Exception $e) {
                throw new Exception("Failed to fetch JWKS: " . $e->getMessage());
            }

            if (!isset($jwks['keys']) || empty($jwks['keys'])) {
                throw new Exception("No keys found in JWKS");
            }

            error_log("AuthorizedResource: JWKS keys count: " . count($jwks['keys']));

            // Decode JWT header to get kid
            $jwt_parts = explode('.', $id_token);
            if (count($jwt_parts) !== 3) {
                throw new Exception("Invalid JWT format");
            }
            $header = json_decode(JWT::urlsafeB64Decode($jwt_parts[0]), true);
            $kid = $header['kid'] ?? null;
            if (!$kid) {
                throw new Exception("Missing JWT key ID");
            }

            error_log("AuthorizedResource: JWT kid: $kid");

            // Find matching JWK
            $jwk = null;
            foreach ($jwks['keys'] as $key) {
                if ($key['kid'] === $kid) {
                    $jwk = $key;
                    break;
                }
            }
            if (!$jwk) {
                throw new Exception("No JWK found for kid: $kid");
            }

            // Convert JWK to PEM
            $pem = jwkToPem($jwk);

            // Decode and verify JWT
            try {
                $decoded = JWT::decode($id_token, new Key($pem, $jwk['alg']));
                $jwt_message = "JWT Claims:\n";
                $jwt_message .= "email: " . ($decoded->email ?? 'N/A') . "\n";
                $jwt_message .= "given_name: " . ($decoded->given_name ?? 'N/A') . "\n";
                $jwt_message .= "family_name: " . ($decoded->family_name ?? 'N/A') . "\n";
                $jwt_message .= "preferred_username: " . ($decoded->preferred_username ?? 'N/A') . "\n";
                $jwt_message .= "xero_userid: " . ($decoded->xero_userid ?? 'N/A') . "\n";
            } catch (Exception $jwt_e) {
                error_log("AuthorizedResource: JWT verification failed: " . $jwt_e->getMessage());
                throw new Exception("JWT verification failed: " . $jwt_e->getMessage());
            }
        } catch (ExpiredException $e) {
            error_log("AuthorizedResource: JWT expired: " . $e->getMessage());
            $jwt_message = "Error: JWT expired";
        } catch (Exception $e) {
            error_log("AuthorizedResource: JWT decode error: " . $e->getMessage());
            $jwt_message = "Error decoding JWT: " . htmlspecialchars($e->getMessage());
            // Fallback: Decode without verification
            try {
                $decoded = JWT::decode($id_token, null);
                $jwt_message = "Warning: JWT decoded without verification (debug mode):\n";
                $jwt_message .= "email: " . ($decoded->email ?? 'N/A') . "\n";
                $jwt_message .= "given_name: " . ($decoded->given_name ?? 'N/A') . "\n";
                $jwt_message .= "family_name: " . ($decoded->family_name ?? 'N/A') . "\n";
                $jwt_message .= "preferred_username: " . ($decoded->preferred_username ?? 'N/A') . "\n";
                $jwt_message .= "xero_userid: " . ($decoded->xero_userid ?? 'N/A') . "\n";
            } catch (Exception $fallback_e) {
                $jwt_message = "Error: Failed to decode JWT even without verification: " . htmlspecialchars($fallback_e->getMessage());
            }
        }

        // Initialize Xero API Configuration
        $config = XeroAPI\XeroPHP\Configuration::getDefaultConfiguration()->setAccessToken($access_token);
        $guzzleClient = new GuzzleHttp\Client();

        // Handle API actions
        if (isset($_GET['action'])) {
            switch ($_GET['action']) {
                // --- ACCOUNTING API CASES ---
                case 1:
                    $apiInstance = new XeroAPI\XeroPHP\Api\AccountingApi($guzzleClient, $config);
                    $apiResponse = $apiInstance->getContacts($xero_tenant_id);
                    $message = 'Total contacts found: ' . count($apiResponse->getContacts());
                    break;
                case 2:
                    $apiInstance = new XeroAPI\XeroPHP\Api\AccountingApi($guzzleClient, $config);
                    $account = new Account();
                    $account->setName("Office Expense for Me")
                        ->setCode("66000")
                        ->setType("EXPENSE");
                    $apiResponse = $apiInstance->createAccount($xero_tenant_id, $account);
                    $message = 'New account created: ' . $apiResponse->getAccounts()[0]->getName();
                    break;
                case 3:
                    $apiInstance = new XeroAPI\XeroPHP\Api\AccountingApi($guzzleClient, $config);
                    $where = 'Status=="ACTIVE"&&Type=="BANK"';
                    $apiResponse = $apiInstance->getAccounts($xero_tenant_id, null, $where);
                    $message = 'Found ' . count($apiResponse->getAccounts()) . ' active bank accounts';
                    break;
                case 4:
                    $apiInstance = new XeroAPI\XeroPHP\Api\AccountingApi($guzzleClient, $config);
                    $apiResponse = $apiInstance->getAccounts($xero_tenant_id, null, null, 'Name ASC', 1);
                    if (count($apiResponse->getAccounts()) > 0) {
                        $accountId = $apiResponse->getAccounts()[0]->getAccountId();
                        $apiResponse = $apiInstance->getAccount($xero_tenant_id, $accountId);
                        $message = 'Single account by ID: ' . $apiResponse->getAccounts()[0]->getName();
                    } else {
                        $message = 'No accounts found';
                    }
                    break;
                case 5:
                    $apiInstance = new XeroAPI\XeroPHP\Api\AccountingApi($guzzleClient, $config);
                    $account = new Account();
                    $account->setName("Temp Account for Update")
                        ->setCode("66002")
                        ->setType("EXPENSE");
                    $tempAccount = $apiInstance->createAccount($xero_tenant_id, $account);
                    $accountId = $tempAccount->getAccounts()[0]->getAccountId();

                    $account->setDescription("Monsters Inc.");
                    $apiResponse = $apiInstance->updateAccount($xero_tenant_id, $accountId, $account);
                    $message = 'Updated account description: ' . $apiResponse->getAccounts()[0]->getDescription();
                    break;
                case 6:
                    $apiInstance = new XeroAPI\XeroPHP\Api\AccountingApi($guzzleClient, $config);
                    $account = new Account();
                    $account->setName("Temp Account for Delete")
                        ->setCode("66003")
                        ->setType("EXPENSE");
                    $tempAccount = $apiInstance->createAccount($xero_tenant_id, $account);
                    $accountId = $tempAccount->getAccounts()[0]->getAccountId();

                    $apiResponse = $apiInstance->deleteAccount($xero_tenant_id, $accountId);
                    $message = 'Deleted account status: ' . $apiResponse->getAccounts()[0]->getStatus();
                    break;
                case 7:
                    $apiInstance = new XeroAPI\XeroPHP\Api\AccountingApi($guzzleClient, $config);
                    $if_modified_since = new \DateTime('now', new \DateTimeZone('UTC'));
                    $if_modified_since->modify('-24 hours');
                    $apiResponse = $apiInstance->getInvoices($xero_tenant_id, $if_modified_since);
                    $message = 'Invoices modified in last 24 hours: ' . count($apiResponse->getInvoices());
                    break;
                case 8:
                    $message = $jwt_message;
                    break;
                case 9:
                    $apiInstance = new XeroAPI\XeroPHP\Api\AccountingApi($guzzleClient, $config);
                    $contact = new Contact();
                    $contact->setName("Link Doe")
                        ->setEmailAddress("linkdoe@example.com")
                        ->setFirstName("Link")
                        ->setLastName("Doe")
                        ->setContactStatus("ACTIVE");
                    $apiResponse = $apiInstance->createContacts($xero_tenant_id, ['contacts' => [$contact]]);
                    $createdContact = $apiResponse->getContacts()[0];

                    $message = "New contact created: {$createdContact->getName()}, ID: {$createdContact->getContactId()}";
                    break;
                case 10:
                    $apiInstance = new XeroAPI\XeroPHP\Api\AccountingApi($guzzleClient, $config);
                    $contacts = $apiInstance->getContacts($xero_tenant_id, null, 'Name=="Link Doe"');
                    $createdContact = count($contacts->getContacts()) > 0 ? $contacts->getContacts()[0] : null;

                    if (!$createdContact) {
                        $contact = new Contact();
                        $contact->setName("Link Doe")->setEmailAddress("linkdoe@example.com")->setFirstName("Link")->setLastName("Doe")->setContactStatus("ACTIVE");
                        $apiResponse = $apiInstance->createContacts($xero_tenant_id, ['contacts' => [$contact]]);
                        $createdContact = $apiResponse->getContacts()[0];
                    }

                    $invoice = new Invoice();
                    $invoice->setContact($createdContact)
                        ->setDate(new \DateTime('now', new \DateTimeZone('UTC')))
                        ->setDueDate((new \DateTime('now', new \DateTimeZone('UTC')))->modify('+14 days'))
                        ->setType("ACCREC")->setStatus("AUTHORISED")->setLineAmountTypes(LineAmountTypes::EXCLUSIVE);

                    $lineItem = new LineItem();
                    $lineItem->setDescription("Web Development Services")->setQuantity(20.0)->setUnitAmount(200.0)->setAccountCode("200");
                    $invoice->setLineItems([$lineItem]);
                    $invoices = new Invoices();
                    $invoices->setInvoices([$invoice]);
                    $apiResponse = $apiInstance->createInvoices($xero_tenant_id, $invoices);
                    $createdInvoice = $apiResponse->getInvoices()[0];
                    $message = "New invoice created with ID: {$createdInvoice->getInvoiceId()}\n" .
                        "Invoice Total: {$createdInvoice->getTotal()}\n" .
                        "Invoice Status: {$createdInvoice->getStatus()}";
                    break;
                case 11:
                    $apiInstance = new XeroAPI\XeroPHP\Api\AccountingApi($guzzleClient, $config);
                    $contacts = $apiInstance->getContacts($xero_tenant_id, null, 'Name=="Link Doe"');
                    $createdContact = count($contacts->getContacts()) > 0 ? $contacts->getContacts()[0] : null;

                    if (!$createdContact) {
                        $contact = new Contact();
                        $contact->setName("Link Doe")->setEmailAddress("linkdoe@example.com")->setFirstName("Link")->setLastName("Doe")->setContactStatus("ACTIVE");
                        $apiResponse = $apiInstance->createContacts($xero_tenant_id, ['contacts' => [$contact]]);
                        $createdContact = $apiResponse->getContacts()[0];
                    }

                    $purchaseOrder = new PurchaseOrder();
                    $purchaseOrder->setContact($createdContact)->setDate(new \DateTime('now', new \DateTimeZone('UTC')))->setStatus('AUTHORISED')->setLineAmountTypes(LineAmountTypes::EXCLUSIVE);
                    $lineItem = new LineItem();
                    $lineItem->setDescription("Office Supplies")->setQuantity(10.0)->setUnitAmount(50.0)->setAccountCode("400");
                    $purchaseOrder->setLineItems([$lineItem]);
                    $purchaseOrders = new PurchaseOrders();
                    $purchaseOrders->setPurchaseOrders([$purchaseOrder]);
                    $apiResponse = $apiInstance->createPurchaseOrders($xero_tenant_id, $purchaseOrders);
                    $createdPurchaseOrder = $apiResponse->getPurchaseOrders()[0];
                    $message = "New purchase order created with ID: {$createdPurchaseOrder->getPurchaseOrderID()}\n" .
                        "Purchase Order Total: {$createdPurchaseOrder->getTotal()}\n" .
                        "Purchase Order Status: {$createdPurchaseOrder->getStatus()}";
                    break;
                // --- PAYROLL AU API CASES ---
                case 20:
                    $apiInstance = new XeroAPI\XeroPHP\Api\PayrollAuApi($guzzleClient, $config);
                    $employee = new Employee();
                    $homeAddress = new HomeAddress();
                    $homeAddress->setAddressLine1("123 Example Street")
                        ->setCity("Sydney")
                        ->setRegion("NSW")
                        ->setCountry("Australia")
                        ->setPostalCode("2000");

                    // Add TaxDeclaration
                    $taxDeclaration = new \XeroAPI\XeroPHP\Models\PayrollAu\TaxDeclaration();
                    $taxDeclaration->setAustralianResidentForTaxPurposes(true)
                        ->setEmploymentBasis("FULLTIME"); // Required field

                    // Add BankAccount
                    $bankAccount = new \XeroAPI\XeroPHP\Models\PayrollAu\BankAccount();
                    $bankAccount->setAccountName("Jane Smith")
                        ->setBsb("123456") // 6-digit BSB
                        ->setAccountNumber("12345678")
                        ->setRemainder(true)
                        ->setStatementText("Jane Smith Payroll"); // Required field

                    $employee->setFirstName("Jane")
                        ->setLastName("Smith")
                        ->setEmail("jane.smith@example.com")
                        ->setDateOfBirth(new \DateTime('1990-01-01'))
                        ->setHomeAddress($homeAddress)
                        ->setGender("F")
                        ->setPhone("0412345678") // Corrected from setPhone
                        ->setStartDate(new \DateTime('now', new \DateTimeZone('UTC')))
                        ->setStatus("ACTIVE")
                        ->setTaxDeclaration($taxDeclaration)
                        ->setBankAccounts([$bankAccount]);

                    // Send employee as an array directly
                    $apiResponse = $apiInstance->createEmployee($xero_tenant_id, [$employee]);
                    $createdEmployee = $apiResponse->getEmployees()[0];
                    $message = "New employee created: {$createdEmployee->getFirstName()} {$createdEmployee->getLastName()}, ID: {$createdEmployee->getEmployeeID()}";
                    break;
                case 21:
                    try {
                        $apiInstance = new XeroAPI\XeroPHP\Api\PayrollAuApi($guzzleClient, $config);

                        // Fetch active payroll calendars
                        $payrollCalendarsResponse = $apiInstance->getPayrollCalendars($xero_tenant_id);
                        $payrollCalendars = $payrollCalendarsResponse->getPayrollCalendars();

                        if (empty($payrollCalendars)) {
                            throw new Exception("No active payroll calendars found. Please create one in Xero.");
                        }

                        // Use the first active payroll calendar
                        $calendar = $payrollCalendars[0];
                        $payrollCalendarID = $calendar->getPayrollCalendarID();

                        //--- START: CORRECTED DATE LOGIC ---

                        // getPaymentDateAsDate() returns the *next* scheduled payment date.
                        // Let's assume it returns Thursday, June 12, 2025, like our successful example.
                        $paymentDate = $calendar->getPaymentDateAsDate();

                        // To avoid mutation errors, we clone the date to calculate the period end date.
                        // A common pay period ends the Sunday before a Thursday payment.
                        $periodEndDate = clone $paymentDate;
                        $periodEndDate->modify('last Sunday');

                        // Now calculate the period start date based on the end date.
                        // For a weekly period ending on Sunday, the start date is the prior Monday.
                        $periodStartDate = clone $periodEndDate;
                        $periodStartDate->modify('last Monday');

                        // Log the final calculated dates for debugging
                        error_log("Final Payment Date: " . $paymentDate->format('Y-m-d'));
                        error_log("Final Period Start Date: " . $periodStartDate->format('Y-m-d'));
                        error_log("Final Period End Date: " . $periodEndDate->format('Y-m-d'));

                        //--- END: CORRECTED DATE LOGIC ---

                        // Create a PayRun object with the correctly calculated dates
                        $payRun = new XeroAPI\XeroPHP\Models\PayrollAu\PayRun();
                        $payRun->setPayrollCalendarID($payrollCalendarID)
                            ->setPayRunStatus("DRAFT")
                            ->setPayRunPeriodStartDate($periodStartDate->format('Y-m-d'))
                            ->setPayRunPeriodEndDate($periodEndDate->format('Y-m-d'))
                            ->setPaymentDate($paymentDate->format('Y-m-d'));

                        error_log("Submitting PayRun JSON: " . json_encode($payRun));

                        // Submit the pay run to Xero
                        $apiResponse = $apiInstance->createPayRun($xero_tenant_id, [$payRun]);
                        $createdPayRun = $apiResponse->getPayRuns()[0];

                        // Success message
                        $message = "New pay run created: ID {$createdPayRun->getPayRunID()}, " .
                            "Period Start: {$createdPayRun->getPayRunPeriodStartDate()}, " .
                            "Period End: {$createdPayRun->getPayRunPeriodEndDate()}, " .
                            "Status: {$createdPayRun->getPayRunStatus()}";

                    } catch (ApiException $e) {
                        error_log("Error creating pay run: " . $e->getMessage() . " Body: " . $e->getResponseBody());
                        $message = "Error: " . htmlspecialchars($e->getMessage());
                    } catch (Exception $e) {
                        error_log("Error: " . $e->getMessage());
                        $message = "Error: " . htmlspecialchars($e->getMessage());
                    }
                    break;

                case 22:
                    try {
                        $apiInstance = new XeroAPI\XeroPHP\Api\PayrollAuApi($guzzleClient, $config);
                        $newPayRunID = null;

                        // 1. --- FIND OR CREATE A DRAFT PAY RUN ---
                        $getPayRunsResponse = $apiInstance->getPayRuns($xero_tenant_id, null, 'PayRunStatus=="DRAFT"');
                        $draftPayRuns = $getPayRunsResponse->getPayRuns();

                        if (!empty($draftPayRuns)) {
                            // If a draft exists, use its ID. We assume employees are already included.
                            $existingPayRun = $draftPayRuns[0];
                            $newPayRunID = $existingPayRun->getPayRunID();
                            $message = "Found existing draft Pay Run ID: {$newPayRunID}. Proceeding to update payslips...\n\n";
                        } else {
                            // If no draft exists, create a new one AND add employees to it.
                            $message = "No draft pay run found. Creating a new one...\n";
                            $payrollCalendarsResponse = $apiInstance->getPayrollCalendars($xero_tenant_id, null, 'CalendarType!="None"');
                            if (empty($payrollCalendarsResponse->getPayrollCalendars())) { throw new Exception("No active payroll calendars found."); }
                            $calendar = $payrollCalendarsResponse->getPayrollCalendars()[0];
                            $payrollCalendarID = $calendar->getPayrollCalendarID();
                            $paymentDate = $calendar->getPaymentDateAsDate();
                            $periodEndDate = (clone $paymentDate)->modify('last Sunday');
                            $periodStartDate = (clone $periodEndDate)->modify('last Monday');

                            // Create the initial empty PayRun
                            $payRunToCreate = new PayRun();
                            $payRunToCreate->setPayrollCalendarID($payrollCalendarID);
                            $createPayRunResponse = $apiInstance->createPayRun($xero_tenant_id, [$payRunToCreate]);
                            $newPayRunID = $createPayRunResponse->getPayRuns()[0]->getPayRunID();
                            $message .= "Successfully created empty Pay Run ID: {$newPayRunID}.\n";

                            // *** NEW STEP: ADD EMPLOYEES TO THE NEWLY CREATED PAY RUN ***
                            $message .= "Now including active employees in the pay run...\n";

                            // Get all active employees
                            $getEmployeesResponse = $apiInstance->getEmployees($xero_tenant_id, null, 'Status=="ACTIVE"');
                            $employees = $getEmployeesResponse->getEmployees();
                            if (empty($employees)) { throw new Exception("No active employees found to add to the pay run."); }

                            // Create a simple payslip object for each employee containing just their ID
                            $payslipsToAdd = [];
                            foreach ($employees as $employee) {
                                $payslip = new XeroAPI\XeroPHP\Models\PayrollAu\Payslip();
                                $payslip->setEmployeeID($employee->getEmployeeID());
                                $payslipsToAdd[] = $payslip;
                            }

                            // Create the update payload containing the list of payslips to add
                            $payRunUpdatePayload = new XeroAPI\XeroPHP\Models\PayrollAu\PayRun();
                            $payRunUpdatePayload->setPayslips($payslipsToAdd);

                            // Call updatePayRun to post the employees into the draft pay run
                            // Note: The body is an array containing the PayRun object
                            $apiInstance->updatePayRun($xero_tenant_id, $newPayRunID, [$payRunUpdatePayload]);

                            $message .= "Successfully added " . count($payslipsToAdd) . " employees. Pausing for 10 seconds for processing...\n\n";
                            sleep(10);
                        }

                        // 2. --- GET PAY ITEM IDs ---
                        $payItemsResponse = $apiInstance->getPayItems($xero_tenant_id);
                        $earningsRates = $payItemsResponse->getPayItems()->getEarningsRates();
                        $ordinaryHoursRateID = null;
                        foreach ($earningsRates as $rate) {
                            if ($rate->getName() === 'Ordinary Hours') {
                                $ordinaryHoursRateID = $rate->getEarningsRateID();
                                break;
                            }
                        }
                        if ($ordinaryHoursRateID === null) { throw new Exception("Could not find 'Ordinary Hours' earnings rate."); }

                        // 3. --- UPDATE EACH PAYSLIP IN THE PAY RUN ---
                        $getPayRunResponse = $apiInstance->getPayRun($xero_tenant_id, $newPayRunID);
                        $payslipsInRun = $getPayRunResponse->getPayRuns()[0]->getPayslips();

                        if (empty($payslipsInRun)) { throw new Exception("The pay run was found, but it still contains no payslips after the update."); }

                        $updatedCount = 0;
                        $skippedCount = 0;
                        foreach ($payslipsInRun as $payslip) {
                            $payslipID = $payslip->getPayslipID();
                            $employeeName = $payslip->getFirstName() . " " . $payslip->getLastName();

                            if (empty($payslipID)) {
                                $message .= " > Skipped employee {$employeeName} - could not find a valid PayslipID.\n";
                                $skippedCount++;
                                continue;
                            }

                            $earningsLine = new EarningsLine();
                            $earningsLine->setEarningsRateID($ordinaryHoursRateID)->setNumberOfUnits(22)->setRatePerUnit(30);

                            $payslipLines = new PayslipLines();
                            $payslipLines->setEarningsLines([$earningsLine]);

                            $apiInstance->updatePayslip($xero_tenant_id, $payslipID, [$payslipLines]);
                            $message .= " > Updated payslip for {$employeeName}\n";
                            $updatedCount++;
                        }

                        $message .= "\nFinished. Successfully updated {$updatedCount} payslip(s).";
                        if ($skippedCount > 0) { $message .= " Skipped {$skippedCount} payslip(s)."; }

                    } catch (ApiException $e) {
                        error_log("Error in action 22: " . $e->getMessage() . " Body: " . $e->getResponseBody());
                        $message = "API Error: " . htmlspecialchars($e->getMessage());
                    } catch (Exception $e) {
                        error_log("Error in action 22: " . $e->getMessage());
                        $message = "Error: " . htmlspecialchars($e->getMessage());
                    }
                    break;


                default:
                    $message = "Invalid action specified";
            }
        }
    } catch (ApiException $e) {
        error_log("AuthorizedResource: ApiException - " . $e->getMessage() .$e->getResponseBody() . " Code: " . $e->getCode());
        $message = "API Error: " . htmlspecialchars($e->getMessage());
        if ($e->getResponseBody()) {
            try {
                // Try to deserialize Accounting error first
                $error = AccountingObjectSerializer::deserialize(
                    $e->getResponseBody(),
                    '\XeroAPI\XeroPHP\Models\Accounting\Error', []
                );
                $validation_error = $error->getElements()[0]["validation_errors"][0]["message"] ?? null;
                if ($validation_error) {
                    $message = "API Validation Error: " . htmlspecialchars($validation_error);
                }
            } catch (Exception $deser_e) {
                // If it fails, it might be a Payroll error (which has a different structure)
                $responseBody = json_decode($e->getResponseBody());
                $message = "API Error: " . htmlspecialchars($responseBody->Detail ?? $e->getMessage());
                error_log("AuthorizedResource: Deserialization error: " . $deser_e->getMessage());
            }
        }
        if ($e->getCode() >= 500) {
            http_response_code($e->getCode());
            echo "<html><body><h1>Error</h1><p>Server Error: " . htmlspecialchars($e->getMessage()) . "</p><a href='/../TSS/xeroAPI/authorizedResource.php'>Return to dashboard</a></body></html>";
            exit;
        }
    } catch (Exception $e) {
        error_log("AuthorizedResource: Exception - " . $e->getMessage());
        $message = "Error: " . htmlspecialchars($e->getMessage());
    }
}
?>

<?php include_once('head.php'); ?>
<body>
<?php include_once('header.php'); ?>
<div class="container">
    <h1 class="mb-3 text-center">Xero PHP OAuth2 Dashboard</h1>
    <div class="text-center">
        <img src="<?php echo file_exists('images/connect-blue.svg') ? 'images/connect-blue.svg' : 'https://developer.xero.com/static/images/xero-logo-blue.svg'; ?>" alt="Xero Logo" class="img-fluid mb-3">
    </div>
    <div class="text-center">
        <p class="text-<?php echo $isConnected ? 'green' : 'yellow'; ?>">
            Status: <?php echo $isConnected ? 'Connected to Xero' : 'Not Connected'; ?>
        </p>
    </div>
    <div class="text-center mb-3">
        <?php if (!$isConnected): ?>
            <a href="<?php echo htmlspecialchars($_ENV['APP_BASE_URL']); ?>./authorization.php" class="btn btn-azure">
                <i class="ti ti-link me-2"></i> Connect to Xero
            </a>
        <?php else: ?>
            <a href="?disconnect=1&csrf_token=<?php echo htmlspecialchars($csrfToken); ?>" class="btn btn-red">Disconnect from Xero</a>
        <?php endif; ?>
    </div>

    <?php if (isset($message) && $message !== "No API calls"): ?>
        <div style="height: 500px" class="alert alert-<?php echo strpos($message, 'Error') === false && strpos($message, 'successfully') !== false ? 'success' : 'info'; ?>">
            <?php echo nl2br(htmlspecialchars($message)); ?>
        </div>
    <?php endif; ?>

    <?php if ($isConnected): ?>
        <div class="mb-3">
            <h2 class="mb-2">Xero API Operations</h2>
            <p class="text-muted mb-3">Perform actions using the Xero API. For Payroll actions, ensure you have the required `payroll.*` scopes.</p>
            <div class="row">
                <div class="col-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Actions</h3>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-vcenter card-table">
                                <thead>
                                <tr><th class="bg-light">Accounting API</th></tr>
                                </thead>
                                <tbody>
                                <tr><td><a href="?action=1" class="text-reset"><i class="ti ti-users me-2"></i> Get All Contacts</a></td></tr>
                                <tr><td><a href="?action=2" class="text-reset"><i class="ti ti-wallet me-2"></i> Create Account</a></td></tr>
                                <tr><td><a href="?action=3" class="text-reset"><i class="ti ti-building-bank me-2"></i> Get Active Bank Accounts</a></td></tr>
                                <tr><td><a href="?action=4" class="text-reset"><i class="ti ti-wallet me-2"></i> Read Account by ID</a></td></tr>
                                <tr><td><a href="?action=5"
                                           class="text-reset"><i class="ti ti-edit me-2"></i> Update Account</a></td></tr>
                                <tr><td><a href="?action=6" class="text-reset"><i class="ti ti-trash me-2"></i> Delete Account</a></td></tr>
                                <tr><td><a href="?action=7" class="text-reset"><i class="ti ti-file-invoice me-2"></i> Get Invoices (Last 24 Hours)</a></td></tr>
                                <tr><td><a href="?action=8" class="text-reset"><i class="ti ti-key me-2"></i> Get JWT Claims</a></td></tr>
                                <tr><td><a href="?action=9" class="text-reset"><i class="ti ti-user-plus me-2"></i> Create Contact</a></td></tr>
                                <tr><td><a href="?action=10" class="text-reset"><i class="ti ti-receipt me-2"></i> Create Invoice</a></td></tr>
                                <tr><td><a href="?action=11" class="text-reset"><i class="ti ti-shopping-cart me-2"></i> Create Purchase Order</a></td></tr>
                                </tbody>
                                <thead>
                                <tr><th class="bg-light">Payroll API (Australia)</th></tr>
                                </thead>
                                <tbody>
                                <tr><td><a href="?action=20" class="text-reset"><i class="ti ti-user-plus me-2"></i> Create Employee</a></td></tr>
                                <tr><td><a href="?action=21" class="text-reset"><i class="ti ti-calendar-stats me-2"></i> Create Draft Pay Run</a></td></tr>
                                <tr><td><a href="?action=22" class="text-reset"><i class="ti ti-file-check me-2"></i> Add Hours to Employee Payslip</a></td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-8">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">API Response</h3>
                        </div>
                        <div class="card-body bg-light-lt">
                            <pre><code><?php echo nl2br(htmlspecialchars($message)); ?></code></pre>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php include_once('../pages/footer.php'); ?>
<?php include_once('../pages/scripts.php'); ?>
</body>
</html>