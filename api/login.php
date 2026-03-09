<?php
/**
 * API Endpoint: Login
 * Handles user authentication
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

startSecureSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_PATH . 'login');
    exit;
}

try {
    // Get form data
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    // Validate input
    if (empty($email) || empty($password)) {
        throw new Exception('Email and password are required');
    }
    
    // Authenticate user
    $user = authenticateUser($email, $password);
    
    if (!$user) {
        // Invalid credentials
        header('Location: ' . BASE_PATH . 'login?error=invalid');
        exit;
    }
    
    // Check if account is active
    if (!$user['is_active']) {
        header('Location: ' . BASE_PATH . 'login?error=inactive');
        exit;
    }
    
    // Login user (create session)
    loginUser($user);
    
    // Set remember me cookie if requested
    if ($remember) {
        setcookie('remember_token', session_id(), time() + (86400 * 30), '/'); // 30 days
    }
    
    // Redirect based on role
    if ($user['role'] === 'account_manager') {
        header('Location: ' . BASE_PATH);
    } else {
        header('Location: ' . BASE_PATH . 'client/dashboard');
    }
    exit;
    
} catch (Exception $e) {
    error_log('Login error: ' . $e->getMessage());
    header('Location: ' . BASE_PATH . 'login?error=invalid');
    exit;
}
