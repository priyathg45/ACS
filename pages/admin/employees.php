<?php
include 'header.php'; // Includes session and header HTML

// Protect the page, allowing only Admin or Manager roles to view it
if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], ['Admin', 'Manager'])) {
    // You can redirect to a 'not authorized' page or the dashboard
    header('Location: /dashboard/index.php');
    exit;
}
?>

<div class="page-wrapper">
    <div class="page-header d-print-none" aria-label="Page header">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <h2 class="page-title">Active Employees</h2>
                    <div class="text-secondary mt-1" id="employee-count">Loading...</div>
                </div>
                <div class="col-auto ms-auto d-print-none">
                    <div class="d-flex">
                        <input type="search" id="employeeSearchInput" class="form-control" placeholder="Search employees…" />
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
    // Define the base path for avatars, consistent with user.php
    const avatarBasePath = '../../uploads/avatars/'; // Relative path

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
        // Log profile picture for debugging
        if (employee.profile_picture) {
            console.log(`Attempting to load profile picture for ${employee.first_name} ${employee.last_name}: ${avatarBasePath}${escapeHTML(employee.profile_picture)}`);
        } else {
            console.log(`No profile picture for ${employee.first_name} ${employee.last_name}`);
        }

        // Initials for fallback
        const initials = escapeHTML(employee.first_name.charAt(0) + employee.last_name.charAt(0)).toUpperCase();

        // Use profile picture if available, with fallback to initials
        const avatar = employee.profile_picture ?
            `<span class="avatar avatar-xl mb-3 rounded" style="background-image: url(${avatarBasePath}${escapeHTML(employee.profile_picture)})" onerror="console.error('Failed to load image: ${avatarBasePath}${escapeHTML(employee.profile_picture)}');this.style.backgroundImage='none';this.textContent='${initials}';"></span>` :
            `<span class="avatar avatar-xl mb-3 rounded">${initials}</span>`;

        // Status badge (always Active due to backend filter)
        const statusBadge = `<span class="badge bg-green-lt">${escapeHTML(employee.status)}</span>`;

        // Role badge with appropriate styling
        const roleBadgeClass = employee.role === 'DirectEmployee' ? 'text-blue' :
                              employee.role === 'SubEmployee' ? 'text-cyan' : 'text-secondary';
        const roleBadge = `<span class="badge badge-outline ${roleBadgeClass}">${escapeHTML(formatRole(employee.role))}</span>`;

        // The card template
        return `
            <div class="col-md-6 col-lg-3 employee-card"
                 data-name="${escapeHTML(employee.first_name + ' ' + employee.last_name).toLowerCase()}"
                 data-email="${escapeHTML(employee.email).toLowerCase()}">
                <div class="card">
                    <div class="card-body p-4 text-center">
                        ${avatar}
                        <h3 class="m-0 mb-1"><a href="view-user.php?id=${employee.userID}">${escapeHTML(employee.first_name + ' ' + employee.last_name)}</a></h3>
                        <div class="mt-2">${roleBadge}</div>
                        <div class="mt-3">${statusBadge}</div>
                    </div>
                    <div class="d-flex">
                        <a href="mailto:${escapeHTML(employee.email)}" class="card-btn">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon me-2 text-muted" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M3 7a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2v10a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2v-10z"/><path d="M3 7l9 6l9 -6"/></svg>
                            Email
                        </a>
                        <a href="viewuser.php?id=${employee.userID}" class="card-btn">View Profile</a>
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
            const response = await fetch('../../operations/user_operations.php?action=get_all_Employees');
            if (!response.ok) {
                throw new Error(`HTTP error! Status: ${response.status}`);
            }
            const data = await response.json();

            // Log the entire response for debugging
            console.log('API Response:', data);

            listContainer.innerHTML = '';

            if (data.success && data.users && data.users.length > 0) {
                countElement.textContent = `${data.users.length} active employees found`;
                data.users.forEach(employee => {
                    listContainer.innerHTML += createEmployeeCard(employee);
                });
            } else {
                countElement.textContent = '0 employees found';
                listContainer.innerHTML = `
                    <div class="col-12">
                        <div class="card card-body">
                            <p class="text-center text-muted">No active employees found in the system.</p>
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

<?php include '../components/footer.php'; ?>