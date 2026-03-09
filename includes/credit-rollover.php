<?php
/**
 * Credit Rollover Management
 * Handles monthly credit rollover, expiration, and overdraft resolution
 */

/**
 * Process monthly rollover for a client
 * This should be run at the start of each billing period
 */
function processMonthlyRollover($clientId, $newCreditAllocation) {
    $db = Database::getInstance()->getConnection();
    
    $db->beginTransaction();
    
    try {
        // Get client info
        $client = getCurrentClient($clientId);
        if (!$client) {
            throw new Exception('Client not found');
        }
        
        $currentBalance = (float)$client['credit_balance'];
        $isMonthlyClient = (bool)$client['is_monthly_client'];
        
        // Get current rollover credits (credits that were rolled over last month)
        $stmt = $db->prepare("
            SELECT COALESCE(SUM(amount), 0) as rollover_credits
            FROM transactions
            WHERE client_id = ? 
            AND type = 'rollover'
            AND status = 'active'
            AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)
        ");
        $stmt->execute([$clientId]);
        $result = $stmt->fetch();
        $currentRolloverCredits = (float)$result['rollover_credits'];
        
        // Expire old rollover credits (credits from 2 months ago)
        $stmt = $db->prepare("
            UPDATE transactions
            SET status = 'expired'
            WHERE client_id = ?
            AND type = 'rollover'
            AND status = 'active'
            AND created_at < DATE_SUB(NOW(), INTERVAL 1 MONTH)
        ");
        $stmt->execute([$clientId]);
        $expiredCount = $stmt->rowCount();
        
        // Calculate expired credits amount
        $stmt = $db->prepare("
            SELECT COALESCE(SUM(amount), 0) as expired_amount
            FROM transactions
            WHERE client_id = ?
            AND type = 'rollover'
            AND status = 'expired'
            AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)
        ");
        $stmt->execute([$clientId]);
        $result = $stmt->fetch();
        $expiredAmount = (float)$result['expired_amount'];
        
        // Deduct expired credits from balance
        if ($expiredAmount > 0) {
            $stmt = $db->prepare("
                UPDATE clients
                SET credit_balance = credit_balance - ?
                WHERE id = ?
            ");
            $stmt->execute([$expiredAmount, $clientId]);
            
            // Record expiration transaction
            $stmt = $db->prepare("
                INSERT INTO transactions (client_id, type, amount, description, status)
                VALUES (?, 'debit', ?, 'Expired rollover credits from previous month', 'completed')
            ");
            $stmt->execute([$clientId, $expiredAmount]);
            
            $currentBalance -= $expiredAmount;
        }
        
        // Handle overdraft resolution
        $overdraftAmount = 0;
        if ($currentBalance < 0) {
            $overdraftAmount = abs($currentBalance);
            
            // Record overdraft resolution
            $stmt = $db->prepare("
                INSERT INTO transactions (client_id, type, amount, description, status, is_overdraft)
                VALUES (?, 'debit', ?, 'Overdraft from previous month', 'completed', 1)
            ");
            $stmt->execute([$clientId, $overdraftAmount]);
        }
        
        // Calculate new allocation after overdraft
        $effectiveAllocation = $newCreditAllocation - $overdraftAmount;
        
        // Add new monthly allocation
        $stmt = $db->prepare("
            INSERT INTO transactions (client_id, type, amount, description, status)
            VALUES (?, 'credit', ?, ?, 'completed')
        ");
        $stmt->execute([
            $clientId,
            $newCreditAllocation,
            'Monthly credit allocation - ' . date('F Y')
        ]);
        
        // Calculate unused credits from current balance (excluding overdraft)
        $unusedCredits = max(0, $currentBalance);
        
        // Roll over unused credits (if any and if monthly client)
        if ($unusedCredits > 0 && $isMonthlyClient) {
            $stmt = $db->prepare("
                INSERT INTO transactions (client_id, type, amount, description, status)
                VALUES (?, 'rollover', ?, 'Rollover credits from previous month (expires next month)', 'active')
            ");
            $stmt->execute([$clientId, $unusedCredits]);
        }
        
        // Update client balance
        $newBalance = $effectiveAllocation + $unusedCredits;
        $stmt = $db->prepare("
            UPDATE clients
            SET credit_balance = ?,
                last_rollover_date = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$newBalance, $clientId]);
        
        $db->commit();
        
        // Send notification
        notifyMonthlyRollover($clientId, [
            'new_allocation' => $newCreditAllocation,
            'overdraft_deducted' => $overdraftAmount,
            'effective_allocation' => $effectiveAllocation,
            'rollover_credits' => $unusedCredits,
            'expired_credits' => $expiredAmount,
            'final_balance' => $newBalance
        ]);
        
        return [
            'success' => true,
            'new_allocation' => $newCreditAllocation,
            'overdraft_deducted' => $overdraftAmount,
            'effective_allocation' => $effectiveAllocation,
            'rollover_credits' => $unusedCredits,
            'expired_credits' => $expiredAmount,
            'final_balance' => $newBalance
        ];
        
    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }
}

/**
 * Process rollover for all monthly clients
 */
function processAllMonthlyRollovers() {
    $db = Database::getInstance()->getConnection();
    
    // Get all monthly clients
    $stmt = $db->query("
        SELECT id, name, monthly_credit_allocation
        FROM clients
        WHERE is_monthly_client = 1
    ");
    $clients = $stmt->fetchAll();
    
    $results = [];
    
    foreach ($clients as $client) {
        try {
            $result = processMonthlyRollover(
                $client['id'],
                (float)$client['monthly_credit_allocation']
            );
            $results[] = [
                'client_id' => $client['id'],
                'client_name' => $client['name'],
                'status' => 'success',
                'data' => $result
            ];
        } catch (Exception $e) {
            $results[] = [
                'client_id' => $client['id'],
                'client_name' => $client['name'],
                'status' => 'error',
                'error' => $e->getMessage()
            ];
        }
    }
    
    return $results;
}

/**
 * Get rollover status for a client
 */
function getRolloverStatus($clientId) {
    $db = Database::getInstance()->getConnection();
    
    // Get active rollover credits
    $stmt = $db->prepare("
        SELECT 
            COALESCE(SUM(amount), 0) as active_rollover,
            MIN(created_at) as oldest_rollover_date
        FROM transactions
        WHERE client_id = ?
        AND type = 'rollover'
        AND status = 'active'
    ");
    $stmt->execute([$clientId]);
    $rollover = $stmt->fetch();
    
    // Get expired rollover credits
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(amount), 0) as expired_rollover
        FROM transactions
        WHERE client_id = ?
        AND type = 'rollover'
        AND status = 'expired'
        AND created_at >= DATE_SUB(NOW(), INTERVAL 3 MONTH)
    ");
    $stmt->execute([$clientId]);
    $expired = $stmt->fetch();
    
    // Calculate expiration date for current rollover
    $expirationDate = null;
    if ($rollover['oldest_rollover_date']) {
        $expirationDate = date('Y-m-d', strtotime($rollover['oldest_rollover_date'] . ' +1 month'));
    }
    
    return [
        'active_rollover_credits' => (float)$rollover['active_rollover'],
        'expired_rollover_credits' => (float)$expired['expired_rollover'],
        'rollover_expiration_date' => $expirationDate,
        'days_until_expiration' => $expirationDate ? 
            max(0, (strtotime($expirationDate) - time()) / 86400) : null
    ];
}

/**
 * Check if rollover is due for a client
 */
function isRolloverDue($clientId) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT last_rollover_date
        FROM clients
        WHERE id = ?
    ");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    
    if (!$client || !$client['last_rollover_date']) {
        return true; // Never rolled over
    }
    
    $lastRollover = strtotime($client['last_rollover_date']);
    $daysSinceRollover = (time() - $lastRollover) / 86400;
    
    // Rollover is due if it's been more than 30 days
    return $daysSinceRollover >= 30;
}

/**
 * Send notification about monthly rollover
 */
function notifyMonthlyRollover($clientId, $data) {
    $db = Database::getInstance()->getConnection();
    
    // Get client users
    $stmt = $db->prepare("
        SELECT id FROM users 
        WHERE client_id = ? AND role = 'client'
    ");
    $stmt->execute([$clientId]);
    $users = $stmt->fetchAll();
    
    $title = '🔄 Monthly Credit Rollover Complete';
    
    $message = sprintf(
        "Your monthly credits have been processed:\n" .
        "• New allocation: %s credits\n" .
        "%s" .
        "• Rolled over: %s credits (expires next month)\n" .
        "%s" .
        "• Final balance: %s credits",
        number_format($data['new_allocation'], 2),
        $data['overdraft_deducted'] > 0 ? 
            "• Overdraft deducted: " . number_format($data['overdraft_deducted'], 2) . " credits\n" : "",
        number_format($data['rollover_credits'], 2),
        $data['expired_credits'] > 0 ? 
            "• Expired: " . number_format($data['expired_credits'], 2) . " credits\n" : "",
        number_format($data['final_balance'], 2)
    );
    
    foreach ($users as $user) {
        createNotification(
            $user['id'],
            $clientId,
            'general',
            $title,
            $message,
            'info'
        );
    }
    
    // Notify account managers
    $stmt = $db->query("SELECT id FROM users WHERE role = 'account_manager'");
    $managers = $stmt->fetchAll();
    
    $client = getCurrentClient($clientId);
    $amMessage = sprintf(
        "Monthly rollover completed for %s:\n" .
        "• New allocation: %s credits\n" .
        "%s" .
        "• Rolled over: %s credits\n" .
        "%s" .
        "• Final balance: %s credits",
        $client['name'],
        number_format($data['new_allocation'], 2),
        $data['overdraft_deducted'] > 0 ? 
            "• Overdraft resolved: " . number_format($data['overdraft_deducted'], 2) . " credits\n" : "",
        number_format($data['rollover_credits'], 2),
        $data['expired_credits'] > 0 ? 
            "• Expired: " . number_format($data['expired_credits'], 2) . " credits\n" : "",
        number_format($data['final_balance'], 2)
    );
    
    foreach ($managers as $manager) {
        createNotification(
            $manager['id'],
            $clientId,
            'general',
            '🔄 Client Rollover: ' . $client['name'],
            $amMessage,
            'info'
        );
    }
}

/**
 * Get rollover summary for dashboard
 */
function getRolloverSummary($clientId) {
    $rolloverStatus = getRolloverStatus($clientId);
    $isDue = isRolloverDue($clientId);
    
    return [
        'rollover_status' => $rolloverStatus,
        'is_due' => $isDue,
        'has_active_rollover' => $rolloverStatus['active_rollover_credits'] > 0,
        'expiring_soon' => $rolloverStatus['days_until_expiration'] !== null && 
                          $rolloverStatus['days_until_expiration'] <= 7
    ];
}
