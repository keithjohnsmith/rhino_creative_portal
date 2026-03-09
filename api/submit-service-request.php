<?php
/**
 * API Endpoint: Submit Service Request
 * Allows clients to submit service requests for Account Manager approval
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
    header('Location: ' . BASE_PATH . 'client/services');
    exit;
}

try {
    // Get form data
    $serviceId = $_POST['service_id'] ?? null;
    $clientId = $_POST['client_id'] ?? null;
    $description = trim($_POST['description'] ?? '');
    $suggestedDeliveryDate = $_POST['suggested_delivery_date'] ?? null;
    
    // Validate
    if (!$serviceId || !$clientId) {
        throw new Exception('Missing required fields');
    }
    
    if (empty($description)) {
        throw new Exception('Project description is required');
    }
    
    // Verify user has access to this client
    $user = getCurrentUser();
    if ($user['client_id'] != $clientId) {
        throw new Exception('Unauthorized access');
    }
    
    // Get service info
    $service = getServiceById($serviceId);
    if (!$service) {
        throw new Exception('Service not found');
    }
    
    // Create service request
    $requestId = createServiceRequest(
        $clientId,
        $serviceId,
        getCurrentUserId(),
        $description,
        $suggestedDeliveryDate
    );
    
    // Redirect to requests page with success message
    header('Location: ' . BASE_PATH . 'client/requests?success=request_submitted');
    exit;
    
} catch (Exception $e) {
    // Redirect back with error
    $error = urlencode($e->getMessage());
    header('Location: ' . BASE_PATH . 'client/services?error=' . $error);
    exit;
}
