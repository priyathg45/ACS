<?php include 'header.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .sortable {
            cursor: pointer;
        }
        .sortable:hover {
            background-color: #f5f7fb;
        }
        .sort-indicator {
            margin-left: 5px;
        }
    </style>
    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Purchase Orders by Company</h3>
                </div>
                <div class="card-body border-bottom py-3">
                    <div class="d-flex">
                        <div class="ms-auto text-muted">
                            Search:
                            <div class="ms-2 d-inline-block">
                                <input type="text" id="searchInput" class="form-control form-control-sm" aria-label="Search">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-vcenter card-table table-hover" id="subEmployeeCompaniesTable">
                            <thead>
                            <tr>
                                <th class="sortable" data-column="company_name" data-sort-dir="asc">Company <span class="sort-indicator"></span></th>
                                <th class="sortable" data-column="po_date" data-sort-dir="desc">PO Date <span class="sort-indicator"></span></th>
                                <th class="sortable" data-column="job_names" data-sort-dir="asc">Job Names <span class="sort-indicator"></span></th>
                                <th class="text-end sortable" data-column="total_amount" data-sort-dir="asc">Total Amount <span class="sort-indicator"></span></th>
                                <th class="sortable" data-column="status" data-sort-dir="asc">Status <span class="sort-indicator"></span></th>
                            </tr>
                            </thead>
                            <tbody id="subEmployeeCompaniesTableBody">
                            <tr><td colspan="5" class="text-center">Loading companies...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <div id="paginationInfo" class="text-muted"></div>
                    <nav aria-label="Page navigation">
                        <ul class="pagination m-0" id="paginationLinks"></ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const tableBodyEl = document.getElementById('subEmployeeCompaniesTableBody');
            const paginationInfoEl = document.getElementById('paginationInfo');
            const paginationLinksEl = document.getElementById('paginationLinks');
            const searchInput = document.getElementById('searchInput');
            const headers = document.querySelectorAll('#subEmployeeCompaniesTable .sortable');

            let allData = [];
            let currentSortColumn = 'po_date';
            let currentSortDir = 'desc';

            function fetchPurchaseOrders(page = 1) {
                tableBodyEl.innerHTML = '<tr><td colspan="5" class="text-center">Loading purchase orders...</td></tr>';
                fetch(`../../operations/po_operations.php?action=get_paginated_subemployee_pos&page=${page}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            allData = data.subemployeeCompanies || [];
                            sortAndRenderData();
                            renderPagination(data.pagination);
                        } else {
                            tableBodyEl.innerHTML = `<tr><td colspan="5" class="text-center text-danger">Error: ${data.message || 'Failed to load purchase orders.'}</td></tr>`;
                            console.error('Fetch error:', data.message);
                        }
                    })
                    .catch(error => {
                        tableBodyEl.innerHTML = `<tr><td colspan="5" class="text-center text-danger">An error occurred while loading data: ${error.message}</td></tr>`;
                        console.error('Fetch Error:', error);
                    });
            }

            function sortAndRenderData() {
                sortData(currentSortColumn, currentSortDir);
                applySearchFilter();
                updateSortIndicators();
            }

            function renderTable(dataToRender) {
                tableBodyEl.innerHTML = '';
                if (dataToRender.length === 0) {
                    tableBodyEl.innerHTML = '<tr><td colspan="5" class="text-center">No matching records found.</td></tr>';
                    return;
                }

                dataToRender.forEach(item => {
                    const row = document.createElement('tr');
                    const hasValidCompanyId = item.company_id && /^\d+$/.test(String(item.company_id));

                    row.style.cursor = hasValidCompanyId ? 'pointer' : 'default';

                    if (hasValidCompanyId) {
                        let targetUrl = `viewpo.php?company_id=${item.company_id}`;
                        if (item.po_date) {
                            targetUrl += `&po_date=${encodeURIComponent(item.po_date)}`;
                        }
                        row.onclick = () => window.location.href = targetUrl;
                    } else {
                        row.title = 'No linked company for this record';
                    }

                    let statusBadgeClass = 'bg-secondary-lt';
                    switch ((item.status || '').toUpperCase()) {
                        case 'DRAFT': statusBadgeClass = 'bg-yellow-lt'; break;
                        case 'SENT_TO_XERO': statusBadgeClass = 'bg-green-lt'; break;
                        case 'PAID': statusBadgeClass = 'bg-blue-lt'; break;
                    }

                    const poDateDisplay = item.po_date ? formatDate(item.po_date) : 'N/A';
                    const totalAmount = `$${parseFloat(item.total_amount || 0).toFixed(2)}`;
                    const jobNames = item.job_names || 'N/A';

                    row.innerHTML = `
                        <td>${item.company_name || 'N/A'}</td>
                        <td>${poDateDisplay}</td>
                        <td>${jobNames}</td>
                        <td class="text-end">${totalAmount}</td>
                        <td><span class="badge ${statusBadgeClass}">${item.status || 'N/A'}</span></td>
                    `;
                    tableBodyEl.appendChild(row);
                });

            }

            function applySearchFilter() {
                const searchTerm = searchInput.value.toLowerCase();
                const filteredData = searchTerm
                    ? allData.filter(item =>
                        Object.values(item).some(val =>
                            String(val).toLowerCase().includes(searchTerm)
                        )
                    )
                    : allData;
                renderTable(filteredData);
            }

            searchInput.addEventListener('input', applySearchFilter);

            headers.forEach(header => {
                header.addEventListener('click', () => {
                    const column = header.dataset.column;
                    if (currentSortColumn === column) {
                        currentSortDir = currentSortDir === 'asc' ? 'desc' : 'asc';
                    } else {
                        currentSortColumn = column;
                        currentSortDir = header.dataset.sortDir;
                    }
                    sortAndRenderData();
                });
            });

            function sortData(column, direction) {
                allData.sort((a, b) => {
                    let valA = a[column];
                    let valB = b[column];

                    if (column === 'po_date') {
                        valA = valA ? new Date(valA) : new Date(0);
                        valB = valB ? new Date(valB) : new Date(0);
                    } else if (column === 'total_amount') {
                        valA = parseFloat(valA || 0);
                        valB = parseFloat(valB || 0);
                    } else {
                        valA = String(valA || '').toLowerCase();
                        valB = String(valB || '').toLowerCase();
                    }

                    if (valA < valB) return direction === 'asc' ? -1 : 1;
                    if (valA > valB) return direction === 'asc' ? 1 : -1;
                    return 0;
                });
            }

            function updateSortIndicators() {
                headers.forEach(header => {
                    const indicator = header.querySelector('.sort-indicator');
                    if (header.dataset.column === currentSortColumn) {
                        indicator.textContent = currentSortDir === 'asc' ? '▲' : '▼';
                    } else {
                        indicator.textContent = '';
                    }
                });
            }

            function renderPagination(pagination) {
                paginationInfoEl.textContent = '';
                paginationLinksEl.innerHTML = '';
                if (!pagination || pagination.total_pages <= 1) {
                    return;
                }

                paginationInfoEl.textContent = `Page ${pagination.current_page} of ${pagination.total_pages} (${pagination.total} company-week rows)`;

                for (let i = 1; i <= pagination.total_pages; i++) {
                    const li = document.createElement('li');
                    li.className = `page-item ${i === pagination.current_page ? 'active' : ''}`;
                    const a = document.createElement('a');
                    a.className = 'page-link';
                    a.href = '#';
                    a.textContent = i;
                    a.onclick = (e) => {
                        e.preventDefault();
                        fetchPurchaseOrders(i);
                    };
                    li.appendChild(a);
                    paginationLinksEl.appendChild(li);
                }
            }

            function formatDate(dateString) {
                if (!dateString) return 'N/A';
                const options = { year: 'numeric', month: 'long', day: 'numeric' };
                return new Date(dateString + 'T00:00:00').toLocaleDateString('en-AU', options);
            }

            fetchPurchaseOrders();
        });
    </script>
<?php include '../components/footer.php'; ?>