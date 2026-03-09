<?php
/**
 * Automatic Rollover Check
 * This runs automatically when admin accesses the system
 * Checks if rollover is due based on each client's start date
 */

require_once __DIR__ . '/client-rollover-schedule.php';

/**
 * Check and process automatic rollover if needed
 * This should be called on every admin page load
 * Now checks each client's individual rollover schedule
 */
function checkAndProcessAutoRollover() {
    // Only run for account managers
    if (!isAccountManager()) {
        return false;
    }
    
    try {
        // Get all clients that are due for rollover based on their start dates
        $dueClients = getClientsDueForRollover();
        
        if (empty($dueClients)) {
            return [
                'processed' => false,
                'message' => 'No clients due for rollover'
            ];
        }
        
        // Process rollovers for all due clients
        $results = processAllDueClientRollovers();
        
        // Log the automatic rollover
        $logFile = __DIR__ . '/../logs/auto-rollover-' . date('Y-m-d') . '.log';
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        $logContent = date('Y-m-d H:i:s') . " - Automatic rollover processed for " . count($dueClients) . " client(s)\n";
        $logContent .= "Results: " . json_encode($results, JSON_PRETTY_PRINT) . "\n\n";
        file_put_contents($logFile, $logContent, FILE_APPEND);
        
        return [
            'processed' => true,
            'results' => $results,
            'clients_processed' => count($dueClients),
            'message' => 'Rollover processed for ' . count($dueClients) . ' client(s)'
        ];
    } catch (Exception $e) {
        // Log error but don't break the page
        error_log("Auto-rollover error: " . $e->getMessage());
        return [
            'processed' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Get rollover notification for admin
 * Shows if rollover was just processed
 */
function getAutoRolloverNotification() {
    if (!isset($_SESSION['auto_rollover_processed'])) {
        return null;
    }
    
    $notification = $_SESSION['auto_rollover_processed'];
    unset($_SESSION['auto_rollover_processed']);
    
    return $notification;
}

/**
 * Check if rollover is needed (for dashboard display)
 * Now checks if any clients are due for rollover based on their start dates
 */
function isRolloverNeeded() {
    $dueClients = getClientsDueForRollover();
    return !empty($dueClients);
}
