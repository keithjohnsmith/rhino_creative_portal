<?php
$pageTitle = 'Edit Client';
$pageSubtitle = 'Manage client details and settings';

// Get client ID from URL
$clientId = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (!$clientId) {
    header('Location: /rhino_creative_portal/');
    exit;
}

// Get client data
$client = getCurrentClient($clientId);

if (!$client) {
    header('Location: /rhino_creative_portal/');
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
            <div class="flex items-center space-x-2 sm:space-x-3 text-xs sm:text-sm overflow-x-auto">
                <a href="<?= BASE_PATH ?>" class="text-slate-400 hover:text-slate-900">All Clients</a>
                <i class="ph-bold ph-caret-right text-slate-400"></i>
                <a href="<?= BASE_PATH ?>client?id=<?= $clientId ?>" class="text-slate-400 hover:text-slate-900"><?= e($client['name']) ?></a>
                <i class="ph-bold ph-caret-right text-slate-400"></i>
                <span class="text-slate-900 font-semibold">Edit Client</span>
            </div>

            <!-- Success/Error Messages -->
            <?php if (isset($_GET['success'])): ?>
            <div class="bg-green-50 border-2 border-green-200 rounded-xl p-3 sm:p-4 flex items-center space-x-2 sm:space-x-3">
                <i class="ph-bold ph-check-circle text-green-600 text-2xl"></i>
                <p class="text-green-800 font-medium">Client updated successfully!</p>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
            <div class="bg-red-50 border-2 border-red-200 rounded-xl p-3 sm:p-4 flex items-center space-x-2 sm:space-x-3">
                <i class="ph-bold ph-warning text-red-600 text-2xl"></i>
                <p class="text-red-800 font-medium"><?= htmlspecialchars($_GET['error']) ?></p>
            </div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_PATH ?>api/update-client" enctype="multipart/form-data" class="space-y-4 sm:space-y-6">
                <input type="hidden" name="client_id" value="<?= $clientId ?>">

                <!-- Profile Section -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8">
                    <h2 class="text-2xl font-bold text-slate-900 mb-6">Profile Information</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                        <!-- Profile Picture -->
                        <div class="md:col-span-1">
                            <label class="block text-sm font-semibold text-slate-900 mb-3">Profile Picture</label>
                            <div class="flex flex-col items-center space-y-4">
                                <!-- Preview Container -->
                                <div id="profile-preview-container" class="w-32 h-32 bg-gradient-to-br from-slate-100 to-slate-200 rounded-full flex items-center justify-center overflow-hidden relative group">
                                    <?php if ($client['profile_picture']): ?>
                                        <img id="profile-preview" src="<?= BASE_PATH ?>uploads/<?= e($client['profile_picture']) ?>" alt="Profile" class="w-full h-full object-cover">
                                        <span id="profile-placeholder" class="text-4xl font-bold text-slate-600 hidden"><?= strtoupper(substr($client['name'], 0, 2)) ?></span>
                                    <?php else: ?>
                                        <img id="profile-preview" src="" alt="Preview" class="w-full h-full object-cover hidden">
                                        <span id="profile-placeholder" class="text-4xl font-bold text-slate-600"><?= strtoupper(substr($client['name'], 0, 2)) ?></span>
                                    <?php endif; ?>
                                    <!-- Remove button (shows on hover) -->
                                    <button type="button" id="remove-picture" class="<?= $client['profile_picture'] ? '' : 'hidden' ?> absolute inset-0 bg-black bg-opacity-50 text-white items-center justify-center group-hover:flex" onclick="removeProfilePicture()">
                                        <i class="ph-bold ph-x text-2xl"></i>
                                    </button>
                                </div>
                                
                                <!-- File Input -->
                                <input type="file" 
                                       name="profile_picture" 
                                       id="profile_picture_input"
                                       accept="image/jpeg,image/png,image/gif" 
                                       onchange="previewProfilePicture(this)"
                                       class="text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-slate-900 file:text-white hover:file:bg-slate-800 cursor-pointer">
                                
                                <p class="text-xs text-slate-400">JPG, PNG or GIF (Max 2MB)</p>
                                <?php if ($client['profile_picture']): ?>
                                    <p class="text-xs text-green-600"><i class="ph-bold ph-check-circle"></i> Current image will be replaced if you upload a new one</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Basic Info -->
                        <div class="md:col-span-2 space-y-4">
                            <div>
                                <label class="block text-sm font-semibold text-slate-900 mb-2">Client Name *</label>
                                <input type="text" name="name" value="<?= e($client['name']) ?>" required class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white">
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-900 mb-2">Company Name</label>
                                <input type="text" name="company" value="<?= e($client['company'] ?? '') ?>" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white">
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold text-slate-900 mb-2">Email or Username *</label>
                                    <input type="text" name="email" value="<?= e($client['email']) ?>" required class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white">
                                    <p class="text-xs text-slate-500 mt-1">Enter an email address or username for this client</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-slate-900 mb-2">Phone</label>
                                    <input type="tel" name="phone" value="<?= e($client['phone'] ?? '') ?>" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white">
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-900 mb-2">Start Date</label>
                                <input type="date" 
                                       name="start_date" 
                                       value="<?= isset($client['created_at']) ? date('Y-m-d', strtotime($client['created_at'])) : '' ?>" 
                                       class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white">
                                <p class="text-xs text-slate-500 mt-1">The date this client started using your services</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Credit Management -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8">
                    <h2 class="text-2xl font-bold text-slate-900 mb-6">Credit Management</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="bg-gradient-to-br from-slate-50 to-slate-100 rounded-xl p-6">
                            <label class="block text-sm font-semibold text-slate-600 mb-2">Current Balance</label>
                            <p class="text-3xl font-bold text-slate-900"><?= number_format($client['credit_balance'], 2) ?></p>
                            <p class="text-xs text-slate-500 mt-1">Credits available</p>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-900 mb-2">Status</label>
                            <select name="status" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white">
                                <option value="active" <?= ($client['status'] ?? 'active') == 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= ($client['status'] ?? '') == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                <option value="suspended" <?= ($client['status'] ?? '') == 'suspended' ? 'selected' : '' ?>>Suspended</option>
                            </select>
                            <p class="text-xs text-slate-500 mt-1">Client account status</p>
                        </div>
                    </div>
                </div>

                <!-- Monthly Client Configuration -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8">
                    <h2 class="text-2xl font-bold text-slate-900 mb-6">Monthly Client Configuration</h2>
                    
                    <div class="space-y-6">
                        <!-- Monthly Client Toggle -->
                        <div class="flex items-start space-x-4">
                            <input type="checkbox" name="is_monthly_client" id="is_monthly_client" value="1" <?= ($client['is_monthly_client'] ?? 0) ? 'checked' : '' ?> class="mt-1 w-5 h-5 text-slate-900 border-slate-300 rounded focus:ring-slate-500" onchange="toggleMonthlyFields(this.checked)">
                            <div class="flex-1">
                                <label for="is_monthly_client" class="block text-sm font-semibold text-slate-900 cursor-pointer">Enable Monthly Credit Allocation</label>
                                <p class="text-xs text-slate-500 mt-1">Client receives automatic monthly credit allocation with rollover</p>
                            </div>
                        </div>

                        <!-- Monthly Fields -->
                        <div id="monthly-fields" class="grid grid-cols-1 md:grid-cols-2 gap-6" style="display: <?= ($client['is_monthly_client'] ?? 0) ? 'grid' : 'none' ?>;">
                            <div>
                                <label class="block text-sm font-semibold text-slate-900 mb-2">Monthly Credit Allocation</label>
                                <input type="number" name="monthly_credit_allocation" value="<?= $client['monthly_credit_allocation'] ?? 0 ?>" step="0.01" min="0" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white">
                                <p class="text-xs text-slate-500 mt-1">Credits allocated each month (with 30-day rollover)</p>
                            </div>
                            <?php
                            // Get client-specific rollover schedule
                            require_once __DIR__ . '/../includes/client-rollover-schedule.php';
                            $rolloverSchedule = getClientRolloverSchedule($clientId);
                            ?>
                            <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl p-6">
                                <label class="block text-sm font-semibold text-blue-600 mb-2">Last Rollover</label>
                                <p class="text-lg font-bold text-blue-900"><?= $rolloverSchedule['last_rollover'] ?></p>
                                <p class="text-xs text-blue-600 mt-1">
                                    Next: <?= $rolloverSchedule['next_rollover'] ?>
                                    <?php if ($rolloverSchedule['is_due']): ?>
                                        <span class="text-orange-600 font-bold ml-1">(DUE NOW)</span>
                                    <?php elseif ($rolloverSchedule['days_until'] !== null && $rolloverSchedule['days_until'] >= 0): ?>
                                        <span class="ml-1">(in <?= $rolloverSchedule['days_until'] ?> days)</span>
                                    <?php endif; ?>
                                </p>
                                <?php if ($rolloverSchedule['is_monthly']): ?>
                                    <p class="text-xs text-blue-500 mt-2">📅 Based on start date: <?= $rolloverSchedule['start_date'] ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Overdraft Configuration -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8">
                    <h2 class="text-2xl font-bold text-slate-900 mb-6">Overdraft Configuration</h2>
                    
                    <div class="space-y-6">
                        <!-- Overdraft Toggle -->
                        <div class="flex items-start space-x-4">
                            <input type="checkbox" name="allow_overdraft" id="allow_overdraft" value="1" <?= ($client['allow_overdraft'] ?? 0) ? 'checked' : '' ?> class="mt-1 w-5 h-5 text-slate-900 border-slate-300 rounded focus:ring-slate-500" onchange="toggleOverdraftFields(this.checked)">
                            <div class="flex-1">
                                <label for="allow_overdraft" class="block text-sm font-semibold text-slate-900 cursor-pointer">Allow Overdraft</label>
                                <p class="text-xs text-slate-500 mt-1">Client can use credits beyond their balance up to a limit</p>
                            </div>
                        </div>

                        <!-- Overdraft Fields -->
                        <div id="overdraft-fields" class="grid grid-cols-1 md:grid-cols-2 gap-6" style="display: <?= ($client['allow_overdraft'] ?? 0) ? 'grid' : 'none' ?>;">
                            <div>
                                <label class="block text-sm font-semibold text-slate-900 mb-2">Overdraft Limit</label>
                                <input type="number" name="overdraft_limit" value="<?= $client['overdraft_limit'] ?? 0 ?>" step="0.01" min="0" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white">
                                <p class="text-xs text-slate-500 mt-1">Maximum negative balance allowed</p>
                            </div>
                            <div class="bg-gradient-to-br from-orange-50 to-orange-100 rounded-xl p-6">
                                <label class="block text-sm font-semibold text-orange-600 mb-2">Available Overdraft</label>
                                <?php 
                                $overdraftLimit = $client['overdraft_limit'] ?? 0;
                                $currentBalance = $client['credit_balance'] ?? 0;
                                $availableOverdraft = $currentBalance < 0 ? $overdraftLimit + $currentBalance : $overdraftLimit;
                                ?>
                                <p class="text-lg font-bold text-orange-900"><?= number_format($availableOverdraft, 2) ?></p>
                                <p class="text-xs text-orange-600 mt-1">Of <?= number_format($overdraftLimit, 2) ?> limit</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notes -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8">
                    <h2 class="text-2xl font-bold text-slate-900 mb-6">Admin Notes</h2>
                    <textarea name="notes" rows="4" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white resize-none" placeholder="Internal notes about this client..."><?= e($client['notes'] ?? '') ?></textarea>
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center justify-between">
                    <a href="<?= BASE_PATH ?>client?id=<?= $clientId ?>" class="px-6 py-3 border-2 border-slate-200 text-slate-700 rounded-xl font-semibold hover:bg-slate-50 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="px-8 py-3 bg-gradient-to-r from-slate-900 to-slate-800 text-white rounded-xl font-semibold hover:shadow-lg transition-all flex items-center space-x-2">
                        <i class="ph-bold ph-check-circle"></i>
                        <span>Save Changes</span>
                    </button>
                </div>
            </form>
            
        </div>
    </main>
</div>

<script>
// Toggle monthly client fields
function toggleMonthlyFields(enabled) {
    const monthlyFields = document.getElementById('monthly-fields');
    if (enabled) {
        monthlyFields.style.display = 'grid';
    } else {
        monthlyFields.style.display = 'none';
    }
}

// Toggle overdraft fields
function toggleOverdraftFields(enabled) {
    const overdraftFields = document.getElementById('overdraft-fields');
    if (enabled) {
        overdraftFields.style.display = 'grid';
    } else {
        overdraftFields.style.display = 'none';
    }
}

// Profile picture preview
function previewProfilePicture(input) {
    const preview = document.getElementById('profile-preview');
    const placeholder = document.getElementById('profile-placeholder');
    const removeBtn = document.getElementById('remove-picture');
    
    if (input.files && input.files[0]) {
        const file = input.files[0];
        
        // Validate file size (2MB)
        if (file.size > 2 * 1024 * 1024) {
            alert('File size must be less than 2MB');
            input.value = '';
            return;
        }
        
        // Validate file type
        const validTypes = ['image/jpeg', 'image/png', 'image/gif'];
        if (!validTypes.includes(file.type)) {
            alert('Only JPG, PNG, and GIF files are allowed');
            input.value = '';
            return;
        }
        
        // Show preview
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
            placeholder.classList.add('hidden');
            removeBtn.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    }
}

function removeProfilePicture() {
    const input = document.getElementById('profile_picture_input');
    const preview = document.getElementById('profile-preview');
    const placeholder = document.getElementById('profile-placeholder');
    const removeBtn = document.getElementById('remove-picture');
    
    // Clear input
    input.value = '';
    
    // Hide preview, show placeholder
    preview.classList.add('hidden');
    preview.src = '';
    placeholder.classList.remove('hidden');
    removeBtn.classList.add('hidden');
}

// Warn before leaving with unsaved changes
let formChanged = false;
const form = document.querySelector('form');
const inputs = form.querySelectorAll('input, select, textarea');

inputs.forEach(input => {
    input.addEventListener('change', () => {
        formChanged = true;
    });
});

window.addEventListener('beforeunload', (e) => {
    if (formChanged) {
        e.preventDefault();
        e.returnValue = '';
    }
});

form.addEventListener('submit', () => {
    formChanged = false;
});
</script>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
