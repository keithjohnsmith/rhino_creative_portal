<?php
/**
 * Credit Overdraft Management
 * Handles overdraft logic, approvals, and notifications
 */

/**
 * Check if client can use overdraft
 */
function canUseOverdraft($clientId) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT allow_overdraft, overdraft_limit, credit_balance 
        FROM clients 
        WHERE id = ?
    ");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    
    if (!$client || !$client['allow_overdraft']) {
        return false;
    }
    
    return true;
}

/**
 * Get available overdraft amount for a client
 */
function getAvailableOverdraft($clientId) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT 
            overdraft_limit,
            credit_balance
        FROM clients 
        WHERE id = ?
    ");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    
    if (!$client) {
        return 0;
    }
    
    // If balance is positive, full overdraft available
    if ($client['credit_balance'] >= 0) {
        return $client['overdraft_limit'];
    }
    
    // If already in overdraft, calculate remaining
    $currentOverdraft = abs($client['credit_balance']);
    $remaining = $client['overdraft_limit'] - $currentOverdraft;
    
    return max(0, $remaining);
}

/**
 * Check if booking would require overdraft
 */
function wouldRequireOverdraft($clientId, $amount) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("SELECT credit_balance FROM clients WHERE id = ?");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    
    if (!$client) {
        return false;
    }
    
    return $client['credit_balance'] < $amount;
}

/**
 * Calculate overdraft amount needed
 */
function calculateOverdraftNeeded($clientId, $amount) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("SELECT credit_balance FROM clients WHERE id = ?");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    
    if (!$client) {
        return 0;
    }
    
    if ($client['credit_balance'] >= $amount) {
        return 0; // No overdraft needed
    }
    
    return $amount - $client['credit_balance'];
}

/**
 * Process booking with overdraft
 */
function processBookingWithOverdraft($clientId, $serviceId, $amount, $approvedBy, $notes = '') {
    $db = Database::getInstance()->getConnection();
    
    // Check if overdraft is allowed
    if (!canUseOverdraft($clientId)) {
        throw new Exception('Overdraft not allowed for this client');
    }
    
    // Calculate overdraft needed
    $overdraftNeeded = calculateOverdraftNeeded($clientId, $amount);
    
    // Check if within overdraft limit
    $availableOverdraft = getAvailableOverdraft($clientId);
    if ($overdraftNeeded > $availableOverdraft) {
        throw new Exception('Overdraft amount exceeds limit');
    }
    
    // Start transaction
    $db->beginTransaction();
    
    try {
        // Deduct credits (can go negative)
        $stmt = $db->prepare("
            UPDATE clients 
            SET credit_balance = credit_balance - ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$amount, $clientId]);
        
        // Create transaction record
        $stmt = $db->prepare("
            INSERT INTO transactions (client_id, type, amount, description, status, is_overdraft, overdraft_approved_by, overdraft_note)
            VALUES (?, 'debit', ?, ?, 'completed', ?, ?, ?)
        ");
        
        $description = 'Service booking (Overdraft used: ' . number_format($overdraftNeeded, 2) . ' credits)';
        $isOverdraft = $overdraftNeeded > 0 ? 1 : 0;
        
        $stmt->execute([
            $clientId, 
            $amount, 
            $description, 
            $isOverdraft,
            $approvedBy,
            $notes
        ]);
        
        $transactionId = $db->lastInsertId();
        
        // Create overdraft history record if overdraft was used
        if ($overdraftNeeded > 0) {
            $stmt = $db->prepare("
                INSERT INTO overdraft_history (client_id, transaction_id, overdraft_amount, approved_by, reason)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $clientId,
                $transactionId,
                $overdraftNeeded,
                $approvedBy,
                $notes ?: 'Service booking with insufficient credits'
            ]);
            
            // Send overdraft notification
            sendOverdraftNotification($clientId, $overdraftNeeded, $approvedBy);
        }
        
        $db->commit();
        return $transactionId;
        
    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }
}

/**
 * Send overdraft notification to AM and client
 */
