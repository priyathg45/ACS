<?php
include 'header.php';

// Get user ID from URL parameter
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($user_id <= 0) {
    $redirect_page = ($_SESSION['user_role'] === 'Subcontractor') ? 'subemployees.php' : 'employee.php';
    header("Location: $redirect_page");
    exit;
}

// Define role-specific configurations
$roleConfig = [
    'Admin' => [
        'allowed_roles' => ['Admin', 'Manager'],
        'redirect_page' => 'employee.php',
        'fetch_user_params' => ['id' => $user_id],
        'badge_class' => 'bg-orange-lt'
    ],
    'Manager' => [
        'allowed_roles' => ['Admin', 'Manager'],
        'redirect_page' => 'employee.php',
        'fetch_user_params' => ['id' => $user_id],
        'badge_class' => 'bg-orange-lt'
    ],
    'Subcontractor' => [
        'allowed_roles' => ['Subcontractor'],
        'redirect_page' => 'subemployees.php',
        'fetch_user_params' => ['id' => $user_id, 'subcontractorID' => $_SESSION['user_id'] ?? null],
        'badge_class' => 'bg-orange-lt'
    ]
];

// Get current user role and configuration
$role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : '';
$config = isset($roleConfig[$role]) ? $roleConfig[$role] : null;

// Protect page: Check role and redirect if unauthorized
if (!$config || !in_array($role, $config['allowed_roles']) || ($role === 'Subcontractor' && !isset($_SESSION['user_id']))) {
    header('Location: /dashboard/index.php');
    exit;
}
?>
<style>
    .badge-outline-success {
        border: 1px solid #28a745;
        color: #28a745;
        background-color: transparent;
    }

    .badge-outline-danger {
        border: 1px solid #dc3545;
        color: #dc3545;
        background-color: transparent;
    }
</style>
<div class="page-header d-print-none">
    <div class="container-xl">
        <div class="row g-2 align-items-center">
            <div class="col">
                <h2 class="page-title mt-3">User Profile and History</h2>
            </div>
        </div>
    </div>
</div>

<div class="page-body">
    <div class="container-xl">
        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs" data-bs-toggle="tabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <a href="#tabs-profile" class="nav-link active" data-bs-toggle="tab" aria-selected="true" role="tab">User Profile</a>
                    </li>
                  <li class="nav-item" role="presentation" id="document-history-tab" style="display: none;">
                        <a href="#tabs-history" class="nav-link" data-bs-toggle="tab" aria-selected="false" role="tab">Document History</a>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content">
                    <!-- User Profile Tab -->
                    <div class="tab-pane active show" id="tabs-profile" role="tabpanel">
                        <div class="row row-deck row-cards">
                            <div class="col-md-4">
                                <div class="card" style="height: 400px; display: flex; flex-direction: column; justify-content: center;">
                                    <div class="card-body p-4 text-center">
                                        <span id="profilePicture" class="avatar avatar-xl mb-3" style="background-image: url(../../static/avatars/000m.jpg);" data-fullname="Loading..."></span>
                                        <h3 id="fullName" class="m-0 mb-1">Loading...</h3>
                                        <div class="mt-3">
                                            <span id="role" class="badge <?php echo htmlspecialchars($config['badge_class']); ?>" data-role="Loading...">Loading...</span>
                                        </div>
                                        <div class="text-muted mt-3">
                                            <div class="mb-2"><strong>Phone:</strong> <span id="phone">Loading...</span></div>
                                            <div class="mb-2"><strong>Email:</strong> <span id="email">Loading...</span></div>
                                            <div class="mb-2"><strong>Status:</strong> <span id="status" class="badge" data-status="Loading...">Loading...</span></div>
                                            <div class="mb-2"><strong>Last Login:</strong> <span id="lastLogin">Loading...</span></div>
                                            <div class="mb-2"><strong>Member Since:</strong> <span id="createdAt">Loading...</span></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-8 d-flex flex-column">
    <!-- Required Certificates Section -->
    <div class="card mb-4">
        <div class="card-header card-header-light">
            <h3 class="card-title">Required Certificates</h3>
            <p class="text-muted small mb-0">Certificates required for this user's role</p>
        </div>
        <div class="card-body" id="requiredCertificatesContainer">
            <p class="text-muted">Loading required certificates...</p>
        </div>
    </div>

    <!-- Additional Certificates Section -->
    <div class="card">
        <div class="card-header card-header-light position-relative">
            <h3 class="card-title">Additional Certificates</h3>
            <p class="text-muted small mb-0">Additional certificates uploaded by the user</p>
        </div>
        <div class="card-body" id="certificatesContainer">
            <p class="text-muted">Loading certificates...</p>
        </div>
    </div>
