<?php
/**
 * API Endpoint: Book Service
 * Handles service booking and credit deduction
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/notifications.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/overdraft.php';

// Start session to prevent double submissions
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Check for duplicate submission
if (isset($_SESSION['last_booking_token']) && isset($_POST['booking_token']) && $_SESSION['last_booking_token'] === $_POST['booking_token']) {
    // Duplicate submission detected - redirect to services page
    $clientId = isset($_POST['client_id']) ? (int)$_POST['client_id'] : 1;
    header('Location: ' . BASE_PATH . 'services?id=' . $clientId . '&success=booking');
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Get form data
    $serviceId = $_POST['service_id'] ?? null;
    $scheduledDate = $_POST['scheduled_date'] ?? null;
    $notes = $_POST['notes'] ?? '';
    $clientId = isset($_POST['client_id']) ? (int)$_POST['client_id'] : 1;
    $useOverdraft = isset($_POST['use_overdraft']) && $_POST['use_overdraft'] == '1';
    
    if (!$serviceId || !$scheduledDate) {
        throw new Exception('Missing required fields');
    }
    
    // Get service details
    $stmt = $db->prepare("SELECT * FROM services WHERE id = ? AND active = 1");
    $stmt->execute([$serviceId]);
    $service = $stmt->fetch();
    
    if (!$service) {
        throw new Exception('Service not found');
    }
    
    // Get client balance
    $stmt = $db->prepare("SELECT credit_balance FROM clients WHERE id = ?");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    
    if (!$client) {
        throw new Exception('Client not found');
    }
    
    // Check if client has enough credits or overdraft is authorized
    if ($client['credit_balance'] < $service['credit_cost']) {
        // Check if overdraft is requested and allowed
        if (!$useOverdraft) {
            throw new Exception('Insufficient credits. Please enable overdraft to proceed.');
        }
        
        // Verify overdraft is allowed for this client
        if (!canUseOverdraft($clientId)) {
            throw new Exception('Overdraft is not enabled for this client.');
        }
        
        // Verify user is an Account Manager (only AMs can approve overdraft)
        startSecureSession();
        if (!isAccountManager()) {
            throw new Exception('Only Account Managers can authorize overdraft usage.');
        }
        
        // Calculate overdraft needed
        $overdraftNeeded = calculateOverdraftNeeded($clientId, $service['credit_cost']);
        $availableOverdraft = getAvailableOverdraft($clientId);
        
        if ($overdraftNeeded > $availableOverdraft) {
            throw new Exception('Overdraft amount (' . number_format($overdraftNeeded, 2) . ' credits) exceeds available overdraft limit (' . number_format($availableOverdraft, 2) . ' credits).');
        }
    }
    
    // Start transaction
    $db->beginTransaction();
    
    try {
        // Create booking
        $stmt = $db->prepare("
            INSERT INTO bookings (client_id, service_id, status, notes, scheduled_date, created_at)
            VALUES (?, ?, 'pending', ?, ?, NOW())
        ");
        $stmt->execute([$clientId, $serviceId, $notes, $scheduledDate]);
        
        // Deduct credits
        $stmt = $db->prepare("
            UPDATE clients 
            SET credit_balance = credit_balance - ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$service['credit_cost'], $clientId]);
        
        // Create transaction record (amount should be positive, type indicates debit)
        $isOverdraft = $useOverdraft && ($client['credit_balance'] < $service['credit_cost']);
        $overdraftAmount = $isOverdraft ? calculateOverdraftNeeded($clientId, $service['credit_cost']) : 0;
        
        $stmt = $db->prepare("
            INSERT INTO transactions (client_id, type, amount, description, status, is_overdraft, overdraft_approved_by, overdraft_note, created_at)
            VALUES (?, 'debit', ?, ?, 'completed', ?, ?, ?, NOW())
        ");
        
        $description = 'Service: ' . $service['name'];
        if ($isOverdraft) {
            $description .= ' (Overdraft: ' . number_format($overdraftAmount, 2) . ' credits from next month)';
        }
        
        $approvedBy = $isOverdraft ? getCurrentUserId() : null;
        $overdraftNote = $isOverdraft ? ($notes ?: 'Overdraft authorized for service booking') : null;
        
        $stmt->execute([
            $clientId, 
            $service['credit_cost'], 
            $description,
            $isOverdraft ? 1 : 0,
            $approvedBy,
            $overdraftNote
        ]);
        
        $transactionId = $db->lastInsertId();
        
        // Create overdraft history if overdraft was used
        if ($isOverdraft) {
            $stmt = $db->prepare("
                INSERT INTO overdraft_history (client_id, transaction_id, overdraft_amount, approved_by, reason)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $clientId,
                $transactionId,
                $overdraftAmount,
                $approvedBy,
                'Service booking: ' . $service['name']
            ]);
            
            // Send overdraft notification
            sendOverdraftNotification($clientId, $overdraftAmount, $approvedBy);
        }
        
        // Store booking token to prevent duplicate submissions
        if (isset($_POST['booking_token'])) {
            $_SESSION['last_booking_token'] = $_POST['booking_token'];
        }
        
        // Commit transaction
        $db->commit();
        
        // Check for credit usage alerts (80% or 90% threshold)
        checkCreditUsageAndAlert($clientId);
        
        // Redirect back to services page with success message
        header('Location: ' . BASE_PATH . 'services?id=' . $clientId . '&success=booking');
        exit;
        
    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    http_response_code(400);
    
    // If it's a form submission, redirect with error
    if (isset($_POST['service_id'])) {
        $clientId = isset($_POST['client_id']) ? (int)$_POST['client_id'] : 1;
        header('Location: ' . BASE_PATH . 'services?id=' . $clientId . '&error=' . urlencode($e->getMessage()));
        exit;
    }
    
    echo json_encode(['error' => $e->getMessage()]);
}
