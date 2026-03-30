<?php

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

include 'header.php';
?>
<div class="page-body">
    <div class="container-xl">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">Company List</h3>
                <div class="btn-list">
                    <a href="#" class="btn btn-primary d-none d-sm-inline-block" data-bs-toggle="modal"
                       data-bs-target="#addCompanyModal">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24"
                             viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"
                             stroke-linecap="round" stroke-linejoin="round">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                            <path d="M12 5l0 14"/>
                            <path d="M5 12l14 0"/>
                        </svg>
                        Add Company
                    </a>
                    <a href="#" class="btn btn-primary d-sm-none btn-icon" data-bs-toggle="modal"
                       data-bs-target="#addCompanyModal" aria-label="Add Company">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24"
                             viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"
                             stroke-linecap="round" stroke-linejoin="round">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                            <path d="M12 5l0 14"/>
                            <path d="M5 12l14 0"/>
                        </svg>
                    </a>
                </div>
            </div>
            <div class="card-body border-bottom py-3">
                <div class="d-flex">
                    <div class="text-secondary">
                        Show
                        <div class="mx-2 d-inline-block">
                            <select id="entriesPerPage" class="form-control form-control-sm"
                                    aria-label="Entries per page">
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15" selected>15</option>
                            </select>
                        </div>
                        entries
                    </div>
                    <div class="ms-auto text-secondary d-flex">
                        Search:
                        <div class="ms-2 d-inline-block d-flex align-items-center">
                            <input type="text" id="searchInput" class="form-control form-control-sm"
                                   aria-label="Search companies">
                            <a href="./companies.php" class="btn btn-sm btn-ghost-secondary ms-1" title="Clear search">
                                Clear
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="companiesTable">
                        <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Company Type</th>
                            <th>ABN/ACN</th>
                            <th>Subcontractor</th>
                            <th>Assigned Employees</th>
                            <th>Status</th>
                        </tr>
                        </thead>
                        <tbody id="companiesTableBody">
                            <!-- Table rows will be populated dynamically via JavaScript -->
                        </tbody>
                    </table>
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <div class="text-muted" id="paginationInfo">
                        <!-- Pagination info will be populated dynamically -->
                    </div>
                    <div class="pagination m-0 ms-auto" id="paginationControls">
                        <!-- Pagination controls will be populated dynamically -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Company Modal -->
<div class="modal modal-blur fade" id="addCompanyModal" tabindex="-1" aria-labelledby="addCompanyModalLabel"
     aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addCompanyModalLabel">Add Company</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="addCompanyForm" enctype="multipart/form-data">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Company Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="company_type" class="form-label">Company Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="company_type" name="company_type" required>
                                <option value="" disabled selected>Select a company type</option>
                                <option value="Client">Client</option>
                                <option value="Subcontractor">Subcontractor</option>
                                <option value="LabourHireAgency">Labour Hire Agency</option>
                                <option value="Supplier">Supplier</option>
                                <option value="OwnCompany">Own Company</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" id="phone" name="phone" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="abn_acn" class="form-label">ABN/ACN <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="abn_acn" name="abn_acn" required>
                        </div>
                        <div class="col-md-6">
                            <label for="subcontractorID" class="form-label">Subcontractor <span class="text-danger">*</span></label>
                            <select class="form-select" id="subcontractorID" name="subcontractorID" required>
                                <option value="" disabled selected>Loading subcontractors...</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="address_street" class="form-label">Street Address</label>
                            <input type="text" class="form-control" id="address_street" name="address_street">
                        </div>
                        <div class="col-md-6">
                            <label for="address_city" class="form-label">City</label>
                            <input type="text" class="form-control" id="address_city" name="address_city">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="address_state" class="form-label">State</label>
                            <input type="text" class="form-control" id="address_state" name="address_state">
                        </div>
                        <div class="col-md-4">
                            <label for="address_postal_code" class="form-label">Postal Code</label>
                            <input type="text" class="form-control" id="address_postal_code" name="address_postal_code">
                        </div>
                        <div class="col-md-4">
                            <label for="address_country" class="form-label">Country</label>
                            <input type="text" class="form-control" id="address_country" name="address_country">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="xero_contact_id" class="form-label">Xero Contact ID</label>
                            <input type="text" class="form-control" id="xero_contact_id" name="xero_contact_id">
                        </div>
                        <div class="col-md-6">
                            <label for="payment_terms" class="form-label">Payment Terms</label>
                            <input type="text" class="form-control" id="payment_terms" name="payment_terms">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="notes" class="form-label">Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="4"></textarea>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label">Employees <span class="text-danger">*</span></label>
                            <input type="text" class="form-control mb-2" id="employeeSearch" placeholder="Search employees...">
                            <div id="employeesContainer" class="border p-3 rounded" style="max-height: 200px; overflow-y: auto;">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="selectAllEmployees">
                                    <label class="form-check-label" for="selectAllEmployees">Select All</label>
                                </div>
                                <!-- Employee checkboxes will be populated dynamically -->
                            </div>
                            <div class="invalid-feedback d-block" id="employeesError" style="display: none;">
                                Please select at least one employee.
                            </div>
                        </div>
                    </div>
                    <input type="hidden" id="status" name="status" value="Active" required>
                </form>
            </div>
            <div class="modal-footer d-flex justify-content-end mt-3">
                <button type="button" class="btn btn-link link-secondary me-auto" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary" form="addCompanyForm">Add Company</button>
            </div>
        </div>
    </div>
