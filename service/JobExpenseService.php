<?php
require_once __DIR__ . '/../classes/Database.php';

class JobExpenseService
{
    private $db;
    private $baseUploadDir;

    public function __construct() {
        try {
            $this->db = new Database();
            $this->baseUploadDir = __DIR__ . '/../uploads/job_expenses/';
            error_log("JobExpenseService: Database connection established. Base upload dir: " . $this->baseUploadDir);
        } catch (Exception $e) {
            error_log("JobExpenseService: Failed to connect to database: " . $e->getMessage());
            throw $e;
        }
    }

    // Helper to get the job-specific upload directory
    private function getJobUploadDir(int $jobId): string {
        $dir = $this->baseUploadDir . $jobId . '/';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true); // Create directory recursively if it doesn't exist
            error_log("JobExpenseService: Created job expense directory: $dir");
        }
        return $dir;
    }

    public function addJobExpense($jobId, $description, $amount, $creditDebit, $expenseDate, $userId = null, $fileData = null) {
        $this->db->beginTransaction();
        try {
            $linkedFilePath = null;
            if ($fileData && $fileData['error'] === UPLOAD_ERR_OK) {
                $uploadDir = $this->getJobUploadDir((int)$jobId); // Use job-specific directory

                $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png'];
                $fileType = $fileData['type'];
                if (!in_array($fileType, $allowedTypes)) {
                    throw new Exception('Invalid file type. Only PDF, JPG, and PNG are allowed for expense invoices.');
                }

                // Sanitize file name to prevent directory traversal issues
                $originalFileName = basename($fileData['name']);
                $extension = pathinfo($originalFileName, PATHINFO_EXTENSION);
                $fileName = uniqid() . '.' . $extension; // Generate unique name, keep original extension
                $targetFile = $uploadDir . $fileName;

                if (!move_uploaded_file($fileData['tmp_name'], $targetFile)) {
                    throw new Exception('Failed to upload expense invoice file.');
                }
                // Store only the file name in the DB, not the full path, as the path is derived from job_id
                $linkedFilePath = $fileName;
                error_log("JobExpenseService: Expense invoice uploaded to job $jobId: $fileName");
            }

            $this->db->query("
                INSERT INTO job_expenses (job_id, description, amount, credit_or_debit, expense_date, user_id, linked_file_path)
                VALUES (:job_id, :description, :amount, :credit_or_debit, :expense_date, :user_id, :linked_file_path)
            ");
            $this->db->bind(':job_id', $jobId);
            $this->db->bind(':description', $description);
            $this->db->bind(':amount', $amount);
            $this->db->bind(':credit_or_debit', $creditDebit);
            $this->db->bind(':expense_date', $expenseDate);
            $this->db->bind(':user_id', $userId);
            $this->db->bind(':linked_file_path', $linkedFilePath);
            $this->db->execute();
            $expenseId = $this->db->lastInsertId();
            $this->db->commit();
            error_log("JobExpenseService: Added expense ID $expenseId for job $jobId.");
            return $expenseId;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error in addJobExpense for job $jobId: " . $e->getMessage());
            throw $e;
        }
    }

    public function updateJobExpense($jobExpenseId, $description, $amount, $creditDebit, $expenseDate, $fileData = null) {
        $this->db->beginTransaction();
        try {
            // Get current expense details including job_id and linked_file_path
            $this->db->query("SELECT job_id, linked_file_path FROM job_expenses WHERE job_expense_id = :job_expense_id");
            $this->db->bind(':job_expense_id', $jobExpenseId);
            $expenseDetails = $this->db->single();

            if (!$expenseDetails) {
                throw new Exception("Job expense with ID $jobExpenseId not found for update.");
            }

            $jobId = $expenseDetails->job_id;
            $currentFilePath = $expenseDetails->linked_file_path;
            $linkedFilePath = $currentFilePath; // Default to current file path if no new file or error

            if ($fileData && $fileData['error'] === UPLOAD_ERR_OK) {
                $uploadDir = $this->getJobUploadDir((int)$jobId); // Use job-specific directory

                $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png'];
                $fileType = $fileData['type'];
                if (!in_array($fileType, $allowedTypes)) {
                    throw new Exception('Invalid file type. Only PDF, JPG, and PNG are allowed for expense invoices.');
                }

                // Delete old file if it exists and a new one is being uploaded
                if ($currentFilePath && file_exists($uploadDir . $currentFilePath)) {
                    unlink($uploadDir . $currentFilePath);
                    error_log("JobExpenseService: Old expense invoice deleted: $currentFilePath for expense ID $jobExpenseId.");
                }

                $originalFileName = basename($fileData['name']);
                $extension = pathinfo($originalFileName, PATHINFO_EXTENSION);
                $fileName = uniqid() . '.' . $extension; // Generate unique name, keep original extension
                $targetFile = $uploadDir . $fileName;

                if (!move_uploaded_file($fileData['tmp_name'], $targetFile)) {
                    throw new Exception('Failed to upload new expense invoice file.');
                }
                $linkedFilePath = $fileName; // Store only the file name
                error_log("JobExpenseService: New expense invoice uploaded to job $jobId: $fileName for expense ID $jobExpenseId.");
            } else if ($fileData && $fileData['error'] !== UPLOAD_ERR_NO_FILE) {
                // Handle other upload errors (e.g., file too large, partial upload)
                throw new Exception('File upload error: ' . $fileData['error']);
            }
            // If UPLOAD_ERR_NO_FILE, $linkedFilePath remains $currentFilePath (no change)

            $this->db->query("
                UPDATE job_expenses
                SET description = :description,
                    amount = :amount,
                    credit_or_debit = :credit_or_debit,
                    expense_date = :expense_date,
                    linked_file_path = :linked_file_path
                WHERE job_expense_id = :job_expense_id
            ");
            $this->db->bind(':description', $description);
            $this->db->bind(':amount', $amount);
            $this->db->bind(':credit_or_debit', $creditDebit);
            $this->db->bind(':expense_date', $expenseDate);
            $this->db->bind(':linked_file_path', $linkedFilePath);
            $this->db->bind(':job_expense_id', $jobExpenseId);
            $this->db->execute();
            $this->db->commit();
            error_log("JobExpenseService: Updated expense ID $jobExpenseId.");
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error in updateJobExpense for expense $jobExpenseId: " . $e->getMessage());
            throw $e;
        }
    }

    public function getJobExpensesByJobId(int $jobId) {
        try {
            $this->db->query("
                SELECT
                    je.job_expense_id,
                    je.job_id,
                    je.description,
                    je.amount,
                    je.credit_or_debit,
                    je.expense_date,
                    je.user_id,
                    je.linked_file_path,
                    je.linked_invoice_item_id,
                    CONCAT(u.first_name, ' ', u.last_name) as user_name
                FROM job_expenses je
                LEFT JOIN users u ON je.user_id = u.userID
                WHERE je.job_id = :job_id
                ORDER BY je.expense_date DESC, je.job_expense_id DESC
            ");
            $this->db->bind(':job_id', $jobId);
            $result = $this->db->resultSet();
            error_log("getJobExpensesByJobId for job $jobId: Fetched " . count($result) . " expenses.");

            // Add full file URL for frontend consumption
            $formattedResults = array_map(function($expense) {
                if ($expense->linked_file_path) {
                    $expense->linked_file_url = $expense->linked_file_path;
                } else {
                    $expense->linked_file_url = null;
                }
                return $expense;
            }, $result);

            return $formattedResults;
        } catch (Exception $e) {
            error_log("Error in getJobExpensesByJobId for job $jobId: " . $e->getMessage());
            throw $e;
        }
    }

    public function getUninvoicedJobExpenses(int $jobId) {
        try {
            $this->db->query("
                SELECT job_expense_id, description, amount, credit_or_debit, expense_date
                FROM job_expenses
                WHERE job_id = :job_id AND linked_invoice_item_id IS NULL
                ORDER BY expense_date ASC
            ");
            $this->db->bind(':job_id', $jobId);
            $result = $this->db->resultSet();
            error_log("getUninvoicedJobExpenses for job $jobId: Fetched " . count($result) . " uninvoiced expenses.");
            return $result;
        } catch (Exception $e) {
            error_log("Error in getUninvoicedJobExpenses for job $jobId: " . $e->getMessage());
            throw $e;
        }
    }

    public function linkJobExpenseToInvoiceItem(int $jobExpenseId, int $invoiceItemId) {
        try {
            $this->db->query("UPDATE job_expenses SET linked_invoice_item_id = :invoice_item_id WHERE job_expense_id = :job_expense_id");
            $this->db->bind(':invoice_item_id', $invoiceItemId);
            $this->db->bind(':job_expense_id', $jobExpenseId);
            $result = $this->db->execute();
            error_log("JobExpenseService: Linked job expense $jobExpenseId to invoice item $invoiceItemId.");
            return $result;
        } catch (Exception $e) {
            error_log("Error in linkJobExpenseToInvoiceItem: " . $e->getMessage());
            throw $e;
        }
    }

    public function unlinkJobExpensesFromInvoiceItems(array $invoiceItemIds) {
        if (empty($invoiceItemIds)) {
            return true;
        }
        $placeholders = implode(',', array_fill(0, count($invoiceItemIds), '?'));
        try {
            $this->db->query("UPDATE job_expenses SET linked_invoice_item_id = NULL WHERE linked_invoice_item_id IN ($placeholders)");
            foreach ($invoiceItemIds as $index => $id) {
                $this->db->bind($index + 1, $id);
            }
            $result = $this->db->execute();
            error_log("JobExpenseService: Unlinked " . count($invoiceItemIds) . " job expenses from invoice items.");
            return $result;
        } catch (Exception $e) {
            error_log("Error in unlinkJobExpensesFromInvoiceItems: " . $e->getMessage());
            throw $e;
        }
    }

    public function deleteJobExpense(int $jobExpenseId) {
        $this->db->beginTransaction();
        try {
            // Get job_id and file path before deleting the record
            $this->db->query("SELECT job_id, linked_file_path FROM job_expenses WHERE job_expense_id = :job_expense_id");
            $this->db->bind(':job_expense_id', $jobExpenseId);
            $result = $this->db->single();

            $jobId = $result ? $result->job_id : null;
            $filePathToDelete = $result ? $result->linked_file_path : null;

            $this->db->query("DELETE FROM job_expenses WHERE job_expense_id = :job_expense_id");
            $this->db->bind(':job_expense_id', $jobExpenseId);
            $this->db->execute();

            // If a file was linked, delete it from the server from the job-specific folder
            if ($filePathToDelete && $jobId) {
                $uploadDir = $this->getJobUploadDir((int)$jobId);
                $fullPath = $uploadDir . $filePathToDelete;
                if (file_exists($fullPath)) {
                    unlink($fullPath);
                    error_log("JobExpenseService: Deleted expense invoice file: $fullPath for expense ID $jobExpenseId.");
                }
            }

            $this->db->commit();
            error_log("JobExpenseService: Deleted expense ID $jobExpenseId.");
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error in deleteJobExpense for expense $jobExpenseId: " . $e->getMessage());
            throw $e;
        }
    }
}