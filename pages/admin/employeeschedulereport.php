<?php
include_once('header.php');
?>

<!-- Include FullCalendar CSS -->
<link href='../../dist/libs/fullcalendar/index.global.min.css' rel='stylesheet' />

<style>
    #calendar {
        min-height: 600px;
        height: 100%;
    }

    .owner-filter-group .btn {
        min-width: 110px;
        text-transform: capitalize;
    }

    .fc-event-dot {
        border-color: transparent !important;
    }

    .modal.modal-blur {
        z-index: 1055;
    }
</style>

<!-- Page header -->
<div class="page-header d-print-none">
    <div class="container-xl">
        <div class="row g-2 align-items-center">
            <div class="col">
                <h2 class="page-title">Jobs Calendar</h2>
                <div class="text-secondary mt-1">Review scheduled assignments with quick owner and status filters.</div>
            </div>
        </div>
    </div>
</div>

<!-- Page body -->
<div class="page-body">
    <div class="container-xl">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">Calendar Overview</h3>
                <div class="ms-auto d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="calendarTodayBtn">Go to Today</button>
                </div>
            </div>
            <div class="card-body border-bottom py-3">
                <div class="row g-2 align-items-end">
                    <div class="col-sm-6 col-md-3">
                        <label for="calendarStartDate" class="form-label">Start Date</label>
                        <input type="date" class="form-control" id="calendarStartDate">
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <label for="calendarEndDate" class="form-label">End Date</label>
                        <input type="date" class="form-control" id="calendarEndDate">
                    </div>
                    <div class="col-sm-6 col-md-2">
                        <label class="form-label d-none d-sm-block">&nbsp;</label>
                        <button type="button" class="btn btn-secondary w-100" id="calendarThisWeekBtn">This Week</button>
                    </div>
                    <div class="col-sm-12 col-md">
                        <label class="form-label mb-1 d-block">Owner</label>
                        <div class="btn-group owner-filter-group flex-wrap" role="group" aria-label="Owner filter">
                            <input type="radio" class="btn-check" name="ownerFilter" id="ownerFilterAll" value="all" checked>
                            <label class="btn btn-outline-primary" for="ownerFilterAll">All</label>

                            <input type="radio" class="btn-check" name="ownerFilter" id="ownerFilterAndrew" value="andrew">
                            <label class="btn btn-outline-primary" for="ownerFilterAndrew">Andrew</label>

                            <input type="radio" class="btn-check" name="ownerFilter" id="ownerFilterother" value="other">
                            <label class="btn btn-outline-primary" for="ownerFilterother">Other</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body border-bottom py-3">
                <h4 class="card-title mb-2">Status Legend</h4>
                <div class="text-secondary mb-3">Use these checkboxes to filter jobs on the calendar by their status.</div>
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <label class="form-check form-check-inline m-0">
                        <input class="form-check-input status-filter" type="checkbox" id="statusFilterCompleted" data-status="completed" checked>
                        <span class="form-check-label"><span class="badge bg-success me-2"></span>Completed</span>
                    </label>
                    <label class="form-check form-check-inline m-0">
                        <input class="form-check-input status-filter" type="checkbox" id="statusFilterInProgress" data-status="in progress" checked>
                        <span class="form-check-label"><span class="badge bg-primary me-2"></span>In Progress</span>
                    </label>
                    <label class="form-check form-check-inline m-0">
                        <input class="form-check-input status-filter" type="checkbox" id="statusFilterOnHold" data-status="on hold" checked>
                        <span class="form-check-label"><span class="badge bg-secondary me-2"></span>On Hold</span>
                    </label>
                    <label class="form-check form-check-inline m-0">
                        <input class="form-check-input status-filter" type="checkbox" id="statusFilterCancelled" data-status="cancelled" checked>
                        <span class="form-check-label"><span class="badge bg-danger me-2"></span>Cancelled</span>
                    </label>
                    <label class="form-check form-check-inline m-0">
                        <input class="form-check-input status-filter" type="checkbox" id="statusFilterPending" data-status="pending" checked>
                        <span class="form-check-label"><span class="badge bg-warning me-2"></span>Pending</span>
                    </label>
                </div>
            </div>
            <div class="card-body">
                <div id="calendar" class="flex-grow-1"></div>
            </div>
        </div>
    </div>