</div>

<script>
function debounce(func, delay) {
    let timeoutId;
    return function (...args) {
        clearTimeout(timeoutId);
        timeoutId = setTimeout(() => func.apply(this, args), delay);
    };
}

async function fetchCompanies(page = 1, perPage = 15, search = '') {
    try {
        const response = await fetch(`../../operations/companies_operations.php?action=get_paginated_companies&page=${page}&per_page=${perPage}&search=${encodeURIComponent(search)}`, {
            cache: 'no-store',
            headers: {
                'Cache-Control': 'no-cache, no-store, must-revalidate',
                'Pragma': 'no-cache',
                'Expires': '0'
            }
        });
        const data = await response.json();
        if (data.success) {
            populateTable(data.companies);
        } else {
            console.error('Error fetching companies:', data.message);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message || 'Failed to fetch companies',
            });
        }
    } catch (error) {
        console.error('Network error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Network Error',
            text: 'Could not connect to the server.',
        });
    }
}

async function fetchCompanyCount(search = '') {
    try {
        const response = await fetch(`../../operations/companies_operations.php?action=get_company_count&search=${encodeURIComponent(search)}`, {
            cache: 'no-store',
            headers: {
                'Cache-Control': 'no-cache, no-store, must-revalidate',
                'Pragma': 'no-cache',
                'Expires': '0'
            }
        });
        const data = await response.json();
        if (data.success) {
            return data.totalCompanies;
        } else {
            console.error('Error fetching company count:', data.message);
            return 0;
        }
    } catch (error) {
        console.error('Network error:', error);
        return 0;
    }
}

async function fetchSubcontractors() {
    try {
        const response = await fetch('../../operations/companies_operations.php?action=get_available_subcontractors', {
            cache: 'no-store',
            headers: {
                'Cache-Control': 'no-cache, no-store, must-revalidate',
                'Pragma': 'no-cache',
                'Expires': '0'
            }
        });
        const data = await response.json();
        if (data.success) {
            populateSubcontractors(data.subcontractors);
        } else {
            console.error('Error fetching subcontractors:', data.message);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message || 'Failed to fetch subcontractors',
            });
        }
    } catch (error) {
        console.error('Network error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Network Error',
            text: 'Could not connect to the server.',
        });
    }
}

