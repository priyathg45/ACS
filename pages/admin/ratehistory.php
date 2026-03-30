<?php
include_once('header.php');
error_reporting(E_ALL);
ini_set('display_errors', 1);

$current_page = basename($_SERVER['PHP_SELF']);
$timesheet_type = $_GET['type'] ?? 'direct';
$userID = isset($_GET['userID']) ? (int)$_GET['userID'] : 0;

if (!isset($current_page)) $current_page = 'dashboard.php';
?>

    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        .rate-card {
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer;
            min-height: 90px; /* Reduced height */
        }
        .rate-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-color: var(--tblr-primary);
        }
        .rate-card .card-body {
            padding: 1rem; /* Compact padding */
        }
        .rate-card .avatar {
            width: 2.5rem; /* Smaller avatar */
            height: 2.5rem;
            font-size: 0.8rem;
        }
        .rate-card .card-title {
            font-size: 1rem; /* Smaller title */
            line-height: 1.2;
            margin-bottom: 0.2rem !important;
        }
        .rate-card .text-muted {
            font-size: 0.75rem;
        }

        /* Modal Styles */
        .editing-cell {
            padding: 0 !important;
        }
        .editing-cell input {
            width: 100%;
            height: 100%;
            border: 2px solid var(--tblr-primary);
            padding: 0.5rem;
        }
        .edit-icon {
            opacity: 0.5;
            margin-left: 5px;
        }
        .editable:hover {
            background-color: var(--tblr-gray-100);
            cursor: pointer;
        }
    </style>

    <div class="page-wrapper">
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col">
                        <h2 class="page-title" id="page-title-placeholder">Loading...</h2>
                    </div>
                    <div class="col-auto ms-auto d-print-none">
                        <a href="#" onclick="history.back();" class="btn btn-outline-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M9 14l-4 -4l4 -4"/><path d="M5 10h11a4 4 0 1 1 0 8h-1"/></svg>
                            Back
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-body">
            <div class="container-xl">
                <?php if ($userID === 0): ?>
                    <div class="alert alert-danger">Invalid User ID.</div>
                <?php else: ?>
                    <div id="contentWrapper">
                        <div class="text-center p-5">
                            <div class="spinner-border text-primary" role="status"></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal for Rate History -->
    <div class="modal modal-blur fade" id="rateHistoryModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Rate History</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table table-vcenter card-table table-striped" id="modalHistoryTable">
                            <thead>
                            <tr>
                                <th>Period Start</th>
                                <th>Period End</th>
                                <th class="text-end">Amount</th>
                            </tr>
                            </thead>
                            <tbody id="modalHistoryBody"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const userID = <?php echo $userID; ?>;
            const pageType = '<?php echo htmlspecialchars($timesheet_type, ENT_QUOTES); ?>';
            const API_URL = '../../operations/pay_rate_operations.php';

            const contentWrapper = document.getElementById('contentWrapper');
            const modalTitle = document.getElementById('modalTitle');
            const modalBody = document.getElementById('modalHistoryBody');
            const pageTitle = document.getElementById('page-title-placeholder');
            const historyModal = new bootstrap.Modal(document.getElementById('rateHistoryModal'));

            let rateTypes = [];

            if (pageType === 'subcontractor') {
                rateTypes = [
                    // Standard
                    { key: 'BaseHourly', label: 'Base Hourly', isXero: false },
                    { key: 'Overtime1.5x', label: 'Overtime 1.5x', isXero: false },
                    { key: 'Travel', label: 'Travel', isXero: false },
                    { key: 'ShiftAllowance', label: 'Shift Allowance', isXero: false },
                    // Xero
                    { key: 'XeroBaseHourly', label: 'Xero Base Hourly', isXero: true },
                    { key: 'XeroOvertime1.5x', label: 'Xero Overtime 1.5x', isXero: true },
                    { key: 'XeroTravel', label: 'Xero Travel', isXero: true },
                    { key: 'XeroShiftAllowance', label: 'Xero Shift Allowance', isXero: true }
                ];
            } else {
                rateTypes = [
                    // Standard
                    { key: 'BaseHourly', label: 'Base Hourly', isXero: false },
                    { key: 'Overtime1.5x', label: 'Overtime 1.5x', isXero: false },
                    { key: 'Overtime2.0x', label: 'Overtime 2.0x', isXero: false },
                    { key: 'Travel', label: 'Travel', isXero: false },
                    { key: 'ShiftAllowance30', label: 'Shift 30%', isXero: false },
                    { key: 'ShiftAllowance100', label: 'Shift 100%', isXero: false },
                    // Xero
                    { key: 'XeroBaseHourly', label: 'Xero Base Hourly', isXero: true },
                    { key: 'XeroOvertime1.5x', label: 'Xero Overtime 1.5x', isXero: true },
                    { key: 'XeroOvertime2.0x', label: 'Xero Overtime 2.0x', isXero: true },
                    { key: 'XeroTravel', label: 'Xero Travel', isXero: true },
                    { key: 'XeroShiftAllowance30', label: 'Xero Shift 30%', isXero: true },
                    { key: 'XeroShiftAllowance100', label: 'Xero Shift 100%', isXero: true }
                ];
            }

            const editIconSvg = `<svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-pencil edit-icon" width="14" height="14" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 20h4l10.5 -10.5a2.828 2.828 0 1 0 -4 -4l-10.5 10.5v4" /><path d="M13.5 6.5l4 4" /></svg>`;

            // Fetch user name just for the header
            fetch(`${API_URL}?action=get_pivoted_history&userID=${userID}`)
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        pageTitle.textContent = `Rate Management: ${data.employeeName}`;
                        renderCards();
                    }
                });

            function renderCards() {
                const standardRates = rateTypes.filter(r => !r.isXero);
                const xeroRates = rateTypes.filter(r => r.isXero);

                let html = '';

                // Section 1: Standard Rates
                html += `<h3 class="mb-3">Standard Rates</h3>`;
                html += `<div class="row row-cards mb-5">`; // Added margin bottom for separation
                standardRates.forEach(type => {
                    html += buildCardHtml(type);
                });
                html += `</div>`;

                // Section 2: Xero Rates
                if (xeroRates.length > 0) {
                    html += `<h3 class="mb-3 text-muted">Xero Rates</h3>`;
                    html += `<div class="row row-cards">`;
                    xeroRates.forEach(type => {
                        html += buildCardHtml(type);
                    });
                    html += `</div>`;
                }

                contentWrapper.innerHTML = html;
            }

            function buildCardHtml(type) {
                // Reduced column size to show more items per row (Compact view)
                // col-sm-6 (2 per row on small), col-md-4 (3 per row), col-lg-3 (4 per row)
                return `
                <div class="col-sm-6 col-md-4 col-lg-3">
                    <div class="card rate-card h-100" onclick="openHistoryModal('${type.key}', '${type.label}')">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <span class="bg-primary text-white avatar me-3">
                                    ${type.label.substring(0, 2).toUpperCase()}
                                </span>
                                <div>
                                    <h3 class="card-title text-truncate" title="${type.label}">${type.label}</h3>
                                    <div class="text-muted text-truncate">View History</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            }

            window.openHistoryModal = async (rateKey, rateLabel) => {
                modalTitle.textContent = `${rateLabel} History`;
                modalBody.innerHTML = '<tr><td colspan="3" class="text-center p-3">Loading...</td></tr>';
                historyModal.show();

                try {
                    const response = await fetch(`${API_URL}?action=get_user_rate_history_by_type&userID=${userID}&rateType=${rateKey}`);
                    const data = await response.json();

                    if (!data.success) throw new Error(data.message);

                    modalBody.innerHTML = '';
                    if (!data.history || data.history.length === 0) {
                        modalBody.innerHTML = '<tr><td colspan="3" class="text-center p-3">No history found for this rate type.</td></tr>';
                        return;
                    }

                    data.history.forEach(row => {
                        const tr = document.createElement('tr');

                        const amount = row.rateAmount ? parseFloat(row.rateAmount).toFixed(2) : '0.00';

                        const endDateDisplay = row.effectiveEndDate
                            ? formatDate(row.effectiveEndDate)
                            : '<span class="text-success">Present</span>';

                        const startEditable = `class="editable" data-action="start" data-id="${row.rateID}" data-value="${row.effectiveStartDate}"`;
                        const endEditable = row.effectiveEndDate
                            ? `class="editable" data-action="end" data-id="${row.rateID}" data-value="${row.effectiveEndDate}"`
                            : '';

                        tr.innerHTML = `
                    <td ${startEditable}>
                        <strong>${formatDate(row.effectiveStartDate)}</strong> ${editIconSvg}
                    </td>
                    <td ${endEditable}>
                        <strong>${endDateDisplay}</strong> ${row.effectiveEndDate ? editIconSvg : ''}
                    </td>
                    <td class="text-end">$${amount}</td>
                `;
                        modalBody.appendChild(tr);
                    });

                } catch (e) {
                    modalBody.innerHTML = `<tr><td colspan="3" class="text-center text-danger p-3">${e.message}</td></tr>`;
                }
            };

            function formatDate(dateStr) {
                if (!dateStr) return '';
                const date = new Date(dateStr);
                return date.toLocaleDateString('en-AU', { day: 'numeric', month: 'short', year: 'numeric' });
            }

            let currentEditing = null;

            modalBody.addEventListener('click', function(e) {
                const cell = e.target.closest('.editable');
                if (!cell || currentEditing === cell) return;

                if (currentEditing) cancelEdit(currentEditing);

                currentEditing = cell;
                const currentVal = cell.dataset.value;
                const originalHTML = cell.innerHTML;
                cell.dataset.originalHtml = originalHTML;

                // Restrict max date to today
                const today = new Date().toISOString().split('T')[0];
                cell.innerHTML = `<input type="date" value="${currentVal}" max="${today}" />`;
                cell.classList.add('editing-cell');

                const input = cell.querySelector('input');
                input.focus();

                input.addEventListener('blur', () => saveEdit(cell, input.value));
                input.addEventListener('keydown', (ev) => {
                    if (ev.key === 'Enter') input.blur();
                    if (ev.key === 'Escape') cancelEdit(cell);
                });

                input.addEventListener('click', (ev) => ev.stopPropagation());
            });

            function cancelEdit(cell) {
                cell.innerHTML = cell.dataset.originalHtml;
                cell.classList.remove('editing-cell');
                currentEditing = null;
            }

            async function saveEdit(cell, newValue) {
                if (!newValue) {
                    Swal.fire('Error', 'Date cannot be empty', 'error');
                    cancelEdit(cell);
                    return;
                }

                const originalVal = cell.dataset.value;
                if (newValue === originalVal) {
                    cancelEdit(cell);
                    return;
                }

                // Validation: Cannot be future date
                const today = new Date();
                today.setHours(0,0,0,0);
                if (new Date(newValue) > today) {
                    Swal.fire('Error', 'Date cannot be in the future', 'error');
                    cancelEdit(cell);
                    return;
                }

                const actionType = cell.dataset.action;
                const rateID = cell.dataset.id;
                const apiAction = actionType === 'start' ? 'update_period_start_by_id' : 'update_period_end_by_id';
                const paramName = actionType === 'start' ? 'newDate' : 'newEndDate';

                cell.innerHTML = '<div class="spinner-border spinner-border-sm text-primary"></div>';

                try {
                    const resp = await fetch(API_URL, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            action: apiAction,
                            rateID: rateID,
                            [paramName]: newValue
                        })
                    });
                    const res = await resp.json();

                    if (res.success) {
                        const title = document.getElementById('modalTitle').textContent.replace(' History', '');
                        const activeKey = rateTypes.find(t => t.label === title)?.key;
                        if(activeKey) window.openHistoryModal(activeKey, title);

                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'Updated. Adjacent periods adjusted automatically.',
                            showConfirmButton: false,
                            timer: 2500
                        });
                    } else {
                        throw new Error(res.message);
                    }
                } catch (e) {
                    Swal.fire('Error', e.message, 'error');
                    cancelEdit(cell);
                }
                currentEditing = null;
            }
        });
    </script>

<?php include_once('../components/footer.php'); ?>