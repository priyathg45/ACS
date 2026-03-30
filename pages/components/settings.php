<?php

include 'header.php';


$role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : '';
$vehicleCompliance = isset($_SESSION['vehicle_compliance']) ? $_SESSION['vehicle_compliance'] : 0;
$navLinks = [
    'Admin' => [
        ['name' => 'My Account', 'id' => 'myAccount', 'active' => true],
        ['name' => 'My Notifications', 'id' => 'notifications','href' => './notifications.php', 'active' => false],
   
    ],
    'DirectEmployee' => [
        ['name' => 'My Account', 'id' => 'myAccount', 'active' => true],
        ],
    'SubEmployee' => [
        ['name' => 'My Account', 'id' => 'myAccount', 'active' => true],
        ],
    'Subcontractor' => [
        ['name' => 'My Account', 'id' => 'myAccount', 'active' => true],
      
    ],
    'Accountant' => [
        ['name' => 'My Account', 'id' => 'myAccount', 'active' => true],
        
          ['name' => 'My Notifications', 'id' => 'notifications','href' => './notifications.php', 'active' => false],
    ],
    'Manager' => [
        ['name' => 'My Account', 'id' => 'myAccount', 'active' => true],
        ['name' => 'My Notifications', 'id' => 'notifications', 'active' => false]
         ],
    'LabourEmployee' => [
        ['name' => 'My Account', 'id' => 'myAccount', 'active' => true],
    ]
];

if ($vehicleCompliance) {
    $navLinks['Admin'][] = ['name' => 'Vehicle compliance', 'id' => 'monthlyVerification', 'href' => './monthlyVerification.php', 'active' => false];
    $navLinks['DirectEmployee'][] = ['name' => 'Vehicle compliance', 'id' => 'monthlyVerification', 'href' => './monthlyVerification.php', 'active' => false];
    $navLinks['SubEmployee'][] = ['name' => 'Vehicle compliance', 'id' => 'monthlyVerification', 'href' => './monthlyVerification.php', 'active' => false];
    $navLinks['LabourEmployee'][] = ['name' => 'Vehicle compliance', 'id' => 'monthlyVerification', 'href' => './monthlyVerification.php', 'active' => false];
    $navLinks['Subcontractor'][] = ['name' => 'Vehicle compliance', 'id' => 'monthlyVerification', 'href' => './monthlyVerification.php', 'active' => false];

}

// Add common links for DirectEmployee and SubEmployee
$navLinks['DirectEmployee'][] = ['name' => 'My Certificates', 'id' => 'certificates', 'href' => './certificates.php', 'active' => false];
$navLinks['DirectEmployee'][] = ['name' => 'My Notifications', 'id' => 'notifications','href' => './notifications.php', 'active' => false];

$navLinks['SubEmployee'][] = ['name' => 'My Certificates', 'id' => 'certificates', 'href' => './certificates.php', 'active' => false];
$navLinks['SubEmployee'][] = ['name' => 'My Notifications', 'id' => 'notifications','href' => './notifications.php', 'active' => false];

$navLinks['Subcontractor'][] = ['name' => 'My Certificates', 'id' => 'certificates', 'href' => './certificates.php', 'active' => false];
$navLinks['Subcontractor'][] = ['name' => 'My Notifications', 'id' => 'notifications','href' => './notifications.php', 'active' => false];

$navLinks['LabourEmployee'][] = ['name' => 'My Notifications', 'id' => 'notifications','href' => './notifications.php', 'active' => false];

$userNavLinks = isset($navLinks[$role]) ? $navLinks[$role] : [];
?>