function sendOverdraftNotification($clientId, $overdraftAmount, $approvedBy) {
    $db = Database::getInstance()->getConnection();
    
    // Get client info
    $stmt = $db->prepare("SELECT name, credit_balance FROM clients WHERE id = ?");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    
    // Get approver info
    $stmt = $db->prepare("SELECT email FROM users WHERE id = ?");
    $stmt->execute([$approvedBy]);
    $approver = $stmt->fetch();
    
    // Get all users who should receive this notification
    $stmt = $db->query("
        SELECT id FROM users 
        WHERE role = 'account_manager' 
        OR (role = 'client' AND client_id = $clientId)
    ");
    $users = $stmt->fetchAll();
    
    $title = '⚠️ Overdraft Used: Credits from Next Month';
    $message = sprintf(
        "%s has used %.2f credits from next month's allocation. Current balance: %.2f credits (in overdraft). Approved by: %s. These credits will be deducted from the next monthly allocation.",
        $client['name'],
        $overdraftAmount,
        $client['credit_balance'],
        $approver['email'] ?? 'System'
    );
    
    // Create notification for each user
    foreach ($users as $user) {
        createNotification(
            $user['id'],
            $clientId,
            'general',
            $title,
            $message,
            'warning'
        );
    }
}

/**
 * Get overdraft history for a client
 */
function getOverdraftHistory($clientId, $includeResolved = false) {
    $db = Database::getInstance()->getConnection();
    
    $sql = "
        SELECT 
            oh.*,
            u.email as approved_by_email,
            t.description as transaction_description
        FROM overdraft_history oh
        LEFT JOIN users u ON oh.approved_by = u.id
        LEFT JOIN transactions t ON oh.transaction_id = t.id
        WHERE oh.client_id = ?
    ";
    
    if (!$includeResolved) {
        $sql .= " AND oh.resolved = 0";
    }
    
    $sql .= " ORDER BY oh.created_at DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$clientId]);
    
    return $stmt->fetchAll();
}

/**
 * Get total unresolved overdraft for a client
 */
function getTotalUnresolvedOverdraft($clientId) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(overdraft_amount), 0) as total
        FROM overdraft_history
        WHERE client_id = ? AND resolved = 0
    ");
    $stmt->execute([$clientId]);
    $result = $stmt->fetch();
    
    return $result['total'] ?? 0;
}

/**
 * Resolve overdraft (when monthly credits are allocated)
 */
function resolveOverdraft($clientId, $amount = null) {
    $db = Database::getInstance()->getConnection();
    
    // Get unresolved overdrafts
    $stmt = $db->prepare("
        SELECT * FROM overdraft_history
        WHERE client_id = ? AND resolved = 0
        ORDER BY created_at ASC
    ");
    $stmt->execute([$clientId]);
    $overdrafts = $stmt->fetchAll();
    
    $totalResolved = 0;
    $remainingAmount = $amount;
    
    foreach ($overdrafts as $overdraft) {
        if ($remainingAmount !== null && $remainingAmount <= 0) {
            break;
        }
        
        $toResolve = $overdraft['overdraft_amount'];
        if ($remainingAmount !== null && $toResolve > $remainingAmount) {
            $toResolve = $remainingAmount;
        }
        
        // Mark as resolved
        $stmt = $db->prepare("
            UPDATE overdraft_history
            SET resolved = 1, resolved_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$overdraft['id']]);
        
        $totalResolved += $toResolve;
        if ($remainingAmount !== null) {
            $remainingAmount -= $toResolve;
        }
    }
    
    return $totalResolved;
}

/**
 * Check if client is in overdraft
 */
function isInOverdraft($clientId) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("SELECT credit_balance FROM clients WHERE id = ?");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    
    return $client && $client['credit_balance'] < 0;
}

/**
 * Get overdraft status for display
 */
function getOverdraftStatus($clientId) {
    $db = Database::getInstance()->getConnection();
    
    try {
        $stmt = $db->prepare("
            SELECT 
                credit_balance,
                allow_overdraft,
                overdraft_limit,
                is_monthly_client,
                monthly_credit_allocation
            FROM clients 
            WHERE id = ?
        ");
        $stmt->execute([$clientId]);
        $client = $stmt->fetch();
        
        if (!$client) {
            return null;
        }
    } catch (Exception $e) {
        // Columns don't exist yet - return safe defaults
        $stmt = $db->prepare("SELECT credit_balance FROM clients WHERE id = ?");
        $stmt->execute([$clientId]);
        $client = $stmt->fetch();
        
        if (!$client) {
            return null;
        }
        
        // Return default values when overdraft columns don't exist
        return [
            'in_overdraft' => false,
            'overdraft_amount' => 0,
            'available_overdraft' => 0,
            'overdraft_limit' => 0,
            'unresolved_overdraft' => 0,
            'is_monthly_client' => false,
            'monthly_allocation' => 0,
            'current_balance' => $client['credit_balance'],
            'allow_overdraft' => false
        ];
    }
    
    $inOverdraft = $client['credit_balance'] < 0;
    $overdraftAmount = $inOverdraft ? abs($client['credit_balance']) : 0;
    $availableOverdraft = getAvailableOverdraft($clientId);
    $unresolvedOverdraft = getTotalUnresolvedOverdraft($clientId);
    
    return [
        'in_overdraft' => $inOverdraft,
        'overdraft_amount' => $overdraftAmount,
        'available_overdraft' => $availableOverdraft,
        'overdraft_limit' => $client['overdraft_limit'],
        'unresolved_overdraft' => $unresolvedOverdraft,
        'is_monthly_client' => $client['is_monthly_client'],
        'monthly_allocation' => $client['monthly_credit_allocation'],
        'current_balance' => $client['credit_balance'],
        'allow_overdraft' => $client['allow_overdraft']
    ];
}
