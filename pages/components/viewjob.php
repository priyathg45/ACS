<?php
include 'header.php';;

// Get job ID from URL parameter
$jobID = isset($_GET['jobID']) ? (int)$_GET['jobID'] : 0;
if ($jobID <= 0) {
    header('Location: /dashboard/index.php');
    exit;
}

// Define role-specific configurations
$roleConfig = [
    'Admin' => [
        'allowed_roles' => ['Admin', 'Manager'],
        'show_expense_actions' => true,
        'show_mark_completed' => true,
        'show_add_expense' => true,
        'show_safety_sheets' => true // Allow Admins to see safety sheets
    ],
    'Subcontractor' => [
        'allowed_roles' => ['Subcontractor'],
        'show_expense_actions' => false,
        'show_mark_completed' => false,
        'show_add_expense' => false,
        'show_safety_sheets' => false // Hide safety sheets from SubEmployees
    ],
    'Manager' => [
        'allowed_roles' => ['Admin', 'Manager'],
        'show_expense_actions' => true,
        'show_mark_completed' => true,
        'show_add_expense' => true,
        'show_safety_sheets' => true // Allow Managers to see safety sheets
    ],
    'DirectEmployee' => [
        'allowed_roles' => ['DirectEmployee', 'SubEmployee'],
        'show_expense_actions' => false,
        'show_mark_completed' => false,
        'show_add_expense' => false,
        'show_safety_sheets' => false // Hide safety sheets from DirectEmployees
    ],
    'SubEmployee' => [
        'allowed_roles' => ['DirectEmployee', 'SubEmployee'],
        'show_expense_actions' => false,
        'show_mark_completed' => false,
        'show_add_expense' => false,
        'show_safety_sheets' => false // Hide safety sheets from SubEmployees
    ],
    'LabourEmployee' => [
        'allowed_roles' => ['LabourEmployee'],
        'show_expense_actions' => false,
        'show_mark_completed' => false,
        'show_add_expense' => false,
        'show_safety_sheets' => false // Hide safety sheets from SubEmployees
    ]
];

// Get current user role and configuration
$role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : '';
$config = isset($roleConfig[$role]) ? $roleConfig[$role] : null;

