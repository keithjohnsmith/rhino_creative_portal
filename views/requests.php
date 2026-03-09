<?php
/**
 * Account Manager - Service Requests Management
 * View, approve, and reject client service requests
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/client-requests.php';

startSecureSession();
requireLogin();
requireAccountManager();

$pageTitle = 'Service Requests';
$pageSubtitle = 'Review and manage client service requests';

// Get all pending requests
$pendingRequests = getPendingServiceRequests(100);

// Get all requests (for history)
$db = Database::getInstance()->getConnection();
$stmt = $db->query("
    SELECT 
        sr.*,
        s.name as service_name,
        s.credit_cost,
        s.category,
        c.name as client_name,
        c.email as client_email,
        c.credit_balance,
        u.email as requested_by_email,
        approver.email as approved_by_email
    FROM service_requests sr
    JOIN services s ON sr.service_id = s.id
    JOIN clients c ON sr.client_id = c.id
    JOIN users u ON sr.requested_by = u.id
    LEFT JOIN users approver ON sr.approved_by = approver.id
    ORDER BY 
        CASE sr.status 
            WHEN 'pending' THEN 1 
            WHEN 'approved' THEN 2 
            WHEN 'rejected' THEN 3 
            ELSE 4 
        END,
        sr.created_at DESC
    LIMIT 100
");
$allRequests = $stmt->fetchAll();

// Group by status
$pending = array_filter($allRequests, fn($r) => $r['status'] === 'pending');
$approved = array_filter($allRequests, fn($r) => $r['status'] === 'approved');
$rejected = array_filter($allRequests, fn($r) => $r['status'] === 'rejected');

// Success/Error messages
$successMessage = '';
$errorMessage = '';
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'approved') {
        $successMessage = 'Service request approved and booking created successfully!';
    } elseif ($_GET['success'] === 'rejected') {
        $successMessage = 'Service request rejected.';
    }
}
if (isset($_GET['error'])) {
    $errorMessage = urldecode($_GET['error']);
}

require_once __DIR__ . '/../includes/layout/header.php';
?>

<div class="flex">
    <?php require_once __DIR__ . '/../includes/layout/sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="flex-1 ml-64">
        <?php require_once __DIR__ . '/../includes/layout/topnav.php'; ?>
        
        <div class="p-8 space-y-8">
            
            <!-- Header -->
            <div>
                <h2 class="text-2xl font-bold text-slate-900">Service Requests</h2>
                <p class="text-sm text-slate-500">Review and manage client service requests</p>
            </div>
            
            <!-- Success Message -->
            <?php if ($successMessage): ?>
            <div class="bg-green-50 border-2 border-green-200 rounded-2xl p-4">
                <div class="flex items-start space-x-3">
                    <i class="ph-bold ph-check-circle text-green-600 text-xl flex-shrink-0 mt-0.5"></i>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-green-900"><?= $successMessage ?></p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Error Message -->
            <?php if ($errorMessage): ?>
            <div class="bg-red-50 border-2 border-red-200 rounded-2xl p-4">
                <div class="flex items-start space-x-3">
                    <i class="ph-bold ph-x-circle text-red-600 text-xl flex-shrink-0 mt-0.5"></i>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-red-900"><?= $errorMessage ?></p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="glass border border-white shadow-lg rounded-2xl p-6">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-sm text-slate-500">Pending Review</p>
                        <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center">
                            <i class="ph-bold ph-clock text-orange-600 text-lg"></i>
                        </div>
                    </div>
                    <p class="text-3xl font-bold text-slate-900"><?= count($pending) ?></p>
                </div>
                
                <div class="glass border border-white shadow-lg rounded-2xl p-6">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-sm text-slate-500">Approved</p>
                        <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                            <i class="ph-bold ph-check text-green-600 text-lg"></i>
                        </div>
                    </div>
                    <p class="text-3xl font-bold text-slate-900"><?= count($approved) ?></p>
                </div>
                
                <div class="glass border border-white shadow-lg rounded-2xl p-6">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-sm text-slate-500">Rejected</p>
                        <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center">
                            <i class="ph-bold ph-x text-red-600 text-lg"></i>
                        </div>
                    </div>
                    <p class="text-3xl font-bold text-slate-900"><?= count($rejected) ?></p>
                </div>
            </div>
            
            <!-- Pending Requests Section -->
            <?php if (!empty($pending)): ?>
            <div>
                <h3 class="text-lg font-bold text-slate-900 mb-4 tracking-tight">Pending Requests</h3>
                <div class="space-y-4">
                    <?php foreach ($pending as $request): ?>
                    <div class="glass border border-white shadow-lg rounded-2xl p-6 hover:shadow-xl transition-all">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex-1">
                                <div class="flex items-center space-x-3 mb-2">
                                    <h4 class="text-xl font-bold text-slate-900"><?= e($request['service_name']) ?></h4>
                                    <span class="px-3 py-1 bg-orange-100 text-orange-700 rounded-full text-xs font-bold uppercase">
                                        Pending
                                    </span>
                                </div>
                                <div class="flex items-center space-x-4 text-sm text-slate-600 mb-3">
                                    <span>
                                        <i class="ph-bold ph-user"></i>
                                        <strong><?= e($request['client_name']) ?></strong>
                                    </span>
                                    <span>
                                        <i class="ph-bold ph-coins"></i>
                                        <?= number_format($request['credit_cost'], 2) ?> credits
                                    </span>
                                    <span>
                                        <i class="ph-bold ph-clock"></i>
                                        <?= timeAgo($request['created_at']) ?>
                                    </span>
                                    <?php if ($request['suggested_delivery_date']): ?>
                                    <span>
                                        <i class="ph-bold ph-calendar"></i>
                                        Suggested: <?= formatDate($request['suggested_delivery_date']) ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Description -->
                                <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 mb-4">
                                    <p class="text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2">Project Description</p>
                                    <p class="text-sm text-slate-900 whitespace-pre-wrap"><?= nl2br(e($request['description'])) ?></p>
                                </div>
                                
                                <!-- Client Balance Warning -->
                                <?php if ($request['credit_balance'] < $request['credit_cost']): ?>
                                <div class="bg-red-50 border border-red-200 rounded-xl p-3 mb-4">
                                    <p class="text-xs font-semibold text-red-900">
                                        <i class="ph-bold ph-warning"></i> Insufficient Balance
                                    </p>
                                    <p class="text-xs text-red-700">
                                        Client has <?= number_format($request['credit_balance'], 2) ?> credits but needs <?= number_format($request['credit_cost'], 2) ?> credits.
                                        <?php
                                        require_once __DIR__ . '/../includes/overdraft.php';
                                        $overdraftStatus = getOverdraftStatus($request['client_id']);
                                        if (isset($overdraftStatus['enabled']) && $overdraftStatus['enabled'] && isset($overdraftStatus['available_overdraft'])):
                                        ?>
                                        Overdraft is available (<?= number_format($overdraftStatus['available_overdraft'], 2) ?> credits).
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="flex items-center justify-end space-x-3">
                            <button 
                                onclick="openRejectModal(<?= $request['id'] ?>, '<?= e($request['service_name']) ?>', '<?= e($request['client_name']) ?>')"
                                class="px-6 py-3 bg-slate-100 text-slate-700 rounded-xl font-semibold hover:bg-slate-200 transition-colors flex items-center space-x-2">
                                <i class="ph-bold ph-x"></i>
                                <span>Reject</span>
                            </button>
                            <button 
                                onclick="openApproveModal(<?= $request['id'] ?>, '<?= e($request['service_name']) ?>', '<?= e($request['client_name']) ?>', <?= $request['credit_cost'] ?>, <?= $request['credit_balance'] ?>)"
                                class="px-6 py-3 bg-green-600 text-white rounded-xl font-semibold hover:bg-green-700 transition-colors flex items-center space-x-2">
                                <i class="ph-bold ph-check"></i>
                                <span>Approve & Book</span>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php else: ?>
            <div class="glass border border-white shadow-lg rounded-2xl p-12 text-center">
                <i class="ph-bold ph-check-circle text-slate-300 text-6xl mb-4"></i>
                <h3 class="text-xl font-bold text-slate-900 mb-2">All Caught Up!</h3>
                <p class="text-slate-500">No pending service requests at the moment.</p>
            </div>
            <?php endif; ?>
            
            <!-- Request History -->
            <div>
                <h3 class="text-lg font-bold text-slate-900 mb-4 tracking-tight">Request History</h3>
                <div class="glass border border-white shadow-lg rounded-2xl overflow-hidden">
                    <?php if (empty($allRequests)): ?>
                    <div class="p-12 text-center">
                        <i class="ph-bold ph-clock-clockwise text-slate-300 text-6xl mb-4"></i>
                        <p class="text-slate-500">No service requests yet</p>
                    </div>
                    <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-slate-50 border-b border-slate-200">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Client</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Service</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Credits</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Requested</th>
                                    <th class="px-6 py-3 text-center text-xs font-semibold text-slate-600 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-center text-xs font-semibold text-slate-600 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                <?php foreach ($allRequests as $request): ?>
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-semibold text-slate-900"><?= e($request['client_name']) ?></div>
                                        <div class="text-xs text-slate-500"><?= e($request['client_email']) ?></div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-sm font-semibold text-slate-900"><?= e($request['service_name']) ?></div>
                                        <div class="text-xs text-slate-500"><?= ucfirst($request['category']) ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-slate-900">
                                        <?= number_format($request['credit_cost'], 2) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600">
                                        <?= timeAgo($request['created_at']) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <?php
                                        $statusColors = [
                                            'pending' => 'bg-orange-100 text-orange-700',
                                            'approved' => 'bg-green-100 text-green-700',
                                            'rejected' => 'bg-red-100 text-red-700',
                                            'completed' => 'bg-blue-100 text-blue-700'
                                        ];
                                        $statusColor = $statusColors[$request['status']] ?? 'bg-slate-100 text-slate-700';
                                        ?>
                                        <span class="px-3 py-1 <?= $statusColor ?> rounded-full text-xs font-bold uppercase">
                                            <?= ucfirst($request['status']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <button 
                                            onclick="viewRequestDetails(<?= $request['id'] ?>)"
                                            class="text-sm text-blue-600 hover:text-blue-700 font-semibold">
                                            View Details
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
        </div>
    </main>
</div>

<!-- Approve Modal -->
<div x-data="approveModal()" 
     x-show="open"
     @open-approve-modal.window="openModal($event.detail)"
     x-cloak
     class="fixed inset-0 z-50">
    
    <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" @click="open = false"></div>
    
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="relative bg-white rounded-3xl shadow-2xl max-w-lg w-full p-8">
            <button @click="open = false" class="absolute top-4 right-4 p-2 hover:bg-slate-100 rounded-full">
                <i class="ph-bold ph-x text-slate-400"></i>
            </button>
            
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-gradient-to-br from-green-100 to-green-200 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <i class="ph-bold ph-check text-green-600 text-3xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-slate-900 mb-2">Approve Request</h3>
                <p class="text-slate-500 text-sm" x-text="serviceName"></p>
                <p class="text-xs text-slate-400 mt-1">Client: <span x-text="clientName"></span></p>
            </div>
            
            <form method="POST" action="<?= BASE_PATH ?>api/approve-service-request" class="space-y-5">
                <input type="hidden" name="request_id" x-model="requestId">
                
                <div x-show="insufficientBalance" class="bg-amber-50 border border-amber-200 rounded-xl p-4">
                    <p class="text-xs font-semibold text-amber-900 mb-1">
                        <i class="ph-bold ph-warning"></i> Insufficient Balance
                    </p>
                    <p class="text-xs text-amber-700">
                        This will use overdraft credits. Proceed with caution.
                    </p>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-slate-900 mb-2">
                        Notes (Optional)
                    </label>
                    <textarea 
                        name="notes"
                        x-model="notes"
                        rows="3"
                        placeholder="Add any notes for the client..."
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-green-500 focus:bg-white resize-none"></textarea>
                </div>
                
                <div class="flex items-center justify-end space-x-3 pt-4">
                    <button 
                        type="button"
                        @click="open = false"
                        class="px-6 py-3 bg-slate-100 text-slate-700 rounded-xl font-semibold hover:bg-slate-200 transition-colors">
                        Cancel
                    </button>
                    <button 
                        type="submit"
                        class="px-6 py-3 bg-green-600 text-white rounded-xl font-semibold hover:bg-green-700 flex items-center space-x-2 transition-colors">
                        <i class="ph-bold ph-check"></i>
                        <span>Approve & Create Booking</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div x-data="rejectModal()" 
     x-show="open"
     @open-reject-modal.window="openModal($event.detail)"
     x-cloak
     class="fixed inset-0 z-50">
    
    <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" @click="open = false"></div>
    
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="relative bg-white rounded-3xl shadow-2xl max-w-lg w-full p-8">
            <button @click="open = false" class="absolute top-4 right-4 p-2 hover:bg-slate-100 rounded-full">
                <i class="ph-bold ph-x text-slate-400"></i>
            </button>
            
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-gradient-to-br from-red-100 to-red-200 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <i class="ph-bold ph-x text-red-600 text-3xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-slate-900 mb-2">Reject Request</h3>
                <p class="text-slate-500 text-sm" x-text="serviceName"></p>
                <p class="text-xs text-slate-400 mt-1">Client: <span x-text="clientName"></span></p>
            </div>
            
            <form method="POST" action="<?= BASE_PATH ?>api/reject-service-request" class="space-y-5">
                <input type="hidden" name="request_id" x-model="requestId">
                
                <div>
                    <label class="block text-sm font-semibold text-slate-900 mb-2">
                        Reason for Rejection <span class="text-red-500">*</span>
                    </label>
                    <textarea 
                        name="reason"
                        x-model="reason"
                        rows="4"
                        required
                        placeholder="Please explain why this request cannot be fulfilled..."
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-red-500 focus:bg-white resize-none"></textarea>
                </div>
                
                <div class="flex items-center justify-end space-x-3 pt-4">
                    <button 
                        type="button"
                        @click="open = false"
                        class="px-6 py-3 bg-slate-100 text-slate-700 rounded-xl font-semibold hover:bg-slate-200 transition-colors">
                        Cancel
                    </button>
                    <button 
                        type="submit"
                        class="px-6 py-3 bg-red-600 text-white rounded-xl font-semibold hover:bg-red-700 flex items-center space-x-2 transition-colors">
                        <i class="ph-bold ph-x"></i>
                        <span>Reject Request</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function approveModal() {
    return {
        open: false,
        requestId: 0,
        serviceName: '',
        clientName: '',
        creditCost: 0,
        clientBalance: 0,
        insufficientBalance: false,
        notes: '',
        
        openModal(data) {
            this.requestId = data.requestId;
            this.serviceName = data.serviceName;
            this.clientName = data.clientName;
            this.creditCost = data.creditCost;
            this.clientBalance = data.clientBalance;
            this.insufficientBalance = this.clientBalance < this.creditCost;
            this.notes = '';
            this.open = true;
        }
    }
}

function rejectModal() {
    return {
        open: false,
        requestId: 0,
        serviceName: '',
        clientName: '',
        reason: '',
        
        openModal(data) {
            this.requestId = data.requestId;
            this.serviceName = data.serviceName;
            this.clientName = data.clientName;
            this.reason = '';
            this.open = true;
        }
    }
}

function openApproveModal(requestId, serviceName, clientName, creditCost, clientBalance) {
    window.dispatchEvent(new CustomEvent('open-approve-modal', {
        detail: { requestId, serviceName, clientName, creditCost, clientBalance }
    }));
}

function openRejectModal(requestId, serviceName, clientName) {
    window.dispatchEvent(new CustomEvent('open-reject-modal', {
        detail: { requestId, serviceName, clientName }
    }));
}

function viewRequestDetails(requestId) {
    // TODO: Implement request details modal or redirect
    alert('Request details view - ID: ' + requestId);
}
</script>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
