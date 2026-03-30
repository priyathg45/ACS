<?php include 'header.php'; ?>
<?php
// Robust .env reader
function tss_env_get(string $key): ?string {
    $val = getenv($key);
    if ($val === false && isset($_ENV[$key])) {
        $val = $_ENV[$key];
    }
    if ($val === false || $val === null || $val === '') {
        static $envCache = null;
        if ($envCache === null) {
            $envCache = [];
            $envPath = realpath(__DIR__ . '/../../.env'); // pages/admin/../../ => repo root
            if ($envPath && is_readable($envPath)) {
                $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                foreach ($lines as $line) {
                    if (str_starts_with(trim($line), '#')) continue;
                    $pos = strpos($line, '=');
                    if ($pos === false) continue;
                    $k = trim(substr($line, 0, $pos));
                    $v = trim(substr($line, $pos + 1));
                    $v = trim($v, "\"'");
                    $envCache[$k] = $v;
                }
            }
        }
        if (isset($envCache[$key])) {
            $val = $envCache[$key];
        }
    }
    if ($val === false) $val = null;
    if ($val !== null) {
        $val = trim($val);
        $val = trim($val, "\"'");
    }
    return $val !== '' ? $val : null;
}

function tss_get_super_admins(): array {
    // Hard-coded Owner names: do not read from .env anymore
    return ['andrew', 'other'];
}

function isDebugModeEnabled(): bool {
    $debugMode = tss_env_get('DEBUG_MODE');
    return strtolower(trim($debugMode ?? '')) === 'true';
}

