<?php
require_once __DIR__ . '/vendor/autoload.php';
use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__);
try {
    $dotenv->load();
    $dotenv->required(['DB_HOST', 'DB_USER', 'DB_PASSWORD', 'DB_NAME', 'XERO_REDIRECT_URI', 'XERO_AUTH_URL', 'XERO_TOKEN_URL', 'XERO_API_BASE', 'XERO_SCOPES'])->notEmpty();
} catch (Exception $e) {
    error_log("Bootstrap: Environment variable error: " . $e->getMessage());
    http_response_code(500);
    die("Environment configuration error: Check .env file");
}
?>