async function fetchEmployees() {
    try {
        const response = await fetch('../../operations/companies_operations.php?action=get_available_employees', {
            cache: 'no-store',
            headers: {
                'Cache-Control': 'no-cache, no-store, must-revalidate',
                'Pragma': 'no-cache',
                'Expires': '0'
            }
        });
        const data = await response.json();
        if (data.success) {
            populateEmployees(data.employees);
        } else {
            console.error('Error fetching employees:', data.message);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message || 'Failed to fetch employees',
            });
        }
    } catch (error) {
        console.error('Network error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Network Error',
            text: 'Could not connect to the server.',
        });
    }
}

function populateTable(companies) {
    const tbody = document.getElementById('companiesTableBody');
    tbody.innerHTML = '';
    companies.forEach(company => {
        const row = document.createElement('tr');
        row.setAttribute('data-company-id', company.companyID);
        row.style.cursor = 'pointer';
        row.onclick = () => window.location.href = `company_profile.php?id=${company.companyID}`;
        row.innerHTML = `
            <td data-label="Name">${company.name}</td>
            <td data-label="Email"><a href="mailto:${company.email}" class="text-reset">${company.email || 'N/A'}</a></td>
            <td data-label="Phone">${company.phone || 'N/A'}</td>
            <td data-label="Company Type">${company.company_type || 'N/A'}</td>
            <td data-label="ABN/ACN">${company.abn_acn || 'N/A'}</td>
            <td data-label="Subcontractor">${company.subcontractor}</td>
            <td data-label="Assigned Employees">${company.assignedEmployees}</td>
            <td data-label="Status" class="status-column">
                <span class="badge ${company.status === 'Active' ? 'bg-green-lt' : 'bg-red-lt'}">${company.status}</span>
            </td>
        `;
        tbody.appendChild(row);
    });
}

function populateSubcontractors(subcontractors) {
    const select = document.getElementById('subcontractorID');
    select.innerHTML = '<option value="" disabled selected>Select a subcontractor</option>';
    subcontractors.forEach(sub => {
        const option = document.createElement('option');
        option.value = sub.userID;
        option.textContent = sub.name;
        select.appendChild(option);
    });
}

function populateEmployees(employees) {
    const container = document.getElementById('employeesContainer');
    container.innerHTML = `
        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" id="selectAllEmployees">
            <label class="form-check-label" for="selectAllEmployees">Select All</label>
        </div>
    `;
    if (employees.length === 0) {
        container.innerHTML += '<p>No active employees available.</p>';
    } else {
        employees.forEach(emp => {
            const div = document.createElement('div');
            div.className = 'form-check employee-item';
            div.innerHTML = `
                <input class="form-check-input employee-checkbox" type="checkbox" name="employees[]" 
                       value="${emp.userID}" id="employee-${emp.userID}" data-name="${emp.name}">
                <label class="form-check-label" for="employee-${emp.userID}">${emp.name}</label>
            `;
            container.appendChild(div);
        });
    }
}

async function updateTable() {
    const search = document.getElementById('searchInput').value;
    const perPage = parseInt(document.getElementById('entriesPerPage').value);
    const urlParams = new URLSearchParams(window.location.search);
    const page = parseInt(urlParams.get('page')) || 1;

    const totalCompanies = await fetchCompanyCount(search);
    const totalPages = Math.ceil(totalCompanies / perPage);
    const offset = (page - 1) * perPage;

    await fetchCompanies(page, perPage, search);

    // Update pagination info
    const paginationInfo = document.getElementById('paginationInfo');
    paginationInfo.textContent = `Showing ${Math.min(offset + 1, totalCompanies)} to ${Math.min(offset + perPage, totalCompanies)} of ${totalCompanies} entries`;

    // Update pagination controls
    const paginationControls = document.getElementById('paginationControls');
    paginationControls.innerHTML = `
        <ul class="pagination">
            <li class="page-item ${page <= 1 ? 'disabled' : ''}">
                <a class="page-link" href="?page=${page - 1}&per_page=${perPage}&search=${encodeURIComponent(search)}" 
                   tabindex="-1" aria-disabled="${page <= 1 ? 'true' : 'false'}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24"
                         viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                        <path d="M15 6l-6 6l6 6"/>
                    </svg>
                    prev
                </a>
            </li>
            ${Array.from({ length: totalPages }, (_, i) => `
                <li class="page-item ${i + 1 === page ? 'active' : ''}">
                    <a class="page-link" href="?page=${i + 1}&per_page=${perPage}&search=${encodeURIComponent(search)}">${i + 1}</a>
                </li>
            `).join('')}
            <li class="page-item ${page >= totalPages ? 'disabled' : ''}">
                <a class="page-link" href="?page=${page + 1}&per_page=${perPage}&search=${encodeURIComponent(search)}">
                    next
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24"
                         viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                        <path d="M9 6l6 6l-6 6"/>
                    </svg>
                </a>
            </li>
        </ul>
    `;
}

