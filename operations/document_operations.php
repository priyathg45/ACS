<?php
session_start();
require_once __DIR__ . '/../service/DocumentService.php';
require_once __DIR__ . '/../classes/Document.php';
header('Content-Type: application/json');

$documentService = new DocumentService();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

function sendJson($success, $message, $data = []) {
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}

switch ($action) {
case 'add_document':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJson(false, 'Invalid request method');
    }

    $userId = trim($_POST['user_id'] ?? '');
    if (!$userId) {
        sendJson(false, 'User ID is required');
    }

    if ($documentService->hasDocumentForCurrentMonth($userId)) {
        sendJson(false, 'You have already uploaded all required documents for this month');
    }

    $imageFields = [
        'odometer_image' => 'Odometer Image',
        'license_front_image' => 'License Front Image',
        'service_sticker_image' => 'Service Sticker Image',
        'front_external_image' => 'Front External Image',
        'rear_external_image' => 'Rear External Image',
        'drivers_side_external_image' => 'Drivers Side External Image',
        'passenger_side_external_image' => 'Passenger Side External Image',
        'cabin_internal_image' => 'Cabin Internal Image',
        'cargo_area_rear_internal_image' => 'Cargo Area Rear Internal Image',
        'cargo_area_driver_side_internal_image' => 'Cargo Area Driver Side Internal Image',
        'cargo_area_passenger_side_internal_image' => 'Cargo Area Passenger Side Internal Image'
    ];

    foreach ($imageFields as $field => $label) {
        if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
            sendJson(false, "$label is required");
        }
    }

    $document = new Document();
    $document->setUserID($userId);
    $document->setIsVisible(1);
    $document->setNotes(trim($_POST['notes'] ?? ''));

    $uploadDir = '../uploads/documents/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    foreach ($imageFields as $field => $label) {
        $safeName = uniqid() . '-' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($_FILES[$field]['name']));
        $targetFile = $uploadDir . $safeName;

        if (move_uploaded_file($_FILES[$field]['tmp_name'], $targetFile)) {
            $setter = 'set' . str_replace(' ', '', ucwords(str_replace('_', ' ', $field)));
            $document->$setter($safeName);
        } else {
            sendJson(false, "Failed to upload $label");
        }
    }

    $result = $documentService->addDocument($document);
    sendJson($result, $result ? 'Documents added successfully' : 'Failed to add documents');
    break;

case 'get_document':
    if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !isset($_GET['documentID'])) {
        sendJson(false, 'Invalid request');
    }

    $documentID = trim($_GET['documentID']);
    $document = $documentService->getDocumentById($documentID);

    if (!$document) {
        sendJson(false, 'Document not found');
    }

    $isExpired = $documentService->isDocumentExpired($documentID);
    sendJson(true, 'Document retrieved successfully', ['document' => [
        'documentID' => $document->getDocumentID(),
        'userID' => $document->getUserID(),
        'odometer_image' => $document->getOdometerImage(),
        'license_front_image' => $document->getLicenseFrontImage(),
        'service_sticker_image' => $document->getServiceStickerImage(),
        'front_external_image' => $document->getFrontExternalImage(),
        'rear_external_image' => $document->getRearExternalImage(),
        'drivers_side_external_image' => $document->getDriversSideExternalImage(),
        'passenger_side_external_image' => $document->getPassengerSideExternalImage(),
        'cabin_internal_image' => $document->getCabinInternalImage(),
        'cargo_area_rear_internal_image' => $document->getCargoAreaRearInternalImage(),
        'cargo_area_driver_side_internal_image' => $document->getCargoAreaDriverSideInternalImage(),
        'cargo_area_passenger_side_internal_image' => $document->getCargoAreaPassengerSideInternalImage(),
        'notes' => $document->getNotes(),
        'uploaded_at' => $document->getUploadedAt(),
        'updated_at' => $document->getUpdatedAt(),
        'is_visible' => $document->getIsVisible(),
        'expiry_date' => $document->getExpiryDate(),
        'is_expired' => $isExpired
    ]]);
    break;

case 'get_visible_document_by_user':
    if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !isset($_GET['userID'])) {
        sendJson(false, 'Invalid request');
    }

    $userID = trim($_GET['userID']);
    $document = $documentService->getVisibleDocumentByUserId($userID);

    if (!$document) {
        sendJson(false, 'No visible document found');
    }

    $isExpired = $documentService->isDocumentExpired($document->getDocumentID());
    sendJson(true, 'Visible document retrieved', ['document' => [
        'documentID' => $document->getDocumentID(),
        'userID' => $document->getUserID(),
        'odometer_image' => $document->getOdometerImage(),
        'license_front_image' => $document->getLicenseFrontImage(),
        'service_sticker_image' => $document->getServiceStickerImage(),
        'front_external_image' => $document->getFrontExternalImage(),
        'rear_external_image' => $document->getRearExternalImage(),
        'drivers_side_external_image' => $document->getDriversSideExternalImage(),
        'passenger_side_external_image' => $document->getPassengerSideExternalImage(),
        'cabin_internal_image' => $document->getCabinInternalImage(),
        'cargo_area_rear_internal_image' => $document->getCargoAreaRearInternalImage(),
        'cargo_area_driver_side_internal_image' => $document->getCargoAreaDriverSideInternalImage(),
        'cargo_area_passenger_side_internal_image' => $document->getCargoAreaPassengerSideInternalImage(),
        'notes' => $document->getNotes(),
        'uploaded_at' => $document->getUploadedAt(),
        'updated_at' => $document->getUpdatedAt(),
        'is_visible' => $document->getIsVisible(),
        'expiry_date' => $document->getExpiryDate(),
        'is_expired' => $isExpired
    ]]);
    break;