<div class="page-header d-print-none">
    <div class="container-xl">
        <div class="row g-2 align-items-center">
            <div class="col">
                <h2 class="page-title mt-3">Account Settings</h2>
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
                    <div class="card-body" id="myAccount">
                        <h2 class="mb-4">My Account</h2>
                        <form id="updateProfileForm" enctype="multipart/form-data">
                            <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($_SESSION['user_id']); ?>">
                            <h3 class="card-title">Profile Details</h3>
                            <div class="row align-items-center">
                                <div class="col-auto">
                                    <span class="avatar avatar-2xl" id="profileAvatar" <?php
                                        echo !empty($_SESSION['profile_picture']) 
                                            ? 'style="background-image: url(../../uploads/avatars/' . htmlspecialchars($_SESSION['profile_picture']) . ')"' 
                                            : ''; 
                                    ?>></span>
                                </div>
                                <div class="col-auto">
                                    <input type="file" class="btn" id="profilePicture" name="profile_picture" accept="image/*">
                                </div>
                                <div class="col-auto">
                                    <a href="#" class="btn btn-ghost-danger" id="deleteAvatar">Delete avatar</a>
                                    <input type="hidden" id="deletePicture" name="delete_picture" value="0">
                                </div>
                            </div>

                            <h3 class="card-title mt-4">Personal Details</h3>
                            <div class="row g-3">
                                <div class="col-md">
                                    <div class="form-label">First Name</div>
                                    <input type="text" class="form-control" name="first_name" value="<?php echo htmlspecialchars($_SESSION['user_first_name'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md">
                                    <div class="form-label">Last Name</div>
                                    <input type="text" class="form-control" name="last_name" value="<?php echo htmlspecialchars($_SESSION['user_last_name'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md">
                                    <div class="form-label">Phone</div>
                                    <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($_SESSION['phone'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <h3 class="card-title mt-4">Email</h3>
                            <p class="card-subtitle">This contact will be shown to others publicly, so choose it carefully.</p>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <input type="hidden" name="role" value="<?php echo htmlspecialchars($_SESSION['user_role'] ?? ''); ?>">
                            <input type="hidden" name="status" value="<?php echo htmlspecialchars($_SESSION['status'] ?? 'Active'); ?>">
                            <h3 class="card-title mt-4">Password</h3>
                            <p class="card-subtitle">Enter your current password and a new password to change it. Leave blank to keep current password.</p>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <input type="password" class="form-control" name="current_password" placeholder="Current Password">
                                </div>
                                <div class="col-md-6">
                                    <input type="password" class="form-control" name="password" placeholder="New Password">
                                </div>
                                <div class="col-md-6">
                                    <input type="password" class="form-control" name="confirm_password" placeholder="Confirm New Password">
                                </div>
                            </div>
                        </form>
                        <div class="card-footer bg-transparent mt-4">
                            <div class="btn-list justify-content-end">
                                <a href="#" class="btn">Cancel</a>
                                <button type="submit" form="updateProfileForm" class="btn btn-primary">Submit</button>
                            </div>
                        </div>
                    </div>

                    <?php if ($role === 'Admin'): ?>
                        <div class="card-body" id="notifications" style="display: none;">
                            <h2 class="mb-4">Notifications</h2>
                            <!-- Notifications content placeholder -->
                        </div>
                        
                    <?php else: ?>
                        <div class="card-body" id="notifications" style="display: none;">
                            <h2 class="mb-4">Notifications</h2>
                            <!-- Notifications content placeholder -->
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>


<script>
    function showSection(sectionId) {
        // Hide all sections
        document.querySelectorAll('.card-body[id]').forEach(section => {
            section.style.display = 'none';
        });
        // Show selected section
        const section = document.getElementById(sectionId);
        if (section) {
            section.style.display = 'block';
        }
        // Update active navigation link
        document.querySelectorAll('.list-group-item').forEach(item => {
            item.classList.remove('active');
            if (item.getAttribute('onclick') === `showSection('${sectionId}')`) {
                item.classList.add('active');
            }
        });

       
    }

    function loadJobs() {
        fetch('../../operations/safetysheet_operations.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'action=get_jobs'
        })
        .then(response => response.json())
        .then(data => {
            const select = document.getElementById('jobSelect');
            select.innerHTML = '<option value="">Select a job</option>';
            if (data.success && data.data.length > 0) {
                data.data.forEach(job => {
                    const option = document.createElement('option');
                    option.value = job.jobID;
                    option.textContent = job.jobName;
                    select.appendChild(option);
                });
            }
        })
        .catch(error => {
            console.error('Error loading jobs:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Failed to load jobs.',
                timer: 1500,
                showConfirmButton: false
            });
        });
    }

    function loadSafetySheets() {
        fetch('../../operations/safetysheet_operations.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'action=get_safety_sheets'
        })
        .then(response => response.json())
        .then(data => {
            const list = document.getElementById('safetySheetsList');
            list.innerHTML = '';
            if (data.success && data.data.length > 0) {
                data.data.forEach(sheet => {
                    const item = document.createElement('a');
                    item.href = `../../${sheet.filePath}`;
                    item.target = '_blank';
                    item.className = 'list-group-item list-group-item-action';
                    item.textContent = sheet.fileName;
                    list.appendChild(item);
                });
            } else {
                list.innerHTML = '<div class="text-muted">No safety sheets found.</div>';
            }
        })
        .catch(error => {
            console.error('Error loading safety sheets:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Failed to load safety sheets.',
                timer: 1500,
                showConfirmButton: false
            });
        });
    }

    // Load user data for Subcontractor
    <?php if ($role === 'Subcontractor'): ?>
        document.addEventListener('DOMContentLoaded', async () => {
            try {
                const response = await fetch('../../operations/user_operations.php?action=get_user&id=<?php echo json_encode($_SESSION['user_id']); ?>', {
                    method: 'GET'
                });
                const data = await response.json();

                if (data.success) {
                    const user = data.user;
                    document.querySelector('input[name="first_name"]').value = user.first_name;
                    document.querySelector('input[name="last_name"]').value = user.last_name;
                    document.querySelector('input[name="phone"]').value = user.phone || '';
                    document.querySelector('input[name="email"]').value = user.email;
                    document.querySelector('input[name="role"]').value = user.role;
                    document.querySelector('input[name="status"]').value = user.status;
                    document.getElementById('profileAvatar').style.backgroundImage = user.profile_picture 
                        ? `url(../../uploads/avatars/${user.profile_picture})` 
                        : "url('../../static/avatars/000m.jpg')";
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Failed to load user data',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            } catch (error) {
                console.error('Error fetching user data:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to load profile data',
                    timer: 1500,
                    showConfirmButton: false
                });
            }
        });
    <?php endif; ?>

    // // Handle Safety Sheet Modal for Admin
    // <?php if ($role === 'Admin'): ?>
    //     document.getElementById('addSafetySheetModal').addEventListener('show.bs.modal', function () {
    //         loadJobs();
    //     });

    //     document.getElementById('addSafetySheetForm').addEventListener('submit', async function(e) {
    //         e.preventDefault();
    //         const formData = new FormData(this);
    //         formData.append('action', 'add_safety_sheet');

    //         try {
    //             const response = await fetch('../../operations/safetysheet_operations.php', {
    //                 method: 'POST',
    //                 body: formData
    //             });
    //             const result = await response.json();
    //             if (result.success) {
    //                 Swal.fire({
    //                     icon: 'success',
    //                     title: 'Success',
    //                     text: result.message,
    //                     timer: 1500,
    //                     showConfirmButton: false
    //                 }).then(() => {
    //                     document.getElementById('addSafetySheetForm').reset();
    //                     document.querySelector('.btn-close').click();
    //                     loadSafetySheets();
    //                 });
    //             } else {
    //                 Swal.fire({
    //                     icon: 'error',
    //                     title: 'Error',
    //                     text: result.message,
    //                     timer: 1500,
    //                     showConfirmButton: false
    //                 });
    //             }
    //         } catch (error) {
    //             console.error('Error:', error);
    //             Swal.fire({
    //                 icon: 'error',
    //                 title: 'Error',
    //                 text: 'An error occurred while adding the safety sheet.',
    //                 timer: 1500,
    //                 showConfirmButton: false
    //             });
    //         }
    //     });
    // <?php endif; ?>

    // Handle avatar deletion
    document.getElementById('deleteAvatar').addEventListener('click', function(e) {
        e.preventDefault();
        document.getElementById('deletePicture').value = '1';
        document.getElementById('profileAvatar').style.backgroundImage = "url('../../static/avatars/000m.jpg')";
    });

    // Handle profile form submission
    document.getElementById('updateProfileForm').addEventListener('submit', async function(e) {
        e.preventDefault();

        const currentPassword = document.querySelector('input[name="current_password"]').value;
        const password = document.querySelector('input[name="password"]').value;
        const confirmPassword = document.querySelector('input[name="confirm_password"]').value;

        // Validate password fields
        if (password || confirmPassword || currentPassword) {
            if (!currentPassword) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Please enter your current password.',
                    timer: 1500,
                    showConfirmButton: false
                });
                return;
            }
            if (password !== confirmPassword) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'New passwords do not match!',
                    timer: 1500,
                    showConfirmButton: false
                });
                return;
            }
        }

        const formData = new FormData(this);
        formData.append('action', 'update_user');

        try {
            const response = await fetch('../../operations/user_operations.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();
            if (result.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: 'Profile updated successfully!',
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: result.message || 'Failed to update profile. Please try again.',
                    timer: 1500,
                    showConfirmButton: false
                });
            }
        } catch (error) {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'An error occurred. Please try again later.',
                timer: 1500,
                showConfirmButton: false
            });
        }
    });
</script>

<?php include 'footer.php'; ?>