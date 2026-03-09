<?php
// Require authentication
require_once __DIR__ . '/../includes/auth.php';
startSecureSession();
requireLogin();
requireAccountManager();

$pageTitle = 'Client Dashboard';
$pageSubtitle = 'Manage client credits and activity';

// Get client ID from URL (for Account Manager view)
$clientId = isset($_GET['id']) ? (int)$_GET['id'] : 1;

// Get client data
$client = getCurrentClient($clientId);

// Redirect to clients list if client not found
if (!$client) {
    header('Location: ' . BASE_PATH);
    exit;
}

$balance = getClientBalance($clientId);
$recentTransactions = getRecentTransactions($clientId, 5);

// Calculate credits spent THIS MONTH (resets monthly)
// Excludes administrative transactions (allocation changes, rollovers)
$db = Database::getInstance()->getConnection();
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

require_once __DIR__ . '/../includes/layout/header.php';
?>

<div class="flex">
    <?php require_once __DIR__ . '/../includes/layout/sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="flex-1 lg:ml-64">
        <?php require_once __DIR__ . '/../includes/layout/topnav.php'; ?>
        
        <div class="p-4 sm:p-6 lg:p-8 space-y-6 lg:space-y-8">
            
            <!-- Success Message for Top Up -->
            <?php if (isset($_GET['success']) && $_GET['success'] === 'topup'): ?>
            <div class="bg-green-50 border-2 border-green-200 rounded-xl p-3 sm:p-4 flex items-center space-x-2 sm:space-x-3">
                <i class="ph-bold ph-check-circle text-green-600 text-2xl"></i>
                <p class="text-green-800 font-medium">
                    Successfully added <?= isset($_GET['amount']) ? number_format((float)$_GET['amount'], 2) : '' ?> credits!
                </p>
            </div>
            <?php endif; ?>
            
            <!-- Success Message for New Client Created -->
            <?php if (isset($_GET['success']) && $_GET['success'] === 'created' && isset($_SESSION['new_client_password'])): ?>
            <div class="bg-blue-50 border-2 border-blue-200 rounded-xl p-4 sm:p-6 space-y-3">
                <div class="flex items-center space-x-3">
                    <i class="ph-bold ph-check-circle text-blue-600 text-2xl"></i>
                    <h3 class="text-blue-900 font-bold text-lg">Client Created Successfully!</h3>
                </div>
                <div class="bg-white rounded-lg p-4 border border-blue-200">
                    <p class="text-sm text-slate-600 mb-2">Client portal login credentials:</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <p class="text-xs text-slate-500 font-semibold">Email:</p>
                            <p class="text-sm font-mono text-slate-900 bg-slate-50 px-3 py-2 rounded"><?= htmlspecialchars($_SESSION['new_client_email']) ?></p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500 font-semibold">Password:</p>
                            <p class="text-sm font-mono text-slate-900 bg-slate-50 px-3 py-2 rounded"><?= htmlspecialchars($_SESSION['new_client_password']) ?></p>
                        </div>
                    </div>
                    <p class="text-xs text-orange-600 mt-3">
                        <i class="ph-bold ph-warning-circle"></i>
                        Please save these credentials securely. This message will only be shown once.
                    </p>
                </div>
            </div>
            <?php 
                unset($_SESSION['new_client_password']);
                unset($_SESSION['new_client_email']);
            endif; ?>
            
            <!-- Client Info Banner -->
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div class="flex items-center space-x-3 sm:space-x-4">
                    <a href="<?= BASE_PATH ?>" class="text-slate-400 hover:text-slate-900 transition-colors">
                        <i class="ph-bold ph-arrow-left text-xl"></i>
                    </a>
                    <div>
                        <h2 class="text-xl sm:text-2xl font-bold text-slate-900"><?= e($client['name']) ?></h2>
                        <p class="text-xs sm:text-sm text-slate-500"><?= e($client['email']) ?></p>
                    </div>
                </div>
                <div class="flex items-center space-x-2 sm:space-x-3 flex-wrap">
                    <span class="text-xs sm:text-sm text-slate-500 hidden sm:inline">Client ID:</span>
                    <span class="px-2 sm:px-3 py-1 bg-slate-100 rounded-lg text-xs sm:text-sm font-mono font-semibold text-slate-900">#<?= str_pad($clientId, 4, '0', STR_PAD_LEFT) ?></span>
                    <a href="<?= BASE_PATH ?>client/edit?id=<?= $clientId ?>" class="px-3 sm:px-4 py-2 bg-slate-900 text-white rounded-lg text-sm font-semibold hover:bg-slate-800 transition-colors flex items-center space-x-2">
                        <i class="ph-bold ph-pencil-simple"></i>
                        <span class="hidden sm:inline">Edit Client</span>
                        <span class="sm:hidden">Edit</span>
                    </a>
                </div>
            </div>
            
            <!-- Hero Credit Card Section -->
            <div class="relative">
                <!-- Background Glow Effect -->
                <div class="absolute inset-0 bg-gradient-to-r from-slate-200/30 to-slate-300/30 blur-3xl rounded-full"></div>
                
                <!-- Main Credit Card -->
                <div class="relative glass border border-white shadow-2xl shadow-slate-300/50 rounded-2xl sm:rounded-3xl p-6 sm:p-8 lg:p-10 overflow-hidden">
                    <!-- Decorative Elements -->
                    <div class="absolute top-0 right-0 w-96 h-96 bg-gradient-to-br from-slate-100/50 to-transparent rounded-full blur-3xl"></div>
                    <div class="absolute bottom-0 left-0 w-64 h-64 bg-gradient-to-tr from-slate-200/30 to-transparent rounded-full blur-2xl"></div>
                    
                    <div class="relative z-10">
                        <div class="flex flex-col sm:flex-row items-start justify-between gap-4">
                            <div class="flex-1">
                                <p class="text-slate-500 text-xs sm:text-sm font-medium uppercase tracking-wider mb-2">Available Balance</p>
                                <div class="flex items-baseline space-x-2 sm:space-x-3">
                                    <h1 class="text-4xl sm:text-5xl lg:text-7xl font-light text-slate-900 credit-glow tracking-tighter"><?= $balance ?></h1>
                                    <span class="text-xl sm:text-2xl lg:text-3xl font-light text-slate-400">Credits</span>
                                </div>
                                <p class="text-slate-400 text-xs sm:text-sm mt-2 sm:mt-3">Client: <span class="font-semibold text-slate-600"><?= e($client['name']) ?></span></p>
                            </div>
                            
                            <!-- Credit Icon -->
                            <div class="float-animation">
                                <div class="w-16 h-16 sm:w-20 sm:h-20 lg:w-24 lg:h-24 bg-gradient-to-br from-slate-800 to-slate-950 rounded-xl sm:rounded-2xl flex items-center justify-center shadow-xl">
                                    <i class="ph-fill ph-lightning text-white text-3xl sm:text-4xl lg:text-5xl"></i>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Action Button -->
                        <div class="mt-6 sm:mt-8">
                            <a href="<?= BASE_PATH ?>topup-credits?id=<?= $clientId ?>" 
                                    class="inline-flex px-5 sm:px-8 py-2.5 sm:py-3 bg-gradient-to-r from-slate-900 to-slate-800 text-white rounded-full text-sm sm:text-base font-semibold hover:-translate-y-1 hover:shadow-lg items-center space-x-2 transition-all">
                                <i class="ph-bold ph-plus-circle text-lg sm:text-xl"></i>
                                <span>Top Up Credits</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions Grid -->
            <div>
                <h3 class="text-base sm:text-lg font-bold text-slate-900 mb-3 sm:mb-4 tracking-tight">Quick Actions</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
                    
                    <!-- Book Shoot Card -->
                    <a href="<?= BASE_PATH ?>services?id=<?= $clientId ?>" class="block group bg-white border border-slate-200 rounded-xl sm:rounded-2xl p-4 sm:p-6 hover:-translate-y-2 hover:shadow-xl hover:shadow-slate-200/50 cursor-pointer transition-all">
                        <div class="w-12 h-12 sm:w-14 sm:h-14 bg-gradient-to-br from-slate-100 to-slate-200 rounded-lg sm:rounded-xl flex items-center justify-center mb-3 sm:mb-4 group-hover:scale-110 transition-transform">
                            <i class="ph-bold ph-camera text-slate-900 text-xl sm:text-2xl"></i>
                        </div>
                        <h4 class="text-lg sm:text-xl font-bold text-slate-900 mb-1 sm:mb-2">Book Shoot</h4>
                        <p class="text-slate-500 text-xs sm:text-sm mb-3 sm:mb-4">Schedule a professional content creation session</p>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">From 6 Credits</span>
                            <i class="ph-bold ph-arrow-right text-slate-400 group-hover:translate-x-1 transition-transform"></i>
                        </div>
                    </a>
                    
                    <!-- Request Edit Card -->
                    <a href="<?= BASE_PATH ?>services?id=<?= $clientId ?>" class="block group bg-white border border-slate-200 rounded-xl sm:rounded-2xl p-4 sm:p-6 hover:-translate-y-2 hover:shadow-xl hover:shadow-slate-200/50 cursor-pointer transition-all">
                        <div class="w-12 h-12 sm:w-14 sm:h-14 bg-gradient-to-br from-slate-100 to-slate-200 rounded-lg sm:rounded-xl flex items-center justify-center mb-3 sm:mb-4 group-hover:scale-110 transition-transform">
                            <i class="ph-bold ph-video text-slate-900 text-xl sm:text-2xl"></i>
                        </div>
                        <h4 class="text-lg sm:text-xl font-bold text-slate-900 mb-1 sm:mb-2">Request Edit</h4>
                        <p class="text-slate-500 text-xs sm:text-sm mb-3 sm:mb-4">Professional video editing with quick turnaround</p>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">From 2 Credits</span>
                            <i class="ph-bold ph-arrow-right text-slate-400 group-hover:translate-x-1 transition-transform"></i>
                        </div>
                    </a>
                    
                    <!-- Browse Services Card -->
                    <a href="<?= BASE_PATH ?>services?id=<?= $clientId ?>" 
                         class="block group bg-gradient-to-br from-slate-900 to-slate-950 border border-slate-800 rounded-xl sm:rounded-2xl p-4 sm:p-6 hover:-translate-y-2 hover:shadow-xl hover:shadow-slate-900/30 cursor-pointer transition-all sm:col-span-2 lg:col-span-1">
                        <div class="w-12 h-12 sm:w-14 sm:h-14 bg-white/10 rounded-lg sm:rounded-xl flex items-center justify-center mb-3 sm:mb-4 group-hover:scale-110 transition-transform">
                            <i class="ph-bold ph-sparkle text-white text-xl sm:text-2xl"></i>
                        </div>
                        <h4 class="text-lg sm:text-xl font-bold text-white mb-1 sm:mb-2">All Services</h4>
                        <p class="text-slate-400 text-xs sm:text-sm mb-3 sm:mb-4">Explore our complete service catalog</p>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">View All</span>
                            <i class="ph-bold ph-arrow-right text-slate-400 group-hover:translate-x-1 transition-transform"></i>
                        </div>
                    </a>
                    
                </div>
            </div>
            
            <!-- Recent Activity Section -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
                
                <!-- Recent Transactions -->
                <div class="lg:col-span-2 bg-white border border-slate-200 rounded-xl sm:rounded-2xl p-4 sm:p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4 sm:mb-6">
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 tracking-tight">Recent Activity</h3>
                        <a href="<?= BASE_PATH ?>ledger?id=<?= $clientId ?>" class="text-sm text-slate-500 hover:text-slate-900 font-medium">View All →</a>
                    </div>
                    
                    <div class="space-y-4">
                        <?php foreach ($recentTransactions as $transaction): ?>
                        <div class="flex items-center justify-between py-3 border-b border-slate-100 last:border-0">
                            <div class="flex items-center space-x-4">
                                <div class="w-10 h-10 <?= $transaction['type'] == 'credit' ? 'bg-green-100' : 'bg-orange-100' ?> rounded-xl flex items-center justify-center">
                                    <i class="ph-bold <?= $transaction['type'] == 'credit' ? 'ph-arrow-down text-green-600' : 'ph-arrow-up text-orange-600' ?> text-lg"></i>
                                </div>
                                <div>
                                    <p class="font-semibold text-slate-900 text-sm"><?= e($transaction['description']) ?></p>
                                    <p class="text-xs text-slate-400"><?= timeAgo($transaction['created_at']) ?></p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="font-bold <?= $transaction['type'] == 'credit' ? 'text-green-600' : 'text-orange-600' ?>">
                                    <?= $transaction['type'] == 'credit' ? '+' : '' ?><?= $transaction['amount'] ?>
                                </p>
                                <span class="inline-block px-2 py-0.5 text-xs font-medium rounded-full <?= $transaction['status'] == 'completed' ? 'bg-green-100 text-green-800' : 'bg-orange-100 text-orange-800' ?>">
                                    <?= ucfirst($transaction['status']) ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Quick Stats -->
                <div class="space-y-6">
                    <!-- This Month -->
                    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                        <div class="flex items-center space-x-3 mb-4">
                            <div class="w-10 h-10 bg-slate-100 rounded-xl flex items-center justify-center">
                                <i class="ph-bold ph-calendar text-slate-900"></i>
                            </div>
                            <h4 class="font-bold text-slate-900">This Month</h4>
                        </div>
                        <p class="text-3xl font-light text-slate-900 mb-1"><?= number_format($monthSpent, 2) ?></p>
                        <p class="text-sm text-slate-500">Credits Spent</p>
                    </div>
                    
                    <!-- Support -->
                    <div class="bg-gradient-to-br from-slate-900 to-slate-950 rounded-2xl p-6 text-white">
                        <i class="ph-bold ph-headset text-3xl mb-3 opacity-80"></i>
                        <h4 class="font-bold mb-2">Need Help?</h4>
                        <p class="text-sm text-slate-400 mb-4">Our team is here to assist you 24/7</p>
                        <button class="w-full px-4 py-2 bg-white/10 hover:bg-white/20 rounded-xl text-sm font-semibold">
                            Contact Support
                        </button>
                    </div>
                </div>
                
            </div>
            
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>

