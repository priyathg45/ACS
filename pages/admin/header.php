<?php
include '../components/head.php';

// Get current page from the URL
$current_page = basename($_SERVER['PHP_SELF']);

// Get the 'type' query parameter from the URL
$type = $_GET['type'] ?? '';

// Get the 'setting' query parameter for systemsettings.php
$setting = ($current_page === 'systemsettings.php') ? ($_GET['setting'] ?? 'xero') : '';

// Centralized logic to determine the active parent menu item
$is_employees_active = ($current_page === 'directemployees.php' || ($current_page === 'timesheets.php' && in_array($type, ['direct', 'admin'], true)) || ($current_page === 'rates.php' && in_array($type, ['direct', 'admin'], true)));
$is_subcontractors_active = ($current_page === 'companymanagement.php' && $type === 'subcontractor') || ($current_page === 'rates.php' && $type === 'subcontractor') || ($current_page === 'timesheets.php' && $type === 'subcontractor');
$is_labour_hire_active = ($current_page === 'companymanagement.php' && $type === 'labourhire') || ($current_page === 'rates.php' && $type === 'labour') || ($current_page === 'timesheets.php' && $type === 'labour');
$is_finance_active = ($current_page === 'invoices.php' || $current_page === 'payruns.php' || $current_page === 'purchaseorders.php' || ($current_page === 'rates.php' && $type === 'fixed'));
$is_settings_active = ($current_page === 'systemsettings.php' || $current_page === 'logs.php');

// Get the 'type' query parameter specifically for the company management page
$company_type = ($current_page === 'companymanagement.php') ? $type : '';

// Get the 'type' query parameter specifically for timesheet pages
$timesheet_type = ($current_page === 'timesheets.php') ? $type : '';

?>

