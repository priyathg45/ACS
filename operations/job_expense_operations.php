<?php
set_time_limit(300);
ini_set('display_errors', 1); error_reporting(E_ALL);
session_start();

require_once __DIR__ . '/../service/JobExpenseService.php';

header('Content-Type: application/json');

// Get action from POST, GET, or JSON input
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// For DELETE requests or sometimes POST requests with specific headers,
// PHP's $_POST might be empty. We need to read from php://input.
if (empty($action) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
}

$jobExpenseService = new JobExpenseService();

switch ($action) {
    case 'add_job_expense':
        $jobId = $_POST['job_id'] ?? null;
        $description = $_POST['description'] ?? '';
        $amount = $_POST['amount'] ?? 0;
        $creditDebit = $_POST['credit_or_debit'] ?? 'debit';
        $expenseDate = $_POST['expense_date'] ?? date('Y-m-d');
        $userId = $_SESSION['user_id'] ?? null;

        $fileData = $_FILES['invoice_file'] ?? null;

        if (!$jobId || !$description || !$amount) {
            echo json_encode(['success' => false, 'message' => 'Job ID, description, and amount are required.']);
            exit;
        }

        // Validate credit/debit
        if (!in_array($creditDebit, ['credit', 'debit'], true)) {
            echo json_encode(['success' => false, 'message' => 'Invalid credit/debit selection.']);
            exit;
        }

        try {
            $expenseId = $jobExpenseService->addJobExpense(
                (int)$jobId,
                $description,
                (float)$amount,
                $creditDebit,
                $expenseDate,
                (int)$userId,
                $fileData
            );
            echo json_encode(['success' => true, 'message' => 'Job expense added successfully!', 'expense_id' => $expenseId]);
        } catch (Exception $e) {
            error_log("Error in add_job_expense: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Error adding job expense: ' . $e->getMessage()]);
        }
        break;

    case 'update_job_expense':
        $jobExpenseId = $_POST['job_expense_id'] ?? null;
        $description = $_POST['description'] ?? '';
        $amount = $_POST['amount'] ?? 0;
        $creditDebit = $_POST['credit_or_debit'] ?? 'debit';
        $expenseDate = $_POST['expense_date'] ?? date('Y-m-d');

        $fileData = $_FILES['invoice_file'] ?? null; // Will be null if no new file selected in the form

        if (!$jobExpenseId || !$description || !$amount) {
            echo json_encode(['success' => false, 'message' => 'Expense ID, description, and amount are required for update.']);
            exit;
        }

        // Validate credit/debit
        if (!in_array($creditDebit, ['credit', 'debit'], true)) {
            echo json_encode(['success' => false, 'message' => 'Invalid credit/debit selection.']);
            exit;
        }

        try {
            $jobExpenseService->updateJobExpense(
                (int)$jobExpenseId,
                $description,
                (float)$amount,
                $creditDebit,
                $expenseDate,
                $fileData
            );
            echo json_encode(['success' => true, 'message' => 'Job expense updated successfully!']);
        } catch (Exception $e) {
            error_log("Error in update_job_expense: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Error updating job expense: ' . $e->getMessage()]);
        }
        break;

    case 'delete_job_expense':
        // For delete, we expect the ID to come in the JSON payload
        $jobExpenseId = $input['job_expense_id'] ?? null;

        if (!$jobExpenseId) {
            echo json_encode(['success' => false, 'message' => 'Job Expense ID is required for deletion.']);
            exit;
        }

        try {
            $jobExpenseService->deleteJobExpense((int)$jobExpenseId);
            echo json_encode(['success' => true, 'message' => 'Job expense deleted successfully!']);
        } catch (Exception $e) {
            error_log("Error in delete_job_expense: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Error deleting job expense: ' . $e->getMessage()]);
        }
        break;

    case 'get_job_expenses':
        $jobId = $_GET['job_id'] ?? null;

        if (!$jobId) {
            echo json_encode(['success' => false, 'message' => 'Job ID is required.']);
            exit;
        }

        try {
            $expenses = $jobExpenseService->getJobExpensesByJobId((int)$jobId);
            echo json_encode(['success' => true, 'expenses' => $expenses]);
        } catch (Exception $e) {
            error_log("Error in get_job_expenses: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Error fetching job expenses: ' . $e->getMessage()]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
        break;
}