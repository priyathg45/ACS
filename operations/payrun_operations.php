<?php

// Set a longer timeout for this script, as Xero API calls can be slow.
set_time_limit(300);

ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../service/PayRunService.php';
require_once __DIR__ . '/../service/XeroSyncService.php';
require_once __DIR__ . '/../xeroAPI/TokenStorage.php';
require_once __DIR__ . '/../xeroAPI/TokenRefresh.php';

use Dotenv\Dotenv;
use XeroAPI\XeroPHP\Api\PayrollAuApi;
use XeroAPI\XeroPHP\Configuration;
use XeroAPI\XeroPHP\ApiException;

header('Content-Type: application/json');

function handleException(Exception $e, $action = '', $id = null, $log = [])
{
    $statusCode = 500;
    $errorMessage = $e->getMessage();
    $userMessage = $errorMessage;

    if ($e instanceof ApiException) {
        $statusCode = $e->getCode();
        $responseBody = $e->getResponseBody();
        $decodedBody = json_decode($responseBody);
        $userMessage = $decodedBody->Message ?? ($decodedBody->Detail ?? ($decodedBody->title ?? 'An unknown Xero API error occurred.'));
    } else if (strpos($errorMessage, 'SQLSTATE[42S22]') !== false) {
        $userMessage = "Database error: Invalid column referenced.";
    }

    $logMessage = sprintf(
        "Error in action '%s' for ID '%s'. Message: %s | User: %s | Role: %s | File: %s:%d",
        $action,
        $id ?? 'N/A',
        $errorMessage,
        $_SESSION['user_id'] ?? 'Unknown',
        $_SESSION['user_role'] ?? 'Unknown',
        $e->getFile(),
        $e->getLine()
    );
    error_log($logMessage);

    http_response_code($statusCode);
    echo json_encode(['success' => false, 'message' => $userMessage, 'log' => $log]);
    exit;
}

function initializeXeroApi(): PayrollAuApi
{
    $dotenv = Dotenv::createImmutable(__DIR__ . '/../');
    $dotenv->load();
    $store = new TokenStorage();
    $refresh = new TokenRefresh();
    $accessToken = $refresh->checkToken($store->get(null, 'access_token'), $store->get(null, 'refresh_token'));
    $tenantId = $store->get(null, 'xero_tenant_id');

    if (!$accessToken || !$tenantId) {
        throw new Exception("Not connected to Xero. Please re-authenticate.");
    }

    $config = Configuration::getDefaultConfiguration()->setAccessToken($accessToken);
    return new PayrollAuApi(new GuzzleHttp\Client(), $config);
}


$action = $_POST['action'] ?? $_GET['action'] ?? '';
$payRunService = new PayRunService();

switch ($action) {
    case 'get_paginated_pay_runs':
        try {
            $page = (int)($_GET['page'] ?? 1);
            $perPage = 15;
            $offset = ($page - 1) * $perPage;

            $payRuns = $payRunService->getPaginatedPayRuns($perPage, $offset);
            $total = $payRunService->getPayRunCount();

            echo json_encode([
                'success' => true,
                'payRuns' => $payRuns,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'total_pages' => ceil($total / $perPage),
                ]
            ]);
        } catch (Exception $e) {
            handleException($e, 'get_paginated_pay_runs');
        }
        break;

    case 'get_pay_run_details':
        try {
            $payRunId = $_GET['id'] ?? null;
            if (!is_numeric($payRunId) || $payRunId <= 0) {
                throw new Exception("Invalid Pay Run ID: Must be a positive integer.");
            }

            $details = $payRunService->getPayRunDetailsForXero((int)$payRunId);
            if (!$details) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Pay Run not found. It may have been deleted.']);
                exit;
            }

            echo json_encode(['success' => true, 'details' => $details]);
        } catch (Exception $e) {
            handleException($e, 'get_pay_run_details', $payRunId);
        }
        break;

    case 'get_payroll_calendars':
        try {
            $apiInstance = initializeXeroApi();
            $store = new TokenStorage();
            $tenantId = $store->get(null, 'xero_tenant_id');
            $calendars = $apiInstance->getPayrollCalendars($tenantId, null, 'CalendarType!="None"')->getPayrollCalendars();

            $formattedCalendars = array_map(function($cal) {
                return [
                    'id' => $cal->getPayrollCalendarID(),
                    'name' => $cal->getName(),
                    'calendarType' => $cal->getCalendarType(),
                    'startDate' => XeroSyncService::parseXeroDate($cal->getStartDate())->format('Y-m-d'),
                    'paymentDate' => XeroSyncService::parseXeroDate($cal->getPaymentDate())->format('Y-m-d'),
                ];
            }, $calendars);

            echo json_encode(['success' => true, 'calendars' => $formattedCalendars]);
        } catch (Exception $e) {
            handleException($e, 'get_payroll_calendars');
        }
        break;

    case 'process_pay_run_in_xero':
        $localPayRunId = $_POST['pay_run_id'] ?? null;
        $xeroCalendarId = $_POST['payroll_calendar_id'] ?? null;

        try {
            if (!is_numeric($localPayRunId) || $localPayRunId <= 0 || !$xeroCalendarId) {
                throw new Exception('Invalid Pay Run ID or missing Payroll Calendar ID.');
            }

            $xeroSyncService = new XeroSyncService($payRunService);
            $result = $xeroSyncService->processPayRun((int)$localPayRunId, $xeroCalendarId, $_SESSION['user_id'] ?? 'N/A');

            // The service now returns a structured report, not just logs
            echo json_encode(['success' => true, 'message' => 'Pay run processed successfully.', 'report' => $result['report']]);
        } catch (Exception $e) {
            // The service will collect logs in its report property, but we can't access it here.
            // So we'll continue to rely on the general log and message from the exception.
            handleException($e, 'process_pay_run_in_xero', $localPayRunId);
        }
        break;

    case 'delete_payslip_line':
        $payRunId = isset($_POST['pay_run_id']) ? (int)$_POST['pay_run_id'] : 0;
        $employeeId = isset($_POST['employee_id']) ? (int)$_POST['employee_id'] : 0;
        $lineDescription = trim($_POST['line_description'] ?? '');

        try {
            if ($payRunId <= 0 || $employeeId <= 0 || $lineDescription === '') {
                throw new Exception('Missing required parameters to delete the payslip line.');
            }

            $result = $payRunService->deletePayslipLinesByDescription($payRunId, $employeeId, $lineDescription);

            $message = 'Payslip line removed successfully.';
            if ($result['pay_run_deleted']) {
                $message = 'All payslip lines were removed, and the pay run has been deleted.';
            }

            echo json_encode([
                'success' => true,
                'message' => $message,
                'meta' => $result
            ]);
        } catch (Exception $e) {
            handleException($e, 'delete_payslip_line', $payRunId);
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Invalid action provided: $action"]);
        break;
}