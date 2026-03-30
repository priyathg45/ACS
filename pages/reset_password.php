<?php include 'head.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="d-flex flex-column">
    <div class="page page-center">
        <div class="container container-tight py-4">
            <div class="card card-md">
                <div class="card-body">
                    <div class="text-center mb-4">
                        <img src="../dist/img/acs-logo.png" alt="TSS Logo" class="img-fluid-logo">
                    </div>
                    <h2 class="h2 text-center mb-4">Reset Your Password</h2>
                    <form method="post" id="resetPasswordForm">
                        <input type="hidden" name="token" id="token" value="<?php echo htmlspecialchars($_GET['token'] ?? ''); ?>">
                        <div class="mb-3">
                            <label class="form-label" for="newPassword">New Password</label>
                            <input type="password" id="newPassword" name="newPassword" class="form-control" placeholder="Enter new password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="confirmPassword">Confirm New Password</label>
                            <input type="password" id="confirmPassword" name="confirmPassword" class="form-control" placeholder="Confirm new password" required>
                        </div>
                        <div class="form-footer">
                            <button type="submit" class="btn btn-primary w-100">Reset Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="../dist/js/tabler.min.js?1748956457" defer></script>
    <script src="../preview/js/demo.min.js?1748956457" defer></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const resetPasswordForm = document.getElementById('resetPasswordForm');
            if (resetPasswordForm) {
                resetPasswordForm.addEventListener('submit', async function (e) {
                    e.preventDefault();

                    const token = document.getElementById('token').value;
                    const newPassword = document.getElementById('newPassword').value;
                    const confirmPassword = document.getElementById('confirmPassword').value;

                    if (!token) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Invalid token'
                        });
                        return;
                    }

                    if (newPassword !== confirmPassword) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Passwords do not match'
                        });
                        return;
                    }

                    try {
                        const response = await fetch('../operations/user_operations.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: `action=reset_password&token=${encodeURIComponent(token)}&newPassword=${encodeURIComponent(newPassword)}&confirmPassword=${encodeURIComponent(confirmPassword)}`
                        });

                        const result = await response.json();

                        if (result.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: 'Your password has been reset successfully. Redirecting to login...',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.href = 'login.php';
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: result.message
                            });
                        }
                    } catch (error) {
                        console.error('Reset password fetch error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An error occurred. Please try again later.'
                        });
                    }
                });
            }
        });
    </script>

    <?php include 'scripts.php'; ?>
</body>
</html>