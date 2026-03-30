<?php include 'header.php'; ?>
<div class="page-body">
    <div class="container-xl">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">Labour Hire Agency Companies</h3>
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
                            <a href="./labourhireagencycompanies.php" class="btn btn-sm btn-ghost-secondary ms-1" title="Clear search">
                                Clear
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover table-vcenter datatable" id="companiesTable">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>ABN/ACN</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="companyTableBody">
                            <!-- Table rows will be populated dynamically -->
                        </tbody>
                    </table>
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <div class="text-muted" id="paginationInfo">
                        <!-- Pagination info will be populated dynamically -->
                    </div>
                    <div class="pagination m-0 ms-auto" id="pagination">
                        <!-- Pagination links will be populated dynamically -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Company Modal -->
<div class="modal modal-blur fade" id="addCompanyModal" tabindex="-1" aria-labelledby="addCompanyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addCompanyModalLabel">Add Labour Hire Agency Company</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="addCompanyForm" enctype="multipart/form-data">
                    <input type="hidden" name="company_type" value="LabourHireAgency">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Company Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="abn_acn" class="form-label">ABN/ACN <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="abn_acn" name="abn_acn" required>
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
                            <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label">Labour Employees <span class="text-danger">*</span></label>
                            <input type="text" class="form-control mb-2" id="labourEmployeeSearch"
                                   placeholder="Search labour employees...">
                            <div id="labourEmployeesContainer" class="border p-3 rounded"
                                 style="max-height: 200px; overflow-y: auto;">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="selectAllEmployees">
                                    <label class="form-check-label" for="selectAllEmployees">Select All</label>
                                </div>
                            </div>
                            <div class="invalid-feedback d-block" id="labourEmployeesError" style="display: none;">
                                Please select at least one labour employee.
                            </div>
                        </div>
                    </div>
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

// Fetch companies and render table
async function fetchCompanies(page = 1, perPage = 15, search = '') {
    try {
        const response = await fetch(`../../operations/companies_operations.php?action=get_paginated_companies&company_type=LabourHireAgency&page=${page}&per_page=${perPage}&search=${encodeURIComponent(search)}`);
        if (!response.ok) {
            throw new Error(`HTTP error! Status: ${response.status}`);
        }
        const data = await response.json();
        console.log('Companies Response:', data); // Log response for debugging
        if (data.success) {
            renderCompaniesTable(data.companies, data.pagination);
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message || 'Failed to fetch companies',
                timer: 1500,
                showConfirmButton: false
            });
        }
    } catch (error) {
        console.error('Fetch Companies Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Network Error',
            text: `Could not connect to the server: ${error.message}`,
            timer: 2000,
            showConfirmButton: false
        });
    }
}

// Render companies table and pagination
function renderCompaniesTable(companies, pagination) {
    const tableBody = document.getElementById('companyTableBody');
    const paginationInfo = document.getElementById('paginationInfo');
    const paginationLinks = document.getElementById('pagination');

    tableBody.innerHTML = companies.map(company => {
        return `
            <tr data-company-id="${company.companyID}" style="cursor: pointer;" onclick="window.location.href='company.php?id=${company.companyID}'">
                <td data-label="Name">${company.name || 'N/A'}</td>
                <td data-label="Email"><a href="mailto:${company.email || ''}" class="text-reset">${company.email || 'N/A'}</a></td>
                <td data-label="Phone">${company.phone || 'N/A'}</td>
                <td data-label="ABN/ACN">${company.abn_acn || 'N/A'}</td>
                <td data-label="Status" class="status-column">
                    <span class="badge ${company.status === 'Active' ? 'bg-green-lt' : 'bg-red-lt'}">${company.status || 'N/A'}</span>
                </td>
            </tr>
        `;
    }).join('') || `
        <tr>
            <td colspan="5" class="text-center">No labour hire agency companies found</td>
        </tr>
    `;

    paginationInfo.textContent = `Showing ${pagination.start} to ${pagination.end} of ${pagination.total} entries`;

    let paginationHtml = `
        <ul class="pagination">
            <li class="page-item ${pagination.current_page <= 1 ? 'disabled' : ''}">
                <a class="page-link" href="javascript:void(0)" onclick="fetchCompanies(${pagination.current_page - 1}, ${pagination.per_page}, '${pagination.search}')">
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                        <path d="M15 6l-6 6l6 6"/>
                    </svg>
                    prev
                </a>
            </li>
    `;
    for (let i = 1; i <= pagination.total_pages; i++) {
        paginationHtml += `
            <li class="page-item ${i === pagination.current_page ? 'active' : ''}">
                <a class="page-link" href="javascript:void(0)" onclick="fetchCompanies(${i}, ${pagination.per_page}, '${pagination.search}')">${i}</a>
            </li>
        `;
    }
    paginationHtml += `
            <li class="page-item ${pagination.current_page >= pagination.total_pages ? 'disabled' : ''}">
                <a class="page-link" href="javascript:void(0)" onclick="fetchCompanies(${pagination.current_page + 1}, ${pagination.per_page}, '${pagination.search}')">
                    next
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                        <path d="M9 6l6 6l-6 6"/>
                    </svg>
                </a>
            </li>
        </ul>
    `;
    paginationLinks.innerHTML = paginationHtml;
}

