<?php include_once('header.php'); ?>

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
        gap: 0.25rem;
        padding: 0;
        margin: 0;
        list-style: none;
    }
    .assigned-user-item {
        font-size: 0.85rem;
        color: #333;
        padding: 0.3rem 0.5rem;
        border-radius: 4px;
        background-color: #f8f9fa;
    }
    .card-body.p-0 > .card.mx-3 {
        margin-left: var(--tblr-card-spacer-x) !important;
        margin-right: var(--tblr-card-spacer-x) !important;
    }
    /* Financial Summary Styles */
    .financial-card {
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 1rem;
        background-color: #fff;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .financial-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }
    .financial-card .icon {
        width: 24px;
        height: 24px;
        margin-right: 0.5rem;
        vertical-align: middle;
    }
    .financial-title {
        font-size: 0.9rem;
        font-weight: 500;
        color: #6c757d;
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
    }
    .financial-value {
        font-size: 1.2rem;
        font-weight: 700;
        color: #343a40;
    }
    .financial-value.positive {
        color: #28a745;
    }
    .financial-value.negative {
        color: #dc3545;
    }
    .highlight-card {
        background-color: #f8f9fa;
        border: 2px solid #007bff;
        position: relative;
    }
    .highlight-card::before {
        content: 'Key Metric';
        position: absolute;
        top: -10px;
        left: 10px;
        background-color: #007bff;
        color: #fff;
        padding: 2px 8px;
        font-size: 0.75rem;
        border-radius: 4px;
    }
    .progress-bar-container {
        margin-top: 0.5rem;
    }
    .progress-bar {
        height: 8px;
        background-color: #e9ecef;
        border-radius: 4px;
        overflow: hidden;
    }
    .progress-bar-fill {
        height: 100%;
        transition: width 0.3s ease-in-out;
    }
    .progress-bar-fill.income { background-color: #28a745; }
    .progress-bar-fill.cost { background-color: #dc3545; }
</style>

<div class="page-body">
    <div class="container-xl">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">Master Job Sheet Report</h3>
                <div class="btn-list">
                    <a href="#" class="btn btn-primary d-none d-sm-inline-block" onclick="exportJobSummaryReport()">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                            <path d="M4 17v2a2 2 0 0 0 2 2h12a2 0 0 0 2 -2v-2"/>
                            <path d="M7 11l5 5l5 -5"/>
                            <path d="M12 4l0 12"/>
                        </svg>
                        Export Report
                    </a>
                    <a href="#" class="btn btn-primary d-sm-none btn-icon" onclick="exportJobSummaryReport()" aria-label="Export Report">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                            <path d="M4 17v2a2 2 0 0 0 2 2h12a2 0 0 0 2 -2v-2"/>
                            <path d="M7 11l5 5l5 -5"/>
                            <path d="M12 4l0 12"/>
                        </svg>
                    </a>
                </div>
            </div>
            <div class="card-body border-bottom py-3">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Select Job</label>
                        <select id="jobSelect" class="form-select">
                            <option value="">Loading jobs...</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="card card-sm mb-4 mx-3" id="jobDetailsCard" style="display: none;">
                    <div class="card-header">
                        <h4 class="card-title">Job Details</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="datagrid">
                                    <div class="datagrid-item"><div class="datagrid-title">Job ID</div><div class="datagrid-content" id="reportJobID"></div></div>
                                    <div class="datagrid-item"><div class="datagrid-title">Project ID</div><div class="datagrid-content" id="reportProjectID"></div></div>
                                    <div class="datagrid-item"><div class="datagrid-title">Status</div><div class="datagrid-content" id="reportJobStatus"></div></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="datagrid">
                                    <div class="datagrid-item"><div class="datagrid-title">Title</div><div class="datagrid-content" id="reportJobTitle"></div></div>
                                    <div class="datagrid-item"><div class="datagrid-title">Description</div><div class="datagrid-content" id="reportJobDescription"></div></div>
                                    <div class="datagrid-item"><div class="datagrid-title">Address</div><div class="datagrid-content" id="reportJobAddress"></div></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="datagrid">
                                    <div class="datagrid-item"><div class="datagrid-title">Scheduled Dates</div><div class="datagrid-content" id="reportScheduledDates"></div></div>
                                    <div class="datagrid-item"><div class="datagrid-title">Start Time</div><div class="datagrid-content" id="reportStartTime"></div></div>
                                    <div class="datagrid-item"><div class="datagrid-title">Assigned Users</div><div class="datagrid-content" id="reportAssignedUsersList"></div></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card card-sm mb-4 mx-3" id="jobExpensesReportCard" style="display: none;">
                    <div class="card-header">
                        <h4 class="card-title">Job Expenses</h4>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover" id="jobExpensesReportTable">
                            <thead>
                            <tr>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Amount (Excl. GST)</th>
                                <th>Invoice</th>
                                <th>Status</th>
                            </tr>
                            </thead>
                            <tbody id="jobExpensesReportBody">
                            <tr><td colspan="5" class="text-center text-muted py-4">Select a job to view expenses</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card card-sm mb-4 mx-3" id="workerCostingsCard" style="display: none;">
                    <div class="card-header">
                        <h4 class="card-title">Worker Costings (Labor & Timesheet Expenses)</h4>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover" id="workerCostingsTable">
                            <thead>
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>Reg Hours</th>
                                <th>OT 1.5x Hours</th>
                                <th>OT 2.0x Hours</th>
                                <th class="text-end">Labor Cost</th>
                                <th>Travel Hours</th>
                                <th class="text-end">Travel Cost</th>
                                <th class="text-end">Parking Cost</th>
                                <th class="text-end">Other Reimb. Exp.</th>
                                <th>Timesheet Status</th>
                            </tr>
                            </thead>
                            <tbody id="workerCostingsBody">
                            <tr><td colspan="11" class="text-center text-muted py-4">Select a job to view worker costings</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card card-sm mb-4 mx-3" id="financialSummaryCard" style="display: none;">
                    <div class="card-header">
                        <h4 class="card-title">Financial Summary</h4>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4 col-sm-6">
                                <div class="financial-card">
                                    <div class="financial-title">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-currency-dollar" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                            <path d="M16.7 8a3 3 0 0 0 -2.7 -2h-4a3 3 0 0 0 0 6h4a3 3 0 0 1 0 6h-4a3 3 0 0 1 -2.7 -2"/>
                                            <path d="M12 3v3m0 12v3"/>
                                        </svg>
                                        Total Income (Invoices)
                                    </div>
                                    <div class="financial-value" id="totalIncome"></div>
                                    <div class="progress-bar-container">
                                        <div class="progress-bar">
                                            <div class="progress-bar-fill income" id="totalIncomeProgress"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 col-sm-6">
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
                                    <div class="progress-bar-container">
                                        <div class="progress-bar">
                                            <div class="progress-bar-fill cost" id="totalLaborCostProgress"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 col-sm-6">
                                <div class="financial-card">
                                    <div class="financial-title">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-car" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                            <path d="M7 17m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0"/>
                                            <path d="M17 17m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0"/>
                                            <path d="M5 17h-2v-6l2 -5h9l4 5h1a2 2 0 0 1 2 2v4h-2m-4 0h-6m-6 -6h15m-6 0v-5"/>
                                        </svg>
                                        Total Timesheet Travel Cost
                                    </div>
                                    <div class="financial-value" id="totalTimesheetTravelCost"></div>
                                    <div class="progress-bar-container">
                                        <div class="progress-bar">
                                            <div class="progress-bar-fill cost" id="totalTimesheetTravelCostProgress"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 col-sm-6">
                                <div class="financial-card">
                                    <div class="financial-title">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-parking" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                            <path d="M3 5h2a1 1 0 0 1 1 1v12a1 1 0 0 1 -1 1h-2a1 1 0 0 1 -1 -1v-12a1 1 0 0 1 1 -1z"/>
                                            <path d="M9 9h2a1 1 0 0 1 1 1v4a1 1 0 0 1 -1 1h-2a1 1 0 0 1 -1 -1v-4a1 1 0 0 1 1 -1z"/>
                                            <path d="M15 7h2a1 1 0 0 1 1 1v8a1 1 0 0 1 -1 1h-2a1 1 0 0 1 -1 -1v-8a1 1 0 0 1 1 -1z"/>
                                        </svg>
                                        Total Timesheet Parking Cost
                                    </div>
                                    <div class="financial-value" id="totalTimesheetParkingCost"></div>
                                    <div class="progress-bar-container">
                                        <div class="progress-bar">
                                            <div class="progress-bar-fill cost" id="totalTimesheetParkingCostProgress"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 col-sm-6">
                                <div class="financial-card">
                                    <div class="financial-title">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-receipt" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                            <path d="M5 21v-16a2 2 0 0 1 2 -2h10a2 2 0 0 1 2 2v16l-3 -2l-2 2l-2 -2l-2 2l-2 -2l-3 2m4 -14h6m-6 4h6m-2 4h2"/>
                                        </svg>
                                        Total Timesheet Other Expenses
                                    </div>
                                    <div class="financial-value" id="totalTimesheetOtherExpenses"></div>
                                    <div class="progress-bar-container">
                                        <div class="progress-bar">
                                            <div class="progress-bar-fill cost" id="totalTimesheetOtherExpensesProgress"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 col-sm-6">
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
                            <div class="col-md-4 col-sm-6">
                                <div class="financial-card">
                                    <div class="financial-title">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-clock" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                            <path d="M3 12a9 9 0 1 0 18 0 9 9 0 0 0 -18 0"/>
                                            <path d="M12 7v5l3 3"/>
                                        </svg>
                                        Total 1.5x OT Hours
                                    </div>
                                    <div class="financial-value" id="totalOt1_5_Hours"></div>
                                </div>
                            </div>
                            <div class="col-md-4 col-sm-6">
                                <div class="financial-card">
                                    <div class="financial-title">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-clock" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                            <path d="M3 12a9 9 0 1 0 18 0 9 9 0 0 0 -18 0"/>
                                            <path d="M12 7v5l3 3"/>
                                        </svg>
                                        Total 2.0x OT Hours
                                    </div>
                                    <div class="financial-value" id="totalOt2_0_Hours"></div>
                                </div>
                            </div>
                            <div class="col-md-4 col-sm-6">
                                <div class="financial-card">
                                    <div class="financial-title">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-clock" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                            <path d="M3 12a9 9 0 1 0 18 0 9 9 0 0 0 -18 0"/>
                                            <path d="M12 7v5l3 3"/>
                                        </svg>
                                        Total Travel Hours
                                    </div>
                                    <div class="financial-value" id="totalTravelHours"></div>
                                </div>
                            </div>
                            <div class="col-md-4 col-sm-6">
                                <div class="financial-card">
                                    <div class="financial-title">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-shopping-cart" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                            <path d="M6 19m-2 0a2 2 0 1 0 4 0a2 2 0 0 0 -4 0"/>
                                            <path d="M17 19m-2 0a2 2 0 1 0 4 0a2 2 0 0 0 -4 0"/>
                                            <path d="M17 17h-11v-14h-2"/>
                                            <path d="M6 5h14l1 14h-16"/>
                                        </svg>
                                        Total Costs from Purchase Orders
                                    </div>
                                    <div class="financial-value" id="totalCostsFromPOs"></div>
                                    <div class="progress-bar-container">
                                        <div class="progress-bar">
                                            <div class="progress-bar-fill cost" id="totalCostsFromPOsProgress"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 col-sm-6">
                                <div class="financial-card">
                                    <div class="financial-title">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-receipt" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                            <path d="M5 21v-16a2 2 0 0 1 2 -2h10a2 2 0 0 1 2 2v16l-3 -2l-2 2l-2 -2l-2 2l-2 -2l-3 2m4 -14h6m-6 4h6m-2 4h2"/>
                                        </svg>
                                        Total Direct Job Expenses
                                    </div>
                                    <div class="financial-value" id="totalDirectJobExpenses"></div>
                                    <div class="progress-bar-container">
                                        <div class="progress-bar">
                                            <div class="progress-bar-fill cost" id="totalDirectJobExpensesProgress"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 col-sm-6">
                                <div class="financial-card highlight-card">
                                    <div class="financial-title">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-sum" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                            <path d="M18 16v2a1 1 0 0 1 -1 1h-11l6 -7l-6 -7h11a1 1 0 0 1 1 1v2"/>
                                        </svg>
                                        Overall Total Costs
                                    </div>
                                    <div class="financial-value" id="overallTotalCosts"></div>
                                    <div class="progress-bar-container">
                                        <div class="progress-bar">
                                            <div class="progress-bar-fill cost" id="overallTotalCostsProgress"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 col-sm-6">
                                <div class="financial-card highlight-card">
                                    <div class="financial-title">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-piggy-bank" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                            <path d="M19 5h-2v-1a1 1 0 0 0 -1 -1h-1a1 1 0 0 0 -1 1v2h-3a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h7a2 2 0 0 0 2 -2v-3"/>
                                            <path d="M14.8 10.8a2 2 0 0 0 -2.8 -2.8"/>
                                            <path d="M18 5a2 2 0 0 0 -2 -2h-1a2 2 0 0 0 -2 2v1"/>
                                            <path d="M10 15h.01"/>
                                            <path d="M18 10h.01"/>
                                        </svg>
                                        Net Profit
                                    </div>
                                    <div class="financial-value" id="netProfit"></div>
                                    <div class="progress-bar-container">
                                        <div class="progress-bar">
                                            <div class="progress-bar-fill" id="netProfitProgress"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card card-sm mb-4 mx-3">
                    <div class="card-header">
                        <h4 class="card-title">Pay Runs</h4>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover" id="payRunsTable">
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
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Select a job to view pay runs</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card card-sm mb-4 mx-3">
                    <div class="card-header">
                        <h4 class="card-title">Purchase Orders</h4>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover" id="purchaseOrdersTable">
                            <thead>
                            <tr>
                                <th>PO Number</th>
                                <th>Company</th>
                                <th>PO Date</th>
                                <th>Status</th>
                                <th class="text-end">Subtotal</th>
                                <th class="text-end">GST Amount</th>
                                <th class="text-end">Total Amount</th>
                            </tr>
                            </thead>
                            <tbody id="purchaseOrdersBody">
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Select a job to view purchase orders</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card card-sm mb-4 mx-3">
                    <div class="card-header">
                        <h4 class="card-title">Invoices</h4>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover" id="invoicesTable">
                            <thead>
                            <tr>
                                <th>Invoice Number</th>
                                <th>Client Company</th>
                                <th>Invoice Date</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th class="text-end">Subtotal</th>
                                <th class="text-end">GST Amount</th>
                                <th class="text-end">Total Amount</th>
                            </tr>
                            </thead>
                            <tbody id="invoicesBody">
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">Select a job to view invoices</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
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

        // Function to display errors using SweetAlert
        function displayError(title, text) {
            Swal.fire({
                icon: 'error',
                title: title,
                text: text
            });
        }

        // Function to update progress bars
        function updateProgressBars(summary) {
            const totalIncome = parseFloat(summary.total_income || 0);
            const totalCosts = parseFloat(summary.overall_total_costs || 0);
            const maxValue = Math.max(totalIncome, totalCosts, 1000); // Ensure non-zero max for scaling

            const setProgress = (id, value, type) => {
                const progressElement = document.getElementById(id);
                if (progressElement) {
                    const percentage = maxValue ? (Math.abs(value) / maxValue * 100) : 0;
                    progressElement.style.width = `${Math.min(percentage, 100)}%`;
                    if (type === 'netProfit') {
                        progressElement.className = `progress-bar-fill ${value >= 0 ? 'income' : 'cost'}`;
                    }
                }
            };

            setProgress('totalIncomeProgress', totalIncome, 'income');
            setProgress('totalLaborCostProgress', parseFloat(summary.total_labor_cost || 0), 'cost');
            setProgress('totalTimesheetTravelCostProgress', parseFloat(summary.total_timesheet_travel_cost || 0), 'cost');
            setProgress('totalTimesheetParkingCostProgress', parseFloat(summary.total_timesheet_parking_cost || 0), 'cost');
            setProgress('totalTimesheetOtherExpensesProgress', parseFloat(summary.total_timesheet_other_expenses || 0), 'cost');
            setProgress('totalCostsFromPOsProgress', parseFloat(summary.total_costs_from_purchase_orders || 0), 'cost');
            setProgress('totalDirectJobExpensesProgress', parseFloat(summary.total_direct_job_expenses || 0), 'cost');
            setProgress('overallTotalCostsProgress', totalCosts, 'cost');
            setProgress('netProfitProgress', parseFloat(summary.net_profit || 0), 'netProfit');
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
            const financialSummaryCard = document.getElementById('financialSummaryCard');
            const payRunsBody = document.getElementById('payRunsBody');
            const purchaseOrdersBody = document.getElementById('purchaseOrdersBody');
            const invoicesBody = document.getElementById('invoicesBody');
            const jobExpensesReportBody = document.getElementById('jobExpensesReportBody');
            const workerCostingsBody = document.getElementById('workerCostingsBody');

            jobDetailsCard.style.display = 'block';
            jobExpensesReportCard.style.display = 'block';
            workerCostingsCard.style.display = 'block';
            financialSummaryCard.style.display = 'block';

            document.getElementById('reportJobID').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('reportProjectID').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('reportJobStatus').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('reportJobTitle').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('reportJobDescription').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('reportJobAddress').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('reportScheduledDates').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('reportStartTime').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('reportAssignedUsersList').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';

            jobExpensesReportBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2" role="status"></div> Loading expenses...</td></tr>';
            workerCostingsBody.innerHTML = '<tr><td colspan="11" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2" role="status"></div> Loading worker costings...</td></tr>';
            payRunsBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2" role="status"></div> Loading pay runs...</td></tr>';
            purchaseOrdersBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2" role="status"></div> Loading purchase orders...</td></tr>';
            invoicesBody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2" role="status"></div> Loading invoices...</td></tr>';

            document.getElementById('totalIncome').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalLaborCost').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalTimesheetTravelCost').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalTimesheetParkingCost').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalTimesheetOtherExpenses').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalRegularHours').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalOt1_5_Hours').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalOt2_0_Hours').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalTravelHours').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalCostsFromPOs').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('totalDirectJobExpenses').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('overallTotalCosts').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';
            document.getElementById('netProfit').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';

            if (!jobID) {
                jobDetailsCard.style.display = 'none';
                jobExpensesReportCard.style.display = 'none';
                workerCostingsCard.style.display = 'none';
                financialSummaryCard.style.display = 'none';
                jobExpensesReportBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Select a job to view expenses</td></tr>';
                workerCostingsBody.innerHTML = '<tr><td colspan="11" class="text-center text-muted py-4">Select a job to view worker costings</td></tr>';
                payRunsBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Select a job to view pay runs</td></tr>';
                purchaseOrdersBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Select a job to view purchase orders</td></tr>';
                invoicesBody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">Select a job to view invoices</td></tr>';
                return;
            }

            try {
                const response = await fetch('../../operations/report_operations.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=get_master_job_data&job_id=${jobID}`
                });
                const data = await response.json();

                if (data.success && data.data) {
                    const jobData = data.data;

                    // Populate Job Details
                    const job = jobData.job_details;
                    document.getElementById('reportJobID').innerHTML = `<span class="badge bg-primary-lt">JOB-000${job.jobID}</span>`;
                    document.getElementById('reportProjectID').innerHTML = `<a href="project_details.php?id=${job.projectID}" class="badge bg-secondary-lt">${job.projectID}</a>`;
                    document.getElementById('reportJobStatus').innerHTML = `<span class="badge ${getStatusBadgeClass(job.jobStatus)}">${job.jobStatus}</span>`;
                    document.getElementById('reportJobTitle').innerText = job.title || 'N/A';
                    document.getElementById('reportJobDescription').innerText = job.description || 'No description provided.';
                    document.getElementById('reportJobAddress').innerText = job.address || 'N/A';
                    document.getElementById('reportStartTime').innerText = job.startTime ? `${job.startTime.substring(0, 5)}` : 'N/A';

                    const datesFormatted = (Array.isArray(job.dates) && job.dates.length > 0) ? job.dates.join(', ') : 'N/A';
                    document.getElementById('reportScheduledDates').innerText = datesFormatted;

                    const assignedUsersContainer = document.getElementById('reportAssignedUsersList');
                    if (job.assigned_users && job.assigned_users !== 'Unassigned') {
                        const users = job.assigned_users.split(', ');
                        assignedUsersContainer.innerHTML = '<ul class="assigned-users-list">' +
                            users.map(user => {
                                const [name, role] = user.split(' (');
                                const cleanRole = role ? htmlspecialchars(role.replace(')', '')) : '';
                                return `<li class="assigned-user-item">${htmlspecialchars(name)}${cleanRole ? ` (${cleanRole})` : ''}</li>`;
                            }).join('') + '</ul>';
                    } else {
                        assignedUsersContainer.innerHTML = '<div class="text-secondary">No employees assigned</div>';
                    }

                    // Render Job Expenses
                    jobExpensesReportBody.innerHTML = '';
                    if (jobData.job_expenses.length > 0) {
                        jobData.job_expenses.forEach(expense => {
                            const tr = document.createElement('tr');
                            tr.innerHTML = `
                                <td>${expense.expense_date || 'N/A'}</td>
                                <td>${htmlspecialchars(expense.description) || 'N/A'}</td>
                                <td>$${parseFloat(expense.amount || 0).toFixed(2)}</td>
                                <td>
                                    ${expense.linked_file_url ? `<a href="${expense.linked_file_url}" target="_blank" class="btn btn-sm btn-outline-primary">View Invoice</a>` : 'N/A'}
                                </td>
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

                    // Render Worker Costings
                    workerCostingsBody.innerHTML = '';
                    let totalRegularHours = 0;
                    let totalOt1_5_Hours = 0;
                    let totalOt2_0_Hours = 0;
                    let totalTravelHours = 0;

                    if (jobData.worker_costings.length > 0) {
                        jobData.worker_costings.forEach(worker => {
                            const tr = document.createElement('tr');
                            tr.innerHTML = `
                                <td>${htmlspecialchars(worker.name) || 'N/A'}</td>
                                <td>${htmlspecialchars(worker.role) || 'N/A'}</td>
                                <td>${parseFloat(worker.regular_hours || 0).toFixed(2)}</td>
                                <td>${parseFloat(worker.overtime_1_5_hours || 0).toFixed(2)}</td>
                                <td>${parseFloat(worker.overtime_2_0_hours || 0).toFixed(2)}</td>
                                <td class="text-end">$${parseFloat(worker.calculated_labor_cost || 0).toFixed(2)}</td>
                                <td>${parseFloat(worker.travel_time_hours || 0).toFixed(2)}</td>
                                <td class="text-end">$${parseFloat(worker.calculated_travel_cost || 0).toFixed(2)}</td>
                                <td class="text-end">$${parseFloat(worker.parking_cost || 0).toFixed(2)}</td>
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
                        workerCostingsBody.innerHTML = '<tr><td colspan="11" class="text-center text-muted py-4">No worker costings found for this job.</td></tr>';
                    }

                    // Render Financial Summary
                    const summary = jobData.financial_summary;
                    document.getElementById('totalIncome').innerText = `$${parseFloat(summary.total_income || 0).toFixed(2)}`;
                    document.getElementById('totalLaborCost').innerText = `$${parseFloat(summary.total_labor_cost || 0).toFixed(2)}`;
                    document.getElementById('totalTimesheetTravelCost').innerText = `$${parseFloat(summary.total_timesheet_travel_cost || 0).toFixed(2)}`;
                    document.getElementById('totalTimesheetParkingCost').innerText = `$${parseFloat(summary.total_timesheet_parking_cost || 0).toFixed(2)}`;
                    document.getElementById('totalTimesheetOtherExpenses').innerText = `$${parseFloat(summary.total_timesheet_other_expenses || 0).toFixed(2)}`;
                    document.getElementById('totalRegularHours').innerText = `${totalRegularHours.toFixed(2)} hrs`;
                    document.getElementById('totalOt1_5_Hours').innerText = `${totalOt1_5_Hours.toFixed(2)} hrs`;
                    document.getElementById('totalOt2_0_Hours').innerText = `${totalOt2_0_Hours.toFixed(2)} hrs`;
                    document.getElementById('totalTravelHours').innerText = `${totalTravelHours.toFixed(2)} hrs`;
                    document.getElementById('totalCostsFromPOs').innerText = `$${parseFloat(summary.total_costs_from_purchase_orders || 0).toFixed(2)}`;
                    document.getElementById('totalDirectJobExpenses').innerText = `$${parseFloat(summary.total_direct_job_expenses || 0).toFixed(2)}`;
                    document.getElementById('overallTotalCosts').innerText = `$${parseFloat(summary.overall_total_costs || 0).toFixed(2)}`;

                    const netProfitElement = document.getElementById('netProfit');
                    const netProfitValue = parseFloat(summary.net_profit || 0);
                    netProfitElement.innerText = `$${netProfitValue.toFixed(2)}`;
                    netProfitElement.className = `financial-value ${netProfitValue >= 0 ? 'positive' : 'negative'}`;

                    // Update progress bars
                    updateProgressBars(summary);

                    // Render Pay Runs
                    payRunsBody.innerHTML = '';
                    if (jobData.pay_runs.length > 0) {
                        jobData.pay_runs.forEach(row => {
                            const tr = document.createElement('tr');
                            tr.innerHTML = `
                                <td>${row.pay_run_id || 'N/A'}</td>
                                <td>${row.period_start_date || 'N/A'}</td>
                                <td>${row.period_end_date || 'N/A'}</td>
                                <td>${row.payment_date || 'N/A'}</td>
                                <td><span class="badge status-badge ${getStatusBadgeClass(row.status)}">${row.status || 'N/A'}</span></td>
                                <td class="text-end">$${parseFloat(row.total_gross_amount || 0).toFixed(2)}</td>`;
                            payRunsBody.appendChild(tr);
                        });
                    } else {
                        payRunsBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No pay runs found for this job.</td></tr>';
                    }

                    // Render Purchase Orders
                    purchaseOrdersBody.innerHTML = '';
                    if (jobData.purchase_orders.length > 0) {
                        jobData.purchase_orders.forEach(row => {
                            const tr = document.createElement('tr');
                            tr.innerHTML = `
                                <td>${row.po_number || 'N/A'}</td>
                                <td>${htmlspecialchars(row.company_name) || 'N/A'}</td>
                                <td>${row.po_date || 'N/A'}</td>
                                <td><span class="badge status-badge ${getStatusBadgeClass(row.status)}">${row.status || 'N/A'}</span></td>
                                <td class="text-end">$${parseFloat(row.subtotal || 0).toFixed(2)}</td>
                                <td class="text-end">$${parseFloat(row.gst_amount || 0).toFixed(2)}</td>
                                <td class="text-end">$${parseFloat(row.total_amount || 0).toFixed(2)}</td>`;
                            purchaseOrdersBody.appendChild(tr);
                        });
                    } else {
                        purchaseOrdersBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">No purchase orders found for this job.</td></tr>';
                    }

                    // Render Invoices
                    invoicesBody.innerHTML = '';
                    if (jobData.invoices.length > 0) {
                        jobData.invoices.forEach(row => {
                            const tr = document.createElement('tr');
                            tr.innerHTML = `
                                <td>${row.invoice_number || 'N/A'}</td>
                                <td>${htmlspecialchars(row.client_company_name) || 'N/A'}</td>
                                <td>${row.invoice_date || 'N/A'}</td>
                                <td>${row.due_date || 'N/A'}</td>
                                <td><span class="badge status-badge ${getStatusBadgeClass(row.status)}">${row.status || 'N/A'}</span></td>
                                <td class="text-end">$${parseFloat(row.subtotal || 0).toFixed(2)}</td>
                                <td class="text-end">$${parseFloat(row.gst_amount || 0).toFixed(2)}</td>
                                <td class="text-end">$${parseFloat(row.total_amount || 0).toFixed(2)}</td>`;
                            invoicesBody.appendChild(tr);
                        });
                    } else {
                        invoicesBody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">No invoices found for this job.</td></tr>';
                    }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Report Error',
                        text: data.message || 'Failed to load job summary data.',
                    });
                    jobDetailsCard.style.display = 'none';
                    jobExpensesReportCard.style.display = 'none';
                    workerCostingsCard.style.display = 'none';
                    financialSummaryCard.style.display = 'none';
                    jobExpensesReportBody.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-4">Error loading expenses.</td></tr>';
                    workerCostingsBody.innerHTML = '<tr><td colspan="11" class="text-center text-danger py-4">Error loading worker costings.</td></tr>';
                    payRunsBody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Error loading pay runs.</td></tr>';
                    purchaseOrdersBody.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-4">Error loading purchase orders.</td></tr>';
                    invoicesBody.innerHTML = '<tr><td colspan="8" class="text-center text-danger py-4">Error loading invoices.</td></tr>';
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
                financialSummaryCard.style.display = 'none';
                jobExpensesReportBody.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-4">Network error.</td></tr>';
                workerCostingsBody.innerHTML = '<tr><td colspan="11" class="text-center text-danger py-4">Network error.</td></tr>';
                payRunsBody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Network error.</td></tr>';
                purchaseOrdersBody.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-4">Network error.</td></tr>';
                invoicesBody.innerHTML = '<tr><td colspan="8" class="text-center text-danger py-4">Network error.</td></tr>';
            }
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

            // Add Job Details to CSV
            csv.push(`"${jobTitle} - Job Details"`);
            csv.push('"Job ID","Project ID","Status","Title","Description","Address","Scheduled Dates","Start Time","Assigned Users"');
            const jobIDVal = document.getElementById('reportJobID').textContent.replace('JOB-000', '');
            const projectIDVal = document.getElementById('reportProjectID').textContent;
            const jobStatusVal = document.getElementById('reportJobStatus').textContent;
            const jobTitleVal = document.getElementById('reportJobTitle').textContent;
            const jobDescriptionVal = document.getElementById('reportJobDescription').textContent;
            const jobAddressVal = document.getElementById('reportJobAddress').textContent;
            const scheduledDatesVal = document.getElementById('reportScheduledDates').textContent;
            const startTimeVal = document.getElementById('reportStartTime').textContent;
            const assignedUsersVal = document.getElementById('reportAssignedUsersList').textContent.replace(/\s+/g, ' ').trim();
            csv.push(`"${jobIDVal}","${projectIDVal}","${jobStatusVal}","${jobTitleVal}","${jobDescriptionVal}","${jobAddressVal}","${scheduledDatesVal}","${startTimeVal}","${assignedUsersVal}"`);
            csv.push(''); // Empty row for separation

            // Add Financial Summary to CSV
            csv.push(`"${jobTitle} - Financial Summary"`);
            csv.push('"Total Income (Invoices)","Total Labor Cost","Total Timesheet Travel Cost","Total Timesheet Parking Cost","Total Timesheet Other Expenses","Total Regular Hours","Total 1.5x OT Hours","Total 2.0x OT Hours","Total Travel Hours","Total Costs from Purchase Orders","Total Direct Job Expenses (Recorded)","Overall Total Costs","Net Profit"');
            const totalIncomeVal = document.getElementById('totalIncome').textContent;
            const totalLaborCostVal = document.getElementById('totalLaborCost').textContent;
            const totalTimesheetTravelCostVal = document.getElementById('totalTimesheetTravelCost').textContent;
            const totalTimesheetParkingCostVal = document.getElementById('totalTimesheetParkingCost').textContent;
            const totalTimesheetOtherExpensesVal = document.getElementById('totalTimesheetOtherExpenses').textContent;
            const totalRegularHoursVal = document.getElementById('totalRegularHours').textContent; // NEW
            const totalOt1_5_HoursVal = document.getElementById('totalOt1_5_Hours').textContent; // NEW
            const totalOt2_0_HoursVal = document.getElementById('totalOt2_0_Hours').textContent; // NEW
            const totalTravelHoursVal = document.getElementById('totalTravelHours').textContent; // NEW
            const totalCostsFromPOsVal = document.getElementById('totalCostsFromPOs').textContent;
            const totalDirectJobExpensesVal = document.getElementById('totalDirectJobExpenses').textContent;
            const overallTotalCostsVal = document.getElementById('overallTotalCosts').textContent;
            const netProfitVal = document.getElementById('netProfit').textContent;
            csv.push(`"${totalIncomeVal}","${totalLaborCostVal}","${totalTimesheetTravelCostVal}","${totalTimesheetParkingCostVal}","${totalTimesheetOtherExpensesVal}","${totalRegularHoursVal}","${totalOt1_5_HoursVal}","${totalOt2_0_HoursVal}","${totalTravelHoursVal}","${totalCostsFromPOsVal}","${totalDirectJobExpensesVal}","${overallTotalCostsVal}","${netProfitVal}"`);
            csv.push('');


            // Job Expenses
            csv.push(`"${jobTitle} - Job Expenses"`);
            csv.push('"Date","Description","Amount (Excl. GST)","Invoice Status"');
            const jobExpensesRows = document.getElementById('jobExpensesReportBody').querySelectorAll('tr');
            if (jobExpensesRows.length === 1 && jobExpensesRows[0].textContent.includes('No expenses found')) {
                csv.push('"No expenses found for this job."');
            } else {
                jobExpensesRows.forEach(row => {
                    const cells = Array.from(row.cells);
                    if (cells.length >= 5) {
                        const date = cells[0].textContent.trim();
                        const description = cells[1].textContent.trim().replace(/"/g, '""');
                        const amount = cells[2].textContent.trim();
                        const status = cells[4].textContent.trim();
                        csv.push(`"${date}","${description}","${amount}","${status}"`);
                    }
                });
            }
            csv.push('');

            // Worker Costings
            csv.push(`"${jobTitle} - Worker Costings"`);
            csv.push('"User","Role","Reg Hours","OT 1.5x Hours","OT 2.0x Hours","Labor Cost","Travel Hours","Travel Cost","Parking Cost","Other Reimb. Exp.","Timesheet Status"');
            const workerCostingsRows = document.getElementById('workerCostingsBody').querySelectorAll('tr');
            if (workerCostingsRows.length === 1 && workerCostingsRows[0].textContent.includes('No worker costings found')) {
                csv.push('"No worker costings found for this job."');
            } else {
                workerCostingsRows.forEach(row => {
                    const cells = Array.from(row.cells);
                    if (cells.length >= 11) {
                        const user = cells[0].textContent.trim().replace(/"/g, '""');
                        const role = cells[1].textContent.trim().replace(/"/g, '""');
                        const regHours = cells[2].textContent.trim();
                        const ot1_5_Hours = cells[3].textContent.trim();
                        const ot2_0_Hours = cells[4].textContent.trim();
                        const laborCost = cells[5].textContent.trim();
                        const travelHours = cells[6].textContent.trim();
                        const travelCost = cells[7].textContent.trim();
                        const parkingCost = cells[8].textContent.trim();
                        const otherExp = cells[9].textContent.trim();
                        const status = cells[10].textContent.trim();
                        csv.push(`"${user}","${role}","${regHours}","${ot1_5_Hours}","${ot2_0_Hours}","${laborCost}","${travelHours}","${travelCost}","${parkingCost}","${otherExp}","${status}"`);
                    }
                });
            }
            csv.push('');


            // Pay Runs
            csv.push(`"${jobTitle} - Pay Runs"`);
            csv.push('"Pay Run ID","Period Start","Period End","Payment Date","Status","Gross Amount"');
            const payRunsRows = document.getElementById('payRunsBody').querySelectorAll('tr');
            if (payRunsRows.length === 1 && payRunsRows[0].querySelector('.spinner-border')) {
                csv.push('"Loading data..."');
            } else if (payRunsRows.length === 1 && payRunsRows[0].textContent.includes('No pay runs found')) {
                csv.push('"No pay runs found for this job."');
            } else {
                payRunsRows.forEach(row => {
                    const cols = Array.from(row.cells).map(cell => `"${cell.textContent.trim().replace(/"/g, '""')}"`);
                    csv.push(cols.join(','));
                });
            }


            // Add an empty row for separation
            csv.push('');

            // Purchase Orders
            csv.push(`"${jobTitle} - Purchase Orders"`);
            csv.push('"PO Number","Company","PO Date","Status","Subtotal","GST Amount","Total Amount"');
            const poRows = document.getElementById('purchaseOrdersBody').querySelectorAll('tr');
            if (poRows.length === 1 && poRows[0].querySelector('.spinner-border')) {
                csv.push('"Loading data..."');
            } else if (poRows.length === 1 && poRows[0].textContent.includes('No purchase orders found')) {
                csv.push('"No purchase orders found for this job."');
            } else {
                poRows.forEach(row => {
                    const cols = Array.from(row.cells).map(cell => `"${cell.textContent.trim().replace(/"/g, '""')}"`);
                    csv.push(cols.join(','));
                });
            }


            // Add an empty row for separation
            csv.push('');

            // Invoices
            csv.push(`"${jobTitle} - Invoices"`);
            csv.push('"Invoice Number","Client Company","Invoice Date","Due Date","Status","Subtotal","GST Amount","Total Amount"');
            const invoiceRows = document.getElementById('invoicesBody').querySelectorAll('tr');
            if (invoiceRows.length === 1 && invoiceRows[0].querySelector('.spinner-border')) {
                csv.push('"Loading data..."');
            } else if (invoiceRows.length === 1 && invoiceRows[0].textContent.includes('No invoices found')) {
                csv.push('"No invoices found for this job."');
            } else {
                invoiceRows.forEach(row => {
                    const cols = Array.from(row.cells).map(cell => `"${cell.textContent.trim().replace(/"/g, '""')}"`);
                    csv.push(cols.join(','));
                });
            }

            const csvContent = csv.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = `${jobTitle}_master_job_sheet.csv`;
            link.click();
            URL.revokeObjectURL(link.href);
            Swal.fire({
                icon: 'success',
                title: 'Export Complete!',
                text: 'The job sheet has been exported as a CSV file.',
                timer: 2000,
                timerProgressBar: true
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            loadJobs();
            document.getElementById('jobSelect').addEventListener('change', (e) => {
                const selectedJobID = e.target.value;
                if (selectedJobID) {
                    loadMasterJobData(selectedJobID);
                } else {
                    document.getElementById('jobDetailsCard').style.display = 'none';
                    document.getElementById('jobExpensesReportCard').style.display = 'none';
                    document.getElementById('workerCostingsCard').style.display = 'none';
                    document.getElementById('financialSummaryCard').style.display = 'none';
                    document.getElementById('jobExpensesReportBody').innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Select a job to view expenses</td></tr>';
                    document.getElementById('workerCostingsBody').innerHTML = '<tr><td colspan="11" class="text-center text-muted py-4">Select a job to view worker costings</td></tr>';
                    document.getElementById('payRunsBody').innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Select a job to view pay runs</td></tr>';
                    document.getElementById('purchaseOrdersBody').innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Select a job to view purchase orders</td></tr>';
                    document.getElementById('invoicesBody').innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">Select a job to view invoices</td></tr>';
                }
            });
        });
    </script>

<?php include_once('../components/footer.php'); ?>