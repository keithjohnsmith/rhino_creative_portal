<?php
/**
 * API Endpoint: Process Monthly Rollover
 * Process credit rollover for a specific client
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_PATH . 'rollover');
    exit;
}

try {
    // Get form data
    $clientId = $_POST['client_id'] ?? null;
    $allocation = $_POST['allocation'] ?? null;
    
    // Validate
    if (!$clientId || !$allocation) {
        throw new Exception('Missing required fields');
    }
    
    $allocation = (float)$allocation;
    
    if ($allocation <= 0) {
        throw new Exception('Invalid allocation amount');
    }
    
    // Process rollover
    $result = processMonthlyRollover($clientId, $allocation);
    
    // Redirect with success message
    header('Location: ' . BASE_PATH . 'rollover?success=rollover_complete');
    exit;
    
} catch (Exception $e) {
    // Redirect back with error
    $error = urlencode($e->getMessage());
    header('Location: ' . BASE_PATH . 'rollover?error=' . $error);
    exit;
}
