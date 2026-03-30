<?php include_once('header.php'); ?>

<div class="page-wrapper">
    <!-- Page header -->
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <h2 class="page-title">Approved Jobs</h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Page body -->
    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="card-header bg-gradient-primary">
                    <h3 class="card-title">Approved Jobs</h3>
                </div>
                <div class="card-body border-bottom py-3">
                    <div class="d-flex">
                        <div class="text-secondary">
                            Show
                            <div class="mx-2 d-inline-block">
                                <input type="text" class="form-control form-control-sm" value="8" size="3" aria-label="Jobs count" id="entriesPerPage">
                            </div>
                            entries
                        </div>
                        <div class="ms-auto text-secondary">
                            Search:
                            <div class="ms-2 d-inline-block">
                                <input type="text" class="form-control form-control-sm" aria-label="Search job" id="searchInput">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter text-nowrap datatable" id="approvedJobsTable">
                        <thead>
                        <tr>
                            <th>Title</th>
                            <th>Description</th>
                            <th>Project ID</th>
                            <th>Location</th>
                            <th>Date</th>
                            <th>Job Status</th>
                            <th>Safety Sheet</th>
                            <th>Assigned Worker</th>
                        </tr>
                        </thead>
                        <tbody id="approvedJobsBody">
                        <!-- Populated dynamically via JavaScript -->
                        </tbody>
                    </table>
                </div>
                <div class="card-footer d-flex align-items-center">
                    <p class="m-0 text-secondary">Showing <span id="showingStart">0</span> to <span id="showingEnd">0</span> of <span id="totalEntries">0</span> entries</p>
                    <ul class="pagination m-0 ms-auto" id="pagination">
                        <li class="page-item disabled">
                            <a class="page-link" href="#" tabindex="-1" aria-disabled="true" onclick="changePage(-1); return false;">
                                <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M15 6l-6 6l6 6"/></svg>
                                prev
                            </a>
                        </li>
                        <li class="page-item active"><a class="page-link" href="#" onclick="changePage(0); return false;">1</a></li>
                        <li class="page-item">
                            <a class="page-link" href="#" onclick="changePage(1); return false;">
                                next
                                <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M9 6l6 6l-6 6"/></svg>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <?php include_once('../components/footer.php'); ?>

    <script>
        let currentPage = 1;
        let entriesPerPage = 8;
        let totalJobs = 0;

        document.addEventListener('DOMContentLoaded', function () {
            const entriesPerPageInput = document.getElementById('entriesPerPage');
            const searchInput = document.getElementById('searchInput');
            if (entriesPerPageInput && searchInput) {
                entriesPerPageInput.addEventListener('change', loadApprovedJobs);
                searchInput.addEventListener('input', loadApprovedJobs);
                loadApprovedJobs();
            } else {
                console.error('Required input elements not found');
            }
        });

        function loadApprovedJobs() {
            const userID = '<?php echo $_SESSION['user_id'] ?? 0; ?>';
            const role = '<?php echo $_SESSION['user_role'] ?? ''; ?>';
            entriesPerPage = parseInt(document.getElementById('entriesPerPage')?.value) || 8;
            const searchTerm = document.getElementById('searchInput')?.value.toLowerCase() || '';

            fetch(`../../operations/subcontractor_operations.php?action=getApprovedJobs&userID=${userID}&role=${role}&search=${encodeURIComponent(searchTerm)}&page=${currentPage}&limit=${entriesPerPage}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    const { jobs, total } = data;
                    totalJobs = total || 0;
                    const tbody = document.getElementById('approvedJobsBody');
                    if (tbody) {
                        tbody.innerHTML = '';
                        if (jobs && jobs.length > 0) {
                            jobs.forEach(job => {
                                const row = `
                                        <td>${job.title || ''}</td>
                                        <td>${job.description || ''}</td>
                                        <td>${job.projectID || ''}</td>
                                        <td>${job.location || ''}</td>
                                        <td>${job.date || 'N/A'}</td>
                                        <td>${job.jobStatus || ''}</td>
                                        <td>${job.safetySheet || ''}</td>
                                        <td>${job.assigned_worker_name || 'N/A'}</td>
                                    </tr>`;
                                tbody.innerHTML += row;
                            });
                        } else {
                            tbody.innerHTML = '<tr><td colspan="8">No approved jobs found</td></tr>';
                        }
                        updatePagination();
                    } else {
                        console.error('Table body element not found');
                    }
                })
                .catch(error => {
                    console.error('Error loading approved jobs:', error.message);
                    alert('Error loading approved jobs: ' + error.message);
                    updatePagination(); // Update pagination even on error to reset display
                });
        }

        function updatePagination() {
            const startElement = document.getElementById('showingStart');
            const endElement = document.getElementById('showingEnd');
            const totalElement = document.getElementById('totalEntries');
            const pagination = document.getElementById('pagination');

            if (startElement && endElement && totalElement && pagination) {
                const start = (currentPage - 1) * entriesPerPage + 1;
                const end = Math.min(currentPage * entriesPerPage, totalJobs);
                startElement.textContent = totalJobs > 0 ? start : 0;
                endElement.textContent = end;
                totalElement.textContent = totalJobs;

                pagination.querySelectorAll('.page-item').forEach(item => {
                    if (!item.classList.contains('disabled')) item.classList.remove('active');
                });

                const prev = pagination.querySelector('.page-item:first-child');
                const next = pagination.querySelector('.page-item:last-child');
                if (prev && next) {
                    prev.classList.toggle('disabled', currentPage === 1);
                    next.classList.toggle('disabled', end >= totalJobs);

                    const activePage = pagination.querySelector('.page-item.active a');
                    if (activePage) {
                        activePage.textContent = currentPage;
                    }
                }
            } else {
                console.error('Pagination elements not found');
            }
        }

        function changePage(direction) {
            if (direction === -1 && currentPage > 1) currentPage--;
            else if (direction === 1 && (currentPage * entriesPerPage) < totalJobs) currentPage++;
            else if (direction === 0) return; // Current page click, no action
            loadApprovedJobs();
        }
    </script>