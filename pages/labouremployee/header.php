<?php
include '../components/head.php';

// Get current page from the URL or set a default
$current_page = basename($_SERVER['PHP_SELF']);

// Ensure the current page is set to a default if not already defined
if (!isset($current_page)) {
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
                    <img src="../../dist/img/acs-logo.png" alt="AA Logo" class="navbar-brand-image"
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
                        <span class="avatar avatar-sm"
                              style="background-image: url(<?php echo htmlspecialchars(isset($_SESSION['profile_picture']) && !empty($_SESSION['profile_picture']) ? '../../uploads/avatars/' . basename($_SESSION['profile_picture']) : '../../static/avatars/000m.jpg'); ?>)"></span>
                        <div class="d-none d-xl-block ps-2">
                            <div><?php echo htmlspecialchars(isset($_SESSION['user_first_name'], $_SESSION['user_last_name']) ? $_SESSION['user_first_name'] . ' ' . $_SESSION['user_last_name'] : 'Guest'); ?></div>
                            <div class="mt-1 small text-secondary"><?php echo htmlspecialchars(isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'N/A'); ?></div>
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
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                         fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                         stroke-linejoin="round"
                                         class="icon icon-tabler icons-tabler-outline icon-tabler-home">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                        <path d="M5 12l-2 0l9 -9l9 9l-2 0"/>
                                        <path d="M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-7"/>
                                        <path d="M9 21v-6a2 2 0 0 1 2 -2h2a2 2 0 0 1 2 2v6"/>
                                    </svg>
                                </span>
                                <span class="nav-link-title">Dashboard</span>
                            </a>
                        </li>
                        <li class="nav-item <?php echo ($current_page === 'myjobs.php') ? 'active' : ''; ?>">
                            <a class="nav-link" href="./myjobs.php">
                                <span class="nav-link-icon d-md-none d-lg-inline-block">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-list-check"
                                         width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                                         fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                        <path d="M3.5 5.5l1.5 1.5l2.5 -2.5"/>
                                        <path d="M3.5 11.5l1.5 1.5l2.5 -2.5"/>
                                        <path d="M3.5 17.5l1.5 1.5l2.5 -2.5"/>
                                        <line x1="11" y1="6" x2="20" y2="6"/>
                                        <line x1="11" y1="12" x2="20" y2="12"/>
                                        <line x1="11" y1="18" x2="20" y2="18"/>
                                    </svg>
                                </span>
                                <span class="nav-link-title">My Jobs</span>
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


                        <li class="nav-item <?php echo ($current_page === 'safetysheets.php') ? 'active' : ''; ?>">
                            <a class="nav-link" href="./safetysheets.php">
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
                                <span class="nav-link-title">SafetySheets</span>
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