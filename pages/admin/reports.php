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

            </div>
        </div>
    </div>

<?php include_once('../components/footer.php'); ?>