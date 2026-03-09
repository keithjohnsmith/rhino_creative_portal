<?php
/**
 * Client Ledger Page
 * View transaction history and request reversals
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/client-requests.php';

startSecureSession();
requireLogin();
requireClient();

$pageTitle = 'Transaction Ledger';
$pageSubtitle = 'View your complete transaction history';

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

// Get all transactions
$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("
    SELECT * FROM transactions 
    WHERE client_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$clientId]);
$transactions = $stmt->fetchAll();

// Get reversal requests
$reversalRequests = getReversalRequests($clientId);

// Success message
$successMessage = '';
if (isset($_GET['success']) && $_GET['success'] === 'reversal_requested') {
    $successMessage = 'Your reversal request has been submitted. Your Account Manager will review it shortly.';
}

require_once __DIR__ . '/../../includes/layout/header.php';
?>

<div class="flex">
    <?php require_once __DIR__ . '/../../includes/layout/client-sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="flex-1 ml-64">
        <?php require_once __DIR__ . '/../../includes/layout/topnav.php'; ?>
        
        <div class="p-8 space-y-6">
            
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Transaction Ledger</h1>
                    <p class="text-slate-500 mt-1">Complete history of all credit transactions</p>
                </div>
                <div class="glass border border-white shadow-lg rounded-2xl px-6 py-4">
                    <p class="text-xs text-slate-400 uppercase tracking-wider mb-1">Current Balance</p>
                    <p class="text-2xl font-bold text-slate-900"><?= number_format($client['credit_balance'], 2) ?> credits</p>
                </div>
            </div>
            
            <!-- Success Message -->
            <?php if ($successMessage): ?>
            <div class="bg-green-50 border-2 border-green-200 rounded-2xl p-4">
                <div class="flex items-start space-x-3">
                    <i class="ph-bold ph-check-circle text-green-600 text-xl flex-shrink-0 mt-0.5"></i>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-green-900 mb-1">Reversal Request Submitted!</p>
                        <p class="text-xs text-green-700"><?= $successMessage ?></p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Info Banner -->
            <div class="bg-blue-50 border-2 border-blue-200 rounded-2xl p-4">
                <div class="flex items-start space-x-3">
                    <i class="ph-bold ph-info text-blue-600 text-xl flex-shrink-0 mt-0.5"></i>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-blue-900 mb-1">About Reversals</p>
                        <p class="text-xs text-blue-700">
                            If you believe a transaction was made in error, you can request a reversal. 
                            Your Account Manager will review your request and respond accordingly. 
                            Please note that not all transactions are eligible for reversal.
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Transactions Table -->
            <div class="glass border border-white shadow-lg rounded-2xl overflow-hidden">
                <div class="p-6 border-b border-slate-200">
                    <h3 class="text-lg font-bold text-slate-900">All Transactions</h3>
                </div>
                
                <?php if (empty($transactions)): ?>
                <div class="p-12 text-center">
                    <i class="ph-bold ph-receipt text-slate-300 text-6xl mb-4"></i>
                    <h3 class="text-xl font-bold text-slate-900 mb-2">No Transactions Yet</h3>
                    <p class="text-slate-500">Your transaction history will appear here.</p>
                </div>
                <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-slate-50 border-b border-slate-200">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Description</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Type</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold text-slate-600 uppercase tracking-wider">Amount</th>
                                <th class="px-6 py-3 text-center text-xs font-semibold text-slate-600 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-center text-xs font-semibold text-slate-600 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <?php foreach ($transactions as $transaction): ?>
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">
                                    <?= formatDate($transaction['created_at']) ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-900">
                                    <?= e($transaction['description']) ?>
                                    <?php if ($transaction['is_overdraft']): ?>
                                    <span class="ml-2 px-2 py-0.5 bg-orange-100 text-orange-700 rounded text-xs font-semibold">
                                        Overdraft
                                    </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <span class="px-2 py-1 <?= $transaction['type'] === 'credit' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?> rounded-full text-xs font-semibold">
                                        <?= ucfirst($transaction['type']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-semibold <?= $transaction['type'] === 'credit' ? 'text-green-600' : 'text-red-600' ?>">
                                    <?= $transaction['type'] === 'credit' ? '+' : '-' ?><?= number_format($transaction['amount'], 2) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                                    <span class="px-2 py-1 bg-slate-100 text-slate-700 rounded-full text-xs font-semibold">
                                        <?= ucfirst($transaction['status']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                                    <?php if ($transaction['type'] === 'debit' && $transaction['status'] === 'completed'): ?>
                                        <?php
                                        // Check if reversal already requested
                                        $hasReversalRequest = false;
                                        foreach ($reversalRequests as $rr) {
                                            if ($rr['transaction_id'] == $transaction['id']) {
                                                $hasReversalRequest = true;
                                                $reversalStatus = $rr['status'];
                                                break;
                                            }
                                        }
                                        ?>
                                        <?php if ($hasReversalRequest): ?>
                                            <span class="text-xs text-slate-500">
                                                Reversal: <?= ucfirst($reversalStatus) ?>
                                            </span>
                                        <?php else: ?>
                                            <button 
                                                onclick="openReversalModal(<?= $transaction['id'] ?>, '<?= e($transaction['description']) ?>', <?= $transaction['amount'] ?>)"
                                                class="text-xs text-blue-600 hover:text-blue-700 font-semibold">
                                                Request Reversal
                                            </button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-xs text-slate-400">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            
        </div>
    </main>
</div>

<!-- Reversal Request Modal -->
<div id="reversalModal" 
     x-data="{ open: false, transactionId: 0, description: '', amount: 0, reason: '' }" 
     x-show="open"
     x-cloak
     class="fixed inset-0 z-50">
    
    <!-- Backdrop -->
    <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" @click="open = false"></div>
    
    <!-- Modal -->
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="relative bg-white rounded-3xl shadow-2xl max-w-lg w-full p-8">
            <button @click="open = false" class="absolute top-4 right-4 p-2 hover:bg-slate-100 rounded-full">
                <i class="ph-bold ph-x text-slate-400"></i>
            </button>
            
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-gradient-to-br from-orange-100 to-orange-200 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <i class="ph-bold ph-arrow-counter-clockwise text-orange-600 text-3xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-slate-900 mb-2">Request Reversal</h3>
                <p class="text-slate-500 text-sm" x-text="description"></p>
                <p class="text-xs text-slate-400 mt-2">
                    <i class="ph-bold ph-coins"></i> 
                    <span x-text="amount"></span> credits
                </p>
            </div>
            
            <form method="POST" action="/rhino_creative_portal/api/submit-reversal-request" class="space-y-5">
                <input type="hidden" name="transaction_id" x-model="transactionId">
                <input type="hidden" name="client_id" value="<?= $clientId ?>">
                
                <!-- Reason (Required) -->
                <div>
                    <label class="block text-sm font-semibold text-slate-900 mb-2">
                        Reason for Reversal <span class="text-red-500">*</span>
                    </label>
                    <textarea 
                        name="reason"
                        x-model="reason"
                        rows="5"
                        required
                        placeholder="Please explain why you believe this transaction should be reversed..."
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500 focus:bg-white resize-none"></textarea>
                    <p class="text-xs text-slate-500 mt-1">
                        <i class="ph-bold ph-info"></i> Be specific about why this reversal is necessary
                    </p>
                </div>
                
                <!-- Warning Box -->
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-4">
                    <div class="flex items-start space-x-3">
                        <i class="ph-bold ph-warning text-amber-600 text-lg flex-shrink-0 mt-0.5"></i>
                        <div class="flex-1">
                            <p class="text-xs font-semibold text-amber-900 mb-1">Important</p>
                            <ul class="text-xs text-amber-700 space-y-1">
                                <li>• Your Account Manager will review this request</li>
                                <li>• Not all transactions are eligible for reversal</li>
                                <li>• You'll receive a notification with the decision</li>
                                <li>• Credits will be returned only if approved</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="flex items-center justify-end space-x-3 pt-4">
                    <button 
                        type="button"
                        @click="open = false"
                        class="px-6 py-3 bg-slate-100 text-slate-700 rounded-xl font-semibold hover:bg-slate-200 transition-colors">
                        Cancel
                    </button>
                    <button 
                        type="submit"
                        class="px-6 py-3 bg-orange-600 text-white rounded-xl font-semibold hover:bg-orange-700 flex items-center space-x-2 transition-colors">
                        <i class="ph-bold ph-arrow-counter-clockwise"></i>
                        <span>Submit Request</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openReversalModal(transactionId, description, amount) {
    const modal = document.querySelector('#reversalModal');
    modal.__x.$data.transactionId = transactionId;
    modal.__x.$data.description = description;
    modal.__x.$data.amount = amount;
    modal.__x.$data.reason = '';
    modal.__x.$data.open = true;
}
</script>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>
