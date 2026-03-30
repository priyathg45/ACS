<?php include 'header.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <div class="page-body">
        <div class="container-xl">
            <div class="card card-lg">
                <div class="card-body">
                    <div class="row">
                        <div class="col-6">
                            <h1>Purchase Order <span id="poNumber" class="placeholder col-4"></span></h1>
                            <p class="h2">To: <span id="companyName" class="placeholder col-6"></span></p>
                        </div>
                        <div class="col-6 text-end">
                            <p class="h3">Date: <span id="poDate" class="placeholder col-3"></span></p>
                        </div>
                    </div>
                    <hr>
                    <div id="action-bar" class="mb-4"></div>
                    <h4>Items</h4>
                    <div class="table-responsive">
                        <table class="table table-transparent">
                            <thead>
                            <tr>
                                <th>Description</th>
                                <th style="width: 1%">Item Code</th>
                                <th class="text-center" style="width: 1%">Quantity</th>
                                <th class="text-end" style="width: 1%">Unit Price</th>
                                <th class="text-end" style="width: 1%">Amount</th>
                            </tr>
                            </thead>
                            <tbody id="poItemsTableBody">
                            <tr><td colspan="5" class="text-center">Loading items...</td></tr>
                            </tbody>
                            <tfoot>
                            <tr><td colspan="4" class="strong text-end">Subtotal</td><td class="text-end" id="subtotal">$0.00</td></tr>
                            <tr><td colspan="4" class="strong text-end">GST (10%)</td><td class="text-end" id="gstAmount">$0.00</td></tr>
                            <tr><td colspan="4" class="font-weight-bold text-uppercase text-end h3">Total</td><td class="font-weight-bold text-end h3" id="totalAmount">$0.00</td></tr>
                            </tfoot>
                        </table>
                    </div>
                    <p class="text-muted text-center mt-5">Thank you for your business.</p>
                </div>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const poId = urlParams.get('id');
            const itemsBodyEl = document.getElementById('poItemsTableBody');

            let xeroInvoiceItems = [];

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
                itemsBodyEl.querySelectorAll('.po-item-code-select').forEach(select => {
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

            loadXeroInvoiceItems();

            function fetchAndRenderDetails() {
                if (!poId) {
                    document.querySelector('.card-body').innerHTML = '<div class="alert alert-danger">Error: Purchase Order ID not found in URL.</div>';
                    return;
                }

                fetch(`../../operations/po_operations.php?action=get_po_details&id=${poId}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            renderDetails(data.details);
                        } else {
                            document.querySelector('.card-body').innerHTML = `<div class="alert alert-danger">Error: ${data.message}</div>`;
                        }
                    })
                    .catch(err => {
                        document.querySelector('.card-body').innerHTML = `<div class="alert alert-danger">An error occurred while fetching data.</div>`;
                    });
            }

            function renderDetails(po) {
                document.querySelectorAll('.placeholder').forEach(el => el.classList.remove('placeholder'));

                document.getElementById('poNumber').textContent = `#${po.po_number}`;
                document.getElementById('companyName').textContent = po.company_name;
                document.getElementById('poDate').textContent = formatDate(po.po_date);

                itemsBodyEl.innerHTML = '';
                const items = Array.isArray(po.items) ? po.items : [];
                if (items.length === 0) {
                    itemsBodyEl.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No line items found.</td></tr>';
                } else {
                    items.forEach(item => {
                        const row = document.createElement('tr');
                        const qty = parseFloat(item.quantity || 0);
                        const unitPrice = parseFloat(item.unit_price || 0);
                        const amount = parseFloat(item.amount || 0);
                        const isEditable = (po.status || '').toUpperCase() === 'DRAFT';
                        row.innerHTML = `
                            <td>${escapeHtml(item.description || '')}</td>
                            <td>
                                <select class="form-select form-select-sm w-auto po-item-code-select" data-po-item-id="${item.po_item_id || ''}" data-original-value="${item.item_code || ''}" ${isEditable ? '' : 'disabled'}>
                                    ${buildItemOptionsHTML(item.item_code || '')}
                                </select>
                            </td>
                            <td class="text-center">${isNaN(qty) ? '0.00' : qty.toFixed(2)}</td>
                            <td class="text-end">$${isNaN(unitPrice) ? '0.00' : unitPrice.toFixed(2)}</td>
                            <td class="text-end">$${isNaN(amount) ? '0.00' : amount.toFixed(2)}</td>
                        `;
                        itemsBodyEl.appendChild(row);
                    });
                }
                refreshItemCodeSelects();

                document.getElementById('subtotal').textContent = `$${parseFloat(po.subtotal).toFixed(2)}`;
                document.getElementById('gstAmount').textContent = `$${parseFloat(po.gst_amount).toFixed(2)}`;
                document.getElementById('totalAmount').textContent = `$${parseFloat(po.total_amount).toFixed(2)}`;

                const actionBar = document.getElementById('action-bar');
                if (po.status === 'DRAFT') {
                    actionBar.innerHTML = `<button class="btn btn-primary" onclick="sendToXero()">Send to Xero</button>`;
                } else {
                    actionBar.innerHTML = `<div class="alert alert-success">This Purchase Order has already been sent to Xero. (Xero PO Number: ${po.po_number})</div>`;
                }
            }

            window.sendToXero = function() {
                Swal.fire({
                    title: 'Send to Xero?',
                    text: "This will create this Purchase Order in your connected Xero account.",
                    icon: 'info',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, send it!',
                    showLoaderOnConfirm: true,
                    preConfirm: () => {
                        const formData = new FormData();
                        formData.append('action', 'send_po_to_xero');
                        formData.append('po_id', poId);
                        return fetch('../../operations/po_operations.php', { method: 'POST', body: formData })
                            .then(res => {
                                if (!res.ok) {
                                    // If we get a server error, try to parse the JSON for a message
                                    return res.json().then(errorData => {
                                        throw new Error(errorData.message || `Server error: ${res.statusText}`);
                                    });
                                }
                                return res.json();
                            })
                            .then(data => {
                                if (!data.success) throw new Error(data.message);
                                return data;
                            })
                            .catch(error => Swal.showValidationMessage(`Request failed: ${error}`));
                    },
                    allowOutsideClick: () => !Swal.isLoading()
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire('Success!', result.value.message, 'success').then(() => location.reload());
                    }
                });
            }

            itemsBodyEl.addEventListener('change', async (event) => {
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
                return new Date(dateString).toLocaleDateString('en-AU', options);
            }

            fetchAndRenderDetails();
        });
    </script>
<?php include '../components/footer.php'; ?>
