<?php
include_once('header.php');
require_once __DIR__ . '/../../service/TimesheetService.php';
?>

    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        .rate-cell {
            position: relative;
            cursor: pointer;
        }
        .rate-cell .edit-icon {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            visibility: hidden;
            opacity: 0;
            transition: opacity 0.2s ease-in-out;
        }
        .rate-cell:hover .edit-icon {
            visibility: visible;
            opacity: 1;
        }
        tr.editing-row {
            background-color: var(--tblr-primary-lt) !important;
        }
        .editing-cell input {
            text-align: right;
        }
        .super-cell {
            text-align: center;
        }
        .super-cell .form-check {
            padding-left: 30px;
            display: inline-block;
        }
        .super-checkbox {
            cursor: pointer;
        }
    </style>

    <div class="page-wrapper">
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col">
                        <h2 id="pageTitle" class="page-title"></h2>
                        <p class="text-secondary mt-1" id="pageDescription"></p>
                    </div>
                </div>
            </div>
        </div>
        <div class="page-body">
            <div class="container-xl" id="contentContainer">
                <div id="singleTableWrapper" class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="ratesDataTable" class="table table-striped table-vcenter table-hover" style="width:100%">
                                <thead>
                                <tr id="tableHeaders"></tr>
                                </thead>
                                <tbody id="ratesTableBody"></tbody>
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
            const pageType = urlParams.get('type') || 'direct';
            const API_URL = '../../operations/pay_rate_operations.php';
            const USER_API_URL = '../../operations/user_operations.php';

            const pageTitle = document.getElementById('pageTitle');
            const pageDescription = document.getElementById('pageDescription');
            const tableHeaders = document.getElementById('tableHeaders');
            const contentContainer = document.getElementById('contentContainer');
            const singleTableWrapper = document.getElementById('singleTableWrapper');
            const mainTbody = document.getElementById('ratesTableBody');

            let dataTableInstance;
            let currentEditingCell = null;
            let originalCellValue = '';
            let roleFilter = '';
            let validRateTypes = [];
            let tableHeaderHtml = '';

            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer);
                    toast.addEventListener('mouseleave', Swal.resumeTimer);
                }
            });

            function getAvatarColor(name) {
                const colors = ['bg-blue-lt', 'bg-azure-lt', 'bg-indigo-lt', 'bg-purple-lt', 'bg-pink-lt', 'bg-red-lt', 'bg-orange-lt', 'bg-yellow-lt', 'bg-lime-lt', 'bg-green-lt', 'bg-teal-lt', 'bg-cyan-lt'];
                if (!name) return colors[0];
                const charCodeSum = name.split('').reduce((sum, char) => sum + char.charCodeAt(0), 0);
                return colors[charCodeSum % colors.length];
            }

            function renderEmployeeRowContent(employee) {
                const name = pageType === 'subcontractor'
                    ? employee.subEmployeeName
                    : (pageType === 'labour' ? employee.labouremployeeName : employee.employeeName);
                const initials = name ? name.split(' ').map(n => n[0]).join('') : '';
                const avatarPath = employee.profile_picture ? `../../uploads/avatars/${employee.profile_picture}` : '';
                const avatar = employee.profile_picture
                    ? `<span class="avatar me-3" style="background-image: url('${avatarPath}')"></span>`
                    : `<span class="avatar me-3 ${getAvatarColor(name)}">${initials}</span>`;
                const roleName = employee.role ? employee.role.replace(/([A-Z])/g, ' $1').trim() : 'Unknown Role';
                return `
            <div class="d-flex align-items-center">
                ${avatar}
                <div>
                    <div class="font-weight-medium">${name}</div>
                    ${pageType === 'subcontractor' ? '' : `<div class="text-muted">${roleName}</div>`}
                </div>
            </div>
        `;
            }

            const toggleSuperStatus = async (checkbox, userID) => {
                const isSuper = checkbox.checked ? 1 : 0;
                const payload = {
                    action: 'toggle_super',
                    user_id: userID,
                    super: isSuper
                };
                try {
                    const response = await fetch(USER_API_URL, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });
                    const data = await response.json();
                    if (!data.success) throw new Error(data.message);
                    Toast.fire({ icon: 'success', title: data.message });
                } catch (error) {
                    checkbox.checked = !isSuper;
                    Toast.fire({ icon: 'error', title: `Error updating super status: ${error.message}` });
                }
            };

            const switchToEditMode = (cell) => {
                if (currentEditingCell && currentEditingCell !== cell) {
                    saveEdit(currentEditingCell);
                }
                currentEditingCell = cell;
                originalCellValue = cell.innerHTML;
                const rawValue = cell.dataset.value || '0';
                cell.classList.add('editing-cell');
                cell.innerHTML = `<input type="number" step="0.01" min="0" class="form-control form-control-sm" value="${rawValue}">`;
                const inputElement = cell.querySelector('input');
                inputElement.focus();
                inputElement.select();
                inputElement.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        inputElement.blur();
                    } else if (e.key === 'Escape') {
                        e.preventDefault();
                        cancelEdit(cell);
                    }
                });
                inputElement.addEventListener('blur', function() {
                    saveEdit(cell);
                });
                const row = cell.closest('tr');
                row.classList.add('editing-row');
                const actions = row.querySelector('.actions-cell');
                if (actions) actions.innerHTML = `<span class="text-warning">Editing...</span>`;
            };

            const saveEdit = async (cellToSave) => {
                if (!cellToSave || !cellToSave.classList.contains('editing-cell')) return;
                const input = cellToSave.querySelector('input');
                if (!input) return;
                const rateType = cellToSave.dataset.rateType;
                const newAmount = input.value;
                const isFixedRate = pageType === 'fixed';

                if (!validRateTypes.includes(rateType)) {
                    Toast.fire({
                        icon: 'error',
                        title: `Invalid rate type: ${rateType}.`
                    });
                    cancelEdit(cellToSave);
                    return;
                }

                if (!newAmount || isNaN(parseFloat(newAmount)) || parseFloat(newAmount) < 0) {
                    Toast.fire({ icon: 'error', title: 'Invalid input: Please enter a valid non-negative number.' });
                    cancelEdit(cellToSave);
                    return;
                }

                const currentFormattedValue = cellToSave.dataset.value;
                const newFormattedValue = parseFloat(newAmount).toFixed(2);
                if (currentFormattedValue === newFormattedValue) {
                    exitEditMode(cellToSave);
                    Toast.fire({ icon: 'info', title: 'No changes made.' });
                    return;
                }

                const payload = isFixedRate
                    ? { action: 'add_fixed_rate', rateType, rateAmount: parseFloat(newAmount) }
                    : { action: 'add_rate', userID: parseInt(cellToSave.closest('tr').dataset.userId), rateType, rateAmount: parseFloat(newAmount) };

                cellToSave.innerHTML = `<div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">Loading...</span></div>`;
                const actionsCell = cellToSave.closest('tr').querySelector('.actions-cell');
                if (actionsCell) actionsCell.innerHTML = `<span class="text-info">Saving...</span>`;

                try {
                    const response = await fetch(API_URL, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });
                    const data = await response.json();
                    if (!data.success) throw new Error(`${data.message} (Rate Type: ${rateType})`);
                    cellToSave.dataset.value = newFormattedValue;
                    exitEditMode(cellToSave, `$${newFormattedValue}`);
                    Toast.fire({ icon: 'success', title: data.message });
                } catch (error) {
                    exitEditMode(cellToSave);
                    Toast.fire({ icon: 'error', title: `Error saving rate (${rateType}): ${error.message}` });
                }
            };

            const exitEditMode = (cell, displayValue = null) => {
                if (!cell) return;
                cell.classList.remove('editing-cell');
                const rateType = cell.dataset.rateType;
                const isFixedRate = pageType === 'fixed';
                const editIconSvg = `<svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-pencil edit-icon" width="18" height="18" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 20h4l10.5 -10.5a2.828 2.828 0 1 0 -4 -4l-10.5 10.5v4" /><path d="M13.5 6.5l4 4" /></svg>`;
                if (displayValue !== null) {
                    cell.innerHTML = `${displayValue}${editIconSvg}`;
                } else {
                    const formatRate = (value) => value ? `$${parseFloat(value).toFixed(2)}` : '<span class="text-secondary">N/A</span>';
                    cell.innerHTML = `${formatRate(cell.dataset.value)}${editIconSvg}`;
                }
                const row = cell.closest('tr');
                if (row) {
                    row.classList.remove('editing-row');
                    const userID = row.dataset.userId;
                    const actions = row.querySelector('.actions-cell');
                    if (actions) {
                        actions.innerHTML = `<a class="btn btn-sm btn-ghost-primary" href="${isFixedRate ? `fixedratehistory.php?rateType=${rateType}` : `ratehistory.php?type=${pageType}&userID=${userID}`}">View History</a>`;
                    }
                }
                currentEditingCell = null;
            };

            const cancelEdit = (cellToCancel) => {
                if (!cellToCancel || !cellToCancel.classList.contains('editing-cell')) return;
                cellToCancel.innerHTML = originalCellValue;
                exitEditMode(cellToCancel);
                Toast.fire({ icon: 'info', title: 'Edit canceled.' });
            };

            document.addEventListener('click', function(event) {
                if (currentEditingCell) {
                    const inputElement = currentEditingCell.querySelector('input');
                    if (inputElement && !currentEditingCell.contains(event.target) && event.target !== inputElement) {
                        saveEdit(currentEditingCell);
                    }
                }
            });

            async function initDualSubcontractorView() {
                pageTitle.textContent = 'Subcontractor Rates';
                pageDescription.textContent = 'Manage rates for both Sub-Employees and Subcontractors. New Xero columns are editable inline.';

                // Include new Xero rate types
                validRateTypes = [
                    'BaseHourly',
                    'Overtime1.5x',
                    'Travel',
                    'ShiftAllowance',
                    'XeroBaseHourly',
                    'XeroOvertime1.5x',
                    'XeroTravel',
                    'XeroShiftAllowance'
                ];

                singleTableWrapper.style.display = 'none';
                contentContainer.innerHTML = `
            <div class="card mb-4">
                <div class="card-header">
                    <h3 class="card-title">Sub-Employee Pay Rates</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="subEmployeesRatesTable" class="table table-striped table-vcenter table-hover" style="width:100%">
                            <thead>
                            <tr>
                                <th>Sub-Employee Name</th>
                                <th class="text-center">Super</th>
                                <th>Company</th>
                                <th class="text-end">Xero Base Hourly</th>
                                <th class="text-end">Base Hourly</th>
                                <th class="text-end">Xero Overtime 1.5x</th>
                                <th class="text-end">Overtime 1.5x</th>
                                <th class="text-end">Xero Travel</th>
                                <th class="text-end">Travel</th>
                                <th class="text-end">Xero Shift 30%</th>
                                <th class="text-end">Shift 30%</th>
                                <th class="text-center" data-orderable="false">Actions</th>
                            </tr>
                            </thead>
                            <tbody id="subEmployeesTbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Subcontractors Rates</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="subcontractorsRatesTable" class="table table-striped table-vcenter table-hover" style="width:100%">
                            <thead>
                            <tr>
                                <th>Subcontractor</th>
                                <th class="text-center">Super</th>
                                <th>Company</th>
                                <th class="text-end">Xero Base Hourly</th>
                                <th class="text-end">Base Hourly</th>
                                <th class="text-end">Xero Overtime 1.5x</th>
                                <th class="text-end">Overtime 1.5x</th>
                                <th class="text-end">Xero Travel</th>
                                <th class="text-end">Travel</th>
                                <th class="text-end">Xero Shift 30%</th>
                                <th class="text-end">Shift 30%</th>
                                <th class="text-center" data-orderable="false">Actions</th>
                            </tr>
                            </thead>
                            <tbody id="subcontractorsTbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        `;

                const subEmployeesTbody = document.getElementById('subEmployeesTbody');
                const subcontractorsTbody = document.getElementById('subcontractorsTbody');

                function avatarHtml(name, profile_picture) {
                    const initials = name ? name.split(' ').map(n => n[0]).join('') : '';
                    const avatarPath = profile_picture ? `../../uploads/avatars/${profile_picture}` : '';
                    return profile_picture
                        ? `<span class="avatar me-3" style="background-image: url('${avatarPath}')"></span>`
                        : `<span class="avatar me-3 ${getAvatarColor(name)}">${initials}</span>`;
                }
                function formatRate(value) {
                    return value ? `$${parseFloat(value).toFixed(2)}` : '<span class="text-secondary">N/A</span>';
                }
                function formatValue(value) {
                    return value ? parseFloat(value).toFixed(2) : '0';
                }
                const editIconSvg = `<svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-pencil edit-icon" width="18" height="18" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 20h4l10.5 -10.5a2.828 2.828 0 1 0 -4 -4l-10.5 10.5v4" /><path d="M13.5 6.5l4 4" /></svg>`;

                // Load Sub-Employees
                let subEmpDT;
                async function loadSubEmployees() {
                    if (subEmpDT) subEmpDT.destroy();
                    subEmployeesTbody.innerHTML = `<tr><td colspan="12" class="text-center p-4">Loading...</td></tr>`;
                    try {
                        const resp = await fetch(`${API_URL}?action=get_all_subbie_rates`);
                        const data = await resp.json();
                        if (!data.success) throw new Error(data.message);
                        subEmployeesTbody.innerHTML = '';
                        if (!data.rates || data.rates.length === 0) {
                            subEmployeesTbody.innerHTML = `<tr><td colspan="12" class="text-center p-4">No sub-employees found.</td></tr>`;
                            return;
                        }
                        data.rates.forEach(rate => {
                            const row = document.createElement('tr');
                            row.id = `subemp-row-${rate.userID}`;
                            row.dataset.userId = rate.userID;
                            row.dataset.subcontractorId = rate.subcontractorID || '';
                            row.dataset.subcontractorName = rate.subcontractorName || 'Unassigned';
                            const superChecked = rate.super ? 'checked' : '';
                            row.innerHTML = `
                        <td>
                            <div class="d-flex align-items-center">
                                ${avatarHtml(rate.subEmployeeName, rate.profile_picture)}
                                <div>
                                    <div class="font-weight-medium">${rate.subEmployeeName}</div>
                                </div>
                            </div>
                        </td>
                        <td class="super-cell">
                            <label class="form-check">
                                <input class="form-check-input super-checkbox" type="checkbox" data-user-id="${rate.userID}" ${superChecked}>
                            </label>
                        </td>
                        <td>${rate.companyName || '<span class="text-secondary">N/A</span>'}</td>

                        <td class="text-end rate-cell" data-rate-type="XeroBaseHourly" data-value="${formatValue(rate.XeroBaseHourly)}">${formatRate(rate.XeroBaseHourly)}${editIconSvg}</td>
                        <td class="text-end rate-cell" data-rate-type="BaseHourly" data-value="${formatValue(rate.BaseHourly)}">${formatRate(rate.BaseHourly)}${editIconSvg}</td>

                        <td class="text-end rate-cell" data-rate-type="XeroOvertime1.5x" data-value="${formatValue(rate.XeroOvertime1_5x)}">${formatRate(rate.XeroOvertime1_5x)}${editIconSvg}</td>
                        <td class="text-end rate-cell" data-rate-type="Overtime1.5x" data-value="${formatValue(rate.Overtime1_5x)}">${formatRate(rate.Overtime1_5x)}${editIconSvg}</td>

                        <td class="text-end rate-cell" data-rate-type="XeroTravel" data-value="${formatValue(rate.XeroTravel)}">${formatRate(rate.XeroTravel)}${editIconSvg}</td>
                        <td class="text-end rate-cell" data-rate-type="Travel" data-value="${formatValue(rate.Travel)}">${formatRate(rate.Travel)}${editIconSvg}</td>

                        <td class="text-end rate-cell" data-rate-type="XeroShiftAllowance" data-value="${formatValue(rate.XeroShiftAllowance)}">${formatRate(rate.XeroShiftAllowance)}${editIconSvg}</td>
                        <td class="text-end rate-cell" data-rate-type="ShiftAllowance" data-value="${formatValue(rate.ShiftAllowance)}">${formatRate(rate.ShiftAllowance)}${editIconSvg}</td>

                        <td class="text-center actions-cell">
                            <a class="btn btn-sm btn-ghost-primary" href="ratehistory.php?type=subcontractor&userID=${rate.userID}">View History</a>
                        </td>
                    `;
                            subEmployeesTbody.appendChild(row);
                        });

                        subEmpDT = new DataTable('#subEmployeesRatesTable', {
                            responsive: true,
                            order: [[0, 'asc']],
                            pageLength: 15,
                            lengthChange: false,
                            language: { search: "_INPUT_", searchPlaceholder: "Search sub-employees..." }
                        });
                    } catch (e) {
                        subEmployeesTbody.innerHTML = `<tr><td colspan="12" class="text-center text-danger p-4">Error: ${e.message}</td></tr>`;
                        Toast.fire({ icon: 'error', title: `Error loading sub-employees: ${e.message}` });
                    }
                }

                // Load Subcontractors (owners)
                let subsDT;
                async function loadSubcontractors() {
                    if (subsDT) subsDT.destroy();
                    subcontractorsTbody.innerHTML = `<tr><td colspan="12" class="text-center p-4">Loading...</td></tr>`;
                    try {
                        const resp = await fetch(`${API_URL}?action=get_all_subcontractor_rates`);
                        const data = await resp.json();
                        if (!data.success) throw new Error(data.message);
                        subcontractorsTbody.innerHTML = '';
                        if (!data.rates || data.rates.length === 0) {
                            subcontractorsTbody.innerHTML = `<tr><td colspan="12" class="text-center p-4">No subcontractors found.</td></tr>`;
                            return;
                        }
                        data.rates.forEach(rate => {
                            const row = document.createElement('tr');
                            row.id = `sub-row-${rate.userID}`;
                            row.dataset.userId = rate.userID;
                            const superChecked = rate.super ? 'checked' : '';
                            row.innerHTML = `
                        <td>
                            <div class="d-flex align-items-center">
                                ${avatarHtml(rate.subcontractorName, rate.profile_picture)}
                                <div>
                                    <div class="font-weight-medium">${rate.subcontractorName}</div>
                                </div>
                            </div>
                        </td>
                        <td class="super-cell">
                            <label class="form-check">
                                <input class="form-check-input super-checkbox" type="checkbox" data-user-id="${rate.userID}" ${superChecked}>
                            </label>
                        </td>
                        <td>${rate.companyName || '<span class="text-secondary">N/A</span>'}</td>

                        <td class="text-end rate-cell" data-rate-type="XeroBaseHourly" data-value="${formatValue(rate.XeroBaseHourly)}">${formatRate(rate.XeroBaseHourly)}${editIconSvg}</td>
                        <td class="text-end rate-cell" data-rate-type="BaseHourly" data-value="${formatValue(rate.BaseHourly)}">${formatRate(rate.BaseHourly)}${editIconSvg}</td>

                        <td class="text-end rate-cell" data-rate-type="XeroOvertime1.5x" data-value="${formatValue(rate.XeroOvertime1_5x)}">${formatRate(rate.XeroOvertime1_5x)}${editIconSvg}</td>
                        <td class="text-end rate-cell" data-rate-type="Overtime1.5x" data-value="${formatValue(rate.Overtime1_5x)}">${formatRate(rate.Overtime1_5x)}${editIconSvg}</td>

                        <td class="text-end rate-cell" data-rate-type="XeroTravel" data-value="${formatValue(rate.XeroTravel)}">${formatRate(rate.XeroTravel)}${editIconSvg}</td>
                        <td class="text-end rate-cell" data-rate-type="Travel" data-value="${formatValue(rate.Travel)}">${formatRate(rate.Travel)}${editIconSvg}</td>

                        <td class="text-end rate-cell" data-rate-type="XeroShiftAllowance" data-value="${formatValue(rate.XeroShiftAllowance)}">${formatRate(rate.XeroShiftAllowance)}${editIconSvg}</td>
                        <td class="text-end rate-cell" data-rate-type="ShiftAllowance" data-value="${formatValue(rate.ShiftAllowance)}">${formatRate(rate.ShiftAllowance)}${editIconSvg}</td>

                        <td class="text-center actions-cell">
                            <a class="btn btn-sm btn-ghost-primary" href="ratehistory.php?type=subcontractor&userID=${rate.userID}">View History</a>
                        </td>
                    `;
                            subcontractorsTbody.appendChild(row);
                        });

                        subsDT = new DataTable('#subcontractorsRatesTable', {
                            responsive: true,
                            order: [[0, 'asc']],
                            pageLength: 15,
                            lengthChange: false,
                            language: { search: "_INPUT_", searchPlaceholder: "Search subcontractors..." }
                        });
                    } catch (e) {
                        subcontractorsTbody.innerHTML = `<tr><td colspan="12" class="text-center text-danger p-4">Error: ${e.message}</td></tr>`;
                        Toast.fire({ icon: 'error', title: `Error loading subcontractors: ${e.message}` });
                    }
                }

                subEmployeesTbody.addEventListener('click', function(event) {
                    const clickedCell = event.target.closest('.rate-cell');
                    const superCheckbox = event.target.closest('.super-checkbox');
                    if (clickedCell && !clickedCell.classList.contains('editing-cell')) {
                        switchToEditMode(clickedCell);
                    } else if (superCheckbox) {
                        toggleSuperStatus(superCheckbox, superCheckbox.dataset.userId);
                    }
                });

                subcontractorsTbody.addEventListener('click', function(event) {
                    const clickedCell = event.target.closest('.rate-cell');
                    const superCheckbox = event.target.closest('.super-checkbox');
                    if (clickedCell && !clickedCell.classList.contains('editing-cell')) {
                        switchToEditMode(clickedCell);
                    } else if (superCheckbox) {
                        toggleSuperStatus(superCheckbox, superCheckbox.dataset.userId);
                    }
                });

                await loadSubEmployees();
                await loadSubcontractors();
            }

            function configurePage() {
                if (pageType === 'fixed') {
                    pageTitle.textContent = 'Fixed Rates';
                    pageDescription.textContent = 'This table shows fixed rates (Meal Allowance, Travel Kilometres).';
                    validRateTypes = ['MealAllowance', 'TravelKilometres'];
                    tableHeaders.innerHTML = `
                <th>Rate Type</th>
                <th class="text-end">Amount</th>
                <th class="text-center" data-orderable="false">Actions</th>
            `;
                } else if (pageType === 'labour') {
                    roleFilter = 'LabourEmployee';
                    pageTitle.textContent = 'Labour Employee Pay Rates';
                    pageDescription.textContent = 'Manage labour employee pay rates.';
                    validRateTypes = ['BaseHourly','Overtime1.5x','Overtime2.0x','Travel','Allowance','Shift','ShiftAllowance30','ShiftAllowance100'];
                    tableHeaders.innerHTML = `
                <th>Labour Employee Name</th>
                <th class="text-center">Super</th>
                <th class="text-end">Base Hourly</th>
                <th class="text-end">Overtime 1.5x</th>
                <th class="text-end">Overtime 2.0x</th>
                <th class="text-end">Travel</th>
                <th class="text-end">Shift Allowance 30</th>
                <th class="text-end">Shift Allowance 100</th>
                <th class="text-center" data-orderable="false">Actions</th>
            `;
                } else if (pageType === 'admin') {
                    roleFilter = 'Admin';
                    pageTitle.textContent = 'Admin Pay Rates';
                    pageDescription.textContent = 'Manage admin pay rates. Xero columns are editable and precede their standard counterparts.';

                    // Extend valid rate types for Admin with Xero columns (new requirement)
                    validRateTypes = [
                        'XeroBaseHourly','BaseHourly',
                        'XeroOvertime1.5x','Overtime1.5x',
                        'XeroOvertime2.0x','Overtime2.0x',
                        'XeroTravel','Travel',
                        'XeroShiftAllowance30','ShiftAllowance30',
                        'XeroShiftAllowance100','ShiftAllowance100'
                    ];

                    // Updated headers for Admin with Xero columns before standard columns
                    tableHeaders.innerHTML = `
                <th>Admin Name</th>
                <th class="text-center">Super</th>

                <th class="text-end">Xero Base Hourly</th>
                <th class="text-end">Base Hourly</th>

                <th class="text-end">Xero Overtime 1.5x</th>
                <th class="text-end">Overtime 1.5x</th>

                <th class="text-end">Xero Overtime 2.0x</th>
                <th class="text-end">Overtime 2.0x</th>

                <th class="text-end">Xero Travel</th>
                <th class="text-end">Travel</th>

                <th class="text-end">Xero Shift 30%</th>
                <th class="text-end">Shift 30%</th>

                <th class="text-end">Xero Shift 100%</th>
                <th class="text-end">Shift 100%</th>

                <th class="text-center" data-orderable="false">Actions</th>
            `;
                } else if (pageType === 'subcontractor') {
                    // Dual view handled separately
                } else {
                    roleFilter = 'DirectEmployee';
                    pageTitle.textContent = 'Direct Employee Pay Rates';
                    pageDescription.textContent = 'Manage direct employee pay rates.';
                    validRateTypes = ['BaseHourly','Overtime1.5x','Overtime2.0x','Travel','Allowance','Shift','ShiftAllowance30','ShiftAllowance100'];
                    tableHeaders.innerHTML = `
                <th>Employee Name</th>
                <th class="text-center">Super</th>
                <th class="text-end">Base Hourly</th>
                <th class="text-end">Overtime 1.5x</th>
                <th class="text-end">Overtime 2.0x</th>
                <th class="text-end">Travel</th>
                <th class="text-end">Shift Allowance 30</th>
                <th class="text-end">Shift Allowance 100</th>
                <th class="text-center" data-orderable="false">Actions</th>
            `;
                }
            }

            // New loader dedicated for Admin to render the new Xero columns (added for new requirement)
            const loadAdminRates = async () => {
                if (dataTableInstance) dataTableInstance.destroy();

                // 15 columns: Name + Super + 12 rate columns + Actions
                const columnsCount = 15;

                mainTbody.innerHTML = `<tr><td colspan="${columnsCount}" class="text-center p-4">Loading...</td></tr>`;

                const url = `${API_URL}?action=get_all_employee_rates&role=${roleFilter}`;

                try {
                    const response = await fetch(url);
                    const data = await response.json();
                    if (!data.success) throw new Error(data.message);

                    mainTbody.innerHTML = '';
                    if (!data.rates || data.rates.length === 0) {
                        mainTbody.innerHTML = `<tr><td colspan="${columnsCount}" class="text-center p-4">No data found.</td></tr>`;
                        return;
                    }

                    data.rates.forEach(rate => {
                        const formatRate = (value) => value ? `$${parseFloat(value).toFixed(2)}` : '<span class="text-secondary">N/A</span>';
                        const formatValue = (value) => value ? parseFloat(value).toFixed(2) : '0';
                        const editIconSvg = `<svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-pencil edit-icon" width="18" height="18" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 20h4l10.5 -10.5a2.828 2.828 0 1 0 -4 -4l-10.5 10.5v4" /><path d="M13.5 6.5l4 4" /></svg>`;
                        const superChecked = rate.super ? 'checked' : '';
                        const row = document.createElement('tr');
                        row.id = `employee-row-${rate.userID}`;
                        row.dataset.userId = rate.userID;

                        // Ensure we use the aliases from backend:
                        // XeroBaseHourly, XeroOvertime1_5x, XeroOvertime2_0x, XeroTravel, XeroShiftAllowance30, XeroShiftAllowance100
                        row.innerHTML = `
                    <td>${renderEmployeeRowContent(rate)}</td>
                    <td class="super-cell"><label class="form-check"><input class="form-check-input super-checkbox" type="checkbox" data-user-id="${rate.userID}" ${superChecked}></label></td>

                    <td class="text-end rate-cell" data-rate-type="XeroBaseHourly" data-value="${formatValue(rate.XeroBaseHourly)}">${formatRate(rate.XeroBaseHourly)}${editIconSvg}</td>
                    <td class="text-end rate-cell" data-rate-type="BaseHourly" data-value="${formatValue(rate.BaseHourly)}">${formatRate(rate.BaseHourly)}${editIconSvg}</td>

                    <td class="text-end rate-cell" data-rate-type="XeroOvertime1.5x" data-value="${formatValue(rate.XeroOvertime1_5x)}">${formatRate(rate.XeroOvertime1_5x)}${editIconSvg}</td>
                    <td class="text-end rate-cell" data-rate-type="Overtime1.5x" data-value="${formatValue(rate.Overtime1_5x)}">${formatRate(rate.Overtime1_5x)}${editIconSvg}</td>

                    <td class="text-end rate-cell" data-rate-type="XeroOvertime2.0x" data-value="${formatValue(rate.XeroOvertime2_0x)}">${formatRate(rate.XeroOvertime2_0x)}${editIconSvg}</td>
                    <td class="text-end rate-cell" data-rate-type="Overtime2.0x" data-value="${formatValue(rate.Overtime2_0x)}">${formatRate(rate.Overtime2_0x)}${editIconSvg}</td>

                    <td class="text-end rate-cell" data-rate-type="XeroTravel" data-value="${formatValue(rate.XeroTravel)}">${formatRate(rate.XeroTravel)}${editIconSvg}</td>
                    <td class="text-end rate-cell" data-rate-type="Travel" data-value="${formatValue(rate.Travel)}">${formatRate(rate.Travel)}${editIconSvg}</td>

                    <td class="text-end rate-cell" data-rate-type="XeroShiftAllowance30" data-value="${formatValue(rate.XeroShiftAllowance30)}">${formatRate(rate.XeroShiftAllowance30)}${editIconSvg}</td>
                    <td class="text-end rate-cell" data-rate-type="ShiftAllowance30" data-value="${formatValue(rate.ShiftAllowance30)}">${formatRate(rate.ShiftAllowance30)}${editIconSvg}</td>

                    <td class="text-end rate-cell" data-rate-type="XeroShiftAllowance100" data-value="${formatValue(rate.XeroShiftAllowance100)}">${formatRate(rate.XeroShiftAllowance100)}${editIconSvg}</td>
                    <td class="text-end rate-cell" data-rate-type="ShiftAllowance100" data-value="${formatValue(rate.ShiftAllowance100)}">${formatRate(rate.ShiftAllowance100)}${editIconSvg}</td>

                    <td class="text-center actions-cell">
                        <a class="btn btn-sm btn-ghost-primary" href="ratehistory.php?type=${pageType}&userID=${rate.userID}">View History</a>
                    </td>
                `;
                        mainTbody.appendChild(row);
                    });

                    dataTableInstance = new DataTable('#ratesDataTable', {
                        responsive: true,
                        order: [[0, 'asc']],
                        pageLength: 15,
                        lengthChange: false,
                        language: {
                            search: "_INPUT_",
                            searchPlaceholder: "Search employees..."
                        }
                    });
                } catch (error) {
                    mainTbody.innerHTML = `<tr><td colspan="${columnsCount}" class="text-center text-danger p-4">Error: ${error.message}</td></tr>`;
                    Toast.fire({ icon: 'error', title: `Error loading data: ${error.message}` });
                }
            };

            const loadRates = async () => {
                if (pageType === 'subcontractor') return; // dual view only
                if (dataTableInstance) dataTableInstance.destroy();

                const columnsCount = pageType === 'fixed' ? 3 : 9; // updated (removed Actual Cost column)

                mainTbody.innerHTML = `<tr><td colspan="${columnsCount}" class="text-center p-4">Loading...</td></tr>`;

                let url = pageType === 'fixed'
                    ? `${API_URL}?action=get_all_fixed_rates`
                    : pageType === 'labour'
                        ? `${API_URL}?action=get_all_labouremployee_rates`
                        : `${API_URL}?action=get_all_employee_rates&role=${roleFilter}`;

                try {
                    const response = await fetch(url);
                    const data = await response.json();
                    if (!data.success) throw new Error(data.message);

                    mainTbody.innerHTML = '';
                    if (!data.rates || data.rates.length === 0) {
                        mainTbody.innerHTML = `<tr><td colspan="${columnsCount}" class="text-center p-4">No data found.</td></tr>`;
                        return;
                    }

                    if (pageType === 'fixed') {
                        const requiredRateTypes = ['MealAllowance', 'TravelKilometres'];
                        const rateMap = {};
                        data.rates.forEach(rate => rateMap[rate.rateType] = rate);

                        requiredRateTypes.forEach(rateType => {
                            const rate = rateMap[rateType] || { rateID: null, rateType, rateAmount: null };
                            const formatRate = (value) => value ? `$${parseFloat(value).toFixed(2)}` : '<span class="text-secondary">N/A</span>';
                            const formatValue = (value) => value ? parseFloat(value).toFixed(2) : '0';
                            const editIconSvg = `<svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-pencil edit-icon" width="18" height="18" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 20h4l10.5 -10.5a2.828 2.828 0 1 0 -4 -4l-10.5 10.5v4" /><path d="M13.5 6.5l4 4" /></svg>`;
                            const row = document.createElement('tr');
                            row.id = `rate-row-${rate.rateID || rateType}`;
                            row.dataset.rateId = rate.rateID || rateType;
                            row.innerHTML = `
                        <td>${rate.rateType}</td>
                        <td class="text-end rate-cell" data-rate-type="${rate.rateType}" data-value="${formatValue(rate.rateAmount)}">${formatRate(rate.rateAmount)}${editIconSvg}</td>
                        <td class="text-center actions-cell">
                            <a class="btn btn-sm btn-ghost-primary" href="fixedratehistory.php?rateType=${rate.rateType}">View History</a>
                        </td>
                    `;
                            mainTbody.appendChild(row);
                        });
                    } else {
                        data.rates.forEach(rate => {
                            const formatRate = (value) => value ? `$${parseFloat(value).toFixed(2)}` : '<span class="text-secondary">N/A</span>';
                            const formatValue = (value) => value ? parseFloat(value).toFixed(2) : '0';
                            const editIconSvg = `<svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-pencil edit-icon" width="18" height="18" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 20h4l10.5 -10.5a2.828 2.828 0 1 0 -4 -4l-10.5 10.5v4" /><path d="M13.5 6.5l4 4" /></svg>`;
                            const superChecked = rate.super ? 'checked' : '';
                            const row = document.createElement('tr');
                            row.id = `employee-row-${rate.userID}`;
                            row.dataset.userId = rate.userID;
                            row.innerHTML = `
                        <td>${renderEmployeeRowContent(rate)}</td>
                        <td class="super-cell"><label class="form-check"><input class="form-check-input super-checkbox" type="checkbox" data-user-id="${rate.userID}" ${superChecked}></label></td>
                        <td class="text-end rate-cell" data-rate-type="BaseHourly" data-value="${formatValue(rate.BaseHourly)}">${formatRate(rate.BaseHourly)}${editIconSvg}</td>
                        <td class="text-end rate-cell" data-rate-type="Overtime1.5x" data-value="${formatValue(rate.Overtime1_5x)}">${formatRate(rate.Overtime1_5x)}${editIconSvg}</td>
                        <td class="text-end rate-cell" data-rate-type="Overtime2.0x" data-value="${formatValue(rate.Overtime2_0x)}">${formatRate(rate.Overtime2_0x)}${editIconSvg}</td>
                        <td class="text-end rate-cell" data-rate-type="Travel" data-value="${formatValue(rate.Travel)}">${formatRate(rate.Travel)}${editIconSvg}</td>
                        <td class="text-end rate-cell" data-rate-type="ShiftAllowance30" data-value="${formatValue(rate.ShiftAllowance30)}">${formatRate(rate.ShiftAllowance30)}${editIconSvg}</td>
                        <td class="text-end rate-cell" data-rate-type="ShiftAllowance100" data-value="${formatValue(rate.ShiftAllowance100)}">${formatRate(rate.ShiftAllowance100)}${editIconSvg}</td>
                        <td class="text-center actions-cell">
                            <a class="btn btn-sm btn-ghost-primary" href="ratehistory.php?type=${pageType}&userID=${rate.userID}">View History</a>
                        </td>
                    `;
                            mainTbody.appendChild(row);
                        });
                    }

                    dataTableInstance = new DataTable('#ratesDataTable', {
                        responsive: true,
                        order: [[0, 'asc']],
                        pageLength: 15,
                        lengthChange: false,
                        language: {
                            search: "_INPUT_",
                            searchPlaceholder: pageType === 'fixed' ? "Search rate types..." : "Search employees..."
                        }
                    });
                } catch (error) {
                    mainTbody.innerHTML = `<tr><td colspan="${columnsCount}" class="text-center text-danger p-4">Error: ${error.message}</td></tr>`;
                    Toast.fire({ icon: 'error', title: `Error loading data: ${error.message}` });
                }
            };

            if (pageType === 'subcontractor') {
                initDualSubcontractorView();
            } else {
                configurePage();
                if (mainTbody) {
                    mainTbody.addEventListener('click', function(event) {
                        const clickedCell = event.target.closest('.rate-cell');
                        const superCheckbox = event.target.closest('.super-checkbox');
                        if (clickedCell && !clickedCell.classList.contains('editing-cell')) {
                            switchToEditMode(clickedCell);
                        } else if (superCheckbox && pageType !== 'fixed') {
                            toggleSuperStatus(superCheckbox, superCheckbox.dataset.userId);
                        }
                    });
                }
                // Use the new admin-specific loader when on admin page
                if (pageType === 'admin') {
                    loadAdminRates();
                } else {
                    loadRates();
                }
            }
        });
    </script>

<?php include_once('../components/footer.php'); ?>