<?php
// Set default HTTP status code
$http_code = http_response_code() ?: 500;
$message = isset($message) ? $message : 'An unexpected error occurred';

// Customize message for state errors
if (strpos($message, 'state parameter') !== false) {
    $http_code = 400;
    $message = "Authorization failed due to an invalid or missing state parameter. Please try again or contact the administrator.";
}

header("HTTP/1.1 $http_code");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error - Xero OAuth2 Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style>
        body { background-color: #f8f9fa; }
        .container { max-width: 900px; margin-top: 50px; text-align: center; }
        .alert { margin-bottom: 20px; }
        .btn-primary { margin-top: 10px; }
    </style>
</head>
<body>
<div class="container">
    <h1 class="mb-4">Error</h1>
    <div class="alert alert-danger">
        <?php echo htmlspecialchars($message); ?>
    </div>
    <a href="<?php echo htmlspecialchars($_ENV['APP_BASE_URL'] ?? '/TSS/xeroAPI'); ?>" class="btn btn-primary">Return to Dashboard</a>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>
?>