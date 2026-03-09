<?php
$pageTitle = 'Add New Service';
$pageSubtitle = 'Create a new service in the catalog';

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
                <a href="<?= BASE_PATH ?>services?id=1" class="text-slate-400 hover:text-slate-900">Services</a>
                <i class="ph-bold ph-caret-right text-slate-400"></i>
                <span class="text-slate-900 font-semibold">Add New Service</span>
            </div>

            <!-- Success/Error Messages -->
            <?php if (isset($_GET['success'])): ?>
            <div class="bg-green-50 border-2 border-green-200 rounded-xl p-4 flex items-center space-x-3">
                <i class="ph-bold ph-check-circle text-green-600 text-2xl"></i>
                <p class="text-green-800 font-medium">Service added successfully!</p>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
            <div class="bg-red-50 border-2 border-red-200 rounded-xl p-4 flex items-center space-x-3">
                <i class="ph-bold ph-warning text-red-600 text-2xl"></i>
                <p class="text-red-800 font-medium"><?= htmlspecialchars($_GET['error']) ?></p>
            </div>
            <?php endif; ?>

            <!-- Form -->
            <form method="POST" action="<?= BASE_PATH ?>api/create-service" class="space-y-6">
                
                <!-- Service Details -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8">
                    <h2 class="text-2xl font-bold text-slate-900 mb-6">Service Details</h2>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-900 mb-2">Service Name *</label>
                            <input type="text" 
                                   name="name" 
                                   required 
                                   class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white"
                                   placeholder="e.g., 1H Shoot, Video Reel, Basic Design">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-900 mb-2">Description</label>
                            <textarea name="description" 
                                      rows="3" 
                                      class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white resize-none"
                                      placeholder="Brief description of the service..."></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-slate-900 mb-2">Credit Cost *</label>
                                <input type="number" 
                                       name="credit_cost" 
                                       step="0.01" 
                                       min="0.01" 
                                       required 
                                       class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white"
                                       placeholder="0.00">
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-900 mb-2">Category *</label>
                                <select name="category" 
                                        required 
                                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white">
                                    <option value="">Select category...</option>
                                    <option value="shoot">Shoot</option>
                                    <option value="video">Video Editing</option>
                                    <option value="animation">Animation</option>
                                    <option value="design">Design</option>
                                    <option value="photo_editing">Photo Editing</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="flex items-center space-x-2">
                                <input type="checkbox" name="active" value="1" checked class="w-4 h-4 text-slate-900 rounded focus:ring-slate-300">
                                <span class="text-sm font-medium text-slate-900">Active (available for recording)</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center justify-between">
                    <a href="<?= BASE_PATH ?>services?id=1" class="px-6 py-3 border-2 border-slate-200 text-slate-700 rounded-xl font-semibold hover:bg-slate-50 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="px-8 py-3 bg-gradient-to-r from-slate-900 to-slate-800 text-white rounded-xl font-semibold hover:shadow-lg transition-all flex items-center space-x-2">
                        <i class="ph-bold ph-plus-circle"></i>
                        <span>Add Service</span>
                    </button>
                </div>
            </form>
            
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
