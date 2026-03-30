<?php
include 'header.php';

$allowedRoles = ['DirectEmployee', 'SubEmployee', 'LabourEmployee', 'Admin', 'Subcontractor'];

$role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : '';
$vehicleCompliance = isset($_SESSION['vehicle_compliance']) ? $_SESSION['vehicle_compliance'] : 0;

if (!in_array($role, $allowedRoles) || !$vehicleCompliance) {
    header('Location: /dashboard/index.php');
    exit;
}

$navLinks = [
        'Admin' => [
                ['name' => 'My Account', 'id' => 'myAccount', 'href' => './settings.php', 'active' => false],
        ],
        'DirectEmployee' => [
                ['name' => 'My Account', 'id' => 'myAccount', 'href' => './settings.php', 'active' => false],
        ],
        'SubEmployee' => [
                ['name' => 'My Account', 'id' => 'myAccount', 'href' => './settings.php', 'active' => false],
        ],
        'LabourEmployee' => [
                ['name' => 'My Account', 'id' => 'myAccount', 'href' => './settings.php', 'active' => false],
        ],
        'Subcontractor' => [
                ['name' => 'My Account', 'id' => 'myAccount', 'href' => './settings.php', 'active' => false],
        ]
];

if ($vehicleCompliance) {
    $navLinks['Admin'][] = ['name' => 'Vehicle compliance', 'id' => 'monthlyVerification', 'href' => './monthlyVerification.php', 'active' => true];
    $navLinks['DirectEmployee'][] = ['name' => 'Vehicle compliance', 'id' => 'monthlyVerification', 'href' => './monthlyVerification.php', 'active' => true];
    $navLinks['SubEmployee'][] = ['name' => 'Vehicle compliance', 'id' => 'monthlyVerification', 'href' => './monthlyVerification.php', 'active' => true];
    $navLinks['LabourEmployee'][] = ['name' => 'Vehicle compliance', 'id' => 'monthlyVerification', 'href' => './monthlyVerification.php', 'active' => true];
    $navLinks['Subcontractor'][] = ['name' => 'Vehicle compliance', 'id' => 'monthlyVerification', 'href' => './monthlyVerification.php', 'active' => true];
}

// Add common links for all users
$navLinks['Admin'][] = ['name' => 'My Notifications', 'id' => 'notifications', 'href' => './notifications.php', 'active' => false];
$navLinks['DirectEmployee'][] = ['name' => 'My Certificates', 'id' => 'certificates', 'href' => './certificates.php', 'active' => false];
$navLinks['DirectEmployee'][] = ['name' => 'My Notifications', 'id' => 'notifications', 'href' => './notifications.php', 'active' => false];

$navLinks['SubEmployee'][] = ['name' => 'My Certificates', 'id' => 'certificates', 'href' => './certificates.php', 'active' => false];
$navLinks['SubEmployee'][] = ['name' => 'My Notifications', 'id' => 'notifications', 'href' => './notifications.php', 'active' => false];

$navLinks['LabourEmployee'][] = ['name' => 'My Notifications', 'id' => 'notifications', 'href' => './notifications.php', 'active' => false];

$navLinks['Subcontractor'][] = ['name' => 'My Certificates', 'id' => 'certificates', 'href' => './certificates.php', 'active' => false];
$navLinks['Subcontractor'][] = ['name' => 'My Notifications', 'id' => 'notifications', 'href' => './notifications.php', 'active' => false];

