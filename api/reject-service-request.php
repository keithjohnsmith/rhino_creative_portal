<?php
/**
 * API Endpoint: Reject Service Request
 * Account Manager rejects a service request with a reason
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/client-requests.php';

// Start session
startSecureSession();

// Verify user is logged in and is an account manager
if (!isLoggedIn() || !isAccountManager()) {
    header('Location: ' . BASE_PATH . 'login');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_PATH . 'requests');
    exit;
}

try {
    // Get form data
    $requestId = $_POST['request_id'] ?? null;
    $reason = trim($_POST['reason'] ?? '');
    
    // Validate
    if (!$requestId) {
        throw new Exception('Missing request ID');
    }
    
    if (empty($reason)) {
        throw new Exception('Reason for rejection is required');
    }
    
    // Reject the request
    $success = rejectServiceRequest($requestId, getCurrentUserId(), $reason);
    
    if (!$success) {
        throw new Exception('Failed to reject request. It may have already been processed.');
    }
    
    // Redirect to requests page with success message
    header('Location: ' . BASE_PATH . 'requests?success=rejected');
    exit;
    
} catch (Exception $e) {
    // Redirect back with error
    $error = urlencode($e->getMessage());
    header('Location: ' . BASE_PATH . 'requests?error=' . $error);
    exit;
}
