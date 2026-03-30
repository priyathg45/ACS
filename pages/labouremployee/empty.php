<?php include_once('header.php'); ?>
<?php

require_once('../../service/UserService.php');
require_once('../../service/certificateService.php');

// Redirect to login if user_id is not set in session
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userService = new UserService();
$certificateService = new CertificateService();
$certificates = $certificateService->getCertificatesByUserId($_SESSION['user_id']);
?>

<!-- Page header -->
<div class="page-header d-print-none">
    <div class="container-xl">
        <div class="row g-2 align-items-center">
            <div class="col">
                <h2 class="page-title">Profile</h2>
            </div>
        </div>
    </div>
</div>

<!-- Page body -->
<div class="page-body">
    <div class="container-xl">
        <div class="row row-deck row-cards">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header card-header-light">
                        <h3 class="card-title">Profile</h3>
                    </div>
                    <div class="card-body text-center">
                        <img
                                id="profilePicture"
                                src="default-profile.png"
                                alt="User Profile"
                                class="w-8 h-8 mb-1 rounded-circle"
                                style="object-fit: cover;"
                        >
                        <h3 id="fullName" class="m-0 mb-2">Loading...</h3>
                        <span id="role" class="badge badge-outline mb-3" data-role="Loading...">Loading...</span>
                        <div class="list-group list-group-flush">
                            <div class="list-group-item">
                                <div class="row g-1 align-items-center">
                                    <div class="col-auto">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                             stroke-linecap="round" stroke-linejoin="round"
                                             class="icon icon-tabler icon-tabler-phone">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                            <path d="M5 4h4l2 5l-2.5 1.5a11 11 0 0 0 5 5l1.5 -2.5l5 2v4a2 2 0 0 1 -2 2a16 16 0 0 1 -15 -15a2 2 0 0 1 2 -2"/>
                                        </svg>
                                    </div>
                                    <div class="col">
                                        <strong>Phone:</strong> <span id="phone">Loading...</span>
                                    </div>
                                </div>
                            </div>
                            <div class="list-group-item">
                                <div class="row g-1 align-items-center">
                                    <div class="col-auto">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                             stroke-linecap="round" stroke-linejoin="round"
                                             class="icon icon-tabler icon-tabler-mail">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                                            <polyline points="3 7 12 13 21 7"/>
                                        </svg>
                                    </div>
                                    <div class="col">
                                        <strong>Email:</strong> <span id="email">Loading...</span>
                                    </div>
                                </div>
                            </div>
                            <div class="list-group-item">
                                <div class="row g-1 align-items-center">
                                    <div class="col-auto">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                             stroke-linecap="round" stroke-linejoin="round"
                                             class="icon icon-tabler icon-tabler-circle-check">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                            <circle cx="12" cy="12" r="9"/>
                                            <path d="M9 12l2 2l4 -4"/>
                                        </svg>
                                    </div>
                                    <div class="col">
                                        <strong>Status:</strong>
                                        <span id="status" class="badge" data-status="Loading...">Loading...</span>
                                    </div>
                                </div>
                            </div>
                            <div class="list-group-item">
                                <div class="row g-1 align-items-center">
                                    <div class="col-auto">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                             stroke-linecap="round" stroke-linejoin="round"
                                             class="icon icon-tabler icon-tabler-login">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                            <path d="M14 8v-2a2 2 0 0 0 -2 -2h-7a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h7a2 2 0 0 0 2 -2v-2"/>
                                            <path d="M20 12h-13l3 -3m0 6l-3 -3"/>
                                        </svg>
                                    </div>
                                    <div class="col">
                                        <strong>Last Login:</strong> <span id="lastLogin">Loading...</span>
                                    </div>
                                </div>
                            </div>
                            <div class="list-group-item">
                                <div class="row g-1 align-items-center">
                                    <div class="col-auto">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                             stroke-linecap="round" stroke-linejoin="round"
                                             class="icon icon-tabler icon-tabler-calendar">
                                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                            <rect x="4" y="5" width="16" height="16" rx="2"/>
                                            <line x1="16" y1="3" x2="16" y2="7"/>
                                            <line x1="8" y1="3" x2="8" y2="7"/>
                                            <line x1="4" y1="11" x2="20" y2="11"/>
                                            <line x1="11" y1="15" x2="12" y2="15"/>
                                            <line x1="12" y1="15" x2="12" y2="16"/>
                                        </svg>
                                    </div>
                                    <div class="col">
                                        <strong>Member Since:</strong> <span id="createdAt">Loading...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <hr class="my-4">
                        <div class="d-flex justify-content-center gap-2">
                            <a href="settings.php" class="btn btn-primary">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                     viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                     stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                     class="icon icon-2">
                                    <path d="M12 20h9"/>
                                    <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/>
                                </svg>
                                Edit Profile
                            </a>
                            <a href="monthlyVerification.php" class="btn btn-primary">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                     viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                     stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                     class="icon icon-2">
                                    <path d="M12 5l0 14"></path>
                                    <path d="M5 12l14 0"></path>
                                </svg>
                                Add Monthly Verification
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header card-header-light position-relative">
                        <h3 class="card-title">Certifications</h3>
                        <a href="#"
                           class="btn btn-primary position-absolute top-0 end-0 m-2"
                           data-bs-toggle="modal"
                           data-bs-target="#modal-report">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                 stroke-linecap="round" stroke-linejoin="round" class="icon icon-2">
                                <path d="M12 5l0 14"></path>
                                <path d="M5 12l14 0"></path>
                            </svg>
                            Add new
                        </a>
                    </div>
                    <div class="card-body">

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include_once('../components/footer.php'); ?>
