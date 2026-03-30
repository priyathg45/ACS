<?php
// operations/actualcost_operation.php

require_once __DIR__ . '/../service/ActualCostService.php';

header('Content-Type: application/json');

// Ensure the user is logged in and has the appropriate role (e.g., Admin)
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

$userId = $_GET['userID'] ?? null;

if (!$userId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'User ID is required']);
    exit;
}

try {
    $actualCostService = new ActualCostService();
    $result = $actualCostService->getActualCostForUser($userId, 365); // 365 days
    echo json_encode(['success' => true, 'data' => $result]);
} catch (Exception $e) {
    http_response_code(500);
    error_log('actualcost_operation.php error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while calculating the actual cost.']);
}