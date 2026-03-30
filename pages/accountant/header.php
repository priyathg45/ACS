<?php
include '../components/head.php';
require_once '../../classes/Database.php';
require_once '../../service/UserService.php';

$current_page = basename($_SERVER['PHP_SELF']);
if (empty($current_page)) {
    $current_page = 'dashboard.php';
}
?>
<body class="layout-fluid">
<div class="page">
    <header class="navbar navbar-expand-md d-print-none">
        <div class="container-xl">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbar-menu"
                    aria-controls="navbar-menu" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <h1 class="navbar-brand navbar-brand-autodark d-none-navbar-horizontal pe-0 pe-md-3">
                <a href="dashboard.php">
                    <img src="../../dist/img/acs-logo.png" alt="TSS Logo" class="navbar-brand-image"
                         style="max-width: 180px; height: auto;">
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
                        <a href="#" class="nav-link px-0" data-bs-toggle="dropdown" tabindex="-1"
                           aria-label="Show notifications">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24"
                                 viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"
                                 stroke-linecap="round" stroke-linejoin="round">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                <path d="M10 5a2 2 0 1 1 4 0a7 7 0 0 1 4 6v3a4 4 0 0 0 2 3h-16a4 4 0 0 0 2 -3v-3a7 7 0 0 1 4 -6"/>
                                <path d="M9 17v1a3 3 0 0 0 6 0v-1"/>
                            </svg>
                            <span id="notificationBadge" class="badge bg-red" style="display: none;"></span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-arrow dropdown-menu-end dropdown-menu-card">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Notifications</h3>
                                </div>
                                <div class="list-group list-group-flush list-group-hoverable" id="notificationList">
                                    <!-- Notifications will be populated here -->
                                </div>
                                <div class="card-footer text-center">
                                    <a href="notifications.php" class="btn btn-link">View all notifications</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="nav-item dropdown">
                    <a href="#" class="nav-link d-flex lh-1 text-reset p-0" data-bs-toggle="dropdown"
                       aria-label="Open user menu">
                        <span class="avatar avatar-sm" style="background-image: url(<?php
                        $avatarPath = '../../static/avatars/000m.jpg';
                        if (isset($_SESSION['profile_picture']) && !empty($_SESSION['profile_picture'])) {
                            $userAvatar = '../../uploads/avatars/' . basename($_SESSION['profile_picture']);
                            if (file_exists($userAvatar)) {
                                $avatarPath = $userAvatar;
                            }
                        }
                        echo htmlspecialchars($avatarPath);
                        ?>)"></span>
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
                        <a href="./settings.php" class="dropdown-item">Settings</a>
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
                                <span class="nav-link-icon d-md-none d-lg-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-calculator" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><rect x="4" y="3" width="16" height="18" rx="2" /><rect x="8" y="7" width="8" height="3" rx="1" /><line x1="8" y1="14" x2="8" y2="14.01" /><line x1="12" y1="14" x2="12" y2="14.01" /><line x1="16" y1="14" x2="16" y2="14.01" /><line x1="8" y1="17" x2="8" y2="17.01" /><line x1="12" y1="17" x2="12" y2="17.01" /><line x1="16" y1="17" x2="16" y2="17.01" /></svg></span>
                                <span class="nav-link-title">Dashboard</span>
                            </a>
                        </li>
                        <li class="nav-item dropdown <?php echo in_array($current_page, ['payruns.php', 'emprates.php', 'timesheets.php']) ? 'active' : ''; ?>">
                            <a class="nav-link dropdown-toggle" href="#navbar-employees" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false">
                                <span class="nav-link-icon d-md-none d-lg-inline-block">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-users" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M9 7m-4 0a4 4 0 1 0 8 0a4 4 0 1 0 -8 0"/><path d="M3 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/><path d="M21 21v-2a4 4 0 0 0 -3 -3.85"/></svg>
                                </span>
                                <span class="nav-link-title">Payroll management</span>
                            </a>
                            <div class="dropdown-menu">
                                <a class="dropdown-item <?php echo ($current_page === 'payruns.php') ? 'active' : ''; ?>" href="./payruns.php">Pay Runs</a>
                            </div>
                        </li>
                        <li class="nav-item dropdown <?php echo in_array($current_page, ['purchaseorders.php']) ? 'active' : ''; ?>">
                            <a class="nav-link dropdown-toggle" href="#navbar-po" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false">
                                <span class="nav-link-icon d-md-none d-lg-inline-block">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-users" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M9 7m-4 0a4 4 0 1 0 8 0a4 4 0 1 0 -8 0"/><path d="M3 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/><path d="M21 21v-2a4 4 0 0 0 -3 -3.85"/></svg>
                                </span>
                                <span class="nav-link-title">PO management</span>
                            </a>
                            <div class="dropdown-menu">
                                <a class="dropdown-item <?php echo ($current_page === 'purchaseorders.php') ? 'active' : ''; ?>" href="./purchaseorders.php">Purchase Orders</a>
                            </div>
                        </li>
                        <li class="nav-item <?php echo ($current_page === 'invoices.php') ? 'active' : ''; ?>">
                            <a class="nav-link" href="./invoices.php">
                                <span class="nav-link-icon d-md-none d-lg-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-file-text" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M14 3v4a1 1 0 0 0 1 1h4" /><path d="M17 21h-10a2 2 0 0 1 -2 -2v-14a2 2 0 0 1 2 -2h7l5 5v11a2 2 0 0 1 -2 2z" /><line x1="9" y1="9" x2="10" y2="9" /><line x1="9" y1="13" x2="15" y2="13" /><line x1="9" y1="17" x2="15" y2="17" /></svg></span>
                                <span class="nav-link-title">Invoice Management</span>
                            </a>
                        </li>
                        <li class="nav-item <?php echo ($current_page === 'reports.php') ? 'active' : ''; ?>">
    <a class="nav-link" href="./reports.php">
        <span class="nav-link-icon d-md-none d-lg-inline-block">
            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-chart-bar" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                <path d="M3 12m0 1a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v6a1 1 0 0 1 -1 1h-4a1 1 0 0 1 -1 -1z"/>
                <path d="M9 8m0 1a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v10a1 1 0 0 1 -1 1h-4a1 1 0 0 1 -1 -1z"/>
                <path d="M15 4m0 1a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v14a1 1 0 0 1 -1 1h-4a1 1 0 0 1 -1 -1z"/>
                <path d="M4 20h14"/>
            </svg>
        </span>
        <span class="nav-link-title">Reports</span>
    </a>
</li>
                        <li class="nav-item <?php echo ($current_page === 'acc_xerosettings.php') ? 'active' : ''; ?>">
                            <a class="nav-link" href="./acc_xerosettings.php">
                                <span class="nav-link-icon d-md-none d-lg-inline-block"><svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-adjustments-horizontal" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M14 6h7" /><path d="M4 6h6" /><path d="M10 6m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0" /><path d="M4 12h7" /><path d="M15 12h5" /><path d="M11 12m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0" /><path d="M12 18h7" /><path d="M4 18h4" /><path d="M8 18m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0" /></svg></span>
                                <span class="nav-link-title">Settings</span>
                            </a>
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