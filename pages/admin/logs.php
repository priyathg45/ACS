<?php
include_once('header.php');

// Restrict to admins only
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}
?>

    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <h2 class="page-title mt-3">System Settings</h2>
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="row g-0">
                    <div class="col-12 col-md-2 border-end">
                        <div class="card-body">
                            <h4 class="subheader">System settings</h4>
                            <div class="list-group list-group-transparent">
                                <a href="./systemsettings.php?setting=xero" class="list-group-item list-group-item-action d-flex align-items-center">Xero Settings</a>
                                <a href="./logs.php" class="list-group-item list-group-item-action d-flex align-items-center active">System Logs</a>
                                <a href="./systemsettings.php?setting=email" class="list-group-item list-group-item-action d-flex align-items-center">Email Settings</a>
                                  <a href="./systemsettings.php?setting=external" class="list-group-item list-group-item-action d-flex align-items-center ">External Settings</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-10 d-flex flex-column">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h3 class="card-title">System Logs</h3>
                        </div>
                        <div class="card-body border-bottom py-3">
                            <div class="d-flex">
                                <div class="text-secondary">
                                    Show
                                    <div class="mx-2 d-inline-block">
                                        <select id="entriesPerPage" class="form-control form-control-sm" aria-label="Entries per page">
                                            <option value="5">5</option>
                                            <option value="10" selected>10</option>
                                            <option value="15">15</option>
                                        </select>
                                    </div>
                                    entries
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" id="logsTable">
                                    <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Table</th>
                                        <th>Operation</th>
                                        <th>User</th>
                                        <th>Date/Time</th>
                                        <th>New Data</th>
                                        <th>Additional Info</th>
                                    </tr>
                                    </thead>
                                    <tbody id="logsTableBody">
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer d-flex justify-content-between align-items-center">
                            <div id="paginationInfo" class="text-muted">
                                Showing 0 to 0 of 0 entries
                            </div>
                            <div class="pagination m-0 ms-auto" id="pagination">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            let currentPage = 1;
            let perPage = 10;

            function fetchLogs(page, entries) {
                fetch(`../../operations/systemlog_operations.php?action=get_paginated_logs&page=${page}&per_page=${entries}`, {
                    method: 'GET',
                    cache: 'no-store',
                    headers: {
                        'Cache-Control': 'no-cache, no-store, must-revalidate',
                        'Pragma': 'no-cache',
                        'Expires': '0'
                    }
                })
                    .then(response => {
                        if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            const logs = data.logs;
                            const totalLogs = data.totalLogs;
                            const totalPages = Math.ceil(totalLogs / perPage);
                            const start = (page - 1) * perPage + 1;
                            const end = Math.min(page * perPage, totalLogs);

                            // Populate table
                            const tbody = document.getElementById('logsTableBody');
                            tbody.innerHTML = '';
                            logs.forEach(log => {
                                const operationClass = {
                                    'INSERT': 'bg-green-lt',
                                    'UPDATE': 'bg-blue-lt',
                                    'DELETE': 'bg-red-lt',
                                    'LOGIN': 'bg-yellow-lt',
                                    'CREATE': 'bg-indigo-lt'
                                }[log.Operation] || 'bg-gray-lt';

                                const row = `
                            <tr>
                                <td>${log.LogID}</td>
                                <td>${log.TableName}</td>
                                <td><span class="badge ${operationClass}">${log.Operation}</span></td>
                                <td>${log.UserFullName}</td>
                                <td>${new Date(log.LogDateTime).toLocaleDateString('en-AU', {
                                    day: '2-digit',
                                    month: '2-digit',
                                    year: 'numeric'
                                })} ${new Date(log.LogDateTime).toLocaleTimeString('en-US', {
                                    hour: 'numeric',
                                    minute: 'numeric',
                                    hour12: true
                                })}</td>
                                <td>${log.NewData ? `<pre class="small">${log.NewData.substring(0, 50)}${log.NewData.length > 50 ? '...' : ''}</pre>` : '-'}</td>
                                <td>${log.AdditionalInfo || '-'}</td>
                            </tr>`;
                                tbody.innerHTML += row;
                            });

                            // Update pagination info
                            document.getElementById('paginationInfo').textContent = `Showing ${start} to ${end} of ${totalLogs} entries`;

                            // Build pagination
                            let paginationHtml = `
                        <ul class="pagination">
                            <li class="page-item ${page <= 1 ? 'disabled' : ''}">
                                <a class="page-link" href="#" data-page="${page - 1}" tabindex="-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                        <path d="M15 6l-6 6l6 6" />
                                    </svg>
                                    prev
                                </a>
                            </li>`;

                            // Smart pagination: show limited number of pages
                            const maxPagesToShow = 5; // Number of page buttons to show around current page
                            const sidePages = 2; // Pages to show on each side of current page

                            let startPage = Math.max(1, page - sidePages);
                            let endPage = Math.min(totalPages, page + sidePages);

                            // Always show first page
                            if (startPage > 1) {
                                paginationHtml += `
                            <li class="page-item ${1 === page ? 'active' : ''}">
                                <a class="page-link" href="#" data-page="1">1</a>
                            </li>`;

                                // Add ellipsis if there's a gap
                                if (startPage > 2) {
                                    paginationHtml += `
                            <li class="page-item disabled">
                                <a class="page-link" href="#" tabindex="-1">...</a>
                            </li>`;
                                }
                            }

                            // Show pages around current page
                            for (let i = startPage; i <= endPage; i++) {
                                paginationHtml += `
                            <li class="page-item ${i === page ? 'active' : ''}">
                                <a class="page-link" href="#" data-page="${i}">${i}</a>
                            </li>`;
                            }

                            // Always show last page
                            if (endPage < totalPages) {
                                // Add ellipsis if there's a gap
                                if (endPage < totalPages - 1) {
                                    paginationHtml += `
                            <li class="page-item disabled">
                                <a class="page-link" href="#" tabindex="-1">...</a>
                            </li>`;
                                }

                                paginationHtml += `
                            <li class="page-item ${totalPages === page ? 'active' : ''}">
                                <a class="page-link" href="#" data-page="${totalPages}">${totalPages}</a>
                            </li>`;
                            }
                            paginationHtml += `
                            <li class="page-item ${page >= totalPages ? 'disabled' : ''}">
                                <a class="page-link" href="#" data-page="${page + 1}">
                                    next
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                        <path d="M9 6l6 6l-6 6" />
                                    </svg>
                                </a>
                            </li>
                        </ul>`;

                            document.getElementById('pagination').innerHTML = paginationHtml;

                            // Add event listeners to pagination links
                            document.querySelectorAll('.pagination a').forEach(link => {
                                link.addEventListener('click', function (e) {
                                    e.preventDefault();
                                    const newPage = parseInt(this.getAttribute('data-page'));
                                    if (newPage && !this.parentElement.classList.contains('disabled')) {
                                        currentPage = newPage;
                                        fetchLogs(currentPage, perPage);
                                    }
                                });
                            });
                        } else {
                            throw new Error(data.message || 'Failed to load logs');
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching logs:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Logs Load Error',
                            text: error.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                    });
            }

            // Initial fetch
            fetchLogs(currentPage, perPage);

            // Handle entries per page change
            document.getElementById('entriesPerPage').addEventListener('change', function () {
                perPage = parseInt(this.value);
                currentPage = 1;
                fetchLogs(currentPage, perPage);
            });
        });
    </script>

<?php include_once('../components/footer.php'); ?>