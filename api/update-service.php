<?php
/**
 * Update Service API
 * Updates an existing service in the catalog
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

startSecureSession();
requireLogin();
requireAccountManager();

header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Get form data
    $serviceId = isset($_POST['service_id']) ? (int)$_POST['service_id'] : 0;
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $category = isset($_POST['category']) ? trim($_POST['category']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $cost = isset($_POST['cost']) ? (float)$_POST['cost'] : 0;
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    
    // Validate required fields
    if (!$serviceId) {
        header('Location: ' . BASE_PATH . 'services?id=1&error=' . urlencode('Invalid service ID'));
        exit;
    }
    
    if (empty($name)) {
        header('Location: ' . BASE_PATH . 'services/edit?id=' . $serviceId . '&error=' . urlencode('Service name is required'));
        exit;
    }
    
    if (empty($category)) {
        header('Location: ' . BASE_PATH . 'services/edit?id=' . $serviceId . '&error=' . urlencode('Category is required'));
        exit;
    }
    
    if (empty($description)) {
        header('Location: ' . BASE_PATH . 'services/edit?id=' . $serviceId . '&error=' . urlencode('Description is required'));
        exit;
    }
    
    if ($cost <= 0) {
        header('Location: ' . BASE_PATH . 'services/edit?id=' . $serviceId . '&error=' . urlencode('Cost must be greater than 0'));
        exit;
    }
    
    // Validate category
    $validCategories = ['shoot', 'video', 'animation', 'design', 'photo_editing', 'other'];
    if (!in_array($category, $validCategories)) {
        header('Location: ' . BASE_PATH . 'services/edit?id=' . $serviceId . '&error=' . urlencode('Invalid category'));
        exit;
    }
    
    // Update service in database
    $db = Database::getInstance()->getConnection();
    
    // Check if service exists
    $stmt = $db->prepare("SELECT id FROM services WHERE id = ?");
    $stmt->execute([$serviceId]);
    if (!$stmt->fetch()) {
        header('Location: ' . BASE_PATH . 'services?id=1&error=' . urlencode('Service not found'));
        exit;
    }
    
    // Update the service
    $stmt = $db->prepare("
        UPDATE services 
        SET name = ?,
            category = ?,
            description = ?,
            credit_cost = ?,
            active = ?
        WHERE id = ?
    ");
    
    $stmt->execute([
        $name,
        $category,
        $description,
        $cost,
        $isActive,
        $serviceId
    ]);
    
    // Redirect back to services page with success message
    header('Location: ' . BASE_PATH . 'services?id=1&success=service_updated');
    exit;
    
} catch (Exception $e) {
    error_log("Service update error: " . $e->getMessage());
    header('Location: ' . BASE_PATH . 'services/edit?id=' . $serviceId . '&error=' . urlencode('Failed to update service. Please try again.'));
    exit;
}
