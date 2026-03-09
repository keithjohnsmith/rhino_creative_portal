<?php
// Require authentication
require_once __DIR__ . '/../includes/auth.php';
startSecureSession();
requireLogin();
requireAccountManager();

$pageTitle = 'Edit Service';
$pageSubtitle = 'Update service details and pricing';

// Get service ID from URL
$serviceId = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (!$serviceId) {
    header('Location: ' . BASE_PATH . 'services?id=1');
    exit;
}

// Get service data
$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("SELECT * FROM services WHERE id = ?");
$stmt->execute([$serviceId]);
$service = $stmt->fetch();

if (!$service) {
    header('Location: ' . BASE_PATH . 'services?id=1');
    exit;
}

require_once __DIR__ . '/../includes/layout/header.php';
?>

<div class="flex">
    <?php require_once __DIR__ . '/../includes/layout/sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="flex-1 lg:ml-64">
        <?php require_once __DIR__ . '/../includes/layout/topnav.php'; ?>
        
        <div class="p-4 sm:p-6 lg:p-8 space-y-4 sm:space-y-6">
            
            <!-- Breadcrumb -->
            <div class="flex items-center space-x-2 sm:space-x-3 text-xs sm:text-sm">
                <a href="<?= BASE_PATH ?>services?id=1" class="text-slate-400 hover:text-slate-900">Services</a>
                <i class="ph-bold ph-caret-right text-slate-400"></i>
                <span class="text-slate-900 font-semibold">Edit Service</span>
            </div>

            <!-- Success/Error Messages -->
            <?php if (isset($_GET['success'])): ?>
            <div class="bg-green-50 border-2 border-green-200 rounded-xl p-3 sm:p-4 flex items-center space-x-2 sm:space-x-3">
                <i class="ph-bold ph-check-circle text-green-600 text-2xl"></i>
                <p class="text-green-800 font-medium">Service updated successfully!</p>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
            <div class="bg-red-50 border-2 border-red-200 rounded-xl p-3 sm:p-4 flex items-center space-x-2 sm:space-x-3">
                <i class="ph-bold ph-warning text-red-600 text-2xl"></i>
                <p class="text-red-800 font-medium"><?= htmlspecialchars($_GET['error']) ?></p>
            </div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_PATH ?>api/update-service" class="space-y-4 sm:space-y-6">
                <input type="hidden" name="service_id" value="<?= $serviceId ?>">

                <!-- Service Details Section -->
                <div class="bg-white border border-slate-200 rounded-xl sm:rounded-2xl shadow-sm p-4 sm:p-6 lg:p-8">
                    <h2 class="text-xl sm:text-2xl font-bold text-slate-900 mb-4 sm:mb-6">Service Details</h2>
                    
                    <div class="space-y-4 sm:space-y-6">
                        <!-- Service Name -->
                        <div>
                            <label class="block text-sm font-semibold text-slate-900 mb-2">Service Name *</label>
                            <input type="text" 
                                   name="name" 
                                   value="<?= e($service['name']) ?>"
                                   required 
                                   class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white" 
                                   placeholder="e.g., 1H Shoot">
                        </div>

                        <!-- Category -->
                        <div>
                            <label class="block text-sm font-semibold text-slate-900 mb-2">Category *</label>
                            <select name="category" 
                                    required
                                    class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white">
                                <option value="shoot" <?= $service['category'] === 'shoot' ? 'selected' : '' ?>>Shoot</option>
                                <option value="video" <?= $service['category'] === 'video' ? 'selected' : '' ?>>Video Editing</option>
                                <option value="animation" <?= $service['category'] === 'animation' ? 'selected' : '' ?>>Animation</option>
                                <option value="design" <?= $service['category'] === 'design' ? 'selected' : '' ?>>Design</option>
                                <option value="photo_editing" <?= $service['category'] === 'photo_editing' ? 'selected' : '' ?>>Photo Editing</option>
                                <option value="other" <?= $service['category'] === 'other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>

                        <!-- Description -->
                        <div>
                            <label class="block text-sm font-semibold text-slate-900 mb-2">Description *</label>
                            <textarea name="description" 
                                      required
                                      rows="4"
                                      class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white resize-none"
                                      placeholder="Describe what this service includes..."><?= e($service['description']) ?></textarea>
                        </div>

                        <!-- Credit Cost -->
                        <div>
                            <label class="block text-sm font-semibold text-slate-900 mb-2">Credit Cost *</label>
                            <div class="relative">
                                <input type="number" 
                                       name="cost" 
                                       value="<?= $service['cost'] ?>"
                                       step="0.01"
                                       min="0.01"
                                       required 
                                       class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white" 
                                       placeholder="0.00">
                                <span class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm font-medium">Credits</span>
                            </div>
                            <p class="text-xs text-slate-500 mt-2">Enter the credit cost for this service (e.g., 1.5, 2.5, 4.0)</p>
                        </div>

                        <!-- Active Status -->
                        <div class="flex items-center space-x-3 p-4 bg-slate-50 rounded-xl border border-slate-200">
                            <input type="checkbox" 
                                   name="is_active" 
                                   id="is_active"
                                   value="1"
                                   <?= $service['active'] ? 'checked' : '' ?>
                                   class="w-5 h-5 rounded border-slate-300 text-slate-900 focus:ring-2 focus:ring-slate-400">
                            <label for="is_active" class="flex-1">
                                <p class="text-sm font-semibold text-slate-900">Active Service</p>
                                <p class="text-xs text-slate-600 mt-1">Uncheck to hide this service from the catalog</p>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center justify-between gap-4">
                    <a href="<?= BASE_PATH ?>services?id=1" 
                       class="px-4 sm:px-6 py-2.5 sm:py-3 bg-slate-100 text-slate-900 rounded-xl text-sm sm:text-base font-semibold hover:bg-slate-200 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" 
                            class="px-6 sm:px-8 py-2.5 sm:py-3 bg-gradient-to-r from-slate-900 to-slate-800 text-white rounded-xl text-sm sm:text-base font-semibold hover:shadow-lg hover:-translate-y-0.5 transition-all flex items-center space-x-2">
                        <i class="ph-bold ph-check-circle"></i>
                        <span>Update Service</span>
                    </button>
                </div>
            </form>
            
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
