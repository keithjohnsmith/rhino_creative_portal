<?php
// Determine current page from REQUEST_URI for better accuracy
$requestUri = $_SERVER['REQUEST_URI'];
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

// Determine which page we're on based on URL
if (strpos($requestUri, '/ledger') !== false || strpos($requestUri, '/confirm-reverse') !== false) {
    $activePage = 'ledger';
} elseif (strpos($requestUri, '/requests') !== false) {
    $activePage = 'requests';
} elseif (strpos($requestUri, '/services') !== false) {
    $activePage = 'services';
} elseif (strpos($requestUri, '/client/') !== false && strpos($requestUri, '/edit') !== false) {
    $activePage = 'client-edit';
} elseif (strpos($requestUri, '/topup-credits') !== false) {
    $activePage = 'topup-credits';
} elseif (strpos($requestUri, '/client') !== false) {
    $activePage = 'dashboard';
} elseif (strpos($requestUri, '/clients/new') !== false) {
    $activePage = 'client-new';
} else {
    $activePage = 'clients';
}

// Get client ID from URL if present
$clientIdParam = isset($_GET['id']) ? (int)$_GET['id'] : null;
// Also check if we're on a client-specific page
if (!$clientIdParam && in_array($currentPage, ['dashboard', 'ledger', 'services', 'client-edit', 'topup-credits', 'confirm-reverse'])) {
    // Try to get client ID from the current context
    if (isset($clientId)) {
        $clientIdParam = $clientId;
    }
}

// Get current client info if we have a client ID
$currentClient = null;
$usagePercent = 0;
if ($clientIdParam) {
    $currentClient = getCurrentClient($clientIdParam);
    
    // Calculate credit usage percentage
    if ($currentClient) {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT COALESCE(SUM(amount), 0) as total_purchased
            FROM transactions
            WHERE client_id = ? AND type = 'credit' AND status = 'completed'
        ");
        $stmt->execute([$clientIdParam]);
        $result = $stmt->fetch();
        $totalPurchased = $result['total_purchased'] ?? 0;
        
        if ($totalPurchased > 0) {
            $usedCredits = $totalPurchased - $currentClient['credit_balance'];
            $usagePercent = ($usedCredits / $totalPurchased) * 100;
        }
    }
}
?>

<!-- Mobile Menu Toggle Button -->
<button id="mobile-menu-toggle" 
        class="lg:hidden fixed top-4 left-4 z-50 p-2 bg-slate-900 text-white rounded-lg shadow-lg hover:bg-slate-800 transition-colors">
    <i class="ph-bold ph-list text-2xl" id="menu-icon-open"></i>
    <i class="ph-bold ph-x text-2xl hidden" id="menu-icon-close"></i>
</button>

<!-- Mobile Overlay -->
<div id="mobile-overlay" class="lg:hidden fixed inset-0 bg-black/50 z-30 hidden"></div>

