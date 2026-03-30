<?php
include 'header.php';

// Get parameters: employee type and subcontractor ID (if applicable)
$employeeType = isset($employeeType) ? $employeeType : 'DirectEmployee';
$subcontractorID = isset($subcontractorID) ? $subcontractorID : null;
$assignedCompanyId = isset($assignedCompanyId) ? $assignedCompanyId : null;
$assignedEmployeeType = isset($assignedEmployeeType) ? $assignedEmployeeType : null;
// Define role-specific configurations
$roleConfig = [
    'DirectEmployee' => [
        'allowed_roles' => ['Admin', 'Manager'],
        'page_title' => 'Direct Employees',
        'api_endpoint' => '../../operations/user_operations.php?action=get_direct_employees',
        'role_badge_class' => 'text-blue',
        'search_placeholder' => 'Search direct employees…',
        'no_data_message' => 'No direct employees found in the system.',
        'view_page' => 'viewuser.php',
    ],
    'SubEmployee' => [
        'allowed_roles' => ['Subcontractor'],
        'page_title' => 'My Employees',
        'api_endpoint' => '../../operations/subcontractor_operations.php?action=getEmployees&subcontractorID=' . urlencode((string)$subcontractorID),
        'role_badge_class' => 'text-cyan',
        'search_placeholder' => 'Search sub employees…',
        'no_data_message' => 'No sub employees found for your company.',
        'view_page' => 'viewuser.php',
    ],
    'AssignedEmployee' => [
        'allowed_roles' => ['Admin', 'Manager'],
        'page_title' => ($assignedEmployeeType === 'LabourEmployee' ? 'Assigned Labour Employees' : 'Assigned Sub Employees'),
        'api_endpoint' => '../../operations/companies_operations.php?action=get_assigned_employees&company_id=' . urlencode((string)$assignedCompanyId) . '&type=' . urlencode((string)$assignedEmployeeType),
        'role_badge_class' => ($assignedEmployeeType === 'LabourEmployee' ? 'text-green' : 'text-cyan'),
        'search_placeholder' => ($assignedEmployeeType === 'LabourEmployee' ? 'Search assigned labour employees…' : 'Search assigned sub employees…'),
        'no_data_message' => ($assignedEmployeeType === 'LabourEmployee' ? 'No labour employees assigned to this company.' : 'No sub employees assigned to this company.'),
        'view_page' => 'viewuser.php',
    ]
];

// Get configuration for the employee type
$config = isset($roleConfig[$employeeType]) ? $roleConfig[$employeeType] : null;

// If configuration is invalid, display an error (no redirect here)
if (!$config) {
    echo '<div class="alert alert-danger">Invalid employee type configuration.</div>';
    include 'footer.php';
    exit;
}
?>

