<?php
/**
 * API Endpoint: Logout
 * Handles user logout and session destruction
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

startSecureSession();

// Logout user
logoutUser();

// Clear remember me cookie
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Redirect to login page
header('Location: ' . BASE_PATH . 'login');
exit;
