<?php
include_once('header.php');
?>
<div class="page-wrapper">
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <h2 class="page-title">My Timesheet</h2>
                </div>
            </div>
        </div>
    </div>
    <div class="page-body">
        <div class="container-xl">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <button id="prevWeekBtn" class="btn btn-outline-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-left" viewBox="0 0 16 16">
                        <path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5a.5.5 0 0 0 .5-.5z"/>
                    </svg>
                    Previous Week
                </button>
                <input type="date" id="weekSelector" class="form-control w-auto text-center mx-2" hidden>
                <button id="nextWeekBtn" class="btn btn-outline-primary" disabled>
                    Current Week
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-right" viewBox="0 0 16 16">
                        <path fill-rule="evenodd" d="M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8z"/>
                    </svg>
                </button>
            </div>
            <div id="timesheets-container">
                <p class="text-center text-muted py-4">Loading your weekly timesheet...</p>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="rejectionReasonModal" tabindex="-1" aria-labelledby="rejectionReasonModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="rejectionReasonModalLabel">Rejection Reason</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p id="rejectionReasonText"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<div class="modal modal-blur fade" id="attachmentPreviewModal" tabindex="-1" aria-labelledby="attachmentPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="attachmentPreviewModalLabel">Attachment Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="attachmentPreviewContent" class="w-100"></div>
            </div>
        </div>
    </div>
</div>
<?php include_once('../components/footer.php'); ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
    .muted-column {
        background-color: #e9ecef;
        color: #6c757d;
        opacity: 0.6;
        pointer-events: none;
    }
    .muted-column input {
        background-color: #e9ecef;
        color: #6c757d;
    }
    .disabled-field {
        background-color: #e9ecef;
        color: #6c757d;
        opacity: 0.6;
        pointer-events: none;
    }
    .disabled-field input,
    .disabled-field button {
        background-color: #e9ecef;
        color: #6c757d;
        border-color: #ced4da;
        cursor: not-allowed;
    }
    .future-assigned {
        background-color: #fff3cd;
        color: #856404;
    }
    .future-assigned-badge {
        background-color: #fff3cd;
        color: #856404;
        padding: 2px 6px;
        margin: 2px;
        border-radius: 3px;
        display: inline-block;
    }
    .hidden {
        display: none;
    }
    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem;
    }
    .job-title-cell {
        font-weight: bold;
        color: #206bc4;
        max-width: 150px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .table thead th,
    .table tbody td {
        white-space: nowrap;
        vertical-align: middle;
        padding: 0.5rem;
        font-size: 0.85rem;
    }
    .table-responsive {
        overflow-x: auto;
    }
    .dual-scroll-wrapper {
        position: relative;
    }
    .dual-scrollbar {
        overflow-x: auto;
        overflow-y: hidden;
        height: 14px;
        margin-bottom: 0.5rem;
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 4px;
    }
    .dual-scrollbar::-webkit-scrollbar {
        height: 10px;
    }
    .dual-scrollbar::-webkit-scrollbar-thumb {
        background: #adb5bd;
        border-radius: 5px;
    }
    .dual-scrollbar::-webkit-scrollbar-track {
        background: #f1f3f5;
    }
    .dual-scrollbar-content {
        height: 1px;
    }
    .dual-scroll-main {
        overflow-x: auto;
    }
    .table-hover tbody tr:hover {
        background-color: #f5f5f5;
        cursor: pointer;
    }
    .rejection-icon {
        cursor: pointer;
        transition: transform 0.2s;
    }
    .rejection-icon:hover {
        transform: scale(1.2);
    }
    .rejection-badge {
        cursor: pointer;
        background-color: #dc3545;
        color: white;
        padding: 2px 8px;
        border-radius: 12px;
        font-size: 0.75rem;
        transition: background-color 0.2s;
    }
    .rejection-badge:hover {
        background-color: #c82333;
    }
    .modal-content {
        border-radius: 8px;
    }
    .modal-header {
        background-color: #f8d7da;
        color: #721c24;
    }
    .modal-body p {
        margin: 0;
        font-size: 1rem;
        line-height: 1.5;
    }
    .attachment-wrapper {
        max-width: 220px;
        font-size: 0.75rem;
    }
    .attachment-preview-surface {
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .attachment-preview-media {
        width: 90px;
        height: 90px;
        object-fit: cover;
        border-radius: 0.25rem;
        border: 1px solid #dee2e6;
        background-color: #f8f9fa;
        cursor: pointer;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
    }
    .attachment-open-modal {
        align-self: flex-start;
    }
    .attachment-preview-placeholder {
        width: 90px;
        height: 90px;
        border: 1px dashed #ced4da;
        border-radius: 0.25rem;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 0.25rem;
        background-color: #fff;
        color: #6c757d;
    }
    .attachment-wrapper .attachment-status {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .attachment-thumb {
        width: 52px;
        height: 52px;
        object-fit: cover;
        border: 1px solid #dee2e6;
        border-radius: 6px;
        background: #f8f9fa;
    }
    .attachment-thumb-placeholder {
        width: 52px;
        height: 52px;
        border: 1px solid #dee2e6;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        color: #6c757d;
        background: #f8f9fa;
    }
    .existing-attachment {
        border: 1px solid #dee2e6;
        border-radius: 6px;
        padding: 6px 8px;
        background: #fff;
    }
    .timesheet-day-header {
        min-width: 160px;
    }
    .self-assign-controls {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.35rem;
    }
    .self-assign-add-btn {
        border: none;
        background: none;
        color: red;
        padding: 0;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .self-assign-add-btn:disabled {
        color: #adb5bd;
        cursor: not-allowed;
    }
    .self-assign-slot {
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        min-width: 160px;
    }
    .self-assign-slot small {
        font-size: 0.75rem;
    }
    #attachmentPreviewContent {
        min-height: 70vh;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    #attachmentPreviewContent iframe {
        width: 100%;
        min-height: 70vh;
        border: none;
        border-radius: 0.5rem;
    }
    :root {
        --ts-header-row1: 52px;
        --ts-header-row2: 52px;
        --ts-header-row3: 46px;
    }
    @media (max-width: 768px) {
        #unifiedTimesheetTable thead th {
            position: sticky;
            z-index: 6;
            background-clip: padding-box;
            background: #fff;
        }
        #unifiedTimesheetTable thead tr:nth-child(1) th {
            top: 0;
        }
        #unifiedTimesheetTable thead tr:nth-child(2) th {
            top: var(--ts-header-row1);
        }
        #unifiedTimesheetTable thead tr:nth-child(3) th {
            top: calc(var(--ts-header-row1) + var(--ts-header-row2));
        }
    }
