<?php include_once('header.php'); ?>

<!-- Page body -->
<div class="page-body">
    <div class="container-xl">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">Job Report</h3>
                <div class="btn-list">
                    <a href="#" class="btn btn-primary d-none d-sm-inline-block" onclick="exportReport()">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                            <path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2"/>
                            <path d="M7 11l5 5l5 -5"/>
                            <path d="M12 4l0 12"/>
                        </svg>
                        Export Report
                    </a>
                    <a href="#" class="btn btn-primary d-sm-none btn-icon" onclick="exportReport()" aria-label="Export Report">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                            <path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2"/>
                            <path d="M7 11l5 5l5 -5"/>
                            <path d="M12 4l0 12"/>
                        </svg>
                    </a>
                </div>
            </div>
            <div class="card-body border-bottom py-3">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Start Date</label>
                        <input type="date" id="startDate" class="form-control">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">End Date</label>
                        <input type="date" id="endDate" class="form-control">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Job Title</label>
                        <input type="text" id="searchInput" class="form-control" placeholder="Search jobs...">
                    </div>
                    <div class="col-md-3 mb-3 align-self-end">
                        <button class="btn btn-ghost-secondary" id="clearFiltersBtn">Clear Filters</button>
                    </div>
                </div>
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
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="jobReportTable">
                        <thead>
                            <tr>
                                <th>Job Title</th>
                                <th>Job Status</th>
                                <th>Company</th>
                                <th>Assigned Employees</th>
                                <th>Date(s)</th>
                            </tr>
                        </thead>
                        <tbody id="jobReportBody">
                            <tr>
                                <td colspan="5" class="text-center">
                                    <div class="spinner-border spinner-border-sm text-primary" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <div class="text-muted" id="paginationInfo">
                        <!-- Pagination info will be populated via JavaScript -->
                    </div>
                    <div class="pagination m-0 ms-auto" id="paginationControls">
                        <!-- Pagination controls will be populated via JavaScript -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.employee-list, .dates-list {
    max-height: 100px;
    overflow-y: auto;
    font-size: 0.85rem;
    padding: 0.25rem;
}
.employee-list:empty::after, .dates-list:empty::after {
    content: 'None';
    color: #6c757d;
}
.employee-list div, .dates-list div {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.dates-list {
    white-space: nowrap; /* Prevent dates from wrapping */
}
</style>

<script>
function debounce(func, delay) {
    let timeoutId;
    return function (...args) {
        clearTimeout(timeoutId);
        timeoutId = setTimeout(() => func.apply(this, args), delay);
    };
}

// Function to calculate current week's Monday and Friday
function getCurrentWeekDates() {
    const today = new Date();
    const dayOfWeek = today.getDay();
    const daysToMonday = dayOfWeek === 0 ? 6 : dayOfWeek - 1;
    const monday = new Date(today);
    monday.setDate(today.getDate() - daysToMonday);
    const friday = new Date(monday);
    friday.setDate(monday.getDate() + 4);
    const formatDate = (date) => date.toISOString().split('T')[0];
    return {
        startDate: formatDate(monday),
        endDate: formatDate(friday)
    };
}

function cleanDatesInput(dates) {
    if (!dates || dates === '-') return '-';
    try {
        // Handle JSON array string
        if (typeof dates === 'string' && dates.startsWith('[') && dates.endsWith(']')) {
            const parsed = JSON.parse(dates.replace(/\n/g, ''));
            return parsed.join(',');
        }
        // Handle comma-separated string
        return dates.replace(/,\s*/g, ',');
    } catch (e) {
        console.error('Error cleaning dates:', e, dates);
        return '-';
    }
}

function loadJobReport(page = 1, perPage = 15, filters = {}) {
    const { search = '', startDate = '', endDate = '' } = filters;
    fetch(`../../operations/report_operations.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=get_job_report&page=${page}&per_page=${perPage}&search=${encodeURIComponent(search)}&start_date=${startDate}&end_date=${endDate}`
    })
    .then(response => response.text().then(text => ({ status: response.status, text })))
    .then(({ status, text }) => {
        if (status !== 200) {
            console.error(`HTTP Error: Status ${status}, Response: ${text}`);
            throw new Error(`Server returned status ${status}`);
        }
        try {
            const data = JSON.parse(text);
            console.log('Response data:', data);
            const tbody = document.getElementById('jobReportBody');
            tbody.innerHTML = '';
            if (data.success && data.data && data.data.length > 0) {
                data.data.forEach(row => {
                    const statusBadge = row.job_status === 'Completed' ? 'badge bg-success-lt' :
                                       row.job_status === 'Inactive' ? 'badge bg-danger-lt' :
                                       row.job_status === 'Pending' ? 'badge bg-warning-lt' : 'badge bg-secondary-lt';
                    const employees = row.assigned_employees === 'No employees assigned' ? row.assigned_employees :
                                      row.assigned_employees ? row.assigned_employees.split(', ').map(emp => `<div title="${emp}">${emp}</div>`).join('') : 'No employees assigned';
                    const cleanDates = cleanDatesInput(row.job_dates);
                    const dates = cleanDates !== '-' ? cleanDates.split(',').map(date => `<div title="${date}">${date}</div>`).join('') : '-';
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td data-label="Job Title">${row.job_title || '-'}</td>
                        <td data-label="Job Status">
                            <span class="${statusBadge}">${row.job_status || '-'}</span>
                        </td>
                        <td data-label="Company">${row.company_name || '-'}</td>
                        <td data-label="Assigned Employees">
                            <div class="employee-list">${employees}</div>
                        </td>
                        <td data-label="Date(s)">
                            <div class="dates-list">${dates}</div>
                        </td>
                    `;
                    tbody.appendChild(tr);
                    tr.querySelectorAll('.employee-list div, .dates-list div').forEach(el => {
                        new bootstrap.Tooltip(el);
                    });
                });

                // Update pagination info
                const totalRecords = data.total || 0;
                const offset = (page - 1) * perPage;
                document.getElementById('paginationInfo').innerHTML = `
                    Showing ${Math.min(offset + 1, totalRecords)} to ${Math.min(offset + perPage, totalRecords)} of ${totalRecords} entries
                `;

                // Generate pagination controls
                const totalPages = Math.ceil(totalRecords / perPage);
                let paginationHtml = `
                    <ul class="pagination">
                        <li class="page-item ${page <= 1 ? 'disabled' : ''}">
                            <a class="page-link" href="?page=${page - 1}&per_page=${perPage}&search=${encodeURIComponent(search)}&start_date=${startDate}&end_date=${endDate}" tabindex="-1" aria-disabled="${page <= 1}">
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
                            <a class="page-link" href="?page=${i}&per_page=${perPage}&search=${encodeURIComponent(search)}&start_date=${startDate}&end_date=${endDate}">${i}</a>
                        </li>
                    `;
                }
                paginationHtml += `
                        <li class="page-item ${page >= totalPages ? 'disabled' : ''}">
                            <a class="page-link" href="?page=${page + 1}&per_page=${perPage}&search=${encodeURIComponent(search)}&start_date=${startDate}&end_date=${endDate}">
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

                // Initialize DataTables
                if ($.fn.DataTable.isDataTable('#jobReportTable')) {
                    $('#jobReportTable').DataTable().destroy();
                }
                $('#jobReportTable').DataTable({
                    pageLength: perPage,
                    responsive: true,
                    order: [[0, 'asc']],
                    language: {
                        search: '<svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><circle cx="10" cy="10" r="7"/><line x1="21" y1="21" x2="15" y2="15"/></svg>',
                        searchPlaceholder: 'Search jobs...',
                    },
                    columnDefs: [
                        { orderable: false, targets: [3, 4] } // Disable sorting on employees and dates columns
                    ]
                });
            } else {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No jobs found.</td></tr>';
                document.getElementById('paginationInfo').innerHTML = 'Showing 0 to 0 of 0 entries';
                document.getElementById('paginationControls').innerHTML = '';
            }
        } catch (e) {
            console.error('JSON Parse Error:', e.message);
            console.error('Raw Response:', text);
        }
    })
    .catch(error => {
        console.error('Fetch Error:', error);
    });
}

function exportReport() {
    const table = document.getElementById('jobReportTable');
    let csv = [];
    const headers = ['Job Title', 'Job Status', 'Company', 'Assigned Employees', 'Date(s)'];
    csv.push(headers.map(h => `"${h}"`).join(','));

    const rows = table.querySelectorAll('tbody tr');
    rows.forEach(row => {
        const cols = [];
        cols.push(`"${row.cells[0].textContent.trim()}"`);
        cols.push(`"${row.cells[1].textContent.trim()}"`);
        cols.push(`"${row.cells[2].textContent.trim()}"`);
        const employees = row.cells[3].querySelector('.employee-list').textContent.trim().replace(/\n/g, ',') || 'None';
        cols.push(`"${employees.replace(/"/g, '""')}"`);
        const dates = row.cells[4].querySelector('.dates-list').textContent.trim().replace(/\n/g, ',') || 'None';
        cols.push(`"${dates.replace(/"/g, '""')}"`);
        csv.push(cols.join(','));
    });

    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = 'job_report.csv';
    link.click();
    URL.revokeObjectURL(link.href);
}

function clearFilters() {
    const { startDate, endDate } = getCurrentWeekDates();
    document.getElementById('startDate').value = startDate;
    document.getElementById('endDate').value = endDate;
    document.getElementById('searchInput').value = '';
    updateTable();
}

async function updateTable() {
    const search = document.getElementById('searchInput').value;
    const startDate = document.getElementById('startDate').value;
    const endDate = document.getElementById('endDate').value;
    const perPage = parseInt(document.getElementById('entriesPerPage').value) || 15;
    const page = new URLSearchParams(window.location.search).get('page') || 1;
    await loadJobReport(page, perPage, { search, startDate, endDate });
}

const debouncedUpdateTable = debounce(updateTable, 300);

document.addEventListener('DOMContentLoaded', () => {
    // Initialize Bootstrap tooltips
    document.querySelectorAll('[data-toggle="tooltip"]').forEach(el => {
        new bootstrap.Tooltip(el);
    });

    // Set initial values from URL parameters
    const urlParams = new URLSearchParams(window.location.search);
    const page = parseInt(urlParams.get('page')) || 1;
    const perPage = parseInt(urlParams.get('per_page')) || 15;
    const search = urlParams.get('search') || '';
    let startDate = urlParams.get('start_date') || '';
    let endDate = urlParams.get('end_date') || '';

    // Set default to current week's Monday and Friday if no URL parameters
    if (!startDate || !endDate) {
        const weekDates = getCurrentWeekDates();
        startDate = startDate || weekDates.startDate;
        endDate = endDate || weekDates.endDate;
    }

    // Set values only if elements exist
    const entriesPerPage = document.getElementById('entriesPerPage');
    if (entriesPerPage) entriesPerPage.value = perPage;
    const searchInput = document.getElementById('searchInput');
    if (searchInput) searchInput.value = search;
    const startDateInput = document.getElementById('startDate');
    if (startDateInput) startDateInput.value = startDate;
    const endDateInput = document.getElementById('endDate');
    if (endDateInput) endDateInput.value = endDate;

    // Load initial report
    loadJobReport(page, perPage, { search, startDate, endDate });

    // Add event listeners
    if (searchInput) searchInput.addEventListener('input', debouncedUpdateTable);
    if (startDateInput) startDateInput.addEventListener('change', updateTable);
    if (endDateInput) endDateInput.addEventListener('change', updateTable);
    if (entriesPerPage) entriesPerPage.addEventListener('change', updateTable);
    const clearFiltersBtn = document.getElementById('clearFiltersBtn');
    if (clearFiltersBtn) clearFiltersBtn.addEventListener('click', clearFilters);
});
</script>

<?php include_once('../components/footer.php'); ?>