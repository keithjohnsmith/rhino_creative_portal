<?php
/**
 * API Endpoint: Create Service
 * Handles adding new services to the catalog
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_PATH);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Get form data
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $creditCost = isset($_POST['credit_cost']) ? (float)$_POST['credit_cost'] : 0;
    $category = trim($_POST['category'] ?? '');
    $active = isset($_POST['active']) ? 1 : 0;
    
    if (empty($name) || $creditCost <= 0 || empty($category)) {
        throw new Exception('Please fill in all required fields');
    }
    
    // Insert new service
    $stmt = $db->prepare("
        INSERT INTO services (name, description, credit_cost, category, active, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$name, $description, $creditCost, $category, $active]);
    
    // Redirect to services page with success message
    header('Location: ' . BASE_PATH . 'services/new?success=1');
    exit;
    
} catch (Exception $e) {
    header('Location: ' . BASE_PATH . 'services/new?error=' . urlencode($e->getMessage()));
    exit;
}
