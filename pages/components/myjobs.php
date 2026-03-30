<?php include_once('header.php'); ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        /* Reusing the same styling for a consistent look and feel */
        .sortable:hover { cursor: pointer; background-color: #f5f7fb; }
        .sort-icon { font-size: 0.8em; margin-left: 4px; vertical-align: middle; }
        .page-item.disabled .page-link { background-color: #f5f7fb; }
        .action-buttons { display: flex; gap: 10px; }
        .chat-btn {
            background-color: #28a745;
            color: #fff;
            border: none;
            padding: 8px 12px;
            font-size: 14px;
            border-radius: 4px;
        }
        .chat-btn:hover{
            background-color: #218838;
            color: #fff;
        }
    </style>

    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center mb-3">
                <div class="col">
                    <h2 class="page-title">
                        My Assigned Jobs
                    </h2>
                    <div class="text-secondary mt-1">A list of all jobs currently assigned to you.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="card-body border-bottom py-3">
                    <div class="d-flex">
                        <div class="text-secondary">
                            Show
                            <div class="mx-2 d-inline-block">
                                <select id="entriesPerPage" class="form-select form-select-sm">
                                    <option value="10">10</option>
                                    <option value="25">25</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                </select>
                            </div>
                            entries
                        </div>
                        <div class="ms-auto text-secondary">
                            Search:
                            <div class="ms-2 d-inline-block">
                                <input type="text" id="tableSearchInput" class="form-control form-control-sm" aria-label="Search my jobs">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-hover table-vcenter" id="jobsTable">
                        <thead>
                            <tr>
                                <th class="sortable" data-sort="title">Title <span class="sort-icon"></span></th>
                                <th class="sortable" data-sort="jobStatus">Status <span class="sort-icon"></span></th>
                                <th>Location</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <tr><td colspan="5" class="text-center p-5"><div class="spinner-border" role="status"></div><span class="ms-2">Loading your jobs...</span></td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer d-flex align-items-center">
                    <p class="m-0 text-secondary" id="pagination-info">Showing <span>0</span> to <span>0</span> of <span>0</span> entries</p>
                    <ul class="pagination m-0 ms-auto" id="pagination-wrapper"></ul>
                </div>
            </div>
        </div>
    </div>

    <script>
        // State management for the page data
        let state = {
            allJobs: [],
            filteredJobs: [],
            currentPage: 1,
            entriesPerPage: 10,
            currentSort: { column: 'title', direction: 'asc' }
        };

        document.addEventListener('DOMContentLoaded', () => {
            loadMyJobs();
            setupEventListeners();
        });

        function setupEventListeners() {
            document.getElementById('tableSearchInput').addEventListener('input', () => {
                state.currentPage = 1;
                renderTable();
            });
            document.getElementById('entriesPerPage').addEventListener('change', (e) => {
                state.entriesPerPage = parseInt(e.target.value, 10);
                state.currentPage = 1;
                renderTable();
            });
            document.querySelectorAll('#jobsTable th.sortable').forEach(th => {
                th.addEventListener('click', () => {
                    const column = th.dataset.sort;
                    state.currentSort.column = column;
                    state.currentSort.direction = state.currentSort.direction === 'asc' ? 'desc' : 'asc';
                    renderTable();
                });
            });
        }

        /**
         * A reusable fetch wrapper with error handling.
         */
        async function fetchApi(endpoint, options = {}) {
            try {
                const response = await fetch(endpoint, options);
                if (!response.ok) {
                    const errorText = await response.text();
                    throw new Error(`Network response was not ok: ${errorText}`);
                }
                return await response.json();
            } catch (error) {
                console.error('API Error:', error);
                Swal.fire({ icon: 'error', title: 'Connection Error', text: 'Could not connect to the server. Please try again later.' });
                return null;
            }
        }

        /**
         * Loads the jobs assigned to the currently logged-in user.
         */
        async function loadMyJobs() {
            // This action 'getUserJobs' already exists in your job_operations.php and gets jobs for the logged-in user.
            const response = await fetchApi(`../../operations/job_operations.php?action=getUserJobs`);

            if (response && response.success) {
                state.allJobs = response.jobs;
                renderTable();
            } else {
                document.querySelector('#jobsTable tbody').innerHTML = `<tr><td colspan="5" class="text-center text-secondary py-4">Could not load your assigned jobs.</td></tr>`;
            }
        }

        /**
         * Renders the table body, pagination, and sort icons based on the current state.
         */
        function renderTable() {
            const tbody = document.querySelector('#jobsTable tbody');
            const searchTerm = document.getElementById('tableSearchInput').value.toLowerCase();

            state.filteredJobs = state.allJobs.filter(job =>
                Object.values(job).some(val => String(val).toLowerCase().includes(searchTerm))
            );

            const { column, direction } = state.currentSort;
            state.filteredJobs.sort((a, b) => {
                let valA = a[column] === null ? '' : a[column];
                let valB = b[column] === null ? '' : b[column];
                if (valA < valB) return direction === 'asc' ? -1 : 1;
                if (valA > valB) return direction === 'asc' ? 1 : -1;
                return 0;
            });
            updateSortIcons();

            const start = (state.currentPage - 1) * state.entriesPerPage;
            const end = start + state.entriesPerPage;
            const paginatedJobs = state.filteredJobs.slice(start, end);

            tbody.innerHTML = paginatedJobs.length === 0
                ? `<tr><td colspan="6" class="text-center text-secondary py-4">No jobs found.</td></tr>`
                : paginatedJobs.map(createJobRowHtml).join('');

            renderPagination();
        }

        /**
         * Creates the HTML for a single job row.
         */
        function createJobRowHtml(job) {
            const statusBadges = { 'Pending': 'bg-yellow-lt', 'In Progress': 'bg-blue-lt', 'Completed': 'bg-green-lt', 'Cancelled': 'bg-red-lt' };
            const badgeClass = statusBadges[job.jobStatus] || 'bg-secondary-lt';
            const locationLink = job.latitude && job.longitude
                ? `<a href="https://maps.google.com/?q=${job.latitude},${job.longitude}" target="_blank" onclick="event.stopPropagation()" title="View on Google Maps">View Map</a>`
                : 'N/A';
            

            // The entire row is clickable, navigating to the job details page.
            return `
            <tr style="cursor:pointer;" onclick="window.location.href='viewjob.php?jobID=${job.jobID}'">
                <td><a href="viewjob.php?jobID=${job.jobID}" class="text-reset" tabindex="-1">${job.title}</a></td>
                
                <td><span class="badge ${badgeClass}">${job.jobStatus}</span></td>
                <td>${locationLink}</td>
                <td>
                    <div class="action-buttons">
                        <a href="chat.php?jobID=${job.jobID}" class="chat-btn btn btn-icon" title="Open Chat" onclick="event.stopPropagation();">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-messages" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M21 14l-3 -3h-7a1 1 0 0 1 -1 -1v-6a1 1 0 0 1 1 -1h9a1 1 0 0 1 1 1v10" /><path d="M14 15v2a1 1 0 0 1 -1 1h-7a1 1 0 0 1 -1 -1v-6a1 1 0 0 1 1 -1h2" /></svg>
                        </a>
                    </div>
                </td>
            </tr>`;
        }

        function renderPagination() {
            const wrapper = document.getElementById('pagination-wrapper');
            const info = document.getElementById('pagination-info');
            if (!wrapper || !info) return;

            const totalPages = Math.ceil(state.filteredJobs.length / state.entriesPerPage);
            wrapper.innerHTML = '';

            if (totalPages <= 1) {
                info.parentElement.style.display = 'none';
                return;
            }
            info.parentElement.style.display = 'flex';

            const createPageItem = (page, text, isDisabled = false) => {
                const li = document.createElement('li');
                li.className = `page-item ${state.currentPage === page ? 'active' : ''} ${isDisabled ? 'disabled' : ''}`;
                const a = document.createElement('a');
                a.className = 'page-link';
                a.href = '#';
                a.innerHTML = text;
                if (!isDisabled) {
                    a.addEventListener('click', (e) => {
                        e.preventDefault();
                        state.currentPage = page;
                        renderTable();
                    });
                }
                li.appendChild(a);
                return li;
            };

            wrapper.appendChild(createPageItem(state.currentPage - 1, 'prev', state.currentPage === 1));
            for (let i = 1; i <= totalPages; i++) {
                if (i === state.currentPage || i <= 2 || i >= totalPages -1 || Math.abs(i - state.currentPage) <= 1) {
                    wrapper.appendChild(createPageItem(i, i));
                } else if (Math.abs(i - state.currentPage) === 2) {
                    wrapper.appendChild(createPageItem(0, '...', true));
                }
            }
            wrapper.appendChild(createPageItem(state.currentPage + 1, 'next', state.currentPage === totalPages));

            const startEntry = state.filteredJobs.length > 0 ? (state.currentPage - 1) * state.entriesPerPage + 1 : 0;
            const endEntry = Math.min(startEntry + state.entriesPerPage - 1, state.filteredJobs.length);
            const infoSpans = info.querySelectorAll('span');
            infoSpans[0].textContent = startEntry;
            infoSpans[1].textContent = endEntry;
            infoSpans[2].textContent = state.filteredJobs.length;
        }

        function updateSortIcons() {
            document.querySelectorAll('#jobsTable th.sortable .sort-icon').forEach(icon => icon.innerHTML = '');
            const activeTh = document.querySelector(`#jobsTable th[data-sort="${state.currentSort.column}"]`);
            if (activeTh) {
                activeTh.querySelector('.sort-icon').innerHTML = state.currentSort.direction === 'asc' ? '▲' : '▼';
            }
        }
    </script>

<?php include_once('../components/footer.php'); ?>