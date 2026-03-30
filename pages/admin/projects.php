<?php include_once('header.php'); ?>

<?php
// Robust .env reader for this page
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
$superAdminsFromEnv = tss_get_super_admins();
$normalizedSuperAdmins = array_map('strtolower', $superAdminsFromEnv);
$currentOwner = strtolower($_SESSION['super_admin'] ?? '');
$defaultOwnerSelection = in_array($currentOwner, $normalizedSuperAdmins, true) ? $currentOwner : '';
?>

    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Project List</h3>
                    <div class="btn-list">
                        <a href="#" class="btn btn-primary d-none d-sm-inline-block" data-bs-toggle="modal"
                           data-bs-target="#projectModal">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24"
                                 viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"
                                 stroke-linecap="round" stroke-linejoin="round">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                <path d="M12 5l0 14"/>
                                <path d="M5 12l14 0"/>
                            </svg>
                            Add Project
                        </a>
                        <a href="#" class="btn btn-primary d-sm-none btn-icon" data-bs-toggle="modal"
                           data-bs-target="#projectModal" aria-label="Add Project">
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
                                <select id="entriesPerPage" class="form-control form-control-sm" aria-label="Entries per page">
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15" selected>15</option>
                                    <option value="20">20</option>
                                    <option value="50">50</option>
                                </select>
                            </div>
                            entries
                        </div>
                        <div class="ms-auto text-secondary d-flex align-items-center">
                            <div class="me-3 d-flex align-items-center">
                                <label for="ownerFilter" class="form-label me-2 mb-0">Owner:</label>
                                <select id="ownerFilter" class="form-select form-select-sm" aria-label="Filter by owner">
                                    <option value="" <?php echo $defaultOwnerSelection === '' ? 'selected' : ''; ?>>All</option>
                                    <?php foreach ($superAdminsFromEnv as $sa): ?>
                                        <?php $normalized = strtolower($sa); ?>
                                        <option value="<?php echo htmlspecialchars($sa); ?>" <?php echo $defaultOwnerSelection === $normalized ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($sa); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <span>Search:</span>
                            <div class="ms-2 d-inline-block d-flex align-items-center">
                                <input type="text" id="searchInput" class="form-control form-control-sm" aria-label="Search projects">
                                <a href="./projects.php" class="btn btn-sm btn-ghost-secondary ms-1" title="Clear search">
                                    Clear
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover" id="projectsTable">
                            <thead>
                            <tr>
                                <th>Name</th>
                                <th>Client Name</th>
                                <th>Owner</th>
                                <th>Description</th>
                                <th>Billing Rate</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                            </thead>
                            <tbody id="projectsTableBody"></tbody>
                        </table>
                    </div>
                    <div class="card-footer d-flex justify-content-between align-items-center">
                        <div class="text-muted" id="paginationInfo"></div>
                        <div class="pagination m-0 ms-auto" id="paginationControls"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal modal-blur fade" id="projectModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="projectModalTitle">Add a Project</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="projectForm" class="needs-validation" novalidate>
                    <div class="modal-body">
                        <input type="hidden" id="projectID" name="projectID">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">Project Name</label>
                                <input type="text" class="form-control" id="name" name="name" required>
                                <div class="invalid-feedback">Please enter a project name.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="client_company_id" class="form-label">Client</label>
                                <select class="form-select" id="client_company_id" name="client_company_id" required>
                                    <option value="">Select a client...</option>
                                </select>
                                <div class="invalid-feedback">Please select a client.</div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="super_admin" class="form-label">Owner</label>
                                <select class="form-select" id="super_admin" name="super_admin">
                                    <option value="" <?php echo $defaultOwnerSelection === '' ? 'selected' : ''; ?>>None</option>
                                    <?php foreach ($superAdminsFromEnv as $sa): ?>
                                        <?php $normalized = strtolower($sa); ?>
                                        <option value="<?php echo htmlspecialchars($sa); ?>" <?php echo $defaultOwnerSelection === $normalized ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($sa); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text">Select a Owner for this project.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="billing_rate" class="form-label">Client Billing Rate (per hour)</label>
                                <input type="number" step="0.01" class="form-control" id="billing_rate" name="billing_rate" required placeholder="e.g., 85.50">
                                <div class="invalid-feedback">Please enter a valid billing rate.</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6" id="statusFieldContainer">
                                <label for="status" class="form-label visually-hidden">Status</label>
                                <select class="form-select" id="status" name="status" required hidden="hidden">
                                    <option value="Pending" selected>Pending</option>
                                    <option value="InProgress">In Progress</option>
                                    <option value="Completed">Completed</option>
                                    <option value="OnHold">On Hold</option>
                                    <option value="Cancelled">Cancelled</option>
                                </select>
                                <div class="invalid-feedback">Please select a status.</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer d-flex justify-content-end mt-3">
                        <button type="button" class="btn btn-link link-secondary me-auto" data-bs-dismiss="modal">
                            Close
                        </button>
                        <button type="submit" class="btn btn-primary" id="projectSubmitBtn">Save Project</button>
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

        async function fetchProjects(page = 1, perPage = 15, search = '', owner = '') {
            try {
                const ownerParam = owner ? `&owner=${encodeURIComponent(owner)}` : '';
                const response = await fetch(`../../operations/project_operations.php?action=get_paginated&page=${page}&per_page=${perPage}&search=${encodeURIComponent(search)}${ownerParam}`, {
                    cache: 'no-store',
                    headers: {
                        'Cache-Control': 'no-cache, no-store, must-revalidate',
                        'Pragma': 'no-cache',
                        'Expires': '0'
                    }
                });
                const data = await response.json();
                if (data.success) {
                    renderProjects(data.projects, data.totalProjects, page, perPage, search, owner);
                } else {
                    Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Failed to load projects', timer: 1500, showConfirmButton: false });
                }
            } catch (error) {
                Swal.fire({ icon: 'error', title: 'Network Error', text: 'Could not connect to the server.', timer: 1500, showConfirmButton: false });
            }
        }

        function renderProjects(projects, totalProjects, page, perPage, search, owner) {
            const tbody = document.getElementById('projectsTableBody');
            tbody.innerHTML = '';

            const statusBadges = {
                'Pending': 'bg-warning-lt',
                'InProgress': 'bg-info-lt',
                'Completed': 'bg-success-lt',
                'OnHold': 'bg-secondary-lt',
                'Cancelled': 'bg-danger-lt'
            };

            const ownerQuery = owner ? `&owner=${encodeURIComponent(owner)}` : '';

            projects.forEach(project => {
                const badgeClass = statusBadges[project.status] || 'bg-secondary-lt';
                const row = `
                <tr class="project-row" data-project-id="${project.projectID}" style="cursor: pointer;">
                  <td data-label="Name">${project.name}</td>
                  <td data-label="Client Name">${project.clientName || 'N/A'}</td>
                  <td data-label="Super Admin">${project.super_admin || '-'}</td>
                  <td data-label="Description">${project.description || ''}</td>
                  <td data-label="Billing Rate">$${parseFloat(project.billing_rate || 0).toFixed(2)}</td>
                  <td data-label="Status"><span class="badge ${badgeClass}">${project.status}</span></td>
                  <td data-label="Actions">
                    <button type="button" class="btn btn-sm btn-outline-secondary edit-project" data-project-id="${project.projectID}" ${project.status === 'InProgress' ? 'disabled' : ''}>Edit</button>
                    <button type="button" class="btn btn-sm btn-outline-danger ms-2 delete-project-btn" data-project-id="${project.projectID}">Delete</button>
                  </td>
                </tr>`;
                tbody.innerHTML += row;
            });

            const offset = (page - 1) * perPage;
            document.getElementById('paginationInfo').innerHTML = `
            Showing ${Math.min(offset + 1, totalProjects)} to ${Math.min(offset + perPage, totalProjects)} of ${totalProjects} entries
        `;

            const totalPages = Math.ceil(totalProjects / perPage);
            let paginationHtml = `
            <ul class="pagination">
                <li class="page-item ${page <= 1 ? 'disabled' : ''}">
                    <a class="page-link" href="?page=${page - 1}&per_page=${perPage}&search=${encodeURIComponent(search)}${ownerQuery}" tabindex="-1" aria-disabled="${page <= 1}">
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
                    <a class="page-link" href="?page=${i}&per_page=${perPage}&search=${encodeURIComponent(search)}${ownerQuery}">${i}</a>
                </li>
            `;
            }
            paginationHtml += `
                <li class="page-item ${page >= totalPages ? 'disabled' : ''}">
                    <a class="page-link" href="?page=${page + 1}&per_page=${perPage}&search=${encodeURIComponent(search)}${ownerQuery}">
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
            const owner = document.getElementById('ownerFilter').value;
            const page = new URLSearchParams(window.location.search).get('page') || 1;
            await fetchProjects(page, perPage, search, owner);
        }

        const debouncedUpdateTable = debounce(updateTable, 300);

        document.addEventListener('DOMContentLoaded', () => {
            loadClients();
            const urlParams = new URLSearchParams(window.location.search);
            const page = parseInt(urlParams.get('page')) || 1;
            const perPage = parseInt(urlParams.get('per_page')) || 15;
            const search = urlParams.get('search') || '';
            let owner = urlParams.get('owner') || '';
            document.getElementById('entriesPerPage').value = perPage;
            document.getElementById('searchInput').value = search;
            const ownerSelect = document.getElementById('ownerFilter');
            if (ownerSelect) {
                if (!owner) {
                    owner = ownerSelect.value || '';
                } else {
                    const hasOwnerOption = Array.from(ownerSelect.options).some(option => option.value === owner);
                    ownerSelect.value = hasOwnerOption ? owner : '';
                    if (!hasOwnerOption) {
                        owner = ownerSelect.value || '';
                    }
                }
            }
            fetchProjects(page, perPage, search, owner);
        });

        // Handle page show event to refresh table when navigating back
        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                updateTable();
            }
        });

        // Handle window focus to refresh data when user switches back to tab
        window.addEventListener('focus', () => {
            updateTable();
        });

        document.getElementById('searchInput').addEventListener('input', debouncedUpdateTable);
        document.getElementById('entriesPerPage').addEventListener('change', updateTable);
        document.getElementById('ownerFilter').addEventListener('change', updateTable);

        document.addEventListener('click', function (e) {
            if (e.target.closest('.btn-primary[data-bs-target="#projectModal"]')) {
                const form = document.getElementById('projectForm');
                form.reset();
                form.classList.remove('was-validated');
                document.getElementById('projectID').value = '';
                document.getElementById('projectModalTitle').textContent = 'Add a Project';
                document.getElementById('projectSubmitBtn').textContent = 'Save Project';
                document.getElementById('status').value = 'Pending';
                // Ensure billing rate is editable when adding a new project // disable billing rate editing for existing projects
                const billingEl = document.getElementById('billing_rate');
                if (billingEl) billingEl.disabled = false;
            }
        });

        document.getElementById('projectForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            if (!this.checkValidity()) {
                this.classList.add('was-validated');
                return;
            }

            const projectID = document.getElementById('projectID').value;
            const formData = new FormData(this);
            const data = Object.fromEntries(formData.entries());
            if (!projectID) {
                data.status = 'Pending';
            }
            const payload = { action: projectID ? 'update' : 'add', ...data };

            Swal.fire({
                title: projectID ? 'Update Project?' : 'Add Project?',
                text: "Are you sure you want to save these details?",
                icon: 'info',
                showCancelButton: true,
                confirmButtonText: 'Yes, Save It!',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return fetch('../../operations/project_operations.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload)
                    })
                        .then(response => {
                            if (!response.ok) throw new Error(response.statusText);
                            return response.json();
                        })
                        .catch(error => { Swal.showValidationMessage(`Request failed: ${error}`); });
                },
                allowOutsideClick: () => !Swal.isLoading()
            }).then((result) => {
                if (result.isConfirmed) {
                    if (result.value.success) {
                        Swal.fire({ title: 'Success!', text: projectID ? 'Project updated successfully!' : 'Project added successfully!', icon: 'success', timer: 1500, showConfirmButton: false })
                            .then(() => {
                                bootstrap.Modal.getInstance(document.getElementById('projectModal')).hide();
                                document.getElementById('projectForm').reset();
                                this.classList.remove('was-validated');
                                document.getElementById('projectID').value = '';
                                document.getElementById('projectModalTitle').textContent = 'Add a Project';
                                document.getElementById('projectSubmitBtn').textContent = 'Save Project';
                                updateTable();
                            });
                    } else {
                        Swal.fire({ title: 'Error!', text: result.value.error || 'An unknown error occurred.', icon: 'error' });
                    }
                }
            });
        });

        function loadClients() {
            // Return the promise so callers can await client list population
            return fetch('../../operations/project_operations.php?action=get_clients', {
                cache: 'no-store',
                headers: {
                    'Cache-Control': 'no-cache, no-store, must-revalidate',
                    'Pragma': 'no-cache',
                    'Expires': '0'
                }
            })
                .then(response => response.json())
                .then(clients => {
                    const clientSelector = document.getElementById('client_company_id');
                    clientSelector.innerHTML = '<option value="">Select a client...</option>';
                    clients.forEach(client => {
                        const option = new Option(client.name, client.companyID);
                        clientSelector.add(option);
                    });
                    return clients;
                })
                .catch(error => {
                    console.error('Error loading clients:', error);
                    return [];
                });
        }

        // NEW: Delete handler with job count pre-check and force option
        function handleDeleteProject(event, projectID) {
            event.stopPropagation();

            fetch(`../../operations/project_operations.php?action=get_job_count&projectID=${projectID}`, {
                cache: 'no-store',
                headers: {
                    'Cache-Control': 'no-cache, no-store, must-revalidate',
                    'Pragma': 'no-cache',
                    'Expires': '0'
                }
            })
                .then(res => res.json())
                .then(info => {
                    const jobCount = info.success ? (info.jobCount || 0) : 0;
                    const title = jobCount > 0 ? 'Delete project and its related jobs?' : 'Delete this project?';
                    const text = jobCount > 0
                        ? `This will permanently delete the project and ${jobCount} related job(s) with associated data. This action cannot be undone.`
                        : 'This action cannot be undone.';

                    Swal.fire({
                        title,
                        text,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: jobCount > 0 ? 'Yes, delete all' : 'Yes, delete it',
                        confirmButtonColor: '#d33'
                    }).then((result) => {
                        if (!result.isConfirmed) return;

                        fetch('../../operations/project_operations.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ action: 'delete', projectID, force: jobCount > 0 })
                        })
                            .then(res => res.json())
                            .then(data => {
                                if (data.success) {
                                    Swal.fire({ title: 'Deleted!', text: 'Project deleted successfully.', icon: 'success', timer: 1200, showConfirmButton: false });
                                    updateTable();
                                } else {
                                    Swal.fire({ title: 'Error', text: data.message || 'Failed to delete project.', icon: 'error' });
                                }
                            })
                            .catch(() => {
                                Swal.fire({ title: 'Network Error', text: 'Could not connect to the server.', icon: 'error' });
                            });
                    });
                })
                .catch(() => {
                    Swal.fire({ title: 'Error', text: 'Failed to check related jobs for this project.', icon: 'error' });
                });
        }

        // Handle Edit Project button click: open modal and populate fields
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.edit-project');
            if (!btn) return;
            e.preventDefault();
            e.stopPropagation(); // prevent row click navigation

            const projectID = btn.getAttribute('data-project-id');
            if (!projectID) return;

            // Ensure clients are loaded before populating client select
            loadClients().then(() => {
                fetch(`../../operations/project_operations.php?action=getById&id=${encodeURIComponent(projectID)}`)
                    .then(res => res.json())
                    .then(data => {
                        if (!data.success) {
                            Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Failed to load project.' });
                            return;
                        }

                        // Populate modal form fields
                        document.getElementById('projectID').value = data.projectID || projectID;
                        document.getElementById('name').value = data.name || '';
                        // Set client, if present in options
                        const clientEl = document.getElementById('client_company_id');
                        if (clientEl && data.client_company_id) {
                            if (Array.from(clientEl.options).some(o => o.value === String(data.client_company_id))) {
                                clientEl.value = String(data.client_company_id);
                            }
                        }

                        // Super admin: only allow predefined values (andrew, other)
                        const superEl = document.getElementById('super_admin');
                        if (superEl) {
                            const allowed = Array.from(superEl.options).map(o => o.value.toLowerCase());
                            const normalized = String(data.super_admin || '').toLowerCase().trim();
                            if (normalized && allowed.includes(normalized)) {
                                superEl.value = normalized;
                            } else {
                                superEl.value = '';
                            }
                        }

                        document.getElementById('billing_rate').value = data.billing_rate || '';
                        // Make billing rate read-only for edits
                        const billingEl = document.getElementById('billing_rate');
                        if (billingEl) billingEl.disabled = true;
                        document.getElementById('description').value = data.description || '';
                        // Set status (select exists but may be hidden)
                        const statusEl = document.getElementById('status');
                        if (statusEl && data.status) {
                            statusEl.value = data.status;
                        }

                        // Update modal title and submit button
                        document.getElementById('projectModalTitle').textContent = 'Edit Project';
                        document.getElementById('projectSubmitBtn').textContent = 'Update Project';

                        // Show modal
                        const modalEl = document.getElementById('projectModal');
                        const bsModal = new bootstrap.Modal(modalEl);
                        bsModal.show();
                    })
                    .catch(err => {
                        console.error('Failed to fetch project:', err);
                        Swal.fire({ icon: 'error', title: 'Error', text: 'Failed to fetch project data.' });
                    });
            });
        });

        // Row click navigation: navigate to jobs.php when clicking a row but not when clicking buttons/links inside it
        document.addEventListener('click', function (e) {
            // If event was already prevented by an inner handler, don't navigate
            if (e.defaultPrevented) return;
            const row = e.target.closest('tr.project-row');
            if (!row) return;
            // Ignore clicks on buttons, links, or within the actions cell
            if (e.target.closest('button') || e.target.closest('a') || e.target.closest('.edit-project') || e.target.closest('.delete-project-btn')) {
                return;
            }
            const projectID = row.dataset.projectId;
            if (projectID) {
                window.location.href = `jobs.php?projectID=${encodeURIComponent(projectID)}`;
            }
        });

        // Wire delete button delegated handler to call existing function and stop propagation
        document.addEventListener('click', function (e) {
            const delBtn = e.target.closest('.delete-project-btn');
            if (!delBtn) return;
            e.preventDefault();
            e.stopPropagation();
            const projectID = delBtn.getAttribute('data-project-id');
            if (projectID) handleDeleteProject(e, projectID);
        });
    </script>
<?php include_once('../components/footer.php'); ?>