</style>
<script>
    let unifiedTimesheet = null;
    const userRole = '<?php echo $_SESSION['user_role'] ?? ''; ?>';
    const isSubcontractor = userRole === 'Subcontractor';
    const isSubEmployee = userRole === 'SubEmployee';
    const isSubRole = isSubcontractor || isSubEmployee;
    const isLabourHire = userRole === 'LabourEmployee';
    const usesShiftHoursOnly = isSubcontractor || isSubEmployee || isLabourHire;
    let weeklyHoursChartInstance = null;
    let weeklyCurrencyChartInstance = null;
    let isTimesheetSaved = false;
    const AUTOSAVE_DEBOUNCE_MS = 1500;
    let autoSaveTimer = null;
    let isAutoSaving = false;
    let pendingAutoSave = false;
    let lastAutosaveError = '';
    const currentUserID = <?php echo json_encode($_SESSION['user_id'] ?? 0); ?>;
    const selfAssignPlaceholdersByDate = {};
    let availableJobs = [];
    let isLoadingJobs = false;
    let jobsLoadFailed = false;
    let jobsLoadPromise = null;
    const selfAssignSelectInstances = new Map();
    function parseAttachmentPaths(rawValue) {
        if (!rawValue) return [];
        if (Array.isArray(rawValue)) return rawValue.filter(Boolean);
        if (typeof rawValue === 'string') {
            const trimmed = rawValue.trim();
            if (!trimmed) return [];
            try {
                const decoded = JSON.parse(trimmed);
                if (Array.isArray(decoded)) {
                    return decoded.filter(Boolean);
                }
            } catch (e) {
                // treat as single path
            }
            return [trimmed];
        }
        return [];
    }
    // --- START OF CORRECTED DATE/WEEK LOGIC ---
    // Define the week: Saturday is the start (Day 0) and Friday is the end (Day 6).
    /**
     * Converts a YYYY-MM-DD string into a Date object, handling common JS quirks.
     * @param {string} dateString - Date in 'YYYY-MM-DD' format.
     * @returns {Date} Localized Date object.
     */
    function getDateFromIso(dateString) {
        // Create date object as local date (not UTC) to match date picker behavior
        return new Date(dateString + 'T00:00:00');
    }
    /**
     * Formats a Date object into YYYY-MM-DD string.
     * @param {Date} dateObj
     * @returns {string} YYYY-MM-DD string.
     */
    function formatISODate(dateObj) {
        if (!dateObj || isNaN(dateObj.getTime())) return '';
        const year = dateObj.getFullYear();
        const month = String(dateObj.getMonth() + 1).padStart(2, '0');
        const day = String(dateObj.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }
    function escapeHtml(value) {
        if (typeof value !== 'string') return '';
        return value
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
    async function loadAvailableJobs() {
        if (jobsLoadPromise) {
            return jobsLoadPromise;
        }
        jobsLoadFailed = false;
        isLoadingJobs = true;
        jobsLoadPromise = fetch('../../operations/job_operations.php?action=getPendingInProgressJobs')
            .then(response => {
                if (!response.ok) {
                    throw new Error('Failed to fetch job list.');
                }
                return response.json();
            })
            .then(data => {
                if (!data.success || !Array.isArray(data.jobs)) {
                    throw new Error(data.message || 'Unable to load job list.');
                }
                availableJobs = data.jobs
                    .slice()
                    .sort((jobA, jobB) => {
                        const titleA = (jobA.title || '').toLowerCase();
                        const titleB = (jobB.title || '').toLowerCase();
                        if (titleA === titleB) {
                            const projectA = (jobA.project_name || '').toLowerCase();
                            const projectB = (jobB.project_name || '').toLowerCase();
                            return projectA.localeCompare(projectB);
                        }
                        return titleA.localeCompare(titleB);
                    });
                jobsLoadFailed = false;
            })
            .catch(error => {
                console.error('Job list loading failed:', error);
                availableJobs = [];
                jobsLoadFailed = true;
            })
            .finally(() => {
                isLoadingJobs = false;
            });
        return jobsLoadPromise;
    }
    async function ensureJobsLoaded() {
        if (availableJobs.length > 0 && !jobsLoadFailed) {
            return true;
        }
        await loadAvailableJobs();
        const isLoaded = availableJobs.length > 0 && !jobsLoadFailed;
        if (!isLoaded) {
            jobsLoadPromise = null;
        }
        return isLoaded;
    }
    function clearSelfAssignPlaceholders() {
        Object.keys(selfAssignPlaceholdersByDate).forEach(key => delete selfAssignPlaceholdersByDate[key]);
    }
    function createSelfAssignPlaceholder(date) {
        return {
            id: `self-${date}-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
            date,
            selectedJobId: '',
            searchQuery: ''
        };
    }
    function addSelfAssignSlot(date) {
        if (!unifiedTimesheet) {
            Swal.fire({
                icon: 'info',
                title: 'Timesheet not loaded',
                text: 'Please wait for the timesheet to finish loading before adding a job slot.'
            });
            return;
        }
        ensureJobsLoaded().then(isLoaded => {
            if (!isLoaded) {
                Swal.fire({
                    icon: 'error',
                    title: 'Unable to load jobs',
                    text: 'Job list could not be loaded. Please try again later.'
                });
                return;
            }
            if (!selfAssignPlaceholdersByDate[date]) {
                selfAssignPlaceholdersByDate[date] = [];
            }
            selfAssignPlaceholdersByDate[date].push(createSelfAssignPlaceholder(date));
            renderUnifiedTimesheet();
        });
    }
    function removeSelfAssignPlaceholder(date, placeholderId) {
        if (!selfAssignPlaceholdersByDate[date]) return;
        selfAssignPlaceholdersByDate[date] = selfAssignPlaceholdersByDate[date].filter(item => item.id !== placeholderId);
        if (selfAssignPlaceholdersByDate[date].length === 0) {
            delete selfAssignPlaceholdersByDate[date];
        }
        renderUnifiedTimesheet();
    }
    function getSelfAssignPlaceholder(date, placeholderId) {
        if (!selfAssignPlaceholdersByDate[date]) return null;
        return selfAssignPlaceholdersByDate[date].find(item => item.id === placeholderId) || null;
    }
    function jobMatchesSearch(job, normalizedQuery) {
        if (!normalizedQuery) return true;
        const fields = [
            job.title,
            job.project_name,
            job.client_name,
            job.job_reference
        ];
        return fields.some(field => (field || '').toString().toLowerCase().includes(normalizedQuery));
    }
    function buildJobOptionsHtml(date, selectedJobId = '', searchQuery = '') {
        if (jobsLoadFailed) {
            return '<option value="">Unable to load jobs</option>';
        }
        if (isLoadingJobs && availableJobs.length === 0) {
            return '<option value="">Loading jobs...</option>';
        }
        const baseOptions = ['<option value="">Select a job...</option>'];
        const normalizedSearch = (searchQuery || '').trim().toLowerCase();
        const assignedJobIds = new Set(
            (unifiedTimesheet?.items || [])
                .filter(item => item.work_date === date && item.jobID !== null)
                .map(item => String(item.jobID))
        );
        let hasJobOptions = false;
        availableJobs.forEach(job => {
            const value = String(job.jobID);
            const isSelectedJob = selectedJobId && selectedJobId === value;
            if (assignedJobIds.has(value) && !isSelectedJob) {
                return;
            }
            const matchesSearch = normalizedSearch ? jobMatchesSearch(job, normalizedSearch) : true;
            if (!matchesSearch && !isSelectedJob) {
                return;
            }
            const labelParts = [escapeHtml(job.title || 'Untitled Job')];
            if (job.project_name) {
                labelParts.push(`(${escapeHtml(job.project_name)})`);
            }
            const optionLabel = labelParts.join(' ');
            const selectedAttr = selectedJobId && selectedJobId === value ? ' selected' : '';
            baseOptions.push(`<option value="${value}"${selectedAttr}>${optionLabel}</option>`);
            hasJobOptions = true;
        });
        if (!hasJobOptions) {
            return normalizedSearch
                ? '<option value="">No matching jobs found</option>'
                : '<option value="">No jobs available to self-assign</option>';
        }
        return baseOptions.join('');
    }
    function destroySelfAssignSelects() {
        if (!selfAssignSelectInstances.size) return;
        selfAssignSelectInstances.forEach(instance => {
            try {
                instance.destroy();
            } catch (error) {
                console.error('Failed to destroy TomSelect instance:', error);
            }
        });
        selfAssignSelectInstances.clear();
    }
    function enhanceSelfAssignSelects() {
        if (typeof TomSelect === 'undefined') {
            return;
        }
        destroySelfAssignSelects();
        document.querySelectorAll('.self-assign-job-select').forEach(select => {
            const instance = new TomSelect(select, {
                maxItems: 1,
                allowEmptyOption: true,
                placeholder: 'Select a job',
                dropdownParent: 'body'
            });
            const forceDropdownBelow = () => {
                const control = instance.control;
                const dropdown = instance.dropdown;
                if (!control || !dropdown) return;
                const rect = control.getBoundingClientRect();
                const top = window.scrollY + rect.bottom;
                const left = window.scrollX + rect.left;
                dropdown.style.top = `${top}px`;
                dropdown.style.left = `${left}px`;
                dropdown.style.bottom = 'auto';
                dropdown.style.width = `${rect.width}px`;
            };
            instance.positionDropdown = forceDropdownBelow;
            selfAssignSelectInstances.set(select, instance);
            if (select.hasAttribute('disabled')) {
                instance.disable();
            }
        });
    }
    function resetSelfAssignSelect(selectElement) {
        if (!selectElement) return;
        if (selectElement.tomselect) {
            selectElement.tomselect.clear(true);
        } else {
            selectElement.value = '';
        }
    }
    function findSelfAssignSelectElement(date, placeholderId) {
        return Array.from(document.querySelectorAll('.self-assign-job-select')).find(select =>
            select.getAttribute('data-date') === date && select.getAttribute('data-placeholder-id') === placeholderId
        ) || null;
    }
    function updateSelfAssignSelectOptions(date, placeholderId, searchQuery = '') {
        const placeholder = getSelfAssignPlaceholder(date, placeholderId);
        if (!placeholder) return;
        const selectElement = findSelfAssignSelectElement(date, placeholderId);
        if (!selectElement) return;
        if (selectElement.tomselect) {
            selectElement.tomselect.setTextboxValue(searchQuery);
            selectElement.tomselect.refreshOptions();
            if (searchQuery && !selectElement.tomselect.isOpen) {
                selectElement.tomselect.open();
            }
            return;
        }
        selectElement.innerHTML = buildJobOptionsHtml(date, placeholder.selectedJobId || '', searchQuery);
    }
    function getSelfAssignTomSelectInstance(date, placeholderId) {
        const selectElement = findSelfAssignSelectElement(date, placeholderId);
        if (!selectElement) return null;
        if (selectElement.tomselect) {
            return selectElement.tomselect;
        }
        return selfAssignSelectInstances.get(selectElement) || null;
    }
    async function assignSelfToJob({ date, jobId, placeholderId }) {
        const placeholder = getSelfAssignPlaceholder(date, placeholderId);
        const job = availableJobs.find(item => String(item.jobID) === String(jobId));
        if (!job) {
            if (placeholder) {
                placeholder.selectedJobId = '';
            }
            Swal.fire({
                icon: 'error',
                title: 'Job not found',
                text: 'Selected job could not be found. Please choose another job.'
            }).then(() => renderUnifiedTimesheet());
            return;
        }
        if (!currentUserID) {
            Swal.fire({
                icon: 'error',
                title: 'Unable to assign job',
                text: 'User session expired. Please log in again.'
            });
            return;
        }
        const alreadyAssigned = (unifiedTimesheet?.items || []).some(item =>
            item.work_date === date &&
            item.jobID !== null &&
            String(item.jobID) === String(jobId)
        );
        if (alreadyAssigned) {
            Swal.fire({
                icon: 'info',
                title: 'Already assigned',
                text: `You are already assigned to ${job.title} on ${formatDate(date)}.`
            }).then(() => {
                if (placeholder) {
                    placeholder.selectedJobId = '';
                }
                renderUnifiedTimesheet();
            });
            return;
        }
        Swal.fire({
            title: 'Assigning job...',
            text: `Adding ${job.title} to ${formatDate(date)}.`,
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });
        const payload = {
            jobIDs: [parseInt(jobId, 10)],
            users: [{
                userID: parseInt(currentUserID, 10),
                isSubEmployee: isSubRole,
                startTime: `${date} 07:00:00`,
                endTime: `${date} 15:00:00`,
                selfAssigned: true
            }]
        };
        try {
            const response = await fetch('../../operations/job_operations.php?action=assignUsers', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            if (!response.ok) {
                const errorBody = await response.json().catch(() => ({}));
                throw new Error(errorBody.error || 'Failed to assign job.');
            }
            const result = await response.json();
            if (!result.success) {
                throw new Error(result.error || 'Failed to assign job.');
            }
            Swal.fire({
                icon: 'success',
                title: 'Job assigned',
                text: `You have been assigned to ${job.title} on ${formatDate(date)}.`,
                confirmButtonText: 'OK'
            });
            removeSelfAssignPlaceholder(date, placeholderId);
            const targetWeek = unifiedTimesheet?.week_start_date || getWeekStart(date);
            loadTimesheets(targetWeek);
        } catch (error) {
            console.error('Self-assign failed:', error);
            Swal.fire({
                icon: 'error',
                title: 'Assignment failed',
                text: error.message || 'Could not assign the selected job.'
            });
            if (placeholder) {
                placeholder.selectedJobId = '';
            }
            renderUnifiedTimesheet();
        }
    }
    /**
     * Finds the start date of the week (Saturday) for any given date.
     * @param {string} dateString - Date within the desired week (YYYY-MM-DD).
     * @returns {string} The Saturday date of that week (YYYY-MM-DD).
     */
    function getWeekStart(dateString) {
        const d = getDateFromIso(dateString);
        const dayOfWeek = d.getDay(); // 0 (Sun) - 6 (Sat)
        // Days to subtract to get to Saturday (the start of our week):
        const daysToSubtract = (dayOfWeek + 1) % 7;
        d.setDate(d.getDate() - daysToSubtract);
        return formatISODate(d);
    }
    /**
     * Generates all 7 dates for the week starting on the calculated Saturday.
     * @param {string} dateString - Date within the desired week (YYYY-MM-DD).
     * @returns {string[]} An array of 7 dates [Sat, Sun, Mon, ..., Fri].
     */
    function getWeekDates(dateString) {
        const saturdayString = getWeekStart(dateString);
        const saturdayDate = getDateFromIso(saturdayString);
        const weekDates = [];
        for (let i = 0; i < 7; i++) {
            const nextDate = new Date(saturdayDate);
            nextDate.setDate(saturdayDate.getDate() + i);
            weekDates.push(formatISODate(nextDate));
        }
        return weekDates;
    }
    // --- END OF CORRECTED DATE/WEEK LOGIC ---
    function formatDate(inputDate) {
        let date;
        if (typeof inputDate === 'string') {
            date = getDateFromIso(inputDate);
        } else if (inputDate instanceof Date) {
            date = inputDate;
        } else {
            return 'N/A';
        }
        if (isNaN(date.getTime())) {
            return 'Invalid Date';
        }
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${day}/${month}/${year}`;
    }
    function groupItemsByDate(items) {
        const grouped = {};
        items.forEach(item => {
            if (!grouped[item.work_date]) {
                grouped[item.work_date] = [];
            }
            grouped[item.work_date].push(item);
        });
        return grouped;
    }
    /**
     * Checks if an unassigned timesheet row contains meaningful data.
     * Used to decide whether to keep the placeholder row once a job is assigned.
     * @param {Object} item
     * @returns {boolean}
     */
    function hasMeaningfulUnassignedData(item) {
        if (!item || item.jobID !== null) {
            return false;
        }
        const numericFields = [
            'regular_hours',
            'overtime_1_5_hours',
            'overtime_2_0_hours',
            'travel_time_hours',
            'shift_allowance_30_hours',
            'shift_allowance_100_hours',
            'site_allowance_1',
            'site_allowance_2',
            'daily_travel_allowance',
            'meal_allowance',
            'travel_kilometers',
            'parking_cost',
            'other_reimbursable_expenses',
            'roster_dayoff',
            'annual_leave',
            'sick_leave',
            'school',
            'public_holiday',
            'job_site_allowance'
        ];
        const hasNumericValue = numericFields.some(field => parseFloat(item[field] || 0) > 0);
        const hasAttachments = Boolean(item.parking_receipt_path || item.other_expense_receipt_path);
        const hasNote = Boolean(item.job_note && item.job_note.trim() !== '');
        return hasNumericValue || hasAttachments || hasNote;
    }
    function formatTime(dateTimeStr) {
        if (!dateTimeStr) return '';
        const date = new Date(dateTimeStr);
        if (isNaN(date.getTime())) return '';
        let hours = date.getHours();
        const minutes = date.getMinutes();
        const ampm = hours >= 12 ? 'PM' : 'AM';
        hours = hours % 12;
        hours = hours ? hours : 12;
        const minutesStr = minutes < 10 ? '0' + minutes : minutes;
        return hours + ':' + minutesStr + ' ' + ampm;
    }
    function showRejectionReason(reason) {
        const modalText = document.getElementById('rejectionReasonText');
        modalText.textContent = reason || 'No reason provided.';
        const modal = new bootstrap.Modal(document.getElementById('rejectionReasonModal'), {
            keyboard: true
        });
        modal.show();
    }
    function setStickyHeaderHeights(tableEl) {
        if (!tableEl) return;
        const rows = tableEl.querySelectorAll('thead tr');
        if (!rows.length) return;
        const heights = Array.from(rows).map(row => Math.ceil(row.getBoundingClientRect().height));
        tableEl.style.setProperty('--ts-header-row1', `${heights[0] || 48}px`);
        tableEl.style.setProperty('--ts-header-row2', `${heights[1] || 48}px`);
        tableEl.style.setProperty('--ts-header-row3', `${heights[2] || 44}px`);
    }
    let stickyHeaderResizeBound = false;
    function enableStickyHeaders(tableEl) {
        if (!tableEl) return;
        requestAnimationFrame(() => setStickyHeaderHeights(tableEl));
        setTimeout(() => setStickyHeaderHeights(tableEl), 60);
        if (stickyHeaderResizeBound) return;
        stickyHeaderResizeBound = true;
        window.addEventListener('resize', () => {
            const currentTable = document.getElementById('unifiedTimesheetTable');
            if (!currentTable) return;
            setStickyHeaderHeights(currentTable);
        });
    }
    function initDualScrollbar(wrapper) {
        const el = typeof wrapper === 'string' ? document.querySelector(wrapper) : wrapper;
        if (!el) return;
        const topBar = el.querySelector('.dual-scrollbar');
        const bottomBar = el.querySelector('.dual-scroll-main');
        const filler = el.querySelector('.dual-scrollbar-content');
        const table = bottomBar ? bottomBar.querySelector('table') : null;
        if (!topBar || !bottomBar || !filler || !table) return;
        const syncWidth = () => {
            filler.style.width = `${table.scrollWidth}px`;
            topBar.scrollLeft = bottomBar.scrollLeft;
        };
        const onTopScroll = () => {
            if (bottomBar.scrollLeft !== topBar.scrollLeft) bottomBar.scrollLeft = topBar.scrollLeft;
        };
        const onBottomScroll = () => {
            if (topBar.scrollLeft !== bottomBar.scrollLeft) topBar.scrollLeft = bottomBar.scrollLeft;
        };
        topBar.addEventListener('scroll', onTopScroll);
        bottomBar.addEventListener('scroll', onBottomScroll);
        if (typeof ResizeObserver !== 'undefined') {
            const ro = new ResizeObserver(syncWidth);
            ro.observe(table);
            ro.observe(bottomBar);
        } else {
            window.addEventListener('resize', syncWidth);
        }
        requestAnimationFrame(syncWidth);
    }
    function renderUnifiedTimesheet() {
        const container = document.getElementById('timesheets-container');
        container.innerHTML = '';
        destroySelfAssignSelects();
        const rolesWithLeaves = ['DirectEmployee', 'LabourEmployee', 'Admin'];
        // Defensive check and initialization
        if (!unifiedTimesheet || !unifiedTimesheet.items || unifiedTimesheet.items.length === 0) {
            const initialDate = formatISODate(new Date());
            const initialWeekStart = getWeekStart(initialDate);
            if (rolesWithLeaves.includes(userRole)) {
                unifiedTimesheet = {
                    userID: '<?php echo $_SESSION['user_id'] ?? 0; ?>',
                    first_name: '<?php echo $_SESSION['first_name'] ?? ''; ?>',
                    last_name: '<?php echo $_SESSION['last_name'] ?? ''; ?>',
                    week_start_date: initialWeekStart,
                    status: 'Draft',
                    isSubmitted: false,
                    rejection_reason: null,
                    items: getWeekDates(initialWeekStart).map(date => ({
                        work_date: date,
                        jobID: null,
                        job_name: 'Unassigned',
                        status: 'N/A',
                        regular_hours: 0,
                        overtime_1_5_hours: 0,
                        overtime_2_0_hours: 0,
                        travel_time_hours: 0,
                        shift_allowance_30_hours: 0,
                        shift_allowance_100_hours: 0,
                        site_allowance_1: 0,
                        site_allowance_2: 0,
                        daily_travel_allowance: 0,
                        meal_allowance: 0,
                        travel_kilometers: 0,
                        parking_cost: 0,
                        other_reimbursable_expenses: 0,
                        parking_receipt_path: null,
                        other_expense_receipt_path: null,
                        job_site_allowance: 0,
                        job_note: '',
                        roster_dayoff: 0,
                        annual_leave: 0,
                        sick_leave: 0,
                        school: 0,
                        public_holiday: 0,
                        startTime: null,
                        endTime: null,
                        rejection_reason: null
                    }))
                };
            } else {
                container.innerHTML = '<p class="text-center text-muted py-4">No timesheet data available for your assignments for the current or last week.</p>';
                return;
            }
        } else {
            // Re-evaluate submission status
            let allItemsNotSubmitted = unifiedTimesheet.items.every(item =>
                item.status === 'N/A' || item.status === 'Draft' || item.status === 'Rejected'
            );
            if (allItemsNotSubmitted) {
                unifiedTimesheet.status = 'Draft';
                unifiedTimesheet.isSubmitted = false;
            }
        }
        const groupedItems = groupItemsByDate(unifiedTimesheet.items);
        // Use 7 dates from week_start_date
        const weekDates = getWeekDates(unifiedTimesheet.week_start_date);
        const finalGroupedItems = {};
        weekDates.forEach(date => {
            let baseItems = groupedItems[date] ? groupedItems[date].map(item => ({ ...item })) : [];
            const hasAssignedJobs = baseItems.some(item => item.jobID !== null && item.isSelfAssignPlaceholder !== true);
            if (hasAssignedJobs) {
                baseItems = baseItems.filter(item => item.jobID !== null || hasMeaningfulUnassignedData(item));
            }
            if (baseItems.length === 0) {
                baseItems.push({
                    work_date: date,
                    jobID: null,
                    job_name: 'Unassigned',
                    status: 'N/A',
                    regular_hours: 0,
                    overtime_1_5_hours: 0,
                    overtime_2_0_hours: 0,
                    travel_time_hours: 0,
                    shift_allowance_30_hours: 0,
                    shift_allowance_100_hours: 0,
                    site_allowance_1: 0,
                    site_allowance_2: 0,
                    daily_travel_allowance: 0,
                    meal_allowance: 0,
                    travel_kilometers: 0,
                    parking_cost: 0,
                    other_reimbursable_expenses: 0,
                    parking_receipt_path: null,
                    other_expense_receipt_path: null,
                    job_site_allowance: 0,
                    job_note: '',
                    roster_dayoff: 0,
                    annual_leave: 0,
                    sick_leave: 0,
                    school: 0,
                    public_holiday: 0,
                    startTime: null,
                    endTime: null,
                    rejection_reason: null
                });
            }
            const placeholders = (selfAssignPlaceholdersByDate[date] || []).map(placeholder => ({
                work_date: date,
                jobID: placeholder.id,
                job_name: 'Self Assign',
                status: 'NeedsAssignment',
                regular_hours: 0,
                overtime_1_5_hours: 0,
                overtime_2_0_hours: 0,
                travel_time_hours: 0,
                shift_allowance_30_hours: 0,
                shift_allowance_100_hours: 0,
                site_allowance_1: 0,
                site_allowance_2: 0,
                daily_travel_allowance: 0,
                meal_allowance: 0,
                travel_kilometers: 0,
                parking_cost: 0,
                other_reimbursable_expenses: 0,
                parking_receipt_path: null,
                other_expense_receipt_path: null,
                job_site_allowance: 0,
                job_note: '',
                roster_dayoff: 0,
                annual_leave: 0,
                sick_leave: 0,
                school: 0,
                public_holiday: 0,
                startTime: null,
                endTime: null,
                rejection_reason: null,
                isSelfAssignPlaceholder: true,
                placeholderId: placeholder.id,
                selectedJobId: placeholder.selectedJobId || ''
            }));
            finalGroupedItems[date] = [...baseItems, ...placeholders];
        });
        const futureAssignedDates = unifiedTimesheet.items
            .filter(item => item.jobID && getDateFromIso(item.work_date) > getDateFromIso(weekDates[weekDates.length - 1]))
            .map(item => item.work_date)
            .sort((a, b) => getDateFromIso(a) - getDateFromIso(b));
        const weekStartDate = unifiedTimesheet.week_start_date;
        const isOverallSubmitted = unifiedTimesheet.isSubmitted;
        const canAddSelfAssign = !isOverallSubmitted && !['Approved', 'ProcessedForPayroll', 'ProcessedForPO'].includes(unifiedTimesheet.status);
        const orderedDates = weekDates.slice();
        const card = document.createElement('div');
        card.className = "card mb-3";
        card.innerHTML = `
        <div class="card-header">
            <h3 class="card-title">Timesheet for Week Starting: ${formatDate(getDateFromIso(weekStartDate))}</h3>
            <div class="d-flex align-items-center">
                <span class="badge bg-info-lt me-3">Overall Status: ${unifiedTimesheet.status}</span>
                <span id="autosaveStatus" class="small text-muted ms-3" aria-live="polite"></span>
                <button class="btn btn-primary ms-3 ${isOverallSubmitted ? 'hidden' : ''}"
                        id="submitAllTimesheetsButton"
                        onclick="submitAllTimesheets()"
                        ${isOverallSubmitted || !isTimesheetSaved ? 'disabled' : ''}
                        ${!isTimesheetSaved ? 'title="Autosave in progress..."' : ''}>
                    Submit All for Week
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="mb-3 d-flex justify-content-between align-items-center">
                <h4 class="d-flex align-items-center">
                    Employee: ${unifiedTimesheet.first_name || 'Unknown'} ${unifiedTimesheet.last_name || 'Employee'}
                    ${unifiedTimesheet.status === 'Rejected' && unifiedTimesheet.rejection_reason ? `
                    <span class="rejection-icon ms-2"
                          role="button"
                          tabindex="0"
                          aria-label="View rejection reason"
                          onclick="showRejectionReason('${unifiedTimesheet.rejection_reason.replace(/'/g, "\\'")}')">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="#dc3545" class="bi bi-exclamation-triangle" viewBox="0 0 16 16">
                            <path d="M7.938 2.016a.14.14 0 0 1 .125.09l6.857 12.01A.15.15 0 0 1 14.803 14H1.197a.15.15 0 0 1-.132-.126L7.938 2.016zm.062 1.956L2.135 13.5h11.73L7.938 3.972zm-.5 6.528a.75.75 0 1 1 1 0 .75.75 0 0 1-1 0zm.5 2.25a.5.5 0 1 1 0 1 .5.5 0 0 1 0-1z"/>
                        </svg>
                    </span>` : ''}
                </h4>
                ${futureAssignedDates.length > 0 ? `
                <div>
                    <strong>Upcoming Work Days:</strong>
                    ${futureAssignedDates.map(date => `<span class="future-assigned-badge">${formatDate(getDateFromIso(date))}</span>`).join('')}
                </div>` : ''}
            </div>
            <div class="dual-scroll-wrapper" id="unifiedTimesheetScroll">
                <div class="dual-scrollbar" aria-label="Horizontal scroll (top)">
                    <div class="dual-scrollbar-content"></div>
                </div>
                <div class="table-responsive dual-scroll-main">
                <table class="table table-bordered text-nowrap table-hover" id="unifiedTimesheetTable">
                    <thead>
                        <tr class="bg-primary text-white">
                            <th rowspan="2">Category</th>
                            ${orderedDates.map(date => {
            const items = finalGroupedItems[date] || [];
            const colCount = Math.max(items.length, 1);
            const dateObj = getDateFromIso(date);
            const dayName = dateObj.toLocaleString('en-US', { weekday: 'long' });
            const addBtn = `<button type="button"
                                             class="self-assign-add-btn"
                                             data-action="add-job-slot"
                                             data-date="${date}"
                                             title="Add job slot"
                                             ${canAddSelfAssign ? '' : 'disabled'}>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                        <path d="M8 1a.75.75 0 0 1 .75.75V7h5.25a.75.75 0 0 1 0 1.5H8.75v5.25a.75.75 0 0 1-1.5 0V8.5H2a.75.75 0 0 1 0-1.5h5.25V1.75A.75.75 0 0 1 8 1z"/>
                                    </svg>
                                </button>`;
            return `<th colspan="${colCount}" class="timesheet-day-header">
                                    <div class="self-assign-controls">
                                        <span>${dayName}<br>${formatDate(dateObj)}</span>
                                        ${addBtn}
                                    </div>
                                </th>`;
        }).join('')}
                        </tr>
                        <tr class="bg-dark text-white">
                            ${orderedDates.map(date => {
            const items = finalGroupedItems[date] || [];
            if (items.length === 0) {
                return `<td class="job-title-cell text-muted">No assignments</td>`;
            }
            return items.map(item => {
                if (item.isSelfAssignPlaceholder) {
                    const placeholder = getSelfAssignPlaceholder(date, item.placeholderId);
                    const selectedJobId = placeholder ? placeholder.selectedJobId : item.selectedJobId || '';
                    const searchQuery = placeholder ? placeholder.searchQuery || '' : '';
                    const shouldFilterAtRender = typeof TomSelect === 'undefined';
                    const optionsHtml = buildJobOptionsHtml(date, selectedJobId, shouldFilterAtRender ? searchQuery : '');
                    const selectDisabledAttr = jobsLoadFailed ? 'disabled' : '';
                    const searchDisabledAttr = (jobsLoadFailed || (isLoadingJobs && availableJobs.length === 0)) ? 'disabled' : '';
                    const helperMessage = jobsLoadFailed
                        ? '<small class="text-danger">Job list unavailable.</small>'
                        : (availableJobs.length === 0 && !isLoadingJobs ? '<small class="text-muted">No jobs available.</small>' : '');
                    const loadingMessage = (!jobsLoadFailed && isLoadingJobs && availableJobs.length === 0)
                        ? '<small class="text-muted">Loading jobs...</small>'
                        : '';
                    return `<td class="job-title-cell">
                                        <div class="self-assign-slot">
                                            <div class="self-assign-controls">
                                                <span class="badge bg-yellow-lt text-yellow">Self assign</span>
                                                <button type="button"
                                                        class="btn-close btn-sm"
                                                        aria-label="Remove job slot"
                                                        data-action="remove-job-slot"
                                                        data-date="${date}"
                                                        data-placeholder-id="${item.placeholderId}"></button>
                                            </div>
                                            <input type="text"
                                                   class="form-control form-control-sm self-assign-search"
                                                   placeholder="Search jobs..."
                                                   value="${escapeHtml(searchQuery)}"
                                                   data-date="${date}"
                                                   data-placeholder-id="${item.placeholderId}"
                                                   ${searchDisabledAttr}>
                                            <select class="form-select form-select-sm self-assign-job-select"
                                                    data-date="${date}"
                                                    data-placeholder-id="${item.placeholderId}"
                                                    ${selectDisabledAttr}>
                                                ${optionsHtml}
                                            </select>
                                            ${helperMessage || loadingMessage}
                                        </div>
                                    </td>`;
                }
                const jobTitle = escapeHtml(item.job_name === 'Unassigned' ? 'Unassigned' : item.job_name || 'Unassigned');
                const timeRange = item.jobID && item.startTime && item.endTime
                    ? `${formatTime(item.startTime)} - ${formatTime(item.endTime)}`
                    : '';
                const timeHtml = timeRange ? `<br><small>${timeRange}</small>` : '';
                return `<td class="job-title-cell">${jobTitle}${timeHtml}</td>`;
            }).join('');
        }).join('')}
                        </tr>
                        <tr class="table-info">
                            <td>Status</td>
                            ${orderedDates.map(date => {
            const items = finalGroupedItems[date] || [];
            if (items.length === 0) {
                return '<td class="text-muted">N/A</td>';
            }
            return items.map(item => {
                if (item.isSelfAssignPlaceholder) {
                    return '<td><span class="badge bg-yellow-lt text-yellow">Assign Job</span></td>';
                }
                const status = item.status || 'N/A';
                let badgeClass = 'bg-secondary-lt';
                if (status === 'Draft') badgeClass = 'bg-info-lt';
                else if (status === 'Submitted') badgeClass = 'bg-primary-lt';
                else if (status === 'Approved') badgeClass = 'bg-success-lt';
                else if (status === 'Rejected') badgeClass = 'bg-danger-lt';
                else if (status === 'ProcessedForPayroll') badgeClass = 'bg-dark-lt';
                else if (status === 'ProcessedForPO') badgeClass = 'bg-blue-lt';
                const rejectionReason = item.rejection_reason && status === 'Rejected' ? `
                                    <span class="rejection-badge ms-1"
                                          role="button"
                                          tabindex="0"
                                          aria-label="View rejection reason for ${formatDate(date)}"
                                          onclick="showRejectionReason('${item.rejection_reason.replace(/'/g, "\\'")}')">
                                       View Reason
                                   </span>` : '';
                return `<td><span class="badge ${badgeClass}">${escapeHtml(status)}</span>${rejectionReason}</td>`;
            }).join('');
        }).join('')}
                        </tr>
                    </thead>
                    <tbody>
                        ${generateJobNoteRow(finalGroupedItems, isOverallSubmitted)}
                        ${generateDataRows(finalGroupedItems, isOverallSubmitted)}
                        <tr class="table-primary">
                            <td><strong>Total Hours</strong></td>
                            ${Object.keys(finalGroupedItems).map(date => {
            const itemsOnDate = finalGroupedItems[date];
            const totalHoursForDay = itemsOnDate.reduce((sum, item) => {
                return sum + (
                    parseFloat(item.regular_hours || 0) +
                    parseFloat(item.overtime_1_5_hours || 0) +
                    parseFloat(item.overtime_2_0_hours || 0) +
                    parseFloat(item.travel_time_hours || 0) +
                    parseFloat(item.shift_allowance_30_hours || 0) +
                    parseFloat(item.shift_allowance_100_hours || 0) +
                    parseFloat(item.site_allowance_1 || 0)
                );
            }, 0);
            return `<td colspan="${itemsOnDate.length}" data-total-type="total-hours" data-date="${date}">${totalHoursForDay.toFixed(1)} hrs</td>`;
        }).join('')}
                        </tr>
                        ${rolesWithLeaves.includes(userRole) ? `
                        <tr class="table-primary">
                            <td><strong>Total Leaves</strong></td>
                            ${Object.keys(finalGroupedItems).map(date => {
            const itemsOnDate = finalGroupedItems[date];
            const totalLeavesForDay = itemsOnDate.reduce((sum, item) => {
                return sum + (
                    parseFloat(item.roster_dayoff || 0) +
                    parseFloat(item.annual_leave || 0) +
                    parseFloat(item.sick_leave || 0) +
                    parseFloat(item.school || 0) +
                    parseFloat(item.public_holiday || 0)
                );
            }, 0);
            return `<td colspan="${itemsOnDate.length}">${totalLeavesForDay.toFixed(1)}</td>`;
        }).join('')}
                        </tr>` : ''}
                        ${isSubRole ? `
                        <tr class="table-primary">
                            <td><strong>Daily Total Expenses</strong></td>
                            ${Object.keys(finalGroupedItems).map(date => {
            const itemsOnDate = finalGroupedItems[date];
            const totalExpensesForDay = itemsOnDate.reduce((sum, item) => {
                return sum + (
                    parseFloat(item.parking_cost || 0) +
                    parseFloat(item.other_reimbursable_expenses || 0)
                );
            }, 0);
            return `<td colspan="${itemsOnDate.length}" data-total-type="expenses" data-date="${date}">$${totalExpensesForDay.toFixed(2)}</td>`;
        }).join('')}
                        </tr>
                        <tr class="table-primary">
                            <td><strong>Daily Total Allowances</strong></td>
                            ${Object.keys(finalGroupedItems).map(date => {
            const itemsOnDate = finalGroupedItems[date];
            const siteAllowanceForDay = itemsOnDate.reduce((sum, item) => {
                return sum + parseFloat(item.site_allowance_1 || 0);
            }, 0);
            const mealAllowanceForDay = itemsOnDate.reduce((sum, item) => {
                return sum + parseFloat(item.meal_allowance || 0);
            }, 0);
            const allowanceDisplayParts = [`${siteAllowanceForDay.toFixed(2)} hrs`];
            if (mealAllowanceForDay > 0) allowanceDisplayParts.push(`${mealAllowanceForDay.toFixed(0)} units`);
            const allowanceDisplay = allowanceDisplayParts.join(' + ');
            return `<td colspan="${itemsOnDate.length}" data-total-type="allowances" data-date="${date}" data-site="${siteAllowanceForDay.toFixed(2)}" data-meal="${mealAllowanceForDay.toFixed(2)}">${allowanceDisplay}</td>`;
        }).join('')}
                        </tr>
                        ` : `
                        <tr class="table-primary">
                            <td><strong>Daily Total Expenses & Allowances</strong></td>
                            ${Object.keys(finalGroupedItems).map(date => {
            const itemsOnDate = finalGroupedItems[date];
            const totalExpensesForDay = itemsOnDate.reduce((sum, item) => {
                return sum + (
                    parseFloat(item.parking_cost || 0) +
                    parseFloat(item.other_reimbursable_expenses || 0)
                );
            }, 0);
            return `<td colspan="${itemsOnDate.length}" data-total-type="combined" data-date="${date}">$${totalExpensesForDay.toFixed(2)}</td>`;
        }).join('')}
                        </tr>
                        `}
                        ${!isSubRole ? `
                        <tr class="table-primary">
                            <td><strong>Daily Total Travel (KM)</strong></td>
                            ${Object.keys(finalGroupedItems).map(date => {
            const itemsOnDate = finalGroupedItems[date];
            const totalTravelKmForDay = itemsOnDate.reduce((sum, item) => {
                return sum + (parseFloat(item.travel_kilometers || 0));
            }, 0);
            return `<td colspan="${itemsOnDate.length}">${totalTravelKmForDay.toFixed(1)} km</td>`;
        }).join('')}
                        </tr>` : ''}
                    </tbody>
                </table>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end d-none">
        </div>
        <div class="card mt-5">
            <div class="card-body">
                <h4>Summary for the Week</h4>
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tbody>
                                <tr><td>Regular (Hours)</td><td id="summary-ordinary">0.0</td></tr>
                                <tr><td>OT 1.5 (Hours)</td><td id="summary-ot15">0.0</td></tr>
                                ${!isSubRole ? `<tr><td>OT 2.0 (Hours)</td><td id="summary-ot20">0.0</td></tr>` : ''}
                                <tr><td>Travel (Hours)</td><td id="summary-travel">0.0</td></tr>
                                ${usesShiftHoursOnly ? `
                                <tr><td>Shift Hours</td><td id="summary-shift30">0.0</td></tr>
                                ` : `
                                <tr><td>Shift Allowance 30% (Hours)</td><td id="summary-shift30">0.0</td></tr>
                                <tr><td>Shift Allowance 100% (Hours)</td><td id="summary-shift100">0.0</td></tr>
                                `}
                                ${!isSubRole ? `
                                <tr><td>Total Leave Hours</td><td id="summary-total-leave">0.0</td></tr>
                                ` : ''}
                            </tbody>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tbody>
                                ${userRole !== 'LabourEmployee' ? `<tr><td>Parking Cost</td><td id="summary-parking">$0.00</td></tr>` : ''}
                                <tr><td>Other Expenses</td><td id="summary-other">$0.00</td></tr>
                                ${!isSubRole ? `
                                <tr><td>Daily Travel Allowance (Units)</td><td id="summary-daily-travel-allowance">0</td></tr>
                                <tr><td>Travel Kilometers</td><td id="summary-travel-kilometers">0.0 km</td></tr>
                                ` : ''}
                                <tr><td>Meal Allowance (Units)</td><td id="summary-meal-allowance">0</td></tr>
                                <tr><td>Site Allowance Hours</td><td id="summary-site1">0.00 hrs</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="row mt-6 align-items-stretch">
                    <div class="col-md-6 d-flex">
                        <div class="card flex-fill">
                            <div class="card-header">
                                <h3 class="card-title">Weekly Hours Breakdown</h3>
                            </div>
                            <div class="card-body">
                                <canvas id="weeklyHoursChart" style="max-height: 300px;"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 d-flex">
                        <div class="card flex-fill">
                            <div class="card-header">
                                <h3 class="card-title">Weekly Expenses & Allowances</h3>
                            </div>
                            <div class="card-body">
                                <canvas id="weeklyCurrencyChart" style="max-height: 300px;"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
        container.appendChild(card);
        initDualScrollbar(document.getElementById('unifiedTimesheetScroll'));
        enableStickyHeaders(document.getElementById('unifiedTimesheetTable'));
        // Initialize modal event listeners
        document.querySelectorAll('.rejection-icon, .rejection-badge').forEach(element => {
            element.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    element.click();
                }
            });
        });
        // Initialize inputs
        const table = document.getElementById('unifiedTimesheetTable');
        table.querySelectorAll('input[data-field], textarea[data-field]').forEach(control => {
            const date = control.getAttribute('data-date');
            const jobID = control.getAttribute('data-jobid');
            const fieldKey = control.getAttribute('data-field');
            const item = unifiedTimesheet.items.find(i => i.work_date === date && i.jobID == jobID);
            const isAssignedDay = item && item.jobID !== null && item.isSelfAssignPlaceholder !== true;
            const itemStatus = item ? (item.status || 'N/A') : 'N/A';
            const leaveFields = ['roster_dayoff', 'annual_leave', 'sick_leave', 'school', 'public_holiday'];
            const isAttachmentField = control.dataset.attachment === 'true';
            const isSiteAllowanceField = !isAttachmentField && fieldKey === 'site_allowance_1';
            const isJobNoteField = fieldKey === 'job_note';
            let isFieldEditable = false;
            if (isJobNoteField) {
                if (isAssignedDay && ['Draft', 'Rejected'].includes(itemStatus) && !unifiedTimesheet.isSubmitted) {
                    isFieldEditable = true;
                }
            } else {
                if (isAssignedDay && ['Draft', 'Rejected'].includes(itemStatus)) {
                    isFieldEditable = true;
                }
                const isUnassignedEditableField = (leaveFields.includes(fieldKey) || fieldKey === 'daily_travel_allowance') && rolesWithLeaves.includes(userRole);
                if (!isAssignedDay && !isSubRole && isUnassignedEditableField && (itemStatus === 'N/A' || ['Draft', 'Rejected'].includes(itemStatus))) {
                    isFieldEditable = true;
                }
                if (unifiedTimesheet.isSubmitted) {
                    isFieldEditable = false;
                }
            }
            const parentCell = control.closest('td');
            if (!isFieldEditable) {
                control.setAttribute('disabled', 'disabled');
                if (parentCell) parentCell.classList.add('disabled-field');
            } else {
                control.removeAttribute('disabled');
                if (parentCell) parentCell.classList.remove('disabled-field');
                if (isAttachmentField) {
                    control.addEventListener('change', () => handleAttachmentChange(control));
                } else {
                    control.addEventListener('input', event => {
                        markTimesheetDirty();
                        const changedField = event.target.getAttribute('data-field');
                        if (changedField === 'daily_travel_allowance') {
                            const normalized = parseFloat(event.target.value) >= 1 ? 1 : 0;
                            event.target.value = normalized.toString();
                        }
                        if (changedField === 'meal_allowance') {
                            const rawValue = event.target.value;
                            const numericVal = parseInt(rawValue, 10);
                            if (Number.isNaN(numericVal) || numericVal < 0) {
                                event.target.value = '0';
                            } else {
                                const clamped = Math.min(Math.max(Math.floor(numericVal), 0), 5);
                                if (clamped !== numericVal) {
                                    Swal.fire({
                                        icon: 'info',
                                        title: 'Meal Allowance Limit',
                                        text: 'Meal allowance cannot exceed 5 units per day. Value has been capped at 5.',
                                        timer: 2000,
                                        showConfirmButton: false
                                    });
                                }
                                event.target.value = clamped.toString();
                            }
                        }
                        if (changedField === 'job_note') {
                            return;
                        }
                        restrictTotalHours(event.target);
                        updateWeeklySummaryFromInputs();
                        updateDailyTotals();
                    });
                }
            }
        });
        updateWeeklySummaryFromInputs();
        updateDailyTotals();
        enhanceSelfAssignSelects();
        pendingAutoSave = false;
        if (autoSaveTimer) {
            clearTimeout(autoSaveTimer);
            autoSaveTimer = null;
        }
        isAutoSaving = false;
        lastAutosaveError = '';
        isTimesheetSaved = true;
        updateSubmitButtonState();
        updateAutosaveIndicator('saved');
    }
    function updateDailyTotals() {
        const table = document.getElementById('unifiedTimesheetTable');
        if (!table) return;
        const totalsByDate = {};
        const hoursByDate = {};
        table.querySelectorAll('input[data-date]').forEach(input => {
            if (input.dataset.attachment === 'true' || input.type === 'file') {
                return;
            }
            const date = input.getAttribute('data-date');
            const field = input.getAttribute('data-field');
            const value = parseFloat(input.value) || 0;
            if (!totalsByDate[date]) {
                totalsByDate[date] = { parking: 0, other: 0, site: 0, meal: 0 };
            }
            if (!hoursByDate[date]) {
                hoursByDate[date] = 0;
            }
            const accumulator = totalsByDate[date];
            switch (field) {
                case 'parking_cost':
                    accumulator.parking += value;
                    break;
                case 'other_reimbursable_expenses':
                    accumulator.other += value;
                    break;
                case 'site_allowance_1':
                    accumulator.site += value;
                    hoursByDate[date] += value;
                    break;
                case 'meal_allowance':
                    accumulator.meal += value;
                    break;
                default:
                    if (['regular_hours', 'overtime_1_5_hours', 'overtime_2_0_hours', 'travel_time_hours', 'shift_allowance_30_hours', 'shift_allowance_100_hours'].includes(field)) {
                        hoursByDate[date] += value;
                    }
                    break;
            }
        });
        const formatCurrencyValue = amount => `$${(amount || 0).toFixed(2)}`;
        table.querySelectorAll('[data-total-type]').forEach(cell => {
            const date = cell.getAttribute('data-date');
            const totals = totalsByDate[date] || { parking: 0, other: 0, site: 0, meal: 0 };
            const totalType = cell.getAttribute('data-total-type');
            if (totalType === 'expenses') {
                const expenseAmount = totals.parking + totals.other;
                cell.textContent = formatCurrencyValue(expenseAmount);
            } else if (totalType === 'allowances') {
                const allowanceSite = totals.site;
                const allowanceMeal = totals.meal;
                cell.setAttribute('data-site', allowanceSite.toFixed(2));
                cell.setAttribute('data-meal', allowanceMeal.toFixed(2));
                const parts = [`${allowanceSite.toFixed(2)} hrs`];
                if (allowanceMeal > 0) {
                    parts.push(`${allowanceMeal.toFixed(0)} units`);
                }
                cell.textContent = parts.join(' + ');
            } else if (totalType === 'combined') {
                const combinedAmount = totals.parking + totals.other;
                cell.textContent = formatCurrencyValue(combinedAmount);
            } else if (totalType === 'total-hours') {
                const totalHrs = hoursByDate[date] || 0;
                cell.textContent = `${totalHrs.toFixed(1)} hrs`;
            }
        });
    }
    function updateWeeklySummaryFromInputs() {
        let totalOrdinaryHours = 0;
        let totalOT15Hours = 0;
        let totalOT20Hours = 0;
        let totalTravelHours = 0;
        let totalShift30Hours = 0;
        let totalShift100Hours = 0;
        let totalSite1 = 0;
        let totalLeaveHours = 0;
        let totalParkingCost = 0;
        let totalOtherExpenses = 0;
        let totalDailyTravelAllowance = 0;
        let totalMealAllowance = 0;
        let totalTravelKilometers = 0;
        document.querySelectorAll('#unifiedTimesheetTable input[data-field]').forEach(input => {
            if (input.dataset.attachment === 'true' || input.type === 'file') {
                return;
            }
            const field = input.getAttribute('data-field');
            const value = parseFloat(input.value) || 0;
            switch (field) {
                case 'regular_hours':
                    totalOrdinaryHours += value;
                    break;
                case 'overtime_1_5_hours':
                    totalOT15Hours += value;
                    break;
                case 'overtime_2_0_hours':
                    totalOT20Hours += value;
                    break;
                case 'travel_time_hours':
                    totalTravelHours += value;
                    break;
                case 'shift_allowance_30_hours':
                    totalShift30Hours += value;
                    break;
                case 'shift_allowance_100_hours':
                    totalShift100Hours += value;
                    break;
                case 'site_allowance_1':
                    totalSite1 += value;
                    break;
                case 'daily_travel_allowance':
                    totalDailyTravelAllowance += Math.round(value);
                    break;
                case 'meal_allowance':
                    totalMealAllowance += value;
                    break;
                case 'travel_kilometers':
                    totalTravelKilometers += value;
                    break;
                case 'parking_cost':
                    totalParkingCost += value;
                    break;
                case 'other_reimbursable_expenses':
                    totalOtherExpenses += value;
                    break;
                case 'roster_dayoff':
                case 'annual_leave':
                case 'sick_leave':
                case 'school':
                case 'public_holiday':
                    totalLeaveHours += value;
                    break;
            }
        });
        const summaryOrdinary = document.getElementById('summary-ordinary');
        if (summaryOrdinary) summaryOrdinary.textContent = totalOrdinaryHours.toFixed(1);
        const summaryOt15 = document.getElementById('summary-ot15');
        if (summaryOt15) summaryOt15.textContent = totalOT15Hours.toFixed(1);
        const summaryOt20 = document.getElementById('summary-ot20');
        if (summaryOt20) summaryOt20.textContent = totalOT20Hours.toFixed(1);
        const summaryTravel = document.getElementById('summary-travel');
        if (summaryTravel) summaryTravel.textContent = totalTravelHours.toFixed(1);
        const summaryShift30 = document.getElementById('summary-shift30');
        if (summaryShift30) summaryShift30.textContent = totalShift30Hours.toFixed(1);
        const summaryShift100 = document.getElementById('summary-shift100');
        if (summaryShift100) summaryShift100.textContent = totalShift100Hours.toFixed(1);
        if (!isSubRole) {
            const summaryTotalLeave = document.getElementById('summary-total-leave');
            if (summaryTotalLeave) summaryTotalLeave.textContent = totalLeaveHours.toFixed(1);
        }
        const summarySite1 = document.getElementById('summary-site1');
        if (summarySite1) summarySite1.textContent = `${totalSite1.toFixed(2)} hrs`;
        const summaryParking = document.getElementById('summary-parking');
        if (summaryParking) summaryParking.textContent = `$${totalParkingCost.toFixed(2)}`;
        const summaryOther = document.getElementById('summary-other');
        if (summaryOther) summaryOther.textContent = `$${totalOtherExpenses.toFixed(2)}`;
        const summaryDailyTravelAllowance = document.getElementById('summary-daily-travel-allowance');
        if (summaryDailyTravelAllowance) {
            const totalUnits = Math.round(totalDailyTravelAllowance);
            summaryDailyTravelAllowance.textContent = `${totalUnits}`;
        }
        const summaryMealAllowance = document.getElementById('summary-meal-allowance');
        if (summaryMealAllowance) summaryMealAllowance.textContent = totalMealAllowance.toFixed(0);
        const summaryTravelKilometers = document.getElementById('summary-travel-kilometers');
        if (summaryTravelKilometers) summaryTravelKilometers.textContent = `${totalTravelKilometers.toFixed(1)} km`;
        renderHoursChart(totalOrdinaryHours, totalOT15Hours, totalOT20Hours, totalTravelHours, totalShift30Hours, totalShift100Hours, totalLeaveHours, totalSite1);
        renderCurrencyChart(totalParkingCost, totalOtherExpenses);
    }
    function renderHoursChart(totalOrdinaryHours, totalOT15Hours, totalOT20Hours, totalTravelHours, totalShift30Hours, totalShift100Hours, totalLeaveHours, totalSiteAllowanceHours) {
        const hoursCtx = document.getElementById('weeklyHoursChart');
        if (!hoursCtx) return;
        if (weeklyHoursChartInstance) weeklyHoursChartInstance.destroy();
        const chartLabels = ['Regular Hours', 'OT 1.5 Hours'];
        const chartDataValues = [totalOrdinaryHours, totalOT15Hours];
        if (!isSubRole) {
            chartLabels.push('OT 2.0 Hours');
            chartDataValues.push(totalOT20Hours);
        }
        chartLabels.push('Travel Hours');
        chartDataValues.push(totalTravelHours);
        if (usesShiftHoursOnly) {
            chartLabels.push('Shift Hours');
            chartDataValues.push(totalShift30Hours);
        } else {
            chartLabels.push('Shift Allowance 30% Hours');
            chartDataValues.push(totalShift30Hours);
            chartLabels.push('Shift Allowance 100% Hours');
            chartDataValues.push(totalShift100Hours);
        }
        if (!isSubRole) {
            chartLabels.push('Total Leave Hours');
            chartDataValues.push(totalLeaveHours);
        }
        chartLabels.push('Site Allowance Hours');
        chartDataValues.push(totalSiteAllowanceHours);
        weeklyHoursChartInstance = new Chart(hoursCtx, {
            type: 'bar',
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Total Hours for the Week',
                    data: chartDataValues,
                    backgroundColor: [
                        'rgba(75, 192, 192, 0.7)',
                        'rgba(255, 159, 64, 0.7)',
                        'rgba(255, 99, 132, 0.7)',
                        'rgba(54, 162, 235, 0.7)',
                        'rgba(153, 102, 255, 0.7)',
                        'rgba(255, 205, 86, 0.7)',
                        'rgba(100, 150, 200, 0.7)',
                        'rgba(201, 203, 207, 0.7)'
                    ],
                    borderColor: [
                        'rgba(75, 192, 192, 1)',
                        'rgba(255, 159, 64, 1)',
                        'rgba(255, 99, 132, 1)',
                        'rgba(54, 162, 235, 1)',
                        'rgba(153, 102, 255, 1)',
                        'rgba(255, 205, 86, 1)',
                        'rgba(100, 150, 200, 1)',
                        'rgba(201, 203, 207, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, title: { display: true, text: 'Hours' } }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) { label += ': '; }
                                label += parseFloat(context.raw).toFixed(1) + ' hours';
                                return label;
                            }
                        }
                    }
                }
            }
        });
    }
    function renderCurrencyChart(totalParkingCost, totalOtherExpenses) {
        const currencyCtx = document.getElementById('weeklyCurrencyChart');
        if (!currencyCtx) return;
        if (weeklyCurrencyChartInstance) weeklyCurrencyChartInstance.destroy();
        const currencyLabels = [];
        const currencyDataValues = [];
        const expenseCategories = [
            ...(userRole !== 'LabourEmployee' ? [{ label: 'Parking Cost', value: totalParkingCost }] : []),
            { label: 'Other Expenses', value: totalOtherExpenses }
        ];
        expenseCategories.forEach(category => {
            if (category.value > 0) {
                currencyLabels.push(category.label);
                currencyDataValues.push(category.value);
            }
        });
        if (currencyDataValues.length === 0) {
            currencyCtx.style.display = 'none';
            const parentDiv = currencyCtx.closest('.card-body');
            let noDataMessage = parentDiv.querySelector('.no-chart-data-message');
            if (!noDataMessage) {
                noDataMessage = document.createElement('p');
                noDataMessage.className = 'text-center text-muted py-4 no-chart-data-message';
                noDataMessage.textContent = 'No expenses or allowances recorded for this week.';
                parentDiv.appendChild(noDataMessage);
            }
            return;
        } else {
            currencyCtx.style.display = 'block';
            const parentDiv = currencyCtx.closest('.card-body');
            const noDataMessage = parentDiv.querySelector('.no-chart-data-message');
            if (noDataMessage) { noDataMessage.remove(); }
        }
        weeklyCurrencyChartInstance = new Chart(currencyCtx, {
            type: 'doughnut',
            data: {
                labels: currencyLabels,
                datasets: [{
                    label: 'Amount',
                    data: currencyDataValues,
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.7)',
                        'rgba(54, 162, 235, 0.7)',
                        'rgba(255, 206, 86, 0.7)',
                        'rgba(75, 192, 192, 0.7)',
                        'rgba(153, 102, 255, 0.7)'
                    ],
                    borderColor: [
                        'rgba(255, 99, 132, 1)',
                        'rgba(54, 162, 235, 1)',
                        'rgba(255, 206, 86, 1)',
                        'rgba(75, 192, 192, 1)',
                        'rgba(153, 102, 255, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: { boxWidth: 20, padding: 15, font: { size: 12 } }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const numericValue = parseFloat(context.raw) || 0;
                                const formattedValue = numericValue.toFixed(2);
                                const total = context.dataset.data.reduce((acc, current) => acc + current, 0);
                                const percentage = total ? ((numericValue / total) * 100).toFixed(1) : '0.0';
                                return `${label}: $${formattedValue} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
    }
    function getAutosaveStatusElement() {
        return document.getElementById('autosaveStatus');
    }
    function updateAutosaveIndicator(state = 'idle', message = '') {
        const statusEl = getAutosaveStatusElement();
        if (!statusEl) return;
        const colorClasses = ['text-muted', 'text-warning', 'text-success', 'text-danger'];
        colorClasses.forEach(cls => statusEl.classList.remove(cls));
        let displayText = message || '';
        switch (state) {
            case 'pending':
                statusEl.classList.add('text-warning');
                displayText = message || 'Unsaved changes...';
                break;
            case 'saving':
                statusEl.classList.add('text-muted');
                displayText = message || 'Saving...';
                break;
            case 'saved':
                statusEl.classList.add('text-secondary');
                displayText = message || 'All changes saved';
                break;
            case 'error':
                statusEl.classList.add('text-danger');
                displayText = message || 'Autosave failed';
                break;
            default:
                statusEl.classList.add('text-muted');
                displayText = message || '';
        }
        statusEl.textContent = displayText;
        statusEl.title = displayText;
    }
    function updateSubmitButtonState() {
        const submitButton = document.getElementById('submitAllTimesheetsButton');
        if (!submitButton) return;
        if (isTimesheetSaved) {
            submitButton.removeAttribute('disabled');
            submitButton.removeAttribute('title');
        } else {
            submitButton.setAttribute('disabled', 'disabled');
            submitButton.setAttribute('title', 'Autosave in progress...');
        }
    }
    function scheduleAutoSave(immediate = false) {
        if (!unifiedTimesheet || unifiedTimesheet.isSubmitted) return;
        pendingAutoSave = true;
        updateAutosaveIndicator('pending');
        if (autoSaveTimer) {
            clearTimeout(autoSaveTimer);
        }
        const delay = immediate ? 0 : AUTOSAVE_DEBOUNCE_MS;
        autoSaveTimer = setTimeout(() => {
            triggerAutoSave();
        }, delay);
    }
    function triggerAutoSave() {
        if (autoSaveTimer) {
            clearTimeout(autoSaveTimer);
            autoSaveTimer = null;
        }
        if (isAutoSaving) {
            return;
        }
        if (!pendingAutoSave) {
            return;
        }
        pendingAutoSave = false;
        isAutoSaving = true;
        updateAutosaveIndicator('saving');
        saveTimesheetEntries({ mode: 'auto', showLoader: false, reloadOnSuccess: false })
            .then(() => {
                lastAutosaveError = '';
                updateAutosaveIndicator('saved');
            })
            .catch(error => {
                console.error('Autosave failed:', error);
                const message = error?.message || 'Autosave failed';
                lastAutosaveError = message;
                updateAutosaveIndicator('error', message);
            })
            .finally(() => {
                isAutoSaving = false;
                if (pendingAutoSave) {
                    scheduleAutoSave(true);
                }
            });
    }
    function markTimesheetDirty() {
        isTimesheetSaved = false;
        updateSubmitButtonState();
        scheduleAutoSave();
    }
    function formatFilenameForDisplay(fileName, maxLength = 22) {
        if (!fileName) return '';
        if (fileName.length <= maxLength) return fileName;
        const dotIndex = fileName.lastIndexOf('.');
        const extension = dotIndex > -1 ? fileName.slice(dotIndex) : '';
        const baseName = dotIndex > -1 ? fileName.slice(0, dotIndex) : fileName;
        const available = maxLength - extension.length - 1;
        if (available <= 0) {
            return `${baseName.slice(0, maxLength - 1)}…`;
        }
        const startLen = Math.max(3, Math.floor(available / 2));
        const endLen = Math.max(3, available - startLen);
        return `${baseName.slice(0, startLen)}…${baseName.slice(-endLen)}${extension}`;
    }
    function handleAttachmentChange(inputElement) {
        if (!inputElement) return;
        markTimesheetDirty();
        inputElement.dataset.attachmentDirty = 'true';
        const wrapper = inputElement.closest('.attachment-wrapper');
        if (!wrapper) return;
        const sameFieldInputs = wrapper.querySelectorAll(`input[type="file"][data-field="${inputElement.getAttribute('data-field')}"]`);
        sameFieldInputs.forEach(sibling => {
            sibling.dataset.attachmentDirty = 'true';
        });
        const statusEl = wrapper.querySelector('.attachment-status');
        const previewSurface = wrapper.querySelector('.attachment-preview-surface');
        const openButton = wrapper.querySelector('.attachment-open-modal');
        const updateStatus = (text, title, isWarning) => {
            if (!statusEl) return;
            statusEl.textContent = text;
            statusEl.title = title;
            if (isWarning) {
                statusEl.classList.remove('text-muted');
                statusEl.classList.add('text-warning');
            } else {
                statusEl.classList.add('text-muted');
                statusEl.classList.remove('text-warning');
            }
        };
        const renderPlaceholder = (message, options = {}) => {
            if (!previewSurface) return;
            const { hideButton = true } = options;
            previewSurface.innerHTML = `<div class="attachment-preview-placeholder small text-center text-muted">${message}</div>`;
            if (openButton && hideButton) {
                openButton.hidden = true;
                openButton.removeAttribute('data-preview-src');
                openButton.removeAttribute('data-preview-title');
                openButton.removeAttribute('data-preview-type');
            }
        };
        if (inputElement.files && inputElement.files.length > 0) {
            const files = Array.from(inputElement.files);
            const fileNames = files.map(f => f.name);
            const formattedNames = fileNames.map(n => formatFilenameForDisplay(n));
            const label = files.length === 1 ? formattedNames[0] : `${files.length} files selected`;
            updateStatus(label, fileNames.join(', '), true);
            const firstImage = files.find(f => f.type && f.type.startsWith('image/'));
            if (previewSurface && firstImage) {
                const reader = new FileReader();
                reader.onload = () => {
                    previewSurface.innerHTML = '';
                    const img = document.createElement('img');
                    img.src = reader.result;
                    img.alt = firstImage.name;
                    img.className = 'attachment-preview-media';
                    img.setAttribute('data-preview-trigger', 'attachment');
                    img.setAttribute('data-preview-type', 'image');
                    img.setAttribute('data-preview-src', reader.result);
                    img.setAttribute('data-preview-title', firstImage.name);
                    previewSurface.appendChild(img);
                    if (openButton) {
                        openButton.hidden = false;
                        openButton.setAttribute('data-preview-src', reader.result);
                        openButton.setAttribute('data-preview-type', 'image');
                        openButton.setAttribute('data-preview-title', firstImage.name);
                    }
                };
                reader.readAsDataURL(firstImage);
            } else {
                renderPlaceholder('Preview unavailable');
            }
        } else {
            updateStatus('No new file selected', 'No new file selected', false);
            if (previewSurface) {
                const existingType = previewSurface.getAttribute('data-existing-type');
                const existingSrc = previewSurface.getAttribute('data-existing-src');
                const existingTitle = previewSurface.getAttribute('data-existing-title') || 'Attachment Preview';
                previewSurface.innerHTML = '';
                if (existingType === 'image' && existingSrc) {
                    const img = document.createElement('img');
                    img.src = existingSrc;
                    img.alt = existingTitle;
                    img.className = 'attachment-preview-media';
                    img.setAttribute('data-preview-trigger', 'attachment');
                    img.setAttribute('data-preview-type', 'image');
                    img.setAttribute('data-preview-src', existingSrc);
                    img.setAttribute('data-preview-title', existingTitle);
                    previewSurface.appendChild(img);
                    if (openButton) {
                        openButton.hidden = false;
                        openButton.setAttribute('data-preview-src', existingSrc);
                        openButton.setAttribute('data-preview-type', 'image');
                        openButton.setAttribute('data-preview-title', existingTitle);
                    }
                } else if (existingType === 'viewer') {
                    const existingMessage = previewSurface.getAttribute('data-existing-message') || 'Preview unavailable';
                    const existingPreviewSrc = previewSurface.getAttribute('data-existing-preview-src');
                    const existingPreviewType = previewSurface.getAttribute('data-existing-preview-type') || 'iframe';
                    renderPlaceholder(existingMessage, { hideButton: false });
                    if (openButton && existingPreviewSrc) {
                        openButton.hidden = false;
                        openButton.setAttribute('data-preview-src', existingPreviewSrc);
                        openButton.setAttribute('data-preview-type', existingPreviewType);
                        openButton.setAttribute('data-preview-title', existingTitle);
                    }
                } else {
                    renderPlaceholder('No attachment');
                }
            }
        }
        scheduleAutoSave(true);
    }
    function escapeAttribute(value) {
        if (typeof value !== 'string') return '';
        return value
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }
    function buildAttachmentViewerUrl(filePath) {
        if (!filePath) return null;
        try {
            return new URL(`../components/attachment_viewer.php?file=${encodeURIComponent(filePath)}`, window.location.href).toString();
        } catch (error) {
            console.error('Failed to build attachment viewer URL:', error);
            return `../components/attachment_viewer.php?file=${encodeURIComponent(filePath)}`;
        }
    }
    function buildAttachmentPublicUrl(filePath) {
        if (!filePath) return null;
        const normalized = filePath.trim().replace(/\\/g, '/').replace(/^(\.\.\/)+/, '').replace(/^\/+/, '');
        const withoutUploads = normalized.startsWith('uploads/') ? normalized.slice(8) : normalized;
        const segments = withoutUploads.split('/').filter(Boolean);
        if (segments.length === 0) return null;
        const encodedPath = segments.map(encodeURIComponent).join('/');
        const relativePath = `../../uploads/${encodedPath}`;
        try {
            return new URL(relativePath, window.location.href).toString();
        } catch (error) {
            console.error('Failed to build attachment public URL:', error);
            return relativePath;
        }
    }
    function openAttachmentPreview({ src, type = 'image', title = 'Attachment Preview' }) {
        if (!src) return;
        const modalEl = document.getElementById('attachmentPreviewModal');
        if (!modalEl) return;
        const modalTitle = modalEl.querySelector('.modal-title');
        if (modalTitle) modalTitle.textContent = title;
        const contentEl = document.getElementById('attachmentPreviewContent');
        if (!contentEl) return;
        contentEl.innerHTML = '';
        if (type === 'iframe') {
            const frame = document.createElement('iframe');
            frame.src = src;
            frame.loading = 'lazy';
            frame.className = 'w-100 h-100';
            contentEl.appendChild(frame);
        } else {
            const img = document.createElement('img');
            img.src = src;
            img.alt = title;
            img.className = 'img-fluid rounded shadow-sm';
            contentEl.appendChild(img);
        }
        const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
        modalInstance.show();
    }
    document.addEventListener('click', event => {
        const trigger = event.target.closest('[data-preview-trigger="attachment"]');
        if (!trigger) return;
        const previewSrc = trigger.getAttribute('data-preview-src');
        if (!previewSrc) return;
        event.preventDefault();
        const previewType = trigger.getAttribute('data-preview-type') || 'image';
        const previewTitle = trigger.getAttribute('data-preview-title') || 'Attachment Preview';
        openAttachmentPreview({ src: previewSrc, type: previewType, title: previewTitle });
    });
    document.addEventListener('click', event => {
        const removeBtn = event.target.closest('[data-action="remove-attachment"]');
        if (!removeBtn) return;
        event.preventDefault();
        const container = removeBtn.closest('.existing-attachment');
        if (container) {
            container.remove();
            markTimesheetDirty();
        }
    });
    document.addEventListener('click', event => {
        const addButton = event.target.closest('[data-action="add-job-slot"]');
        if (addButton) {
            event.preventDefault();
            const date = addButton.getAttribute('data-date');
            if (date) {
                addSelfAssignSlot(date);
            }
            return;
        }
        const removeButton = event.target.closest('[data-action="remove-job-slot"]');
        if (removeButton) {
            event.preventDefault();
            const date = removeButton.getAttribute('data-date');
            const placeholderId = removeButton.getAttribute('data-placeholder-id');
            if (date && placeholderId) {
                removeSelfAssignPlaceholder(date, placeholderId);
            }
        }
    });
    ['mousedown', 'touchstart'].forEach(evtName => {
        document.addEventListener(evtName, event => {
            const searchInput = event.target.closest('.self-assign-search');
            if (searchInput) {
                event.stopPropagation();
            }
        }, true);
    });
    document.addEventListener('focusin', event => {
        const searchInput = event.target.closest('.self-assign-search');
        if (!searchInput) return;
        const date = searchInput.getAttribute('data-date');
        const placeholderId = searchInput.getAttribute('data-placeholder-id');
        if (!date || !placeholderId) return;
        const placeholder = getSelfAssignPlaceholder(date, placeholderId);
        if (!placeholder) return;
        const query = searchInput.value || '';
        placeholder.searchQuery = query;
        updateSelfAssignSelectOptions(date, placeholderId, query);
        const instance = getSelfAssignTomSelectInstance(date, placeholderId);
        if (instance) {
            setTimeout(() => {
                instance.open();
            }, 0);
        }
    });
    document.addEventListener('change', event => {
        const select = event.target.closest('.self-assign-job-select');
        if (!select) return;
        const date = select.getAttribute('data-date');
        const placeholderId = select.getAttribute('data-placeholder-id');
        const selectedJobId = select.value;
        if (!date || !placeholderId) {
            return;
        }
        const placeholder = getSelfAssignPlaceholder(date, placeholderId);
        if (!placeholder) {
            return;
        }
        if (!selectedJobId) {
            placeholder.selectedJobId = '';
            resetSelfAssignSelect(select);
            return;
        }
        placeholder.selectedJobId = selectedJobId;
        const job = availableJobs.find(item => String(item.jobID) === selectedJobId);
        const jobTitle = job ? job.title : 'the selected job';
        Swal.fire({
            title: 'Self assign this job?',
            text: `Assign yourself to ${jobTitle} on ${formatDate(date)}?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Assign Job',
            cancelButtonText: 'Cancel'
        }).then(result => {
            if (result.isConfirmed) {
                assignSelfToJob({ date, jobId: selectedJobId, placeholderId });
            } else {
                placeholder.selectedJobId = '';
                resetSelfAssignSelect(select);
            }
        });
    });
    document.addEventListener('input', event => {
        const searchInput = event.target.closest('.self-assign-search');
        if (!searchInput) return;
        if (jobsLoadFailed || (isLoadingJobs && availableJobs.length === 0)) {
            return;
        }
        const date = searchInput.getAttribute('data-date');
        const placeholderId = searchInput.getAttribute('data-placeholder-id');
        if (!date || !placeholderId) {
            return;
        }
        const placeholder = getSelfAssignPlaceholder(date, placeholderId);
        if (!placeholder) {
            return;
        }
        const query = searchInput.value || '';
        placeholder.searchQuery = query;
        updateSelfAssignSelectOptions(date, placeholderId, query);
    });
    const attachmentPreviewModalEl = document.getElementById('attachmentPreviewModal');
    if (attachmentPreviewModalEl) {
        attachmentPreviewModalEl.addEventListener('hidden.bs.modal', () => {
            const contentEl = document.getElementById('attachmentPreviewContent');
            if (contentEl) contentEl.innerHTML = '';
        });
    }
    function generateJobNoteRow(groupedItems, isOverallSubmitted) {
        let rowHtml = '<tr class="table-light"><td>Job Note</td>';
        Object.keys(groupedItems).forEach(date => {
            const itemsOnDate = groupedItems[date];
            itemsOnDate.forEach(item => {
                const isRealJob = item.jobID !== null && item.isSelfAssignPlaceholder !== true;
                const itemStatus = item.status || 'N/A';
                const isEditable = isRealJob && ['Draft', 'Rejected'].includes(itemStatus) && !isOverallSubmitted;
                const noteValue = item.job_note ? item.job_note : '';
                if (!isRealJob) {
                    const message = item.isSelfAssignPlaceholder
                        ? '<span class="text-muted small">Select a job to enable notes</span>'
                        : '<span class="text-muted small">N/A</span>';
                    rowHtml += `<td class="disabled-field">${message}</td>`;
                    return;
                }
                const cellClass = isEditable ? '' : 'disabled-field';
                const disabledAttr = isEditable ? '' : 'disabled';
                rowHtml += `<td class="${cellClass}">
                    <textarea class="form-control form-control-sm"
                              data-date="${date}"
                              data-jobid="${item.jobID}"
                              data-field="job_note"
                              rows="2"
                              ${disabledAttr}>${escapeHtml(noteValue)}</textarea>
                </td>`;
            });
        });
        rowHtml += '</tr>';
        return rowHtml;
    }
    function generateDataRows(groupedItems, isOverallSubmitted) {
        const fields = [
            { label: 'Regular Hours', key: 'regular_hours', type: 'number', step: '0.25', min: '0' },
            { label: 'OT 1.5 (Hours)', key: 'overtime_1_5_hours', type: 'number', step: '0.25', min: '0' },
            ...(!isSubRole ? [{ label: 'OT 2.0 (Hours)', key: 'overtime_2_0_hours', type: 'number', step: '0.25', min: '0' }] : []),
            { label: 'Travel (Hours)', key: 'travel_time_hours', type: 'number', step: '0.25', min: '0' },
            ...(usesShiftHoursOnly
                ? [{ label: 'Shift Hours', key: 'shift_allowance_30_hours', type: 'number', step: '0.25', min: '0' }]
                : [
                    { label: 'Shift Allowance 30% (Hours)', key: 'shift_allowance_30_hours', type: 'number', step: '0.25', min: '0' },
                    { label: 'Shift Allowance 100% (Hours)', key: 'shift_allowance_100_hours', type: 'number', step: '0.25', min: '0' }
                ]),
            ...(!isSubRole ? [
                { label: 'Roster Day Off (Hours)', key: 'roster_dayoff', type: 'number', step: '0.25', min: '0', isLeave: true },
                { label: 'Annual Leave (Hours)', key: 'annual_leave', type: 'number', step: '0.25', min: '0', isLeave: true },
                { label: 'Sick Leave (Hours)', key: 'sick_leave', type: 'number', step: '0.25', min: '0', isLeave: true },
                { label: 'School (Hours)', key: 'school', type: 'number', step: '0.25', min: '0', isLeave: true },
                { label: 'Public Holiday (Hours)', key: 'public_holiday', type: 'number', step: '0.25', min: '0', isLeave: true }
            ] : []),
            ...(userRole !== 'LabourEmployee' ? [
                { label: 'Parking Cost (AUD)', key: 'parking_cost', type: 'number', step: '0.01', min: '0' },
                { label: 'Parking Receipt', key: 'parking_receipt_path', type: 'file', uploadKey: 'parking_receipt', accept: 'image/*', isAttachment: true }
            ] : []),
            { label: 'Other Expenses (AUD)', key: 'other_reimbursable_expenses', type: 'number', step: '0.01', min: '0' },
            { label: 'Other Expenses Receipt', key: 'other_expense_receipt_path', type: 'file', uploadKey: 'other_expense_receipt', accept: 'image/*', isAttachment: true },
            ...(!isSubRole ? [
                { label: 'Daily Travel Allowance (Units)', key: 'daily_travel_allowance', type: 'number', step: '1', min: '0', max: '1' },
                { label: 'Travel Kilometers', key: 'travel_kilometers', type: 'number', step: '0.1', min: '0' }
            ] : []),
            { label: 'Meal Allowance (Units)', key: 'meal_allowance', type: 'number', step: '1', min: '0', max: '5' },
            { label: 'Site Allowance (Hours)', key: 'site_allowance_1', type: 'number', step: '0.25', min: '0' }
        ];
        let rowsHtml = '';
        fields.forEach(field => {
            rowsHtml += `<tr><td>${field.label}</td>`;
            Object.keys(groupedItems).forEach(date => {
                const itemsOnDate = groupedItems[date];
                itemsOnDate.forEach(item => {
                    const isAssignedDay = item.jobID !== null && item.isSelfAssignPlaceholder !== true;
                    const itemStatus = item.status || 'N/A';
                    const isAttachmentField = field.isAttachment === true;
                    let isFieldEditable = false;
                    if (isAssignedDay && ['Draft', 'Rejected'].includes(itemStatus)) {
                        isFieldEditable = true;
                    }
                    if (!isAssignedDay && !isSubRole && (field.isLeave || field.key === 'daily_travel_allowance')) {
                        if (itemStatus === 'N/A' || ['Draft', 'Rejected'].includes(itemStatus)) {
                            isFieldEditable = true;
                        }
                    }
                    if (isOverallSubmitted) {
                        isFieldEditable = false;
                    }
                    const finalDisabledAttribute = isFieldEditable ? '' : 'disabled';
                    const cellClass = isFieldEditable ? '' : 'disabled-field';
                    if (isAttachmentField) {
                        const existingPaths = parseAttachmentPaths(item[field.key]);
                        const firstExisting = existingPaths[0] || null;
                        const safeFieldLabel = escapeAttribute(field.label);
                        const statusMessage = isFieldEditable ? 'No new files selected' : '';
                        const renderExistingList = () => {
                            if (!existingPaths.length) return '<div class="text-muted small">No previous receipts</div>';
                            return `<div class="d-flex flex-wrap gap-2 align-items-center existing-attachments-list">
                                ${existingPaths.map((p, idx) => {
                                const publicUrl = buildAttachmentPublicUrl(p);
                                const viewerUrl = buildAttachmentViewerUrl(p);
                                const isImg = /\.(jpe?g|png|webp|gif|bmp|svg)$/i.test((p.split('?')[0] || ''));
                                const previewType = isImg ? 'image' : 'iframe';
                                const previewSrc = isImg ? publicUrl : viewerUrl;
                                const label = formatFilenameForDisplay((p.split('/').pop() || `Receipt ${idx + 1}`), 22);
                                const thumb = isImg
                                    ? `<img src="${escapeAttribute(publicUrl)}" alt="${safeFieldLabel}" class="attachment-thumb" loading="lazy">`
                                    : `<span class="attachment-thumb-placeholder">FILE</span>`;
                                return `<div class="d-flex align-items-center gap-2 existing-attachment" data-attachment-path="${escapeAttribute(p)}">
                                                <button type="button"
                                                        class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-2"
                                                        data-preview-trigger="attachment"
                                                        data-preview-src="${escapeAttribute(previewSrc)}"
                                                        data-preview-type="${previewType}"
                                                        data-preview-title="${safeFieldLabel}">
                                                        ${thumb}<span class="small text-truncate" style="max-width: 140px;">${escapeHtml(label)}</span>
                                                </button>
                                                <button type="button"
                                                        class="btn btn-link text-danger p-0"
                                                        title="Remove"
                                                        data-action="remove-attachment"
                                                        data-attachment-path="${escapeAttribute(p)}">&times;</button>
                                            </div>`;
                            }).join('')}
                            </div>`;
                        };
                        rowsHtml += `<td class="${cellClass}">
                          <div class="attachment-wrapper d-flex flex-column gap-2">
                            ${renderExistingList()}
                            <div class="d-flex align-items-center gap-2">
                              <button type="button"
                                      class="btn btn-outline-primary btn-sm"
                                      ${finalDisabledAttribute}
                                      onclick="this.closest('.attachment-wrapper').querySelector('input[data-role=take-photo]').click()">
                                Take Photo
                              </button>
                              <button type="button"
                                      class="btn btn-outline-secondary btn-sm"
                                      ${finalDisabledAttribute}
                                      onclick="this.closest('.attachment-wrapper').querySelector('input[data-role=choose-file]').click()">
                                Choose Files
                              </button>
                            </div>
                            ${isFieldEditable ? `<div class="attachment-status small text-muted text-truncate" title="${statusMessage}">${statusMessage}</div>` : ''}
                            <input type="file"
                                   class="form-control form-control-sm d-none"
                                   data-role="take-photo"
                                   data-date="${date}"
                                   data-jobid="${item.jobID}"
                                   data-field="${field.uploadKey}"
                                   data-attachment="true"
                                   data-attachment-dirty="false"
                                   accept="image/*"
                                   capture="environment"
                                   multiple
                                   ${finalDisabledAttribute}
                                   onchange="handleAttachmentChange(this)">
                            <input type="file"
                                   class="form-control form-control-sm d-none"
                                   data-role="choose-file"
                                   data-date="${date}"
                                   data-jobid="${item.jobID}"
                                   data-field="${field.uploadKey}"
                                   data-attachment="true"
                                   data-attachment-dirty="false"
                                   accept="image/*"
                                   multiple
                                   ${finalDisabledAttribute}
                                   onchange="handleAttachmentChange(this)">
                          </div>
                        </td>`;
                        return;
                    }
                    let valueToDisplay;
                    if (field.key === 'meal_allowance') {
                        valueToDisplay = parseInt(item[field.key] || 0);
                    } else if (field.key === 'daily_travel_allowance') {
                        valueToDisplay = parseInt(item[field.key] || 0);
                    } else if (['parking_cost', 'other_reimbursable_expenses', 'site_allowance_1'].includes(field.key)) {
                        valueToDisplay = parseFloat(item[field.key] || 0).toFixed(2);
                    } else {
                        valueToDisplay = parseFloat(item[field.key] || 0).toFixed(1);
                    }
                    rowsHtml += `<td class="${cellClass}">
                    <input type="${field.type}"
                           class="form-control"
                           data-date="${date}"
                           data-jobid="${item.jobID}"
                           data-field="${field.key}"
                           data-item-id="${item.timesheet_item_id || 'new'}"
                           data-is-new="${item.timesheet_item_id ? 'false' : 'true'}"
                           value="${valueToDisplay}"
                           step="${field.step}"
                           min="${field.min}"
                           ${field.max ? `max="${field.max}"` : ''}
                           ${finalDisabledAttribute}
                           onchange="updateDailyTotals(); updateWeeklySummaryFromInputs();">
                </td>`;
                });
            });
            rowsHtml += `</tr>`;
        });
        return rowsHtml;
    }
    function restrictTotalHours(changedInput) {
        if (changedInput.dataset.attachment === 'true' || changedInput.type === 'file') return;
        const date = changedInput.getAttribute('data-date');
        const hourFields = [
            'regular_hours', 'overtime_1_5_hours', 'overtime_2_0_hours', 'travel_time_hours',
            'shift_allowance_30_hours', 'shift_allowance_100_hours'
        ];
        const leaveFields = ['roster_dayoff', 'annual_leave', 'sick_leave', 'school', 'public_holiday'];
        let totalHoursForDay = 0;
        document.querySelectorAll(`input[data-date="${date}"]`).forEach(input => {
            if (input.dataset.attachment === 'true' || input.type === 'file') return;
            const currentField = input.getAttribute('data-field');
            if (hourFields.includes(currentField) || leaveFields.includes(currentField)) {
                totalHoursForDay += parseFloat(input.value) || 0;
            }
        });
        if (totalHoursForDay > 24) {
            Swal.fire({
                icon: 'error',
                title: 'Invalid Hours',
                text: `Total hours (work + leave) for ${formatDate(date)} across all jobs cannot exceed 24 hours. Current total: ${totalHoursForDay.toFixed(1)} hours. Please adjust the hours.`,
                confirmButtonText: 'OK'
            });
            const currentValue = parseFloat(changedInput.value) || 0;
            const excess = totalHoursForDay - 24;
            changedInput.value = (currentValue - excess).toFixed(2);
            if (parseFloat(changedInput.value) < 0) {
                changedInput.value = 0;
            }
        }
    }
    function loadTimesheets(weekStart = null) {
        const userID = <?php echo json_encode($_SESSION['user_id'] ?? 0); ?>;
        const role = '<?php echo $_SESSION['user_role'] ?? ''; ?>';
        if (!userID || !role) {
            Swal.fire({
                icon: 'error',
                title: 'Authentication Error',
                text: 'User ID or role not found. Please log in again.',
                confirmButtonText: 'OK'
            });
            document.getElementById('timesheets-container').innerHTML = '<p class="text-center text-danger py-4">Authentication failed. Please log in.</p>';
            return;
        }
        const container = document.getElementById('timesheets-container');
        container.innerHTML = '<p class="text-center py-4"><div class="spinner-border text-primary" role="status"></div><div class="text-muted mt-2">Loading your weekly timesheet...</div></p>';
        clearSelfAssignPlaceholders();
        const payload = { userID: userID, role: role };
        if (weekStart) payload.weekStart = weekStart;
        fetch('../../operations/timesheet_operations.php?action=getTimesheets', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
            .then(response => {
                if (!response.ok) {
                    return response.json().then(errorData => {
                        throw new Error(errorData.message || 'Network response was not ok');
                    });
                }
                return response.json();
            })
            .then(data => {
                if (data.success && data.timesheets && data.timesheets.length > 0) {
                    unifiedTimesheet = data.timesheets[0];
                    renderUnifiedTimesheet();
                } else {
                    container.innerHTML = `<p class="text-center text-muted py-4">No assignments found for the selected week. ${data.message || ''}</p>`;
                    clearSelfAssignPlaceholders();
                    unifiedTimesheet = null;
                }
            })
            .catch(error => {
                console.error('Error loading timesheets:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to load timesheet data: ' + error.message,
                    confirmButtonText: 'OK'
                });
                container.innerHTML = '<p class="text-center text-danger py-4">Failed to load timesheet data. Please try again.</p>';
            });
    }
    function collectTimesheetPayload() {
        const result = { dataToSavePerJobAndDate: {}, attachmentInputs: [] };
        const table = document.getElementById('unifiedTimesheetTable');
        if (!table) return result;
        const inputs = table.querySelectorAll('input[data-field], textarea[data-field]');
        inputs.forEach(input => {
            const field = input.getAttribute('data-field');
            const date = input.getAttribute('data-date');
            const jobID = input.getAttribute('data-jobid');
            if (!field || !date || !jobID) return;
            const isSiteAllowanceField = field === 'site_allowance_1';
            const isAttachmentField = input.dataset.attachment === 'true';
            if (input.disabled && !isSiteAllowanceField) return;
            if (jobID && String(jobID).startsWith('self-')) return;
            if (!result.dataToSavePerJobAndDate[date]) {
                result.dataToSavePerJobAndDate[date] = {};
            }
            if (!result.dataToSavePerJobAndDate[date][jobID]) {
                const originalItem = unifiedTimesheet.items.find(item => item.work_date === date && item.jobID == jobID);
                const timesheetID = originalItem ? originalItem.timesheetID : null;
                result.dataToSavePerJobAndDate[date][jobID] = { timesheetID: timesheetID, values: {}, attachments: {} };
            }
            const entry = result.dataToSavePerJobAndDate[date][jobID];
            if (isAttachmentField) {
                // Capture kept existing paths
                const wrapper = input.closest('.attachment-wrapper');
                if (wrapper && !entry.values[field]) {
                    const kept = Array.from(wrapper.querySelectorAll('.existing-attachment[data-attachment-path]'))
                        .map(el => el.getAttribute('data-attachment-path'))
                        .filter(Boolean);
                    entry.values[field] = kept;
                }
                const files = Array.from(input.files || []);
                const isDirtyAttachment = input.dataset.attachmentDirty === 'true' || (!('attachmentDirty' in input.dataset) && files.length > 0);
                if (files.length && isDirtyAttachment) {
                    if (!entry.attachments[field]) {
                        entry.attachments[field] = [];
                    }
                    files.forEach(f => entry.attachments[field].push(f));
                    result.attachmentInputs.push(input);
                }
                return;
            }
            if (field === 'job_note') {
                entry.values[field] = input.value.trim();
                return;
            }
            let fieldValue = parseFloat(input.value);
            if (Number.isNaN(fieldValue)) fieldValue = 0;
            if (field === 'daily_travel_allowance') {
                fieldValue = fieldValue >= 1 ? 1 : 0;
                input.value = fieldValue.toString();
            } else if (field === 'meal_allowance') {
                fieldValue = Math.min(Math.max(Math.floor(fieldValue), 0), 5);
                input.value = fieldValue.toString();
            }
            entry.values[field] = fieldValue;
        });
        return result;
    }
    function saveTimesheetEntries({ mode = 'manual', showLoader = false, reloadOnSuccess = true } = {}) {
        if (!unifiedTimesheet) {
            const error = new Error('No timesheet loaded to save.');
            if (mode === 'manual') {
                Swal.fire('Error', error.message, 'error');
            }
            return Promise.reject(error);
        }
        const validation = validateTotalHoursPerDay();
        if (!validation.isValid) {
            if (mode === 'manual') {
                Swal.fire({ icon: 'error', title: 'Invalid Hours', text: validation.message, confirmButtonText: 'OK' });
            }
            return Promise.reject(new Error(validation.message));
        }
        const { dataToSavePerJobAndDate, attachmentInputs } = collectTimesheetPayload();
        const dates = Object.keys(dataToSavePerJobAndDate);
        if (dates.length === 0) {
            isTimesheetSaved = true;
            updateSubmitButtonState();
            return Promise.resolve({ message: 'No changes detected.' });
        }
        if (showLoader) {
            Swal.fire({
                title: 'Saving Timesheet...',
                text: 'Please wait',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });
        }
        const savePromises = [];
        dates.forEach(date => {
            const jobs = dataToSavePerJobAndDate[date];
            Object.keys(jobs).forEach(jobID => {
                const itemData = jobs[jobID];
                const hasValues = Object.keys(itemData.values).length > 0;
                const hasAttachments = Object.keys(itemData.attachments).length > 0;
                if (!hasValues && !hasAttachments) {
                    return;
                }
                const formData = new FormData();
                formData.append('workDate', date);
                formData.append('jobID', jobID);
                formData.append('timesheetData', JSON.stringify(itemData.values));
                if (itemData.timesheetID) {
                    formData.append('timesheetID', itemData.timesheetID);
                }
                Object.entries(itemData.attachments).forEach(([attachmentKey, files]) => {
                    const list = Array.isArray(files) ? files : [files];
                    list.forEach(file => formData.append(attachmentKey + '[]', file));
                });
                const promise = fetch('../../operations/timesheet_operations.php?action=saveTimesheetItem', {
                    method: 'POST',
                    body: formData
                })
                    .then(response => {
                        if (!response.ok) {
                            return response.json().then(errorData => {
                                throw new Error(errorData.message || 'Network response was not ok');
                            });
                        }
                        return response.json();
                    })
                    .then(result => {
                        if (!result.success) {
                            throw new Error(result.message || `Failed to save entry for ${formatDate(getDateFromIso(date))} (Job ID: ${jobID}).`);
                        }
                        return result;
                    });
                savePromises.push(promise);
            });
        });
        if (!savePromises.length) {
            if (showLoader) {
                Swal.close();
            }
            isTimesheetSaved = true;
            updateSubmitButtonState();
            return Promise.resolve({ message: 'Nothing to save.' });
        }
        return Promise.allSettled(savePromises)
            .then(results => {
                if (showLoader) {
                    Swal.close();
                }
                const failures = results.filter(res => res.status === 'rejected');
                if (failures.length > 0) {
                    if (mode === 'manual') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Partial Save Failed!',
                            html: `Some timesheet entries could not be saved.<br>${failures.map(f => f.reason.message).join('<br>')}`,
                            confirmButtonText: 'OK'
                        }).then(() => { loadTimesheets(unifiedTimesheet.week_start_date); });
                    }
                    const aggregatedMessage = failures.map(f => f.reason?.message || 'Unknown error').join('\n');
                    isTimesheetSaved = false;
                    updateSubmitButtonState();
                    return Promise.reject(new Error(aggregatedMessage));
                }
                isTimesheetSaved = true;
                updateSubmitButtonState();
                if (attachmentInputs.length) {
                    attachmentInputs.forEach(input => {
                        const fileNames = input.files ? Array.from(input.files).map(f => f.name) : [];
                        const fileName = fileNames[0] || '';
                        const wrapper = input.closest('.attachment-wrapper');
                        const statusEl = wrapper ? wrapper.querySelector('.attachment-status') : null;
                        if (statusEl) {
                            const formattedName = fileNames.length > 1
                                ? `${fileNames.length} files uploaded`
                                : formatFilenameForDisplay(fileName);
                            const statusText = fileNames.length ? `Uploaded: ${formattedName}` : 'Attachment saved';
                            statusEl.textContent = statusText;
                            statusEl.title = fileNames.join(', ') || statusText;
                            statusEl.classList.remove('text-warning');
                            statusEl.classList.add('text-muted');
                        }
                        input.dataset.attachmentDirty = 'false';
                        input.value = '';
                        if (wrapper) {
                            const siblingInputs = wrapper.querySelectorAll(`input[type="file"][data-field="${input.getAttribute('data-field')}"]`);
                            siblingInputs.forEach(sibling => {
                                sibling.dataset.attachmentDirty = 'false';
                                if (sibling !== input) {
                                    sibling.value = '';
                                }
                            });
                        }
                    });
                }
                if (mode === 'manual' && reloadOnSuccess) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Saved!',
                        text: 'All editable timesheet entries have been saved successfully.',
                        confirmButtonText: 'OK'
                    }).then(() => { loadTimesheets(unifiedTimesheet.week_start_date); });
                }
                return results;
            })
            .catch(error => {
                if (showLoader) {
                    Swal.close();
                }
                if (mode === 'manual') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An unexpected error occurred during save: ' + error.message,
                        confirmButtonText: 'OK'
                    });
                }
                isTimesheetSaved = false;
                updateSubmitButtonState();
                return Promise.reject(error);
            });
    }
    function saveWeeklyTimesheet() {
        return saveTimesheetEntries({ mode: 'manual', showLoader: true, reloadOnSuccess: true });
    }
    function submitAllTimesheets() {
        if (!unifiedTimesheet) {
            Swal.fire('Error', 'No timesheet loaded to submit.', 'error');
            return;
        }
        if (!isTimesheetSaved) {
            Swal.fire({ icon: 'warning', title: 'Save Required', text: 'Please save the timesheet before submitting.', confirmButtonText: 'OK' });
            return;
        }
        const validation = validateTotalHoursPerDay();
        if (!validation.isValid) {
            Swal.fire({ icon: 'error', title: 'Invalid Hours', text: validation.message, confirmButtonText: 'OK' });
            return;
        }
        Swal.fire({
            title: 'Are you sure?',
            text: 'This will submit all current week\'s editable timesheet entries. You cannot edit them once submitted.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, submit all!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (!result.isConfirmed) return;
            Swal.fire({
                title: 'Submitting Timesheets...',
                text: 'Please wait',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });
            const table = document.getElementById('unifiedTimesheetTable');
            const inputs = table.querySelectorAll('input[data-field]');
            const dataToSavePerJobAndDate = {};
            inputs.forEach(input => {
                const field = input.getAttribute('data-field');
                const isSiteAllowanceField = field === 'site_allowance_1';
                if (input.disabled && !isSiteAllowanceField) return;
                const date = input.getAttribute('data-date');
                const jobID = input.getAttribute('data-jobid');
                const isAttachmentField = input.dataset.attachment === 'true';
                const originalItem = unifiedTimesheet.items.find(item => item.work_date === date && item.jobID == jobID);
                const timesheetID = originalItem ? originalItem.timesheetID : null;
                if (!dataToSavePerJobAndDate[date]) dataToSavePerJobAndDate[date] = {};
                if (!dataToSavePerJobAndDate[date][jobID]) {
                    dataToSavePerJobAndDate[date][jobID] = { timesheetID: timesheetID, values: {}, attachments: {} };
                }
                if (isAttachmentField) {
                    if (input.files && input.files.length > 0) {
                        dataToSavePerJobAndDate[date][jobID].attachments[field] = input.files[0];
                    }
                } else {
                    let fieldValue = parseFloat(input.value) || 0;
                    if (field === 'daily_travel_allowance') {
                        fieldValue = fieldValue >= 1 ? 1 : 0;
                        input.value = fieldValue.toString();
                    } else if (field === 'meal_allowance') {
                        fieldValue = Math.min(Math.max(Math.floor(fieldValue), 0), 5);
                        input.value = fieldValue.toString();
                    }
                    dataToSavePerJobAndDate[date][jobID].values[field] = fieldValue;
                }
            });
            const savePromises = [];
            Object.keys(dataToSavePerJobAndDate).forEach(date => {
                Object.keys(dataToSavePerJobAndDate[date]).forEach(jobID => {
                    const itemData = dataToSavePerJobAndDate[date][jobID];
                    const tsIDForSave = itemData.timesheetID;
                    const formData = new FormData();
                    formData.append('workDate', date);
                    formData.append('jobID', jobID);
                    formData.append('timesheetData', JSON.stringify(itemData.values));
                    if (tsIDForSave) formData.append('timesheetID', tsIDForSave);
                    Object.entries(itemData.attachments).forEach(([attachmentKey, file]) => {
                        formData.append(attachmentKey, file);
                    });
                    savePromises.push(
                        fetch('../../operations/timesheet_operations.php?action=saveTimesheetItem', {
                            method: 'POST',
                            body: formData
                        }).then(response => {
                            if (!response.ok) {
                                return response.json().then(errorData => {
                                    throw new Error(errorData.message || 'Network response was not ok during pre-submission save');
                                });
                            }
                            return response.json();
                        })
                            .then(result => {
                                if (!result.success) {
                                    throw new Error(result.message || `Failed to save daily timesheet item before submission for ${date} (Job ID: ${jobID}).`);
                                }
                                return result.timesheetID;
                            })
                    );
                });
            });
            Promise.allSettled(savePromises)
                .then(results => {
                    const uniqueTimesheetsToSubmit = new Set();
                    let hasFailures = false;
                    results.forEach(res => {
                        if (res.status === 'fulfilled' && res.value !== null) {
                            const savedTimesheetID = res.value;
                            if (savedTimesheetID) {
                                uniqueTimesheetsToSubmit.add(savedTimesheetID);
                            } else {
                                hasFailures = true;
                                console.warn('Save fulfilled without a valid timesheetID', res.value);
                            }
                        } else if (res.status === 'rejected') {
                            hasFailures = true;
                            console.error('Save before submit failed for an item:', res.reason);
                        }
                    });
                    if (hasFailures) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Partial Save Failed!',
                            html: `Some daily entries failed to save or retrieve their Timesheet ID before submission. Please fix errors and try again.`,
                            confirmButtonText: 'OK'
                        }).then(() => { loadTimesheets(unifiedTimesheet.week_start_date); });
                        return;
                    }
                    if (uniqueTimesheetsToSubmit.size === 0) {
                        Swal.fire({
                            icon: 'info',
                            title: 'No Timesheets to Submit',
                            text: 'All assigned jobs for this week are already submitted or there are no editable entries.',
                            confirmButtonText: 'OK'
                        }).then(() => { loadTimesheets(unifiedTimesheet.week_start_date); });
                        return;
                    }
                    const submitPromises = Array.from(uniqueTimesheetsToSubmit).map(tsID =>
                        fetch('../../operations/timesheet_operations.php?action=submitTimesheet', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ timesheetID: tsID })
                        }).then(response => {
                            if (!response.ok) {
                                return response.json().then(errorData => {
                                    throw new Error(errorData.message || `Network response was not ok during submission for Timesheet ID ${tsID}`);
                                });
                            }
                            return response.json();
                        })
                            .then(result => {
                                if (!result.success) {
                                    throw new Error(result.message || `Failed to submit timesheet ID ${tsID}.`);
                                }
                                return result;
                            })
                    );
                    return Promise.allSettled(submitPromises);
                })
                .then(results => {
                    if (!results) return;
                    const failures = results.filter(res => res.status === 'rejected');
                    if (failures.length > 0) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Submission Failed!',
                            html: `Some timesheets could not be submitted:<br>${failures.map(f => f.reason.message).join('<br>')}`,
                            confirmButtonText: 'OK'
                        }).then(() => { loadTimesheets(unifiedTimesheet.week_start_date); });
                    } else {
                        Swal.fire({
                            icon: 'success',
                            title: 'Submitted!',
                            text: 'All assigned and editable timesheet entries for the week have been submitted.',
                            confirmButtonText: 'OK'
                        }).then(() => { loadTimesheets(unifiedTimesheet.week_start_date); });
                    }
                })
                .catch(error => {
                    console.error('Overall submission error:', error);
                    Swal.fire({ icon: 'error', title: 'Error', text: 'An unexpected error occurred during submission: ' + error.message, confirmButtonText: 'OK' });
                });
        });
    }
    function validateTotalHoursPerDay() {
        const table = document.getElementById('unifiedTimesheetTable');
        const hourFields = [
            'regular_hours',
            'overtime_1_5_hours',
            'overtime_2_0_hours',
            'travel_time_hours',
            'shift_allowance_30_hours',
            'shift_allowance_100_hours'
        ];
        const leaveFields = [
            'roster_dayoff',
            'annual_leave',
            'sick_leave',
            'school',
            'public_holiday'
        ];
        const dailyTotals = {};
        table.querySelectorAll('input[data-date][data-field]:not([disabled])').forEach(input => {
            if (input.dataset.attachment === 'true' || input.type === 'file') return;
            const date = input.getAttribute('data-date');
            const field = input.getAttribute('data-field');
            const value = parseFloat(input.value) || 0;
            if (hourFields.includes(field) || leaveFields.includes(field)) {
                if (!dailyTotals[date]) dailyTotals[date] = 0;
                dailyTotals[date] += value;
            }
        });
        for (const date of Object.keys(dailyTotals)) {
            if (dailyTotals[date] > 24) {
                return {
                    isValid: false,
                    message: `Total hours (work + leave) for ${formatDate(date)} across all jobs exceed 24 hours. Current total: ${dailyTotals[date].toFixed(1)} hours. Please adjust the hours.`
                };
            }
        }
        return { isValid: true };
    }
    // New Week Navigation Logic
    const AU_TZ = 'Australia/Sydney';
    function getAustralianDate() {
        const now = new Date();
        const options = { timeZone: AU_TZ, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit' };
        const formatter = new Intl.DateTimeFormat('en-US', options);
        const parts = formatter.formatToParts(now);
        let year, month, day;
        for (const part of parts) {
            if (part.type === 'year') year = part.value;
            if (part.type === 'month') month = part.value;
            if (part.type === 'day') day = part.value;
        }
        return new Date(`${year}-${month}-${day}T00:00:00`);
    }
    function navigateWeek(offset) {
        const weekSelector = document.getElementById('weekSelector');
        const today = getAustralianDate();
        const currentWeekStart = getWeekStart(formatISODate(today));
        const prevWeekDateObj = getDateFromIso(currentWeekStart);
        prevWeekDateObj.setDate(prevWeekDateObj.getDate() - 7);
        const prevWeekStart = formatISODate(prevWeekDateObj);
        const allowedWeeks = [currentWeekStart, prevWeekStart].sort().reverse();
        let newWeek = (offset === -1) ? prevWeekStart : currentWeekStart;
        if (!allowedWeeks.includes(newWeek)) return;
        localStorage.setItem('lastViewedWeek', newWeek);
        document.getElementById('weekSelector').value = newWeek;
        checkNavigationButtons(allowedWeeks, newWeek);
        loadTimesheets(newWeek);
    }
    function checkNavigationButtons(allowedWeeks, selectedWeek) {
        const currentWeekStart = allowedWeeks[0];
        const prevWeekStart = allowedWeeks[1];
        const prevBtn = document.getElementById('prevWeekBtn');
        const nextBtn = document.getElementById('nextWeekBtn');
        prevBtn.disabled = (selectedWeek === prevWeekStart);
        nextBtn.disabled = (selectedWeek === currentWeekStart);
        nextBtn.innerHTML = (selectedWeek === currentWeekStart)
            ? 'Current Week <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-right" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8z"/></svg>'
            : 'Current Week <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-right" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8z"/></svg>';
    }
    document.getElementById('prevWeekBtn').addEventListener('click', () => navigateWeek(-1));
    document.getElementById('nextWeekBtn').addEventListener('click', () => navigateWeek(1));
    document.addEventListener('DOMContentLoaded', () => {
        const today = getAustralianDate();
        const currentWeekStart = getWeekStart(formatISODate(today));
        const prevWeekDateObj = getDateFromIso(currentWeekStart);
        prevWeekDateObj.setDate(prevWeekDateObj.getDate() - 7);
        const prevWeekStart = formatISODate(prevWeekDateObj);
        const allowedWeeks = [currentWeekStart, prevWeekStart].sort().reverse();
        let initialWeek = currentWeekStart;
        const storedWeek = localStorage.getItem('lastViewedWeek');
        if (allowedWeeks.includes(storedWeek)) {
            initialWeek = storedWeek;
        } else {
            localStorage.setItem('lastViewedWeek', currentWeekStart);
        }
        document.getElementById('weekSelector').value = initialWeek;
        checkNavigationButtons(allowedWeeks, initialWeek);
        loadAvailableJobs();
        loadTimesheets(initialWeek);
    });
</script>