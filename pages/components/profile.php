<?php
 include 'header.php'; 

$current_user_id = $_SESSION['user_id'];
$role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : '';
$vehicleCompliance = isset($_SESSION['vehicle_compliance']) ? $_SESSION['vehicle_compliance'] : 0;

// Define role-specific configurations
$roleConfig = [
    'Admin' => [
        'badge_class' => 'bg-orange-lt',
        'show_certificates' => false,
        'card_buttons' => [
            ['href' => 'settings.php', 'icon' => 'edit', 'text' => 'Edit Profile']
        ]
    ],
    'DirectEmployee' => [
        'badge_class' => 'bg-blue-lt',
        'show_certificates' => true,
        'card_buttons' => [
            ['href' => 'settings.php', 'icon' => 'edit', 'text' => 'Edit Profile']
        ]
    ],
    'SubEmployee' => [
        'badge_class' => 'bg-blue-lt',
        'show_certificates' => true,
        'card_buttons' => [
            ['href' => 'settings.php', 'icon' => 'edit', 'text' => 'Edit Profile']
          
        ]
    ],
    'Subcontractor' => [
        'badge_class' => 'bg-purple-lt',
        'show_certificates' => true,
        'card_buttons' => [
            ['href' => 'settings.php', 'icon' => 'edit', 'text' => 'Edit Profile']
        ]
    ],
    'Accountant' => [
        'badge_class' => 'bg-orange-lt',
        'show_certificates' => false,
        'card_buttons' => [
            ['href' => 'settings.php', 'icon' => 'edit', 'text' => 'Edit Profile']
        ]
    ],
    'Manager' => [
        'badge_class' => 'bg-orange-lt',
        'show_certificates' => false,
        'card_buttons' => [
            ['href' => 'settings.php', 'icon' => 'edit', 'text' => 'Edit Profile']
        ]
    ],
    'LabourEmployee' => [
        'badge_class' => 'bg-teal-lt',
        'show_certificates' => false,
        'card_buttons' => []
        
    ]
];

// Get configuration for the current role, default to a basic profile if role not found
$config = isset($roleConfig[$role]) ? $roleConfig[$role] : [
    'badge_class' => 'bg-secondary-lt',
    'show_certificates' => false,
    'card_buttons' => [['href' => 'settings.php', 'icon' => 'edit', 'text' => 'Edit Profile']]
];

