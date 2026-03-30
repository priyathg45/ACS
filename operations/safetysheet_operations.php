<?php
header('Content-Type: application/json');
require_once '../vendor/autoload.php';
require_once '../classes/Database.php';
require_once '../classes/SafetySheet.php';
require_once '../service/SafetySheetService.php';

use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

try {
    $safetySheetService = new SafetySheetService();
    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    switch ($action) {
        case 'uploadSafetySheet':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }

            if (!isset($_FILES['safetySheetFile']) || $_FILES['safetySheetFile']['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('No valid file uploaded');
            }

            if ($_FILES['safetySheetFile']['type'] !== 'application/pdf') {
                throw new Exception('Only PDF files are allowed');
            }

            $jobID = $_POST['jobID'] ?? 0;
            $userID = $_POST['userID'] ?? 0;
            if (!$jobID || !$userID) {
                throw new Exception('Job ID and User ID are required');
            }

            $uploadDir = '../uploads/safetysheets/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $fileName = $_FILES['safetySheetFile']['name'];
            $filePath = uniqid() . '-' . basename($fileName);
            $targetFile = $uploadDir . $filePath;

            if (!move_uploaded_file($_FILES['safetySheetFile']['tmp_name'], $targetFile)) {
                throw new Exception('Failed to upload safety sheet');
            }

            $safetySheet = new SafetySheet();
            $safetySheet->setJobID($jobID);
            $safetySheet->setUserID($userID);
            $safetySheet->setFileName($fileName);
            $safetySheet->setFilePath($filePath);

            $result = $safetySheetService->uploadSafetySheet($safetySheet);

            echo json_encode([
                'success' => $result,
                'message' => $result ? 'Safety sheet uploaded successfully' : 'Failed to upload safety sheet'
            ]);
            break;

        case 'getSafetySheets':
            $input = json_decode(file_get_contents('php://input'), true);
            $jobID = $input['jobID'] ?? 0;
            $userID = $input['userID'] ?? 0;
            if (!$jobID) {
                throw new Exception('Job ID is required');
            }

            $safetySheets = $safetySheetService->getSafetySheets($jobID, $userID);
            echo json_encode([
                'success' => true,
                'safetySheets' => $safetySheets
            ]);
            break;

        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>