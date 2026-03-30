<?php include 'header.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        /* Style for the clickable summary row */
        .payslip-summary-row {
            cursor: pointer;
        }
        /* Removes extra padding from the cell containing the nested details table */
        .payslip-details-cell {
            padding: 0 !important;
            background-color: #fbfcfd;
        }
    </style>

    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title" id="payRunTitle">Loading Pay Run...</h3>
                    <a href="payruns.php" class="btn btn-outline-primary">&larr; Back to Pay Runs</a>
                </div>
                <div class="card-body">
                    <div id="action-bar" class="mb-4 border-bottom pb-4">
                    </div>
                    <div id="details-container">
                        <div class="row mb-4">
                            <div class="col-md-4"><strong>Pay Period:</strong> <span id="payPeriod"></span></div>
                            <div class="col-md-4"><strong>Payment Date:</strong> <span id="paymentDate"></span></div>
                            <div class="col-md-4"><strong>Total Gross:</strong> <span id="totalGross"></span></div>
                        </div>
                        <h4>Payslips in this Run</h4>
                        <div class="table-responsive">
                            <table class="table table-vcenter card-table" id="payslipsTable">
                                <thead>
                                <tr>
                                    <th style="width: 1%;"></th> <th>Employee</th>
                                    <th>Email</th>
                                    <th>Gross Amount</th>
                                    <th>Status</th>
                                </tr>
                                </thead>
                                <tbody id="payslipsTableBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const urlParams = new URLSearchParams(window.location.search);
            const payRunId = urlParams.get('id');

            const titleEl = document.getElementById('payRunTitle');
            const actionBarEl = document.getElementById('action-bar');
            const payPeriodEl = document.getElementById('payPeriod');
            const paymentDateEl = document.getElementById('paymentDate');
            const totalGrossEl = document.getElementById('totalGross');
            const payslipsTableBodyEl = document.getElementById('payslipsTableBody');

            function fetchPayRunDetails() {
                if (!payRunId) {
                    titleEl.textContent = "Error: No Pay Run ID provided.";
                    return;
                }

                fetch(`../../operations/payrun_operations.php?action=get_pay_run_details&id=${payRunId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            renderDetails(data.details);
                        } else {
                            titleEl.textContent = `Error: ${data.message}`;
                        }
                    })
                    .catch(error => {
                        titleEl.textContent = "Error loading data.";
                        console.error('Fetch Error:', error);
                    });
            }

            /**
             * Renders all page details, including the new collapsible payslip table.
             * @param {object} details - The full pay run details object from the server.
             */
            function renderDetails(details) {
                titleEl.textContent = `Details for Pay Run #${details.pay_run_id}`;
                payPeriodEl.textContent = `${formatDate(details.period_start_date)} - ${formatDate(details.period_end_date)}`;
                paymentDateEl.textContent = formatDate(details.payment_date);

                if (details.status === 'PROCESSED_LOCALLY') {
                    actionBarEl.innerHTML = `<button class="btn btn-primary" onclick="processInXero()">Process this Pay Run in Xero</button>`;
                } else {
                    actionBarEl.innerHTML = `<div class="alert alert-info">This pay run has a status of '${details.status}' and cannot be processed again.</div>`;
                }

                // --- MODIFIED SECTION START ---

                payslipsTableBodyEl.innerHTML = '';
                let totalGross = 0;
                if (details.payslips && details.payslips.length > 0) {
                    details.payslips.forEach(p => {
                        totalGross += parseFloat(p.gross_amount);

                        // Create a unique ID for the collapsible element
                        const collapseId = `payslip-details-${p.payslip_id}`;

                        // 1. Create the main summary row
                        const summaryRow = document.createElement('tr');
                        summaryRow.className = 'payslip-summary-row';
                        // Add Bootstrap collapse attributes to make it a trigger
                        summaryRow.setAttribute('data-bs-toggle', 'collapse');
                        summaryRow.setAttribute('data-bs-target', `#${collapseId}`);
                        summaryRow.setAttribute('aria-expanded', 'false');
                        summaryRow.setAttribute('aria-controls', collapseId);

                        summaryRow.innerHTML = `
                    <td><svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-chevron-down" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M6 9l6 6l6 -6" /></svg></td>
                    <td>${p.first_name} ${p.last_name}</td>
                    <td>${p.email}</td>
                    <td>$${parseFloat(p.gross_amount).toFixed(2)}</td>
                    <td><span class="badge bg-secondary-lt">${p.status}</span></td>
                `;

                        // 2. Create the hidden details row
                        const detailsRow = document.createElement('tr');
                        // The 'collapse' class hides it by default
                        detailsRow.className = 'collapse';
                        detailsRow.id = collapseId;

                        // Build the inner table for the line items
                        let linesHtml = `
                    <div class="p-3">
                        <table class="table table-sm table-borderless">
                            <thead class="table-light">
                                <tr>
                                    <th>Description</th>
                                    <th class="text-end">Hours</th>
                                    <th class="text-end">Rate Applied</th>
                                    <th class="text-end">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                `;
                        p.lines.forEach(line => {
                            linesHtml += `
                        <tr>
                            <td>${line.line_description}</td>
                            <td class="text-end">${parseFloat(line.hours).toFixed(2)}</td>
                            <td class="text-end">$${parseFloat(line.rate_applied).toFixed(2)}</td>
                            <td class="text-end">$${parseFloat(line.amount).toFixed(2)}</td>
                        </tr>
                    `;
                        });
                        linesHtml += `</tbody></table></div>`;

                        // Add the inner table to a single cell that spans the whole row
                        detailsRow.innerHTML = `<td colspan="5" class="payslip-details-cell">${linesHtml}</td>`;

                        // 3. Append both rows to the table body
                        payslipsTableBodyEl.appendChild(summaryRow);
                        payslipsTableBodyEl.appendChild(detailsRow);
                    });
                } else {
                    payslipsTableBodyEl.innerHTML = `<tr><td colspan="5" class="text-center">No payslips found in this run.</td></tr>`;
                }
                totalGrossEl.textContent = `$${totalGross.toFixed(2)}`;

                // --- MODIFIED SECTION END ---
            }

            // This function remains the same
            window.processInXero = function() {
                Swal.fire({
                    title: 'Process in Xero?',
                    text: "This will push all payslip data to a draft pay run in Xero. This can take several minutes.",
                    icon: 'info',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, process it!',
                    showLoaderOnConfirm: true,
                    preConfirm: () => {
                        const formData = new FormData();
                        formData.append('action', 'process_pay_run_in_xero');
                        formData.append('pay_run_id', payRunId);

                        return fetch('../../operations/payrun_operations.php', { method: 'POST', body: formData })
                            .then(response => response.json())
                            .then(data => {
                                if (!data.success) { throw new Error(data.message); }
                                return data;
                            })
                            .catch(error => { Swal.showValidationMessage(`Request failed: ${error}`); });
                    },
                    allowOutsideClick: () => !Swal.isLoading()
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire('Success!', result.value.message, 'success').then(() => location.reload());
                    }
                });
            }

            // This function remains the same
            function formatDate(dateString) {
                if (!dateString) return 'N/A';
                const options = { year: 'numeric', month: 'long', day: 'numeric' };
                return new Date(dateString + 'T00:00:00').toLocaleDateString('en-US', options);
            }

            fetchPayRunDetails();
        });
    </script>
<?php include '../components/footer.php'; ?>