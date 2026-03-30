<?php include 'header.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <div class="page-body">
        <div class="container-xl">
            <div class="card card-lg">
                <div class="card-body">
                    <div class="row mb-3 align-items-center">
                        <div class="col-sm-6">
                            <h1 class="mb-0">Profitability Report</h1>
                            <small class="text-muted">Generated on: <?php echo date('F d, Y h:i A', time()); ?></small>
                        </div>
                        <div class="col-sm-6 text-end">
                            <button class="btn btn-primary d-none d-sm-inline-block" onclick="exportReport()">
                                <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2" /><polyline points="7 11 12 16 17 11" /><line x1="12" y1="4" x2="12" y2="15" /></svg>
                                Export Report
                            </button>
                        </div>
                    </div>
                    <hr>

                    <div class="row g-3 mb-4 align-items-end">
                        <div class="col-md-3 col-sm-6">
                            <label for="startDate" class="form-label">Start Date</label>
                            <input type="date" id="startDate" class="form-control">
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label for="endDate" class="form-label">End Date</label>
                            <input type="date" id="endDate" class="form-control">
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label for="jobFilter" class="form-label">Job Title(s)</label>
                            <select id="jobFilter" class="form-select" multiple="multiple" placeholder="Select jobs...">
                            </select>
                        </div>
                        <div class="col-md-2 col-sm-6">
                            <label for="jobStatusFilter" class="form-label">Job Status</label>
                            <select id="jobStatusFilter" class="form-select">
                                <option value="All">All Statuses</option>
                                <option value="Pending">Pending</option>
                                <option value="In Progress">In Progress</option>
                                <option value="Completed">Completed</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-1 col-sm-12 text-md-end">
                            <button class="btn btn-primary w-100" onclick="fetchAndRenderReport()">Apply</button>
                        </div>
                        <div class="col-12 text-center mt-2">
                            <button class="btn btn-link text-muted" onclick="clearFilters()">Clear Filters</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover card-table" id="profitabilityTable">
                            <thead>
                            <tr>
                                <th class="text-start">Job Info</th>
                                <th class="text-start">Type</th>
                                <th class="text-start">Details</th>
                                <th class="text-end">Cost ($)</th>
                                <th class="text-end">Revenue ($)</th>
                                <th class="text-end">Profit ($)</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr><td colspan="6" class="text-center text-muted">Use filters above and click 'Apply' to generate report.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="alert alert-success text-center mt-3" id="profitSummary" style="font-size: 1.25rem;">
                        <strong>Overall Profit: <span id="overallProfitValue">$0.00</span></strong><br>
                        <small>Total Expenses: <span id="overallTotalExpenses">$0.00</span> | Total Revenue: <span id="overallTotalRevenue">$0.00</span></small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        let jobSelectInstance; // To store the TomSelect instance

        document.addEventListener('DOMContentLoaded', function() {
            const profitabilityTableBody = document.getElementById('profitabilityTable').querySelector('tbody');
            const profitSummary = document.getElementById('profitSummary');
            const overallProfitValue = document.getElementById('overallProfitValue');
            const overallTotalExpenses = document.getElementById('overallTotalExpenses');
            const overallTotalRevenue = document.getElementById('overallTotalRevenue');

            // Initialize TomSelect for job filter
            jobSelectInstance = new TomSelect('#jobFilter', {
                plugins: ['remove_button'],
                sortField: {
                    field: "text",
                    direction: "asc"
                }
            });

            // Set default date range to start of month to today
            const today = new Date();
            document.getElementById('endDate').value = today.toISOString().split('T')[0];
            const firstDayOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);
            document.getElementById('startDate').value = firstDayOfMonth.toISOString().split('T')[0];

            // Populate job filter on page load
            populateJobListDropdown();

            // Initial report fetch
            fetchAndRenderReport();
        });

        function populateJobListDropdown() {
            fetch(`../../operations/report_operations.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=get_jobs_list'
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.data) {
                        jobSelectInstance.clearOptions(); // Clear existing options
                        data.data.forEach(job => {
                            jobSelectInstance.addOption({ value: job.jobID, text: job.title });
                        });
                        jobSelectInstance.refreshOptions();
                    } else {
                        console.error('Failed to load job list:', data.error);
                    }
                })
                .catch(err => {
                    console.error('Error fetching job list:', err);
                });
        }

        function fetchAndRenderReport() {
            const startDate = document.getElementById('startDate').value;
            const endDate = document.getElementById('endDate').value;
            const jobIDs = jobSelectInstance.getValue(); // Get selected job IDs from TomSelect
            const jobStatus = document.getElementById('jobStatusFilter').value;

            if (!startDate || !endDate) {
                showFeedback('error', 'Please select both start and end dates.');
                return;
            }

            const profitabilityTableBody = document.getElementById('profitabilityTable').querySelector('tbody');
            profitabilityTableBody.innerHTML = '<tr><td colspan="6" class="text-center py-4"><div class="spinner-border text-primary" role="status"></div><div class="text-muted mt-2">Loading report...</div></td></tr>';

            // Reset summary while loading
            document.getElementById('overallProfitValue').textContent = '$0.00';
            document.getElementById('overallTotalExpenses').textContent = '$0.00';
            document.getElementById('overallTotalRevenue').textContent = '$0.00';

            const formData = new FormData();
            formData.append('action', 'get_profitability_report');
            formData.append('start_date', startDate);
            formData.append('end_date', endDate);
            // Append jobIDs as an array (FormData handles this correctly for PHP)
            if (Array.isArray(jobIDs)) {
                jobIDs.forEach(id => formData.append('job_ids[]', id));
            } else if (jobIDs) { // Handle case where TomSelect returns a single value if not multi-selected
                formData.append('job_ids[]', jobIDs);
            }
            formData.append('job_status', jobStatus);

            fetch(`../../operations/report_operations.php`, {
                method: 'POST',
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        renderDetails(data.data);
                    } else {
                        profitabilityTableBody.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">Error: ${data.error || 'Failed to load report.'}</td></tr>`;
                        showFeedback('error', data.error || 'Failed to load report.');
                    }
                })
                .catch(err => {
                    console.error('Fetch error:', err);
                    profitabilityTableBody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">An error occurred while fetching data.</td></tr>';
                    showFeedback('error', 'An error occurred while fetching data. Please try again.');
                });
        }

        function renderDetails(details) {
            const profitabilityTableBody = document.getElementById('profitabilityTable').querySelector('tbody');
            profitabilityTableBody.innerHTML = ''; // Clear previous data

            // Group all related data by Job ID
            const jobDataMap = new Map();

            // Initialize jobs in the map
            details.jobs.forEach(job => {
                jobDataMap.set(job.jobID, {
                    job: job,
                    payruns: [],
                    purchase_orders: [],
                    invoices: [],
                    totalCosts: 0,
                    totalRevenue: 0
                });
            });

            // Add financial items to jobs and calculate costs/revenue
            details.payruns.forEach(payrun => {
                if (jobDataMap.has(payrun.jobID)) {
                    jobDataMap.get(payrun.jobID).payruns.push(payrun);
                    jobDataMap.get(payrun.jobID).totalCosts += parseFloat(payrun.total_gross || 0);
                }
            });

            details.purchase_orders.forEach(po => {
                if (jobDataMap.has(po.jobID)) {
                    jobDataMap.get(po.jobID).purchase_orders.push(po);
                    jobDataMap.get(po.jobID).totalCosts += parseFloat(po.total_amount || 0);
                }
            });

            details.invoices.forEach(invoice => {
                if (jobDataMap.has(invoice.jobID)) {
                    jobDataMap.get(invoice.jobID).invoices.push(invoice);
                    jobDataMap.get(invoice.jobID).totalRevenue += parseFloat(invoice.total_amount || 0);
                }
            });

            let overallTotalExpensesValue = 0;
            let overallTotalRevenueValue = 0;

            if (jobDataMap.size === 0) {
                profitabilityTableBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No data found for the selected filters.</td></tr>';
            } else {
                jobDataMap.forEach(jobData => {
                    const { job, payruns, purchase_orders, invoices, totalCosts, totalRevenue } = jobData;
                    const profit = totalRevenue - totalCosts;

                    // Accumulate for overall summary
                    overallTotalExpensesValue += totalCosts;
                    overallTotalRevenueValue += totalRevenue;

                    // --- Job Header Row ---
                    const jobRow = document.createElement('tr');
                    jobRow.classList.add('table-primary'); // Highlight job row
                    jobRow.innerHTML = `
                        <td class="fw-bold" colspan="2">${job.title} (ID: ${job.jobID}) - ${job.jobStatus}</td>
                        <td></td>
                        <td class="text-end fw-bold">$${totalCosts.toFixed(2)}</td>
                        <td class="text-end fw-bold">$${totalRevenue.toFixed(2)}</td>
                        <td class="text-end fw-bold ${profit >= 0 ? 'text-success' : 'text-danger'}">$${profit.toFixed(2)}</td>
                    `;
                    profitabilityTableBody.appendChild(jobRow);

                    // --- Detailed Rows for financial items ---

                    // Pay Runs
                    if (payruns.length > 0) {
                        payruns.forEach(payrun => {
                            const row = document.createElement('tr');
                            row.innerHTML = `
                                <td></td>
                                <td>Pay Run</td>
                                <td>Period: ${formatDate(payrun.period_start_date)} - ${formatDate(payrun.period_end_date)}<br>Payment Date: ${formatDate(payrun.payment_date)}<br>Status: ${payrun.status}</td>
                                <td class="text-end text-danger">$${parseFloat(payrun.total_gross || 0).toFixed(2)}</td>
                                <td></td>
                                <td></td>
                            `;
                            profitabilityTableBody.appendChild(row);
                        });
                    } else {
                        const row = document.createElement('tr');
                        row.innerHTML = `<td></td><td>Pay Run</td><td colspan="4" class="text-muted">No pay runs found for this job in the period.</td>`;
                        profitabilityTableBody.appendChild(row);
                    }

                    // Purchase Orders
                    if (purchase_orders.length > 0) {
                        purchase_orders.forEach(po => {
                            const row = document.createElement('tr');
                            row.innerHTML = `
                                <td></td>
                                <td>Purchase Order</td>
                                <td>PO #: ${po.po_number}<br>Date: ${formatDate(po.po_date)}<br>Status: ${po.status}</td>
                                <td class="text-end text-danger">$${parseFloat(po.total_amount || 0).toFixed(2)}</td>
                                <td></td>
                                <td></td>
                            `;
                            profitabilityTableBody.appendChild(row);
                        });
                    } else {
                        const row = document.createElement('tr');
                        row.innerHTML = `<td></td><td>Purchase Order</td><td colspan="4" class="text-muted">No purchase orders found for this job in the period.</td>`;
                        profitabilityTableBody.appendChild(row);
                    }

                    // Invoices
                    if (invoices.length > 0) {
                        invoices.forEach(invoice => {
                            const row = document.createElement('tr');
                            row.innerHTML = `
                                <td></td>
                                <td>Invoice</td>
                                <td>Invoice #: ${invoice.invoice_number}<br>Date: ${formatDate(invoice.invoice_date)}<br>Status: ${invoice.status}</td>
                                <td></td>
                                <td class="text-end text-success">$${parseFloat(invoice.total_amount || 0).toFixed(2)}</td>
                                <td></td>
                            `;
                            profitabilityTableBody.appendChild(row);
                        });
                    } else {
                        const row = document.createElement('tr');
                        row.innerHTML = `<td></td><td>Invoice</td><td colspan="4" class="text-muted">No invoices found for this job in the period.</td>`;
                        profitabilityTableBody.appendChild(row);
                    }

                    // Add a separator row for visual clarity between jobs
                    const separatorRow = document.createElement('tr');
                    separatorRow.innerHTML = `<td colspan="6"><hr class="my-2"></td>`;
                    profitabilityTableBody.appendChild(separatorRow);
                });
            }

            // Update overall summary
            const overallProfit = overallTotalRevenueValue - overallTotalExpensesValue;
            overallProfitValue.textContent = `$${overallProfit.toFixed(2)}`;
            overallTotalExpenses.textContent = `$${overallTotalExpensesValue.toFixed(2)}`;
            overallTotalRevenue.textContent = `$${overallTotalRevenueValue.toFixed(2)}`;

            // Hide the profit summary if no data is found for the period
            const profitSummaryDiv = document.getElementById('profitSummary');
            if (jobDataMap.size === 0) {
                profitSummaryDiv.classList.add('d-none'); // Hide the summary
            } else {
                profitSummaryDiv.classList.remove('d-none'); // Show the summary
            }
        }

        function formatDate(dateString) {
            if (!dateString) return 'N/A';
            const options = { year: 'numeric', month: 'short', day: 'numeric' };
            return new Date(dateString + 'T00:00:00').toLocaleDateString('en-US', options);
        }

        function clearFilters() {
            // Reset date inputs
            const today = new Date();
            document.getElementById('endDate').value = today.toISOString().split('T')[0];
            const firstDayOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);
            document.getElementById('startDate').value = firstDayOfMonth.toISOString().split('T')[0];

            // Clear TomSelect (job filter)
            jobSelectInstance.clear();

            // Reset job status filter
            document.getElementById('jobStatusFilter').value = 'All';

            // Re-fetch report with cleared filters
            fetchAndRenderReport();
        }

        function exportReport() {
            // Implement export functionality here
            Swal.fire({
                icon: 'info',
                title: 'Export Feature',
                text: 'Export functionality is not yet implemented. This would typically generate a CSV or PDF of the report.',
                confirmButtonText: 'Got it'
            });
        }

        function showFeedback(type, message) {
            Swal.fire({
                icon: type === 'error' ? 'error' : 'success',
                title: type === 'error' ? 'Error!' : 'Success!',
                text: message,
                confirmButtonText: 'OK'
            });
        }
    </script>
<?php include '../components/footer.php'; ?>