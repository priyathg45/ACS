<?php
include 'header.php';

// Restrict access to Subcontractor role
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'Subcontractor') {
    header('Location: /dashboard/index.php');
    exit;
}

$subcontractorID = $_SESSION['user_id'] ?? null;
if (!$subcontractorID) {
    header('Location: /dashboard/index.php');
    exit;
}

// Fetch companyID for the subcontractor
require_once '../../classes/Database.php';
$db = new Database();
$db->query("SELECT companyID FROM companies WHERE subcontractorID = :subcontractorID");
$db->bind(':subcontractorID', $subcontractorID);
$company = $db->single();
$companyID = $company ? $company->companyID : null;

if (!$companyID) {
    echo '<div class="alert alert-danger">No company associated with your account.</div>';
    include '../components/footer.php';
    exit;
}
?>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <div class="page-pretitle">Sub-Employee Timesheet</div>
                    <h2 class="page-title" id="timesheetTitle">Loading Sub-Employee Timesheet...</h2>
                </div>
                <div class="col-auto ms-auto d-print-none">
                    <div class="btn-list">
                        <a href="timesheets.php" class="btn btn-primary d-none d-sm-inline-block">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-arrow-left" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l14 0" /><path d="M5 12l6 6" /><path d="M5 12l6 -6" /></svg>
                            Back to Timesheets List
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="card-body">
                    <div id="action-bar" class="mb-4 border-bottom pb-4">
                        <div class="placeholder-glow">
                            <span class="placeholder col-2 me-2"></span>
                            <span class="placeholder col-2"></span>
                        </div>
                    </div>

                    <div id="details-container">
                        <div class="d-flex align-items-center mb-4">
                            <div class="d-flex align-items-center">
                                <span class="avatar avatar-xl me-3" id="employeeAvatar"></span>
                                <div>
                                    <h3 class="m-0" id="employeeName">Loading...</h3>
                                    <div class="text-muted m-0" id="weekStartText"></div>
                                </div>
                            </div>
                            <div class="d-none d-lg-flex flex-grow-1 justify-content-end align-items-center gap-4">
                                <div class="text-center">
                                    <div class="h3 mb-0" id="totalRegularOverall">0.00</div>
                                    <div class="text-muted">Regular Hours</div>
                                </div>
                                <div class="text-center">
                                    <div class="h3 mb-0" id="totalOvertimeOverall">0.00</div>
                                    <div class="text-muted">Overtime Hours</div>
                                </div>
                                <div class="text-center">
                                    <div class="h3 mb-0" id="totalExpensesOverall">$0.00</div>
                                    <div class="text-muted">Total Expenses</div>
                                </div>
                                <div class="ms-3" id="timesheetOverallStatus"></div>
                            </div>
                        </div>

                        <div class="row row-deck row-cards mb-4 d-lg-none">
                            <div class="col-sm-4 col-lg-4">
                                <div class="card card-sm">
                                    <div class="card-body text-center">
                                        <div class="h3 mb-0" id="totalRegularOverall_sm">0.00</div>
                                        <div class="text-muted">Regular Hours</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-4 col-lg-4">
                                <div class="card card-sm">
                                    <div class="card-body text-center">
                                        <div class="h3 mb-0" id="totalOvertimeOverall_sm">0.00</div>
                                        <div class="text-muted">Overtime Hours</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-4 col-lg-4">
                                <div class="card card-sm">
                                    <div class="card-body text-center">
                                        <div class="h3 mb-0" id="totalExpensesOverall_sm">$0.00</div>
                                        <div class="text-muted">Total Expenses</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <h4 class="card-title mt-4 mb-3">Detailed Daily Entries</h4>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="timesheetItemsTable">
                                <thead>
                                <tr>
                                    <th>DATE</th>
                                    <th>JOB TITLE</th>
                                    <th>JOB NOTE</th>
                                    <th>DAILY STATUS</th>
                                    <th>REG. HOURS</th>
                                    <th>OT 1.5 HOURS</th>
                                    <th>TRAVEL (HOURS)</th>
                                    <th>SHIFT HOURS</th>
                                    <th>PARKING COST (AUD)</th>
                                    <th>PARKING RECEIPT</th>
                                    <th>OTHER EXPENSES (AUD)</th>
                                    <th>OTHER EXPENSES RECEIPT</th>
                                    <th>MEAL ALLOW. (UNITS)</th>
                                    <th>SITE ALLOW. 1 (HOURS)</th>
                                </tr>
                                </thead>
                                <tbody id="timesheetItemsBody">
                                <tr><td colspan="14" class="text-center text-muted">Loading daily entries...</td></tr>
                                </tbody>
                                <tfoot>
                                <tr class="table-active">
                                    <th class="text-end" colspan="3">Totals for Week:</th>
                                    <th id="totalRegular">0.00</th>
                                    <th id="totalOvertime1_5">0.00</th>
                                    <th id="totalTravel">0.00</th>
                                    <th id="totalShift30">0.00</th>
                                    <th id="totalParking">$0.00</th>
                                    <th class="text-muted">-</th>
                                    <th id="totalOtherExpenses">$0.00</th>
                                    <th class="text-muted">-</th>
                                    <th id="totalMeal">0</th>
                                    <th id="totalSiteAllowance1">0.00</th>
                                </tr>
                                <tr class="table-secondary">
                                    <th colspan="6" class="text-end">Total Hours (Regular + OT 1.5 + Travel + Shift)</th>
                                    <th colspan="7" id="totalHoursSummary">0.00</th>
                                </tr>
                                <tr class="table-secondary">
                                    <th colspan="6" class="text-end">Total Expenses (Parking + Other)</th>
                                    <th colspan="7" id="totalExpensesSummary">$0.00</th>
                                </tr>
                                </tfoot>
                            </table>
                        </div>

                        <div class="row row-deck row-cards mt-5 align-items-stretch">
                            <div class="col-md-6 d-flex">
                                <div class="card flex-fill">
                                    <div class="card-header">
                                        <h3 class="card-title">Timesheet Hours Breakdown</h3>
                                    </div>
                                    <div class="card-body">
                                        <canvas id="weeklyHoursChart" style="max-height: 300px;"></canvas>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 d-flex">
                                <div class="card flex-fill">
                                    <div class="card-header">
                                        <h3 class="card-title">Timesheet Expenses</h3>
                                    </div>
                                    <div class="card-body">
                                        <canvas id="weeklyCurrencyChart" style="max-height: 300px;"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="error-container" class="text-center text-danger" style="display: none;"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const urlParams = new URLSearchParams(window.location.search);
            const timesheetID = urlParams.get('id');
            const subcontractorID = '<?php echo htmlspecialchars($subcontractorID); ?>';

            let weeklyHoursChartInstance = null;
            let weeklyCurrencyChartInstance = null;

            // Weekly approval context
            let subEmployeeUserID = null;
            let weekStartISO = null;

            // ADDED: track if any daily entry is ProcessedForPO
            let hasDailyProcessedPO = false;

            function getInitials(name) {
                if (!name) return 'N/A';
                const parts = name.trim().split(/\s+/);
                return (parts[0][0] || '').toUpperCase() + ((parts[parts.length - 1][0] || '').toUpperCase());
            }

            function getStatusBadge(status) {
                let badgeClass = 'bg-secondary-lt';
                switch(status) {
                    case 'Submitted': badgeClass = 'bg-yellow-lt'; break;
                    case 'Approved': badgeClass = 'bg-green-lt'; break;
                    case 'Rejected': badgeClass = 'bg-red-lt'; break;
                    case 'ProcessedForPO':
                    case 'ProcessedForPayroll': badgeClass = 'bg-blue-lt'; break;
                    default: badgeClass = 'bg-secondary-lt';
                }
                return `<span class="badge ${badgeClass}">${status}</span>`;
            }

            function formatCurrency(n) {
                const val = parseFloat(n || 0);
                return '$' + val.toFixed(2);
            }

            function formatUnits(n) {
                const val = parseFloat(n);
                if (!isFinite(val)) {
                    return '0';
                }
                return Number.isInteger(val) ? String(val) : val.toFixed(2);
            }

            function formatHours(n) {
                const val = parseFloat(n);
                if (!isFinite(val)) {
                    return '0.00 hrs';
                }
                return `${val.toFixed(2)} hrs`;
            }

            function escapeHtml(value) {
                if (typeof value !== 'string') return '';
                return value
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function formatJobNote(note) {
                if (!note) {
                    return '<span class="text-muted">No note</span>';
                }
                const safe = escapeHtml(String(note));
                return `<span class="text-wrap">${safe.replace(/\n/g, '<br>')}</span>`;
            }

            function normalizeUploadPath(filePath) {
                if (typeof filePath !== 'string') return '';
                return filePath.trim()
                    .replace(/\\/g, '/')
                    .replace(/^(\.\.\/)+/, '')
                    .replace(/^\/+/, '');
            }

            function buildReceiptUrl(path) {
                const normalized = normalizeUploadPath(path);
                if (!normalized) return '';
                const withUploads = normalized.startsWith('uploads/') ? normalized : `uploads/${normalized}`;
                return `../../${withUploads}`;
            }

            function renderReceiptCell(path) {
                const url = buildReceiptUrl(path);
                if (!url) return '<span class="text-muted">No receipt</span>';
                const safeUrl = encodeURI(url);
                return `<a href="${safeUrl}" target="_blank" rel="noopener" class="btn btn-link p-0">View Receipt</a>`;
            }

            // Week starts on Saturday
            function computeWeekStart(dateStr) {
                const d = new Date(dateStr + 'T00:00:00');
                const day = d.getDay(); // 0=Sun..6=Sat
                const delta = (day - 6 + 7) % 7; // days to go back to Saturday
                d.setDate(d.getDate() - delta);
                const y = d.getFullYear();
                const m = String(d.getMonth() + 1).padStart(2, '0');
                const dayStr = String(d.getDate()).padStart(2, '0');
                return `${y}-${m}-${dayStr}`;
            }

            function niceLongDate(dateStr) {
                const d = new Date(dateStr + 'T00:00:00');
                // Australian format with weekday and short month (e.g. Wednesday, 17 Sep 2025)
                return d.toLocaleDateString('en-AU', { weekday: 'long', month: 'short', day: 'numeric' });
            }

            function fetchWeeklyDetails(userID, weekStart) {
                const url = `../../operations/timesheet_operations.php?action=get_weekly_timesheet_details&user_id=${encodeURIComponent(userID)}&week_start=${encodeURIComponent(weekStart)}`;
                fetch(url)
                    .then(r => r.json())
                    .then(data => {
                        if (data.success && data.details) {
                            populateWeeklyDetails(data.details);
                            populateWeeklyActionButtons(data.details);
                            updateChartsFromDetails(data.details.items || []);
                        } else {
                            showError(data.message || 'Could not retrieve weekly timesheet details.');
                        }
                    })
                    .catch(err => {
                        console.error('Weekly Fetch Error:', err);
                        showError('An error occurred while fetching weekly data.');
                    });
            }

            function fetchInitialTimesheetThenWeekly() {
                if (!timesheetID) {
                    showError('No Timesheet ID provided in the URL.');
                    return;
                }
                // First fetch this timesheet to get sub-employee and a date, then load full weekly details
                const url = `../../operations/timesheet_operations.php?action=get_timesheet_details&id=${timesheetID}&subcontractorID=${encodeURIComponent(subcontractorID)}`;
                fetch(url)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.details) {
                            // derive user and week start from this single timesheet
                            subEmployeeUserID = data.details.userID;
                            const firstItem = (data.details.items || [])[0];
                            if (!firstItem) {
                                showError('No items found on this timesheet.');
                                return;
                            }
                            weekStartISO = computeWeekStart(firstItem.work_date);
                            // Now fetch the whole week view for this sub-employee
                            fetchWeeklyDetails(subEmployeeUserID, weekStartISO);
                        } else {
                            showError(data.message || 'Could not retrieve timesheet details.');
                        }
                    })
                    .catch(error => {
                        console.error('Fetch Error:', error);
                        showError('An error occurred while fetching data.');
                    });
            }

            function populateWeeklyDetails(summary) {
                // Remove placeholders
                document.querySelectorAll('.placeholder-glow').forEach(el => el.remove());
                document.querySelectorAll('.placeholder').forEach(el => el.classList.remove('placeholder', 'col-4', 'col-5', 'col-6', 'col-7', 'col-8'));

                const employeeFullName = `${summary.first_name} ${summary.last_name}`;
                document.getElementById('timesheetTitle').textContent = `Timesheet for ${employeeFullName}`;
                document.getElementById('employeeName').textContent = employeeFullName;

                weekStartISO = summary.week_start_date || weekStartISO;
                if (weekStartISO) {
                    const d = new Date(weekStartISO + 'T00:00:00');
                    document.getElementById('weekStartText').textContent = `Week starting ${d.toLocaleDateString('en-AU', { year: 'numeric', month: 'long', day: 'numeric' })}`;
                }

                // Avatar
                const avatar = document.getElementById('employeeAvatar');
                if (summary.profile_picture) {
                    avatar.style.backgroundImage = `url('../../uploads/avatars/${summary.profile_picture}')`;
                } else {
                    avatar.textContent = getInitials(employeeFullName);
                }

                // Status chip in header summary
                document.getElementById('timesheetOverallStatus').innerHTML = getStatusBadge(summary.status || 'N/A');

                // Build table rows
                const itemsBody = document.getElementById('timesheetItemsBody');
                itemsBody.innerHTML = '';

                const items = Array.isArray(summary.items) ? summary.items : [];
                if (!items.length) {
                    itemsBody.innerHTML = '<tr><td colspan="13" class="text-center text-muted">No work items recorded for this week.</td></tr>';
                } else {
                    // ADDED: compute if any daily status is ProcessedForPO
                    hasDailyProcessedPO = items.some(i => String(i.status || '').toLowerCase() === 'processedforpo');

                    items.forEach(item => {
                        const reg = parseFloat(item.regular_hours || 0);
                        const ot15 = parseFloat(item.overtime_1_5_hours || 0);
                        const travel = parseFloat(item.travel_time_hours || 0);
                        const park = parseFloat(item.parking_cost || 0);
                        const other = parseFloat(item.other_reimbursable_expenses || 0);
                        const meal = parseFloat(item.meal_allowance || 0);
                        const shift30 = parseFloat(item.shift_allowance_30_hours || 0);
                        const site1 = parseFloat(item.site_allowance_1 || 0);

                        const displayDate = niceLongDate(item.work_date);
                        const parkingReceiptCell = renderReceiptCell(item.parking_receipt_path);
                        const otherReceiptCell = renderReceiptCell(item.other_expense_receipt_path);
                        const row = document.createElement('tr');
                        row.innerHTML = `
                    <td>${displayDate}</td>
                    <td>${item.job_name || 'N/A'}</td>
                    <td>${getStatusBadge(item.status || summary.status || 'N/A')}</td>
                    <td>${reg.toFixed(2)}</td>
                    <td>${ot15.toFixed(2)}</td>
                    <td>${travel.toFixed(2)}</td>
                    <td>${shift30.toFixed(2)}</td>
                    <td>${formatCurrency(park)}</td>
                    <td>${parkingReceiptCell}</td>
                    <td>${formatCurrency(other)}</td>
                    <td>${otherReceiptCell}</td>
                    <td>${formatUnits(meal)}</td>
                    <td>${formatHours(site1)}</td>
                `;
                        itemsBody.appendChild(row);

                        const noteRow = document.createElement('tr');
                        noteRow.className = 'table-light';
                        noteRow.innerHTML = `<td colspan="13"><strong>Job Note:</strong> ${formatJobNote(item.job_note)}</td>`;
                        itemsBody.appendChild(noteRow);
                    });
                }

                // Header summary numbers (coarse overview)
                const totalRegularHours = parseFloat(summary.total_regular_hours || 0);
                const totalOvertimeHours = parseFloat(summary.total_overtime_1_5_hours || 0) + parseFloat(summary.total_overtime_2_0_hours || 0);
                const totalExpenses =
                    parseFloat(summary.total_parking_cost || 0) +
                    parseFloat(summary.total_other_reimbursable_expenses || 0);
                const totalSiteAllowanceHours = parseFloat(summary.total_site_allowance_1 || 0);
                const totalShiftHours = parseFloat(summary.total_shift_allowance_30_hours || 0);
                const totalHoursCombined = totalRegularHours +
                    parseFloat(summary.total_overtime_1_5_hours || 0) +
                    parseFloat(summary.total_travel_time_hours || 0) +
                    totalShiftHours;

                document.getElementById('totalRegularOverall').textContent = totalRegularHours.toFixed(2);
                document.getElementById('totalOvertimeOverall').textContent = totalOvertimeHours.toFixed(2);
                document.getElementById('totalExpensesOverall').textContent = formatCurrency(totalExpenses);
                document.getElementById('totalRegularOverall_sm').textContent = totalRegularHours.toFixed(2);
                document.getElementById('totalOvertimeOverall_sm').textContent = totalOvertimeHours.toFixed(2);
                document.getElementById('totalExpensesOverall_sm').textContent = formatCurrency(totalExpenses);
                document.getElementById('totalHoursSummary').textContent = totalHoursCombined.toFixed(2);
                document.getElementById('totalExpensesSummary').textContent = formatCurrency(totalExpenses);

                // Footer totals (server-calculated)
                const tot = summary;
                const num = v => parseFloat(v || 0);

                document.getElementById('totalRegular').textContent = num(tot.total_regular_hours).toFixed(2);
                document.getElementById('totalOvertime1_5').textContent = num(tot.total_overtime_1_5_hours).toFixed(2);
                document.getElementById('totalTravel').textContent = num(tot.total_travel_time_hours).toFixed(2);
                document.getElementById('totalParking').textContent = formatCurrency(num(tot.total_parking_cost));
                document.getElementById('totalOtherExpenses').textContent = formatCurrency(num(tot.total_other_reimbursable_expenses));
                document.getElementById('totalShift30').textContent = num(tot.total_shift_allowance_30_hours).toFixed(2);
                document.getElementById('totalMeal').textContent = formatUnits(tot.total_meal_allowance);
                document.getElementById('totalSiteAllowance1').textContent = formatHours(num(tot.total_site_allowance_1));
            }

            function populateWeeklyActionButtons(summary) {
                const actionBar = document.getElementById('action-bar');
                actionBar.innerHTML = '';

                // Always show weekly Approve/Reject for subcontractor (applies to all submitted timesheets of this sub-employee in the week)
                const canApprove = ['Submitted', 'Rejected', 'Draft'].includes(summary.status) || summary.status === 'N/A';
                const approveDisabledAttr = canApprove ? '' : 'disabled';
                const primaryHtml = `
            <button class="btn btn-success me-2" ${approveDisabledAttr} onclick="handleApproveWeek()">Approve</button>
            <button class="btn btn-danger" onclick="handleRejectWeek()">Reject</button>
        `;

                actionBar.innerHTML = primaryHtml;

                // ADDED: if any daily row is ProcessedForPO, disable both buttons
                if (hasDailyProcessedPO) {
                    disableApproveRejectButtons('Disabled because at least one daily entry is ProcessedForPO.');
                }
            }

            // ADDED: helper to disable approve/reject buttons without altering existing markup
            function disableApproveRejectButtons(titleText) {
                const approveBtn = document.querySelector('#action-bar button.btn-success');
                const rejectBtn  = document.querySelector('#action-bar button.btn-danger');
                [approveBtn, rejectBtn].forEach(btn => {
                    if (btn) {
                        btn.disabled = true;
                        btn.title = titleText || 'Disabled';
                        // Visual hint without changing existing classes
                        btn.style.opacity = '0.65';
                        btn.style.pointerEvents = 'none';
                    }
                });
            }

            // Approve/Reject ALL timesheets for this sub-employee for the week
            function updateWeeklyStatus(status, rejectionReason = null) {
                if (!subEmployeeUserID || !weekStartISO) {
                    Swal.fire('Error', 'Missing sub-employee or week information to perform weekly action.', 'error');
                    return;
                }
                const payload = {
                    userID: subEmployeeUserID,
                    week_start: weekStartISO,
                    status: status
                };
                if (rejectionReason) payload.rejection_reason = rejectionReason;

                fetch('../../operations/timesheet_operations.php?action=update_weekly_status', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success!', data.message, 'success').then(() => {
                                // Back to list to see the updated state
                                window.location.href = 'timesheets.php';
                            });
                        } else {
                            Swal.fire('Error!', data.message || 'Failed to update weekly status.', 'error');
                        }
                    })
                    .catch(err => {
                        console.error('Weekly Update Error:', err);
                        Swal.fire('Error!', 'An error occurred while updating the weekly status.', 'error');
                    });
            }

            window.handleApproveWeek = function() {
                Swal.fire({
                    title: 'Approve all submitted timesheets?',
                    text: 'This approves all submitted timesheets for this sub-employee for the selected week.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Approve All',
                    confirmButtonColor: '#16a34a'
                }).then(result => {
                    if (result.isConfirmed) {
                        updateWeeklyStatus('Approved');
                    }
                });
            };

            window.handleRejectWeek = function() {
                Swal.fire({
                    title: 'Reject entire week',
                    input: 'textarea',
                    inputLabel: 'Please provide a reason (applies to all timesheets in the week):',
                    inputPlaceholder: 'Type your reason here...',
                    showCancelButton: true,
                    confirmButtonText: 'Reject All',
                    confirmButtonColor: '#d33',
                    preConfirm: (reason) => {
                        if (!reason) {
                            Swal.showValidationMessage('A reason is required to reject the week.');
                        }
                        return reason;
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        updateWeeklyStatus('Rejected', result.value);
                    }
                });
            };

            function updateChartsFromDetails(items) {
                let totalOrdinaryHours = 0;
                let totalOT15Hours = 0;
                let totalTravelHours = 0;
                let totalShiftHours = 0;
                let totalSite1 = 0;
                let totalParkingCost = 0;
                let totalOtherExpenses = 0;

                items.forEach(item => {
                    totalOrdinaryHours += parseFloat(item.regular_hours || 0);
                    totalOT15Hours += parseFloat(item.overtime_1_5_hours || 0);
                    totalTravelHours += parseFloat(item.travel_time_hours || 0);
                    totalShiftHours += parseFloat(item.shift_allowance_30_hours || 0);
                    totalSite1 += parseFloat(item.site_allowance_1 || 0);
                    totalParkingCost += parseFloat(item.parking_cost || 0);
                    totalOtherExpenses += parseFloat(item.other_reimbursable_expenses || 0);
                });

                renderHoursChart(totalOrdinaryHours, totalOT15Hours, totalTravelHours, totalShiftHours, totalSite1);
                renderCurrencyChart(totalParkingCost, totalOtherExpenses);
            }

            function renderHoursChart(totalOrdinaryHours, totalOT15Hours, totalTravelHours, totalShiftHours, totalSiteAllowanceHours) {
                const hoursCtx = document.getElementById('weeklyHoursChart');
                if (!hoursCtx) return;
                if (weeklyHoursChartInstance) weeklyHoursChartInstance.destroy();

                weeklyHoursChartInstance = new Chart(hoursCtx, {
                    type: 'bar',
                    data: {
                        labels: ['Regular Hours', 'OT 1.5 Hours', 'Travel Hours', 'Shift Hours', 'Site Allowance Hours'],
                        datasets: [{
                            label: 'Total Hours',
                            data: [totalOrdinaryHours, totalOT15Hours, totalTravelHours, totalShiftHours, totalSiteAllowanceHours],
                            backgroundColor: [
                                'rgba(75, 192, 192, 0.7)',
                                'rgba(255, 159, 64, 0.7)',
                                'rgba(54, 162, 235, 0.7)',
                                'rgba(153, 102, 255, 0.7)',
                                'rgba(201, 203, 207, 0.7)'
                            ],
                            borderColor: [
                                'rgba(75, 192, 192, 1)',
                                'rgba(255, 159, 64, 1)',
                                'rgba(54, 162, 235, 1)',
                                'rgba(153, 102, 255, 1)',
                                'rgba(201, 203, 207, 1)'
                            ],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: { display: true, text: 'Hours' }
                            }
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        let label = context.dataset.label || '';
                                        if (label) label += ': ';
                                        label += parseFloat(context.raw).toFixed(1) + ' hours';
                                        return label;
                                    }
                                }
                            }
                        }
                    }
                });
            }

            function renderCurrencyChart(totalParkingCost, totalOtherExpenses) {
                const currencyCtx = document.getElementById('weeklyCurrencyChart');
                if (!currencyCtx) return;
                if (weeklyCurrencyChartInstance) weeklyCurrencyChartInstance.destroy();

                const labels = [];
                const values = [];
                const cats = [
                    { label: 'Parking Cost', value: totalParkingCost },
                    { label: 'Other Expenses', value: totalOtherExpenses }
                ];
                cats.forEach(c => { if (c.value > 0) { labels.push(c.label); values.push(c.value); } });

                if (!values.length) {
                    currencyCtx.style.display = 'none';
                    const parentDiv = currencyCtx.closest('.card-body');
                    let noDataMessage = parentDiv.querySelector('.no-chart-data-message');
                    if (!noDataMessage) {
                        noDataMessage = document.createElement('p');
                        noDataMessage.className = 'text-center text-muted py-4 no-chart-data-message';
                        noDataMessage.textContent = 'No expenses recorded for this timesheet.';
                        parentDiv.appendChild(noDataMessage);
                    }
                    return;
                } else {
                    currencyCtx.style.display = 'block';
                    const parentDiv = currencyCtx.closest('.card-body');
                    const noDataMessage = parentDiv.querySelector('.no-chart-data-message');
                    if (noDataMessage) noDataMessage.remove();
                }

                weeklyCurrencyChartInstance = new Chart(currencyCtx, {
                    type: 'doughnut',
                    data: {
                        labels,
                        datasets: [{
                            label: 'Amount (AUD)',
                            data: values,
                            backgroundColor: [
                                'rgba(255, 99, 132, 0.7)',
                                'rgba(54, 162, 235, 0.7)',
                                'rgba(255, 206, 86, 0.7)',
                                'rgba(75, 192, 192, 0.7)',
                                'rgba(153, 102, 255, 0.7)',
                                'rgba(255, 159, 64, 0.7)',
                                'rgba(100, 200, 150, 0.7)'
                            ],
                            borderColor: [
                                'rgba(255, 99, 132, 1)',
                                'rgba(54, 162, 235, 1)',
                                'rgba(255, 206, 86, 1)',
                                'rgba(75, 192, 192, 1)',
                                'rgba(153, 102, 255, 1)',
                                'rgba(255, 159, 64, 1)',
                                'rgba(100, 200, 150, 1)'
                            ],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'right',
                                labels: { boxWidth: 20, padding: 15, font: { size: 12 } }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const label = context.label || '';
                                        const value = parseFloat(context.raw).toFixed(2);
                                        const total = context.dataset.data.reduce((acc, current) => acc + current, 0);
                                        const percentage = total ? ((value / total) * 100).toFixed(1) : '0.0';
                                        return `${label}: $${value} (${percentage}%)`;
                                    }
                                }
                            }
                        }
                    }
                });
            }

            function showError(message) {
                document.getElementById('details-container').style.display = 'none';
                const errorContainer = document.getElementById('error-container');
                errorContainer.textContent = message;
                errorContainer.style.display = 'block';
                document.getElementById('timesheetTitle').textContent = 'Error';
                document.getElementById('action-bar').innerHTML = '';
            }

            // Start
            fetchInitialTimesheetThenWeekly();
        });
    </script>

<?php include '../components/footer.php'; ?>
