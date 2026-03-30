<?php include_once('header.php'); ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        /* Ensure Google Places Autocomplete displays above modals */
        .pac-container { z-index: 10501 !important; }

        .sortable:hover { cursor: pointer; background-color: #f5f7fb; }
        .sort-icon { font-size: 0.8em; margin-left: 4px; vertical-align: middle; }
        #map-preview { height: 250px; width: 100%; border-radius: 4px; margin-top: 1rem; background-color: #f1f1f1; }
        .page-item.disabled .page-link { background-color: #f5f7fb; }

        .chat-btn, .edit-btn {
            background-color: #28a745; color: #fff; border: none;
            padding: 8px 12px; font-size: 14px; border-radius: 4px; margin-right: 5px;
        }
        .chat-btn:hover{ background-color: #218838; color: #fff; }
        .edit-btn:hover { background-color: #c82333; color: #fff; }

        .action-buttons { display: flex; gap: 10px; }
        .edit-btn { background-color: #dc3545; color: #fff; border: none; padding: 8px 12px; font-size: 14px; border-radius: 4px; margin-right: 5px; }

        /* Delete button preserved */
        .delete-btn { background-color: #6c757d; color: #fff; border: none; padding: 8px 12px; font-size: 14px; border-radius: 4px; }
        .delete-btn:hover { background-color: #5a6268; color: #fff; }

        .btn-disabled { cursor: not-allowed !important; opacity: 0.65; }

        /* Spacing for toolbar items */
        .toolbar-gap > * + * { margin-left: .75rem; }

        /* Validation highlights */
        input.is-valid, textarea.is-valid, select.is-valid {
            border-color: #28a745 !important;
            box-shadow: 0 0 0 0.2rem rgba(40,167,69,.15) !important;
        }
        input.is-invalid, textarea.is-invalid, select.is-invalid {
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 0.2rem rgba(220,53,69,.15) !important;
        }
        .field-hint { font-size: .8rem; }
    </style>

    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center mb-3">
                <div class="col">
                    <h2 class="page-title" id="projectTitle">Jobs</h2>
                </div>
                <div class="col-auto ms-auto d-print-none">
                    <div class="btn-list">
                        <div id="projectStatusContainer"></div>
                        <a href="#" id="addJobBtn" class="btn btn-primary d-none d-sm-inline-block" onclick="openJobModal()">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 5l0 14" /><path d="M5 12l14 0" /></svg>
                            Add Job
                        </a>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h3 class="card-title">Project Jobs</h3></div>
                <div class="card-body border-bottom py-3">
                    <div class="d-flex align-items-center toolbar-gap flex-wrap">
                        <div class="text-secondary d-flex align-items-center">
                            <span>Show</span>
                            <div class="mx-2 d-inline-block">
                                <select id="entriesPerPage" class="form-select form-select-sm" aria-label="Number of entries per page">
                                    <option value="10">10</option><option value="25">25</option><option value="50">50</option><option value="100">100</option>
                                </select>
                            </div>
                            <span>entries</span>
                        </div>

                        <!-- Job Status filter -->
                        <div class="ms-auto d-flex align-items-center text-secondary" style="gap:.5rem;">
                            <label for="jobStatusFilter" class="mb-0">Status:</label>
                            <div>
                                <select id="jobStatusFilter" class="form-select form-select-sm" aria-label="Filter jobs by status">
                                    <option value="All">All</option>
                                    <option value="Pending" selected>Pending</option>
                                    <option value="In Progress">In Progress</option>
                                    <option value="On Hold">On Hold</option>
                                    <option value="Cancelled">Cancelled</option>
                                    <option value="Completed">Completed</option>
                                </select>
                            </div>
                        </div>

                        <div class="text-secondary d-flex align-items-center" style="gap:.5rem;">
                            <label for="tableSearchInput" class="mb-0">Search:</label>
                            <div class="d-inline-block">
                                <input type="text" id="tableSearchInput" class="form-control form-control-sm" aria-label="Search jobs">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-hover table-vcenter" id="jobsTable">
                        <thead>
                        <tr>
                            <th class="sortable" data-sort="title">Title <span class="sort-icon"></span></th>
                            <th class="sortable" data-sort="jobStatus">Status <span class="sort-icon"></span></th>
                            <th>Location</th>
                            <th>Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr><td colspan="4" class="text-center p-5"><div class="spinner-border" role="status"></div><span class="ms-2">Loading jobs...</span></td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer d-flex align-items-center">
                    <p class="m-0 text-secondary" id="pagination-info">Showing <span>0</span> to <span>0</span> of <span>0</span> entries</p>
                    <ul class="pagination m-0 ms-auto" id="pagination-wrapper"></ul>
                </div>
            </div>
        </div>
    </div>
    </div>

    <div class="modal modal-blur fade" id="jobModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="jobModalTitle">Add Job</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="jobForm" onsubmit="handleJobFormSubmit(event)" enctype="multipart/form-data" novalidate>
                    <div class="modal-body">
                        <input type="hidden" id="jobID" name="jobID">
                        <input type="hidden" id="projectID" name="projectID">
                        <input type="hidden" id="latitude" name="latitude">
                        <input type="hidden" id="longitude" name="longitude">
                        <input type="hidden" id="placeID" name="placeID">
                        <div class="row">
                            <div class="col-md-7">
                                <div class="mb-2">
                                    <label class="form-label">Title <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="title" name="title" required>
                                    <div class="field-hint text-secondary mt-1">Required</div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Description <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="description" name="description" rows="4" required></textarea>
                                    <div class="field-hint text-secondary mt-1">Required</div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Address <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="address" name="address" placeholder="Enter an address or search for a location" required>
                                    <div class="field-hint text-secondary mt-1">Required. Select from Google suggestions.</div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Site Allowance ($) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0" class="form-control" id="siteAllowance" name="siteAllowance" placeholder="Enter site allowance amount" required>
                                    <div class="field-hint text-secondary mt-1">Required. Must be 0 or more.</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Safety Sheet Attachments (PDF, JPG, PNG)</label>
                                    <div class="input-group">
                                        <input type="file" class="form-control" id="safetySheet" name="safetySheet[]" accept=".pdf,.jpg,.jpeg,.png" multiple>
                                        <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('safetySheet').click()">Browse</button>
                                    </div>
                                    <div id="safetySheetList" class="mt-2"></div>
                                    <div class="col-auto mt-2">
                                        <a href="#" class="btn btn-ghost-danger" id="deleteSafetySheet" style="display: none;">Delete All</a>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Plan Attachments (PDF, JPG, PNG)</label>
                                    <div class="input-group">
                                        <input type="file" class="form-control" id="plan" name="plan[]" accept=".pdf,.jpg,.jpeg,.png" multiple>
                                        <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('plan').click()">Browse</button>
                                    </div>
                                    <div id="planList" class="mt-2"></div>
                                    <div class="col-auto mt-2">
                                        <a href="#" class="btn btn-ghost-danger" id="deletePlan" style="display: none;">Delete All</a>
                                    </div>
                                </div>

                                <div id="dynamicAttachments"></div>
                                <button type="button" class="btn btn-outline-primary mt-2" onclick="addNewAttachmentType()">
                                    Add New Attachment Type
                                </button>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Map Preview</label>
                                <div id="map-preview"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <span class="text-secondary me-auto">All fields marked with * are required. Red = blank/invalid, Green = filled.</span>
                        <button type="button" class="btn me-2" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="jobSubmitBtn">Save Job</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        let state = {
            allJobs: [],
            filteredJobs: [],
            projectID: null,
            projectName: 'Project',
            projectStatus: null,
            canMarkCompleted: false,
            currentPage: 1,
            entriesPerPage: 10,
            currentSort: { column: 'next_date', direction: 'asc' },
            statusFilter: 'Pending'
        };

        let datesPicker, startTimePicker, map, marker, jobModal;
        let autocomplete;
        let formSubmittedOnce = false;

        async function loadGoogleMapsScript() {
            try {
                const response = await fetch('../../operations/settings_operations.php?action=get_google_maps_api_key', {
                    method: 'GET', headers: { 'Content-Type': 'application/json' }, cache: 'no-store'
                });
                if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
                const data = await response.json();
                if (data.success && data.google_maps_api_key) {
                    const script = document.createElement('script');
                    script.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(data.google_maps_api_key)}&libraries=places&callback=initMap`;
                    script.async = true; script.defer = true;
                    document.head.appendChild(script);
                } else {
                    document.getElementById('map-preview').innerHTML = '<div class="text-center text-danger">Error: Google Maps API key not configured.</div>';
                }
            } catch (error) {
                document.getElementById('map-preview').innerHTML = '<div class="text-center text-danger">Error loading Google Maps: ' + error.message + '</div>';
            }
        }
        loadGoogleMapsScript();

        function initMap() {
            try {
                // Center the map on a location in Australia
                const initialLatLng = { lat: -25.2744, lng: 133.7751 };
                map = new google.maps.Map(document.getElementById('map-preview'), { center: initialLatLng, zoom: 4 });
                marker = new google.maps.Marker({ map, draggable: true, position: initialLatLng });

                // Create the Autocomplete object with country restriction
                const options = {
                    componentRestrictions: { country: 'au' }
                };
                autocomplete = new google.maps.places.Autocomplete(document.getElementById('address'), options);
                autocomplete.bindTo('bounds', map);

                autocomplete.addListener('place_changed', () => {
                    const place = autocomplete.getPlace();
                    if (place.geometry?.location) {
                        updateLocation(place.geometry.location);
                        document.getElementById('placeID').value = place.place_id || '0';
                        document.getElementById('address').value = place.formatted_address || document.getElementById('address').value;
                        if (formSubmittedOnce) colorSingleField(document.getElementById('address'));
                    }
                });

                google.maps.event.addListener(map, 'click', (e) => updateLocation(e.latLng));
                google.maps.event.addListener(marker, 'dragend', () => updateLocation(marker.getPosition()));
            } catch (error) {
                document.getElementById('map-preview').innerHTML = '<div class="text-center text-danger">Error loading Google Maps: Invalid API key or network issue.</div>';
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            jobModal = new bootstrap.Modal(document.getElementById('jobModal'), { backdrop: 'static', keyboard: false });

            datesPicker = flatpickr('#dates', {
                mode: 'multiple', dateFormat: 'Y-m-d', enableTime: false,
                onChange: async (selectedDates) => {
                    const jobID = document.getElementById('jobID').value;
                    if (jobID && selectedDates.length > 0) {
                        const selectedDate = flatpickr.formatDate(selectedDates[0], 'Y-m-d');
                        const response = await fetchApi(`../../operations/job_operations.php?action=getLocationForDate&jobID=${jobID}&date=${selectedDate}`);
                        if (response?.success && response.latitude && response.longitude) {
                            const latLng = { lat: parseFloat(response.latitude), lng: parseFloat(response.longitude) };
                            updateLocation(new google.maps.LatLng(latLng));
                            document.getElementById('address').value = response.address || '';
                            document.getElementById('placeID').value = response.placeID || '0';
                        } else {
                            const defaultLatLng = new google.maps.LatLng(40.7128, -74.0060);
                            updateLocation(defaultLatLng);
                            document.getElementById('address').value = '';
                            document.getElementById('placeID').value = '0';
                        }
                        if (formSubmittedOnce) colorSingleField(document.getElementById('address'));
                    }
                }
            });

            startTimePicker = flatpickr('#startTime', { enableTime: true, noCalendar: true, dateFormat: 'H:i', time_24hr: false });

            const urlParams = new URLSearchParams(window.location.search);
            state.projectID = urlParams.get('projectID');

            if (!state.projectID) {
                Swal.fire({ icon: 'error', title: 'Error!', text: 'No Project ID found. Redirecting...' })
                    .then(() => window.location.href = 'projects.php');
                return;
            }

            document.getElementById('projectID').value = state.projectID;
            loadInitialData();
            setupEventListeners();
        });

        function setupEventListeners() {
            document.getElementById('tableSearchInput').addEventListener('input', () => { state.currentPage = 1; renderTable(); });
            document.getElementById('entriesPerPage').addEventListener('change', (e) => {
                state.entriesPerPage = parseInt(e.target.value, 10);
                state.currentPage = 1; renderTable();
            });
            document.querySelectorAll('#jobsTable th.sortable').forEach(th => {
                th.addEventListener('click', () => {
                    const column = th.dataset.sort;
                    state.currentSort.direction = (state.currentSort.column === column && state.currentSort.direction === 'asc') ? 'desc' : 'asc';
                    state.currentSort.column = column; renderTable();
                });
            });
            document.getElementById('jobStatusFilter').addEventListener('change', (e) => {
                state.statusFilter = e.target.value || 'All'; state.currentPage = 1; renderTable();
            });

            // Live validation after first submit attempt
            ['title','description','address','siteAllowance'].forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.addEventListener('input', () => { if (formSubmittedOnce) colorSingleField(el, true); });
                    el.addEventListener('blur', () => { if (formSubmittedOnce) colorSingleField(el, true); });
                }
            });

            document.getElementById('safetySheet').addEventListener('change', function() {
                handleFileSelect(this, document.getElementById('safetySheetList'));
                updateDeleteButtonVisibility('safetySheetList', 'deleteSafetySheet');
            });

            document.getElementById('plan').addEventListener('change', function() {
                handleFileSelect(this, document.getElementById('planList'));
                updateDeleteButtonVisibility('planList', 'deletePlan');
            });

            document.getElementById('deleteSafetySheet').addEventListener('click', function(e) {
                e.preventDefault();
                deleteAllFixedAttachments('safetySheet', 'safetySheetList', 'deleted_safetySheets');
            });

            document.getElementById('deletePlan').addEventListener('click', function(e) {
                e.preventDefault();
                deleteAllFixedAttachments('plan', 'planList', 'deleted_plans');
            });
        }

        function updateDeleteButtonVisibility(listId, buttonId) {
            const list = document.getElementById(listId);
            const button = document.getElementById(buttonId);
            button.style.display = list.children.length > 0 ? 'inline-block' : 'none';
        }

        function handleFileSelect(input, listElement) {
            const files = Array.from(input.files);
            files.forEach(file => {
                const div = document.createElement('div');
                div.className = 'd-flex align-items-center mt-1';
                div.innerHTML = `
                    <span class="me-2">${file.name}</span>
                    <button type="button" class="btn btn-sm btn-outline-danger">
                        Remove
                    </button>
                `;
                div.querySelector('button').onclick = () => {
                    removeFile(div.querySelector('button'), file.name, input.id);
                    div.remove();
                    updateDeleteButtonVisibility(listElement.id, listElement.id === 'safetySheetList' ? 'deleteSafetySheet' : 'deletePlan');
                };
                listElement.appendChild(div);
            });
            updateDeleteButtonVisibility(listElement.id, listElement.id === 'safetySheetList' ? 'deleteSafetySheet' : 'deletePlan');
        }

        function removeFile(button, fileName, inputId) {
            const input = document.getElementById(inputId);
            const dt = new DataTransfer();
            Array.from(input.files).forEach(file => {
                if (file.name !== fileName) {
                    dt.items.add(file);
                }
            });
            input.files = dt.files;
        }

        function addNewAttachmentType() {
            const container = document.getElementById('dynamicAttachments');
            const attachmentId = 'attachment_' + Date.now();
            const type = ''; // Initial empty

            const div = document.createElement('div');
            div.className = 'mb-3';
            div.innerHTML = `
                <div class="d-flex align-items-center mb-2">
                    <input type="text" class="form-control me-2" placeholder="Attachment Type Name" onchange="updateAttachmentLabel(this, '${attachmentId}')">
                    <button type="button" class="btn btn-outline-danger" onclick="removeAttachmentType(this)">Remove</button>
                </div>
                <div class="input-group">
                    <input type="file" class="form-control" id="${attachmentId}" name="dynamic_attachments[temp][]" accept=".pdf,.jpg,.jpeg,.png" multiple>
                    <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('${attachmentId}').click()">Browse</button>
                </div>
                <div id="${attachmentId}_list" class="mt-2"></div>
                <div class="col-auto mt-2">
                    <a href="#" class="btn btn-ghost-danger" id="${attachmentId}_deleteAll" style="display: none;" onclick="deleteAllDynamicAttachments('${attachmentId}', this.closest('.mb-3').querySelector('input[type=text]').value)">Delete All</a>
                </div>
            `;

            container.appendChild(div);

            const fileInput = document.getElementById(attachmentId);
            const list = document.getElementById(`${attachmentId}_list`);
            fileInput.addEventListener('change', () => {
                handleFileSelect(fileInput, list);
                updateDeleteButtonVisibility(`${attachmentId}_list`, `${attachmentId}_deleteAll`);
            });
        }

        function updateAttachmentLabel(input, attachmentId) {
            const type = input.value;
            document.getElementById(attachmentId).name = `dynamic_attachments[${type}][]`;
        }

        function removeAttachmentType(button) {
            const section = button.closest('.mb-3');
            const typeInput = section.querySelector('input[type="text"]');
            const type = typeInput.value;
            if (type) {
                const list = section.querySelector('.mt-2');
                list.querySelectorAll('div').forEach(div => {
                    if (div.dataset.existing === 'true') {
                        const file = div.querySelector('span').textContent;
                        const hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = `deleted_attachments[${type}][]`;
                        hidden.value = file;
                        document.getElementById('jobForm').appendChild(hidden);
                    }
                });
            }
            section.remove();
        }

        function deleteAllFixedAttachments(inputId, listId, deletedName) {
            const list = document.getElementById(listId);
            list.querySelectorAll('div').forEach(div => {
                if (div.dataset.existing === 'true') {
                    const file = div.querySelector('span').textContent;
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = `${deletedName}[]`;
                    hidden.value = file;
                    document.getElementById('jobForm').appendChild(hidden);
                }
                div.remove();
            });
            document.getElementById(inputId).value = '';
            updateDeleteButtonVisibility(listId, inputId === 'safetySheet' ? 'deleteSafetySheet' : 'deletePlan');
        }

        function deleteAllDynamicAttachments(attachmentId, type) {
            if (!type) return;
            const list = document.getElementById(`${attachmentId}_list`);
            list.querySelectorAll('div').forEach(div => {
                if (div.dataset.existing === 'true') {
                    const file = div.querySelector('span').textContent;
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = `deleted_attachments[${type}][]`;
                    hidden.value = file;
                    document.getElementById('jobForm').appendChild(hidden);
                }
                div.remove();
            });
            document.getElementById(attachmentId).value = '';
            document.getElementById(`${attachmentId}_deleteAll`).style.display = 'none';
        }

        function clearValidationStyles() {
            ['title','description','address','siteAllowance'].forEach(id => {
                const el = document.getElementById(id);
                if (el) { el.classList.remove('is-valid', 'is-invalid'); el.removeAttribute('aria-invalid'); }
            });
        }

        function colorSingleField(el, enforceCoords = false) {
            const id = el.id;
            const raw = (el.value ?? '');
            const val = raw.trim();

            // If address is required, also ensure coordinates exist
            if (id === 'address') {
                const lat = document.getElementById('latitude').value;
                const lng = document.getElementById('longitude').value;
                if (val === '' || lat === '' || lng === '') {
                    el.classList.add('is-invalid'); el.classList.remove('is-valid'); el.setAttribute('aria-invalid','true');
                    return;
                }
                el.classList.add('is-valid'); el.classList.remove('is-invalid'); el.removeAttribute('aria-invalid');
                return;
            }

            if (el.type === 'number') {
                if (val === '') { el.classList.add('is-invalid'); el.classList.remove('is-valid'); el.setAttribute('aria-invalid','true'); return; }
                const num = Number(val);
                if (isNaN(num) || num < 0) { el.classList.add('is-invalid'); el.classList.remove('is-valid'); el.setAttribute('aria-invalid','true'); }
                else { el.classList.add('is-valid'); el.classList.remove('is-invalid'); el.removeAttribute('aria-invalid'); }
                return;
            }

            if (val === '') { el.classList.add('is-invalid'); el.classList.remove('is-valid'); el.setAttribute('aria-invalid','true'); }
            else { el.classList.add('is-valid'); el.classList.remove('is-invalid'); el.removeAttribute('aria-invalid'); }
        }

        function validateAndColorFields() {
            formSubmittedOnce = true;
            let blockSubmit = false;

            const requiredIds = ['title','description','address','siteAllowance'];

            requiredIds.forEach(id => {
                const el = document.getElementById(id);
                if (!el) return;

                colorSingleField(el, true);

                const val = (el.value ?? '').trim();

                if (id === 'address') {
                    const lat = document.getElementById('latitude').value;
                    const lng = document.getElementById('longitude').value;
                    if (val === '' || lat === '' || lng === '') blockSubmit = true;
                    return;
                }

                if (el.type === 'number') {
                    if (val === '') { blockSubmit = true; return; }
                    const num = Number(val);
                    if (isNaN(num) || num < 0) { blockSubmit = true; return; }
                } else {
                    if (val === '') blockSubmit = true;
                }
            });

            return { blockSubmit };
        }

        async function fetchApi(endpoint, options = {}) {
            try {
                const response = await fetch(endpoint, options);
                const text = await response.text();
                if (!response.ok) throw new Error(`HTTP ${response.status}: ${text || 'An unknown server error occurred.'}`);
                return text ? JSON.parse(text) : { success: true, message: 'Operation completed successfully with no content.' };
            } catch (error) {
                Swal.fire({ icon: 'error', title: 'API Error', text: error.message });
                return null;
            }
        }

        async function loadInitialData() {
            const projectData = await fetchApi(`../../operations/project_operations.php?action=getById&id=${state.projectID}`);
            if (projectData?.success) {
                state.projectName = projectData.name;
                state.projectStatus = projectData.status;
                const canMarkData = await fetchApi(`../../operations/project_operations.php?action=canMarkCompleted&projectID=${state.projectID}`);
                state.canMarkCompleted = canMarkData?.success ? canMarkData.canMarkCompleted : false;
                document.getElementById('projectTitle').textContent = `Project: ${state.projectName}`;
                updateProjectStatusUI();
            }

            const jobData = await fetchApi(`../../operations/job_operations.php?action=get&projectID=${state.projectID}`);
            if (jobData?.success) {
                const today = new Date(); today.setHours(0,0,0,0);
                state.allJobs = jobData.jobs.map(job => {
                    const dates = Array.isArray(job.dates) ? job.dates.map(d => new Date(d)) : [];
                    const futureDates = dates.filter(d => d >= today).sort((a,b) => a - b);
                    return { ...job, dates, next_date: futureDates[0] || null };
                });
                renderTable();
            } else {
                document.querySelector('#jobsTable tbody').innerHTML = `<tr><td colspan="4" class="text-center text-secondary py-4">Could not load jobs.</td></tr>`;
            }
        }

        function updateProjectStatusUI() {
            const container = document.getElementById('projectStatusContainer');
            const addJobBtn = document.getElementById('addJobBtn');

            if (state.projectStatus === 'Completed') {
                container.innerHTML = `
                    <button class="btn btn-success bg-green-lt d-none d-sm-inline-block" disabled role="status" aria-label="Project completed" title="This project is completed">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-check me-1" width="20" height="20" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l5 5l10 -10" /></svg>
                        Project Completed
                    </button>
                `;
                addJobBtn.classList.add('btn-disabled');
                addJobBtn.setAttribute('aria-disabled', 'true');
                addJobBtn.removeAttribute('onclick');
                addJobBtn.setAttribute('title', 'Cannot add jobs to a completed project');
            } else {
                const isDisabled = !state.canMarkCompleted;
                container.innerHTML = `
                    <a href="#" class="btn btn-success d-none d-sm-inline-block ${isDisabled ? 'btn-disabled' : ''}"
                       ${isDisabled ? 'aria-disabled="true" title="All jobs must be completed to mark project as completed"' : 'onclick="markProjectAsCompleted()" role="button" aria-label="Mark project as completed" title="Mark this project as completed"'} >
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-check me-1" width="20" height="20" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l5 5l10 -10" /></svg>
                        Mark Project Completed
                    </a>
                `;
                addJobBtn.classList.remove('btn-disabled');
                addJobBtn.removeAttribute('aria-disabled');
                addJobBtn.setAttribute('onclick', 'openJobModal()');
                addJobBtn.removeAttribute('title');
            }
        }

        function renderTable() {
            const tbody = document.querySelector('#jobsTable tbody');
            const searchTerm = document.getElementById('tableSearchInput').value.toLowerCase();

            const statusFilter = state.statusFilter;
            state.filteredJobs = state.allJobs.filter(job => {
                const matchesStatus = statusFilter === 'All' || (job.jobStatus || '').toLowerCase() === statusFilter.toLowerCase();
                const matchesSearch = Object.values(job).some(val => String(val).toLowerCase().includes(searchTerm));
                return matchesStatus && matchesSearch;
            });

            const { column, direction } = state.currentSort;
            state.filteredJobs.sort((a, b) => {
                let valA = a[column] === null ? '' : a[column];
                let valB = b[column] === null ? '' : b[column];
                if (valA < valB) return direction === 'asc' ? -1 : 1;
                if (valA > valB) return direction === 'asc' ? 1 : -1;
                return 0;
            });
            updateSortIcons();

            const start = (state.currentPage - 1) * state.entriesPerPage;
            const end = start + state.entriesPerPage;
            const paginatedJobs = state.filteredJobs.slice(start, end);

            tbody.innerHTML = paginatedJobs.length === 0
                ? `<tr><td colspan="4" class="text-center text-secondary py-4">No jobs found matching your criteria.</td></tr>`
                : paginatedJobs.map(createJobRowHtml).join('');

            renderPagination();
        }

        function createJobRowHtml(job) {
            const statusBadges = { 'Pending': 'bg-yellow-lt', 'In Progress': 'bg-blue-lt', 'On Hold': 'bg-orange-lt', 'Cancelled': 'bg-red-lt', 'Completed': 'bg-green-lt' };
            const badgeClass = statusBadges[job.jobStatus] || 'bg-secondary-lt';
            const locationLink = job.latitude && job.longitude
                ? `<a href="http://maps.google.com/?q=${job.latitude},${job.longitude}" target="_blank" onclick="event.stopPropagation()" title="View on Google Maps">View Map</a>`
                : 'N/A';

            return `
            <tr style="cursor:pointer;" onclick="window.location.href='viewjob.php?jobID=${job.jobID}'">
                <td><a href="viewjob.php?jobID=${job.jobID}" class="text-reset" tabindex="-1">${job.title}</a></td>
                <td><span class="badge ${badgeClass}">${job.jobStatus}</span></td>
                <td>${locationLink}</td>
                <td class="text-end">
                    <div class="action-buttons">
                        <a href="chat.php?jobID=${job.jobID}&projectID=${state.projectID}" class="chat-btn btn btn-icon" title="Open Chat" onclick="event.stopPropagation()">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-messages" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M21 14l-3 -3h-7a1 1 0 0 1 -1 -1v-6a1 1 0 0 1 1 -1h9a1 1 0 0 1 1 1v10" /><path d="M14 15v2a1 1 0 0 1 -1 1h-7a1 1 0 0 1 -1 -1v-6a1 1 0 0 1 1 -1h2" /></svg>
                        </a>
                        <a href="#" class="edit-btn btn btn-icon" onclick="editJob(event, ${job.jobID});" title="Edit Job">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-edit" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                <path d="M16 3l5 5l-11 11h-5v-5z" />
                                <path d="M12 8l4 4" />
                            </svg>
                        </a>
                        <!-- Delete button preserved -->
                        <a href="#" class="delete-btn btn btn-icon" onclick="deleteJobConfirm(event, ${job.jobID}, '${String(job.title).replace(/'/g, "\\'")}');" title="Delete Job" aria-label="Delete Job">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-trash" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                <path d="M4 7h16" />
                                <path d="M10 11v6" />
                                <path d="M14 11v6" />
                                <path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" />
                                <path d="M9 7v-3h6v3" />
                            </svg>
                        </a>
                    </div>
                </td>
            </tr>`;
        }

        function openJobModal(jobID = null) {
            const form = document.getElementById('jobForm');
            form.reset();
            formSubmittedOnce = false;
            clearValidationStyles();

            // Clear dynamic attachments
            document.getElementById('dynamicAttachments').innerHTML = '';

            // Clear safety sheet list and input
            document.getElementById('safetySheetList').innerHTML = '';
            document.getElementById('safetySheet').value = '';
            document.getElementById('deleteSafetySheet').style.display = 'none';

            // Clear plan list and input
            document.getElementById('planList').innerHTML = '';
            document.getElementById('plan').value = '';
            document.getElementById('deletePlan').style.display = 'none';

            // Remove any previous deleted hidden inputs
            form.querySelectorAll('input[name^="deleted_"]').forEach(el => el.remove());

            document.getElementById('jobModalTitle').textContent = jobID ? 'Edit Job' : 'Add Job';
            document.getElementById('jobID').value = jobID || '';

            const job = jobID ? state.allJobs.find(j => j.jobID === jobID) : null;
            if (job) {
                document.querySelector('#title').value = job.title;
                document.querySelector('#description').value = job.description || '';
                document.querySelector('#address').value = job.address || '';
                document.querySelector('#siteAllowance').value = job.siteAllowance ?? '';
                

                if (map && marker) {
                    if (job.latitude && job.longitude) {
                        const latLng = { lat: parseFloat(job.latitude), lng: parseFloat(job.longitude) };
                        updateLocation(new google.maps.LatLng(latLng));
                        document.getElementById('placeID').value = job.placeID || '0';
                    } else {
                        const defaultLatLng = new google.maps.LatLng(40.7128, -74.0060);
                        updateLocation(defaultLatLng);
                        document.getElementById('placeID').value = '0';
                    }
                } else {
                    setTimeout(() => openJobModal(jobID), 500);
                }

                // Populate safety sheet attachments
                const safetyFiles = job.safetySheet ? job.safetySheet.split(',').filter(f => f.trim()) : [];
                const safetyList = document.getElementById('safetySheetList');
                safetyFiles.forEach(file => {
                    const div = document.createElement('div');
                    div.className = 'd-flex align-items-center mt-1';
                    div.dataset.existing = 'true';
                    div.innerHTML = `
                        <span class="me-2">${file}</span>
                        <button type="button" class="btn btn-sm btn-outline-danger">
                            Remove
                        </button>
                    `;
                    div.querySelector('button').onclick = () => {
                        const hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = 'deleted_safetySheets[]';
                        hidden.value = file;
                        form.appendChild(hidden);
                        div.remove();
                        updateDeleteButtonVisibility('safetySheetList', 'deleteSafetySheet');
                    };
                    safetyList.appendChild(div);
                });
                updateDeleteButtonVisibility('safetySheetList', 'deleteSafetySheet');

                // Populate plan attachments
                const planFiles = job.plan ? job.plan.split(',').filter(f => f.trim()) : [];
                const planList = document.getElementById('planList');
                planFiles.forEach(file => {
                    const div = document.createElement('div');
                    div.className = 'd-flex align-items-center mt-1';
                    div.dataset.existing = 'true';
                    div.innerHTML = `
                        <span class="me-2">${file}</span>
                        <button type="button" class="btn btn-sm btn-outline-danger">
                            Remove
                        </button>
                    `;
                    div.querySelector('button').onclick = () => {
                        const hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = 'deleted_plans[]';
                        hidden.value = file;
                        form.appendChild(hidden);
                        div.remove();
                        updateDeleteButtonVisibility('planList', 'deletePlan');
                    };
                    planList.appendChild(div);
                });
                updateDeleteButtonVisibility('planList', 'deletePlan');

                // Populate dynamic attachments
                const attachments = JSON.parse(job.attachments || '{}');
                const dynamicContainer = document.getElementById('dynamicAttachments');
                for (const [type, files] of Object.entries(attachments)) {
                    const attachmentId = 'attachment_' + Date.now() + Math.random().toString(36).substring(7);
                    const div = document.createElement('div');
                    div.className = 'mb-3';
                    div.innerHTML = `
                        <div class="d-flex align-items-center mb-2">
                            <input type="text" class="form-control me-2" value="${type}" readonly>
                            <button type="button" class="btn btn-outline-danger" onclick="removeAttachmentType(this)">Remove</button>
                        </div>
                        <div class="input-group">
                            <input type="file" class="form-control" id="${attachmentId}" name="dynamic_attachments[${type}][]" accept=".pdf,.jpg,.jpeg,.png" multiple>
                            <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('${attachmentId}').click()">Browse</button>
                        </div>
                        <div id="${attachmentId}_list" class="mt-2"></div>
                        <div class="col-auto mt-2">
                            <a href="#" class="btn btn-ghost-danger" id="${attachmentId}_deleteAll" style="display: none;" onclick="deleteAllDynamicAttachments('${attachmentId}', '${type}')">Delete All</a>
                        </div>
                    `;
                    dynamicContainer.appendChild(div);

                    const list = document.getElementById(`${attachmentId}_list`);
                    files.filter(f => f.trim()).forEach(file => {
                        const fileDiv = document.createElement('div');
                        fileDiv.className = 'd-flex align-items-center mt-1';
                        fileDiv.dataset.existing = 'true';
                        fileDiv.innerHTML = `
                            <span class="me-2">${file}</span>
                            <button type="button" class="btn btn-sm btn-outline-danger">
                                Remove
                            </button>
                        `;
                        fileDiv.querySelector('button').onclick = () => {
                            const hidden = document.createElement('input');
                            hidden.type = 'hidden';
                            hidden.name = `deleted_attachments[${type}][]`;
                            hidden.value = file;
                            form.appendChild(hidden);
                            fileDiv.remove();
                            updateDeleteButtonVisibility(`${attachmentId}_list`, `${attachmentId}_deleteAll`);
                        };
                        list.appendChild(fileDiv);
                    });
                    updateDeleteButtonVisibility(`${attachmentId}_list`, `${attachmentId}_deleteAll`);

                    const fileInput = document.getElementById(attachmentId);
                    fileInput.addEventListener('change', () => {
                        handleFileSelect(fileInput, list);
                        updateDeleteButtonVisibility(`${attachmentId}_list`, `${attachmentId}_deleteAll`);
                    });
                }
            } else {
                if (map && marker) {
                    const defaultLatLng = new google.maps.LatLng(40.7128, -74.0060);
                    updateLocation(defaultLatLng);
                    document.querySelector('#address').value = '';
                    document.querySelector('#siteAllowance').value = '';
                   
                    document.getElementById('placeID').value = '0';
                }
            }
            jobModal.show();
        }

        async function handleJobFormSubmit(event) {
            event.preventDefault();
            const form = event.target;
            const jobID = form.querySelector('#jobID').value;

            // Enforce: all fields required
            const { blockSubmit } = validateAndColorFields();
            if (blockSubmit) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Please complete the form',
                    html: 'All required fields must be filled and valid before submitting.',
                });
                return;
            }

            const formData = new FormData(form);
            formData.append('action', jobID ? 'edit' : 'add');

            Swal.fire({ title: 'Saving...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            const result = await fetch('../../operations/job_operations.php', {
                method: 'POST',
                body: formData
            }).then(res => res.json());

            if (result?.success) {
                Swal.fire('Success!', jobID ? 'Job updated' : 'Job added', 'success');
                jobModal.hide();
                await loadInitialData();
            } else {
                Swal.fire('Error!', result?.error || 'Failed to save job', 'error');
            }
        }

        function editJob(event, jobID) {
            event.preventDefault();
            event.stopPropagation();
            openJobModal(jobID);
        }

        // Delete function preserved
        async function deleteJobConfirm(event, jobID, title) {
            event.preventDefault();
            event.stopPropagation();
            const { isConfirmed } = await Swal.fire({
                title: 'Delete Job?',
                text: `Are you sure you want to delete "${title}"? This will remove assignments and attachments.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete',
                confirmButtonColor: '#d33'
            });
            if (!isConfirmed) return;

            Swal.fire({ title: 'Deleting...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            const result = await fetchApi('../../operations/job_operations.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete', jobID })
            });

            if (result?.success) {
                Swal.fire('Deleted!', 'Job has been deleted.', 'success');
                await loadInitialData();
            } else {
                Swal.fire('Error!', result?.error || 'Failed to delete job', 'error');
            }
        }

        async function markProjectAsCompleted() {
            Swal.fire({
                title: 'Mark Project as Completed?',
                text: "This action cannot be undone. Are you sure?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, Mark as Completed!'
            }).then(async (dialogResult) => {
                if (dialogResult.isConfirmed) {
                    const payload = { action: 'updateStatus', projectID: state.projectID, status: 'Completed' };
                    Swal.fire({ title: 'Updating...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
                    const result = await fetchApi('../../operations/project_operations.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload)
                    });
                    if (result?.success) {
                        state.projectStatus = 'Completed';
                        updateProjectStatusUI();
                        Swal.fire('Success!', 'Project marked as completed!', 'success').then(() => {
                            window.location.href = 'projects.php';
                        });
                    } else {
                        Swal.fire('Error!', result?.error || 'Failed to mark project as completed.', 'error');
                    }
                }
            });
        }

        function updateLocation(location) {
            const lat = location.lat();
            const lng = location.lng();
            document.getElementById('latitude').value = typeof lat === 'function' ? lat().toFixed(6) : Number(lat).toFixed(6);
            document.getElementById('longitude').value = typeof lng === 'function' ? lng().toFixed(6) : Number(lng).toFixed(6);
            if (marker) marker.setPosition(location);
            if (map) { map.panTo(location); map.setZoom(12); }
            if (formSubmittedOnce) colorSingleField(document.getElementById('address'));
        }

        function renderPagination() {
            const wrapper = document.getElementById('pagination-wrapper');
            const totalEntries = state.filteredJobs.length;
            const totalPages = Math.ceil(totalEntries / state.entriesPerPage);
            wrapper.innerHTML = '';
            const paginationInfoElement = document.getElementById('pagination-info').parentElement;
            paginationInfoElement.style.display = 'flex';

            if (totalPages > 1) {
                const createPageItem = (page, text = page, isActive = false, isDisabled = false) => {
                    const li = document.createElement('li');
                    li.className = `page-item ${isActive ? 'active' : ''} ${isDisabled ? 'disabled' : ''}`;
                    const a = document.createElement('a');
                    a.className = 'page-link';
                    a.href = '#';
                    a.innerHTML = text;
                    a.addEventListener('click', (e) => {
                        e.preventDefault();
                        if (!isDisabled) { state.currentPage = page; renderTable(); }
                    });
                    li.appendChild(a);
                    return li;
                };

                wrapper.appendChild(createPageItem(state.currentPage - 1, 'prev', false, state.currentPage === 1));
                for (let i = 1; i <= totalPages; i++) wrapper.appendChild(createPageItem(i, i, i === state.currentPage));
                wrapper.appendChild(createPageItem(state.currentPage + 1, 'next', false, state.currentPage === totalPages));
            }

            const startEntry = Math.min((state.currentPage - 1) * state.entriesPerPage + 1, totalEntries);
            const endEntry = Math.min(startEntry + state.entriesPerPage - 1, totalEntries);
            const info = document.getElementById('pagination-info').querySelectorAll('span');
            info[0].textContent = totalEntries > 0 ? startEntry : 0;
            info[1].textContent = endEntry;
            info[2].textContent = totalEntries;
        }

        function updateSortIcons() {
            document.querySelectorAll('#jobsTable th.sortable').forEach(th => {
                const icon = th.querySelector('.sort-icon');
                if (th.dataset.sort === state.currentSort.column) {
                    icon.innerHTML = state.currentSort.direction === 'asc' ? '▲' : '▼';
                } else {
                    icon.innerHTML = '';
                }
            });
        }
    </script>

<?php include_once('../components/footer.php'); ?>