<!-- Top Up Modal -->
<div id="topUpModal" 
     x-data="{ open: false }" 
     x-show="open"
     @open-topup.window="open = true"
     class="fixed inset-0 z-50 hidden"
     style="display: none;">
    
    <!-- Backdrop -->
    <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" @click="open = false"></div>
    
    <!-- Modal -->
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="relative bg-white rounded-3xl shadow-2xl max-w-md w-full p-8">
            <button @click="open = false" class="absolute top-4 right-4 p-2 hover:bg-slate-100 rounded-full">
                <i class="ph-bold ph-x text-slate-400"></i>
            </button>
            
            <h3 class="text-2xl font-bold text-slate-900 mb-2">Top Up Credits</h3>
            <p class="text-slate-500 text-sm mb-6">Choose a credit package to add to your balance</p>
            
            <div class="space-y-3">
                <button class="w-full p-4 border-2 border-slate-200 hover:border-slate-900 rounded-xl text-left group">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-bold text-slate-900 text-lg">Starter Pack</p>
                            <p class="text-sm text-slate-500">20 Credits</p>
                        </div>
                        <p class="text-2xl font-bold text-slate-900">$199</p>
                    </div>
                </button>
                
                <button class="w-full p-4 border-2 border-slate-900 bg-slate-50 rounded-xl text-left">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-bold text-slate-900 text-lg">Pro Pack</p>
                            <p class="text-sm text-slate-500">50 Credits</p>
                        </div>
                        <p class="text-2xl font-bold text-slate-900">$449</p>
                    </div>
                    <span class="inline-block mt-2 px-2 py-1 bg-green-100 text-green-800 text-xs font-semibold rounded-full">Best Value</span>
                </button>
                
                <button class="w-full p-4 border-2 border-slate-200 hover:border-slate-900 rounded-xl text-left">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-bold text-slate-900 text-lg">Enterprise Pack</p>
                            <p class="text-sm text-slate-500">100 Credits</p>
                        </div>
                        <p class="text-2xl font-bold text-slate-900">$799</p>
                    </div>
                </button>
            </div>
            
            <button class="w-full mt-6 px-6 py-3 bg-gradient-to-r from-slate-900 to-slate-800 text-white rounded-full font-semibold hover:-translate-y-1 hover:shadow-lg">
                Continue to Payment
            </button>
        </div>
    </div>
</div>

<script>
function openTopUpModal() {
    window.dispatchEvent(new CustomEvent('open-topup'));
}
</script>
