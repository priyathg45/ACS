<?php include 'header.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">
                        <?php
                        $pageType = $_GET['type'] ?? 'subcontractor';
                        switch ($pageType) {
                            case 'subcontractor':
                                echo 'Subcontractor Companies';
                                break;
                            case 'nonsubcontractor':
                                echo 'Non-Subcontractor Companies';
                                break;
                            case 'labourhire':
                                echo 'Labour Hire Agency Companies';
                                break;
                            default:
                                echo 'Subcontractor Companies';
                        }
                        ?>
                    </h3>
                    <div class="btn-list">
                        <a href="#" class="btn btn-primary d-none d-sm-inline-block" data-bs-toggle="modal" data-bs-target="#addCompanyModal">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                <path d="M12 5l0 14"/>
                                <path d="M5 12l14 0"/>
                            </svg>
                            Add Company
                        </a>
                        <a href="#" class="btn btn-primary d-sm-none btn-icon" data-bs-toggle="modal" data-bs-target="#addCompanyModal" aria-label="Add Company">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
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
                                <select id="entriesPerPage" class="form-control form-control-sm" aria-label="Entries per page">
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
                                <input type="text" id="searchInput" class="form-control form-control-sm" aria-label="Search companies">
                                <a href="./companymanagement.php?type=<?php echo $pageType; ?>" class="btn btn-sm btn-ghost-secondary ms-1" title="Clear search">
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
                                <?php if ($pageType === 'subcontractor' || $pageType === 'nonsubcontractor') { ?>
                                    <th>Company Type</th>
                                <?php } ?>
                                <th>ABN/ACN</th>
                                <?php if ($pageType === 'subcontractor') { ?>
                                    <th>Subcontractor</th>
                                    <th>Assigned Employees</th>
                                <?php } ?>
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
                        <div class="pagination m-0 ms-auto" id="paginationLinks">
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
                    <h5 class="modal-title" id="addCompanyModalLabel">
                        <?php
                        switch ($pageType) {
                            case 'subcontractor':
                                echo 'Add Subcontractor Company';
                                break;
                            case 'nonsubcontractor':
                                echo 'Add Non-Subcontractor Company';
                                break;
                            case 'labourhire':
                                echo 'Add Labour Hire Agency Company';
                                break;
                            default:
                                echo 'Add Subcontractor Company';
                        }
                        ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="addCompanyForm" enctype="multipart/form-data">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">Company Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" name="name" required>
                            </div>
                            <?php if ($pageType === 'subcontractor') { ?>
                                <div class="col-md-6">
                                    <label for="company_type" class="form-label">Company Type <span class="text-danger">*</span></label>
                                    <select class="form-select" id="company_type" name="company_type" required>
                                        <option value="Subcontractor" selected>Subcontractor</option>
                                    </select>
                                </div>
                            <?php } elseif ($pageType === 'nonsubcontractor') { ?>
                                <div class="col-md-6">
                                    <label for="company_type" class="form-label">Company Type <span class="text-danger">*</span></label>
                                    <select class="form-select" id="company_type" name="company_type" required>
                                        <option value="" disabled selected>Select a company type</option>
                                        <option value="Client">Client</option>
                                        <option value="Supplier">Supplier</option>
                                        <option value="OwnCompany">Own Company</option>
                                    </select>
                                </div>
                            <?php } else { ?>
                                <input type="hidden" name="company_type" value="LabourHireAgency">
                            <?php } ?>
                        </div>
                        <div class="row mb-3" id="companyOwnerRow" style="display: none;">
                            <div class="col-md-12">
                                <label for="subcontractorID" class="form-label">Company Owner <span class="text-danger">*</span></label>
                                <select class="form-select" id="companyOwnerID" name="subcontractorID">
                                    <option value="" disabled selected>Select an owner</option>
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
                            <?php if ($pageType === 'subcontractor') { ?>
                                <div class="col-md-6" id="subcontractorRow">
                                    <label for="subcontractorID" class="form-label">Subcontractor</label>
                                    <select class="form-select" id="subcontractorID" name="subcontractorID">
                                        <option value="" disabled selected>Select a subcontractor</option>
                                    </select>
                                </div>
                            <?php } ?>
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
                            <?php if ($pageType === 'labourhire') { ?>
                                <div class="col-md-6">
                                    <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="Active">Active</option>
                                        <option value="Inactive">Inactive</option>
                                    </select>
                                </div>
                            <?php } else { ?>
                                <input type="hidden" id="status" name="status" value="Active" required>
                            <?php } ?>
                        </div>
                        <?php if ($pageType === 'subcontractor' || $pageType === 'labourhire') { ?>
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <label class="form-label"><?php echo $pageType === 'subcontractor' ? 'Sub Employees' : 'Labour Employees'; ?></label>
                                    <input type="text" class="form-control mb-2" id="<?php echo $pageType === 'subcontractor' ? 'employeeSearch' : 'labourEmployeeSearch'; ?>" placeholder="Search <?php echo $pageType === 'subcontractor' ? 'sub employees' : 'labour employees'; ?>...">
                                    <div id="<?php echo $pageType === 'subcontractor' ? 'employeesContainer' : 'labourEmployeesContainer'; ?>" class="border p-3 rounded" style="max-height: 200px; overflow-y: auto;">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="selectAllEmployees">
                                            <label class="form-check-label" for="selectAllEmployees">Select All</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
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
            const pageType = '<?php echo $pageType; ?>';
            let companyType;
            switch (pageType) {
                case 'subcontractor':
                    companyType = 'Subcontractor';
                    break;
                case 'nonsubcontractor':
                    companyType = 'non_subcontractor';
                    break;
                case 'labourhire':
                    companyType = 'LabourHireAgency';
                    break;
                default:
                    companyType = 'Subcontractor';
            }
            try {
                const response = await fetch(`../../operations/companies_operations.php?action=get_paginated_companies&page=${page}&per_page=${perPage}&search=${encodeURIComponent(search)}&company_type=${companyType}`);
                const data = await response.json();
                if (data.success) {
                    renderCompaniesTable(data.companies, data.pagination);
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Failed to fetch companies',
                    });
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

        // Render companies table and pagination
        function renderCompaniesTable(companies, pagination) {
            const pageType = '<?php echo $pageType; ?>';
            const tableBody = document.getElementById('companiesTableBody');
            const paginationInfo = document.getElementById('paginationInfo');
            const paginationLinks = document.getElementById('paginationLinks');

            tableBody.innerHTML = companies.map(company => {
                let rowHtml = `
            <tr data-company-id="${company.companyID}" style="cursor: pointer;" onclick="window.location.href='company.php?id=${company.companyID}'">
                <td data-label="Name">${company.name || 'N/A'}</td>
                <td data-label="Email"><a href="mailto:${company.email || ''}" class="text-reset">${company.email || 'N/A'}</a></td>
                <td data-label="Phone">${company.phone || 'N/A'}</td>
        `;
                if (pageType === 'subcontractor' || pageType === 'nonsubcontractor') {
                    rowHtml += `<td data-label="Company Type">${company.company_type || 'N/A'}</td>`;
                }
                rowHtml += `<td data-label="ABN/ACN">${company.abn_acn || 'N/A'}</td>`;
                if (pageType === 'subcontractor') {
                    const subcontractor = company.subcontractor_first_name ? `${company.subcontractor_first_name} ${company.subcontractor_last_name}` : 'None';
                    const employeesDisplay = company.employees && company.employees.length ? company.employees.map(emp => `${emp.first_name} ${emp.last_name}`).join(', ') : 'None';
                    rowHtml += `
                <td data-label="Subcontractor">${subcontractor}</td>
                <td data-label="Assigned Employees">${employeesDisplay}</td>
            `;
                }
                rowHtml += `
                <td data-label="Status" class="status-column">
                    <span class="badge ${company.status === 'Active' ? 'bg-green-lt' : 'bg-red-lt'}">${company.status || 'N/A'}</span>
                </td>
            </tr>
        `;
                return rowHtml;
            }).join('') || `
        <tr>
            <td colspan="${pageType === 'subcontractor' ? 8 : pageType === 'nonsubcontractor' ? 6 : 5}" class="text-center">No companies found</td>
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

        // Fetch subcontractors for the modal (Subcontractor only)
        async function fetchSubcontractors() {
            const pageType = '<?php echo $pageType; ?>';
            if (pageType !== 'subcontractor') return;
            try {
                const response = await fetch('../../operations/companies_operations.php?action=get_subcontractors');
                const data = await response.json();
                if (data.success) {
                    const subcontractorSelect = document.getElementById('subcontractorID');
                    if(subcontractorSelect) {
                        subcontractorSelect.innerHTML = '<option value="" disabled selected>Select a subcontractor</option>' +
                            data.subcontractors.map(sub => `<option value="${sub.userID}">${sub.first_name} ${sub.last_name}</option>`).join('');
                    }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Failed to fetch subcontractors',
                    });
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
        async function fetchAdmins() {
            const pageType = '<?php echo $pageType; ?>';
            if (pageType !== 'nonsubcontractor') return;
            try {
                const response = await fetch(`../../operations/user_operations.php?action=get_admins`);
                const data = await response.json();
                if (data.success) {
                    const ownerSelect = document.getElementById('companyOwnerID');
                    ownerSelect.innerHTML = '<option value="" disabled selected>Select an owner</option>' +
                        data.admins.map(admin => `<option value="${admin.userID}">${admin.first_name} ${admin.last_name}</option>`).join('');
                }
            } catch (error) {
                console.error('Error fetching admins:', error);
            }
        }
        // Fetch employees for the modal (Subcontractor or Labour Hire)
        async function fetchEmployees() {
            const pageType = '<?php echo $pageType; ?>';
            if (pageType !== 'subcontractor' && pageType !== 'labourhire') return;
            try {
                const companyType = pageType === 'subcontractor' ? 'Subcontractor' : 'LabourHireAgency';
                const response = await fetch(`../../operations/companies_operations.php?action=get_employees&company_type=${companyType}`);

                if (!response.ok) {
                    console.error('Server responded with an error:', response.status, response.statusText);
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                const data = await response.json();
                const containerId = pageType === 'subcontractor' ? 'employeesContainer' : 'labourEmployeesContainer';
                const employeesContainer = document.getElementById(containerId);

                if (data.success && Array.isArray(data.employees) && data.employees.length) {
                    // Render the employees list and the select all checkbox
                    employeesContainer.innerHTML = `
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="selectAllEmployees">
                    <label class="form-check-label" for="selectAllEmployees">Select All</label>
                </div>
            ` + data.employees.map(emp => `
                <div class="form-check employee-item">
                    <input class="form-check-input employee-checkbox" type="checkbox" name="employees[]"
                           value="${emp.userID || ''}" id="${pageType}-employee-${emp.userID || ''}"
                           data-name="${emp.first_name || ''} ${emp.last_name || ''}">
                    <label class="form-check-label" for="${pageType}-employee-${emp.userID || ''}">${emp.first_name || ''} ${emp.last_name || ''}</label>
                </div>
            `).join('');

                    // Now that the elements exist, attach the event listeners
                    document.getElementById('selectAllEmployees').addEventListener('change', function() {
                        const checkboxes = document.querySelectorAll(`#${containerId} .employee-checkbox`);
                        checkboxes.forEach(checkbox => checkbox.checked = this.checked);
                    });

                    const searchInputId = pageType === 'subcontractor' ? 'employeeSearch' : 'labourEmployeeSearch';
                    document.getElementById(searchInputId).addEventListener('input', function() {
                        const searchTerm = this.value.toLowerCase();
                        const employeeItems = document.querySelectorAll(`#${containerId} .employee-item`);
                        employeeItems.forEach(item => {
                            const employeeName = item.querySelector('input').getAttribute('data-name').toLowerCase();
                            item.style.display = employeeName.includes(searchTerm) ? '' : 'none';
                        });
                    });

                } else {
                    // No employees found, so just render the message
                    employeesContainer.innerHTML = `<p class="p-2 text-muted">No available ${pageType === 'subcontractor' ? 'sub employees' : 'labour employees'}.</p>`;
                    if (!data.success) {
                        console.error('Server returned an error:', data.message);
                        Swal.fire({
                            icon: 'warning',
                            title: 'Data Fetch Error',
                            text: data.message || `Failed to fetch ${pageType === 'subcontractor' ? 'sub employees' : 'labour employees'}.`
                        });
                    }
                }
            } catch (error) {
                console.error('An error occurred during fetch:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Network Error',
                    text: `Could not fetch ${pageType === 'subcontractor' ? 'sub employees' : 'labour employees'}. Please check the server logs for details.`
                });
                const containerId = pageType === 'subcontractor' ? 'employeesContainer' : 'labourEmployeesContainer';
                const employeesContainer = document.getElementById(containerId);
                employeesContainer.innerHTML = `<p class="p-2 text-muted">No available ${pageType === 'subcontractor' ? 'sub employees' : 'labour employees'}.</p>`;
            }
        }

        // Validate form fields
        function validateForm(formId) {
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

            return valid;
        }

        // Add Company Form Submission
        document.getElementById('addCompanyForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const pageType = '<?php echo $pageType; ?>';
            if (!validateForm('addCompanyForm')) {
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
                    }).then(async () => {
                        document.getElementById('addCompanyForm').reset();
                        document.querySelectorAll('#addCompanyForm .is-invalid').forEach(field => field.classList.remove('is-invalid'));
                        if (pageType === 'subcontractor' || pageType === 'labourhire') {
                            await fetchEmployees();
                            document.getElementById(pageType === 'subcontractor' ? 'employeeSearch' : 'labourEmployeeSearch').value = '';
                        }
                        fetchCompanies();
                        bootstrap.Modal.getInstance(document.getElementById('addCompanyModal')).hide();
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
                    title: 'Network Error',
                    text: 'An error occurred. Please try again later.',
                    timer: 1500,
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
            const pageType = '<?php echo $pageType; ?>';

            document.getElementById('entriesPerPage').value = perPage;
            document.getElementById('searchInput').value = search;

            fetchCompanies(page, perPage, search);
            fetchSubcontractors();
            fetchEmployees();
            fetchAdmins();

            if (pageType === 'nonsubcontractor') {
                const companyTypeSelect = document.getElementById('company_type');
                const companyOwnerRow = document.getElementById('companyOwnerRow');
                const companyOwnerSelect = document.getElementById('companyOwnerID');

                companyTypeSelect.addEventListener('change', function() {
                    if (this.value === 'OwnCompany') {
                        companyOwnerRow.style.display = 'flex';
                        companyOwnerSelect.setAttribute('required', 'required');
                    } else {
                        companyOwnerRow.style.display = 'none';
                        companyOwnerSelect.removeAttribute('required');
                    }
                });
            }


            document.getElementById('searchInput').addEventListener('input', debouncedUpdateTable);
            document.getElementById('entriesPerPage').addEventListener('change', updateTable);
        });
    </script>

<?php include '../components/footer.php'; ?>