<?php
$pageTitle = 'Add New Client';
$pageSubtitle = 'Create a new client account';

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
                <span class="text-slate-900 font-semibold">Add New Client</span>
            </div>

            <!-- Error Messages -->
            <?php if (isset($_GET['error'])): ?>
            <div class="bg-red-50 border-2 border-red-200 rounded-xl p-4 flex items-center space-x-3">
                <i class="ph-bold ph-warning text-red-600 text-2xl"></i>
                <p class="text-red-800 font-medium"><?= htmlspecialchars($_GET['error']) ?></p>
            </div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_PATH ?>api/create-client" enctype="multipart/form-data" class="space-y-6">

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
                                    <i id="profile-placeholder" class="ph-bold ph-user text-slate-400 text-5xl"></i>
                                    <img id="profile-preview" src="" alt="Preview" class="w-full h-full object-cover hidden">
                                    <!-- Remove button (hidden by default) -->
                                    <button type="button" id="remove-picture" class="hidden absolute inset-0 bg-black bg-opacity-50 text-white items-center justify-center group-hover:flex" onclick="removeProfilePicture()">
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
                            </div>
                        </div>

                        <!-- Basic Info -->
                        <div class="lg:col-span-2 space-y-4">
                            <div>
                                <label class="block text-sm font-semibold text-slate-900 mb-2">Client Name *</label>
                                <input type="text" name="name" required class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white" placeholder="John Doe">
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-900 mb-2">Company Name</label>
                                <input type="text" name="company" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white" placeholder="Acme Corporation">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold text-slate-900 mb-2">Email or Username *</label>
                                    <input type="text" name="email" required class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white" placeholder="email@example.com or username">
                                    <p class="text-xs text-slate-500 mt-1">Enter an email address or username for this client</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-slate-900 mb-2">Phone</label>
                                    <input type="tel" name="phone" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white" placeholder="+263 XX XXX XXXX">
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-900 mb-2">Start Date</label>
                                <input type="date" 
                                       name="start_date" 
                                       value="<?= date('Y-m-d') ?>" 
                                       class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white">
                                <p class="text-xs text-slate-500 mt-1">The date this client started using your services (defaults to today)</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Client Start Date -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8">
                    <h2 class="text-2xl font-bold text-slate-900 mb-6">Client Start Date</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-slate-900 mb-2">Start Date *</label>
                            <input type="date" name="start_date" value="<?= date('Y-m-d') ?>" required class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white">
                            <p class="text-xs text-slate-500 mt-1">When the client relationship begins</p>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-900 mb-2">Status</label>
                            <select name="status" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white">
                                <option value="active" selected>Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="suspended">Suspended</option>
                            </select>
                            <p class="text-xs text-slate-500 mt-1">Client account status</p>
                        </div>
                    </div>
                </div>

                <!-- Client Type & Credit Allocation -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8">
                    <h2 class="text-2xl font-bold text-slate-900 mb-6">Client Type & Credit Allocation</h2>
                    
                    <div class="space-y-6">
                        <!-- Monthly Client Toggle -->
                        <div class="flex items-start space-x-4 p-4 bg-slate-50 rounded-xl">
                            <input type="checkbox" name="is_monthly_client" id="is_monthly_client" value="1" class="mt-1 w-5 h-5 text-slate-900 border-slate-300 rounded focus:ring-slate-500" onchange="toggleClientType(this.checked)">
                            <div class="flex-1">
                                <label for="is_monthly_client" class="block text-base font-bold text-slate-900 cursor-pointer">Monthly Client</label>
                                <p class="text-xs text-slate-500 mt-1">Client receives recurring monthly credit allocation with 30-day rollover</p>
                            </div>
                        </div>

                        <!-- Credit Allocation Fields -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Monthly Credit Allocation (Disabled by default) -->
                            <div>
                                <label class="block text-sm font-semibold text-slate-900 mb-2">
                                    <i class="ph-bold ph-calendar-check text-blue-600"></i>
                                    Monthly Credit Allocation
                                </label>
                                <input type="number" 
                                       name="monthly_credit_allocation" 
                                       id="monthly_allocation_input"
                                       value="0" 
                                       step="0.01" 
                                       min="0" 
                                       disabled
                                       class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-300 focus:bg-white disabled:opacity-50 disabled:cursor-not-allowed">
                                <p class="text-xs text-slate-500 mt-1">Credits allocated each month (recurring)</p>
                            </div>

                            <!-- Once-Off Credit Allocation (Enabled by default) -->
                            <div>
                                <label class="block text-sm font-semibold text-slate-900 mb-2">
                                    <i class="ph-bold ph-coins text-green-600"></i>
                                    Once-Off Credit Allocation
                                </label>
                                <input type="number" 
                                       name="once_off_credits" 
                                       id="once_off_input"
                                       value="0" 
                                       step="0.01" 
                                       min="0" 
                                       class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-green-300 focus:bg-white disabled:opacity-50 disabled:cursor-not-allowed">
                                <p class="text-xs text-slate-500 mt-1">One-time credit purchase for specific work</p>
                            </div>
                        </div>

                        <!-- Info Box -->
                        <div class="bg-blue-50 border border-blue-200 rounded-xl p-4">
                            <div class="flex items-start space-x-3">
                                <i class="ph-bold ph-info text-blue-600 text-xl mt-0.5"></i>
                                <div class="flex-1">
                                    <p class="text-sm text-blue-900 font-semibold">Client Type Guide:</p>
                                    <ul class="text-xs text-blue-800 mt-2 space-y-1">
                                        <li><strong>Monthly Client:</strong> Receives recurring credits each month with rollover. Best for ongoing retainer relationships.</li>
                                        <li><strong>Once-Off Client:</strong> Receives a one-time credit allocation for specific projects. Credits don't rollover.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Account Setup -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8">
                    <h2 class="text-2xl font-bold text-slate-900 mb-6">Account Setup</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-1 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-slate-900 mb-2">Client Portal Password</label>
                            <input type="text" name="default_password" value="" placeholder="Auto-generated if empty" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white">
                            <p class="text-xs text-slate-500 mt-1">Leave empty to auto-generate a secure password</p>
                        </div>
                    </div>
                </div>

                <!-- Overdraft Configuration -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8">
                    <h2 class="text-2xl font-bold text-slate-900 mb-6">Overdraft Configuration</h2>
                    
                    <div class="space-y-6">
                        <!-- Overdraft Toggle -->
                        <div class="flex items-start space-x-4">
                            <input type="checkbox" name="allow_overdraft" id="allow_overdraft" value="1" class="mt-1 w-5 h-5 text-slate-900 border-slate-300 rounded focus:ring-slate-500" onchange="toggleOverdraftFields(this.checked)">
                            <div class="flex-1">
                                <label for="allow_overdraft" class="block text-sm font-semibold text-slate-900 cursor-pointer">Allow Overdraft</label>
                                <p class="text-xs text-slate-500 mt-1">Client can use credits beyond their balance up to a limit</p>
                            </div>
                        </div>

                        <!-- Overdraft Fields (Hidden by default) -->
                        <div id="overdraft-fields" class="grid grid-cols-1 md:grid-cols-2 gap-6" style="display: none;">
                            <div>
                                <label class="block text-sm font-semibold text-slate-900 mb-2">Overdraft Limit</label>
                                <input type="number" name="overdraft_limit" value="0" step="0.01" min="0" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white">
                                <p class="text-xs text-slate-500 mt-1">Maximum negative balance allowed</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notes -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8">
                    <h2 class="text-2xl font-bold text-slate-900 mb-6">Admin Notes</h2>
                    <textarea name="notes" rows="4" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white resize-none" placeholder="Internal notes about this client..."></textarea>
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center justify-between">
                    <a href="<?= BASE_PATH ?>" class="px-6 py-3 border-2 border-slate-200 text-slate-700 rounded-xl font-semibold hover:bg-slate-50 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="px-8 py-3 bg-gradient-to-r from-green-600 to-green-700 text-white rounded-xl font-semibold hover:shadow-lg transition-all flex items-center space-x-2">
                        <i class="ph-bold ph-plus-circle"></i>
                        <span>Create Client</span>
                    </button>
                </div>
            </form>
            
        </div>
    </main>
</div>

<script>
// Toggle between monthly and once-off client types
function toggleClientType(isMonthly) {
    const monthlyInput = document.getElementById('monthly_allocation_input');
    const onceOffInput = document.getElementById('once_off_input');
    
    if (isMonthly) {
        // Enable monthly, disable once-off
        monthlyInput.disabled = false;
        monthlyInput.classList.remove('bg-slate-100');
        monthlyInput.classList.add('bg-white');
        
        onceOffInput.disabled = true;
        onceOffInput.value = '0';
        onceOffInput.classList.add('bg-slate-100');
        onceOffInput.classList.remove('bg-white');
    } else {
        // Enable once-off, disable monthly
        onceOffInput.disabled = false;
        onceOffInput.classList.remove('bg-slate-100');
        onceOffInput.classList.add('bg-white');
        
        monthlyInput.disabled = true;
        monthlyInput.value = '0';
        monthlyInput.classList.add('bg-slate-100');
        monthlyInput.classList.remove('bg-white');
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
