<?php include_once('header.php'); ?>

    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .text-end {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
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
    </style>

    <div class="page-wrapper">
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col">
                        <h2 class="page-title">Fixed Rate History</h2>
                        <p class="text-secondary mt-1">This table shows the historical changes for fixed rate types (Meal Allowance, Travel Kilometres). To update a rate, hover over the amount and click the edit icon.</p>
                    </div>
                    <div class="col-auto ms-auto d-print-none">
                        <a href="fixrate.php" class="btn btn-primary">Back to Fixed Rates</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="page-body">
            <div class="container-xl">
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="fixedRateHistoryDataTable" class="table table-striped table-vcenter table-hover" style="width:100%">
                                <thead>
                                <tr>
                                    <th>Rate Type</th>
                                    <th class="text-end">Amount</th>
                                    <th class="text-end">Effective Start Date</th>
                                    <th class="text-end">Effective End Date</th>
                                </tr>
                                </thead>
                                <tbody id="fixedRateHistoryTableBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const API_URL = '../../operations/pay_rate_operations.php';
            const mainTbody = document.getElementById('fixedRateHistoryTableBody');
            let dataTableInstance;
            let currentEditingCell = null;
            let originalCellValue = '';

            // SweetAlert2 Toast Configuration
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

            const validRateTypes = ['MealAllowance', 'TravelKilometres'];

            const loadFixedRateHistory = async () => {
                if (dataTableInstance) {
                    dataTableInstance.destroy();
                }
                mainTbody.innerHTML = '<tr><td colspan="4" class="text-center p-4">Loading...</td></tr>';

                try {
                    // Fetch history for all rate types
                    const response = await fetch(`${API_URL}?action=get_all_fixed_rates_history`);
                    const data = await response.json();
                    if (!data.success) throw new Error(data.message);

                    mainTbody.innerHTML = '';
                    if (!data.history || data.history.length === 0) {
                        // If no history, show placeholder rows for both rate types
                        validRateTypes.forEach(rateType => {
                            const row = document.createElement('tr');
                            row.id = `rate-row-${rateType}`;
                            row.dataset.rateType = rateType;
                            row.innerHTML = `
                        <td>${rateType}</td>
                        <td class="text-end rate-cell" data-rate-type="${rateType}" data-value="0"><span class="text-secondary">N/A</span><svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-pencil edit-icon" width="18" height="18" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 20h4l10.5 -10.5a2.828 2.828 0 1 0 -4 -4l-10.5 10.5v4" /><path d="M13.5 6.5l4 4" /></svg></td>
                        <td class="text-end">N/A</td>
                        <td class="text-end">N/A</td>
                    `;
                            mainTbody.appendChild(row);
                        });
                    } else {
                        // Group history by period
                        const periods = data.history;
                        const requiredRateTypes = ['MealAllowance', 'TravelKilometres'];

                        periods.forEach(period => {
                            requiredRateTypes.forEach(rateType => {
                                const rateValue = period.rates[rateType] || null;
                                const formatRate = (value) => value ? `$${parseFloat(value).toFixed(2)}` : '<span class="text-secondary">N/A</span>';
                                const formatValue = (value) => value ? parseFloat(value).toFixed(2) : '0';
                                const formatDate = (date) => date ? date : 'Present';
                                const editIconSvg = `<svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-pencil edit-icon" width="18" height="18" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 20h4l10.5 -10.5a2.828 2.828 0 1 0 -4 -4l-10.5 10.5v4" /><path d="M13.5 6.5l4 4" /></svg>`;

                                const row = document.createElement('tr');
                                row.id = `rate-row-${rateType}-${period.periodStart}`;
                                row.dataset.rateType = rateType;
                                row.innerHTML = `
                            <td>${rateType}</td>
                            <td class="text-end rate-cell" data-rate-type="${rateType}" data-value="${formatValue(rateValue)}">${formatRate(rateValue)}${editIconSvg}</td>
                            <td class="text-end">${formatDate(period.periodStart)}</td>
                            <td class="text-end">${formatDate(period.periodEnd)}</td>
                        `;
                                mainTbody.appendChild(row);
                            });
                        });
                    }

                    dataTableInstance = new DataTable('#fixedRateHistoryDataTable', {
                        responsive: true,
                        order: [[2, 'desc'], [0, 'asc']],
                        pageLength: 15,
                        lengthChange: false,
                        language: { search: "_INPUT_", searchPlaceholder: "Search periods..." }
                    });
                } catch (error) {
                    mainTbody.innerHTML = `<tr><td colspan="4" class="text-center text-danger p-4">Error: ${error.message}</td></tr>`;
                    Toast.fire({
                        icon: 'error',
                        title: `Error loading history: ${error.message}`
                    });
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
                cell.innerHTML = `<input type="number" step="0.01" class="form-control form-control-sm" value="${rawValue}">`;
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
            };

            const saveEdit = async (cellToSave) => {
                if (!cellToSave || !cellToSave.classList.contains('editing-cell')) return;
                const input = cellToSave.querySelector('input');
                if (!input) return;
                const rateType = cellToSave.dataset.rateType;
                const newAmount = input.value;
                if (!validRateTypes.includes(rateType)) {
                    Toast.fire({
                        icon: 'error',
                        title: `Invalid rate type: ${rateType}`
                    });
                    cancelEdit(cellToSave);
                    return;
                }
                if (!newAmount || isNaN(parseFloat(newAmount)) || parseFloat(newAmount) < 0) {
                    Toast.fire({
                        icon: 'error',
                        title: 'Invalid input: Please enter a valid non-negative number.'
                    });
                    cancelEdit(cellToSave);
                    return;
                }
                const currentFormattedValue = cellToSave.dataset.value;
                const newFormattedValue = parseFloat(newAmount).toFixed(2);
                if (currentFormattedValue === newFormattedValue) {
                    exitEditMode(cellToSave);
                    Toast.fire({
                        icon: 'info',
                        title: 'No changes made.'
                    });
                    return;
                }
                const payload = { action: 'add_fixed_rate', rateType, rateAmount: newAmount };
                cellToSave.innerHTML = `<div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">Loading...</span></div>`;
                try {
                    const response = await fetch(API_URL, {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify(payload)
                    });
                    const data = await response.json();
                    if (!data.success) throw new Error(data.message);
                    cellToSave.dataset.value = newFormattedValue;
                    exitEditMode(cellToSave, `$${newFormattedValue}`);
                    // Reload the table to update dates and periods
                    await loadFixedRateHistory();
                    Toast.fire({
                        icon: 'success',
                        title: data.message
                    });
                } catch (error) {
                    exitEditMode(cellToSave);
                    Toast.fire({
                        icon: 'error',
                        title: 'Error saving: ' + error.message
                    });
                }
            };

            const exitEditMode = (cell, displayValue = null) => {
                if (!cell) return;
                cell.classList.remove('editing-cell');
                const rateType = cell.dataset.rateType;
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
                }
                currentEditingCell = null;
            };

            const cancelEdit = (cellToCancel) => {
                if (!cellToCancel || !cellToCancel.classList.contains('editing-cell')) return;
                cellToCancel.innerHTML = originalCellValue;
                exitEditMode(cellToCancel);
                Toast.fire({
                    icon: 'info',
                    title: 'Edit canceled.'
                });
            };

            mainTbody.addEventListener('click', function(event) {
                const clickedCell = event.target.closest('.rate-cell');
                if (clickedCell && !clickedCell.classList.contains('editing-cell')) {
                    switchToEditMode(clickedCell);
                }
            });

            document.addEventListener('click', function(event) {
                if (currentEditingCell) {
                    const inputElement = currentEditingCell.querySelector('input');
                    if (inputElement && !currentEditingCell.contains(event.target) && event.target !== inputElement) {
                        saveEdit(currentEditingCell);
                    }
                }
            });

            loadFixedRateHistory();
        });
    </script>

<?php include_once('../components/footer.php'); ?>