<?php
// Add comprehensive cache control headers to prevent caching issues
header("Cache-Control: no-cache, no-store, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

session_start();

if (!isset($_SESSION['user_id']) && !isset($_SESSION['user_role'])) {
    header("Location: ../login.php");
    exit();
}

//if the user is not login, redirect to the login page
if ($_SESSION['user_id'] == "" || $_SESSION['user_role'] == "") {
    header("Location: ../login.php");
    exit();
}
?>
<!doctype html>
<html lang="en">
<head>
    <link rel="icon" href="../../favicon.ico" type="image/x-icon"/>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"/>
    <meta http-equiv="X-UA-Compatible" content="ie=edge"/>
    <!-- Comprehensive cache control meta tags -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate, max-age=0">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Advanced Contracting Security</title>
    <link href="../../dist/css/tabler.css?1748956459" rel="stylesheet" />
    <link href="../../dist/css/tabler.min.css?v=<?php echo filemtime('../../dist/css/tabler.min.css'); ?>" rel="stylesheet"/>
    <link href="../../dist/css/tabler-flags.min.css?v=<?php echo filemtime('../../dist/css/tabler-flags.min.css'); ?>" rel="stylesheet"/>
    <link href="../../dist/css/tabler-payments.min.css?v=<?php echo filemtime('../../dist/css/tabler-payments.min.css'); ?>" rel="stylesheet"/>
    <link href="../../dist/css/tabler-vendors.min.css?v=<?php echo filemtime('../../dist/css/tabler-vendors.min.css'); ?>" rel="stylesheet"/>
    <link href="../../dist/css/tabler-socials.css?v=<?php echo filemtime('../../dist/css/tabler-socials.css'); ?>" rel="stylesheet" />
    <link href="../../dist/css/tabler-marketing.css?v=<?php echo filemtime('../../dist/css/tabler-marketing.css'); ?>" rel="stylesheet" />
    <link href="../../dist/css/tabler-themes.css?v=<?php echo filemtime('../../dist/css/tabler-themes.css'); ?>" rel="stylesheet" />



    <style>
        @import url('https://rsms.me/inter/inter.css');
        :root {
            --tblr-font-sans-serif: 'Inter Var', -apple-system, BlinkMacSystemFont, San Francisco, Segoe UI, Roboto, Helvetica Neue, sans-serif;
        }
        body {
            font-feature-settings: "cv03", "cv04", "cv11";
        }
    </style>

    <script src="../../dist/js/tabler-theme.min.js?v=<?php echo filemtime('../../dist/js/tabler-theme.min.js'); ?>"></script>

    <script src='../../dist/libs/fullcalendar/index.global.min.js'></script>
    
    <!-- Cache Control Utility Script -->
    <script src="../components/cache-control.js?v=<?php echo filemtime('../components/cache-control.js'); ?>"></script>

    <style>
        /*        do not delete unless tabler fix left side issue*/
        @media (min-width: 992px) {
            :root,
            :host {
                margin-left: 0 !important;
            }
        }

        body {
            overflow-y: scroll;
        }
    </style>
</head>