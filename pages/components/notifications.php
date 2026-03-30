<?php
include 'header.php';


$allowedRoles = ['Admin', 'Manager', 'DirectEmployee', 'SubEmployee','Subcontractor', 'Accountant', 'LabourEmployee'];


$role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : '';
$vehicleCompliance = isset($_SESSION['vehicle_compliance']) ? $_SESSION['vehicle_compliance'] : 0;
if (!in_array($role, $allowedRoles)) {
    header('Location: /dashboard/index.php');
    exit;
}


$navLinks = [
    'Admin' => [
        ['name' => 'My Account', 'id' => 'myAccount', 'href' => './settings.php', 'active' => false],
        ['name' => 'My Notifications', 'id' => 'notifications', 'active' => true],
    ],
    'DirectEmployee' => [
        ['name' => 'My Account', 'id' => 'myAccount', 'href' => './settings.php', 'active' => false],
    ],
    'SubEmployee' => [
        ['name' => 'My Account', 'id' => 'myAccount', 'href' => './settings.php', 'active' => false],
   ],
    'Subcontractor' => [
        ['name' => 'My Account', 'id' => 'myAccount', 'href' => './settings.php', 'active' => false],
    ],
    'Accountant' => [
        ['name' => 'My Account', 'id' => 'myAccount', 'href' => './settings.php', 'active' => false],
        ['name' => 'My Notifications', 'id' => 'notifications', 'active' => true]
    ],
    'Manager' => [
        ['name' => 'My Account', 'id' => 'myAccount', 'href' => './settings.php', 'active' => false],
        ['name' => 'My Notifications', 'id' => 'notifications', 'active' => true]
    ],
    'LabourEmployee' => [
    ['name' => 'My Account', 'id' => 'myAccount', 'href' => './settings.php', 'active' => false],
 ],
];

if ($vehicleCompliance && in_array($role, ['DirectEmployee', 'SubEmployee','LabourEmployee', 'Admin', 'Subcontractor'])) {
    $navLinks['Admin'][] = ['name' => 'Vehicle compliance', 'id' => 'monthlyVerification', 'href' => './monthlyVerification.php', 'active' => false];
    $navLinks['DirectEmployee'][] = ['name' => 'Vehicle compliance', 'id' => 'monthlyVerification', 'href' => './monthlyVerification.php', 'active' => false];
    $navLinks['SubEmployee'][] = ['name' => 'Vehicle compliance', 'id' => 'monthlyVerification', 'href' => './monthlyVerification.php', 'active' => false];
    $navLinks['LabourEmployee'][] = ['name' => 'Vehicle compliance', 'id' => 'monthlyVerification', 'href' => './monthlyVerification.php', 'active' => false];
    $navLinks['Subcontractor'][] = ['name' => 'Vehicle compliance', 'id' => 'monthlyVerification', 'href' => './monthlyVerification.php', 'active' => false];

}

// Add common links for DirectEmployee and SubEmployee after vehicle compliance
if (in_array($role, ['DirectEmployee', 'SubEmployee', 'Subcontractor'])) {
    $navLinks['DirectEmployee'][] = ['name' => 'My Certificates', 'id' => 'certificates', 'href' => './certificates.php', 'active' => false];
    $navLinks['DirectEmployee'][] = ['name' => 'My Notifications', 'id' => 'notifications', 'active' => true];
    
    $navLinks['SubEmployee'][] = ['name' => 'My Certificates', 'id' => 'certificates', 'href' => './certificates.php', 'active' => false];
    $navLinks['SubEmployee'][] = ['name' => 'My Notifications', 'id' => 'notifications', 'active' => true];
     $navLinks['Subcontractor'][] = ['name' => 'My Certificates', 'id' => 'certificates', 'href' => './certificates.php', 'active' => false];
         $navLinks['Subcontractor'][] = ['name' => 'My Notifications', 'id' => 'notifications', 'active' => true];
}

