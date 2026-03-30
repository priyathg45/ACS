<?php
include_once('header.php');

$availableSuperAdmins = ['andrew', 'other'];
$currentSuperAdmin = strtolower($_SESSION['super_admin'] ?? '');
$defaultSuperadminFilter = in_array($currentSuperAdmin, $availableSuperAdmins, true) ? $currentSuperAdmin : 'all';
?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <style>
        /* Custom styles to augment Tabler */
        .user-list-item {
            cursor: grab;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .user-list-item.is-selected {
            background-color: var(--tblr-yellow);
            color: white !important;
            border-color: var(--tblr-yellow);
        }
        .user-list-item.is-selected .text-muted {
            color: white !important;
        }
        .user-list-item.is-selected .assigned-user-avatar {
            box-shadow: 0 0 0 2px var(--tblr-yellow);
            border-color: var(--tblr-yellow);
        }

        .user-list-item.is-dragging {
            opacity: 0.7;
        }

        .user-avatar,
        .assigned-user-avatar {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background-size: cover;
            background-position: center;
            background-color: var(--tblr-primary-lt);
            color: var(--tblr-primary);
            font-weight: 600;
            text-transform: uppercase;
            overflow: hidden;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            margin-right: 1rem;
            border: 2px solid var(--tblr-primary);
        }

        .user-avatar::after,
        .assigned-user-avatar::after {
            content: attr(data-initials);
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }

        .user-avatar.has-photo::after,
        .assigned-user-avatar.has-photo::after {
            opacity: 0;
        }

        .job-card.is-over {
            border: 2px dashed var(--tblr-yellow);
            background-color: var(--tblr-yellow-lt);
        }

        .unassigned-zone {
            border: 2px dashed var(--tblr-border-color);
            border-radius: var(--tblr-border-radius);
            padding: 1.5rem;
            text-align: center;
            color: var(--tblr-secondary);
            transition: all 0.3s ease;
        }

        .unassigned-zone.is-over {
            border-color: var(--tblr-yellow);
            background-color: var(--tblr-yellow-lt);
            color: var(--tblr-body-color);
        }

        .leave-assignment-zone {
            border: 2px dashed var(--tblr-border-color);
            border-radius: var(--tblr-border-radius);
            padding: 1.5rem;
            min-height: 180px;
            transition: all 0.3s ease;
        }

        .leave-assignment-zone.is-over {
            border-color: var(--tblr-yellow);
            background-color: var(--tblr-yellow-lt);
        }

        .leave-assignment-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
            align-content: start;
        }

        .leave-assignment-item {
            padding: 0.75rem 1rem;
            border: 1px solid var(--tblr-border-color);
            border-radius: var(--tblr-border-radius);
     
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            min-height: 88px;
            cursor: grab;
        }

        .leave-assignment-placeholder,
        .leave-assignment-empty {
            grid-column: 1 / -1;
            text-align: center;
        }

        .leave-assignment-hint {
            color: var(--tblr-secondary);
        }

        .day-selection-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.5rem;
        }

        @media (min-width: 576px) {
            .day-selection-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (min-width: 768px) {
            .day-selection-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }

        .schedule-day-option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 0.75rem;
            border: 1px solid var(--tblr-border-color);
            border-radius: var(--tblr-border-radius);
            background-color: white;
            cursor: pointer;
            transition: border-color 0.2s ease, background-color 0.2s ease;
        }

        .schedule-day-option.is-selected {
            border-color: var(--tblr-primary);
            background-color: var(--tblr-primary-lt);
        }

        .schedule-day-option.is-disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .schedule-day-option input {
            margin: 0;
        }

        .schedule-day-name {
            font-weight: 600;
            display: block;
        }

        .schedule-day-details {
            display: flex;
            flex-direction: column;
            line-height: 1.1;
        }

        .day-selection-actions {
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
            margin-top: 0.5rem;
        }

        .owner-filter-group {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .owner-filter-group .form-check {
            margin-bottom: 0;
        }

        .page-header-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            justify-content: flex-start;
        }

        .page-header-actions .header-control {
            flex: 1 1 260px;
        }

        .header-control {
            border: 1px solid var(--tblr-border-color);
            border-radius: var(--tblr-border-radius);
            background-color: var(--tblr-card-bg, #fff);
            padding: 0.75rem 1rem;
        }

        .header-control-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--tblr-secondary);
            margin-bottom: 0.35rem;
            display: block;
        }

        .header-date-nav {
            width: 100%;
        }

        @media (max-width: 575.98px) {
            .header-date-nav {
                flex-wrap: wrap;
            }
        }

        .employee-role-tabs {
            display: flex;
            flex-wrap: wrap;
            border-bottom: 1px solid var(--tblr-border-color);
            gap: 0.5rem;
        }

        .employee-role-tabs .nav-link {
            border: 1px solid transparent;
            border-radius: var(--tblr-border-radius) var(--tblr-border-radius) 0 0;
            color: var(--tblr-secondary);
            padding: 0.5rem 1rem;
            transition: color 0.2s ease, border-color 0.2s ease, background-color 0.2s ease;
        }

        .employee-role-tabs .nav-link:not(.active) {
            background-color: transparent;
        }

        .employee-role-tabs .nav-link:not(.active):hover {
            color: var(--tblr-primary);
        }

        .employee-role-tabs .nav-link.active {
            color: var(--tblr-body-color);
            background-color: var(--tblr-card-bg, #fff);
            border-color: var(--tblr-border-color) var(--tblr-border-color) var(--tblr-card-bg, #fff);
            border-bottom-color: var(--tblr-card-bg, #fff);
            box-shadow: 0 -1px 0 var(--tblr-card-bg, #fff), inset 0 1px 0 rgba(255, 255, 255, 0.6);
            margin-bottom: -1px;
        }



        .assigned-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 8px;
            font-size: 0.75rem;
            margin-left: 8px;
        }

        .sticky-list {
            max-height: calc(100vh - 300px);
            overflow-y: auto;
        }

        .flatpickr-input {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid var(--tblr-border-color);
            border-radius: var(--tblr-border-radius);
        }

        .assigned-users-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .assigned-placeholder {
            flex-basis: 100%;
            text-align: center;
            color: var(--tblr-secondary);
        }

        #leaveSelectedUsers {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        #leaveSelectedUsers .badge {
            margin: 0;
        }

        .assigned-user-row {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .assigned-user-avatar {
            width: 48px;
            height: 48px;
            border: 2px solid var(--tblr-primary);
            cursor: pointer;
            padding: 0;
        }

        .assigned-user-avatar:focus-visible {
            outline: 2px solid var(--tblr-primary);
            outline-offset: 2px;
        }

        .assigned-user-badge {
            position: absolute;
            bottom: -4px;
            right: -4px;
            font-size: 0.6rem;
            padding: 2px 6px;
        }

        .assigned-user-tooltip {
            position: absolute;
            bottom: calc(100% + 8px);
            left: 50%;
            transform: translate(-50%, 4px);
            background-color: rgba(15, 23, 42, 0.9);
            color: white;
            padding: 0.35rem 0.5rem;
            border-radius: var(--tblr-border-radius);
            font-size: 0.75rem;
            line-height: 1.1;
            white-space: nowrap;
            pointer-events: none;
            opacity: 0;
            transition: opacity 0.2s ease, transform 0.2s ease;
            box-shadow: 0 8px 16px rgba(15, 23, 42, 0.25);
            z-index: 5;
        }

        .assigned-user-tooltip-name {
            font-weight: 600;
            margin-bottom: 2px;
        }

        .assigned-user-tooltip-time {
            font-size: 0.7rem;
            color: rgba(255, 255, 255, 0.85);
        }

        .assigned-user-row:hover .assigned-user-tooltip,
        .assigned-user-row:focus-within .assigned-user-tooltip {
            opacity: 1;
            transform: translate(-50%, 0);
        }

        .date-nav-container {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .date-nav-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            padding: 0;
        }

        .job-card .card-title:hover {
            background-color: var(--tblr-light);
        }
        .job-card .card-title a {
            text-decoration: none !important;
            color: inherit;
            display: block;
        }

        .drag-preview {
            background: var(--tblr-primary);
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            position: absolute;
            pointer-events: none;
        }
    </style>

    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-3 align-items-center flex-column flex-lg-row">
                <div class="col flex-grow-1">
                    <h2 class="page-title">
                        Schedule: Active Jobs
                    </h2>
                    <div class="text-secondary mt-1">Manage and schedule your crew for all pending and in-progress jobs.</div>
                </div>
                <div class="col-auto">
                    <div class="page-header-actions">
                        <div class="header-control">
                            <span class="header-control-label">Schedule Date</span>
                            <div class="date-nav-container header-date-nav">
                                <button class="btn btn-icon btn-sm btn-outline-primary date-nav-btn" id="prevDayBtn" title="Previous Day" aria-label="Go to previous day">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M15 18l-6-6 6-6"></path>
                                    </svg>
                                </button>
                                <input type="text" class="form-control flatpickr-input" id="scheduleDate">
                                <button class="btn btn-icon btn-sm btn-outline-primary date-nav-btn" id="nextDayBtn" title="Next Day" aria-label="Go to next day">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M9 18l6-6-6-6"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div class="header-control">
                            <span class="header-control-label">Assignable Crew</span>
                            <div class="owner-filter-group" id="ownerFilterGroup">
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="superadminFilter" id="superadminAll" value="all" <?php echo $defaultSuperadminFilter === 'all' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="superadminAll">All</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="superadminFilter" id="superadminAndrew" value="andrew" <?php echo $defaultSuperadminFilter === 'andrew' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="superadminAndrew">Andrew</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="superadminFilter" id="superadminother" value="other" <?php echo $defaultSuperadminFilter === 'other' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="superadminother">Other</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            <div class="row g-4">
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="card-title mb-3">Assignable Crew</h4>
                            <div id="unassignedZone" class="unassigned-zone mb-3 d-none">
                                Drop here to unassign user
                            </div>
                            <div class="mb-3">
                                <input type="text" id="userSearchInput" class="form-control" placeholder="Search users...">
                            </div>
                            <div class="mb-3">
                                <div class="nav nav-tabs employee-role-tabs" id="employeeRoleTabs" role="tablist" aria-label="Filter employees by role">
                                    <button type="button" class="nav-link active" data-role="all" aria-pressed="true">All</button>
                                    <button type="button" class="nav-link" data-role="DirectEmployee" aria-pressed="false">Direct</button>
                                    <button type="button" class="nav-link" data-role="Admin" aria-pressed="false">Admins</button>
                                    <button type="button" class="nav-link" data-role="SubEmployee" aria-pressed="false">Subs Employees</button>
                                    <button type="button" class="nav-link" data-role="LabourEmployee" aria-pressed="false">Labour</button>
                                    <button type="button" class="nav-link" data-role="Subcontractor" aria-pressed="false">Subcontractors</button>
                                </div>
                            </div>
                            <div id="userList" class="user-list-container sticky-list sticky-top">
                                <div class="d-flex justify-content-center py-4">
                                    <div class="spinner-border text-primary" role="status"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-9">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="card-title" id="jobsForDateTitle">All Pending and In-Progress Jobs</h4>
                            <div id="jobList" class="row g-3 row-cols-1 row-cols-md-3">
                                <div class="d-flex justify-content-center py-4">
                                    <div class="spinner-border text-primary" role="status"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card mt-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h4 class="card-title mb-0">Leave Assignments</h4>
                                <span class="badge bg-yellow-lt text-yellow" id="leaveAssignmentSummary">No leave scheduled</span>
                            </div>
                            <div id="leaveAssignmentZone" class="leave-assignment-zone">
                                <div class="leave-assignment-hint text-center">Drag crew members here to assign leave for the selected day.</div>
                                <div id="leaveAssignmentsList" class="mt-3 leave-assignment-grid"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal modal-blur fade" id="jobModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="jobModalTitle">Set Schedule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="assignUserForm">
                        <div class="mb-3">
                            <label for="startTime" class="form-label">Start Time:</label>
                            <input type="text" class="form-control flatpickr-input" id="startTime" placeholder="HH:MM" required>
                        </div>
                        <div class="mb-3">
                            <label for="endTime" class="form-label">End Time:</label>
                            <input type="text" class="form-control flatpickr-input" id="endTime" placeholder="HH:MM" required>
                        </div>
                        <div class="mb-3" id="daySelectionContainer">
                            <label class="form-label">Apply To Days</label>
                            <div class="day-selection-grid">
                                <label class="schedule-day-option">
                                    <input type="checkbox" class="form-check-input schedule-day-checkbox" data-day-index="0">
                                    <span class="schedule-day-details">
                                    <span class="schedule-day-name">Mon</span>
                                    <small class="schedule-day-date text-muted d-block"></small>
                                </span>
                                </label>
                                <label class="schedule-day-option">
                                    <input type="checkbox" class="form-check-input schedule-day-checkbox" data-day-index="1">
                                    <span class="schedule-day-details">
                                    <span class="schedule-day-name">Tue</span>
                                    <small class="schedule-day-date text-muted d-block"></small>
                                </span>
                                </label>
                                <label class="schedule-day-option">
                                    <input type="checkbox" class="form-check-input schedule-day-checkbox" data-day-index="2">
                                    <span class="schedule-day-details">
                                    <span class="schedule-day-name">Wed</span>
                                    <small class="schedule-day-date text-muted d-block"></small>
                                </span>
                                </label>
                                <label class="schedule-day-option">
                                    <input type="checkbox" class="form-check-input schedule-day-checkbox" data-day-index="3">
                                    <span class="schedule-day-details">
                                    <span class="schedule-day-name">Thu</span>
                                    <small class="schedule-day-date text-muted d-block"></small>
                                </span>
                                </label>
                                <label class="schedule-day-option">
                                    <input type="checkbox" class="form-check-input schedule-day-checkbox" data-day-index="4">
                                    <span class="schedule-day-details">
                                    <span class="schedule-day-name">Fri</span>
                                    <small class="schedule-day-date text-muted d-block"></small>
                                </span>
                                </label>
                                <label class="schedule-day-option">
                                    <input type="checkbox" class="form-check-input schedule-day-checkbox" data-day-index="5">
                                    <span class="schedule-day-details">
                                    <span class="schedule-day-name">Sat</span>
                                    <small class="schedule-day-date text-muted d-block"></small>
                                </span>
                                </label>
                                <label class="schedule-day-option">
                                    <input type="checkbox" class="form-check-input schedule-day-checkbox" data-day-index="6">
                                    <span class="schedule-day-details">
                                    <span class="schedule-day-name">Sun</span>
                                    <small class="schedule-day-date text-muted d-block"></small>
                                </span>
                                </label>
                            </div>
                            <div class="day-selection-actions">
                                <button type="button" class="btn btn-link p-0" id="clearJobDaySelection">Clear all</button>
                            </div>
                            <small class="text-muted" id="daySelectionHint">Select one or more days within this week.</small>
                        </div>
                        <div class="mb-3 form-check" id="bulkAssignContainer" style="display: none;">
                            <input type="checkbox" class="form-check-input" id="bulkAssign" checked>
                            <label class="form-check-label" for="bulkAssign">Apply these times to all selected users</label>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="assignUserButton">Save</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal modal-blur fade" id="leaveModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="leaveModalTitle">Assign Leave</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="leaveAssignmentForm">
                        <div class="mb-3">
                            <label class="form-label">Leave Type</label>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-check">
                                        <input class="form-check-input" type="radio" name="leaveType" id="leaveTypeRoster" value="Roster Day Off" checked>
                                        <span class="form-check-label" for="leaveTypeRoster">Roster Day Off</span>
                                    </label>
                                </div>
                                <div class="col-6">
                                    <label class="form-check">
                                        <input class="form-check-input" type="radio" name="leaveType" id="leaveTypeAnnual" value="Annual Leave">
                                        <span class="form-check-label" for="leaveTypeAnnual">Annual Leave</span>
                                    </label>
                                </div>
                                <div class="col-6">
                                    <label class="form-check">
                                        <input class="form-check-input" type="radio" name="leaveType" id="leaveTypeSick" value="Sick Leave">
                                        <span class="form-check-label" for="leaveTypeSick">Sick Leave</span>
                                    </label>
                                </div>
                                <div class="col-6">
                                    <label class="form-check">
                                        <input class="form-check-input" type="radio" name="leaveType" id="leaveTypeSchool" value="School">
                                        <span class="form-check-label" for="leaveTypeSchool">School</span>
                                    </label>
                                </div>
                                <div class="col-6">
                                    <label class="form-check">
                                        <input class="form-check-input" type="radio" name="leaveType" id="leaveTypePublicHoliday" value="Public Holiday">
                                        <span class="form-check-label" for="leaveTypePublicHoliday">Public Holiday</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="leaveStartTime" class="form-label">Start Time</label>
                                <input type="text" class="form-control flatpickr-input" id="leaveStartTime" placeholder="HH:MM" required>
                            </div>
                            <div class="col-md-6">
                                <label for="leaveEndTime" class="form-label">End Time</label>
                                <input type="text" class="form-control flatpickr-input" id="leaveEndTime" placeholder="HH:MM" required>
                            </div>
                        </div>
                        <div class="mb-3 mt-3" id="leaveDaySelectionContainer">
                            <label class="form-label">Apply To Days</label>
                            <div class="day-selection-grid">
                                <label class="schedule-day-option">
                                    <input type="checkbox" class="form-check-input leave-day-checkbox" data-day-index="0">
                                    <span class="schedule-day-details">
                                    <span class="schedule-day-name">Mon</span>
                                    <small class="schedule-day-date text-muted d-block"></small>
                                </span>
                                </label>
                                <label class="schedule-day-option">
                                    <input type="checkbox" class="form-check-input leave-day-checkbox" data-day-index="1">
                                    <span class="schedule-day-details">
                                    <span class="schedule-day-name">Tue</span>
                                    <small class="schedule-day-date text-muted d-block"></small>
                                </span>
                                </label>
                                <label class="schedule-day-option">
                                    <input type="checkbox" class="form-check-input leave-day-checkbox" data-day-index="2">
                                    <span class="schedule-day-details">
                                    <span class="schedule-day-name">Wed</span>
                                    <small class="schedule-day-date text-muted d-block"></small>
                                </span>
                                </label>
                                <label class="schedule-day-option">
                                    <input type="checkbox" class="form-check-input leave-day-checkbox" data-day-index="3">
                                    <span class="schedule-day-details">
                                    <span class="schedule-day-name">Thu</span>
                                    <small class="schedule-day-date text-muted d-block"></small>
                                </span>
                                </label>
                                <label class="schedule-day-option">
                                    <input type="checkbox" class="form-check-input leave-day-checkbox" data-day-index="4">
                                    <span class="schedule-day-details">
                                    <span class="schedule-day-name">Fri</span>
                                    <small class="schedule-day-date text-muted d-block"></small>
                                </span>
                                </label>
                                <label class="schedule-day-option">
                                    <input type="checkbox" class="form-check-input leave-day-checkbox" data-day-index="5">
                                    <span class="schedule-day-details">
                                    <span class="schedule-day-name">Sat</span>
                                    <small class="schedule-day-date text-muted d-block"></small>
                                </span>
                                </label>
                                <label class="schedule-day-option">
                                    <input type="checkbox" class="form-check-input leave-day-checkbox" data-day-index="6">
                                    <span class="schedule-day-details">
                                    <span class="schedule-day-name">Sun</span>
                                    <small class="schedule-day-date text-muted d-block"></small>
                                </span>
                                </label>
                            </div>
                            <small class="text-muted" id="leaveDaySelectionHint">Select one or more days within this week.</small>
                        </div>
                        <div class="mt-3">
                            <label class="form-label">Selected Crew</label>
                            <div id="leaveSelectedUsers" class="small text-muted bg-yellow-lt p-2 rounded">No crew selected yet.</div>
                        </div>
                        <div class="mt-2">
                            <small class="text-muted">Leave date: <span id="leaveDateDisplay"></span></small>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="cancelLeaveAssignmentButton" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveLeaveAssignmentButton">Save</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const userListEl = document.getElementById('userList');
            const jobListEl = document.getElementById('jobList');
            const userSearchInput = document.getElementById('userSearchInput');
            const employeeRoleTabs = document.getElementById('employeeRoleTabs');
            const jobsForDateTitle = document.getElementById('jobsForDateTitle');
            const unassignedZone = document.getElementById('unassignedZone');
            const scheduleDateEl = document.getElementById('scheduleDate');
            const leaveAssignmentZone = document.getElementById('leaveAssignmentZone');
            const leaveAssignmentsList = document.getElementById('leaveAssignmentsList');
            const leaveAssignmentSummary = document.getElementById('leaveAssignmentSummary');
            const leaveModalElement = document.getElementById('leaveModal');
            const leaveModalTitle = document.getElementById('leaveModalTitle');
            const leaveModal = new bootstrap.Modal(leaveModalElement);
            const leaveAssignmentForm = document.getElementById('leaveAssignmentForm');
            const leaveSelectedUsersEl = document.getElementById('leaveSelectedUsers');
            const leaveDateDisplay = document.getElementById('leaveDateDisplay');
            const saveLeaveAssignmentButton = document.getElementById('saveLeaveAssignmentButton');
            const cancelLeaveAssignmentButton = document.getElementById('cancelLeaveAssignmentButton');
            const clearJobDaySelectionButton = document.getElementById('clearJobDaySelection');
            let leaveAssignments = [];
            let pendingLeaveUsers = [];
            let allUsers = [];
            let allJobs = [];
            let isProcessing = false;
            let assignedUsers = [];
            // 💡 FIX 1: Read the initial checked state from the DOM
            let superadminFilter = document.querySelector('input[name="superadminFilter"]:checked')?.value || 'all';

            const jobModal = new bootstrap.Modal(document.getElementById('jobModal'));
            const jobModalTitle = document.getElementById('jobModalTitle');
            const assignUserForm = document.getElementById('assignUserForm');
            const daySelectionContainer = document.getElementById('daySelectionContainer');
            const daySelectionHint = document.getElementById('daySelectionHint');
            const leaveDaySelectionContainer = document.getElementById('leaveDaySelectionContainer');
            const leaveDaySelectionHint = document.getElementById('leaveDaySelectionHint');
            let jobDaySelection = null;
            let leaveDaySelection = null;
            let currentEditingAssignmentDates = [];
            let currentTargetJobId = null;
            let currentUserId = null;
            let isEditing = false;
            let currentRoleFilter = 'all';
            let currentSearchTerm = '';
            const roleDisplayOrder = ['DirectEmployee', 'Admin', 'SubEmployee', 'LabourEmployee', 'Subcontractor'];
            const roleDisplayLabels = {
                DirectEmployee: 'Direct',
                Admin: 'Admins',
                SubEmployee: 'Subs',
                LabourEmployee: 'Labour',
                Subcontractor: 'Subcontractors'
            };

            // Initialize Flatpickr for time-only input
            const startFp = flatpickr('#startTime', {
                enableTime: true,
                noCalendar: true,
                dateFormat: 'H:i',
                time_24hr: true,
                minuteIncrement: 1,
                defaultDate: '07:00'
            });
            const endFp = flatpickr('#endTime', {
                enableTime: true,
                noCalendar: true,
                dateFormat: 'H:i',
                time_24hr: true,
                minuteIncrement: 1,
                defaultDate: '15:00'
            });
            const leaveStartFp = flatpickr('#leaveStartTime', {
                enableTime: true,
                noCalendar: true,
                dateFormat: 'H:i',
                time_24hr: true,
                minuteIncrement: 1,
                defaultDate: '07:00'
            });
            const leaveEndFp = flatpickr('#leaveEndTime', {
                enableTime: true,
                noCalendar: true,
                dateFormat: 'H:i',
                time_24hr: true,
                minuteIncrement: 1,
                defaultDate: '15:00'
            });

            const scheduleDateFp = flatpickr('#scheduleDate', {
                dateFormat: 'Y-m-d',
                defaultDate: new Date(),
                onChange: async function(selectedDates, dateStr) {
                    console.log('Date changed to:', dateStr);
                    await fetchLeaveAssignments(dateStr);
                    await fetchActiveJobs(dateStr); // Fetch jobs first
                    await fetchAllUsers(); // Then fetch users to update assigned status correctly
                    updateJobsForDateTitle(dateStr);
                    if (dateStr) {
                        if (jobDaySelection) {
                            jobDaySelection.configure(dateStr, { selectedDates: [dateStr] });
                        }
                        if (leaveDaySelection) {
                            leaveDaySelection.configure(dateStr, { selectedDates: [dateStr] });
                        }
                    }
                }
            });

            function updateJobsForDateTitle(dateStr) {
                try {
                    const formattedDate = new Date(dateStr).toLocaleDateString('en-US', {
                        weekday: 'long',
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric'
                    });
                    jobsForDateTitle.textContent = `Jobs for ${formattedDate}`;
                } catch (error) {
                    console.error('Error formatting date:', error);
                    jobsForDateTitle.textContent = 'Jobs for Invalid Date';
                }
            }

            function formatDateToIso(date) {
                if (!(date instanceof Date) || Number.isNaN(date.valueOf())) {
                    return '';
                }
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            }

            function getWeekDates(referenceDateStr) {
                const referenceDate = referenceDateStr
                    ? new Date(`${referenceDateStr}T12:00:00`)
                    : new Date();
                if (Number.isNaN(referenceDate.valueOf())) {
                    return [];
                }
                const startOfWeek = new Date(referenceDate);
                startOfWeek.setHours(12, 0, 0, 0);
                const currentDay = startOfWeek.getDay();
                const diff = currentDay === 0 ? -6 : 1 - currentDay;
                startOfWeek.setDate(startOfWeek.getDate() + diff);
                const shortLabels = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
                return shortLabels.map((label, index) => {
                    const current = new Date(startOfWeek);
                    current.setDate(startOfWeek.getDate() + index);
                    return {
                        shortLabel: label,
                        iso: formatDateToIso(current),
                        displayDate: current.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
                    };
                });
            }

            function getWeekIsoDates(referenceDateStr) {
                return getWeekDates(referenceDateStr).map(day => day.iso);
            }

            function createDaySelectionManager({ container, hintElement }) {
                const shortLabels = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
                const checkboxes = container ? Array.from(container.querySelectorAll('input[type="checkbox"]')) : [];
                const defaultHint = hintElement && hintElement.textContent
                    ? hintElement.textContent
                    : 'Select one or more days within this week.';

                const syncState = (checkbox) => {
                    const option = checkbox?.closest('.schedule-day-option');
                    if (!option) {
                        return;
                    }
                    option.classList.toggle('is-selected', checkbox.checked);
                    option.classList.toggle('is-disabled', checkbox.disabled);
                };

                checkboxes.forEach((checkbox, index) => {
                    const option = checkbox.closest('.schedule-day-option');
                    if (option) {
                        const nameLabel = option.querySelector('.schedule-day-name');
                        if (nameLabel) {
                            nameLabel.textContent = shortLabels[index] || '';
                        }
                    }
                    syncState(checkbox);
                    checkbox.addEventListener('change', () => syncState(checkbox));
                });

                const reset = ({ preserveHint = false } = {}) => {
                    checkboxes.forEach((checkbox, index) => {
                        checkbox.checked = false;
                        checkbox.disabled = false;
                        checkbox.value = '';
                        const option = checkbox.closest('.schedule-day-option');
                        if (option) {
                            option.dataset.date = '';
                            const nameLabel = option.querySelector('.schedule-day-name');
                            if (nameLabel) {
                                nameLabel.textContent = shortLabels[index] || '';
                            }
                            const dateLabel = option.querySelector('.schedule-day-date');
                            if (dateLabel) {
                                dateLabel.textContent = '';
                            }
                        }
                        syncState(checkbox);
                    });
                    if (!preserveHint && hintElement) {
                        hintElement.textContent = defaultHint;
                    }
                };

                const configure = (referenceDateStr, options = {}) => {
                    const {
                        selectedDates = [],
                        lockSelection = false,
                        hintText,
                        defaultDate,
                        autoSelectFallback = true
                    } = options;

                    const effectiveReference = referenceDateStr || defaultDate || formatDateToIso(new Date());
                    const weekDates = getWeekDates(effectiveReference);
                    const selectionSet = new Set(selectedDates.filter(Boolean));
                    const fallbackIso = selectionSet.size > 0
                        ? Array.from(selectionSet)[0]
                        : effectiveReference;

                    checkboxes.forEach((checkbox, index) => {
                        const option = checkbox.closest('.schedule-day-option');
                        const dayData = weekDates[index];
                        if (dayData) {
                            checkbox.value = dayData.iso;
                            const shouldCheck = selectionSet.size > 0
                                ? selectionSet.has(dayData.iso)
                                : (autoSelectFallback ? dayData.iso === fallbackIso : false);
                            checkbox.checked = shouldCheck;
                            checkbox.disabled = lockSelection && !shouldCheck;
                            if (option) {
                                option.dataset.date = dayData.iso;
                                const nameLabel = option.querySelector('.schedule-day-name');
                                if (nameLabel) {
                                    nameLabel.textContent = dayData.shortLabel;
                                }
                                const dateLabel = option.querySelector('.schedule-day-date');
                                if (dateLabel) {
                                    dateLabel.textContent = dayData.displayDate;
                                }
                            }
                        } else {
                            checkbox.value = '';
                            checkbox.checked = false;
                            checkbox.disabled = lockSelection;
                            if (option) {
                                option.dataset.date = '';
                                const nameLabel = option.querySelector('.schedule-day-name');
                                if (nameLabel) {
                                    nameLabel.textContent = shortLabels[index] || '';
                                }
                                const dateLabel = option.querySelector('.schedule-day-date');
                                if (dateLabel) {
                                    dateLabel.textContent = '';
                                }
                            }
                        }
                        syncState(checkbox);
                    });

                    if (autoSelectFallback && !checkboxes.some(cb => cb.checked) && weekDates.length > 0) {
                        const firstCheckbox = checkboxes.find((_, idx) => Boolean(weekDates[idx]));
                        if (firstCheckbox) {
                            firstCheckbox.checked = true;
                            firstCheckbox.disabled = false;
                            syncState(firstCheckbox);
                        }
                    } else if (lockSelection) {
                        checkboxes.forEach(cb => {
                            cb.disabled = !cb.checked;
                            syncState(cb);
                        });
                    }

                    if (hintElement) {
                        if (hintText) {
                            hintElement.textContent = hintText;
                        } else if (lockSelection) {
                            hintElement.textContent = 'Editing this assignment applies only to the selected day.';
                        } else {
                            hintElement.textContent = defaultHint;
                        }
                    }
                };

                const getSelectedDates = () => checkboxes
                    .filter(checkbox => checkbox.checked)
                    .map(checkbox => checkbox.value)
                    .filter(Boolean);

                const setHint = (message) => {
                    if (hintElement) {
                        hintElement.textContent = message || defaultHint;
                    }
                };

                const clearSelection = ({ keepHint = false } = {}) => {
                    checkboxes.forEach((checkbox) => {
                        checkbox.checked = false;
                        checkbox.disabled = false;
                        syncState(checkbox);
                    });
                    if (!keepHint && hintElement) {
                        hintElement.textContent = defaultHint;
                    }
                };

                return {
                    configure,
                    reset,
                    getSelectedDates,
                    setHint,
                    clearSelection
                };
            }

            function createScheduleEntries(dates, startTimeVal, endTimeVal) {
                if (!Array.isArray(dates) || dates.length === 0) {
                    return [];
                }
                return dates.map(dateStr => ({
                    startTime: `${dateStr} ${startTimeVal}:00`,
                    endTime: `${dateStr} ${endTimeVal}:00`
                }));
            }

            async function removeJobAssignmentsForDates(jobId, userId, dates) {
                if (!Array.isArray(dates) || dates.length === 0) {
                    return { success: true };
                }
                return await fetchApi('../../operations/job_operations.php?action=removeUserJobAssignments', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ jobID: jobId, userID: userId, dates })
                });
            }

            jobDaySelection = createDaySelectionManager({
                container: daySelectionContainer,
                hintElement: daySelectionHint
            });
            leaveDaySelection = createDaySelectionManager({
                container: leaveDaySelectionContainer,
                hintElement: leaveDaySelectionHint
            });

            const initialReferenceDate = scheduleDateEl.value || formatDateToIso(new Date());
            if (jobDaySelection) {
                jobDaySelection.configure(initialReferenceDate, { selectedDates: [initialReferenceDate] });
            }
            if (leaveDaySelection) {
                leaveDaySelection.configure(initialReferenceDate, { selectedDates: [initialReferenceDate] });
            }
            if (clearJobDaySelectionButton && jobDaySelection) {
                clearJobDaySelectionButton.addEventListener('click', () => {
                    jobDaySelection.clearSelection();
                    jobDaySelection.setHint('No days selected. Choose days to apply this schedule.');
                });
            }

            prevDayBtn.addEventListener('click', () => {
                const currentDate = scheduleDateFp.selectedDates[0];
                if (currentDate) {
                    const prevDate = new Date(currentDate);
                    prevDate.setDate(currentDate.getDate() - 1);
                    scheduleDateFp.setDate(prevDate, true);
                }
            });

            nextDayBtn.addEventListener('click', () => {
                const currentDate = scheduleDateFp.selectedDates[0];
                if (currentDate) {
                    const nextDate = new Date(currentDate);
                    nextDate.setDate(currentDate.getDate() + 1);
                    scheduleDateFp.setDate(nextDate, true);
                }
            });

            // Superadmin filter event listeners
            document.querySelectorAll('input[name="superadminFilter"]').forEach(radio => {
                radio.addEventListener('change', () => {
                    superadminFilter = radio.value;
                    console.log('Superadmin filter changed to:', superadminFilter);
                    renderUserList(allUsers);
                    renderJobList(allJobs);
                });
            });

            if (employeeRoleTabs) {
                employeeRoleTabs.addEventListener('click', event => {
                    const roleButton = event.target.closest('[data-role]');
                    if (!roleButton) {
                        return;
                    }
                    event.preventDefault();
                    const selectedRole = roleButton.dataset.role || 'all';
                    if (selectedRole === currentRoleFilter) {
                        if (selectedRole !== 'all') {
                            setRoleFilter('all');
                        }
                        return;
                    }
                    setRoleFilter(selectedRole);
                });
            }

            if (typeof Swal === 'undefined') {
                console.error('SweetAlert2 is not loaded');
                alert('Error: SweetAlert2 library failed to load. Please check the CDN.');
            }

            // 💡 FIX 2: Adjust initialization order
            async function init() {
                console.log('Initializing page...');
                // Fetch jobs first so allJobs is populated
                await fetchActiveJobs(scheduleDateEl.value);
                // Then fetch leave, so leaveAssignments is populated
                await fetchLeaveAssignments(scheduleDateEl.value);
                // Then fetch users, which will now use the populated allJobs and leaveAssignments
                await fetchAllUsers();
            }

            async function fetchApi(endpoint, options = {}) {
                console.log(`Fetching API: ${endpoint}`, options);
                try {
                    const response = await fetch(endpoint, options);
                    const text = await response.text();
                    console.log(`Raw API response: ${text}`);
                    if (!response.ok) {
                        const errorData = text ? JSON.parse(text) : {};
                        throw new Error(errorData.error || `HTTP ${response.status}: An unknown server error occurred.`);
                    }
                    const data = text ? JSON.parse(text) : { success: true, message: 'Operation completed successfully with no content.' };
                    console.log(`Parsed API response:`, data);
                    return data;
                } catch (error) {
                    console.error('API Error:', error.message);
                    Swal.fire({
                        icon: 'error',
                        title: 'API Error',
                        text: error.message,
                        timer: 2000,
                        showConfirmButton: false
                    });
                    return null;
                }
            }

            async function fetchAllUsers() {
                console.log('Fetching all users for date:', scheduleDateEl.value);
                userListEl.innerHTML = `
                <div class="d-flex justify-content-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                </div>
            `;
                try {
                    const response = await fetchApi(`../../operations/job_operations.php?action=getAssignableUsers&date=${scheduleDateEl.value}`);
                    if (response?.success) {
                        console.log('Users fetched successfully:', response);
                        allUsers = [];
                        // Populate allUsers array
                        response.directEmployees?.forEach(u => { u.type = 'DirectEmployee'; allUsers.push(u); });
                        response.subEmployees?.forEach(u => { u.type = 'SubEmployee'; allUsers.push(u); });
                        response.labourEmployees?.forEach(u => { u.type = 'LabourEmployee'; allUsers.push(u); });
                        response.subcontractors?.forEach(u => { u.type = 'Subcontractor'; allUsers.push(u); });
                        response.admins?.forEach(u => { u.type = 'Admin'; allUsers.push(u); });

                        // 💡 FIX 3: Recalculate assignedUsers based on existing allJobs and leaveAssignments arrays
                        assignedUsers = [];
                        allJobs.forEach(job => {
                            if (Array.isArray(job.assigned_users_details) && job.assigned_users_details.length > 0) {
                                job.assigned_users_details.forEach(detail => {
                                    const userId = parseInt(detail.userID, 10);
                                    if (!Number.isNaN(userId) && !assignedUsers.includes(userId)) {
                                        assignedUsers.push(userId);
                                    }
                                });
                            }
                        });

                        if (Array.isArray(leaveAssignments) && leaveAssignments.length > 0) {
                            leaveAssignments.forEach(assignment => {
                                const userId = parseInt(assignment.userID, 10);
                                if (!Number.isNaN(userId) && !assignedUsers.includes(userId)) {
                                    assignedUsers.push(userId);
                                }
                            });
                        }
                        // The filter is applied in renderUserList
                        renderUserList(allUsers);
                        // Re-render jobs now that user directory data is available so assigned rows keep interactive metadata
                        renderJobList(allJobs);
                    } else {
                        console.error('Failed to load users:', response?.error || 'Unknown error');
                        userListEl.innerHTML = '<div class="text-center text-secondary py-4">Failed to load users. Please try again.</div>';
                    }
                } catch (error) {
                    console.error('Error fetching users:', error);
                    userListEl.innerHTML = `<div class="text-center text-danger py-4">Failed to load users: ${error.message}</div>`;
                }
            }

            function setRoleFilter(roleKey) {
                currentRoleFilter = roleKey || 'all';
                if (employeeRoleTabs) {
                    employeeRoleTabs.querySelectorAll('[data-role]').forEach(button => {
                        const buttonRole = button.dataset.role || 'all';
                        const isActive = currentRoleFilter === 'all'
                            ? buttonRole === 'all'
                            : buttonRole === currentRoleFilter;
                        button.classList.toggle('active', isActive);
                        button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                    });
                }
                if (!allUsers.length) {
                    return;
                }
                renderUserList(allUsers);
            }

            function renderUserList(users = []) {
                const totalUsers = Array.isArray(users) ? users.length : 0;
                console.log('Rendering user list with', totalUsers, 'users, superadmin filter:', superadminFilter, 'role filter:', currentRoleFilter, 'search:', currentSearchTerm);
                if (!Array.isArray(users) || users.length === 0) {
                    userListEl.innerHTML = '<div class="text-center text-secondary py-4">No users available.</div>';
                    return;
                }

                const searchTerm = currentSearchTerm.trim().toLowerCase();

                const filteredUsers = users.filter(user => {
                    if (superadminFilter !== 'all') {
                        const owner = (user.super_admin || '').toLowerCase();
                        if (owner !== superadminFilter) {
                            return false;
                        }
                    }
                    if (searchTerm) {
                        const fullName = `${user.first_name} ${user.last_name}`.toLowerCase();
                        const roleName = (user.role || '').toLowerCase();
                        return fullName.includes(searchTerm) || roleName.includes(searchTerm);
                    }
                    return true;
                });

                if (!filteredUsers.length) {
                    userListEl.innerHTML = '<div class="text-center text-secondary py-4">No users match the current filters.</div>';
                    return;
                }

                const groupedUsers = filteredUsers.reduce((acc, user) => {
                    const type = user.type || 'Other';
                    if (!acc[type]) {
                        acc[type] = [];
                    }
                    acc[type].push(user);
                    return acc;
                }, {});

                let typeSequence = [];
                if (currentRoleFilter === 'all') {
                    typeSequence = roleDisplayOrder.filter(type => groupedUsers[type]?.length);
                    const additionalTypes = Object.keys(groupedUsers).filter(type => !roleDisplayOrder.includes(type));
                    additionalTypes.sort();
                    typeSequence = typeSequence.concat(additionalTypes);
                } else if (groupedUsers[currentRoleFilter]?.length) {
                    typeSequence = [currentRoleFilter];
                } else {
                    userListEl.innerHTML = '<div class="text-center text-secondary py-4">No users available for this role.</div>';
                    return;
                }

                if (!typeSequence.length) {
                    userListEl.innerHTML = '<div class="text-center text-secondary py-4">No users match the current filters.</div>';
                    return;
                }

                let listHtml = '';
                typeSequence.forEach(type => {
                    const usersForType = groupedUsers[type];
                    if (!Array.isArray(usersForType) || usersForType.length === 0) {
                        return;
                    }
                    const groupLabel = roleDisplayLabels[type] || type.replace(/([A-Z])/g, ' $1').trim();
                    listHtml += `<div class="list-group-item list-group-item-actions bg-light fw-bold">${groupLabel}</div>`;
                    listHtml += usersForType.map(user => {
                        const fullName = `${user.first_name} ${user.last_name}`.trim();
                        const avatarUrl = user.profile_picture ? buildAvatarUrl(user.profile_picture) : '';
                        const safeAvatarUrl = sanitizeAttribute(avatarUrl);
                        const initials = sanitizeAttribute(getInitials(fullName));
                        const avatarClass = `user-avatar me-3${avatarUrl ? ' has-photo' : ''}`;
                        const avatarStyle = avatarUrl ? ` style="background-image: url(${safeAvatarUrl});"` : '';
                        return `
                        <div class="list-group-item user-list-item" draggable="true" data-draggable="true"
                            data-user-id="${user.userID}"
                            data-user-name="${user.first_name} ${user.last_name}"
                            data-user-type="${user.role}"
                            data-is-sub-employee="${user.type === 'SubEmployee' || user.type === 'Subcontractor'}"
                            data-origin="available">
                            <div class="d-flex align-items-center">
                                <div class="${avatarClass}" data-avatar-url="${safeAvatarUrl}" data-initials="${initials}"${avatarStyle}></div>
                                <div class="text-truncate">
                                    <div class="font-weight-medium">
                                        ${user.first_name} ${user.last_name}
                                        ${assignedUsers.includes(parseInt(user.userID, 10)) ? '<span class="assigned-badge badge bg-blue-lt text-blue">Assigned</span>' : ''}
                                    </div>
                                    <div class="text-muted">${user.role}${user.company_name ? ` (${user.company_name})` : ''}</div>
                                </div>
                            </div>
                        </div>
                    `;
                    }).join('');
                });

                if (!listHtml) {
                    userListEl.innerHTML = '<div class="text-center text-secondary py-4">No users match the current filters.</div>';
                    return;
                }

                userListEl.innerHTML = `<div class="list-group list-group-flush">${listHtml}</div>`;
                setupDraggableItems();
                applyAvatarFallbacks(userListEl);
            }

            async function fetchActiveJobs(date) {
                console.log('Fetching pending and in-progress jobs for date:', date);
                jobListEl.innerHTML = `
                <div class="d-flex justify-content-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                </div>
            `;
                try {
                    const response = await fetchApi(`../../operations/job_operations.php?action=getPendingInProgressJobs&date=${date}`);
                    if (response?.success) {
                        allJobs = Array.isArray(response.jobs) ? response.jobs : [];
                        console.log('Jobs fetched successfully:', allJobs);
                        // Jobs are rendered immediately after fetch to show the spinner only once
                        renderJobList(allJobs);
                    } else {
                        console.error('Failed to load jobs:', response?.error || 'Unknown error');
                        allJobs = [];
                        jobListEl.innerHTML = `<div class="text-center text-secondary py-4">No pending or in-progress jobs found.</div>`;
                    }
                } catch (error) {
                    console.error('Error fetching jobs:', error);
                    allJobs = [];
                    jobListEl.innerHTML = `<div class="text-center text-danger py-4">Failed to load jobs: ${error.message}</div>`;
                }
            }

            async function fetchLeaveAssignments(date) {
                // ... (rest of fetchLeaveAssignments is unchanged)
                if (!leaveAssignmentsList) {
                    return;
                }

                leaveAssignmentsList.innerHTML = `
                <div class="leave-assignment-placeholder d-flex justify-content-center py-4">
                    <div class="spinner-border text-warning" role="status"></div>
                </div>
            `;
                if (leaveAssignmentSummary) {
                    leaveAssignmentSummary.textContent = 'Loading...';
                }

                try {
                    const response = await fetchApi(`../../operations/job_operations.php?action=getLeaveAssignments&date=${date}`);
                    if (response?.success) {
                        leaveAssignments = response.assignments || [];
                        renderLeaveAssignments(leaveAssignments);
                    } else {
                        leaveAssignments = [];
                        renderLeaveAssignments([]);
                    }
                } catch (error) {
                    console.error('Error fetching leave assignments:', error);
                    leaveAssignments = [];
                    leaveAssignmentsList.innerHTML = `<div class="leave-assignment-empty text-center text-danger py-4">Failed to load leave assignments.</div>`;
                    if (leaveAssignmentSummary) {
                        leaveAssignmentSummary.textContent = 'No leave scheduled';
                    }
                    if (leaveAssignmentZone) {
                        const hintElement = leaveAssignmentZone.querySelector('.leave-assignment-hint');
                        if (hintElement) {
                            hintElement.classList.remove('d-none');
                        }
                    }
                }
            }

            function renderLeaveAssignments(assignments) {
                if (!leaveAssignmentsList) {
                    return;
                }

                const hintElement = leaveAssignmentZone ? leaveAssignmentZone.querySelector('.leave-assignment-hint') : null;

                if (!Array.isArray(assignments) || assignments.length === 0) {
                    if (hintElement) {
                        hintElement.classList.remove('d-none');
                    }
                    leaveAssignmentsList.innerHTML = '<div class="leave-assignment-empty text-center text-secondary py-4">No leave assignments for this date.</div>';
                    if (leaveAssignmentSummary) {
                        leaveAssignmentSummary.textContent = 'No leave scheduled';
                    }
                    return;
                }

                if (hintElement) {
                    hintElement.classList.add('d-none');
                }

                const timeFormatter = new Intl.DateTimeFormat('en-US', { hour: '2-digit', minute: '2-digit', hour12: false });
                const itemsHtml = assignments.map(assignment => {
                    const start = assignment.startTime ? new Date(assignment.startTime.replace(' ', 'T')) : null;
                    const end = assignment.endTime ? new Date(assignment.endTime.replace(' ', 'T')) : null;
                    const validStart = start && !Number.isNaN(start.valueOf());
                    const validEnd = end && !Number.isNaN(end.valueOf());
                    const timeRange = (validStart && validEnd)
                        ? `${timeFormatter.format(start)} - ${timeFormatter.format(end)}`
                        : 'N/A';
                    const roleDisplay = assignment.role ? ` &middot; ${assignment.role}` : '';
                    const assignmentType = assignment.assignmentType || 'Leave';
                    const userName = `${assignment.first_name} ${assignment.last_name}`;
                    return `
                    <div class="leave-assignment-item" draggable="true" data-draggable="true" data-origin="leave" data-assignment-id="${assignment.assignmentID}" data-user-id="${assignment.userID}" data-user-name="${userName}">
                        <div>
                            <div class="fw-semibold">${userName}</div>
                            <div class="small text-muted">${timeRange}${roleDisplay}</div>
                        </div>
                        <span class="badge bg-yellow-lt text-yellow text-nowrap">${assignmentType}</span>
                    </div>
                `;
                }).join('');

                leaveAssignmentsList.innerHTML = itemsHtml;
                if (leaveAssignmentSummary) {
                    const countLabel = assignments.length === 1 ? '1 on leave' : `${assignments.length} on leave`;
                    leaveAssignmentSummary.textContent = countLabel;
                }
                setupDraggableItems();
            }

            function formatDateTime(startTimeStr, endTimeStr) {
                if (!startTimeStr || !endTimeStr || startTimeStr === 'N/A' || endTimeStr === 'N/A') {
                    return 'N/A';
                }
                const startDate = new Date(startTimeStr);
                const endDate = new Date(endTimeStr);
                if (isNaN(startDate) || isNaN(endDate)) {
                    return 'N/A';
                }

                const startTimeFormatted = startDate.toLocaleString('en-US', {
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false
                });

                const endTimeFormatted = endDate.toLocaleString('en-US', {
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false
                });

                return `${startTimeFormatted} - ${endTimeFormatted}`;
            }

            function getInitials(name = '') {
                const parts = (name || '')
                    .trim()
                    .split(/\s+/)
                    .filter(Boolean)
                    .slice(0, 2);
                if (parts.length === 0) {
                    return 'NA';
                }
                return parts
                    .map(part => part.charAt(0).toUpperCase())
                    .join('');
            }

            function buildAvatarUrl(filename) {
                if (!filename || typeof filename !== 'string') {
                    return '';
                }
                const encoded = encodeURIComponent(filename).replace(/%2F/gi, '/');
                return `../../uploads/avatars/${encoded}`;
            }

            function sanitizeAttribute(value) {
                return (value ?? '').toString().replace(/"/g, '&quot;');
            }

            function applyAvatarFallbacks(root = document) {
                if (!root) {
                    return;
                }
                const avatars = root.querySelectorAll('.user-avatar, .assigned-user-avatar');
                avatars.forEach(avatar => {
                    if (!avatar || avatar.dataset.avatarProcessed === 'true') {
                        return;
                    }
                    avatar.dataset.avatarProcessed = 'true';
                    const avatarUrl = avatar.dataset.avatarUrl;
                    if (!avatarUrl) {
                        avatar.classList.remove('has-photo');
                        avatar.style.backgroundImage = '';
                        return;
                    }
                    const img = new Image();
                    img.onload = () => {
                        avatar.style.backgroundImage = `url(${avatarUrl})`;
                        avatar.classList.add('has-photo');
                    };
                    img.onerror = () => {
                        avatar.style.backgroundImage = '';
                        avatar.classList.remove('has-photo');
                    };
                    img.src = avatarUrl;
                });
            }

            function renderJobList(jobs = []) {
                const jobsArray = Array.isArray(jobs) ? jobs : [];
                console.log('Rendering job list with', jobsArray.length, 'jobs (raw), filter:', superadminFilter);
                const filteredJobs = jobsArray.filter(job => {
                    if (superadminFilter === 'all') {
                        return true;
                    }
                    // Filter jobs based on the super_admin field on the job/project
                    const owner = (job.project_super_admin || job.super_admin || '').toLowerCase();
                    return owner === superadminFilter;
                });
                console.log('Jobs after owner filter:', filteredJobs.length);
                let listHtml = '';
                if (filteredJobs.length === 0) {
                    listHtml = `<div class="text-center text-secondary py-4">No pending or in-progress jobs found for this filter.</div>`;
                } else {
                    const sortedJobs = [...filteredJobs].sort((a, b) => {
                        const titleA = (a.title || '').toLocaleLowerCase();
                        const titleB = (b.title || '').toLocaleLowerCase();
                        if (titleA < titleB) return -1;
                        if (titleA > titleB) return 1;
                        return 0;
                    });
                    listHtml = sortedJobs.map(job => {
                        let assignedUsersHtml = '';
                        const assignedDetails = Array.isArray(job.assigned_users_details) ? job.assigned_users_details : null;
                        if (assignedDetails && assignedDetails.length) {
                            assignedUsersHtml = assignedDetails.map(detail => {
                                const startTime = detail.startTime || 'N/A';
                                const endTime = detail.endTime || 'N/A';
                                const timeRange = formatDateTime(startTime, endTime);
                                const userName = `${detail.first_name} ${detail.last_name}`;
                                const isSelfAssigned = Number(detail.self_assigned) === 1;
                                const badgeHtml = isSelfAssigned
                                    ? '<span class="assigned-user-badge badge bg-cyan-lt text-cyan text-uppercase fw-semibold">Self</span>'
                                    : '';
                                const directoryUser = allUsers.find(u => Number(u.userID) === Number(detail.userID));
                                if (directoryUser) {
                                    const isSubEmployee = directoryUser.type === 'SubEmployee' || directoryUser.type === 'Subcontractor' || detail.isSubEmployee === 1;
                                    const hasProfilePicture = Boolean(directoryUser.profile_picture);
                                    const avatarPath = hasProfilePicture ? buildAvatarUrl(directoryUser.profile_picture) : '';
                                    const safeAvatarUrl = sanitizeAttribute(avatarPath);
                                    const initials = sanitizeAttribute(getInitials(`${directoryUser.first_name} ${directoryUser.last_name}`));
                                    const avatarClass = `assigned-user-avatar${hasProfilePicture ? ' has-photo' : ''}`;
                                    const avatarStyle = hasProfilePicture ? ` style="background-image: url(${safeAvatarUrl});"` : '';
                                    const ariaLabel = sanitizeAttribute(`Edit schedule for ${directoryUser.first_name} ${directoryUser.last_name}`);
                                    return `
                                    <div class="assigned-user-row user-list-item" draggable="true" data-draggable="true"
                                        data-user-id="${directoryUser.userID}"
                                        data-job-id="${job.jobID}"
                                        data-user-name="${directoryUser.first_name} ${directoryUser.last_name}"
                                        data-user-type="${directoryUser.role}"
                                        data-is-sub-employee="${isSubEmployee}"
                                        data-origin="assigned"
                                        data-start-time="${startTime}"
                                        data-end-time="${endTime}"
                                        data-self-assigned="${isSelfAssigned}">
                                        <button type="button" class="${avatarClass}" data-avatar-url="${safeAvatarUrl}" data-initials="${initials}"${avatarStyle} aria-label="${ariaLabel}" data-action="edit-time">
                                            ${badgeHtml}
                                        </button>
                                        <div class="assigned-user-tooltip">
                                            <div class="assigned-user-tooltip-name">${userName}</div>
                                            <div class="assigned-user-tooltip-time">${timeRange}</div>
                                        </div>
                                    </div>
                                `;
                                }
                                const fallbackInitials = sanitizeAttribute(getInitials(userName));
                                return `
                                <div class="assigned-user-row" data-self-assigned="${isSelfAssigned}">
                                    <button type="button" class="assigned-user-avatar" data-avatar-url="" data-initials="${fallbackInitials}" data-action="edit-time" aria-label="${sanitizeAttribute(`Schedule for ${userName}`)}">
                                        ${badgeHtml}
                                    </button>
                                    <div class="assigned-user-tooltip">
                                        <div class="assigned-user-tooltip-name">${userName}</div>
                                        <div class="assigned-user-tooltip-time">${timeRange}</div>
                                    </div>
                                </div>
                            `;
                            }).join('');
                        } else if (job.assigned_users && job.assigned_users !== 'Unassigned') {
                            const users = job.assigned_users.split(', ');
                            assignedUsersHtml = users.map(userString => {
                                const match = userString.match(/(.*) \((.*) - (.*)\)/);
                                const name = match ? match[1] : userString;
                                const startTime = match ? match[2] : 'N/A';
                                const endTime = match ? match[3] : 'N/A';
                                const user = allUsers.find(u => `${u.first_name} ${u.last_name}` === name);
                                const timeRange = formatDateTime(startTime, endTime);
                                if (user) {
                                    const hasProfilePicture = Boolean(user.profile_picture);
                                    const avatarPath = hasProfilePicture ? buildAvatarUrl(user.profile_picture) : '';
                                    const safeAvatarUrl = sanitizeAttribute(avatarPath);
                                    const initials = sanitizeAttribute(getInitials(`${user.first_name} ${user.last_name}`));
                                    const avatarClass = `assigned-user-avatar${hasProfilePicture ? ' has-photo' : ''}`;
                                    const avatarStyle = hasProfilePicture ? ` style="background-image: url(${safeAvatarUrl});"` : '';
                                    return `
                                    <div class="assigned-user-row user-list-item" draggable="true" data-draggable="true"
                                        data-user-id="${user.userID}"
                                        data-job-id="${job.jobID}"
                                        data-user-name="${user.first_name} ${user.last_name}"
                                        data-user-type="${user.role}"
                                        data-is-sub-employee="${user.type === 'SubEmployee' || user.type === 'Subcontractor'}"
                                        data-origin="assigned"
                                        data-start-time="${startTime}"
                                        data-end-time="${endTime}"
                                        data-self-assigned="0">
                                        <button type="button" class="${avatarClass}" data-avatar-url="${safeAvatarUrl}" data-initials="${initials}"${avatarStyle} data-action="edit-time" aria-label="${sanitizeAttribute(`Edit schedule for ${name}`)}"></button>
                                        <div class="assigned-user-tooltip">
                                            <div class="assigned-user-tooltip-name">${name}</div>
                                            <div class="assigned-user-tooltip-time">${timeRange}</div>
                                        </div>
                                    </div>
                                `;
                                }
                                const fallbackInitials = sanitizeAttribute(getInitials(name));
                                return `
                                <div class="assigned-user-row">
                                    <button type="button" class="assigned-user-avatar" data-avatar-url="" data-initials="${fallbackInitials}" data-action="edit-time" aria-label="${sanitizeAttribute(`Schedule for ${name}`)}"></button>
                                    <div class="assigned-user-tooltip">
                                        <div class="assigned-user-tooltip-name">${name}</div>
                                        <div class="assigned-user-tooltip-time">${timeRange}</div>
                                    </div>
                                </div>
                            `;
                            }).join('');
                        }

                        if (!assignedUsersHtml) {
                            assignedUsersHtml = '<div class="assigned-placeholder">No crew assigned.</div>';
                        }

                        const projectLabelText = job.project_name ? `Project: ${job.project_name}` : '';

                        return `
                        <div class="col">
                            <div class="card h-100 job-card" data-job-id="${job.jobID}">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h5 class="card-title text-truncate"><a href="./viewjob.php?jobID=${job.jobID}">${job.title}</a></h5>
                                        <span class="badge ${getStatusBadgeClass(job.jobStatus)} ms-auto">${job.jobStatus}</span>
                                    </div>
                                    <div class="text-muted small mb-2 text-truncate">${projectLabelText || '&nbsp;'}</div>
                                    <div>
                                        <strong>Assigned:</strong>
                                        <div class="assigned-users-grid mt-2" id="assigned-users-for-job-${job.jobID}">
                                            ${assignedUsersHtml}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    }).join('');
                }
                jobListEl.innerHTML = listHtml;
                setupDroppableAreas();
                setupDraggableItems();
                setupTimePillClickEvents();
                applyAvatarFallbacks(jobListEl);
            }
            // ... (rest of the functions are unchanged)

            function getStatusBadgeClass(status) {
                switch (status?.toLowerCase()) {
                    case 'completed':
                        return 'bg-success-lt';
                    case 'in progress':
                        return 'bg-info-lt';
                    case 'on hold':
                        return 'bg-warning-lt';
                    case 'cancelled':
                        return 'bg-danger-lt';
                    default:
                        return 'bg-warning-lt';
                }
            }

            function setupDraggableItems() {
                console.log('Setting up draggable items');
                const draggableItems = document.querySelectorAll('[data-draggable="true"]');
                draggableItems.forEach(item => {
                    item.removeEventListener('dragstart', handleDragStart);
                    item.removeEventListener('dragend', handleDragEnd);
                    item.addEventListener('dragstart', handleDragStart);
                    item.addEventListener('dragend', handleDragEnd);

                    if (item.dataset.origin === 'available') {
                        item.removeEventListener('click', handleUserClick);
                        item.addEventListener('click', handleUserClick);
                    } else {
                        item.removeEventListener('click', handleUserClick);
                    }
                });
            }

            function handleUserClick(e) {
                const item = e.currentTarget;
                if (item.dataset.origin === 'available') {
                    e.preventDefault();
                    item.classList.toggle('is-selected');
                }
            }

            function handleDragStart(e) {
                const item = e.currentTarget;
                const origin = item.dataset.origin;
                console.log('Drag start:', origin === 'leave' ? item.dataset.assignmentId : item.dataset.userId);

                if (origin === 'leave') {
                    const assignmentId = item.dataset.assignmentId;
                    const userId = item.dataset.userId;
                    const userName = item.dataset.userName || 'Crew';
                    const transferData = {
                        origin: 'leave',
                        assignmentData: {
                            assignmentId: assignmentId ? parseInt(assignmentId, 10) : null,
                            userId: userId ? parseInt(userId, 10) : null,
                            userName
                        }
                    };

                    const dragPreview = document.createElement('div');
                    dragPreview.className = 'drag-preview';
                    dragPreview.textContent = `Removing ${userName}`;
                    document.body.appendChild(dragPreview);
                    e.dataTransfer.setDragImage(dragPreview, 0, 0);
                    setTimeout(() => document.body.removeChild(dragPreview), 0);

                    e.dataTransfer.setData('text/plain', JSON.stringify(transferData));
                    e.dataTransfer.effectAllowed = 'move';
                    item.classList.add('is-dragging');
                    unassignedZone.classList.remove('d-none');
                    return;
                }

                let selectedItems = [];

                if (origin === 'available') {
                    selectedItems = document.querySelectorAll('.user-list-item[data-origin="available"].is-selected');
                    if (selectedItems.length === 0) {
                        item.classList.add('is-selected');
                        selectedItems = [item];
                    }
                } else if (origin === 'assigned') {
                    document.querySelectorAll('[data-draggable="true"].is-selected').forEach(si => si.classList.remove('is-selected'));
                    item.classList.add('is-selected');
                    selectedItems = [item];
                }

                const userData = Array.from(selectedItems).map(si => ({
                    userId: si.dataset.userId,
                    userName: si.dataset.userName,
                    startTime: si.dataset.startTime || null,
                    endTime: si.dataset.endTime || null
                }));
                const sourceJobId = item.closest('.job-card') ? item.closest('.job-card').dataset.jobId : null;

                const userDataToTransfer = userData.map(user => ({
                    ...user,
                    isSubEmployee: item.dataset.isSubEmployee === 'true'
                }));

                const transferData = {
                    userData: userDataToTransfer,
                    sourceJobId: sourceJobId,
                    origin: origin
                };

                e.dataTransfer.setData('text/plain', JSON.stringify(transferData));
                e.dataTransfer.effectAllowed = 'move';

                const dragPreview = document.createElement('div');
                dragPreview.className = 'drag-preview';
                dragPreview.textContent = `Dragging ${selectedItems.length} user${selectedItems.length > 1 ? 's' : ''}`;
                document.body.appendChild(dragPreview);
                e.dataTransfer.setDragImage(dragPreview, 0, 0);
                setTimeout(() => document.body.removeChild(dragPreview), 0);

                selectedItems.forEach(si => si.classList.add('is-dragging'));
                if (origin === 'assigned') {
                    unassignedZone.classList.remove('d-none');
                }
            }

            function handleDragEnd() {
                console.log('Drag end');
                const draggingItems = document.querySelectorAll('[data-draggable="true"].is-dragging');
                draggingItems.forEach(item => item.classList.remove('is-dragging'));
                unassignedZone.classList.add('d-none');
                if (leaveAssignmentZone) {
                    leaveAssignmentZone.classList.remove('is-over');
                }
            }

            function setupDroppableAreas() {
                console.log('Setting up droppable areas');
                const jobCards = document.querySelectorAll('.job-card');
                jobCards.forEach(card => {
                    card.removeEventListener('dragover', handleDragOver);
                    card.removeEventListener('dragleave', handleDragLeave);
                    card.removeEventListener('drop', handleDrop);

                    card.addEventListener('dragover', handleDragOver);
                    card.addEventListener('dragleave', handleDragLeave);
                    card.addEventListener('drop', handleDrop);
                });

                unassignedZone.removeEventListener('dragover', handleUnassignedDragOver);
                unassignedZone.removeEventListener('dragleave', handleUnassignedDragLeave);
                unassignedZone.removeEventListener('drop', handleUnassignedDrop);

                unassignedZone.addEventListener('dragover', handleUnassignedDragOver);
                unassignedZone.addEventListener('dragleave', handleUnassignedDragLeave);
                unassignedZone.addEventListener('drop', handleUnassignedDrop);

                if (leaveAssignmentZone) {
                    leaveAssignmentZone.removeEventListener('dragover', handleLeaveDragOver);
                    leaveAssignmentZone.removeEventListener('dragleave', handleLeaveDragLeave);
                    leaveAssignmentZone.removeEventListener('drop', handleLeaveDrop);

                    leaveAssignmentZone.addEventListener('dragover', handleLeaveDragOver);
                    leaveAssignmentZone.addEventListener('dragleave', handleLeaveDragLeave);
                    leaveAssignmentZone.addEventListener('drop', handleLeaveDrop);
                }
            }

            function setupTimePillClickEvents() {
                console.log('Setting up time pill click events');
                const scheduleTriggers = document.querySelectorAll('[data-action="edit-time"]');
                scheduleTriggers.forEach(trigger => {
                    trigger.removeEventListener('click', handleTimePillClick);
                    trigger.addEventListener('click', handleTimePillClick);
                });
            }

            async function handleTimePillClick(e) {
                console.log('Time pill clicked');
                const userRow = e.currentTarget.closest('.user-list-item');
                if (!userRow) {
                    console.error('No user row found for time pill');
                    return;
                }

                currentUserId = userRow.dataset.userId;
                currentTargetJobId = userRow.dataset.jobId;
                const userName = userRow.dataset.userName;
                const startTime = userRow.dataset.startTime;
                const endTime = userRow.dataset.endTime;

                isEditing = true;
                jobModalTitle.textContent = `Edit Schedule for ${userName}`;

                const startDate = startTime && startTime !== 'N/A' ? new Date(startTime) : new Date(`${scheduleDateEl.value}T07:00:00`);
                const endDate = endTime && endTime !== 'N/A' ? new Date(endTime) : new Date(`${scheduleDateEl.value}T15:00:00`);
                const startTimeFormatted = startDate.toLocaleString('en-US', { hour: '2-digit', minute: '2-digit', hour12: false });
                const endTimeFormatted = endDate.toLocaleString('en-US', { hour: '2-digit', minute: '2-digit', hour12: false });

                startFp.setDate(startTimeFormatted);
                endFp.setDate(endTimeFormatted);

                const assignmentDateIso = formatDateToIso(startDate) || scheduleDateEl.value || formatDateToIso(new Date());
                currentEditingAssignmentDates = [];

                if (currentTargetJobId && currentUserId) {
                    try {
                        const assignmentResponse = await fetchApi(`../../operations/job_operations.php?action=getUserJobAssignments&jobID=${currentTargetJobId}&userID=${currentUserId}`);
                        if (assignmentResponse?.success && Array.isArray(assignmentResponse.assignments)) {
                            currentEditingAssignmentDates = assignmentResponse.assignments
                                .map(item => item.date || (item.startTime ? item.startTime.split(' ')[0] : null))
                                .filter(Boolean);
                        } else {
                            currentEditingAssignmentDates = [];
                        }
                    } catch (error) {
                        console.error('Failed to fetch user assignments for job:', error);
                        currentEditingAssignmentDates = [];
                    }
                }

                const weekReferenceDate = scheduleDateEl.value || assignmentDateIso;
                const allowedWeekDates = new Set(getWeekIsoDates(weekReferenceDate));
                currentEditingAssignmentDates = currentEditingAssignmentDates.filter(date => allowedWeekDates.has(date));

                if (jobDaySelection) {
                    const referenceDate = currentEditingAssignmentDates[0] || weekReferenceDate;
                    jobDaySelection.configure(referenceDate, {
                        selectedDates: currentEditingAssignmentDates.length > 0 ? currentEditingAssignmentDates : [referenceDate],
                        lockSelection: false,
                        hintText: currentEditingAssignmentDates.length > 0
                            ? 'Select the days to keep this crew member on the job.'
                            : 'Select the days you want to update for this crew member.',
                        autoSelectFallback: currentEditingAssignmentDates.length === 0
                    });
                }

                // Hide bulk assign checkbox for editing single user
                document.getElementById('bulkAssignContainer').style.display = 'none';

                const modalElement = document.getElementById('jobModal');
                const assignBtn = modalElement.querySelector('#assignUserButton');
                const cancelBtn = modalElement.querySelector('.btn-secondary');

                const handleAssign = async () => {
                    const startTimeVal = document.getElementById('startTime').value;
                    const endTimeVal = document.getElementById('endTime').value;
                    const selectedDates = jobDaySelection ? jobDaySelection.getSelectedDates() : [];
                    const uniqueSelectedDates = [...new Set(selectedDates)];

                    if (uniqueSelectedDates.length === 0) {
                        if (!isEditing || currentEditingAssignmentDates.length === 0) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Validation Error',
                                text: 'Select at least one day or use Clear all to remove this assignment.',
                                timer: 2000,
                                showConfirmButton: false
                            });
                            return;
                        }

                        isProcessing = true;
                        try {
                            const removalResponse = await removeJobAssignmentsForDates(currentTargetJobId, currentUserId, currentEditingAssignmentDates);
                            if (!removalResponse?.success) {
                                throw new Error(removalResponse?.error || 'Failed to remove schedule.');
                            }
                            Swal.fire({
                                icon: 'success',
                                title: 'Schedule Updated',
                                text: `Removed ${currentEditingAssignmentDates.length} day${currentEditingAssignmentDates.length > 1 ? 's' : ''} from this crew member.`,
                                timer: 1500,
                                showConfirmButton: false
                            });
                            currentEditingAssignmentDates = [];
                            jobModal.hide();
                            await fetchLeaveAssignments(scheduleDateEl.value);
                            await fetchActiveJobs(scheduleDateEl.value);
                            await fetchAllUsers();
                        } catch (error) {
                            console.error('Failed to remove assignments:', error);
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: error.message || 'Failed to remove schedule.',
                                timer: 2000,
                                showConfirmButton: false
                            });
                        } finally {
                            isProcessing = false;
                        }
                        return;
                    }

                    if (!startTimeVal || !endTimeVal) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Validation Error',
                            text: 'Both start and end times are required.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                        return;
                    }

                    const primaryDate = uniqueSelectedDates[0] || scheduleDateEl.value || assignmentDateIso;
                    const startDateTime = new Date(`${primaryDate}T${startTimeVal}:00`);
                    const endDateTime = new Date(`${primaryDate}T${endTimeVal}:00`);
                    if (endDateTime <= startDateTime) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Validation Error',
                            text: 'End time cannot be before or equal to start time.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                        return;
                    }
                    const entries = createScheduleEntries(uniqueSelectedDates, startTimeVal, endTimeVal);
                    if (!entries.length) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Validation Error',
                            text: 'Unable to determine which days to update.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                        return;
                    }

                    isProcessing = true;
                    try {
                        const userDetails = allUsers.find(u => u.userID == currentUserId);
                        if (!userDetails) {
                            throw new Error(`User with ID ${currentUserId} not found`);
                        }

                        const response = await fetchApi('../../operations/job_operations.php?action=assignUsers', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                jobIDs: [currentTargetJobId],
                                users: entries.map(entry => ({
                                    userID: currentUserId,
                                    isSubEmployee: userDetails.type === 'SubEmployee' || userDetails.type === 'Subcontractor',
                                    startTime: entry.startTime,
                                    endTime: entry.endTime
                                }))
                            })
                        });

                        if (response?.success) {
                            console.log('Schedule updated successfully');
                            const datesToRemove = currentEditingAssignmentDates.filter(date => !uniqueSelectedDates.includes(date));
                            if (datesToRemove.length > 0) {
                                const removalResponse = await removeJobAssignmentsForDates(currentTargetJobId, currentUserId, datesToRemove);
                                if (!removalResponse?.success) {
                                    throw new Error(removalResponse?.error || 'Schedule saved but failed to remove deselected days.');
                                }
                            }
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: `Schedule updated for ${userName} (${entries.length} day${entries.length > 1 ? 's' : ''}).`,
                                timer: 1500,
                                showConfirmButton: false
                            });
                            currentEditingAssignmentDates = uniqueSelectedDates;
                        } else {
                            console.error('Failed to update schedule:', response?.error || 'Unknown error');
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: response?.error || 'Failed to update schedule.',
                                timer: 2000,
                                showConfirmButton: false
                            });
                        }
                    } catch (error) {
                        console.error('Error updating schedule:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: error.message || 'An error occurred while updating the schedule.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    } finally {
                        isProcessing = false;
                        jobModal.hide();
                        await fetchLeaveAssignments(scheduleDateEl.value);
                        await fetchActiveJobs(scheduleDateEl.value);
                        await fetchAllUsers();
                    }
                };

                const handleCancel = () => {
                    jobModal.hide();
                };

                assignBtn.addEventListener('click', handleAssign, { once: true });
                cancelBtn.addEventListener('click', handleCancel, { once: true });
                modalElement.addEventListener('hidden.bs.modal', () => {
                    assignBtn.removeEventListener('click', handleAssign);
                    cancelBtn.removeEventListener('click', handleCancel);
                    isEditing = false;
                    currentUserId = null;
                    currentTargetJobId = null;
                    currentEditingAssignmentDates = [];
                    if (jobDaySelection) {
                        jobDaySelection.reset();
                        const fallbackDate = scheduleDateEl.value || formatDateToIso(new Date());
                        jobDaySelection.configure(fallbackDate, { selectedDates: [fallbackDate] });
                    }
                }, { once: true });

                jobModal.show();
            }

            function handleDragOver(e) {
                e.preventDefault();
                e.currentTarget.classList.add('is-over');
            }

            function handleDragLeave(e) {
                e.currentTarget.classList.remove('is-over');
            }

            async function handleDrop(e) {
                console.log('Drop on job card');
                e.preventDefault();
                e.currentTarget.classList.remove('is-over');
                if (isProcessing) {
                    console.log('Drop skipped: processing in progress');
                    return;
                }
                isProcessing = true;

                try {
                    const transferData = JSON.parse(e.dataTransfer.getData('text/plain'));
                    currentTargetJobId = e.currentTarget.dataset.jobId;

                    if (transferData.userData && currentTargetJobId) {
                        const assignmentPayload = [];
                        const bulkAssignContainer = document.getElementById('bulkAssignContainer');
                        const bulkAssignCheckbox = document.getElementById('bulkAssign');

                        if (transferData.userData.length > 1) {
                            bulkAssignContainer.style.display = 'block';
                            bulkAssignCheckbox.checked = true;
                        } else {
                            bulkAssignContainer.style.display = 'none';
                            bulkAssignCheckbox.checked = false;
                        }

                        let sharedSelection = null;

                        const appendAssignmentsForUser = (selection, userId, isSubEmployee) => {
                            const entries = createScheduleEntries(selection.selectedDates, selection.startTimeValue, selection.endTimeValue);
                            if (!entries.length) {
                                console.warn(`No schedule entries generated for user ${userId}.`);
                                return;
                            }
                            entries.forEach(entry => {
                                assignmentPayload.push({
                                    userID: userId,
                                    isSubEmployee,
                                    startTime: entry.startTime,
                                    endTime: entry.endTime
                                });
                            });
                        };

                        for (let i = 0; i < transferData.userData.length; i++) {
                            const user = transferData.userData[i];
                            const userDetails = allUsers.find(u => u.userID == user.userId);
                            if (!userDetails) {
                                console.error(`User with ID ${user.userId} not found`);
                                continue;
                            }

                            const isSubEmployee = userDetails.type === 'SubEmployee' || userDetails.type === 'Subcontractor';

                            if (sharedSelection) {
                                appendAssignmentsForUser(sharedSelection, user.userId, isSubEmployee);
                                continue;
                            }

                            jobModalTitle.textContent = `Set Schedule for ${userDetails.first_name} ${userDetails.last_name}`;
                            const defaultStartTime = user.startTime ? new Date(user.startTime).toLocaleString('en-US', { hour: '2-digit', minute: '2-digit', hour12: false }) : '07:00';
                            const defaultEndTime = user.endTime ? new Date(user.endTime).toLocaleString('en-US', { hour: '2-digit', minute: '2-digit', hour12: false }) : '15:00';
                            startFp.setDate(defaultStartTime);
                            endFp.setDate(defaultEndTime);

                            const preselectedDates = [];
                            if (user.startTime) {
                                const parsedStart = new Date(user.startTime);
                                const isoDate = formatDateToIso(parsedStart);
                                if (isoDate) {
                                    preselectedDates.push(isoDate);
                                }
                            }
                            if (preselectedDates.length === 0 && scheduleDateEl.value) {
                                preselectedDates.push(scheduleDateEl.value);
                            }

                            if (jobDaySelection) {
                                const referenceDate = preselectedDates[0] || scheduleDateEl.value || formatDateToIso(new Date());
                                jobDaySelection.configure(referenceDate, {
                                    selectedDates: preselectedDates.length ? preselectedDates : [referenceDate],
                                    lockSelection: false,
                                    hintText: 'Select the days you want to schedule this crew member.',
                                    autoSelectFallback: preselectedDates.length === 0
                                });
                            }

                            const result = await new Promise((resolve) => {
                                const modalElement = document.getElementById('jobModal');
                                const assignBtn = modalElement.querySelector('#assignUserButton');
                                const cancelBtn = modalElement.querySelector('.btn-secondary');

                                const handleAssign = () => {
                                    const startTimeVal = document.getElementById('startTime').value;
                                    const endTimeVal = document.getElementById('endTime').value;
                                    const selectedDates = jobDaySelection ? jobDaySelection.getSelectedDates() : [];
                                    if (!startTimeVal || !endTimeVal) {
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Validation Error',
                                            text: 'Both start and end times are required.',
                                            timer: 2000,
                                            showConfirmButton: false
                                        });
                                        return;
                                    }
                                    if (selectedDates.length === 0) {
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Validation Error',
                                            text: 'Select at least one day to apply this schedule.',
                                            timer: 2000,
                                            showConfirmButton: false
                                        });
                                        return;
                                    }
                                    const uniqueSelectedDates = [...new Set(selectedDates)];
                                    const firstDate = uniqueSelectedDates[0] || scheduleDateEl.value || formatDateToIso(new Date());
                                    const startDateTime = new Date(`${firstDate}T${startTimeVal}:00`);
                                    const endDateTime = new Date(`${firstDate}T${endTimeVal}:00`);
                                    if (endDateTime <= startDateTime) {
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Validation Error',
                                            text: 'End time cannot be before or equal to start time.',
                                            timer: 2000,
                                            showConfirmButton: false
                                        });
                                        return;
                                    }
                                    const entries = createScheduleEntries(uniqueSelectedDates, startTimeVal, endTimeVal);
                                    if (!entries.length) {
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Validation Error',
                                            text: 'Unable to determine which days to assign.',
                                            timer: 2000,
                                            showConfirmButton: false
                                        });
                                        return;
                                    }
                                    jobModal.hide();
                                    resolve({
                                        startTimeValue: startTimeVal,
                                        endTimeValue: endTimeVal,
                                        selectedDates: uniqueSelectedDates
                                    });
                                };

                                const handleCancel = () => {
                                    jobModal.hide();
                                    resolve(null);
                                };

                                assignBtn.addEventListener('click', handleAssign, { once: true });
                                cancelBtn.addEventListener('click', handleCancel, { once: true });
                                modalElement.addEventListener('hidden.bs.modal', () => {
                                    assignBtn.removeEventListener('click', handleAssign);
                                    cancelBtn.removeEventListener('click', handleCancel);
                                    if (jobDaySelection) {
                                        jobDaySelection.reset();
                                        const fallbackDate = scheduleDateEl.value || formatDateToIso(new Date());
                                        jobDaySelection.configure(fallbackDate, { selectedDates: [fallbackDate] });
                                    }
                                    resolve(null);
                                }, { once: true });

                                jobModal.show();
                            });

                            if (!result) {
                                console.log(`Assignment cancelled for user ${user.userId}`);
                                break;
                            }

                            appendAssignmentsForUser(result, user.userId, isSubEmployee);

                            if (bulkAssignCheckbox.checked && i === 0) {
                                sharedSelection = {
                                    startTimeValue: result.startTimeValue,
                                    endTimeValue: result.endTimeValue,
                                    selectedDates: [...result.selectedDates]
                                };
                            }
                        }

                        if (jobDaySelection) {
                            jobDaySelection.reset();
                            const fallbackDate = scheduleDateEl.value || formatDateToIso(new Date());
                            jobDaySelection.configure(fallbackDate, { selectedDates: [fallbackDate] });
                        }

                        if (assignmentPayload.length === 0) {
                            console.log('No users to assign, operation cancelled');
                            return;
                        }

                        console.log('Sending payload to assignUsers:', JSON.stringify({ jobIDs: [currentTargetJobId], users: assignmentPayload }, null, 2));
                        const response = await fetchApi('../../operations/job_operations.php?action=assignUsers', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ jobIDs: [currentTargetJobId], users: assignmentPayload })
                        });

                        if (response?.success) {
                            console.log('Users assigned successfully');
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: `Assigned ${assignmentPayload.length} assignment(s) successfully!`,
                                timer: 1500,
                                showConfirmButton: false
                            });
                        } else {
                            console.error('Failed to assign users:', response?.error || 'Unknown error');
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: response?.error || 'Failed to assign users.',
                                timer: 2000,
                                showConfirmButton: false
                            });
                        }
                    } else {
                        console.error('Invalid drop data or target job ID');
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Invalid drop data or target job ID.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                } catch (error) {
                    console.error('Error during drop:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: error.message || 'An error occurred while assigning users.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                } finally {
                    if (jobDaySelection) {
                        jobDaySelection.reset();
                        const fallbackDate = scheduleDateEl.value || formatDateToIso(new Date());
                        jobDaySelection.configure(fallbackDate, { selectedDates: [fallbackDate] });
                    }
                    isProcessing = false;
                    document.querySelectorAll('[data-draggable="true"].is-selected').forEach(si => si.classList.remove('is-selected'));
                    await fetchLeaveAssignments(scheduleDateEl.value);
                    await fetchActiveJobs(scheduleDateEl.value);
                    await fetchAllUsers();
                }
            }

            function handleUnassignedDragOver(e) {
                e.preventDefault();
                unassignedZone.classList.add('is-over');
            }

            function handleUnassignedDragLeave() {
                unassignedZone.classList.remove('is-over');
            }

            async function handleUnassignedDrop(e) {
                console.log('Drop on unassigned zone');
                e.preventDefault();
                unassignedZone.classList.remove('is-over');
                if (isProcessing) {
                    console.log('Unassigned drop skipped: processing in progress');
                    return;
                }
                isProcessing = true;

                try {
                    const transferData = JSON.parse(e.dataTransfer.getData('text/plain'));

                    if (transferData.origin === 'leave') {
                        const assignmentId = transferData.assignmentData?.assignmentId;
                        if (!assignmentId) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Invalid leave assignment data.',
                                timer: 2000,
                                showConfirmButton: false
                            });
                            return;
                        }

                        const response = await fetchApi('../../operations/job_operations.php?action=deleteLeaveAssignment', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ assignmentID: assignmentId })
                        });

                        if (response?.success) {
                            console.log('Leave assignment removed successfully');
                            const leaveUserId = transferData.assignmentData?.userId ? parseInt(transferData.assignmentData.userId, 10) : null;
                            if (leaveUserId !== null && !Number.isNaN(leaveUserId)) {
                                assignedUsers = assignedUsers.filter(id => id !== leaveUserId);
                            }
                            const removedName = transferData.assignmentData?.userName || 'Crew member';
                            Swal.fire({
                                icon: 'success',
                                title: 'Leave Removed',
                                text: `Removed ${removedName} from leave.`,
                                timer: 1500,
                                showConfirmButton: false
                            });
                        } else {
                            console.error('Failed to remove leave assignment:', response?.error || 'Unknown error');
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: response?.error || 'Failed to remove leave assignment.',
                                timer: 2000,
                                showConfirmButton: false
                            });
                        }
                        return;
                    }

                    if (transferData.origin !== 'assigned' || !transferData.sourceJobId || !transferData.userData) {
                        console.error('Invalid unassign drop data');
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Invalid unassign drop data.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                        return;
                    }

                    const removalResults = [];
                    for (const user of transferData.userData) {
                        const userIdNumeric = parseInt(user.userId, 10);
                        if (Number.isNaN(userIdNumeric)) {
                            console.warn('Skipping removal for invalid user ID:', user.userId);
                            continue;
                        }
                        const assignmentDate = (user.startTime && user.startTime.includes(' '))
                            ? user.startTime.split(' ')[0]
                            : (scheduleDateEl.value || null);
                        if (!assignmentDate) {
                            console.warn('Skipping removal for user without resolvable date:', user);
                            continue;
                        }
                        const removalResponse = await fetchApi('../../operations/job_operations.php?action=removeUserJobAssignments', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                jobID: transferData.sourceJobId,
                                userID: userIdNumeric,
                                dates: [assignmentDate]
                            })
                        });
                        if (removalResponse?.success) {
                            const removedCount = removalResponse.removed ?? 0;
                            if (removedCount > 0) {
                                removalResults.push({ userId: userIdNumeric, removed: removedCount });
                            } else {
                                console.warn('Removal response succeeded but removed 0 rows for user:', user.userId);
                            }
                        } else {
                            console.error('Failed to remove assignment for user:', user.userId, removalResponse?.error);
                        }
                    }

                    const totalRemoved = removalResults.reduce((sum, result) => sum + (result.removed || 0), 0);
                    if (totalRemoved > 0) {
                        const uniqueRemovedUsers = new Set(removalResults.map(result => result.userId));
                        uniqueRemovedUsers.forEach(userId => {
                            const index = assignedUsers.indexOf(userId);
                            if (index !== -1) {
                                assignedUsers.splice(index, 1);
                            }
                        });
                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: `Removed ${totalRemoved} assignment${totalRemoved > 1 ? 's' : ''} for ${uniqueRemovedUsers.size} crew member${uniqueRemovedUsers.size > 1 ? 's' : ''}.`,
                            timer: 1500,
                            showConfirmButton: false
                        });
                    } else {
                        console.error('No assignments were removed during unassign operation.');
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Failed to remove any assignments for the selected crew.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                } catch (error) {
                    console.error('Unassigned drop error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: error.message || 'An error occurred while unassigning users.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                } finally {
                    isProcessing = false;
                    document.querySelectorAll('[data-draggable="true"].is-selected').forEach(si => si.classList.remove('is-selected'));
                    await fetchLeaveAssignments(scheduleDateEl.value);
                    await fetchActiveJobs(scheduleDateEl.value);
                    await fetchAllUsers();
                }
            }

            function handleLeaveDragOver(e) {
                e.preventDefault();
                if (leaveAssignmentZone) {
                    leaveAssignmentZone.classList.add('is-over');
                }
            }

            function handleLeaveDragLeave() {
                if (leaveAssignmentZone) {
                    leaveAssignmentZone.classList.remove('is-over');
                }
            }

            function formatLeaveUserBadges(users) {
                return users.map(user => `<span class="badge bg-yellow-lt text-dark me-1 mb-1">${user.userName}</span>`).join('');
            }

            function handleLeaveDrop(e) {
                e.preventDefault();
                if (leaveAssignmentZone) {
                    leaveAssignmentZone.classList.remove('is-over');
                }

                if (isProcessing) {
                    return;
                }

                let transferData = null;
                try {
                    const data = e.dataTransfer.getData('text/plain');
                    transferData = data ? JSON.parse(data) : null;
                } catch (error) {
                    console.error('Invalid leave drop data:', error);
                }

                if (!transferData || transferData.origin !== 'available' || !Array.isArray(transferData.userData) || transferData.userData.length === 0) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Invalid Selection',
                        text: 'Drag crew from the Assignable Crew list to assign leave.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    return;
                }

                pendingLeaveUsers = transferData.userData;
                const selectedCount = pendingLeaveUsers.length;
                const badgeMarkup = formatLeaveUserBadges(pendingLeaveUsers);

                if (leaveAssignmentForm) {
                    leaveAssignmentForm.reset();
                }
                if (leaveSelectedUsersEl) {
                    leaveSelectedUsersEl.innerHTML = badgeMarkup;
                    leaveSelectedUsersEl.classList.remove('text-muted');
                }
                if (leaveModalTitle) {
                    leaveModalTitle.textContent = selectedCount === 1
                        ? `Assign Leave: ${pendingLeaveUsers[0].userName}`
                        : `Assign Leave (${selectedCount} crew)`;
                }
                if (leaveDateDisplay) {
                    try {
                        leaveDateDisplay.textContent = new Date(scheduleDateEl.value).toLocaleDateString('en-US', {
                            weekday: 'long',
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric'
                        });
                    } catch (error) {
                        console.error('Failed to format leave date:', error);
                        leaveDateDisplay.textContent = scheduleDateEl.value || '';
                    }
                }

                leaveStartFp.setDate('08:00', true, 'H:i');
                leaveEndFp.setDate('17:00', true, 'H:i');

                if (leaveDaySelection) {
                    const referenceDate = scheduleDateEl.value || formatDateToIso(new Date());
                    leaveDaySelection.configure(referenceDate, {
                        selectedDates: [referenceDate],
                        lockSelection: false,
                        hintText: 'Select the days you want to assign leave.'
                    });
                    if (leaveDateDisplay) {
                        leaveDateDisplay.textContent = 'Select days using the checkboxes above.';
                    }
                }

                leaveModal.show();
            }

            async function handleLeaveAssign() {
                if (pendingLeaveUsers.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'No Crew Selected',
                        text: 'Select at least one crew member before assigning leave.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    return;
                }

                const selectedTypeEl = leaveAssignmentForm.querySelector('input[name="leaveType"]:checked');
                if (!selectedTypeEl) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validation Error',
                        text: 'Select a leave type.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    return;
                }

                const startTimeVal = document.getElementById('leaveStartTime').value;
                const endTimeVal = document.getElementById('leaveEndTime').value;
                if (!startTimeVal || !endTimeVal) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validation Error',
                        text: 'Both start and end times are required for leave.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    return;
                }

                const selectedDates = leaveDaySelection ? leaveDaySelection.getSelectedDates() : [];
                if (selectedDates.length === 0) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validation Error',
                        text: 'Select at least one day to apply this leave.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    return;
                }

                const uniqueLeaveDates = [...new Set(selectedDates)];
                const primaryLeaveDate = uniqueLeaveDates[0] || scheduleDateEl.value || formatDateToIso(new Date());
                const startDate = new Date(`${primaryLeaveDate}T${startTimeVal}:00`);
                const endDate = new Date(`${primaryLeaveDate}T${endTimeVal}:00`);
                if (Number.isNaN(startDate.valueOf()) || Number.isNaN(endDate.valueOf())) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validation Error',
                        text: 'Provide valid start and end times.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    return;
                }

                if (endDate <= startDate) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validation Error',
                        text: 'End time must be after start time.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    return;
                }

                const leaveEntries = createScheduleEntries(uniqueLeaveDates, startTimeVal, endTimeVal);
                if (!leaveEntries.length) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validation Error',
                        text: 'Unable to determine the dates for this leave assignment.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    return;
                }

                const userIds = pendingLeaveUsers
                    .map(user => parseInt(user.userId, 10))
                    .filter(id => !Number.isNaN(id));

                if (userIds.length === 0) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Unable to determine selected crew members.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    return;
                }

                let shouldRefresh = false;
                isProcessing = true;
                try {
                    for (const entry of leaveEntries) {
                        const payload = {
                            assignmentType: selectedTypeEl.value,
                            userIDs: userIds,
                            startTime: entry.startTime,
                            endTime: entry.endTime
                        };

                        const response = await fetchApi('../../operations/job_operations.php?action=createLeaveAssignment', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(payload)
                        });

                        if (!response?.success) {
                            throw new Error(response?.error || `Failed to assign leave for ${entry.startTime.split(' ')[0]}.`);
                        }
                    }

                    shouldRefresh = true;
                    Swal.fire({
                        icon: 'success',
                        title: 'Leave Assigned',
                        text: `${userIds.length} crew member${userIds.length > 1 ? 's' : ''} assigned to leave for ${leaveEntries.length} day${leaveEntries.length > 1 ? 's' : ''}.`,
                        timer: 1500,
                        showConfirmButton: false
                    });
                } catch (error) {
                    console.error('Leave assignment failed:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: error.message || 'Failed to assign leave.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                } finally {
                    isProcessing = false;
                    if (shouldRefresh) {
                        leaveModal.hide();
                        pendingLeaveUsers = [];
                        if (leaveDaySelection) {
                            leaveDaySelection.reset();
                            const fallbackDate = scheduleDateEl.value || formatDateToIso(new Date());
                            leaveDaySelection.configure(fallbackDate, { selectedDates: [fallbackDate] });
                        }
                        document.querySelectorAll('[data-draggable="true"].is-selected').forEach(si => si.classList.remove('is-selected'));
                        await fetchLeaveAssignments(scheduleDateEl.value);
                        await fetchActiveJobs(scheduleDateEl.value);
                        await fetchAllUsers();
                    }
                }
            }

            saveLeaveAssignmentButton.addEventListener('click', handleLeaveAssign);
            leaveModalElement.addEventListener('hidden.bs.modal', () => {
                if (leaveAssignmentForm) {
                    leaveAssignmentForm.reset();
                }
                pendingLeaveUsers = [];
                if (leaveSelectedUsersEl) {
                    leaveSelectedUsersEl.textContent = 'No crew selected yet.';
                    leaveSelectedUsersEl.classList.add('text-muted');
                }
                if (leaveModalTitle) {
                    leaveModalTitle.textContent = 'Assign Leave';
                }
                if (leaveDateDisplay) {
                    leaveDateDisplay.textContent = '';
                }
                if (leaveDaySelection) {
                    leaveDaySelection.reset();
                    const fallbackDate = scheduleDateEl.value || formatDateToIso(new Date());
                    leaveDaySelection.configure(fallbackDate, { selectedDates: [fallbackDate] });
                }
                document.querySelectorAll('[data-draggable="true"].is-selected').forEach(si => si.classList.remove('is-selected'));
            });

            userSearchInput.addEventListener('input', () => {
                currentSearchTerm = userSearchInput.value.trim().toLowerCase();
                console.log('Filtering users with term:', currentSearchTerm);
                renderUserList(allUsers);
            });

            init();
        });
    </script>
<?php include_once('../components/footer.php'); ?>
