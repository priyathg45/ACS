<?php
include_once('header.php');
$availableCalendarOwners = ['andrew', 'other'];
$sessionOwner = strtolower($_SESSION['super_admin'] ?? '');
$defaultCalendarOwner = in_array($sessionOwner, $availableCalendarOwners, true) ? $sessionOwner : 'all';
?>

    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Employee Schedule Report</h3>
                    <div class="ms-auto text-secondary">
                        <a href="#" class="btn btn-primary d-none d-sm-inline-block" onclick="exportReport()">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2" /><polyline points="7 11 12 16 17 11" /><line x1="12" y1="4" x2="12" y2="15" /></svg>
                            Export Report
                        </a>
                    </div>
                </div>

                <div class="card-body border-bottom py-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-sm-6 col-md-3">
                            <label class="form-label">Start Date</label>
                            <input type="date" id="startDate" class="form-control">
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <label class="form-label">End Date</label>
                            <input type="date" id="endDate" class="form-control">
                        </div>
                        <div class="col-sm-6 col-md-2">
                            <label class="form-label d-none d-sm-block">&nbsp;</label>
                            <button class="btn btn-secondary w-100" id="setWeekBtn" title="Set Saturday–Friday of the current week">This Week (Sat–Fri)</button>
                        </div>
                        <div class="col-sm-12 col-md-4">
                            <label class="form-label mb-1 d-block">Owner</label>
                            <div class="btn-group owner-filter-group flex-wrap" role="group" aria-label="Owner filter">
                                <input type="radio" class="btn-check" name="ownerFilter" id="ownerFilterAll" value="all" <?php echo $defaultCalendarOwner === 'all' ? 'checked' : ''; ?>>
                                <label class="btn btn-outline-primary" for="ownerFilterAll">All</label>

                                <input type="radio" class="btn-check" name="ownerFilter" id="ownerFilterAndrew" value="andrew" <?php echo $defaultCalendarOwner === 'andrew' ? 'checked' : ''; ?>>
                                <label class="btn btn-outline-primary" for="ownerFilterAndrew">Andrew</label>

                                <input type="radio" class="btn-check" name="ownerFilter" id="ownerFilterother" value="other" <?php echo $defaultCalendarOwner === 'other' ? 'checked' : ''; ?>>
                                <label class="btn btn-outline-primary" for="ownerFilterother">Other</label>
                            </div>
                        </div>
                    </div>
                    <div class="small text-muted mt-2">
                        <span class="badge bg-blue-lt me-2">Sat–Fri week view</span>
                        <span class="badge bg-green-lt me-2">Assigned</span>
                        <span class="badge bg-red-lt">Unassigned</span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table" id="scheduleReportTable">
                        <thead id="scheduleReportThead"></thead>
                        <tbody id="scheduleReportBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* Subtle weekend highlighting */
        th[data-wd="Sat"], td[data-wd="Sat"] { background: rgba(13,110,253,.04); }
        th[data-wd="Sun"], td[data-wd="Sun"] { background: rgba(220,53,69,.04); }
        th.is-today { outline: 2px solid rgba(25,135,84,.5); outline-offset: -2px; border-radius: .25rem; }
    </style>

    <script>
        let scheduleReportData = null;
        let currentDateHeaders = [];
        const WD_MAP = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat']; // 0..6
        const SATURDAY_FIRST = [6,0,1,2,3,4,5]; // order for a week header

        function debounce(func, delay) {
            let timeoutId;
            return function(...args) {
                clearTimeout(timeoutId);
                timeoutId = setTimeout(() => func.apply(this, args), delay);
            };
        }

        function getAvatarColor(name) {
            const colors = ['bg-blue-lt', 'bg-azure-lt', 'bg-indigo-lt', 'bg-purple-lt', 'bg-pink-lt', 'bg-red-lt', 'bg-orange-lt', 'bg-yellow-lt', 'bg-lime-lt', 'bg-green-lt', 'bg-teal-lt', 'bg-cyan-lt'];
            if (!name) return colors[0];
            const charCodeSum = name.split('').reduce((sum, char) => sum + char.charCodeAt(0), 0);
            return colors[charCodeSum % colors.length];
        }

        function daysBetween(a, b) {
            const d1 = new Date(a + 'T00:00:00');
            const d2 = new Date(b + 'T00:00:00');
            return Math.round((d2 - d1) / 86400000);
        }

        function getDateISO(d) {
            const z = new Date(d); z.setHours(0,0,0,0);
            const local = new Date(z.getTime() - z.getTimezoneOffset()*60000);
            return local.toISOString().split('T')[0];
        }

        function getWeekDates(startDate, endDate) {
            const dates = [];
            let currentDate = new Date(startDate + 'T00:00:00');
            const stopDate = new Date(endDate + 'T00:00:00');
            while (currentDate <= stopDate) {
                dates.push(getDateISO(currentDate));
                currentDate.setDate(currentDate.getDate() + 1);
            }
            return dates;
        }

        // Sat–Fri containing the given date
        function getSaturdayToFridayRange(date = new Date()) {
            const referenceDate = new Date(date);
            referenceDate.setHours(0,0,0,0);
            const day = referenceDate.getDay(); // 0=Sun ... 6=Sat
            const daysSinceSaturday = (day + 1) % 7;
            const saturday = new Date(referenceDate);
            saturday.setDate(referenceDate.getDate() - daysSinceSaturday);
            const friday = new Date(saturday);
            friday.setDate(saturday.getDate() + 6);
            return { saturday, friday };
        }

        // Align a <=7-day selection to its Sat–Fri week, update inputs if needed
        function maybeAlignToSatFri() {
            const startEl = document.getElementById('startDate');
            const endEl = document.getElementById('endDate');
            const start = startEl.value;
            const end = endEl.value;
            if (!start || !end) return { start, end, aligned: false };

            const span = daysBetween(start, end);
            if (span <= 6) {
                const anchor = new Date(start + 'T00:00:00');
                const { saturday, friday } = getSaturdayToFridayRange(anchor);
                const satISO = getDateISO(saturday);
                const friISO = getDateISO(friday);

                // Only auto-update if different
                const changed = (start !== satISO) || (end !== friISO);
                if (changed) {
                    startEl.value = satISO;
                    endEl.value = friISO;
                }
                return { start: satISO, end: friISO, aligned: changed };
            }
            // Multi-week range => keep as is (chronological)
            return { start, end, aligned: false };
        }

        function formatDateForInput(date) {
            return getDateISO(date);
        }

        function truncateText(text, maxLength = 20) {
            if (!text) return '';
            return text.length > maxLength ? text.slice(0, Math.max(0, maxLength - 3)) + '...' : text;
        }

        function isLeaveEntry(assignment) {
            return assignment && assignment.toString().toLowerCase().includes('leave');
        }

        function normalizeOwner(owner) {
            return (owner || '').toString().trim().toLowerCase();
        }

        function getSelectedOwnerFilter() {
            return document.querySelector('input[name="ownerFilter"]:checked')?.value || 'all';
        }

        function matchesOwner(employee, ownerFilter = getSelectedOwnerFilter()) {
            if (ownerFilter === 'all') return true;
            return normalizeOwner(employee.super_admin) === ownerFilter;
        }

        function getDisplayRole(employee) {
            const roleLabel = employee.role ? employee.role.replace(/([A-Z])/g, ' $1').trim() : 'Team Member';
            return employee.is_contractor ? `${roleLabel} (Owner)` : roleLabel;
        }

        function formatDateHeader(date) {
            const d = new Date(date + 'T00:00:00');
            const wd = WD_MAP[d.getDay()];
            return `${wd} ${date}`;
        }

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function downloadBlob(blob, filename) {
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
        }

        function buildHeaders(startDate, endDate) {
            // If exactly one Sat–Fri week, force Saturday-first order (7 columns).
            const span = daysBetween(startDate, endDate);
            let dates = getWeekDates(startDate, endDate);

            if (span === 6) {
                // sort by Saturday-first using weekday order
                dates.sort((a, b) => {
                    const da = new Date(a + 'T00:00:00').getDay();
                    const db = new Date(b + 'T00:00:00').getDay();
                    return SATURDAY_FIRST.indexOf(da) - SATURDAY_FIRST.indexOf(db);
                });
            }
            return dates;
        }

        function loadScheduleReport() {
            const tbody = document.getElementById('scheduleReportBody');
            const thead = document.getElementById('scheduleReportThead');

            const { start, end } = maybeAlignToSatFri();

            if (!start || !end) {
                scheduleReportData = null;
                currentDateHeaders = [];
                thead.innerHTML = '';
                tbody.innerHTML = `<tr><td colspan="10" class="text-center text-muted py-5">Please select both start and end dates to view the report.</td></tr>`;
                return;
            }

            if (new Date(start) > new Date(end)) {
                scheduleReportData = null;
                currentDateHeaders = [];
                thead.innerHTML = '';
                tbody.innerHTML = `<tr><td colspan="10" class="text-center text-danger py-5">The start date cannot be later than the end date.</td></tr>`;
                return;
            }

            tbody.innerHTML = `<tr><td colspan="10" class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><div class="text-muted mt-2">Loading report...</div></td></tr>`;

            const formData = new FormData();
            formData.append('action', 'get_employee_schedule_report');
            formData.append('start_date', start);
            formData.append('end_date', end);

            fetch('../../operations/report_operations.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(response => {
                currentDateHeaders = buildHeaders(start, end);

                // Build Saturday-first weekly header (when applicable), with weekend highlighting
                const todayISO = getDateISO(new Date());
                const headCells = currentDateHeaders.map(date => {
                    const d = new Date(date + 'T00:00:00');
                    const wd = WD_MAP[d.getDay()];
                    const mmdd = date.substring(5);
                    const isToday = (date === todayISO) ? ' is-today' : '';
                    return `<th class="text-center text-nowrap${isToday}" data-wd="${wd}">
                                ${wd}<br><span class="text-muted">${mmdd}</span>
                            </th>`;
                }).join('');

                thead.innerHTML = `
                    <tr>
                        <th class="w-25">Employee</th>
                        ${headCells}
                    </tr>
                `;

                if (response.success && response.data) {
                    scheduleReportData = response.data;
                    renderReport();
                } else {
                    scheduleReportData = null;
                    const colSpan = (currentDateHeaders.length || 0) + 1;
                    tbody.innerHTML = `<tr><td colspan="${colSpan}" class="text-center text-danger py-5">${response.error || 'Failed to load report.'}</td></tr>`;
                }
            })
            .catch(err => {
                console.error('Error fetching schedule report:', err);
                scheduleReportData = null;
                currentDateHeaders = [];
                thead.innerHTML = '';
                tbody.innerHTML = `<tr><td colspan="10" class="text-center text-danger py-5">An error occurred while loading the report.</td></tr>`;
            });
        }

        function renderReport() {
            const tbody = document.getElementById('scheduleReportBody');
            const colSpan = (currentDateHeaders.length || 0) + 1;
            if (!scheduleReportData) return;

            const ownerFilter = getSelectedOwnerFilter();

            tbody.innerHTML = '';
            let hasRows = false;

            const filteredDirectEmployees = (scheduleReportData.direct_employees || []).filter(e => matchesOwner(e, ownerFilter));
            if (filteredDirectEmployees.length > 0) {
                hasRows = true;
                tbody.innerHTML += `<tr class="bg-light"><td colspan="${colSpan}" class="text-primary fw-bold">Direct Employees</td></tr>`;
                filteredDirectEmployees.forEach(employee => {
                    tbody.innerHTML += renderEmployeeRow(employee);
                });
            }

            (scheduleReportData.sub_contractors || []).forEach(company => {
                const filteredEmployees = (company.employees || []).filter(e => matchesOwner(e, ownerFilter));
                if (!filteredEmployees.length) return;
                hasRows = true;
                tbody.innerHTML += `<tr class="bg-light"><td colspan="${colSpan}" class="text-indigo fw-bold">${escapeHtml(company.company_name || 'Sub Contractor')}</td></tr>`;
                filteredEmployees.forEach(employee => {
                    tbody.innerHTML += renderEmployeeRow(employee);
                });
            });

            if (!hasRows) {
                tbody.innerHTML = `<tr><td colspan="${colSpan}" class="text-center text-muted py-5">No employees found for the selected filters.</td></tr>`;
            } else {
                new bootstrap.Tooltip(document.body, { selector: '[data-bs-toggle="tooltip"]' });
            }
        }

        function renderEmployeeRow(employee) {
            const initials = employee.name ? employee.name.split(' ').map(n => n[0]).join('') : '';
            const avatarPath = employee.profile_picture ? `../../uploads/avatars/${employee.profile_picture}` : '';
            const avatar = employee.profile_picture
                ? `<span class="avatar me-3" style="background-image: url('${avatarPath}')"></span>`
                : `<span class="avatar me-3 ${getAvatarColor(employee.name)}">${initials}</span>`;
            const displayRole = getDisplayRole(employee);

            let assignmentsHtml = '';
            (currentDateHeaders || []).forEach(date => {
                const assignment = employee.assignments?.[date] || 'Unassigned';
                const isAssigned = assignment !== 'Unassigned';
                const isLeave = isLeaveEntry(assignment);
                const badgeColor = !isAssigned
                    ? 'bg-red-lt'
                    : isLeave
                        ? 'bg-yellow-lt text-dark'
                        : 'bg-green-lt';

                const wd = WD_MAP[new Date(date + 'T00:00:00').getDay()];
                assignmentsHtml += `
                    <td class="text-center" data-wd="${wd}">
                        <span class="badge ${badgeColor} w-100" data-bs-toggle="tooltip" title="${escapeHtml(assignment)}">
                            ${escapeHtml(truncateText(assignment))}
                        </span>
                    </td>
                `;
            });

            return `
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            ${avatar}
                            <div>
                                <div class="font-weight-medium">${escapeHtml(employee.name || '')}</div>
                                <div class="text-muted">${escapeHtml(displayRole)}</div>
                            </div>
                        </div>
                    </td>
                    ${assignmentsHtml}
                </tr>
            `;
        }

        function exportReport() {
            if (!scheduleReportData || !currentDateHeaders.length) {
                alert('Please load the report before exporting.');
                return;
            }
            const ownerFilter = getSelectedOwnerFilter();
            const headers = ['Group', 'Employee', 'Role', ...currentDateHeaders.map(formatDateHeader)];
            const rows = [];

            const appendEmployeeRows = (employees, groupLabel) => {
                (employees || []).forEach(employee => {
                    if (!matchesOwner(employee, ownerFilter)) return;
                    const row = [groupLabel, employee.name || '', getDisplayRole(employee)];
                    currentDateHeaders.forEach(date => {
                        row.push(employee.assignments?.[date] || 'Unassigned');
                    });
                    rows.push(row);
                });
            };

            appendEmployeeRows(scheduleReportData.direct_employees, 'Direct Employees');
            (scheduleReportData.sub_contractors || []).forEach(company => {
                appendEmployeeRows(company.employees, company.company_name || 'Sub Contractor');
            });

            if (!rows.length) {
                alert('No data available for the selected filters.');
                return;
            }

            const headerHtml = headers.map(t => `<th>${escapeHtml(t)}</th>`).join('');
            const bodyHtml = rows.map(row => `<tr>${row.map(c => `<td>${escapeHtml(c)}</td>`).join('')}</tr>`).join('');
            const tableHtml = `<table><thead><tr>${headerHtml}</tr></thead><tbody>${bodyHtml}</tbody></table>`;
            const blob = new Blob(['\ufeff' + tableHtml], { type: 'application/vnd.ms-excel' });

            const startDate = document.getElementById('startDate').value || 'start';
            const endDate = document.getElementById('endDate').value || 'end';
            const safeFileName = `employee-schedule-${startDate}-to-${endDate}.xls`.replace(/[^a-z0-9-.]/gi, '_');

            downloadBlob(blob, safeFileName);
        }

        function setThisWeek() {
            const { saturday, friday } = getSaturdayToFridayRange();
            document.getElementById('startDate').value = formatDateForInput(saturday);
            document.getElementById('endDate').value = formatDateForInput(friday);
            loadScheduleReport();
        }

        document.addEventListener('DOMContentLoaded', () => {
            setThisWeek(); // default view Sat–Fri this week

            const debouncedLoadReport = debounce(loadScheduleReport, 300);
            document.getElementById('startDate').addEventListener('change', debouncedLoadReport);
            document.getElementById('endDate').addEventListener('change', debouncedLoadReport);
            document.getElementById('setWeekBtn').addEventListener('click', setThisWeek);
            document.querySelectorAll('input[name="ownerFilter"]').forEach(radio => {
                radio.addEventListener('change', renderReport);
            });
        });
    </script>

<?php include_once('../components/footer.php'); ?>
