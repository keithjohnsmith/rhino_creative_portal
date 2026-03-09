<?php
/**
 * Helper Functions
 */

/**
 * Get current client by ID
 */
function getCurrentClient($clientId = 1) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt->execute([$clientId]);
    return $stmt->fetch();
}

/**
 * Get all clients
 */
function getAllClients() {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->query("SELECT * FROM clients ORDER BY name ASC");
    return $stmt->fetchAll();
}

/**
 * Get client credit balance
 */
function getClientBalance($clientId = 1) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT credit_balance FROM clients WHERE id = ?");
    $stmt->execute([$clientId]);
    $result = $stmt->fetch();
    return $result ? $result['credit_balance'] : 0;
}

/**
 * Get recent transactions
 */
function getRecentTransactions($clientId = 1, $limit = 10) {
    $db = Database::getInstance()->getConnection();
    // Cast limit to integer for security and use it directly in query (MySQL doesn't support binding LIMIT)
    $limit = (int)$limit;
    $stmt = $db->prepare("
        SELECT * FROM transactions 
        WHERE client_id = ? 
        ORDER BY created_at DESC 
        LIMIT $limit
    ");
    $stmt->execute([$clientId]);
    return $stmt->fetchAll();
}

/**
 * Get all services
 */
function getServices() {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->query("SELECT * FROM services WHERE active = 1 ORDER BY credit_cost ASC");
    return $stmt->fetchAll();
}

/**
 * Get service by ID
 */
function getServiceById($serviceId) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([$serviceId]);
    return $stmt->fetch();
}

/**
 * Format date nicely
 */
function formatDate($date) {
    return date('M d, Y', strtotime($date));
}

/**
 * Format time ago
 */
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    
    return date('M d, Y', $timestamp);
}

/**
 * Escape output
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}
