<?php
/**
 * Client Sidebar Navigation
 * Restricted navigation for client users
 */

// Get current page for active state
$currentPage = $_SERVER['REQUEST_URI'];
$activePage = 'dashboard';

if (strpos($currentPage, '/client/services') !== false) {
    $activePage = 'services';
} elseif (strpos($currentPage, '/client/ledger') !== false) {
    $activePage = 'ledger';
} elseif (strpos($currentPage, '/client/requests') !== false) {
    $activePage = 'requests';
}

// Get current user and client info
$user = getCurrentUser();
$clientId = $user['client_id'];
$client = getCurrentClient($clientId);
?>

<!-- Mobile Menu Toggle Button -->
<button id="mobile-menu-toggle-client" 
        class="lg:hidden fixed top-4 left-4 z-50 p-2 bg-slate-900 text-white rounded-lg shadow-lg hover:bg-slate-800 transition-colors">
    <i class="ph-bold ph-list text-2xl" id="menu-icon-open-client"></i>
    <i class="ph-bold ph-x text-2xl hidden" id="menu-icon-close-client"></i>
</button>

<!-- Mobile Overlay -->
<div id="mobile-overlay-client" class="lg:hidden fixed inset-0 bg-black/50 z-30 hidden"></div>

<!-- Sidebar Navigation -->
<aside id="sidebar-client" class="fixed left-0 top-0 h-screen w-64 bg-gradient-to-b from-slate-900 to-slate-950 text-white z-40 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out">
    <div class="flex flex-col h-full">
        
        <!-- Logo Section -->
        <div class="p-6 border-b border-slate-800">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center">
                    <i class="ph-bold ph-lightning text-slate-900 text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-xl font-bold tracking-tight">Rhino</h1>
                    <p class="text-xs text-slate-400">Client Portal</p>
                </div>
            </div>
        </div>
        
        <!-- Client Info Box -->
        <?php if ($client): ?>
        <?php
        // Determine border and glow classes based on usage
        $borderClass = 'border-white/10';
        $glowClass = '';
        
        // Calculate usage if we have the data
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT COALESCE(SUM(amount), 0) as total_purchased
            FROM transactions
            WHERE client_id = ? AND type = 'credit' AND status = 'completed'
        ");
        $stmt->execute([$clientId]);
        $result = $stmt->fetch();
        $totalPurchased = $result['total_purchased'] ?? 0;
        
        // For monthly clients, use monthly allocation; for once-off, use total purchased
        if ($client['is_monthly_client']) {
            $totalAllocated = (float)$client['monthly_credit_allocation'];
        } else {
            $totalAllocated = $totalPurchased;
        }
        
        $usagePercent = 0;
        if ($totalAllocated > 0) {
            $usedCredits = $totalAllocated - $client['credit_balance'];
            $usagePercent = min(100, ($usedCredits / $totalAllocated) * 100);
        }
        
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
            <p class="text-xs text-slate-400 uppercase tracking-wider mb-1">Your Account</p>
            <p class="text-sm font-semibold text-white truncate"><?= e($client['name']) ?></p>
            <p class="text-xs text-slate-400 mt-0.5"><?= number_format($client['credit_balance'], 2) ?> credits</p>
            <?php if ($usagePercent >= 80): ?>
            <p class="text-xs <?= $usagePercent >= 90 ? 'text-red-400' : 'text-orange-400' ?> mt-1 font-semibold">
                ⚠️ <?= number_format($usagePercent, 0) ?>% used
            </p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Navigation Menu -->
        <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
            
            <a href="<?= BASE_PATH ?>client/dashboard" 
               class="flex items-center space-x-3 px-4 py-3 rounded-xl <?= $activePage === 'dashboard' ? 'bg-white/10 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' ?> transition-colors">
                <i class="ph-bold ph-house text-xl"></i>
                <span class="font-medium">Dashboard</span>
            </a>
            
            <a href="<?= BASE_PATH ?>client/services" 
               class="flex items-center space-x-3 px-4 py-3 rounded-xl <?= $activePage === 'services' ? 'bg-white/10 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' ?> transition-colors">
                <i class="ph-bold ph-sparkle text-xl"></i>
                <span class="font-medium">Request Services</span>
            </a>
            
            <a href="<?= BASE_PATH ?>client/requests" 
               class="flex items-center space-x-3 px-4 py-3 rounded-xl <?= $activePage === 'requests' ? 'bg-white/10 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' ?> transition-colors">
                <i class="ph-bold ph-clock-clockwise text-xl"></i>
                <span class="font-medium">My Requests</span>
            </a>
            
            <a href="<?= BASE_PATH ?>client/ledger" 
               class="flex items-center space-x-3 px-4 py-3 rounded-xl <?= $activePage === 'ledger' ? 'bg-white/10 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' ?> transition-colors">
                <i class="ph-bold ph-receipt text-xl"></i>
                <span class="font-medium">Transaction Ledger</span>
            </a>
            
            <!-- Contact Support Button -->
            <button onclick="openSupportModal()" 
                    class="w-full flex items-center space-x-3 px-4 py-3 rounded-xl text-slate-400 hover:bg-white/5 hover:text-white transition-colors">
                <i class="ph-bold ph-headset text-xl"></i>
                <span class="font-medium">Contact Support</span>
            </button>
            
        </nav>
        
        <!-- Footer -->
        <div class="p-4 border-t border-slate-800">
            <div class="text-xs text-slate-500 text-center">
                <p>Rhino Creative Portal</p>
                <p class="mt-1">Client Access</p>
            </div>
        </div>
        
    </div>
