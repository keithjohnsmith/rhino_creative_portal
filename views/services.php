<?php
// Require authentication
require_once __DIR__ . '/../includes/auth.php';
startSecureSession();
requireLogin();
requireAccountManager();

$pageTitle = 'Services';
$pageSubtitle = 'Explore our creative services catalog';

// Get client ID from URL (for Account Manager view)
$clientId = isset($_GET['id']) ? (int)$_GET['id'] : null;

// If no client ID, redirect to clients list
if (!$clientId) {
    header('Location: ' . BASE_PATH);
    exit;
}

// Get client data
$client = getCurrentClient($clientId);

// Redirect to clients list if client not found
if (!$client) {
    header('Location: ' . BASE_PATH);
    exit;
}

// Get all services
$services = getServices();
$balance = getClientBalance($clientId);

// Get category filter from URL
$filterCategory = isset($_GET['category']) ? $_GET['category'] : 'all';

// Filter services by category if specified
if ($filterCategory !== 'all') {
    $services = array_filter($services, function($service) use ($filterCategory) {
        return $service['category'] === $filterCategory;
    });
}

// Count services by category for badges
$allServices = getServices();
$categoryCounts = [
    'all' => count($allServices),
    'shoot' => count(array_filter($allServices, fn($s) => $s['category'] === 'shoot')),
    'video' => count(array_filter($allServices, fn($s) => $s['category'] === 'video')),
    'animation' => count(array_filter($allServices, fn($s) => $s['category'] === 'animation')),
    'design' => count(array_filter($allServices, fn($s) => $s['category'] === 'design')),
    'photo_editing' => count(array_filter($allServices, fn($s) => $s['category'] === 'photo_editing')),
    'other' => count(array_filter($allServices, fn($s) => $s['category'] === 'other'))
];

// Get overdraft status
require_once __DIR__ . '/../includes/overdraft.php';
$overdraftStatus = getOverdraftStatus($clientId);

require_once __DIR__ . '/../includes/layout/header.php';
?>