<div class="page-wrapper">
    <div class="page-header d-print-none" aria-label="Page header">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <h2 class="page-title"><?php echo htmlspecialchars($config['page_title']); ?></h2>
                    <div class="text-secondary mt-1" id="employee-count">Loading...</div>
                </div>
                <div class="col-auto ms-auto d-print-none">
                    <div class="d-flex">
                        <input type="search" id="employeeSearchInput" class="form-control" placeholder="<?php echo htmlspecialchars($config['search_placeholder']); ?>" />
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="page-body">
        <div class="container-xl">
            <div id="employees-list-container" class="row row-cards">
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const listContainer = document.getElementById('employees-list-container');
    const countElement = document.getElementById('employee-count');
    const searchInput = document.getElementById('employeeSearchInput');
    const avatarBasePath = '../../uploads/avatars/';
    const apiEndpoint = '<?php echo $config['api_endpoint']; ?>';
    const viewPage = '<?php echo $config['view_page']; ?>';
    const noDataMessage = '<?php echo $config['no_data_message']; ?>';
    const roleBadgeClass = '<?php echo $config['role_badge_class']; ?>';

    /**
     * Safely escapes HTML to prevent Cross-Site Scripting (XSS).
     * @param {string} str The string to escape.
     * @returns {string} The escaped string.
     */
    function escapeHTML(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    /**
     * Formats the role for display (e.g., DirectEmployee -> Direct Employee).
     * @param {string} role The raw role string.
     * @returns {string} The formatted role.
     */
    function formatRole(role) {
        if (role === 'DirectEmployee') return 'Direct Employee';
        if (role === 'SubEmployee') return 'Sub Employee';
        return role;
    }

    /**
     * Creates the HTML markup for a single employee card.
     * @param {object} employee The employee data object from the API.
     * @returns {string} HTML string for one card.
     */
    function createEmployeeCard(employee) {
        if (employee.profile_picture) {
            console.log(`Attempting to load profile picture for ${employee.first_name} ${employee.last_name}: ${avatarBasePath}${escapeHTML(employee.profile_picture)}`);
        } else {
            console.log(`No profile picture for ${employee.first_name} ${employee.last_name}`);
        }

        const initials = escapeHTML(employee.first_name.charAt(0) + employee.last_name.charAt(0)).toUpperCase();
        const avatar = employee.profile_picture ?
            `<span class="avatar avatar-xl mb-3 rounded" style="background-image: url(${avatarBasePath}${escapeHTML(employee.profile_picture)})" onerror="console.error('Failed to load image: ${avatarBasePath}${escapeHTML(employee.profile_picture)}');this.style.backgroundImage='none';this.textContent='${initials}';"></span>` :
            `<span class="avatar avatar-xl mb-3 rounded">${initials}</span>`;

        const statusBadge = `<span class="badge bg-green-lt">${escapeHTML(employee.status)}</span>`;
        const roleBadge = `<span class="badge badge-outline ${roleBadgeClass}">${escapeHTML(formatRole(employee.role))}</span>`;

        return `
            <div class="col-md-6 col-lg-3 employee-card"
                 data-name="${escapeHTML(employee.first_name + ' ' + employee.last_name).toLowerCase()}"
                 data-email="${escapeHTML(employee.email).toLowerCase()}">
                <div class="card">
                    <div class="card-body p-4 text-center">
                        ${avatar}
                        <h3 class="m-0 mb-1"><a href="${viewPage}?id=${employee.userID}">${escapeHTML(employee.first_name + ' ' + employee.last_name)}</a></h3>
                        <div class="mt-2">${roleBadge}</div>
                        <div class="mt-3">${statusBadge}</div>
                    </div>
                    <div class="d-flex">
                        <a href="mailto:${escapeHTML(employee.email)}" class="card-btn">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon me-2 text-muted" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M3 7a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2v10a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2v-10z"/><path d="M3 7l9 6l9 -6"/></svg>
                            Email
                        </a>
                        <a href="${viewPage}?id=${employee.userID}" class="card-btn">View Profile</a>
                    </div>
                </div>
            </div>
        `;
    }

    /**
     * Fetches and renders the employee data.
     */
    async function loadEmployees() {
        listContainer.innerHTML = `
            <div class="col-12 text-center p-5">
                <div class="spinner-border" role="status"></div>
                <p class="mt-2 text-muted">Loading Employees...</p>
            </div>`;

        try {
            const response = await fetch(apiEndpoint);
            if (!response.ok) {
                throw new Error(`HTTP error! Status: ${response.status}`);
            }
            const data = await response.json();

            console.log('API Response:', data);

            listContainer.innerHTML = '';

            if (data.success && Array.isArray(data.users) && data.users.length > 0) {
                countElement.textContent = `${data.users.length} employees found`;
                data.users.forEach(employee => {
                    listContainer.innerHTML += createEmployeeCard(employee);
                });
            } else if (Array.isArray(data) && data.length > 0) {
                // Handle SubEmployee case where response is directly an array
                countElement.textContent = `${data.length} employees found`;
                data.forEach(employee => {
                    listContainer.innerHTML += createEmployeeCard(employee);
                });
            } else {
                countElement.textContent = '0 employees found';
                listContainer.innerHTML = `
                    <div class="col-12">
                        <div class="card card-body">
                            <p class="text-center text-muted">${noDataMessage}</p>
                        </div>
                    </div>`;
            }
        } catch (error) {
            console.error('Failed to load employees:', error);
            listContainer.innerHTML = `<div class="col-12"><div class="alert alert-danger">Could not load employee data. Please try again later.</div></div>`;
            countElement.textContent = 'Data could not be loaded';
        }
    }

    // Search/filter functionality
    searchInput.addEventListener('input', () => {
        const filter = searchInput.value.toLowerCase();
        document.querySelectorAll('.employee-card').forEach(card => {
            const name = card.dataset.name || '';
            const email = card.dataset.email || '';
            if (name.includes(filter) || email.includes(filter)) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
    });

    // Initial load of employee data
    loadEmployees();
});
</script>

<?php include 'footer.php'; ?>