<?php
include 'header.php';

$companyID = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isAdmin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Admin';

if (!$companyID) {
    echo "<div class='alert alert-danger'>Invalid company ID.</div>";
    include '../components/footer.php';
    exit;
}
?>

    <div class="page-wrapper">
        <div class="page-header d-print-none" aria-label="Page header">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col">
                        <h2 class="page-title" id="companyNameDisplay">
                            Loading...
                        </h2>
                    </div>
                    <?php if ($isAdmin) : ?>
                        <div class="col-auto ms-auto d-print-none">
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editCompanyModal">
                                <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                    <path d="M4 20h4l10.5 -10.5a1.5 1.5 0 0 0 -4 -4l-10.5 10.5v4" />
                                    <line x1="13.5" y1="6.5" x2="17.5" y2="10.5" />
                                </svg>
                                Edit Company
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="page-body">
            <div class="container-xl">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">General Information</h3>
                                </div>
                                <div class="card-body">
                                    <div class="datagrid">
                                        <div class="datagrid-item">
                                            <div class="datagrid-title">Company Name</div>
                                            <div class="datagrid-content" id="display_name">-</div>
                                        </div>
                                        <div class="datagrid-item">
                                            <div class="datagrid-title">Company Type</div>
                                            <div class="datagrid-content" id="display_company_type">-</div>
                                        </div>
                                        <div class="datagrid-item">
                                            <div class="datagrid-title">ABN/ACN</div>
                                            <div class="datagrid-content" id="display_abn_acn">-</div>
                                        </div>
                                        <div class="datagrid-item" id="display_subcontractor_container" style="display: none;">
                                            <div class="datagrid-title">Primary Subcontractor Contact</div>
                                            <div class="datagrid-content d-flex justify-content-between align-items-center">
                                                <span id="display_subcontractor">-</span>
                                                <button type="button" class="btn btn-primary btn-sm" id="view_subcontractor_btn" onclick="viewSubcontractor()" style="display: none;">
                                                    View Profile
                                                </button>
                                            </div>
                                        </div>
                                        <div class="datagrid-item">
                                            <div class="datagrid-title">Status</div>
                                            <div class="datagrid-content" id="display_status">-</div>
                                        </div>
                                        <div class="datagrid-item">
                                            <div class="datagrid-title">Xero Contact ID</div>
                                            <div class="datagrid-content" id="display_xero_contact_id">-</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Contact & Address</h3>
                                </div>
                                <div class="card-body">
                                    <div class="datagrid">
                                        <div class="datagrid-item">
                                            <div class="datagrid-title">Email</div>
                                            <div class="datagrid-content" id="display_email">-</div>
                                        </div>
                                        <div class="datagrid-item">
                                            <div class="datagrid-title">Phone</div>
                                            <div class="datagrid-content" id="display_phone">-</div>
                                        </div>
                                        <div class="datagrid-item">
                                            <div class="datagrid-title">Street Address</div>
                                            <div class="datagrid-content" id="display_address_street">-</div>
                                        </div>
                                        <div class="datagrid-item">
                                            <div class="datagrid-title">City</div>
                                            <div class="datagrid-content" id="display_address_city">-</div>
                                        </div>
                                        <div class="datagrid-item">
                                            <div class="datagrid-title">State</div>
                                            <div class="datagrid-content" id="display_address_state">-</div>
                                        </div>
                                        <div class="datagrid-item">
                                            <div class="datagrid-title">Postal Code</div>
                                            <div class="datagrid-content" id="display_address_postal_code">-</div>
                                        </div>
                                        <div class="datagrid-item">
                                            <div class="datagrid-title">Country</div>
                                            <div class="datagrid-content" id="display_address_country">-</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6" id="subEmployeesSection" style="display: none;">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h3 class="card-title">Assigned Sub Employees</h3>
                                    <button type="button" class="btn btn-primary btn-sm" onclick="viewAssignedEmployees('SubEmployee')">
                                        View Employees
                                    </button>
                                </div>
                                <div class="card-body p-0">
                                    <ul class="list-group list-group-flush" id="display_employees" style="max-height: 255px; overflow-y: auto;">
                                        <li class="list-group-item">No sub employees assigned.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6" id="labourEmployeesSection" style="display: none;">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h3 class="card-title">Assigned Labour Employees</h3>
                                    <button type="button" class="btn btn-primary btn-sm" onclick="viewAssignedEmployees('LabourEmployee')">
                                        View Employees
                                    </button>
                                </div>
                                <div class="card-body p-0">
                                    <ul class="list-group list-group-flush" id="display_labour_employees" style="max-height: 255px; overflow-y: auto;">
                                        <li class="list-group-item">No labour employees assigned.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Company Modal -->
        <div class="modal modal-blur fade" id="editCompanyModal" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-xl" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Company</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="editCompanyForm">
                            <input type="hidden" name="company_id" value="<?= $companyID ?>">
                            <div class="row">
                                <div class="col-md-8">
                                    <h4>General Information</h4>
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="mb-3">
                                                <label class="form-label">Company Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="name" required>
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="mb-3">
                                                <label class="form-label">Company Type <span class="text-danger">*</span></label>
                                                <select class="form-select" name="company_type" id="company_type" required>
                                                    <option value="Client">Client</option>
                                                    <option value="Subcontractor">Subcontractor</option>
                                                    <option value="Supplier">Supplier</option>
                                                    <option value="LabourHireAgency">Labour Hire Agency</option>
                                                    <option value="OwnCompany">Own Company</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="mb-3">
                                                <label class="form-label">ABN/ACN <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="abn_acn" required>
                                            </div>
                                        </div>
                                        <div class="col-lg-6" id="company_owner_field_container" style="display: none;">
                                            <div class="mb-3">
                                                <label class="form-label">Company Owner</label>
                                                <select class="form-select" name="subcontractorID" id="companyOwnerID">
                                                    <option value="">Select an owner</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-lg-6" id="subcontractor_field_container" style="display: none;">
                                            <div class="mb-3">
                                                <label class="form-label">Subcontractor</label>
                                                <select class="form-select" name="subcontractorID" id="subcontractorID">
                                                    <option value="" disabled>Select a subcontractor (optional)</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="mb-3">
                                                <label class="form-label">Xero Contact ID</label>
                                                <input type="text" class="form-control" name="xero_contact_id">
                                            </div>
                                        </div>
                                    </div>
                                    <hr>
                                    <h4>Contact Information</h4>
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="mb-3">
                                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                                <input type="email" class="form-control" name="email" required>
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="mb-3">
                                                <label class="form-label">Phone <span class="text-danger">*</span></label>
                                                <input type="tel" class="form-control" name="phone" required>
                                            </div>
                                        </div>
                                    </div>
                                    <hr>
                                    <h4>Address</h4>
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="mb-3">
                                                <label class="form-label">Street Address</label>
                                                <input type="text" class="form-control" name="address_street">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="mb-3">
                                                <label class="form-label">City</label>
                                                <input type="text" class="form-control" name="address_city">
                                            </div>
                                        </div>
                                        <div class="col-lg-4">
                                            <div class="mb-3">
                                                <label class="form-label">State</label>
                                                <input type="text" class="form-control" name="address_state">
                                            </div>
                                        </div>
                                        <div class="col-lg-4">
                                            <div class="mb-3">
                                                <label class="form-label">Postal Code</label>
                                                <input type="text" class="form-control" name="address_postal_code">
                                            </div>
                                        </div>
                                        <div class="col-lg-4">
                                            <div class="mb-3">
                                                <label class="form-label">Country</label>
                                                <input type="text" class="form-control" name="address_country">
                                            </div>
                                        </div>
                                    </div>
                                    <hr>
                                    <div class="mb-3">
                                        <label class="form-label">Status <span class="text-danger">*</span></label>
                                        <select class="form-select" name="status" required>
                                            <option value="Active">Active</option>
                                            <option value="Inactive">Inactive</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4" id="editSubEmployeesSection" style="display: none;">
                                    <h4>Sub Employees</h4>
                                    <div class="mb-3">
                                        <input type="text" class="form-control" id="employeeSearch" placeholder="Search for sub employees...">
                                    </div>
                                    <div id="employeesContainer" class="list-group list-group-flush border rounded" style="max-height: 80vh; overflow-y:auto;">
                                        <p class="text-muted p-2">Loading sub employees...</p>
                                    </div>
                                    <div class="invalid-feedback d-block" id="employeesError" style="display: none;">
                                        Please select at least one sub employee.
                                    </div>
                                </div>
                                <div class="col-md-4" id="editLabourEmployeesSection" style="display: none;">
                                    <h4>Labour Employees</h4>
                                    <div class="mb-3">
                                        <input type="text" class="form-control" id="labourEmployeeSearch" placeholder="Search for labour employees...">
                                    </div>
                                    <div id="labourEmployeesContainer" class="list-group list-group-flush border rounded" style="max-height: 80vh; overflow-y:auto;">
                                        <p class="text-muted p-2">Loading labour employees...</p>
                                    </div>
                                    <div class="invalid-feedback d-block" id="labourEmployeesError" style="display: none;">
                                        Please select at least one labour employee.
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <a href="#" class="btn btn-link link-secondary" data-bs-dismiss="modal">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary ms-auto" form="editCompanyForm">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                <line x1="12" y1="5" x2="12" y2="19" />
                                <line x1="5" y1="12" x2="19" y2="12" />
                            </svg>
                            Save Company
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const companyID = <?= $companyID ?>;
            let subcontractorMap = {};
            let originalCompanyData = {};

            // Toggle fields based on company type
            function toggleFields(companyType) {
                const isSubcontractor = companyType === 'Subcontractor';
                const isLabourHireAgency = companyType === 'LabourHireAgency';
                const isOwnCompany = companyType === 'OwnCompany';

                // Display sections for assigned employees
                document.getElementById('subEmployeesSection').style.display = isSubcontractor ? 'block' : 'none';
                document.getElementById('labourEmployeesSection').style.display = isLabourHireAgency ? 'block' : 'none';

                // Edit modal sections for assigning employees
                document.getElementById('editSubEmployeesSection').style.display = isSubcontractor ? 'block' : 'none';
                document.getElementById('editLabourEmployeesSection').style.display = isLabourHireAgency ? 'block' : 'none';

                // Display field for subcontractor/owner
                const subcontractorDisplayContainer = document.getElementById('display_subcontractor_container');
                const subcontractorDisplayTitle = subcontractorDisplayContainer.querySelector('.datagrid-title');
                if(isSubcontractor || isOwnCompany) {
                    subcontractorDisplayContainer.style.display = 'block';
                    subcontractorDisplayTitle.textContent = isOwnCompany ? 'Company Owner' : 'Primary Subcontractor Contact';
                } else {
                    subcontractorDisplayContainer.style.display = 'none';
                }

                // Edit modal fields for subcontractor/owner
                const subcontractorEditContainer = document.getElementById('subcontractor_field_container');
                const ownerEditContainer = document.getElementById('company_owner_field_container');
                const ownerSelect = document.getElementById('companyOwnerID');
                const subcontractorSelect = document.getElementById('subcontractorID');

                subcontractorEditContainer.style.display = isSubcontractor ? 'block' : 'none';
                ownerEditContainer.style.display = isOwnCompany ? 'block' : 'none';

                if(isOwnCompany) {
                    ownerSelect.disabled = false;
                    subcontractorSelect.disabled = true;
                } else if (isSubcontractor) {
                    ownerSelect.disabled = true;
                    subcontractorSelect.disabled = false;
                } else {
                    ownerSelect.disabled = true;
                    subcontractorSelect.disabled = true;
                }

                // Hide validation errors
                document.getElementById('employeesError').style.display = 'none';
                document.getElementById('labourEmployeesError').style.display = 'none';
            }


            // Validate form fields
            function validateForm(formId, subEmployeeContainerId, labourEmployeeContainerId, subErrorId, labourErrorId) {
                const form = document.getElementById(formId);
                let valid = true;

                const requiredFields = form.querySelectorAll('[required]');
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        field.classList.add('is-invalid');
                        valid = false;
                    } else {
                        field.classList.remove('is-invalid');
                    }
                });

                // Employee assignment is now optional for all company types
                // Hide any error messages
                const subErrorElement = document.getElementById(subErrorId);
                const labourErrorElement = document.getElementById(labourErrorId);
                if (subErrorElement) subErrorElement.style.display = 'none';
                if (labourErrorElement) labourErrorElement.style.display = 'none';

                return valid;
            }

            // Update company display
            function updateCompanyDisplay(data) {
                document.getElementById('companyNameDisplay').textContent = data.company.name || 'N/A';
                document.getElementById('display_name').textContent = data.company.name || '-';
                document.getElementById('display_company_type').textContent = data.company.company_type || '-';
                document.getElementById('display_abn_acn').textContent = data.company.abn_acn || '-';

                const subcontractorDisplay = document.getElementById('display_subcontractor');
                subcontractorDisplay.textContent = data.company.subcontractorName || '-';

                const viewSubcontractorBtn = document.getElementById('view_subcontractor_btn');
                if (data.company.subcontractorID && data.company.subcontractorName) {
                    viewSubcontractorBtn.style.display = 'inline-block';
                    viewSubcontractorBtn.setAttribute('data-subcontractor-id', data.company.subcontractorID);
                } else {
                    viewSubcontractorBtn.style.display = 'none';
                }

                document.getElementById('display_status').innerHTML = `<span class="badge ${data.company.status === 'Active' ? 'bg-green-lt' : 'bg-red-lt'}">${data.company.status || '-'}</span>`;
                document.getElementById('display_xero_contact_id').textContent = data.company.xero_contact_id || '-';
                document.getElementById('display_email').innerHTML = data.company.email ? `<a href="mailto:${data.company.email}">${data.company.email}</a>` : '-';
                document.getElementById('display_phone').innerHTML = data.company.phone ? `<a href="tel:${data.company.phone}">${data.company.phone}</a>` : '-';
                document.getElementById('display_address_street').textContent = data.company.address_street || '-';
                document.getElementById('display_address_city').textContent = data.company.address_city || '-';
                document.getElementById('display_address_state').textContent = data.company.address_state || '-';
                document.getElementById('display_address_postal_code').textContent = data.company.address_postal_code || '-';
                document.getElementById('display_address_country').textContent = data.company.address_country || '-';

                toggleFields(data.company.company_type);

                const employeesList = document.getElementById('display_employees');
                if (data.company.company_type === 'Subcontractor' && data.company.employees && data.company.employees.length > 0) {
                    employeesList.innerHTML = data.company.employees.map(emp => `
                <li class="list-group-item">${emp.first_name} ${emp.last_name}</li>
            `).join('');
                } else {
                    employeesList.innerHTML = '<li class="list-group-item">No sub employees assigned.</li>';
                }

                const labourEmployeesList = document.getElementById('display_labour_employees');
                if (data.company.company_type === 'LabourHireAgency' && data.company.labour_employees && data.company.labour_employees.length > 0) {
                    labourEmployeesList.innerHTML = data.company.labour_employees.map(emp => `
                <li class="list-group-item">${emp.first_name} ${emp.last_name}</li>
            `).join('');
                } else {
                    labourEmployeesList.innerHTML = '<li class="list-group-item">No labour employees assigned.</li>';
                }
            }

            // Populate edit form
            function populateEditForm(data) {
                originalCompanyData = data.company;
                const form = document.getElementById('editCompanyForm');
                form.querySelector('[name="name"]').value = data.company.name || '';
                form.querySelector('[name="company_type"]').value = data.company.company_type || '';
                form.querySelector('[name="abn_acn"]').value = data.company.abn_acn || '';

                if(data.company.company_type === 'OwnCompany') {
                    form.querySelector('#companyOwnerID').value = data.company.subcontractorID || '';
                    form.querySelector('#subcontractorID').value = '';
                } else if (data.company.company_type === 'Subcontractor') {
                    form.querySelector('#subcontractorID').value = data.company.subcontractorID || '';
                    form.querySelector('#companyOwnerID').value = '';
                }

                form.querySelector('[name="xero_contact_id"]').value = data.company.xero_contact_id || '';
                form.querySelector('[name="email"]').value = data.company.email || '';
                form.querySelector('[name="phone"]').value = data.company.phone || '';
                form.querySelector('[name="address_street"]').value = data.company.address_street || '';
                form.querySelector('[name="address_city"]').value = data.company.address_city || '';
                form.querySelector('[name="address_state"]').value = data.company.address_state || '';
                form.querySelector('[name="address_postal_code"]').value = data.company.address_postal_code || '';
                form.querySelector('[name="address_country"]').value = data.company.address_country || '';
                form.querySelector('[name="status"]').value = data.company.status || 'Active';
                toggleFields(data.company.company_type);
            }

            // Fetch company data
            async function fetchCompanyData() {
                try {
                    const response = await fetch(`../../operations/companies_operations.php?action=get_company&id=${companyID}`);
                    const data = await response.json();
                    if (data.success) {
                        return data;
                    } else {
                        throw new Error(data.message || 'Failed to fetch company data');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Network Error',
                        text: 'Could not connect to the server.',
                    });
                    return null;
                }
            }

            async function fetchAdmins() {
                try {
                    const response = await fetch(`../../operations/user_operations.php?action=get_admins`);
                    const data = await response.json();
                    if (data.success) {
                        const ownerSelect = document.getElementById('companyOwnerID');
                        ownerSelect.innerHTML = '<option value="">Select an owner</option>' +
                            data.admins.map(admin => `<option value="${admin.userID}">${admin.first_name} ${admin.last_name}</option>`).join('');
                        if (originalCompanyData.company_type === 'OwnCompany' && originalCompanyData.subcontractorID) {
                            ownerSelect.value = originalCompanyData.subcontractorID;
                        }
                    }
                } catch (error) {
                    console.error('Error fetching admins:', error);
                }
            }

            // Fetch subcontractors
            async function fetchSubcontractors() {
                try {
                    const response = await fetch('../../operations/companies_operations.php?action=get_subcontractors');
                    const data = await response.json();
                    if (data.success) {
                        const subcontractorSelect = document.getElementById('subcontractorID');
                        subcontractorMap = {};
                        data.subcontractors.forEach(sub => {
                            subcontractorMap[sub.userID] = `${sub.first_name} ${sub.last_name}`;
                        });
                        subcontractorSelect.innerHTML = '<option value="" disabled>Select a subcontractor (optional)</option>' +
                            data.subcontractors.map(sub => `
                        <option value="${sub.userID}">${sub.first_name} ${sub.last_name}</option>
                    `).join('');
                        if (originalCompanyData.company_type === 'Subcontractor' && originalCompanyData.subcontractorID) {
                            subcontractorSelect.value = originalCompanyData.subcontractorID;
                        }
                    } else {
                        throw new Error(data.message || 'Failed to fetch subcontractors');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Network Error',
                        text: 'Could not connect to the server.',
                    });
                }
            }

            async function fetchEmployees(companyData) {
                try {
                    const isSubcontractor = companyData.company.company_type === 'Subcontractor';
                    const isLabourHireAgency = companyData.company.company_type === 'LabourHireAgency';
                    if(!isSubcontractor && !isLabourHireAgency) {
                        document.getElementById('employeesContainer').innerHTML = '<p class="p-2 text-muted">Employee assignment is not applicable for this company type.</p>';
                        document.getElementById('labourEmployeesContainer').innerHTML = '<p class="p-2 text-muted">Employee assignment is not applicable for this company type.</p>';
                        return;
                    }

                    const employeeUrl = `../../operations/companies_operations.php?action=get_employees&company_id=${companyID}&company_type=${isLabourHireAgency ? 'LabourHireAgency' : 'Subcontractor'}`;
                    const response = await fetch(employeeUrl);
                    const data = await response.json();
                    if (data.success) {
                        const employeesContainer = document.getElementById('employeesContainer');
                        const labourEmployeesContainer = document.getElementById('labourEmployeesContainer');
                        const assignedEmployeeIds = isSubcontractor ? companyData.company.employees.map(emp => emp.userID.toString()) : [];
                        const assignedLabourEmployeeIds = isLabourHireAgency ? companyData.company.labour_employees.map(emp => emp.userID.toString()) : [];

                        if (isSubcontractor) {
                            employeesContainer.innerHTML = data.employees.length ? `
                    <div class="list-group-item">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="selectAllSubEmployees">
                            <label class="form-check-label" for="selectAllSubEmployees">Select All</label>
                        </div>
                    </div>
                    ${data.employees.map(emp => `
                        <div class="list-group-item employee-item">
                            <div class="form-check">
                                <input class="form-check-input employee-checkbox" type="checkbox" name="employees[]"
                                       value="${emp.userID}" id="employee-${emp.userID}"
                                       data-name="${emp.first_name} ${emp.last_name}"
                                       ${assignedEmployeeIds.includes(emp.userID.toString()) ? 'checked' : ''}>
                                <label class="form-check-label" for="employee-${emp.userID}">${emp.first_name} ${emp.last_name}</label>
                            </div>
                        </div>
                    `).join('')}
                ` : '<p class="p-2 text-muted">No available sub employees.</p>';

                            const selectAllSubEmployees = document.getElementById('selectAllSubEmployees');
                            if (selectAllSubEmployees) {
                                selectAllSubEmployees.addEventListener('change', function() {
                                    const checkboxes = employeesContainer.querySelectorAll('.employee-checkbox');
                                    checkboxes.forEach(checkbox => checkbox.checked = this.checked);
                                });
                            }
                        } else {
                            employeesContainer.innerHTML = '<p class="p-2 text-muted">No sub employees available.</p>';
                        }

                        if (isLabourHireAgency) {
                            labourEmployeesContainer.innerHTML = data.employees.length ? `
                    <div class="list-group-item">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="selectAllLabourEmployees">
                            <label class="form-check-label" for="selectAllLabourEmployees">Select All</label>
                        </div>
                    </div>
                    ${data.employees.map(emp => `
                        <div class="list-group-item employee-item">
                            <div class="form-check">
                                <input class="form-check-input employee-checkbox" type="checkbox" name="employees[]"
                                       value="${emp.userID}" id="labour-employee-${emp.userID}"
                                       data-name="${emp.first_name} ${emp.last_name}"
                                       ${assignedLabourEmployeeIds.includes(emp.userID.toString()) ? 'checked' : ''}>
                                <label class="form-check-label" for="labour-employee-${emp.userID}">${emp.first_name} ${emp.last_name}</label>
                            </div>
                        </div>
                    `).join('')}
                ` : '<p class="p-2 text-muted">No available labour employees.</p>';

                            const selectAllLabourEmployees = document.getElementById('selectAllLabourEmployees');
                            if (selectAllLabourEmployees) {
                                selectAllLabourEmployees.addEventListener('change', function() {
                                    const checkboxes = labourEmployeesContainer.querySelectorAll('.employee-checkbox');
                                    checkboxes.forEach(checkbox => checkbox.checked = this.checked);
                                });
                            }
                        } else {
                            labourEmployeesContainer.innerHTML = '<p class="p-2 text-muted">No labour employees available.</p>';
                        }

                        toggleFields(companyData.company.company_type);

                        document.getElementById('employeeSearch').addEventListener('input', function() {
                            const searchTerm = this.value.toLowerCase();
                            const employeeItems = employeesContainer.querySelectorAll('.employee-item');
                            employeeItems.forEach(item => {
                                const employeeName = item.querySelector('input').getAttribute('data-name').toLowerCase();
                                item.style.display = employeeName.includes(searchTerm) ? '' : 'none';
                            });
                        });

                        document.getElementById('labourEmployeeSearch').addEventListener('input', function() {
                            const searchTerm = this.value.toLowerCase();
                            const employeeItems = labourEmployeesContainer.querySelectorAll('.employee-item');
                            employeeItems.forEach(item => {
                                const employeeName = item.querySelector('input').getAttribute('data-name').toLowerCase();
                                item.style.display = employeeName.includes(searchTerm) ? '' : 'none';
                            });
                        });
                    } else {
                        throw new Error(data.message || 'Failed to fetch employees');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Network Error',
                        text: 'Could not connect to the server.',
                    });
                }
            }

            // Initialize page
            async function initializePage() {
                const companyData = await fetchCompanyData();
                if (!companyData) return;

                updateCompanyDisplay(companyData);
                populateEditForm(companyData);

                await Promise.all([
                    fetchSubcontractors(),
                    fetchAdmins(),
                    fetchEmployees(companyData)
                ]);

                const editModal = document.getElementById('editCompanyModal');
                editModal.addEventListener('show.bs.modal', function() {
                    toggleFields(companyData.company.company_type);
                });
            }

            // Handle company type change
            document.getElementById('company_type').addEventListener('change', function() {
                const companyType = this.value;
                toggleFields(companyType);

                const shellCompanyData = {
                    company: {
                        company_type: companyType,
                        employees: [],
                        labour_employees: []
                    }
                };
                fetchEmployees(shellCompanyData);
            });

            // Handle form submission
            document.getElementById('editCompanyForm').addEventListener('submit', async function(e) {
                e.preventDefault();

                if (!validateForm('editCompanyForm', 'employeesContainer', 'labourEmployeesContainer', 'employeesError', 'labourEmployeesError')) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validation Error',
                        text: 'Please fill all required fields.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                    return;
                }

                const formData = new FormData(this);
                formData.append('action', 'update_company');

                const companyType = formData.get('company_type');
                if (companyType === 'OwnCompany') {
                    formData.set('subcontractorID', document.getElementById('companyOwnerID').value);
                } else if (companyType !== 'Subcontractor') {
                    formData.set('subcontractorID', '');
                }


                try {
                    const response = await fetch('../../operations/companies_operations.php', {
                        method: 'POST',
                        body: formData
                    });

                    const result = await response.json();
                    if (result.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: 'Company updated successfully!',
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            bootstrap.Modal.getInstance(document.getElementById('editCompanyModal')).hide();
                            initializePage();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: result.message || 'Failed to update company.',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    }
                } catch (error) {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Network Error',
                        text: 'Could not connect to the server.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            });

            initializePage();


            window.viewAssignedEmployees = function(employeeType) {
                window.location.href = `assignedemployees.php?companyId=${companyID}&type=${employeeType}`;
            };
            window.viewSubcontractor = function() {
                const viewBtn = document.getElementById('view_subcontractor_btn');
                const subcontractorId = viewBtn.getAttribute('data-subcontractor-id');
                if (subcontractorId) {
                    window.location.href = `viewuser.php?id=${subcontractorId}`;
                }
            };
        });
    </script>

<?php include '../components/footer.php'; ?>