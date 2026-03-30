<?php include_once('header.php'); ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

<style>
    /* Styling for job lists in employee dashboard */
    #todays-job-card .list-group,
    #tomorrows-job-card .list-group {
        max-height: 300px;
        overflow-y: auto;
    }
    #todays-job-card .list-group-item,
    #tomorrows-job-card .list-group-item {
        padding: 0.75rem 1rem;
        border: none;
        border-bottom: 1px solid rgba(0, 0, 0, 0.1);
    }
    #todays-job-card .list-group-item:last-child,
    #tomorrows-job-card .list-group-item:last-child {
        border-bottom: none;
    }
    #todays-job-card .btn-sm,
    #tomorrows-job-card .btn-sm {
        padding: 0.25rem 0.5rem;
        font-size: 0.875rem;
    }
    #todays-job-card .text-muted,
    #tomorrows-job-card .text-muted {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 200px;
    }
    .kpi-row { display: flex; flex-wrap: wrap; align-items: stretch; }
    .kpi-row .card { display: flex; flex-direction: column; justify-content: space-between; height: 100%; }
    .kpi-row .card-body { flex-grow: 1; display: flex; flex-direction: column; justify-content: space-between; }

    /* AU clock styles */
    .au-clock { text-align: right; line-height: 1.2; }
    .au-clock .tz { font-size: 0.75rem; color: var(--tblr-muted, #6c757d); display: block; }
    .au-clock .time { font-weight: 600; font-size: 1.125rem; letter-spacing: 0.02em; }
    .au-clock .date { font-size: 0.875rem; color: var(--tblr-muted, #6c757d); }

    /* Missing compliance styles */
    .chip {
        display:inline-block; padding:.15rem .5rem; border-radius:999px; font-size:.75rem;
        background:#ffe8e8; color:#b42318; border:1px solid #ffd1d1; margin:.15rem .15rem 0 0;
    }
    .badge-role{font-weight:600}
    #vcMissingTable thead th, #certMissingTable thead th { white-space: nowrap; }

    /* Wider modal for the Missing Compliance tables */
    #vcMissingModal .modal-dialog, #certMissingModal .modal-dialog { max-width: 1400px; }
    #vcMissingModal .chip[data-extra="1"], #certMissingModal .chip[data-extra="1"] { display:none; }
    #vcMissingModal .chips-wrap, #certMissingModal .chips-wrap { display:flex; flex-wrap:wrap; gap:.25rem; }
    #vcMissingModal .chips-toggle, #certMissingModal .chips-toggle { margin-top:.25rem; display:inline-block; font-size:.75rem; }
</style>

<?php
// Define roles for each dashboard
$adminRoles = ['Admin', 'Manager'];
$accountantRoles = ['Accountant'];
// Check user role from session or default to 'Employee'
$userRole = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'Employee';
$vehicleCompliance = isset($_SESSION['vehicle_compliance']) ? $_SESSION['vehicle_compliance'] : 0;
$isDirectOrSub = in_array($userRole, ['DirectEmployee', 'SubEmployee']);
$isSubcontractor = ($userRole === 'Subcontractor');
?>

<?php if (in_array($userRole, $adminRoles)): ?>
    <!-- Admin Dashboard -->
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <div class="page-pretitle">Overview</div>
                    <h2 class="page-title">Admin Dashboard</h2>
                </div>
                <!-- AU Clock (injected by JS if not present) -->
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            <!-- ROW 1: Welcome & High-Level KPIs -->
            <div class="row row-deck row-cards">
                <!-- Welcome Card -->
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column position-relative">
                            <div class="pe-none" style="position: absolute; top: 1rem; right: 3.5rem;">
                                <img src="../../dist/img/dashboard/engineer.png" alt="Engineer" style="width: 154px; height: auto;">
                            </div>
                            <h3 class="h2">
                                Welcome back,
                                <?php echo isset($_SESSION['user_first_name']) ? htmlspecialchars($_SESSION['user_first_name']) : 'Guest'; ?>!
                            </h3>
                            <h3 class="text-muted" id="notification-message">Loading alerts...</h3>
                            <div class="mt-auto">
                                <div class="subheader">Total Active Jobs</div>
                                <div class="h1" id="total-jobs">0</div>
                                <div class="text-muted mb-1" id="completion-percentage">0% Completed</div>
                                <div style="height: 30px; margin-top: 0.5rem;">
                                    <div class="progress" style="height: 10px;">
                                        <div id="progress-welcome-jobs" class="progress-bar bg-green" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- KPI Cards -->
                <div class="col-lg-6">
                    <div class="row row-cards kpi-row">
                        <!-- Row 2 (Previous Row 1 & 2 combined) -->
                        <div class="col-sm-4">
                            <div class="card">
                                <div class="card-body">
                                    <div class="subheader">Total Active Users</div>
                                    <div class="h1 mb-3" id="total-users">0</div>
                                    <span id="total-users-trend" class="text-green d-inline-flex align-items-center lh-1">0%</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="card">
                                <div class="card-body">
                                    <div class="subheader">Unassigned Jobs</div>
                                    <div class="h1 mb-3" id="unassigned-jobs">0</div>
                                    <span id="unassigned-jobs-trend" class="text-green d-inline-flex align-items-center lh-1">0%</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="card">
                                <div class="card-body">
                                    <div class="subheader">Pending Jobs</div>
                                    <div class="h1 mb-3" id="pending-jobs">0</div>
                                    <span id="pending-jobs-trend" class="text-green d-inline-flex align-items-center lh-1">0%</span>
                                </div>
                            </div>
                        </div>

                        <!-- Row 3: Certificates (Expiring, Expired) -->
                        <div class="col-sm-6">
                            <div class="card border-danger border-start-lg border-start-3 bg-danger-lt">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="subheader text-danger mb-0">Expiring Certificates</div>
                                        <a href="../admin/viewcertificates.php?filter=expiring" class="btn btn-sm btn-outline-danger" aria-label="View certificates expiring in the next 30 days">View</a>
                                    </div>
                                    <div class="h1 mb-3 text-danger" id="expiring-certs">0</div>
                                    <div class="text-muted">In next 30 days</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="card border-danger border-start-lg border-start-3 bg-danger-lt">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="subheader text-danger mb-0">Expired Certificates</div>
                                        <a href="../admin/viewcertificates.php?filter=expired" class="btn btn-sm btn-outline-danger" aria-label="View expired certificates">View</a>
                                    </div>
                                    <div class="h1 mb-3 text-danger" id="expired-certs-admin">0</div>
                                    <div class="text-muted">Past due</div>
                                </div>
                            </div>
                        </div>

                        <!-- NEW Row 4: Missing Required Certs + Missing Compliance (VC) -->
                        <!-- NEW KPI Card: Missing Required Certificates -->
                        <div class="col-sm-6">
                            <div class="card border-danger border-start-lg border-start-3 bg-danger-lt">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="subheader text-danger mb-0">Missing Required Certificates</div>
                                        <a href="#" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#certMissingModal">View</a>
                                    </div>
                                    <div class="h1 mb-1 text-danger" id="missing-required-cert-count">0</div>
                                    <div class="text-muted">Users with missing required uploads</div>
                                </div>
                            </div>
                        </div>

                        <!-- Existing KPI Card: Missing Compliance (Vehicle) - Renamed for clarity -->
                        <div class="col-sm-6">
                            <div class="card border-warning border-start-lg border-start-3 bg-warning-lt">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="subheader text-warning mb-0">Missing Vehicle Compliance</div>
                                        <a href="#" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#vcMissingModal">View</a>
                                    </div>
                                    <div class="h1 mb-1 text-warning" id="missing-compliance-count">0</div>
                                    <div class="text-muted">Users with incomplete vehicle uploads</div>
                                </div>
                            </div>
                        </div>
                        <!-- /NEW Row 4 -->

                        <!-- Row 5: Pending Jobs (Smaller width) -->

                        <div class="col-sm-8 d-none d-sm-block">
                            <!-- Spacer for visual balance on desktop -->
                        </div>
                        <!-- /Row 5 -->
                    </div>
                </div>
            </div>

            <!-- ROW 6 (Previous ROW 2): Financial, Schedule & Completed Jobs -->
            <div class="row row-deck row-cards mt-4">
                <div class="col-lg-4 col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><h3 class="card-title">Immediate Schedule</h3></div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-6">
                                    <div class="subheader">Jobs Today</div>
                                    <div id="jobs-today-list" class="list-group list-group-flush list-group-hoverable overflow-auto" style="max-height: 150px;"></div>
                                </div>
                                <div class="col-6">
                                    <div class="subheader">Jobs Tomorrow</div>
                                    <div id="jobs-tomorrow-list" class="list-group list-group-flush list-group-hoverable overflow-auto" style="max-height: 150px;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><h3 class="card-title">Financial Snapshot</h3></div>
                        <div class="card-body">
                            <div class="h4">Total Invoiced</div>
                            <div class="h2 text-purple mb-3" id="total-invoiced">$0.00</div>
                            <div class="h4">Total Purchase Orders</div>
                            <div class="h2 text-teal mb-3" id="total-po">$0.00</div>
                            <div class="h4">Total Pay Runs</div>
                            <div class="h2 text-primary" id="total-payruns">$0.00</div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <h3 class="card-title">Completed Jobs</h3>
                                <div class="ms-auto lh-1">
                                    <div class="dropdown">
                                        <a class="dropdown-toggle text-muted" id="completed-jobs-dropdown" href="#" data-bs-toggle="dropdown">Last 7 days</a>
                                        <div class="dropdown-menu dropdown-menu-end">
                                            <a class="dropdown-item active" href="#" data-period="7">Last 7 days</a>
                                            <a class="dropdown-item" href="#" data-period="30">Last 30 days</a>
                                            <a class="dropdown-item" href="#" data-period="90">Last 3 months</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center mt-4">
                                <div class="h1 me-3" id="completed-jobs">0</div>
                                <div class="flex-fill">
                                    <span id="completed-jobs-trend" class="text-green d-inline-flex align-items-center lh-1">0%</span>
                                    <div class="mt-2" style="height: 60px;">
                                        <canvas id="chart-completed-jobs"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ROW 7 (Previous ROW 3): Charts & Distributions -->
            <div class="row row-deck row-cards mt-4">
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <h3 class="card-title">Job Status</h3>
                            <div class="py-3" style="height: 18rem;">
                                <canvas id="chart-job-status"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <h3 class="card-title">Project Status</h3>
                            <div class="py-3" style="height: 18rem;">
                                <canvas id="chart-project-status"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <h3 class="card-title">User Role Distribution</h3>
                            <div class="py-3" style="height: 18rem;">
                                <canvas id="chart-user-roles"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <h3 class="card-title">Timesheet Status</h3>
                            <div style="height: 18rem;">
                                <canvas id="chart-timesheet-status"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal 1: Required Certificates — Missing Uploads (NEW) -->
            <div class="modal modal-blur fade" id="certMissingModal" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Missing Required Certificates</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="small text-muted">
                                    <span id="cert-totalUsersLabel">0</span> user(s) currently missing required uploads.
                                </div>
                                <a id="cert-exportCsvBtn" class="btn btn-outline-danger btn-sm">Export CSV</a>
                            </div>
                            <div class="table-responsive">
                                <table class="table" id="certMissingTable">
                                    <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Role</th>
                                        <th>Email</th>
                                        <th>Missing Certificates</th>
                                        <th>Missing Count</th>
                                        <th>Action</th>
                                    </tr>
                                    </thead>
                                    <tbody id="certMissingTbody">
                                    <tr><td colspan="6" class="text-muted">Loading…</td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="text-muted small">Only users with missing required certificate uploads are shown.</div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- /Modal 1 -->

            <!-- Modal 2: Vehicle Compliance — Missing Uploads (EXISTING) -->
            <div class="modal modal-blur fade" id="vcMissingModal" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Missing Vehicle Compliance Uploads</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="small text-muted">
                                    <span id="vc-totalUsersLabel">0</span> user(s) with <span id="vc-incompleteLabel">0</span> incomplete uploads.
                                </div>
                                <a id="vc-exportCsvBtn" class="btn btn-outline-warning btn-sm">Export CSV</a>
                            </div>
                            <div class="table-responsive">
                                <table class="table" id="vcMissingTable">
                                    <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Role</th>
                                        <th>Email</th>
                                        <th>Compliance Status</th>
                                        <th>Missing Fields</th>
                                        <th>Missing Count</th>
                                        <th>Last Upload</th>
                                        <th>Action</th>
                                    </tr>
                                    </thead>
                                    <tbody id="vcMissingTbody">
                                    <tr><td colspan="8" class="text-muted">Loading…</td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="text-muted small">Only users with missing items are shown. Required fields are enforced in backend.</div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- /Modal 2 -->
        </div>
    </div>
<?php else: ?>
    <!-- Employee Dashboard -->
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <div class="page-pretitle">Overview</div>
                    <h2 class="page-title">
                        Welcome back, <?php echo isset($_SESSION['user_first_name']) ? htmlspecialchars($_SESSION['user_first_name']) : 'Employee'; ?>!
                    </h2>
                </div>
                <!-- AU Clock (injected by JS if not present) -->
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            <div class="row row-deck row-cards">
                <div class="col-lg-8">
                    <div class="row row-cards">
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-header"><h3 class="card-title">Today's Work</h3></div>
                                <div class="card-body d-flex flex-column" id="todays-job-card"></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-header"><h3 class="card-title">Tomorrow's Work</h3></div>
                                <div class="card-body d-flex flex-column" id="tomorrows-job-card"></div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header"><h3 class="card-title">Your Week Ahead</h3></div>
                                <div class="card-body"><div style="height: 16rem;"><canvas id="chart-weekly-schedule"></canvas></div></div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header"><h3 class="card-title">Quick Actions</h3></div>
                                <div class="card-body">
                                    <?php
                                    $basePath = '';
                                    $showCertificates = false;

                                    switch ($userRole) {
                                        case 'DirectEmployee':
                                            $basePath = '../employee/';
                                            $showCertificates = true;
                                            break;
                                        case 'SubEmployee':
                                            $basePath = '../subemployee/';
                                            $showCertificates = true;
                                            break;
                                        case 'LabourEmployee':
                                            $basePath = '../labouremployee/';
                                            break;
                                        case 'Subcontractor':
                                            $basePath = '../subcontractor/';
                                            break;
                                    }
                                    ?>

                                    <?php if ($basePath): ?>
                                        <div class="row g-2">
                                            <div class="col-sm-4">
                                                <a href="<?= $basePath ?>timesheet.php" class="btn btn-primary w-100">Submit New Timesheet</a>
                                            </div>
                                            <div class="col-sm-4">
                                                <a href="<?= $basePath ?>chat.php" class="btn btn-outline-secondary w-100">Go to My Messages</a>
                                            </div>
                                            <?php if ($showCertificates): ?>
                                                <div class="col-sm-4">
                                                    <a href="<?= $basePath ?>certificates.php" class="btn btn-outline-info w-100">Manage Certificates</a>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="row row-cards" id="right-column-cards">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <div class="subheader">Your Company</div>
                                    <div class="h1" id="company-name">Loading...</div>
                                    <div class="text-muted" id="user-role"></div>
                                </div>
                            </div>
                        </div>

                        <?php if (!$isDirectOrSub && !$isSubcontractor): ?>
                            <div class="col-12">
                                <div class="card" id="earnings-card">
                                    <div class="card-body">
                                        <div class="subheader" id="earnings-subheader">Last Paycheck Summary</div>
                                        <div class="h1" id="earnings-amount">$0.00</div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-muted" id="earnings-date">No recent payments</span>
                                            <a href="/payslips.php" class="card-link">View History</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- NEW: Missing Required Certificates Card (for all employees who manage certificates) -->
                        <?php if ($showCertificates): ?>
                            <div class="col-12">
                                <div class="card card-inactive" id="missing-required-certs-card">
                                    <div class="card-body">
                                        <div class="subheader text-danger">Missing Required Certificates</div>
                                        <div class="d-flex align-items-center">
                                            <span class="badge me-2" id="cert-compliance-badge"></span>
                                            <span id="cert-compliance-message">Checking status...</span>
                                        </div>
                                        <a href="<?= $basePath ?>certificates.php" class="btn btn-outline-danger w-100 mt-3" id="cert-upload-btn">Upload Documents</a>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        <!-- END NEW -->

                        <?php if ($vehicleCompliance && in_array($userRole, ['DirectEmployee', 'SubEmployee', 'LabourEmployee'])): ?>
                            <div class="col-12">
                                <div class="card" id="compliance-card">
                                    <div class="card-body">
                                        <div class="subheader">Vehicle Compliance</div>
                                        <div class="d-flex align-items-center">
                                            <span class="badge me-2" id="compliance-badge"></span>
                                            <span id="compliance-message">Checking status...</span>
                                        </div>
                                        <a href="../employee/monthlyVerification.php" class="btn btn-outline-primary w-100 mt-3">Upload Documents</a>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="col-12">
                            <div class="card" id="weekly-hours-card">
                                <div class="card-body">
                                    <div class="subheader">Approved Hours (This Week)</div>
                                    <div class="h1" id="weekly-hours">0h</div>
                                    <a href="./timesheet.php" class="card-link">View Timesheets</a>
                                </div>
                            </div>
                        </div>

                        <?php if ($isDirectOrSub): ?>
                            <div class="col-sm-6">
                                <div class="card card-inactive border-danger border-start-lg border-start-3 bg-danger-lt" id="expiring-certs-card">
                                    <div class="card-body">
                                        <div class="subheader text-danger">Expiring Certificates</div>
                                        <div class="h1 mb-3 text-danger" id="expiring-certs">0</div>
                                        <div class="text-muted">In next 30 days</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="card card-inactive border-danger border-start-lg border-start-3 bg-danger-lt" id="expired-certs-card">
                                    <div class="card-body">
                                        <div class="subheader text-danger">Expired Certificates</div>
                                        <div class="h1 mb-3 text-danger" id="expired-certs">0</div>
                                        <div class="text-muted">Past due</div>
                                    </div>
                                </div>
                            </div>
                        <?php elseif (!$isSubcontractor): ?>
                            <div class="col-12">
                                <div class="card card-inactive border-danger border-start-lg border-start-3 bg-danger-lt" id="expiring-certs-card">
                                    <div class="card-body">
                                        <div class="subheader text-danger">Expiring Certificates</div>
                                        <div class="h1 mb-3 text-danger" id="expiring-certs">0</div>
                                        <div class="text-muted">In next 30 days</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="card card-inactive border-danger border-start-lg border-start-3 bg-danger-lt" id="expired-certs-card">
                                    <div class="card-body">
                                        <div class="subheader text-danger">Expired Certificates</div>
                                        <div class="h1 mb-3 text-danger" id="expired-certs">0</div>
                                        <div class="text-muted">Past due</div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        let weeklyChart = null;
        let charts = {};
        const currencyFormatter = new Intl.NumberFormat('en-AU', { style: 'currency', currency: 'AUD' });

        const AU_TZ = 'Australia/Sydney';
        function mountAUClock() {
            const headerRow = document.querySelector('.page-header .container-xl .row.g-2.align-items-center');
            if (!headerRow || headerRow.querySelector('.au-clock-wrapper')) return;
            const col = document.createElement('div');
            col.className = 'col-auto ms-auto au-clock-wrapper';
            col.innerHTML = `
                    <div class="au-clock">
                        <span class="tz">Australia/Sydney</span>
                        <div class="time" id="au-time">--:--</div>
                        <div class="date" id="au-date">Loading date...</div>
                    </div>
                `;
            headerRow.appendChild(col);
        }
        function updateAUClock() {
            const timeEl = document.getElementById('au-time');
            const dateEl = document.getElementById('au-date');
            if (!timeEl || !dateEl) return;
            const now = new Date();
            const time = now.toLocaleTimeString('en-AU', { hour: '2-digit', minute: '2-digit', hour12: true, timeZone: AU_TZ }).toLowerCase().replace(':', '.').replace(' ', '');
            const date = now.toLocaleDateString('en-AU', { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric', timeZone: AU_TZ });
            timeEl.textContent = time; dateEl.textContent = date;
        }
        function startAUClock() {
            updateAUClock();
            const now = new Date();
            const msUntilNextMinute = (60 - now.getSeconds()) * 1000 - now.getMilliseconds();
            setTimeout(() => { updateAUClock(); setInterval(updateAUClock, 60000); }, Math.max(msUntilNextMinute, 0));
        }
        mountAUClock(); startAUClock();

        function hasTZInfo(s) { return /[Zz]|[+\-]\d{2}(:?\d{2})?$/.test(s); }
        function formatPartsToAULower(h24, m) { const ampm = h24 >= 12 ? 'pm' : 'am'; let h12 = h24 % 12; if (h12 === 0) h12 = 12; const mm = String(m).padStart(2,'0'); return `${h12}.${mm}${ampm}`; }
        function formatNaiveToAULocal(ts) {
            const str = String(ts).trim();
            let m = str.match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})(?::(\d{2}))?$/);
            if (m) { return formatPartsToAULower(parseInt(m[4],10), parseInt(m[5],10)); }
            m = str.match(/^(\d{2}):(\d{2})(?::(\d{2}))?$/);
            if (m) { return formatPartsToAULower(parseInt(m[1],10), parseInt(m[2],10)); }
            return str;
        }
        function formatTimeFromServer(ts) {
            if (!ts) return 'Not specified';
            const s = String(ts).trim().replace(/\s+/g, ' ');
            if (!hasTZInfo(s)) return formatNaiveToAULocal(s);
            const d = new Date(s); if (isNaN(d.getTime())) return 'Not specified';
            const t = d.toLocaleTimeString('en-AU', { hour: 'numeric', minute: '2-digit', hour12: true, timeZone: AU_TZ }).toLowerCase();
            return t.replace(':', '.').replace(' ', '');
        }
        function formatDateFromServer(ts, options = { year: 'numeric', month: 'short', day: 'numeric' }) {
            if (!ts) return 'N/A';
            const s = String(ts).trim();
            const m = s.match(/^(\d{4})-(\d{2})-(\d{2})/);
            if (!hasTZInfo(s) && m) {
                const dateOnly = `${m[1]}-${m[2]}-${m[3]}T00:00:00Z`;
                const d = new Date(dateOnly);
                return d.toLocaleDateString('en-AU', options);
            }
            const d = new Date(s); if (isNaN(d.getTime())) return 'N/A';
            return d.toLocaleDateString('en-AU', Object.assign({}, options, { timeZone: AU_TZ }));
        }
        function escapeHtml(str) {
            if (str === undefined || str === null) return '';
            return String(str).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/'/g,'&#39;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
        }
        const setText = (id, text) => { const el = document.getElementById(id); if (el) el.textContent = text; };

        const hideCardsForLabourEmployee = (role) => {
            if (role === 'LabourEmployee') {
                const earningsCard = document.getElementById('earnings-card');
                const complianceCard = document.getElementById('compliance-card');
                const expiringCertsCard = document.getElementById('expiring-certs-card');
                const expiredCertsCard = document.getElementById('expired-certs-card');
                const weeklyHoursCard = document.getElementById('weekly-hours-card');
                const rightColumnCards = document.getElementById('right-column-cards');
                if (earningsCard) earningsCard.style.display = 'none';
                if (complianceCard) complianceCard.style.display = 'none';
                if (expiringCertsCard) expiringCertsCard.style.display = 'none';
                if (expiredCertsCard) expiredCertsCard.style.display = 'none';
                if (weeklyHoursCard && rightColumnCards) {
                    if (rightColumnCards.firstChild !== weeklyHoursCard.parentElement) {
                        rightColumnCards.insertBefore(weeklyHoursCard.parentElement, rightColumnCards.firstChild);
                    }
                }
            }
        };

        const populateJobCard = (cardId, jobs) => {
            const cardBody = document.getElementById(cardId);
            if (!cardBody) return;
            if (jobs && jobs.length > 0) {
                cardBody.innerHTML = `
            <div class="list-group list-group-flush">
                ${jobs.map(job => `
                    <div class="list-group-item">
                        <div class="d-flex align-items-center">
                            <div class="flex-grow-1">
                                <h4 class="h5 mb-1">${escapeHtml(job.title)}</h4>
                                <div class="d-flex align-items-center mt-1">
                                    <div class="text-muted me-3">${escapeHtml(job.address || 'No address provided')}</div>
                                    <div class="d-flex align-items-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-clock" width="20" height="20" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                            <path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0 -18 0" />
                                            <path d="M12 7v5l3 3" />
                                        </svg>
                                        <span class="ms-2">Start: <strong>${job.startTime ? escapeHtml(formatTimeFromServer(job.startTime)) : 'Not specified'}</strong></span>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <a href="../employee/viewjob.php?jobID=${encodeURIComponent(job.jobID)}" class="btn btn-sm btn-primary">View</a>
                            </div>
                        </div>
                    </div>
                `).join('')}
            </div>`;
            } else {
                cardBody.innerHTML = `
            <div class="text-center text-muted h-100 d-flex flex-column justify-content-center align-items-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-coffee" width="48" height="48" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                    <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                    <path d="M3 14c.83 .642 2.077 1 3.5 1h7c1.423 0 2.67 -.358 3.5 -1" />
                    <path d="M8 3a2.4 2.4 0 0 0 -1 2a2.4 2.4 0 0 0 1 2h8a2.4 2.4 0 0 0 1 -2a2.4 2.4 0 0 0 -1 -2h-8z" />
                    <path d="M3 10h18v4h-18z" />
                </svg>
                <p class="mt-2">No jobs scheduled. Enjoy your day!</p>
            </div>`;
            }
        };

        const renderWeeklyScheduleChart = (summaryData) => {
            const ctx = document.getElementById('chart-weekly-schedule');
            if (!ctx) return;
            if (weeklyChart) weeklyChart.destroy();
            weeklyChart = new Chart(ctx.getContext('2d'), {
                type: 'bar',
                data: { labels: summaryData.labels, datasets: [{ label: 'Assigned Jobs', data: summaryData.data, backgroundColor: '#206bc4', borderRadius: 4 }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display:false }, tooltip: { callbacks: { label:(c)=>`${c.parsed.y} job(s)` } } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
            });
        };

        function updateTrendElement(element, value) {
            if (!element) return;
            const isPositive = value >= 0;
            const colorClass = isPositive ? 'text-green' : 'text-red';
            const icon = isPositive
                ? '<svg xmlns="http://www.w3.org/2000/svg" class="icon ms-1" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M3 17l6 -6l4 4l8 -8"/></svg>'
                : '<svg xmlns="http://www.w3.org/2000/svg" class="icon ms-1" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M3 7l6 6l4 -4l8 8"/></svg>';
            element.className = `${colorClass} d-inline-flex align-items-center lh-1`;
            element.innerHTML = `${escapeHtml(String(value))}% ${icon}`;
        }

        function populateJobList(elementId, jobs) {
            const container = document.getElementById(elementId);
            if (!container) return;
            let normalized = jobs;
            if (!Array.isArray(normalized)) {
                if (jobs && typeof jobs === 'object') {
                    if (Array.isArray(jobs.todaysJobsList)) normalized = jobs.todaysJobsList;
                    else if (Array.isArray(jobs.todays_jobs)) normalized = jobs.todays_jobs;
                    else if (Array.isArray(jobs.jobs)) normalized = jobs.jobs;
                } else { normalized = []; }
            }
            if (!normalized || normalized.length === 0) {
                container.innerHTML = '<div class="text-muted mt-2">No jobs scheduled.</div>';
                return;
            }
            container.classList.add('list-group', 'list-group-flush', 'list-group-hoverable');
            const itemsHtml = normalized.map(job => {
                const startTimeRaw = job.startTime || job.start_time || job.scheduled_start || job.start_datetime || job.time;
                const startTimeText = startTimeRaw ? formatTimeFromServer(startTimeRaw) : '';
                const address = job.address || job.location || '';
                const title = job.title || job.jobTitle || job.name || 'Untitled job';
                const jid = job.jobID || job.jobId || job.id || job.job_id || '';
                return `
                        <a href="../admin/viewjob.php?jobID=${encodeURIComponent(jid)}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" title="${escapeHtml(title)}">
                            <div class="text-truncate">
                                <span class="fw-semibold">${escapeHtml(title)}</span>
                                ${address ? `<div class="text-muted small mt-1 text-truncate">${escapeHtml(address)}</div>` : ''}
                            </div>
                            <div class="text-end ms-3" style="min-width: 6rem;">
                                ${startTimeText ? `<div class="small text-muted">Start</div><div class="fw-semibold">${escapeHtml(startTimeText)}</div>` : `<div class="small text-muted">No time</div>`}
                            </div>
                        </a>`;
            }).join('');
            container.innerHTML = itemsHtml;
        }

        function renderWelcomeJobsChart(distData) {
            const completed = distData.Completed || 0;
            const pending = distData.Pending || 0;
            const total = completed + pending;
            const completionPercentage = total > 0 ? Math.round((completed / total) * 100) : 0;
            const percentageElement = document.getElementById('completion-percentage');
            const progressBar = document.getElementById('progress-welcome-jobs');
            if (percentageElement) percentageElement.textContent = `${completionPercentage}% Completed`;
            if (progressBar) { progressBar.style.width = `${completionPercentage}%`; progressBar.setAttribute('aria-valuenow', completionPercentage); }
        }

        function renderChart(chartId, config) {
            if (charts[chartId]) charts[chartId].destroy();
            const ctx = document.getElementById(chartId)?.getContext('2d');
            if (ctx) charts[chartId] = new Chart(ctx, config);
        }
        function renderCompletedJobsChart(dailyData) {
            renderChart('chart-completed-jobs', {
                type: 'line',
                data: {
                    labels: dailyData.labels,
                    datasets: [{
                        label: 'Completed',
                        data: dailyData.counts,
                        borderColor: '#2fb344',
                        backgroundColor: 'rgba(47, 179, 68, 0.1)',
                        fill: true, tension: 0.3, pointRadius: 0, borderWidth: 2
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { x: { display:false }, y: { display:false } }, plugins: { legend: { display:false }, tooltip: { enabled:false } }, elements: { point: { radius:0 } } }
            });
        }
        function renderJobStatusChart(distData) {
            renderChart('chart-job-status', {
                type: 'doughnut',
                data: { labels: ['Pending', 'In Progress', 'Completed', 'Cancelled'], datasets: [{ data: [distData.Pending, distData.InProgress, distData.Completed, distData.Cancelled], backgroundColor: ['#f7a400','#206bc4','#2fb344','#d63939'] }] },
                options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'bottom' } } }
            });
        }
        function renderProjectStatusChart(distData) {
            renderChart('chart-project-status', {
                type: 'pie',
                data: { labels: ['Active','Completed','On-Hold','Cancelled'], datasets: [{ data: [distData.Active, distData.Completed, distData.OnHold, distData.Cancelled], backgroundColor: ['#206bc4','#2fb344','#f7a400','#d63939'] }] },
                options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'bottom' } } }
            });
        }
        function renderUserRolesChart(distData) {
            renderChart('chart-user-roles', {
                type: 'pie',
                data: { labels: ['Admin','Direct','Sub','Manager','Subcontractor','Accountant'], datasets: [{ data:[distData.Admin, distData.DirectEmployee, distData.SubEmployee, distData.Manager, distData.Subcontractor, distData.Accountant], backgroundColor:['#206bc4','#28a745','#ffc107','#17a2b8','#dc3545','#6c757d'] }] },
                options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'bottom', labels:{ padding:10 } } } }
            });
        }
        function renderTimesheetStatusChart(distData) {
            renderChart('chart-timesheet-status', {
                type: 'bar',
                data: { labels: ['Draft','Submitted','Approved','Rejected','Payroll','PO'], datasets: [{ data:[distData.Draft, distData.Submitted, distData.Approved, distData.Rejected, distData.ProcessedForPayroll, distData.ProcessedForPO], backgroundColor:['#6c757d','#f7a400','#2fb344','#d63939','#17a2b8','#4267b2'] }] },
                options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{ display:false } } }
            });
        }

        // Helper function to escape HTML
        function esc(s){ return (s ?? '').toString().replace(/[&<>"']/g, m=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;', "'":'&#39;' }[m])); }

        // Refactored/Renamed Vehicle Compliance Missing function
        (function initVehicleComplianceMissing(){
            const API = '../../operations/dashboard_operations.php?action=getVehicleComplianceGaps';

            const tbody = document.getElementById('vcMissingTbody');
            const totalUsersLabel = document.getElementById('vc-totalUsersLabel');
            const incompleteLabel = document.getElementById('vc-incompleteLabel');
            const exportCsvBtn = document.getElementById('vc-exportCsvBtn');
            const kpiCountEl = document.getElementById('missing-compliance-count');
            const modalEl = document.getElementById('vcMissingModal');

            const SHOW_FIRST = 5;
            let incompleteRows = [];


            function render(rows){
                if(!tbody) return;
                if(!rows.length){
                    tbody.innerHTML = '<tr><td colspan="8" class="text-muted">No users with missing items.</td></tr>';
                    if (totalUsersLabel) totalUsersLabel.textContent = 0;
                    if (incompleteLabel) incompleteLabel.textContent = 0;
                    return;
                }

                const html = rows.map((r, idx)=>{
                    const name = `${r.first_name||''} ${r.last_name||''}`.trim() || '(no name)';
                    const miss = Array.isArray(r.missing_fields) ? r.missing_fields : [];

                    const chips = miss.map((f, i)=>`<span class="chip"${i>=SHOW_FIRST ? ' data-extra="1"' : ''}>${esc(f)}</span>`).join('');
                    const hasExtra = miss.length > SHOW_FIRST;
                    const rowId = `vc-row-${r.userID || idx}`;

                    const vc = r.vehicle_compliance ? '<span class="badge bg-green-lt">Enabled</span>' : '<span class="badge bg-secondary">Disabled</span>';
                    const lastUp = r.last_upload_at ? new Date(r.last_upload_at).toLocaleString() : '—';
                    const profileUrl = `viewuser.php?id=${encodeURIComponent(r.userID)}`;
                    // Note: Linking to monthlyVerification is not applicable for Admin/Manager view, only for Employee/SubEmployee view. We link to the profile.

                    return `<tr id="${rowId}">
                    <td><a href="${profileUrl}" class="fw-bold">${esc(name)}</a></td>
                    <td><span class="badge-role">${esc(r.role||'')}</span></td>
                    <td>${esc(r.email||'')}</td>
                    <td>${vc}</td>
                    <td>
                      <div class="chips-wrap">
                        ${chips}
                        ${hasExtra ? `<button class="btn btn-link p-0 ms-1 chips-toggle" data-row="${rowId}" type="button">Show all</button>` : ''}
                      </div>
                    </td>
                    <td>${esc(r.missing_count)}</td>
                    <td>${esc(lastUp)}</td>
                    <td>
                      <div class="btn-list">
                        <a class="btn btn-sm btn-outline-secondary" href="${profileUrl}">Profile</a>
                      </div>
                    </td>
                  </tr>`;
                }).join('');
                tbody.innerHTML = html;

                const total = rows.length;
                if (totalUsersLabel) totalUsersLabel.textContent = total;
                if (incompleteLabel) incompleteLabel.textContent = total;

                tbody.querySelectorAll('.chips-toggle').forEach(btn=>{
                    btn.addEventListener('click', (e)=>{
                        const rowSel = e.currentTarget.getAttribute('data-row');
                        const row = document.getElementById(rowSel);
                        if (!row) return;
                        const extras = row.querySelectorAll('.chip[data-extra="1"]');
                        const isHidden = extras.length && extras[0].style.display !== 'inline-block';
                        extras.forEach(el => el.style.display = isHidden ? 'inline-block' : 'none');
                        e.currentTarget.textContent = isHidden ? 'Show less' : 'Show all';
                    });
                });
            }

            async function fetchIncomplete(){
                try{
                    const url = API + '&onlyEnabled=1';
                    const res = await fetch(url);
                    const data = await res.json();
                    if (!data.success) throw new Error(data.error || 'Unknown error');
                    // Only show users with compliance enabled AND missing counts > 0
                    const rows = (data.rows || []).filter(r => Number(r.vehicle_compliance) === 1 && Number(r.missing_count || 0) > 0);
                    return rows;
                }catch(err){
                    console.error(err);
                    return null;
                }
            }

            // Update KPI on page load
            (async () => {
                const rows = await fetchIncomplete();
                if (rows === null) {
                    if (kpiCountEl) kpiCountEl.textContent = '—';
                    return;
                }
                incompleteRows = rows;
                const count = rows.length;
                if (kpiCountEl) kpiCountEl.textContent = count;
            })();

            // Load & render when modal opens
            if (modalEl) {
                modalEl.addEventListener('show.bs.modal', async () => {
                    if (tbody) tbody.innerHTML = '<tr><td colspan="8" class="text-muted">Loading…</td></tr>';
                    const rows = await fetchIncomplete();
                    if (rows === null) {
                        if (tbody) tbody.innerHTML = '<tr><td colspan="8" class="text-danger">Failed to load data.</td></tr>';
                        return;
                    }
                    incompleteRows = rows;
                    render(incompleteRows);
                });
            }

            // CSV export (only the incomplete list shown)
            function toCsv(rows){
                const headers = ['userID','first_name','last_name','email','role','vehicle_compliance','missing_count','missing_fields','last_upload_at','expiry_date'];
                const lines = [headers.join(',')];
                rows.forEach(r=>{
                    const mf = (r.missing_fields||[]).join('|');
                    const vals = [
                        r.userID, r.first_name||'', r.last_name||'', r.email||'', r.role||'',
                        1, r.missing_count||0, mf, r.last_upload_at||'', r.expiry_date||''
                    ].map(v=>{
                        const s = (v??'').toString();
                        return /[",\n]/.test(s) ? `"${s.replace(/"/g,'""')}"` : s;
                    });
                    lines.push(vals.join(','));
                });
                return lines.join('\n');
            }
            exportCsvBtn?.addEventListener('click', ()=>{
                const csv = toCsv(incompleteRows || []);
                const blob = new Blob([csv], {type:'text/csv;charset=utf-8;'});
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url; a.download = `vehicle_compliance_incomplete_${Date.now()}.csv`;
                document.body.appendChild(a); a.click(); document.body.removeChild(a);
                URL.revokeObjectURL(url);
            });
        })();

        /**
         * Required Certificates Missing — Modal + KPI (NEW LOGIC - ADMIN ONLY)
         */
        (function initRequiredCertificatesMissingAdmin(){
            // Admin elements
            const tbody = document.getElementById('certMissingTbody');
            const totalUsersLabel = document.getElementById('cert-totalUsersLabel');
            const exportCsvBtn = document.getElementById('cert-exportCsvBtn');
            const kpiCountEl = document.getElementById('missing-required-cert-count');
            const modalEl = document.getElementById('certMissingModal');

            const SHOW_FIRST = 3;
            let incompleteRows = [];

            function render(rows){
                if(!tbody) return;
                if(!rows.length){
                    tbody.innerHTML = '<tr><td colspan="6" class="text-muted">No users with missing required certificates.</td></tr>';
                    if (totalUsersLabel) totalUsersLabel.textContent = 0;
                    return;
                }

                const html = rows.map((r, idx)=>{
                    const name = `${r.first_name||''} ${r.last_name||''}`.trim() || '(no name)';
                    const miss = Array.isArray(r.missingCertificates) ? r.missingCertificates : [];

                    const chips = miss.map((c, i)=>`<span class="chip"${i>=SHOW_FIRST ? ' data-extra="1"' : ''}>${esc(c.name)}</span>`).join('');
                    const hasExtra = miss.length > SHOW_FIRST;
                    const rowId = `cert-row-${r.userID || idx}`;
                    const missingCount = esc(r.missingCount);

                    const profileUrl = `viewuser.php?id=${encodeURIComponent(r.userID)}`;
                    const uploadUrl = `../admin/viewcertificates.php?filter=user&userID=${encodeURIComponent(r.userID)}`;

                    return `<tr id="${rowId}">
                    <td><a href="${profileUrl}" class="fw-bold">${esc(name)}</a></td>
                    <td><span class="badge-role">${esc(r.role||'')}</span></td>
                    <td>${esc(r.email||'')}</td>
                    <td>
                      <div class="chips-wrap">
                        ${chips}
                        ${hasExtra ? `<button class="btn btn-link p-0 ms-1 chips-toggle" data-row="${rowId}" type="button">Show all</button>` : ''}
                      </div>
                    </td>
                    <td>${missingCount}</td>
                    <td>
                      <div class="btn-list">
                        <a class="btn btn-sm btn-outline-danger" href="${uploadUrl}">View/Upload</a>
                        <a class="btn btn-sm btn-outline-secondary" href="${profileUrl}">Profile</a>
                      </div>
                    </td>
                  </tr>`;
                }).join('');
                tbody.innerHTML = html;

                const total = rows.length;
                if (totalUsersLabel) totalUsersLabel.textContent = total;

                tbody.querySelectorAll('.chips-toggle').forEach(btn=>{
                    btn.addEventListener('click', (e)=>{
                        const rowSel = e.currentTarget.getAttribute('data-row');
                        const row = document.getElementById(rowSel);
                        if (!row) return;
                        const extras = row.querySelectorAll('.chip[data-extra="1"]');
                        const isHidden = extras.length && extras[0].style.display !== 'inline-block';
                        extras.forEach(el => el.style.display = isHidden ? 'inline-block' : 'none');
                        e.currentTarget.textContent = isHidden ? 'Show less' : 'Show all';
                    });
                });
            }

            // Only run KPI/Modal logic if Admin/Manager roles
            const userRole = '<?php echo $userRole; ?>';
            if (['Admin', 'Manager'].includes(userRole)) {
                // Load & render when modal opens - use pre-fetched data
                if (modalEl) {
                    modalEl.addEventListener('show.bs.modal', () => {
                        if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="text-muted">Loading…</td></tr>';
                        const rows = window.certMissingData || [];
                        incompleteRows = rows;
                        render(rows);
                        if (rows === null || rows.length === 0) {
                            if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="text-danger">No data available.</td></tr>';
                        }
                    });
                }

                // CSV export
                function toCsv(rows){
                    const headers = ['userID','first_name','last_name','email','role','missing_count','missing_certificate_names'];
                    const lines = [headers.join(',')];
                    rows.forEach(r=>{
                        const certNames = (r.missingCertificates||[]).map(c => c.name).join('|');
                        const vals = [
                            r.userID, r.first_name||'', r.last_name||'', r.email||'', r.role||'',
                            r.missingCount||0, certNames
                        ].map(v=>{
                            const s = (v??'').toString();
                            return /[",\n]/.test(s) ? `"${s.replace(/"/g,'""')}"` : s;
                        });
                        lines.push(vals.join(','));
                    });
                    return lines.join('\n');
                }
                exportCsvBtn?.addEventListener('click', ()=>{
                    const csv = toCsv(window.certMissingData || []);
                    const blob = new Blob([csv], {type:'text/csv;charset=utf-8;'});
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url; a.download = `missing_required_certificates_${Date.now()}.csv`;
                    document.body.appendChild(a); a.click(); document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                });
            }
        })();

        // Main dashboard loader
        const loadDashboard = async () => {
            try {
                const response = await fetch('../../operations/employee_dashboard_operations.php?action=getEmployeeDashboardData');
                if (!response.ok) throw new Error(`Network response was not ok, status: ${response.status}`);
                const data = await response.json();
                if (!data.success) throw new Error(data.error || 'The server returned an error.');

                const userRole = data.userInfo.role || '<?php echo $userRole; ?>';
                if (['Admin', 'Manager'].includes(userRole)) {
                    const adminResponse = await fetch('../../operations/dashboard_operations.php?action=getDashboardData');
                    if (!adminResponse.ok) throw new Error(`HTTP error! status: ${adminResponse.status}`);
                    const adminData = await adminResponse.json();
                    if (!adminData.success) throw new Error(adminData.error || 'Failed to load admin dashboard data');

                    const notificationsText = `You have ${adminData.notifications || 0} new notification${(adminData.notifications || 0) !== 1 ? 's' : ''}`;
                    const messagesText = `${adminData.unreadMessages || 0} new message${(adminData.unreadMessages || 0) !== 1 ? 's' : ''}`;
                    setText('notification-message', `${notificationsText} and ${messagesText}.`);

                    const todays = adminData.todaysJobsList || adminData.todays_jobs || adminData.jobsToday || adminData.todays || adminData.todayJobs || adminData.jobs_today || [];
                    const tomorrows = adminData.tomorrowsJobsList || adminData.tomorrows_jobs || adminData.jobsTomorrow || adminData.tomorrowJobs || adminData.jobs_tomorrow || [];

                    populateJobList('jobs-today-list', todays);
                    populateJobList('jobs-tomorrow-list', tomorrows);

                    setText('total-jobs', adminData.totalJobs || 0);
                    setText('total-users', adminData.totalUsers || 0);
                    setText('unassigned-jobs', adminData.unassignedJobs || 0);
                    setText('expiring-certs', adminData.expiringCertificates || 0);
                    setText('expired-certs-admin', adminData.expiredCertificates || 0);

                    // NEW KPI
                    setText('missing-required-cert-count', adminData.missingRequiredCertificateCount || 0);

                    // NEW: Pre-fetch rows for cert missing modal
                    window.certMissingData = adminData.missingRequiredCertificateUsers || [];

                    setText('pending-jobs', adminData.pendingJobs || 0);
                    setText('completed-jobs', adminData.completedJobsCount || 0);

                    updateTrendElement(document.getElementById('total-users-trend'), adminData.totalUsersTrend || 0);
                    updateTrendElement(document.getElementById('unassigned-jobs-trend'), adminData.unassignedJobsTrend || 0);
                    updateTrendElement(document.getElementById('pending-jobs-trend'), adminData.pendingJobsTrend || 0);
                    updateTrendElement(document.getElementById('completed-jobs-trend'), adminData.completedJobsTrend || 0);

                    setText('total-invoiced', currencyFormatter.format((adminData.financialSummary && adminData.financialSummary.totalInvoiced) || 0));
                    setText('total-po', currencyFormatter.format((adminData.financialSummary && adminData.financialSummary.totalPO) || 0));
                    setText('total-payruns', currencyFormatter.format((adminData.financialSummary && adminData.financialSummary.totalPayRuns) || 0));

                    renderWelcomeJobsChart(adminData.jobStatusDistribution || {});
                    renderCompletedJobsChart((adminData.completedJobsDaily) || { labels: [], counts: [] });
                    renderJobStatusChart(adminData.jobStatusDistribution || {});
                    renderProjectStatusChart(adminData.projectStatusDistribution || {});
                    renderUserRolesChart(adminData.userRoleDistribution || {});
                    renderTimesheetStatusChart(adminData.timesheetStatusDistribution || {});

                    setupFilterDropdown('completed-jobs-dropdown', 'getCompletedJobs');
                } else if (userRole === 'Accountant') {
                    // ... Accountant logic remains the same ...
                    const accountantResponse = await fetch('../../operations/dashboard_operations.php?action=getDashboardData');
                    if (!accountantResponse.ok) throw new Error(`HTTP error! status: ${accountantResponse.status}`);
                    const accountantData = await accountantResponse.json();
                    if (!accountantData.success) throw new Error(accountantData.error || 'Failed to load accountant dashboard data');

                    setText('totalInvoiced', currencyFormatter.format((accountantData.financialSummary && accountantData.financialSummary.totalInvoiced) || 0));
                    setText('totalPO', currencyFormatter.format((accountantData.financialSummary && accountantData.financialSummary.totalPO) || 0));
                    setText('totalPayRuns', currencyFormatter.format((accountantData.financialSummary && accountantData.financialSummary.totalPayRuns) || 0));
                    setText('outstandingPO', currencyFormatter.format((accountantData.financials && accountantData.financials.outstandingPOAmount) || 0));
                    setText('outstandingPOCount', (accountantData.financials && accountantData.financials.outstandingPOCount) || 0);

                    if (typeof Chart !== 'undefined') { renderPOStatusChart(accountantData.financials || { poStatusDistribution: {} }); }
                    const payRunsResponse = await fetch('../../operations/dashboard_operations.php?action=getRecentPayRuns&limit=5');
                    if (!payRunsResponse.ok) throw new Error(`HTTP error! status: ${payRunsResponse.status}`);
                    const payRunsData = await payRunsResponse.json();
                    if (payRunsData.success) { populatePayRunsTable(payRunsData.payRuns || []); }

                    const poResponse = await fetch('../../operations/dashboard_operations.php?action=getRecentPurchaseOrders&limit=5');
                    if (!poResponse.ok) throw new Error(`HTTP error! status: ${poResponse.status}`);
                    const poData = await poResponse.json();
                    if (poData.success) { populatePurchaseOrdersTable(poData.purchaseOrders || []); }

                } else {
                    // Employee Dashboard Logic
                    populateJobCard('todays-job-card', data.todaysJobsList || data.todays_jobs || data.jobsToday || []);
                    populateJobCard('tomorrows-job-card', data.tomorrowsJobsList || data.tomorrows_jobs || data.jobsTomorrow || []);
                    const amountEl = document.getElementById('earnings-amount');
                    const dateEl = document.getElementById('earnings-date');
                    const subheaderEl = document.getElementById('earnings-subheader');
                    const earningsData = data.earningsSummary || {};
                    if (amountEl && dateEl && subheaderEl) {
                        if (earningsData.type === 'estimate') {
                            amountEl.textContent = currencyFormatter.format(earningsData.estimated_amount || 0);
                            amountEl.className = 'h1 text-primary';
                            dateEl.textContent = earningsData.period || 'Current Week (Est.)';
                            subheaderEl.textContent = 'Estimated Earnings (This Week)';
                        } else if (earningsData.type === 'processed' && earningsData.gross_amount) {
                            amountEl.textContent = currencyFormatter.format(earningsData.gross_amount);
                            amountEl.className = 'h1 text-success';
                            dateEl.textContent = `Paid on ${formatDateFromServer(earningsData.payment_date)}`;
                            subheaderEl.textContent = 'Last Paycheck Summary';
                        }
                    }

                    // Vehicle Compliance Status (Existing)
                    const comp = data.complianceStatus || { message: 'Unknown', isComplete: false };
                    const badge = document.getElementById('compliance-badge');
                    const message = document.getElementById('compliance-message');
                    if (badge && message) {
                        message.textContent = comp.message;
                        badge.className = 'badge ' + (comp.isComplete ? 'bg-green-lt' : 'bg-yellow-lt');
                        badge.textContent = comp.isComplete ? 'Complete' : 'Pending';
                    }

                    // Required Certificates Status (NEW)
                    const certStatus = data.certMissingStatus || { missingCount: 0, message: 'Unknown', isComplete: true };
                    const certCard = document.getElementById('missing-required-certs-card');
                    const certBadge = document.getElementById('cert-compliance-badge');
                    const certMessage = document.getElementById('cert-compliance-message');
                    const certUploadBtn = document.getElementById('cert-upload-btn');

                    if (certBadge && certMessage && certCard) {
                        if (!certStatus.isComplete) {
                            // Missing certs - highlight card red
                            certCard.classList.add('border-danger', 'border-start-lg', 'border-start-3', 'bg-danger-lt');
                            certCard.classList.remove('card-inactive');
                            certMessage.textContent = certStatus.message;
                            certBadge.className = 'badge bg-red-lt';
                            certBadge.textContent = 'Action Required';
                            certUploadBtn.classList.remove('btn-outline-danger');
                            certUploadBtn.classList.add('btn-danger');
                        } else {
                            // Compliant - green status
                            certCard.classList.add('border-success', 'border-start-lg', 'border-start-3', 'bg-success-lt');
                            certCard.classList.remove('card-inactive');
                            certMessage.textContent = certStatus.message;
                            certBadge.className = 'badge bg-green-lt';
                            certBadge.textContent = 'Complete';
                            certUploadBtn.classList.remove('btn-outline-danger');
                            certUploadBtn.classList.add('btn-outline-success');
                        }
                    }

                    const resolvedCompany = (data.userInfo.role === 'DirectEmployee') ? 'Tech Smart Systems' : (data.userInfo.companyName || 'N/A');
                    setText('company-name', resolvedCompany);
                    setText('user-role', data.userInfo.role || 'Employee');
                    setText('weekly-hours', `${parseFloat(data.weeklyHours || 0).toFixed(1)}h`);
                    setText('expiring-certs', data.expiringCertificates || 0);
                    setText('expired-certs', data.expiredCertificates || 0);

                    hideCardsForLabourEmployee(data.userInfo.role);
                    if (data.weeklyJobSummary && data.weeklyJobSummary.labels && data.weeklyJobSummary.labels.length > 0) {
                        renderWeeklyScheduleChart(data.weeklyJobSummary);
                    }
                }
            } catch (error) {
                console.error('Error loading dashboard:', error);
                const pageBody = document.querySelector('.page-body .container-xl');
                if (pageBody) {
                    pageBody.innerHTML = `<div class="alert alert-danger" role="alert">
                    <h4 class="alert-title">Could not load dashboard data</h4>
                    <div class="text-muted">There was a problem connecting to the server. Please check your network connection and try again later.</div>
                </div>`;
                }
            }
        };

        // Dropdown wiring for the Completed Jobs card
        function setupFilterDropdown(dropdownId, action) {
            const dropdown = document.getElementById(dropdownId);
            if (!dropdown) return;
            dropdown.parentElement.querySelectorAll('.dropdown-item').forEach(item => {
                item.addEventListener('click', async (e) => {
                    e.preventDefault();
                    const period = e.target.getAttribute('data-period');
                    dropdown.textContent = e.target.textContent;
                    e.target.parentElement.querySelector('.active').classList.remove('active');
                    e.target.classList.add('active');

                    try {
                        const response = await fetch(`../../operations/dashboard_operations.php?action=${action}&period=${period}`);
                        const data = await response.json();
                        if (data.success && action === 'getCompletedJobs') {
                            document.getElementById('completed-jobs').textContent = data.completedJobsCount;
                            updateTrendElement(document.getElementById('completed-jobs-trend'), data.completedJobsTrend);
                            renderCompletedJobsChart(data.completedJobsDaily);
                        }
                    } catch (error) {
                        console.error(`Error fetching data for ${action}:`, error);
                    }
                });
            });
        }

        // Initial load
        loadDashboard();
    });
</script>
<?php include_once('../components/footer.php'); ?>
