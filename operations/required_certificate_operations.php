<?php 
session_start();
require_once __DIR__ . '/../service/RequiredCertificateService.php';
require_once __DIR__ . '/../classes/RequiredCertificate.php';
header('Content-Type: application/json');

$requiredCertificateService = new RequiredCertificateService();

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'get_all_required_certificates':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $certificates = $requiredCertificateService->getAllRequiredCertificates();
            echo json_encode([
                'success' => true,
                'data' => $certificates
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Error fetching required certificates: ' . $e->getMessage()
            ]);
        }
        break;

    case 'get_user_required_certificates':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $userID = $_GET['userID'] ?? $_SESSION['user_id'];

            if (!$userID) {
                throw new Exception('User ID not provided');
            }

            $certificates = $requiredCertificateService->getUserRequiredCertificatesWithStatus($userID);
            echo json_encode([
                'success' => true,
                'data' => $certificates
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Error fetching user required certificates: ' . $e->getMessage()
            ]);
        }
        break;

    case 'upload_required_certificate':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            if (!isset($_POST['userID']) || !isset($_POST['requiredCertificateID']) || !isset($_POST['issueDate'])) {
                throw new Exception('Missing required fields');
            }

            $upload = new UserRequiredCertificateUpload();
            $upload->setUserID($_POST['userID']);
            $upload->setRequiredCertificateID($_POST['requiredCertificateID']);
            $upload->setIssueDate($_POST['issueDate']);
            $upload->setExpiryDate($_POST['expiryDate'] ?? null);

            // Handle file upload
            if (isset($_FILES['certificateImage']) && $_FILES['certificateImage']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../uploads/required_certificates/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
                $fileType = $_FILES['certificateImage']['type'];
                if (!in_array($fileType, $allowedTypes)) {
                    throw new Exception('Invalid file type. Only JPEG and PNG are allowed.');
                }

                $fileName = uniqid() . '-' . basename($_FILES['certificateImage']['name']);
                $targetFile = $uploadDir . $fileName;

                if (move_uploaded_file($_FILES['certificateImage']['tmp_name'], $targetFile)) {
                    $upload->setCertificateImage($fileName);
                } else {
                    throw new Exception('Failed to upload certificate image');
                }
            } else {
                throw new Exception('Certificate image is required');
            }
            // Handle backside image upload (optional)
            if (isset($_FILES['certificateImageBack']) && $_FILES['certificateImageBack']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../uploads/required_certificates/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
                $fileType = $_FILES['certificateImageBack']['type'];
                if (!in_array($fileType, $allowedTypes)) {
                    throw new Exception('Invalid file type for backside. Only JPEG and PNG are allowed.');
                }

                $fileName = uniqid() . '-back-' . basename($_FILES['certificateImageBack']['name']);
                $targetFile = $uploadDir . $fileName;

                if (move_uploaded_file($_FILES['certificateImageBack']['tmp_name'], $targetFile)) {
                    $upload->setCertificateImageBack($fileName);
                } else {
                    throw new Exception('Failed to upload certificate backside image');
                }
            } else {
                $upload->setCertificateImageBack(null);
            }


            $uploadID = $requiredCertificateService->uploadRequiredCertificate($upload);

            if ($uploadID) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Required certificate uploaded successfully',
                    'uploadID' => $uploadID
                ]);
            } else {
                throw new Exception('Failed to upload required certificate');
            }
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    case 'delete_required_certificate_upload':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            if (!isset($_POST['uploadID'])) {
                throw new Exception('Upload ID not provided');
            }

            $success = $requiredCertificateService->deleteRequiredCertificateUpload($_POST['uploadID']);

            if ($success) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Required certificate deleted successfully'
                ]);
            } else {
                throw new Exception('Failed to delete required certificate');
            }
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    default:
        echo json_encode([
            'success' => false,
            'message' => 'Invalid action'
        ]);
        break;
}
?>