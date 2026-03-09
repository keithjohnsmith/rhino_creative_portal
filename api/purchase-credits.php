<?php
/**
 * API Endpoint: Purchase Credits
 * Handles credit package purchases
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Get form data
    $packageId = $_POST['package_id'] ?? null;
    $clientId = isset($_POST['client_id']) ? (int)$_POST['client_id'] : 1;
    
    if (!$packageId) {
        throw new Exception('Missing package ID');
    }
    
    // Define credit packages
    $packages = [
        'starter' => ['credits' => 20, 'price' => 199, 'name' => 'Starter Pack'],
        'pro' => ['credits' => 50, 'price' => 449, 'name' => 'Pro Pack'],
        'enterprise' => ['credits' => 100, 'price' => 799, 'name' => 'Enterprise Pack'],
    ];
    
    if (!isset($packages[$packageId])) {
        throw new Exception('Invalid package');
    }
    
    $package = $packages[$packageId];
    
    // Start transaction
    $db->beginTransaction();
    
    try {
        // Add credits to client
        $stmt = $db->prepare("
            UPDATE clients 
            SET credit_balance = credit_balance + ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$package['credits'], $clientId]);
        
        // Create transaction record
        $stmt = $db->prepare("
            INSERT INTO transactions (client_id, type, amount, description, status, created_at)
            VALUES (?, 'credit', ?, ?, 'completed', NOW())
        ");
        $description = 'Pack: ' . $package['name'];
        $stmt->execute([$clientId, $package['credits'], $description]);
        
        // Commit transaction
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Credits added successfully',
            'credits_added' => $package['credits']
        ]);
        
    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
