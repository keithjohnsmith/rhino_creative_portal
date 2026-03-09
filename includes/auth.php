<?php
/**
 * Authentication Helper Functions
 * Handles user authentication, session management, and authorization
 */

/**
 * Start secure session
 */
function startSecureSession() {
    if (session_status() === PHP_SESSION_NONE) {
        // Set secure session parameters
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS
        
        session_start();
        
        // Regenerate session ID periodically for security
        if (!isset($_SESSION['created'])) {
            $_SESSION['created'] = time();
        } else if (time() - $_SESSION['created'] > 1800) {
            // Regenerate session every 30 minutes
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        }
    }
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

/**
 * Check if user is an account manager
 */
function isAccountManager() {
    return isLoggedIn() && $_SESSION['user_role'] === 'account_manager';
}

/**
 * Check if user is a client
 */
function isClient() {
    return isLoggedIn() && $_SESSION['user_role'] === 'client';
}

/**
 * Get current logged-in user ID
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user's client ID (for client users)
 */
function getCurrentUserClientId() {
    return $_SESSION['client_id'] ?? null;
}

/**
 * Get current user's role
 */
function getCurrentUserRole() {
    return $_SESSION['user_role'] ?? null;
}

/**
 * Require login - redirect to login page if not authenticated
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_PATH . 'login');
        exit;
    }
}

/**
 * Require account manager role
 */
function requireAccountManager() {
    requireLogin();
    if (!isAccountManager()) {
        header('Location: ' . BASE_PATH . 'client/dashboard');
        exit;
    }
}

/**
 * Require client role
 */
function requireClient() {
    requireLogin();
    if (!isClient()) {
        header('Location: ' . BASE_PATH);
        exit;
    }
}

/**
 * Authenticate user with email and password
 * Returns user data on success, false on failure
 */
function authenticateUser($email, $password) {
    $db = Database::getInstance()->getConnection();
    
    // Get user by email
    $stmt = $db->prepare("
        SELECT u.*, c.name as client_name 
        FROM users u
        LEFT JOIN clients c ON u.client_id = c.id
        WHERE u.email = ? AND u.is_active = 1
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        return false;
    }
    
    // Verify password
    if (!password_verify($password, $user['password_hash'])) {
        return false;
    }
    
    return $user;
}

/**
 * Login user and create session
 */
function loginUser($user) {
    // Regenerate session ID for security
    session_regenerate_id(true);
    
    // Set session variables
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['client_id'] = $user['client_id'];
    $_SESSION['client_name'] = $user['client_name'] ?? null;
    $_SESSION['logged_in_at'] = time();
    
    // Update last login time
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $stmt->execute([$user['id']]);
    
    // Create session record
    $sessionId = session_id();
    $stmt = $db->prepare("
        INSERT INTO sessions (id, user_id, ip_address, user_agent) 
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
            last_activity = CURRENT_TIMESTAMP,
            ip_address = VALUES(ip_address),
            user_agent = VALUES(user_agent)
    ");
    $stmt->execute([
        $sessionId,
        $user['id'],
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null
    ]);
}

/**
 * Logout user and destroy session
 */
function logoutUser() {
    $db = Database::getInstance()->getConnection();
    
    // Delete session record from database
    if (isset($_SESSION['user_id'])) {
        $sessionId = session_id();
        $stmt = $db->prepare("DELETE FROM sessions WHERE id = ?");
        $stmt->execute([$sessionId]);
    }
    
    // Clear session data
    $_SESSION = array();
    
    // Delete session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy session
    session_destroy();
}

/**
 * Get user's full information
 */
function getCurrentUserInfo() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("
        SELECT u.*, c.name as client_name, c.email as client_email, c.credit_balance
        FROM users u
        LEFT JOIN clients c ON u.client_id = c.id
        WHERE u.id = ?
    ");
    $stmt->execute([getCurrentUserId()]);
    return $stmt->fetch();
}

/**
 * Get current user (alias for getCurrentUserInfo)
 */
function getCurrentUser() {
    return getCurrentUserInfo();
}

/**
 * Clean up old sessions (call this periodically)
 */
function cleanupOldSessions() {
    $db = Database::getInstance()->getConnection();
    
    // Delete sessions older than 24 hours
    $stmt = $db->prepare("
        DELETE FROM sessions 
        WHERE last_activity < DATE_SUB(NOW(), INTERVAL 24 HOUR)
    ");
    $stmt->execute();
}

/**
 * Hash password for storage
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Create new user account
 */
function createUser($email, $password, $role, $clientId = null) {
    $db = Database::getInstance()->getConnection();
    
    // Check if email already exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        throw new Exception('Email already exists');
    }
    
    // Hash password
    $passwordHash = hashPassword($password);
    
    // Insert user
    $stmt = $db->prepare("
        INSERT INTO users (email, password_hash, role, client_id, is_active)
        VALUES (?, ?, ?, ?, 1)
    ");
    $stmt->execute([$email, $passwordHash, $role, $clientId]);
    
    return $db->lastInsertId();
}
