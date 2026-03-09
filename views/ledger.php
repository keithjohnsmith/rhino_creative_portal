<?php
// Require authentication
require_once __DIR__ . '/../includes/auth.php';
startSecureSession();
requireLogin();
requireAccountManager();

$pageTitle = 'Transaction Ledger';
$pageSubtitle = 'Complete history of credit activity';

// Get client ID from URL (for Account Manager view)
$clientId = isset($_GET['id']) ? (int)$_GET['id'] : null;

// If no client ID, redirect to clients list
if (!$clientId) {
    header('Location: ' . BASE_PATH);
    exit;
}

// Get client data
$client = getCurrentClient($clientId);

// Redirect to clients list if client not found
if (!$client) {
    header('Location: ' . BASE_PATH);
    exit;
}

// Get all transactions for this client
$transactions = getRecentTransactions($clientId, 50);

// Calculate stats (excluding reversals and administrative transactions)
$totalCredits = 0;
$totalSpent = 0;
foreach ($transactions as $transaction) {
    // Skip reversal transactions, cancelled transactions, and administrative transactions
    if ($transaction['status'] === 'cancelled' || 
        substr($transaction['description'], 0, 9) === 'REVERSAL:' ||
        (isset($transaction['is_administrative']) && $transaction['is_administrative'] == 1)) {
        continue;
    }
    
    if ($transaction['type'] == 'credit') {
        $totalCredits += $transaction['amount'];
    } else {
        $totalSpent += abs($transaction['amount']);
    }
}
$balance = getClientBalance($clientId);

require_once __DIR__ . '/../includes/layout/header.php';
?>