</div>

                        </div>
                    </div>
                    <!-- Document History Tab -->
                    <div class="tab-pane" id="tabs-history" role="tabpanel">
                        <h2 class="mb-4">Document History</h2>
                        <p class="card-subtitle">View all previously uploaded documents.</p>
                        <div class="card-body" id="documentsContainer">
                            <p class="text-muted">Loading documents...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Image Modal -->
<div class="modal modal-blur fade" id="imageModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-body p-0">
                <div class="text-center">
                    <img id="modalImage" src="" class="img-fluid" style="max-height: 80vh;" alt="Document Image">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<!-- Detailed View Modal for Required Certificates -->
<div class="modal modal-blur fade" id="viewRequiredCertificateModal" tabindex="-1" aria-labelledby="viewRequiredCertificateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewRequiredCertificateModalLabel">Certificate Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Certificate Name</label>
                            <input type="text" class="form-control" id="viewCertificateName" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <span id="viewCertificateStatus" class="badge"></span>
                        </div>
                        <div id="viewCertificateDates" style="display: none;">
                            <div class="mb-3">
                                <label class="form-label">Issue Date</label>
                                <input type="text" class="form-control" id="viewIssueDate" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Expiry Date</label>
                                <input type="text" class="form-control" id="viewExpiryDate" readonly>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div id="viewCertificateImageContainer" style="display: none;">
                            <label class="form-label">Certificate Image</label>
                            <div class="text-center">
                                <img id="viewCertificateImage" src="" alt="Certificate Image" class="img-fluid rounded" style="max-height: 300px;">
                            </div>
                        </div>
                        <div id="noCertificateMessage" class="text-center text-muted" style="display: none;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon text-muted mb-2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14,2 14,8 20,8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                                <polyline points="10,9 9,9 8,9"></polyline>
                            </svg>
                            <p>No certificate uploaded yet</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const userID = <?php echo json_encode($user_id); ?>;
    const currentYear = new Date().getFullYear();
    const currentMonth = new Date().getMonth() + 1; // JavaScript months are 0-based
 // Utility function for consistent DD/MM/YYYY date formatting
    function formatDateDDMMYYYY(dateInput) {
        if (!dateInput) return 'N/A';
        const date = new Date(dateInput);
        if (isNaN(date.getTime())) return 'Invalid Date';
        return date.toLocaleDateString('en-GB', { day: '2-digit', month: '2-digit', year: 'numeric' });
    }

    // Utility function for consistent DD/MM/YYYY with time formatting
    function formatDateTimeDDMMYYYY(dateInput) {
        if (!dateInput) return 'Never';
        const date = new Date(dateInput);
        if (isNaN(date.getTime())) return 'Invalid Date';
        return date.toLocaleDateString('en-GB', { 
            day: '2-digit', 
            month: '2-digit', 
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            hour12: true
        });
    }

    // Build query string for fetching user data
    const fetchUserParams = <?php echo json_encode($config['fetch_user_params']); ?>;
    const queryString = Object.keys(fetchUserParams)
        .map(key => `${encodeURIComponent(key)}=${encodeURIComponent(fetchUserParams[key])}`)
        .join('&');

    // Fetch user profile data
    fetch(`../../operations/user_operations.php?action=get_user&${queryString}`, {
        method: 'GET'
    })
        .then(response => {
            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
            return response.json();
        })
        .then(data => {
            console.log('User fetch response:', data); // Debug log
            if (data.success && data.user) {
                const userData = data.user;
                const profilePicture = document.getElementById('profilePicture');
                if (userData.profile_picture) {
                    profilePicture.style.backgroundImage = `url(../../uploads/avatars/${userData.profile_picture})`;
                    profilePicture.removeAttribute('data-fullname');
                    profilePicture.textContent = '';
                } else {
                    const fullName = `${userData.first_name} ${userData.last_name}`;
                    profilePicture.setAttribute('data-fullname', fullName);
                    profilePicture.style.backgroundImage = 'none';
                    profilePicture.textContent = fullName;
                }
                profilePicture.alt = `${userData.first_name} ${userData.last_name}`;
                document.getElementById('fullName').textContent = `${userData.first_name} ${userData.last_name}`;

                const roleSpan = document.getElementById('role');
                roleSpan.textContent = formatRole(userData.role);
                roleSpan.setAttribute('data-role', userData.role);

                document.getElementById('phone').textContent = userData.phone || 'Not provided';
                document.getElementById('email').textContent = userData.email;

                const statusSpan = document.getElementById('status');
                statusSpan.textContent = userData.status;
                statusSpan.setAttribute('data-status', userData.status);
                statusSpan.className = 'badge';
                if (userData.status.toLowerCase() === 'active') {
                    statusSpan.classList.add('bg-success-lt');
                } else if (userData.status.toLowerCase() === 'inactive') {
                    statusSpan.classList.add('bg-danger-lt');
                } else {
                    statusSpan.classList.add('bg-secondary');
                }

                document.getElementById('lastLogin').textContent = userData.last_login ? 
                   formatDateTimeDDMMYYYY(userData.last_login) : 'Never';

                document.getElementById('createdAt').textContent = userData.createdAt ? 
                   formatDateDDMMYYYY(userData.createdAt) : 'N/A';
                    // Show/hide Document History tab based on vehicle compliance
                const documentHistoryTab = document.getElementById('document-history-tab');
                if (userData.vehicle_compliance == 1) {
                    documentHistoryTab.style.display = 'block';
                    userHasVehicleCompliance = true;
                } else {
                    documentHistoryTab.style.display = 'none';
                    userHasVehicleCompliance = false;
                }

                // Load documents after user data is loaded
                loadDocuments();
            } else {
                throw new Error(data.message || 'Failed to load user data');
            }
        })
        .catch(error => {
            console.error('Error fetching user data:', error);
            Swal.fire({
                icon: 'error',
                title: 'Profile Load Error',
                text: error.message || 'Unable to load profile data.',
                timer: 3000,
                showConfirmButton: false
            }).then(() => {
                window.location.href = '<?php echo htmlspecialchars($config['redirect_page']); ?>';
            });
        });

     // Fetch required certificates data
    fetch(`../../operations/required_certificate_operations.php?action=get_user_required_certificates&userID=${userID}`, {
        method: 'GET'
    })
    .then(response => {
        if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
        return response.json();
    })
    .then(data => {
        const container = document.getElementById('requiredCertificatesContainer');
        if (data.success && data.data.length > 0) {
            let html = '<div class="row g-3">';
            data.data.forEach(cert => {
                const hasUpload = cert.hasUpload == 1;
               const cardClass = hasUpload ? '' : 'bg-danger-lt';
                const iconClass = hasUpload ? 'text-muted' : 'text-danger';
                const statusText = hasUpload ? 'Uploaded' : 'Not Uploaded';

                let uploadInfo = '';
                if (hasUpload) {
                   
                    uploadInfo = `
                     <div class="text-muted small mt-1">
                       <div>Issued: ${formatDateDDMMYYYY(cert.issueDate)}</div>
                            ${cert.expiryDate ? `<div>Expires: ${formatDateDDMMYYYY(cert.expiryDate)}</div>` : ''}
                        </div>
                    `;
                }

                html += `
                    <div class="col-md-6 col-lg-4">
                        <div class="card ${cardClass} h-100" style="cursor: pointer;" 
                             onclick="openDetailedCertificateView('${cert.requiredCertificateID}', '${cert.name}', ${hasUpload ? cert.uploadID : 'null'})">
                            <div class="card-body text-center">
                                <div class="mb-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" 
                                         fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" 
                                         stroke-linejoin="round" class="icon ${iconClass}">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14,2 14,8 20,8"></polyline>
                                        <line x1="16" y1="13" x2="8" y2="13"></line>
                                        <line x1="16" y1="17" x2="8" y2="17"></line>
                                        <polyline points="10,9 9,9 8,9"></polyline>
                                    </svg>
                                </div>
                                <h5 class="card-title">${cert.name}</h5>
                                <span class="badge ${hasUpload ? 'badge-outline-success' : 'badge-outline-danger'}">${statusText}</span>
                                ${uploadInfo}
                            </div>
                        </div>
                    </div>
                `;
            });
            html += '</div>';
            container.innerHTML = html;
        } else {
            container.innerHTML = '<p class="text-muted">No required certificates assigned.</p>';
        }
    })
    .catch(error => {
        console.error('Error fetching required certificates:', error);
        document.getElementById('requiredCertificatesContainer').innerHTML = '<p class="text-danger">Failed to load required certificates.</p>';
    });

    // Open detailed certificate view modal
    window.openDetailedCertificateView = function(requiredCertificateID, certificateName, uploadID) {
        document.getElementById('viewCertificateName').value = certificateName;

        if (uploadID && uploadID !== 'null') {
            // Load existing upload data
            fetch(`../../operations/required_certificate_operations.php?action=get_user_required_certificates&userID=${userID}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const cert = data.data.find(c => c.requiredCertificateID == requiredCertificateID);
                    if (cert && cert.hasUpload) {
                        // Show uploaded certificate details
                        document.getElementById('viewCertificateStatus').textContent = 'Uploaded';
                        document.getElementById('viewCertificateStatus').className = 'badge badge-outline-success';

                       document.getElementById('viewIssueDate').value = formatDateDDMMYYYY(cert.issueDate);
                        document.getElementById('viewExpiryDate').value = cert.expiryDate ? formatDateDDMMYYYY(cert.expiryDate) : 'Not specified';
                        document.getElementById('viewCertificateDates').style.display = 'block';

                        if (cert.certificateImage) {
                            document.getElementById('viewCertificateImage').src = `../../uploads/required_certificates/${cert.certificateImage}`;
                            document.getElementById('viewCertificateImageContainer').style.display = 'block';
                            document.getElementById('noCertificateMessage').style.display = 'none';
                        } else {
                            document.getElementById('viewCertificateImageContainer').style.display = 'none';
                            document.getElementById('noCertificateMessage').style.display = 'block';
                        }
                    }
                }
            });
        } else {
            // Show pending upload status
            document.getElementById('viewCertificateStatus').textContent = 'Not Uploaded';
            document.getElementById('viewCertificateStatus').className = 'badge badge-outline-danger';

            document.getElementById('viewCertificateDates').style.display = 'none';
            document.getElementById('viewCertificateImageContainer').style.display = 'none';
            document.getElementById('noCertificateMessage').style.display = 'block';
        }

        const modal = new bootstrap.Modal(document.getElementById('viewRequiredCertificateModal'));
        modal.show();
    };

    // Fetch regular certificates data
   fetch(`../../operations/certificate_operations.php?action=get_certificates_by_user&userID=${userID}`, {
        method: 'GET'
    })
        .then(response => {
            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
            return response.json();
        })
        .then(data => {
            const container = document.getElementById('certificatesContainer');
            if (data.success && data.certificates.length > 0) {
                let html = '<div class="list-group list-group-flush">';
                data.certificates.forEach(cert => {
                    const expiryDate = cert.expiryDate && cert.expiryDate !== '0000-00-00' ? new Date(cert.expiryDate) : null;
                    const issueDate = new Date(cert.issueDate);
                    let expiryStatus = '';
                    if (cert.certificateType === 'Renewable' && expiryDate) {
                        const now = new Date();
                        now.setHours(0, 0, 0, 0);
                        const oneMonthFromNow = new Date(now.getTime() + 30 * 24 * 60 * 60 * 1000);
                        if (expiryDate < now) {
                            expiryStatus = '<span class="badge bg-danger-lt ms-1">Expired</span>';
                        } else if (expiryDate < oneMonthFromNow) {
                            expiryStatus = '<span class="badge bg-warning-lt ms-1">Expires Soon</span>';
                        }
                    }
                    html += `
                        <div class="list-group-item">
                            <div class="row g-3 align-items-center">
                                <div class="col-auto">
                                   <div class="d-flex gap-2">
                                        <div>
                                            <div class="text-muted small mb-1">Front</div>
                                            <img src="../../uploads/certificates/${cert.certificateImage || 'certificate.png'}"
                                                 class="rounded"
                                                 style="width: 120px; height: 80px; object-fit: cover;"
                                                 alt="Certificate Front">
                                        </div>
                                        ${cert.certificateImageBack ? `
                                            <div>
                                                <div class="text-muted small mb-1">Back</div>
                                                <img src="../../uploads/certificates/${cert.certificateImageBack}"
                                                     class="rounded"
                                                     style="width: 120px; height: 80px; object-fit: cover;"
                                                     alt="Certificate Back">
                                            </div>
                                        ` : ''}
                                    </div>
                                </div>
                                <div class="col">
                                    <h4 class="mb-2">${cert.name}</h4>
                                    <div class="d-flex flex-wrap gap-2 mb-2">
                                        <span class="badge bg-primary-lt">${cert.certificateCategory}</span>
                                        <span class="badge ${cert.certificateType === 'Renewable' ? 'bg-warning-lt' : 'bg-success-lt'}">
                                            ${cert.certificateType}
                                        </span>
                                    </div>
                                    <div class="text-muted small">
                                        <div class="d-flex">
                                           <strong>Issued On:</strong> ${formatDateDDMMYYYY(cert.issueDate)}
                                        </div>
                                        ${expiryDate && cert.expiryDate !== '0000-00-00' ? `
                                            <div class="d-flex align-items-center">
                                               <strong>Expires:</strong> ${formatDateDDMMYYYY(cert.expiryDate)}
                                                ${expiryStatus}
                                            </div>
                                        ` : ''}
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
                container.innerHTML = html;
            } else {
                container.innerHTML = '<p class="text-muted">No certificates added yet.</p>';
            }
        })
        .catch(error => {
            console.error('Error fetching certificates:', error);
            document.getElementById('certificatesContainer').innerHTML = '<p class="text-danger">Failed to load certificates.</p>';
        });

    // Fetch documents data
   // Fetch documents data - only if user has vehicle compliance
    let userHasVehicleCompliance = false;

    // Function to load documents (called after user data is loaded)
    function loadDocuments() {
        if (!userHasVehicleCompliance) {
            document.getElementById('documentsContainer').innerHTML = '<p class="text-muted">Vehicle compliance not enabled for this user.</p>';
            return;
        }

        fetch(`../../operations/document_operations.php?action=get_documents_by_user&userID=${userID}`, {
            method: 'GET'
        })
        .then(response => {
            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
            return response.json();
        })
        .then(data => {
            console.log('Document fetch response:', data); // Debug log
            const container = document.getElementById('documentsContainer');
            if (data.success && data.documents && data.documents.length > 0) {
                // Sort documents: current month first, then by uploaded_at DESC
                data.documents.sort((a, b) => {
                    const dateA = new Date(a.uploaded_at);
                    const dateB = new Date(b.uploaded_at);
                    const isCurrentMonthA = dateA.getFullYear() === currentYear && dateA.getMonth() + 1 === currentMonth;
                    const isCurrentMonthB = dateB.getFullYear() === currentYear && dateB.getMonth() + 1 === currentMonth;
                    if (isCurrentMonthA && !isCurrentMonthB) return -1;
                    if (!isCurrentMonthA && isCurrentMonthB) return 1;
                    return dateB - dateA; // Sort by uploaded_at DESC
                });

                let html = '<div class="list-group list-group-flush">';
                data.documents.forEach(doc => {
                    const uploadedDate = new Date(doc.uploaded_at);
                    const expiryDate = doc.expiry_date && doc.expiry_date !== '0000-00-00' ? new Date(doc.expiry_date) : null;
                    const isCurrentMonth = uploadedDate.getFullYear() === currentYear && uploadedDate.getMonth() + 1 === currentMonth;
                    let expiryStatus = '';
                    if (doc.is_expired) {
                        expiryStatus = '<span class="badge bg-danger-lt ms-1">Expired</span>';
                    } else if (expiryDate) {
                        const now = new Date();
                        const oneMonthFromNow = new Date(now.getTime() + 30 * 24 * 60 * 60 * 1000);
                        if (expiryDate < oneMonthFromNow) {
                            expiryStatus = '<span class="badge bg-warning-lt ms-1">Expires Soon</span>';
                        }
                    }
                    html += `
                        <div class="list-group-item">
                            <div class="row g-3 align-items-center">
                                <div class="col">
                                   <h4 class="mb-2">Uploaded on ${formatDateDDMMYYYY(doc.uploaded_at)}</h4>
                                    <div class="d-flex flex-wrap gap-2 mb-2">
                                        ${isCurrentMonth ? `
                                            <span class="badge bg-info-lt">Current Month</span>
                                        ` : ''}
                                        ${expiryDate ? `
                                            <span class="badge bg-primary-lt">
                                                Expires: ${formatDateDDMMYYYY(doc.expiry_date)}
                                                ${expiryStatus}
                                            </span>
                                        ` : ''}
                                    </div>
                                    ${doc.notes ? `
                                        <div class="mb-2">
                                            <strong>Notes:</strong>
                                            <p class="text-muted">${doc.notes}</p>
                                        </div>
                                    ` : ''}
                                    <div class="row g-2">
                                        ${doc.odometer_image ? `
                                            <div class="col-md-2">
                                                <a href="#" class="image-link" data-bs-toggle="modal" data-bs-target="#imageModal" data-image="../../uploads/documents/${doc.odometer_image}">
                                                    <img src="../../uploads/documents/${doc.odometer_image}" class="img-fluid rounded" style="max-height: 60px;" alt="Odometer Image">
                                                </a>
                                                <p class="text-muted small mt-1">Odometer</p>
                                            </div>
                                        ` : ''}
                                        ${doc.license_front_image ? `
                                            <div class="col-md-2">
                                                <a href="#" class="image-link" data-bs-toggle="modal" data-bs-target="#imageModal" data-image="../../uploads/documents/${doc.license_front_image}">
                                                    <img src="../../uploads/documents/${doc.license_front_image}" class="img-fluid rounded" style="max-height: 60px;" alt="License Front Image">
                                                </a>
                                                <p class="text-muted small mt-1">Driver's License Image</p>
                                            </div>
                                       
                                        ` : ''}
                                        ${doc.service_sticker_image ? `
                                            <div class="col-md-2">
                                                <a href="#" class="image-link" data-bs-toggle="modal" data-bs-target="#imageModal" data-image="../../uploads/documents/${doc.service_sticker_image}">
                                                    <img src="../../uploads/documents/${doc.service_sticker_image}" class="img-fluid rounded" style="max-height: 60px;" alt="Service Sticker Image">
                                                </a>
                                                <p class="text-muted small mt-1">Service Sticker</p>
                                            </div>
                                        ` : ''}
                                        ${doc.front_external_image ? `
                                            <div class="col-md-2">
                                                <a href="#" class="image-link" data-bs-toggle="modal" data-bs-target="#imageModal" data-image="../../uploads/documents/${doc.front_external_image}">
                                                    <img src="../../uploads/documents/${doc.front_external_image}" class="img-fluid rounded" style="max-height: 60px;" alt="Front External Image">
                                                </a>
                                                <p class="text-muted small mt-1">Front External</p>
                                            </div>
                                        ` : ''}
                                        ${doc.rear_external_image ? `
                                            <div class="col-md-2">
                                                <a href="#" class="image-link" data-bs-toggle="modal" data-bs-target="#imageModal" data-image="../../uploads/documents/${doc.rear_external_image}">
                                                    <img src="../../uploads/documents/${doc.rear_external_image}" class="img-fluid rounded" style="max-height: 60px;" alt="Rear External Image">
                                                </a>
                                                <p class="text-muted small mt-1">Rear External</p>
                                            </div>
                                        ` : ''}
                                        ${doc.drivers_side_external_image ? `
                                            <div class="col-md-2">
                                                <a href="#" class="image-link" data-bs-toggle="modal" data-bs-target="#imageModal" data-image="../../uploads/documents/${doc.drivers_side_external_image}">
                                                    <img src="../../uploads/documents/${doc.drivers_side_external_image}" class="img-fluid rounded" style="max-height: 60px;" alt="Drivers Side External Image">
                                                </a>
                                                <p class="text-muted small mt-1">Drivers Side External</p>
                                            </div>
                                        ` : ''}
                                        ${doc.passenger_side_external_image ? `
                                            <div class="col-md-2">
                                                <a href="#" class="image-link" data-bs-toggle="modal" data-bs-target="#imageModal" data-image="../../uploads/documents/${doc.passenger_side_external_image}">
                                                    <img src="../../uploads/documents/${doc.passenger_side_external_image}" class="img-fluid rounded" style="max-height: 60px;" alt="Passenger Side External Image">
                                                </a>
                                                <p class="text-muted small mt-1">Passenger Side External</p>
                                            </div>
                                        ` : ''}
                                        ${doc.cabin_internal_image ? `
                                            <div class="col-md-2">
                                                <a href="#" class="image-link" data-bs-toggle="modal" data-bs-target="#imageModal" data-image="../../uploads/documents/${doc.cabin_internal_image}">
                                                    <img src="../../uploads/documents/${doc.cabin_internal_image}" class="img-fluid rounded" style="max-height: 60px;" alt="Cabin Internal Image">
                                                </a>
                                                <p class="text-muted small mt-1">Cabin Internal</p>
                                            </div>
                                        ` : ''}
                                        ${doc.cargo_area_rear_internal_image ? `
                                            <div class="col-md-2">
                                                <a href="#" class="image-link" data-bs-toggle="modal" data-bs-target="#imageModal" data-image="../../uploads/documents/${doc.cargo_area_rear_internal_image}">
                                                    <img src="../../uploads/documents/${doc.cargo_area_rear_internal_image}" class="img-fluid rounded" style="max-height: 60px;" alt="Cargo Area Rear Internal Image">
                                                </a>
                                                <p class="text-muted small mt-1">Cargo Area Rear Internal</p>
                                            </div>
                                        ` : ''}
                                        ${doc.cargo_area_driver_side_internal_image ? `
                                            <div class="col-md-2">
                                                <a href="#" class="image-link" data-bs-toggle="modal" data-bs-target="#imageModal" data-image="../../uploads/documents/${doc.cargo_area_driver_side_internal_image}">
                                                    <img src="../../uploads/documents/${doc.cargo_area_driver_side_internal_image}" class="img-fluid rounded" style="max-height: 60px;" alt="Cargo Area Driver Side Internal Image">
                                                </a>
                                                <p class="text-muted small mt-1">Cargo Area Driver Side Internal</p>
                                            </div>
                                        ` : ''}
                                        ${doc.cargo_area_passenger_side_internal_image ? `
                                            <div class="col-md-2">
                                                <a href="#" class="image-link" data-bs-toggle="modal" data-bs-target="#imageModal" data-image="../../uploads/documents/${doc.cargo_area_passenger_side_internal_image}">
                                                    <img src="../../uploads/documents/${doc.cargo_area_passenger_side_internal_image}" class="img-fluid rounded" style="max-height: 60px;" alt="Cargo Area Passenger Side Internal Image">
                                                </a>
                                                <p class="text-muted small mt-1">Cargo Area Passenger Side Internal</p>
                                            </div>
                                        ` : ''}
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
                container.innerHTML = html;

                // Add event listeners for image clicks
                document.querySelectorAll('.image-link').forEach(link => {
                    link.addEventListener('click', function(e) {
                        e.preventDefault();
                        const imageSrc = this.getAttribute('data-image');
                        const modalImage = document.getElementById('modalImage');
                        modalImage.src = imageSrc;
                        modalImage.alt = this.querySelector('img').alt;
                    });
                });
            } else {
                container.innerHTML = '<p class="text-muted">No documents found.</p>';
            }
        })
        .catch(error => {
            console.error('Error fetching documents:', error);
            document.getElementById('documentsContainer').innerHTML = '<p class="text-danger">Failed to load documents.</p>';
        });
    }
    // Function to format role for display
    function formatRole(role) {
        if (role === 'DirectEmployee') return 'Direct Employee';
        if (role === 'SubEmployee') return 'Sub Employee';
        return role;
    }
});
</script>

<?php include 'footer.php'; ?>