<?php include_once('header.php'); ?>

    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Job Summary Report</h3>
                    <div class="btn-list">
                        <a href="#" class="btn btn-primary d-none d-sm-inline-block" onclick="exportJobSummaryReport()">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                <path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2"/>
                                <path d="M7 11l5 5l5 -5"/>
                                <path d="M12 4l0 12"/>
                            </svg>
                            Export Report
                        </a>
                        <a href="#" class="btn btn-primary d-sm-none btn-icon" onclick="exportJobSummaryReport()" aria-label="Export Report">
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
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Select Job</label>
                            <select id="jobSelect" class="form-select">
                                <option value="">Select a job...</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="card card-sm mb-4 mx-3">
                        <div class="card-header">
                            <h4 class="card-title">Pay Runs</h4>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-hover" id="payRunsTable">
                                <thead>
                                <tr>
                                    <th>Pay Run ID</th>
                                    <th>Period Start</th>
                                    <th>Period End</th>
                                    <th>Payment Date</th>
                                    <th>Status</th>
                                    <th class="text-end">Gross Amount</th>
                                </tr>
                                </thead>
                                <tbody id="payRunsBody">
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Select a job to view pay runs</td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card card-sm mb-4 mx-3">
                        <div class="card-header">
                            <h4 class="card-title">Purchase Orders</h4>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-hover" id="purchaseOrdersTable">
                                <thead>
                                <tr>
                                    <th>PO Number</th>
                                    <th>Company</th>
                                    <th>PO Date</th>
                                    <th>Status</th>
                                    <th class="text-end">Subtotal</th>
                                    <th class="text-end">GST Amount</th>
                                    <th class="text-end">Total Amount</th>
                                </tr>
                                </thead>
                                <tbody id="purchaseOrdersBody">
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Select a job to view purchase orders</td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card card-sm mb-4 mx-3">
                        <div class="card-header">
                            <h4 class="card-title">Invoices</h4>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-hover" id="invoicesTable">
                                <thead>
                                <tr>
                                    <th>Invoice Number</th>
                                    <th>Client Company</th>
                                    <th>Invoice Date</th>
                                    <th>Due Date</th>
                                    <th>Status</th>
                                    <th class="text-end">Subtotal</th>
                                    <th class="text-end">GST Amount</th>
                                    <th class="text-end">Total Amount</th>
                                </tr>
                                </thead>
                                <tbody id="invoicesBody">
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">Select a job to view invoices</td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .table-responsive {
            margin-bottom: 0; /* Remove extra margin */
        }
        .card-sm .table {
            margin-bottom: 0; /* Remove default table margin inside card */
        }
        .table th, .table td {
            vertical-align: middle;
            white-space: nowrap; /* Prevent wrapping in table cells */
        }
        .status-badge {
            font-size: 0.75rem; /* Make badges slightly smaller */
            padding: .25em .5em;
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Helper function to get badge class based on status
        function getStatusBadgeClass(status) {
            switch (status?.toUpperCase()) {
                case 'COMPLETED':
                case 'PAID':
                case 'APPROVED':
                    return 'bg-success-lt';
                case 'PENDING':
                case 'DRAFT':
                    return 'bg-warning-lt';
                case 'REJECTED':
                case 'CANCELLED':
                case 'OVERDUE':
                    return 'bg-danger-lt';
                default:
                    return 'bg-secondary-lt';
            }
        }

        async function loadJobs() {
            try {
                const response = await fetch('../../operations/report_operations.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'action=get_jobs_list'
                });
                const data = await response.json();
                const jobSelect = document.getElementById('jobSelect');
                jobSelect.innerHTML = '<option value="">Select a job...</option>'; // Reset options

                if (data.success && data.data && data.data.length > 0) {
                    data.data.forEach(job => {
                        const option = document.createElement('option');
                        option.value = job.jobID;
                        option.textContent = job.title;
                        jobSelect.appendChild(option);
                    });
                } else {
                    console.warn('No jobs found or error fetching jobs:', data.message);
                    jobSelect.innerHTML += '<option value="">No jobs available</option>';
                    Swal.fire({
                        icon: 'info',
                        title: 'No Jobs',
                        text: data.message || 'No jobs could be loaded. Please check the backend.',
                    });
                }
            } catch (error) {
                console.error('Error loading jobs:', error);
                document.getElementById('jobSelect').innerHTML = '<option value="">Error loading jobs</option>';
                Swal.fire({
                    icon: 'error',
                    title: 'Network Error',
                    text: 'An error occurred while loading the list of jobs. Please try again.',
                });
            }
        }

        async function loadJobSummary(jobID) {
            const payRunsBody = document.getElementById('payRunsBody');
            const purchaseOrdersBody = document.getElementById('purchaseOrdersBody');
            const invoicesBody = document.getElementById('invoicesBody');

            // Set loading state for all tables
            payRunsBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2" role="status"></div> Loading pay runs...</td></tr>';
            purchaseOrdersBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2" role="status"></div> Loading purchase orders...</td></tr>';
            invoicesBody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2" role="status"></div> Loading invoices...</td></tr>';

            if (!jobID) {
                payRunsBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Select a job to view pay runs</td></tr>';
                purchaseOrdersBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Select a job to view purchase orders</td></tr>';
                invoicesBody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">Select a job to view invoices</td></tr>';
                return;
            }

            try {
                const response = await fetch('../../operations/report_operations.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=get_job_summary&job_id=${jobID}`
                });
                const data = await response.json();

                if (data.success && data.data) {
                    // Render Pay Runs
                    payRunsBody.innerHTML = ''; // Clear loading message
                    if (data.data.pay_runs.length > 0) {
                        data.data.pay_runs.forEach(row => {
                            const tr = document.createElement('tr');
                            tr.innerHTML = `
                                <td>${row.pay_run_id || 'N/A'}</td>
                                <td>${row.period_start_date || 'N/A'}</td>
                                <td>${row.period_end_date || 'N/A'}</td>
                                <td>${row.payment_date || 'N/A'}</td>
                                <td><span class="badge status-badge ${getStatusBadgeClass(row.status)}">${row.status || 'N/A'}</span></td>
                                <td class="text-end">$${parseFloat(row.gross_amount || 0).toFixed(2)}</td>
                            `;
                            payRunsBody.appendChild(tr);
                        });
                    } else {
                        payRunsBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No pay runs found for this job.</td></tr>';
                    }

                    // Render Purchase Orders
                    purchaseOrdersBody.innerHTML = ''; // Clear loading message
                    if (data.data.purchase_orders.length > 0) {
                        data.data.purchase_orders.forEach(row => {
                            const tr = document.createElement('tr');
                            tr.innerHTML = `
                                <td>${row.po_number || 'N/A'}</td>
                                <td>${row.company_name || 'N/A'}</td>
                                <td>${row.po_date || 'N/A'}</td>
                                <td><span class="badge status-badge ${getStatusBadgeClass(row.status)}">${row.status || 'N/A'}</span></td>
                                <td class="text-end">$${parseFloat(row.subtotal || 0).toFixed(2)}</td>
                                <td class="text-end">$${parseFloat(row.gst_amount || 0).toFixed(2)}</td>
                                <td class="text-end">$${parseFloat(row.total_amount || 0).toFixed(2)}</td>
                            `;
                            purchaseOrdersBody.appendChild(tr);
                        });
                    } else {
                        purchaseOrdersBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">No purchase orders found for this job.</td></tr>';
                    }

                    // Render Invoices
                    invoicesBody.innerHTML = ''; // Clear loading message
                    if (data.data.invoices.length > 0) {
                        data.data.invoices.forEach(row => {
                            const tr = document.createElement('tr');
                            tr.innerHTML = `
                                <td>${row.invoice_number || 'N/A'}</td>
                                <td>${row.company_name || 'N/A'}</td>
                                <td>${row.invoice_date || 'N/A'}</td>
                                <td>${row.due_date || 'N/A'}</td>
                                <td><span class="badge status-badge ${getStatusBadgeClass(row.status)}">${row.status || 'N/A'}</span></td>
                                <td class="text-end">$${parseFloat(row.subtotal || 0).toFixed(2)}</td>
                                <td class="text-end">$${parseFloat(row.gst_amount || 0).toFixed(2)}</td>
                                <td class="text-end">$${parseFloat(row.total_amount || 0).toFixed(2)}</td>
                            `;
                            invoicesBody.appendChild(tr);
                        });
                    } else {
                        invoicesBody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">No invoices found for this job.</td></tr>';
                    }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Report Error',
                        text: data.message || 'Failed to load job summary data.',
                    });
                    payRunsBody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Error loading pay runs.</td></tr>';
                    purchaseOrdersBody.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-4">Error loading purchase orders.</td></tr>';
                    invoicesBody.innerHTML = '<tr><td colspan="8" class="text-center text-danger py-4">Error loading invoices.</td></tr>';
                }
            } catch (error) {
                console.error('Error loading job summary:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Network Error',
                    text: 'An error occurred while fetching job summary. Please try again.',
                });
                payRunsBody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">An error occurred while loading pay runs.</td></tr>';
                purchaseOrdersBody.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-4">An error occurred while loading purchase orders.</td></tr>';
                invoicesBody.innerHTML = '<tr><td colspan="8" class="text-center text-danger py-4">An error occurred while loading invoices.</td></tr>';
            }
        }

        function exportJobSummaryReport() {
            const jobSelect = document.getElementById('jobSelect');
            const jobTitle = jobSelect.options[jobSelect.selectedIndex]?.text || 'Job Summary';
            if (!jobSelect.value) {
                Swal.fire({
                    icon: 'warning',
                    title: 'No Job Selected',
                    text: 'Please select a job before attempting to export the report.',
                });
                return;
            }

            let csv = [];

            // Pay Runs
            csv.push(`"${jobTitle} - Pay Runs"`);
            csv.push('"Pay Run ID","Period Start","Period End","Payment Date","Status","Gross Amount"');
            const payRunsRows = document.getElementById('payRunsBody').querySelectorAll('tr');
            if (payRunsRows.length === 1 && payRunsRows[0].querySelector('.spinner-border')) {
                csv.push('"Loading data..."'); // If still loading
            } else if (payRunsRows.length === 1 && payRunsRows[0].textContent.includes('No pay runs found')) {
                csv.push('"No pay runs found for this job."');
            } else {
                payRunsRows.forEach(row => {
                    const cols = Array.from(row.cells).map(cell => `"${cell.textContent.trim().replace(/"/g, '""')}"`);
                    csv.push(cols.join(','));
                });
            }


            // Add an empty row for separation
            csv.push('');

            // Purchase Orders
            csv.push(`"${jobTitle} - Purchase Orders"`);
            csv.push('"PO Number","Company","PO Date","Status","Subtotal","GST Amount","Total Amount"');
            const poRows = document.getElementById('purchaseOrdersBody').querySelectorAll('tr');
            if (poRows.length === 1 && poRows[0].querySelector('.spinner-border')) {
                csv.push('"Loading data..."');
            } else if (poRows.length === 1 && poRows[0].textContent.includes('No purchase orders found')) {
                csv.push('"No purchase orders found for this job."');
            } else {
                poRows.forEach(row => {
                    const cols = Array.from(row.cells).map(cell => `"${cell.textContent.trim().replace(/"/g, '""')}"`);
                    csv.push(cols.join(','));
                });
            }


            // Add an empty row for separation
            csv.push('');

            // Invoices
            csv.push(`"${jobTitle} - Invoices"`);
            csv.push('"Invoice Number","Client Company","Invoice Date","Due Date","Status","Subtotal","GST Amount","Total Amount"');
            const invoiceRows = document.getElementById('invoicesBody').querySelectorAll('tr');
            if (invoiceRows.length === 1 && invoiceRows[0].querySelector('.spinner-border')) {
                csv.push('"Loading data..."');
            } else if (invoiceRows.length === 1 && invoiceRows[0].textContent.includes('No invoices found')) {
                csv.push('"No invoices found for this job."');
            } else {
                invoiceRows.forEach(row => {
                    const cols = Array.from(row.cells).map(cell => `"${cell.textContent.trim().replace(/"/g, '""')}"`);
                    csv.push(cols.join(','));
                });
            }

            const csvContent = csv.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = `${jobTitle}_summary_report.csv`;
            link.click();
            URL.revokeObjectURL(link.href);
        }

        document.addEventListener('DOMContentLoaded', () => {
            loadJobs();
            document.getElementById('jobSelect').addEventListener('change', (e) => {
                loadJobSummary(e.target.value);
            });
        });
    </script>

<?php include_once('../components/footer.php'); ?>