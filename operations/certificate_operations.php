<?php 
session_start();
require_once __DIR__ . '/../service/CertificateService.php';
require_once __DIR__ . '/../classes/Certificate.php';
header('Content-Type: application/json');

$certificateService = new CertificateService();

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'add_certificate':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            // Validate certificate type
            if (!in_array($_POST['certificateType'] ?? '', ['Permanent', 'Renewable'])) {
                throw new Exception('Invalid certificate type');
            }
            // Validate expiry date for Renewable certificates
            if ($_POST['certificateType'] === 'Renewable' && empty($_POST['expiryDate'])) {
                throw new Exception('Expiry date is required for Renewable certificates');
            }

            $certificate = new Certificate();
            $certificate->setUserID($_POST['userID'] ?? '');
            $certificate->setName($_POST['name'] ?? '');
            $certificate->setCertificateCategory($_POST['certificateCategory'] ?? '');
            $certificate->setCertificateType($_POST['certificateType'] ?? '');
            $certificate->setIssueDate($_POST['issueDate'] ?? '');
            $certificate->setExpiryDate($_POST['expiryDate'] ?? '');

            if (isset($_FILES['certificateImage']) && $_FILES['certificateImage']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../uploads/certificates/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $fileName = uniqid() . '-' . basename($_FILES['certificateImage']['name']);
                $targetFile = $uploadDir . $fileName;

                if (move_uploaded_file($_FILES['certificateImage']['tmp_name'], $targetFile)) {
                    $certificate->setCertificateImage($fileName);
                } else {
                    throw new Exception('Failed to upload certificate image');
                }
            } else {
                $certificate->setCertificateImage(null);
            }

             // Handle backside image upload (optional)
            if (isset($_FILES['certificateImageBack']) && $_FILES['certificateImageBack']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../uploads/certificates/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $fileName = uniqid() . '-back-' . basename($_FILES['certificateImageBack']['name']);
                $targetFile = $uploadDir . $fileName;

                if (move_uploaded_file($_FILES['certificateImageBack']['tmp_name'], $targetFile)) {
                    $certificate->setCertificateImageBack($fileName);
                } else {
                    throw new Exception('Failed to upload certificate backside image');
                }
            } else {
                $certificate->setCertificateImageBack(null);
            }

            $result = $certificateService->addCertificate($certificate);

            echo json_encode([
                'success' => $result,
                'message' => $result ? 'Certificate added successfully' : 'Failed to add certificate'
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'get_certificate':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !isset($_GET['certificateID'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            exit;
        }
        $certificateID = $_GET['certificateID'];
        $certificate = $certificateService->getCertificateById($certificateID);

        if ($certificate) {
            echo json_encode(['success' => true, 'certificate' => $certificate]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Certificate not found']);
        }
        break;

    case 'get_certificates_by_user':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !isset($_GET['userID'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            exit;
        }
        $userID = $_GET['userID'];
        $certificates = $certificateService->getCertificatesByUserId($userID);
        echo json_encode(['success' => true, 'certificates' => $certificates]);
        break;

    case 'update_certificate':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            // Validate certificate type
            if (!in_array($_POST['certificateType'] ?? '', ['Permanent', 'Renewable'])) {
                throw new Exception('Invalid certificate type');
            }
            // Validate expiry date for Renewable certificates
            if ($_POST['certificateType'] === 'Renewable' && empty($_POST['expiryDate'])) {
                throw new Exception('Expiry date is required for Renewable certificates');
            }

            $certificate = new Certificate();
            $certificate->setCertificateID($_POST['certificateID'] ?? '');
            $certificate->setName($_POST['name'] ?? '');
            $certificate->setCertificateCategory($_POST['certificateCategory'] ?? '');
            $certificate->setCertificateType($_POST['certificateType'] ?? '');
            $certificate->setIssueDate($_POST['issueDate'] ?? '');
            $certificate->setExpiryDate($_POST['expiryDate'] ?? '');

            if (isset($_FILES['certificateImage']) && $_FILES['certificateImage']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../uploads/certificates/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $fileName = uniqid() . '-' . basename($_FILES['certificateImage']['name']);
                $targetFile = $uploadDir . $fileName;

                if (move_uploaded_file($_FILES['certificateImage']['tmp_name'], $targetFile)) {
                    $certificate->setCertificateImage($fileName);
                } else {
                    throw new Exception('Failed to upload certificate image');
                }
            } else {
                $certificate->setCertificateImage($_POST['existingImage'] ?? null);
            }
              // Handle backside image upload (optional)
            if (isset($_FILES['certificateImageBack']) && $_FILES['certificateImageBack']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../uploads/certificates/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $fileName = uniqid() . '-back-' . basename($_FILES['certificateImageBack']['name']);
                $targetFile = $uploadDir . $fileName;

                if (move_uploaded_file($_FILES['certificateImageBack']['tmp_name'], $targetFile)) {
                    $certificate->setCertificateImageBack($fileName);
                } else {
                    throw new Exception('Failed to upload certificate backside image');
                }
            } else {
                $certificate->setCertificateImageBack($_POST['existingImageBack'] ?? null);
            }

            $result = $certificateService->updateCertificate($certificate);

            echo json_encode([
                'success' => $result,
                'message' => $result ? 'Certificate updated successfully' : 'Failed to update certificate'
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'delete_certificate':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['certificateID'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            exit;
        }
        $certificateID = $_POST['certificateID'];
        $result = $certificateService->deleteCertificate($certificateID);
        echo json_encode([
            'success' => $result,
            'message' => $result ? 'Certificate deleted successfully' : 'Failed to delete certificate'
        ]);
        break;

    case 'get_all_certificates':
        $certificates = $certificateService->getAllCertificates();
        echo json_encode(['success' => true, 'certificates' => $certificates]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
exit;