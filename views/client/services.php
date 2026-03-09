<?php
/**
 * Client Services Page
 * Allows clients to view services and submit service requests
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/client-requests.php';

startSecureSession();
requireLogin();
requireClient();

$pageTitle = 'Request Services';
$pageSubtitle = 'Browse our creative services and submit requests';

// Get current user's client ID
$userId = getCurrentUserId();
$user = getCurrentUser();
$clientId = $user['client_id'];

// Get client data
$client = getCurrentClient($clientId);

if (!$client) {
    header('Location: /rhino_creative_portal/login');
    exit;
}

// Get all services
$services = getServices();
$balance = getClientBalance($clientId);

// Get pending requests count
$pendingRequests = getServiceRequests($clientId, 'pending');
$pendingCount = count($pendingRequests);

require_once __DIR__ . '/../../includes/layout/header.php';
?>

<div class="flex">
    <?php require_once __DIR__ . '/../../includes/layout/client-sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="flex-1 ml-64">
        <?php require_once __DIR__ . '/../../includes/layout/topnav.php'; ?>
        
        <div class="p-8 space-y-6">
            
            <!-- Header with Balance -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Request Services</h1>
                    <p class="text-slate-500 mt-1">Submit service requests for Account Manager approval</p>
                </div>
                
                <div class="glass border border-white shadow-lg rounded-2xl p-6">
                    <p class="text-xs text-slate-400 uppercase tracking-wider mb-1">Available Credits</p>
                    <p class="text-3xl font-bold text-slate-900"><?= number_format($balance, 2) ?></p>
                    <?php if ($pendingCount > 0): ?>
                    <p class="text-xs text-orange-600 mt-2">
                        <i class="ph-bold ph-clock"></i> <?= $pendingCount ?> pending request<?= $pendingCount > 1 ? 's' : '' ?>
                    </p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Info Banner -->
            <div class="bg-blue-50 border-2 border-blue-200 rounded-2xl p-4">
                <div class="flex items-start space-x-3">
                    <i class="ph-bold ph-info text-blue-600 text-xl flex-shrink-0 mt-0.5"></i>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-blue-900 mb-1">How Service Requests Work</p>
                        <p class="text-xs text-blue-700">
                            Submit a request with project details and your suggested delivery date. 
                            Your Account Manager will review and approve your request. 
                            Credits will be deducted only after approval.
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Services Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($services as $service): ?>
                <div class="glass border border-white shadow-lg rounded-2xl overflow-hidden hover:shadow-xl transition-all group">
                    
                    <!-- Service Header -->
                    <div class="p-6 space-y-4">
                        <div class="flex items-start justify-between">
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
                            <span class="px-3 py-1 bg-slate-100 text-slate-900 rounded-full text-xs font-bold uppercase tracking-wider">
                                <?= ucfirst($service['category']) ?>
                            </span>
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
                            <button 
                                onclick="openRequestModal(<?= $service['id'] ?>, '<?= e($service['name']) ?>', <?= $service['credit_cost'] ?>)"
                                class="px-6 py-3 bg-blue-600 text-white rounded-full font-semibold hover:bg-blue-700 flex items-center space-x-2 transition-colors">
                                <span>Request</span>
                                <i class="ph-bold ph-paper-plane-tilt"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
        </div>
    </main>
</div>

<!-- Service Request Modal -->
<div x-data="requestModal()" 
     x-show="open"
     @open-request-modal.window="openModal($event.detail)"
     x-cloak
     class="fixed inset-0 z-50">
    
    <!-- Backdrop -->
    <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" @click="open = false"></div>
    
    <!-- Modal -->
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="relative bg-white rounded-3xl shadow-2xl max-w-2xl w-full p-8 max-h-[90vh] overflow-y-auto">
            <button @click="open = false" class="absolute top-4 right-4 p-2 hover:bg-slate-100 rounded-full">
                <i class="ph-bold ph-x text-slate-400"></i>
            </button>
            
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-gradient-to-br from-blue-100 to-blue-200 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <i class="ph-bold ph-paper-plane-tilt text-blue-600 text-3xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-slate-900 mb-2">Request Service</h3>
                <p class="text-slate-500 text-sm" x-text="serviceName"></p>
                <p class="text-xs text-slate-400 mt-2">
                    <i class="ph-bold ph-coins"></i> 
                    <span x-text="serviceCost"></span> credits will be deducted upon approval
                </p>
            </div>
            
            <form method="POST" action="/rhino_creative_portal/api/submit-service-request" class="space-y-5">
                <input type="hidden" name="service_id" x-model="serviceId">
                <input type="hidden" name="client_id" value="<?= $clientId ?>">
                
                <!-- Project Description (Required) -->
                <div>
                    <label class="block text-sm font-semibold text-slate-900 mb-2">
                        Project Description <span class="text-red-500">*</span>
                    </label>
                    <textarea 
                        name="description"
                        x-model="description"
                        rows="6"
                        required
                        placeholder="Please provide detailed information about your project, campaign, or video. Include any specific requirements, style preferences, or reference materials..."
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white resize-none"></textarea>
                    <p class="text-xs text-slate-500 mt-1">
                        <i class="ph-bold ph-info"></i> Be as detailed as possible to help us understand your needs
                    </p>
                </div>
                
                <!-- Suggested Delivery Date -->
                <div>
                    <label class="block text-sm font-semibold text-slate-900 mb-2">
                        Suggested Delivery Date
                    </label>
                    <input 
                        type="date"
                        name="suggested_delivery_date"
                        x-model="deliveryDate"
                        min="<?= date('Y-m-d') ?>"
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
                    <p class="text-xs text-slate-500 mt-1">
                        <i class="ph-bold ph-calendar"></i> This is a suggested timeline - actual delivery will be confirmed by your Account Manager
                    </p>
                </div>
                
                <!-- Info Box -->
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-4">
                    <div class="flex items-start space-x-3">
                        <i class="ph-bold ph-lightbulb text-amber-600 text-lg flex-shrink-0 mt-0.5"></i>
                        <div class="flex-1">
                            <p class="text-xs font-semibold text-amber-900 mb-1">What happens next?</p>
                            <ul class="text-xs text-amber-700 space-y-1">
                                <li>• Your Account Manager will review your request</li>
                                <li>• You'll receive a notification when it's approved or if more info is needed</li>
                                <li>• Credits will be deducted only after approval</li>
                                <li>• Delivery timeline will be confirmed upon approval</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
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
                        <i class="ph-bold ph-paper-plane-tilt"></i>
                        <span>Submit Request</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function requestModal() {
    return {
        open: false,
        serviceId: 0,
        serviceName: '',
        serviceCost: 0,
        description: '',
        deliveryDate: '',
        
        openModal(data) {
            this.serviceId = data.serviceId;
            this.serviceName = data.serviceName;
            this.serviceCost = data.serviceCost;
            this.description = '';
            this.deliveryDate = '';
            this.open = true;
        }
    }
}

function openRequestModal(serviceId, serviceName, serviceCost) {
    window.dispatchEvent(new CustomEvent('open-request-modal', {
        detail: {
            serviceId: serviceId,
            serviceName: serviceName,
            serviceCost: serviceCost
        }
    }));
}
</script>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>
