<?php include_once('header.php'); ?>

    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <h2 class="page-title">
                        System Reports
                    </h2>
                    <div class="text-secondary mt-1">
                        Overview of available financial and operational reports.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            <div class="row row-cards">
                <div class="col-md-6 col-lg-4">
                    <a class="card card-link card-link-pop" href="./employeeschedulereport.php">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <img src="../../dist/img/report/employee-report.png" alt="Employee Schedule Report"
                                     class="img-fluid" style="max-width: 150px; height: auto;">
                            </div>
                            <h3 class="card-title">Employee Schedule Report</h3>
                            <p class="text-secondary">View upcoming schedules and assigned jobs for all employees.</p>
                        </div>
                    </a>
                </div>
                <div class="col-md-6 col-lg-4">
                    <a class="card card-link card-link-pop" href="./masterjobsheet.php">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <img src="../../dist/img/report/business-report.png" alt="Employee Schedule Report"
                                     class="img-fluid" style="max-width: 150px; height: auto;">
                            </div>
                            <h3 class="card-title">Master Job Sheet</h3>
                            <p class="text-secondary">A comprehensive job sheet that includes all job details, costs,
                                and employee assignments.</p>
                        </div>
                    </a>
                </div>
                <div class="col-md-6 col-lg-4">
                    <a class="card card-link card-link-pop" href="./profitabilityReport.php">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <img src="../../dist/img/report/profit-margin.png" alt="Employee Schedule Report"
                                     class="img-fluid" style="max-width: 150px; height: auto;">
                            </div>
                            <h3 class="card-title">Profitability Report</h3>
                            <p class="text-secondary">Analyze overall business profitability across different services
                                and time periods.</p>
                        </div>
                    </a>
                </div>

                <div class="col-md-6 col-lg-4">
                    <a class="card card-link card-link-pop" href="./userReport.php">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                     class="icon icon-tabler icon-tabler-calendar-stats" width="48" height="48"
                                     viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"
                                     stroke-linecap="round" stroke-linejoin="round">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                    <path d="M11.795 21h-6.795a2 2 0 0 1 -2 -2v-12a2 2 0 0 1 2 -2h12a2 2 0 0 1 2 2v4"></path>
                                    <path d="M18 14v4h4"></path>
                                    <path d="M18 18m-4 0a4 4 0 1 0 8 0a4 4 0 1 0 -8 0"></path>
                                    <path d="M15 3v4"></path>
                                    <path d="M7 3v4"></path>
                                    <path d="M3 11h16"></path>
                                </svg>
                            </div>
                            <h3 class="card-title">Assigned Users Report</h3>
                            <p class="text-secondary">Tracks income, costs, and profit for jobs completed on a specific
                                day.</p>
                        </div>
                    </a>
                </div>

                <div class="col-md-6 col-lg-4">
                    <a class="card card-link card-link-pop" href="./jobReport.php">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                     class="icon icon-tabler icon-tabler-calendar-week" width="48" height="48"
                                     viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"
                                     stroke-linecap="round" stroke-linejoin="round">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                    <path d="M4 7a2 2 0 0 1 2 -2h12a2 2 0 0 1 2 2v12a2 2 0 0 1 -2 2h-12a2 2 0 0 1 -2 -2v-12z"></path>
                                    <path d="M16 3v4"></path>
                                    <path d="M8 3v4"></path>
                                    <path d="M4 11h16"></path>
                                    <path d="M8 14v4"></path>
                                    <path d="M12 14v4"></path>
                                    <path d="M16 14v4"></path>
                                </svg>
                            </div>
                            <h3 class="card-title">Job Report</h3>
                            <p class="text-secondary">Summarizes income, costs, and profits for all jobs completed
                                within a week.</p>
                        </div>
                    </a>
                </div>





                <div class="col-md-6 col-lg-4">
                    <a class="card card-link card-link-pop" href="./jobSummaryReport.php">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-chart-bar"
                                     width="48" height="48" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                                     fill="none" stroke-linecap="round" stroke-linejoin="round">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                    <path d="M3 21v-14a2 2 0 0 1 2 -2h4a2 2 0 0 1 2 2v14"></path>
                                    <path d="M10 21v-8a2 2 0 0 1 2 -2h4a2 2 0 0 1 2 2v8"></path>
                                    <path d="M17 21v-4a2 2 0 0 1 2 -2h1a2 2 0 0 1 2 2v4"></path>
                                </svg>
                            </div>
                            <h3 class="card-title">Job Summary Report</h3>
                            <p class="text-secondary">Provides a detailed summary of all jobs, including income, costs,
                                and profit margins.</p>
                        </div>
                    </a>
                </div>



            </div>
        </div>
    </div>

<?php include_once('../components/footer.php'); ?>