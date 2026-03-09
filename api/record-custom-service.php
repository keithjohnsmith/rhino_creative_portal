<?php
/**
 * API Endpoint: Record Custom Service
 * Handles recording one-off custom services with custom credit amounts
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
    $serviceName = trim($_POST['service_name'] ?? '');
    $creditAmount = isset($_POST['credit_amount']) ? (float)$_POST['credit_amount'] : 0;
    $scheduledDate = $_POST['scheduled_date'] ?? date('Y-m-d');
    $notes = trim($_POST['notes'] ?? '');
    
    if (!$clientId || empty($serviceName) || $creditAmount <= 0) {
        throw new Exception('Please fill in all required fields');
    }
    
    // Get client balance
    $stmt = $db->prepare("SELECT credit_balance FROM clients WHERE id = ?");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    
    if (!$client) {
        throw new Exception('Client not found');
    }
    
    // Check if client has enough credits
    if ($client['credit_balance'] < $creditAmount) {
        throw new Exception('Insufficient credits');
    }
    
    // Start transaction
    $db->beginTransaction();
    
    try {
        // Create booking record (using service_id = NULL for custom services)
        $stmt = $db->prepare("
            INSERT INTO bookings (client_id, service_id, status, notes, scheduled_date, created_at)
            VALUES (?, NULL, 'completed', ?, ?, NOW())
        ");
        $bookingNotes = 'Custom Service: ' . $serviceName . ($notes ? ' - ' . $notes : '');
        $stmt->execute([$clientId, $bookingNotes, $scheduledDate]);
        
        // Deduct credits
        $stmt = $db->prepare("
            UPDATE clients 
            SET credit_balance = credit_balance - ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$creditAmount, $clientId]);
        
        // Create transaction record
        $stmt = $db->prepare("
            INSERT INTO transactions (client_id, type, amount, description, status, created_at)
            VALUES (?, 'debit', ?, ?, 'completed', NOW())
        ");
        $description = 'Custom Service: ' . $serviceName;
        $stmt->execute([$clientId, $creditAmount, $description]);
        
        // Commit transaction
        $db->commit();
        
        // Redirect back to services page with success message
        header('Location: ' . BASE_PATH . 'services?id=' . $clientId . '&success=custom');
        exit;
        
    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    $clientId = isset($_POST['client_id']) ? (int)$_POST['client_id'] : 1;
    header('Location: ' . BASE_PATH . 'services/custom?id=' . $clientId . '&error=' . urlencode($e->getMessage()));
    exit;
}
