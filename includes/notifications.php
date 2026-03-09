<?php
/**
 * Notification System
 * Handles credit alerts and notifications for AM and clients
 */

/**
 * Check credit usage and send alerts if needed
 */
function checkCreditUsageAndAlert($clientId) {
    $db = Database::getInstance()->getConnection();
    
    // Get client info
    $stmt = $db->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    
    if (!$client) {
        return false;
    }
    
    // Get alert settings
    $stmt = $db->prepare("SELECT * FROM credit_alert_settings WHERE client_id = ?");
    $stmt->execute([$clientId]);
    $settings = $stmt->fetch();
    
    if (!$settings || !$settings['alert_enabled']) {
        return false;
    }
    
    // Calculate total credits purchased (lifetime)
    $stmt = $db->prepare("
        SELECT SUM(amount) as total_purchased
        FROM transactions
        WHERE client_id = ? AND type = 'credit' AND status = 'completed'
    ");
    $stmt->execute([$clientId]);
    $result = $stmt->fetch();
    $totalPurchased = $result['total_purchased'] ?? 0;
    
    if ($totalPurchased == 0) {
        return false; // No credits purchased yet
    }
    
    // Calculate usage percentage
    $currentBalance = $client['credit_balance'];
    $usedCredits = $totalPurchased - $currentBalance;
    $usagePercent = ($usedCredits / $totalPurchased) * 100;
    
    // Check if we need to send alerts
    $alertThreshold = $settings['alert_threshold_percent'];
    $criticalThreshold = $settings['critical_threshold_percent'];
    
    // Critical alert (90% or custom threshold)
    if ($usagePercent >= $criticalThreshold) {
        $lastCriticalAlert = $settings['last_critical_alert_sent'];
        $shouldSendCritical = !$lastCriticalAlert || 
                              (strtotime($lastCriticalAlert) < strtotime('-24 hours'));
        
        if ($shouldSendCritical) {
            sendCreditAlert($clientId, 'critical', $usagePercent, $currentBalance, $totalPurchased);
            
            // Update last critical alert time
            $stmt = $db->prepare("
                UPDATE credit_alert_settings 
                SET last_critical_alert_sent = NOW() 
                WHERE client_id = ?
            ");
            $stmt->execute([$clientId]);
            
            return true;
        }
    }
    // Warning alert (80% or custom threshold)
    elseif ($usagePercent >= $alertThreshold) {
        $lastAlert = $settings['last_alert_sent'];
        $shouldSendWarning = !$lastAlert || 
                            (strtotime($lastAlert) < strtotime('-24 hours'));
        
        if ($shouldSendWarning) {
            sendCreditAlert($clientId, 'warning', $usagePercent, $currentBalance, $totalPurchased);
            
            // Update last alert time
            $stmt = $db->prepare("
                UPDATE credit_alert_settings 
                SET last_alert_sent = NOW() 
                WHERE client_id = ?
            ");
            $stmt->execute([$clientId]);
            
            return true;
        }
    }
    
    return false;
}

/**
 * Send credit alert notification
 */
function sendCreditAlert($clientId, $severity, $usagePercent, $currentBalance, $totalPurchased) {
    $db = Database::getInstance()->getConnection();
    
    // Get client info
    $stmt = $db->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    
    // Get all users who should receive this alert
    // 1. Account Managers (all)
    // 2. Client user for this specific client
    $stmt = $db->query("
        SELECT id FROM users 
        WHERE role = 'account_manager' 
        OR (role = 'client' AND client_id = $clientId)
    ");
    $users = $stmt->fetchAll();
    
    // Prepare notification content
    if ($severity === 'critical') {
        $type = 'credit_critical';
        $title = '🚨 Critical: Credits Almost Depleted';
        $message = sprintf(
            "%s has used %.1f%% of their credits. Only %.2f credits remaining out of %.2f purchased. Immediate top-up recommended!",
            $client['name'],
            $usagePercent,
            $currentBalance,
            $totalPurchased
        );
    } else {
        $type = 'credit_low';
        $title = '⚠️ Warning: High Credit Usage';
        $message = sprintf(
            "%s has used %.1f%% of their credits. %.2f credits remaining out of %.2f purchased. Consider topping up soon.",
            $client['name'],
            $usagePercent,
            $currentBalance,
            $totalPurchased
        );
    }
    
    // Create notification for each user
    foreach ($users as $user) {
        createNotification(
            $user['id'],
            $clientId,
            $type,
            $title,
            $message,
            $severity
        );
    }
}

/**
 * Create a notification
 */
function createNotification($userId, $clientId, $type, $title, $message, $severity = 'info') {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        INSERT INTO notifications (user_id, client_id, type, title, message, severity, is_read)
        VALUES (?, ?, ?, ?, ?, ?, 0)
    ");
    
    return $stmt->execute([$userId, $clientId, $type, $title, $message, $severity]);
}

/**
 * Get unread notifications for a user
 */
function getUnreadNotifications($userId, $limit = 10) {
    $db = Database::getInstance()->getConnection();
    
    // Cast limit to integer for security
    $limit = (int)$limit;
    
    $stmt = $db->prepare("
        SELECT n.*, c.name as client_name
        FROM notifications n
        JOIN clients c ON n.client_id = c.id
        WHERE n.user_id = ? AND n.is_read = 0
        ORDER BY n.created_at DESC
        LIMIT $limit
    ");
    $stmt->execute([$userId]);
    
    return $stmt->fetchAll();
}

/**
 * Get all notifications for a user
 */
function getAllNotifications($userId, $limit = 50) {
    $db = Database::getInstance()->getConnection();
    
    // Cast limit to integer for security
    $limit = (int)$limit;
    
    $stmt = $db->prepare("
        SELECT n.*, c.name as client_name
        FROM notifications n
        JOIN clients c ON n.client_id = c.id
        WHERE n.user_id = ?
        ORDER BY n.created_at DESC
        LIMIT $limit
    ");
    $stmt->execute([$userId]);
    
    return $stmt->fetchAll();
}

/**
 * Get unread notification count
 */
function getUnreadNotificationCount($userId) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT COUNT(*) as count
        FROM notifications
        WHERE user_id = ? AND is_read = 0
    ");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    
    return $result['count'] ?? 0;
}

/**
 * Mark notification as read
 */
function markNotificationAsRead($notificationId, $userId) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        UPDATE notifications
        SET is_read = 1, read_at = NOW()
        WHERE id = ? AND user_id = ?
    ");
    
    return $stmt->execute([$notificationId, $userId]);
}

/**
 * Mark all notifications as read for a user
 */
function markAllNotificationsAsRead($userId) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        UPDATE notifications
        SET is_read = 1, read_at = NOW()
        WHERE user_id = ? AND is_read = 0
    ");
    
    return $stmt->execute([$userId]);
}

/**
 * Delete old notifications (older than 30 days)
 */
function cleanupOldNotifications() {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        DELETE FROM notifications
        WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    
    return $stmt->execute();
}

/**
 * Get credit usage stats for a client
 */
function getCreditUsageStats($clientId) {
    $db = Database::getInstance()->getConnection();
    
    // Get total purchased
    $stmt = $db->prepare("
        SELECT SUM(amount) as total_purchased
        FROM transactions
        WHERE client_id = ? AND type = 'credit' AND status = 'completed'
    ");
    $stmt->execute([$clientId]);
    $result = $stmt->fetch();
    $totalPurchased = $result['total_purchased'] ?? 0;
    
    // Get current balance
    $stmt = $db->prepare("SELECT credit_balance FROM clients WHERE id = ?");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    $currentBalance = $client['credit_balance'] ?? 0;
    
    // Calculate usage
    $usedCredits = $totalPurchased - $currentBalance;
    $usagePercent = $totalPurchased > 0 ? ($usedCredits / $totalPurchased) * 100 : 0;
    
    return [
        'total_purchased' => $totalPurchased,
        'current_balance' => $currentBalance,
        'used_credits' => $usedCredits,
        'usage_percent' => $usagePercent,
        'is_low' => $usagePercent >= 80,
        'is_critical' => $usagePercent >= 90
    ];
}
