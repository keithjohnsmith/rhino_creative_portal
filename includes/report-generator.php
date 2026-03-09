<?php
/**
 * Credit Usage Report Generator
 * Generates detailed reports of credit usage for clients
 */

/**
 * Generate credit usage report data for a client
 */
function generateCreditUsageReport($clientId, $startDate = null, $endDate = null) {
    $db = Database::getInstance()->getConnection();
    
    // Default to last 30 days if no dates provided
    if (!$startDate) {
        $startDate = date('Y-m-d', strtotime('-30 days'));
    }
    if (!$endDate) {
        $endDate = date('Y-m-d');
    }
    
    // Get client info
    $client = getCurrentClient($clientId);
    
    // Get all debit transactions (credit usage) in date range
    // EXCLUDE administrative transactions (allocation changes, rollovers)
    $stmt = $db->prepare("
        SELECT t.*
        FROM transactions t
        WHERE t.client_id = ?
        AND t.type = 'debit'
        AND t.status = 'completed'
        AND (t.is_administrative IS NULL OR t.is_administrative = 0)
        AND DATE(t.created_at) BETWEEN ? AND ?
        ORDER BY t.created_at DESC
    ");
    $stmt->execute([$clientId, $startDate, $endDate]);
    $transactions = $stmt->fetchAll();
    
    // Enrich transactions with service info from bookings
    foreach ($transactions as &$transaction) {
        // Try to find matching booking by description or date
        $bookingStmt = $db->prepare("
            SELECT b.*, s.name as service_name, s.category as service_category
            FROM bookings b
            JOIN services s ON b.service_id = s.id
            WHERE b.client_id = ?
            AND ABS(TIMESTAMPDIFF(SECOND, b.created_at, ?)) < 60
            ORDER BY ABS(TIMESTAMPDIFF(SECOND, b.created_at, ?))
            LIMIT 1
        ");
        $bookingStmt->execute([$clientId, $transaction['created_at'], $transaction['created_at']]);
        $booking = $bookingStmt->fetch();
        
        if ($booking) {
            $transaction['service_id'] = $booking['service_id'];
            $transaction['service_name'] = $booking['service_name'];
            $transaction['service_category'] = $booking['service_category'];
            $transaction['booking_date'] = $booking['created_at'];
        } else {
            $transaction['service_id'] = null;
            $transaction['service_name'] = null;
            $transaction['service_category'] = null;
            $transaction['booking_date'] = null;
        }
    }
    
    // Get summary by category from bookings
    $stmt = $db->prepare("
        SELECT 
            s.category,
            COUNT(b.id) as service_count,
            SUM(s.credit_cost) as total_credits
        FROM bookings b
        JOIN services s ON b.service_id = s.id
        WHERE b.client_id = ?
        AND DATE(b.created_at) BETWEEN ? AND ?
        GROUP BY s.category
        ORDER BY total_credits DESC
    ");
    $stmt->execute([$clientId, $startDate, $endDate]);
    $categoryBreakdown = $stmt->fetchAll();
    
    // Get summary by service from bookings
    $stmt = $db->prepare("
        SELECT 
            s.name as service_name,
            s.category,
            COUNT(b.id) as usage_count,
            SUM(s.credit_cost) as total_credits,
            AVG(s.credit_cost) as avg_credits
        FROM bookings b
        JOIN services s ON b.service_id = s.id
        WHERE b.client_id = ?
        AND DATE(b.created_at) BETWEEN ? AND ?
        GROUP BY s.id, s.name, s.category
        ORDER BY total_credits DESC
    ");
    $stmt->execute([$clientId, $startDate, $endDate]);
    $serviceBreakdown = $stmt->fetchAll();
    
    // Get credit purchases in date range
    // EXCLUDE administrative transactions (allocation changes)
    $stmt = $db->prepare("
        SELECT 
            SUM(amount) as total_purchased
        FROM transactions
        WHERE client_id = ?
        AND type = 'credit'
        AND status = 'completed'
        AND (is_administrative IS NULL OR is_administrative = 0)
        AND DATE(created_at) BETWEEN ? AND ?
    ");
    $stmt->execute([$clientId, $startDate, $endDate]);
    $purchases = $stmt->fetch();
    
    // Calculate totals
    $totalUsed = array_sum(array_column($transactions, 'amount'));
    $totalPurchased = (float)$purchases['total_purchased'];
    
    // Get current balance
    $currentBalance = (float)$client['credit_balance'];
    
    // Get rollover credits
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(amount), 0) as rollover_credits
        FROM transactions
        WHERE client_id = ?
        AND type = 'rollover'
        AND status = 'active'
    ");
    $stmt->execute([$clientId]);
    $rollover = $stmt->fetch();
    $rolloverCredits = (float)$rollover['rollover_credits'];
    
    return [
        'client' => $client,
        'period' => [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'days' => (strtotime($endDate) - strtotime($startDate)) / 86400
        ],
        'summary' => [
            'total_used' => $totalUsed,
            'total_purchased' => $totalPurchased,
            'current_balance' => $currentBalance,
            'rollover_credits' => $rolloverCredits,
            'transaction_count' => count($transactions)
        ],
        'transactions' => $transactions,
        'category_breakdown' => $categoryBreakdown,
        'service_breakdown' => $serviceBreakdown,
        'generated_at' => date('Y-m-d H:i:s')
    ];
}

/**
 * Generate HTML report
 */
function generateHTMLReport($reportData) {
    ob_start();
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Credit Usage Report - <?= e($reportData['client']['name']) ?></title>
        <script src="https://cdn.tailwindcss.com"></script>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
        <style>
            * { font-family: 'Inter', sans-serif; }
            @media print {
                .no-print { display: none; }
                body { background: white; }
            }
        </style>
    </head>
    <body class="bg-slate-50 p-8">
        <div class="max-w-5xl mx-auto bg-white rounded-2xl shadow-xl p-8">
            
            <!-- Header -->
            <div class="border-b border-slate-200 pb-6 mb-6">
                <div class="flex items-start justify-between">
                    <div>
                        <h1 class="text-3xl font-bold text-slate-900 mb-2">Credit Usage Report</h1>
                        <p class="text-slate-600"><?= e($reportData['client']['name']) ?></p>
                        <p class="text-sm text-slate-500 mt-1">
                            <?= formatDate($reportData['period']['start_date']) ?> - 
                            <?= formatDate($reportData['period']['end_date']) ?>
                            (<?= round($reportData['period']['days']) ?> days)
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs text-slate-500 uppercase tracking-wider mb-1">Generated</p>
                        <p class="text-sm font-semibold text-slate-900"><?= date('F j, Y g:i A') ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
                <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl p-4">
                    <p class="text-xs text-blue-600 uppercase tracking-wider mb-1">Credits Used</p>
                    <p class="text-2xl font-bold text-blue-900"><?= number_format($reportData['summary']['total_used'], 2) ?></p>
                </div>
                <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-xl p-4">
                    <p class="text-xs text-green-600 uppercase tracking-wider mb-1">Credits Purchased</p>
                    <p class="text-2xl font-bold text-green-900"><?= number_format($reportData['summary']['total_purchased'], 2) ?></p>
                </div>
                <div class="bg-gradient-to-br from-purple-50 to-purple-100 rounded-xl p-4">
                    <p class="text-xs text-purple-600 uppercase tracking-wider mb-1">Current Balance</p>
                    <p class="text-2xl font-bold text-purple-900"><?= number_format($reportData['summary']['current_balance'], 2) ?></p>
                </div>
                <div class="bg-gradient-to-br from-orange-50 to-orange-100 rounded-xl p-4">
                    <p class="text-xs text-orange-600 uppercase tracking-wider mb-1">Transactions</p>
                    <p class="text-2xl font-bold text-orange-900"><?= $reportData['summary']['transaction_count'] ?></p>
                </div>
            </div>
            
            <!-- Category Breakdown -->
            <?php if (!empty($reportData['category_breakdown'])): ?>
            <div class="mb-8">
                <h2 class="text-xl font-bold text-slate-900 mb-4">Credits by Category</h2>
                <div class="space-y-3">
                    <?php foreach ($reportData['category_breakdown'] as $category): ?>
                    <div class="flex items-center justify-between p-4 bg-slate-50 rounded-xl">
                        <div class="flex-1">
                            <p class="font-semibold text-slate-900"><?= ucfirst($category['category']) ?></p>
                            <p class="text-sm text-slate-500"><?= $category['service_count'] ?> service<?= $category['service_count'] != 1 ? 's' : '' ?></p>
                        </div>
                        <div class="text-right">
                            <p class="text-lg font-bold text-slate-900"><?= number_format($category['total_credits'], 2) ?></p>
                            <p class="text-xs text-slate-500">credits</p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Service Breakdown -->
            <?php if (!empty($reportData['service_breakdown'])): ?>
            <div class="mb-8">
                <h2 class="text-xl font-bold text-slate-900 mb-4">Credits by Service</h2>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-slate-100 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase">Service</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase">Category</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold text-slate-600 uppercase">Times Used</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-slate-600 uppercase">Total Credits</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-slate-600 uppercase">Avg per Use</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <?php foreach ($reportData['service_breakdown'] as $service): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 text-sm font-semibold text-slate-900"><?= e($service['service_name']) ?></td>
                                <td class="px-4 py-3 text-sm text-slate-600"><?= ucfirst($service['category']) ?></td>
                                <td class="px-4 py-3 text-sm text-center text-slate-900"><?= $service['usage_count'] ?></td>
                                <td class="px-4 py-3 text-sm text-right font-semibold text-slate-900"><?= number_format($service['total_credits'], 2) ?></td>
                                <td class="px-4 py-3 text-sm text-right text-slate-600"><?= number_format($service['avg_credits'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Transaction History -->
            <?php if (!empty($reportData['transactions'])): ?>
            <div class="mb-8">
                <h2 class="text-xl font-bold text-slate-900 mb-4">Transaction History</h2>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-slate-100 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase">Date</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase">Description</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600 uppercase">Service</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-slate-600 uppercase">Credits</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <?php foreach ($reportData['transactions'] as $transaction): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 text-sm text-slate-600 whitespace-nowrap"><?= formatDate($transaction['created_at']) ?></td>
                                <td class="px-4 py-3 text-sm text-slate-900"><?= e($transaction['description']) ?></td>
                                <td class="px-4 py-3 text-sm text-slate-600"><?= $transaction['service_name'] ? e($transaction['service_name']) : '-' ?></td>
                                <td class="px-4 py-3 text-sm text-right font-semibold text-red-600">-<?= number_format($transaction['amount'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Footer -->
            <div class="border-t border-slate-200 pt-6 mt-8">
                <div class="flex items-center justify-between text-xs text-slate-500">
                    <p>Rhino Creative Portal - Credit Usage Report</p>
                    <p>Page 1 of 1</p>
                </div>
            </div>
            
            <!-- Print Button -->
            <div class="no-print mt-6 flex items-center justify-center space-x-4">
                <button onclick="window.print()" class="px-6 py-3 bg-slate-900 text-white rounded-xl font-semibold hover:bg-slate-800 transition-colors">
                    Print Report
                </button>
                <button onclick="window.close()" class="px-6 py-3 bg-slate-100 text-slate-700 rounded-xl font-semibold hover:bg-slate-200 transition-colors">
                    Close
                </button>
            </div>
            
        </div>
    </body>
    </html>
    <?php
    return ob_get_clean();
}
