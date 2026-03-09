<?php
/**
 * API Endpoint: Approve Service Request
 * Account Manager approves a service request and creates a booking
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
    $notes = trim($_POST['notes'] ?? '');
    
    // Validate
    if (!$requestId) {
        throw new Exception('Missing request ID');
    }
    
    // Approve the request
    $bookingId = approveServiceRequest($requestId, getCurrentUserId(), $notes);
    
    // Redirect to requests page with success message
    header('Location: ' . BASE_PATH . 'requests?success=approved');
    exit;
    
} catch (Exception $e) {
    // Redirect back with error
    $error = urlencode($e->getMessage());
    header('Location: ' . BASE_PATH . 'requests?error=' . $error);
    exit;
}
