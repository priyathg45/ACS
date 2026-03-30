<?php include 'header.php'; ?>
    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Invoice Management</h3>
                    <a href="invoice_generator.php" class="btn btn-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 5l0 14" /><path d="M5 12l14 0" /></svg>
                        New Invoice
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-hover">
                        <thead>
                        <tr>
                            <th>Invoice #</th>
                            <th>Client</th>
                            <th>Date</th>
                            <th class="text-end">Total</th>
                            <th>Status</th>
                        </tr>
                        </thead>
                        <tbody id="invoicesTableBody"></tbody>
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
            const tableBody = document.getElementById('invoicesTableBody');
            const paginationInfo = document.getElementById('paginationInfo');
            const paginationLinks = document.getElementById('paginationLinks');

            function fetchInvoices(page = 1) {
                tableBody.innerHTML = '<tr><td colspan="5" class="text-center">Loading...</td></tr>';
                fetch(`../../operations/invoice_operations.php?action=get_invoices&page=${page}`)
                    .then(response => {
                        console.log('Fetch invoices response status:', response.status);
                        if (!response.ok) {
                            throw new Error(`HTTP error! Status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        console.log('Fetch invoices response:', data);
                        if (data.success) {
                            renderTable(data.invoices);
                            renderPagination(data.pagination);
                        } else {
                            tableBody.innerHTML = `<tr><td colspan="5" class="text-center text-danger">${data.message || 'Failed to load data.'}</td></tr>`;
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching invoices:', error);
                        tableBody.innerHTML = `<tr><td colspan="5" class="text-center text-danger">An error occurred while loading data: ${error.message}</td></tr>`;
                    });
            }

            function renderTable(invoices) {
                tableBody.innerHTML = '';
                if (!invoices || invoices.length === 0) {
                    tableBody.innerHTML = '<tr><td colspan="5" class="text-center">No invoices found.</td></tr>';
                    return;
                }

                invoices.forEach(invoice => {
                    console.log('Rendering invoice:', invoice);
                    if (!invoice || !invoice.invoice_id) {
                        console.error('Invalid invoice object:', invoice);
                        return;
                    }

                    const row = document.createElement('tr');
                    row.style.cursor = 'pointer';
                    row.onclick = () => { window.location.href = `viewinvoice.php?id=${invoice.invoice_id}`; };

                    let statusBadgeClass = 'bg-secondary-lt';
                    let statusDisplay = invoice.status || 'UNKNOWN';
                    switch(statusDisplay) {
                        case 'DRAFT': statusBadgeClass = 'bg-yellow-lt'; break;
                        case 'SENT_TO_XERO': statusBadgeClass = 'bg-green-lt'; break;
                        case 'PAID': statusBadgeClass = 'bg-blue-lt'; break;
                    }
                    if (statusDisplay !== 'UNKNOWN') {
                        statusDisplay = statusDisplay.replace('_', ' ');
                    }

                    row.innerHTML = `
                        <td>${invoice.invoice_number || 'N/A'}</td>
                        <td>${invoice.client_name || 'Unknown Client'}</td>
                        <td>${formatDate(invoice.invoice_date)}</td>
                        <td class="text-end">$${parseFloat(invoice.total_amount || 0).toFixed(2)}</td>
                        <td><span class="badge ${statusBadgeClass}">${statusDisplay}</span></td>
                    `;
                    tableBody.appendChild(row);
                });
            }

            function renderPagination(pagination) {
                if (!pagination || !pagination.total_pages || pagination.total_pages <= 1) {
                    paginationInfo.innerHTML = '';
                    paginationLinks.innerHTML = '';
                    return;
                }
                paginationInfo.textContent = `Page ${pagination.current_page} of ${pagination.total_pages}`;
                paginationLinks.innerHTML = '';
                for (let i = 1; i <= pagination.total_pages; i++) {
                    const li = document.createElement('li');
                    li.className = `page-item ${i === pagination.current_page ? 'active' : ''}`;
                    li.innerHTML = `<a class="page-link" href="#" onclick="event.preventDefault(); fetchInvoices(${i});">${i}</a>`;
                    paginationLinks.appendChild(li);
                }
            }

            function formatDate(dateString) {
                if (!dateString) return 'N/A';
                return new Date(dateString + 'T00:00:00').toLocaleDateString('en-AU', { dateStyle: 'medium' });
            }

            fetchInvoices(1);
        });
    </script>
<?php include '../components/footer.php'; ?>