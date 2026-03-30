<?php include 'header.php'; ?>
<script src="https://code.jquery.com/jquery-3.7.0.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
    .rate-cell {
        position: relative;
        cursor: pointer;
    }
    .rate-cell .edit-icon {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        visibility: hidden;
        opacity: 0;
        transition: opacity 0.2s ease-in-out;
    }
    .rate-cell:hover .edit-icon {
        visibility: visible;
        opacity: 1;
    }
    tr.editing-row { background-color: var(--tblr-primary-lt) !important; }
    .editing-cell input { text-align: right; }
    .rate-cell.disabled { cursor: not-allowed; opacity: 0.6; }
    .rate-cell.disabled .edit-icon { display: none; }
    .attachment-wrapper {
        max-width: 150px;
        font-size: 0.75rem;
    }
    .attachment-preview-surface {
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .attachment-preview-media {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: 0.25rem;
        border: 1px solid #dee2e6;
        background-color: #f8f9fa;
        cursor: pointer;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
    }
    .attachment-preview-placeholder {
        width: 80px;
        height: 80px;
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
    .attachment-actions .btn-link {
        padding: 0;
        font-size: 0.8rem;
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
    .attachment-item {
        border: 1px solid #dee2e6;
        border-radius: 6px;
        padding: 6px 8px;
        background: #fff;
        max-width: 170px;
    }
    .attachment-file-name {
        max-width: 120px;
        display: inline-block;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .attachment-cell {
        white-space: normal !important;
    }
    .dual-scroll-wrapper {
        position: relative;
    }
    .dual-scrollbar {
        overflow-x: auto;
        overflow-y: hidden;
        height: 12px;
        margin-bottom: 0.5rem;
    }
    .dual-scrollbar::-webkit-scrollbar {
        height: 8px;
    }
    .dual-scrollbar::-webkit-scrollbar-thumb {
        background: #adb5bd;
        border-radius: 4px;
    }
    .dual-scrollbar::-webkit-scrollbar-track {
        background: #f1f3f5;
    }
    .dual-scrollbar-content {
        height: 1px;
    }
    .dual-scroll-main {
        overflow: auto;
        max-height: 60vh;
    }
    /* Sticky headers */
    #timesheetItemsTable thead th {
        position: sticky;
        top: 0;
        background-color: #fff;
        z-index: 3;
    }
    /* Sticky first column */
    #timesheetItemsTable th:nth-child(1),
    #timesheetItemsTable td:nth-child(1) {
        position: sticky;
        left: 0;
        background-color: #fff;
        z-index: 2;
    }
    /* Sticky second column */
    #timesheetItemsTable th:nth-child(2),
    #timesheetItemsTable td:nth-child(2) {
        position: sticky;
        left: var(--col1-width, 0px);
        background-color: #fff;
        z-index: 2;
    }
    /* Higher z-index for corner headers */
    #timesheetItemsTable thead th:nth-child(1),
    #timesheetItemsTable thead th:nth-child(2) {
        z-index: 4;
    }
