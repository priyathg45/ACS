<?php include_once('header.php'); ?>

    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Master Job Sheet Report</title>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
        <style>
            .table-responsive {
                margin-bottom: 0;
            }
            .card-sm .table {
                margin-bottom: 0;
            }
            .table th, .table td {
                vertical-align: middle;
                white-space: nowrap;
            }
            .status-badge {
                font-size: 0.75rem;
                padding: .25em .5em;
            }
            .datagrid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 1rem;
            }
            .datagrid-item {
                display: flex;
                flex-direction: column;
                overflow: hidden;
            }
            .datagrid-title {
                font-weight: 600;
                color: #6c757d;
                margin-bottom: 0.25rem;
            }
            .datagrid-content {
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: normal;
            }
            .assigned-users-list {
                display: flex;
                flex-direction: column;
                gap: var(--tblr-spacer-xs);
                padding: 0;
                margin: 0;
                list-style: none;
            }
            .assigned-user-item {
                font-size: var(--tblr-font-size-sm);
                color: var(--tblr-body-color);
                padding: var(--tblr-spacer-xs) var(--tblr-spacer-sm);
                border-radius: var(--tblr-border-radius);
                background-color: var(--tblr-bg-muted);
                transition: background-color 0.2s ease, color 0.2s ease;
            }
            .assigned-user-item:hover {
                background-color: var(--tblr-bg-muted-hover);
            }
            .card-body.p-0 > .card.mx-3 {
                margin-left: var(--tblr-card-spacer-x) !important;
                margin-right: var(--tblr-card-spacer-x) !important;
            }
            /* Financial Summary Styles */
            .financial-card {
                border: 1px solid var(--tblr-border-color);
                border-radius: var(--tblr-border-radius);
                padding: 0.5rem;
                background-color: var(--tblr-card-bg);
                transition: transform 0.2s, box-shadow 0.2s;
            }
            .financial-card:hover {
                transform: translateY(-3px);
                box-shadow: var(--tblr-box-shadow-lg);;
            }
            .financial-card .icon {
                width: 20px;
                height: 20px;
                margin-right: var(--tblr-spacer-xs);
                vertical-align: middle;
                color: var(--tblr-muted);
            }
            .financial-title {
                font-size: 0.75rem;
                font-weight: 500;
                color: var(--tblr-muted);
                margin-bottom: 0.15rem;
                display: flex;
                align-items: center;
            }
            .financial-value {
                font-size: 0.9rem;
                font-weight: var(--tblr-font-weight-bold);
                color: var(--tblr-body-color);
            }
            .financial-value.positive {
                color: #28a745;
            }
            .financial-value.negative {
                color: #dc3545;
            }
            .highlight-card {
                background-color: var(--tblr-card-bg);
                border: 1.5px solid #007bff;
                position: relative;
            }
            .highlight-card::before {
                content: 'Key Metric';
                position: absolute;
                top: -8px;
                left: 8px;
                background-color: #007bff;
                color: #fff;
                padding: 1px 6px;
                font-size: 0.65rem;
                border-radius: 3px;
            }
            .progress-bar-container {
                margin-top: 0.4rem;
            }
            .progress-bar {
                height: 6px;
                background-color: #e9ecef;
                border-radius: 3px;
                overflow: hidden;
            }
            .progress-bar-fill {
                height: 100%;
                transition: width 0.3s ease-in-out;
            }
            .progress-bar-fill.income { background-color: #28a745; }
            .progress-bar-fill.cost { background-color: #dc3545; }
            /* Updated layout styles */
            .card-row {
                display: flex;
                flex-wrap: wrap;
                gap: 1rem;
                align-items: flex-start;
            }
            .card-column {
                flex: 1;
                min-width: 0;
                max-width: calc(50% - 0.5rem);
            }
            @media (max-width: 992px) {
                .card-column {
                    max-width: 100%;
                }
            }
            /* Cost Breakdown Table Styles */
            .cost-breakdown-table th, .cost-breakdown-table td {
                white-space: nowrap;
            }
            .cost-breakdown-table .net-profit-calc {
                font-size: 0.85rem;
                color: #6c757d;
                display: block;
            }

            .text-success {
                color: #28a745 !important;
            }
            .text-danger {
                color: #dc3545 !important;
            }

            #costBreakdownTable tr.summary-row td {
                background-color: rgb(252, 218, 222) !important;
                color: #212529 !important;
            }


            #costBreakdownTable.table-hover tr.summary-row:hover td {
                background-color: rgb(252, 218, 222) !important;
                color: #212529 !important;
            }


            #costBreakdownTable tr.summary-row td:last-child {
                background-color: #d4edda !important;
                color: #212529 !important;
            }


            #costBreakdownTable.table-hover tr.summary-row:hover td:last-child {
                background-color: #d4edda !important;
                color: #212529 !important;
            }


            #costBreakdownTable tr.summary-row td .net-profit-calc {
                color: #343a40 !important;
            }

            /* Tab Styles */
            .nav-tabs {
                border-bottom: 2px solid var(--tblr-border-color);
                background-color: var(--tblr-card-bg);
                padding: 1px;
                margin-bottom: var(--tblr-spacer);
            }

            .nav-tabs .nav-item {
                margin-bottom: -2px;
            }

            .nav-tabs .nav-link {
                color: var(--tblr-muted);
                font-weight: 500;
                padding: 0.75rem 1.5rem;
                border: 1px solid transparent;
                border-bottom: none;
                border-top-left-radius: 4px;
                border-top-right-radius: 4px;
                transition: all 0.2s ease-in-out;
                text-transform: capitalize;
                background-color: transparent;
            }

            .nav-tabs .nav-link:hover {
                color: var(--tblr-dark);
                background-color: var(--tblr-light);
                border-color: var(--tblr-border-color);
            }

            .nav-tabs .nav-link.active {
                color: var(--tblr-primary);
                background-color: var(--tblr-card-bg);
                border-color: var(--tblr-border-color) var(--tblr-border-color) var(--tblr-primary);
                border-bottom: 2px solid var(--tblr-primary);
                box-shadow: none;
            }

            .nav-tabs .nav-link.disabled {
                color: var(--tblr-muted);
                opacity: 0.5;
                cursor: not-allowed;
            }

            [data-bs-theme="dark"] .nav-tabs {
                border-bottom-color: var(--tblr-border-color-dark);
                background-color: var(--tblr-dark);
            }

            [data-bs-theme="dark"] .nav-tabs .nav-link {
                color: var(--tblr-gray-300);
            }

            [data-bs-theme="dark"] .nav-tabs .nav-link:hover {
                color: #fff;
                background-color: var(--tblr-gray-700);
                border-color: var(--tblr-border-color-dark);
            }

            [data-bs-theme="dark"] .nav-tabs .nav-link.active {
                color: var(--tblr-primary);
                background-color: var(--tblr-dark);
                border-color: var(--tblr-border-color-dark) var(--tblr-border-color-dark) var(--tblr-primary);
                border-bottom: 2px solid var(--tblr-primary);
            }


            .tab-content > .tab-pane {
                display: none;
            }

            .tab-content > .active {
                display: block;
            }

            #timesheetTable tfoot {
                display: none;
            }
            .subcard-container {
                display: flex;
                flex-wrap: wrap;
                gap: 0.75rem;
            }
            .subcard {
                flex: 1;
                min-width: 200px;
                border: 1px solid var(--tblr-border-color);
                border-radius: var(--tblr-border-radius);
                padding: 0.5rem;
                background-color: var(--tblr-card-bg);
                transition: box-shadow 0.2s ease;
            }
            .subcard:hover {
                box-shadow: var(--tblr-box-shadow-sm);
            }
            .subcard-title {
                font-size: 0.85rem;
                font-weight: 600;
                color: var(--tblr-primary);
                margin-bottom: 0.5rem;
                border-bottom: 1px solid var(--tblr-border-color);
                padding-bottom: 0.25rem;
            }
            .datagrid {
                display: grid;
                grid-template-columns: 1fr;
                gap: 0.5rem;
                margin-bottom: 0;
            }
            .datagrid-item {
                display: flex;
                flex-direction: column;
                overflow: hidden;
            }
            .datagrid-title {
                font-size: 0.75rem;
                font-weight: 500;
                color: var(--tblr-muted);
                margin-bottom: 0.2rem;
            }
            .datagrid-content {
                font-size: 0.85rem;
                color: var(--tblr-body-color);
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: normal;
            }
            .assigned-users-list {
                padding: 0;
                margin: 0;
                list-style: none;
            }
            .assigned-user-item {
                font-size: 0.8rem;
                padding: 0.25rem 0.5rem;
                border-radius: var(--tblr-border-radius-sm);
                background-color: var(--tblr-bg-muted);
                margin-bottom: 0.25rem;
            }
            .assigned-user-item:hover {
                background-color: var(--tblr-bg-muted-hover);
            }
            @media (max-width: 768px) {
                .subcard-container {
                    flex-direction: column;
                }
                .subcard {
                    min-width: 100%;
                }
            }

            /* Invoice Modal Styles */
            .invoice-modal-body .custom-dropdown {
                max-width: 300px;
                width: 100%;
            }
            .invoice-modal-body #masterJob-invoice-preview-section {
                margin-top: 20px;
                padding: 15px;
                background-color: #f8f9fa;
                border: 1px solid #dee2e6;
                border-radius: 4px;
            }
            .invoice-modal-body #masterJob-invoice-preview-section .card {
                border: 1px solid #dee2e6;
            }
            .invoice-modal-body #masterJob-invoice-preview-section .table {
                margin-bottom: 0;
            }
            .invoice-modal-body #masterJob-invoice-preview-section .table th,
            .invoice-modal-body #masterJob-invoice-preview-section .table td {
                vertical-align: middle;
            }
            .invoice-modal-body #masterJob-invoice-preview-section .text-right {
                text-align: right;
            }
            .invoice-modal-body #masterJob-invoice-preview-section input.form-control {
                width: 100%;
                box-sizing: border-box;
            }
            .action-buttons {
                display: flex;
                gap: 5px;
            }
            .btn[disabled] {
                cursor: not-allowed !important;
                opacity: 0.65;
            }

            .card-row-custom {
                display: flex;
                flex-wrap: wrap;
                margin-left: -12px;
                margin-right: -12px;
            }
            .card-column-custom {
                flex: 1 1 0;
                padding-left: 12px;
                padding-right: 12px;
                min-width: 320px;
            }
            .card-column-custom.left {
                flex: 0 0 35%; /* Adjust width as needed */
            }
            .card-column-custom.right {
                flex: 0 0 65%; /* Adjust width as needed */
            }
            .table-scrollable {
                max-height: 500px; /* Adjust as needed */
                overflow-y: auto;
            }
            #headerFinancialSummary .financial-value {
                font-size: 1.25rem;
            }
        </style>
    </head>
    <body>
    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Master Job Sheet Report</h3>
                    <div class="d-flex align-items-center gap-2">
                        <label for="jobSelect" class="form-label mb-0">Select Job</label>
                        <select id="jobSelect" class="form-select" style="width: auto; min-width: 200px;">
                            <option value="">Loading jobs...</option>
                        </select>
                    </div>
                    <div id="headerFinancialSummary" class="d-flex justify-content-center flex-grow-1" style="display: none;">
                        <div class="row g-2 align-items-center">
                            <div class="col-auto">
                                <div class="financial-card highlight-card">
                                    <div class="d-flex align-items-center">
                                        <div class="financial-title mb-0 me-2">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-sum" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                                <path d="M18 16v2a1 1 0 0 1 -1 1h-11l6 -7l-6 -7h11a1 1 0 0 1 1 1v2"/>
                                            </svg>
                                            Overall Total Costs:
                                        </div>
                                        <div class="financial-value" id="headerOverallTotalCosts"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-auto">
                                <div class="financial-card highlight-card">
                                    <div class="d-flex align-items-center">
                                        <div class="financial-title mb-0 me-2">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-piggy-bank" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                                <path d="M19 5h-2v-1a1 1 0 0 0 -1 -1h-1a1 1 0 0 0 -1 1v2h-3a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h7a2 2 0 0 1 2 -2v-3"/>
                                                <path d="M14.8 10.8a2 2 0 0 0 -2.8 -2.8"/>
                                                <path d="M18 5a2 2 0 0 0 -2 -2h-1a2 2 0 0 0 -2 2v1"/>
                                                <path d="M10 15h.01"/>
                                                <path d="M18 10h.01"/>
                                            </svg>
                                            Net Profit:
                                        </div>
                                        <div class="financial-value" id="headerNetProfit"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="btn-list">
                        <a href="#" class="btn btn-primary d-none d-sm-inline-block" onclick="exportJobSummaryReport()">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                <path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2"/>
                                <path d="M7 11l5 5l5 -5"/>
                                <path d="M12 4l0 12"/>
                            </svg>
                            Export Report
                        </a>
                        <a href="#" class="btn btn-primary d-sm-none btn-icon" onclick="exportJobSummaryReport()" aria-label="Export Report">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                <path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2"/>
                                <path d="M7 11l5 5l5 -5"/>
                                <path d="M12 4l0 12"/>
                            </svg>
                        </a>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="card card-sm mb-4 mt-4 mx-3" id="financialSummaryCard"  style="display: none;">
                        <div class="card-body">
                            <!-- All Financial Cards in a single row container -->
                            <div class="row g-2">
                                <div class="col-lg-2 col-md-4 col-sm-6">
                                    <div class="financial-card">
                                        <div class="financial-title">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-cash" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                                <path d="M7 9m0 2a2 2 0 0 1 2 -2h10a2 2 0 0 1 2 2v6a2 2 0 0 1 -2 2h-10a2 2 0 0 1 -2 -2z"/>
                                                <path d="M14 14m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0"/>
                                                <path d="M17 9v-2a2 2 0 0 0 -2 -2h-10a2 2 0 0 0 0 4h12a1 1 0 0 1 1 1v3m0 4v3a1 1 0 0 1 -1 1h-12a2 2 0 0 1 -2 -2v-12"/>
                                            </svg>
                                            Total Income (Invoices Ex.GST)
                                        </div>
                                        <div class="financial-value" id="totalIncome"></div>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-4 col-sm-6">
                                    <div class="financial-card">
                                        <div class="financial-title">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-wallet" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                                <path d="M17 8v-3a1 1 0 0 0 -1 -1h-10a2 2 0 0 0 0 4h12a1 1 0 0 1 1 1v3m0 4v3a1 1 0 0 1 -1 1h-12a2 2 0 0 1 -2 -2v-12"/>
                                                <path d="M20 12v4h-4a2 2 0 0 1 0 -4h4"/>
                                            </svg>
                                            Total Labor Cost
                                        </div>
                                        <div class="financial-value" id="totalLaborCost"></div>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-4 col-sm-6">
                                    <div class="financial-card">
                                        <div class="financial-title">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-car" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                                <path d="M7 17m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0"/>
                                                <path d="M17 17m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0"/>
                                                <path d="M5 17h-2v-6l2 -5h9l4 5h1a2 2 0 0 1 2 2v4h-2m-4 0h-6m-6 -6h15m-6 0v-5"/>
                                            </svg>
                                            Total Travel Cost
                                        </div>
                                        <div class="financial-value" id="totalTimesheetTravelCost"></div>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-4 col-sm-6">
                                    <div class="financial-card">
                                        <div class="financial-title">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-parking" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                                <path d="M3 5h2a1 1 0 0 1 1 1v12a1 1 0 0 1 -1 1h-2a1 1 0 0 1 -1 -1v-12a1 1 0 0 1 1 -1z"/>
                                                <path d="M9 9h2a1 1 0 0 1 1 1v4a1 1 0 0 1 -1 1h-2a1 1 0 0 1 -1 -1v-4a1 1 0 0 1 1 -1z"/>
                                                <path d="M15 7h2a1 1 0 0 1 1 1v8a1 1 0 0 1 -1 1h-2a1 1 0 0 1 -1 -1v-8a1 1 0 0 1 1 -1z"/>
                                            </svg>
                                            Total Parking Cost
                                        </div>
                                        <div class="financial-value" id="totalTimesheetParkingCost"></div>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-4 col-sm-6">
                                    <div class="financial-card">
                                        <div class="financial-title">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-receipt" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                                <path d="M5 21v-16a2 2 0 0 1 2 -2h10a2 2 0 0 1 2 2v16l-3 -2l-2 2l-2 -2l-2 2l-3 2m-4 -14h6m-6 4h6m-2 4h2"/>
                                            </svg>
                                            Total Other Expenses
                                        </div>
                                        <div class="financial-value" id="totalTimesheetOtherExpenses"></div>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-4 col-sm-6">
                                    <div class="financial-card">
                                        <div class="financial-title">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-receipt" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                                <path d="M5 21v-16a2 2 0 0 1 2 -2h10a2 2 0 0 1 2 2v16l-3 -2l-2 2l-2 -2l-2 2l-3 2m-4 -14h6m-6 4h6m-2 4h2"/>
                                            </svg>
                                            Total Job Expenses
                                        </div>
                                        <div class="financial-value" id="totalDirectJobExpenses"></div>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-4 col-sm-6">
                                    <div class="financial-card">
                                        <div class="financial-title">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-clock" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                                <path d="M3 12a9 9 0 1 0 18 0 9 9 0 0 0 -18 0"/>
                                                <path d="M12 7v5l3 3"/>
                                            </svg>
                                            Total Regular Hours
                                        </div>
                                        <div class="financial-value" id="totalRegularHours"></div>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-4 col-sm-6">
                                    <div class="financial-card">
                                        <div class="financial-title">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-clock" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                <path stroke="none" d="M0 0h24v0H0z" fill="none"/>
                                                <path d="M3 12a9 9 0 1 0 18 0 9 9 0 0 0 -18 0"/>
                                                <path d="M12 7v5l3 3"/>
                                            </svg>
                                            Total 1.5x OT Hours
                                        </div>
                                        <div class="financial-value" id="totalOt1_5_Hours"></div>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-4 col-sm-6">
                                    <div class="financial-card">
                                        <div class="financial-title">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-clock" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                <path stroke="none" d="M0 0h24v0H0z" fill="none"/>
                                                <path d="M3 12a9 9 0 1 0 18 0 9 9 0 0 0 -18 0"/>
                                                <path d="M12 7v5l3 3"/>
                                            </svg>
                                            Total 2.0x OT Hours
                                        </div>
                                        <div class="financial-value" id="totalOt2_0_Hours"></div>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-4 col-sm-6">
                                    <div class="financial-card">
                                        <div class="financial-title">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-tools-kitchen-2" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                <path stroke="none" d="M0 0h24v0H0z" fill="none"/>
                                                <path d="M19 3v12h-13v-12h13m-13 8h13m-11 4v6h4v-6m-4 -11v-1a1 1 0 0 1 1 -1h2a1 1 0 0 1 1 1v1m-10 11v6h4v-6" />
                                            </svg>
                                            Total Meal Allowance
                                        </div>
                                        <div class="financial-value" id="totalTimesheetMealAllowance"></div>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-4 col-sm-6">
                                    <div class="financial-card">
                                        <div class="financial-title">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-building" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                <path stroke="none" d="M0 0h24v0H0z" fill="none"/>
                                                <path d="M3 21l18 0"/>
                                                <path d="M9 8l1 0"/>
                                                <path d="M9 12l1 0"/>
                                                <path d="M9 16l1 0"/>
                                                <path d="M14 8l1 0"/>
                                                <path d="M14 12l1 0"/>
                                                <path d="M14 16l1 0"/>
                                                <path d="M5 21v-16a2 2 0 0 1 2 -2h10a2 2 0 0 1 2 2v16"/>
                                            </svg>
                                            Total Site Allowance 1
                                        </div>
                                        <div class="financial-value" id="totalTimesheetSiteAllowance1"></div>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-4 col-sm-6">
                                    <div class="financial-card">
                                        <div class="financial-title">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-sun" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                <path stroke="none" d="M0 0h24v0H0z" fill="none"/>
                                                <circle cx="12" cy="12" r="4" />
                                                <path d="M3 12h1m8 -9v1m8 8h1m-9 8v1m-6.4 -15.4l.7 .7m12.1 -.7l-.7 .7m0 11.4l.7 .7m-12.1 -.7l-.7 .7" />
                                            </svg>
                                            Total Shift Allowance 30%
                                        </div>
                                        <div class="financial-value" id="totalTimesheetShiftAllowance30"></div>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-4 col-sm-6">
                                    <div class="financial-card">
                                        <div class="financial-title">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-moon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                <path stroke="none" d="M0 0h24v0H0z" fill="none"/>
                                                <path d="M12 3c.132 0 .263 0 .393 0a7.5 7.5 0 0 0 7.92 12.446a9 9 0 1 1 -8.313 -12.454z" />
                                            </svg>
                                            Total Shift Allowance 100%
                                        </div>
                                        <div class="financial-value" id="totalTimesheetShiftAllowance100"></div>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-4 col-sm-6">
                                    <div class="financial-card">
                                        <div class="financial-title">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-clock" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                <path stroke="none" d="M0 0h24v0H0z" fill="none"/>
                                                <path d="M3 12a9 9 0 1 0 18 0 9 9 0 0 0 -18 0"/>
                                                <path d="M12 7v5l3 3"/>
                                            </svg>
                                            Total Travel Hours
                                        </div>
                                        <div class="financial-value" id="totalTravelHours"></div>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-4 col-sm-6">
                                    <div class="financial-card">
                                        <div class="financial-title">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-clock" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                <path stroke="none" d="M0 0h24v0H0z" fill="none"/>
                                                <path d="M3 12a9 9 0 1 0 18 0 9 9 0 0 0 -18 0"/>
                                                <path d="M12 7v5l3 3"/>
                                            </svg>
                                            Total Left Hours
                                        </div>
                                        <div class="financial-value" id="expectedJobHours"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-row-custom">
                        <!-- Left Column -->
                        <div class="card-column-custom left">
                            <div class="card card-sm mb-4 mt-4" id="jobDetailsCard" style="display: none;">
                                <div class="card-body p-2">
                                    <div class="subcard">
                                        <h5 class="subcard-title">Identification</h5>
                                        <div class="datagrid" style="grid-template-columns: repeat(2, 1fr);">
                                            <div class="datagrid-item">
                                                <div class="datagrid-title">Job ID</div>
                                                <div class="datagrid-content" id="reportJobID"></div>
                                            </div>
                                            <div class="datagrid-item">
                                                <div class="datagrid-title">Project ID</div>
                                                <div class="datagrid-content" id="reportProjectID"></div>
                                            </div>
                                            <div class="datagrid-item">
                                                <div class="datagrid-title">Status</div>
                                                <div class="datagrid-content" id="reportJobStatus"></div>
                                            </div>
                                            <div class="datagrid-item">
                                                <div class="datagrid-title">Title</div>
                                                <div class="datagrid-content" id="reportJobTitle"></div>
                                            </div>
                                            <div class="datagrid-item" style="grid-column: 1 / -1;">
                                                <div class="datagrid-title">Description</div>
                                                <div class="datagrid-content" id="reportJobDescription"></div>
                                            </div>
                                            <div class="datagrid-item" style="grid-column: 1 / -1;">
                                                <div class="datagrid-title">Address</div>
                                                <div class="datagrid-content" id="reportJobAddress"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column -->
                        <div class="card-column-custom right">
                            <div class="card card-sm mb-4" id="jobExpensesReportCard" style="display: none;">
                                <div class="card-header">
                                    <h4 class="card-title">Job Expenses</h4>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped table-hover" id="jobExpensesReportTable">
                                        <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Description</th>
                                            <th>Type</th>
                                            <th class="text-end">Total Amount</th>
                                            <th>Status</th>
                                        </tr>
                                        </thead>
                                        <tbody id="jobExpensesReportBody">
                                        <tr><td colspan="5" class="text-center text-muted py-4">Select a job to view expenses</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <!-- Tabbed Section Container -->
                            <div id="reportTabsContainer" style="display: none;">
                                <div class="mt-4">
                                    <ul class="nav nav-tabs" id="reportTabs" role="tablist">
                                        <li class="nav-item" role="presentation">
                                            <a class="nav-link active" id="costBreakdownTab" data-bs-toggle="tab" href="#costBreakdownPane" role="tab" aria-controls="costBreakdownPane" aria-selected="true">Cost Breakdown</a>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <a class="nav-link" id="workerCostingsTab" data-bs-toggle="tab" href="#workerCostingsPane" role="tab" aria-controls="workerCostingsPane" aria-selected="false">Worker Costings</a>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <a class="nav-link" id="payRunsTab" data-bs-toggle="tab" href="#payRunsPane" role="tab" aria-controls="payRunsPane" aria-selected="false">Pay Runs</a>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <a class="nav-link" id="assignmentTab" data-bs-toggle="tab" href="#assignmentPane" role="tab" aria-controls="assignmentPane" aria-selected="false">Assignments</a>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <a class="nav-link" id="invoicesTab" data-bs-toggle="tab" href="#invoicesPane" role="tab" aria-controls="invoicesPane" aria-selected="false">Invoices</a>
                                        </li>
                                    </ul>
                                    <div class="tab-content" id="reportTabContent">
                                        <div class="tab-pane fade show active" id="costBreakdownPane" role="tabpanel" aria-labelledby="costBreakdownTab">
                                            <div class="card card-sm mb-4 mt-0" id="costBreakdownCard" style="display: block;">
                                                <div class="card-header">
                                                    <h4 class="card-title">Cost Breakdown</h4>
                                                </div>
                                                <div class="table-responsive table-scrollable">
                                                    <table class="table table-bordered table-hover cost-breakdown-table" id="costBreakdownTable">
                                                        <thead>
                                                        <tr>
                                                            <th>User</th>
                                                            <th>Role</th>
                                                            <th>Labor Cost Calculation</th>
                                                            <th class="text-end">Labor Cost</th>
                                                            <th>Travel Cost Calculation</th>
                                                            <th class="text-end">Travel Cost</th>
                                                            <th class="text-end">Parking Cost</th>
                                                            <th class="text-end">Meal Allowance</th>
                                                            <th class="text-end">Site Allowance 1</th>
                                                            <th class="text-end">Shift Allowance 30%</th>
                                                            <th class="text-end">Shift Allowance 100%</th>
                                                            <th class="text-end">Other Reimb. Exp.</th>
                                                            <th class="text-end">Total Worker Cost</th>
                                                            <th class="text-end">Invoices</th>
                                                            <th class="text-end">Net Profit</th>
                                                        </tr>
                                                        </thead>
                                                        <tbody id="costBreakdownBody">
                                                        <tr><td colspan="15" class="text-center text-muted py-4">Select a job to view cost breakdown</td></tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="workerCostingsPane" role="tabpanel" aria-labelledby="workerCostingsTab">
                                            <div class="card card-sm mb-4 mt-0" id="workerCostingsCard" style="display: block;">
                                                <div class="card-header">
                                                    <h4 class="card-title">Worker Costings</h4>
                                                </div>
                                                <div class="table-responsive table-scrollable">
                                                    <table class="table table-bordered table-striped table-hover">
                                                        <thead>
                                                        <tr>
                                                            <th>User</th>
                                                            <th>Role</th>
                                                            <th>Reg Hours</th>
                                                            <th>Reg Hours Payrate</th>
                                                            <th>OT 1.5x Hours</th>
                                                            <th>OT 1.5x Hours Payrate</th>
                                                            <th>OT 2.0x Hours</th>
                                                            <th>OT 2.0x Hours Payrate</th>
                                                            <th>Shift All. 30% Hours</th>
                                                            <th>Shift All. 30% Payrate</th>
                                                            <th>Shift All. 100% Hours</th>
                                                            <th>Shift All. 100% Payrate</th>
                                                            <th class="text-end">Labor Cost</th>
                                                            <th>Travel Hours</th>
                                                            <th>Travel Rate</th>
                                                            <th class="text-end">Travel Cost</th>
                                                            <th class="text-end">Parking Cost</th>
                                                            <th class="text-end">Meal Allowance</th>
                                                            <th class="text-end">Site Allowance 1</th>
                                                            <th class="text-end">Other Reimb. Exp.</th>
                                                            <th>Timesheet Status</th>
                                                        </tr>
                                                        </thead>
                                                        <tbody id="workerCostingsBody">
                                                        <tr><td colspan="21" class="text-center text-muted py-4">Select a job to view worker costings</td></tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="payRunsPane" role="tabpanel" aria-labelledby="payRunsTab">
                                            <div class="card card-sm mb-4 mt-0" id="payRunsCard" style="display: block;">
                                                <div class="card-header">
                                                    <h4 class="card-title">Pay Runs</h4>
                                                </div>
                                                <div class="table-responsive table-scrollable">
                                                    <table class="table table-bordered table-striped table-hover">
                                                        <thead>
                                                        <tr>
                                                            <th>Pay Run ID</th>
                                                            <th>Period Start</th>
                                                            <th>Period End</th>
                                                            <th>Payment Date</th>
                                                            <th>Status</th>
                                                            <th class="text-end">Gross Amount</th>
                                                        </tr>
                                                        </thead>
                                                        <tbody id="payRunsBody">
                                                        <tr><td colspan="6" class="text-center text-muted py-4">Select a job to view pay runs</td></tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="assignmentPane" role="tabpanel" aria-labelledby="assignmentTab">
                                            <div class="card card-sm mb-4 mt-0" id="assignmentCard" style="display: block;">
                                                <div class="card-header">
                                                    <h4 class="card-title">Assignments</h4>
                                                </div>
                                                <div class="table-responsive table-scrollable">
                                                    <table class="table table-bordered table-striped table-hover">
                                                        <thead id="assignmentHead">
                                                        <tr>
                                                            <th>Date</th>
                                                            <th colspan="100" class="text-center text-muted">Select a job to view assignments</th>
                                                        </tr>
                                                        </thead>
                                                        <tbody id="assignmentBody">
                                                        <tr><td colspan="100" class="text-center text-muted py-4">Select a job to view assignments</td></tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="invoicesPane" role="tabpanel" aria-labelledby="invoicesTab">
                                            <div class="card card-sm mb-4 mt-0" id="invoicesCard" style="display: block;">
                                                <div class="card-header d-flex justify-content-between align-items-center">
                                                    <h4 class="card-title">Invoices</h4>
                                                    <button id="newInvoiceBtn" class="btn btn-primary d-none" onclick="openMasterJobInvoiceModal()">
                                                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                                            <path stroke="none" d="M0 0h24v0H0z" fill="none"/>
                                                            <path d="M12 5l0 14" />
                                                            <path d="M5 12l14 0" />
                                                        </svg>
                                                        New Invoice
                                                    </button>
                                                </div>
                                                <div class="table-responsive table-scrollable">
                                                    <table class="table table-bordered table-striped table-hover">
                                                        <thead>
                                                        <tr>
                                                            <th>Invoice Number</th>
                                                            <th>Client Company</th>
                                                            <th>Invoice Date</th>
                                                            <th>Due Date</th>
                                                            <th class="text-end">Ex.GST Amount</th>
                                                            <th class="text-end">GST Amount</th>
                                                            <th class="text-end">Total Amount</th>
                                                            <th>Status</th>
                                                            <th>Actions</th>
                                                        </tr>
                                                        </thead>
                                                        <tbody id="invoicesBody">
                                                        <tr><td colspan="9" class="text-center text-muted py-4">Select a job to view invoices</td></tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- Invoice Modal -->
    <div class="modal modal-blur fade" id="masterJobInvoiceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="masterJobInvoiceModalTitle">New Invoice</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body invoice-modal-body">
                    <div id="masterJobClientSelectionGroup" class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label">Select Client to Invoice</label>
                            <select id="masterJobModalClientSelector" class="form-select custom-dropdown" aria-label="Select client to invoice" disabled hidden="">
                                <option value="">Choose a client...</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-4" id="masterJobGenerateButtonContainer">
                        <button id="masterJobModalGenerateInvoiceBtn" class="btn btn-primary" disabled>Generate Draft Invoice</button>
                    </div>

                    <div id="masterJob-invoice-preview-section" style="display: none;">
                        <h4>Invoice Preview</h4>
                        <div id="masterJob-invoice-content" class="card">
                            <div class="card-header">
                                <h5 class="card-title">Invoice Details</h5>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <strong>Client:</strong> <input type="text" id="masterJob-preview-client-name" class="form-control" readonly>
                                        <input type="hidden" id="masterJob-preview-client-id">
                                    </div>
                                    <div class="col-md-6 text-right">
                                        <strong>Invoice Number:</strong> <input type="text" id="masterJob-preview-invoice-number" class="form-control">
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <strong>Invoice Date:</strong> <input type="date" id="masterJob-preview-invoice-date" class="form-control">
                                    </div>
                                    <div class="col-md-6 text-right">
                                        <strong>Due Date:</strong> <input type="date" id="masterJob-preview-due-date" class="form-control">
                                    </div>
                                </div>
                                <!-- New row: Reference before Status -->
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <strong>Reference:</strong> <input type="text" id="masterJob-preview-reference" class="form-control" placeholder="Optional reference">
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Status:</strong> <span id="masterJob-preview-status">DRAFT</span>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6"></div>
                                    <div class="col-md-6 text-right">
                                        <strong>Invoice ID:</strong> <span id="masterJob-preview-invoice-id">N/A</span>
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
                                    <tbody id="masterJob-preview-line-items"></tbody>
                                    <tfoot>
                                    <tr>
                                        <td colspan="4" class="text-right"><strong>Subtotal</strong></td>
                                        <td class="text-right" id="masterJob-preview-subtotal"></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td colspan="4" class="text-right"><strong>GST (10%)</strong></td>
                                        <td class="text-right" id="masterJob-preview-gst"></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td colspan="4" class="text-right"><strong>Total</strong></td>
                                        <td class="text-right" id="masterJob-preview-total"></td>
                                        <td></td>
                                    </tr>
                                    </tfoot>
                                </table>
                                <button id="masterJobAddLineItemBtn" class="btn btn-outline-success">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v0H0z" fill="none"/><path d="M12 5l0 14" /><path d="M5 12l14 0" /></svg>
                                    Add Line Item
                                </button>
                                <div id="masterJob-preview-message" class="alert mt-3" style="display: none;"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn me-auto" data-bs-dismiss="modal">Cancel</button>
                    <button id="masterJobSaveInvoiceBtn" class="btn btn-success" style="display:none;">Save Invoice</button>
                    <button id="masterJobSendToXeroBtn" class="btn btn-info ms-2" style="display:none;">Send to Xero</button>
                </div>
            </div>
        </div>
    </div>

    </body>
    </html>

    <script>
        let xeroInvoiceItems = [];

        // Helper function to get badge class based on status
        function getStatusBadgeClass(status) {
            switch (status?.toUpperCase()) {
                case 'COMPLETED':
                case 'PAID':
                case 'APPROVED':
                case 'SENT_TO_XERO':
                    return 'bg-success-lt';
                case 'PENDING':
                case 'DRAFT':
                case 'GENERATED':
                    return 'bg-warning-lt';
                case 'REJECTED':
                case 'CANCELLED':
                case 'OVERDUE':
                case 'ERROR':
                    return 'bg-danger-lt';
                default:
                    return 'bg-secondary-lt';
            }
        }

        // Helper function for HTML escaping for display
        function htmlspecialchars(str) {
            if (typeof str !== 'string') return str;
            var map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return str.replace(/[&<>"']/g, function(m) { return map[m]; });
        }

        function formatCurrency(amount) {
            const n = parseFloat(amount || 0);
            return '$' + (isFinite(n) ? n.toFixed(2) : '0.00');
        }
        function formatCurrencySigned(amount) {
            const n = parseFloat(amount || 0);
            if (!isFinite(n)) return '$0.00';
            const sign = n < 0 ? '-' : '';
            return `${sign}$${Math.abs(n).toFixed(2)}`;
        }

        // Date input formatter used by the invoice modal on this page
        function formatDateForInput(dateStr) {
            if (!dateStr) return '';
            try {
                const d = new Date(dateStr + 'T00:00:00');
                return d.toISOString().slice(0, 10);
            } catch (e) {
                console.error('Invalid date string for input:', dateStr, e);
                return '';
            }
        }

        // Date display formatter - formats dates as DD/MM/YYYY
        function formatDateForDisplay(dateStr) {
            if (!dateStr || dateStr === 'N/A') return 'N/A';
            try {
                const d = new Date(dateStr + 'T00:00:00');
                if (isNaN(d.getTime())) return 'N/A';
                return d.toLocaleDateString('en-AU', {
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric'
                });
            } catch (e) {
                console.error('Invalid date string for display:', dateStr, e);
                return 'N/A';
            }
        }

        // New helpers to split, deduplicate, and render assigned users like viewjob.php (no duplicates)
        function splitAssignedUsersList(str) {
            if (typeof str !== 'string' || !str.trim()) return [];
            const parts = [];
            let buf = '';
            let depth = 0;
            for (let i = 0; i < str.length; i++) {
                const ch = str[i];
                if (ch === '(') depth++;
                if (ch === ')') depth = Math.max(0, depth - 1);
                if (ch === ',' && depth === 0) {
                    if (buf.trim()) parts.push(buf.trim());
                    buf = '';
                    continue;
                }
                buf += ch;
            }
            if (buf.trim()) parts.push(buf.trim());
            return parts;
        }

        function extractNameAndRole(entry) {
            const match = entry.match(/^(.+?)\s*\(([^,)\r\n]+)(?:,[^)]*)?\)\s*$/);
            if (match) {
                return { name: match[1].trim(), role: match[2].trim() };
            }
            return { name: entry.trim(), role: '' };
        }

        function buildAssignedUsersHTML(assignedStr) {
            const empty = '<div class="text-secondary">No employees assigned</div>';
            if (!assignedStr || assignedStr === 'Unassigned') return empty;
            const entries = splitAssignedUsersList(assignedStr);
            if (!entries.length) return empty;

            const seen = new Set();
            const items = [];
            for (const entry of entries) {
                const { name, role } = extractNameAndRole(entry);
                if (!name) continue;
                const key = `${name.toLowerCase()}|${(role || '').toLowerCase()}`;
                if (seen.has(key)) continue;
                seen.add(key);
                items.push(`<li class="assigned-user-item">${htmlspecialchars(name)}${role ? ` (${htmlspecialchars(role)})` : ''}</li>`);
            }
            if (!items.length) return empty;
            return '<ul class="assigned-users-list">' + items.join('') + '</ul>';
        }

        function displayError(title, text) {
            Swal.fire({
                icon: 'error',
                title: title,
                text: text
            });
        }

        function computeJobExpensesTotals(expenses = []) {
            return expenses.reduce((acc, exp) => {
                const sign = exp.credit_or_debit === 'credit' ? -1 : 1;
                const excl = sign * (parseFloat(exp.amount) || 0);
                const gst = excl * 0.10;
                const total = excl + gst;
                acc.excl += excl;
                acc.gst += gst;
                acc.total += total;
                return acc;
            }, { excl: 0, gst: 0, total: 0 });
        }

        async function loadJobs() {
            try {
                const response = await fetch('../../operations/report_operations.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'action=get_jobs_list'
                });
                const data = await response.json();
                const jobSelect = document.getElementById('jobSelect');
                jobSelect.innerHTML = '<option value="">Select a job...</option>';

                if (data.success && data.data && data.data.length > 0) {
                    data.data.forEach(job => {
                        const option = document.createElement('option');
                        option.value = job.jobID;
                        option.textContent = job.title;
                        jobSelect.appendChild(option);
                    });
                } else {
                    console.warn('No jobs found or error fetching jobs:', data.message);
                    jobSelect.innerHTML += '<option value="">No jobs available</option>';
                    Swal.fire({
                        icon: 'info',
                        title: 'No Jobs',
                        text: data.message || 'No jobs could be loaded. Please check the backend.',
                    });
                }
            } catch (error) {
                console.error('Error loading jobs:', error);
                document.getElementById('jobSelect').innerHTML = '<option value="">Error loading jobs</option>';
                Swal.fire({
                    icon: 'error',
                    title: 'Network Error',
                    text: 'An error occurred while loading the list of jobs. Please try again.',
                });
            }
        }

        async function loadMasterJobData(jobID) {
            const jobDetailsCard = document.getElementById('jobDetailsCard');
            const jobExpensesReportCard = document.getElementById('jobExpensesReportCard');
            const workerCostingsCard = document.getElementById('workerCostingsCard');
            const costBreakdownCard = document.getElementById('costBreakdownCard');
            const financialSummaryCard = document.getElementById('financialSummaryCard');
            const reportTabsContainer = document.getElementById('reportTabsContainer');
            const payRunsCard = document.getElementById('payRunsCard');
            const invoicesCard = document.getElementById('invoicesCard');
            document.getElementById('newInvoiceBtn').classList.remove('d-none');

            const payRunsBody = document.getElementById('payRunsBody');
            const invoicesBody = document.getElementById('invoicesBody');
            const jobExpensesReportBody = document.getElementById('jobExpensesReportBody');
            const workerCostingsBody = document.getElementById('workerCostingsBody');
            const costBreakdownBody = document.getElementById('costBreakdownBody');

            jobDetailsCard.style.display = 'block';
            jobExpensesReportCard.style.display = 'block';
            workerCostingsCard.style.display = 'block';
            costBreakdownCard.style.display = 'block';
            financialSummaryCard.style.display = 'block';
            reportTabsContainer.style.display = 'block';
            payRunsCard.style.display = 'block';
            invoicesCard.style.display = 'block';

            document.getElementById('reportJobID').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('reportProjectID').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('reportJobStatus').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('reportJobTitle').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('reportJobDescription').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('reportJobAddress').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';

            jobExpensesReportBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2" role="status"></div> Loading expenses...</td></tr>';
            workerCostingsBody.innerHTML = '<tr><td colspan="21" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2" role="status"></div> Loading worker costings...</td></tr>';
            costBreakdownBody.innerHTML = '<tr><td colspan="15" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2" role="status"></div> Loading cost breakdown...</td></tr>';
            payRunsBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2" role="status"></div> Loading pay runs...</td></tr>';
            invoicesBody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Select a job to view invoices...</td></tr>';

            const assignmentHead = document.getElementById('assignmentHead');
            const assignmentBody = document.getElementById('assignmentBody');
            if (assignmentHead) {
                assignmentHead.innerHTML = '<tr><th>Date</th><th colspan="100" class="text-center text-muted">Loading...</th></tr>';
            }
            if (assignmentBody) {
                assignmentBody.innerHTML = '<tr><td colspan="100" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2" role="status"></div> Loading assignments...</td></tr>';
            }

            document.getElementById('totalIncome').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalLaborCost').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalTimesheetTravelCost').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalTimesheetParkingCost').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalTimesheetOtherExpenses').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalTimesheetMealAllowance').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalTimesheetSiteAllowance1').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalTimesheetShiftAllowance30').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalTimesheetShiftAllowance100').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalRegularHours').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalOt1_5_Hours').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalOt2_0_Hours').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalTravelHours').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalDirectJobExpenses').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('headerOverallTotalCosts').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('headerNetProfit').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';

            if (!jobID) {
                jobDetailsCard.style.display = 'none';
                jobExpensesReportCard.style.display = 'none';
                workerCostingsCard.style.display = 'none';
                costBreakdownCard.style.display = 'none';
                financialSummaryCard.style.display = 'none';
                payRunsCard.style.display = 'none';
                invoicesCard.style.display = 'none';
                reportTabsContainer.style.display = 'none';

                jobExpensesReportBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Select a job to view expenses</td></tr>';
                workerCostingsBody.innerHTML = '<tr><td colspan="21" class="text-center text-muted py-4">Select a job to view worker costings</td></tr>';
                costBreakdownBody.innerHTML = '<tr><td colspan="15" class="text-center text-muted py-4">Select a job to view cost breakdown</td></tr>';
                payRunsBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Select a job to view pay runs</td></tr>';
                const assignmentHeadReset = document.getElementById('assignmentHead');
                const assignmentBodyReset = document.getElementById('assignmentBody');
                if (assignmentHeadReset) {
                    assignmentHeadReset.innerHTML = '<tr><th>Date</th><th colspan="100" class="text-center text-muted">Select a job to view assignments</th></tr>';
                }
                if (assignmentBodyReset) {
                    assignmentBodyReset.innerHTML = '<tr><td colspan="100" class="text-center text-muted py-4">Select a job to view assignments</td></tr>';
                }
                invoicesBody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Select a job to view invoices</td></tr>';
                return;
            }

            try {
                const response = await fetch('../../operations/report_operations.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=get_master_job_data&job_id=${jobID}`
                });
                const data = await response.json();

                console.log('Backend response:', data);

                if (data.success && data.data && data.data.job_details) {
                    const jobData = data.data;

                    const job = jobData.job_details;
                    document.getElementById('reportJobID').innerHTML = `<span class="badge bg-primary-lt">JOB-000${job.jobID}</span>`;
                    document.getElementById('reportProjectID').innerHTML = `<a href="jobs.php?projectID=${job.projectID}" class="badge bg-secondary-lt">${job.projectID}</a>`;
                    document.getElementById('reportJobStatus').innerHTML = `<span class="badge ${getStatusBadgeClass(job.jobStatus)}">${job.jobStatus}</span>`;
                    document.getElementById('reportJobTitle').innerText = job.title || 'N/A';
                    document.getElementById('reportJobDescription').innerText = job.description || 'No description provided.';
                    document.getElementById('reportJobAddress').innerText = job.address || 'N/A';

                    try {
                        const clientIdFromJob = job.client_company_id ?? job.client_companyID ?? job.clientID ?? job.companyID ?? job.customer_id ?? null;
                        const clientNameFromJob = job.client_name ?? job.company_name ?? job.customer_name ?? job.client ?? job.customer ?? null;
                        currentSelectedJobClient = clientIdFromJob ? { id: String(clientIdFromJob), name: String(clientNameFromJob || 'Client') } : null;
                    } catch (e) {
                        console.warn('Could not derive client from job details:', e);
                        currentSelectedJobClient = null;
                    }

                    try {
                        const assignmentResponse = await fetch('../../operations/job_operations.php?action=getAssignmentData&jobID=' + jobID);
                        const assignmentData = await assignmentResponse.json();

                        const assignmentHead = document.getElementById('assignmentHead');
                        const assignmentBody = document.getElementById('assignmentBody');

                        if (assignmentData.success && assignmentData.assignmentData) {
                            const data = assignmentData.assignmentData;
                            const dates = data.dates || [];
                            const employees = data.employees || [];
                            const pivotData = data.data || {};

                            if (dates.length > 0 && employees.length > 0) {
                                let headerHtml = '<tr><th>Date</th>';
                                employees.forEach(employeeName => {
                                    headerHtml += `<th>${htmlspecialchars(employeeName)}</th>`;
                                });
                                headerHtml += '</tr>';
                                assignmentHead.innerHTML = headerHtml;

                                assignmentBody.innerHTML = '';
                                dates.forEach(date => {
                                    const tr = document.createElement('tr');
                                    const dateObj = new Date(date + 'T00:00:00');
                                    const formattedDate = dateObj.toLocaleDateString('en-AU', {
                                        day: '2-digit',
                                        month: '2-digit',
                                        year: 'numeric'
                                    });

                                    let rowHtml = `<td><strong>${formattedDate}</strong></td>`;
                                    employees.forEach(employeeName => {
                                        const hoursData = pivotData[employeeName] && pivotData[employeeName][date];
                                        let displayText = '';
                                        if (hoursData) {
                                            const regular = parseFloat(hoursData.regular || 0);
                                            const ot15 = parseFloat(hoursData.overtime_1_5 || 0);
                                            const ot20 = parseFloat(hoursData.overtime_2_0 || 0);
                                            const travel = parseFloat(hoursData.travel_time || 0);
                                            displayText = `(${regular}+${ot15}+${ot20}+${travel})`;
                                        }
                                        rowHtml += `<td class="text-center">${displayText}</td>`;
                                    });
                                    tr.innerHTML = rowHtml;
                                    assignmentBody.appendChild(tr);
                                });
                            } else {
                                assignmentHead.innerHTML = '<tr><th>Date</th><th colspan="100" class="text-center text-muted">No data available</th></tr>';
                                assignmentBody.innerHTML = '<tr><td colspan="100" class="text-center text-muted py-4">No assignments found for this job.</td></tr>';
                            }
                        } else {
                            assignmentHead.innerHTML = '<tr><th>Date</th><th colspan="100" class="text-center text-muted">No data available</th></tr>';
                            assignmentBody.innerHTML = '<tr><td colspan="100" class="text-center text-muted py-4">No assignments found for this job.</td></tr>';
                        }
                    } catch (error) {
                        console.error('Error loading assignment data:', error);
                        const assignmentHead = document.getElementById('assignmentHead');
                        const assignmentBody = document.getElementById('assignmentBody');
                        if (assignmentHead) {
                            assignmentHead.innerHTML = '<tr><th>Date</th><th colspan="100" class="text-center text-danger">Error</th></tr>';
                        }
                        if (assignmentBody) {
                            assignmentBody.innerHTML = '<tr><td colspan="100" class="text-center text-danger py-4">Error loading assignments.</td></tr>';
                        }
                    }

                    jobExpensesReportBody.innerHTML = '';
                    const jobExpenseTotals = computeJobExpensesTotals(jobData.job_expenses || []);
                    if (jobData.job_expenses && jobData.job_expenses.length > 0) {
                        jobData.job_expenses.forEach(expense => {
                            const sign = expense.credit_or_debit === 'credit' ? -1 : 1;
                            const exclAmount = sign * (parseFloat(expense.amount || 0));
                            // const gstAmount = exclAmount * 0.1; // Removed per user request
                            const totalAmount = exclAmount; // Only display excluded amount
                            const typeLabel = expense.credit_or_debit === 'credit' ? 'Credit' : 'Debit';
                            const typeClass = expense.credit_or_debit === 'credit' ? 'bg-success-lt' : 'bg-blue-lt';

                            const tr = document.createElement('tr');
                            tr.innerHTML = `
                                <td>${formatDateForDisplay(expense.expense_date)}</td>
                                <td>${htmlspecialchars(expense.description) || 'N/A'}</td>
                                <td><span class="badge ${typeClass}">${typeLabel}</span></td>
                                <td class="text-end">${formatCurrencySigned(totalAmount)}</td>
                                <td>
                                    <span class="badge status-badge ${getStatusBadgeClass(expense.linked_invoice_item_id ? 'INVOICED' : 'UNINVOICED')}">
                                        ${expense.linked_invoice_item_id ? 'Invoiced' : 'Uninvoiced'}
                                    </span>
                                </td>
                            `;
                            jobExpensesReportBody.appendChild(tr);
                        });
                    } else {
                        jobExpensesReportBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">No expenses found for this job.</td></tr>';
                    }

                    workerCostingsBody.innerHTML = '';
                    let totalRegularHours = 0;
                    let totalOt1_5_Hours = 0;
                    let totalOt2_0_Hours = 0;
                    let totalTravelHours = 0;

                    if (jobData.worker_costings && jobData.worker_costings.length > 0) {
                        jobData.worker_costings.forEach(worker => {
                            const tr = document.createElement('tr');
                            tr.innerHTML = `
                            <td>${htmlspecialchars(worker.name) || 'N/A'}</td>
                            <td>${htmlspecialchars(worker.role) || 'N/A'}</td>
                            <td>${parseFloat(worker.regular_hours || 0).toFixed(2)}</td>
                            <td>$${parseFloat(worker.base_rate || 0).toFixed(2)}</td>
                            <td>${parseFloat(worker.overtime_1_5_hours || 0).toFixed(2)}</td>
                            <td>$${parseFloat(worker.ot1_5_rate || 0).toFixed(2)}</td>
                            <td>${parseFloat(worker.overtime_2_0_hours || 0).toFixed(2)}</td>
                            <td>$${parseFloat(worker.ot2_0_rate || 0).toFixed(2)}</td>
                            <td>${parseFloat(worker.shift_allowance_30_hours || 0).toFixed(2)}</td>
                            <td>$${parseFloat(worker.shift_allowance_30_rate || 0).toFixed(2)}</td>
                            <td>${parseFloat(worker.shift_allowance_100_hours || 0).toFixed(2)}</td>
                            <td>$${parseFloat(worker.shift_allowance_100_rate || 0).toFixed(2)}</td>
                            <td class="text-end">$${parseFloat(worker.calculated_labor_cost || 0).toFixed(2)}</td>
                            <td>${parseFloat(worker.travel_time_hours || 0).toFixed(2)}</td>
                            <td>$${parseFloat(worker.travel_rate || 0).toFixed(2)}</td>
                            <td class="text-end">$${parseFloat(worker.calculated_travel_cost || 0).toFixed(2)}</td>
                            <td class="text-end">$${parseFloat(worker.parking_cost || 0).toFixed(2)}</td>
                            <td class="text-end">$${parseFloat(worker.meal_allowance || 0).toFixed(2)}</td>
                            <td class="text-end">$${parseFloat(worker.site_allowance_1 || 0).toFixed(2)}</td>
                            <td class="text-end">$${parseFloat(worker.other_reimbursable_expenses || 0).toFixed(2)}</td>
                            <td><span class="badge status-badge ${getStatusBadgeClass(worker.timesheet_status)}">${worker.timesheet_status || 'N/A'}</span></td>
                        `;
                            workerCostingsBody.appendChild(tr);

                            totalRegularHours += parseFloat(worker.regular_hours || 0);
                            totalOt1_5_Hours += parseFloat(worker.overtime_1_5_hours || 0);
                            totalOt2_0_Hours += parseFloat(worker.overtime_2_0_hours || 0);
                            totalTravelHours += parseFloat(worker.travel_time_hours || 0);
                        });
                    } else {
                        workerCostingsBody.innerHTML = '<tr><td colspan="21" class="text-center text-muted py-4">No worker costings found for this job.</td></tr>';
                    }


                    costBreakdownBody.innerHTML = '';
                    let totalLaborCost = 0;
                    let totalTravelCost = 0;
                    let totalParkingCost = 0;
                    let totalMealAllowance = 0;
                    let totalSiteAllowance1 = 0;
                    let totalShiftAllowance30 = 0;
                    let totalShiftAllowance100 = 0;
                    let totalOtherExpenses = 0;

                    if (jobData.worker_costings && jobData.worker_costings.length > 0) {
                        jobData.worker_costings.forEach(worker => {
                            const laborCostCalc = `(${(parseFloat(worker.regular_hours || 0)).toFixed(2)} × $${(parseFloat(worker.base_rate || 0)).toFixed(2)}) + (${(parseFloat(worker.overtime_1_5_hours || 0)).toFixed(2)} × $${(parseFloat(worker.ot1_5_rate || 0)).toFixed(2)}) + (${(parseFloat(worker.overtime_2_0_hours || 0)).toFixed(2)} × $${(parseFloat(worker.ot2_0_rate || 0)).toFixed(2)})`;
                            const travelCostCalc = `${(parseFloat(worker.travel_time_hours || 0)).toFixed(2)} × $${(parseFloat(worker.travel_rate || 0)).toFixed(2)}`;
                            const shiftAllowance30Cost = parseFloat(worker.shift_allowance_30_cost || 0);
                            const shiftAllowance100Cost = parseFloat(worker.shift_allowance_100_cost || 0);

                            const totalWorkerCost = parseFloat(worker.calculated_labor_cost || 0) + parseFloat(worker.calculated_travel_cost || 0) + parseFloat(worker.parking_cost || 0) + parseFloat(worker.meal_allowance || 0) + parseFloat(worker.site_allowance_1 || 0) + shiftAllowance30Cost + shiftAllowance100Cost + parseFloat(worker.other_reimbursable_expenses || 0);

                            const tr = document.createElement('tr');
                            tr.innerHTML = `
                            <td>${htmlspecialchars(worker.name) || 'N/A'}</td>
                            <td>${htmlspecialchars(worker.role) || 'N/A'}</td>
                            <td>${laborCostCalc}</td>
                            <td class="text-end">$${parseFloat(worker.calculated_labor_cost || 0).toFixed(2)}</td>
                            <td>${travelCostCalc}</td>
                            <td class="text-end">$${parseFloat(worker.calculated_travel_cost || 0).toFixed(2)}</td>
                            <td class="text-end">$${parseFloat(worker.parking_cost || 0).toFixed(2)}</td>
                            <td class="text-end">$${parseFloat(worker.meal_allowance || 0).toFixed(2)}</td>
                            <td class="text-end">$${parseFloat(worker.site_allowance_1 || 0).toFixed(2)}</td>
                            <td class="text-end">$${shiftAllowance30Cost.toFixed(2)}</td>
                            <td class="text-end">$${shiftAllowance100Cost.toFixed(2)}</td>
                            <td class="text-end">$${parseFloat(worker.other_reimbursable_expenses || 0).toFixed(2)}</td>
                            <td class="text-end">$${totalWorkerCost.toFixed(2)}</td>
                            <td class="text-end"></td>
                            <td class="text-end"></td>
                        `;
                            costBreakdownBody.appendChild(tr);

                            totalLaborCost += parseFloat(worker.calculated_labor_cost || 0);
                            totalTravelCost += parseFloat(worker.calculated_travel_cost || 0);
                            totalParkingCost += parseFloat(worker.parking_cost || 0);
                            totalMealAllowance += parseFloat(worker.meal_allowance || 0);
                            totalSiteAllowance1 += parseFloat(worker.site_allowance_1 || 0);
                            totalShiftAllowance30 += shiftAllowance30Cost;
                            totalShiftAllowance100 += shiftAllowance100Cost;
                            totalOtherExpenses += parseFloat(worker.other_reimbursable_expenses || 0);
                        });

                        const totalIncome = parseFloat(jobData.financial_summary?.total_income || 0);
                        const totalDirectJobExpenses = jobExpenseTotals.excl;
                        const overallTotalCosts = totalLaborCost + totalTravelCost + totalParkingCost + totalMealAllowance + totalSiteAllowance1 + totalShiftAllowance30 + totalShiftAllowance100 + totalOtherExpenses + totalDirectJobExpenses;
                        const netProfit = totalIncome - overallTotalCosts;

                        const summaryTr = document.createElement('tr');
                        summaryTr.className = 'summary-row';
                        summaryTr.innerHTML = `
                        <td colspan="2"><strong>Total</strong></td>
                        <td></td>
                        <td class="text-end"><strong>$${totalLaborCost.toFixed(2)}</strong></td>
                        <td></td>
                        <td class="text-end"><strong>$${totalTravelCost.toFixed(2)}</strong></td>
                        <td class="text-end"><strong>$${totalParkingCost.toFixed(2)}</strong></td>
                        <td class="text-end"><strong>$${totalMealAllowance.toFixed(2)}</strong></td>
                        <td class="text-end"><strong>$${totalSiteAllowance1.toFixed(2)}</strong></td>
                        <td class="text-end"><strong>$${totalShiftAllowance30.toFixed(2)}</strong></td>
                        <td class="text-end"><strong>$${totalShiftAllowance100.toFixed(2)}</strong></td>
                        <td class="text-end"><strong>$${totalOtherExpenses.toFixed(2)}</strong></td>
                        <td class="text-end"><strong>${formatCurrencySigned(totalDirectJobExpenses)}</strong></td>
                        <td class="text-end"><strong>$${totalIncome.toFixed(2)}</strong></td>
                        <td class="text-end"><strong class="${netProfit >= 0 ? 'text-success' : 'text-danger'}">${formatCurrencySigned(netProfit)}</strong><br><span class="net-profit-calc">($${totalIncome.toFixed(2)} - ${formatCurrencySigned(overallTotalCosts)})</span></td>
                    `;
                        costBreakdownBody.appendChild(summaryTr);
                    } else {
                        costBreakdownBody.innerHTML = '<tr><td colspan="15" class="text-center text-muted py-4">No cost breakdown available for this job.</td></tr>';
                    }

                    const summary = jobData.financial_summary || {};
                    const setFinancialValue = (id, value, isHours = false, useSigned = false) => {
                        const element = document.getElementById(id);
                        if (!element) return;
                        if (isHours) {
                            element.innerText = `${parseFloat(value || 0).toFixed(2)} hrs`;
                        } else {
                            element.innerText = useSigned ? formatCurrencySigned(value) : `$${parseFloat(value || 0).toFixed(2)}`;
                        }
                    };

                    const totalIncome = parseFloat(summary.total_income || 0);
                    setFinancialValue('totalIncome', totalIncome);
                    setFinancialValue('totalLaborCost', summary.total_labor_cost);
                    setFinancialValue('totalTimesheetTravelCost', summary.total_timesheet_travel_cost);
                    setFinancialValue('totalTimesheetParkingCost', summary.total_timesheet_parking_cost);
                    setFinancialValue('totalTimesheetOtherExpenses', summary.total_timesheet_other_expenses);
                    setFinancialValue('totalTimesheetMealAllowance', summary.total_timesheet_meal_allowance);
                    setFinancialValue('totalTimesheetSiteAllowance1', summary.total_timesheet_site_allowance_1);
                    setFinancialValue('totalTimesheetShiftAllowance30', summary.total_timesheet_shift_allowance_30);
                    setFinancialValue('totalTimesheetShiftAllowance100', summary.total_timesheet_shift_allowance_100);

                    const totalDirectJobExpenses = jobExpenseTotals.excl;
                    setFinancialValue('totalDirectJobExpenses', totalDirectJobExpenses, false, true);

                    setFinancialValue('totalRegularHours', totalRegularHours, true);
                    setFinancialValue('totalOt1_5_Hours', totalOt1_5_Hours, true);
                    setFinancialValue('totalOt2_0_Hours', totalOt2_0_Hours, true);
                    setFinancialValue('totalTravelHours', totalTravelHours, true);

                    const billingRate = parseFloat(jobData.job_details.billing_rate || 0);
                    const totalInvoiceSubtotals = parseFloat(summary.total_invoice_subtotals || 0);
                    const totalExpectedHours = billingRate > 0 ? (totalInvoiceSubtotals / billingRate) : 0;
                    const totalLeftHours = totalExpectedHours - totalRegularHours;
                    document.getElementById('expectedJobHours').innerText = `${totalLeftHours.toFixed(2)} hrs`;

                    const overallTotalCosts = totalLaborCost + totalTravelCost + totalParkingCost + totalMealAllowance + totalSiteAllowance1 + totalShiftAllowance30 + totalShiftAllowance100 + totalOtherExpenses + totalDirectJobExpenses;
                    const netProfit = totalIncome - overallTotalCosts;

                    const netProfitElement = document.getElementById('headerNetProfit');
                    netProfitElement.innerText = formatCurrencySigned(netProfit);
                    netProfitElement.className = `financial-value ${netProfit >= 0 ? 'positive' : 'negative'}`;
                    document.getElementById('headerOverallTotalCosts').innerText = formatCurrencySigned(overallTotalCosts);

                    payRunsBody.innerHTML = '';
                    if (jobData.pay_runs && jobData.pay_runs.length > 0) {
                        jobData.pay_runs.forEach(payRun => {
                            const tr = document.createElement('tr');
                            tr.style.cursor = 'pointer';
                            tr.addEventListener('click', () => {
                                window.location.href = `./viewpayrun.php?id=${encodeURIComponent(payRun.pay_run_id)}`;
                            });
                            tr.innerHTML = `
                                <td>${payRun.pay_run_id || 'N/A'}</td>
                               <td>${formatDateForDisplay(payRun.period_start_date)}</td>
                                <td>${formatDateForDisplay(payRun.period_end_date)}</td>
                                <td>${formatDateForDisplay(payRun.payment_date)}</td>
                                <td><span class="badge status-badge ${getStatusBadgeClass(payRun.status)}">${payRun.status || 'N/A'}</span></td>
                                <td class="text-end">$${parseFloat(payRun.total_gross_amount || 0).toFixed(2)}</td>
                            `;
                            payRunsBody.appendChild(tr);
                        });
                    } else {
                        payRunsBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No pay runs found for this job.</td></tr>';
                    }

                    invoicesBody.innerHTML = '';
                    if (jobData.invoices && jobData.invoices.length > 0) {
                        jobData.invoices.forEach(invoice => {
                            const tr = document.createElement('tr');
                            tr.style.cursor = 'pointer';
                            tr.addEventListener('click', () => {
                                window.location.href = './invoices.php';
                            });

                            const canEdit = invoice.status === 'DRAFT';
                            const canDelete = invoice.status === 'DRAFT';

                            tr.innerHTML = `
                    <td>${htmlspecialchars(invoice.invoice_number) || 'N/A'}</td>
                    <td>${htmlspecialchars(invoice.company_name) || 'N/A'}</td>
                    <td>${formatDateForDisplay(invoice.invoice_date)}</td>
                    <td>${formatDateForDisplay(invoice.due_date)}</td>
                    <td class="text-end">$${parseFloat(invoice.subtotal || 0).toFixed(2)}</td>
                    <td class="text-end">$${parseFloat(invoice.gst_amount || 0).toFixed(2)}</td>
                    <td class="text-end">$${parseFloat(invoice.total_amount || 0).toFixed(2)}</td>
                    <td><span class="badge status-badge ${getStatusBadgeClass(invoice.status)}">${invoice.status || 'N/A'}</span></td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn btn-primary btn-sm" title="${canEdit ? 'Edit Invoice' : 'Only DRAFT invoices can be edited'}" ${canEdit ? '' : 'disabled'} onclick="event.stopPropagation(); ${canEdit ? `editMasterJobInvoice(${invoice.invoice_id})` : ''};">
                                <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-pencil" width="16" height="16" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v0H0z" fill="none"/><path d="M4 20h4l10.5 -10.5a2.828 2.828 0 1 0 -4 -4l-10.5 10.5v4" /><path d="M13.5 6.5l4 4" /></svg>
                            </button>
                            <button class="btn btn-danger btn-sm ms-1" title="${canDelete ? 'Delete Invoice' : 'Only DRAFT invoices can be deleted'}" ${canDelete ? '' : 'disabled'} onclick="event.stopPropagation(); ${canDelete ? `deleteMasterJobInvoice(${invoice.invoice_id}, '${htmlspecialchars(invoice.invoice_number || 'N/A')}')` : ''}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-trash" width="16" height="16" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                    <path stroke="none" d="M0 0h24v0H0z" fill="none"/>
                                    <path d="M4 7h16" />
                                    <path d="M10 11v6" />
                                    <path d="M14 11v6" />
                                    <path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" />
                                    <path d="M9 7v-3h6v3" />
                                </svg>
                            </button>
                        </div>
                    </td>
                `;
                            invoicesBody.appendChild(tr);
                        });

                        document.getElementById('newInvoiceBtn').classList.remove('d-none');
                    } else {
                        invoicesBody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Select a job to view invoices found for this job.</td></tr>';
                        document.getElementById('newInvoiceBtn').classList.remove('d-none');
                    }


                } else {
                    if (data.data && data.data.job_details) {
                        const job = data.data.job_details;
                        document.getElementById('reportJobID').innerHTML = `<span class="badge bg-primary-lt">JOB-000${job.jobID}</span>`;
                        document.getElementById('reportProjectID').innerHTML = `<a href="jobs.php?projectID=${job.projectID}" class="badge bg-secondary-lt">${job.projectID}</a>`;
                        document.getElementById('reportJobStatus').innerHTML = `<span class="badge ${getStatusBadgeClass(job.jobStatus)}">${job.jobStatus}</span>`;
                        document.getElementById('reportJobTitle').innerText = job.title || 'N/A';
                        document.getElementById('reportJobDescription').innerText = job.description || 'No description provided.';
                        document.getElementById('reportJobAddress').innerText = job.address || 'N/A';

                        jobExpensesReportCard.style.display = 'none';
                        workerCostingsCard.style.display = 'none';
                        costBreakdownCard.style.display = 'none';
                        financialSummaryCard.style.display = 'none';
                        payRunsCard.style.display = 'none';
                        invoicesCard.style.display = 'none';
                        reportTabsContainer.style.display = 'none';

                        jobExpensesReportBody.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-4">Error loading expenses.</td></tr>';
                        workerCostingsBody.innerHTML = '<tr><td colspan="21" class="text-center text-danger py-4">Error loading worker costings.</td></tr>';
                        costBreakdownBody.innerHTML = '<tr><td colspan="15" class="text-center text-danger py-4">Error loading cost breakdown.</td></tr>';
                        payRunsBody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Error loading pay runs.</td></tr>';
                        invoicesBody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Select a job to view invoices.</td></tr>';
                        document.getElementById('newInvoiceBtn').classList.add('d-none');

                        const assignmentBody = document.getElementById('assignmentBody');
                        if (assignmentBody) {
                            assignmentBody.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-4">Error loading assignments.</td></tr>';
                        }
                        Swal.fire({
                            icon: 'warning',
                            title: 'Partial Data Loaded',
                            text: 'Job details loaded, but other data could not be retrieved: ' + (data.message || 'Unknown error'),
                        });
                    } else {
                        jobDetailsCard.style.display = 'none';
                        jobExpensesReportCard.style.display = 'none';
                        workerCostingsCard.style.display = 'none';
                        costBreakdownCard.style.display = 'none';
                        financialSummaryCard.style.display = 'none';
                        payRunsCard.style.display = 'none';
                        invoicesCard.style.display = 'none';
                        reportTabsContainer.style.display = 'none';

                        jobExpensesReportBody.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-4">Error loading expenses.</td></tr>';
                        workerCostingsBody.innerHTML = '<tr><td colspan="21" class="text-center text-danger py-4">Error loading worker costings.</td></tr>';
                        costBreakdownBody.innerHTML = '<tr><td colspan="15" class="text-center text-danger py-4">Error loading cost breakdown.</td></tr>';
                        payRunsBody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Error loading pay runs.</td></tr>';
                        invoicesBody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Select a job to view invoices.</td></tr>';
                        document.getElementById('newInvoiceBtn').classList.add('d-none');

                        const assignmentBodyError = document.getElementById('assignmentBody');
                        if (assignmentBodyError) {
                            assignmentBodyError.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-4">Error loading assignments.</td></tr>';
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Report Error',
                            text: data.message || 'Failed to load job summary data.',
                        });
                    }
                }
            } catch (error) {
                console.error('Error loading master job data:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Network Error',
                    text: 'An error occurred while fetching master job data. Please try again.',
                });
                jobDetailsCard.style.display = 'none';
                jobExpensesReportCard.style.display = 'none';
                workerCostingsCard.style.display = 'none';
                costBreakdownCard.style.display = 'none';
                financialSummaryCard.style.display = 'none';
                reportTabsContainer.style.display = 'none';
                payRunsCard.style.display = 'none';
                invoicesCard.style.display = 'none';

                jobExpensesReportBody.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-4">Network error.</td></tr>';
                workerCostingsBody.innerHTML = '<tr><td colspan="21" class="text-center text-danger py-4">Network error.</td></tr>';
                costBreakdownBody.innerHTML = '<tr><td colspan="15" class="text-center text-danger py-4">Network error.</td></tr>';
                payRunsBody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Network error.</td></tr>';
                invoicesBody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Network error.</td></tr>';
                document.getElementById('newInvoiceBtn').classList.add('d-none');
            }
        }

        function escapeCsvValue(value) {
            if (value === null || value === undefined) return '';
            const str = String(value);
            if (str.includes('"') || str.includes(',') || str.includes('\n') || str.includes('\r')) {
                return `"${str.replace(/"/g, '""')}"`;
            }
            return str;
        }

        function exportJobSummaryReport() {
            const jobSelect = document.getElementById('jobSelect');
            const jobTitle = jobSelect.options[jobSelect.selectedIndex]?.text || 'Job Summary';
            if (!jobSelect.value) {
                Swal.fire({
                    icon: 'warning',
                    title: 'No Job Selected',
                    text: 'Please select a job before attempting to export the report.',
                });
                return;
            }

            let csv = [];
            const headers = (cols) => cols.map(escapeCsvValue).join(',');
            const row = (cols) => cols.map(escapeCsvValue).join(',');

            csv.push(`"${jobTitle} - Job Details"`);
            csv.push(headers(["Job ID", "Project ID", "Status", "Title", "Description", "Address"]));
            csv.push(row([
                document.getElementById('reportJobID').textContent.replace('JOB-000', ''),
                document.getElementById('reportProjectID').textContent,
                document.getElementById('reportJobStatus').textContent,
                document.getElementById('reportJobTitle').textContent,
                document.getElementById('reportJobDescription').textContent,
                document.getElementById('reportJobAddress').textContent
            ]));
            csv.push('');

            csv.push(`"${jobTitle} - Financial Summary"`);
            csv.push(headers(["Total Income (Invoices Ex.GST)", "Total Labor Cost", "Total Travel Cost", "Total Parking Cost", "Total Other Expenses", "Total Meal Allowance", "Total Site Allowance 1", "Total Shift Allowance 30%", "Total Shift Allowance 100%", "Total Job Expenses", "Overall Total Costs", "Net Profit"]));
            csv.push(row([
                document.getElementById('totalIncome').textContent,
                document.getElementById('totalLaborCost').textContent,
                document.getElementById('totalTimesheetTravelCost').textContent,
                document.getElementById('totalTimesheetParkingCost').textContent,
                document.getElementById('totalTimesheetOtherExpenses').textContent,
                document.getElementById('totalTimesheetMealAllowance').textContent,
                document.getElementById('totalTimesheetSiteAllowance1').textContent,
                document.getElementById('totalTimesheetShiftAllowance30').textContent,
                document.getElementById('totalTimesheetShiftAllowance100').textContent,
                document.getElementById('totalDirectJobExpenses').textContent,
                document.getElementById('headerOverallTotalCosts').textContent,
                document.getElementById('headerNetProfit').textContent
            ]));
            csv.push('');

            csv.push(`"${jobTitle} - Job Expenses"`);
            csv.push(headers(["Date", "Description", "Type", "Total Amount", "Status"]));
            const jobExpensesRows = document.getElementById('jobExpensesReportBody').querySelectorAll('tr');
            if (jobExpensesRows.length === 1 && jobExpensesRows[0].textContent.includes('No expenses')) {
                csv.push('"No expenses found for this job."');
            } else {
                jobExpensesRows.forEach(r => {
                    const cells = Array.from(r.cells);
                    if (cells.length >= 5) {
                        csv.push(row([cells[0].textContent, cells[1].textContent, cells[2].textContent, cells[3].textContent, cells[4].textContent]));
                    }
                });
            }
            csv.push('');

            csv.push(`"${jobTitle} - Worker Costings"`);
            csv.push(headers(["User", "Role", "Reg Hours", "Reg Payrate", "OT 1.5x Hours", "OT 1.5x Payrate", "OT 2.0x Hours", "OT 2.0x Payrate", "Shift All. 30% Hours", "Shift All. 30% Payrate", "Shift All. 100% Hours", "Shift All. 100% Payrate", "Labor Cost", "Travel Hours", "Travel Rate", "Travel Cost", "Parking Cost", "Meal Allowance", "Site Allowance 1", "Other Reimb. Exp.", "Timesheet Status"]));
            const workerCostingsRows = document.getElementById('workerCostingsBody').querySelectorAll('tr');
            if (workerCostingsRows.length === 1 && workerCostingsRows[0].textContent.includes('No worker costings')) {
                csv.push('"No worker costings found for this job."');
            } else {
                workerCostingsRows.forEach(r => {
                    const cells = Array.from(r.cells);
                    if (cells.length >= 21) {
                        csv.push(row(cells.map(c => c.textContent.trim())));
                    }
                });
            }
            csv.push('');

            csv.push(`"${jobTitle} - Pay Runs"`);
            csv.push(headers(["Pay Run ID", "Period Start", "Period End", "Payment Date", "Status", "Gross Amount"]));
            const payRunRows = document.getElementById('payRunsBody').querySelectorAll('tr');
            if (payRunRows.length === 1 && payRunRows[0].textContent.includes('No pay runs')) {
                csv.push('"No pay runs found for this job."');
            } else {
                payRunRows.forEach(r => {
                    const cells = Array.from(r.cells);
                    if (cells.length >= 6) {
                        csv.push(row(cells.map(c => c.textContent.trim())));
                    }
                });
            }
            csv.push('');

            csv.push(`"${jobTitle} - Invoices"`);
            csv.push(headers(["Invoice Number", "Client Company", "Invoice Date", "Due Date", "Ex.GST Amount", "GST Amount", "Total Amount", "Status"]));
            const invoiceRows = document.getElementById('invoicesBody').querySelectorAll('tr');
            if (invoiceRows.length === 1 && invoiceRows[0].textContent.includes('No invoices')) {
                csv.push('"No invoices found for this job."');
            } else {
                invoiceRows.forEach(r => {
                    const cells = Array.from(r.cells);
                    if (cells.length >= 8) {
                        csv.push(row([cells[0].textContent, cells[1].textContent, cells[2].textContent, cells[3].textContent, cells[4].textContent, cells[5].textContent, cells[6].textContent, cells[7].textContent]));
                    }
                });
            }
            csv.push('');

            const csvContent = csv.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.setAttribute('href', url);
            link.setAttribute('download', `${jobTitle.replace(/[^a-z0-9]/gi, '_')}_report_${new Date().toISOString().split('T')[0]}.csv`);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
        }

        document.addEventListener('DOMContentLoaded', () => {
            loadJobs();
            loadXeroInvoiceItems();
            document.getElementById('jobSelect').addEventListener('change', (e) => {
                const selectedJobID = e.target.value;
                const headerFinancialSummary = document.getElementById('headerFinancialSummary');

                if (selectedJobID) {
                    headerFinancialSummary.style.display = 'flex';
                    document.getElementById('newInvoiceBtn').classList.remove('d-none');
                    loadMasterJobData(selectedJobID);
                } else {
                    headerFinancialSummary.style.display = 'none';
                    document.getElementById('jobDetailsCard').style.display = 'none';
                    document.getElementById('jobExpensesReportCard').style.display = 'none';
                    document.getElementById('workerCostingsCard').style.display = 'none';
                    document.getElementById('costBreakdownCard').style.display = 'none';
                    document.getElementById('financialSummaryCard').style.display = 'none';
                    document.getElementById('payRunsCard').style.display = 'none';
                    document.getElementById('invoicesCard').style.display = 'none';
                    document.getElementById('newInvoiceBtn').classList.add('d-none');
                    document.getElementById('reportTabsContainer').style.display = 'none';

                    document.getElementById('jobExpensesReportBody').innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Select a job to view expenses</td></tr>';
                    document.getElementById('workerCostingsBody').innerHTML = '<tr><td colspan="21" class="text-center text-muted py-4">Select a job to view worker costings</td></tr>';
                    document.getElementById('costBreakdownBody').innerHTML = '<tr><td colspan="15" class="text-center text-muted py-4">Select a job to view cost breakdown</td></tr>';
                    document.getElementById('payRunsBody').innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Select a job to view pay runs</td></tr>';
                    const assignmentHeadReset2 = document.getElementById('assignmentHead');
                    const assignmentBodyReset2 = document.getElementById('assignmentBody');
                    if (assignmentHeadReset2) {
                        assignmentHeadReset2.innerHTML = '<tr><th>Date</th><th colspan="100" class="text-center text-muted">Select a job to view assignments</th></tr>';
                    }
                    if (assignmentBodyReset2) {
                        assignmentBodyReset2.innerHTML = '<tr><td colspan="100" class="text-center text-muted py-4">Select a job to view assignments</td></tr>';
                    }
                    document.getElementById('invoicesBody').innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Select a job to view invoices</td></tr>';
                    document.getElementById('newInvoiceBtn').classList.add('d-none');
                }
            });
        });

        function getStatusBadgeClass(status) {
            switch (status?.toUpperCase()) {
                case 'APPROVED': return 'bg-success-lt';
                case 'SUBMITTED': return 'bg-info-lt';
                case 'DRAFT': return 'bg-warning-lt';
                case 'REJECTED': return 'bg-danger-lt';
                case 'PROCESSEDFORPAYROLL': return 'bg-purple-lt';
                case 'PROCESSED_LOCALLY': return 'bg-cyan-lt';
                case 'SENT_TO_XERO': return 'bg-blue-lt';
                case 'COMPLETED': return 'bg-success-lt';
                case 'ERROR': return 'bg-danger-lt';
                case 'ISSUED': return 'bg-indigo-lt';
                case 'PAID': return 'bg-success-lt';
                case 'PENDING': case 'GENERATED': return 'bg-warning-lt';
                case 'CANCELLED': case 'OVERDUE': return 'bg-danger-lt';
                default: return 'bg-secondary-lt';
            }
        }

        let masterJobInvoiceModal;
        let currentMasterJobInvoicePreview = null;
        let currentSelectedJobId = null;
        let currentSelectedJobClient = null;

        async function loadXeroInvoiceItems() {
            try {
                const resp = await fetch('../../operations/settings_operations.php?action=get_xero_invoice_items');
                const data = await resp.json();
                if (data.success && Array.isArray(data.items)) {
                    xeroInvoiceItems = data.items.map(it => ({
                        code: String(it.code || ''),
                        name: String(it.name || ''),
                        notes: String(it.notes || '')
                    })).filter(it => it.code && it.name);
                } else {
                    xeroInvoiceItems = [];
                }
            } catch (e) {
                console.error('Failed to load Xero Invoice Items:', e);
                xeroInvoiceItems = [];
            }
        }

        function buildMasterJobItemsOptionsHTML(selectedCode = '') {
            const selected = (val) => (val === selectedCode ? 'selected' : '');
            let html = '<option value="">Select item...</option>';
            xeroInvoiceItems.forEach(it => {
                html += `<option value="${htmlspecialchars(it.code)}" ${selected(it.code)}>${htmlspecialchars(it.code)}</option>`;
            });
            return html;
        }


        function openMasterJobInvoiceModal() {
            const jobSelect = document.getElementById('jobSelect');
            const selectedJobId = jobSelect?.value;

            if (!selectedJobId) {
                Swal.fire('Error', 'Please select a job first.', 'error');
                return;
            }

            const modalElement = document.getElementById('masterJobInvoiceModal');
            if (!modalElement) {
                Swal.fire('Error', 'Invoice modal not found. Please refresh the page.', 'error');
                return;
            }

            currentSelectedJobId = selectedJobId;

            const clientGroup = document.getElementById('masterJobClientSelectionGroup');
            const generateContainer = document.getElementById('masterJobGenerateButtonContainer');
            if (clientGroup) clientGroup.style.display = '';
            if (generateContainer) generateContainer.style.display = '';

            resetMasterJobInvoiceModal();
            loadClientsForSelectedJob(selectedJobId);

            if (!masterJobInvoiceModal) {
                try {
                    masterJobInvoiceModal = new bootstrap.Modal(modalElement, { backdrop: 'static', keyboard: false });
                } catch (error) {
                    console.error('Error initializing modal:', error);
                    Swal.fire('Error', 'Could not initialize invoice modal. Please refresh the page.', 'error');
                    return;
                }
            }
            masterJobInvoiceModal.show();
        }
        function resetMasterJobInvoiceModal() {
            currentMasterJobInvoicePreview = null;

            const modalTitle = document.getElementById('masterJobInvoiceModalTitle');
            const clientSelector = document.getElementById('masterJobModalClientSelector');
            const generateBtn = document.getElementById('masterJobModalGenerateInvoiceBtn');
            const previewSection = document.getElementById('masterJob-invoice-preview-section');
            const saveBtn = document.getElementById('masterJobSaveInvoiceBtn');
            const sendBtn = document.getElementById('masterJobSendToXeroBtn');
            const clientGroup = document.getElementById('masterJobClientSelectionGroup');
            const generateContainer = document.getElementById('masterJobGenerateButtonContainer');

            if (clientGroup) clientGroup.style.display = '';
            if (generateContainer) generateContainer.style.display = '';
            if (modalTitle) modalTitle.textContent = 'New Invoice';

            if (clientSelector) {
                if (currentSelectedJobClient?.id) {
                    clientSelector.innerHTML = `<option value="">Choose a client...</option><option value="${currentSelectedJobClient.id}" data-name="${htmlspecialchars(currentSelectedJobClient.name)}">${htmlspecialchars(currentSelectedJobClient.name)}</option>`;
                    clientSelector.selectedIndex = 1;
                    if (generateBtn) generateBtn.disabled = false;
                } else {
                    clientSelector.innerHTML = '<option value="">Loading clients...</option>';
                    if (generateBtn) generateBtn.disabled = true;
                }
            } else if (generateBtn) {
                generateBtn.disabled = true;
            }

            if (previewSection) previewSection.style.display = 'none';
            if (saveBtn) saveBtn.style.display = 'none';
            if (sendBtn) sendBtn.style.display = 'none';

            const clearField = (id, value = '') => { const el = document.getElementById(id); if (el) el.value = value; };
            const clearText = (id, text = 'DRAFT') => { const el = document.getElementById(id); if (el) el.textContent = text; };

            clearField('masterJob-preview-client-name');
            clearField('masterJob-preview-client-id');
            clearField('masterJob-preview-invoice-number');
            clearField('masterJob-preview-invoice-date');
            clearField('masterJob-preview-due-date');
            clearField('masterJob-preview-reference');
            clearText('masterJob-preview-status', 'DRAFT');
            clearText('masterJob-preview-invoice-id', 'N/A');

            const lineItems = document.getElementById('masterJob-preview-line-items');
            if (lineItems) lineItems.innerHTML = '';

            const clearCurrency = (id) => { const el = document.getElementById(id); if (el) el.textContent = formatCurrency(0); };
            clearCurrency('masterJob-preview-subtotal');
            clearCurrency('masterJob-preview-gst');
            clearCurrency('masterJob-preview-total');

            const msg = document.getElementById('masterJob-preview-message');
            if (msg) msg.style.display = 'none';
        }

        async function loadClientsForSelectedJob(jobId) {
            const clientSelector = document.getElementById('masterJobModalClientSelector');
            const generateBtn = document.getElementById('masterJobModalGenerateInvoiceBtn');

            try {
                const response = await fetch(`../../operations/report_operations.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=get_job_client&job_id=${encodeURIComponent(jobId)}`
                });
                const data = await response.json();

                let client = data?.client || data?.data?.client || null;
                let clients = Array.isArray(data?.clients) ? data.clients : null;

                if (!client && clients && clients.length === 1) {
                    client = clients[0];
                    clients = null;
                }

                if (!client && !clients && currentSelectedJobClient?.id) {
                    client = { companyID: currentSelectedJobClient.id, name: currentSelectedJobClient.name };
                }

                if (clientSelector) {
                    if (client) {
                        const id = client.companyID || client.company_id || client.id;
                        const name = client.name || client.company_name || 'Client';
                        clientSelector.innerHTML = `<option value="">Choose a client...</option><option value="${id}" data-name="${htmlspecialchars(name)}">${htmlspecialchars(name)}</option>`;
                        clientSelector.selectedIndex = 1;
                        if (generateBtn) generateBtn.disabled = false;
                    } else if (clients && clients.length > 0) {
                        const options = ['<option value="">Choose a client...</option>'].concat(
                            clients.map(c => {
                                const id = c.companyID || c.company_id || c.id;
                                const name = c.name || c.company_name || 'Client';
                                return `<option value="${id}" data-name="${htmlspecialchars(name)}">${htmlspecialchars(name)}</option>`;
                            })
                        );
                        clientSelector.innerHTML = options.join('');
                        if (generateBtn) generateBtn.disabled = true;
                    } else {
                        clientSelector.innerHTML = '<option value="">No client found for this job</option>';
                        if (generateBtn) generateBtn.disabled = true;
                    }
                }
            } catch (error) {
                console.error('Error loading job client:', error);
                if (clientSelector) clientSelector.innerHTML = '<option value="">Error loading clients</option>';
                if (generateBtn) generateBtn.disabled = true;
            }
        }
        function setupMasterJobInvoiceModalEventListeners() {
            const clientSelector = document.getElementById('masterJobModalClientSelector');
            const generateBtn = document.getElementById('masterJobModalGenerateInvoiceBtn');
            const addLineItemBtn = document.getElementById('masterJobAddLineItemBtn');
            const saveBtn = document.getElementById('masterJobSaveInvoiceBtn');
            const sendBtn = document.getElementById('masterJobSendToXeroBtn');
            const previewLineItems = document.getElementById('masterJob-preview-line-items');

            if (!clientSelector || !generateBtn || !addLineItemBtn || !saveBtn || !sendBtn || !previewLineItems) {
                console.warn('Some modal elements are missing, invoice functionality may not work properly');
                return;
            }

            clientSelector.addEventListener('change', () => { generateBtn.disabled = !clientSelector.value; });
            generateBtn.addEventListener('click', generateMasterJobInvoicePreview);
            addLineItemBtn.addEventListener('click', addMasterJobLineItem);
            saveBtn.addEventListener('click', saveMasterJobInvoice);
            sendBtn.addEventListener('click', sendMasterJobInvoiceToXero);
            previewLineItems.addEventListener('input', handleMasterJobLineItemInputChange);
            previewLineItems.addEventListener('change', handleMasterJobItemDropdownChange);
            previewLineItems.addEventListener('click', handleRemoveMasterJobLineItem);

            const invoiceNumberField = document.getElementById('masterJob-preview-invoice-number');
            const invoiceDateField = document.getElementById('masterJob-preview-invoice-date');
            const dueDateField = document.getElementById('masterJob-preview-due-date');
            const referenceField = document.getElementById('masterJob-preview-reference');
            const modal = document.getElementById('masterJobInvoiceModal');

            if (invoiceNumberField) invoiceNumberField.addEventListener('input', function() { if(currentMasterJobInvoicePreview) currentMasterJobInvoicePreview.invoice_number = this.value; });
            if (invoiceDateField) invoiceDateField.addEventListener('change', function() { if(currentMasterJobInvoicePreview) currentMasterJobInvoicePreview.invoice_date = this.value; });
            if (dueDateField) dueDateField.addEventListener('change', function() { if(currentMasterJobInvoicePreview) currentMasterJobInvoicePreview.due_date = this.value; });
            if (referenceField) referenceField.addEventListener('input', function() { if(currentMasterJobInvoicePreview) currentMasterJobInvoicePreview.reference = this.value; });
            if (modal) modal.addEventListener('hidden.bs.modal', resetMasterJobInvoiceModal);
        }

        async function generateMasterJobInvoicePreview() {
            const clientSelector = document.getElementById('masterJobModalClientSelector');
            const clientId = clientSelector.value;
            const clientName = clientSelector.options[clientSelector.selectedIndex].dataset.name;

            if (!clientId || !currentSelectedJobId) {
                Swal.fire('Error', 'Please select a client.', 'error');
                return;
            }

            try {
                const response = await fetch(`../../operations/invoice_operations.php?action=preview_invoice&client_id=${clientId}&job_id=${currentSelectedJobId}`);
                const data = await response.json();

                if (data.success && data.preview) {
                    populateMasterJobInvoicePreview(data.preview);
                } else {
                    const previewMessage = document.getElementById('masterJob-preview-message');
                    previewMessage.textContent = data.message || 'No invoice preview available. A new blank draft invoice will be created.';
                    previewMessage.className = 'alert alert-warning mt-3';
                    previewMessage.style.display = 'block';
                    createNewBlankMasterJobInvoice(clientId, clientName);
                }

                document.getElementById('masterJob-invoice-preview-section').style.display = 'block';
                document.getElementById('masterJobSaveInvoiceBtn').style.display = 'inline-block';
                document.getElementById('masterJobSendToXeroBtn').style.display = 'inline-block';
                document.getElementById('masterJobClientSelectionGroup').style.display = 'none';
                document.getElementById('masterJobGenerateButtonContainer').style.display = 'none';
            } catch (error) {
                console.error('Invoice preview fetch error:', error);
                Swal.fire('Error', 'Error loading invoice preview: ' + error.message, 'error');
            }
        }

        function createNewBlankMasterJobInvoice(clientId, clientName) {
            currentMasterJobInvoicePreview = {
                invoice_id: null, client_company_id: clientId, client_name: clientName,
                invoice_number: 'DRAFT-' + Date.now(), invoice_date: new Date().toISOString().slice(0,10),
                due_date: new Date(new Date().setDate(new Date().getDate() + 30)).toISOString().slice(0,10),
                status: 'DRAFT', reference: '', line_items: [], subtotal: 0, gst_amount: 0, total_amount: 0
            };
            populateMasterJobInvoicePreview(currentMasterJobInvoicePreview);
        }

        function populateMasterJobInvoicePreview(data) {
            currentMasterJobInvoicePreview = { ...data, line_items: (data.line_items || []).map(li => ({ ...li, item_name: li.item_name || '' })) };

            document.getElementById('masterJob-preview-client-name').value = currentMasterJobInvoicePreview.client_name || 'Unknown Client';
            document.getElementById('masterJob-preview-client-id').value = currentMasterJobInvoicePreview.client_company_id || '';
            document.getElementById('masterJob-preview-invoice-number').value = currentMasterJobInvoicePreview.invoice_number || `DRAFT-${Date.now()}`;
            document.getElementById('masterJob-preview-invoice-date').value = formatDateForInput(currentMasterJobInvoicePreview.invoice_date);
            document.getElementById('masterJob-preview-due-date').value = formatDateForInput(currentMasterJobInvoicePreview.due_date);
            document.getElementById('masterJob-preview-reference').value = currentMasterJobInvoicePreview.reference || '';
            document.getElementById('masterJob-preview-status').textContent = (currentMasterJobInvoicePreview.status || 'DRAFT').replace(/_/g, ' ');
            document.getElementById('masterJob-preview-invoice-id').textContent = currentMasterJobInvoicePreview.invoice_id || 'N/A';

            const modalTitle = document.getElementById('masterJobInvoiceModalTitle');
            modalTitle.textContent = currentMasterJobInvoicePreview.invoice_id ? `Editing Invoice #${currentMasterJobInvoicePreview.invoice_number}` : 'New Invoice';

            renderMasterJobLineItems();
            updateMasterJobTotals();

            const isInvoicePaid = currentMasterJobInvoicePreview.status === 'PAID';
            const isInvoiceVoid = currentMasterJobInvoicePreview.status === 'VOID';
            const isInvoiceSentToXero = currentMasterJobInvoicePreview.status === 'SENT_TO_XERO';
            const previewMessage = document.getElementById('masterJob-preview-message');

            if (isInvoicePaid || isInvoiceVoid) {
                previewMessage.textContent = `This invoice is ${currentMasterJobInvoicePreview.status.replace(/_/g, ' ')} and read-only.`;
                previewMessage.className = `alert alert-${isInvoicePaid ? 'success' : 'danger'} mt-3`;
                previewMessage.style.display = 'block';
                document.getElementById('masterJob-invoice-preview-section').querySelectorAll('input, select, button').forEach(input => {
                    input.setAttribute('readonly', true);
                    input.setAttribute('disabled', true);
                });
                document.getElementById('masterJobAddLineItemBtn').disabled = true;
                document.getElementById('masterJobSaveInvoiceBtn').disabled = true;
                document.getElementById('masterJobSendToXeroBtn').disabled = true;
            } else if (isInvoiceSentToXero) {
                previewMessage.textContent = 'This invoice is sent to Xero. Job-related items are read-only. Saving creates a NEW DRAFT.';
                previewMessage.className = 'alert alert-info mt-3';
                previewMessage.style.display = 'block';
                document.getElementById('masterJobSendToXeroBtn').disabled = true;
                document.getElementById('masterJobSendToXeroBtn').textContent = 'Already Sent';
            }
        }

        function renderMasterJobLineItems() {
            const previewLineItems = document.getElementById('masterJob-preview-line-items');
            previewLineItems.innerHTML = '';

            if (!currentMasterJobInvoicePreview || !currentMasterJobInvoicePreview.line_items) return;

            const isReadOnly = ['PAID', 'VOID'].includes(currentMasterJobInvoicePreview.status);
            const isSentToXero = currentMasterJobInvoicePreview.status === 'SENT_TO_XERO';

            currentMasterJobInvoicePreview.line_items.forEach((item, index) => {
                const row = document.createElement('tr');
                row.setAttribute('data-index', index);

                const isItemLocked = isReadOnly || ((item.job_expense_id || item.is_xero_linked) && isSentToXero);
                const readOnlyAttr = isItemLocked ? 'readonly' : '';
                const disabledAttr = isItemLocked ? 'disabled' : '';

                row.innerHTML = `
                    <td>
                        <select class="form-select invoice-item-select" data-index="${index}" data-field="item_name" ${disabledAttr}>
                            ${buildMasterJobItemsOptionsHTML(item.item_name || '')}
                        </select>
                    </td>
                    <td><input type="text" class="form-control" value="${htmlspecialchars(item.description || '')}" data-index="${index}" data-field="description" ${readOnlyAttr}></td>
                    <td class="text-right"><input type="number" class="form-control" value="${parseFloat(item.quantity || 0).toFixed(2)}" data-index="${index}" data-field="quantity" step="0.01" min="0" ${readOnlyAttr}></td>
                    <td class="text-right"><input type="number" class="form-control" value="${parseFloat(item.unit_price || 0).toFixed(2)}" data-index="${index}" data-field="unit_price" step="0.01" min="0" ${readOnlyAttr}></td>
                    <td class="text-right"><input type="number" class="form-control" value="${parseFloat(item.amount || 0).toFixed(2)}" data-index="${index}" data-field="amount" step="0.01" min="0" ${readOnlyAttr}></td>
                    <td><button class="btn btn-danger btn-sm remove-line-item-btn" data-index="${index}" ${disabledAttr}>&times;</button></td>
                    <input type="hidden" value="${item.invoice_item_id || ''}" data-index="${index}" data-field="invoice_item_id">
                `;
                previewLineItems.appendChild(row);
            });
        }

        function updateMasterJobTotals() {
            if (!currentMasterJobInvoicePreview || !currentMasterJobInvoicePreview.line_items) return;
            let subtotal = currentMasterJobInvoicePreview.line_items.reduce((acc, item) => {
                item.amount = (parseFloat(item.quantity) || 0) * (parseFloat(item.unit_price) || 0);
                return acc + item.amount;
            }, 0);
            currentMasterJobInvoicePreview.subtotal = subtotal;
            currentMasterJobInvoicePreview.gst_amount = subtotal * 0.10;
            currentMasterJobInvoicePreview.total_amount = subtotal + currentMasterJobInvoicePreview.gst_amount;

            document.getElementById('masterJob-preview-subtotal').textContent = formatCurrency(currentMasterJobInvoicePreview.subtotal);
            document.getElementById('masterJob-preview-gst').textContent = formatCurrency(currentMasterJobInvoicePreview.gst_amount);
            document.getElementById('masterJob-preview-total').textContent = formatCurrency(currentMasterJobInvoicePreview.total_amount);
        }

        function addMasterJobLineItem() {
            if (!currentMasterJobInvoicePreview) return;
            if (['PAID', 'VOID'].includes(currentMasterJobInvoicePreview.status)) return;
            currentMasterJobInvoicePreview.line_items.push({ item_name: '', description: '', quantity: 1, unit_price: 0, amount: 0, job_id: currentSelectedJobId });
            renderMasterJobLineItems();
            updateMasterJobTotals();
        }

        function handleMasterJobItemDropdownChange(e) {
            const target = e.target;
            if (target && target.classList.contains('invoice-item-select') && target.dataset.field === 'item_name') {
                const index = parseInt(target.dataset.index, 10);
                const item = currentMasterJobInvoicePreview?.line_items?.[index];
                if (!item) return;

                const selectedCode = target.value;
                item.item_name = selectedCode;

                const selectedXeroItem = xeroInvoiceItems.find(xi => xi.code === selectedCode);
                const row = target.closest('tr');
                if (selectedXeroItem && row) {
                    const priceInput = row.querySelector('input[data-field="unit_price"]');
                    if (priceInput && selectedXeroItem.notes) {
                        const price = parseFloat(selectedXeroItem.notes);
                        if (!isNaN(price)) {
                            priceInput.value = price.toFixed(2);
                            item.unit_price = price;
                        }
                    }
                }
                const amountInput = row.querySelector('input[data-field="amount"]');
                item.amount = (parseFloat(item.quantity) || 0) * (parseFloat(item.unit_price) || 0);
                if (amountInput) amountInput.value = item.amount.toFixed(2);

                updateMasterJobTotals();
            }
        }

        function handleMasterJobLineItemInputChange(e) {
            if (!currentMasterJobInvoicePreview) return;
            const target = e.target;
            const index = parseInt(target.dataset.index);
            const field = target.dataset.field;
            const item = currentMasterJobInvoicePreview.line_items[index];

            if (!item || target.readOnly) return;

            item[field] = (field === 'description') ? target.value : parseFloat(target.value) || 0;

            if (field === 'quantity' || field === 'unit_price') {
                item.amount = item.quantity * item.unit_price;
                const row = target.closest('tr');
                if (row) row.querySelector('[data-field="amount"]').value = item.amount.toFixed(2);
            } else if (field === 'amount') {
                if (item.quantity > 0) {
                    item.unit_price = item.amount / item.quantity;
                    const row = target.closest('tr');
                    if (row) row.querySelector('[data-field="unit_price"]').value = item.unit_price.toFixed(2);
                }
            }
            updateMasterJobTotals();
        }

        function handleRemoveMasterJobLineItem(e) {
            const button = e.target.closest('.remove-line-item-btn');
            if (button) {
                if (button.disabled) {
                    Swal.fire('Cannot Remove', 'This line item is linked and cannot be removed.', 'info');
                    return;
                }
                const index = parseInt(button.dataset.index);
                Swal.fire({ title: 'Are you sure?', text: "This cannot be undone!", icon: 'warning', showCancelButton: true, confirmButtonText: 'Yes, remove it!' })
                    .then((result) => { if (result.isConfirmed) { currentMasterJobInvoicePreview.line_items.splice(index, 1); renderMasterJobLineItems(); updateMasterJobTotals(); } });
            }
        }

        async function saveMasterJobInvoice() {
            if (!currentMasterJobInvoicePreview) return;
            if (['PAID', 'VOID'].includes(currentMasterJobInvoicePreview.status)) return;

            const invoiceNumber = document.getElementById('masterJob-preview-invoice-number').value.trim();
            const invoiceDate = document.getElementById('masterJob-preview-invoice-date').value;
            const dueDate = document.getElementById('masterJob-preview-due-date').value;

            if (!invoiceNumber || !invoiceDate || !dueDate) {
                Swal.fire('Validation Error', 'Invoice Number, Invoice Date, and Due Date are required.', 'error');
                return;
            }
            if (!currentMasterJobInvoicePreview.line_items.every(item => item.description.trim())) {
                Swal.fire('Validation Error', 'All line items must have a description.', 'error');
                return;
            }

            const isNewOp = !currentMasterJobInvoicePreview.invoice_id || currentMasterJobInvoicePreview.status === 'SENT_TO_XERO';
            const payload = {
                ...currentMasterJobInvoicePreview,
                invoice_id: isNewOp ? null : currentMasterJobInvoicePreview.invoice_id,
                status: 'DRAFT',
                reference: currentMasterJobInvoicePreview.reference || null,
                line_items: currentMasterJobInvoicePreview.line_items.map(item => ({ ...item, invoice_item_id: isNewOp ? null : item.invoice_item_id }))
            };

            try {
                const formData = new FormData();
                formData.append('action', 'save_invoice');
                formData.append('payload', JSON.stringify(payload));
                const response = await fetch(`../../operations/invoice_operations.php`, { method: 'POST', body: formData });
                const data = await response.json();

                if (data.success) {
                    masterJobInvoiceModal.hide();
                    await loadMasterJobData(currentSelectedJobId);
                    Swal.fire('Success', data.message || 'Invoice saved!', 'success');
                } else {
                    throw new Error(data.message || 'Failed to save.');
                }
            } catch (error) {
                console.error('Error saving invoice:', error);
                Swal.fire('Error', 'Save failed: ' + error.message, 'error');
            }
        }

        async function sendMasterJobInvoiceToXero() {
            if (!currentMasterJobInvoicePreview) return;
            if (currentMasterJobInvoicePreview.status !== 'DRAFT') {
                Swal.fire('Error', 'Only DRAFT invoices can be sent to Xero.', 'error');
                return;
            }

            Swal.fire({ title: 'Send to Xero?', text: 'This will send the invoice to Xero. You cannot edit it after this.', icon: 'info', showCancelButton: true, confirmButtonText: 'Yes, Send!', showLoaderOnConfirm: true,
                preConfirm: async () => {
                    try {
                        const formData = new FormData();
                        formData.append('action', 'send_invoice_to_xero');
                        formData.append('invoice_id', currentMasterJobInvoicePreview.invoice_id);
                        const response = await fetch(`../../operations/invoice_operations.php`, { method: 'POST', body: formData });
                        const data = await response.json();
                        if (data.success) return data.message || 'Invoice sent!';
                        throw new Error(data.message || 'Failed to send.');
                    } catch (error) {
                        Swal.showValidationMessage(`Error: ${error.message}`);
                    }
                }
            }).then(async (result) => {
                if (result.isConfirmed) {
                    masterJobInvoiceModal.hide();
                    await loadMasterJobData(currentSelectedJobId);
                    Swal.fire('Success', result.value, 'success');
                }
            });
        }

        async function editMasterJobInvoice(invoiceId) {
            currentSelectedJobId = document.getElementById('jobSelect').value;
            if (!currentSelectedJobId) { Swal.fire('Error', 'Please select a job.', 'error'); return; }

            resetMasterJobInvoiceModal();
            try {
                const response = await fetch(`../../operations/invoice_operations.php?action=get_invoice_details&id=${invoiceId}`);
                const data = await response.json();
                if (data.success && data.invoice) {
                    const invoice = {
                        invoice_id: data.invoice.invoice_id,
                        client_company_id: data.invoice.client_company_id,
                        client_name: data.invoice.client_name,
                        invoice_number: data.invoice.invoice_number,
                        invoice_date: data.invoice.invoice_date,
                        due_date: data.invoice.due_date,
                        status: data.invoice.status,
                        reference: data.invoice.reference || '',
                        subtotal: parseFloat(data.invoice.subtotal),
                        gst_amount: parseFloat(data.invoice.gst_amount),
                        total_amount: parseFloat(data.invoice.total_amount),
                        line_items: Array.isArray(data.invoice.items)
                            ? data.invoice.items.map(item => ({
                                invoice_item_id: item.invoice_item_id || null,
                                job_id: item.job_id || null,
                                item_name: item.item_name || '',
                                description: item.description || '',
                                quantity: parseFloat(item.quantity) || 0,
                                unit_price: parseFloat(item.unit_price) || 0,
                                amount: parseFloat(item.amount) || 0,
                                job_expense_id: item.job_expense_id || null,
                                is_xero_linked: !!parseInt(item.is_xero_linked)
                            }))
                            : []
                    };
                    populateMasterJobInvoicePreview(invoice);
                    document.getElementById('masterJob-invoice-preview-section').style.display = 'block';
                    document.getElementById('masterJobSaveInvoiceBtn').style.display = 'inline-block';
                    document.getElementById('masterJobSendToXeroBtn').style.display = 'inline-block';
                    document.getElementById('masterJobClientSelectionGroup').style.display = 'none';
                    document.getElementById('masterJobGenerateButtonContainer').style.display = 'none';
                    if (!masterJobInvoiceModal) masterJobInvoiceModal = new bootstrap.Modal(document.getElementById('masterJobInvoiceModal'));
                    masterJobInvoiceModal.show();
                } else {
                    Swal.fire('Error', data.message || 'Failed to load details.', 'error');
                }
            } catch (error) {
                console.error('Error loading invoice for editing:', error);
                Swal.fire('Error', 'An error occurred: ' + error.message, 'error');
            }
        }

        function deleteMasterJobInvoice(invoiceId, invoiceNumber) {
            Swal.fire({ title: 'Delete Invoice?', html: `Delete invoice <strong>${htmlspecialchars(invoiceNumber)}</strong>? This cannot be undone.`, icon: 'warning', showCancelButton: true, confirmButtonText: 'Yes, Delete', confirmButtonColor: '#d63939',
                preConfirm: async () => {
                    try {
                        const formData = new FormData();
                        formData.append('action', 'delete_invoice');
                        formData.append('invoice_id', invoiceId);
                        const response = await fetch(`../../operations/invoice_operations.php`, { method: 'POST', body: formData });
                        const data = await response.json();
                        if (data.success) return data.message || 'Deleted.';
                        throw new Error(data.message || 'Failed to delete.');
                    } catch (error) {
                        Swal.showValidationMessage(`Error: ${error.message}`);
                    }
                }
            }).then(async (result) => {
                if (result.isConfirmed) {
                    await loadMasterJobData(currentSelectedJobId);
                    Swal.fire('Deleted', result.value, 'success');
                }
            });
        }

        document.addEventListener('DOMContentLoaded', () => { setupMasterJobInvoiceModalEventListeners(); });
    </script>
<?php include_once('../components/footer.php'); ?>