<div class="flex">
    <?php require_once __DIR__ . '/../includes/layout/sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="flex-1 lg:ml-64">
        <?php require_once __DIR__ . '/../includes/layout/topnav.php'; ?>
        
        <div class="p-4 sm:p-6 lg:p-8 space-y-4 sm:space-y-6">
            
            <!-- Success Messages -->
            <?php if (isset($_GET['success']) && $_GET['success'] === 'booking'): ?>
            <div class="bg-green-50 border-2 border-green-200 rounded-xl p-3 sm:p-4 flex items-center space-x-2 sm:space-x-3">
                <i class="ph-bold ph-check-circle text-green-600 text-2xl"></i>
                <p class="text-green-800 font-medium">Service recorded successfully!</p>
            </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['success']) && $_GET['success'] === 'custom'): ?>
            <div class="bg-green-50 border-2 border-green-200 rounded-xl p-3 sm:p-4 flex items-center space-x-2 sm:space-x-3">
                <i class="ph-bold ph-check-circle text-green-600 text-2xl"></i>
                <p class="text-green-800 font-medium">Custom service recorded successfully!</p>
            </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['success']) && $_GET['success'] === 'service_updated'): ?>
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
            
            <!-- Balance Banner -->
            <div class="bg-gradient-to-r from-slate-900 to-slate-950 rounded-xl sm:rounded-2xl p-4 sm:p-6 text-white">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 sm:gap-0">
                    <div>
                        <p class="text-slate-400 text-xs sm:text-sm mb-1">Your Current Balance</p>
                        <p class="text-2xl sm:text-3xl lg:text-4xl font-light"><?= $balance ?> <span class="text-base sm:text-lg lg:text-xl text-slate-400">Credits</span></p>
                    </div>
                    <button onclick="openTopUpModal()" class="px-4 sm:px-6 py-2 sm:py-3 bg-white text-slate-900 rounded-full text-sm sm:text-base font-semibold hover:-translate-y-1 hover:shadow-lg transition-all">
                        Top Up
                    </button>
                </div>
            </div>
            
            <!-- Category Filter Tabs -->
            <div class="bg-white border border-slate-200 rounded-2xl p-2 shadow-sm">
                <div class="flex flex-wrap gap-2">
                    <a href="<?= BASE_PATH ?>services?id=<?= $clientId ?>" 
                       class="px-4 py-2 rounded-xl text-sm font-semibold transition-all <?= $filterCategory === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-50 text-slate-600 hover:bg-slate-100' ?>">
                        All Services
                        <span class="ml-2 px-2 py-0.5 rounded-full text-xs <?= $filterCategory === 'all' ? 'bg-white/20' : 'bg-slate-200' ?>">
                            <?= $categoryCounts['all'] ?>
                        </span>
                    </a>
                    <a href="<?= BASE_PATH ?>services?id=<?= $clientId ?>&category=shoot" 
                       class="px-4 py-2 rounded-xl text-sm font-semibold transition-all <?= $filterCategory === 'shoot' ? 'bg-slate-900 text-white' : 'bg-slate-50 text-slate-600 hover:bg-slate-100' ?>">
                        <i class="ph-bold ph-camera"></i>
                        Shoot
                        <span class="ml-2 px-2 py-0.5 rounded-full text-xs <?= $filterCategory === 'shoot' ? 'bg-white/20' : 'bg-slate-200' ?>">
                            <?= $categoryCounts['shoot'] ?>
                        </span>
                    </a>
                    <a href="<?= BASE_PATH ?>services?id=<?= $clientId ?>&category=video" 
                       class="px-4 py-2 rounded-xl text-sm font-semibold transition-all <?= $filterCategory === 'video' ? 'bg-slate-900 text-white' : 'bg-slate-50 text-slate-600 hover:bg-slate-100' ?>">
                        <i class="ph-bold ph-video"></i>
                        Video Editing
                        <span class="ml-2 px-2 py-0.5 rounded-full text-xs <?= $filterCategory === 'video' ? 'bg-white/20' : 'bg-slate-200' ?>">
                            <?= $categoryCounts['video'] ?>
                        </span>
                    </a>
                    <a href="<?= BASE_PATH ?>services?id=<?= $clientId ?>&category=animation" 
                       class="px-4 py-2 rounded-xl text-sm font-semibold transition-all <?= $filterCategory === 'animation' ? 'bg-slate-900 text-white' : 'bg-slate-50 text-slate-600 hover:bg-slate-100' ?>">
                        <i class="ph-bold ph-sparkle"></i>
                        Animation
                        <span class="ml-2 px-2 py-0.5 rounded-full text-xs <?= $filterCategory === 'animation' ? 'bg-white/20' : 'bg-slate-200' ?>">
                            <?= $categoryCounts['animation'] ?>
                        </span>
                    </a>
                    <a href="<?= BASE_PATH ?>services?id=<?= $clientId ?>&category=design" 
                       class="px-4 py-2 rounded-xl text-sm font-semibold transition-all <?= $filterCategory === 'design' ? 'bg-slate-900 text-white' : 'bg-slate-50 text-slate-600 hover:bg-slate-100' ?>">
                        <i class="ph-bold ph-image"></i>
                        Design
                        <span class="ml-2 px-2 py-0.5 rounded-full text-xs <?= $filterCategory === 'design' ? 'bg-white/20' : 'bg-slate-200' ?>">
                            <?= $categoryCounts['design'] ?>
                        </span>
                    </a>
                    <a href="<?= BASE_PATH ?>services?id=<?= $clientId ?>&category=photo_editing" 
                       class="px-4 py-2 rounded-xl text-sm font-semibold transition-all <?= $filterCategory === 'photo_editing' ? 'bg-slate-900 text-white' : 'bg-slate-50 text-slate-600 hover:bg-slate-100' ?>">
                        <i class="ph-bold ph-camera"></i>
                        Photo Editing
                        <span class="ml-2 px-2 py-0.5 rounded-full text-xs <?= $filterCategory === 'photo_editing' ? 'bg-white/20' : 'bg-slate-200' ?>">
                            <?= $categoryCounts['photo_editing'] ?>
                        </span>
                    </a>
                    <a href="<?= BASE_PATH ?>services?id=<?= $clientId ?>&category=other" 
                       class="px-4 py-2 rounded-xl text-sm font-semibold transition-all <?= $filterCategory === 'other' ? 'bg-slate-900 text-white' : 'bg-slate-50 text-slate-600 hover:bg-slate-100' ?>">
                        <i class="ph-bold ph-lightning"></i>
                        Other
                        <span class="ml-2 px-2 py-0.5 rounded-full text-xs <?= $filterCategory === 'other' ? 'bg-white/20' : 'bg-slate-200' ?>">
                            <?= $categoryCounts['other'] ?>
                        </span>
                    </a>
                </div>
            </div>
            
            <!-- Services Grid -->
            <div>
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-bold text-slate-900 tracking-tight">
                        <?php 
                        $categoryLabels = [
                            'all' => 'All Services',
                            'shoot' => 'Shoot Services',
                            'video' => 'Video Editing Services',
                            'animation' => 'Animation Services',
                            'design' => 'Design Services',
                            'photo_editing' => 'Photo Editing Services',
                            'other' => 'Other Services'
                        ];
                        echo $categoryLabels[$filterCategory] ?? 'Available Services';
                        ?>
                        <span class="ml-2 text-slate-400 font-normal text-base">(<?= count($services) ?>)</span>
                    </h3>
                    <div class="flex items-center space-x-3">
                        <a href="<?= BASE_PATH ?>services/custom?id=<?= $clientId ?>" class="px-4 py-2 bg-blue-600 text-white rounded-xl text-sm font-semibold hover:bg-blue-700 transition-colors flex items-center space-x-2">
                            <i class="ph-bold ph-plus-circle"></i>
                            <span>Record Custom</span>
                        </a>
                        <a href="<?= BASE_PATH ?>services/new" class="px-4 py-2 bg-slate-900 text-white rounded-xl text-sm font-semibold hover:bg-slate-800 transition-colors flex items-center space-x-2">
                            <i class="ph-bold ph-plus"></i>
                            <span>Add New Service</span>
                        </a>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($services as $service): ?>
                    <div class="group bg-white border border-slate-200 rounded-2xl overflow-hidden hover:-translate-y-2 hover:shadow-xl hover:shadow-slate-200/50 transition-all">
                        <!-- Service Header -->
                        <div class="p-6 border-b border-slate-100">
                            <div class="flex items-start justify-between mb-4">
                                <div class="w-14 h-14 bg-gradient-to-br from-slate-100 to-slate-200 rounded-xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                    <?php
                                    $iconMap = [
                                        'video' => 'ph-video',
                                        'camera' => 'ph-camera',
                                        'lightning' => 'ph-lightning',
                                        'image' => 'ph-image',
                                        'sparkle' => 'ph-sparkle'
                                    ];
                                    $icon = $iconMap[$service['icon']] ?? 'ph-sparkle';
                                    ?>
                                    <i class="ph-bold <?= $icon ?> text-slate-900 text-2xl"></i>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <a href="<?= BASE_PATH ?>services/edit?id=<?= $service['id'] ?>" 
                                       class="p-2 hover:bg-slate-200 rounded-lg transition-colors" 
                                       title="Edit Service">
                                        <i class="ph-bold ph-pencil-simple text-slate-600 text-lg"></i>
                                    </a>
                                    <span class="px-3 py-1 bg-slate-100 text-slate-900 rounded-full text-xs font-bold uppercase tracking-wider">
                                        <?= ucfirst($service['category']) ?>
                                    </span>
                                </div>
                            </div>
                            
                            <h4 class="text-xl font-bold text-slate-900 mb-2"><?= e($service['name']) ?></h4>
                            <p class="text-slate-500 text-sm"><?= e($service['description']) ?></p>
                        </div>
                        
                        <!-- Service Footer -->
                        <div class="p-6 bg-slate-50">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-xs text-slate-400 uppercase tracking-wider mb-1">Credit Cost</p>
                                    <p class="text-2xl font-bold text-slate-900"><?= $service['credit_cost'] ?></p>
                                </div>
                                <?php
                                // Determine if button should be disabled
                                $insufficientCredits = $balance < $service['credit_cost'];
                                $canUseOverdraftForThis = $overdraftStatus['allow_overdraft'] ?? false;
                                $shouldDisable = $insufficientCredits && !$canUseOverdraftForThis;
                                ?>
                                <button 
                                    onclick="bookService(<?= $service['id'] ?>, '<?= e($service['name']) ?>', <?= $service['credit_cost'] ?>)"
                                    class="px-6 py-3 bg-slate-900 text-white rounded-full font-semibold hover:bg-slate-800 flex items-center space-x-2 <?= $shouldDisable ? 'opacity-50 cursor-not-allowed' : '' ?> <?= $insufficientCredits && $canUseOverdraftForThis ? 'ring-2 ring-orange-500' : '' ?>"
                                    <?= $shouldDisable ? 'disabled' : '' ?>>
                                    <span>Record</span>
                                    <i class="ph-bold ph-check-circle"></i>
                                </button>
                            </div>
                            
                            <?php if ($insufficientCredits): ?>
                                <?php if ($canUseOverdraftForThis): ?>
                                <p class="text-xs text-orange-600 mt-3 font-medium">
                                    <i class="ph-bold ph-info"></i> Requires overdraft (<?= number_format($service['credit_cost'] - $balance, 2) ?> credits from next month)
                                </p>
                                <?php else: ?>
                                <p class="text-xs text-red-600 mt-3 font-medium">
                                    <i class="ph-bold ph-warning"></i> Insufficient credits (overdraft not enabled)
                                </p>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>