<div class="flex">
    <?php require_once __DIR__ . '/../includes/layout/sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="flex-1 lg:ml-64">
        <?php require_once __DIR__ . '/../includes/layout/topnav.php'; ?>
        
        <div class="p-4 sm:p-6 lg:p-8 space-y-4 sm:space-y-6">
            
            <!-- Success/Error Messages -->
            <?php if (isset($_GET['success']) && $_GET['success'] === 'reversed'): ?>
            <div class="bg-green-50 border-2 border-green-200 rounded-xl p-3 sm:p-4 flex items-center space-x-2 sm:space-x-3">
                <i class="ph-bold ph-check-circle text-green-600 text-2xl"></i>
                <p class="text-green-800 font-medium">Transaction reversed successfully!</p>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
            <div class="bg-red-50 border-2 border-red-200 rounded-xl p-3 sm:p-4 flex items-center space-x-2 sm:space-x-3">
                <i class="ph-bold ph-warning text-red-600 text-2xl"></i>
                <p class="text-red-800 font-medium"><?= htmlspecialchars($_GET['error']) ?></p>
            </div>
            <?php endif; ?>
            
            <!-- Stats Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-6">
                <div class="bg-white border border-slate-200 rounded-xl sm:rounded-2xl p-4 sm:p-6 shadow-sm">
                    <div class="flex items-center space-x-3 mb-3">
                        <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center">
                            <i class="ph-bold ph-arrow-down text-green-600"></i>
                        </div>
                        <p class="text-sm font-medium text-slate-500">Total Credits</p>
                    </div>
                    <p class="text-3xl font-light text-slate-900"><?= $totalCredits ?></p>
                </div>
                
                <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center space-x-3 mb-3">
                        <div class="w-10 h-10 bg-orange-100 rounded-xl flex items-center justify-center">
                            <i class="ph-bold ph-arrow-up text-orange-600"></i>
                        </div>
                        <p class="text-sm font-medium text-slate-500">Credits Spent</p>
                    </div>
                    <p class="text-3xl font-light text-slate-900"><?= $totalSpent ?></p>
                </div>
                
                <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center space-x-3 mb-3">
                        <div class="w-10 h-10 bg-slate-100 rounded-xl flex items-center justify-center">
                            <i class="ph-bold ph-wallet text-slate-900"></i>
                        </div>
                        <p class="text-sm font-medium text-slate-500">Current Balance</p>
                    </div>
                    <p class="text-3xl font-light text-slate-900"><?= $balance ?></p>
                </div>
                
                <div class="bg-gradient-to-br from-slate-900 to-slate-950 rounded-2xl p-6 text-white shadow-sm">
                    <div class="flex items-center space-x-3 mb-3">
                        <div class="w-10 h-10 bg-white/10 rounded-xl flex items-center justify-center">
                            <i class="ph-bold ph-users text-white"></i>
                        </div>
                        <p class="text-sm font-medium text-slate-400">Total Transactions</p>
                    </div>
                    <p class="text-3xl font-light"><?= count($transactions) ?></p>
                </div>
            </div>
            
            <!-- Transactions Table -->
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                
                <!-- Table Header -->
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-slate-900 tracking-tight">All Transactions</h3>
                        
                        <!-- Filters -->
                        <div class="flex items-center space-x-3">
                            <select class="px-4 py-2 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                                <option>All Types</option>
                                <option>Credits Added</option>
                                <option>Credits Spent</option>
                            </select>
                            
                            <button class="px-4 py-2 bg-white border border-slate-200 rounded-xl text-sm font-medium hover:bg-slate-50 flex items-center space-x-2">
                                <i class="ph-bold ph-download-simple"></i>
                                <span>Export</span>
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Table Content -->
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-slate-200">
                                <th class="px-6 py-4 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Description</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Type</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Amount</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($transactions as $transaction): ?>
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-slate-900 font-medium"><?= formatDate($transaction['created_at']) ?></div>
                                    <div class="text-xs text-slate-400"><?= date('h:i A', strtotime($transaction['created_at'])) ?></div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-10 h-10 <?= $transaction['type'] == 'credit' ? 'bg-green-100' : 'bg-orange-100' ?> rounded-xl flex items-center justify-center flex-shrink-0">
                                            <i class="ph-bold <?= $transaction['type'] == 'credit' ? 'ph-arrow-down text-green-600' : 'ph-arrow-up text-orange-600' ?>"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-semibold text-slate-900"><?= e($transaction['description']) ?></p>
                                            <p class="text-xs text-slate-400">Transaction #<?= str_pad($transaction['id'], 6, '0', STR_PAD_LEFT) ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium <?= $transaction['type'] == 'credit' ? 'bg-green-100 text-green-800' : 'bg-orange-100 text-orange-800' ?>">
                                        <?= $transaction['type'] == 'credit' ? 'Credit Added' : 'Credit Spent' ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="text-lg font-bold <?= $transaction['type'] == 'credit' ? 'text-green-600' : 'text-orange-600' ?>">
                                        <?= $transaction['type'] == 'credit' ? '+' : '' ?><?= $transaction['amount'] ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium <?= $transaction['status'] == 'completed' ? 'bg-green-100 text-green-800' : ($transaction['status'] == 'cancelled' ? 'bg-red-100 text-red-800' : 'bg-orange-100 text-orange-800') ?>">
                                        <span class="w-1.5 h-1.5 rounded-full <?= $transaction['status'] == 'completed' ? 'bg-green-600' : ($transaction['status'] == 'cancelled' ? 'bg-red-600' : 'bg-orange-600') ?> mr-1.5"></span>
                                        <?= ucfirst($transaction['status']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if ($transaction['status'] === 'completed' && substr($transaction['description'], 0, 9) !== 'REVERSAL:'): ?>
                                    <a href="<?= BASE_PATH ?>confirm-reverse?transaction_id=<?= $transaction['id'] ?>&client_id=<?= $clientId ?>" class="px-3 py-1.5 bg-red-600 text-white rounded-lg text-xs font-semibold hover:bg-red-700 transition-colors flex items-center space-x-1 inline-flex">
                                        <i class="ph-bold ph-arrow-counter-clockwise"></i>
                                        <span>Reverse</span>
                                    </a>
                                    <?php elseif ($transaction['status'] === 'cancelled'): ?>
                                    <span class="text-xs text-slate-400 italic">Reversed</span>
                                    <?php elseif (substr($transaction['description'], 0, 9) === 'REVERSAL:'): ?>
                                    <span class="text-xs text-blue-600 font-medium">Reversal Entry</span>
                                    <?php else: ?>
                                    <span class="text-xs text-slate-400">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
                    <div class="flex items-center justify-between">
                        <p class="text-sm text-slate-500">Showing <span class="font-semibold">1-<?= count($transactions) ?></span> of <span class="font-semibold"><?= count($transactions) ?></span> transactions</p>
                        <div class="flex items-center space-x-2">
                            <button class="px-3 py-1 border border-slate-200 rounded-lg text-sm hover:bg-white disabled:opacity-50" disabled>Previous</button>
                            <button class="px-3 py-1 bg-slate-900 text-white rounded-lg text-sm">1</button>
                            <button class="px-3 py-1 border border-slate-200 rounded-lg text-sm hover:bg-white disabled:opacity-50" disabled>Next</button>
                        </div>
                    </div>
                </div>
                
            </div>
            
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
