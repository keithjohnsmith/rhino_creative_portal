<?php
/**
 * Client Requests Page
 * View all service requests and their status
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/client-requests.php';

startSecureSession();
requireLogin();
requireClient();

$pageTitle = 'My Requests';
$pageSubtitle = 'Track your service requests and their status';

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

// Get all service requests
$allRequests = getServiceRequests($clientId);

// Group by status
$pending = array_filter($allRequests, fn($r) => $r['status'] === 'pending');
$approved = array_filter($allRequests, fn($r) => $r['status'] === 'approved');
$rejected = array_filter($allRequests, fn($r) => $r['status'] === 'rejected');
$completed = array_filter($allRequests, fn($r) => $r['status'] === 'completed');

// Success message
$successMessage = '';
if (isset($_GET['success']) && $_GET['success'] === 'request_submitted') {
    $successMessage = 'Your service request has been submitted successfully! Your Account Manager will review it shortly.';
}

require_once __DIR__ . '/../../includes/layout/header.php';
?>

<div class="flex">
    <?php require_once __DIR__ . '/../../includes/layout/client-sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="flex-1 ml-64">
        <?php require_once __DIR__ . '/../../includes/layout/topnav.php'; ?>
        
        <div class="p-8 space-y-6">
            
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">My Requests</h1>
                    <p class="text-slate-500 mt-1">Track all your service requests and their status</p>
                </div>
                <a href="/rhino_creative_portal/client/services" 
                   class="px-6 py-3 bg-blue-600 text-white rounded-xl font-semibold hover:bg-blue-700 flex items-center space-x-2 transition-colors">
                    <i class="ph-bold ph-plus"></i>
                    <span>New Request</span>
                </a>
            </div>
            
            <!-- Success Message -->
            <?php if ($successMessage): ?>
            <div class="bg-green-50 border-2 border-green-200 rounded-2xl p-4">
                <div class="flex items-start space-x-3">
                    <i class="ph-bold ph-check-circle text-green-600 text-xl flex-shrink-0 mt-0.5"></i>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-green-900 mb-1">Request Submitted!</p>
                        <p class="text-xs text-green-700"><?= $successMessage ?></p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="glass border border-white shadow-lg rounded-xl p-4">
                    <p class="text-xs text-slate-500 mb-1">Pending</p>
                    <p class="text-2xl font-bold text-orange-600"><?= count($pending) ?></p>
                </div>
                <div class="glass border border-white shadow-lg rounded-xl p-4">
                    <p class="text-xs text-slate-500 mb-1">Approved</p>
                    <p class="text-2xl font-bold text-green-600"><?= count($approved) ?></p>
                </div>
                <div class="glass border border-white shadow-lg rounded-xl p-4">
                    <p class="text-xs text-slate-500 mb-1">Rejected</p>
                    <p class="text-2xl font-bold text-red-600"><?= count($rejected) ?></p>
                </div>
                <div class="glass border border-white shadow-lg rounded-xl p-4">
                    <p class="text-xs text-slate-500 mb-1">Completed</p>
                    <p class="text-2xl font-bold text-blue-600"><?= count($completed) ?></p>
                </div>
            </div>
            
            <!-- Requests List -->
            <div class="glass border border-white shadow-lg rounded-2xl overflow-hidden">
                <div class="p-6 border-b border-slate-200">
                    <h3 class="text-lg font-bold text-slate-900">All Requests</h3>
                </div>
                
                <?php if (empty($allRequests)): ?>
                <div class="p-12 text-center">
                    <i class="ph-bold ph-paper-plane-tilt text-slate-300 text-6xl mb-4"></i>
                    <h3 class="text-xl font-bold text-slate-900 mb-2">No Requests Yet</h3>
                    <p class="text-slate-500 mb-6">You haven't submitted any service requests yet.</p>
                    <a href="/rhino_creative_portal/client/services" 
                       class="inline-flex items-center space-x-2 px-6 py-3 bg-blue-600 text-white rounded-xl font-semibold hover:bg-blue-700 transition-colors">
                        <i class="ph-bold ph-plus"></i>
                        <span>Submit Your First Request</span>
                    </a>
                </div>
                <?php else: ?>
                <div class="divide-y divide-slate-200">
                    <?php foreach ($allRequests as $request): ?>
                    <div class="p-6 hover:bg-slate-50 transition-colors">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex-1">
                                <div class="flex items-center space-x-3 mb-2">
                                    <h4 class="text-lg font-bold text-slate-900"><?= e($request['service_name']) ?></h4>
                                    <?php
                                    $statusColors = [
                                        'pending' => 'bg-orange-100 text-orange-700',
                                        'approved' => 'bg-green-100 text-green-700',
                                        'rejected' => 'bg-red-100 text-red-700',
                                        'completed' => 'bg-blue-100 text-blue-700',
                                        'cancelled' => 'bg-slate-100 text-slate-700'
                                    ];
                                    $statusColor = $statusColors[$request['status']] ?? 'bg-slate-100 text-slate-700';
                                    ?>
                                    <span class="px-3 py-1 <?= $statusColor ?> rounded-full text-xs font-bold uppercase">
                                        <?= ucfirst($request['status']) ?>
                                    </span>
                                </div>
                                <p class="text-sm text-slate-600 mb-3"><?= nl2br(e($request['description'])) ?></p>
                                <div class="flex items-center space-x-4 text-xs text-slate-500">
                                    <span>
                                        <i class="ph-bold ph-coins"></i>
                                        <?= number_format($request['credit_cost'], 2) ?> credits
                                    </span>
                                    <span>
                                        <i class="ph-bold ph-clock"></i>
                                        Requested <?= timeAgo($request['created_at']) ?>
                                    </span>
                                    <?php if ($request['suggested_delivery_date']): ?>
                                    <span>
                                        <i class="ph-bold ph-calendar"></i>
                                        Suggested: <?= formatDate($request['suggested_delivery_date']) ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($request['status'] === 'approved' && $request['approved_at']): ?>
                        <div class="bg-green-50 border border-green-200 rounded-lg p-3 mt-3">
                            <p class="text-xs font-semibold text-green-900 mb-1">
                                <i class="ph-bold ph-check-circle"></i> Approved by <?= e($request['approved_by_email']) ?>
                            </p>
                            <p class="text-xs text-green-700">
                                Approved on <?= formatDate($request['approved_at']) ?>
                                <?php if ($request['notes']): ?>
                                <br>Notes: <?= e($request['notes']) ?>
                                <?php endif; ?>
                            </p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($request['status'] === 'rejected' && $request['rejection_reason']): ?>
                        <div class="bg-red-50 border border-red-200 rounded-lg p-3 mt-3">
                            <p class="text-xs font-semibold text-red-900 mb-1">
                                <i class="ph-bold ph-x-circle"></i> Request Declined
                            </p>
                            <p class="text-xs text-red-700">
                                Reason: <?= e($request['rejection_reason']) ?>
                            </p>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../../includes/layout/footer.php'; ?>
