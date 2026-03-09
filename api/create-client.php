<?php
/**
 * API Endpoint: Create Client
 * Handles new client creation with profile picture upload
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
    $email = trim($_POST['email'] ?? '');
    $company = trim($_POST['company'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $notes = trim($_POST['notes'] ?? '');
    $defaultPassword = trim($_POST['default_password'] ?? '');
    $startDate = trim($_POST['start_date'] ?? date('Y-m-d'));
    
    // Monthly client configuration
    $isMonthlyClient = isset($_POST['is_monthly_client']) ? 1 : 0;
    $monthlyAllocation = isset($_POST['monthly_credit_allocation']) ? (float)$_POST['monthly_credit_allocation'] : 0;
    $onceOffCredits = isset($_POST['once_off_credits']) ? (float)$_POST['once_off_credits'] : 0;
    $startDate = trim($_POST['start_date'] ?? '');
    
    // Set initial credits based on client type
    if ($isMonthlyClient) {
        $initialCredits = $monthlyAllocation; // Monthly clients start with their monthly allocation
    } else {
        $initialCredits = $onceOffCredits; // Once-off clients get their one-time allocation
    }
    
    // Overdraft configuration
    $allowOverdraft = isset($_POST['allow_overdraft']) ? 1 : 0;
    $overdraftLimit = isset($_POST['overdraft_limit']) ? (float)$_POST['overdraft_limit'] : 0;
    
    if (!$name || !$email) {
        throw new Exception('Name and email/username are required');
    }
    
    // Email format validation removed - field now accepts email or username
    
    // Check if email already exists
    $stmt = $db->prepare("SELECT id FROM clients WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        throw new Exception('Email already in use');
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
        $profilePicture = 'client_' . time() . '_' . uniqid() . '.' . $extension;
        $uploadPath = $uploadDir . $profilePicture;
        
        // Move uploaded file
        if (!move_uploaded_file($_FILES['profile_picture']['tmp_name'], $uploadPath)) {
            throw new Exception('Failed to upload profile picture');
        }
    }
    
    // Start transaction
    $db->beginTransaction();
    
    try {
        // Insert new client
        $stmt = $db->prepare("
            INSERT INTO clients (name, email, profile_picture, phone, company, 
                                credit_balance, status, notes, 
                                is_monthly_client, monthly_credit_allocation,
                                allow_overdraft, overdraft_limit,
                                created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, " . ($startDate ? "?" : "NOW()") . ", NOW())
        ");
        $params = [
            $name, 
            $email, 
            $profilePicture, 
            $phone, 
            $company, 
            $initialCredits, 
            $status, 
            $notes,
            $isMonthlyClient,
            $monthlyAllocation,
            $allowOverdraft,
            $overdraftLimit
        ];
        if ($startDate) {
            $params[] = $startDate;
        }
        $stmt->execute($params);
        
        $newClientId = $db->lastInsertId();
        
        // Create initial transaction if credits were added
        if ($initialCredits > 0) {
            $transactionDescription = $isMonthlyClient 
                ? "Initial monthly credit allocation ({$monthlyAllocation} credits/month)"
                : "Once-off credit allocation";
                
            $stmt = $db->prepare("
                INSERT INTO transactions (client_id, type, amount, description, status, created_at)
                VALUES (?, 'credit', ?, ?, 'completed', NOW())
            ");
            $stmt->execute([$newClientId, $initialCredits, $transactionDescription]);
        }
        
        // Create user account for client portal access
        require_once __DIR__ . '/../includes/auth.php';
        
        // Generate password if not provided
        if (empty($defaultPassword)) {
            $defaultPassword = bin2hex(random_bytes(8)); // 16 character random password
        }
        
        try {
            createUser($email, $defaultPassword, 'client', $newClientId);
            
            // Store the password temporarily in session to show to admin
            if (!isset($_SESSION)) {
                session_start();
            }
            $_SESSION['new_client_password'] = $defaultPassword;
            $_SESSION['new_client_email'] = $email;
            
        } catch (Exception $userError) {
            // Log error but don't fail the whole transaction
            error_log("Failed to create user for client {$newClientId}: " . $userError->getMessage());
        }
        
        // Commit transaction
        $db->commit();
        
        // Redirect to new client's dashboard
        header('Location: ' . BASE_PATH . 'client?id=' . $newClientId . '&success=created');
        exit;
        
    } catch (Exception $e) {
        $db->rollBack();
        
        // Delete uploaded file if transaction failed
        if ($profilePicture) {
            $uploadPath = __DIR__ . '/../uploads/' . $profilePicture;
            if (file_exists($uploadPath)) {
                unlink($uploadPath);
            }
        }
        
        throw $e;
    }
    
} catch (Exception $e) {
    header('Location: ' . BASE_PATH . 'clients/new?error=' . urlencode($e->getMessage()));
    exit;
}