<body class="layout-fluid">
<div class="page">
    <header class="navbar navbar-expand-md d-print-none">
        <div class="container-xl">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbar-menu" aria-controls="navbar-menu" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <h1 class="navbar-brand navbar-brand-autodark d-none-navbar-horizontal pe-0 pe-md-3">
                <a href="dashboard.php">
                    <img src="../../dist/img/acs-logo.png" alt="AA Logo" class="navbar-brand-image" style="max-width: 180px; height: auto;">
                </a>
            </h1>
            <div class="navbar-nav flex-row order-md-last">
                <div class="d-none d-md-flex">
                    <div class="d-none d-md-flex">
                        <a href="javascript:void(0)" id="darkModeToggle" class="nav-link px-0 hide-theme-dark" title="Enable dark mode" data-bs-toggle="tooltip" data-bs-placement="bottom">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24"
                                 stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round"
                                 stroke-linejoin="round">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                <path d="M12 3c.132 0 .263 0 .393 0a7.5 7.5 0 0 0 7.92 12.446a9 9 0 1 1 -8.313 -12.454z"/>
                            </svg>
                        </a>
                        <a href="javascript:void(0)" id="lightModeToggle" class="nav-link px-0 hide-theme-light" title="Enable light mode" data-bs-toggle="tooltip" data-bs-placement="bottom">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24"
                                 stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round"
                                 stroke-linejoin="round">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                <path d="M12 12m-4 0a4 4 0 1 0 8 0a4 4 0 1 0 -8 0"/>
                                <path d="M3 12h1m8 -9v1m8 8h1m-9 8v1m-6.4 -15.4l.7 .7m12.1 -.7l-.7 .7m0 11.4l.7 .7m-12.1 -.7l-.7 .7"/>
                            </svg>
                        </a>
                    </div>
                    <div class="nav-item dropdown d-none d-md-flex me-3">
                        <a href="#" class="nav-link px-0" data-bs-toggle="dropdown" tabindex="-1" aria-label="Show notifications">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                <path d="M10 5a2 2 0 1 1 4 0a7 7 0 0 1 4 6v3a4 4 0 0 0 2 3h-16a4 4 0 0 0 2 -3v-3a7 7 0 0 1 4 -6" />
                                <path d="M9 17v1a3 3 0 0 0 6 0v-1" />
                            </svg>
                            <span id="notificationBadge" class="badge bg-red" style="display: none;"></span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-arrow dropdown-menu-end dropdown-menu-card">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Notifications</h3>
                                </div>
                                <div class="list-group list-group-flush list-group-hoverable" id="notificationList">
                                </div>
                                <div class="card-footer text-center">
                                    <a href="notifications.php" class="btn btn-link">View all notifications</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="nav-item dropdown">
                    <a href="#" class="nav-link d-flex lh-1 text-reset p-0" data-bs-toggle="dropdown" aria-label="Open user menu">
                        <span class="avatar avatar-sm" style="background-image: url(<?php echo htmlspecialchars(isset($_SESSION['profile_picture']) && !empty($_SESSION['profile_picture']) ? '../../uploads/avatars/' . basename($_SESSION['profile_picture']) : '../../static/avatars/000m.jpg'); ?>)"></span>
                        <div class="d-none d-xl-block ps-2">
                            <div><?php
                                echo isset($_SESSION['user_first_name'], $_SESSION['user_last_name'])
                                    ? htmlspecialchars($_SESSION['user_first_name'] . ' ' . $_SESSION['user_last_name'])
                                    : 'Guest User';
                                ?></div>
                            <div class="mt-1 small text-secondary"><?php
                                echo isset($_SESSION['user_role'])
                                    ? htmlspecialchars($_SESSION['user_role'])
                                    : 'N/A';
                                ?></div>
                        </div>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                        <a href="./profile.php" class="dropdown-item">Profile</a>
                        <a href="./settings.php" class="dropdown-item">My Settings</a>
                        <div class="dropdown-divider"></div>
                        <a href="../logout.php" class="dropdown-item">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <header class="navbar-expand-md">
        <div class="collapse navbar-collapse" id="navbar-menu">
            <div class="navbar">
                <div class="container-xl">
                    <ul class="navbar-nav">
                        <li class="nav-item <?php echo ($current_page === 'dashboard.php') ? 'active' : ''; ?>">
                            <a class="nav-link" href="./dashboard.php">
                                <span class="nav-link-icon d-md-none d-lg-inline-block">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-home">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                        <path d="M5 12l-2 0l9 -9l9 9l-2 0" />
                                        <path d="M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-7" />
                                        <path d="M9 21v-6a2 2 0 0 1 2 -2h2a2 2 0 0 1 2 2v6" />
                                    </svg>
                                </span>
                                <span class="nav-link-title">Dashboard</span>
                            </a>
                        </li>
                        <li class="nav-item <?php echo ($current_page === 'projects.php') ? 'active' : ''; ?>">
                            <a class="nav-link" href="./projects.php">
                                <span class="nav-link-icon d-md-none d-lg-inline-block">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-folder" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                        <path d="M5 4h4l3 3h7a2 2 0 0 1 2 2v8a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2v-11a2 2 0 0 1 2 -2" />
                                    </svg>
                                </span>
                                <span class="nav-link-title">Projects</span>
                            </a>
                        </li>
                        <li class="nav-item <?php echo ($current_page === 'schedule.php') ? 'active' : ''; ?>">
    <a class="nav-link" href="./schedule.php">
        <span class="nav-link-icon d-md-none d-lg-inline-block">
            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-clock" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                <circle cx="12" cy="12" r="9" />
                <polyline points="12 7 12 12 15 15" />
            </svg>
        </span>
        <span class="nav-link-title">Schedule</span>
    </a>