// Fetch labour employees for the modal
async function fetchLabourEmployees() {
    try {
        const response = await fetch(`../../operations/companies_operations.php?action=get_employees&company_type=LabourHireAgency`);
        if (!response.ok) {
            throw new Error(`HTTP error! Status: ${response.status}`);
        }
        const data = await response.json();
        console.log('Employees Response:', data); // Log response for debugging
        const labourEmployeesContainer = document.getElementById('labourEmployeesContainer');
        if (!labourEmployeesContainer) {
            console.error('Error: labourEmployeesContainer not found');
            return;
        }

        if (data.success && data.employees && Array.isArray(data.employees) && data.employees.length) {
            labourEmployeesContainer.innerHTML = `
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="selectAllEmployees">
                    <label class="form-check-label" for="selectAllEmployees">Select All</label>
                </div>
            ` + data.employees.map(emp => `
                <div class="form-check employee-item">
                    <input class="form-check-input employee-checkbox" type="checkbox" name="employees[]"
                           value="${emp.userID || ''}" id="labour-employee-${emp.userID || ''}"
                           data-name="${emp.first_name || ''} ${emp.last_name || ''}">
                    <label class="form-check-label" for="labour-employee-${emp.userID || ''}">${emp.first_name || ''} ${emp.last_name || ''}</label>
                </div>
            `).join('');
        } else {
            labourEmployeesContainer.innerHTML = '<p class="p-2 text-muted">No available labour employees.</p>';
        }

        const selectAllEmployees = document.getElementById('selectAllEmployees');
        const labourEmployeeSearch = document.getElementById('labourEmployeeSearch');

        if (selectAllEmployees) {
            selectAllEmployees.addEventListener('change', function() {
                const checkboxes = document.querySelectorAll('#labourEmployeesContainer .employee-checkbox');
                checkboxes.forEach(checkbox => checkbox.checked = this.checked);
            });
        } else {
            console.warn('Warning: selectAllEmployees element not found');
        }

        if (labourEmployeeSearch) {
            labourEmployeeSearch.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const employeeItems = document.querySelectorAll('#labourEmployeesContainer .employee-item');
                employeeItems.forEach(item => {
                    const employeeName = item.querySelector('input').getAttribute('data-name').toLowerCase();
                    item.style.display = employeeName.includes(searchTerm) ? '' : 'none';
                });
            });
        } else {
            console.warn('Warning: labourEmployeeSearch element not found');
        }
    } catch (error) {
        console.error('Fetch Employees Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Network Error',
            text: `Could not fetch labour employees: ${error.message}`,
            timer: 2000,
            showConfirmButton: false
        });
        const labourEmployeesContainer = document.getElementById('labourEmployeesContainer');
        if (labourEmployeesContainer) {
            labourEmployeesContainer.innerHTML = '<p class="p-2 text-muted">Failed to load labour employees due to a network error.</p>';
        }
    }
}

// Validate form fields
function validateForm(formId, labourEmployeeContainerId, labourErrorId) {
    const form = document.getElementById(formId);
    const labourEmployeeContainer = document.getElementById(labourEmployeeContainerId);
    const labourErrorElement = document.getElementById(labourErrorId);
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

    const selectedLabourEmployees = labourEmployeeContainer.querySelectorAll('input[name="employees[]"]:checked');
    if (selectedLabourEmployees.length === 0) {
        labourErrorElement.style.display = 'block';
        valid = false;
    } else {
        labourErrorElement.style.display = 'none';
    }

    return valid;
}

// Add Company Form Submission
document.getElementById('addCompanyForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    if (!validateForm('addCompanyForm', 'labourEmployeesContainer', 'labourEmployeesError')) {
        Swal.fire({
            icon: 'error',
            title: 'Validation Error',
            text: 'Please fill all required fields and select at least one labour employee.',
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
        if (!response.ok) {
            throw new Error(`HTTP error! Status: ${response.status}`);
        }
        const result = await response.json();
        console.log('Add Company Response:', result); // Log response for debugging
        if (result.success) {
            Swal.fire({
                icon: 'success',
                title: 'Success',
                text: 'Labour Hire Agency added successfully!',
                timer: 1500,
                showConfirmButton: false
            }).then(async () => {
                document.getElementById('addCompanyForm').reset();
                document.querySelectorAll('#addCompanyForm .is-invalid').forEach(field => field.classList.remove('is-invalid'));
                document.getElementById('labourEmployeesError').style.display = 'none';
                await fetchLabourEmployees();
                const labourEmployeeSearch = document.getElementById('labourEmployeeSearch');
                if (labourEmployeeSearch) labourEmployeeSearch.value = '';
                fetchCompanies();
                bootstrap.Modal.getInstance(document.getElementById('addCompanyModal')).hide();
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: result.message || 'Failed to add labour hire agency.',
                timer: 1500,
                showConfirmButton: false
            });
        }
    } catch (error) {
        console.error('Add Company Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Network Error',
            text: `Could not add company: ${error.message}`,
            timer: 2000,
            showConfirmButton: false
        });
    }
});

// Update table on search or entries change
async function updateTable() {
    const search = document.getElementById('searchInput').value;
    const perPage = document.getElementById('entriesPerPage').value;
    const page = 1;
    fetchCompanies(page, perPage, search);
}

const debouncedUpdateTable = debounce(updateTable, 300);

// Initialize page
document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const page = parseInt(urlParams.get('page')) || 1;
    const perPage = parseInt(urlParams.get('per_page')) || 15;
    const search = urlParams.get('search') || '';

    document.getElementById('entriesPerPage').value = perPage;
    document.getElementById('searchInput').value = search;

    fetchCompanies(page, perPage, search);
    fetchLabourEmployees();

    document.getElementById('searchInput').addEventListener('input', debouncedUpdateTable);
    document.getElementById('entriesPerPage').addEventListener('change', updateTable);
});
</script>

<?php include '../components/footer.php'; ?>