<?php
$pageTitle = 'Confirm Reversal';
$pageSubtitle = 'Review transaction before reversing';

// Get transaction ID from URL
$transactionId = isset($_GET['transaction_id']) ? (int)$_GET['transaction_id'] : null;
$clientId = isset($_GET['client_id']) ? (int)$_GET['client_id'] : null;

if (!$transactionId || !$clientId) {
    header('Location: ' . BASE_PATH);
    exit;
}

// Get transaction details
$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("SELECT * FROM transactions WHERE id = ? AND client_id = ?");
$stmt->execute([$transactionId, $clientId]);
$transaction = $stmt->fetch();

if (!$transaction) {
    header('Location: ' . BASE_PATH . 'ledger?id=' . $clientId . '&error=Transaction not found');
    exit;
}

// Get client details
$client = getCurrentClient($clientId);

require_once __DIR__ . '/../includes/layout/header.php';
?>

<div class="flex">
    <?php require_once __DIR__ . '/../includes/layout/sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="flex-1 ml-64">
        <?php require_once __DIR__ . '/../includes/layout/topnav.php'; ?>
        
        <div class="p-8 space-y-6">
            
            <!-- Warning Banner -->
            <div class="bg-red-50 border-2 border-red-200 rounded-xl p-6">
                <div class="flex items-start space-x-4">
                    <div class="w-12 h-12 bg-red-600 rounded-full flex items-center justify-center flex-shrink-0">
                        <i class="ph-bold ph-warning text-white text-2xl"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-red-900 mb-2">Confirm Transaction Reversal</h2>
                        <p class="text-red-800">You are about to reverse this transaction. This action cannot be undone.</p>
                    </div>
                </div>
            </div>

            <!-- Transaction Details -->
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8">
                <h3 class="text-2xl font-bold text-slate-900 mb-6">Transaction Details</h3>
                
                <div class="space-y-4">
                    <div class="flex items-center justify-between py-3 border-b border-slate-100">
                        <span class="text-slate-600 font-medium">Transaction ID</span>
                        <span class="text-slate-900 font-bold">#<?= str_pad($transaction['id'], 6, '0', STR_PAD_LEFT) ?></span>
                    </div>
                    
                    <div class="flex items-center justify-between py-3 border-b border-slate-100">
                        <span class="text-slate-600 font-medium">Description</span>
                        <span class="text-slate-900 font-semibold"><?= e($transaction['description']) ?></span>
                    </div>
                    
                    <div class="flex items-center justify-between py-3 border-b border-slate-100">
                        <span class="text-slate-600 font-medium">Type</span>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium <?= $transaction['type'] == 'credit' ? 'bg-green-100 text-green-800' : 'bg-orange-100 text-orange-800' ?>">
                            <?= $transaction['type'] == 'credit' ? 'Credit Added' : 'Credit Spent' ?>
                        </span>
                    </div>
                    
                    <div class="flex items-center justify-between py-3 border-b border-slate-100">
                        <span class="text-slate-600 font-medium">Amount</span>
                        <span class="text-2xl font-bold <?= $transaction['type'] == 'credit' ? 'text-green-600' : 'text-orange-600' ?>">
                            <?= $transaction['type'] == 'credit' ? '+' : '-' ?><?= $transaction['amount'] ?> credits
                        </span>
                    </div>
                    
                    <div class="flex items-center justify-between py-3 border-b border-slate-100">
                        <span class="text-slate-600 font-medium">Date</span>
                        <span class="text-slate-900"><?= formatDate($transaction['created_at']) ?></span>
                    </div>
                    
                    <div class="flex items-center justify-between py-3">
                        <span class="text-slate-600 font-medium">Status</span>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            <?= ucfirst($transaction['status']) ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- What Will Happen -->
            <div class="bg-blue-50 border border-blue-200 rounded-2xl p-6">
                <h3 class="text-lg font-bold text-blue-900 mb-3">What will happen:</h3>
                <ul class="space-y-2 text-blue-800">
                    <li class="flex items-start space-x-2">
                        <i class="ph-bold ph-check-circle text-blue-600 mt-0.5"></i>
                        <span>Original transaction will be marked as <strong>Cancelled</strong></span>
                    </li>
                    <li class="flex items-start space-x-2">
                        <i class="ph-bold ph-check-circle text-blue-600 mt-0.5"></i>
                        <span>A new reversal transaction will be created</span>
                    </li>
                    <li class="flex items-start space-x-2">
                        <i class="ph-bold ph-check-circle text-blue-600 mt-0.5"></i>
                        <span>Client balance will be <?= $transaction['type'] == 'credit' ? 'reduced' : 'increased' ?> by <?= $transaction['amount'] ?> credits</span>
                    </li>
                    <li class="flex items-start space-x-2">
                        <i class="ph-bold ph-warning text-red-600 mt-0.5"></i>
                        <span><strong>This action cannot be undone</strong></span>
                    </li>
                </ul>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-between">
                <a href="<?= BASE_PATH ?>ledger?id=<?= $clientId ?>" class="px-8 py-3 border-2 border-slate-200 text-slate-700 rounded-xl font-semibold hover:bg-slate-50 transition-colors flex items-center space-x-2">
                    <i class="ph-bold ph-x"></i>
                    <span>Cancel</span>
                </a>
                
                <form method="POST" action="<?= BASE_PATH ?>api/reverse-transaction">
                    <input type="hidden" name="transaction_id" value="<?= $transactionId ?>">
                    <input type="hidden" name="client_id" value="<?= $clientId ?>">
                    <button type="submit" class="px-8 py-3 bg-gradient-to-r from-red-600 to-red-700 text-white rounded-xl font-semibold hover:shadow-lg transition-all flex items-center space-x-2">
                        <i class="ph-bold ph-arrow-counter-clockwise"></i>
                        <span>Confirm Reversal</span>
                    </button>
                </form>
            </div>
            
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
