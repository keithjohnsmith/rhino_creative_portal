<?php
$pageTitle = '404 - Not Found';
$pageSubtitle = 'The page you are looking for does not exist';

require_once __DIR__ . '/../includes/layout/header.php';
?>

<div class="flex">
    <?php require_once __DIR__ . '/../includes/layout/sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="flex-1 ml-64">
        <?php require_once __DIR__ . '/../includes/layout/topnav.php'; ?>
        
        <div class="p-8 flex items-center justify-center min-h-[80vh]">
            <div class="text-center">
                <div class="w-32 h-32 bg-gradient-to-br from-slate-100 to-slate-200 rounded-3xl flex items-center justify-center mx-auto mb-6">
                    <i class="ph-bold ph-warning text-slate-900 text-6xl"></i>
                </div>
                <h1 class="text-6xl font-light text-slate-900 mb-4">404</h1>
                <p class="text-xl text-slate-500 mb-8">Page not found</p>
                <a href="/rhino_creative_portal/" class="inline-flex items-center space-x-2 px-6 py-3 bg-gradient-to-r from-slate-900 to-slate-800 text-white rounded-full font-semibold hover:-translate-y-1 hover:shadow-lg">
                    <i class="ph-bold ph-house"></i>
                    <span>Back to Dashboard</span>
                </a>
            </div>
        </div>
        
        <?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
    </main>
</div>