// Add vehicle compliance button conditionally for roles that support it
if ($vehicleCompliance && in_array($role, ['DirectEmployee', 'SubEmployee', 'LabourEmployee', 'Admin','Subcontractor'])) {
    $config['card_buttons'][] = ['href' => 'monthlyVerification.php', 'icon' => 'document', 'text' => 'Add Monthly Verification'];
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
                <h2 class="page-title">Profile</h2>
            </div>
        </div>
    </div>
</div>

<div class="page-body">
    <div class="container-xl">
        <div class="row row-deck row-cards">
            <div class="col-md-4">
                <div class="card" style="height: 400px; display: flex; flex-direction: column; justify-content: center;">
                    <div class="card-body p-4 text-center">
                        <span id="profilePicture" class="avatar avatar-2xl mb-3" style="background-image: url(../../static/avatars/000m.jpg);" data-fullname="Loading..."></span>
                        <h3 id="fullName" class="m-0 mb-1">Loading...</h3>
                        <div class="mt-3">
                            <span id="role" class="badge <?php echo htmlspecialchars($config['badge_class']); ?>" data-role="Loading...">Loading...</span>
                        </div>
                        <div class="text-muted mt-3">
                            <div class="mb-2"><strong>Phone:</strong> <span id="phone">Loading...</span></div>
                            <div class="mb-2"><strong>Email:</strong> <span id="email">Loading...</span></div>
                            <div class="mb-2"><strong>Last Login:</strong> <span id="lastLogin">Loading...</span></div>
                            <div class="mb-2"><strong>Member Since:</strong> <span id="createdAt">Loading...</span></div>
                        </div>
                    </div>
                    <div class="d-flex">
                        <?php foreach ($config['card_buttons'] as $button): ?>
                            <a href="<?php echo htmlspecialchars($button['href']); ?>" class="card-btn">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon me-2 text-muted icon-3">
                                    <?php if ($button['icon'] === 'edit'): ?>
                                        <path d="M12 20h9"/>
                                        <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/>
                                    <?php elseif ($button['icon'] === 'document'): ?>
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                        <path d="M14 3v4a1 1 0 0 0 1 1h4"/>
                                        <path d="M17 21h-10a2 2 0 0 1 -2 -2v-14a2 2 0 0 1 2 -2h7l5 5v11a2 2 0 0 1 -2 2z"/>
                                        <path d="M9 17h6"/>
                                        <path d="M9 13h6"/>
                                    <?php endif; ?>
                                </svg>
                                <?php echo htmlspecialchars($button['text']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

           <?php if ($config['show_certificates']): ?>
   <div class="col-md-8 d-flex flex-column">
        <!-- Required Certificates Section (top) -->
        <div class="card mb-4">
            <div class="card-header card-header-light">
                <h3 class="card-title">Required Certificates</h3>
                <p class="text-muted small mb-0">Certificates required for your role</p>
            </div>
            <div class="card-body" id="requiredCertificatesContainer">
                <p class="text-muted">Loading required certificates...</p>
            </div>
        </div>

        <!-- My Certificates Section (below required) -->
        <div class="card">
            <div class="card-header card-header-light position-relative">
                <h3 class="card-title">My Additional Certificates</h3>
                <p class="text-muted small mb-0">Additional certificates you've uploaded</p>
                <button class="btn btn-primary position-absolute top-0 end-0 m-2" 
                        data-bs-toggle="modal" 
                        data-bs-target="#addCertificateModal">
                    + Add Certificate
                </button>
            </div>
            <div class="card-body" id="certificatesContainer">
                <p class="text-muted">Loading certificates...</p>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
        </div>
    </div>
</div>

<?php if ($config['show_certificates']): ?>
    <!-- Add Certificate Modal -->
    <div class="modal modal-blur fade" id="addCertificateModal" tabindex="-1" aria-labelledby="addCertificateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addCertificateModalLabel">Add Certificate</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="addCertificateForm" method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Certificate Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="addCertificateName" name="name" placeholder="Certificate name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Certificate Category <span class="text-danger">*</span></label>
                            <select class="form-select" id="addCertificateCategory" name="certificateCategory" required>
                                <option value="" disabled selected>Select category</option>
                                <option value="Safety">Safety Certification</option>
                                <option value="Technical">Technical Certification</option>
                                <option value="Professional">Professional License</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Certificate Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="addCertificateType" name="certificateType" required>
                                <option value="" disabled selected>Select type</option>
                                <option value="Permanent">Permanent</option>
                                <option value="Renewable">Renewable</option>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label" for="addIssueDate">Issue Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="addIssueDate" name="issueDate" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label" for="addExpiryDate">Expiry Date</label>
                                    <input type="date" class="form-control" id="addExpiryDate" name="expiryDate">
                                    <small class="text-muted">Required for Renewable certificates.</small>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                             <label class="form-label">Certificate Image (Front Side) <span class="text-danger">*</span></label>
                            <input type="file" class="form-control" id="addCertificateImageFile" name="certificateImage" accept="image/*" required>
                            <small class="text-muted">Upload front side image (max 5MB).</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Certificate Image (Back Side) <span class="text-muted">(Optional)</span></label>
                            <input type="file" class="form-control" id="addCertificateImageBackFile" name="certificateImageBack" accept="image/*">
                            <small class="text-muted">Upload back side image if available (max 5MB).</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-2">
                                <path d="M12 5l0 14"></path>
                                <path d="M5 12l14 0"></path>
                            </svg>
                            Add Certificate
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Certificate Modal -->
    <div class="modal modal-blur fade" id="editCertificateModal" tabindex="-1" aria-labelledby="editCertificateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editCertificateModalLabel">Edit Certificate</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editCertificateForm" method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" id="editCertificateId" name="certificateID">
                        <input type="hidden" id="editExistingImage" name="existingImage">
                        <div class="mb-3">
                            <label class="form-label">Certificate Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="editCertificateName" name="name" placeholder="Certificate name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Certificate Category <span class="text-danger">*</span></label>
                            <select class="form-select" id="editCertificateCategory" name="certificateCategory" required>
                                <option value="" disabled>Select category</option>
                                <option value="Safety">Safety Certification</option>
                                <option value="Technical">Technical Certification</option>
                                <option value="Professional">Professional License</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Certificate Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="editCertificateType" name="certificateType" required>
                                <option value="" disabled>Select type</option>
                                <option value="Permanent">Permanent</option>
                                <option value="Renewable">Renewable</option>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label" for="editIssueDate">Issue Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="editIssueDate" name="issueDate" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label" for="editExpiryDate">Expiry Date</label>
                                    <input type="date" class="form-control" id="editExpiryDate" name="expiryDate">
                                    <small class="text-muted">Required for Renewable certificates.</small>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                             <label class="form-label">Current Certificate Image (Front Side)</label>
                            <img id="currentCertificateImage" src="" alt="Current Certificate Front" class="img-fluid mb-2" style="max-height: 150px; display: none;">
                            <input type="file" class="form-control" id="editCertificateImageFile" name="certificateImage" accept="image/*">
                            <small class="text-muted">Upload new to replace (max 5MB). Leave blank to keep current.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Current Certificate Image (Back Side) <span class="text-muted">(Optional)</span></label>
                            <input type="hidden" id="editExistingImageBack" name="existingImageBack">
                            <img id="currentCertificateImageBack" src="" alt="Current Certificate Back" class="img-fluid mb-2" style="max-height: 150px; display: none;">
                            <input type="file" class="form-control" id="editCertificateImageBackFile" name="certificateImageBack" accept="image/*">
                            <small class="text-muted">Upload new to replace (max 5MB). Leave blank to keep current.</small>
                        </div>
                    </div>
                    <div class="modal-footer d-flex justify-content-between">
                        <button type="button" class="btn btn-danger" id="deleteCertificateBtn">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-2">
                                <path d="M3 6h18"></path>
                                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                                <path d="M10 11v6"></path>
                                <path d="M14 11v6"></path>
                                <path d="M6 6v14c0 1 1 2 2 2h8c1 0 2-1 2-2V6"></path>
                            </svg>
                            Delete Certificate
                        </button>
                        <div>
                            <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-2">
                                    <path d="M12 20h9"/>
                                    <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/>
                                </svg>
                                Update Certificate
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Upload Required Certificate Modal -->
    <div class="modal modal-blur fade" id="uploadRequiredCertificateModal" tabindex="-1" aria-labelledby="uploadRequiredCertificateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="uploadRequiredCertificateModalLabel">Upload Required Certificate</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="uploadRequiredCertificateForm" method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" id="requiredCertificateID" name="requiredCertificateID">
                        <input type="hidden" name="userID" value="<?= $current_user_id ?>">

                        <div class="mb-3">
                            <label class="form-label">Certificate Name</label>
                            <input type="text" class="form-control" id="requiredCertificateName" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Issue Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="issueDate" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Expiry Date <span class="text-muted">(Optional)</span></label>
                            <input type="date" class="form-control" name="expiryDate">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Certificate Image (Front Side) <span class="text-danger">*</span></label>
                            <input type="file" class="form-control" name="certificateImage" accept="image/*" required>
                              <div class="form-hint">Upload an image of the front side of your certificate</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Certificate Image (Back Side) <span class="text-muted">(Optional)</span></label>
                            <input type="file" class="form-control" name="certificateImageBack" accept="image/*">
                            <div class="form-hint">Upload an image of the back side if available</div>
                        </div>

                        <div id="currentRequiredCertImage" style="display: none;">
                             <label class="form-label">Current Certificate (Front)</label>
                            <img id="currentRequiredCertImg" src="" alt="Current Certificate Front" class="img-fluid rounded mb-3" style="max-height: 200px;">
                        </div>

                        <div id="currentRequiredCertImageBack" style="display: none;">
                            <label class="form-label">Current Certificate (Back)</label>
                            <img id="currentRequiredCertImgBack" src="" alt="Current Certificate Back" class="img-fluid rounded mb-3" style="max-height: 200px;">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-link link-secondary me-auto" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-danger me-2" id="deleteRequiredCertBtn" style="display: none;">Delete</button>
                        <button type="submit" class="btn btn-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-2">
                                <path d="M12 20h9"></path>
                                <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4 12.5-12.5z"></path>
                            </svg>
                            Upload Certificate
                        </button>
                    </div>
                </form>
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
                    <button type="button" class="btn btn-primary" id="uploadFromDetailView" style="display: none;">Upload Certificate</button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const currentUserID = <?php echo json_encode($current_user_id); ?>;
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
    // Fetch user profile data
    fetch(`../../operations/user_operations.php?action=get_user&id=${currentUserID}`, {
        method: 'GET'
    })
    .then(response => {
        if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
        return response.json();
    })
    .then(data => {
        if (data.success) {
            const user = data.user;
            const profilePicture = document.getElementById('profilePicture');
            if (user.profile_picture) {
                profilePicture.style.backgroundImage = `url(../../uploads/avatars/${user.profile_picture})`;
                profilePicture.removeAttribute('data-fullname');
                profilePicture.textContent = '';
            } else {
                const fullName = `${user.first_name} ${user.last_name}`;
                profilePicture.setAttribute('data-fullname', fullName);
                profilePicture.style.backgroundImage = 'none';
                profilePicture.textContent = fullName;
            }
            profilePicture.alt = `${user.first_name} ${user.last_name}`;
            document.getElementById('fullName').textContent = `${user.first_name} ${user.last_name}`;

            const roleSpan = document.getElementById('role');
            roleSpan.textContent = user.role;
            roleSpan.setAttribute('data-role', user.role);

            document.getElementById('phone').textContent = user.phone || 'Not provided';
            document.getElementById('email').textContent = user.email;

            if (user.last_login) {
                 document.getElementById('lastLogin').textContent = formatDateTimeDDMMYYYY(user.last_login);
            } else {
                document.getElementById('lastLogin').textContent = 'Never';
            }
            if (user.createdAt) {
               document.getElementById('createdAt').textContent = formatDateDDMMYYYY(user.createdAt);
            } else {
                document.getElementById('createdAt').textContent = 'N/A';
            }
        } else {
            throw new Error(data.message || 'Failed to load user data');
        }
    })
    .catch(error => {
        console.error('Error fetching user data:', error);
        Swal.fire({
            icon: 'error',
            title: 'Profile Load Error',
            text: error.message,
            timer: 2000,
            showConfirmButton: false
        }).then(() => {
            window.location.href = 'login.php';
        });
    });

    <?php if ($config['show_certificates']): ?>
        // Function to load required certificates
        function loadRequiredCertificates() {
            fetch(`../../operations/required_certificate_operations.php?action=get_user_required_certificates&userID=${currentUserID}`, {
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
                        const statusText = hasUpload ? 'Uploaded' : 'Pending Upload';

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
                    container.innerHTML = '<p class="text-muted">No required certificates assigned to you.</p>';
                }
            })
            .catch(error => {
                console.error('Error loading required certificates:', error);
                document.getElementById('requiredCertificatesContainer').innerHTML = 
                    '<p class="text-danger">Error loading required certificates.</p>';
            });
        }

        // Open detailed certificate view modal
        window.openDetailedCertificateView = function(requiredCertificateID, certificateName, uploadID) {
            document.getElementById('viewCertificateName').value = certificateName;

            if (uploadID && uploadID !== 'null') {
                // Load existing upload data
                fetch(`../../operations/required_certificate_operations.php?action=get_user_required_certificates&userID=${currentUserID}`)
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

                            document.getElementById('uploadFromDetailView').style.display = 'none';
                        }
                    }
                });
            } else {
                // Show pending upload status
                document.getElementById('viewCertificateStatus').textContent = 'Pending Upload';
                document.getElementById('viewCertificateStatus').className = 'badge badge-outline-danger';

                document.getElementById('viewCertificateDates').style.display = 'none';
                document.getElementById('viewCertificateImageContainer').style.display = 'none';
                document.getElementById('noCertificateMessage').style.display = 'block';

                // Show upload button
                document.getElementById('uploadFromDetailView').style.display = 'inline-block';
                document.getElementById('uploadFromDetailView').setAttribute('data-cert-id', requiredCertificateID);
                document.getElementById('uploadFromDetailView').setAttribute('data-cert-name', certificateName);
            }

            const modal = new bootstrap.Modal(document.getElementById('viewRequiredCertificateModal'));
            modal.show();
        };

        // Handle upload from detail view
        document.getElementById('uploadFromDetailView').addEventListener('click', function() {
            const certId = this.getAttribute('data-cert-id');
            const certName = this.getAttribute('data-cert-name');

            // Close detail view modal
            bootstrap.Modal.getInstance(document.getElementById('viewRequiredCertificateModal')).hide();

            // Open upload modal
            setTimeout(() => {
                openRequiredCertificateModal(certId, certName, null);
            }, 300);
        });

        // Open required certificate modal (kept for upload functionality)
        window.openRequiredCertificateModal = function(requiredCertificateID, certificateName, uploadID) {
            document.getElementById('requiredCertificateID').value = requiredCertificateID;
            document.getElementById('requiredCertificateName').value = certificateName;

            // Reset form
            document.getElementById('uploadRequiredCertificateForm').reset();
            document.getElementById('requiredCertificateID').value = requiredCertificateID;
            document.getElementById('requiredCertificateName').value = certificateName;

            const deleteBtn = document.getElementById('deleteRequiredCertBtn');
            const currentImageDiv = document.getElementById('currentRequiredCertImage');
            const currentImageBackDiv = document.getElementById('currentRequiredCertImageBack');

            if (uploadID && uploadID !== 'null') {
                // Load existing upload data
                fetch(`../../operations/required_certificate_operations.php?action=get_user_required_certificates&userID=${currentUserID}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const cert = data.data.find(c => c.requiredCertificateID == requiredCertificateID);
                        if (cert && cert.hasUpload) {
                            document.querySelector('input[name="issueDate"]').value = cert.issueDate;
                            document.querySelector('input[name="expiryDate"]').value = cert.expiryDate || '';

                            if (cert.certificateImage) {
                                document.getElementById('currentRequiredCertImg').src = `../../uploads/required_certificates/${cert.certificateImage}`;
                                currentImageDiv.style.display = 'block';
                            }
                              if (cert.certificateImageBack) {
                                document.getElementById('currentRequiredCertImgBack').src = `../../uploads/required_certificates/${cert.certificateImageBack}`;
                                currentImageBackDiv.style.display = 'block';
                            } else {
                                currentImageBackDiv.style.display = 'none';
                            }


                            deleteBtn.style.display = 'inline-block';
                            deleteBtn.setAttribute('data-upload-id', cert.uploadID);
                        }
                    }
                });
            } else {
                deleteBtn.style.display = 'none';
                currentImageDiv.style.display = 'none';
                currentImageBackDiv.style.display = 'none';
            }

            const modal = new bootstrap.Modal(document.getElementById('uploadRequiredCertificateModal'));
            modal.show();
        };

        // Handle required certificate upload form submission
        document.getElementById('uploadRequiredCertificateForm').addEventListener('submit', async function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            formData.append('action', 'upload_required_certificate');

            try {
                const response = await fetch('../../operations/required_certificate_operations.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();
                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: 'Required certificate uploaded successfully!',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        bootstrap.Modal.getInstance(document.getElementById('uploadRequiredCertificateModal')).hide();
                        loadRequiredCertificates();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: result.message || 'Failed to upload certificate'
                    });
                }
            } catch (error) {
                console.error('Error uploading required certificate:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An error occurred while uploading the certificate'
                });
            }
        });

        // Handle required certificate deletion
        document.getElementById('deleteRequiredCertBtn').addEventListener('click', async function() {
            const uploadID = this.getAttribute('data-upload-id');
            if (!uploadID) return;

            const result = await Swal.fire({
                title: 'Are you sure?',
                text: 'This will delete your uploaded certificate.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            });

            if (result.isConfirmed) {
                try {
                    const formData = new FormData();
                    formData.append('action', 'delete_required_certificate_upload');
                    formData.append('uploadID', uploadID);

                    const response = await fetch('../../operations/required_certificate_operations.php', {
                        method: 'POST',
                        body: formData
                    });

                    const data = await response.json();
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            text: 'Certificate deleted successfully!',
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            bootstrap.Modal.getInstance(document.getElementById('uploadRequiredCertificateModal')).hide();
                            loadRequiredCertificates();
                        });
                    } else {
                        throw new Error(data.message || 'Failed to delete certificate.');
                    }
                } catch (error) {
                    console.error('Error deleting required certificate:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Delete Error',
                        text: 'Could not delete certificate: ' + error.message
                    });
                }
            }
        });

        // Load required certificates
        loadRequiredCertificates();

        // Fetch regular certificates data
        fetch(`../../operations/certificate_operations.php?action=get_certificates_by_user&userID=${currentUserID}`, {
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
                                <div class="col-auto">
                                    <a href="#" class="btn btn-icon btn-ghost-primary edit-certificate"
                                       data-certificate-id="${cert.certificateID}"
                                       data-bs-toggle="modal" data-bs-target="#editCertificateModal">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                             viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                             stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                             class="icon icon-2">
                                            <path d="M12 20h9"/>
                                            <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/>
                                        </svg>
                                    </a>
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

        // Helper function to toggle expiry date field based on certificate type
        function toggleExpiryDateField(certificateTypeSelect, expiryDateInput) {
            const label = expiryDateInput.closest('.mb-3').querySelector('.form-label');
            if (certificateTypeSelect.value === 'Renewable') {
                expiryDateInput.setAttribute('required', 'required');
                label.innerHTML = 'Expiry Date <span class="text-danger">*</span>';
            } else {
                expiryDateInput.removeAttribute('required');
                expiryDateInput.value = '';
                label.innerHTML = 'Expiry Date';
            }
        }

        // Add Certificate Form: Toggle Expiry Date
        const addCertificateTypeSelect = document.getElementById('addCertificateType');
        const addExpiryDateInput = document.getElementById('addExpiryDate');
        if (addCertificateTypeSelect) {
            addCertificateTypeSelect.addEventListener('change', () => {
                toggleExpiryDateField(addCertificateTypeSelect, addExpiryDateInput);
            });
        }

        // Edit Certificate Form: Toggle Expiry Date
        const editCertificateTypeSelect = document.getElementById('editCertificateType');
        const editExpiryDateInput = document.getElementById('editExpiryDate');
        if (editCertificateTypeSelect) {
            editCertificateTypeSelect.addEventListener('change', () => {
                toggleExpiryDateField(editCertificateTypeSelect, editExpiryDateInput);
            });
        }

        // Handle Add Certificate Form Submission
        const addCertificateForm = document.getElementById('addCertificateForm');
        if (addCertificateForm) {
            addCertificateForm.addEventListener('submit', async function (e) {
                e.preventDefault();

                if (addCertificateTypeSelect.value === 'Renewable' && !addExpiryDateInput.value) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validation Error',
                        text: 'Expiry date is required for Renewable certificates.'
                    });
                    return;
                }

                const submitBtn = this.querySelector('button[type="submit"]');
                const originalBtnText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Adding...';
                submitBtn.disabled = true;

                const formData = new FormData(this);
                formData.append('action', 'add_certificate');
                formData.append('userID', currentUserID);

                try {
                    const response = await fetch(`../../operations/certificate_operations.php`, {
                        method: 'POST',
                        body: formData
                    });
                    if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);

                    const data = await response.json();
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: 'Certificate added successfully!',
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            const modal = bootstrap.Modal.getInstance(document.getElementById('addCertificateModal'));
                            if (modal) modal.hide();
                            this.reset();
                            toggleExpiryDateField(addCertificateTypeSelect, addExpiryDateInput);
                            location.reload();
                        });
                    } else {
                        throw new Error(data.message || 'Unknown error occurred');
                    }
                } catch (error) {
                    console.error('Error adding certificate:', error);
                    Swal.fire({icon: 'error', title: 'Error', text: 'Error adding certificate: ' + error.message});
                } finally {
                    submitBtn.innerHTML = originalBtnText;
                    submitBtn.disabled = false;
                }
            });
        }

        // Handle Edit Certificate Button Click
        document.addEventListener('click', async function (e) {
            if (e.target.closest('.edit-certificate')) {
                e.preventDefault();
                const link = e.target.closest('.edit-certificate');
                const certificateID = link.getAttribute('data-certificate-id');

                try {
                    const response = await fetch(`../../operations/certificate_operations.php?action=get_certificate&certificateID=${certificateID}`);
                    if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);

                    const data = await response.json();
                    if (data.success) {
                        const certificate = data.certificate;
                        document.getElementById('editCertificateId').value = certificate.certificateID;
                        document.getElementById('editCertificateName').value = certificate.name;
                        document.getElementById('editCertificateCategory').value = certificate.certificateCategory;
                        document.getElementById('editCertificateType').value = certificate.certificateType;
                        document.getElementById('editIssueDate').value = certificate.issueDate;
                        document.getElementById('editExpiryDate').value = certificate.expiryDate || '';

                        document.getElementById('editExistingImage').value = certificate.certificateImage || '';
                        document.getElementById('editExistingImageBack').value = certificate.certificateImageBack || '';
                        const currentImageElement = document.getElementById('currentCertificateImage');
                        if (certificate.certificateImage) {
                            currentImageElement.src = `../../uploads/certificates/${certificate.certificateImage}`;
                            currentImageElement.style.display = 'block';
                        } else {
                            currentImageElement.src = '';
                            currentImageElement.style.display = 'none';
                        }
                         const currentImageBackElement = document.getElementById('currentCertificateImageBack');
                        if (certificate.certificateImageBack) {
                            currentImageBackElement.src = `../../uploads/certificates/${certificate.certificateImageBack}`;
                            currentImageBackElement.style.display = 'block';
                        } else {
                            currentImageBackElement.src = '';
                            currentImageBackElement.style.display = 'none';
                        }

                        document.getElementById('editCertificateImageFile').value = '';
                        document.getElementById('editCertificateImageBackFile').value = '';
                        document.getElementById('deleteCertificateBtn').setAttribute('data-certificate-id', certificate.certificateID);

                        toggleExpiryDateField(editCertificateTypeSelect, editExpiryDateInput);
                    } else {
                        throw new Error(data.message || 'Failed to load certificate data');
                    }
                } catch (error) {
                    console.error('Fetch error for editing certificate:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Load Error',
                        text: 'Could not load certificate details: ' + error.message
                    });
                }
            }
        });

        // Handle Edit Certificate Form Submission
        const editCertificateForm = document.getElementById('editCertificateForm');
        if (editCertificateForm) {
            editCertificateForm.addEventListener('submit', async function (e) {
                e.preventDefault();

                if (editCertificateTypeSelect.value === 'Renewable' && !editExpiryDateInput.value) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validation Error',
                        text: 'Expiry date is required for Renewable certificates.'
                    });
                    return;
                }

                const submitBtn = this.querySelector('button[type="submit"]');
                const originalBtnText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Updating...';
                submitBtn.disabled = true;

                const formData = new FormData(this);
                formData.append('action', 'update_certificate');

                try {
                    const response = await fetch(`../../operations/certificate_operations.php`, {
                        method: 'POST',
                        body: formData
                    });
                    if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);

                    const result = await response.json();
                    if (result.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: 'Certificate updated successfully!',
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            const modal = bootstrap.Modal.getInstance(document.getElementById('editCertificateModal'));
                            if (modal) modal.hide();
                            this.reset();
                            toggleExpiryDateField(editCertificateTypeSelect, editExpiryDateInput);
                            location.reload();
                        });
                    } else {
                        throw new Error(result.message || 'Failed to update certificate.');
                    }
                } catch (error) {
                    console.error('Error updating certificate:', error);
                    Swal.fire({icon: 'error', title: 'Update Error', text: error.message});
                } finally {
                    submitBtn.innerHTML = originalBtnText;
                    submitBtn.disabled = false;
                }
            });
        }

        // Handle Delete Certificate Button Click
        const deleteCertificateBtn = document.getElementById('deleteCertificateBtn');
        if (deleteCertificateBtn) {
            deleteCertificateBtn.addEventListener('click', async function (e) {
                e.preventDefault();
                const certificateID = this.getAttribute('data-certificate-id');

                const confirmation = await Swal.fire({
                    title: 'Are you sure?',
                    text: "This action will permanently delete the certificate. This cannot be undone.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!',
                    cancelButtonText: 'Cancel'
                });

                if (confirmation.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'delete_certificate');
                    formData.append('certificateID', certificateID);

                    try {
                        const response = await fetch(`../../operations/certificate_operations.php`, {
                            method: 'POST',
                            body: formData
                        });
                        if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);

                        const data = await response.json();
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: 'Certificate deleted successfully!',
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                const modal = bootstrap.Modal.getInstance(document.getElementById('editCertificateModal'));
                                if (modal) modal.hide();
                                location.reload();
                            });
                        } else {
                            throw new Error(data.message || 'Failed to delete certificate.');
                        }
                    } catch (error) {
                        console.error('Error deleting certificate:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Delete Error',
                            text: 'Could not delete certificate: ' + error.message
                        });
                    }
                }
            });
        }

        // Reset forms when modals are hidden
        const addModalElement = document.getElementById('addCertificateModal');
        if (addModalElement) {
            addModalElement.addEventListener('hidden.bs.modal', function () {
                addCertificateForm.reset();
                toggleExpiryDateField(addCertificateTypeSelect, addExpiryDateInput);
            });
        }

        const editModalElement = document.getElementById('editCertificateModal');
        if (editModalElement) {
            editModalElement.addEventListener('hidden.bs.modal', function () {
                editCertificateForm.reset();
                document.getElementById('currentCertificateImage').src = '';
                document.getElementById('currentCertificateImage').style.display = 'none';
                                document.getElementById('currentCertificateImageBack').src = '';
                document.getElementById('currentCertificateImageBack').style.display = 'none';
                toggleExpiryDateField(editCertificateTypeSelect, editExpiryDateInput);
            });
        }
    <?php endif; ?>
});
</script>

<?php include 'footer.php'; ?>