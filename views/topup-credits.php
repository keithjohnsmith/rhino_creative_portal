<?php
$pageTitle = 'Top Up Credits';
$pageSubtitle = 'Add credits to client account';

// Get client ID from URL
$clientId = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (!$clientId) {
    header('Location: ' . BASE_PATH);
    exit;
}

// Get client data
$client = getCurrentClient($clientId);

if (!$client) {
    header('Location: ' . BASE_PATH);
    exit;
}

require_once __DIR__ . '/../includes/layout/header.php';
?>

<div class="flex">
    <?php require_once __DIR__ . '/../includes/layout/sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="flex-1 ml-64">
        <?php require_once __DIR__ . '/../includes/layout/topnav.php'; ?>
        
        <div class="p-8 space-y-6">
            
            <!-- Breadcrumb -->
            <div class="flex items-center space-x-3 text-sm">
                <a href="<?= BASE_PATH ?>" class="text-slate-400 hover:text-slate-900">All Clients</a>
                <i class="ph-bold ph-caret-right text-slate-400"></i>
                <a href="<?= BASE_PATH ?>client?id=<?= $clientId ?>" class="text-slate-400 hover:text-slate-900"><?= e($client['name']) ?></a>
                <i class="ph-bold ph-caret-right text-slate-400"></i>
                <span class="text-slate-900 font-semibold">Top Up Credits</span>
            </div>

            <!-- Success/Error Messages -->
            <?php if (isset($_GET['success'])): ?>
            <div class="bg-green-50 border-2 border-green-200 rounded-xl p-4 flex items-center space-x-3">
                <i class="ph-bold ph-check-circle text-green-600 text-2xl"></i>
                <p class="text-green-800 font-medium">Credits added successfully!</p>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
            <div class="bg-red-50 border-2 border-red-200 rounded-xl p-4 flex items-center space-x-3">
                <i class="ph-bold ph-warning text-red-600 text-2xl"></i>
                <p class="text-red-800 font-medium"><?= htmlspecialchars($_GET['error']) ?></p>
            </div>
            <?php endif; ?>

            <!-- Current Balance Card -->
            <div class="bg-gradient-to-br from-slate-900 to-slate-950 rounded-2xl p-8 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-slate-400 text-sm mb-2">Current Balance</p>
                        <p class="text-5xl font-bold"><?= number_format($client['credit_balance'], 2) ?></p>
                        <p class="text-slate-400 text-sm mt-2">Credits available</p>
                    </div>
                    <div class="w-20 h-20 bg-white/10 rounded-full flex items-center justify-center">
                        <i class="ph-bold ph-wallet text-4xl"></i>
                    </div>
                </div>
            </div>

            <!-- Top Up Form -->
            <form method="POST" action="<?= BASE_PATH ?>api/topup-credits" class="space-y-6">
                <input type="hidden" name="client_id" value="<?= $clientId ?>">

                <!-- Quick Amount Selection -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8">
                    <h2 class="text-2xl font-bold text-slate-900 mb-6">Quick Top Up</h2>
                    
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <button type="button" onclick="setAmount(10)" class="quick-amount-btn p-6 border-2 border-slate-200 rounded-xl hover:border-slate-900 hover:bg-slate-50 transition-all">
                            <p class="text-3xl font-bold text-slate-900">10</p>
                            <p class="text-sm text-slate-500 mt-1">Credits</p>
                        </button>
                        
                        <button type="button" onclick="setAmount(25)" class="quick-amount-btn p-6 border-2 border-slate-200 rounded-xl hover:border-slate-900 hover:bg-slate-50 transition-all">
                            <p class="text-3xl font-bold text-slate-900">25</p>
                            <p class="text-sm text-slate-500 mt-1">Credits</p>
                        </button>
                        
                        <button type="button" onclick="setAmount(50)" class="quick-amount-btn p-6 border-2 border-slate-200 rounded-xl hover:border-slate-900 hover:bg-slate-50 transition-all">
                            <p class="text-3xl font-bold text-slate-900">50</p>
                            <p class="text-sm text-slate-500 mt-1">Credits</p>
                        </button>
                        
                        <button type="button" onclick="setAmount(100)" class="quick-amount-btn p-6 border-2 border-slate-200 rounded-xl hover:border-slate-900 hover:bg-slate-50 transition-all">
                            <p class="text-3xl font-bold text-slate-900">100</p>
                            <p class="text-sm text-slate-500 mt-1">Credits</p>
                        </button>
                    </div>
                </div>

                <!-- Custom Amount -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8">
                    <h2 class="text-2xl font-bold text-slate-900 mb-6">Custom Amount</h2>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-900 mb-2">Credits to Add *</label>
                            <input type="number" 
                                   name="amount" 
                                   id="creditAmount"
                                   step="0.01" 
                                   min="0.01" 
                                   required 
                                   class="w-full px-6 py-4 text-2xl font-bold bg-slate-50 border-2 border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white"
                                   placeholder="0.00">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-900 mb-2">Description (Optional)</label>
                            <input type="text" 
                                   name="description" 
                                   class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white"
                                   placeholder="e.g., Monthly credit package, Bonus credits, etc.">
                        </div>

                        <!-- Preview -->
                        <div class="bg-slate-50 rounded-xl p-6 border border-slate-200">
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-sm text-slate-600">Current Balance</span>
                                <span class="font-bold text-slate-900"><?= number_format($client['credit_balance'], 2) ?> credits</span>
                            </div>
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-sm text-slate-600">Credits to Add</span>
                                <span class="font-bold text-green-600" id="addAmount">0.00 credits</span>
                            </div>
                            <div class="border-t border-slate-200 pt-3 flex items-center justify-between">
                                <span class="text-sm font-semibold text-slate-900">New Balance</span>
                                <span class="text-2xl font-bold text-green-600" id="newBalance"><?= number_format($client['credit_balance'], 2) ?> credits</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center justify-between">
                    <a href="<?= BASE_PATH ?>client?id=<?= $clientId ?>" class="px-6 py-3 border-2 border-slate-200 text-slate-700 rounded-xl font-semibold hover:bg-slate-50 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="px-8 py-3 bg-gradient-to-r from-green-600 to-green-700 text-white rounded-xl font-semibold hover:shadow-lg transition-all flex items-center space-x-2">
                        <i class="ph-bold ph-plus-circle"></i>
                        <span>Add Credits</span>
                    </button>
                </div>
            </form>
            
        </div>
    </main>
</div>

<script>
// Set quick amount
function setAmount(amount) {
    document.getElementById('creditAmount').value = amount;
    updatePreview();
}

// Update preview when amount changes
document.getElementById('creditAmount').addEventListener('input', updatePreview);

function updatePreview() {
    const amount = parseFloat(document.getElementById('creditAmount').value) || 0;
    const currentBalance = <?= $client['credit_balance'] ?>;
    const newBalance = currentBalance + amount;
    
    document.getElementById('addAmount').textContent = amount.toFixed(2) + ' credits';
    document.getElementById('newBalance').textContent = newBalance.toFixed(2) + ' credits';
}
</script>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
