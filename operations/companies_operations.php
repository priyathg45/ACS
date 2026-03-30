<?php
session_start();
require_once __DIR__ . '/../service/CompanyService.php';
require_once __DIR__ . '/../classes/Company.php';
header('Content-Type: application/json');

$companyService = new CompanyService();

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'get_paginated_companies':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 15;
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $search = isset($_GET['search']) ? $_GET['search'] : '';
            $companyType = isset($_GET['company_type']) ? $_GET['company_type'] : null;
            $offset = ($page - 1) * $perPage;

            $totalCompanies = $companyService->getCompanyCount($search, $companyType);
            $totalPages = ceil($totalCompanies / $perPage);
            $companies = $companyService->getPaginatedCompanies($perPage, $offset, $search, $companyType);

            $companiesData = array_map(function($company) use ($companyService) {
                $employees = $company->company_type === 'Subcontractor' ? $companyService->getAssignedEmployees($company->companyID) : [];
                $labourEmployees = $company->company_type === 'LabourHireAgency' ? $companyService->getAssignedLabourEmployees($company->companyID) : [];
                return [
                    'companyID' => $company->companyID,
                    'name' => $company->name,
                    'email' => $company->email,
                    'phone' => $company->phone,
                    'company_type' => $company->company_type,
                    'abn_acn' => $company->abn_acn,
                    'subcontractor_first_name' => $company->subcontractor_first_name,
                    'subcontractor_last_name' => $company->subcontractor_last_name,
                    'status' => $company->status,
                    'employees' => array_map(function($emp) {
                        return [
                            'userID' => $emp->userID,
                            'first_name' => $emp->first_name,
                            'last_name' => $emp->last_name
                        ];
                    }, $employees),
                    'labour_employees' => array_map(function($emp) {
                        return [
                            'userID' => $emp->userID,
                            'first_name' => $emp->first_name,
                            'last_name' => $emp->last_name
                        ];
                    }, $labourEmployees)
                ];
            }, $companies);

            echo json_encode([
                'success' => true,
                'companies' => $companiesData,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $totalCompanies,
                    'total_pages' => $totalPages,
                    'start' => min($offset + 1, $totalCompanies),
                    'end' => min($offset + $perPage, $totalCompanies),
                    'search' => $search
                ]
            ]);
        } catch (Exception $e) {
            error_log("Error in get_paginated_companies: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    case 'get_subcontractors':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $subcontractors = $companyService->getAvailableSubcontractors();
            $subcontractorsData = array_map(function($sub) {
                return [
                    'userID' => $sub->userID,
                    'first_name' => $sub->first_name,
                    'last_name' => $sub->last_name
                ];
            }, $subcontractors);

            echo json_encode([
                'success' => true,
                'subcontractors' => $subcontractorsData
            ]);
        } catch (Exception $e) {
            error_log("Error in get_subcontractors: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    case 'get_employees':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $companyId = $_GET['company_id'] ?? null;
            $companyType = $_GET['company_type'] ?? null;
            $employees = $companyType === 'LabourHireAgency' ?
                $companyService->getAvailableLabourEmployees($companyId) :
                $companyService->getAvailableSubEmployees($companyId);
            $employeesData = array_map(function($emp) {
                return [
                    'userID' => $emp->userID,
                    'first_name' => $emp->first_name,
                    'last_name' => $emp->last_name
                ];
            }, $employees);

            echo json_encode([
                'success' => true,
                'employees' => $employeesData
            ]);
        } catch (Exception $e) {
            error_log("Error in get_employees: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;
    case 'get_assigned_employees':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $companyId = $_GET['company_id'] ?? null;
            $employeeType = $_GET['type'] ?? null;

            if (!$companyId || !$employeeType) {
                throw new Exception('Company ID and employee type are required');
            }

            if ($employeeType === 'LabourEmployee') {
                $employees = $companyService->getAssignedLabourEmployees($companyId);
            } else if ($employeeType === 'SubEmployee') {
                $employees = $companyService->getAssignedEmployees($companyId);
            } else {
                throw new Exception('Invalid employee type');
            }

            $employeesData = array_map(function($emp) {
                return [
                    'userID' => $emp->userID,
                    'first_name' => $emp->first_name,
                    'last_name' => $emp->last_name,
                    'email' => $emp->email,
                    'role' => $emp->role,
                    'status' => $emp->status,
                    'profile_picture' => $emp->profile_picture ?? null
                ];
            }, $employees);

            echo json_encode([
                'success' => true,
                'users' => $employeesData
            ]);
        } catch (Exception $e) {
            error_log("Error in get_assigned_employees: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    case 'get_company':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            error_log("Invalid request method for get_company: " . $_SERVER['REQUEST_METHOD']);
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $companyID = $_GET['id'] ?? null;
            if (!$companyID) {
                error_log("Company ID not provided in get_company request");
                throw new Exception('Company ID not provided');
            }

            $company = $companyService->getCompanyById($companyID);

            if ($company) {
                $employees = $company->company_type === 'Subcontractor' ? $companyService->getAssignedEmployees($companyID) : [];
                $labourEmployees = $company->company_type === 'LabourHireAgency' ? $companyService->getAssignedLabourEmployees($companyID) : [];
                echo json_encode([
                    'success' => true,
                    'company' => [
                        'companyID' => $company->companyID,
                        'name' => $company->name,
                        'address_street' => $company->address_street,
                        'address_city' => $company->address_city,
                        'address_state' => $company->address_state,
                        'address_postal_code' => $company->address_postal_code,
                        'address_country' => $company->address_country,
                        'email' => $company->email,
                        'phone' => $company->phone,
                        'company_type' => $company->company_type,
                        'abn_acn' => $company->abn_acn,
                        'status' => $company->status,
                        'subcontractorID' => $company->subcontractorID,
                        'subcontractorName' => $company->subcontractor_first_name ? $company->subcontractor_first_name . ' ' . $company->subcontractor_last_name : '',
                        'xero_contact_id' => $company->xero_contact_id,
                        'createdAt' => $company->createdAt,
                        'employees' => array_map(function($emp) {
                            return [
                                'userID' => $emp->userID,
                                'first_name' => $emp->first_name,
                                'last_name' => $emp->last_name
                            ];
                        }, $employees),
                        'labour_employees' => array_map(function($emp) {
                            return [
                                'userID' => $emp->userID,
                                'first_name' => $emp->first_name,
                                'last_name' => $emp->last_name
                            ];
                        }, $labourEmployees)
                    ]
                ]);
            } else {
                error_log("Company not found for ID: $companyID");
                throw new Exception('Company not found');
            }
        } catch (Exception $e) {
            error_log("Error in get_company: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    case 'add_company':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }
        try {
            $requiredFields = ['name', 'email', 'phone', 'company_type', 'abn_acn'];
            foreach ($requiredFields as $field) {
                if (empty($_POST[$field])) {
                    throw new Exception("Missing required field: $field");
                }
            }

            if ($companyService->checkEmailExists($_POST['email'])) {
                throw new Exception('Email already exists');
            }

            if ($companyService->checkAbnAcnExists($_POST['abn_acn'])) {
                throw new Exception('ABN/ACN already exists');
            }

            $companyData = [
                'name' => $_POST['name'],
                'address_street' => $_POST['address_street'] ?? null,
                'address_city' => $_POST['address_city'] ?? null,
                'address_state' => $_POST['address_state'] ?? null,
                'address_postal_code' => $_POST['address_postal_code'] ?? null,
                'address_country' => $_POST['address_country'] ?? null,
                'email' => $_POST['email'],
                'phone' => $_POST['phone'],
                'company_type' => $_POST['company_type'],
                'abn_acn' => $_POST['abn_acn'],
                'status' => $_POST['status'] ?? 'Active',
                'subcontractorID' => $_POST['subcontractorID'] ?? null,
                'xero_contact_id' => $_POST['xero_contact_id'] ?? null
            ];

            $companyId = $companyService->addCompany($companyData);

            if ($companyId) {
                $employeeIds = !empty($_POST['employees']) && is_array($_POST['employees']) ? $_POST['employees'] : [];
                if ($_POST['company_type'] === 'Subcontractor' && !empty($employeeIds)) {
                    $companyService->assignEmployees($companyId, $employeeIds);
                } elseif ($_POST['company_type'] === 'LabourHireAgency' && !empty($employeeIds)) {
                    $companyService->assignLabourEmployees($companyId, $employeeIds);
                }

                echo json_encode([
                    'success' => true,
                    'message' => 'Company created successfully',
                    'companyId' => $companyId
                ]);
            } else {
                throw new Exception('Failed to create company');
            }
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    case 'update_company':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $companyID = $_POST['company_id'] ?? null;
            if (!$companyID) {
                throw new Exception('Company ID not provided');
            }

            $requiredFields = ['name', 'email', 'phone', 'company_type', 'abn_acn'];
            foreach ($requiredFields as $field) {
                if (empty($_POST[$field])) {
                    throw new Exception("Missing required field: $field");
                }
            }

            $companyData = [
                'name' => $_POST['name'],
                'address_street' => $_POST['address_street'] ?? null,
                'address_city' => $_POST['address_city'] ?? null,
                'address_state' => $_POST['address_state'] ?? null,
                'address_postal_code' => $_POST['address_postal_code'] ?? null,
                'address_country' => $_POST['address_country'] ?? null,
                'email' => $_POST['email'],
                'phone' => $_POST['phone'],
                'company_type' => $_POST['company_type'],
                'abn_acn' => $_POST['abn_acn'],
                'status' => $_POST['status'] ?? 'Active',
                'subcontractorID' => $_POST['subcontractorID'] ?? null,
                'xero_contact_id' => $_POST['xero_contact_id'] ?? null
            ];

            if (!in_array($companyData['company_type'], ['Subcontractor', 'OwnCompany'])) {
                $companyData['subcontractorID'] = null;
            }


            $employeeIds = !empty($_POST['employees']) && is_array($_POST['employees']) ? array_map('intval', $_POST['employees']) : [];


            if ($companyService->updateCompany($companyID, $companyData)) {
                if ($_POST['company_type'] === 'Subcontractor') {
                    $companyService->assignEmployees($companyID, $employeeIds);
                } elseif ($_POST['company_type'] === 'LabourHireAgency') {
                    $companyService->assignLabourEmployees($companyID, $employeeIds);
                }

                echo json_encode([
                    'success' => true,
                    'message' => 'Company updated successfully'
                ]);
            } else {
                throw new Exception('Failed to update company');
            }
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    case 'toggle_status':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        try {
            $companyId = $_POST['company_id'] ?? '';
            $status = $_POST['status'] ?? '';

            if (!$companyId || !$status) {
                throw new Exception('Missing required parameters');
            }

            if (!in_array($status, ['Active', 'Inactive'])) {
                throw new Exception('Invalid status value');
            }

            $companyService->setActiveStatus($companyId, $status);

            echo json_encode([
                'success' => true,
                'message' => 'Company status updated successfully'
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

exit;