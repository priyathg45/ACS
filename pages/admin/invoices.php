<?php
include_once('header.php'); // Assuming this includes your Tabler header, CSS, etc.
require_once __DIR__ . '/../../service/InvoiceService.php';

$invoiceService = new InvoiceService();
$clients = $invoiceService->getClientList(); // Fetch client list once for the main page.
?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .sortable:hover { cursor: pointer; background-color: #f5f7fb; }
        .sort-icon { font-size: 0.8em; margin-left: 4px; vertical-align: middle; }
        .page-item.disabled .page-link { background-color: #f5f7fb; }
        .action-buttons { display: flex; gap: 10px; }
        .edit-btn, .view-btn {
            background-color: #206bc4;
            color: #fff;
            border: none;
            padding: 8px 12px;
            font-size: 14px;
            border-radius: 4px;
            margin-right: 5px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .edit-btn:hover, .view-btn:hover { background-color: #1a5697; color: #fff; }
        .btn-icon-square { width: 36px; height: 36px; padding: 0; }
        .invoice-modal-body .custom-dropdown { max-width: 300px; width: 100%; }
        .invoice-modal-body #invoice-preview-section {
            margin-top: 20px; padding: 15px; background-color: #f8f9fa;
            border: 1px solid #dee2e6; border-radius: 4px;
        }
        .invoice-modal-body #invoice-preview-section .card { border: 1px solid #dee2e6; }
        .invoice-modal-body #invoice-preview-section .table { margin-bottom: 0; }
        .invoice-modal-body #invoice-preview-section .table th,
        .invoice-modal-body #invoice-preview-section .table td { vertical-align: middle; }
        .invoice-modal-body #invoice-preview-section .text-right { text-align: right; }
        .invoice-modal-body #invoice-preview-section input.form-control { width: 100%; box-sizing: border-box; }
        .invoice-modal-body #invoice-preview-section input.currency-input,
        .invoice-modal-body #invoice-preview-section input.quantity-input { text-align: right; }
        .invoice-modal-body #add-line-item-btn { margin-top: 10px; }
        #jobSelectionGroup { display: flex; gap: 1rem; }
        #modalClientSelector, #modalJobSelector { flex-grow: 1; }
        .btn[disabled] { cursor: not-allowed !important; opacity: 0.65; }
    </style>

    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center mb-3">
                <div class="col"><h2 class="page-title">Invoice Management</h2></div>
                <div class="col-auto ms-auto d-print-none">
                    <div class="btn-list">
                        <a href="#" id="addNewInvoiceBtn" class="btn btn-primary d-none d-sm-inline-block" onclick="openInvoiceModal(null)">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" /><path d="M12 5l0 14" /><path d="M5 12l14 0" /></svg>
                            New Invoice
                        </a>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h3 class="card-title">All Invoices</h3></div>
                <div class="card-body border-bottom py-3">
                    <div class="d-flex">
                        <div class="text-secondary">Show
                            <div class="mx-2 d-inline-block">
                                <select id="entriesPerPage" class="form-select form-select-sm" aria-label="Number of entries per page">
                                    <option value="10">10</option><option value="25">25</option>
                                    <option value="50">50</option><option value="100">100</option>
                                </select>
                            </div> entries
                        </div>
                        <div class="ms-auto text-secondary">Search:
                            <div class="ms-2 d-inline-block">
                                <input type="text" id="tableSearchInput" class="form-control form-control-sm" aria-label="Search invoices">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-hover table-vcenter" id="invoicesTable">
                        <thead>
                        <tr>
                            <th class="sortable" data-sort="invoice_number">Invoice # <span class="sort-icon"></span></th>
                            <th class="sortable" data-sort="client_name">Client <span class="sort-icon"></span></th>
                            <th class="sortable" data-sort="job_titles">Job <span class="sort-icon"></span></th>
                            <th class="sortable" data-sort="invoice_date">Date <span class="sort-icon"></span></th>
                            <th class="sortable text-end" data-sort="total_amount">Total <span class="sort-icon"></span></th>
                            <th class="sortable" data-sort="status">Status <span class="sort-icon"></span></th>
                            <th>Actions</th>
                        </tr>
                        </thead>
                        <tbody id="invoicesTableBody">
                        <tr><td colspan="7" class="text-center p-5"><div class="spinner-border" role="status"></div><span class="ms-2">Loading invoices...</span></td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer d-flex align-items-center">
                    <p class="m-0 text-secondary" id="pagination-info">Showing <span>0</span> to <span>0</span> of <span>0</span> entries</p>
                    <ul class="pagination m-0 ms-auto" id="pagination-wrapper"></ul>
                </div>
            </div>
        </div>
    </div>

    <div class="modal modal-blur fade" id="invoiceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="invoiceModalTitle">New Invoice</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body invoice-modal-body">
                    <div id="jobSelectionGroup" class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">1. Select Client to Invoice</label>
                            <select id="modalClientSelector" class="form-select custom-dropdown" aria-label="Select client to invoice">
                                <option value="">Choose a client...</option>
                                <?php foreach ($clients as $client): ?>
                                    <option value="<?php echo $client->companyID; ?>" data-name="<?php echo htmlspecialchars($client->name); ?>"><?php echo htmlspecialchars($client->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">2. Select Job to Include on this Invoice</label>
                            <select id="modalJobSelector" class="form-select custom-dropdown" aria-label="Select job to invoice">
                                <option value="" selected>Please select a client to see their jobs.</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-4" id="generateButtonContainer">
                        <button id="modalGenerateInvoiceBtn" class="btn btn-primary" disabled>Generate Draft Invoice from Job</button>
                    </div>

                    <div id="invoice-preview-section" style="display: none;">
                        <h4>Invoice Preview</h4>
                        <div id="invoice-content" class="card">
                            <div class="card-header"><h5 class="card-title">Invoice Details</h5></div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <strong>Client:</strong> <input type="text" id="preview-client-name" class="form-control" readonly>
                                        <input type="hidden" id="preview-client-id">
                                    </div>
                                    <div class="col-md-6 text-right">
                                        <strong>Invoice Number:</strong> <input type="text" id="preview-invoice-number" class="form-control">
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <strong>Invoice Date:</strong> <input type="date" id="preview-invoice-date" class="form-control">
                                    </div>
                                    <div class="col-md-6 text-right">
                                        <strong>Due Date:</strong> <input type="date" id="preview-due-date" class="form-control">
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <strong>Reference:</strong> <input type="text" id="preview-reference" class="form-control" placeholder="Optional reference">
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Status:</strong> <span id="preview-status">DRAFT</span>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6"></div>
                                    <div class="col-md-6 text-right">
                                        <strong>Invoice ID:</strong> <span id="preview-invoice-id">N/A</span>
                                    </div>
                                </div>
                                <table class="table table-bordered">
                                    <thead>
                                    <tr>
                                        <th>Items</th>
                                        <th>Description</th>
                                        <th class="text-right">Quantity</th>
                                        <th class="text-right">Unit Price</th>
                                        <th class="text-right">Amount</th>
                                        <th></th>
                                    </tr>
                                    </thead>
                                    <tbody id="preview-line-items"></tbody>
                                    <tfoot>
                                    <tr>
                                        <td colspan="4" class="text-right"><strong>Subtotal</strong></td>
                                        <td class="text-right" id="preview-subtotal"></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td colspan="4" class="text-right"><strong>GST (10%)</strong></td>
                                        <td class="text-right" id="preview-gst"></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td colspan="4" class="text-right"><strong>Total</strong></td>
                                        <td class="text-right" id="preview-total"></td>
                                        <td></td>
                                    </tr>
                                    </tfoot>
                                </table>
                                <button id="addLineItemBtn" class="btn btn-outline-success">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" /><path d="M12 5l0 14" /><path d="M5 12l14 0" /></svg>
                                    Add Line Item
                                </button>
                                <div id="preview-message" class="alert mt-3" style="display: none;"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn me-auto" data-bs-dismiss="modal">Cancel</button>
                    <button id="saveInvoiceBtn" class="btn btn-success" style="display:none;">Save Invoice</button>
                    <button id="sendToXeroBtn" class="btn btn-info ms-2" style="display:none;">Send to Xero</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // State
        let invoicesState = { allInvoices: [], filteredInvoices: [], currentPage: 1, entriesPerPage: 10, currentSort: { column: 'invoice_date', direction: 'desc' } };
        const invoicesTableBody = document.getElementById('invoicesTableBody');
        const paginationInfo = document.getElementById('pagination-info');
        const paginationWrapper = document.getElementById('pagination-wrapper');
        const entriesPerPageSelect = document.getElementById('entriesPerPage');
        const tableSearchInput = document.getElementById('tableSearchInput');

        let invoiceModal;
        let currentInvoicePreview = null;
        let currentInvoiceSourceJobId = null;
        let hasUnsavedChanges = false;

        const modalTitle = document.getElementById('invoiceModalTitle');
        const modalClientSelector = document.getElementById('modalClientSelector');
        const modalJobSelector = document.getElementById('modalJobSelector');
        const modalGenerateInvoiceBtn = document.getElementById('modalGenerateInvoiceBtn');
        const jobSelectionGroup = document.getElementById('jobSelectionGroup');
        const generateButtonContainer = document.getElementById('generateButtonContainer');

        const invoicePreviewSection = document.getElementById('invoice-preview-section');
        const previewClientName = document.getElementById('preview-client-name');
        const previewClientId = document.getElementById('preview-client-id');
        const previewInvoiceNumber = document.getElementById('preview-invoice-number');
        const previewInvoiceDate = document.getElementById('preview-invoice-date');
        const previewDueDate = document.getElementById('preview-due-date');
        const previewStatus = document.getElementById('preview-status');
        const previewInvoiceId = document.getElementById('preview-invoice-id');
        const previewReference = document.getElementById('preview-reference');
        const previewLineItems = document.getElementById('preview-line-items');
        const previewSubtotal = document.getElementById('preview-subtotal');
        const previewGst = document.getElementById('preview-gst');
        const previewTotal = document.getElementById('preview-total');
        const previewMessage = document.getElementById('preview-message');

        const addLineItemBtn = document.getElementById('addLineItemBtn');
        const saveInvoiceBtn = document.getElementById('saveInvoiceBtn');
        const sendToXeroBtn = document.getElementById('sendToXeroBtn');

        // Xero Invoice Items (from settings)
        let xeroInvoiceItems = []; // Now: [{code, name, notes}]

        document.addEventListener('DOMContentLoaded', () => {
            invoiceModal = new bootstrap.Modal(document.getElementById('invoiceModal'), { backdrop: 'static', keyboard: false });
            setupMainTableEventListeners();
            setupModalEventListeners();
            loadXeroInvoiceItems();
            fetchInvoices(1);
        });

        // Helper
        function htmlspecialchars(str) {
            if (typeof str !== 'string') return str;
            return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
        }
        function formatCurrency(amount) { return '$' + parseFloat(amount).toFixed(2); }
        function formatDateForInput(dateStr) { if (!dateStr) return ''; try { const d = new Date(dateStr + 'T00:00:00'); return d.toISOString().slice(0,10);} catch{ return '';} }
        function formatDateForDisplay(dateStr) { if (!dateStr) return 'N/A'; try { const d=new Date(dateStr+'T00:00:00'); return d.toLocaleDateString('en-AU',{day:'2-digit',month:'2-digit',year:'numeric'});} catch { return 'Invalid Date'; } }

        function applySendButtonState() {
            if (!sendToXeroBtn) return;
            const hasId = !!(currentInvoicePreview && currentInvoicePreview.invoice_id);
            const isDraft = currentInvoicePreview && currentInvoicePreview.status === 'DRAFT';
            const enable = hasId && isDraft && !hasUnsavedChanges;
            sendToXeroBtn.disabled = !enable;
            sendToXeroBtn.title = enable ? '' : 'Save invoice before sending to Xero';
        }

        // Load Xero Invoice Items (settings)
        async function loadXeroInvoiceItems() {
            try {
                const resp = await fetch('../../operations/settings_operations.php?action=get_xero_invoice_items', {
                    method: 'GET',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'same-origin',
                    cache: 'no-store'
                });
                const data = await resp.json();
                if (data.success && Array.isArray(data.items)) {
                    // Correctly map the {code, name, notes} structure
                    xeroInvoiceItems = data.items.map(it => ({
                        code: String(it.code || ''),
                        name: String(it.name || ''),
                        notes: String(it.notes || '')
                    })).filter(it => it.code.trim() !== '' && it.name.trim() !== '');
                } else {
                    xeroInvoiceItems = [];
                }
                if (currentInvoicePreview) renderLineItems();
            } catch (e) {
                console.error('Failed to load Xero Invoice Items:', e);
                xeroInvoiceItems = [];
            }
        }
        // Build dropdown options using item CODE as value and showing only the code
        function buildItemsOptionsHTML(selectedCode = '') {
            const selected = (val) => (val === selectedCode ? 'selected' : '');
            let html = `<option value="">Select item...</option>`;
            xeroInvoiceItems.forEach(it => {
                const displayText = it.code; // Only display the code
                html += `<option value="${htmlspecialchars(it.code)}" ${selected(it.code)}>${htmlspecialchars(displayText)}</option>`;
            });
            return html;
        }

        // Totals
        function updateTotals() {
            if (!currentInvoicePreview || !currentInvoicePreview.line_items) return;
            let subtotal = 0;
            currentInvoicePreview.line_items.forEach(item => {
                item.amount = (parseFloat(item.quantity) || 0) * (parseFloat(item.unit_price) || 0);
                subtotal += item.amount;
            });
            currentInvoicePreview.subtotal = subtotal;
            currentInvoicePreview.gst_amount = subtotal * 0.10;
            currentInvoicePreview.total_amount = subtotal + currentInvoicePreview.gst_amount;

            previewSubtotal.textContent = formatCurrency(currentInvoicePreview.subtotal);
            previewGst.textContent = formatCurrency(currentInvoicePreview.gst_amount);
            previewTotal.textContent = formatCurrency(currentInvoicePreview.total_amount);
        }
        function updateRowAmount(index) {
            const row = previewLineItems.querySelector(`tr[data-index="${index}"]`);
            if (row) {
                const item = currentInvoicePreview.line_items[index];
                const amountInput = row.querySelector('input[data-field="amount"]');
                if (amountInput) amountInput.value = (parseFloat(item.amount) || 0).toFixed(2);
            }
        }

        // Main table
        function setupMainTableEventListeners() {
            entriesPerPageSelect.addEventListener('change', (e) => {
                invoicesState.entriesPerPage = parseInt(e.target.value, 10);
                invoicesState.currentPage = 1;
                renderInvoicesTable();
            });
            tableSearchInput.addEventListener('input', () => {
                invoicesState.currentPage = 1;
                renderInvoicesTable();
            });
            document.querySelectorAll('#invoicesTable th.sortable').forEach(th => {
                th.addEventListener('click', () => {
                    const column = th.dataset.sort;
                    if (invoicesState.currentSort.column === column) {
                        invoicesState.currentSort.direction = invoicesState.currentSort.direction === 'asc' ? 'desc' : 'asc';
                    } else {
                        invoicesState.currentSort.column = column;
                        invoicesState.currentSort.direction = 'asc';
                    }
                    renderInvoicesTable();
                });
            });
        }
        async function fetchInvoices(page = 1) {
            invoicesTableBody.innerHTML = '<tr><td colspan="7" class="text-center p-5"><div class="spinner-border" role="status"></div><span class="ms-2">Loading invoices...</span></td></tr>';
            try {
                const response = await fetch(`../../operations/invoice_operations.php?action=get_invoices&page=${page}`);
                if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
                const data = await response.json();

                if (data.success) {
                    invoicesState.allInvoices = data.invoices || [];
                    invoicesState.currentPage = data.pagination.current_page;
                    renderInvoicesTable();
                    renderMainTablePagination(data.pagination);
                } else {
                    invoicesTableBody.innerHTML = `<tr><td colspan="7" class="text-center text-danger">${data.message || 'Failed to load invoices.'}</td></tr>`;
                }
            } catch (error) {
                console.error('Error fetching invoices:', error);
                invoicesTableBody.innerHTML = `<tr><td colspan="7" class="text-center text-danger">An error occurred while loading data: ${error.message}</td></tr>`;
            }
        }
        function renderInvoicesTable() {
            const searchTerm = tableSearchInput.value.toLowerCase();
            invoicesState.filteredInvoices = invoicesState.allInvoices.filter(invoice =>
                Object.values(invoice).some(val => String(val).toLowerCase().includes(searchTerm))
            );

            const { column, direction } = invoicesState.currentSort;
            invoicesState.filteredInvoices.sort((a, b) => {
                let valA = a[column];
                let valB = b[column];
                if (column.includes('date')) { valA = new Date(valA || '1970-01-01'); valB = new Date(valB || '1970-01-01'); }
                else if (typeof valA === 'string') { valA = valA.toLowerCase(); valB = valB.toLowerCase(); }
                if (valA < valB) return direction === 'asc' ? -1 : 1;
                if (valA > valB) return direction === 'asc' ? 1 : -1;
                return 0;
            });
            updateMainTableSortIcons();

            const start = (invoicesState.currentPage - 1) * invoicesState.entriesPerPage;
            const end = start + invoicesState.entriesPerPage;
            const paginatedInvoices = invoicesState.filteredInvoices.slice(start, end);

            invoicesTableBody.innerHTML = paginatedInvoices.length === 0
                ? `<tr><td colspan="7" class="text-center text-secondary py-4">No invoices found matching your criteria.</td></tr>`
                : paginatedInvoices.map(createInvoiceRowHtml).join('');

            renderMainTablePagination();
        }
        function createInvoiceRowHtml(invoice) {
            const statusBadges = { 'DRAFT': 'bg-yellow-lt', 'SENT_TO_XERO': 'bg-green-lt', 'PAID': 'bg-blue-lt', 'VOID': 'bg-red-lt' };
            const badgeClass = statusBadges[invoice.status] || 'bg-secondary-lt';
            const statusDisplay = (invoice.status || 'UNKNOWN').replace(/_/g, ' ');
            const jobTitles = invoice.job_titles || 'No Jobs';
            const truncatedJobs = jobTitles.length > 50 ? jobTitles.substring(0, 47) + '...' : jobTitles;

            const canEdit = invoice.status === 'DRAFT';
            const canDelete = invoice.status === 'DRAFT';

            return `
        <tr>
            <td>${htmlspecialchars(invoice.invoice_number || 'N/A')}</td>
            <td>${htmlspecialchars(invoice.client_name || 'Unknown Client')}</td>
            <td title="${htmlspecialchars(jobTitles)}">${htmlspecialchars(truncatedJobs)}</td>
            <td>${formatDateForDisplay(invoice.invoice_date)}</td>
            <td class="text-end">$${parseFloat(invoice.total_amount || 0).toFixed(2)}</td>
            <td><span class="badge ${badgeClass}">${statusDisplay}</span></td>
            <td class="text-end">
                <div class="action-buttons">
                    <button class="edit-btn btn btn-icon btn-icon-square" title="${canEdit ? 'Edit Invoice' : 'Only DRAFT invoices can be edited'}" ${canEdit ? '' : 'disabled'} onclick="event.stopPropagation(); ${canEdit ? `openInvoiceModal(${invoice.invoice_id})` : ''};">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"><path stroke="none" d="M0 0h24v24H0z"/><path d="M4 20h4l10.5 -10.5a2.828 2.828 0 1 0 -4 -4l-10.5 10.5v4" /><path d="M13.5 6.5l4 4" /></svg>
                    </button>
                    <button class="btn btn-danger btn-icon btn-icon-square delete-btn" title="${canDelete ? 'Delete Invoice' : 'Only DRAFT invoices can be deleted'}" ${canDelete ? '' : 'disabled'} onclick="event.stopPropagation(); ${canDelete ? `confirmDeleteInvoice(${invoice.invoice_id}, '${htmlspecialchars(invoice.invoice_number || 'N/A')}')` : ''}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none">
                            <path stroke="none" d="M0 0h24v24H0z"/><path d="M4 7h16" /><path d="M10 11v6" /><path d="M14 11v6" /><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" /><path d="M9 7v-3h6v3" />
                        </svg>
                    </button>
                </div>
            </td>
        </tr>
    `;
        }
        function renderMainTablePagination() {
            paginationWrapper.innerHTML = '';
            const totalPages = Math.ceil(invoicesState.filteredInvoices.length / invoicesState.entriesPerPage);
            if (totalPages <= 1) { paginationInfo.parentElement.style.display = 'none'; return; }
            paginationInfo.parentElement.style.display = 'flex';

            const createPageItem = (page, text = page, isActive = false, isDisabled = false) => {
                const li = document.createElement('li'); li.className = `page-item ${isActive ? 'active' : ''} ${isDisabled ? 'disabled' : ''}`;
                const a = document.createElement('a'); a.className = 'page-link'; a.href = '#'; a.innerHTML = text;
                a.addEventListener('click', (e) => { e.preventDefault(); if (!isDisabled) { invoicesState.currentPage = page; renderInvoicesTable(); } });
                li.appendChild(a); return li;
            };

            paginationWrapper.appendChild(createPageItem(invoicesState.currentPage - 1, '&laquo;', false, invoicesState.currentPage === 1));

            let startPage = Math.max(1, invoicesState.currentPage - 2);
            let endPage = Math.min(totalPages, invoicesState.currentPage + 2);

            if (startPage === 1 && endPage < totalPages) endPage = Math.min(totalPages, endPage + (3 - (invoicesState.currentPage - startPage)));
            if (endPage === totalPages && startPage > 1) startPage = Math.max(1, startPage - (3 - (endPage - invoicesState.currentPage)));

            for (let i = startPage; i <= endPage; i++) paginationWrapper.appendChild(createPageItem(i, i, i === invoicesState.currentPage));
            paginationWrapper.appendChild(createPageItem(invoicesState.currentPage + 1, '&raquo;', false, invoicesState.currentPage === totalPages));

            const startEntry = Math.min((invoicesState.currentPage - 1) * invoicesState.entriesPerPage + 1, invoicesState.filteredInvoices.length);
            const endEntry = Math.min(startEntry + invoicesState.entriesPerPage - 1, invoicesState.filteredInvoices.length);
            const infoSpans = paginationInfo.querySelectorAll('span');
            infoSpans[0].textContent = invoicesState.filteredInvoices.length > 0 ? startEntry : 0;
            infoSpans[1].textContent = invoicesState.filteredInvoices.length > 0 ? endEntry : 0;
            infoSpans[2].textContent = invoicesState.filteredInvoices.length;
        }
        function updateMainTableSortIcons() {
            document.querySelectorAll('#invoicesTable th.sortable').forEach(th => {
                const icon = th.querySelector('.sort-icon');
                if (th.dataset.sort === invoicesState.currentSort.column) { icon.innerHTML = invoicesState.currentSort.direction === 'asc' ? '▲' : '▼'; }
                else { icon.innerHTML = ''; }
            });
        }

        // Modal logic
        function setupModalEventListeners() {
            modalClientSelector.addEventListener('change', fetchJobsForClient);
            modalJobSelector.addEventListener('change', () => { modalGenerateInvoiceBtn.disabled = !modalJobSelector.value; });
            modalGenerateInvoiceBtn.addEventListener('click', generateInvoicePreviewFromJob);
            addLineItemBtn.addEventListener('click', () => { addLineItem(); hasUnsavedChanges = true; applySendButtonState(); });
            previewLineItems.addEventListener('input', (e) => { handleLineItemInputChange(e); hasUnsavedChanges = true; applySendButtonState(); });
            previewLineItems.addEventListener('change', function(e) {
                const target = e.target;
                if (target && target.dataset && target.dataset.field === 'item_name') {
                    const index = parseInt(target.dataset.index, 10);
                    const item = currentInvoicePreview?.line_items?.[index];
                    if (!item) return;

                    const selectedCode = target.value;
                    item.item_name = selectedCode; // Store the code in item_name

                    const selectedXeroItem = xeroInvoiceItems.find(xi => xi.code === selectedCode);
                    const row = target.closest('tr');
                    if (selectedXeroItem && row) {
                        // User request: Do NOT auto-fill description.
                        // const descInput = row.querySelector('input[data-field="description"]');
                        // if (descInput) {
                        //     descInput.value = selectedXeroItem.name;
                        //     item.description = selectedXeroItem.name;
                        // }
                        const priceInput = row.querySelector('input[data-field="unit_price"]');
                        if (priceInput && selectedXeroItem.notes) { // Assuming notes contains the price
                            const price = parseFloat(selectedXeroItem.notes);
                            if (!isNaN(price)) {
                                priceInput.value = price.toFixed(2);
                                item.unit_price = price;
                            }
                        }
                    }
                    updateTotals();
                    updateRowAmount(index);
                    hasUnsavedChanges = true;
                    applySendButtonState();
                }
            });
            previewLineItems.addEventListener('click', (e) => { handleRemoveLineItem(e); hasUnsavedChanges = true; applySendButtonState(); });

            // Header field changes trigger unsaved state + update model
            previewInvoiceNumber.addEventListener('input', () => { if (currentInvoicePreview) currentInvoicePreview.invoice_number = previewInvoiceNumber.value; hasUnsavedChanges = true; applySendButtonState(); });
            previewInvoiceDate.addEventListener('change', () => { if (currentInvoicePreview) currentInvoicePreview.invoice_date = previewInvoiceDate.value; hasUnsavedChanges = true; applySendButtonState(); });
            previewDueDate.addEventListener('change', () => { if (currentInvoicePreview) currentInvoicePreview.due_date = previewDueDate.value; hasUnsavedChanges = true; applySendButtonState(); });
            // IMPORTANT: keep currentInvoicePreview.reference in sync so it gets saved
            previewReference.addEventListener('input', () => { if (currentInvoicePreview) currentInvoicePreview.reference = previewReference.value; hasUnsavedChanges = true; applySendButtonState(); });

            saveInvoiceBtn.addEventListener('click', saveInvoice);
            sendToXeroBtn.addEventListener('click', sendInvoiceToXero);
            document.getElementById('invoiceModal').addEventListener('hidden.bs.modal', resetInvoiceModal);
        }

        async function openInvoiceModal(invoiceId = null) {
            resetInvoiceModal();

            if (invoiceId) {
                modalTitle.textContent = 'Edit Invoice';
                jobSelectionGroup.style.display = 'none';
                generateButtonContainer.style.display = 'none';
                invoicePreviewSection.style.display = 'block';
                saveInvoiceBtn.style.display = 'inline-block';
                sendToXeroBtn.style.display = 'inline-block';
                await loadInvoiceForEditing(invoiceId);

                if (currentInvoicePreview && currentInvoicePreview.line_items.length > 0) {
                    const firstJobId = currentInvoicePreview.line_items[0].job_id;
                    const allSameJob = currentInvoicePreview.line_items.every(item => item.job_id === firstJobId);
                    currentInvoiceSourceJobId = (allSameJob && firstJobId !== null) ? firstJobId : null;
                } else {
                    currentInvoiceSourceJobId = null;
                }
            } else {
                modalTitle.textContent = 'New Invoice';
                jobSelectionGroup.style.display = 'flex';
                generateButtonContainer.style.display = 'block';
                invoicePreviewSection.style.display = 'none';
                saveInvoiceBtn.style.display = 'none';
                sendToXeroBtn.style.display = 'none';
                currentInvoiceSourceJobId = null;
            }
            invoiceModal.show();
        }

        function resetInvoiceModal() {
            currentInvoicePreview = null;
            currentInvoiceSourceJobId = null;
            hasUnsavedChanges = false;
            previewLineItems.innerHTML = '';
            previewMessage.style.display = 'none';
            previewMessage.className = 'alert mt-3';
            modalClientSelector.value = '';
            modalJobSelector.innerHTML = '<option value="" selected>Please select a client to see their jobs.</option>';
            modalGenerateInvoiceBtn.disabled = true;
            modalClientSelector.disabled = false;
            modalJobSelector.disabled = false;

            previewClientName.value = '';
            previewClientId.value = '';
            previewInvoiceNumber.value = '';
            previewInvoiceDate.value = '';
            previewDueDate.value = '';
            previewReference.value = '';
            previewStatus.textContent = 'DRAFT';
            previewInvoiceId.textContent = 'N/A';

            previewSubtotal.textContent = formatCurrency(0);
            previewGst.textContent = formatCurrency(0);
            previewTotal.textContent = formatCurrency(0);

            const inputs = invoicePreviewSection.querySelectorAll('input, select, button');
            inputs.forEach(input => {
                input.removeAttribute('readonly');
                input.removeAttribute('disabled');
            });
            addLineItemBtn.disabled = false;
            applySendButtonState();
        }

        async function fetchJobsForClient() {
            const clientId = modalClientSelector.value;
            modalJobSelector.innerHTML = '<option value="" selected>Loading jobs...</option>';
            modalGenerateInvoiceBtn.disabled = true;

            if (!clientId) {
                modalJobSelector.innerHTML = '<option value="" selected>Please select a client to see their jobs.</option>';
                return;
            }

            try {
                const response = await fetch(`../../operations/invoice_operations.php?action=get_all_jobs_for_client&client_id=${clientId}`);
                const data = await response.json();
                modalJobSelector.innerHTML = '<option value="" selected>Choose a job...</option>';
                if (data.success && data.jobs && data.jobs.length > 0) {
                    data.jobs.forEach(job => {
                        const option = document.createElement('option');
                        option.value = job.jobID;
                        option.textContent = `${job.title} (${formatDateForDisplay(job.date)}) - Status: ${job.jobStatus}`;
                        modalJobSelector.appendChild(option);
                    });
                } else {
                    modalJobSelector.innerHTML = '<option value="" selected>No jobs found for this client.</option>';
                }
            } catch (error) {
                console.error('Jobs fetch error:', error);
                modalJobSelector.innerHTML = '<option value="" selected>Error loading jobs.</option>';
            }
        }

        async function generateInvoicePreviewFromJob() {
            const clientId = modalClientSelector.value;
            const clientName = modalClientSelector.options[modalClientSelector.selectedIndex].dataset.name;
            const jobId = modalJobSelector.value;

            if (!clientId || !jobId) {
                Swal.fire('Error', 'Please select both a client and a job.', 'error');
                return;
            }

            try {
                const response = await fetch(`../../operations/invoice_operations.php?action=preview_invoice&client_id=${clientId}&job_id=${jobId}`);
                const data = await response.json();

                if (data.success && data.preview) {
                    currentInvoiceSourceJobId = jobId;
                    data.preview.line_items = (data.preview.line_items || []).map(li => ({ ...li, item_name: li.item_name || '' }));
                    populateInvoicePreview(data.preview);
                } else {
                    previewMessage.textContent = data.message || 'No invoice preview available for this job. A new blank draft invoice with the selected client will be created.';
                    previewMessage.className = 'alert alert-warning mt-3';
                    previewMessage.style.display = 'block';
                    createNewBlankInvoice(clientId, clientName, jobId);
                }
                invoicePreviewSection.style.display = 'block';
                saveInvoiceBtn.style.display = 'inline-block';
                sendToXeroBtn.style.display = 'inline-block';
                jobSelectionGroup.style.display = 'none';
                generateButtonContainer.style.display = 'none';
                hasUnsavedChanges = true; // newly generated preview not saved yet
                applySendButtonState();
            } catch (error) {
                console.error('Invoice preview fetch error:', error);
                previewMessage.textContent = 'Error loading invoice preview: ' + error.message;
                previewMessage.className = 'alert alert-danger mt-3';
                invoicePreviewSection.style.display = 'block';
                saveInvoiceBtn.style.display = 'none';
                sendToXeroBtn.style.display = 'none';
            }
        }

        function createNewBlankInvoice(clientId = '', clientName = '', sourceJobId = '') {
            currentInvoiceSourceJobId = sourceJobId;
            currentInvoicePreview = {
                invoice_id: null,
                client_company_id: clientId,
                client_name: clientName,
                invoice_number: 'DRAFT-' + Date.now(),
                invoice_date: new Date().toISOString().slice(0,10),
                due_date: new Date(new Date().setDate(new Date().getDate() + 30)).toISOString().slice(0,10),
                status: 'DRAFT',
                reference: '',
                line_items: [],
                subtotal: 0,
                gst_amount: 0,
                total_amount: 0
            };
            populateInvoicePreview(currentInvoicePreview);
            invoicePreviewSection.style.display = 'block';
            saveInvoiceBtn.style.display = 'inline-block';
            sendToXeroBtn.style.display = 'inline-block';
            modalClientSelector.disabled = true;
            modalJobSelector.disabled = true;
            modalGenerateInvoiceBtn.style.display = 'none';
            jobSelectionGroup.style.display = 'none';
            generateButtonContainer.style.display = 'none';
            hasUnsavedChanges = true;
            applySendButtonState();
        }

        async function loadInvoiceForEditing(invoiceId) {
            Swal.fire({ title: 'Loading Invoice...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            try {
                const response = await fetch(`../../operations/invoice_operations.php?action=get_invoice_details&id=${invoiceId}`);
                if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
                const data = await response.json();

                Swal.close();
                if (data.success && data.invoice) {
                    const invoice = {
                        invoice_id: data.invoice.invoice_id || null,
                        client_company_id: data.invoice.client_company_id || '',
                        client_name: data.invoice.client_name || 'Unknown Client',
                        invoice_number: data.invoice.invoice_number || `DRAFT-${Date.now()}`,
                        invoice_date: data.invoice.invoice_date || new Date().toISOString().slice(0, 10),
                        due_date: data.invoice.due_date || new Date(new Date().setDate(new Date().getDate() + 30)).toISOString().slice(0, 10),
                        status: data.invoice.status || 'DRAFT',
                        subtotal: parseFloat(data.invoice.subtotal) || 0,
                        gst_amount: parseFloat(data.invoice.gst_amount) || 0,
                        total_amount: parseFloat(data.invoice.total_amount) || 0,
                        xero_invoice_id: data.invoice.xero_invoice_id || null,
                        reference: data.invoice.reference || '',
                        line_items: Array.isArray(data.invoice.items) ? data.invoice.items.map(item => ({
                            invoice_item_id: item.invoice_item_id || null,
                            job_id: item.job_id || null,
                            description: item.description || '',
                            item_name: item.item_name || '',
                            quantity: parseFloat(item.quantity) || 0,
                            unit_price: parseFloat(item.unit_price) || 0,
                            amount: parseFloat(item.amount) || 0,
                            job_expense_id: item.job_expense_id || null,
                            is_xero_linked: !!parseInt(item.is_xero_linked)
                        })) : []
                    };
                    populateInvoicePreview(invoice);

                    if (currentInvoicePreview && currentInvoicePreview.line_items.length > 0) {
                        const firstJobId = currentInvoicePreview.line_items[0].job_id;
                        const allSameJob = currentInvoicePreview.line_items.every(item => item.job_id === firstJobId);
                        currentInvoiceSourceJobId = (allSameJob && firstJobId !== null) ? firstJobId : null;
                    } else {
                        currentInvoiceSourceJobId = null;
                    }
                    hasUnsavedChanges = false; // loaded from DB
                    applySendButtonState();
                } else {
                    Swal.fire('Error', data.message || 'Failed to load invoice details.', 'error');
                    invoiceModal.hide();
                }
            } catch (error) {
                Swal.close();
                console.error('Error fetching invoice details for editing:', error);
                Swal.fire('Error', `An error occurred: ${error.message}`, 'error');
                invoiceModal.hide();
            }
        }

        function populateInvoicePreview(data) {
            const normalizedLines = (data.line_items || []).map(li => ({ ...li, item_name: li.item_name || '' }));
            currentInvoicePreview = { ...data, line_items: normalizedLines };

            previewClientName.value = currentInvoicePreview.client_name || 'Unknown Client';
            previewClientId.value = currentInvoicePreview.client_company_id || '';
            previewInvoiceNumber.value = currentInvoicePreview.invoice_number || `DRAFT-${Date.now()}`;
            previewInvoiceDate.value = formatDateForInput(currentInvoicePreview.invoice_date);
            previewDueDate.value = formatDateForInput(currentInvoicePreview.due_date);
            previewReference.value = currentInvoicePreview.reference || '';
            previewStatus.textContent = (currentInvoicePreview.status || 'DRAFT').replace(/_/g, ' ');
            previewInvoiceId.textContent = currentInvoicePreview.invoice_id || 'N/A';
            modalTitle.textContent = currentInvoicePreview.invoice_id ? `Editing Invoice #${currentInvoicePreview.invoice_number}` : 'New Invoice';

            renderLineItems();
            updateTotals();
            invoicePreviewSection.style.display = 'block';
            previewMessage.style.display = 'none';

            const isInvoicePaid = currentInvoicePreview.status === 'PAID';
            const isInvoiceVoid = currentInvoicePreview.status === 'VOID';
            const isInvoiceSentToXero = currentInvoicePreview.status === 'SENT_TO_XERO';

            jobSelectionGroup.style.display = 'none';
            generateButtonContainer.style.display = 'none';

            saveInvoiceBtn.style.display = 'inline-block';
            sendToXeroBtn.style.display = 'inline-block';

            if (isInvoicePaid || isInvoiceVoid) {
                previewMessage.textContent = `This invoice has been marked as ${currentInvoicePreview.status.replace(/_/g, ' ')}. All fields are read-only.`;
                previewMessage.className = `alert alert-${isInvoicePaid ? 'success' : 'danger'} mt-3`;
                previewMessage.style.display = 'block';
                invoicePreviewSection.querySelectorAll('input, select, button').forEach(input => {
                    input.setAttribute('readonly', true);
                    input.setAttribute('disabled', true);
                });
                addLineItemBtn.disabled = true;
                saveInvoiceBtn.disabled = true;
                sendToXeroBtn.disabled = true;
                sendToXeroBtn.textContent = `Invoice ${currentInvoicePreview.status.replace(/_/g, ' ')}`;
            } else if (isInvoiceSentToXero) {
                previewMessage.textContent = 'This invoice has been sent to Xero. Job-related line items are read-only. Saving will create a NEW DRAFT invoice.';
                previewMessage.className = 'alert alert-info mt-3';
                previewMessage.style.display = 'block';

                previewLineItems.querySelectorAll('input, select').forEach(el => {
                    const index = parseInt(el.dataset.index);
                    const item = currentInvoicePreview.line_items[index];
                    if (item && (item.job_expense_id || item.is_xero_linked)) {
                        el.setAttribute(el.tagName.toLowerCase() === 'select' ? 'disabled' : 'readonly', true);
                    } else {
                        el.removeAttribute(el.tagName.toLowerCase() === 'select' ? 'disabled' : 'readonly');
                    }
                });
                previewLineItems.querySelectorAll('.remove-line-item-btn').forEach(btn => {
                    const index = parseInt(btn.dataset.index);
                    const item = currentInvoicePreview.line_items[index];
                    btn.disabled = !!(item && (item.job_expense_id || item.is_xero_linked));
                });

                addLineItemBtn.disabled = false;
                saveInvoiceBtn.disabled = false;
                sendToXeroBtn.disabled = true;
                sendToXeroBtn.textContent = 'Already Sent to Xero';
            } else {
                previewMessage.style.display = 'none';
                invoicePreviewSection.querySelectorAll('input, select, button').forEach(input => {
                    input.removeAttribute('readonly');
                    input.removeAttribute('disabled');
                });
                addLineItemBtn.disabled = false;
                saveInvoiceBtn.disabled = false;
                sendToXeroBtn.textContent = 'Send to Xero';
            }
            applySendButtonState();
        }

        function renderLineItems() {
            previewLineItems.innerHTML = '';
            if (!currentInvoicePreview || !currentInvoicePreview.line_items) return;

            const isInvoicePaid = currentInvoicePreview.status === 'PAID';
            const isInvoiceVoid = currentInvoicePreview.status === 'VOID';
            const isInvoiceSentToXero = currentInvoicePreview.status === 'SENT_TO_XERO';

            currentInvoicePreview.line_items.forEach((item, index) => {
                const row = document.createElement('tr');
                row.setAttribute('data-index', index);

                const isItemReadOnly = isInvoicePaid || isInvoiceVoid || ((item.job_expense_id || item.is_xero_linked) && isInvoiceSentToXero);
                const readOnlyAttr = isItemReadOnly ? 'readonly' : '';
                const disabledAttr = isItemReadOnly ? 'disabled' : '';

                // The value of item_name is the Xero Item Code
                row.innerHTML = `
                    <td>
                        <select class="form-select invoice-item-select" data-index="${index}" data-field="item_name" ${disabledAttr}>
                            ${buildItemsOptionsHTML(item.item_name || '')}
                        </select>
                    </td>
                    <td><input type="text" class="form-control" value="${htmlspecialchars(item.description || '')}" data-index="${index}" data-field="description" ${readOnlyAttr}></td>
                    <td class="text-right"><input type="number" class="form-control quantity-input" value="${parseFloat(item.quantity || 0).toFixed(2)}" data-index="${index}" data-field="quantity" step="0.01" min="0" ${readOnlyAttr}></td>
                    <td class="text-right"><input type="number" class="form-control currency-input" value="${parseFloat(item.unit_price || 0).toFixed(2)}" data-index="${index}" data-field="unit_price" step="0.01" min="0" ${readOnlyAttr}></td>
                    <td class="text-right"><input type="number" class="form-control currency-input" value="${parseFloat(item.amount || 0).toFixed(2)}" data-index="${index}" data-field="amount" step="0.01" min="0" ${readOnlyAttr}></td>
                    <td><button class="btn btn-danger btn-sm remove-line-item-btn" data-index="${index}" ${disabledAttr}>
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"><path stroke="none" d="M0 0h24v24H0z"/><path d="M18 6l-12 12" /><path d="M6 6l12 12" /></svg>
                    </button></td>
                    <input type="hidden" value="${item.job_expense_id || ''}" data-index="${index}" data-field="job_expense_id">
                    <input type="hidden" value="${item.invoice_item_id || ''}" data-index="${index}" data-field="invoice_item_id">
                    <input type="hidden" value="${item.job_id || ''}" data-index="${index}" data-field="job_id">
                    <input type="hidden" value="${item.is_xero_linked || false}" data-index="${index}" data-field="is_xero_linked">
                `;
                previewLineItems.appendChild(row);
            });
        }

        function addLineItem() {
            if (!currentInvoicePreview) {
                Swal.fire({ title: 'No Invoice Loaded', text: 'Please select a client and job to generate an invoice first.', icon: 'warning' });
                return;
            }
            if (currentInvoicePreview.status === 'PAID' || currentInvoicePreview.status === 'VOID') {
                Swal.fire('Cannot Add Line Item', 'This invoice is paid/void and cannot be modified.', 'info');
                return;
            }

            const newItem = {
                item_name: '', // Will store the Xero Item Code
                description: '',
                quantity: 1,
                unit_price: 0,
                amount: 0,
                job_id: currentInvoiceSourceJobId,
                job_expense_id: null,
                invoice_item_id: null,
                is_xero_linked: false
            };
            currentInvoicePreview.line_items.push(newItem);
            renderLineItems();
            updateTotals();
        }

        function handleLineItemInputChange(e) {
            if (!currentInvoicePreview) return;
            const target = e.target;
            const index = parseInt(target.dataset.index);
            const field = target.dataset.field;
            const item = currentInvoicePreview.line_items[index];
            if (!item || target.readOnly) return;

            if (field === 'description') {
                item.description = target.value;
            } else if (field === 'quantity') {
                item.quantity = parseFloat(target.value) || 0;
                item.amount = item.quantity * item.unit_price;
                updateRowAmount(index);
            } else if (field === 'unit_price') {
                item.unit_price = parseFloat(target.value) || 0;
                item.amount = item.quantity * item.unit_price;
                updateRowAmount(index);
            } else if (field === 'amount') {
                item.amount = parseFloat(target.value) || 0;
                if (item.quantity > 0) {
                    item.unit_price = item.amount / item.quantity;
                    const row = previewLineItems.querySelector(`tr[data-index="${index}"]`);
                    if (row) {
                        const unitPriceInput = row.querySelector('input[data-field="unit_price"]');
                        if (unitPriceInput) unitPriceInput.value = item.unit_price.toFixed(2);
                    }
                } else {
                    item.unit_price = 0;
                    const row = previewLineItems.querySelector(`tr[data-index="${index}"]`);
                    if (row) {
                        const unitPriceInput = row.querySelector('input[data-field="unit_price"]');
                        if (unitPriceInput) unitPriceInput.value = '0.00';
                    }
                }
            }
            updateTotals();
        }

        function handleRemoveLineItem(e) {
            if (e.target.classList.contains('remove-line-item-btn') || e.target.closest('.remove-line-item-btn')) {
                const button = e.target.closest('.remove-line-item-btn');
                const index = parseInt(button.dataset.index);
                const itemToRemove = currentInvoicePreview.line_items[index];

                if (button.disabled) {
                    Swal.fire({ title: 'Cannot Remove Linked Item', text: 'This line item is linked to a job expense or Xero and cannot be removed directly from this view. Saving will create a new draft invoice without this item.', icon: 'info' });
                    return;
                }

                Swal.fire({
                    title: 'Are you sure?',
                    text: 'You are about to remove this line item. This action cannot be undone if saved.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, remove it!',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        currentInvoicePreview.line_items.splice(index, 1);
                        renderLineItems();
                        updateTotals();
                        Swal.fire('Removed!', 'The line item has been removed.', 'success');
                    }
                });
            }
        }

        async function saveInvoice() {
            if (!currentInvoicePreview) { Swal.fire('Warning', 'No invoice data to save.', 'warning'); return; }
            if (currentInvoicePreview.status === 'PAID' || currentInvoicePreview.status === 'VOID') {
                Swal.fire('Error', `This invoice has been marked as ${currentInvoicePreview.status.replace(/_/g, ' ')} and cannot be modified or saved.`, 'error'); return;
            }
            if (!previewClientName.value.trim() && !currentInvoicePreview.client_company_id) {
                Swal.fire('Validation Error', 'Please ensure a client is associated with the invoice.', 'error'); return;
            }

            const invoiceNumber = previewInvoiceNumber.value.trim();
            const invoiceDate = previewInvoiceDate.value;
            const dueDate = previewDueDate.value;

            const lineItemsValid = currentInvoicePreview.line_items.every(item =>
                item.description.trim() !== '' &&
                item.quantity >= 0 &&
                item.unit_price >= 0 &&
                item.amount >= 0
            );

            if (!invoiceNumber || !invoiceDate || !dueDate || !lineItemsValid) {
                Swal.fire({
                    title: 'Validation Error',
                    text: 'Please ensure: a valid Invoice Number, Invoice Date, Due Date, and all Line Items have a description, quantity >= 0, unit price >= 0, and amount >= 0.',
                    icon: 'error'
                });
                return;
            }

            const isNewInvoiceOperation = !currentInvoicePreview.invoice_id || currentInvoicePreview.status === 'SENT_TO_XERO';
            const confirmTitle = isNewInvoiceOperation ? 'Create New Invoice?' : 'Save Changes?';
            const confirmText = isNewInvoiceOperation ?
                (currentInvoicePreview.status === 'SENT_TO_XERO' ? 'This will create a NEW DRAFT invoice based on the current preview. The previously sent Xero-linked invoice will remain untouched.' : 'This will create a new draft invoice.') :
                'This will save changes to the current draft invoice.';

            const referenceValue = (previewReference.value || '').trim();
            const payload = {
                invoice_id: isNewInvoiceOperation ? null : currentInvoicePreview.invoice_id,
                client_company_id: currentInvoicePreview.client_company_id || previewClientId.value,
                invoice_number: invoiceNumber,
                invoice_date: invoiceDate,
                due_date: dueDate,
                status: 'DRAFT',
                // FIX: send the current input value of Reference, not a stale model value
                reference: referenceValue !== '' ? referenceValue : null,
                line_items: currentInvoicePreview.line_items.map(item => ({
                    invoice_item_id: isNewInvoiceOperation ? null : item.invoice_item_id,
                    item_name: item.item_name || '',
                    description: item.description,
                    quantity: item.quantity,
                    unit_price: item.unit_price,
                    amount: item.amount,
                    job_id: item.job_id,
                    job_expense_id: item.job_expense_id || null,
                    is_xero_linked: item.is_xero_linked || false
                })),
                subtotal: currentInvoicePreview.subtotal,
                gst_amount: currentInvoicePreview.gst_amount,
                total_amount: currentInvoicePreview.total_amount
            };

            Swal.fire({
                title: confirmTitle,
                text: confirmText,
                icon: 'info',
                showCancelButton: true,
                confirmButtonText: 'Yes, Save It!',
                showLoaderOnConfirm: true,
                preConfirm: async () => {
                    try {
                        const formData = new FormData();
                        formData.append('action', 'save_invoice');
                        formData.append('payload', JSON.stringify(payload));

                        const response = await fetch(`../../operations/invoice_operations.php`, { method: 'POST', body: formData });
                        if (!response.ok) {
                            const errorData = await response.json();
                            throw new Error(errorData.message || 'Server error occurred.');
                        }
                        const data = await response.json();

                        if (data.success) {
                            hasUnsavedChanges = false;
                            await fetchInvoices(invoicesState.currentPage);
                            invoiceModal.hide();
                            Swal.fire('Success', data.message || 'Invoice saved successfully!', 'success');
                        } else {
                            throw new Error(data.message || 'Failed to save invoice.');
                        }
                    } catch (error) {
                        Swal.showValidationMessage(`Error: ${error.message}`);
                    }
                }
            });
        }

        async function sendInvoiceToXero() {
            if (!currentInvoicePreview) { Swal.fire('Warning', 'No invoice data to send.', 'warning'); return; }
            if (currentInvoicePreview.status !== 'DRAFT') { Swal.fire('Error', `This invoice has been marked as ${currentInvoicePreview.status.replace(/_/g, ' ')} and cannot be sent to Xero.`, 'error'); return; }
            if (!currentInvoicePreview.invoice_id) { Swal.fire('Error', 'Please save the invoice before sending to Xero.', 'error'); return; }
            if (hasUnsavedChanges) { Swal.fire('Error', 'You have unsaved changes. Please save the invoice before sending to Xero.', 'error'); return; }

            const invoiceNumber = previewInvoiceNumber.value.trim();
            const invoiceDate = previewInvoiceDate.value;
            const dueDate = previewDueDate.value;

            const lineItemsValid = currentInvoicePreview.line_items.every(item =>
                item.description.trim() &&
                item.quantity >= 0 &&
                item.unit_price >= 0 &&
                item.amount >= 0
            );

            if (!invoiceNumber || !invoiceDate || !dueDate || !lineItemsValid) {
                Swal.fire({ title: 'Validation Error', text: 'Please ensure header and line items are valid before sending.', icon: 'error' });
                return;
            }

            Swal.fire({
                title: 'Send to Xero?',
                text: 'This will send the invoice to Xero as a draft. You will not be able to edit this invoice afterwards without creating a new draft.',
                icon: 'info',
                showCancelButton: true,
                confirmButtonText: 'Yes, Send It!',
                showLoaderOnConfirm: true,
                preConfirm: async () => {
                    try {
                        const formData = new FormData();
                        formData.append('action', 'send_invoice_to_xero');
                        formData.append('invoice_id', currentInvoicePreview.invoice_id);

                        const response = await fetch(`../../operations/invoice_operations.php`, { method: 'POST', body: formData });
                        if (!response.ok) {
                            const errorData = await response.json();
                            throw new Error(errorData.message || 'Server error occurred.');
                        }
                        const data = await response.json();

                        if (data.success) {
                            await fetchInvoices(invoicesState.currentPage);
                            invoiceModal.hide();
                            Swal.fire('Success', data.message || 'Invoice sent to Xero successfully!', 'success');
                        } else {
                            throw new Error(data.message || 'Failed to send invoice to Xero.');
                        }
                    } catch (error) {
                        Swal.showValidationMessage(`Error: ${error.message}`);
                    }
                }
            });
        }

        // Confirm and delete invoice
        function confirmDeleteInvoice(invoiceId, invoiceNumber) {
            Swal.fire({
                title: 'Delete Invoice?',
                html: `Are you sure you want to delete invoice <strong>${htmlspecialchars(invoiceNumber)}</strong>? This action cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, Delete',
                confirmButtonColor: '#d63939',
                reverseButtons: true,
                showLoaderOnConfirm: true,
                preConfirm: async () => {
                    try {
                        const formData = new FormData();
                        formData.append('action', 'delete_invoice');
                        formData.append('invoice_id', invoiceId);

                        const response = await fetch(`../../operations/invoice_operations.php`, { method: 'POST', body: formData });
                        if (!response.ok) {
                            const errorData = await response.json();
                            throw new Error(errorData.message || 'Server error occurred.');
                        }
                        const data = await response.json();

                        if (data.success) {
                            return data.message || 'Invoice deleted successfully.';
                        } else {
                            throw new Error(data.message || 'Failed to delete invoice.');
                        }
                    } catch (error) {
                        Swal.showValidationMessage(`Error: ${error.message}`);
                    }
                }
            }).then(async (result) => {
                if (result.isConfirmed) {
                    await fetchInvoices(invoicesState.currentPage);
                    Swal.fire('Deleted', result.value, 'success');
                }
            });
        }
    </script>

<?php include_once('../components/footer.php'); ?>