// Protect page: Check role and redirect if unauthorized
if (!$config || !in_array($role, $config['allowed_roles'])) {
    header('Location: /dashboard/index.php');
    exit;
}
?>


    <style>
        #map-display, #calendar-display {
            width: 100%;
            min-height: 350px;
        }

        .no-assignments {
            color: #6c757d;
            font-style: italic;
        }

        #pdf-viewer-section {
            margin-top: 2rem;
        }

        #pdf-viewer {
            width: 100%;
            height: 600px;
            border: 1px solid #e9ecef;
            border-radius: 4px;
        }

        .document-tabs {
            margin-bottom: 1rem;
            border-bottom: 1px solid #e9ecef;
        }

        .document-tabs .nav-link {
            cursor: pointer;
            padding: 0.5rem 1rem;
            margin-right: 0.25rem;
            border: none;
            border-bottom: 2px solid transparent;
            color: #6c757d;
        }

        .document-tabs .nav-link.active {
            color: #206bc4;
            border-bottom-color: #206bc4;
            background: none;
        }

        .document-tabs .nav-link:hover {
            color: #206bc4;
            border-bottom-color: #206bc4;
        }

        .table-safety-sheets th, .table-safety-sheets td {
            vertical-align: middle;
        }

        @media (max-width: 768px) {
            #pdf-viewer {
                height: 400px;
            }

            .datagrid {
                grid-template-columns: 1fr;
            }

            .document-tabs .nav-link {
                padding: 0.5rem 0.75rem;
                font-size: 0.875rem;
            }

            .assigned-users-table {
                font-size: 0.875rem;
            }

            .assigned-users-table th, .assigned-users-table td {
                padding: 0.4rem;
            }
        }

        .table-expenses th, .table-expenses td {
            vertical-align: middle;
        }
    </style>

    <div class="page-wrapper">
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col">
                        <h2 class="page-title" id="pageTitle">Loading Job Details...</h2>
                    </div>
                    <?php if ($config['show_mark_completed']) { ?>
                        <div class="col-auto ms-auto d-print-none">
                            <div class="btn-list">
                                <div class="dropdown">
                                    <button class="btn btn-primary dropdown-toggle" type="button" id="statusDropdown"
                                            data-bs-toggle="dropdown" aria-expanded="false">
                                        Update Status
                                    </button>
                                    <ul class="dropdown-menu" aria-labelledby="statusDropdown">
                                        <li><a class="dropdown-item" href="#" onclick="updateJobStatus('Pending')">Pending</a>
                                        </li>
                                        <li><a class="dropdown-item" href="#" onclick="updateJobStatus('On Hold')">On
                                                Hold</a></li>
                                        <li><a class="dropdown-item" href="#" onclick="updateJobStatus('Cancelled')">Cancelled</a>
                                        </li>
                                        <li><a class="dropdown-item" href="#" onclick="updateJobStatus('Completed')">Completed</a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>

        <div class="page-body">
            <div class="container-xl">
                <div id="job-details-container" style="display: none;">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="datagrid">
                                                <div class="datagrid-item">
                                                    <div class="datagrid-title">Project ID</div>
                                                    <div class="datagrid-content" id="projectID"></div>
                                                </div>
                                                <div class="datagrid-item">
                                                    <div class="datagrid-title">Site Allowance</div>
                                                    <div class="datagrid-content" id="siteAllowance"></div>
                                                </div>
                                                <div class="datagrid-item">
                                                    <div class="datagrid-title">Created At</div>
                                                    <div class="datagrid-content" id="createdAt"></div>
                                                </div>
                                                <div class="datagrid-item">
                                                    <div class="datagrid-title">Safety Sheets</div>
                                                    <div class="datagrid-content" id="safetySheetLink"></div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="datagrid">
                                                <div class="datagrid-item">
                                                    <div class="datagrid-title">Description</div>
                                                    <div class="datagrid-content" id="jobDescription"></div>
                                                </div>
                                                <div class="datagrid-item">
                                                    <div class="datagrid-title">Address</div>
                                                    <div class="datagrid-content" id="jobAddress"></div>
                                                </div>
                                                <div class="datagrid-item">
                                                    <div class="datagrid-title">Plans</div>
                                                    <div class="datagrid-content" id="planLink"></div>
                                                </div>

                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="datagrid">
                                                <div class="datagrid-item">
                                                    <div class="datagrid-title">Assigned Users</div>
                                                    <div class="datagrid-content" id="assignedUsersList"></div>
                                                </div>
                                                <div class="datagrid-item">
                                                    <div class="datagrid-title">Attachments</div>
                                                    <div class="datagrid-content" id="attachmentLinks"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Job Expenses</h3>
                                    <?php if ($config['show_add_expense']) { ?>
                                        <div class="ms-auto">
                                            <button class="btn btn-primary btn-md" data-bs-toggle="modal"
                                                    data-bs-target="#addExpenseModal">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24"
                                                     height="24" viewBox="0 0 24 24" stroke-width="2"
                                                     stroke="currentColor" fill="none" stroke-linecap="round"
                                                     stroke-linejoin="round">
                                                    <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                                    <path d="M12 5l0 14"/>
                                                    <path d="M5 12l14 0"/>
                                                </svg>
                                                Add Expense
                                            </button>
                                        </div>
                                    <?php } ?>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-vcenter card-table table-striped table-hover table-expenses"
                                               id="jobExpensesTable">
                                            <thead>
                                            <tr>
                                                <th>Description</th>
                                                <th>Type</th>
                                                <th>Total Excl.</th>
                                                <th>GST Amount</th>
                                                <th>Date</th>
                                                <th>User</th>
                                                <th>Invoice</th>
                                                <?php if ($config['show_expense_actions']) { ?>
                                                    <th>Actions</th>
                                                <?php } ?>
                                            </tr>
                                            </thead>
                                            <tbody id="jobExpensesTableBody">
                                            <tr>
                                                <td colspan="<?php echo $config['show_expense_actions'] ? 7 : 6; ?>"
                                                    class="text-center text-secondary">No expenses found.
                                                </td>
                                            </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 d-flex flex-column">
                            <div class="card h-100">
                                <div class="card-body d-flex flex-column">
                                    <div id="calendar-display" class="flex-grow-1"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 d-flex flex-column">
                            <div class="card h-100">
                                <div class="card-body d-flex flex-column">
                                    <div id="map-display" class="flex-grow-1 rounded"></div>
                                    <div class="mt-3" id="location-details"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12" id="pdf-viewer-section" style="display: none;">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Documents</h3>
                                </div>
                                <div class="card-body">
                                    <ul class="nav nav-tabs document-tabs" id="documentTabs" role="tablist"></ul>
                                    <div class="tab-content" id="documentTabContent"></div>
                                </div>
                            </div>
                        </div>
                        <?php if ($config['show_safety_sheets']) { ?>
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h3 class="card-title">Submitted Safety Sheets</h3>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-vcenter card-table table-striped table-hover table-safety-sheets"
                                                   id="safetySheetsTable">
                                                <thead>
                                                <tr>
                                                    <th>File Name</th>
                                                    <th>Uploaded By</th>
                                                    <th>Upload Date</th>
                                                    <th>Action</th>
                                                </tr>
                                                </thead>
                                                <tbody id="safetySheetsTableBody">
                                                <tr>
                                                    <td colspan="4" class="text-center text-secondary">No safety sheets
                                                        found.
                                                    </td>
                                                </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>
                <div id="loading-placeholder">
                    <div class="row g-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <div class="datagrid">
                                        <div class="datagrid-item">
                                            <div class="datagrid-title placeholder col-2"></div>
                                            <div class="datagrid-content placeholder col-4"></div>
                                        </div>
                                        <div class="datagrid-item">
                                            <div class="datagrid-title placeholder col-2"></div>
                                            <div class="datagrid-content placeholder col-3"></div>
                                        </div>
                                        <div class="datagrid-item">
                                            <div class="datagrid-title placeholder col-2"></div>
                                            <div class="datagrid-content placeholder col-2"></div>
                                        </div>
                                        <div class="datagrid-item">
                                            <div class="datagrid-title placeholder col-2"></div>
                                            <div class="datagrid-content placeholder col-5"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card placeholder-glow">
                                <div class="ratio ratio-21x9 card-img-top placeholder"></div>
                                <div class="card-body">
                                    <div class="placeholder col-8"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card placeholder-glow">
                                <div class="ratio ratio-21x9 card-img-top placeholder"></div>
                                <div class="card-body">
                                    <div class="placeholder col-8"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div id="loading-error-container" class="text-center p-5" style="display: none;"></div>
            </div>
        </div>

        <?php if ($config['show_add_expense']) { ?>
            <div class="modal modal-blur fade" id="addExpenseModal" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="addExpenseModalTitle">Add New Job Expense</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form id="addExpenseForm" enctype="multipart/form-data">
                            <input type="hidden" name="job_id" value="<?php echo $jobID; ?>">
                            <input type="hidden" name="action" id="expenseFormAction" value="add_job_expense">
                            <input type="hidden" name="job_expense_id" id="jobExpenseIdInput">
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label" for="expenseDescription">Description</label>
                                    <input type="text" class="form-control" id="expenseDescription" name="description"
                                           placeholder="e.g., Materials, Fuel, Subcontractor Fee" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="expenseAmount">Total Excl.</label>
                                    <div class="input-group">
                                        <select class="form-select" id="creditDebit" name="credit_or_debit" style="max-width:120px">
                                            <option value="debit" selected>Debit</option>
                                            <option value="credit">Credit</option>
                                        </select>
                                        <input type="number" class="form-control" id="expenseAmount" name="amount"
                                               step="0.01" min="0" placeholder="e.g., 150.75" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="expenseDate">Expense Date</label>
                                    <input type="date" class="form-control" id="expenseDate" name="expense_date"
                                           value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="expenseInvoiceFile">Upload Invoice (PDF, JPG,
                                        PNG)</label>
                                    <input type="file" class="form-control" id="expenseInvoiceFile" name="invoice_file"
                                           accept=".pdf,.jpg,.jpeg,.png">
                                    <small class="form-hint" id="currentInvoiceFileHint"></small>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn me-auto" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-primary" id="saveExpenseBtn">Add Expense</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>

    <script>
        const jobID = <?php echo json_encode($jobID); ?>;
        const showExpenseActions = <?php echo json_encode($config['show_expense_actions']); ?>;
        const showSafetySheets = <?php echo json_encode($config['show_safety_sheets']); ?>;
        let map, calendar;

        async function loadGoogleMapsScript() {
            try {
                const response = await fetch('../../operations/settings_operations.php?action=get_google_maps_api_key', {
                    method: 'GET',
                    headers: {'Content-Type': 'application/json'},
                    cache: 'no-store'
                });
                if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
                const data = await response.json();
                if (data.success && data.google_maps_api_key) {
                    const script = document.createElement('script');
                    script.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(data.google_maps_api_key)}&libraries=marker&callback=initPage`;
                    script.async = true;
                    script.defer = true;
                    document.head.appendChild(script);
                } else {
                    console.error('Failed to load Google Maps API key:', data.error || 'No API key found');
                    document.getElementById('map-display').innerHTML = '<div class="d-flex align-items-center justify-content-center h-100 text-secondary bg-light rounded">Error: Google Maps API key not configured.</div>';
                    document.getElementById('location-details').innerHTML = '';
                }
            } catch (error) {
                console.error('Error fetching Google Maps API key:', error);
                document.getElementById('map-display').innerHTML = '<div class="d-flex align-items-center justify-content-center h-100 text-secondary bg-light rounded">Error loading Google Maps: ' + error.message + '</div>';
                document.getElementById('location-details').innerHTML = '';
            }
        }

        // Call the function to load the Google Maps script
        loadGoogleMapsScript();

        function initPage() {
            if (!jobID) {
                showError("Invalid Job ID provided.");
                return;
            }
            loadJobDetails();
        }

        async function loadJobDetails() {
            try {
                const response = await fetch(`../../operations/job_operations.php?action=get_job_info&jobID=${jobID}`);
                if (!response.ok) throw new Error(`Server returned an error: ${response.statusText}`);

                const data = await response.json();
                console.log('Job Details Response:', data); // Debug log
                if (!data.success) throw new Error(data.error || 'Failed to load job details.');

                document.getElementById('loading-placeholder').style.display = 'none';
                document.getElementById('job-details-container').style.display = 'block';

                populatePage(data.job);
                await loadJobExpenses(jobID);
                if (showSafetySheets) {
                    await loadSafetySheets(jobID);
                }

                try {
                    const datesResponse = await fetch(`../../operations/job_operations.php?action=get_job_dates&jobID=${jobID}`);
                    if (!datesResponse.ok) throw new Error(`Server returned an error: ${datesResponse.statusText}`);
                    const datesData = await datesResponse.json();
                    console.log('Job Dates Response:', datesData); // Debug log
                    if (!datesData.success) throw new Error(datesData.error || 'Failed to load job dates.');
                    initializeCalendar(datesData.dates || []);
                } catch (error) {
                    console.error('Error fetching job dates:', error);
                    initializeCalendar([]);
                }

                const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
                tooltipTriggerList.forEach(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));
            } catch (error) {
                console.error('Error loading job details:', error);
                showError(error.message);
            }
        }

        function populatePage(job) {
            console.log('Populating page with job data:', job); // Debug log
            document.title = `Job Details: ${job.title || 'Untitled Job'}`;
            document.getElementById('pageTitle').innerHTML = `<span class="text-primary">${job.title || 'Untitled Job'}</span>   <span class="badge bg-primary-lt">JOB-000${job.jobID}</span>   <span class="badge" id="jobStatusBadge"></span>`;

            const statusBadges = {
                'Pending': 'bg-yellow-lt',
                'In Progress': 'bg-blue-lt',
                'Completed': 'bg-green-lt',
                'Cancelled': 'bg-red-lt',
                'On Hold': 'bg-orange-lt'
            };
            const statusClass = statusBadges[job.jobStatus] || 'bg-secondary-lt';
            document.getElementById('jobStatusBadge').className = `badge ${statusClass}`;
            document.getElementById('jobStatusBadge').innerText = job.jobStatus || 'Unknown';

            document.getElementById('projectID').innerHTML = job.projectID ? `<a href="jobs.php?projectID=${job.projectID}" class="badge bg-secondary-lt">${job.projectID}</a>` : 'N/A';
            document.getElementById('createdAt').innerText = formatDateToDDMMYYYY(job.createdAt);
            document.getElementById('siteAllowance').innerText = job.siteAllowance ? `$${parseFloat(job.siteAllowance).toFixed(2)}` : 'N/A';
            document.getElementById('jobDescription').innerText = job.description || 'No description provided.';
            document.getElementById('jobAddress').innerText = job.address || 'No address provided.';

            const roleBadges = {
                'Admin': 'text-green',
                'DirectEmployee': 'text-blue',
                'SubEmployee': 'text-cyan',
                'Subcontractor': 'text-purple',
                'Manager': 'text-yellow',
                'Accountant': 'text-orange',
                'LabourEmployee': 'text-teal'
            };

            const assignedUsersContainer = document.getElementById('assignedUsersList');
            if (job.assigned_users && job.assigned_users.length > 0) {
                let tableHTML = `
            <div class="table-responsive">
                <table class="table table-sm assigned-users-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Role</th>
                        </tr>
                    </thead>
                    <tbody>
        `;

                job.assigned_users.forEach(assignment => {
                    const name = `${assignment.first_name} ${assignment.last_name}`;
                    const roleClass = roleBadges[assignment.role] || 'text-secondary';
                    tableHTML += `
                <tr>
                    <td>${escapeHTML(name)}</td>
                    <td><span class="badge badge-outline ${roleClass}">${escapeHTML(assignment.role)}</span></td>
                </tr>
            `;
                });

                tableHTML += `
                    </tbody>
                </table>
            </div>
        `;
                assignedUsersContainer.innerHTML = tableHTML;
            } else {
                assignedUsersContainer.innerHTML = '<div class="no-assignments">No employees assigned</div>';
            }

            const safetySheetContainer = document.getElementById('safetySheetLink');
            if (job.safetySheet) {
                const files = job.safetySheet.split(',').filter(f => f.trim() !== '');
                let html = '';
                files.forEach((file, index) => {
                    const safetySheetPath = `../../uploads/safety_sheets/${encodeURIComponent(file.trim())}`;
                    html += `<a href="${safetySheetPath}" target="_blank" class="btn btn-outline-primary btn-sm mb-1">Safety Sheet ${index + 1}</a><br>`;
                });
                safetySheetContainer.innerHTML = html || '<span class="text-secondary">Not provided</span>';
            } else {
                safetySheetContainer.innerHTML = '<span class="text-secondary">Not provided</span>';
            }

            const planContainer = document.getElementById('planLink');
            if (job.plan) {
                const files = job.plan.split(',').filter(f => f.trim() !== '');
                let html = '';
                files.forEach((file, index) => {
                    const planPath = `../../uploads/plans/${encodeURIComponent(file.trim())}`;
                    html += `<a href="${planPath}" target="_blank" class="btn btn-outline-primary btn-sm mb-1">Plan ${index + 1}</a><br>`;
                });
                planContainer.innerHTML = html || '<span class="text-secondary">Not provided</span>';
            } else {
                planContainer.innerHTML = '<span class="text-secondary">Not provided</span>';
            }

            const attachmentContainer = document.getElementById('attachmentLinks');
            const attachments = JSON.parse(job.attachments || '{}');
            const attachmentTypes = Object.keys(attachments);
            if (attachmentTypes.length > 0) {
                attachmentContainer.innerHTML = attachmentTypes.map(type => {
                    const files = attachments[type] || [];
                    const fileLinks = files.map((file, index) => {
                        const filePath = `../../uploads/attachments/${encodeURIComponent(file)}`;
                        return `<a href="${filePath}" target="_blank" class="btn btn-outline-secondary btn-sm mb-1 me-1">Attachment ${index + 1}</a>`;
                    }).join('');
                    return `<strong>${escapeHTML(type)}:</strong><br>${fileLinks}`;
                }).join('<br>');
            } else {
                attachmentContainer.innerHTML = '<span class="text-secondary">Not provided</span>';
            }

            try {
                initializeMapWithLocation(job.latitude, job.longitude, job.title);
            } catch (error) {
                console.error('Error initializing map:', error);
                document.getElementById('map-display').innerHTML = '<div class="d-flex align-items-center justify-content-center h-100 text-secondary bg-light rounded">Error loading map.</div>';
                document.getElementById('location-details').innerHTML = '';
            }

            try {
                initializeDocumentViewer(job.safetySheet, job.plan, job.attachments);
            } catch (error) {
                console.error('Error initializing document viewer:', error);
                document.getElementById('pdf-viewer-section').style.display = 'none';
            }
        }

        function escapeHTML(str) {
            return str.replace(/[&<>"']/g, match => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            })[match]);
        }

        async function loadSafetySheets(jobID) {
            const safetySheetsTableBody = document.getElementById('safetySheetsTableBody');
            safetySheetsTableBody.innerHTML = '<tr><td colspan="4" class="text-center text-secondary">Loading safety sheets...</td></tr>';

            try {
                const response = await fetch('../../operations/safetysheet_operations.php?action=getSafetySheets', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({jobID: jobID, userID: 0})
                });
                if (!response.ok) throw new Error(`Server returned an error: ${response.statusText}`);

                const data = await response.json();
                console.log('Safety Sheets Response:', data);
                if (!data.success) throw new Error(data.error || 'Failed to load safety sheets.');

                renderSafetySheets(data.safetySheets);
            } catch (error) {
                console.error('Error loading safety sheets:', error);
                safetySheetsTableBody.innerHTML = `<tr><td colspan="4" class="text-center text-danger">Error loading safety sheets: ${error.message}</td></tr>`;
            }
        }

        function renderSafetySheets(safetySheets) {
            const safetySheetsTableBody = document.getElementById('safetySheetsTableBody');
            safetySheetsTableBody.innerHTML = '';

            if (!safetySheets || safetySheets.length === 0) {
                safetySheetsTableBody.innerHTML = '<tr><td colspan="4" class="text-center text-secondary">No safety sheets found for this job.</td></tr>';
                return;
            }

            safetySheets.forEach(sheet => {
                const row = document.createElement('tr');
                const uploadDate = new Date(sheet.uploadDate).toLocaleString();
                const filePath = `../../uploads/safetysheets/${encodeURIComponent(sheet.filePath)}`;
                const userName = sheet.userName ? sheet.userName : 'Unknown';

                row.innerHTML = `
            <td>${sheet.fileName}</td>
            <td>${userName}</td>
            <td>${uploadDate}</td>
            <td>
                <a href="${filePath}" target="_blank" class="btn btn-sm btn-outline-primary">View</a>
            </td>
        `;
                safetySheetsTableBody.appendChild(row);
            });
        }

        function initializeCalendar(dates) {
            console.log('Initializing calendar with dates:', dates);
            const calendarEl = document.getElementById('calendar-display');
            const calendarEvents = (Array.isArray(dates) ? dates : []).map(date => ({
                title: 'Scheduled Work Day',
                start: date,
                allDay: true
            }));

            try {
                calendar = new FullCalendar.Calendar(calendarEl, {
                    initialView: 'dayGridMonth',
                    headerToolbar: {
                        left: 'prev,next today',
                        center: 'title',
                        right: 'dayGridMonth,listWeek'
                    },
                    events: calendarEvents,
                    height: '100%',
                    rerenderDelay: 100
                });
                calendar.render();
            } catch (error) {
                console.error('Error rendering calendar:', error);
                calendarEl.innerHTML = '<div class="d-flex align-items-center justify-content-center h-100 text-secondary bg-light rounded">Error loading calendar.</div>';
            }
        }

        function initializeMapWithLocation(lat, lng, title) {
            console.log('Initializing map with lat:', lat, 'lng:', lng, 'title:', title);
            const mapContainer = document.getElementById('map-display');
            const locationDetailsContainer = document.getElementById('location-details');

            if (lat && lng && !isNaN(parseFloat(lat)) && !isNaN(parseFloat(lng))) {
                const latitude = parseFloat(lat);
                const longitude = parseFloat(lng);
                const jobLocation = {lat: latitude, lng: longitude};

                try {
                    map = new google.maps.Map(mapContainer, {
                        center: jobLocation,
                        zoom: 14,
                        mapId: 'JOB_LOCATION_MAP',
                        disableDefaultUI: true,
                        zoomControl: true
                    });

                    new google.maps.marker.AdvancedMarkerElement({
                        map: map,
                        position: jobLocation,
                        title: title || 'Job Location'
                    });

                    locationDetailsContainer.innerHTML = `
                <p class="mb-2"><strong>Coordinates:</strong> <span class="badge bg-secondary-lt">${latitude.toFixed(6)}, ${longitude.toFixed(6)}</span></p>
                <a href="http://google.com/maps?q=${latitude},${longitude}" target="_blank" class="btn btn-sm btn-outline-secondary">Open in Google Maps</a>
            `;
                } catch (error) {
                    console.error('Error creating map:', error);
                    mapContainer.innerHTML = '<div class="d-flex align-items-center justify-content-center h-100 text-secondary bg-light rounded">Error loading map: Invalid API key or network issue.</div>';
                    locationDetailsContainer.innerHTML = '';
                }
            } else {
                console.warn('Invalid or missing coordinates:', {lat, lng});
                mapContainer.innerHTML = '<div class="d-flex align-items-center justify-content-center h-100 text-secondary bg-light rounded">No location data provided.</div>';
                locationDetailsContainer.innerHTML = '';
            }
        }

        function initializeDocumentViewer(safetySheets, plans, attachments) {
            console.log('Initializing document viewer with safetySheets:', safetySheets, 'plans:', plans, 'attachments:', attachments);
            const viewerSection = document.getElementById('pdf-viewer-section');
            const tabsContainer = document.getElementById('documentTabs');
            const tabContentContainer = document.getElementById('documentTabContent');

            const parsedAttachments = JSON.parse(attachments || '{}');

            const documents = [];

            const planFiles = plans ? plans.split(',').filter(f => f.trim() !== '') : [];
            planFiles.forEach((file, index) => {
                documents.push({
                    type: 'Plan',
                    name: `Plan ${index + 1}`,
                    filePath: `../../uploads/plans/${encodeURIComponent(file.trim())}`,
                    downloadName: file.trim()
                });
            });

            const sheetFiles = safetySheets ? safetySheets.split(',').filter(f => f.trim() !== '') : [];
            sheetFiles.forEach((file, index) => {
                documents.push({
                    type: 'Safety Sheet',
                    name: `Safety Sheet ${index + 1}`,
                    filePath: `../../uploads/safety_sheets/${encodeURIComponent(file.trim())}`,
                    downloadName: file.trim()
                });
            });

            Object.keys(parsedAttachments).forEach(type => {
                const files = parsedAttachments[type] || [];
                files.forEach((file, index) => {
                    documents.push({
                        type: 'Attachment',
                        name: `${type} ${index + 1}`,
                        filePath: `../../uploads/attachments/${encodeURIComponent(file.trim())}`,
                        downloadName: file.trim()
                    });
                });
            });

            if (documents.length === 0) {
                console.warn('No documents provided for viewer');
                viewerSection.style.display = 'none';
                return;
            }

            viewerSection.style.display = 'block';
            tabsContainer.innerHTML = '';
            tabContentContainer.innerHTML = '';

            let isFirstTab = true;

            documents.forEach((doc, index) => {
                const tabId = `doc-tab-${index}`;
                const isActive = isFirstTab ? 'active' : '';

                tabsContainer.innerHTML += `
            <li class="nav-item" role="presentation">
                <a class="nav-link ${isActive}" id="${tabId}" data-bs-toggle="tab" href="#${tabId}-pane" role="tab" aria-controls="${tabId}-pane" aria-selected="${isFirstTab}">
                    ${escapeHTML(doc.name)}
                </a>
            </li>`;

                tabContentContainer.innerHTML += `
            <div class="tab-pane ${isActive}" id="${tabId}-pane" role="tabpanel" aria-labelledby="${tabId}">
                <iframe src="${doc.filePath}" style="width: 100%; height: 600px; border: 1px solid #e9ecef;" title="${escapeHTML(doc.name)} Document"></iframe>
                <div class="mt-2">
                    <a href="${doc.filePath}" class="btn btn-outline-secondary btn-sm" download="${escapeHTML(doc.downloadName)}">Download ${doc.type}</a>
                </div>
            </div>`;
                isFirstTab = false;
            });
        }

        <?php if ($config['show_mark_completed']) { ?>
        function updateJobStatus(status) {
            Swal.fire({
                title: 'Are you sure?',
                text: `Do you want to mark this job as '${status}'?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#206bc4',
                cancelButtonColor: '#d63939',
                confirmButtonText: `Yes, set to ${status}!`
            }).then(async (result) => {
                if (result.isConfirmed) {
                    try {
                        const response = await fetch('../../operations/job_operations.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/json'},
                            body: JSON.stringify({action: 'updateStatus', jobID: jobID, status: status})
                        });
                        const data = await response.json();
                        console.log('Update Status Response:', data);
                        if (!data.success) throw new Error(data.error || 'Failed to update status');

                        Swal.fire({
                            title: 'Success!',
                            text: `The job status has been updated to ${status}.`,
                            icon: 'success'
                        }).then(() => location.reload());
                    } catch (error) {
                        console.error('Error updating job status:', error);
                        Swal.fire('Error!', `Could not update job status: ${error.message}`, 'error');
                    }
                }
            });
        }
        <?php } ?>

        async function loadJobExpenses(jobId) {
            const expenseTableBody = document.getElementById('jobExpensesTableBody');
            expenseTableBody.innerHTML = `<tr><td colspan="${showExpenseActions ? 7 : 6}" class="text-center text-secondary">Loading expenses...</td></tr>`;

            try {
                const response = await fetch(`../../operations/job_expense_operations.php?action=get_job_expenses&job_id=${jobId}`);
                if (!response.ok) throw new Error(`Server returned an error: ${response.statusText}`);

                const data = await response.json();
                console.log('Job Expenses Response:', data);
                if (!data.success) throw new Error(data.message || 'Failed to load job expenses.');

                renderJobExpenses(data.expenses);
            } catch (error) {
                console.error('Error loading job expenses:', error);
                expenseTableBody.innerHTML = `<tr><td colspan="${showExpenseActions ? 7 : 6}" class="text-center text-danger">Error loading expenses: ${error.message}</td></tr>`;
            }
        }

        function renderJobExpenses(expenses) {
            const expenseTableBody = document.getElementById('jobExpensesTableBody');
            expenseTableBody.innerHTML = '';

            if (expenses.length === 0) {
                expenseTableBody.innerHTML = `<tr><td colspan="${showExpenseActions ? 7 : 6}" class="text-center text-secondary">No expenses found for this job.</td></tr>`;
                return;
            }

            expenses.forEach(expense => {
                const row = document.createElement('tr');
                const formattedAmount = parseFloat(expense.amount).toFixed(2);
                const expenseDate = formatDateToDDMMYYYY(expense.expense_date);
                const userName = expense.user_name ? expense.user_name : 'N/A';
                const typeLabel = expense.credit_or_debit === 'credit' ? 'Credit' : 'Debit';
                const typeClass = expense.credit_or_debit === 'credit' ? 'bg-green-lt' : 'bg-blue-lt';

                let invoiceLink = 'N/A';
                if (expense.linked_file_path) {
                    const invoiceLinkPath = `../../uploads/job_expenses/${jobID}/${encodeURIComponent(expense.linked_file_path)}`;
                    invoiceLink = `<a href="${invoiceLinkPath}" target="_blank" class="btn btn-sm btn-outline-secondary">View Invoice</a>`;
                }

                let rowHTML = `
<td>${expense.description}</td>
<td><span class="badge ${typeClass}">${typeLabel}</span></td>
<td>$${formattedAmount}</td>
<td>$${(parseFloat(expense.amount) * 0.10).toFixed(2)}</td>
<td>${expenseDate}</td>
<td>${userName}</td>
<td>${invoiceLink}</td>
        `;
                if (showExpenseActions) {
                    rowHTML += `
                <td>
                    <div class="btn-list flex-nowrap">
                        <button class="btn btn-sm btn-outline-primary" onclick="editJobExpense(${expense.job_expense_id}, '${expense.description.replace(/'/g, "\\'")}', ${expense.amount}, '${expense.credit_or_debit}', '${expense.expense_date}', '${expense.linked_file_path ? expense.linked_file_path.replace(/'/g, "\\'") : ''}')" data-bs-toggle="tooltip" data-bs-placement="top" title="Edit Expense">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-edit" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v0H0z" fill="none"/><path d="M7 7h-1a2 2 0 0 0 -2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2 -2v-1" /><path d="M10 10l-1.5 1.5a2.1 2.1 0 0 0 0 3l1.5 1.5l3 -3l1.5 -1.5a2.1 2.1 0 0 0 -3 -3l-1.5 1.5" /><path d="M17 3l4 4" /></svg>
                        </button>
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteJobExpense(${expense.job_expense_id})" data-bs-toggle="tooltip" data-bs-placement="top" title="Delete Expense">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-trash" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v0H0z" fill="none"/><path d="M4 7l16 0" /><path d="M10 11l0 6" /><path d="M14 11l0 6" /><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" /><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3" /></svg>
                        </button>
                    </div>
                </td>
            `;
                }
                row.innerHTML = rowHTML;
                expenseTableBody.appendChild(row);
            });

            const tooltipTriggerList = expenseTableBody.querySelectorAll('[data-bs-toggle="tooltip"]');
            tooltipTriggerList.forEach(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));
        }

        <?php if ($config['show_add_expense']) { ?>
        document.getElementById('addExpenseForm').addEventListener('submit', async function (event) {
            event.preventDefault();
            const form = event.target;
            const formData = new FormData(form);
            const action = formData.get('action');

            const submitButton = document.getElementById('saveExpenseBtn');
            submitButton.disabled = true;
            submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...';

            try {
                const response = await fetch('../../operations/job_expense_operations.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();
                console.log('Expense Form Submission Response:', data);
                if (data.success) {
                    Swal.fire({
                        title: 'Success!',
                        text: data.message,
                        icon: 'success',
                        confirmButtonText: 'Okay'
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire('Error!', data.message, 'error');
                }
            } catch (error) {
                console.error('Error submitting expense form:', error);
                Swal.fire('Error!', `An unexpected error occurred: ${error.message}`, 'error');
            } finally {
                submitButton.disabled = false;
                submitButton.innerHTML = action === 'add_job_expense' ? 'Add Expense' : 'Save Changes';
            }
        });

        function editJobExpense(id, description, amount, creditDebit, date, filePath) {
            const modalTitle = document.getElementById('addExpenseModalTitle');
            const expenseFormAction = document.getElementById('expenseFormAction');
            const jobExpenseIdInput = document.getElementById('jobExpenseIdInput');
            const saveExpenseBtn = document.getElementById('saveExpenseBtn');
            const currentInvoiceFileHint = document.getElementById('currentInvoiceFileHint');
            const expenseInvoiceFile = document.getElementById('expenseInvoiceFile');

            modalTitle.innerText = 'Edit Job Expense';
            expenseFormAction.value = 'update_job_expense';
            jobExpenseIdInput.value = id;
            saveExpenseBtn.innerText = 'Save Changes';

            document.getElementById('expenseDescription').value = description;
            document.getElementById('creditDebit').value = creditDebit || 'debit';
            document.getElementById('expenseAmount').value = amount;
            document.getElementById('expenseDate').value = date;

            expenseInvoiceFile.value = '';
            if (filePath) {
                const fullFileUrl = `../../uploads/job_expenses/${jobID}/${encodeURIComponent(filePath)}`;
                currentInvoiceFileHint.innerHTML = `Current file: <a href="${fullFileUrl}" target="_blank">${filePath}</a><br>Leave blank to keep current, or choose new to replace.`;
            } else {
                currentInvoiceFileHint.innerText = 'No file currently attached.';
            }

            const addExpenseModal = new bootstrap.Modal(document.getElementById('addExpenseModal'));
            addExpenseModal.show();
        }

        document.getElementById('addExpenseModal').addEventListener('hidden.bs.modal', function () {
            const form = document.getElementById('addExpenseForm');
            form.reset();
            document.getElementById('addExpenseModalTitle').innerText = 'Add New Job Expense';
            document.getElementById('expenseFormAction').value = 'add_job_expense';
            document.getElementById('jobExpenseIdInput').value = '';
            document.getElementById('saveExpenseBtn').innerText = 'Add Expense';
            document.getElementById('currentInvoiceFileHint').innerText = '';
            document.getElementById('expenseInvoiceFile').value = '';
            document.getElementById('creditDebit').value = 'debit';
        });

        async function deleteJobExpense(expenseId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d63939',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then(async (result) => {
                if (result.isConfirmed) {
                    try {
                        const response = await fetch('../../operations/job_expense_operations.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/json'},
                            body: JSON.stringify({action: 'delete_job_expense', job_expense_id: expenseId})
                        });

                        const data = await response.json();
                        console.log('Delete Expense Response:', data);
                        if (data.success) {
                            Swal.fire('Deleted!', 'The expense has been deleted.', 'success');
                            loadJobExpenses(jobID);
                        } else {
                            Swal.fire('Error!', data.message, 'error');
                        }
                    } catch (error) {
                        console.error('Error deleting expense:', error);
                        Swal.fire('Error!', `An unexpected error occurred: ${error.message}`, 'error');
                    }
                }
            });
        }
        <?php } ?>
        function formatDateToDDMMYYYY(dateString) {
            if (!dateString) return 'N/A';

            try {
                const date = new Date(dateString);
                if (isNaN(date.getTime())) {
                    return 'N/A';
                }

                const day = String(date.getDate()).padStart(2, '0');
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const year = date.getFullYear();
                return `${day}/${month}/${year}`;
            } catch (error) {
                console.warn(`Invalid date format: ${dateString}`);
                return 'N/A';
            }
        }

        function formatTime(timeString) {
            if (!timeString) return 'No time provided';
            try {
                const [hours, minutes] = timeString.split(':').map(Number);
                if (isNaN(hours) || isNaN(minutes)) return 'Invalid time';
                const period = hours >= 12 ? 'PM' : 'AM';
                const formattedHours = hours % 12 || 12;
                return `${formattedHours}:${minutes.toString().padStart(2, '0')} ${period}`;
            } catch (error) {
                console.warn(`Invalid time format: ${timeString}`);
                return 'Invalid time';
            }
        }

        function showError(message) {
            document.getElementById('pageTitle').innerText = 'Error';
            document.getElementById('loading-placeholder').style.display = 'none';
            const container = document.getElementById('loading-error-container');
            container.innerHTML = `<div class="alert alert-danger" role="alert"><strong>Error:</strong> ${message}</div>`;
            container.style.display = 'block';
        }
    </script>

<?php include 'footer.php' ?>