case 'get_documents_by_user':
    if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !isset($_GET['userID'])) {
        sendJson(false, 'Invalid request');
    }

    $userID = trim($_GET['userID']);
    $documents = $documentService->getDocumentsByUserId($userID);

    if (empty($documents)) {
        sendJson(false, 'No documents found');
    }

    $documentData = [];
    foreach ($documents as $document) {
        $isExpired = $documentService->isDocumentExpired($document->getDocumentID());
        $documentData[] = [
            'documentID' => $document->getDocumentID(),
            'userID' => $document->getUserID(),
            'odometer_image' => $document->getOdometerImage(),
            'license_front_image' => $document->getLicenseFrontImage(),
            'service_sticker_image' => $document->getServiceStickerImage(),
            'front_external_image' => $document->getFrontExternalImage(),
            'rear_external_image' => $document->getRearExternalImage(),
            'drivers_side_external_image' => $document->getDriversSideExternalImage(),
            'passenger_side_external_image' => $document->getPassengerSideExternalImage(),
            'cabin_internal_image' => $document->getCabinInternalImage(),
            'cargo_area_rear_internal_image' => $document->getCargoAreaRearInternalImage(),
            'cargo_area_driver_side_internal_image' => $document->getCargoAreaDriverSideInternalImage(),
            'cargo_area_passenger_side_internal_image' => $document->getCargoAreaPassengerSideInternalImage(),
            'notes' => $document->getNotes(),
            'uploaded_at' => $document->getUploadedAt(),
            'updated_at' => $document->getUpdatedAt(),
            'is_visible' => $document->getIsVisible(),
            'expiry_date' => $document->getExpiryDate(),
            'is_expired' => $isExpired
        ];
    }

    sendJson(true, 'Documents retrieved successfully', ['documents' => $documentData]);
    break;

case 'update_document':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJson(false, 'Invalid request method');
    }

    try {
        $document = new Document();
        $document->setDocumentID(trim($_POST['document_id'] ?? ''));
        $document->setUserID(trim($_POST['user_id'] ?? ''));
        $document->setIsVisible(1);
        $document->setNotes(trim($_POST['notes'] ?? ''));

        $uploadDir = '../uploads/documents/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $imageFields = [
            'odometer_image' => ['setter' => 'OdometerImage', 'existing' => 'existing_odometer_image', 'label' => 'Odometer Image'],
            'license_front_image' => ['setter' => 'LicenseFrontImage', 'existing' => 'existing_license_front_image', 'label' => 'License Front Image'],
            'service_sticker_image' => ['setter' => 'ServiceStickerImage', 'existing' => 'existing_service_sticker_image', 'label' => 'Service Sticker Image'],
            'front_external_image' => ['setter' => 'FrontExternalImage', 'existing' => 'existing_front_external_image', 'label' => 'Front External Image'],
            'rear_external_image' => ['setter' => 'RearExternalImage', 'existing' => 'existing_rear_external_image', 'label' => 'Rear External Image'],
            'drivers_side_external_image' => ['setter' => 'DriversSideExternalImage', 'existing' => 'existing_drivers_side_external_image', 'label' => 'Drivers Side External Image'],
            'passenger_side_external_image' => ['setter' => 'PassengerSideExternalImage', 'existing' => 'existing_passenger_side_external_image', 'label' => 'Passenger Side External Image'],
            'cabin_internal_image' => ['setter' => 'CabinInternalImage', 'existing' => 'existing_cabin_internal_image', 'label' => 'Cabin Internal Image'],
            'cargo_area_rear_internal_image' => ['setter' => 'CargoAreaRearInternalImage', 'existing' => 'existing_cargo_area_rear_internal_image', 'label' => 'Cargo Area Rear Internal Image'],
            'cargo_area_driver_side_internal_image' => ['setter' => 'CargoAreaDriverSideInternalImage', 'existing' => 'existing_cargo_area_driver_side_internal_image', 'label' => 'Cargo Area Driver Side Internal Image'],
            'cargo_area_passenger_side_internal_image' => ['setter' => 'CargoAreaPassengerSideInternalImage', 'existing' => 'existing_cargo_area_passenger_side_internal_image', 'label' => 'Cargo Area Passenger Side Internal Image']
        ];

        foreach ($imageFields as $field => $config) {
            if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
                $fileName = uniqid() . '-' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($_FILES[$field]['name']));
                $targetFile = $uploadDir . $fileName;

                if (move_uploaded_file($_FILES[$field]['tmp_name'], $targetFile)) {
                    $document->{'set' . $config['setter']}($fileName);
                } else {
                    sendJson(false, "Failed to upload {$config['label']}");
                }
            } else {
                $existingImage = trim($_POST[$config['existing']] ?? '');
                if (!$existingImage) {
                    sendJson(false, "{$config['label']} is required");
                }
                $document->{'set' . $config['setter']}($existingImage);
            }
        }

        $result = $documentService->updateDocument($document);
        sendJson($result, $result ? 'Documents updated successfully' : 'Failed to update documents');
    } catch (Exception $e) {
        sendJson(false, $e->getMessage());
    }
    break;

case 'delete_document':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['document_id'])) {
        sendJson(false, 'Invalid request');
    }

    $documentID = trim($_POST['document_id']);
    $result = $documentService->deleteDocument($documentID);
    sendJson($result, $result ? 'Documents deleted successfully' : 'Failed to delete documents');
    break;

default:
    sendJson(false, 'Invalid action');
}