<?php
/**
 * API Endpoint: Reverse Transaction
 * Reverses a transaction and restores credits
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_PATH);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Get form data
    $transactionId = isset($_POST['transaction_id']) ? (int)$_POST['transaction_id'] : null;
    $clientId = isset($_POST['client_id']) ? (int)$_POST['client_id'] : null;
    
    if (!$transactionId || !$clientId) {
        throw new Exception('Missing required fields');
    }
    
    // Get transaction details
    $stmt = $db->prepare("SELECT * FROM transactions WHERE id = ? AND client_id = ?");
    $stmt->execute([$transactionId, $clientId]);
    $transaction = $stmt->fetch();
    
    if (!$transaction) {
        throw new Exception('Transaction not found');
    }
    
    // Check if transaction is already reversed
    if ($transaction['status'] === 'cancelled') {
        throw new Exception('Transaction already reversed');
    }
    
    // Start database transaction
    $db->beginTransaction();
    
    try {
        // Mark original transaction as cancelled
        $stmt = $db->prepare("
            UPDATE transactions 
            SET status = 'cancelled' 
            WHERE id = ?
        ");
        $stmt->execute([$transactionId]);
        
        // Create reversal transaction (opposite type)
        $reversalType = $transaction['type'] === 'credit' ? 'debit' : 'credit';
        $reversalAmount = $transaction['amount'];
        $reversalDescription = 'REVERSAL: ' . $transaction['description'];
        
        $stmt = $db->prepare("
            INSERT INTO transactions (client_id, type, amount, description, status, created_at)
            VALUES (?, ?, ?, ?, 'completed', NOW())
        ");
        $stmt->execute([$clientId, $reversalType, $reversalAmount, $reversalDescription]);
        
        // Update client balance
        if ($transaction['type'] === 'credit') {
            // Original was credit, so deduct it back
            $stmt = $db->prepare("
                UPDATE clients 
                SET credit_balance = credit_balance - ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$reversalAmount, $clientId]);
        } else {
            // Original was debit, so add it back
            $stmt = $db->prepare("
                UPDATE clients 
                SET credit_balance = credit_balance + ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$reversalAmount, $clientId]);
        }
        
        // Commit transaction
        $db->commit();
        
        // Redirect back to ledger with success message
        header('Location: ' . BASE_PATH . 'ledger?id=' . $clientId . '&success=reversed');
        exit;
        
    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    $clientId = isset($_POST['client_id']) ? (int)$_POST['client_id'] : 1;
    header('Location: ' . BASE_PATH . 'ledger?id=' . $clientId . '&error=' . urlencode($e->getMessage()));
    exit;
}