const debouncedUpdateTable = debounce(updateTable, 300);

// Validate form fields, including ensuring at least one employee is selected
function validateForm(formId, employeeContainerId, errorId) {
    const form = document.getElementById(formId);
    const employeeContainer = document.getElementById(employeeContainerId);
    const errorElement = document.getElementById(errorId);
    let valid = true;

    // Check all required fields
    const requiredFields = form.querySelectorAll('[required]');
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            field.classList.add('is-invalid');
            valid = false;
        } else {
            field.classList.remove('is-invalid');
        }
    });

    // Check employee selection
    const selectedEmployees = employeeContainer.querySelectorAll('input[name="employees[]"]:checked');
    if (selectedEmployees.length === 0) {
        errorElement.style.display = 'block';
        valid = false;
    } else {
        errorElement.style.display = 'none';
    }

    return valid;
}

// Select All for Add Company Modal
document.getElementById('selectAllEmployees').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('#employeesContainer .employee-checkbox');
    checkboxes.forEach(checkbox => checkbox.checked = this.checked);
});

// Employee Search for Add Company Modal
document.getElementById('employeeSearch').addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const employeeItems = document.querySelectorAll('#employeesContainer .employee-item');
    employeeItems.forEach(item => {
        const employeeName = item.querySelector('input').getAttribute('data-name').toLowerCase();
        item.style.display = employeeName.includes(searchTerm) ? '' : 'none';
    });
});

// Add Company Form Submission
document.getElementById('addCompanyForm').addEventListener('submit', async function (e) {
    e.preventDefault();

    if (!validateForm('addCompanyForm', 'employeesContainer', 'employeesError')) {
        Swal.fire({
            icon: 'error',
            title: 'Validation Error',
            text: 'Please fill all required fields and select at least one employee.',
            timer: 1500,
            showConfirmButton: false
        });
        return;
    }

    const formData = new FormData(this);
    formData.append('action', 'add_company');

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
                text: 'Company added successfully!',
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                document.getElementById('addCompanyForm').reset();
                bootstrap.Modal.getInstance(document.getElementById('addCompanyModal')).hide();
                updateTable();
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: result.message || 'Failed to add company. Please try again.',
                timer: 1500,
                showConfirmButton: false
            });
        }
    } catch (error) {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'An error occurred. Please try again later.',
            timer: 1500,
            showConfirmButton: false
        });
    }
});

// Initialize table and modal data on page load and page show
document.addEventListener('DOMContentLoaded', () => {
    updateTable();
    fetchSubcontractors();
    fetchEmployees();
});

// Handle page show event to refresh table when navigating back
window.addEventListener('pageshow', (event) => {
    // Check if the page is being shown from the cache
    if (event.persisted) {
        updateTable();
    }
});

// Handle window focus to refresh data when user switches back to tab
window.addEventListener('focus', () => {
    updateTable();
});

// Handle search and entries per page changes
document.getElementById('searchInput').addEventListener('input', debouncedUpdateTable);
document.getElementById('entriesPerPage').addEventListener('change', updateTable);
</script>
<?php include '../components/footer.php'; ?>