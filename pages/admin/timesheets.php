<?php
include 'header.php';
require_once __DIR__ . '/../../service/TimesheetService.php';
?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <?php
                $pageType = $_GET['type'] ?? 'direct';
                $companyId = $_GET['company_id'] ?? null;

                if ($pageType === 'subcontractor' && !$companyId):
                    $timesheetService = new TimesheetService();
                    $companies = $timesheetService->getSubEmployeeCompaniesWithTimesheets();

                    // Map for status -> property + badge class
                    // ONLY include statuses that need admin attention
                    $statusBadgeMap = [
                            'Draft' => ['field' => 'draft_count', 'class' => 'bg-primary-lt'],
                            'Awaiting Approval' => ['field' => 'submitted_count', 'class' => 'bg-yellow-lt'],
                            'Awaiting PO' => ['field' => 'approved_count', 'class' => 'bg-green-lt'],
                            'Rejected' => ['field' => 'rejected_count', 'class' => 'bg-red-lt'],
                    ];
                    ?>
                    <div class="card-header">
                        <h3 class="card-title">Sub-Employee & Subcontractor Timesheets</h3>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Select a company to view and process its subcontractor (owner) and sub-employees' timesheets.</p>
                        <div class="list-group">
                            <?php if (!empty($companies)): ?>
                                <?php foreach ($companies as $company): ?>
                                    <a href="timesheets.php?type=subcontractor&company_id=<?php echo $company->companyID; ?>" class="list-group-item list-group-item-action">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div><?php echo htmlspecialchars($company->name); ?></div>
                                            <div class="d-flex flex-wrap gap-1 align-items-center">
                                                <?php
                                                // Only show badges for statuses that need attention
                                                foreach ($statusBadgeMap as $statusLabel => $meta):
                                                    $count = (int)($company->{$meta['field']} ?? 0);
                                                    if ($count > 0):
                                                        ?>
                                                        <span class="badge <?php echo $meta['class']; ?>" title="<?php echo htmlspecialchars($statusLabel); ?>">
                                                        <?php echo $count . ' ' . strtolower($statusLabel); ?>
                                                    </span>
                                                    <?php
                                                    endif;
                                                endforeach;

                                                // If no badges were shown, display a neutral message
                                                $hasAnyBadge = false;
                                                foreach ($statusBadgeMap as $statusLabel => $meta) {
                                                    if ((int)($company->{$meta['field']} ?? 0) > 0) {
                                                        $hasAnyBadge = true;
                                                        break;
                                                    }
                                                }
                                                if (!$hasAnyBadge):
                                                    ?>
                                                    <span class="text-muted">All complete</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="list-group-item">No subcontractor or sub-employee timesheets found.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php
                else:
                    ?>
                    <div class="card-header d-flex justify-content-between">
                        <h3 id="pageTitle" class="card-title"></h3>
                        <?php if ($pageType === 'subcontractor' && $companyId): ?>
                            <a href="timesheets.php?type=subcontractor" class="btn btn-outline-primary">
                                <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-arrow-left" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                    <line x1="5" y1="12" x2="19" y2="12" />
                                    <line x1="5" y1="12" x2="11" y2="18" />
                                    <line x1="5" y1="12" x2="11" y2="6" />
                                </svg>
                                Back
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="card-body border-bottom py-3" id="searchAndPaginationControls">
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
                            <tr id="tableHeaders">
                            </tr>
                            </thead>
                            <tbody id="timesheetsTableBody">
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer d-flex align-items-center justify-content-between" id="paginationControls">
                        <div class="text-muted" id="paginationInfo">
                        </div>
                        <div id="paginationLinks" class="pagination m-0">
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const pageType = urlParams.get('type') || 'direct';
            const companyId = urlParams.get('company_id');

            if (pageType !== 'subcontractor' || companyId) {
                const pageTitle = document.getElementById('pageTitle');
                const entriesPerPage = document.getElementById('entriesPerPage');
                const searchInput = document.getElementById('searchInput');
                const tableBody = document.getElementById('timesheetsTableBody');
                const tableHeaders = document.getElementById('tableHeaders');
                const paginationInfo = document.getElementById('paginationInfo');
                const paginationLinks = document.getElementById('paginationLinks');

                let roleFilter = '';
                let titleText = '';
                let searchTimeout;

                switch (pageType) {
                    case 'labour':
                        roleFilter = 'LabourEmployee';
                        titleText = 'Labour Employee Timesheet Overview';
                        break;
                    case 'subcontractor':
                        // NEW: include both SubEmployee and Subcontractor roles
                        roleFilter = 'SubEmployee,Subcontractor';
                        titleText = 'Sub-Employee & Subcontractor Timesheets';
                        break;
                    case 'admin':
                        roleFilter = 'Admin';
                        titleText = 'Admin Timesheets';
                        break;
                    case 'direct':
                    default:
                        roleFilter = 'DirectEmployee';
                        titleText = 'Direct Employee Timesheets';
                        break;
                }

                pageTitle.textContent = titleText;

                tableHeaders.innerHTML = `
                <th>Employee</th>
                <th>Jobs</th>
                <th>Total Regular Hours</th>
                <th>Status</th>
                <th>Week Ending</th>
                <th>Role</th>
            `;

                function fetchTimesheets(page = 1) {
                    let url = `../../operations/timesheet_operations.php?action=get_paginated_timesheets&role=${encodeURIComponent(roleFilter)}`;

                    if (pageType === 'subcontractor') {
                        if (!companyId) {
                            tableBody.innerHTML = '<tr><td colspan="6" class="text-center text-danger">No Company ID provided.</td></tr>';
                            return;
                        }
                        url += `&company_id=${companyId}`;
                    }

                    const perPage = entriesPerPage.value;
                    const search = searchInput.value;
                    url += `&page=${page}&per_page=${perPage}&search=${encodeURIComponent(search)}`;

                    fetch(url)
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                renderTable(data.timesheets);
                                renderPagination(data.pagination);
                            } else {
                                tableBody.innerHTML = `<tr><td colspan="6" class="text-center text-danger">${data.message || 'Failed to load data.'}</td></tr>`;
                            }
                        })
                        .catch(error => {
                            console.error('Fetch Error:', error);
                            tableBody.innerHTML = `<tr><td colspan="6" class="text-center text-danger">An error occurred.</td></tr>`;
                        });
                }

                function renderTable(timesheets) {
                    tableBody.innerHTML = '';
                    if (!timesheets.length) {
                        tableBody.innerHTML = '<tr><td colspan="6" class="text-center">No timesheets found.</td></tr>';
                        return;
                    }

                    timesheets.forEach(ts => {
                        const row = document.createElement('tr');
                        row.style.cursor = 'pointer';

                        let statusBadgeClass = 'bg-secondary-lt';
                        switch (ts.status) {
                            case 'Submitted': statusBadgeClass = 'bg-yellow-lt'; break;
                            case 'Approved': statusBadgeClass = 'bg-green-lt'; break;
                            case 'Rejected': statusBadgeClass = 'bg-red-lt'; break;
                            case 'ProcessedForPayroll': statusBadgeClass = 'bg-blue-lt'; break;
                            case 'ProcessedForPO': statusBadgeClass = 'bg-info-lt'; break;
                            case 'Draft': statusBadgeClass = 'bg-primary-lt'; break;
                        }

                        const weekStartDate = new Date(ts.week_start_date + 'T00:00:00');
                        const weekEndDate = new Date(weekStartDate);
                        weekEndDate.setDate(weekStartDate.getDate() + 6);

                        const weekEndFormatted = weekEndDate.toLocaleDateString('en-AU', { year: 'numeric', month: 'long', day: 'numeric' });

                        const viewPage = 'timesheet_view.php';
                        row.onclick = () => {
                            window.location.href = `${viewPage}?user_id=${ts.userID}&week_start=${ts.week_start_date}`;
                        };

                        row.innerHTML = `
                        <td>${ts.first_name} ${ts.last_name}</td>
                        <td>${ts.job_names || 'N/A'}</td>
                        <td>${parseFloat(ts.total_regular_hours).toFixed(2)}</td>
                        <td><span class="badge ${statusBadgeClass}">${ts.status}</span></td>
                        <td>${weekEndFormatted}</td>
                        <td>${ts.role}</td>
                    `;
                        tableBody.appendChild(row);
                    });
                }

                function renderPagination(pagination) {
                    paginationInfo.textContent = `Showing ${pagination.start} to ${pagination.end} of ${pagination.total} entries`;
                    let linksHtml = '<ul class="pagination mb-0">';

                    linksHtml += `<li class="page-item ${pagination.current_page === 1 ? 'disabled' : ''}">
                        <a class="page-link" href="#" data-page="${pagination.current_page - 1}" aria-label="Previous">
                            &laquo;
                        </a>
                    </li>`;

                    for (let i = 1; i <= pagination.total_pages; i++) {
                        linksHtml += `<li class="page-item ${i === pagination.current_page ? 'active' : ''}">
                            <a class="page-link" href="#" data-page="${i}">${i}</a>
                        </li>`;
                    }

                    linksHtml += `<li class="page-item ${pagination.current_page === pagination.total_pages ? 'disabled' : ''}">
                        <a class="page-link" href="#" data-page="${pagination.current_page + 1}" aria-label="Next">
                            &raquo;
                        </a>
                    </li>`;

                    linksHtml += '</ul>';
                    paginationLinks.innerHTML = linksHtml;

                    document.querySelectorAll('#paginationLinks .page-link').forEach(link => {
                        link.addEventListener('click', function(e) {
                            e.preventDefault();
                            const pageNum = parseInt(this.dataset.page, 10);
                            if (!isNaN(pageNum) && pageNum >= 1 && pageNum <= pagination.total_pages && pageNum !== pagination.current_page) {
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
            }
        });
    </script>
<?php include '../components/footer.php'; ?>