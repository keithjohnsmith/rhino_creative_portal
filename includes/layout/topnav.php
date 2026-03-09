<?php
// Get unread notification count if user is logged in
$unreadCount = 0;
if (function_exists('isLoggedIn') && isLoggedIn() && function_exists('getUnreadNotificationCount')) {
    $unreadCount = getUnreadNotificationCount(getCurrentUserId());
}
?>
<!-- Top Navigation Bar -->
<nav class="sticky top-0 z-30 backdrop-blur-md bg-white/70 border-b border-slate-200/50">
    <div class="px-4 sm:px-6 lg:px-8 py-4">
        <div class="flex items-center justify-between">
            
            <!-- Page Title -->
            <div class="ml-12 lg:ml-0">
                <h2 class="text-lg sm:text-xl lg:text-2xl font-bold text-slate-900 tracking-tight"><?= $pageTitle ?? 'Dashboard' ?></h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5 hidden sm:block"><?= $pageSubtitle ?? 'Welcome back' ?></p>
            </div>
            
            <!-- Right Actions -->
            <div class="flex items-center space-x-2 sm:space-x-4">
                
                <!-- Search -->
                <div class="relative hidden md:block">
                    <input type="text" 
                           placeholder="Search..." 
                           class="w-64 px-4 py-2 pl-10 bg-slate-100 border border-slate-200 rounded-full text-sm focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white">
                    <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                </div>
                
                <!-- Notifications -->
                <a href="<?= BASE_PATH ?>notifications" class="relative p-2 hover:bg-slate-100 rounded-full transition-colors">
                    <i class="ph-bold ph-bell text-slate-600 text-xl"></i>
                    <?php if ($unreadCount > 0): ?>
                    <span class="absolute top-0 right-0 w-5 h-5 bg-red-500 text-white text-xs font-bold rounded-full flex items-center justify-center">
                        <?= $unreadCount > 9 ? '9+' : $unreadCount ?>
                    </span>
                    <?php endif; ?>
                </a>
                
                <!-- User Menu -->
                <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" 
                            class="flex items-center space-x-1 sm:space-x-2 px-2 sm:px-3 py-2 hover:bg-slate-100 rounded-full">
                        <div class="w-8 h-8 bg-gradient-to-br from-slate-700 to-slate-900 rounded-full flex items-center justify-center">
                            <span class="text-xs font-bold text-white">SS</span>
                        </div>
                        <i class="ph-bold ph-caret-down text-slate-400 text-sm hidden sm:block"></i>
                    </button>
                    
                    <!-- Dropdown Menu -->
                    <div x-show="open" 
                         @click.away="open = false"
                         x-transition
                         class="absolute right-0 mt-2 w-48 bg-white rounded-2xl shadow-xl border border-slate-200 py-2">
                        <a href="#" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Profile</a>
                        <a href="#" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Settings</a>
                        <div class="border-t border-slate-200 my-2"></div>
                        <a href="<?= BASE_PATH ?>logout" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50">Logout</a>
                    </div>
                </div>
                
            </div>
            
        </div>
    </div>
</nav>