// Add notifications for LabourEmployee after vehicle compliance
if ($role === 'LabourEmployee') {
    $navLinks['LabourEmployee'][] = ['name' => 'My Notifications', 'id' => 'notifications', 'active' => true];
}
$userNavLinks = isset($navLinks[$role]) ? $navLinks[$role] : [];
?>

<style>
  
    .list-group-item .text-body:hover {
        text-decoration: none !important;
    }
    
    .list-group-item {
        cursor: pointer;
    }
</style>

<div class="page-header d-print-none">
    <div class="container-xl">
        <div class="row g-2 align-items-center">
            <div class="col">
                <h2 class="page-title mt-3">Notifications</h2>
            </div>
        </div>
    </div>
</div>

<div class="page-body">
    <div class="container-xl">
        <div class="card">
            <div class="row g-0">
                <div class="col-12 col-md-3 border-end">
                    <div class="card-body">
                        <h4 class="subheader">Profile settings</h4>
                        <div class="list-group list-group-transparent">
                            <?php foreach ($userNavLinks as $link): ?>
                                <a 
                                    <?php echo isset($link['href']) ? 'href="' . htmlspecialchars($link['href']) . '"' : 'href="#"'; ?>
                                    class="list-group-item list-group-item-action d-flex align-items-center <?php echo $link['active'] ? 'active' : ''; ?>"
                                    <?php echo !isset($link['href']) ? 'onclick="showSection(\'' . htmlspecialchars($link['id']) . '\')"' : ''; ?>
                                >
                                    <?php echo htmlspecialchars($link['name']); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-9 d-flex flex-column">
                    <div class="card-body" id="notifications">
                        <h2 class="mb-4">All Notifications</h2>
                        <div class="list-group list-group-flush list-group-hoverable" id="allNotificationsList">
                            <div class="list-group-item">Loading notifications...</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', async function() {
    try {
        const response = await fetch('../../operations/notification_operations.php?action=get_user_notifications');
        const result = await response.json();
        if (result.success && result.notifications) {
            const notificationList = document.getElementById('allNotificationsList');
            notificationList.innerHTML = '';

            if (result.notifications.length === 0) {
                notificationList.innerHTML = '<div class="list-group-item">No notifications found.</div>';
                return;
            }

            result.notifications.forEach(notification => {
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
                        ${notification.isRead ? '' : `
                        <div class="col-auto">
                            <button class="btn btn-sm btn-primary mark-as-read" data-notification-id="${notification.notificationID}">Mark as Read</button>
                        </div>
                        `}
                    </div>
                `;
                // Add click event to entire row, excluding the "Mark as Read" button
                if (notification.targetPage) {
                    listItem.addEventListener('click', function(event) {
                        // Prevent navigation if clicking the "Mark as Read" button
                        if (!event.target.closest('.mark-as-read')) {
                            window.location.href = notification.targetPage;
                        }
                    });
                }
                notificationList.appendChild(listItem);
            });

            document.querySelectorAll('.mark-as-read').forEach(button => {
                button.addEventListener('click', async function(event) {
                    // Prevent row click event from triggering
                    event.stopPropagation();
                    const notificationId = this.getAttribute('data-notification-id');
                    try {
                        const response = await fetch('../../operations/notification_operations.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: `action=mark_notification_read&notification_id=${notificationId}`
                        });
                        const result = await response.json();
                        if (result.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: 'Notification marked as read!',
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: result.message || 'Failed to mark notification as read.',
                                timer: 1500,
                                showConfirmButton: false
                            });
                        }
                    } catch (error) {
                        console.error('Error marking notification as read:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An error occurred. Please try again later.',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    }
                });
            });
        } else {
            document.getElementById('allNotificationsList').innerHTML = '<div class="list-group-item">No notifications found.</div>';
        }
    } catch (error) {
        console.error('Error fetching notifications:', error);
        document.getElementById('allNotificationsList').innerHTML = '<div class="list-group-item">Error loading notifications.</div>';
    }
});
</script>

<?php include 'footer.php' ?>