<?php
// Get parameters
$companyId = isset($_GET['companyId']) ? (int)$_GET['companyId'] : 0;
$employeeType = isset($_GET['type']) ? $_GET['type'] : '';

// Validate parameters
if (!$companyId || !in_array($employeeType, ['SubEmployee', 'LabourEmployee'])) {
    echo "<div class='alert alert-danger'>Invalid parameters. Company ID and employee type are required.</div>";
    include '../components/footer.php';
    exit;
}

// Set employee type for the components/employees.php
$employeeType = 'AssignedEmployee';
$assignedCompanyId = $companyId;
$assignedEmployeeType = $_GET['type']; // SubEmployee or LabourEmployee

include '../components/employees.php';
?>