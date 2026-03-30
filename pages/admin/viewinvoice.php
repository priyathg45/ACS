<?php include 'header.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <div class="page-body">
        <div class="container-xl">
            <div class="card card-lg">
                <div class="card-body" id="invoice-card-body">
                    <div class="row">
                        <div class="col-6">
                            <h1>Invoice <span id="invoiceNumber" class="placeholder col-4"></span></h1>
                            <p class="h2">To: <span id="clientName" class="placeholder col-6"></span></p>
                        </div>
                        <div class="col-6 text-end">
                            <p class="h3">Date: <span id="invoiceDate" class="placeholder col-3"></span></p>
                            <p class="h3">Due: <span id="dueDate" class="placeholder col-3"></span></p>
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
                                <th class="text-center" style="width: 1%">Hrs/Qty</th>
                                <th class="text-end" style="width: 1%">Unit Price</th>
                                <th class="text-end" style="width: 1%">Amount</th>
                            </tr>
                            </thead>
                            <tbody id="invoiceItemsTableBody"><tr><td colspan="4" class="text-center">Loading items...</td></tr></tbody>
                            <tfoot>
                            <tr><td colspan="3" class="strong text-end">Subtotal</td><td class="text-end" id="subtotal">$0.00</td></tr>
                            <tr><td colspan="3" class="strong text-end">GST (10%)</td><td class="text-end" id="gstAmount">$0.00</td></tr>
                            <tr><td colspan="3" class="font-weight-bold text-uppercase text-end h3">Total</td><td class="font-weight-bold text-end h3" id="totalAmount">$0.00</td></tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const invoiceId = urlParams.get('id');
            const cardBody = document.getElementById('invoice-card-body');

            function fetchAndRenderDetails() {
                if (!invoiceId) {
                    cardBody.innerHTML = '<div class="alert alert-danger">Error: Invoice ID not found in URL.</div>';
                    return;
                }

                fetch(`../../operations/invoice_operations.php?action=get_invoice_details&id=${invoiceId}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            // FIX: Changed data.details to data.invoice
                            renderDetails(data.invoice);
                        } else {
                            cardBody.innerHTML = `<div class="alert alert-danger">Error: ${data.message}</div>`;
                        }
                    })
                    .catch(err => {
                        console.error('Fetch error:', err.message);
                        cardBody.innerHTML = `<div class="alert alert-danger">An error occurred while fetching data.</div>`;
                    });
            }

            function renderDetails(invoice) {
                document.querySelectorAll('.placeholder').forEach(el => el.classList.remove('placeholder'));

                document.getElementById('invoiceNumber').textContent = `#${invoice.invoice_number}`;
                document.getElementById('clientName').textContent = invoice.client_name;
                document.getElementById('invoiceDate').textContent = formatDate(invoice.invoice_date);
                document.getElementById('dueDate').textContent = formatDate(invoice.due_date);

                const itemsBody = document.getElementById('invoiceItemsTableBody');
                itemsBody.innerHTML = '';
                invoice.items.forEach(item => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                <td>${item.description}</td>
                <td class="text-center">${parseFloat(item.quantity).toFixed(2)}</td>
                <td class="text-end">$${parseFloat(item.unit_price).toFixed(2)}</td>
                <td class="text-end">$${parseFloat(item.amount).toFixed(2)}</td>
            `;
                    itemsBody.appendChild(row);
                });

                document.getElementById('subtotal').textContent = `$${parseFloat(invoice.subtotal).toFixed(2)}`;
                document.getElementById('gstAmount').textContent = `$${parseFloat(invoice.gst_amount).toFixed(2)}`;
                document.getElementById('totalAmount').textContent = `$${parseFloat(invoice.total_amount).toFixed(2)}`;

                const actionBar = document.getElementById('action-bar');
                if (invoice.status === 'DRAFT') {
                    actionBar.innerHTML = `<button class="btn btn-primary" onclick="sendToXero()">Send Invoice to Xero</button>`;
                } else {
                    actionBar.innerHTML = `<div class="alert alert-success">This invoice has been sent to Xero. (Xero Invoice #: ${invoice.invoice_number})</div>`;
                }
            }

            window.sendToXero = function() {
                Swal.fire({
                    title: 'Send to Xero?',
                    text: "This will create this invoice in your connected Xero account.",
                    icon: 'info',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, send it!',
                    showLoaderOnConfirm: true,
                    preConfirm: () => {
                        const formData = new FormData();
                        formData.append('action', 'send_invoice_to_xero');
                        formData.append('invoice_id', invoiceId);
                        return fetch('../../operations/invoice_operations.php', { method: 'POST', body: formData })
                            .then(res => res.json())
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

            function formatDate(dateString) {
                if (!dateString) return 'N/A';
                return new Date(dateString).toLocaleDateString('en-AU', { dateStyle: 'long' });
            }

            fetchAndRenderDetails();
        });
    </script>
<?php include '../components/footer.php'; ?>