</aside>

<!-- Mobile Menu Toggle Script -->
<script>
    // Mobile menu toggle functionality for client sidebar
    const mobileMenuToggleClient = document.getElementById('mobile-menu-toggle-client');
    const sidebarClient = document.getElementById('sidebar-client');
    const mobileOverlayClient = document.getElementById('mobile-overlay-client');
    const menuIconOpenClient = document.getElementById('menu-icon-open-client');
    const menuIconCloseClient = document.getElementById('menu-icon-close-client');
    
    function toggleMobileMenuClient() {
        sidebarClient.classList.toggle('-translate-x-full');
        mobileOverlayClient.classList.toggle('hidden');
        menuIconOpenClient.classList.toggle('hidden');
        menuIconCloseClient.classList.toggle('hidden');
    }
    
    if (mobileMenuToggleClient) {
        mobileMenuToggleClient.addEventListener('click', toggleMobileMenuClient);
    }
    if (mobileOverlayClient) {
        mobileOverlayClient.addEventListener('click', toggleMobileMenuClient);
    }
    
    // Close menu when clicking on a link (mobile only)
    if (window.innerWidth < 1024 && sidebarClient) {
        const sidebarLinksClient = sidebarClient.querySelectorAll('a');
        sidebarLinksClient.forEach(link => {
            link.addEventListener('click', () => {
                if (!sidebarClient.classList.contains('-translate-x-full')) {
                    toggleMobileMenuClient();
                }
            });
        });
    }
    
    // Contact Support Modal Functions
    function openSupportModal() {
        document.getElementById('supportModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }
    
    function closeSupportModal() {
        document.getElementById('supportModal').classList.add('hidden');
        document.body.style.overflow = 'auto';
        document.getElementById('supportForm').reset();
    }
    
    // Handle support form submission
    async function handleSupportFormSubmit(e) {
        e.preventDefault();
        
        const form = document.getElementById('supportForm');
        const submitBtn = document.getElementById('supportSubmitBtn');
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="ph-bold ph-circle-notch animate-spin"></i> Sending...';
        
        const formData = new FormData(form);
        
        try {
            const response = await fetch('<?= BASE_PATH ?>api/contact-support.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                // Show success message
                document.getElementById('supportFormContent').classList.add('hidden');
                document.getElementById('supportSuccessMessage').classList.remove('hidden');
                
                // Close modal after 3 seconds
                setTimeout(() => {
                    closeSupportModal();
                    document.getElementById('supportFormContent').classList.remove('hidden');
                    document.getElementById('supportSuccessMessage').classList.add('hidden');
                }, 3000);
            } else {
                alert('Error: ' + (result.message || 'Failed to send message'));
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        } catch (error) {
            console.error('Support form error:', error);
            alert('Error sending message. Please try again.');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
        
        return false; // Prevent default form submission
    }
</script>

<!-- Contact Support Modal -->
<div id="supportModal" class="hidden fixed inset-0 z-50 overflow-y-auto">
    <!-- Backdrop -->
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" onclick="closeSupportModal()"></div>
    
    <!-- Modal Content -->
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="relative bg-white rounded-2xl shadow-2xl max-w-lg w-full p-8 transform transition-all">
            
            <!-- Close Button -->
            <button onclick="closeSupportModal()" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 transition-colors">
                <i class="ph-bold ph-x text-2xl"></i>
            </button>
            
            <!-- Form Content -->
            <div id="supportFormContent">
                <!-- Header -->
                <div class="mb-6">
                    <div class="w-14 h-14 bg-gradient-to-br from-slate-900 to-slate-800 rounded-xl flex items-center justify-center mb-4">
                        <i class="ph-bold ph-headset text-white text-2xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-slate-900">Contact Support</h2>
                    <p class="text-sm text-slate-500 mt-1">We're here to help! Send us a message and we'll get back to you soon.</p>
                </div>
                
                <!-- Form -->
                <form id="supportForm" class="space-y-4" onsubmit="return handleSupportFormSubmit(event);">
                    
                    <!-- Name -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Your Name *</label>
                        <input type="text" 
                               name="name" 
                               required 
                               class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition-all"
                               placeholder="John Doe">
                    </div>
                    
                    <!-- Company -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Company *</label>
                        <input type="text" 
                               name="company" 
                               required 
                               value="<?= e($client['name']) ?>"
                               class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition-all"
                               placeholder="Company Name">
                    </div>
                    
                    <!-- Email -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Email Address *</label>
                        <input type="email" 
                               name="email" 
                               required 
                               value="<?= e($client['email']) ?>"
                               class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition-all"
                               placeholder="john@company.com">
                    </div>
                    
                    <!-- Message -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Message *</label>
                        <textarea name="message" 
                                  required 
                                  rows="5" 
                                  class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition-all resize-none"
                                  placeholder="How can we help you?"></textarea>
                    </div>
                    
                    <!-- Submit Button -->
                    <div class="flex items-center space-x-3 pt-2">
                        <button type="submit" 
                                id="supportSubmitBtn"
                                class="flex-1 px-6 py-3 bg-gradient-to-r from-slate-900 to-slate-800 text-white rounded-xl font-semibold hover:shadow-lg hover:-translate-y-0.5 transition-all flex items-center justify-center space-x-2">
                            <i class="ph-bold ph-paper-plane-tilt"></i>
                            <span>Send Message</span>
                        </button>
                        <button type="button" 
                                onclick="closeSupportModal()"
                                class="px-6 py-3 border-2 border-slate-200 text-slate-700 rounded-xl font-semibold hover:bg-slate-50 transition-colors">
                            Cancel
                        </button>
                    </div>
                    
                </form>
            </div>
            
            <!-- Success Message -->
            <div id="supportSuccessMessage" class="hidden text-center py-8">
                <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="ph-bold ph-check-circle text-green-600 text-3xl"></i>
                </div>
                <h3 class="text-xl font-bold text-slate-900 mb-2">Message Sent!</h3>
                <p class="text-slate-600">We've received your message and will get back to you shortly.</p>
            </div>
            
        </div>
    </div>
</div>
