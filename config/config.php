<?php
/**
 * Application Configuration
 * Central configuration for paths, URLs, and environment settings
 */

// Detect if we're in production or development
$isProduction = (
    isset($_SERVER['HTTP_HOST']) && 
    strpos($_SERVER['HTTP_HOST'], 'rhinocreativeportal.rhinoartificialintelligence.com') !== false
);

// Set base path based on environment
if ($isProduction) {
    // Production: Application is in root directory
    define('BASE_PATH', '/');
    define('BASE_URL', 'https://rhinocreativeportal.rhinoartificialintelligence.com');
} else {
    // Development: Application is in /rhino_creative_portal/ subdirectory
    define('BASE_PATH', '/rhino_creative_portal/');
    define('BASE_URL', 'http://localhost/rhino_creative_portal');
}

// Application name
define('APP_NAME', 'Rhino Creative Portal');

// Environment
define('ENVIRONMENT', $isProduction ? 'production' : 'development');

// Error reporting
if ($isProduction) {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../logs/php-errors.log');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

// Session configuration
define('SESSION_LIFETIME', 86400); // 24 hours
define('SESSION_NAME', 'rhino_portal_session');

// File upload limits
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024); // 10MB

// Timezone
date_default_timezone_set('Africa/Harare');

/**
 * Helper function to generate URLs with correct base path
 */
function url($path = '') {
    $path = ltrim($path, '/');
    return BASE_URL . '/' . $path;
}

/**
 * Helper function to generate asset URLs
 */
function asset($path) {
    $path = ltrim($path, '/');
    return BASE_URL . '/' . $path;
}

/**
 * Helper function to redirect
 */
function redirect($path, $statusCode = 302) {
    $path = ltrim($path, '/');
    header('Location: ' . BASE_URL . '/' . $path, true, $statusCode);
    exit;
}
