<?php
/**
 * Client-Specific Rollover Schedule
 * Calculates rollover dates based on each client's start date
 */

/**
 * Get the next rollover date for a client based on their start date
 * Rollover happens exactly 1 month after start date, then every month thereafter
 */
function getClientNextRolloverDate($clientId) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT created_at, last_rollover_date 
        FROM clients 
        WHERE id = ?
    ");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    
    if (!$client) {
        return null;
    }
    
    $startDate = new DateTime($client['created_at']);
    $today = new DateTime();
    
    // If never rolled over, calculate from start date
    if (!$client['last_rollover_date']) {
        // Next rollover is 1 month after start date
        $nextRollover = clone $startDate;
        $nextRollover->modify('+1 month');
        
        // If that date has passed, keep adding months until we find the next future date
        while ($nextRollover <= $today) {
            $nextRollover->modify('+1 month');
        }
        
        return $nextRollover->format('Y-m-d');
    }
    
    // If already rolled over, next rollover is 1 month after last rollover
    $lastRollover = new DateTime($client['last_rollover_date']);
    $nextRollover = clone $lastRollover;
    $nextRollover->modify('+1 month');
    
    // If that date has passed, keep adding months until we find the next future date
    while ($nextRollover <= $today) {
        $nextRollover->modify('+1 month');
    }
    
    return $nextRollover->format('Y-m-d');
}

/**
 * Check if rollover is due for a client based on their start date
 */
function isClientRolloverDue($clientId) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT created_at, last_rollover_date 
        FROM clients 
        WHERE id = ? AND is_monthly_client = 1
    ");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    
    if (!$client) {
        return false;
    }
    
    $startDate = new DateTime($client['created_at']);
    $today = new DateTime();
    
    // Calculate how many months since start date
    $interval = $startDate->diff($today);
    $monthsSinceStart = ($interval->y * 12) + $interval->m;
    
    // If never rolled over
    if (!$client['last_rollover_date']) {
        // Rollover is due if at least 1 month has passed since start date
        return $monthsSinceStart >= 1;
    }
    
    // If already rolled over, check if 1 month has passed since last rollover
    $lastRollover = new DateTime($client['last_rollover_date']);
    $intervalSinceRollover = $lastRollover->diff($today);
    $monthsSinceRollover = ($intervalSinceRollover->y * 12) + $intervalSinceRollover->m;
    
    return $monthsSinceRollover >= 1;
}

/**
 * Get all clients that are due for rollover
 */
function getClientsDueForRollover() {
    $db = Database::getInstance()->getConnection();
    
    // Get all monthly clients
    $stmt = $db->query("
        SELECT id, name, created_at, last_rollover_date, monthly_credit_allocation
        FROM clients
        WHERE is_monthly_client = 1
        ORDER BY created_at ASC
    ");
    $clients = $stmt->fetchAll();
    
    $dueClients = [];
    
    foreach ($clients as $client) {
        if (isClientRolloverDue($client['id'])) {
            $client['next_rollover_date'] = getClientNextRolloverDate($client['id']);
            $dueClients[] = $client;
        }
    }
    
    return $dueClients;
}

/**
 * Get rollover schedule for a client (for display)
 */
function getClientRolloverSchedule($clientId) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT created_at, last_rollover_date, is_monthly_client
        FROM clients
        WHERE id = ?
    ");
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    
    if (!$client || !$client['is_monthly_client']) {
        return [
            'is_monthly' => false,
            'last_rollover' => null,
            'next_rollover' => null,
            'is_due' => false
        ];
    }
    
    $startDate = new DateTime($client['created_at']);
    $today = new DateTime();
    
    // Format last rollover
    $lastRollover = $client['last_rollover_date'] ? 
        date('F j, Y', strtotime($client['last_rollover_date'])) : 
        'Never';
    
    // Get next rollover date
    $nextRolloverDate = getClientNextRolloverDate($clientId);
    $nextRollover = $nextRolloverDate ? 
        date('F j, Y', strtotime($nextRolloverDate)) : 
        'Not scheduled';
    
    // Check if due
    $isDue = isClientRolloverDue($clientId);
    
    // Calculate days until next rollover
    $daysUntil = null;
    if ($nextRolloverDate) {
        $nextDate = new DateTime($nextRolloverDate);
        $interval = $today->diff($nextDate);
        $daysUntil = $interval->days;
        if ($nextDate < $today) {
            $daysUntil = -$daysUntil; // Negative if overdue
        }
    }
    
    return [
        'is_monthly' => true,
        'start_date' => $startDate->format('F j, Y'),
        'last_rollover' => $lastRollover,
        'next_rollover' => $nextRollover,
        'next_rollover_date' => $nextRolloverDate,
        'is_due' => $isDue,
        'days_until' => $daysUntil,
        'is_overdue' => $isDue && $daysUntil < 0
    ];
}

/**
 * Process rollover for all clients that are due
 */
function processAllDueClientRollovers() {
    $dueClients = getClientsDueForRollover();
    $results = [];
    
    foreach ($dueClients as $client) {
        try {
            $result = processMonthlyRollover($client['id'], $client['monthly_credit_allocation']);
            $results[] = [
                'success' => true,
                'client_id' => $client['id'],
                'client_name' => $client['name'],
                'data' => $result
            ];
        } catch (Exception $e) {
            $results[] = [
                'success' => false,
                'client_id' => $client['id'],
                'client_name' => $client['name'],
                'error' => $e->getMessage()
            ];
        }
    }
    
    return $results;
}
