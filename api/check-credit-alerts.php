<?php
/**
 * API Endpoint: Check Credit Alerts
 * Checks credit usage and sends alerts if thresholds are reached
 * Can be called manually or via cron job
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/notifications.php';

header('Content-Type: application/json');

try {
    $db = Database::getInstance()->getConnection();
    
    // Get client ID from request (or check all clients)
    $clientId = isset($_GET['client_id']) ? (int)$_GET['client_id'] : null;
    
    $results = [];
    
    if ($clientId) {
        // Check specific client
        $alerted = checkCreditUsageAndAlert($clientId);
        $stats = getCreditUsageStats($clientId);
        
        $results[] = [
            'client_id' => $clientId,
            'alert_sent' => $alerted,
            'usage_stats' => $stats
        ];
    } else {
        // Check all clients
        $stmt = $db->query("SELECT id FROM clients WHERE credit_balance >= 0");
        $clients = $stmt->fetchAll();
        
        foreach ($clients as $client) {
            $alerted = checkCreditUsageAndAlert($client['id']);
            $stats = getCreditUsageStats($client['id']);
            
            $results[] = [
                'client_id' => $client['id'],
                'alert_sent' => $alerted,
                'usage_stats' => $stats
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'checked_clients' => count($results),
        'results' => $results
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
