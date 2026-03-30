<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'Subcontractor' || !isset($_SESSION['user_id'])) {
    header('Location: /dashboard/index.php');
    exit;
}
$employeeType = 'SubEmployee';
$subcontractorID = $_SESSION['user_id'];

error_reporting(E_ALL & ~E_NOTICE);
include '../components/employees.php';
error_reporting(E_ALL);
?>