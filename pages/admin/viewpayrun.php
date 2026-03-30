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
        /* New style for leave rows to make them stand out */
        .leave-line-row {
            background-color: #e3f2fd;
            font-weight: 500;
        }

        /* Validation Modal Styles */
        .validation-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            overflow-y: auto;
        }

        .validation-modal-content {
            background: white;
            border-radius: 8px;
            width: 90%;
            max-width: 1200px;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        .validation-header {
            padding: 20px;
            border-radius: 8px 8px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .validation-header.success {
            background: #d4edda;
            color: #155724;
        }

        .validation-header.error {
            background: #f8d7da;
            color: #721c24;
        }

        .validation-header h2 {
            margin: 0;
            font-size: 24px;
        }

        .close-modal {
            font-size: 28px;
            cursor: pointer;
            color: #666;
        }

        .close-modal:hover {
            color: #000;
        }

        .validation-body {
            padding: 20px;
            overflow-y: auto;
            flex: 1;
        }

        .validation-summary {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 10px;
        }

        .summary-item {
            background: white;
            padding: 10px;
            border-radius: 4px;
            border-left: 4px solid #ccc;
        }

        .summary-item.success {
            border-left-color: #28a745;
        }

        .summary-item.error {
            border-left-color: #dc3545;
        }

        .summary-item.warning {
            border-left-color: #ffc107;
        }

        .summary-item .label {
            display: block;
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }

        .summary-item .value {
            display: block;
            font-size: 24px;
            font-weight: bold;
        }

        .validation-section {
            margin-bottom: 25px;
        }

        .validation-section h3 {
            margin-bottom: 15px;
            font-size: 18px;
        }

        .error-section h3 {
            color: #dc3545;
        }

        .warning-section h3 {
            color: #ffc107;
        }

        .success-section h3 {
            color: #28a745;
        }

        .issue-list {
            list-style: none;
            padding: 0;
        }

        .issue-item {
            padding: 12px;
            margin-bottom: 8px;
            border-radius: 4px;
            border-left: 4px solid #ccc;
        }

        .issue-item.error {
            background: #f8d7da;
            border-left-color: #dc3545;
            color: #721c24;
        }

        .issue-item.warning {
            background: #fff3cd;
            border-left-color: #ffc107;
            color: #856404;
        }

        .issue-item.success {
            background: #d4edda;
            border-left-color: #28a745;
            color: #155724;
        }

        .employee-accordion {
            border: 1px solid #dee2e6;
            border-radius: 6px;
        }

        .employee-item {
            border-bottom: 1px solid #dee2e6;
        }

        .employee-item:last-child {
            border-bottom: none;
        }

        .employee-header {
            padding: 15px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f8f9fa;
            transition: background 0.2s;
        }

        .employee-header:hover {
            background: #e9ecef;
        }

        .employee-item.valid .employee-header {
            background: #d4edda;
        }

        .employee-item.invalid .employee-header {
            background: #f8d7da;
        }

        .employee-status {
            font-size: 20px;
        }

        .employee-name {
            font-weight: bold;
            flex: 1;
        }

        .employee-role {
            color: #666;
            font-size: 14px;
        }

        .expand-icon {
            transition: transform 0.2s;
        }

        .employee-details {
            padding: 15px;
            background: white;
        }

        .employee-issues,
        .employee-warnings {
            margin-bottom: 15px;
        }

        .employee-issues ul,
        .employee-warnings ul {
            list-style: none;
            padding-left: 0;
            margin-top: 5px;
        }

        .employee-issues li {
            color: #dc3545;
            padding: 5px 0;
        }

        .employee-warnings li {
            color: #ffc107;
            padding: 5px 0;
        }

        .line-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .line-table th,
        .line-table td {
            padding: 8px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }

        .line-table th {
            background: #f8f9fa;
            font-weight: bold;
        }

        .line-table tr.invalid-line {
            background: #fff5f5;
        }

        .validation-footer {
            padding: 20px;
            border-top: 1px solid #dee2e6;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
    </style>

    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title" id="payRunTitle">Loading Pay Run...</h3>
                    <a href="payruns.php" class="btn btn-outline-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-arrow-left" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                            <line x1="5" y1="12" x2="19" y2="12" />
                            <line x1="5" y1="12" x2="11" y2="18" />
                            <line x1="5" y1="12" x2="11" y2="6" />
                        </svg>
                        Back to Pay Runs
                    </a>
                </div>
                <div class="card-body">
                    <div id="action-bar" class="mb-4 border-bottom pb-4"></div>
                    <div id="details-container">
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <div class="datagrid">
                                    <div class="datagrid-item">
                                        <div class="datagrid-title">Pay Period</div>
                                        <div class="datagrid-content" id="payPeriod"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="datagrid">
                                    <div class="datagrid-item">
                                        <div class="datagrid-title">Payment Date</div>
                                        <div class="datagrid-content" id="paymentDate"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="datagrid">
                                    <div class="datagrid-item">
                                        <div class="datagrid-title">Total Gross Amount</div>
                                        <div class="datagrid-content text-primary fw-bold" id="totalGross"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <h4>Payslips in this Run (Grouped by Employee)</h4>
                        <div class="table-responsive">
                            <table class="table table-vcenter card-table" id="payslipsTable">
                                <thead>
                                <tr>
                                    <th style="width: 1%;"></th>
                                    <th>Employee</th>
                                    <th>Total Gross (This Week)</th>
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

    <div class="modal modal-blur fade" id="calendarSelectionModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
            <div class="modal-content">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                <div class="modal-status bg-primary"></div>
                <div class="modal-body text-center py-4">
                    <h3>Select a Payroll Calendar</h3>
                    <div id="calendarList" class="my-3 text-start">
                        <p class="text-muted">Loading calendars...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="w-100">
                        <div class="row">
                            <div class="col">
                                <a href="#" class="btn btn-ghost-secondary w-100" data-bs-dismiss="modal">
                                    Cancel
                                </a>
                            </div>
                            <div class="col">
                                <a href="#" class="btn btn-primary w-100" id="confirmCalendarBtn" disabled>
                                    Validate & Process
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // ==========================================
        // GLOBAL UTILITY FUNCTIONS (Must be at top)
        // ==========================================

        function showLoadingModal(message) {
            Swal.fire({
                title: message || 'Processing...',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                },
            });
        }

        function hideLoadingModal() {
            Swal.close();
        }

        function showError(message) {
            Swal.fire({
                title: 'Error!',
                text: message,
                icon: 'error'
            });
        }

        function formatDate(dateString) {
            if (!dateString) return 'N/A';
            const date = new Date(dateString + 'T00:00:00');
            const day = String(date.getDate()).padStart(2, '0');
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const year = date.getFullYear();
            return `${day}–${month}–${year}`;
        }

        // ==========================================
        // VALIDATION FUNCTIONS
        // ==========================================

        async function validatePayRun(payRunId, calendarId) {
            try {
                showLoadingModal('Validating pay run... This may take a moment.');

                const response = await fetch('../../operations/payrun_validate_operation.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        payRunId: payRunId,
                        calendarId: calendarId
                    })
                });

                const result = await response.json();
                hideLoadingModal();

                if (result.success) {
                    showValidationReport(result.validation, payRunId, calendarId);
                } else {
                    showError('Validation failed: ' + result.message);
                }

            } catch (error) {
                hideLoadingModal();
                showError('Validation error: ' + error.message);
            }
        }

        function showValidationReport(validation, payRunId, calendarId) {
            const modal = document.createElement('div');
            modal.className = 'validation-modal';
            modal.innerHTML = `
        <div class="validation-modal-content">
            <div class="validation-header ${validation.readyToSend ? 'success' : 'error'}">
                <h2>${validation.readyToSend ? '✅ Ready to Send' : '❌ Not Ready to Send'}</h2>
                <span class="close-modal">&times;</span>
            </div>

            <div class="validation-body">
                <!-- Summary -->
                <div class="validation-summary">
                    <h3>Summary</h3>
                    <div class="summary-grid">
                        <div class="summary-item">
                            <span class="label">Total Employees:</span>
                            <span class="value">${validation.summary.totalEmployees}</span>
                        </div>
                        <div class="summary-item ${validation.summary.validEmployees === validation.summary.totalEmployees ? 'success' : ''}">
                            <span class="label">Valid:</span>
                            <span class="value">${validation.summary.validEmployees}</span>
                        </div>
                        <div class="summary-item ${validation.summary.invalidEmployees > 0 ? 'error' : ''}">
                            <span class="label">Invalid:</span>
                            <span class="value">${validation.summary.invalidEmployees}</span>
                        </div>
                        <div class="summary-item ${validation.summary.totalBlockingIssues > 0 ? 'error' : ''}">
                            <span class="label">Blocking Issues:</span>
                            <span class="value">${validation.summary.totalBlockingIssues}</span>
                        </div>
                        <div class="summary-item ${validation.summary.totalWarnings > 0 ? 'warning' : ''}">
                            <span class="label">Warnings:</span>
                            <span class="value">${validation.summary.totalWarnings}</span>
                        </div>
                    </div>
                </div>

                <!-- Blocking Issues -->
                ${validation.blockingIssues.length > 0 ? `
                    <div class="validation-section error-section">
                        <h3>❌ Blocking Issues (Must Fix Before Sending)</h3>
                        <ul class="issue-list">
                            ${validation.blockingIssues.map(issue => `
                                <li class="issue-item error">
                                    <strong>${issue.category}:</strong> ${issue.message}
                                </li>
                            `).join('')}
                        </ul>
                    </div>
                ` : ''}

                <!-- Warnings -->
                ${validation.warnings.length > 0 ? `
                    <div class="validation-section warning-section">
                        <h3>⚠️ Warnings (Review Recommended)</h3>
                        <ul class="issue-list">
                            ${validation.warnings.map(warning => `
                                <li class="issue-item warning">
                                    <strong>${warning.category}:</strong> ${warning.message}
                                </li>
                            `).join('')}
                        </ul>
                    </div>
                ` : ''}

                <!-- Employee Details -->
                <div class="validation-section">
                    <h3>👥 Employee Validation Details</h3>
                    <div class="employee-accordion">
                        ${validation.employeeValidation.map((emp, index) => `
                            <div class="employee-item ${emp.isValid ? 'valid' : 'invalid'}">
                                <div class="employee-header" onclick="toggleEmployee(${index})">
                                    <span class="employee-status">${emp.isValid ? '✅' : '❌'}</span>
                                    <span class="employee-name">${emp.employeeName}</span>
                                    <span class="employee-role">(${emp.role})</span>
                                    <span class="expand-icon">▼</span>
                                </div>
                                <div class="employee-details" id="employee-${index}" style="display: none;">
                                    ${emp.issues.length > 0 ? `
                                        <div class="employee-issues">
                                            <strong>Issues:</strong>
                                            <ul>
                                                ${emp.issues.map(issue => `<li class="error">${issue}</li>`).join('')}
                                            </ul>
                                        </div>
                                    ` : ''}
                                    ${emp.warnings.length > 0 ? `
                                        <div class="employee-warnings">
                                            <strong>Warnings:</strong>
                                            <ul>
                                                ${emp.warnings.map(warning => `<li class="warning">${warning}</li>`).join('')}
                                            </ul>
                                        </div>
                                    ` : ''}
                                    ${emp.lineValidation.length > 0 ? `
                                        <div class="line-validation">
                                            <strong>Payslip Lines:</strong>
                                            <table class="line-table">
                                                <thead>
                                                    <tr>
                                                        <th>Status</th>
                                                        <th>Description</th>
                                                        <th>Hours</th>
                                                        <th>Amount</th>
                                                        <th>Details</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    ${emp.lineValidation.map(line => `
                                                        <tr class="${line.isValid ? '' : 'invalid-line'}">
                                                            <td>${line.isValid ? '✅' : '❌'}</td>
                                                            <td>${line.description}</td>
                                                            <td>${line.hours}</td>
                                                            <td>$${line.amount.toFixed(2)}</td>
                                                            <td>
                                                                ${line.issues.length > 0 ? line.issues.join('<br>') : ''}
                                                                ${line.warnings.length > 0 ? line.warnings.join('<br>') : ''}
                                                            </td>
                                                        </tr>
                                                    `).join('')}
                                                </tbody>
                                            </table>
                                        </div>
                                    ` : ''}
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>

                <!-- Successes (Collapsible) -->
                ${validation.successes && validation.successes.length > 0 ? `
                    <div class="validation-section success-section">
                        <h3 onclick="toggleSuccesses()" style="cursor: pointer;">
                            ✅ System Checks Passed (${validation.successes.length})
                            <span class="expand-icon" id="success-icon">▼</span>
                        </h3>
                        <ul class="issue-list" id="success-list" style="display: none;">
                            ${validation.successes.map(success => `
                                <li class="issue-item success">
                                    <strong>${success.category}:</strong> ${success.message}
                                </li>
                            `).join('')}
                        </ul>
                    </div>
                ` : ''}
            </div>

            <div class="validation-footer">
                ${validation.readyToSend ? `
                    <button class="btn btn-success" onclick="proceedToSendToXero(${payRunId}, '${calendarId}')">
                        🚀 Proceed to Send to Xero
                    </button>
                    <button class="btn btn-secondary" onclick="closeValidationModal()">
                        Cancel
                    </button>
                ` : `
                    <button class="btn btn-danger" onclick="closeValidationModal()">
                        Fix Issues First
                    </button>
                    <button class="btn btn-secondary" onclick="downloadValidationReport()">
                        📄 Download Report
                    </button>
                `}
            </div>
        </div>
    `;

            document.body.appendChild(modal);
            window.currentValidation = validation;
            modal.querySelector('.close-modal').addEventListener('click', closeValidationModal);
        }

        function toggleEmployee(index) {
            const details = document.getElementById(`employee-${index}`);
            const header = details.previousElementSibling;
            const icon = header.querySelector('.expand-icon');

            if (details.style.display === 'none') {
                details.style.display = 'block';
                icon.textContent = '▲';
            } else {
                details.style.display = 'none';
                icon.textContent = '▼';
            }
        }

        function toggleSuccesses() {
            const list = document.getElementById('success-list');
            const icon = document.getElementById('success-icon');

            if (list.style.display === 'none') {
                list.style.display = 'block';
                icon.textContent = '▲';
            } else {
                list.style.display = 'none';
                icon.textContent = '▼';
            }
        }

        function closeValidationModal() {
            const modal = document.querySelector('.validation-modal');
            if (modal) {
                modal.remove();
            }
        }

        function proceedToSendToXero(payRunId, calendarId) {
            closeValidationModal();
            processInXero(payRunId, calendarId);
        }

        function downloadValidationReport() {
            const validation = window.currentValidation;
            const dataStr = "data:text/json;charset=utf-8," + encodeURIComponent(JSON.stringify(validation, null, 2));
            const downloadAnchorNode = document.createElement('a');
            downloadAnchorNode.setAttribute("href", dataStr);
            downloadAnchorNode.setAttribute("download", `payrun_validation_${validation.timestamp}.json`);
            document.body.appendChild(downloadAnchorNode);
            downloadAnchorNode.click();
            downloadAnchorNode.remove();
        }

        // ==========================================
        // XERO PROCESSING FUNCTION
        // ==========================================

        function processInXero(payRunId, calendarId) {
            showLoadingModal('Processing Pay Run in Xero... Please wait.');

            const formData = new FormData();
            formData.append('action', 'process_pay_run_in_xero');
            formData.append('pay_run_id', payRunId);
            formData.append('payroll_calendar_id', calendarId);

            fetch('../../operations/payrun_operations.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const leaveCount = data.report.sentLeaveApplications.length;
                        let successMessage = `Pay run successfully processed in Xero!`;
                        if (leaveCount > 0) {
                            successMessage += `\n\n${leaveCount} leave application(s) were created.`;
                        }

                        const reportBlob = new Blob([JSON.stringify(data.report, null, 2)], { type: 'application/json' });
                        const reportUrl = URL.createObjectURL(reportBlob);
                        const downloadLink = `<a href="${reportUrl}" download="pay_run_${data.report.payRunId}_report.json" class="btn btn-success mt-3" style="text-decoration:none;">Download Report</a>`;

                        Swal.fire({
                            title: 'Success!',
                            html: `<p>${successMessage.replace(/\n/g, '<br>')}</p>${downloadLink}`,
                            icon: 'success'
                        }).then(() => location.reload());
                    } else {
                        Swal.fire({
                            title: 'Error!',
                            html: `An error occurred: ${data.message}`,
                            icon: 'error'
                        });
                    }
                })
                .catch(error => {
                    Swal.fire({
                        title: 'Error!',
                        html: `An unexpected error occurred: ${error}`,
                        icon: 'error'
                    });
                    console.error('Fetch Error:', error);
                });
        }

        // ==========================================
        // MAIN APPLICATION LOGIC
        // ==========================================

        document.addEventListener('DOMContentLoaded', function () {
            const urlParams = new URLSearchParams(window.location.search);
            const payRunId = urlParams.get('id');

            const titleEl = document.getElementById('payRunTitle');
            const actionBarEl = document.getElementById('action-bar');
            const payPeriodEl = document.getElementById('payPeriod');
            const paymentDateEl = document.getElementById('paymentDate');
            const totalGrossEl = document.getElementById('totalGross');
            const payslipsTableBodyEl = document.getElementById('payslipsTableBody');

            const LEAVE_KEYWORDS = ['roster day off', 'annual leave', 'sick leave', 'school', 'public holiday', 'personal leave', 'personal (sick/carer\'s) leave'];
            const PREDEFINED_EARNINGS_ORDER = [
                'Regular Hours', 'Overtime 1.5x', 'Overtime 2.0x', 'Travel Time',
                'Shift Allowance 30%', 'Shift Allowance 100%', 'Daily Travel Allowance', 'Meal Allowance',
                'Travel Kilometers Reimbursement', 'Site Allowance 1', 'Site Allowance 2',
                'Parking Cost Reimbursement', 'Other Expenses Reimbursement',
                'Superannuation'
            ];

            let selectedCalendarId = null;

            function getAvatarColor(name) {
                const colors = ['bg-blue-lt', 'bg-azure-lt', 'bg-indigo-lt', 'bg-purple-lt', 'bg-pink-lt', 'bg-red-lt', 'bg-orange-lt', 'bg-yellow-lt', 'bg-lime-lt', 'bg-green-lt', 'bg-teal-lt', 'bg-cyan-lt'];
                if (!name) return colors[0];
                const charCodeSum = name.split('').reduce((sum, char) => sum + char.charCodeAt(0), 0);
                return colors[charCodeSum % colors.length];
            }

            function escapeAttribute(value) {
                if (!value) return '';
                return value
                    .replace(/&/g, '&amp;')
                    .replace(/"/g, '&quot;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;');
            }

            function fetchPayRunDetails() {
                if (!payRunId) {
                    titleEl.textContent = "Error: No Pay Run ID provided.";
                    return;
                }

                fetch(`../../operations/payrun_operations.php?action=get_pay_run_details&id=${payRunId}`)
                    .then(response => {
                        if (response.status === 404) {
                            return response.json().then(err => { throw new Error(err.message); });
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            renderDetails(data.details);
                        } else {
                            throw new Error(data.message);
                        }
                    })
                    .catch(error => {
                        titleEl.textContent = `Error: ${error.message}`;
                        document.getElementById('details-container').innerHTML = `<div class="alert alert-danger">${error.message}. <a href="payruns.php">Go back to Pay Runs list</a>.</div>`;
                    });
            }

            function renderDetails(details) {
                titleEl.textContent = `Details for Pay Run #${details.pay_run_id}`;
                payPeriodEl.textContent = `${formatDate(details.period_start_date)} - ${formatDate(details.period_end_date)}`;
                paymentDateEl.textContent = formatDate(details.payment_date);

                let totalGrossAcrossAllEmployees = 0;
                const groupedEmployeeData = {};

                if (details.payslips && details.payslips.length > 0) {
                    details.payslips.forEach(p => {
                        const employeeKey = p.employee_id;
                        if (!groupedEmployeeData[employeeKey]) {
                            groupedEmployeeData[employeeKey] = {
                                employee_id: p.employee_id,
                                first_name: p.first_name,
                                last_name: p.last_name,
                                email: p.email,
                                role: p.role,
                                profile_picture: p.profile_picture || null,
                                total_gross_sum: 0,
                                aggregated_lines: {},
                                status: p.status
                            };
                        }
                        groupedEmployeeData[employeeKey].total_gross_sum += parseFloat(p.gross_amount);

                        if (p.lines && (Array.isArray(p.lines) || typeof p.lines === 'object')) {
                            Object.values(p.lines).forEach(line => {
                                const lineDesc = line.line_description;
                                if (!groupedEmployeeData[employeeKey].aggregated_lines[lineDesc]) {
                                    groupedEmployeeData[employeeKey].aggregated_lines[lineDesc] = {
                                        line_description: lineDesc,
                                        hours: 0,
                                        rate_applied: parseFloat(line.rate_applied || 0),
                                        amount: 0
                                    };
                                }
                                const currentAggregatedLine = groupedEmployeeData[employeeKey].aggregated_lines[lineDesc];
                                currentAggregatedLine.hours += parseFloat(line.hours || 0);
                                currentAggregatedLine.amount += parseFloat(line.amount || 0);
                                if (currentAggregatedLine.rate_applied === 0 && parseFloat(line.rate_applied || 0) > 0) {
                                    currentAggregatedLine.rate_applied = parseFloat(line.rate_applied);
                                }
                                const isLeaveType = LEAVE_KEYWORDS.some(type => lineDesc.toLowerCase().includes(type));
                                if (isLeaveType && currentAggregatedLine.rate_applied === 0 && p.hourly_rate > 0) {
                                    currentAggregatedLine.rate_applied = parseFloat(p.hourly_rate);
                                }
                            });
                        }
                    });
                }

                if (details.status === 'PROCESSED_LOCALLY') {
                    actionBarEl.innerHTML = `
                <div class="d-flex align-items-center justify-content-end">
                    <button class="btn btn-primary" id="openCalendarModalBtn">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-send" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><line x1="10" y1="14" x2="21" y2="3" /><path d="M21 3l-6.5 18a0.55 .55 0 0 1 -1 0l-3.5 -7l-7 -3.5a0.55 .55 0 0 1 0 -1l18 -6.5" /></svg>
                        Validate & Process in Xero
                    </button>
                </div>
            `;
                    document.getElementById('openCalendarModalBtn').addEventListener('click', openCalendarModal);
                } else {
                    actionBarEl.innerHTML = `
                <div class="d-flex align-items-center justify-content-end">
                    <div class="alert alert-info d-flex align-items-center me-3 mb-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon me-2 text-info" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                            <circle cx="12" cy="12" r="9"></circle>
                            <line x1="12" y1="8" x2="12.01" y2="8"></line>
                            <polyline points="11 12 12 12 12 16"></polyline>
                        </svg>
                        <div>This pay run has a status of '<span class="fw-bold">${details.status}</span>'.</div>
                    </div>
                </div>
            `;
                }

                payslipsTableBodyEl.innerHTML = '';
                const employeesWithLines = Object.values(groupedEmployeeData).filter(employee => {
                    return Object.values(employee.aggregated_lines || {}).length > 0;
                });

                employeesWithLines.forEach(groupedP => {
                    totalGrossAcrossAllEmployees += parseFloat(groupedP.total_gross_sum);
                    const collapseId = `employee-details-${groupedP.employee_id}`;
                    const initials = (groupedP.first_name ? groupedP.first_name[0] : '') + (groupedP.last_name ? groupedP.last_name[0] : '');
                    const avatar = groupedP.profile_picture ?
                        `<span class="avatar me-3" style="background-image: url('../../uploads/avatars/${groupedP.profile_picture}')"></span>` :
                        `<span class="avatar me-3 ${getAvatarColor(groupedP.first_name + ' ' + groupedP.last_name)}">${initials}</span>`;
                    const roleFormatted = groupedP.role.replace(/([A-Z])/g, ' $1').trim();

                    const summaryRow = document.createElement('tr');
                    summaryRow.className = 'payslip-summary-row';
                    summaryRow.setAttribute('data-bs-toggle', 'collapse');
                    summaryRow.setAttribute('data-bs-target', `#${collapseId}`);
                    summaryRow.setAttribute('aria-expanded', 'false');
                    summaryRow.setAttribute('aria-controls', collapseId);

                    summaryRow.innerHTML = `
                <td>
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-chevron-down" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                        <path d="M6 9l6 6l6 -6" />
                    </svg>
                </td>
                <td>
                    <div class="d-flex align-items-center">
                        ${avatar}
                        <div>
                            <div class="font-weight-medium">${groupedP.first_name} ${groupedP.last_name}</div>
                            <div class="text-muted">${roleFormatted}</div>
                        </div>
                    </div>
                </td>
                <td>$${groupedP.total_gross_sum.toFixed(2)}</td>
                <td><span class="badge bg-secondary-lt">${groupedP.status}</span></td>
            `;
                    payslipsTableBodyEl.appendChild(summaryRow);

                    const detailsRow = document.createElement('tr');
                    detailsRow.className = 'collapse';
                    detailsRow.id = collapseId;

                    const leaveLines = [];
                    const otherLines = [];
                    Object.values(groupedP.aggregated_lines).forEach(line => {
                        const isLeave = LEAVE_KEYWORDS.some(keyword => line.line_description.toLowerCase().includes(keyword));
                        if (isLeave) {
                            leaveLines.push(line);
                        } else {
                            otherLines.push(line);
                        }
                    });

                    otherLines.sort((a, b) => {
                        const aIndex = PREDEFINED_EARNINGS_ORDER.indexOf(a.line_description);
                        const bIndex = PREDEFINED_EARNINGS_ORDER.indexOf(b.line_description);
                        if (aIndex === -1 && bIndex === -1) {
                            return a.line_description.localeCompare(b.line_description);
                        }
                        return aIndex - bIndex;
                    });

                    let aggregatedLinesHtml = `
                <div class="p-3 border-bottom mb-2">
                    <strong>Aggregated Payslip Details for ${groupedP.first_name} ${groupedP.last_name}:</strong>
                    <table class="table table-sm table-borderless mt-2">
                        <thead class="table-light">
                            <tr>
                                <th>Description</th>
                                <th class="text-end">Hours / Units</th>
                                <th class="text-end">Rate Applied</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
            `;
                    const showDeleteButton = details.status !== 'SENT_TO_XERO';

                    if (otherLines.length > 0) {
                        otherLines.forEach(line => {
                            const lineDescription = line.line_description || 'Unnamed Line';
                            const encodedDescription = encodeURIComponent(lineDescription);
                            const safeAttrDescription = escapeAttribute(lineDescription);
                            const isSuperOrReimbursement = ['Superannuation', 'Parking Cost Reimbursement', 'Other Expenses Reimbursement'].includes(lineDescription);
                            const rawHours = parseFloat(line.hours || 0);
                            const rawRate = parseFloat(line.rate_applied || 0);
                            const rawAmount = parseFloat(line.amount || 0);
                            const hoursDisplay = rawHours > 0 ? rawHours.toFixed(2) : '-';
                            const rateDisplay = (rawRate > 0 && !isSuperOrReimbursement) ? '$' + rawRate.toFixed(2) : '-';
                            const amountDisplay = rawAmount > 0 ? '$' + rawAmount.toFixed(2) : '-';
                            const deleteButtonHtml = showDeleteButton ? `
                                <button type="button"
                                    class="btn btn-link text-danger p-0 me-2 delete-line-btn"
                                    data-employee-id="${groupedP.employee_id}"
                                    data-line-description="${encodedDescription}"
                                    title="Remove this line item"
                                    aria-label="Remove ${safeAttrDescription}">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-trash" width="18" height="18" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                        <path d="M4 7h16" />
                                        <path d="M10 11v6" />
                                        <path d="M14 11v6" />
                                        <path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" />
                                        <path d="M9 7v-3h6v3" />
                                    </svg>
                                </button>
                            ` : '<span class="p-0 me-2" style="width: 18px; display: inline-block;"></span>';

                            aggregatedLinesHtml += `
                        <tr>
                            <td>
                                ${deleteButtonHtml}
                                ${lineDescription}
                            </td>
                            <td class="text-end">${hoursDisplay}</td>
                            <td class="text-end">${rateDisplay}</td>
                            <td class="text-end">${amountDisplay}</td>
                        </tr>
                    `;
                        });
                    }

                    if (leaveLines.length > 0) {
                        aggregatedLinesHtml += `
                    <tr><td colspan="4"><hr class="my-2"></td></tr>
                    <tr class="table-light"><td colspan="4" class="fw-bold">Leave/Time Off</td></tr>
                `;
                        leaveLines.forEach(line => {
                            const lineDescription = line.line_description || 'Unnamed Line';
                            const encodedDescription = encodeURIComponent(lineDescription);
                            const safeAttrDescription = escapeAttribute(lineDescription);
                            const hoursDisplay = line.hours > 0 ? parseFloat(line.hours).toFixed(2) : '-';
                            const rateDisplay = line.rate_applied > 0 ? '$' + parseFloat(line.rate_applied).toFixed(2) : '-';
                            const amountDisplay = '$' + parseFloat(line.amount).toFixed(2);
                            const deleteButtonHtml = showDeleteButton ? `
                                <button type="button"
                                    class="btn btn-link text-danger p-0 me-2 delete-line-btn"
                                    data-employee-id="${groupedP.employee_id}"
                                    data-line-description="${encodedDescription}"
                                    title="Remove this line item"
                                    aria-label="Remove ${safeAttrDescription}">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-trash" width="18" height="18" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                        <path d="M4 7h16" />
                                        <path d="M10 11v6" />
                                        <path d="M14 11v6" />
                                        <path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" />
                                        <path d="M9 7v-3h6v3" />
                                    </svg>
                                </button>
                            ` : '<span class="p-0 me-2" style="width: 18px; display: inline-block;"></span>';

                            aggregatedLinesHtml += `
                        <tr class="leave-line-row">
                            <td>
                                ${deleteButtonHtml}
                                ${lineDescription}
                            </td>
                            <td class="text-end">${hoursDisplay}</td>
                            <td class="text-end">${rateDisplay}</td>
                            <td class="text-end">${amountDisplay}</td>
                        </tr>
                    `;
                        });
                    }

                    if (otherLines.length === 0 && leaveLines.length === 0) {
                        aggregatedLinesHtml += `<tr><td colspan="4" class="text-center">No line items for this employee.</td></tr>`;
                    }

                    aggregatedLinesHtml += `</tbody></table></div>`;
                    detailsRow.innerHTML = `<td colspan="4" class="payslip-details-cell">${aggregatedLinesHtml}</td>`;
                    if (showDeleteButton) {
                        attachDeleteLineHandlers(detailsRow);
                    }
                    payslipsTableBodyEl.appendChild(detailsRow);
                });

                if (employeesWithLines.length === 0) {
                    payslipsTableBodyEl.innerHTML = `<tr><td colspan="4" class="text-center">No payslips found in this run.</td></tr>`;
                }
                totalGrossEl.textContent = `$${totalGrossAcrossAllEmployees.toFixed(2)}`;
            }

            function attachDeleteLineHandlers(container) {
                if (!container) return;
                const buttons = container.querySelectorAll('.delete-line-btn');
                buttons.forEach(button => {
                    button.addEventListener('click', (event) => {
                        event.preventDefault();
                        event.stopPropagation();
                        const employeeId = button.getAttribute('data-employee-id');
                        const encodedDescription = button.getAttribute('data-line-description') || '';
                        const lineDescription = decodeURIComponent(encodedDescription);
                        if (!employeeId || !lineDescription) {
                            return;
                        }
                        confirmDeleteLine(employeeId, lineDescription);
                    });
                });
            }

            function confirmDeleteLine(employeeId, lineDescription) {
                if (!payRunId) {
                    showError('Unable to determine Pay Run ID for this deletion.');
                    return;
                }
                Swal.fire({
                    title: 'Delete line item?',
                    text: `This will permanently remove "${lineDescription}" for this employee in Pay Run #${payRunId}. This cannot be undone.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete it',
                    cancelButtonText: 'Cancel'
                }).then(result => {
                    if (result.isConfirmed) {
                        deletePayRunLine(employeeId, lineDescription);
                    }
                });
            }

            function deletePayRunLine(employeeId, lineDescription) {
                Swal.fire({
                    title: 'Removing line...',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    },
                });

                const formData = new FormData();
                formData.append('action', 'delete_payslip_line');
                formData.append('pay_run_id', payRunId);
                formData.append('employee_id', employeeId);
                formData.append('line_description', lineDescription);

                fetch('../../operations/payrun_operations.php', { method: 'POST', body: formData })
                    .then(response => response.json())
                    .then(data => {
                        if (!data.success) {
                            throw new Error(data.message || 'Unable to delete line item.');
                        }

                        Swal.fire({
                            title: 'Success',
                            text: data.message,
                            icon: 'success',
                            timer: 2500,
                            showConfirmButton: false
                        });

                        if (data.meta.pay_run_deleted) {
                            setTimeout(() => {
                                window.location.href = 'payruns.php';
                            }, 2500);
                        } else {
                            fetchPayRunDetails();
                        }
                    })
                    .catch(error => {
                        Swal.fire({
                            title: 'Unable to delete line',
                            text: error.message || 'Please try again.',
                            icon: 'error'
                        });
                    });
            }

            function openCalendarModal() {
                const myModal = new bootstrap.Modal(document.getElementById('calendarSelectionModal'));
                myModal.show();
                fetchCalendars();
            }

            function fetchCalendars() {
                const calendarListEl = document.getElementById('calendarList');
                calendarListEl.innerHTML = `<p class="text-muted">Loading calendars...</p>`;

                fetch(`../../operations/payrun_operations.php?action=get_payroll_calendars`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            if (data.calendars.length > 0) {
                                calendarListEl.innerHTML = '';
                                data.calendars.forEach(calendar => {
                                    const calendarCard = document.createElement('label');
                                    calendarCard.className = 'card card-body mb-2 cursor-pointer';
                                    calendarCard.innerHTML = `
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h4 class="mb-0">${calendar.name}</h4>
                                        <small class="text-muted">${calendar.calendarType} | Period: ${formatDate(calendar.startDate)} - Payment Date: ${formatDate(calendar.paymentDate)}</small>
                                    </div>
                                    <input type="radio" name="xero_calendar" value="${calendar.id}" class="form-check-input">
                                </div>
                            `;
                                    calendarCard.addEventListener('click', function() {
                                        this.querySelector('input[type="radio"]').checked = true;
                                        selectedCalendarId = calendar.id;
                                        document.getElementById('confirmCalendarBtn').disabled = false;
                                    });
                                    calendarListEl.appendChild(calendarCard);
                                });
                            } else {
                                calendarListEl.innerHTML = `<div class="alert alert-warning">No active payroll calendars found in Xero.</div>`;
                            }
                        } else {
                            calendarListEl.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
                        }
                    })
                    .catch(error => {
                        calendarListEl.innerHTML = `<div class="alert alert-danger">Failed to load calendars. Check your Xero connection.</div>`;
                        console.error('Fetch Error:', error);
                    });
            }

            document.getElementById('confirmCalendarBtn').addEventListener('click', function() {
                if (selectedCalendarId) {
                    const myModalEl = document.getElementById('calendarSelectionModal');
                    const myModal = bootstrap.Modal.getInstance(myModalEl);
                    myModal.hide();

                    // Trigger validation first
                    validatePayRun(payRunId, selectedCalendarId);
                }
            });

            fetchPayRunDetails();
        });
    </script>
<?php include '../components/footer.php'; ?>