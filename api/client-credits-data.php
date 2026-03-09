<?php
/**
 * API Endpoint: Client Credits Data
 * Provides comprehensive credit data for external dashboards
 * Returns: client info, total credits, credits used, current balance, usage stats
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Allow CORS for external dashboards
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/overdraft.php';

try {
    $db = Database::getInstance()->getConnection();
    
    // Get client ID from query parameter (optional - if not provided, return all clients)
    $clientId = isset($_GET['client_id']) ? (int)$_GET['client_id'] : null;
    
    $clients = [];
    
    if ($clientId) {
        // Get specific client
        $stmt = $db->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->execute([$clientId]);
        $client = $stmt->fetch();
        
        if ($client) {
            $clients[] = $client;
        }
    } else {
        // Get all clients
        $stmt = $db->query("SELECT * FROM clients ORDER BY name ASC");
        $clients = $stmt->fetchAll();
    }
    
    $result = [];
    
    foreach ($clients as $client) {
        $cId = $client['id'];
        
        // Calculate total credits purchased
        $stmt = $db->prepare("
            SELECT COALESCE(SUM(amount), 0) as total_purchased
            FROM transactions
            WHERE client_id = ? AND type = 'credit' AND status = 'completed'
        ");
        $stmt->execute([$cId]);
        $purchaseData = $stmt->fetch();
        $totalPurchased = (float)$purchaseData['total_purchased'];
        
        // Calculate total credits used
        $stmt = $db->prepare("
            SELECT COALESCE(SUM(amount), 0) as total_used
            FROM transactions
            WHERE client_id = ? AND type = 'debit' AND status = 'completed'
        ");
        $stmt->execute([$cId]);
        $usageData = $stmt->fetch();
        $totalUsed = (float)$usageData['total_used'];
        
        // Current balance
        $currentBalance = (float)$client['credit_balance'];
        
        // Calculate usage percentage
        $usagePercent = $totalPurchased > 0 ? ($totalUsed / $totalPurchased) * 100 : 0;
        
        // Get overdraft status
        $overdraftStatus = getOverdraftStatus($cId);
        
        // Get transaction count
        $stmt = $db->prepare("
            SELECT COUNT(*) as transaction_count
            FROM transactions
            WHERE client_id = ? AND status = 'completed'
        ");
        $stmt->execute([$cId]);
        $transCount = $stmt->fetch();
        
        // Get booking count
        $stmt = $db->prepare("
            SELECT COUNT(*) as booking_count
            FROM bookings
            WHERE client_id = ?
        ");
        $stmt->execute([$cId]);
        $bookCount = $stmt->fetch();
        
        // Get last activity
        $stmt = $db->prepare("
            SELECT MAX(created_at) as last_activity
            FROM transactions
            WHERE client_id = ?
        ");
        $stmt->execute([$cId]);
        $lastActivity = $stmt->fetch();
        
        // Get recent transactions (last 5)
        $stmt = $db->prepare("
            SELECT 
                id,
                type,
                amount,
                description,
                status,
                is_overdraft,
                created_at
            FROM transactions
            WHERE client_id = ?
            ORDER BY created_at DESC
            LIMIT 5
        ");
        $stmt->execute([$cId]);
        $recentTransactions = $stmt->fetchAll();
        
        // Build client data object
        $clientData = [
            'client_id' => $cId,
            'client_name' => $client['name'],
            'client_email' => $client['email'],
            'credits' => [
                'current_balance' => round($currentBalance, 2),
                'total_purchased' => round($totalPurchased, 2),
                'total_used' => round($totalUsed, 2),
                'usage_percent' => round($usagePercent, 2),
                'is_low' => $usagePercent >= 80,
                'is_critical' => $usagePercent >= 90
            ],
            'overdraft' => [
                'enabled' => (bool)$overdraftStatus['allow_overdraft'],
                'in_overdraft' => $overdraftStatus['in_overdraft'],
                'overdraft_amount' => round($overdraftStatus['overdraft_amount'], 2),
                'overdraft_limit' => round($overdraftStatus['overdraft_limit'], 2),
                'available_overdraft' => round($overdraftStatus['available_overdraft'], 2),
                'is_monthly_client' => (bool)$overdraftStatus['is_monthly_client'],
                'monthly_allocation' => round($overdraftStatus['monthly_allocation'], 2)
            ],
            'activity' => [
                'total_transactions' => (int)$transCount['transaction_count'],
                'total_bookings' => (int)$bookCount['booking_count'],
                'last_activity' => $lastActivity['last_activity']
            ],
            'recent_transactions' => array_map(function($trans) {
                return [
                    'id' => $trans['id'],
                    'type' => $trans['type'],
                    'amount' => round((float)$trans['amount'], 2),
                    'description' => $trans['description'],
                    'status' => $trans['status'],
                    'is_overdraft' => (bool)$trans['is_overdraft'],
                    'date' => $trans['created_at']
                ];
            }, $recentTransactions),
            'status' => [
                'is_active' => $currentBalance > 0 || $overdraftStatus['allow_overdraft'],
                'needs_topup' => $currentBalance < 10 && !$overdraftStatus['in_overdraft'],
                'alert_level' => $usagePercent >= 90 ? 'critical' : ($usagePercent >= 80 ? 'warning' : 'normal')
            ]
        ];
        
        $result[] = $clientData;
    }
    
    // Return response
    $response = [
        'success' => true,
        'timestamp' => date('Y-m-d H:i:s'),
        'count' => count($result),
        'data' => $clientId ? ($result[0] ?? null) : $result
    ];
    
    echo json_encode($response, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT);
}