<!-- Booking Modal -->
<div id="bookingModal" 
     x-data="{ open: false, serviceName: '', serviceCost: 0, serviceId: 0 }" 
     x-show="open"
     x-cloak
     @open-booking.window="open = true; serviceName = $event.detail.name; serviceCost = $event.detail.cost; serviceId = $event.detail.id"
     class="fixed inset-0 z-50">
    
    <!-- Backdrop -->
    <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" @click="open = false"></div>
    
    <!-- Modal -->
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="relative bg-white rounded-3xl shadow-2xl max-w-lg w-full p-8">
            <button @click="open = false" class="absolute top-4 right-4 p-2 hover:bg-slate-100 rounded-full">
                <i class="ph-bold ph-x text-slate-400"></i>
            </button>
            
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-gradient-to-br from-slate-100 to-slate-200 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <i class="ph-bold ph-check-circle text-slate-900 text-3xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-slate-900 mb-2">Record Service</h3>
                <p class="text-slate-500 text-sm" x-text="serviceName"></p>
                <p class="text-xs text-slate-400 mt-2">Recording for <?= date('F j, Y') ?></p>
            </div>
            
            <form method="POST" action="<?= BASE_PATH ?>api/book-service" class="space-y-4" 
                  x-data="{ useOverdraft: false, willNeedOverdraft: false }"
                  @submit="if (willNeedOverdraft && !useOverdraft) { alert('This service requires more credits than available. Please check the overdraft option to proceed.'); $event.preventDefault(); }">
                <input type="hidden" name="service_id" x-model="serviceId">
                <input type="hidden" name="client_id" value="<?= $clientId ?>">
                <input type="hidden" name="booking_token" value="<?= uniqid('booking_', true) ?>">
                <input type="hidden" name="scheduled_date" value="<?= date('Y-m-d') ?>">
                
                <!-- Overdraft Warning (if service costs more than balance) -->
                <div x-show="serviceCost > <?= $balance ?>" 
                     x-init="$watch('serviceCost', value => willNeedOverdraft = value > <?= $balance ?>)"
                     class="bg-orange-50 border-2 border-orange-200 rounded-xl p-4">
                    <div class="flex items-start space-x-3">
                        <i class="ph-bold ph-warning text-orange-600 text-xl flex-shrink-0 mt-0.5"></i>
                        <div class="flex-1">
                            <p class="text-sm font-semibold text-orange-900 mb-1">Insufficient Credits</p>
                            <p class="text-xs text-orange-700">
                                This service requires <span x-text="serviceCost"></span> credits, but only <?= number_format($balance, 2) ?> credits are available.
                                <?php if ($overdraftStatus['allow_overdraft']): ?>
                                You can use <strong>overdraft credits from next month's allocation</strong>.
                                <?php else: ?>
                                Overdraft is not enabled for this client.
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Overdraft Checkbox (Account Manager Only - backend enforced) -->
                <?php if ($overdraftStatus['allow_overdraft']): ?>
                <div x-show="serviceCost > <?= $balance ?>" class="bg-slate-50 border border-slate-200 rounded-xl p-4">
                    <label class="flex items-start space-x-3 cursor-pointer">
                        <input 
                            type="checkbox" 
                            name="use_overdraft" 
                            value="1"
                            x-model="useOverdraft"
                            class="mt-1 w-5 h-5 rounded border-slate-300 text-slate-900 focus:ring-2 focus:ring-slate-400">
                        <div class="flex-1">
                            <p class="text-sm font-semibold text-slate-900">Use Overdraft Credits from Next Month</p>
                            <p class="text-xs text-slate-600 mt-1">
                                ⚠️ By checking this box, you authorize the use of <span class="font-bold" x-text="Math.max(0, serviceCost - <?= $balance ?>).toFixed(2)"></span> credits from next month's allocation.
                                Both you and the client will be notified.
                            </p>
                            <div class="mt-2 text-xs text-slate-500">
                                <div class="flex justify-between">
                                    <span>Available overdraft:</span>
                                    <span class="font-semibold"><?= number_format($overdraftStatus['available_overdraft'], 2) ?> credits</span>
                                </div>
                                <?php if ($overdraftStatus['in_overdraft']): ?>
                                <div class="flex justify-between text-red-600 mt-1">
                                    <span>Currently in overdraft:</span>
                                    <span class="font-semibold"><?= number_format($overdraftStatus['overdraft_amount'], 2) ?> credits</span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </label>
                </div>
                <?php endif; ?>
                
                <div>
                    <label class="block text-sm font-semibold text-slate-900 mb-2">Service Notes (Optional)</label>
                    <textarea 
                        name="notes"
                        rows="4"
                        placeholder="Add any notes about this service..."
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-300 focus:bg-white resize-none"></textarea>
                </div>
                
                <div class="bg-slate-50 rounded-xl p-4 border border-slate-200">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm text-slate-600">Service Cost</span>
                        <span class="font-bold text-slate-900" x-text="serviceCost + ' Credits'"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-slate-600">Your Balance</span>
                        <span class="font-bold text-slate-900"><?= $balance ?> Credits</span>
                    </div>
                    <div class="border-t border-slate-200 mt-2 pt-2 flex items-center justify-between">
                        <span class="text-sm font-semibold text-slate-900">Balance After</span>
                        <span class="font-bold text-green-600" x-text="(<?= $balance ?> - serviceCost) + ' Credits'"></span>
                    </div>
                </div>
                
                <button type="submit" class="w-full px-6 py-3 bg-gradient-to-r from-slate-900 to-slate-800 text-white rounded-full font-semibold hover:-translate-y-1 hover:shadow-lg flex items-center justify-center space-x-2">
                    <i class="ph-bold ph-check-circle text-xl"></i>
                    <span>Record Service</span>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function bookService(id, name, cost) {
    window.dispatchEvent(new CustomEvent('open-booking', {
        detail: { id, name, cost }
    }));
}

function openTopUpModal() {
    window.location.href = '<?= BASE_PATH ?>';
}
</script>
