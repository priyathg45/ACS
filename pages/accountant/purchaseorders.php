<?php include 'header.php'; ?>
    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Purchase Orders</h3>
                </div>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-hover">
                        <thead>
                        <tr>
                            <th>PO Number</th>
                            <th>Subcontractor</th>
                            <th>Date</th>
                            <th class="text-end">Total Amount</th>
                            <th>Status</th>
                        </tr>
                        </thead>
                        <tbody id="poTableBody"></tbody>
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
            const tableBody = document.getElementById('poTableBody');
            const paginationInfo = document.getElementById('paginationInfo');
            const paginationLinks = document.getElementById('paginationLinks');

            function fetchPurchaseOrders(page = 1) {
                tableBody.innerHTML = '<tr><td colspan="5" class="text-center">Loading...</td></tr>';
                fetch(`../../operations/po_operations.php?action=get_purchase_orders&page=${page}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            renderTable(data.purchaseOrders);
                            renderPagination(data.pagination);
                        } else {
                            tableBody.innerHTML = `<tr><td colspan="5" class="text-center text-danger">${data.message || 'Failed to load data.'}</td></tr>`;
                        }
                    })
                    .catch(error => {
                        tableBody.innerHTML = `<tr><td colspan="5" class="text-center text-danger">An error occurred while loading data.</td></tr>`;
                    });
            }

            function renderTable(purchaseOrders) {
                tableBody.innerHTML = '';
                if (!purchaseOrders || purchaseOrders.length === 0) {
                    tableBody.innerHTML = '<tr><td colspan="5" class="text-center">No Purchase Orders found.</td></tr>';
                    return;
                }

                purchaseOrders.forEach(po => {
                    const row = document.createElement('tr');
                    row.style.cursor = 'pointer';
                    row.onclick = () => { window.location.href = `viewpo.php?id=${po.purchase_order_id}`; };

                    let statusBadgeClass = 'bg-secondary-lt';
                    switch(po.status) {
                        case 'DRAFT': statusBadgeClass = 'bg-yellow-lt'; break;
                        case 'SENT_TO_XERO': statusBadgeClass = 'bg-green-lt'; break;
                        case 'PAID': statusBadgeClass = 'bg-blue-lt'; break;
                    }

                    row.innerHTML = `
                <td>${po.po_number}</td>
                <td>${po.company_name}</td>
                <td>${formatDate(po.po_date)}</td>
                <td class="text-end">$${parseFloat(po.total_amount || 0).toFixed(2)}</td>
                <td><span class="badge ${statusBadgeClass}">${po.status}</span></td>
            `;
                    tableBody.appendChild(row);
                });
            }

            function renderPagination(pagination) {
                if (!pagination || pagination.total_pages <= 1) {
                    paginationInfo.innerHTML = '';
                    paginationLinks.innerHTML = '';
                    return;
                }
                paginationInfo.textContent = `Page ${pagination.current_page} of ${pagination.total_pages}`;
                paginationLinks.innerHTML = ''; // Clear old links
                for (let i = 1; i <= pagination.total_pages; i++) {
                    const li = document.createElement('li');
                    li.className = `page-item ${i === pagination.current_page ? 'active' : ''}`;
                    li.innerHTML = `<a class="page-link" href="#">${i}</a>`;
                    li.querySelector('a').onclick = (e) => { e.preventDefault(); fetchPurchaseOrders(i); };
                    paginationLinks.appendChild(li);
                }
            }

            function formatDate(dateString) {
                if (!dateString) return 'N/A';
                const options = { year: 'numeric', month: 'short', day: 'numeric' };
                return new Date(dateString + 'T00:00:00').toLocaleDateString('en-AU', options);
            }

            fetchPurchaseOrders(1);
        });
    </script>
<?php include '../components/footer.php'; ?>