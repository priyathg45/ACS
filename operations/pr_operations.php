<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../service/PRService.php';

try {
    $startDate = isset($_GET['start_date']) ? $_GET['start_date'] : null;
    $endDate = isset($_GET['end_date']) ? $_GET['end_date'] : null;

    if (!$startDate || !$endDate) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Start date and end date are required']);
        exit;
    }

    $prService = new PRService();
    $report = $prService->getProfitabilityReport($startDate, $endDate);

    echo json_encode(['success' => true, 'details' => $report]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>