$superAdminsFromEnv = tss_get_super_admins();
$debugModeEnabled = isDebugModeEnabled();
?>
    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">User List</h3>
                    <div class="btn-list">
                        <a href="#" class="btn btn-primary d-none d-sm-inline-block" data-bs-toggle="modal"
                           data-bs-target="#addUserModal">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24"
                                 viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"
                                 stroke-linecap="round" stroke-linejoin="round">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                <path d="M12 5l0 14"/>
                                <path d="M5 12l14 0"/>
                            </svg>
                            Add user
                        </a>
                        <a href="#" class="btn btn-primary d-sm-none btn-icon" data-bs-toggle="modal"
                           data-bs-target="#addUserModal" aria-label="Add user">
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
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <div class="text-secondary d-flex align-items-center">
                            <span class="me-2">Show</span>
                            <div class="mx-2 d-inline-block">
                                <select id="entriesPerPage" class="form-control form-control-sm"
                                        aria-label="Entries per page">
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15" selected>15</option>
                                </select>
                            </div>
                            <span>entries</span>
                        </div>

                        <div class="text-secondary d-flex align-items-center">
                            <span class="me-2">Role:</span>
                            <select id="roleFilter" class="form-control form-control-sm" aria-label="Filter by role">
                                <option value="">All Roles</option>
                                <option value="Admin">Admin</option>
                                <option value="DirectEmployee">Direct Employee</option>
                                <option value="SubEmployee">Sub Employee</option>
                                <option value="Subcontractor">Subcontractor</option>
                                <option value="Accountant">Accountant</option>
                                <option value="LabourEmployee">Labour Employee</option>
                            </select>
                        </div>

                        <div class="text-secondary d-flex align-items-center">
                            <span class="me-2">Status:</span>
                            <select id="statusFilter" class="form-control form-control-sm" aria-label="Filter by status">
                                <option value="">All Statuses</option>
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>

                        <div class="ms-auto text-secondary d-flex align-items-center">
                            <span>Search:</span>
                            <div class="ms-2 d-inline-block d-flex align-items-center">
                                <input type="text" id="searchInput" class="form-control form-control-sm"
                                       aria-label="Search users">
                                <a href="./users.php" class="btn btn-sm btn-ghost-secondary ms-1" title="Clear search">
                                    Clear
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover table-responsive" id="usersTable">
                            <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Owner</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                            </thead>
                            <tbody id="usersTableBody">
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer d-flex justify-content-between align-items-center">
                        <div class="text-muted" id="paginationInfo">
                        </div>
                        <div class="pagination m-0 ms-auto" id="paginationControls">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal modal-blur fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel"
         aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addUserModalLabel">Add User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="addUserForm" enctype="multipart/form-data">
                        <div class="row">
                            <!-- Left side: fields -->
                            <div class="col-lg-6">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">First Name</label>
                                        <input type="text" class="form-control" id="first_name" name="first_name" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Last Name</label>
                                        <input type="text" class="form-control" id="last_name" name="last_name" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" id="email" name="email" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Phone</label>
                                        <input type="tel" class="form-control" id="phone" name="phone" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Role</label>
                                        <select class="form-select" id="role" name="role" required>
                                            <option value="" disabled selected>Select a role</option>
                                            <option value="Admin">Admin</option>
                                            <option value="DirectEmployee">Direct Employee</option>
                                            <option value="SubEmployee">Sub Employee</option>
                                            <option value="Subcontractor">Subcontractor</option>
                                            <option value="Accountant">Accountant</option>
                                            <option value="LabourEmployee">Labour Employee</option>
                                        </select>
                                    </div>
                                    <input type="hidden" id="status" name="status" value="Active">
                                    <div class="col-md-6">
                                        <label class="form-label">Profile Picture</label>
                                        <input type="file" class="form-control" id="profile_picture" name="profile_picture" accept="image/*">
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Password</label>
                                        <input type="password" class="form-control" id="password" name="password" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Confirm Password</label>
                                        <input type="password" class="form-control" id="confirmPassword" name="confirmPassword" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-12">
                                        <label class="form-label">Owner</label>
                                        <select class="form-select" id="super_admin" name="super_admin">
                                            <option value="">None</option>
                                            <?php foreach ($superAdminsFromEnv as $sa): ?>
                                                <option value="<?php echo htmlspecialchars($sa); ?>"><?php echo htmlspecialchars($sa); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-text">Select a Owner to associate with this user.</div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-12">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="vehicle_compliance" name="vehicle_compliance" value="1">
                                            <label class="form-check-label" for="vehicle_compliance">
                                                <strong>Vehicle Compliance</strong>
                                                <div class="text-muted small">This user will be able to upload vehicle compliance documents and receive related notifications</div>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right side: Required Certificates only -->
                            <div class="col-lg-6">
                                <div class="row mb-3">
                                    <div class="col-12">
                                        <label class="form-label"><strong>Required Certificates</strong></label>
                                        <div class="text-muted small mb-2">Select which certificates are required for this user</div>
                                        <div id="requiredCertificatesChecklist" class="border rounded p-3" style="max-height: 300px; overflow-y: auto;">
                                            <!-- Required certificates will be loaded here via JavaScript -->
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div> <!-- /.row -->
                    </form>
                </div>
                <div class="modal-footer d-flex justify-content-end mt-3">
                    <button type="button" class="btn btn-link link-secondary me-auto" data-bs-dismiss="modal">Close
                    </button>
                    <button type="submit" class="btn btn-primary" form="addUserForm">Add User</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal modal-blur fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel"
         aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editUserModalLabel">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editUserForm" enctype="multipart/form-data">
                        <input type="hidden" id="editUserId" name="user_id">
                        <div class="row">
                            <!-- Left side: fields -->
                            <div class="col-lg-6">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">First Name</label>
                                        <input type="text" class="form-control" id="editFirstName" name="first_name" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Last Name</label>
                                        <input type="text" class="form-control" id="editLastName" name="last_name" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" id="editEmail" name="email" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Phone</label>
                                        <input type="tel" class="form-control" id="editPhone" name="phone" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Role</label>
                                        <select class="form-select" id="editRole" name="role" required>
                                            <option value="Admin">Admin</option>
                                            <option value="DirectEmployee">Direct Employee</option>
                                            <option value="SubEmployee">Sub Employee</option>
                                            <option value="Subcontractor">Subcontractor</option>
                                            <option value="Accountant">Accountant</option>
                                            <option value="LabourEmployee">Labour Employee</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Status</label>
                                        <select class="form-select" id="editStatus" name="status" required>
                                            <option value="Active">Active</option>
                                            <option value="Inactive">Inactive</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Profile Picture</label>
                                        <input type="file" class="form-control" id="editProfilePicture" name="profile_picture" accept="image/*">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Owner</label>
                                        <select class="form-select" id="editSuperAdmin" name="super_admin">
                                            <option value="">None</option>
                                            <?php foreach ($superAdminsFromEnv as $sa): ?>
                                                <option value="<?php echo htmlspecialchars($sa); ?>"><?php echo htmlspecialchars($sa); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-12">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="editVehicleCompliance" name="vehicle_compliance" value="1">
                                            <label class="form-check-label" for="editVehicleCompliance">
                                                <strong>Vehicle Compliance</strong>
                                                <div class="text-muted small">This user will be able to upload vehicle compliance documents and receive related notifications</div>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right side: Required Certificates only -->
                            <div class="col-lg-6">
                                <div class="row mb-3">
                                    <div class="col-12">
                                        <label class="form-label"><strong>Required Certificates</strong></label>
                                        <div class="text-muted small mb-2">Select which certificates are required for this user</div>
                                        <div id="editRequiredCertificatesChecklist" class="border rounded p-3" style="max-height: 300px; overflow-y: auto;">
                                            <!-- Required certificates will be loaded here via JavaScript -->
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div> <!-- /.row -->
                    </form>
                </div>
                <div class="modal-footer d-flex justify-content-end mt-3">
                    <button type="button" class="btn btn-link link-secondary me-auto" data-bs-dismiss="modal">Close
                    </button>
                    <button type="submit" class="btn btn-primary" form="editUserForm">Update</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal modal-blur fade" id="adminResetPasswordModal" tabindex="-1" aria-labelledby="adminResetPasswordModalLabel"
         aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <form id="adminResetPasswordForm">
                    <div class="modal-header">
                        <h5 class="modal-title" id="adminResetPasswordModalLabel">Reset User Password</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="adminResetUserId" name="user_id" value="">
                        <div class="mb-3">
                            <label class="form-label" for="adminNewPassword">New Password</label>
                            <div class="input-group">
                                <input type="password" id="adminNewPassword" name="newPassword" class="form-control" placeholder="Enter new password" required>
                                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="adminNewPassword" aria-label="Toggle password visibility">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="18" height="18" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                        <path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>
                                        <path d="M12 9a3 3 0 1 0 0 6a3 3 0 0 0 0 -6"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="adminConfirmPassword">Confirm New Password</label>
                            <div class="input-group">
                                <input type="password" id="adminConfirmPassword" name="confirmPassword" class="form-control" placeholder="Confirm new password" required>
                                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="adminConfirmPassword" aria-label="Toggle password visibility">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="18" height="18" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                        <path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>
                                        <path d="M12 9a3 3 0 1 0 0 6a3 3 0 0 0 0 -6"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div class="form-text">Enter a new password for the user.</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Reset Password</button>
                    </div>
                </form>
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

        // Load required certificates into checklist
        async function loadRequiredCertificates(containerId, selectedCertificates = []) {
            try {
                const response = await fetch('../../operations/required_certificate_operations.php?action=get_all_required_certificates');
                const data = await response.json();

                if (data.success) {
                    const container = document.getElementById(containerId);
                    container.innerHTML = '';

                    data.data.forEach(cert => {
                        const isChecked = selectedCertificates.includes(cert.requiredCertificateID.toString());
                        const checkboxHtml = `
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox"
                                       id="${containerId}_cert_${cert.requiredCertificateID}"
                                       name="required_certificates[]"
                                       value="${cert.requiredCertificateID}"
                                       ${isChecked ? 'checked' : ''}>
                                <label class="form-check-label" for="${containerId}_cert_${cert.requiredCertificateID}">${cert.name}</label>
                            </div>`;
                        container.insertAdjacentHTML('beforeend', checkboxHtml);
                    });
                } else {
                    console.error('Failed to load required certificates:', data.message);
                }
            } catch (error) {
                console.error('Error loading required certificates:', error);
            }
        }

        // Get user's required certificates
        async function getUserRequiredCertificates(userId) {
            try {
                const response = await fetch(`../../operations/required_certificate_operations.php?action=get_user_required_certificates&userID=${userId}`);
                const data = await response.json();

                if (data.success) {
                    return data.data.map(cert => cert.requiredCertificateID.toString());
                }
            } catch (error) {
                console.error('Error getting user required certificates:', error);
            }
            return [];
        }

        async function fetchUsers(page = 1, perPage = 15, search = '', role = '', status = '') {
            try {
                const response = await fetch(`../../operations/user_operations.php?action=get_paginated_users&page=${page}&per_page=${perPage}&search=${encodeURIComponent(search)}&role=${encodeURIComponent(role)}&status=${encodeURIComponent(status)}`);
                const data = await response.json();

                if (data.success) {
                    renderUsers(data.users, data.totalUsers, page, perPage, search, role, status);
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Failed to load users',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Network Error',
                    text: 'Could not connect to the server.',
                    timer: 1500,
                    showConfirmButton: false
                });
            }
        }

        function renderUsers(users, totalUsers, page, perPage, search, role, status) {
            const tbody = document.getElementById('usersTableBody');
            const isAdmin = <?php echo isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Admin' ? 'true' : 'false'; ?>;
            const debugMode = <?php echo $debugModeEnabled ? 'true' : 'false'; ?>;
            tbody.innerHTML = '';

            users.forEach(user => {
                const fullName = `${user.first_name} ${user.last_name}`;
                const avatar = user.profile_picture ? `../../uploads/avatars/${user.profile_picture}` : '';
                const roleClass = {
                    'Admin': 'text-green',
                    'DirectEmployee': 'text-blue',
                    'SubEmployee': 'text-cyan',
                    'Subcontractor': 'text-purple',
                    'Manager': 'text-yellow',
                    'Accountant': 'text-orange',
                    'LabourEmployee': 'text-teal'
                }[user.role] || 'text-secondary';
                const statusClass = user.status === 'Active' ? 'bg-green-lt' : 'bg-red-lt';
                const superAdmin = user.super_admin ? user.super_admin : '-';

                const row = `
                <tr data-user-id="${user.userID}">
                    <td data-label="Name">
                        <div class="d-flex py-1 align-items-center">
                            ${avatar ? `<span class="avatar avatar-sm me-2" style="background-image: url(${avatar})"></span>` : `<span class="avatar avatar-sm me-2">${fullName.substring(0, 2)}</span>`}
                            <div class="font-weight-medium">${fullName}</div>
                        </div>
                    </td>
                    <td data-label="Email">
                        <a href="mailto:${user.email}" class="text-reset">${user.email}</a>
                    </td>
                    <td data-label="Role" class="role-column">
                        <span class="badge badge-outline ${roleClass}">${user.role}</span>
                    </td>
                    <td data-label="Super Admin" class="super-admin-column">
                        ${superAdmin}
                    </td>
                    <td data-label="Status" class="status-column">
                        <span class="badge ${statusClass}">${user.status}</span>
                    </td>
                    <td>
                        <div class="btn-list flex-nowrap">
                            ${isAdmin ? `
                                <a href="#" class="btn edit-profile" data-bs-toggle="modal" data-bs-target="#editUserModal" data-user-id="${user.userID}">
                                    <svg class="icon icon-tabler icon-tabler-pencil me-1" width="16" height="16" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                        <path d="M4 20h4l10.5 -10.5a2.828 2.828 0 0 0 -4 -4l-10.5 10.5v4"/>
                                        <path d="M13.5 6.5l4 4"/>
                                    </svg>
                                    Edit Profile
                                </a>
                                <div class="dropdown">
                                    <button class="btn dropdown-toggle" data-bs-toggle="dropdown">
                                        <svg class="icon icon-tabler icon-tabler-settings me-1" width="16" height="16" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                            <path d="M10.325 4.317c.426 -1.756 2.924 -1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543 -.94 3.31 .826 2.37 2.37a1.724 1.724 0  0 0 1.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 0 0 -1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 0 0 -2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 0 0 -2.573-1.066c-1.543 .94-3.31-.826-2.37-2.37a1.724 1.724 0 0 0 -1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 0 0 1.066-2.573c-.94-1.543.826-3.31 2.37-2.37c.98.596 2.24.28 2.572-1.065z"/>
                                            <path d="M9 12a3 3 0 1 0 6 0a3 3 0 0 0 -6 0"/>
                                        </svg>
                                        Actions
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        <a class="dropdown-item toggle-status" href="#" data-user-id="${user.userID}" data-status="${user.status === 'Active' ? 'Inactive' : 'Active'}">
                                            ${user.status === 'Active' ? 'Deactivate' : 'Activate'}
                                        </a>
                                        <a class="dropdown-item btn-reset-password" href="#" data-userid="${user.userID}">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-key me-1" width="16" height="16" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                                <path d="M14 10a4 4 0 1 0 -4 4"/>
                                                <path d="M20 14v1a1 1 0 0 1 -1 1h-2v2h-2v-2h-2"/>
                                            </svg>
                                            Reset Password
                                        </a>
                                        ${debugMode && user.status === 'Active' ? `
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item btn-login-as" href="#" data-user-id="${user.userID}" data-user-role="${user.role}">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-login me-1" width="16" height="16" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                                <path d="M15 8v-2a2 2 0 0 0 -2 -2h-7a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h7a2 2 0 0 0 2 -2v-2"/>
                                                <path d="M21 12h-13l3 -3"/>
                                                <path d="M11 15l-3 -3"/>
                                            </svg>
                                            Login As (Debug)
                                        </a>
                                        ` : ''}
                                    </div>
                                </div>
                            ` : `
                                <a href="#" class="btn disabled" aria-disabled="true">
                                    <svg class="icon icon-tabler icon-tabler-pencil me-1" width="16" height="16" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                        <path d="M4 20h4l10.5 -10.5a2.828 2.828 0 0 0 -4 -4l-10.5 10.5v4"/>
                                        <path d="M13.5 6.5l4 4"/>
                                    </svg>
                                    Edit Profile
                                </a>
                            `}
                        </div>
                    </td>
                </tr>`;
                tbody.innerHTML += row;
            });

            // Update pagination info
            const offset = (page - 1) * perPage;
            document.getElementById('paginationInfo').innerHTML = `
            Showing ${Math.min(offset + 1, totalUsers)} to ${Math.min(offset + perPage, totalUsers)} of ${totalUsers} entries
        `;

            // Generate pagination controls
            const totalPages = Math.ceil(totalUsers / perPage);
            let paginationHtml = `
            <ul class="pagination">
                <li class="page-item ${page <= 1 ? 'disabled' : ''}">
                    <a class="page-link" href="?page=${page - 1}&per_page=${perPage}&search=${encodeURIComponent(search)}&role=${encodeURIComponent(role)}&status=${encodeURIComponent(status)}" tabindex="-1">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                            <path d="M15 6l-6 6l6 6"/>
                        </svg>
                        prev
                    </a>
                </li>
        `;
            for (let i = 1; i <= totalPages; i++) {
                paginationHtml += `
                <li class="page-item ${i === page ? 'active' : ''}">
                    <a class="page-link" href="?page=${i}&per_page=${perPage}&search=${encodeURIComponent(search)}&role=${encodeURIComponent(role)}&status=${encodeURIComponent(status)}">${i}</a>
                </li>
            `;
            }
            paginationHtml += `
                <li class="page-item ${page >= totalPages ? 'disabled' : ''}">
                    <a class="page-link" href="?page=${page + 1}&per_page=${perPage}&search=${encodeURIComponent(search)}&role=${encodeURIComponent(role)}&status=${encodeURIComponent(status)}">
                        next
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                            <path d="M9 6l6 6l-6 6"/>
                        </svg>
                    </a>
                </li>
            </ul>
        `;
            document.getElementById('paginationControls').innerHTML = paginationHtml;
        }

        async function updateTable() {
            const search = document.getElementById('searchInput').value;
            const perPage = parseInt(document.getElementById('entriesPerPage').value);
            const role = document.getElementById('roleFilter').value;
            const status = document.getElementById('statusFilter').value;
            const page = parseInt(new URLSearchParams(window.location.search).get('page')) || 1;
            await fetchUsers(page, perPage, search, role, status);
        }

        const debouncedUpdateTable = debounce(updateTable, 300);

        document.addEventListener('click', async function (e) {
            if (e.target.closest('.toggle-status')) {
                e.preventDefault();
                const link = e.target.closest('.toggle-status');
                const userID = link.getAttribute('data-user-id');
                const newStatus = link.getAttribute('data-status');

                try {
                    const response = await fetch('../../operations/user_operations.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: `action=toggle_status&user_id=${encodeURIComponent(userID)}&status=${encodeURIComponent(newStatus)}`
                    });

                    const data = await response.json();
                    if (data.success) {
                        const row = document.querySelector(`tr[data-user-id="${userID}"]`);
                        if (row) {
                            const statusBadge = row.querySelector('.status-column .badge');
                            if (statusBadge) {
                                statusBadge.textContent = newStatus;
                                statusBadge.className = `badge ${newStatus === 'Active' ? 'bg-green-lt' : 'bg-red-lt'}`;
                            }
                            const dropdownMenu = row.querySelector('.dropdown-menu');
                            if (dropdownMenu) {
                                const toggleLink = dropdownMenu.querySelector('.toggle-status');
                                if (toggleLink) {
                                    toggleLink.textContent = newStatus === 'Active' ? 'Deactivate' : 'Activate';
                                    toggleLink.setAttribute('data-status', newStatus === 'Active' ? 'Inactive' : 'Active');
                                }
                            }
                        }
                        Swal.fire({
                            icon: 'success',
                            title: 'Status Updated!',
                            text: `User is now ${newStatus}`,
                            timer: 1500,
                            showConfirmButton: false
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Failed to update status',
                        });
                    }
                } catch (error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Network Error',
                        text: 'Could not connect to the server.',
                    });
                }
            }
        });

        document.getElementById('addUserForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;

            if (password !== confirmPassword) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Passwords do not match!',
                    timer: 1500,
                    showConfirmButton: false
                });
                return;
            }

            const formData = new FormData(this);
            formData.append('action', 'add_user');
            // Ensure unchecked checkboxes send '0'
            if (!document.getElementById('vehicle_compliance').checked) {
                formData.append('vehicle_compliance', '0');
            }

            try {
                const response = await fetch('../../operations/user_operations.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();
                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: 'User added successfully!',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        document.getElementById('addUserForm').reset();
                        bootstrap.Modal.getInstance(document.getElementById('addUserModal')).hide();
                        updateTable();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: result.message || 'Failed to add user. Please try again.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An error occurred. Please try again later.',
                    timer: 1500,
                    showConfirmButton: false
                });
            }
        });

        document.getElementById('editUserForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'update_user');
            // Ensure unchecked checkboxes send '0'
            if (!document.getElementById('editVehicleCompliance').checked) {
                formData.append('vehicle_compliance', '0');
            }

            try {
                const response = await fetch('../../operations/user_operations.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: 'User updated successfully!',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        bootstrap.Modal.getInstance(document.getElementById('editUserModal')).hide();
                        updateTable();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: result.message || 'Failed to update user. Please try again.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An error occurred. Please try again later.',
                    timer: 1500,
                    showConfirmButton: false
                });
            }
        });

        document.addEventListener('click', function (e) {
            if (e.target.closest('.edit-profile')) {
                e.preventDefault();
                const link = e.target.closest('.edit-profile');
                const userID = link.getAttribute('data-user-id');
                fetch(`../../operations/user_operations.php?action=get_user&id=${encodeURIComponent(userID)}`, {
                    method: 'GET'
                })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`HTTP error! Status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(async data => {
                        if (data.success) {
                            document.getElementById('editUserId').value = data.user.userID;
                            document.getElementById('editFirstName').value = data.user.first_name;
                            document.getElementById('editLastName').value = data.user.last_name;
                            document.getElementById('editEmail').value = data.user.email;
                            document.getElementById('editPhone').value = data.user.phone;
                            document.getElementById('editRole').value = data.user.role;
                            document.getElementById('editStatus').value = data.user.status;
                            document.getElementById('editVehicleCompliance').checked = data.user.vehicle_compliance == 1;

                            // Set Owner in edit dropdown
                            const editSuperAdminEl = document.getElementById('editSuperAdmin');
                            if (editSuperAdminEl) {
                                const value = data.user.super_admin || '';
                                // Only allow selecting from the predefined list (andrew, other).
                                // Match case-insensitively and default to empty ('None') if not allowed.
                                const allowed = Array.from(editSuperAdminEl.options).map(o => o.value.toLowerCase());
                                const normalized = String(value).toLowerCase().trim();
                                if (normalized && allowed.includes(normalized)) {
                                    editSuperAdminEl.value = normalized;
                                } else {
                                    // Ensure dropdown stays limited to the hard-coded options only
                                    editSuperAdminEl.value = '';
                                }
                            }

                            // Load required certificates for this user
                            const userRequiredCerts = await getUserRequiredCertificates(data.user.userID);
                            await loadRequiredCertificates('editRequiredCertificatesChecklist', userRequiredCerts);
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message || 'Failed to load user data',
                                timer: 1500,
                                showConfirmButton: false
                            });
                        }
                    })
                    .catch(error => {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An error occurred while loading user data: ' + error.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                    });
            }
        });

        // Admin Reset Password - open modal when clicking reset buttons
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-reset-password');
            if (btn) {
                e.preventDefault();
                const userId = btn.getAttribute('data-userid');

                const modalEl = document.getElementById('adminResetPasswordModal');
                const bsModal = new bootstrap.Modal(modalEl);
                document.getElementById('adminResetUserId').value = userId;
                document.getElementById('adminNewPassword').value = '';
                document.getElementById('adminConfirmPassword').value = '';
                // reset toggle icons to default state (hide passwords)
                document.querySelectorAll('.toggle-password').forEach(btn => {
                    const targetId = btn.getAttribute('data-target');
                    const input = document.getElementById(targetId);
                    if (input) input.type = 'password';
                });
                bsModal.show();
            }
        });

        // Debug Login As - handle clicking "Login As" button
        document.addEventListener('click', async function (e) {
            const btn = e.target.closest('.btn-login-as');
            if (btn) {
                e.preventDefault();
                const userId = btn.getAttribute('data-user-id');
                const userRole = btn.getAttribute('data-user-role');

                // Show confirmation dialog
                const result = await Swal.fire({
                    title: 'Debug Login',
                    text: 'Are you sure you want to login as this user? Your current session will be replaced.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, login as user'
                });

                if (result.isConfirmed) {
                    try {
                        const formData = new FormData();
                        formData.append('user_id', userId);

                        const response = await fetch('../debug_login.php', {
                            method: 'POST',
                            body: formData
                        });

                        const data = await response.json();

                        if (data.status === 'success') {
                            Swal.fire({
                                title: 'Success!',
                                text: 'Debug login successful. Redirecting...',
                                icon: 'success',
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.href = determineDashboard(data.role);
                            });
                        } else {
                            Swal.fire({
                                title: 'Error!',
                                text: data.message,
                                icon: 'error'
                            });
                        }
                    } catch (error) {
                        console.error('Debug login error:', error);
                        Swal.fire({
                            title: 'Error!',
                            text: 'An error occurred. Please try again.',
                            icon: 'error'
                        });
                    }
                }
            }
        });

        function determineDashboard(role) {
            switch(role) {
                case 'Admin': return 'dashboard.php';
                case 'DirectEmployee': return '../employee/dashboard.php';
                case 'SubEmployee': return '../subemployee/dashboard.php';
                case 'Subcontractor': return '../subcontractor/dashboard.php';
                case 'Accountant': return '../accountant/dashboard.php';
                case 'Manager': return '../manager/dashboard.php';
                case 'LabourEmployee': return '../labouremployee/dashboard.php';
                default: return 'dashboard.php';
            }
        }

        // Toggle password visibility when clicking eye buttons
        document.addEventListener('click', function (e) {
            const toggle = e.target.closest('.toggle-password');
            if (!toggle) return;
            const targetId = toggle.getAttribute('data-target');
            const input = document.getElementById(targetId);
            if (!input) return;

            if (input.type === 'password') {
                input.type = 'text';
                // change icon to eye-off
                toggle.innerHTML = `
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="18" height="18" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                        <path d="M3 3l18 18"/>
                        <path d="M10.584 10.587a2 2 0 0 0 2.829 2.83"/>
                        <path d="M9.173 5.167a9 9 0  0 1 11.658 6.666a9 9 0 0 1 -1.28 2.574"/>
                        <path d="M6.527 6.54a9 9 0 0 0 -1.993 2.34a9 9 0 0 0 .002 6.143a9 9 0 0 0 2.335 2.9"/>
                    </svg>`;
            } else {
                input.type = 'password';
                // restore eye icon
                toggle.innerHTML = `
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="18" height="18" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                        <path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>
                        <path d="M12 9a3 3 0 1 0 0 6a3 3 0 0 0 0 -6"/>
                    </svg>`;
            }
        });

        // Handle admin reset password form submission
        document.getElementById('adminResetPasswordForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const userId = document.getElementById('adminResetUserId').value;
            const newPassword = document.getElementById('adminNewPassword').value.trim();
            const confirmPassword = document.getElementById('adminConfirmPassword').value.trim();

            if (!userId) {
                Swal.fire({ icon: 'error', title: 'Error', text: 'User not specified.' });
                return;
            }

            // No length requirement enforced for admin-set passwords per request.
            if (newPassword !== confirmPassword) {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Passwords do not match.' });
                return;
            }

            try {
                const params = new URLSearchParams();
                params.append('action', 'admin_reset_password');
                params.append('user_id', userId);
                params.append('newPassword', newPassword);
                params.append('confirmPassword', confirmPassword);

                const response = await fetch('../../operations/user_operations.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: params.toString()
                });

                const data = await response.json();

                if (data.success) {
                    // close modal
                    const modalEl = document.getElementById('adminResetPasswordModal');
                    const bsModalInstance = bootstrap.Modal.getInstance(modalEl);
                    if (bsModalInstance) bsModalInstance.hide();

                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: data.message || 'Password has been reset.'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Failed to reset password.'
                    });
                }
            } catch (err) {
                console.error('Admin reset password error:', err);
                Swal.fire({
                    icon: 'error',
                    title: 'Network Error',
                    text: 'Could not contact the server. Try again.'
                });
            }
        });

        document.getElementById('searchInput').addEventListener('input', debouncedUpdateTable);
        document.getElementById('entriesPerPage').addEventListener('change', updateTable);
        document.getElementById('roleFilter').addEventListener('change', () => {
            // Reset to first page when filters change
            const url = new URL(window.location.href);
            url.searchParams.set('page', '1');
            history.replaceState(null, '', url.toString());
            updateTable();
        });
        document.getElementById('statusFilter').addEventListener('change', () => {
            const url = new URL(window.location.href);
            url.searchParams.set('page', '1');
            history.replaceState(null, '', url.toString());
            updateTable();
        });

        // Initial load
        document.addEventListener('DOMContentLoaded', () => {
            const urlParams = new URLSearchParams(window.location.search);
            const page = parseInt(urlParams.get('page')) || 1;
            const perPage = parseInt(urlParams.get('per_page')) || 15;
            const search = urlParams.get('search') || '';
            const role = urlParams.get('role') || '';
            const status = urlParams.get('status') || '';

            document.getElementById('entriesPerPage').value = perPage;
            document.getElementById('searchInput').value = search;
            document.getElementById('roleFilter').value = role;
            document.getElementById('statusFilter').value = status;

            fetchUsers(page, perPage, search, role, status);
            // Load required certificates for add user modal
            loadRequiredCertificates('requiredCertificatesChecklist');
        });
    </script>
<?php include '../components/footer.php'; ?>