$userNavLinks = isset($navLinks[$role]) ? $navLinks[$role] : [];
?>

    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <h2 class="page-title mt-3">Document Settings</h2>
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            <!-- Loader Overlay -->
            <div id="loadingOverlay" class="d-none" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); z-index: 1000; display: flex; align-items: center; justify-content: center; flex-direction: column;">
                <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="text-white mt-2">Uploading documents, please wait...</p>
            </div>
            <div class="card">
                <div class="row g-0">
                    <div class="col-12 col-md-3 border-end">
                        <div class="card-body">
                            <h4 class="subheader">Profile settings</h4>
                            <div class="list-group list-group-transparent">
                                <?php foreach ($userNavLinks as $link): ?>
                                    <a
                                            href="<?php echo htmlspecialchars($link['href']); ?>"
                                            class="list-group-item list-group-item-action d-flex align-items-center <?php echo $link['active'] ? 'active' : ''; ?>"
                                    >
                                        <?php echo htmlspecialchars($link['name']); ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-9 d-flex flex-column">
                        <div class="card-body">
                            <h2 class="mb-4">Vehicle compliance</h2>
                            <p class="card-subtitle">Upload all required documents for the current month. Documents expire at the end of the month.</p>

                            <!-- Document Status Card -->
                            <div id="documentStatusCard" class="card bg-light mb-4 d-none">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h4 class="card-title mb-2">Document Status</h4>
                                            <div class="mb-2">
                                                <strong>Uploaded:</strong> <span id="uploadedDateTime" class="text-muted">-</span>
                                            </div>
                                            <div>
                                                <strong>Expires:</strong> <span id="expiryDateTime" class="text-muted">-</span>
                                            </div>
                                        </div>
                                        <div class="col-md-6 text-md-end">
                                            <div id="statusBadge"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <form id="documentForm" enctype="multipart/form-data">
                                <input type="hidden" name="user_id" value="<?= htmlspecialchars($_SESSION['user_id']) ?>">
                                <input type="hidden" name="document_id" id="document_id" value="">
                                <h3 class="card-title mt-4">Document Uploads</h3>
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <div class="form-label">Odometer Image</div>
                                        <div id="odometer_image_preview" class="mb-2"></div>
                                        <div class="dropdown">
                                            <button class="btn btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                Choose Image
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('odometer_image', false)">Upload File</a></li>
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('odometer_image', true)">Use Camera</a></li>
                                            </ul>
                                        </div>
                                        <div id="odometer_image_filename" class="text-muted small mt-1"></div>
                                        <input type="file" class="form-control d-none" name="odometer_image" id="odometer_image" accept="image/*">
                                        <input type="hidden" name="existing_odometer_image" id="existing_odometer_image" value="">
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-label">Driver's License Image</div>
                                        <div id="license_front_image_preview" class="mb-2"></div>
                                        <div class="dropdown">
                                            <button class="btn btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                Choose Image
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('license_front_image', false)">Upload File</a></li>
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('license_front_image', true)">Use Camera</a></li>
                                            </ul>
                                        </div>
                                        <div id="license_front_image_filename" class="text-muted small mt-1"></div>
                                        <input type="file" class="form-control d-none" name="license_front_image" id="license_front_image" accept="image/*">
                                        <input type="hidden" name="existing_license_front_image" id="existing_license_front_image" value="">

                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-label">Service Sticker Image</div>
                                        <div id="service_sticker_image_preview" class="mb-2"></div>
                                        <div class="dropdown">
                                            <button class="btn btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                Choose Image
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('service_sticker_image', false)">Upload File</a></li>
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('service_sticker_image', true)">Use Camera</a></li>
                                            </ul>
                                        </div>
                                        <div id="service_sticker_image_filename" class="text-muted small mt-1"></div>
                                        <input type="file" class="form-control d-none" name="service_sticker_image" id="service_sticker_image" accept="image/*">
                                        <input type="hidden" name="existing_service_sticker_image" id="existing_service_sticker_image" value="">
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-label">Front External Image</div>
                                        <div id="front_external_image_preview" class="mb-2"></div>
                                        <div class="dropdown">
                                            <button class="btn btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                Choose Image
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('front_external_image', false)">Upload File</a></li>
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('front_external_image', true)">Use Camera</a></li>
                                            </ul>
                                        </div>
                                        <div id="front_external_image_filename" class="text-muted small mt-1"></div>
                                        <input type="file" class="form-control d-none" name="front_external_image" id="front_external_image" accept="image/*">
                                        <input type="hidden" name="existing_front_external_image" id="existing_front_external_image" value="">
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-label">Rear External Image</div>
                                        <div id="rear_external_image_preview" class="mb-2"></div>
                                        <div class="dropdown">
                                            <button class="btn btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                Choose Image
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('rear_external_image', false)">Upload File</a></li>
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('rear_external_image', true)">Use Camera</a></li>
                                            </ul>
                                        </div>
                                        <div id="rear_external_image_filename" class="text-muted small mt-1"></div>
                                        <input type="file" class="form-control d-none" name="rear_external_image" id="rear_external_image" accept="image/*">
                                        <input type="hidden" name="existing_rear_external_image" id="existing_rear_external_image" value="">
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-label">Drivers Side External Image</div>
                                        <div id="drivers_side_external_image_preview" class="mb-2"></div>
                                        <div class="dropdown">
                                            <button class="btn btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                Choose Image
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('drivers_side_external_image', false)">Upload File</a></li>
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('drivers_side_external_image', true)">Use Camera</a></li>
                                            </ul>
                                        </div>
                                        <div id="drivers_side_external_image_filename" class="text-muted small mt-1"></div>
                                        <input type="file" class="form-control d-none" name="drivers_side_external_image" id="drivers_side_external_image" accept="image/*">
                                        <input type="hidden" name="existing_drivers_side_external_image" id="existing_drivers_side_external_image" value="">
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-label">Passenger Side External Image</div>
                                        <div id="passenger_side_external_image_preview" class="mb-2"></div>
                                        <div class="dropdown">
                                            <button class="btn btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                Choose Image
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('passenger_side_external_image', false)">Upload File</a></li>
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('passenger_side_external_image', true)">Use Camera</a></li>
                                            </ul>
                                        </div>
                                        <div id="passenger_side_external_image_filename" class="text-muted small mt-1"></div>
                                        <input type="file" class="form-control d-none" name="passenger_side_external_image" id="passenger_side_external_image" accept="image/*">
                                        <input type="hidden" name="existing_passenger_side_external_image" id="existing_passenger_side_external_image" value="">
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-label">Cabin Internal Image</div>
                                        <div id="cabin_internal_image_preview" class="mb-2"></div>
                                        <div class="dropdown">
                                            <button class="btn btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                Choose Image
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('cabin_internal_image', false)">Upload File</a></li>
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('cabin_internal_image', true)">Use Camera</a></li>
                                            </ul>
                                        </div>
                                        <div id="cabin_internal_image_filename" class="text-muted small mt-1"></div>
                                        <input type="file" class="form-control d-none" name="cabin_internal_image" id="cabin_internal_image" accept="image/*">
                                        <input type="hidden" name="existing_cabin_internal_image" id="existing_cabin_internal_image" value="">
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-label">Cargo Area Rear Internal Image</div>
                                        <div id="cargo_area_rear_internal_image_preview" class="mb-2"></div>
                                        <div class="dropdown">
                                            <button class="btn btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                Choose Image
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('cargo_area_rear_internal_image', false)">Upload File</a></li>
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('cargo_area_rear_internal_image', true)">Use Camera</a></li>
                                            </ul>
                                        </div>
                                        <div id="cargo_area_rear_internal_image_filename" class="text-muted small mt-1"></div>
                                        <input type="file" class="form-control d-none" name="cargo_area_rear_internal_image" id="cargo_area_rear_internal_image" accept="image/*">
                                        <input type="hidden" name="existing_cargo_area_rear_internal_image" id="existing_cargo_area_rear_internal_image" value="">
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-label">Cargo Area Driver Side Internal Image</div>
                                        <div id="cargo_area_driver_side_internal_image_preview" class="mb-2"></div>
                                        <div class="dropdown">
                                            <button class="btn btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                Choose Image
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('cargo_area_driver_side_internal_image', false)">Upload File</a></li>
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('cargo_area_driver_side_internal_image', true)">Use Camera</a></li>
                                            </ul>
                                        </div>
                                        <div id="cargo_area_driver_side_internal_image_filename" class="text-muted small mt-1"></div>
                                        <input type="file" class="form-control d-none" name="cargo_area_driver_side_internal_image" id="cargo_area_driver_side_internal_image" accept="image/*">
                                        <input type="hidden" name="existing_cargo_area_driver_side_internal_image" id="existing_cargo_area_driver_side_internal_image" value="">
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-label">Cargo Area Passenger Side Internal Image</div>
                                        <div id="cargo_area_passenger_side_internal_image_preview" class="mb-2"></div>
                                        <div class="dropdown">
                                            <button class="btn btn-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                Choose Image
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('cargo_area_passenger_side_internal_image', false)">Upload File</a></li>
                                                <li><a class="dropdown-item" href="#" onclick="triggerFileInput('cargo_area_passenger_side_internal_image', true)">Use Camera</a></li>
                                            </ul>
                                        </div>
                                        <div id="cargo_area_passenger_side_internal_image_filename" class="text-muted small mt-1"></div>
                                        <input type="file" class="form-control d-none" name="cargo_area_passenger_side_internal_image" id="cargo_area_passenger_side_internal_image" accept="image/*">
                                        <input type="hidden" name="existing_cargo_area_passenger_side_internal_image" id="existing_cargo_area_passenger_side_internal_image" value="">
                                    </div>
                                    <div class="col-md-12">
                                        <div class="form-label">Notes (Optional)</div>
                                        <textarea class="form-control" name="notes" rows="4" placeholder="Enter any additional notes here..."></textarea>
                                    </div>
                                </div>
                                <div class="row g-3 mt-3">
                                    <div class="col-md-12">
                                        <button type="button" class="btn btn-ghost-danger" id="deleteDocument" disabled>Delete Documents</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="card-footer bg-transparent mt-auto">
                            <div class="btn-list justify-content-end">
                                <a href="#" class="btn">Cancel</a>
                                <button type="submit" form="documentForm" class="btn btn-primary" id="submitButton">Submit</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Add before the closing </body> tag or in the head -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/compressorjs/1.2.1/compressor.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const userID = <?= json_encode($_SESSION['user_id']) ?>;
            const loadingOverlay = document.getElementById('loadingOverlay');
            const submitButton = document.getElementById('submitButton');

            // Configuration for image compression
            const COMPRESSION_CONFIG = {
                quality: 0.7,           // 70% quality (good balance between size and quality)
                maxWidth: 1920,         // Max width in pixels
                maxHeight: 1920,        // Max height in pixels
                mimeType: 'image/jpeg', // Convert all to JPEG for better compression
                convertSize: 500000,    // Convert images larger than 500KB
                success: null,          // Will be set per compression
                error: function(err) {
                    console.error('Compression error:', err);
                }
            };

            // Store compressed files
            const compressedFiles = {};

            // Function to compress an image
            function compressImage(file, fieldName) {
                return new Promise((resolve, reject) => {
                    // If file is already small enough (< 200KB), don't compress
                    if (file.size < 200000) {
                        console.log(`File ${fieldName} is small enough (${(file.size/1024).toFixed(2)}KB), skipping compression`);
                        resolve(file);
                        return;
                    }

                    new Compressor(file, {
                        ...COMPRESSION_CONFIG,
                        success(result) {
                            const originalSize = (file.size / 1024).toFixed(2);
                            const compressedSize = (result.size / 1024).toFixed(2);
                            const reduction = (((file.size - result.size) / file.size) * 100).toFixed(1);

                            console.log(`${fieldName}: ${originalSize}KB → ${compressedSize}KB (${reduction}% reduction)`);

                            // Create a new File object with the original name
                            const compressedFile = new File([result], file.name, {
                                type: result.type,
                                lastModified: Date.now()
                            });

                            resolve(compressedFile);
                        },
                        error(err) {
                            console.error(`Compression failed for ${fieldName}:`, err);
                            // If compression fails, use original file
                            resolve(file);
                        }
                    });
                });
            }

            // Function to format date/time in Melbourne timezone
            function formatDateTime(dateString) {
                if (!dateString) return '-';

                let date = new Date(dateString);

                if (isNaN(date.getTime())) return '-';

                const options = {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: true,
                    timeZone: 'Australia/Sydney',
                    timeZoneName: 'short'
                };

                return date.toLocaleString('en-AU', options);
            }

            // Function to check if document is expired (Melbourne timezone)
            function isExpired(expiryDate) {
                if (!expiryDate) return false;

                const now = new Date();
                const expiry = new Date(expiryDate);

                const melbNowStr = now.toLocaleString('en-US', { timeZone: 'Australia/Sydney' });
                const melbNow = new Date(melbNowStr);

                return melbNow > expiry;
            }

            // Function to get days until expiry (Melbourne timezone)
            function getDaysUntilExpiry(expiryDate) {
                if (!expiryDate) return null;

                const now = new Date();
                const melbNowStr = now.toLocaleString('en-US', { timeZone: 'Australia/Sydney' });
                const melbNow = new Date(melbNowStr);

                const nowMidnight = new Date(melbNow.getFullYear(), melbNow.getMonth(), melbNow.getDate());

                const expiry = new Date(expiryDate);
                const expiryMidnight = new Date(expiry.getFullYear(), expiry.getMonth(), expiry.getDate());

                const diffTime = expiryMidnight - nowMidnight;
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

                return diffDays;
            }

            // Function to update document status display
            function updateDocumentStatus(documentData) {
                const statusCard = document.getElementById('documentStatusCard');
                const uploadedDateTimeEl = document.getElementById('uploadedDateTime');
                const expiryDateTimeEl = document.getElementById('expiryDateTime');
                const statusBadgeEl = document.getElementById('statusBadge');

                if (!documentData || (!documentData.uploaded_at && !documentData.createdAt)) {
                    statusCard.classList.add('d-none');
                    return;
                }

                statusCard.classList.remove('d-none');

                const uploadedDate = documentData.uploaded_at || documentData.createdAt;
                uploadedDateTimeEl.textContent = formatDateTime(uploadedDate);

                const expiryDate = documentData.expiry_date || documentData.expiryDate;
                expiryDateTimeEl.textContent = formatDateTime(expiryDate);

                if (isExpired(expiryDate)) {
                    statusBadgeEl.innerHTML = '<span class="badge bg-danger fs-3">Expired</span>';
                    expiryDateTimeEl.classList.remove('text-warning', 'text-success', 'text-muted');
                    expiryDateTimeEl.classList.add('text-danger');
                } else {
                    const daysUntilExpiry = getDaysUntilExpiry(expiryDate);
                    if (daysUntilExpiry !== null) {
                        if (daysUntilExpiry <= 7) {
                            statusBadgeEl.innerHTML = `<span class="badge bg-warning fs-3">Expires in ${daysUntilExpiry} day${daysUntilExpiry !== 1 ? 's' : ''}</span>`;
                            expiryDateTimeEl.classList.remove('text-danger', 'text-success', 'text-muted');
                            expiryDateTimeEl.classList.add('text-warning');
                        } else {
                            statusBadgeEl.innerHTML = `<span class="badge bg-success fs-3">Valid (${daysUntilExpiry} days left)</span>`;
                            expiryDateTimeEl.classList.remove('text-danger', 'text-warning', 'text-muted');
                            expiryDateTimeEl.classList.add('text-success');
                        }
                    } else {
                        statusBadgeEl.innerHTML = '<span class="badge bg-secondary fs-3">No Expiry Set</span>';
                    }
                }
            }

            // Function to trigger file input with or without camera
            window.triggerFileInput = function(inputId, useCamera) {
                const input = document.getElementById(inputId);
                if (useCamera) {
                    input.setAttribute('capture', 'environment');
                } else {
                    input.removeAttribute('capture');
                }
                input.click();
            };

            // Function to clear all file name displays
            function clearFileNameDisplays() {
                const fileNameElements = [
                    'odometer_image_filename',
                    'license_front_image_filename',
                    'service_sticker_image_filename',
                    'front_external_image_filename',
                    'rear_external_image_filename',
                    'drivers_side_external_image_filename',
                    'passenger_side_external_image_filename',
                    'cabin_internal_image_filename',
                    'cargo_area_rear_internal_image_filename',
                    'cargo_area_driver_side_internal_image_filename',
                    'cargo_area_passenger_side_internal_image_filename'
                ];
                fileNameElements.forEach(id => {
                    document.getElementById(id).textContent = '';
                });
            }

            // Add event listeners to file inputs to display file names and compress images
            const fileInputs = [
                'odometer_image',
                'license_front_image',
                'service_sticker_image',
                'front_external_image',
                'rear_external_image',
                'drivers_side_external_image',
                'passenger_side_external_image',
                'cabin_internal_image',
                'cargo_area_rear_internal_image',
                'cargo_area_driver_side_internal_image',
                'cargo_area_passenger_side_internal_image'
            ];

            fileInputs.forEach(inputId => {
                const input = document.getElementById(inputId);
                input.addEventListener('change', async function() {
                    const fileNameDisplay = document.getElementById(`${inputId}_filename`);
                    if (this.files && this.files[0]) {
                        const file = this.files[0];
                        const originalSize = (file.size / 1024).toFixed(2);

                        // Show compression status
                        fileNameDisplay.innerHTML = `<span class="text-info">Compressing ${file.name} (${originalSize}KB)...</span>`;

                        try {
                            // Compress the image
                            const compressedFile = await compressImage(file, inputId);
                            const compressedSize = (compressedFile.size / 1024).toFixed(2);

                            // Store compressed file
                            compressedFiles[inputId] = compressedFile;

                            // Update display
                            if (compressedFile.size < file.size) {
                                const reduction = (((file.size - compressedFile.size) / file.size) * 100).toFixed(0);
                                fileNameDisplay.innerHTML = `<span class="text-success">${file.name} (${compressedSize}KB, ${reduction}% smaller)</span>`;
                            } else {
                                fileNameDisplay.innerHTML = `<span class="text-muted">${file.name} (${compressedSize}KB)</span>`;
                            }
                        } catch (error) {
                            console.error('Compression error:', error);
                            fileNameDisplay.innerHTML = `<span class="text-warning">${file.name} (${originalSize}KB, compression failed)</span>`;
                        }
                    } else {
                        fileNameDisplay.textContent = '';
                        delete compressedFiles[inputId];
                    }
                });
            });

            // Fetch user data to validate user
            fetch(`../../operations/user_operations.php?action=get_user&id=${userID}`, {
                method: 'GET'
            })
                .then(response => {
                    if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                    return response.json();
                })
                .then(data => {
                    if (!data.success) {
                        throw new Error(data.message || 'Failed to load user data');
                    }
                })
                .catch(error => {
                    console.error('Error fetching user data:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Unable to load user data. Redirecting to login.',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = 'login.php';
                    });
                });

            // Fetch document data
            fetch(`../../operations/document_operations.php?action=get_visible_document_by_user&userID=${userID}`, {
                method: 'GET'
            })
                .then(response => {
                    if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                    return response.json();
                })
                .then(data => {
                    console.log('Document fetch response:', data);
                    const documentData = data.document;
                    const previewElements = {
                        'odometer_image': document.getElementById('odometer_image_preview'),
                        'license_front_image': document.getElementById('license_front_image_preview'),
                        'service_sticker_image': document.getElementById('service_sticker_image_preview'),
                        'front_external_image': document.getElementById('front_external_image_preview'),
                        'rear_external_image': document.getElementById('rear_external_image_preview'),
                        'drivers_side_external_image': document.getElementById('drivers_side_external_image_preview'),
                        'passenger_side_external_image': document.getElementById('passenger_side_external_image_preview'),
                        'cabin_internal_image': document.getElementById('cabin_internal_image_preview'),
                        'cargo_area_rear_internal_image': document.getElementById('cargo_area_rear_internal_image_preview'),
                        'cargo_area_driver_side_internal_image': document.getElementById('cargo_area_driver_side_internal_image_preview'),
                        'cargo_area_passenger_side_internal_image': document.getElementById('cargo_area_passenger_side_internal_image_preview')
                    };

                    if (data.success && documentData) {
                        updateDocumentStatus(documentData);

                        document.querySelector('input[name="document_id"]').value = documentData.documentID || '';
                        document.querySelector('input[name="existing_odometer_image"]').value = documentData.odometer_image || '';
                        document.querySelector('input[name="existing_license_front_image"]').value = documentData.license_front_image || '';
                        document.querySelector('input[name="existing_service_sticker_image"]').value = documentData.service_sticker_image || '';
                        document.querySelector('input[name="existing_front_external_image"]').value = documentData.front_external_image || '';
                        document.querySelector('input[name="existing_rear_external_image"]').value = documentData.rear_external_image || '';
                        document.querySelector('input[name="existing_drivers_side_external_image"]').value = documentData.drivers_side_external_image || '';
                        document.querySelector('input[name="existing_passenger_side_external_image"]').value = documentData.passenger_side_external_image || '';
                        document.querySelector('input[name="existing_cabin_internal_image"]').value = documentData.cabin_internal_image || '';
                        document.querySelector('input[name="existing_cargo_area_rear_internal_image"]').value = documentData.cargo_area_rear_internal_image || '';
                        document.querySelector('input[name="existing_cargo_area_driver_side_internal_image"]').value = documentData.cargo_area_driver_side_internal_image || '';
                        document.querySelector('input[name="existing_cargo_area_passenger_side_internal_image"]').value = documentData.cargo_area_passenger_side_internal_image || '';
                        document.querySelector('textarea[name="notes"]').value = documentData.notes || '';

                        for (const [field, element] of Object.entries(previewElements)) {
                            if (documentData[field]) {
                                element.innerHTML = `<img src="../../uploads/documents/${documentData[field]}" class="img-fluid mb-2" style="max-width: 100px;" alt="${field.replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase())}">`;
                            } else {
                                element.innerHTML = '<p class="text-muted small">No image uploaded</p>';
                            }
                        }
                        document.getElementById('deleteDocument').disabled = false;
                    } else {
                        updateDocumentStatus(null);
                        for (const [field, element] of Object.entries(previewElements)) {
                            element.innerHTML = '<p class="text-muted small">No image uploaded</p>';
                        }
                        document.getElementById('deleteDocument').disabled = true;
                    }
                })
                .catch(error => {
                    console.error('Error fetching document:', error);
                    updateDocumentStatus(null);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to load documents. Please try again later.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                    const previewElements = {
                        'odometer_image': document.getElementById('odometer_image_preview'),
                        'license_front_image': document.getElementById('license_front_image_preview'),
                        'service_sticker_image': document.getElementById('service_sticker_image_preview'),
                        'front_external_image': document.getElementById('front_external_image_preview'),
                        'rear_external_image': document.getElementById('rear_external_image_preview'),
                        'drivers_side_external_image': document.getElementById('drivers_side_external_image_preview'),
                        'passenger_side_external_image': document.getElementById('passenger_side_external_image_preview'),
                        'cabin_internal_image': document.getElementById('cabin_internal_image_preview'),
                        'cargo_area_rear_internal_image': document.getElementById('cargo_area_rear_internal_image_preview'),
                        'cargo_area_driver_side_internal_image': document.getElementById('cargo_area_driver_side_internal_image_preview'),
                        'cargo_area_passenger_side_internal_image': document.getElementById('cargo_area_passenger_side_internal_image_preview')
                    };
                    for (const [field, element] of Object.entries(previewElements)) {
                        element.innerHTML = '<p class="text-muted small">No image uploaded</p>';
                    }
                    document.getElementById('deleteDocument').disabled = true;
                });

            document.getElementById('deleteDocument').addEventListener('click', async function(e) {
                e.preventDefault();
                Swal.fire({
                    title: 'Are you sure?',
                    text: "This will delete your current documents.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete it!'
                }).then(async (result) => {
                    if (result.isConfirmed) {
                        try {
                            const formData = new FormData();
                            formData.append('action', 'delete_document');
                            formData.append('document_id', document.querySelector('input[name="document_id"]').value);

                            loadingOverlay.classList.remove('d-none');
                            const response = await fetch('../../operations/document_operations.php', {
                                method: 'POST',
                                body: formData
                            });
                            loadingOverlay.classList.add('d-none');

                            const result = await response.json();
                            if (result.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Success',
                                    text: 'Documents deleted successfully!',
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: result.message || 'Failed to delete documents.',
                                    timer: 1500,
                                    showConfirmButton: false
                                });
                            }
                        } catch (error) {
                            loadingOverlay.classList.add('d-none');
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'An error occurred. Please try again later.',
                                timer: 1500,
                                showConfirmButton: false
                            });
                        }
                    }
                });
            });

            document.getElementById('documentForm').addEventListener('submit', async function(e) {
                e.preventDefault();

                const isNewDocument = !document.querySelector('input[name="document_id"]').value;

                // Update loading overlay text
                loadingOverlay.querySelector('p').textContent = 'Preparing and uploading documents, please wait...';

                if (isNewDocument) {
                    const imageInputs = [
                        { field: 'odometer_image', label: 'Odometer Image' },
                        { field: 'license_front_image', label: 'License Front Image' },
                        { field: 'service_sticker_image', label: 'Service Sticker Image' },
                        { field: 'front_external_image', label: 'Front External Image' },
                        { field: 'rear_external_image', label: 'Rear External Image' },
                        { field: 'drivers_side_external_image', label: 'Drivers Side External Image' },
                        { field: 'passenger_side_external_image', label: 'Passenger Side External Image' },
                        { field: 'cabin_internal_image', label: 'Cabin Internal Image' },
                        { field: 'cargo_area_rear_internal_image', label: 'Cargo Area Rear Internal Image' },
                        { field: 'cargo_area_driver_side_internal_image', label: 'Cargo Area Driver Side Internal Image' },
                        { field: 'cargo_area_passenger_side_internal_image', label: 'Cargo Area Passenger Side Internal Image' }
                    ];

                    for (const input of imageInputs) {
                        const fileInput = document.querySelector(`input[name="${input.field}"]`);
                        if (!fileInput.files.length && !compressedFiles[input.field]) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: `${input.label} is required`,
                                timer: 1500,
                                showConfirmButton: false
                            });
                            return;
                        }
                    }
                }

                try {
                    const formData = new FormData();
                    formData.append('action', document.querySelector('input[name="document_id"]').value ? 'update_document' : 'add_document');
                    formData.append('user_id', document.querySelector('input[name="user_id"]').value);
                    formData.append('document_id', document.querySelector('input[name="document_id"]').value);
                    formData.append('notes', document.querySelector('textarea[name="notes"]').value);

                    // Add compressed files or original files to FormData
                    const imageInputs = [
                        'odometer_image',
                        'license_front_image',
                        'service_sticker_image',
                        'front_external_image',
                        'rear_external_image',
                        'drivers_side_external_image',
                        'passenger_side_external_image',
                        'cabin_internal_image',
                        'cargo_area_rear_internal_image',
                        'cargo_area_driver_side_internal_image',
                        'cargo_area_passenger_side_internal_image'
                    ];

                    for (const inputId of imageInputs) {
                        const fileInput = document.getElementById(inputId);

                        // Use compressed file if available, otherwise use original
                        if (compressedFiles[inputId]) {
                            formData.append(inputId, compressedFiles[inputId]);
                        } else if (fileInput.files.length > 0) {
                            formData.append(inputId, fileInput.files[0]);
                        }

                        // Add existing image fields for updates
                        const existingInput = document.querySelector(`input[name="existing_${inputId}"]`);
                        if (existingInput) {
                            formData.append(`existing_${inputId}`, existingInput.value);
                        }
                    }

                    loadingOverlay.classList.remove('d-none');
                    submitButton.disabled = true;

                    const response = await fetch('../../operations/document_operations.php', {
                        method: 'POST',
                        body: formData
                    });

                    loadingOverlay.classList.add('d-none');
                    submitButton.disabled = false;

                    const result = await response.json();
                    if (result.success) {
                        clearFileNameDisplays();
                        // Clear compressed files cache
                        Object.keys(compressedFiles).forEach(key => delete compressedFiles[key]);

                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: result.message || 'Documents saved successfully!',
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: result.message || 'Failed to save documents. Please try again.',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    }
                } catch (error) {
                    loadingOverlay.classList.add('d-none');
                    submitButton.disabled = false;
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
        });
    </script>

<?php include '../components/footer.php'; ?>