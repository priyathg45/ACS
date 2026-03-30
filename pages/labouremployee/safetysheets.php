<?php
include_once('header.php');
?>

<div class="page-wrapper">
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <h2 class="page-title">My Safety Sheets</h2>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-md-4"> <label for="jobSelect" class="form-label">Select Job</label>
                    <select id="jobSelect" class="form-select">
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            <div id="safetySheets">
                <p class="text-center text-muted py-4">Please select a job to view safety sheets.</p>
            </div>
        </div>
    </div>
</div>

<?php include_once('../components/footer.php'); ?>

<style>
    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .table-responsive {
        margin-top: 20px;
    }
    .upload-section {
        margin-bottom: 20px;
    }
    .pdf-link {
        color: #007bff;
        text-decoration: none;
    }
    .pdf-link:hover {
        text-decoration: underline;
    }
</style>

<script>
    let jobOptions = [];
    let selectedJobID = null; // Store the currently selected job ID

    // Use a Set to track unique jobs to avoid duplicates when collecting from items
    const uniqueJobsSet = new Set(); // Stores 'jobID_jobName' strings

    function populateJobDropdown() {
        const jobSelect = document.getElementById('jobSelect');
        jobSelect.innerHTML = '<option value="">Select a job</option>'; // Always start with a default option

        jobOptions.sort((a, b) => a.jobName.localeCompare(b.jobName)); // Sort alphabetically

        jobOptions.forEach(job => {
            const option = document.createElement('option');
            option.value = job.jobID;
            option.textContent = job.jobName;
            jobSelect.appendChild(option);
        });

        // Set the previously selected job or the first available one
        if (selectedJobID && jobOptions.some(job => job.jobID == selectedJobID)) {
            jobSelect.value = selectedJobID;
        } else if (jobOptions.length > 0) {
            jobSelect.value = jobOptions[0].jobID; // Select the first job by default
            selectedJobID = jobOptions[0].jobID;
        } else {
            jobSelect.value = ''; // No jobs available
            selectedJobID = null;
        }

        // Trigger loadSafetySheets for the selected job if any
        if (selectedJobID) {
            loadSafetySheets(selectedJobID);
        } else {
            document.getElementById('safetySheets').innerHTML = '<p class="text-center text-muted py-4">No job assignments available for safety sheets.</p>';
        }
    }

    function loadSafetySheets(jobID) {
        const container = document.getElementById('safetySheets');
        container.innerHTML = '<p class="text-center text-muted py-4">Loading safety sheets...</p>';

        if (!jobID) {
            container.innerHTML = '<p class="text-center text-muted py-4">Please select a job to view safety sheets.</p>';
            return;
        }

        const userID = <?php echo json_encode($_SESSION['user_id'] ?? 0); ?>;
        fetch('../../operations/safetysheet_operations.php?action=getSafetySheets', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ jobID, userID })
        })
            .then(response => {
                if (!response.ok) {
                    // If response is not OK, try to read as text for better error message
                    return response.text().then(text => { throw new Error(`HTTP error! status: ${response.status}, body: ${text}`); });
                }
                return response.json();
            })
            .then(data => {
                container.innerHTML = ''; // Clear loading message

                // Add upload form first
                const uploadCard = document.createElement('div');
                uploadCard.className = 'card mb-3';
                uploadCard.innerHTML = `

                </div>
                <div class="card-body upload-section">
                    <form id="uploadForm" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="safetySheetFile" class="form-label">Select PDF File</label>
                            <input type="file" class="form-control" id="safetySheetFile" accept="application/pdf" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Upload Safety Sheet</button>
                    </form>
                </div>
            `;
                container.appendChild(uploadCard);

                // Then add safety sheets table
                if (!data.success || !data.safetySheets || data.safetySheets.length === 0) {
                    container.innerHTML += '<p class="text-center text-muted py-4">No safety sheets uploaded for this job.</p>';
                } else {
                    const card = document.createElement('div');
                    card.className = 'card mb-3';
                    card.innerHTML = `

                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered text-nowrap">
                                <thead>
                                    <tr class="bg-primary text-white">
                                        <th>File Name</th>
                                        <th>Upload Date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${data.safetySheets.map(sheet => `
                                        <tr>
                                            <td>${sheet.fileName}</td>
                                            <td>${new Date(sheet.uploadDate).toLocaleString()}</td>
                                            <td>
                                                <a href="../../uploads/safetysheets/${sheet.filePath}" target="_blank" class="pdf-link">View PDF</a>
                                            </td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    </div>
                `;
                    container.appendChild(card);
                }

                // Handle form submission after the form is added to the DOM
                document.getElementById('uploadForm').addEventListener('submit', function(e) {
                    e.preventDefault();
                    const fileInput = document.getElementById('safetySheetFile');
                    if (!fileInput.files[0]) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Please select a PDF file.',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    const formData = new FormData();
                    formData.append('safetySheetFile', fileInput.files[0]);
                    formData.append('jobID', jobID);
                    formData.append('userID', userID);
                    formData.append('action', 'uploadSafetySheet');

                    fetch('../../operations/safetysheet_operations.php', {
                        method: 'POST',
                        body: formData
                    })
                        .then(response => {
                            if (!response.ok) {
                                return response.text().then(text => { throw new Error(`HTTP error! status: ${response.status}, body: ${text}`); });
                            }
                            return response.json();
                        })
                        .then(result => {
                            if (result.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Uploaded!',
                                    text: 'Safety sheet uploaded successfully.',
                                    confirmButtonText: 'OK'
                                }).then(() => {
                                    fileInput.value = ''; // Reset file input
                                    loadSafetySheets(jobID); // Reload safety sheets
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: 'Error: ' + result.error,
                                    confirmButtonText: 'OK'
                                });
                            }
                        })
                        .catch(error => {
                            Swal.fire({
                                icon: 'error',
                                title: 'Upload Error',
                                text: 'Error uploading safety sheet: ' + error.message,
                                confirmButtonText: 'OK'
                            });
                        });
                });
            })
            .catch(error => {
                Swal.fire({
                    icon: 'error',
                    title: 'Load Error',
                    text: 'Failed to load safety sheets: ' + error.message,
                    confirmButtonText: 'OK'
                });
                container.innerHTML = `<p class="text-center text-danger py-4">Error: ${error.message}</p>`;
            });
    }

    function loadJobs() {
        const userID = <?php echo json_encode($_SESSION['user_id'] ?? 0); ?>;
        const role = '<?php echo $_SESSION['user_role'] ?? ''; ?>';
        if (!userID || !role) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'User ID or role not found. Please log in again.',
                confirmButtonText: 'OK'
            });
            return;
        }

        fetch('../../operations/timesheet_operations.php?action=getTimesheets', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ userID: userID, role: role })
        })
            .then(response => {
                if (!response.ok) {
                    // If response is not OK, try to read as text for better error message
                    return response.text().then(text => { throw new Error(`HTTP error! status: ${response.status}, body: ${text}`); });
                }
                return response.json();
            })
            .then(data => {
                if (!data.success || !data.timesheets || data.timesheets.length === 0) {
                    document.getElementById('safetySheets').innerHTML = `<p class="text-center text-muted py-4">No job assignments available for safety sheets. ${data.message || ''}</p>`;
                    return;
                }

                // Get the single unified timesheet object
                const unifiedTimesheet = data.timesheets[0];

                jobOptions = [];
                uniqueJobsSet.clear(); // Clear the set before populating

                // Iterate through the 'items' array of the unified timesheet
                unifiedTimesheet.items.forEach(item => {
                    // Only add if a job is assigned for that day (jobID is not null or unassigned)
                    if (item.jobID !== null && item.job_name && item.job_name !== 'Unassigned') {
                        const jobKey = `${item.jobID}_${item.job_name}`;
                        if (!uniqueJobsSet.has(jobKey)) {
                            uniqueJobsSet.add(jobKey);
                            jobOptions.push({ jobID: item.jobID, jobName: item.job_name });
                        }
                    }
                });

                populateJobDropdown();

                document.getElementById('jobSelect').addEventListener('change', function() {
                    selectedJobID = this.value; // Update selectedJobID
                    loadSafetySheets(selectedJobID);
                });
            })
            .catch(error => {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to load job assignments: ' + error.message,
                    confirmButtonText: 'OK'
                });
                document.getElementById('safetySheets').innerHTML = `<p class="text-center text-danger py-4">Error loading jobs: ${error.message}</p>`;
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        loadJobs();
    });
</script>