<?php
/**
 * API Endpoint: Update Client
 * Handles client profile updates including profile picture upload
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
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $company = trim($_POST['company'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $notes = trim($_POST['notes'] ?? '');
    $startDate = trim($_POST['start_date'] ?? '');
    
    // Monthly client configuration
    $isMonthlyClient = isset($_POST['is_monthly_client']) ? 1 : 0;
    $monthlyAllocation = isset($_POST['monthly_credit_allocation']) ? (float)$_POST['monthly_credit_allocation'] : 0;
    
    // Overdraft configuration
    $allowOverdraft = isset($_POST['allow_overdraft']) ? 1 : 0;
    $overdraftLimit = isset($_POST['overdraft_limit']) ? (float)$_POST['overdraft_limit'] : 0;
    
    if (!$clientId || !$name || !$email) {
        throw new Exception('Missing required fields');
    }
    
    // Email format validation removed - field now accepts email or username
    
    // Check if email is already used by another client
    $stmt = $db->prepare("SELECT id FROM clients WHERE email = ? AND id != ?");
    $stmt->execute([$email, $clientId]);
    if ($stmt->fetch()) {
        throw new Exception('Email already in use by another client');
    }
    
    // Get current client data to check for monthly allocation changes
    $stmt = $db->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt->execute([$clientId]);
    $currentClient = $stmt->fetch();
    
    if (!$currentClient) {
        throw new Exception('Client not found');
    }
    
    // When monthly allocation changes, set the balance to match the new allocation
    // This does NOT create a transaction - just a direct balance update
    // Transactions are only created for: service bookings, reversals, and monthly rollover
    $shouldUpdateBalance = false;
    if ($isMonthlyClient) {
        $oldAllocation = (float)($currentClient['monthly_credit_allocation'] ?? 0);
        if ($oldAllocation != $monthlyAllocation) {
            $shouldUpdateBalance = true;
        }
    }
    
    // Handle profile picture upload
    $profilePicture = null;
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../uploads/';
        
        // Create uploads directory if it doesn't exist
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileInfo = pathinfo($_FILES['profile_picture']['name']);
        $extension = strtolower($fileInfo['extension']);
        
        // Validate file type
        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($extension, $allowedTypes)) {
            throw new Exception('Invalid file type. Only JPG, PNG, and GIF allowed.');
        }
        
        // Validate file size (2MB max)
        if ($_FILES['profile_picture']['size'] > 2 * 1024 * 1024) {
            throw new Exception('File too large. Maximum size is 2MB.');
        }
        
        // Generate unique filename
        $profilePicture = 'client_' . $clientId . '_' . time() . '.' . $extension;
        $uploadPath = $uploadDir . $profilePicture;
        
        // Move uploaded file
        if (!move_uploaded_file($_FILES['profile_picture']['tmp_name'], $uploadPath)) {
            throw new Exception('Failed to upload profile picture');
        }
        
        // Delete old profile picture if exists
        $stmt = $db->prepare("SELECT profile_picture FROM clients WHERE id = ?");
        $stmt->execute([$clientId]);
        $oldClient = $stmt->fetch();
        if ($oldClient && $oldClient['profile_picture']) {
            $oldPath = $uploadDir . $oldClient['profile_picture'];
            if (file_exists($oldPath)) {
                unlink($oldPath);
            }
        }
    }
    
    // Update client settings
    // If allocation changed, also update balance to match (no transaction created)
    $stmt = $db->prepare("
        UPDATE clients 
        SET name = ?, email = ?, company = ?, phone = ?, 
            status = ?, notes = ?, " . ($profilePicture ? "profile_picture = ?," : "") . "
            is_monthly_client = ?, monthly_credit_allocation = ?,
            " . ($shouldUpdateBalance ? "credit_balance = ?," : "") . "
            allow_overdraft = ?, overdraft_limit = ?,
            " . ($startDate ? "created_at = ?," : "") . "
            updated_at = NOW()
        WHERE id = ?
    ");
    
    $params = [
        $name, $email, $company, $phone, 
        $status, $notes
    ];
    
    if ($profilePicture) {
        $params[] = $profilePicture;
    }
    
    $params = array_merge($params, [
        $isMonthlyClient, $monthlyAllocation
    ]);
    
    // Add new balance if allocation changed
    if ($shouldUpdateBalance) {
        $params[] = $monthlyAllocation; // Set balance to match allocation
    }
    
    $params = array_merge($params, [
        $allowOverdraft, $overdraftLimit
    ]);
    
    if ($startDate) {
        $params[] = $startDate;
    }
    
    $params[] = $clientId;
    $stmt->execute($params);
    
    // Record transaction for audit trail if allocation changed
    if ($shouldUpdateBalance) {
        $oldAllocation = (float)($currentClient['monthly_credit_allocation'] ?? 0);
        $balanceDifference = $monthlyAllocation - $currentClient['credit_balance'];
        
        if ($balanceDifference != 0) {
            $transactionType = $balanceDifference > 0 ? 'credit' : 'debit';
            $transactionAmount = abs($balanceDifference);
            $description = "Monthly allocation adjusted: " . number_format($oldAllocation, 2) . " → " . number_format($monthlyAllocation, 2) . " credits";
            
            $transStmt = $db->prepare("
                INSERT INTO transactions (client_id, type, amount, description, status, is_administrative, created_at)
                VALUES (?, ?, ?, ?, 'completed', 1, NOW())
            ");
            $transStmt->execute([$clientId, $transactionType, $transactionAmount, $description]);
        }
    }
    
    // Redirect with success
    header('Location: ' . BASE_PATH . 'client/edit?id=' . $clientId . '&success=1');
    exit;
    
} catch (Exception $e) {
    $clientId = isset($_POST['client_id']) ? (int)$_POST['client_id'] : 0;
    header('Location: ' . BASE_PATH . 'client/edit?id=' . $clientId . '&error=' . urlencode($e->getMessage()));
    exit;
}
