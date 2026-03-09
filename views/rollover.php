<?php
/**
 * Account Manager - Credit Rollover Management
 * Process monthly credit rollovers and view rollover history
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/credit-rollover.php';

startSecureSession();
requireLogin();
requireAccountManager();

$pageTitle = 'Credit Rollover';
$pageSubtitle = 'Manage monthly credit rollovers and expiration';

// Get all monthly clients with rollover status
$db = Database::getInstance()->getConnection();
$stmt = $db->query("
    SELECT 
        c.*,
        (SELECT COUNT(*) FROM transactions WHERE client_id = c.id AND type = 'rollover' AND status = 'active') as active_rollover_count
    FROM clients c
    WHERE c.is_monthly_client = 1
    ORDER BY c.name ASC
");
$clients = $stmt->fetchAll();

// Get rollover status for each client
$clientsWithStatus = [];
foreach ($clients as $client) {
    $rolloverStatus = getRolloverStatus($client['id']);
    $isDue = isRolloverDue($client['id']);
    
    $clientsWithStatus[] = array_merge($client, [
        'rollover_status' => $rolloverStatus,
        'is_due' => $isDue
    ]);
}

// Success/Error messages
$successMessage = '';
$errorMessage = '';
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'rollover_complete') {
        $successMessage = 'Monthly rollover processed successfully!';
    } elseif ($_GET['success'] === 'all_rollovers_complete') {
        $successMessage = 'All monthly rollovers processed successfully!';
    }
}
if (isset($_GET['error'])) {
    $errorMessage = urldecode($_GET['error']);
}

require_once __DIR__ . '/../includes/layout/header.php';
?>

<div class="flex">
    <?php require_once __DIR__ . '/../includes/layout/sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="flex-1 ml-64">
        <?php require_once __DIR__ . '/../includes/layout/topnav.php'; ?>
        
        <div class="p-8 space-y-8">
            
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900">Credit Rollover Management</h2>
                    <p class="text-sm text-slate-500">Process monthly credit rollovers and manage expiration</p>
                </div>
                <button 
                    onclick="processAllRollovers()"
                    class="px-6 py-3 bg-blue-600 text-white rounded-xl font-semibold hover:bg-blue-700 flex items-center space-x-2 transition-colors">
                    <i class="ph-bold ph-arrows-clockwise"></i>
                    <span>Process All Rollovers</span>
                </button>
            </div>
            
            <!-- Success Message -->
            <?php if ($successMessage): ?>
            <div class="bg-green-50 border-2 border-green-200 rounded-2xl p-4">
                <div class="flex items-start space-x-3">
                    <i class="ph-bold ph-check-circle text-green-600 text-xl flex-shrink-0 mt-0.5"></i>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-green-900"><?= $successMessage ?></p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Error Message -->
            <?php if ($errorMessage): ?>
            <div class="bg-red-50 border-2 border-red-200 rounded-2xl p-4">
                <div class="flex items-start space-x-3">
                    <i class="ph-bold ph-x-circle text-red-600 text-xl flex-shrink-0 mt-0.5"></i>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-red-900"><?= $errorMessage ?></p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Info Banner -->
            <div class="bg-blue-50 border-2 border-blue-200 rounded-2xl p-4">
                <div class="flex items-start space-x-3">
                    <i class="ph-bold ph-info text-blue-600 text-xl flex-shrink-0 mt-0.5"></i>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-blue-900 mb-1">How Credit Rollover Works</p>
                        <ul class="text-xs text-blue-700 space-y-1">
                            <li>• <strong>Monthly Allocation:</strong> Clients receive their monthly credit allocation</li>
                            <li>• <strong>Unused Credits:</strong> Unused credits roll over to the next month</li>
                            <li>• <strong>Expiration:</strong> Rolled over credits expire after one month (end of following month)</li>
                            <li>• <strong>Overdraft Resolution:</strong> Any overdraft from the previous month is deducted from the new allocation</li>
                            <li>• <strong>Final Balance:</strong> New allocation + rolled over credits - overdraft - expired credits</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Clients List -->
            <div>
                <h3 class="text-lg font-bold text-slate-900 mb-4 tracking-tight">Monthly Clients</h3>
                <div class="space-y-4">
                    <?php foreach ($clientsWithStatus as $client): ?>
                    <div class="glass border border-white shadow-lg rounded-2xl p-6">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center space-x-3 mb-3">
                                    <h4 class="text-xl font-bold text-slate-900"><?= e($client['name']) ?></h4>
                                    <?php if ($client['is_due']): ?>
                                    <span class="px-3 py-1 bg-orange-100 text-orange-700 rounded-full text-xs font-bold uppercase">
                                        Rollover Due
                                    </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
                                    <div>
                                        <p class="text-xs text-slate-500 mb-1">Current Balance</p>
                                        <p class="text-lg font-bold text-slate-900"><?= number_format($client['credit_balance'], 2) ?></p>
                                    </div>
                                    <div>
                                        <p class="text-xs text-slate-500 mb-1">Monthly Allocation</p>
                                        <p class="text-lg font-bold text-slate-900"><?= number_format($client['monthly_credit_allocation'], 2) ?></p>
                                    </div>
                                    <div>
                                        <p class="text-xs text-slate-500 mb-1">Active Rollover</p>
                                        <p class="text-lg font-bold text-green-600"><?= number_format($client['rollover_status']['active_rollover_credits'], 2) ?></p>
                                    </div>
                                    <div>
                                        <p class="text-xs text-slate-500 mb-1">Last Rollover</p>
                                        <p class="text-sm text-slate-900">
                                            <?= $client['last_rollover_date'] ? timeAgo($client['last_rollover_date']) : 'Never' ?>
                                        </p>
                                    </div>
                                </div>
                                
                                <?php if ($client['rollover_status']['active_rollover_credits'] > 0): ?>
                                <div class="bg-amber-50 border border-amber-200 rounded-xl p-3">
                                    <p class="text-xs font-semibold text-amber-900 mb-1">
                                        <i class="ph-bold ph-clock"></i> Rollover Credits Expiring
                                    </p>
                                    <p class="text-xs text-amber-700">
                                        <?= number_format($client['rollover_status']['active_rollover_credits'], 2) ?> credits will expire 
                                        <?php if ($client['rollover_status']['rollover_expiration_date']): ?>
                                        on <?= formatDate($client['rollover_status']['rollover_expiration_date']) ?>
                                        (<?= round($client['rollover_status']['days_until_expiration']) ?> days)
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="ml-6">
                                <button 
                                    onclick="processRollover(<?= $client['id'] ?>, '<?= e($client['name']) ?>', <?= $client['monthly_credit_allocation'] ?>)"
                                    class="px-6 py-3 bg-blue-600 text-white rounded-xl font-semibold hover:bg-blue-700 flex items-center space-x-2 transition-colors">
                                    <i class="ph-bold ph-arrows-clockwise"></i>
                                    <span>Process Rollover</span>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($clientsWithStatus)): ?>
                    <div class="glass border border-white shadow-lg rounded-2xl p-12 text-center">
                        <i class="ph-bold ph-users text-slate-300 text-6xl mb-4"></i>
                        <h3 class="text-xl font-bold text-slate-900 mb-2">No Monthly Clients</h3>
                        <p class="text-slate-500">No clients are configured for monthly credit allocation.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
        </div>
    </main>
</div>

<!-- Process Rollover Modal -->
<div x-data="rolloverModal()" 
     x-show="open"
     @open-rollover-modal.window="openModal($event.detail)"
     x-cloak
     class="fixed inset-0 z-50">
    
    <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" @click="open = false"></div>
    
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="relative bg-white rounded-3xl shadow-2xl max-w-lg w-full p-8">
            <button @click="open = false" class="absolute top-4 right-4 p-2 hover:bg-slate-100 rounded-full">
                <i class="ph-bold ph-x text-slate-400"></i>
            </button>
            
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-gradient-to-br from-blue-100 to-blue-200 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <i class="ph-bold ph-arrows-clockwise text-blue-600 text-3xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-slate-900 mb-2">Process Monthly Rollover</h3>
                <p class="text-slate-500 text-sm" x-text="clientName"></p>
            </div>
            
            <form method="POST" action="<?= BASE_PATH ?>api/process-rollover" class="space-y-5">
                <input type="hidden" name="client_id" x-model="clientId">
                <input type="hidden" name="allocation" x-model="allocation">
                
                <div class="bg-blue-50 border border-blue-200 rounded-xl p-4">
                    <p class="text-xs font-semibold text-blue-900 mb-2">This will:</p>
                    <ul class="text-xs text-blue-700 space-y-1">
                        <li>• Expire old rollover credits (from 2 months ago)</li>
                        <li>• Deduct any overdraft from new allocation</li>
                        <li>• Add new monthly credit allocation</li>
                        <li>• Roll over unused credits to next month</li>
                        <li>• Send notification to client</li>
                    </ul>
                </div>
                
                <div class="flex items-center justify-end space-x-3 pt-4">
                    <button 
                        type="button"
                        @click="open = false"
                        class="px-6 py-3 bg-slate-100 text-slate-700 rounded-xl font-semibold hover:bg-slate-200 transition-colors">
                        Cancel
                    </button>
                    <button 
                        type="submit"
                        class="px-6 py-3 bg-blue-600 text-white rounded-xl font-semibold hover:bg-blue-700 flex items-center space-x-2 transition-colors">
                        <i class="ph-bold ph-arrows-clockwise"></i>
                        <span>Process Rollover</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function rolloverModal() {
    return {
        open: false,
        clientId: 0,
        clientName: '',
        allocation: 0,
        
        openModal(data) {
            this.clientId = data.clientId;
            this.clientName = data.clientName;
            this.allocation = data.allocation;
            this.open = true;
        }
    }
}

function processRollover(clientId, clientName, allocation) {
    window.dispatchEvent(new CustomEvent('open-rollover-modal', {
        detail: { clientId, clientName, allocation }
    }));
}

function processAllRollovers() {
    if (confirm('Process monthly rollover for ALL monthly clients?\n\nThis will:\n• Expire old rollover credits\n• Resolve overdrafts\n• Add new allocations\n• Roll over unused credits\n\nContinue?')) {
        window.location.href = '<?= BASE_PATH ?>api/process-all-rollovers';
    }
}
</script>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
