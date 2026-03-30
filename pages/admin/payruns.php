<?php include 'header.php'; ?>
    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Payroll Runs</h3>
                </div>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-hover" id="payRunsTable">
                        <thead>
                        <tr>
                            <th>Pay Period</th>
                            <th>Payment Date</th>
                            <th>Payslips</th>
                            <th>Gross Amount</th>
                            <th>Status</th>
                            <th>Xero ID</th>
                        </tr>
                        </thead>
                        <tbody id="payRunsTableBody">
                        </tbody>
                    </table>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <div id="paginationInfo" class="text-muted"></div>
                    <div id="paginationLinks" class="pagination m-0"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const tableBody = document.getElementById('payRunsTableBody');
            const paginationInfo = document.getElementById('paginationInfo');
            const paginationLinks = document.getElementById('paginationLinks');

            function fetchPayRuns(page = 1) {
                tableBody.innerHTML = '<tr><td colspan="6" class="text-center">Loading...</td></tr>';
                fetch(`../../operations/payrun_operations.php?action=get_paginated_pay_runs&page=${page}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            renderTable(data.payRuns);
                            renderPagination(data.pagination);
                        } else {
                            tableBody.innerHTML = `<tr><td colspan="6" class="text-center text-danger">${data.message}</td></tr>`;
                        }
                    })
                    .catch(error => {
                        tableBody.innerHTML = `<tr><td colspan="6" class="text-center text-danger">Failed to load data.</td></tr>`;
                        console.error('Fetch Error:', error);
                    });
            }

            function renderTable(payRuns) {
                tableBody.innerHTML = '';
                if (payRuns.length === 0) {
                    tableBody.innerHTML = '<tr><td colspan="6" class="text-center">No pay runs found.</td></tr>';
                    return;
                }

                payRuns.forEach(run => {
                    const row = document.createElement('tr');
                    row.style.cursor = 'pointer';
                    row.onclick = () => { window.location.href = `viewpayrun.php?id=${run.pay_run_id}`; };

                    let statusBadge = `<span class="badge bg-secondary-lt">${run.status}</span>`;
                    if (run.status === 'PROCESSED_LOCALLY') statusBadge = `<span class="badge bg-yellow-lt">Ready to Process</span>`;
                    if (run.status === 'SENT_TO_XERO') statusBadge = `<span class="badge bg-green-lt">Sent to Xero</span>`;

                    row.innerHTML = `
                <td>${formatDate(run.period_start_date)} - ${formatDate(run.period_end_date)}</td>
                <td>${formatDate(run.payment_date)}</td>
                <td>${run.payslip_count}</td>
                <td>$${parseFloat(run.total_gross || 0).toFixed(2)}</td>
                <td>${statusBadge}</td>
                <td>${run.xero_pay_run_id || 'N/A'}</td>
            `;
                    tableBody.appendChild(row);
                });
            }

            function renderPagination(pagination) {
                paginationInfo.textContent = `Page ${pagination.current_page} of ${pagination.total_pages}`;
                paginationLinks.innerHTML = ''; // Clear old links

                for (let i = 1; i <= pagination.total_pages; i++) {
                    const li = document.createElement('li');
                    li.className = `page-item ${i === pagination.current_page ? 'active' : ''}`;
                    const a = document.createElement('a');
                    a.className = 'page-link';
                    a.href = '#';
                    a.textContent = i;
                    a.onclick = (e) => {
                        e.preventDefault();
                        fetchPayRuns(i);
                    };
                    li.appendChild(a);
                    paginationLinks.appendChild(li);
                }
            }

            function formatDate(dateString) {
                if (!dateString) return 'N/A';
                const date = new Date(dateString + 'T00:00:00');
                const day = String(date.getDate()).padStart(2, '0');
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const year = date.getFullYear();
                return `${day}–${month}–${year}`;
            }

            fetchPayRuns();
        });
    </script>
<?php include '../components/footer.php'; ?>