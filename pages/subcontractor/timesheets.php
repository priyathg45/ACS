<?php
include 'header.php';

// Restrict access to Subcontractor role
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'Subcontractor') {
    header('Location: /dashboard/index.php');
    exit;
}

$subcontractorID = $_SESSION['user_id'] ?? null;
if (!$subcontractorID) {
    header('Location: /dashboard/index.php');
    exit;
}

// Fetch companyID for the subcontractor
require_once '../../classes/Database.php';
$db = new Database();
$db->query("SELECT companyID FROM companies WHERE subcontractorID = :subcontractorID");
$db->bind(':subcontractorID', $subcontractorID);
$company = $db->single();
$companyID = $company ? $company->companyID : null;

if (!$companyID) {
    echo '<div class="alert alert-danger">No company associated with your account.</div>';
    include '../components/footer.php';
    exit;
}
?>

    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Sub-Employee Timesheets</h3>
                </div>
                <div class="card-body border-bottom py-3">
                    <div class="d-flex">
                        <div class="text-secondary">
                            Show
                            <div class="mx-2 d-inline-block">
                                <select id="entriesPerPage" class="form-select form-select-sm" aria-label="Entries per page">
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15" selected>15</option>
                                    <option value="25">25</option>
                                </select>
                            </div>
                            entries
                        </div>
                        <div class="ms-auto text-secondary d-flex align-items-center">
                            Search:
                            <div class="ms-2 d-inline-block">
                                <input type="text" id="searchInput" class="form-control form-control-sm" aria-label="Search timesheets">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-hover" id="timesheetsTable">
                        <thead>
                        <tr>
                            <th>Sub-Employee</th>
                            <th>Job Name</th>
                            <th>Total Hours</th>
                            <th>Status</th>
                            <th>Date Submitted</th>
                        </tr>
                        </thead>
                        <tbody id="timesheetsTableBody"></tbody>
                    </table>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <div class="text-muted" id="paginationInfo"></div>
                    <div id="paginationLinks" class="pagination m-0"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const entriesPerPage = document.getElementById('entriesPerPage');
            const searchInput = document.getElementById('searchInput');
            const subcontractorID = '<?php echo htmlspecialchars($subcontractorID); ?>';
            const companyID = '<?php echo htmlspecialchars($companyID); ?>';
            let searchTimeout;

            function fetchTimesheets(page = 1) {
                const perPage = entriesPerPage.value;
                const search = searchInput.value;

                // IMPORTANT: pass company_id so results are scoped to this subcontractor's company
                const url = `../../operations/timesheet_operations.php?action=get_paginated_timesheets&page=${page}&per_page=${perPage}&search=${encodeURIComponent(search)}&role=SubEmployee&company_id=${encodeURIComponent(companyID)}`;

                fetch(url)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            renderTable(data.timesheets);
                            renderPagination(data.pagination);
                        } else {
                            document.getElementById('timesheetsTableBody').innerHTML = `<tr><td colspan="5" class="text-center text-danger">${data.message || 'Failed to load data.'}</td></tr>`;
                        }
                    })
                    .catch(error => {
                        console.error('Fetch Error:', error);
                        document.getElementById('timesheetsTableBody').innerHTML = `<tr><td colspan="5" class="text-center text-danger">An error occurred.</td></tr>`;
                    });
            }

            function renderTable(timesheets) {
                const tableBody = document.getElementById('timesheetsTableBody');
                tableBody.innerHTML = '';

                if (timesheets.length === 0) {
                    tableBody.innerHTML = '<tr><td colspan="5" class="text-center">No timesheets found for your sub-employees.</td></tr>';
                    return;
                }

                timesheets.forEach(ts => {
                    const row = document.createElement('tr');
                    row.style.cursor = 'pointer';
                    row.setAttribute('data-id', ts.timesheetID);

                    let statusBadgeClass = 'bg-secondary-lt';
                    switch(ts.status) {
                        case 'Submitted': statusBadgeClass = 'bg-yellow-lt'; break;
                        case 'Approved': statusBadgeClass = 'bg-green-lt'; break;
                        case 'Rejected': statusBadgeClass = 'bg-red-lt'; break;
                        case 'ProcessedForPayroll':
                        case 'ProcessedForPO':
                            statusBadgeClass = 'bg-blue-lt';
                            break;
                    }

                    const totalHours = (parseFloat(ts.total_regular_hours || 0) + parseFloat(ts.total_overtime_1_5_hours || 0) + parseFloat(ts.total_overtime_2_0_hours || 0)).toFixed(2);

                    const submittedDate = ts.createdAt ? new Date(ts.createdAt).toLocaleDateString('en-AU', { year: 'numeric', month: 'long', day: 'numeric' }) : 'N/A';

                    row.innerHTML = `
                <td>${ts.first_name} ${ts.last_name}</td>
                <td>${ts.job_names || 'N/A'}</td>
                <td>${totalHours}</td>
                <td><span class="badge ${statusBadgeClass}">${ts.status}</span></td>
                <td>${submittedDate}</td>
            `;
                    row.addEventListener('click', () => {
                        window.location.href = `timesheet_view.php?id=${ts.timesheetID}`;
                    });
                    tableBody.appendChild(row);
                });
            }

            function renderPagination(pagination) {
                const paginationInfo = document.getElementById('paginationInfo');
                const paginationLinks = document.getElementById('paginationLinks');
                paginationInfo.textContent = `Showing ${pagination.start} to ${pagination.end} of ${pagination.total} entries`;

                let linksHtml = '<ul class="pagination mb-0">';
                for (let i = 1; i <= pagination.total_pages; i++) {
                    linksHtml += `<li class="page-item ${i === pagination.current_page ? 'active' : ''}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
                }
                linksHtml += '</ul>';
                paginationLinks.innerHTML = linksHtml;

                document.querySelectorAll('#paginationLinks .page-link').forEach(link => {
                    link.addEventListener('click', function (e) {
                        e.preventDefault();
                        const pageNum = parseInt(this.dataset.page, 10);
                        if (pageNum !== pagination.current_page) {
                            fetchTimesheets(pageNum);
                        }
                    });
                });
            }

            entriesPerPage.addEventListener('change', () => fetchTimesheets(1));
            searchInput.addEventListener('input', () => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => fetchTimesheets(1), 300);
            });

            fetchTimesheets();
        });
    </script>

<?php include '../components/footer.php'; ?>