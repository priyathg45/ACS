<?php include_once('header.php'); ?>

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
                    <div class="row g-2">
                        <div class="col-md-3">
                            <label class="form-label">Start Date</label>
                            <input type="date" id="startDate" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">End Date</label>
                            <input type="date" id="endDate" class="form-control">
                        </div>
                        <div class="col-md-3 align-self-end">
                            <button class="btn btn-secondary" id="setWeekBtn">This Week</button>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table" id="scheduleReportTable">
                        <thead id="scheduleReportThead">
                        </thead>
                        <tbody id="scheduleReportBody">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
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

        function getWeekDates(startDate, endDate) {
            const dates = [];
            let currentDate = new Date(startDate + 'T00:00:00');
            const stopDate = new Date(endDate + 'T00:00:00');
            while (currentDate <= stopDate) {
                dates.push(currentDate.toISOString().split('T')[0]);
                currentDate.setDate(currentDate.getDate() + 1);
            }
            return dates;
        }

        function loadScheduleReport() {
            const startDate = document.getElementById('startDate').value;
            const endDate = document.getElementById('endDate').value;
            const tbody = document.getElementById('scheduleReportBody');
            const thead = document.getElementById('scheduleReportThead');

            tbody.innerHTML = `<tr><td colspan="10" class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><div class="text-muted mt-2">Loading report...</div></td></tr>`;

            const formData = new FormData();
            formData.append('action', 'get_employee_schedule_report');
            formData.append('start_date', startDate);
            formData.append('end_date', endDate);

            fetch('../../operations/report_operations.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(response => {
                    const dateHeaders = getWeekDates(startDate, endDate);

                    thead.innerHTML = `
                <tr>
                    <th class="w-25">Employee</th>
                    ${dateHeaders.map(date => `<th class="text-center text-nowrap">${new Date(date + 'T00:00:00').toLocaleDateString('en-US', { weekday: 'short' })}<br><span class="text-muted">${date.substring(5)}</span></th>`).join('')}
                </tr>
            `;

                    tbody.innerHTML = '';

                    if (response.success && response.data) {
                        const { direct_employees, sub_contractors } = response.data;

                        // Render Direct Employees
                        if (direct_employees.length > 0) {
                            tbody.innerHTML += `<tr class="bg-light"><td colspan="${dateHeaders.length + 1}" class="text-primary fw-bold">Direct Employees</td></tr>`;
                            direct_employees.forEach(employee => {
                                tbody.innerHTML += renderEmployeeRow(employee, dateHeaders);
                            });
                        }

                        // Render Sub-Contractors grouped by company
                        if (sub_contractors.length > 0) {
                            sub_contractors.forEach(company => {
                                tbody.innerHTML += `<tr class="bg-light"><td colspan="${dateHeaders.length + 1}" class="text-indigo fw-bold">${company.company_name}</td></tr>`;
                                company.employees.forEach(employee => {
                                    tbody.innerHTML += renderEmployeeRow(employee, dateHeaders);
                                });
                            });
                        }

                        if (direct_employees.length === 0 && sub_contractors.length === 0) {
                            tbody.innerHTML = `<tr><td colspan="${dateHeaders.length + 1}" class="text-center text-muted py-5">No employees found for the selected dates.</td></tr>`;
                        }

                        new bootstrap.Tooltip(document.body, { selector: '[data-bs-toggle="tooltip"]' });

                    } else {
                        tbody.innerHTML = `<tr><td colspan="${dateHeaders.length + 1}" class="text-center text-danger py-5">${response.error || 'Failed to load report.'}</td></tr>`;
                    }
                })
                .catch(error => {
                    console.error('Error fetching schedule report:', error);
                    tbody.innerHTML = `<tr><td colspan="10" class="text-center text-danger py-5">An error occurred while loading the report.</td></tr>`;
                });
        }

        function renderEmployeeRow(employee, dateHeaders) {
            const initials = employee.name ? employee.name.split(' ').map(n => n[0]).join('') : '';
            const avatarPath = employee.profile_picture ? `../../dist/img/avatars/${employee.profile_picture}` : '';
            const avatar = employee.profile_picture
                ? `<span class="avatar me-3" style="background-image: url('${avatarPath}')"></span>`
                : `<span class="avatar me-3 ${getAvatarColor(employee.name)}">${initials}</span>`;

            let assignmentsHtml = '';
            dateHeaders.forEach(date => {
                const assignment = employee.assignments[date] || 'Unassigned';
                const isAssigned = assignment !== 'Unassigned';
                const badgeColor = isAssigned ? 'bg-green-lt' : 'bg-red-lt';
                const text = isAssigned ? assignment : 'Unassigned';

                assignmentsHtml += `
                <td class="text-center">
                    <span class="badge ${badgeColor} w-100" data-bs-toggle="tooltip" title="${text}">
                        ${text}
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
                            <div class="font-weight-medium">${employee.name}</div>
                            <div class="text-muted">${employee.role.replace(/([A-Z])/g, ' $1').trim()}</div>
                        </div>
                    </div>
                </td>
                ${assignmentsHtml}
            </tr>
        `;
        }

        function exportReport() {
            alert('Export function is not yet implemented.');
        }

        function setThisWeek() {
            const today = new Date();
            const dayOfWeek = today.getDay();
            const monday = new Date(today);
            monday.setDate(today.getDate() - (dayOfWeek === 0 ? 6 : dayOfWeek - 1));
            const friday = new Date(monday);
            friday.setDate(monday.getDate() + 6);

            document.getElementById('startDate').value = monday.toISOString().split('T')[0];
            document.getElementById('endDate').value = friday.toISOString().split('T')[0];
            loadScheduleReport();
        }

        document.addEventListener('DOMContentLoaded', () => {
            setThisWeek();

            const debouncedLoadReport = debounce(loadScheduleReport, 300);
            document.getElementById('startDate').addEventListener('change', debouncedLoadReport);
            document.getElementById('endDate').addEventListener('change', debouncedLoadReport);
            document.getElementById('setWeekBtn').addEventListener('click', setThisWeek);
        });
    </script>

<?php include_once('../components/footer.php'); ?>