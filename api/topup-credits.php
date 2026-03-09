<?php
/**
 * API Endpoint: Top Up Credits
 * Handles manual credit additions by Account Manager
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
    $clientId = isset($_POST['client_id']) ? (int)$_POST['client_id'] : null;
    $amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0;
    $description = trim($_POST['description'] ?? '');
    
    if (!$clientId || $amount <= 0) {
        throw new Exception('Invalid client ID or amount');
    }
    
    // Validate amount (must be positive and reasonable)
    if ($amount > 10000) {
        throw new Exception('Amount too large. Maximum 10,000 credits per top-up.');
    }
    
    // Get client to verify exists
    $stmt = $db->prepare("SELECT id, name FROM clients WHERE id = ?");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    
    if (!$client) {
        throw new Exception('Client not found');
    }
    
    // Start transaction
    $db->beginTransaction();
    
    try {
        // Add credits to client balance
        $stmt = $db->prepare("
            UPDATE clients 
            SET credit_balance = credit_balance + ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$amount, $clientId]);
        
        // Create transaction record
        $transactionDescription = $description ?: 'Manual credit top-up by Account Manager';
        $stmt = $db->prepare("
            INSERT INTO transactions (client_id, type, amount, description, status, created_at)
            VALUES (?, 'credit', ?, ?, 'completed', NOW())
        ");
        $stmt->execute([$clientId, $amount, $transactionDescription]);
        
        // Commit transaction
        $db->commit();
        
        // Redirect to dashboard with success message
        header('Location: ' . BASE_PATH . 'client?id=' . $clientId . '&success=topup&amount=' . $amount);
        exit;
        
    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    $clientId = isset($_POST['client_id']) ? (int)$_POST['client_id'] : 1;
    header('Location: ' . BASE_PATH . 'topup-credits?id=' . $clientId . '&error=' . urlencode($e->getMessage()));
    exit;
}
