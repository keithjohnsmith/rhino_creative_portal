<?php
/**
 * API Endpoint: Submit Reversal Request
 * Allows clients to request reversal of transactions
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/client-requests.php';

// Start session
startSecureSession();

// Verify user is logged in and is a client
if (!isLoggedIn() || !isClient()) {
    header('Location: ' . BASE_PATH . 'login');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_PATH . 'client/ledger');
    exit;
}

try {
    // Get form data
    $transactionId = $_POST['transaction_id'] ?? null;
    $clientId = $_POST['client_id'] ?? null;
    $reason = trim($_POST['reason'] ?? '');
    
    // Validate
    if (!$transactionId || !$clientId) {
        throw new Exception('Missing required fields');
    }
    
    if (empty($reason)) {
        throw new Exception('Reason for reversal is required');
    }
    
    // Verify user has access to this client
    $user = getCurrentUser();
    if ($user['client_id'] != $clientId) {
        throw new Exception('Unauthorized access');
    }
    
    // Create reversal request
    $requestId = createReversalRequest(
        $clientId,
        $transactionId,
        getCurrentUserId(),
        $reason
    );
    
    // Redirect to ledger with success message
    header('Location: ' . BASE_PATH . 'client/ledger?success=reversal_requested');
    exit;
    
} catch (Exception $e) {
    // Redirect back with error
    $error = urlencode($e->getMessage());
    header('Location: ' . BASE_PATH . 'client/ledger?error=' . $error);
    exit;
}
