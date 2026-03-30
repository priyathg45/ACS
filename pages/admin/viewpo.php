<?php include 'header.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        .po-summary-row {
            cursor: pointer;
        }
        .po-details-cell {
            padding: 0 !important;
            background-color: #fbfcfd;
        }
    </style>

    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title" id="subEmployeeCompanyTitle">Loading...</h3>
                    <a href="purchaseorders.php" class="btn btn-outline-primary">← Back to Purchase Orders</a>
                </div>
                <div class="card-body" id="cardBody">
                    <div id="action-bar" class="mb-4 border-bottom pb-4"></div>
                    <div id="details-container">
                        <div class="row mb-4 align-items-end">
                            <div class="col-md-4"><strong>Company:</strong> <span id="companyName"></span></div>
                            <div class="col-md-4"><strong>Total Amount:</strong> <span id="totalAmount"></span></div>
                            <div class="col-md-2"><strong>PO Dates:</strong> <span id="poDates"></span></div>
                            <div class="col-md-2">
                                <strong>Reference:</strong>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="poReference" readonly>
                                    <button class="btn btn-outline-secondary" type="button" id="editPoReferenceBtn">Edit</button>
                                </div>
                            </div>
                        </div>
                        <h4>Purchase Orders</h4>
                        <div class="table-responsive">
                            <table class="table table-vcenter card-table" id="poTable">
                                <thead>
                                <tr>
                                    <th style="width: 1%;"></th>
                                    <th>PO Date</th>
                                    <th>Status</th>
                                    <th class="text-end">Total Amount</th>
                                </tr>
                                </thead>
                                <tbody id="poTableBody">
                                <tr><td colspan="4" class="text-center">Loading purchase orders...</td></tr>
                                </tbody>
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
            let companyId = urlParams.get('company_id') || urlParams.get('id'); // Fallback to 'id'
            const selectedPoDate = urlParams.get('po_date') || null;

            const titleEl = document.getElementById('subEmployeeCompanyTitle');
            const cardBodyEl = document.getElementById('cardBody');
            const actionBarEl = document.getElementById('action-bar');
            const companyNameEl = document.getElementById('companyName');
            const totalAmountEl = document.getElementById('totalAmount');
            const poDatesEl = document.getElementById('poDates');
            const poTableBodyEl = document.getElementById('poTableBody');
            const poReferenceEl = document.getElementById('poReference');
            const editPoReferenceBtn = document.getElementById('editPoReferenceBtn');

            let xeroInvoiceItems = [];

            editPoReferenceBtn.addEventListener('click', function() {
                if (poReferenceEl.hasAttribute('readonly')) {
                    poReferenceEl.removeAttribute('readonly');
                    this.textContent = 'Save';
                    this.classList.remove('btn-outline-secondary');
                    this.classList.add('btn-success');
                } else {
                    const newReference = poReferenceEl.value;
                    const poDate = poReferenceEl.dataset.poDate;

                    if (!poDate) {
                        Swal.fire('Error', 'Cannot save reference without a PO date.', 'error');
                        return;
                    }
                    if (!companyId) {
                        Swal.fire('Error', 'Company ID is missing.', 'error');
                        return;
                    }

                    const formData = new FormData();
                    formData.append('action', 'update_po_reference');
                    formData.append('company_id', companyId);
                    formData.append('po_date', poDate);
                    formData.append('po_reference', newReference);

                    fetch('../../operations/po_operations.php', {
                        method: 'POST',
                        body: formData
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                poReferenceEl.setAttribute('readonly', true);
                                editPoReferenceBtn.textContent = 'Edit';
                                editPoReferenceBtn.classList.remove('btn-success');
                                editPoReferenceBtn.classList.add('btn-outline-secondary');
                                Swal.fire('Success', 'Reference updated successfully.', 'success');
                            } else {
                                Swal.fire('Error', data.message || 'Failed to update reference.', 'error');
                            }
                        })
                        .catch(error => {
                            Swal.fire('Error', `An error occurred: ${error.message}`, 'error');
                        });
                }
            });


            function escapeHtml(str) {
                if (typeof str !== 'string') return '';
                return str
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function buildItemOptionsHTML(selectedCode = '') {
                const normalizedSelected = (selectedCode || '').trim();
                const selectedAttr = (val) => (val === normalizedSelected ? 'selected' : '');
                let html = `<option value="">Select item...</option>`;
                xeroInvoiceItems.forEach(item => {
                    const code = (item?.code || '').trim();
                    if (code === '') return;
                    const safeCode = escapeHtml(code);
                    html += `<option value="${safeCode}" ${selectedAttr(code)}>${safeCode}</option>`;
                });
                return html;
            }

            function refreshItemCodeSelects() {
                document.querySelectorAll('.po-item-code-select').forEach(select => {
                    const currentValue = select.value || '';
                    select.innerHTML = buildItemOptionsHTML(currentValue);
                    select.value = currentValue;
                    select.dataset.originalValue = currentValue;
                });
            }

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
                        xeroInvoiceItems = data.items
                            .map(it => ({
                                code: String(it.code || '').trim(),
                                name: String(it.name || '').trim()
                            }))
                            .filter(it => it.code !== '');
                    } else {
                        xeroInvoiceItems = [];
                    }
                } catch (error) {
                    console.error('Failed to load Xero invoice items:', error);
                    xeroInvoiceItems = [];
                }
                refreshItemCodeSelects();
            }

            async function persistPoItemCode(poItemId, itemCode) {
                const formData = new FormData();
                formData.append('action', 'update_po_item_code');
                formData.append('po_item_id', poItemId);
                formData.append('item_code', itemCode);

                const response = await fetch('../../operations/po_operations.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                if (!data.success) {
                    throw new Error(data.message || 'Failed to update item code.');
                }
                return data;
            }

            titleEl.textContent = selectedPoDate ? 'Loading Company POs (selected week)...' : 'Loading Company POs...';

            loadXeroInvoiceItems();
            fetchCompanyDetails();

            function fetchCompanyDetails() {
                if (!companyId || !/^\d+$/.test(companyId)) {
                    titleEl.textContent = "Error: Invalid Company ID";
                    cardBodyEl.innerHTML = `<div class="alert alert-danger">Error: The Company ID provided is invalid. Please select a valid company from the Purchase Orders page. <a href="purchaseorders.php" class="alert-link">Go back</a>.</div>`;
                    console.error(`[${new Date().toISOString()}] Invalid company_id: ${companyId}`);
                    return;
                }

                const poDateParam = selectedPoDate ? `&po_date=${encodeURIComponent(selectedPoDate)}` : '';
                fetch(`../../operations/po_operations.php?action=get_subemployee_po_details&company_id=${companyId}${poDateParam}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            renderDetails(data.details);
                        } else {
                            titleEl.textContent = "Error: Company Not Found";
                            cardBodyEl.innerHTML = `<div class="alert alert-danger">Error: ${data.message || 'Failed to load company details.'} Please ensure the company exists and try again. <a href="purchaseorders.php" class="alert-link">Go back</a>.</div>`;
                            console.error(`[${new Date().toISOString()}] API error: ${data.message}`, { company_id: companyId });
                        }
                    })
                    .catch(error => {
                        titleEl.textContent = "Error loading data";
                        cardBodyEl.innerHTML = `<div class="alert alert-danger">An error occurred while fetching data: ${error.message}. <a href="purchaseorders.php" class="alert-link">Go back</a>.</div>`;
                        console.error(`[${new Date().toISOString()}] Fetch Error: ${error}`, { company_id: companyId });
                    });
            }

            function renderDetails(details) {
                const companyName = details.company_name || 'N/A';
                titleEl.textContent = `Purchase Orders for ${companyName}`;
                companyNameEl.textContent = companyName;

                const dates = (details.po_by_date || []).map(group => formatDate(group.po_date));
                poDatesEl.textContent = dates.join(', ');

                if (details.po_by_date && details.po_by_date.length === 1) {
                    const group = details.po_by_date[0];
                    const firstPO = (group.purchase_orders && group.purchase_orders[0]) ? group.purchase_orders[0] : null;
                    let referenceText = '';
                    if (firstPO && firstPO.po_reference) {
                        referenceText = firstPO.po_reference;
                    } else if (group.po_date) {
                        const d = new Date(group.po_date + 'T00:00:00');
                        const year = d.getFullYear().toString().slice(-2);
                        const month = (d.getMonth() + 1).toString().padStart(2, '0');
                        const day = d.getDate().toString().padStart(2, '0');
                        referenceText = `Week End ${day}/${month}/${year}`;
                    }
                    poReferenceEl.value = referenceText;
                    poReferenceEl.dataset.poDate = group.po_date;

                    editPoReferenceBtn.style.display = (group.status === 'SENT_TO_XERO') ? 'none' : 'block';
                } else {
                    document.getElementById('poReference').parentElement.style.display = 'none';
                }

                let totalAmount = 0;
                (details.po_by_date || []).forEach(group => {
                    totalAmount += parseFloat(group.total_amount || 0);
                });
                totalAmountEl.textContent = `$${totalAmount.toFixed(2)}`;

                const hasDraftPOs = (details.po_by_date || []).some(group =>
                    (group.purchase_orders || []).some(po => (po.status || '').toUpperCase() === 'DRAFT')
                );

                if (hasDraftPOs) {
                    actionBarEl.innerHTML = `<button class="btn btn-primary" onclick="processSubEmployeePOsInXero()">Process Draft POs in Xero</button>`;
                } else {
                    actionBarEl.innerHTML = `<div class="alert alert-info">All purchase orders for this company have been processed in Xero or no draft POs exist.</div>`;
                }

                poTableBodyEl.innerHTML = '';
                if (details.po_by_date && details.po_by_date.length > 0) {
                    details.po_by_date.forEach((group, idx) => {
                        const collapseId = `po-details-${idx}-${(group.po_date || '').toString().replace(/\D/g, '')}`;

                        const summaryRow = document.createElement('tr');
                        summaryRow.className = 'po-summary-row';
                        summaryRow.setAttribute('data-bs-toggle', 'collapse');
                        summaryRow.setAttribute('data-bs-target', `#${collapseId}`);
                        summaryRow.setAttribute('aria-expanded', 'false');
                        summaryRow.setAttribute('aria-controls', collapseId);

                        summaryRow.innerHTML = `
                            <td><svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-chevron-down" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M6 9l6 6l6 -6" /></svg></td>
                            <td>${formatDate(group.po_date)}</td>
                            <td><span class="badge bg-secondary-lt">${group.status || 'N/A'}</span></td>
                            <td class="text-end">$${parseFloat(group.total_amount || 0).toFixed(2)}</td>
                        `;

                        const detailsRow = document.createElement('tr');
                        detailsRow.className = 'collapse';
                        detailsRow.id = collapseId;

                        let poHtml = `
                            <div class="p-3">
                                <table class="table table-sm table-borderless">
                                    <thead class="table-light">
                                        <tr>
                                            <th>PO Number</th>
                                            <th>Item Code</th>
                                            <th>Description</th>
                                            <th class="text-end">Quantity</th>
                                            <th class="text-end">Unit Price</th>
                                            <th class="text-end">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                        `;
                        (group.purchase_orders || []).forEach(po => {
                            const items = Array.isArray(po.items) ? po.items : [];
                            if (items.length === 0) {
                                poHtml += `
                                    <tr>
                                        <td>${po.po_number || 'N/A'}</td>
                                        <td colspan="5" class="text-muted">No line items</td>
                                    </tr>
                                `;
                                return;
                            }
                            const isPoDraft = (po.status || '').toUpperCase() === 'DRAFT';
                            items.forEach(item => {
                                const disabledAttr = isPoDraft ? '' : 'disabled';
                                poHtml += `
                                    <tr>
                                        <td>${po.po_number || 'N/A'}</td>
                                        <td>
                                            <select class="form-select form-select-sm w-auto po-item-code-select" data-po-item-id="${item.po_item_id || ''}" data-po-number="${po.po_number || ''}" data-original-value="${item.item_code || ''}" ${disabledAttr}>
                                                ${buildItemOptionsHTML(item.item_code || '')}
                                            </select>
                                        </td>
                                        <td>${item.description || 'N/A'}</td>
                                        <td class="text-end">${parseFloat(item.quantity || 0).toFixed(2)}</td>
                                        <td class="text-end">$${parseFloat(item.unit_price || 0).toFixed(2)}</td>
                                        <td class="text-end">$${parseFloat(item.amount || 0).toFixed(2)}</td>
                                    </tr>
                                `;
                            });
                        });
                        poHtml += `</tbody></table></div>`;

                        detailsRow.innerHTML = `<td colspan="4" class="po-details-cell">${poHtml}</td>`;

                        poTableBodyEl.appendChild(summaryRow);
                        poTableBodyEl.appendChild(detailsRow);
                    });
                } else {
                    poTableBodyEl.innerHTML = `<tr><td colspan="4" class="text-center">No purchase orders found for this company.</td></tr>`;
                }
            }

            function buildReportText(payload) {
                const rpt = payload?.report || {};
                const lines = [];
                lines.push('Process Draft POs in Xero - Detailed Report');
                lines.push('------------------------------------------------------------');
                lines.push(`Generated: ${new Date().toISOString()}`);
                if (rpt.timestamp) lines.push(`Server Timestamp: ${rpt.timestamp}`);
                if (rpt.company_name || rpt.company_id) {
                    lines.push(`Company: ${rpt.company_name || ''} (ID: ${rpt.company_id ?? ''})`);
                }
                if (rpt.po_date) {
                    lines.push(`Week Ending: ${rpt.po_date}`);
                }
                lines.push(`Status: ${payload.success ? 'Success' : (rpt.failed_count > 0 ? 'Completed with errors' : 'Failed')}`);
                lines.push(`Processed Count: ${rpt.processed_count ?? 0}`);
                lines.push(`Failed Count: ${rpt.failed_count ?? 0}`);
                if (Array.isArray(rpt.failed) && rpt.failed.length > 0) {
                    lines.push('');
                    lines.push('Failures:');
                    rpt.failed.forEach((f, idx) => lines.push(`  ${idx + 1}. ${f}`));
                }
                lines.push('');
                lines.push('--- Full Log ---');
                const logLines = Array.isArray(rpt.log) ? rpt.log : (Array.isArray(payload.log) ? payload.log : []);
                logLines.forEach(l => lines.push(l));
                lines.push('------------------------------------------------------------');
                return lines.join('\n');
            }

            window.processSubEmployeePOsInXero = function() {
                if (!companyId || !/^\d+$/.test(companyId)) {
                    Swal.fire('Error', 'Invalid Company ID.', 'error');
                    return;
                }
                Swal.fire({
                    title: 'Process Draft POs in Xero?',
                    text: "Only this week’s draft POs will be sent to Xero.",
                    icon: 'info',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, process them!',
                    showLoaderOnConfirm: true,
                    preConfirm: () => {
                        const formData = new FormData();
                        formData.append('action', 'process_subemployee_pos_in_xero');
                        formData.append('company_id', companyId);
                        if (selectedPoDate) {
                            formData.append('po_date', selectedPoDate);
                        }
                        return fetch('../../operations/po_operations.php', { method: 'POST', body: formData })
                            .then(response => response.json())
                            .catch(error => Swal.showValidationMessage(`Request failed: ${error}`));
                    },
                    allowOutsideClick: () => !Swal.isLoading()
                }).then((result) => {
                    if (!result.isConfirmed) return;

                    const data = result.value || {};
                    const isSuccess = data.success && data.report && data.report.processed_count > 0;

                    const reportText = buildReportText(data);
                    const now = new Date();
                    const stamp = now.toISOString().replace(/[:.]/g, '-');
                    const weekSuffix = selectedPoDate ? `-week-${selectedPoDate}` : '';
                    const filename = `xero-process-report-company-${companyId}${weekSuffix}-${stamp}.txt`;
                    const blob = new Blob([reportText], { type: 'text/plain' });
                    const url = URL.createObjectURL(blob);

                    Swal.fire({
                        title: isSuccess ? 'Processed' : 'Error',
                        html: `
                            <p>${data.message || (isSuccess ? 'Draft POs processed.' : 'Process failed.')}</p>
                            <a id="downloadReportLink" class="btn btn-outline-primary" href="${url}" download="${filename}">
                                Download detailed report
                            </a>
                        `,
                        icon: isSuccess ? 'success' : 'error',
                        showCancelButton: true,
                        confirmButtonText: 'Close',
                        cancelButtonText: 'Reload',
                    }).then((res) => {
                        if (res.isConfirmed || res.dismiss === Swal.DismissReason.cancel) {
                            location.reload();
                        }
                        setTimeout(() => URL.revokeObjectURL(url), 10000);
                    });
                });
            }

            poTableBodyEl.addEventListener('change', async (event) => {
                const target = event.target;
                if (!(target instanceof HTMLSelectElement) || !target.classList.contains('po-item-code-select')) {
                    return;
                }

                const poItemId = parseInt(target.dataset.poItemId || '0', 10);
                if (!poItemId) {
                    Swal.fire('Update Failed', 'Missing purchase order item identifier.', 'error');
                    return;
                }

                const newValue = target.value || '';
                const originalValue = target.dataset.originalValue || '';
                if (newValue === originalValue) {
                    return;
                }

                target.disabled = true;
                target.classList.add('opacity-75');
                try {
                    await persistPoItemCode(poItemId, newValue);
                    target.dataset.originalValue = newValue;

                    if (newValue && !xeroInvoiceItems.some(it => it.code === newValue)) {
                        xeroInvoiceItems.push({ code: newValue, name: newValue });
                        refreshItemCodeSelects();
                    }
                } catch (error) {
                    target.value = originalValue;
                    Swal.fire('Update Failed', error.message, 'error');
                } finally {
                    target.disabled = false;
                    target.classList.remove('opacity-75');
                }
            });

            function formatDate(dateString) {
                if (!dateString) return 'N/A';
                const options = { year: 'numeric', month: 'long', day: 'numeric' };
                return new Date(dateString + 'T00:00:00').toLocaleDateString('en-AU', options);
            }
        });
    </script>
<?php include '../components/footer.php'; ?>