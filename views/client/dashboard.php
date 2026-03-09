<?php
/**
 * Client Dashboard
 * Overview of client's account, credits, and recent activity
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/client-requests.php';
require_once __DIR__ . '/../../includes/overdraft.php';

startSecureSession();
requireLogin();
requireClient();

$pageTitle = 'Dashboard';
$pageSubtitle = 'Welcome back to your creative portal';

// Get current user's client ID
$userId = getCurrentUserId();
$user = getCurrentUser();
$clientId = $user['client_id'];

// Get client data
$client = getCurrentClient($clientId);

if (!$client) {
    header('Location: /rhino_creative_portal/login');
    exit;
}

// Get statistics
$balance = getClientBalance($clientId);
$recentTransactions = getRecentTransactions($clientId, 5);
$pendingRequests = getServiceRequests($clientId, 'pending');
$overdraftStatus = getOverdraftStatus($clientId);

// Calculate credit usage
$db = Database::getInstance()->getConnection();

// For monthly clients, use monthly allocation as the base for usage calculation
// For once-off clients, use total purchased credits
if ($client['is_monthly_client']) {
    $totalAllocated = (float)$client['monthly_credit_allocation'];
} else {
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(amount), 0) as total_purchased
        FROM transactions
        WHERE client_id = ? AND type = 'credit' AND status = 'completed'
        AND (is_administrative IS NULL OR is_administrative = 0)
    ");
    $stmt->execute([$clientId]);
    $result = $stmt->fetch();
    $totalAllocated = (float)$result['total_purchased'];
}

// Calculate total credits used (excluding administrative transactions)
$stmt = $db->prepare("
    SELECT COALESCE(SUM(amount), 0) as total_used
    FROM transactions
    WHERE client_id = ? AND type = 'debit' AND status = 'completed'
    AND (is_administrative IS NULL OR is_administrative = 0)
");
$stmt->execute([$clientId]);
$result = $stmt->fetch();
$totalUsed = (float)$result['total_used'];

// Calculate usage percentage (cap at 100% for display)
if ($totalAllocated > 0) {
    $usagePercent = min(100, ($totalUsed / $totalAllocated) * 100);
} else {
    $usagePercent = 0;
}

// Calculate credits spent THIS MONTH (resets monthly)
// Excludes administrative transactions (allocation changes, rollovers)
$stmt = $db->prepare("
    SELECT COALESCE(SUM(amount), 0) as month_spent
    FROM transactions
    WHERE client_id = ? 
    AND type = 'debit' 
    AND status = 'completed'
    AND (is_administrative IS NULL OR is_administrative = 0)
    AND YEAR(created_at) = YEAR(CURRENT_DATE)
    AND MONTH(created_at) = MONTH(CURRENT_DATE)
");
$stmt->execute([$clientId]);
$result = $stmt->fetch();
$monthSpent = (float)$result['month_spent'];

// Calculate credits added THIS MONTH
$stmt = $db->prepare("
    SELECT COALESCE(SUM(amount), 0) as month_added
    FROM transactions
    WHERE client_id = ? 
    AND type = 'credit' 
    AND status = 'completed'
    AND YEAR(created_at) = YEAR(CURRENT_DATE)
    AND MONTH(created_at) = MONTH(CURRENT_DATE)
");
$stmt->execute([$clientId]);
$result = $stmt->fetch();
$monthAdded = (float)$result['month_added'];

require_once __DIR__ . '/../../includes/layout/header.php';
?>

<div class="flex">
    <?php require_once __DIR__ . '/../../includes/layout/client-sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="flex-1 ml-64">
        <?php require_once __DIR__ . '/../../includes/layout/topnav.php'; ?>
        
        <div class="p-8 space-y-8">
            
            <!-- Welcome Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900">Welcome back, <?= e(explode(' ', $client['name'])[0]) ?>!</h2>
                    <p class="text-sm text-slate-500">Here's an overview of your creative services account</p>
                </div>
                <a href="/rhino_creative_portal/client/report" 
                   target="_blank"
                   class="px-6 py-3 bg-gradient-to-r from-slate-900 to-slate-800 text-white rounded-xl font-semibold hover:shadow-lg hover:-translate-y-0.5 transition-all flex items-center space-x-2">
                    <i class="ph-bold ph-file-text"></i>
                    <span>Generate Report</span>
                </a>
            </div>
            
            <!-- Hero Credit Card Section -->
            <div class="relative">
                <!-- Background Glow Effect -->
                <div class="absolute inset-0 bg-gradient-to-r from-slate-200/30 to-slate-300/30 blur-3xl rounded-full"></div>
                
                <!-- Main Credit Card -->
                <div class="relative glass border border-white shadow-2xl shadow-slate-300/50 rounded-3xl p-10 overflow-hidden">
                    <!-- Decorative Elements -->
                    <div class="absolute top-0 right-0 w-96 h-96 bg-gradient-to-br from-slate-100/50 to-transparent rounded-full blur-3xl"></div>
                    <div class="absolute bottom-0 left-0 w-64 h-64 bg-gradient-to-tr from-slate-200/30 to-transparent rounded-full blur-2xl"></div>
                    
                    <div class="relative z-10">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-slate-500 text-sm font-medium uppercase tracking-wider mb-2">Available Balance</p>
                                <div class="flex items-baseline space-x-3">
                                    <h1 class="text-7xl font-light text-slate-900 credit-glow tracking-tighter"><?= $balance ?></h1>
                                    <span class="text-3xl font-light text-slate-400">Credits</span>
                                </div>
                                <p class="text-slate-400 text-sm mt-3">Account: <span class="font-semibold text-slate-600"><?= e($client['name']) ?></span></p>
                            </div>
                            
                            <!-- Credit Icon -->
                            <div class="float-animation">
                                <div class="w-24 h-24 bg-gradient-to-br from-slate-800 to-slate-950 rounded-2xl flex items-center justify-center shadow-xl">
                                    <i class="ph-fill ph-lightning text-white text-5xl"></i>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Stats Row -->
                        <div class="mt-8 grid grid-cols-4 gap-6">
                            <div>
                                <p class="text-xs text-slate-400 uppercase tracking-wider mb-1">This Month</p>
                                <p class="text-2xl font-bold text-slate-900"><?= number_format($monthSpent, 1) ?></p>
                                <p class="text-xs text-slate-500 mt-1">Credits Spent</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-400 uppercase tracking-wider mb-1">Total Used</p>
                                <p class="text-2xl font-bold text-slate-900"><?= number_format($totalUsed, 1) ?></p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-400 uppercase tracking-wider mb-1">Usage</p>
                                <p class="text-2xl font-bold text-slate-900"><?= number_format($usagePercent, 0) ?>%</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-400 uppercase tracking-wider mb-1">Pending</p>
                                <p class="text-2xl font-bold text-slate-900"><?= count($pendingRequests) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions Grid -->
            <div>
                <h3 class="text-lg font-bold text-slate-900 mb-4 tracking-tight">Quick Actions</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    
                    <!-- Request Service Card -->
                    <a href="/rhino_creative_portal/client/services" 
                       class="block group bg-white border border-slate-200 rounded-2xl p-6 hover:-translate-y-2 hover:shadow-xl hover:shadow-slate-200/50 cursor-pointer transition-all">
                        <div class="w-14 h-14 bg-gradient-to-br from-slate-100 to-slate-200 rounded-xl flex items-center justify-center mb-4 group-hover:scale-110 transition-transform">
                            <i class="ph-bold ph-paper-plane-tilt text-slate-900 text-2xl"></i>
                        </div>
                        <h4 class="text-xl font-bold text-slate-900 mb-2">Request Service</h4>
                        <p class="text-slate-500 text-sm mb-4">Submit a new service request for approval</p>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Submit Request</span>
                            <i class="ph-bold ph-arrow-right text-slate-400 group-hover:translate-x-1 transition-transform"></i>
                        </div>
                    </a>
                    
                    <!-- My Requests Card -->
                    <a href="/rhino_creative_portal/client/requests" 
                       class="block group bg-white border border-slate-200 rounded-2xl p-6 hover:-translate-y-2 hover:shadow-xl hover:shadow-slate-200/50 cursor-pointer transition-all">
                        <div class="w-14 h-14 bg-gradient-to-br from-slate-100 to-slate-200 rounded-xl flex items-center justify-center mb-4 group-hover:scale-110 transition-transform">
                            <i class="ph-bold ph-clock-clockwise text-slate-900 text-2xl"></i>
                        </div>
                        <h4 class="text-xl font-bold text-slate-900 mb-2">My Requests</h4>
                        <p class="text-slate-500 text-sm mb-4">Track status of your service requests</p>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider"><?= count($pendingRequests) ?> Pending</span>
                            <i class="ph-bold ph-arrow-right text-slate-400 group-hover:translate-x-1 transition-transform"></i>
                        </div>
                    </a>
                    
                    <!-- View Ledger Card -->
                    <a href="/rhino_creative_portal/client/ledger" 
                       class="block group bg-gradient-to-br from-slate-900 to-slate-950 border border-slate-800 rounded-2xl p-6 hover:-translate-y-2 hover:shadow-xl hover:shadow-slate-900/30 cursor-pointer transition-all">
                        <div class="w-14 h-14 bg-white/10 rounded-xl flex items-center justify-center mb-4 group-hover:scale-110 transition-transform">
                            <i class="ph-bold ph-receipt text-white text-2xl"></i>
                        </div>
                        <h4 class="text-xl font-bold text-white mb-2">Transaction Ledger</h4>
                        <p class="text-slate-400 text-sm mb-4">View complete transaction history</p>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">View All</span>
                            <i class="ph-bold ph-arrow-right text-slate-400 group-hover:translate-x-1 transition-transform"></i>
                        </div>
                    </a>
                    
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold text-slate-900 tracking-tight">Recent Activity</h3>
                    <a href="/rhino_creative_portal/client/ledger" class="text-sm text-slate-600 hover:text-slate-900 font-semibold transition-colors">
                        View All →
                    </a>
                </div>
                
                <div class="glass border border-white shadow-lg rounded-2xl overflow-hidden">
                
                    <?php if (empty($recentTransactions)): ?>
                    <div class="p-12 text-center">
                        <i class="ph-bold ph-receipt text-slate-300 text-5xl mb-3"></i>
                        <p class="text-slate-500">No recent activity</p>
                    </div>
                    <?php else: ?>
                    <div class="divide-y divide-slate-200">
                        <?php foreach ($recentTransactions as $transaction): ?>
                        <div class="p-6 hover:bg-slate-50 transition-colors">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-4">
                                    <div class="w-10 h-10 <?= $transaction['type'] === 'credit' ? 'bg-green-100' : 'bg-red-100' ?> rounded-lg flex items-center justify-center">
                                        <i class="ph-bold <?= $transaction['type'] === 'credit' ? 'ph-arrow-down text-green-600' : 'ph-arrow-up text-red-600' ?> text-lg"></i>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-slate-900"><?= e($transaction['description']) ?></p>
                                        <p class="text-xs text-slate-500"><?= timeAgo($transaction['created_at']) ?></p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold <?= $transaction['type'] === 'credit' ? 'text-green-600' : 'text-red-600' ?>">
                                        <?= $transaction['type'] === 'credit' ? '+' : '-' ?><?= number_format($transaction['amount'], 2) ?>
                                    </p>
                                    <p class="text-xs text-slate-500"><?= ucfirst($transaction['status']) ?></p>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            </div>
            
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>
