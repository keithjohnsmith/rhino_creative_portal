<?php
// Require authentication
require_once __DIR__ . '/../includes/auth.php';
startSecureSession();
requireLogin();
requireAccountManager();

$pageTitle = 'Client Management';
$pageSubtitle = 'Manage all client accounts and credit balances';

// Get all clients with credit usage stats
$db = Database::getInstance()->getConnection();
$stmt = $db->query("
    SELECT 
        c.*,
        COUNT(DISTINCT t.id) as transaction_count,
        COUNT(DISTINCT b.id) as booking_count,
        MAX(t.created_at) as last_activity,
        (
            SELECT COALESCE(SUM(amount), 0)
            FROM transactions
            WHERE client_id = c.id AND type = 'credit' AND status = 'completed'
        ) as total_purchased
    FROM clients c
    LEFT JOIN transactions t ON c.id = t.client_id
    LEFT JOIN bookings b ON c.id = b.client_id
    GROUP BY c.id
    ORDER BY c.created_at DESC
");
$clients = $stmt->fetchAll();

// Calculate usage percentage for each client
foreach ($clients as &$client) {
    if ($client['total_purchased'] > 0) {
        $usedCredits = $client['total_purchased'] - $client['credit_balance'];
        $client['usage_percent'] = ($usedCredits / $client['total_purchased']) * 100;
    } else {
        $client['usage_percent'] = 0;
    }
}
unset($client);

require_once __DIR__ . '/../includes/layout/header.php';
?>

<div class="flex">
    <?php require_once __DIR__ . '/../includes/layout/sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="flex-1 lg:ml-64">
        <?php require_once __DIR__ . '/../includes/layout/topnav.php'; ?>
        
        <div class="p-4 sm:p-6 lg:p-8 space-y-6 lg:space-y-8">
            
            <!-- Header Section -->
            <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4 lg:gap-0">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">Client Management</h1>
                    <p class="text-sm sm:text-base text-slate-500 mt-1">View and manage all client accounts</p>
                </div>
                
                <!-- Stats Summary -->
                <div class="flex items-center space-x-3 sm:space-x-4 flex-wrap gap-y-3">
                    <div class="glass border border-white shadow-lg rounded-xl sm:rounded-2xl px-4 sm:px-6 py-3 sm:py-4">
                        <p class="text-xs sm:text-sm text-slate-500 font-medium">Total Clients</p>
                        <p class="text-xl sm:text-2xl font-bold text-slate-900"><?= count($clients) ?></p>
                    </div>
                    <div class="glass border border-white shadow-lg rounded-xl sm:rounded-2xl px-4 sm:px-6 py-3 sm:py-4">
                        <p class="text-xs sm:text-sm text-slate-500 font-medium">Total Credits</p>
                        <p class="text-xl sm:text-2xl font-bold text-slate-900"><?= array_sum(array_column($clients, 'credit_balance')) ?></p>
                    </div>
                    <a href="<?= BASE_PATH ?>clients/new" class="px-4 sm:px-6 py-2.5 sm:py-3 bg-gradient-to-r from-green-600 to-green-700 text-white rounded-lg sm:rounded-xl text-sm sm:text-base font-semibold hover:shadow-lg transition-all flex items-center space-x-2">
                        <i class="ph-bold ph-plus-circle text-lg sm:text-xl"></i>
                        <span class="hidden sm:inline">Add New Client</span>
                        <span class="sm:hidden">Add Client</span>
                    </a>
                </div>
            </div>

            <!-- Client Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-6">
                <?php foreach ($clients as $client): ?>
                    <a href="<?= BASE_PATH ?>client?id=<?= $client['id'] ?>" 
                       class="group glass border border-white shadow-lg hover:shadow-2xl rounded-xl sm:rounded-2xl p-4 sm:p-6 transition-all duration-200 hover:-translate-y-1 cursor-pointer">
                        
                        <!-- Client Avatar -->
                        <div class="flex items-start justify-between mb-3 sm:mb-4">
                            <div class="w-12 h-12 sm:w-14 sm:h-14 bg-gradient-to-br from-slate-800 to-slate-950 rounded-lg sm:rounded-xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                <span class="text-white text-base sm:text-xl font-bold">
                                    <?= strtoupper(substr($client['name'], 0, 2)) ?>
                                </span>
                            </div>
                            
                            <!-- Credit Badge with Usage-Based Shadow -->
                            <?php
                            $usagePercent = $client['usage_percent'];
                            $shadowClass = '';
                            $bgClass = '';
                            $textClass = '';
                            
                            if ($usagePercent >= 90) {
                                // Critical: 90%+ usage - Red shadow
                                $shadowClass = 'shadow-lg shadow-red-500/30';
                                $bgClass = 'bg-red-100';
                                $textClass = 'text-red-700';
                            } elseif ($usagePercent >= 80) {
                                // Warning: 80-89% usage - Orange shadow
                                $shadowClass = 'shadow-lg shadow-orange-500/30';
                                $bgClass = 'bg-orange-100';
                                $textClass = 'text-orange-700';
                            } elseif ($client['credit_balance'] > 20) {
                                // Healthy balance
                                $bgClass = 'bg-green-100';
                                $textClass = 'text-green-700';
                            } elseif ($client['credit_balance'] > 0) {
                                // Low balance
                                $bgClass = 'bg-yellow-100';
                                $textClass = 'text-yellow-700';
                            } else {
                                // No credits
                                $bgClass = 'bg-red-100';
                                $textClass = 'text-red-700';
                            }
                            ?>
                            <div class="<?= $bgClass ?> <?= $textClass ?> <?= $shadowClass ?> px-3 py-1 rounded-full transition-all">
                                <span class="text-sm font-bold"><?= number_format($client['credit_balance'], 2) ?></span>
                                <span class="text-xs">credits</span>
                            </div>
                        </div>
                        
                        <!-- Client Info -->
                        <div class="mb-4">
                            <h3 class="text-lg font-bold text-slate-900 mb-1 group-hover:text-slate-700 transition-colors">
                                <?= e($client['name']) ?>
                            </h3>
                            <p class="text-sm text-slate-500 truncate"><?= e($client['email']) ?></p>
                        </div>
                        
                        <!-- Activity Stats -->
                        <div class="flex items-center justify-between pt-4 border-t border-slate-200">
                            <div class="text-center">
                                <p class="text-xs text-slate-500">Transactions</p>
                                <p class="text-lg font-bold text-slate-900"><?= $client['transaction_count'] ?></p>
                            </div>
                            <div class="text-center">
                                <p class="text-xs text-slate-500">Bookings</p>
                                <p class="text-lg font-bold text-slate-900"><?= $client['booking_count'] ?></p>
                            </div>
                            <div class="text-center">
                                <p class="text-xs text-slate-500">Last Active</p>
                                <p class="text-xs font-medium text-slate-700">
                                    <?= $client['last_activity'] ? timeAgo($client['last_activity']) : 'Never' ?>
                                </p>
                            </div>
                        </div>
                        
                        <!-- View Details Arrow -->
                        <div class="mt-4 flex items-center justify-end text-slate-400 group-hover:text-slate-900 transition-colors">
                            <span class="text-sm font-medium mr-2">View Details</span>
                            <i class="ph-bold ph-arrow-right"></i>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if (empty($clients)): ?>
                <div class="glass border border-white shadow-lg rounded-2xl p-12 text-center">
                    <i class="ph-bold ph-users text-6xl text-slate-300 mb-4"></i>
                    <h3 class="text-xl font-bold text-slate-900 mb-2">No Clients Yet</h3>
                    <p class="text-slate-500">Start by adding your first client to the system.</p>
                </div>
            <?php endif; ?>

        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