</style>
<div class="page-header d-print-none">
    <div class="container-xl">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle" id="pagePretitle">Timesheet</div>
                <h2 class="page-title" id="timesheetTitle">Loading Timesheet...</h2>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <div class="btn-list">
                    <a href="javascript:history.back()" class="btn btn-primary d-none d-sm-inline-block">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-arrow-left" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l14 0" /><path d="M5 12l6 6" /><path d="M5 12l6 -6" /></svg>
                        Back
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="page-body">
    <div class="container-xl">
        <div class="card">
            <div class="card-body">
                <div id="action-bar" class="mb-4 border-bottom pb-4">
                    <div class="placeholder-glow">
                        <span class="placeholder col-2 me-2"></span>
                        <span class="placeholder col-2"></span>
                    </div>
                </div>
                <div id="details-container">
                    <div class="d-flex align-items-center mb-4">
                        <div class="d-flex align-items-center">
                            <span class="avatar avatar-xl me-3" id="employeeAvatar"></span>
                            <div>
                                <h3 class="m-0" id="employeeName">Loading...</h3>
                                <p class="text-muted m-0" id="weekStartDateDisplay">Week of...</p>
                            </div>
                        </div>
                        <div class="d-none d-lg-flex flex-grow-1 justify-content-end align-items-center gap-4">
                            <div class="text-center">
                                <div class="h3 mb-0" id="totalRegularOverall">0.00</div>
                                <div class="text-muted">Regular Hours</div>
                            </div>
                            <div class="text-center">
                                <div class="h3 mb-0" id="totalOvertimeOverall">0.00</div>
                                <div class="text-muted">Overtime Hours</div>
                            </div>
                            <div class="text-center">
                                <div class="h3 mb-0" id="totalExpensesOverall">$0.00</div>
                                <div class="text-muted">Total Expenses</div>
                            </div>
                        </div>
                        <div class="ms-auto" id="timesheetOverallStatus"></div>
                    </div>
                    <div class="row row-deck row-cards mb-4 d-lg-none">
                        <div class="col-sm-4 col-lg-4">
                            <div class="card card-sm">
                                <div class="card-body text-center">
                                    <div class="h3 mb-0" id="totalRegularOverall_sm">0.00</div>
                                    <div class="text-muted">Regular Hours</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4 col-lg-4">
                            <div class="card card-sm">
                                <div class="card-body text-center">
                                    <div class="h3 mb-0" id="totalOvertimeOverall_sm">0.00</div>
                                    <div class="text-muted">Overtime Hours</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4 col-lg-4">
                            <div class="card card-sm">
                                <div class="card-body text-center">
                                    <div class="h3 mb-0" id="totalExpensesOverall_sm">$0.00</div>
                                    <div class="text-muted">Total Expenses</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <h4 class="card-title mt-4 mb-3">Detailed Daily Entries</h4>
                    <div class="dual-scroll-wrapper" id="timesheetItemsScroll">
                        <div class="dual-scrollbar" aria-hidden="true">
                            <div class="dual-scrollbar-content"></div>
                        </div>
                        <div class="table-responsive dual-scroll-main">
                            <table class="table table-bordered table-striped" id="timesheetItemsTable">
                                <thead>
                                <tr>
                                    <th data-column-key="date"># Date</th> <!-- 1 -->
                                    <th data-column-key="job_name">Job Title</th> <!-- 2 -->
                                    <th data-column-key="status">Daily Status</th> <!-- 3 -->
                                    <th data-column-key="regular_hours">Regular Hours</th> <!-- 4 -->
                                    <th data-column-key="overtime_1_5_hours">OT 1.5 (Hours)</th> <!-- 5 -->
                                    <th data-column-key="overtime_2_0_hours" class="ot_2_0_header">OT 2.0 (Hours)</th> <!-- 6 -->
                                    <th data-column-key="travel_time_hours">Travel (Hours)</th> <!-- 7 -->
                                    <th data-column-key="shift_allowance_30_hours" id="shiftAllowance30Header">Shift Allowance 30% (Hours)</th> <!-- 8 -->
                                    <th data-column-key="shift_allowance_100_hours" id="shiftAllowance100Header">Shift Allowance 100% (Hours)</th> <!-- 9 -->
                                    <th data-column-key="roster_dayoff" class="leave_header">Roster Day Off (Hours)</th> <!-- 10 -->
                                    <th data-column-key="annual_leave" class="leave_header">Annual Leave (Hours)</th> <!-- 11 -->
                                    <th data-column-key="sick_leave" class="leave_header">Sick Leave (Hours)</th> <!-- 12 -->
                                    <th data-column-key="school" class="leave_header">School (Hours)</th> <!-- 13 -->
                                    <th data-column-key="public_holiday" class="leave_header">Public Holiday (Hours)</th> <!-- 14 -->
                                    <th data-column-key="parking_cost">Parking Cost (AUD)</th> <!-- 15 -->
                                    <th data-column-key="parking_receipt">Parking Receipt</th> <!-- 16 -->
                                    <th data-column-key="other_reimbursable_expenses">Other Expenses (AUD)</th> <!-- 17 -->
                                    <th data-column-key="other_expense_receipt">Other Expenses Receipt</th> <!-- 18 -->
                                    <th data-column-key="daily_travel_allowance">Daily Travel Allowance (Units)</th> <!-- 19 -->
                                    <th data-column-key="travel_kilometers">Travel Kilometers</th> <!-- 20 -->
                                    <th data-column-key="meal_allowance">Meal Allowance (Units)</th> <!-- 21 -->
                                    <th data-column-key="site_allowance_1">Site Allowance (Hours)</th> <!-- 22 -->
                                </tr>
                                </thead>
                                <tbody id="timesheetItemsBody">
                                <tr><td colspan="22" class="text-center text-muted">Loading daily entries...</td></tr>
                                </tbody>
                                <tfoot>
                                <tr class="table-active">
                                    <th data-column-key="meta_totals_label" colspan="3" class="text-end">Totals for Week:</th>
                                    <th data-column-key="regular_hours" id="totalRegular">0.00</th> <!-- 4 -->
                                    <th data-column-key="overtime_1_5_hours" id="totalOvertime1_5">0.00</th> <!-- 5 -->
                                    <th data-column-key="overtime_2_0_hours" id="totalOvertime2_0">0.00</th> <!-- 6 -->
                                    <th data-column-key="travel_time_hours" id="totalTravel">0.00</th> <!-- 7 -->
                                    <th data-column-key="shift_allowance_30_hours" id="totalShiftAllowance30">0.00</th> <!-- 8 -->
                                    <th data-column-key="shift_allowance_100_hours" id="totalShiftAllowance100">0.00</th><!-- 9 -->
                                    <th data-column-key="roster_dayoff" id="totalRosterDayOff">0.00</th> <!--10-->
                                    <th data-column-key="annual_leave" id="totalAnnualLeave">0.00</th> <!--11-->
                                    <th data-column-key="sick_leave" id="totalSickLeave">0.00</th> <!--12-->
                                    <th data-column-key="school" id="totalSchool">0.00</th> <!--13-->
                                    <th data-column-key="public_holiday" id="totalPublicHoliday">0.00</th> <!--14-->
                                    <th data-column-key="parking_cost" id="totalParking">$0.00</th> <!--15-->
                                    <th data-column-key="parking_receipt" class="text-muted">-</th> <!--16-->
                                    <th data-column-key="other_reimbursable_expenses" id="totalOtherExpenses">$0.00</th> <!--17-->
                                    <th data-column-key="other_expense_receipt" class="text-muted">-</th> <!--18-->
                                    <th data-column-key="daily_travel_allowance" id="totalDailyTravelAllowance">0</th> <!--19-->
                                    <th data-column-key="travel_kilometers" id="totalTravelKilometers">0.00</th> <!--20-->
                                    <th data-column-key="meal_allowance" id="totalMealAllowance">0</th> <!--21-->
                                    <th data-column-key="site_allowance_1" id="totalSiteAllowance1">0.00</th> <!--22-->
                                </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    <div class="row row-deck row-cards mt-5 align-items-stretch">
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
                                    <h3 class="card-title">Weekly Expenses</h3>
                                </div>
                                <div class="card-body">
                                    <canvas id="weeklyCurrencyChart" style="max-height: 300px;"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div id="error-container" class="text-center text-danger" style="display: none;"></div>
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
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const urlParams = new URLSearchParams(window.location.search);
            const userID = urlParams.get('user_id');
            const weekStart = urlParams.get('week_start');
            const sessionUserRole = '<?php echo $_SESSION['user_role'] ?? ''; ?>';
            let weeklyHoursChartInstance = null;
            let weeklyCurrencyChartInstance = null;
            let timesheetIDsForWeek = [];
            let companyID = null;
            let currentEditingCell = null;
            let currentTimesheetRole = null;
            // statuses that lock editing for non-admins (admins bypass entirely)
            const LOCKED_STATUSES = new Set(['Rejected', 'ProcessedForPO']);
            const isAdminUser = sessionUserRole === 'Admin';
            // Allowed numeric fields we want to TOTAL for Subcontractor/SubEmployee
            const SUB_ALLOWED_NUMERIC_FIELDS = new Set([
                'regular_hours',
                'overtime_1_5_hours',
                'travel_time_hours',
                'shift_allowance_30_hours', // shown as "Shift Hours"
                'parking_cost',
                'other_reimbursable_expenses',
                'meal_allowance',
                'site_allowance_1'
            ]);
            const ALL_COLUMN_KEYS = [
                'date',
                'job_name',
                'status',
                'regular_hours',
                'overtime_1_5_hours',
                'overtime_2_0_hours',
                'travel_time_hours',
                'shift_allowance_30_hours',
                'shift_allowance_100_hours',
                'roster_dayoff',
                'annual_leave',
                'sick_leave',
                'school',
                'public_holiday',
                'parking_cost',
                'parking_receipt',
                'other_reimbursable_expenses',
                'other_expense_receipt',
                'daily_travel_allowance',
                'travel_kilometers',
                'meal_allowance',
                'site_allowance_1'
            ];
            const SUB_ALLOWED_COLUMN_KEYS = new Set([
                'date',
                'job_name',
                'status',
                'regular_hours',
                'overtime_1_5_hours',
                'travel_time_hours',
                'shift_allowance_30_hours',
                'parking_cost',
                'parking_receipt',
                'other_reimbursable_expenses',
                'other_expense_receipt',
                'meal_allowance',
                'site_allowance_1'
            ]);
            function setColumnVisibilityForRole(role) {
                const isSub = (role === 'SubEmployee' || role === 'Subcontractor');
                const allowedKeys = isSub ? SUB_ALLOWED_COLUMN_KEYS : null;
                ALL_COLUMN_KEYS.forEach(key => {
                    const visible = !isSub || allowedKeys.has(key);
                    document.querySelectorAll(`[data-column-key="${key}"]`).forEach(cell => {
                        cell.style.display = visible ? '' : 'none';
                    });
                });
            }
            const Toast = Swal.mixin({
                toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, timerProgressBar: true,
                didOpen: (toast) => { toast.addEventListener('mouseenter', Swal.stopTimer); toast.addEventListener('mouseleave', Swal.resumeTimer); }
            });
            const IMAGE_ATTACHMENT_REGEX = /\.(jpe?g|png|webp|gif|bmp|svg)$/i;
            function escapeAttribute(value) {
                if (typeof value !== 'string') return '';
                return value
                    .replace(/&/g, '&amp;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;');
            }
            function escapeHtml(value) {
                if (typeof value !== 'string') return '';
                return value
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }
            function formatJobNote(note) {
                if (!note) {
                    return '<span class="text-muted">No note</span>';
                }
                return `<span class="text-wrap">${escapeHtml(String(note)).replace(/\n/g, '<br>')}</span>`;
            }
            function normalizeUploadPath(filePath) {
                if (typeof filePath !== 'string') return '';
                return filePath.trim().replace(/\\/g, '/').replace(/^(\.\.\/)+/, '').replace(/^\/+/, '');
            }
            function buildAttachmentViewerUrl(filePath) {
                if (!filePath) return null;
                try {
                    const normalized = normalizeUploadPath(filePath);
                    const withoutUploads = normalized.startsWith('uploads/') ? normalized.slice(8) : normalized;
                    return new URL(`../components/attachment_viewer.php?file=${encodeURIComponent(withoutUploads)}`, window.location.href).toString();
                } catch (error) {
                    console.error('Failed to build attachment viewer URL:', error);
                    return `../components/attachment_viewer.php?file=${encodeURIComponent(filePath)}`;
                }
            }
            function buildAttachmentPublicUrl(filePath) {
                if (!filePath) return null;
                const normalized = normalizeUploadPath(filePath);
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
            function renderAttachmentCell(path, label = 'Attachment') {
                const safeLabel = escapeHtml(label || 'Attachment');
                const attachments = parseAttachmentPaths(path);
                if (!attachments.length) {
                    return `<div class="text-muted small">No attachment</div>`;
                }
                const itemsHtml = attachments.map((p, idx) => {
                    const publicUrl = buildAttachmentPublicUrl(p);
                    const viewerUrl = buildAttachmentViewerUrl(p);
                    const isImage = IMAGE_ATTACHMENT_REGEX.test((p.split('?')[0] || ''));
                    const previewType = isImage ? 'image' : 'iframe';
                    const previewSrc = isImage ? publicUrl : viewerUrl;
                    const displayLabel = `Receipt ${idx + 1}`;
                    const thumbHtml = isImage
                        ? `<img src="${escapeAttribute(publicUrl)}" alt="${safeLabel}" class="attachment-thumb" loading="lazy">`
                        : `<span class="attachment-thumb-placeholder">FILE</span>`;
                    return `<div class="d-flex align-items-center gap-2 attachment-item">
                                    ${thumbHtml}
                                    <div class="d-flex flex-column">
                                        <button type="button"
                                                class="btn btn-link p-0 text-start"
                                                data-preview-trigger="attachment"
                                                data-preview-src="${escapeAttribute(previewSrc)}"
                                                data-preview-type="${previewType}"
                                                data-preview-title="${safeLabel}">
                                            <span class="small">Preview</span>
                                        </button>
                                        ${publicUrl ? `<a class="small" href="${escapeAttribute(publicUrl)}" target="_blank" rel="noopener">Open file</a>` : ''}
                                    </div>
                                </div>`;
                }).join('');
                return `<div class="d-flex flex-column gap-2 attachment-cell">${itemsHtml}</div>`;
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
            function initDualScrollbar(wrapper) {
                const el = typeof wrapper === 'string' ? document.querySelector(wrapper) : wrapper;
                if (!el) return;
                const topBar = el.querySelector('.dual-scrollbar');
                const bottomBar = el.querySelector('.dual-scroll-main');
                const filler = el.querySelector('.dual-scrollbar-content');
                const table = bottomBar ? (bottomBar.querySelector('table') || bottomBar) : null;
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
            function setupStickyColumns() {
                const table = document.getElementById('timesheetItemsTable');
                if (!table) return;
                const firstTh = table.querySelector('thead th:first-child');
                if (firstTh) {
                    const col1Width = firstTh.offsetWidth;
                    table.style.setProperty('--col1-width', `${col1Width}px`);
                }
            }
            function formatDateDisplay(dateString) {
                if (!dateString) return 'N/A';
                const date = new Date(dateString + 'T00:00:00');
                return date.toLocaleDateString('en-AU', { year: 'numeric', month: 'long', day: 'numeric' });
            }
            function getInitials(name) {
                if (typeof name !== 'string' || !name) return 'N/A';
                const parts = name.trim().split(' ');
                return parts.length > 1 ? parts[0][0].toUpperCase() + parts[parts.length - 1][0].toUpperCase() : parts[0][0].toUpperCase();
            }
            function getStatusBadge(status) {
                let badgeClass = 'bg-secondary-lt';
                switch (status) {
                    case 'Submitted': badgeClass = 'bg-yellow-lt'; break;
                    case 'Approved': badgeClass = 'bg-green-lt'; break;
                    case 'Rejected': badgeClass = 'bg-red-lt'; break;
                    case 'ProcessedForPayroll': badgeClass = 'bg-blue-lt'; break;
                    case 'ProcessedForPO': badgeClass = 'bg-info-lt'; break;
                    default: badgeClass = 'bg-secondary-lt';
                }
                return `<span class="badge ${badgeClass}">${status}</span>`;
            }
            // ------- REAL-TIME SUMS DIRECTLY FROM DOM (and filtered for Sub roles) -------
            function getSumsFromDOM(role) {
                const sums = {
                    regular_hours: 0, overtime_1_5_hours: 0, overtime_2_0_hours: 0, travel_time_hours: 0,
                    parking_cost: 0, other_reimbursable_expenses: 0, roster_dayoff: 0, annual_leave: 0,
                    sick_leave: 0, school: 0, public_holiday: 0, shift_allowance_30_hours: 0, shift_allowance_100_hours: 0,
                    daily_travel_allowance: 0, meal_allowance: 0, travel_kilometers: 0, site_allowance_1: 0
                };
                const isSub = (role === 'SubEmployee' || role === 'Subcontractor');
                document.querySelectorAll('#timesheetItemsBody td.rate-cell').forEach(td => {
                    const field = td.dataset.fieldType;
                    if (!field) return;
                    // If Sub roles: total ONLY the allowed numeric fields
                    if (isSub && !SUB_ALLOWED_NUMERIC_FIELDS.has(field)) return;
                    const val = parseFloat(td.dataset.value || '0');
                    if (Number.isFinite(val) && Object.prototype.hasOwnProperty.call(sums, field)) {
                        sums[field] += val;
                    }
                });
                // Derived fields
                sums.totalRegularHours = sums.regular_hours;
                sums.totalOvertime1_5_hours = sums.overtime_1_5_hours;
                sums.totalOvertime2_0_hours = sums.overtime_2_0_hours;
                sums.totalOvertimeHours = sums.overtime_1_5_hours + sums.overtime_2_0_hours;
                sums.totalTravelTimeHours = sums.travel_time_hours;
                sums.totalParkingCost = sums.parking_cost;
                sums.totalOtherReimbursableExpenses = sums.other_reimbursable_expenses;
                sums.totalSiteAllowance1 = sums.site_allowance_1;
                sums.totalRosterDayoff = sums.roster_dayoff;
                sums.totalAnnualLeave = sums.annual_leave;
                sums.totalSickLeave = sums.sick_leave;
                sums.totalSchool = sums.school;
                sums.totalPublicHoliday = sums.public_holiday;
                sums.totalShiftAllowance30 = sums.shift_allowance_30_hours;
                sums.totalShiftAllowance100 = sums.shift_allowance_100_hours;
                sums.totalDailyTravelAllowance = sums.daily_travel_allowance;
                sums.totalMealAllowance = sums.meal_allowance;
                sums.totalTravelKilometers = sums.travel_kilometers;
                // Cards: currency-only
                sums.totalExpensesCurrency = sums.parking_cost + sums.other_reimbursable_expenses;
                return sums;
            }
            function applyFooterFromDOM(role) {
                const s = getSumsFromDOM(role);
                // Footer (currency with $, others plain)
                const setText = (id, value, currency=false, integer=false, suffix='') => {
                    const el = document.getElementById(id);
                    if (!el) return;
                    const numericValue = Number.isFinite(value) ? value : 0;
                    let formatted = '';
                    if (currency) formatted = `$${numericValue.toFixed(2)}`;
                    else if (integer) formatted = Number.isInteger(numericValue) ? `${numericValue}` : numericValue.toFixed(2);
                    else formatted = numericValue.toFixed(2);
                    el.textContent = `${formatted}${suffix}`;
                };
                setText('totalRegular', s.regular_hours);
                setText('totalOvertime1_5', s.overtime_1_5_hours);
                setText('totalOvertime2_0', s.overtime_2_0_hours);
                setText('totalTravel', s.travel_time_hours);
                setText('totalShiftAllowance30', s.shift_allowance_30_hours);
                setText('totalShiftAllowance100', s.shift_allowance_100_hours);
                setText('totalRosterDayOff', s.roster_dayoff);
                setText('totalAnnualLeave', s.annual_leave);
                setText('totalSickLeave', s.sick_leave);
                setText('totalSchool', s.school);
                setText('totalPublicHoliday', s.public_holiday);
                setText('totalParking', s.parking_cost, true);
                setText('totalOtherExpenses', s.other_reimbursable_expenses, true);
                setText('totalDailyTravelAllowance', s.daily_travel_allowance, false, true);
                setText('totalTravelKilometers', s.travel_kilometers);
                setText('totalMealAllowance', s.meal_allowance, false, true);
                setText('totalSiteAllowance1', s.site_allowance_1, false, false, ' hrs');
                // Cards
                document.getElementById('totalRegularOverall').textContent = (s.totalRegularHours || 0).toFixed(2);
                document.getElementById('totalOvertimeOverall').textContent = (s.totalOvertimeHours || 0).toFixed(2);
                document.getElementById('totalExpensesOverall').textContent = `$${(s.totalExpensesCurrency || 0).toFixed(2)}`;
                document.getElementById('totalRegularOverall_sm').textContent = (s.totalRegularHours || 0).toFixed(2);
                document.getElementById('totalOvertimeOverall_sm').textContent = (s.totalOvertimeHours || 0).toFixed(2);
                document.getElementById('totalExpensesOverall_sm').textContent = `$${(s.totalExpensesCurrency || 0).toFixed(2)}`;
            }
            function renderHoursChartFromDOM(role) {
                const s = getSumsFromDOM(role);
                const ctx = document.getElementById('weeklyHoursChart');
                if (weeklyHoursChartInstance) weeklyHoursChartInstance.destroy();
                const isSub = (role === 'SubEmployee' || role === 'Subcontractor' || role === 'LabourEmployee');
                const labels = ['Regular Hours', 'OT 1.5 Hours', 'Travel Hours'];
                const values = [s.totalRegularHours, s.totalOvertime1_5_hours, s.totalTravelTimeHours];
                // For Sub roles, NO OT 2.0, NO leave bucket in the chart
                if (!isSub) {
                    labels.splice(2, 0, 'OT 2.0 Hours');
                    values.splice(2, 0, s.totalOvertime2_0_hours);
                    const leaveSum = s.totalRosterDayoff + s.totalAnnualLeave + s.totalSickLeave + s.totalSchool + s.totalPublicHoliday;
                    if (leaveSum > 0) { labels.push('Leave Hours'); values.push(leaveSum); }
                }
                labels.push('Site Allowance Hours');
                values.push(s.totalSiteAllowance1);
                weeklyHoursChartInstance = new Chart(ctx, {
                    type: 'bar',
                    data: { labels, datasets: [{ label: 'Total Hours for the Week', data: values }] },
                    options: {
                        responsive: true, maintainAspectRatio: false,
                        scales: { y: { beginAtZero: true, title: { display: true, text: 'Hours' } } },
                        plugins: { legend: { display: false },
                            tooltip: { callbacks: { label: (c) => `${c.label}: ${parseFloat(c.raw).toFixed(1)} hours` } } }
                    }
                });
            }
            function renderCurrencyChartFromDOM() {
                const s = getSumsFromDOM(currentTimesheetRole);
                const ctx = document.getElementById('weeklyCurrencyChart');
                if (weeklyCurrencyChartInstance) weeklyCurrencyChartInstance.destroy();
                const cats = [
                    { label: 'Parking Cost', value: s.totalParkingCost },
                    { label: 'Other Expenses', value: s.totalOtherReimbursableExpenses }
                ].filter(x => x.value > 0);
                if (cats.length === 0) {
                    ctx.style.display = 'none';
                    const parentDiv = ctx.closest('.card-body');
                    let msg = parentDiv.querySelector('.no-chart-data-message');
                    if (!msg) {
                        msg = document.createElement('p');
                        msg.className = 'text-center text-muted py-4 no-chart-data-message';
                        msg.textContent = 'No expenses recorded for this week.';
                        parentDiv.appendChild(msg);
                    }
                    return;
                } else {
                    ctx.style.display = 'block';
                    const parentDiv = ctx.closest('.card-body');
                    const msg = parentDiv.querySelector('.no-chart-data-message');
                    if (msg) msg.remove();
                }
                weeklyCurrencyChartInstance = new Chart(ctx, {
                    type: 'doughnut',
                    data: { labels: cats.map(c => c.label), datasets: [{ label: 'Amount', data: cats.map(c => c.value) }] },
                    options: {
                        responsive: true, maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'right' },
                            tooltip: {
                                callbacks: {
                                    label: (c) => {
                                        const label = c.label || '';
                                        const v = parseFloat(c.raw) || 0;
                                        const total = c.dataset.data.reduce((a,b)=>a+b,0);
                                        const pct = total ? ((v/total)*100).toFixed(1) : '0.0';
                                        return `${label}: $${v.toFixed(2)} (${pct}%)`;
                                    }
                                }
                            }
                        }
                    }
                });
            }
            function updateAllFromDOM(role) {
                applyFooterFromDOM(role);
                renderHoursChartFromDOM(role);
                renderCurrencyChartFromDOM();
            }
            function switchToEditMode(cell) {
                if (currentEditingCell && currentEditingCell !== cell) saveEdit(currentEditingCell);
                currentEditingCell = cell;
                const rawValue = cell.dataset.value || '0';
                const fieldType = cell.dataset.fieldType;
                cell.classList.add('editing-cell');
                let stepAttr = '0.01';
                let maxAttr = '';
                if (fieldType === 'meal_allowance' || fieldType === 'daily_travel_allowance') {
                    stepAttr = '1';
                }
                if (fieldType === 'daily_travel_allowance') {
                    maxAttr = ' max="1"';
                } else if (fieldType === 'meal_allowance') {
                    maxAttr = ' max="5"';
                }
                cell.innerHTML = `<input type="number" step="${stepAttr}" min="0"${maxAttr} class="form-control form-control-sm" value="${rawValue}">`;
                const input = cell.querySelector('input');
                input.focus(); input.select();
                input.addEventListener('keydown', function(e){
                    if (e.key === 'Enter') { e.preventDefault(); input.blur(); }
                    else if (e.key === 'Escape') { e.preventDefault(); cancelEdit(cell); }
                });
                input.addEventListener('blur', function(){ saveEdit(cell); });
                cell.closest('tr').classList.add('editing-row');
            }
            function exitEditMode(cell, newValue = null) {
                if (!cell) return;
                cell.classList.remove('editing-cell');
                if (newValue !== null && Number.isFinite(newValue)) {
                    cell.dataset.value = newValue.toString();
                }
                const fieldType = cell.dataset.fieldType;
                const currencyFields = ['parking_cost','other_reimbursable_expenses'];
                const hourFields = ['site_allowance_1'];
                const unitFields = ['meal_allowance', 'daily_travel_allowance'];
                const val = parseFloat(cell.dataset.value || '0') || 0;
                let formatted;
                if (currencyFields.includes(fieldType)) formatted = `$${val.toFixed(2)}`;
                else if (hourFields.includes(fieldType)) formatted = `${val.toFixed(2)} hrs`;
                else if (unitFields.includes(fieldType)) formatted = Number.isInteger(val) ? `${val}` : val.toFixed(2);
                else formatted = val.toFixed(2);
                const icon = `<svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-pencil edit-icon" width="18" height="18" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 20h4l10.5 -10.5a2.828 2.828 0 1 0 -4 -4l-10.5 10.5v4" /><path d="M13.5 6.5l4 4" /></svg>`;
                cell.innerHTML = cell.classList.contains('disabled') ? `${formatted}` : `${formatted}${icon}`;
                const row = cell.closest('tr'); if (row) row.classList.remove('editing-row');
                currentEditingCell = null;
            }
            function cancelEdit(cell) {
                if (!cell || !cell.classList.contains('editing-cell')) return;
                exitEditMode(cell);
                Toast.fire({ icon: 'info', title: 'Edit canceled.' });
            }
            function saveEdit(cell) {
                const input = cell.querySelector('input');
                const inputValue = input ? input.value.trim() : '';
                const fieldType = cell.dataset.fieldType;
                const tr = cell.closest('tr');
                const timesheetID = tr ? tr.dataset.timesheetId : null;
                const workDate = tr ? tr.dataset.workDate : null;
                if (!timesheetID || !fieldType || !workDate || inputValue === '') {
                    Swal.fire('Error', 'Missing required data: timesheet ID, field type, work date, or value.', 'error');
                    cancelEdit(cell); return;
                }
                let parsedValue = parseFloat(inputValue);
                if (!Number.isFinite(parsedValue) || parsedValue < 0) {
                    Swal.fire('Error', 'Please enter a valid non-negative number.', 'error');
                    cancelEdit(cell); return;
                }
                if (fieldType === 'daily_travel_allowance') {
                    parsedValue = parsedValue >= 1 ? 1 : 0;
                } else if (fieldType === 'meal_allowance') {
                    parsedValue = Math.floor(parsedValue);
                    if (parsedValue > 5) {
                        Swal.fire('Error', 'Meal allowance cannot exceed 5 units per day.', 'error');
                        cancelEdit(cell); return;
                    }
                }
                const formData = new FormData();
                formData.append('action', 'update_timesheet_item');
                formData.append('timesheetID', timesheetID);
                formData.append('fieldType', fieldType);
                formData.append('value', parsedValue);
                formData.append('workDate', workDate);
                $.ajax({
                    url: '../../operations/timesheet_operations.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            exitEditMode(cell, parsedValue);
                            updateAllFromDOM(currentTimesheetRole); // recompute from visible fields
                            Swal.fire('Success', response.message || 'Timesheet item updated successfully.', 'success');
                        } else {
                            Swal.fire('Error', response.message || 'Failed to save changes.', 'error');
                            cancelEdit(cell);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX error:', status, error, xhr.responseText);
                        Swal.fire('Error', 'Failed to communicate with the server. Check console for details.', 'error');
                        cancelEdit(cell);
                    }
                });
            }
            function fetchAndDisplayTimesheetDetails() {
                if (!userID || !weekStart) { showError('Missing user ID or week start date in the URL.'); return; }
                const url = `../../operations/timesheet_operations.php?action=get_weekly_timesheet_details&user_id=${userID}&week_start=${encodeURIComponent(weekStart)}`;
                fetch(url)
                    .then(r => r.json())
                    .then(data => {
                        if (data.success && data.details) {
                            const details = data.details;
                            companyID = details.companyID;
                            const uniqueTs = new Set();
                            if (details.items && details.items.length) details.items.forEach(i => uniqueTs.add(i.timesheetID));
                            timesheetIDsForWeek = Array.from(uniqueTs);
                            details.allItemsProcessedForPO = details.items.length > 0 && details.items.every(i => i.status === 'ProcessedForPO');
                            populateTimesheetDetails(details);
                            populateActionButtons(details);
                            currentTimesheetRole = details.role;
                            updateAllFromDOM(details.role);
                        } else {
                            showError(data.message || 'Could not retrieve timesheet details.');
                        }
                    })
                    .catch(err => { console.error('Fetch Error:', err); showError('An error occurred while fetching data: ' + err.message); });
            }
            function populateTimesheetDetails(details) {
                document.querySelectorAll('.placeholder-glow').forEach(el => el.remove());
                document.querySelectorAll('.placeholder').forEach(el => el.classList.remove('placeholder'));
                const employeeFullName = `${details.first_name} ${details.last_name}`;
                document.getElementById('timesheetTitle').textContent = `${employeeFullName}'s Timesheet`;
                document.getElementById('employeeName').textContent = employeeFullName;
                const role = details.role;
                const isSub = (role === 'SubEmployee' || role === 'Subcontractor');
                // Headings: Shift column label for Sub roles
                const shift30Header = document.getElementById('shiftAllowance30Header');
                const shift100Header = document.getElementById('shiftAllowance100Header');
                if (shift30Header) shift30Header.textContent = isSub ? 'Shift Hours' : 'Shift Allowance 30% (Hours)';
                if (shift100Header) shift100Header.textContent = 'Shift Allowance 100% (Hours)';
                document.getElementById('weekStartDateDisplay').textContent = `Week starting ${formatDateDisplay(details.week_start_date)}`;
                document.getElementById('timesheetOverallStatus').innerHTML = getStatusBadge(details.status);
                const avatar = document.getElementById('employeeAvatar');
                if (details.profile_picture) avatar.style.backgroundImage = `url('../../uploads/avatars/${details.profile_picture}')`;
                else avatar.textContent = getInitials(employeeFullName);
                const itemsBody = document.getElementById('timesheetItemsBody');
                itemsBody.innerHTML = '';
                if (details.items && details.items.length > 0) {
                    const editIconSvg = `<svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-pencil edit-icon" width="18" height="18" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 20h4l10.5 -10.5a2.828 2.828 0 1 0 -4 -4l-10.5 10.5v4" /><path d="M13.5 6.5l4 4" /></svg>`;
                    const fmtMoney = (v) => {
                        const n = parseFloat(v);
                        if (!isFinite(n)) return '<span class="text-secondary">N/A</span>';
                        return `$${n.toFixed(2)}`;
                    };
                    const fmtPlain = (v) => {
                        const n = parseFloat(v);
                        if (!isFinite(n)) return '0.00';
                        return n.toFixed(2);
                    };
                    const fmtUnits = (v) => {
                        const n = parseFloat(v);
                        if (!isFinite(n)) return '0';
                        return Number.isInteger(n) ? `${n}` : n.toFixed(2);
                    };
                    const fmtHours = (v) => {
                        const n = parseFloat(v);
                        if (!isFinite(n)) return '0.00 hrs';
                        return `${n.toFixed(2)} `;
                    };
                    const fmtReceipt = (path, label) => renderAttachmentCell(path, label);
                    details.items.forEach(item => {
                        const row = document.createElement('tr');
                        row.dataset.timesheetId = item.timesheetID;
                        row.dataset.workDate = item.work_date;
                        row.dataset.status = item.status || 'N/A';
                        const isLocked = !isAdminUser && LOCKED_STATUSES.has(item.status);
                        if (isLocked) row.dataset.editLocked = '1';
                        const iconIfEditable = isLocked ? '' : editIconSvg;
                        const cellCls = `rate-cell${isLocked ? ' disabled' : ''}`;
                        const workDate = new Date(item.work_date + 'T00:00:00').toLocaleDateString('en-US', { weekday: 'long', month: 'short', day: 'numeric' });
                        const itemStatus = item.status ? getStatusBadge(item.status) : 'N/A';
                        const jobNote = formatJobNote(item.job_note);
                        row.innerHTML = `
                                <td data-column-key="date">${workDate}</td>
                                <td data-column-key="job_name">${item.job_name || 'N/A'}</td>
                                <td data-column-key="status">${itemStatus}</td>
                                <td data-column-key="regular_hours" class="${cellCls}" data-field-type="regular_hours" data-value="${item.regular_hours || 0}">${fmtPlain(item.regular_hours)}${iconIfEditable}</td>
                                <td data-column-key="overtime_1_5_hours" class="${cellCls}" data-field-type="overtime_1_5_hours" data-value="${item.overtime_1_5_hours || 0}">${fmtPlain(item.overtime_1_5_hours)}${iconIfEditable}</td>
                                <td data-column-key="overtime_2_0_hours" class="${cellCls}" data-field-type="overtime_2_0_hours" data-value="${item.overtime_2_0_hours || 0}">${fmtPlain(item.overtime_2_0_hours)}${iconIfEditable}</td>
                                <td data-column-key="travel_time_hours" class="${cellCls}" data-field-type="travel_time_hours" data-value="${item.travel_time_hours || 0}">${fmtPlain(item.travel_time_hours)}${iconIfEditable}</td>
                                <td data-column-key="shift_allowance_30_hours" class="${cellCls}" data-field-type="shift_allowance_30_hours" data-value="${item.shift_allowance_30_hours || 0}">${fmtPlain(item.shift_allowance_30_hours)}${iconIfEditable}</td>
                                <td data-column-key="shift_allowance_100_hours" class="${cellCls}" data-field-type="shift_allowance_100_hours" data-value="${item.shift_allowance_100_hours || 0}">${fmtPlain(item.shift_allowance_100_hours)}${iconIfEditable}</td>
                                <td data-column-key="roster_dayoff" class="${cellCls}" data-field-type="roster_dayoff" data-value="${item.roster_dayoff || 0}">${fmtPlain(item.roster_dayoff)}${iconIfEditable}</td>
                                <td data-column-key="annual_leave" class="${cellCls}" data-field-type="annual_leave" data-value="${item.annual_leave || 0}">${fmtPlain(item.annual_leave)}${iconIfEditable}</td>
                                <td data-column-key="sick_leave" class="${cellCls}" data-field-type="sick_leave" data-value="${item.sick_leave || 0}">${fmtPlain(item.sick_leave)}${iconIfEditable}</td>
                                <td data-column-key="school" class="${cellCls}" data-field-type="school" data-value="${item.school || 0}">${fmtPlain(item.school)}${iconIfEditable}</td>
                                <td data-column-key="public_holiday" class="${cellCls}" data-field-type="public_holiday" data-value="${item.public_holiday || 0}">${fmtPlain(item.public_holiday)}${iconIfEditable}</td>
                                <td data-column-key="parking_cost" class="${cellCls}" data-field-type="parking_cost" data-value="${item.parking_cost || 0}">${fmtMoney(item.parking_cost)}${iconIfEditable}</td>
                                <td data-column-key="parking_receipt">${fmtReceipt(item.parking_receipt_path, 'Parking Receipt')}</td>
                                <td data-column-key="other_reimbursable_expenses" class="${cellCls}" data-field-type="other_reimbursable_expenses" data-value="${item.other_reimbursable_expenses || 0}">${fmtMoney(item.other_reimbursable_expenses)}${iconIfEditable}</td>
                                <td data-column-key="other_expense_receipt">${fmtReceipt(item.other_expense_receipt_path, 'Other Expenses Receipt')}</td>
                                <td data-column-key="daily_travel_allowance" class="${cellCls}" data-field-type="daily_travel_allowance" data-value="${item.daily_travel_allowance || 0}">${fmtUnits(item.daily_travel_allowance)}${iconIfEditable}</td>
                                <td data-column-key="travel_kilometers" class="${cellCls}" data-field-type="travel_kilometers" data-value="${item.travel_kilometers || 0}">${fmtPlain(item.travel_kilometers)}${iconIfEditable}</td>
                                <td data-column-key="meal_allowance" class="${cellCls}" data-field-type="meal_allowance" data-value="${item.meal_allowance || 0}">${fmtUnits(item.meal_allowance)}${iconIfEditable}</td>
                                <td data-column-key="site_allowance_1" class="${cellCls}" data-field-type="site_allowance_1" data-value="${item.site_allowance_1 || 0}">${fmtHours(item.site_allowance_1)}${iconIfEditable}</td>
                            `;
                        itemsBody.appendChild(row);
                        const noteRow = document.createElement('tr');
                        noteRow.className = 'table-light job-note-row';
                        noteRow.innerHTML = `<td colspan="22"><strong>Job Note:</strong> ${jobNote}</td>`;
                        itemsBody.appendChild(noteRow);
                    });
                    setColumnVisibilityForRole(role);
                } else {
                    itemsBody.innerHTML = '<tr><td colspan="22" class="text-center">No work items recorded for this week.</td></tr>';
                    setColumnVisibilityForRole(role);
                }
                initDualScrollbar(document.getElementById('timesheetItemsScroll'));
                setupStickyColumns();
            }
            function populateActionButtons(details) {
                const actionBar = document.getElementById('action-bar');
                actionBar.innerHTML = '';
                const isPastOrCurrentWeek = new Date() >= new Date(details.week_start_date + 'T00:00:00');
                const role = details.role;
                const allItemsProcessedForPO = details.allItemsProcessedForPO || false;
                const sessRole = '<?php echo $_SESSION['user_role'] ?? ''; ?>';
                if (isPastOrCurrentWeek) {
                    if (allItemsProcessedForPO) {
                        actionBar.innerHTML = `<div class="alert alert-info mb-0">This timesheet has been processed on a Purchase Order.</div>`;
                        return;
                    }
                    switch (details.status) {
                        case 'Submitted':
                            if (sessRole === 'Admin' || sessRole === 'Manager' || sessRole === 'Subcontractor') {
                                if (sessRole === 'Admin' || sessRole === 'Manager' || (sessRole === 'Subcontractor' && (role === 'SubEmployee' || role === 'Subcontractor'))) {
                                    actionBar.innerHTML = `
                                            <button class="btn btn-success me-2" onclick="handleUpdateStatus('Approved')">Approve</button>
                                            <button class="btn btn-danger" onclick="handleReject()">Reject</button>
                                        `;
                                } else {
                                    actionBar.innerHTML = `<div class="alert alert-info mb-0">Timesheet submitted and awaiting review.</div>`;
                                }
                            } else {
                                actionBar.innerHTML = `<div class="alert alert-info mb-0">Timesheet submitted and awaiting review.</div>`;
                            }
                            break;
                        case 'Approved':
                            if (role === 'DirectEmployee') {
                                actionBar.innerHTML = `<button class="btn btn-primary" onclick="handleProcessPayroll()">Process for Payroll</button>`;
                            } else if (role === 'SubEmployee' || role === 'Subcontractor' || role === 'Admin') {
                                actionBar.innerHTML = `<button class="btn btn-primary" onclick="handleGeneratePO()">Generate Purchase Order</button>`;
                            } else {
                                actionBar.innerHTML = `<div class="alert alert-info mb-0">Timesheet Approved. No further action required.</div>`;
                            }
                            break;
                        case 'Rejected':
                            actionBar.innerHTML = `<div class="alert alert-danger mb-0"><strong>Rejected:</strong> ${details.rejection_reason || 'No reason provided.'}</div>`;
                            break;
                        case 'ProcessedForPayroll':
                            actionBar.innerHTML = `<div class="alert alert-success mb-0">This timesheet has been processed for payroll.</div>`;
                            break;
                        case 'ProcessedForPO':
                            actionBar.innerHTML = `<div class="alert alert-info mb-0">This timesheet has been processed on a Purchase Order.</div>`;
                            break;
                        default:
                            actionBar.innerHTML = `<div class="alert alert-secondary mb-0">No actions available.</div>`;
                    }
                } else {
                    actionBar.innerHTML = `<div class="alert alert-info mb-0">Future week. Actions available once the week begins.</div>`;
                }
            }
            window.handleGeneratePO = function() {
                Swal.fire({
                    title: 'Generate Purchase Order?',
                    text: "This will generate a Purchase Order for this timesheet. This cannot be undone.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, generate it!',
                    showLoaderOnConfirm: true,
                    preConfirm: () => {
                        const formData = new FormData();
                        const isAdmin = (sessionUserRole === 'Admin');
                        const isTimesheetForAdmin = (currentTimesheetRole === 'Admin');
                        const action = (isAdmin && (isTimesheetForAdmin || currentTimesheetRole === 'DirectEmployee')) ? 'generate_po_admin' : 'generate_po';
                        formData.append('action', action);
                        if (action === 'generate_po') {
                            formData.append('company_id', companyID);
                        }
                        formData.append('week_start', weekStart);
                        timesheetIDsForWeek.forEach(tsId => formData.append('timesheet_ids[]', tsId));
                        return fetch('../../operations/po_operations.php', { method: 'POST', body: formData })
                            .then(res => res.json())
                            .then(data => { if (!data.success) throw new Error(data.message); return data; });
                    },
                    allowOutsideClick: () => !Swal.isLoading()
                }).then((result) => {
                    if (result.isConfirmed) {
                        location.reload();
                    }
                });
            }
            window.handleProcessPayroll = function() {
                Swal.fire({
                    title: 'Are you sure?',
                    text: "This will process this user's timesheet for the next pay run. This action cannot be undone.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, process it!',
                    showLoaderOnConfirm: true,
                    preConfirm: () => {
                        const formData = new FormData();
                        formData.append('action', 'process_weekly_payroll');
                        formData.append('userID', userID);
                        formData.append('week_start', weekStart);
                        return fetch('../../operations/timesheet_operations.php', { method: 'POST', body: formData })
                            .then(res => res.json())
                            .then(data => { if (!data.success) throw new Error(data.message); return data; });
                    },
                    allowOutsideClick: () => !Swal.isLoading()
                }).then((result) => {
                    if (result.isConfirmed) Swal.fire('Processed!', 'Timesheet has been processed for payroll.', 'success').then(() => location.reload());
                });
            }
            window.handleUpdateStatus = function(status, reason = null) {
                const formData = new FormData();
                formData.append('action', 'update_weekly_status');
                formData.append('userID', userID);
                formData.append('week_start', weekStart);
                formData.append('status', status);
                if (reason) formData.append('rejection_reason', reason);
                fetch('../../operations/timesheet_operations.php', { method: 'POST', body: formData })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) Swal.fire('Success!', data.message, 'success').then(() => location.reload());
                        else Swal.fire('Error!', data.message || 'An unknown error occurred.', 'error');
                    })
                    .catch(err => { console.error('Update Status Error:', err); Swal.fire('Error!', 'Network error or server issue.', 'error'); });
            }
            window.handleReject = function() {
                Swal.fire({
                    title: 'Reject Timesheet',
                    input: 'textarea',
                    inputLabel: 'Please provide a reason for rejection:',
                    inputPlaceholder: 'Type your reason here...',
                    showCancelButton: true,
                    confirmButtonText: 'Submit Rejection',
                    confirmButtonColor: '#d33',
                    preConfirm: (reason) => { if (!reason) Swal.showValidationMessage('A reason is required to reject a timesheet.'); return reason; }
                }).then((result) => { if (result.isConfirmed) handleUpdateStatus('Rejected', result.value); });
            }
            function showError(message) {
                document.getElementById('details-container').style.display = 'none';
                document.getElementById('action-bar').style.display = 'none';
                const err = document.getElementById('error-container');
                err.textContent = message;
                err.style.display = 'block';
                document.getElementById('timesheetTitle').textContent = 'Error';
            }
            // Edit handling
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
            const attachmentPreviewModalEl = document.getElementById('attachmentPreviewModal');
            if (attachmentPreviewModalEl) {
                attachmentPreviewModalEl.addEventListener('hidden.bs.modal', () => {
                    const contentEl = document.getElementById('attachmentPreviewContent');
                    if (contentEl) contentEl.innerHTML = '';
                });
            }
            document.getElementById('timesheetItemsBody').addEventListener('click', function(event) {
                const clickedCell = event.target.closest('.rate-cell');
                if (!clickedCell) return;
                const row = clickedCell.closest('tr');
                const isCellDisabled = clickedCell.classList.contains('disabled');
                const isRowLocked = row && row.dataset.editLocked === '1';
                if (!isAdminUser && (isCellDisabled || isRowLocked)) {
                    Toast.fire({ icon: 'info', title: 'This entry is not editable in its current status.' });
                    return;
                }
                if (!clickedCell.classList.contains('editing-cell')) switchToEditMode(clickedCell);
            });
            document.addEventListener('click', function(event) {
                if (currentEditingCell) {
                    const input = currentEditingCell.querySelector('input');
                    if (input && !currentEditingCell.contains(event.target) && event.target !== input) {
                        saveEdit(currentEditingCell);
                    }
                }
            });
            window.addEventListener('resize', setupStickyColumns);
            fetchAndDisplayTimesheetDetails();
        });
    </script>
    <?php include '../components/footer.php'; ?>
