<?php
/**
 * API Endpoint: Process All Monthly Rollovers
 * Process credit rollover for all monthly clients
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/credit-rollover.php';
require_once __DIR__ . '/../includes/notifications.php';

// Start session
startSecureSession();

// Verify user is logged in and is an account manager
if (!isLoggedIn() || !isAccountManager()) {
    header('Location: ' . BASE_PATH . 'login');
    exit;
}

try {
    // Process all rollovers
    $results = processAllMonthlyRollovers();
    
    // Count successes and failures
    $successCount = count(array_filter($results, fn($r) => $r['status'] === 'success'));
    $errorCount = count(array_filter($results, fn($r) => $r['status'] === 'error'));
    
    if ($errorCount > 0) {
        $errors = array_filter($results, fn($r) => $r['status'] === 'error');
        $errorMessages = array_map(fn($e) => $e['client_name'] . ': ' . $e['error'], $errors);
        throw new Exception('Some rollovers failed: ' . implode('; ', $errorMessages));
    }
    
    // Redirect with success message
    header('Location: ' . BASE_PATH . 'rollover?success=all_rollovers_complete');
    exit;
    
} catch (Exception $e) {
    // Redirect back with error
    $error = urlencode($e->getMessage());
    header('Location: ' . BASE_PATH . 'rollover?error=' . $error);
    exit;
}