</div>

<!-- Job Details Modal -->
<div class="modal modal-blur fade" id="job-details-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modal-job-title">Job Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <div class="datagrid-title text-muted mb-1">Status</div>
                        <div class="datagrid-content"><span id="modal-job-status" class="badge"></span></div>
                    </div>
                    <div class="col-md-3">
                        <div class="datagrid-title text-muted mb-1">Owner</div>
                        <div class="datagrid-content" id="modal-job-owner">Unassigned</div>
                    </div>
                    <div class="col-md-3">
                        <div class="datagrid-title text-muted mb-1">Start</div>
                        <div class="datagrid-content" id="modal-job-start"></div>
                    </div>
                    <div class="col-md-3">
                        <div class="datagrid-title text-muted mb-1">End</div>
                        <div class="datagrid-content" id="modal-job-end"></div>
                    </div>
                </div>
                <hr>
                <p class="text-secondary mb-2">Description</p>
                <p id="modal-job-description" class="mb-4"></p>
                <h5 class="modal-title mb-2">Assigned Users</h5>
                <div id="modal-assigned-users-list" class="list-group list-group-flush list-group-hoverable" style="max-height: 220px; overflow-y: auto;">
                    <!-- Assigned users populated via JS -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn me-auto" data-bs-dismiss="modal">Close</button>
                <a href="#" id="modal-job-link" class="btn btn-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 6h-6a2 2 0 0 0 -2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-6" /><path d="M11 13l9 -9" /><path d="M15 4h5v5" /></svg>
                    View Full Details
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Include FullCalendar JS -->
<script src='../../dist/libs/fullcalendar/index.global.min.js'></script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const calendarEl = document.getElementById('calendar');
        const modalElement = document.getElementById('job-details-modal');
        const detailsModal = new bootstrap.Modal(modalElement);

        const startDateInput = document.getElementById('calendarStartDate');
        const endDateInput = document.getElementById('calendarEndDate');
        const ownerFilterRadios = document.querySelectorAll('input[name="ownerFilter"]');
        const statusFilterInputs = document.querySelectorAll('.status-filter');
        const thisWeekBtn = document.getElementById('calendarThisWeekBtn');
        const todayBtn = document.getElementById('calendarTodayBtn');

        let calendar;
        let allEvents = [];

        const statusColors = {
            'completed': 'success',
            'in progress': 'primary',
            'on hold': 'secondary',
            'cancelled': 'danger',
            'pending': 'warning'
        };

        function initializeCalendar() {
            calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth'
                },
                height: 'auto',
                contentHeight: 'auto',
                expandRows: true,
                events: fetchAndProcessEvents,
                eventClick: handleEventClick,
                loading: handleLoading
            });
            calendar.render();
        }

        function normalizeDateTime(value) {
            if (!value) return null;
            const trimmed = String(value).trim();
            if (!trimmed) return null;
            return trimmed.includes('T') ? trimmed : trimmed.replace(' ', 'T');
        }

        function toDateOnly(value) {
            if (!value) return null;
            const date = new Date(value);
            if (Number.isNaN(date.getTime())) return null;
            return date.toISOString().split('T')[0];
        }

        function normalizeOwner(value) {
            return value ? value.trim().toLowerCase() : '';
        }

        function formatRole(role) {
            if (!role) return 'Team Member';
            return role.replace(/([A-Z])/g, ' $1').replace(/\s+/g, ' ').trim();
        }

        function formatTime(value) {
            const normalized = normalizeDateTime(value);
            if (!normalized) return 'N/A';
            const date = new Date(normalized);
            if (Number.isNaN(date.getTime())) return 'N/A';
            return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        }

          function formatTimeRange(start, end) {
              const normalizedStart = normalizeDateTime(start);
              const normalizedEnd = normalizeDateTime(end);
              if (normalizedStart && normalizedEnd) {
                  const startDate = new Date(normalizedStart);
                  const endDate = new Date(normalizedEnd);
                  if (!Number.isNaN(startDate.getTime()) && !Number.isNaN(endDate.getTime())) {
                      const isAllDay =
                          startDate.getHours() === 0 &&
                          startDate.getMinutes() === 0 &&
                          startDate.getSeconds() === 0 &&
                          endDate.getHours() === 23 &&
                          endDate.getMinutes() === 59;
                      if (isAllDay) return 'All day';
                  }
              }
              const startText = formatTime(start);
              const endText = formatTime(end);
              if (startText === 'N/A' && endText === 'N/A') return 'No time recorded';
              if (endText === 'N/A') return startText;
              return `${startText} - ${endText}`;
          }

          function formatStatusLabel(status) {
              if (!status) return 'Pending';
              return status.toString()
                  .replace(/[_-]+/g, ' ')
                  .replace(/\s+/g, ' ')
                  .trim()
                  .replace(/\b\w/g, char => char.toUpperCase());
          }

          function cloneEvent(event) {
              const assignedUsers = Array.isArray(event.extendedProps.assignedUsers)
                  ? event.extendedProps.assignedUsers.map(user => ({ ...user }))
                  : [];
              return {
                  ...event,
                  extendedProps: {
                      ...event.extendedProps,
                      assignedUsers
                  }
              };
          }

          function extractStatus(value, fallback = 'pending') {
              const hasValue = typeof value === 'string' && value.trim().length > 0;
              const raw = hasValue ? value.trim() : fallback;
              return {
                  raw,
                  key: raw.toLowerCase()
              };
          }

          function addDaysToIso(dateIso, days) {
              if (!dateIso) return null;
              const [year, month, day] = dateIso.split('-').map(Number);
              if ([year, month, day].some(Number.isNaN)) return null;
              const date = new Date(Date.UTC(year, month - 1, day));
              date.setUTCDate(date.getUTCDate() + Number(days || 0));
              const y = date.getUTCFullYear();
              const m = String(date.getUTCMonth() + 1).padStart(2, '0');
              const d = String(date.getUTCDate()).padStart(2, '0');
              return `${y}-${m}-${d}`;
          }

          function expandDateRange(startIso, endIso) {
              const startDate = toDateOnly(startIso) || toDateOnly(endIso);
              if (!startDate) return [];
              const endDate = toDateOnly(endIso) || startDate;
              const dates = [];
              let current = startDate;
              while (current && current <= endDate) {
                  dates.push(current);
                  current = addDaysToIso(current, 1);
                  if (!current) break;
              }
              return dates;
          }

          function buildEventsFromJobs(jobs) {
              if (!Array.isArray(jobs) || jobs.length === 0) {
                  return [];
              }

              const jobMetaMap = new Map();
              const eventsByDate = new Map();

              jobs.forEach(job => {
                  const jobID = job.jobID;
                  if (!jobID) return;

                  const startIso = normalizeDateTime(job.startTime);
                  const endIso = normalizeDateTime(job.endTime);
                  const eventDates = expandDateRange(startIso, endIso);
                  if (!eventDates.length) return;

                  const jobStatus = extractStatus(job.jobStatus || job.status);
                  const ownerRaw = job.project_super_admin || job.super_admin || '';
                  const ownerNormalized = normalizeOwner(ownerRaw);
                  const ownerLabel = ownerRaw ? ownerRaw.trim() : 'Unassigned';
                  const assignmentStatus = extractStatus(
                      job.assignment_status || job.assignmentStatus || job.jobStatus || job.status
                  );

                  let meta = jobMetaMap.get(jobID);
                  if (!meta) {
                      meta = {
                          jobID,
                          baseTitle: job.title || 'Untitled Job',
                          description: job.description,
                          owner: ownerNormalized,
                          ownerLabel,
                          statusRaw: jobStatus.raw,
                          statusKey: jobStatus.key,
                          colorName: statusColors[jobStatus.key] || 'secondary',
                          jobStartDate: eventDates[0],
                          jobEndDate: eventDates[eventDates.length - 1],
                          assignedUsersPerDate: new Map()
                      };
                      jobMetaMap.set(jobID, meta);
                  } else {
                      if (eventDates[0] && (!meta.jobStartDate || eventDates[0] < meta.jobStartDate)) {
                          meta.jobStartDate = eventDates[0];
                      }
                      const lastDate = eventDates[eventDates.length - 1];
                      if (lastDate && (!meta.jobEndDate || lastDate > meta.jobEndDate)) {
                          meta.jobEndDate = lastDate;
                      }
                      if (job.title) {
                          meta.baseTitle = job.title;
                      }
                      if (job.description) {
                          meta.description = job.description;
                      }
                      if (ownerNormalized) {
                          meta.owner = ownerNormalized;
                          meta.ownerLabel = ownerLabel;
                      }
                      const updatedColor = statusColors[jobStatus.key];
                      if (updatedColor) {
                          meta.colorName = updatedColor;
                      }
                      meta.statusRaw = jobStatus.raw;
                      meta.statusKey = jobStatus.key;
                  }

                  const firstDate = eventDates[0];
                  const lastDate = eventDates[eventDates.length - 1];

                  eventDates.forEach(dateIso => {
                      const isFirstDate = dateIso === firstDate;
                      const isLastDate = dateIso === lastDate;
                      const displayStartTime = isFirstDate && job.startTime
                          ? job.startTime
                          : `${dateIso} 00:00:00`;
                      const displayEndTime = isLastDate && job.endTime
                          ? job.endTime
                          : `${dateIso} 23:59:59`;

                      const eventKey = `${jobID}_${dateIso}`;
                      if (!eventsByDate.has(eventKey)) {
                          eventsByDate.set(eventKey, {
                              id: `job-${jobID}-${dateIso}`,
                              jobID,
                              title: meta.baseTitle,
                              start: dateIso,
                              end: addDaysToIso(dateIso, 1),
                              allDay: true,
                              url: job.jobID ? `./viewjob.php?jobID=${job.jobID}` : undefined,
                              className: `bg-${meta.colorName}-lt`,
                              extendedProps: {
                                  jobID,
                                  owner: ownerNormalized,
                                  ownerLabel,
                                  baseTitle: meta.baseTitle,
                                  status: jobStatus.raw,
                                  statusKey: jobStatus.key,
                                  colorName: meta.colorName,
                                  description: job.description,
                                  startDate: dateIso,
                                  endDate: dateIso,
                                  jobStartDate: meta.jobStartDate,
                                  jobEndDate: meta.jobEndDate,
                                  assignedUsers: []
                              }
                          });
                      }

                      const perDateUsers = meta.assignedUsersPerDate.get(dateIso) || [];
                      perDateUsers.push({
                          userID: job.userID,
                          first_name: job.user_first_name,
                          last_name: job.user_last_name,
                          role: job.user_role,
                          profile_picture: job.profile_picture,
                          startTime: displayStartTime,
                          endTime: displayEndTime,
                          assignmentDate: dateIso,
                          status: assignmentStatus.raw,
                          statusKey: assignmentStatus.key
                      });
                      meta.assignedUsersPerDate.set(dateIso, perDateUsers);
                  });
              });

              const events = [];
              eventsByDate.forEach(event => {
                  const meta = jobMetaMap.get(event.jobID);
                  if (meta) {
                      const dateIso = event.extendedProps.startDate;
                      const perDateUsers = meta.assignedUsersPerDate.get(dateIso) || [];
                      const colorName = meta.colorName || 'secondary';
                      event.title = meta.baseTitle;
                      event.className = `bg-${colorName}-lt`;
                      Object.assign(event.extendedProps, {
                          status: meta.statusRaw,
                          statusKey: meta.statusKey,
                          colorName,
                          description: meta.description,
                          owner: meta.owner,
                          ownerLabel: meta.ownerLabel,
                          baseTitle: meta.baseTitle,
                          jobStartDate: meta.jobStartDate,
                          jobEndDate: meta.jobEndDate,
                          assignedUsers: perDateUsers.map(user => ({ ...user }))
                      });
                  }
                  events.push(event);
              });

              return events.sort((a, b) => {
                  if (a.start < b.start) return -1;
                  if (a.start > b.start) return 1;
                  if (a.jobID < b.jobID) return -1;
                  if (a.jobID > b.jobID) return 1;
                  if (a.id < b.id) return -1;
                  if (a.id > b.id) return 1;
                  return 0;
              });
          }

          function mergeAssignedUsersData(fetchedUsers, cachedUsers, fallbackStatus, targetDate = null) {
              if (!Array.isArray(fetchedUsers)) {
                  return Array.isArray(cachedUsers) ? cachedUsers.map(user => ({ ...user })) : [];
              }

              const fallbackRaw = typeof fallbackStatus === 'string' && fallbackStatus.trim().length > 0
                  ? fallbackStatus.trim()
                  : 'Pending';
              const fallbackKey = fallbackRaw.toLowerCase();
              const cachedMap = new Map();
              const allowedDates = new Set();

              if (targetDate) {
                  allowedDates.add(targetDate);
              }

              const makeKey = (user) => {
                  if (!user || user.userID == null) return null;
                  const dateKey = user.assignmentDate || toDateOnly(user.startTime) || targetDate || '';
                  return `${user.userID}|${dateKey}`;
              };

              if (Array.isArray(cachedUsers)) {
                  cachedUsers.forEach(user => {
                      const dateKey = user.assignmentDate || toDateOnly(user.startTime);
                      if (dateKey) {
                          allowedDates.add(dateKey);
                      }
                      const key = makeKey(user);
                      if (!key) return;
                      cachedMap.set(key, { ...user });
                  });
              }

              const filteredUsers = fetchedUsers.filter(user => {
                  if (!allowedDates.size) return true;
                  const userDate = user.assignmentDate || toDateOnly(user.startTime);
                  return userDate ? allowedDates.has(userDate) : false;
              });

              if (!filteredUsers.length && Array.isArray(cachedUsers)) {
                  return cachedUsers.map(user => ({ ...user }));
              }

              return filteredUsers.map(user => {
                  const key = makeKey(user);
                  const cached = key ? cachedMap.get(key) : null;
                  const merged = { ...(cached || {}), ...(user || {}) };
                  const statusRaw = typeof merged.status === 'string' && merged.status.trim().length > 0
                      ? merged.status.trim()
                      : fallbackRaw;
                  merged.status = statusRaw;
                  const statusKeyCandidate = typeof merged.statusKey === 'string' && merged.statusKey.trim().length > 0
                      ? merged.statusKey.trim().toLowerCase()
                      : null;
                  merged.statusKey = statusKeyCandidate || statusRaw.toLowerCase() || fallbackKey;
                  if (!merged.assignmentDate) {
                      merged.assignmentDate = cached?.assignmentDate || toDateOnly(merged.startTime) || targetDate || null;
                  }
                  return merged;
              });
          }

        function getFilteredEventData(events) {
            if (!Array.isArray(events) || !events.length) return [];

            const ownerFilter = document.querySelector('input[name="ownerFilter"]:checked')?.value || 'all';
            const activeStatuses = Array.from(statusFilterInputs)
                .filter(input => input.checked)
                .map(input => input.dataset.status);
            const hasStatusFilters = activeStatuses.length > 0;
            const startValue = startDateInput?.value || null;
            const endValue = endDateInput?.value || null;

            return events
                .filter(event => {
                    const eventStatus = (event.extendedProps.status || '').toLowerCase();
                    if (hasStatusFilters && !activeStatuses.includes(eventStatus)) return false;

                    const eventOwner = event.extendedProps.owner || '';
                    if (ownerFilter !== 'all' && eventOwner !== ownerFilter) return false;

                    const eventStart = event.extendedProps.startDate;
                    const eventEnd = event.extendedProps.endDate || eventStart;

                    if (startValue) {
                        const compareStart = eventStart || eventEnd;
                        if (compareStart && compareStart < startValue) return false;
                    }

                    if (endValue) {
                        const compareEnd = eventEnd || eventStart;
                        if (compareEnd && compareEnd > endValue) return false;
                    }

                    return true;
                })
                .map(cloneEvent);
        }

        function applyFiltersAndRender() {
            if (!calendar) return;
            const filtered = getFilteredEventData(allEvents);
            calendar.batchRendering(() => {
                calendar.removeAllEvents();
                filtered.forEach(event => calendar.addEvent(event));
            });
        }

        function syncDateRange(changed) {
            if (!startDateInput || !endDateInput) return;
            const startVal = startDateInput.value;
            const endVal = endDateInput.value;
            if (startVal && endVal && startVal > endVal) {
                if (changed === 'start') {
                    endDateInput.value = startVal;
                } else if (changed === 'end') {
                    startDateInput.value = endVal;
                }
            }
        }

        function maybeGotoStartDate(targetDate) {
            if (!calendar) return;
            const dateToGo = targetDate || startDateInput?.value;
            if (dateToGo) {
                calendar.gotoDate(dateToGo);
            }
        }

        function setThisWeek() {
            const today = new Date();
            const day = today.getDay(); // 0=Sun ... 6=Sat
            const saturday = new Date(today);
            const daysSinceSaturday = (day + 1) % 7;
            saturday.setDate(today.getDate() - daysSinceSaturday);
            const friday = new Date(saturday);
            friday.setDate(saturday.getDate() + 6);

            const saturdayIso = saturday.toISOString().split('T')[0];
            const fridayIso = friday.toISOString().split('T')[0];

            if (startDateInput) startDateInput.value = saturdayIso;
            if (endDateInput) endDateInput.value = fridayIso;

            maybeGotoStartDate(saturdayIso);
        }

        function handleLoading(isLoading) {
            calendarEl.classList.toggle('opacity-75', Boolean(isLoading));
        }

        function fetchAndProcessEvents(fetchInfo, successCallback, failureCallback) {
            fetch('../../operations/job_operations.php?action=get_all_jobs_for_calendar')
                .then(response => {
                    if (!response.ok) throw new Error('Network response was not ok');
                    return response.json();
                })
                .then(data => {
                    let jobs;
                    if (Array.isArray(data)) {
                        jobs = data;
                    } else if (data.success && Array.isArray(data.jobs)) {
                        jobs = data.jobs;
                    } else {
                        throw new Error(data.error || 'Failed to fetch events');
                    }

                    allEvents = buildEventsFromJobs(jobs);

                    successCallback(getFilteredEventData(allEvents));
                })
                .catch(error => {
                    console.error('Error fetching calendar events:', error);
                    failureCallback(error);
                });
        }

        function handleEventClick(info) {
            info.jsEvent.preventDefault();

            const { title, url } = info.event;
            const { description, status, colorName, assignedUsers, jobID, ownerLabel } = info.event.extendedProps;

            document.getElementById('modal-job-title').textContent = title ? title.split(' (')[0] : 'Job Details';
            document.getElementById('modal-job-description').textContent = description || 'No description provided.';

            const statusEl = document.getElementById('modal-job-status');
            statusEl.textContent = status || 'N/A';
            statusEl.className = `badge bg-${colorName || 'secondary'}-lt`;

            const eventDate = info.event.extendedProps.startDate;
            const jobEndDate = info.event.extendedProps.jobEndDate || eventDate;
            const startLabel = eventDate
                ? new Date(`${eventDate}T00:00:00`).toLocaleDateString([], { year: 'numeric', month: 'short', day: 'numeric' })
                : (info.event.start
                    ? info.event.start.toLocaleString([], { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })
                    : 'N/A');
            const endLabel = jobEndDate
                ? new Date(`${jobEndDate}T00:00:00`).toLocaleDateString([], { year: 'numeric', month: 'short', day: 'numeric' })
                : (info.event.end
                    ? info.event.end.toLocaleString([], { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })
                    : 'Same as start');

            document.getElementById('modal-job-start').textContent = startLabel;
            document.getElementById('modal-job-end').textContent = endLabel;
            document.getElementById('modal-job-owner').textContent = ownerLabel || 'Unassigned';

            const linkEl = document.getElementById('modal-job-link');
            if (url) {
                linkEl.href = url;
                linkEl.classList.remove('disabled');
            } else {
                linkEl.href = '#';
                linkEl.classList.add('disabled');
            }

            fetch(`../../operations/job_operations.php?action=getAssignedUsersForJob&jobID=${jobID}`)
                .then(response => {
                    if (!response.ok) throw new Error('Network response was not ok');
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        const mergedUsers = mergeAssignedUsersData(
                            data.assignedUsers,
                            assignedUsers,
                            status,
                            info.event.extendedProps.startDate
                        );
                        populateModalUsersList(mergedUsers, status);
                    } else {
                        console.error('Error fetching assigned users:', data.error);
                        populateModalUsersList(assignedUsers, status);
                    }
                    detailsModal.show();
                })
                .catch(error => {
                    console.error('Error fetching assigned users:', error);
                    populateModalUsersList(assignedUsers, status);
                    detailsModal.show();
                });
        }

        function populateModalUsersList(usersData, fallbackStatus = 'Pending') {
            const container = document.getElementById('modal-assigned-users-list');
            container.innerHTML = '';

            if (!usersData || usersData.length === 0) {
                container.innerHTML = '<div class="list-group-item text-secondary">No users assigned to this job.</div>';
                return;
            }

            const fallbackRaw = typeof fallbackStatus === 'string' && fallbackStatus.trim().length > 0
                ? fallbackStatus.trim()
                : 'Pending';
            const fallbackKey = fallbackRaw.toLowerCase();

            container.innerHTML = usersData.map(user => {
                const roleLabel = formatRole(user.role);
                const timeRange = formatTimeRange(user.startTime, user.endTime);
                const statusRaw = typeof user.status === 'string' && user.status.trim().length > 0
                    ? user.status.trim()
                    : fallbackRaw;
                const statusKey = typeof user.statusKey === 'string' && user.statusKey.trim().length > 0
                    ? user.statusKey.trim().toLowerCase()
                    : fallbackKey;
                const statusColor = statusColors[statusKey] || 'secondary';
                const statusLabel = formatStatusLabel(statusRaw);
                return `
                    <div class="list-group-item">
                        <div class="row align-items-center">
                            <div class="col-auto">
                                <span class="avatar avatar-xs" style="background-image: url(../../uploads/avatars/${user.profile_picture || 'default.svg'})"></span>
                            </div>
                            <div class="col text-truncate">
                                <div class="fw-medium">${user.first_name} ${user.last_name}</div>
                                <div class="small text-muted">${roleLabel}</div>
                                <div class="small text-muted">${timeRange}</div>
                            </div>
                            <div class="col-auto text-end">
                                <span class="badge bg-${statusColor}-lt">${statusLabel}</span>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        ownerFilterRadios.forEach(radio => {
            radio.addEventListener('change', applyFiltersAndRender);
        });

        statusFilterInputs.forEach(input => {
            input.addEventListener('change', applyFiltersAndRender);
        });

        if (startDateInput) {
            startDateInput.addEventListener('change', () => {
                syncDateRange('start');
                applyFiltersAndRender();
                maybeGotoStartDate();
            });
        }

        if (endDateInput) {
            endDateInput.addEventListener('change', () => {
                syncDateRange('end');
                applyFiltersAndRender();
            });
        }

        if (thisWeekBtn) {
            thisWeekBtn.addEventListener('click', () => {
                setThisWeek();
                applyFiltersAndRender();
            });
        }

        if (todayBtn) {
            todayBtn.addEventListener('click', () => {
                if (calendar) {
                    calendar.today();
                }
            });
        }

        if (startDateInput) {
            startDateInput.value = '';
        }
        if (endDateInput) {
            endDateInput.value = '';
        }

        initializeCalendar();
    });
</script>

<?php include_once('../components/footer.php'); ?>