</li>
                        <li class="nav-item <?php echo ($current_page === 'jobscalendar.php') ? 'active' : ''; ?>">
                            <a class="nav-link" href="./jobscalendar.php">
                                <span class="nav-link-icon d-md-none d-lg-inline-block">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-calendar" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                        <path d="M4 7h16a2 2 0 0 1 2 2v10a2 2 0 0 1 -2 2h-16a2 2 0 0 1 -2 -2v-10a2 2 0 0 1 2 -2z" />
                                        <path d="M16 3v4m-8 -4v4m-4 4h16" />
                                    </svg>
                                </span>
                                <span class="nav-link-title">Calendar</span>
                            </a>
                        </li>
                        <li class="nav-item dropdown <?php echo $is_employees_active ? 'active' : ''; ?>">
                            <a class="nav-link dropdown-toggle" href="#navbar-employees" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false">
                                <span class="nav-link-icon d-md-none d-lg-inline-block">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-users" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                        <path d="M9 7m-4 0a4 4 0 1 0 8 0a4 4 0 1 0 -8 0" />
                                        <path d="M3 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2" />
                                        <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                        <path d="M21 21v-2a4 4 0 0 0 -3 -3.85" />
                                    </svg>
                                </span>
                                <span class="nav-link-title">Employees</span>
                            </a>
                            <div class="dropdown-menu">
                                <a class="dropdown-item <?php echo ($current_page === 'directemployees.php') ? 'active' : ''; ?>" href="./directemployees.php">Direct Employees</a>
                                <a class="dropdown-item <?php echo ($current_page === 'rates.php' && $type === 'direct') ? 'active' : ''; ?>" href="./rates.php?type=direct">Employee Rates</a>
                                <a class="dropdown-item <?php echo ($current_page === 'rates.php' && $type === 'admin') ? 'active' : ''; ?>" href="./rates.php?type=admin">Admin Pay Rates</a>
                                <a class="dropdown-item <?php echo ($current_page === 'timesheets.php' && $type === 'direct') ? 'active' : ''; ?>" href="./timesheets.php?type=direct">Timesheets</a>
                                <a class="dropdown-item <?php echo ($current_page === 'timesheets.php' && $type === 'admin') ? 'active' : ''; ?>" href="./timesheets.php?type=admin">Admin Timesheets</a>
                            </div>
                        </li>
                        
                        <li class="nav-item dropdown <?php echo $is_subcontractors_active ? 'active' : ''; ?>">
                            <a class="nav-link dropdown-toggle" href="#navbar-subcontractors" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false">
                                <span class="nav-link-icon d-md-none d-lg-inline-block">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-briefcase" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                        <rect x="3" y="7" width="18" height="13" rx="2" />
                                        <path d="M8 7v-2a2 2 0 0 1 2 -2h4a2 2 0 0 1 2 2v2" />
                                        <line x1="12" y1="12" x2="12" y2="12.01" />
                                        <path d="M3 13a20 20 0 0 0 18 0" />
                                    </svg>
                                </span>
                                <span class="nav-link-title">Subcontractors</span>
                            </a>
                            <div class="dropdown-menu">
                                <a class="dropdown-item <?php echo ($current_page === 'companymanagement.php' && $type === 'subcontractor') ? 'active' : ''; ?>" href="./companymanagement.php?type=subcontractor">Subcontractors</a>
                                <a class="dropdown-item <?php echo ($current_page === 'rates.php' && $type === 'subcontractor') ? 'active' : ''; ?>" href="./rates.php?type=subcontractor">Sub-Employee Rates</a>
                                <a class="dropdown-item <?php echo ($current_page === 'timesheets.php' && $type === 'subcontractor') ? 'active' : ''; ?>" href="./timesheets.php?type=subcontractor">Subcontractor Timesheets</a>
                            </div>
                        </li>
                        <li class="nav-item <?php echo ($current_page === 'companymanagement.php' && $type === 'nonsubcontractor') ? 'active' : ''; ?>">
                            <a class="nav-link" href="./companymanagement.php?type=nonsubcontractor">
                                <span class="nav-link-icon d-md-none d-lg-inline-block">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-file-invoice" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                        <path d="M14 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1 -2 2h-10a2 2 0 0 1 -2 -2v-14a2 2 0 0 1 2 -2h4l4 4z" />
                                        <path d="M14.5 3.5l-1.5 -1.5" />
                                        <path d="M9 7h6" />
                                        <path d="M9 11h6" />
                                        <path d="M9 15h6" />
                                    </svg>
                                </span>
                                <span class="nav-link-title">Companies</span>
                            </a>
                        </li>
                        
                        <li class="nav-item <?php echo ($current_page === 'timesheet.php') ? 'active' : ''; ?>">
                            <a class="nav-link" href="./timesheet.php">
                                <span class="nav-link-icon d-md-none d-lg-inline-block">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-edit"
                                         width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                                         fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                        <path d="M7 7h-1a2 2 0 0 0 -2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2 -2v-1"/>
                                        <path d="M20.385 6.585a2.1 2.1 0 0 0 -2.97 -2.97l-8.415 8.385v3h3l8.385 -8.415z"/>
                                        <path d="M16 5l3 3"/>
                                    </svg>
                                </span>
                                <span class="nav-link-title">TimeSheet</span>
                            </a>
                        </li>

                        <li class="nav-item dropdown <?php echo $is_labour_hire_active ? 'active' : ''; ?>">
                            <a class="nav-link dropdown-toggle" href="#navbar-labourhire" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false">
                                <span class="nav-link-icon d-md-none d-lg-inline-block">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-briefcase" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                        <rect x="3" y="7" width="18" height="13" rx="2" />
                                        <path d="M8 7v-2a2 2 0 0 1 2 -2h4a2 2 0 0 1 2 2v2" />
                                        <line x1="12" y1="12" x2="12" y2="12.01" />
                                        <path d="M3 13a20 20 0 0 0 18 0" />
                                    </svg>
                                </span>
                                <span class="nav-link-title">Labour Hire</span>
                            </a>
                            <div class="dropdown-menu">
                                <a class="dropdown-item <?php echo ($current_page === 'companymanagement.php' && $type === 'labourhire') ? 'active' : ''; ?>" href="./companymanagement.php?type=labourhire">Agencies</a>
                                <a class="dropdown-item <?php echo ($current_page === 'rates.php' && $type === 'labour') ? 'active' : ''; ?>" href="./rates.php?type=labour">Labour Employee Rates</a>
                                <a class="dropdown-item <?php echo ($current_page === 'timesheets.php' && $type === 'labour') ? 'active' : ''; ?>" href="./timesheets.php?type=labour">Timesheets</a>
                            </div>
                        </li>
                        <li class="nav-item dropdown <?php echo $is_finance_active ? 'active' : ''; ?>">
                            <a class="nav-link dropdown-toggle" href="#navbar-finance" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false">
                                <span class="nav-link-icon d-md-none d-lg-inline-block">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-building" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                        <path d="M3 21v-16a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2v16" />
                                        <path d="M5 21v-16" />
                                        <path d="M19 21v-16" />
                                        <path d="M9 21v-4a2 2 0 0 1 2 -2h2a2 2 0 0 1 2 2v4" />
                                        <path d="M10 9l0 .01" />
                                        <path d="M14 9l0 .01" />
                                        <path d="M10 13l0 .01" />
                                        <path d="M14 13l0 .01" />
                                    </svg>
                                </span>
                                <span class="nav-link-title">Finance</span>
                            </a>
                            <div class="dropdown-menu">
                                <a class="dropdown-item <?php echo ($current_page === 'rates.php' && $type === 'fixed') ? 'active' : ''; ?>" href="./rates.php?type=fixed">Fixed Rates</a>
                                <a class="dropdown-item <?php echo ($current_page === 'invoices.php') ? 'active' : ''; ?>" href="./invoices.php">Invoices</a>
                                <a class="dropdown-item <?php echo ($current_page === 'payruns.php') ? 'active' : ''; ?>" href="./payruns.php">Pay Runs</a>
                                <a class="dropdown-item <?php echo ($current_page === 'purchaseorders.php') ? 'active' : ''; ?>" href="./purchaseorders.php">Purchase Orders</a>
                            </div>
                        </li>
                        <li class="nav-item <?php echo ($current_page === 'users.php') ? 'active' : ''; ?>">
                            <a class="nav-link" href="./users.php">
                                <span class="nav-link-icon d-md-none d-lg-inline-block">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-user-cog" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                        <path d="M8 7a4 4 0 1 0 8 0a4 4 0 1 0 -8 0" />
                                        <path d="M6 21v-2a4 4 0 0 1 4 -4h2.5" />
                                        <path d="M19.001 19m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0" />
                                        <path d="M19.001 15.5v1.5" />
                                        <path d="M19.001 21v1.5" />
                                        <path d="M22.032 17.25l-1.299 .75" />
                                        <path d="M17.27 20l-1.3 .75" />
                                        <path d="M15.97 17.25l1.3 .75" />
                                        <path d="M20.733 20l1.3 .75" />
                                    </svg>
                                </span>
                                <span class="nav-link-title">Users</span>
                            </a>
                        </li>
                        <li class="nav-item <?php echo ($current_page === 'reports.php') ? 'active' : ''; ?>">
                            <a class="nav-link" href="./reports.php">
                                <span class="nav-link-icon d-md-none d-lg-inline-block">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-chart-bar" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                        <path d="M3 12m0 1a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v6a1 1 0 0 1 -1 1h-4a1 1 0 0 1 -1 -1z" />
                                        <path d="M9 8m0 1a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v10a1 1 0 0 1 -1 1h-4a1 1 0 0 1 -1 -1z" />
                                        <path d="M15 4m0 1a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v14a1 1 0 0 1 -1 1h-4a1 1 0 0 1 -1 -1z" />
                                        <path d="M4 20h14" />
                                    </svg>
                                </span>
                                <span class="nav-link-title">Reports</span>
                            </a>
                        </li>
                        <li class="nav-item dropdown <?php echo $is_settings_active ? 'active' : ''; ?>">
                            <a class="nav-link dropdown-toggle" href="#navbar-settings" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false">
                                <span class="nav-link-icon d-md-none d-lg-inline-block">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-settings" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                        <path d="M10.325 4.317c.426 -1.756 2.924 -1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543 -.94 3.31 .826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756 .426 1.756 2.924 0 3.35a1.724 1.724 0 0 0 -1.066 2.573c.94 1.543 -.826 3.31 -2.37 2.37a1.724 1.724 0 0 0 -2.572 1.065c-.426 1.756 -2.924 1.756 -3.35 0a1.724 1.724 0 0 0 -2.573 -1.066c-1.543 .94 -3.31 -.826 -2.37 -2.37a1.724 1.724 0 0 0 -1.065 -2.572c-1.756 -.426 -1.756 -2.924 0 -3.35a1.724 1.724 0 0 0 1.066 -2.573c-.94 -1.543 .826 -3.31 2.37 -2.37c1 .608 2.296 .07 2.572 -1.065z" />
                                        <path d="M9 12a3 3 0 1 0 6 0a3 3 0 1 0 -6 0" />
                                    </svg>
                                </span>
                                <span class="nav-link-title">System Settings</span>
                            </a>
                            <div class="dropdown-menu">
                                <a class="dropdown-item <?php echo ($current_page === 'systemsettings.php' && $setting === 'xero') ? 'active' : ''; ?>" href="./systemsettings.php?setting=xero">Xero Settings</a>
                                <a class="dropdown-item <?php echo ($current_page === 'systemsettings.php' && $setting === 'xero_mapping') ? 'active' : ''; ?>" href="./systemsettings.php?setting=xero_mapping">Xero Mapping</a>
                                <a class="dropdown-item <?php echo ($current_page === 'systemsettings.php' && $setting === 'xero_invoice_items') ? 'active' : ''; ?>" href="./systemsettings.php?setting=xero_invoice_items">Xero Invoice Items</a>
                                <a class="dropdown-item <?php echo ($current_page === 'logs.php') ? 'active' : ''; ?>" href="./logs.php">System Logs</a>
                                <a class="dropdown-item <?php echo ($current_page === 'systemsettings.php' && $setting === 'email') ? 'active' : ''; ?>" href="./systemsettings.php?setting=email">Email Settings</a>
                                <a class="dropdown-item <?php echo ($current_page === 'systemsettings.php' && $setting === 'external') ? 'active' : ''; ?>" href="./systemsettings.php?setting=external">External Settings</a>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </header>
    <div class="page-wrapper">
        <script>
            document.addEventListener('DOMContentLoaded', async function() {
                try {
                    const response = await fetch('../../operations/notification_operations.php?action=get_user_notifications&limit=5');
                    const result = await response.json();
                    if (result.success && result.notifications) {
                        const notificationList = document.getElementById('notificationList');
                        const notificationBadge = document.getElementById('notificationBadge');
                        let hasUnread = false;

                        notificationList.innerHTML = '';
                        result.notifications.forEach(notification => {
                            if (!notification.isRead) hasUnread = true;
                            const listItem = document.createElement('div');
                            listItem.className = 'list-group-item';
                            listItem.innerHTML = `
                                <div class="row align-items-center">
                                    <div class="col-auto">
                                        <span class="status-dot ${notification.isRead ? '' : 'status-dot-animated'} bg-${notification.type === 'info' ? 'blue' : notification.type === 'warning' ? 'yellow' : 'red'}"></span>
                                    </div>
                                    <div class="col text-truncate">
                                        <a href="${notification.targetPage || '#'}" class="text-body d-block">${notification.message}</a>
                                        <div class="d-block text-secondary text-truncate mt-n1">${new Date(notification.createdAt).toLocaleString()}</div>
                                    </div>
                                </div>
                            `;
                            notificationList.appendChild(listItem);
                        });

                        notificationBadge.style.display = hasUnread ? 'inline-block' : 'none';
                    }
                } catch (error) {
                    console.error('Error fetching notifications:', error);
                }
            });
        </script>