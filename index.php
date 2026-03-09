<?php
/**
 * Rhino Creative Portal - Entry Point
 * A futuristic credit-based agency management system
 */

// Load configuration and dependencies
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/Router.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/notifications.php';
require_once __DIR__ . '/includes/overdraft.php';
require_once __DIR__ . '/includes/client-requests.php';
require_once __DIR__ . '/includes/credit-rollover.php';
require_once __DIR__ . '/includes/client-rollover-schedule.php';
require_once __DIR__ . '/includes/auto-rollover.php';
require_once __DIR__ . '/includes/report-generator.php';

// Start secure session
startSecureSession();

// Auto-process monthly rollover if needed (for account managers)
if (isLoggedIn() && isAccountManager()) {
    $autoRollover = checkAndProcessAutoRollover();
    if ($autoRollover['processed']) {
        $_SESSION['auto_rollover_processed'] = $autoRollover;
    }
}

// Initialize database
$db = Database::getInstance();

// Initialize router
$router = new Router();

// Define routes
// Authentication routes
$router->add('GET', '/login', 'views/login.php');
$router->add('POST', '/api/login', 'api/login.php');
$router->add('GET', '/logout', 'api/logout.php');

// Notification routes
$router->add('GET', '/notifications', 'views/notifications.php');
$router->add('GET', '/api/check-credit-alerts', 'api/check-credit-alerts.php');

// External API routes
$router->add('GET', '/api/client-credits-data', 'api/client-credits-data.php');

// Client Portal routes
$router->add('GET', '/client/dashboard', 'views/client/dashboard.php');
$router->add('GET', '/client/services', 'views/client/services.php');
$router->add('GET', '/client/requests', 'views/client/requests.php');
$router->add('GET', '/client/ledger', 'views/client/ledger.php');
$router->add('GET', '/client/report', 'views/client/report.php');
$router->add('POST', '/api/submit-service-request', 'api/submit-service-request.php');
$router->add('POST', '/api/submit-reversal-request', 'api/submit-reversal-request.php');
$router->add('POST', '/api/approve-service-request', 'api/approve-service-request.php');
$router->add('POST', '/api/reject-service-request', 'api/reject-service-request.php');
$router->add('POST', '/api/process-rollover', 'api/process-rollover.php');
$router->add('GET', '/api/process-all-rollovers', 'api/process-all-rollovers.php');

// Account Manager routes
$router->add('GET', '/', 'views/clients.php'); // Landing page - Client list for Account Managers
$router->add('GET', '/clients', 'views/clients.php');
$router->add('GET', '/clients/new', 'views/client-new.php'); // Add new client
$router->add('GET', '/client', 'views/dashboard.php'); // Client detail page
$router->add('GET', '/client/edit', 'views/client-edit.php'); // Edit client
$router->add('GET', '/ledger', 'views/ledger.php');
$router->add('GET', '/confirm-reverse', 'views/confirm-reverse.php'); // Confirm transaction reversal
$router->add('GET', '/topup-credits', 'views/topup-credits.php'); // Top up credits
$router->add('GET', '/services', 'views/services.php');
$router->add('GET', '/services/new', 'views/service-new.php'); // Add new service
$router->add('GET', '/services/edit', 'views/service-edit.php'); // Edit service
$router->add('GET', '/services/custom', 'views/service-custom.php'); // Record custom service
$router->add('GET', '/requests', 'views/requests.php'); // Service requests management
$router->add('GET', '/rollover', 'views/rollover.php'); // Credit rollover management
$router->add('POST', '/api/book-service', 'api/book-service.php');
$router->add('POST', '/api/create-service', 'api/create-service.php');
$router->add('POST', '/api/update-service', 'api/update-service.php');
$router->add('POST', '/api/record-custom-service', 'api/record-custom-service.php');
$router->add('POST', '/api/purchase-credits', 'api/purchase-credits.php');
$router->add('POST', '/api/update-client', 'api/update-client.php');
$router->add('POST', '/api/create-client', 'api/create-client.php');
$router->add('POST', '/api/reverse-transaction', 'api/reverse-transaction.php');
$router->add('POST', '/api/topup-credits', 'api/topup-credits.php');

// Dispatch request
$router->dispatch();