<!-- Sidebar Navigation -->
<aside id="sidebar" class="fixed left-0 top-0 h-screen w-64 bg-gradient-to-b from-slate-900 to-slate-950 text-white z-40 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out">
    <div class="flex flex-col h-full">
        
        <!-- Logo Section -->
        <div class="p-6 border-b border-slate-800">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center">
                    <i class="ph-bold ph-lightning text-slate-900 text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-xl font-bold tracking-tight">Rhino</h1>
                    <p class="text-xs text-slate-400">Account Manager</p>
                </div>
            </div>
        </div>
        
        <!-- Navigation Menu -->
        <nav class="flex-1 px-4 py-6 space-y-2">
            <a href="<?= BASE_PATH ?>" 
               class="flex items-center space-x-3 px-4 py-3 rounded-xl <?= in_array($activePage, ['clients', 'client-new']) ? 'bg-white/10 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' ?> transition-colors">
                <i class="ph-bold ph-users text-xl"></i>
                <span class="font-medium">All Clients</span>
            </a>
            
            <a href="<?= BASE_PATH ?>requests" 
               class="flex items-center space-x-3 px-4 py-3 rounded-xl <?= $activePage === 'requests' ? 'bg-white/10 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' ?> transition-colors">
                <i class="ph-bold ph-clock-clockwise text-xl"></i>
                <span class="font-medium">Service Requests</span>
                <?php
                // Show pending count badge
                require_once __DIR__ . '/../client-requests.php';
                $pendingCount = count(getPendingServiceRequests(100));
                if ($pendingCount > 0):
                ?>
                <span class="ml-auto px-2 py-0.5 bg-orange-500 text-white rounded-full text-xs font-bold">
                    <?= $pendingCount ?>
                </span>
                <?php endif; ?>
            </a>
            
            <?php if ($clientIdParam): ?>
            <!-- Current Client Info with Usage-Based Glow -->
            <?php
            // Determine border and glow classes based on usage
            $borderClass = 'border-white/10';
            $glowClass = '';
            
            if ($usagePercent >= 90) {
                // Critical: 90%+ usage - Red glow
                $borderClass = 'border-red-500/50';
                $glowClass = 'shadow-lg shadow-red-500/50 ring-1 ring-red-500/30';
            } elseif ($usagePercent >= 80) {
                // Warning: 80-89% usage - Orange glow
                $borderClass = 'border-orange-500/50';
                $glowClass = 'shadow-lg shadow-orange-500/50 ring-1 ring-orange-500/30';
            }
            ?>
            <div class="mx-4 my-3 px-3 py-2 bg-white/5 rounded-lg border <?= $borderClass ?> <?= $glowClass ?> transition-all duration-300">
                <p class="text-xs text-slate-400 uppercase tracking-wider mb-1">Current Client</p>
                <p class="text-sm font-semibold text-white truncate"><?= $currentClient ? e($currentClient['name']) : 'Loading...' ?></p>
                <?php if ($currentClient): ?>
                <p class="text-xs text-slate-400 mt-0.5"><?= number_format($currentClient['credit_balance'], 2) ?> credits</p>
                <?php if ($usagePercent >= 80): ?>
                <p class="text-xs <?= $usagePercent >= 90 ? 'text-red-400' : 'text-orange-400' ?> mt-1 font-semibold">
                    ⚠️ <?= number_format($usagePercent, 0) ?>% used
                </p>
                <?php endif; ?>
                <?php endif; ?>
            </div>
            
            <a href="<?= BASE_PATH ?>client?id=<?= $clientIdParam ?>" 
               class="flex items-center space-x-3 px-4 py-3 rounded-xl <?= in_array($activePage, ['dashboard', 'topup-credits']) ? 'bg-white/10 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' ?> transition-colors">
                <i class="ph-bold ph-house text-xl"></i>
                <span class="font-medium">Client Dashboard</span>
            </a>
            
            <a href="<?= BASE_PATH ?>ledger?id=<?= $clientIdParam ?>" 
               class="flex items-center space-x-3 px-4 py-3 rounded-xl <?= $activePage == 'ledger' ? 'bg-white/10 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' ?> transition-colors">
                <i class="ph-bold ph-list-bullets text-xl"></i>
                <span class="font-medium">Ledger</span>
            </a>
            
            <a href="<?= BASE_PATH ?>services?id=<?= $clientIdParam ?>" 
               class="flex items-center space-x-3 px-4 py-3 rounded-xl <?= $activePage == 'services' ? 'bg-white/10 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' ?> transition-colors">
                <i class="ph-bold ph-sparkle text-xl"></i>
                <span class="font-medium">Services</span>
            </a>
            
            <a href="<?= BASE_PATH ?>client/edit?id=<?= $clientIdParam ?>" 
               class="flex items-center space-x-3 px-4 py-3 rounded-xl <?= $activePage == 'client-edit' ? 'bg-white/10 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' ?> transition-colors">
                <i class="ph-bold ph-pencil-simple text-xl"></i>
                <span class="font-medium">Edit Client</span>
            </a>
            <?php endif; ?>
            
            <div class="pt-4 border-t border-slate-800 mt-4">
                <a href="#" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-slate-400 hover:bg-white/5 hover:text-white">
                    <i class="ph-bold ph-gear text-xl"></i>
                    <span class="font-medium">Settings</span>
                </a>
                
                <a href="#" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-slate-400 hover:bg-white/5 hover:text-white">
                    <i class="ph-bold ph-question text-xl"></i>
                    <span class="font-medium">Support</span>
                </a>
            </div>
        </nav>
        
        <!-- Account Manager Profile Section -->
        <div class="p-4 border-t border-slate-800">
            <div class="flex items-center space-x-3 px-3 py-2">
                <div class="w-10 h-10 bg-gradient-to-br from-slate-700 to-slate-800 rounded-full flex items-center justify-center">
                    <span class="text-sm font-bold">AM</span>
                </div>
                <div class="flex-1">
                    <p class="text-sm font-medium">Account Manager</p>
                    <p class="text-xs text-slate-400">Rhino Creative</p>
                </div>
                <i class="ph-bold ph-caret-right text-slate-400"></i>
            </div>
        </div>
        
    </div>
</aside>

<!-- Mobile Menu Toggle Script -->
<script>
    // Mobile menu toggle functionality
    const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
    const sidebar = document.getElementById('sidebar');
    const mobileOverlay = document.getElementById('mobile-overlay');
    const menuIconOpen = document.getElementById('menu-icon-open');
    const menuIconClose = document.getElementById('menu-icon-close');
    
    function toggleMobileMenu() {
        sidebar.classList.toggle('-translate-x-full');
        mobileOverlay.classList.toggle('hidden');
        menuIconOpen.classList.toggle('hidden');
        menuIconClose.classList.toggle('hidden');
    }
    
    mobileMenuToggle.addEventListener('click', toggleMobileMenu);
    mobileOverlay.addEventListener('click', toggleMobileMenu);
    
    // Close menu when clicking on a link (mobile only)
    if (window.innerWidth < 1024) {
        const sidebarLinks = sidebar.querySelectorAll('a');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', () => {
                if (!sidebar.classList.contains('-translate-x-full')) {
                    toggleMobileMenu();
                }
            });
        });
    }
</script>
